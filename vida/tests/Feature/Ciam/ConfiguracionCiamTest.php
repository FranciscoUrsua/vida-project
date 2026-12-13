<?php

namespace Tests\Feature\Ciam;

use App\Models\UnidadOrganizativa;
use Database\Seeders\Ciam\ConfiguracionCiamSeeder;
use Database\Seeders\Ciam\EscalasCiam;
use Database\Seeders\Ciam\PrestacionesCiam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Database\Factories\TipoCentroFactory;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
use Modules\Escalas\Models\TipoEscala;
use Modules\Prestaciones\Enums\ViaAcceso;
use Modules\Prestaciones\Models\Prestacion;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Configuración del CIAM (docs/instrucciones-cli/2026-12-configuracion-ciam-demo.md, pasos 1 a 4):
 * lo que crea, que una segunda vez no crea ni pisa nada y que no corre en producción.
 */
class ConfiguracionCiamTest extends TestCase
{
    use RefreshDatabase;

    private TipoCentro $tipoCiam;

    private Centro $ciam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tipoCiam = TipoCentro::where('codigo', 'ciam')->first()
            ?? TipoCentroFactory::new()->create(['codigo' => 'ciam', 'nombre' => 'Centro Integral de Atención a la Mujer (CIAM)', 'siglas' => 'CIAM']);
        $uo = UnidadOrganizativa::create(['nombre' => 'UO CIAM Puente de Vallecas', 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);
        $this->ciam = Centro::create([
            'tipo_centro_id' => $this->tipoCiam->id,
            'nombre' => PrestacionesCiam::CENTRO_TRAMITADOR,
            'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => $uo->id,
            'activo' => true,
            'fecha_alta' => '2020-01-01',
        ]);
    }

    /** Paso 1: las once prestaciones, ofrecidas por el tipo CIAM; ATEMPRO por expediente externo y la tramita la UO del CIAM. */
    #[Test]
    public function prestaciones_del_ciam(): void
    {
        $this->seed(ConfiguracionCiamSeeder::class);

        $codigos = array_keys(PrestacionesCiam::definiciones());
        $this->assertCount(11, $codigos);
        $ofrecidas = $this->tipoCiam->prestaciones()->pluck('codigo')->all();
        foreach ($codigos as $codigo) {
            $this->assertContains($codigo, $ofrecidas);
        }

        $atempro = Prestacion::where('codigo', 'atempro')->firstOrFail();
        $this->assertSame(ViaAcceso::ExpedienteExterno, $atempro->via_acceso);
        $this->assertSame('uo', $atempro->unidad_tramitadora_tipo);
        $this->assertSame($this->ciam->unidad_organizativa_id, $atempro->unidad_tramitadora_id);

        $this->assertSame(ViaAcceso::Directa, Prestacion::where('codigo', 'derivacion_savg_24h')->value('via_acceso'));
    }

    /** Paso 2: E-EIIM activa (6 ejes, 28 ítems, solo por eje en porcentaje) y CMGB inactiva (9 módulos, el E en puntos). */
    #[Test]
    public function escalas(): void
    {
        $this->seed(ConfiguracionCiamSeeder::class);

        $eeiim = TipoEscala::where('codigo', EscalasCiam::E_EIIM)->firstOrFail();
        $this->assertTrue($eeiim->activa);
        $secciones = $eeiim->schema['secciones'];
        $this->assertCount(6, $secciones);
        $this->assertSame(28, array_sum(array_map(fn ($s) => count($s['items']), $secciones)));
        $this->assertSame('Manejo de manera adecuada mi economía', $secciones[5]['items'][3]['texto']);
        $this->assertSame([], $eeiim->rangos_interpretacion['rangos']);
        $this->assertSame('porcentaje', $eeiim->rangos_interpretacion['por_seccion']['eje_c']['modo']);
        // Eje C, máximo 30: 12 es el 40 % (bajo), 13 el 43 % (medio)
        $this->assertSame('bajo', $eeiim->interpretarSecciones(['eje_c' => 12])['eje_c']['codigo'] ?? null);
        $this->assertSame('medio', $eeiim->interpretarSecciones(['eje_c' => 13])['eje_c']['codigo'] ?? null);

        $cmgb = TipoEscala::where('codigo', EscalasCiam::CMGB)->firstOrFail();
        $this->assertFalse($cmgb->activa);
        $this->assertCount(9, $cmgb->schema['secciones']);
        $this->assertSame(66, array_sum(array_map(fn ($s) => count($s['items']), $cmgb->schema['secciones'])));
        $this->assertSame('absoluto', $cmgb->rangos_interpretacion['por_seccion']['modulo_e']['modo']);
        $this->assertSame('porcentaje', $cmgb->rangos_interpretacion['por_seccion']['modulo_g']['modo']);
    }

    /** Una segunda vez no crea nada ni pisa lo editado en Filament. [negativo] */
    #[Test]
    public function idempotente_y_no_pisa_lo_editado(): void
    {
        $this->seed(ConfiguracionCiamSeeder::class);
        Prestacion::where('codigo', 'intervencion_grupal')->update(['nombre' => 'Talleres y grupos']);
        TipoEscala::where('codigo', EscalasCiam::CMGB)->update(['activa' => true]);
        $antes = Prestacion::withTrashed()->count();

        $this->seed(ConfiguracionCiamSeeder::class);

        $this->assertSame($antes, Prestacion::withTrashed()->count());
        $this->assertSame('Talleres y grupos', Prestacion::where('codigo', 'intervencion_grupal')->value('nombre'));
        $this->assertSame(2, TipoEscala::whereIn('codigo', [EscalasCiam::E_EIIM, EscalasCiam::CMGB])->count());
        $this->assertTrue(TipoEscala::where('codigo', EscalasCiam::CMGB)->value('activa'));
    }

    /** Sin el tipo de centro CIAM no configura nada. [negativo] */
    #[Test]
    public function sin_tipo_ciam_no_hace_nada(): void
    {
        // El código no se cambia por el modelo (RN-02): se simula un entorno sin el tipo CIAM
        DB::table('tipos_centro')->where('id', $this->tipoCiam->id)->update(['codigo' => 'otro']);

        $this->seed(ConfiguracionCiamSeeder::class);

        $this->assertSame(0, Prestacion::whereIn('codigo', array_keys(PrestacionesCiam::definiciones()))->count());
    }

    /** Con APP_ENV=production se niega antes de crear nada. [negativo] */
    #[Test]
    public function no_corre_en_produccion(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->artisan('db:seed', ['--class' => ConfiguracionCiamSeeder::class, '--force' => true])->run();
            $this->fail('La configuración del CIAM se ha ejecutado en producción');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('no se ejecuta en producción', $e->getMessage());
        }

        $this->assertSame(0, Prestacion::whereIn('codigo', array_keys(PrestacionesCiam::definiciones()))->count());
    }
}
