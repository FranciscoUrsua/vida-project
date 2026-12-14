<?php

namespace Tests\Feature\Sistema;

use App\Models\Callejero\CallejeroImportacion;
use App\Models\UnidadOrganizativa;
use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;
use App\Services\Sistema\VigilanciaSistema;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Modules\Prestaciones\Enums\ViaAcceso;
use Modules\Prestaciones\Models\Prestacion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-BLQ-63 — La vigilancia del sistema son comprobaciones registradas con una etiqueta: cada una
 * da su fallo con su propia clave, `sistema:vigilar` las recorre todas y una nueva aparece sin tocar
 * `VigilanciaSistema` (calidad del 9 y 10 dic, tarea 3.2).
 */
class VigilanciaComprobacionesTest extends TestCase
{
    use RefreshDatabase;

    /** Las de hoy: si un módulo deja de registrar la suya, falta aquí. */
    private const CLAVES = [
        'planificador', 'cola', 'callejero', 'antivirus', 'herramientas_pdf', 'disco',
        'configuracion_centros', 'colectivos_protegidos', 'tipos_plan', 'prestaciones_sin_tipo_centro',
    ];

    /** Todo falla a la vez: sin latido, sin catálogos y con la infraestructura rota. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);

        config([
            'queue.failed.driver' => 'database-uuids',
            'documentos.antivirus' => 'clamav',
            'documentos.binarios.clamd_socket' => sys_get_temp_dir().'/no-existe-'.Str::uuid().'.sock',
            'sistema.vigilancia.disco_minimo_porcentaje' => 101,
        ]);
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(), 'connection' => 'redis', 'queue' => 'default', 'payload' => '{}',
            'exception' => 'RuntimeException: prueba', 'failed_at' => now(),
        ]);
        CallejeroImportacion::create(['version' => '202601', 'origen' => 'prueba', 'numeros' => 10, 'importado_en' => now()->subDays(100)]);
        Process::fake(fn () => Process::result(errorOutput: 'Permission denied', exitCode: 2));
        $this->centroParaUo(UnidadOrganizativa::create(['nombre' => 'CSS sin configurar', 'tipo' => 'centro', 'activa' => true]));
        Prestacion::create([
            'codigo' => 'SIN-TIPO', 'nombre' => 'Prestación sin tipo de centro', 'tipo_prestacion' => 'servicio',
            'nivel_garantia' => 'garantizada', 'via_acceso' => ViaAcceso::Directa, 'activa' => true,
        ]);
    }

    /** TF-BLQ-63 — Cada comprobación registrada da su fallo, con una clave única. [negativo] */
    #[Test]
    public function tf_blq_63_cada_comprobacion_registrada_da_su_fallo_con_clave_unica(): void
    {
        $claves = [];
        foreach (app()->tagged(ComprobacionVigilancia::ETIQUETA) as $comprobacion) {
            $this->assertInstanceOf(ComprobacionVigilancia::class, $comprobacion);
            $fallo = $comprobacion->comprobar();
            $this->assertInstanceOf(FalloVigilancia::class, $fallo, $comprobacion::class.' no ha fallado');
            $claves[] = $fallo->clave;
        }

        $this->assertSame(array_unique($claves), $claves, 'Hay claves repetidas: '.implode(', ', $claves));
        $this->assertEqualsCanonicalizing(self::CLAVES, $claves);
    }

    /** TF-BLQ-63 — `sistema:vigilar` las recorre todas, y una nueva registrada con la etiqueta también. */
    #[Test]
    public function tf_blq_63_el_comando_recorre_todas_y_las_nuevas_sin_tocar_la_vigilancia(): void
    {
        app()->instance('vigilancia.prueba', new class implements ComprobacionVigilancia
        {
            public function comprobar(): FalloVigilancia
            {
                return new FalloVigilancia('prueba', 'comprobación de prueba', 'Registrada solo con la etiqueta.');
            }
        });
        app()->tag(['vigilancia.prueba'], ComprobacionVigilancia::ETIQUETA);

        $claves = array_map(fn (FalloVigilancia $fallo) => $fallo->clave, app(VigilanciaSistema::class)->comprobar());
        $this->assertEqualsCanonicalizing([...self::CLAVES, 'prueba'], $claves);

        $this->artisan('sistema:vigilar')
            ->expectsOutputToContain('comprobación de prueba: Registrada solo con la etiqueta.')
            ->expectsOutputToContain('el planificador no se ejecuta')
            ->expectsOutputToContain('hay prestaciones activas sin ningún tipo de centro')
            ->assertFailed();
    }
}
