<?php

namespace Tests\Feature\Ciam;

use App\Models\UnidadOrganizativa;
use Database\Seeders\Ciam\ConfiguracionCiamSeeder;
use Database\Seeders\Ciam\PrestacionesCiam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Database\Factories\TipoCentroFactory;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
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

    /** Una segunda vez no crea nada ni pisa lo editado en Filament. [negativo] */
    #[Test]
    public function idempotente_y_no_pisa_lo_editado(): void
    {
        $this->seed(ConfiguracionCiamSeeder::class);
        Prestacion::where('codigo', 'intervencion_grupal')->update(['nombre' => 'Talleres y grupos']);
        $antes = Prestacion::withTrashed()->count();

        $this->seed(ConfiguracionCiamSeeder::class);

        $this->assertSame($antes, Prestacion::withTrashed()->count());
        $this->assertSame('Talleres y grupos', Prestacion::where('codigo', 'intervencion_grupal')->value('nombre'));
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
