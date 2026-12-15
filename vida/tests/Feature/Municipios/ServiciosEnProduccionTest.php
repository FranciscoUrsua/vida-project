<?php

namespace Tests\Feature\Municipios;

use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\Demo\Ciam\DemoCiamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\TipoCentro;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Prestaciones\Models\Prestacion;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/**
 * La configuración del CIAM es dato de producción del paquete de Madrid (D3, separación del
 * municipio, tarea 2.9): se carga con `vida:municipio:cargar madrid` también en producción. Los
 * datos de demo del CIAM siguen sin correr allí.
 */
class ServiciosEnProduccionTest extends TestCase
{
    use RefreshDatabase;

    /** Tablas que escribe el módulo `servicios`. */
    private const TABLAS = ['prestaciones', 'tipo_escalas', 'tipo_fichas', 'tipos_plan', 'objetivos_catalogo', 'indicadores_catalogo',
        'tipo_plan_fichas_recomendadas', 'tipo_plan_escalas_recomendadas', 'prestacion_tipo_centro', 'tipo_centro_tipo_ficha', 'tipo_centro_tipo_plan'];

    /**
     * TF-MUN-25 — Con `APP_ENV=production`, la instalación general más `vida:municipio:cargar madrid`
     * crea la configuración del CIAM; una segunda carga no cambia nada; los datos de demo del CIAM
     * se niegan. [negativo: si el módulo `servicios` se niega en producción, el primer caso falla]
     */
    #[Test]
    public function tf_mun_25_la_configuracion_del_ciam_se_carga_en_produccion(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid'])->assertExitCode(0);

        $ciam = TipoCentro::where('codigo', 'ciam')->sole();
        $prestaciones = $this->codigos('prestaciones.yaml', 'prestaciones', 'codigo');
        $this->assertCount(11, $prestaciones);
        $this->assertEqualsCanonicalizing($prestaciones, $ciam->prestaciones()->whereIn('codigo', $prestaciones)->pluck('codigo')->all());
        $this->assertSame('uo', Prestacion::where('codigo', 'atempro')->value('unidad_tramitadora_tipo'));
        $this->assertSame(2, TipoEscala::whereIn('codigo', $this->codigos('escalas.yaml', 'escalas', 'codigo'))->count());
        $fichas = $this->codigos('fichas.yaml', 'fichas', 'codigo');
        $this->assertSame(count($fichas), $ciam->tiposFicha()->whereIn('codigo', $fichas)->count());
        $planes = $this->codigos('tipos_plan.yaml', 'tipos_plan', 'slug');
        $this->assertCount(8, $planes);
        $this->assertSame(8, $ciam->tiposPlan()->whereIn('slug', $planes)->count());
        $this->assertSame(27, TipoPlan::where('slug', 'pia_psicologica')->sole()->objetivosCatalogo()->count());
        $this->assertContains('pia_psicologica_infantil', TipoPlan::pluck('slug')->all());
        $this->assertNotNull(TipoFicha::where('codigo', 'interseccionalidad')->first());

        // Una segunda carga no cambia nada
        $antes = $this->huella();
        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid'])->assertExitCode(0);
        $this->assertSame($antes, $this->huella());

        // Los datos de demo del CIAM siguen sin correr en producción
        try {
            $this->artisan('db:seed', ['--class' => DemoCiamSeeder::class, '--force' => true])->run();
            $this->fail('Los datos de demo del CIAM se han ejecutado en producción.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('no se ejecuta en producción', $e->getMessage());
        }
    }

    /** @return list<string> */
    private function codigos(string $fichero, string $lista, string $clave): array
    {
        /** @var list<array<string, mixed>> $filas */
        $filas = Yaml::parseFile(database_path('municipios/madrid/servicios/ciam/'.$fichero))[$lista];

        return array_map(fn (array $fila) => (string) $fila[$clave], $filas);
    }

    /** @return array<string, list<string>> */
    private function huella(): array
    {
        $huella = [];
        foreach (self::TABLAS as $tabla) {
            $huella[$tabla] = array_map(fn (object $fila) => (string) $fila->h, DB::select("select md5(t::text) as h from \"{$tabla}\" t order by 1"));
        }

        return $huella;
    }
}
