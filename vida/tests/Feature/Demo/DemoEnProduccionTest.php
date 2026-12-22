<?php

namespace Tests\Feature\Demo;

use App\Filament\Pages\DemoWorldsPage;
use App\Models\User;
use Database\Seeders\Demo\AgendaCentroPruebaSeeder;
use Database\Seeders\Demo\Ciam\DemoCiamAgendaSemanaSeeder;
use Database\Seeders\Demo\Ciam\DemoCiamConsentimientosSeeder;
use Database\Seeders\Demo\Ciam\DemoCiamSeeder;
use Database\Seeders\Demo\ConsentimientosPruebaSeeder;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoActividadBuilder;
use Database\Seeders\Demo\DemoComunitariaBuilder;
use Database\Seeders\Demo\DemoMundoAditivoBuilder;
use Database\Seeders\Demo\DemoRegistrador;
use Database\Seeders\Demo\DemoScenarioBuilder;
use Database\Seeders\Demo\DemoWorldBuilder;
use Database\Seeders\Demo\DemoWorldLoader;
use Database\Seeders\Demo\EncuestasPruebaSeeder;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * TF-AUT-23 y TF-AUT-24 — En producción no hay entornos de demo: los comandos, cada constructor
 * de mundos y cada seeder de demo se niegan sin crear nada, y la página «Entornos Demo» de
 * Filament no aparece, no se abre y sus acciones no hacen nada.
 */
class DemoEnProduccionTest extends TestCase
{
    use RefreshDatabase;

    private const TABLAS = ['users', 'profesionales', 'ciudadanos', 'centros', 'unidades_organizativas', 'demo_world_registros', 'usuario_rol'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PermisosSeeder::class, RolesSeeder::class]);
    }

    /** [negativo] Comandos, constructores y seeders de demo: con APP_ENV=production, error y nada creado. */
    #[Test]
    public function tf_aut_23_los_mundos_de_demo_se_niegan_en_produccion(): void
    {
        $mundoReset = (new DemoWorldLoader)->load('ci_minimo');
        $mundoAditivo = (new DemoWorldLoader)->load('demo_ciam');
        $this->app->detectEnvironment(fn () => 'production');
        $antes = $this->recuentos();

        $this->assertSame(1, Artisan::call('demo:load', ['--world' => 'demo_ciam']));
        $this->assertSame(1, Artisan::call('demo:reset', ['--world' => 'ci_minimo', '--no-interaction' => true]));

        $servicios = [
            'DemoWorldBuilder' => fn () => (new DemoWorldBuilder)->build($mundoReset),
            'DemoMundoAditivoBuilder' => fn () => (new DemoMundoAditivoBuilder(new DemoRegistrador('TEST_PROD')))->build($mundoAditivo),
            'DemoScenarioBuilder' => fn () => (new DemoScenarioBuilder)->buildScenarios($mundoReset['escenarios'], [], []),
            'DemoActividadBuilder' => fn () => (new DemoActividadBuilder)->buildActividades([['centro' => 'x', 'tipo' => 'x', 'nombre' => 'x', 'modo_acceso' => 'libre']], [], [], []),
            'DemoComunitariaBuilder' => fn () => (new DemoComunitariaBuilder(new DemoRegistrador('TEST_PROD')))->build([], new Centro, []),
            'CredencialesDemo' => fn () => app(CredencialesDemo::class)->para('alguien@demo.es'),
            'DemoCiamSeeder::run' => fn () => (new DemoCiamSeeder)->run(),
        ];
        foreach ([DemoCiamSeeder::class, DemoCiamConsentimientosSeeder::class, DemoCiamAgendaSemanaSeeder::class, ConsentimientosPruebaSeeder::class, EncuestasPruebaSeeder::class, AgendaCentroPruebaSeeder::class] as $seeder) {
            $servicios[class_basename($seeder)] = fn () => $this->artisan('db:seed', ['--class' => $seeder, '--force' => true])->run();
        }

        foreach ($servicios as $nombre => $llamada) {
            // fail() fuera del try: su excepción también es una RuntimeException
            $negativa = null;
            try {
                $llamada();
            } catch (RuntimeException $e) {
                $negativa = $e->getMessage();
            }
            $this->assertNotNull($negativa, "{$nombre} se ha ejecutado en producción");
            $this->assertStringContainsString('no se ejecuta en producción', $negativa, $nombre);
        }

        $this->assertSame($antes, $this->recuentos());
        $this->assertFileDoesNotExist(app(CredencialesDemo::class)->ruta());
    }

    /** [negativo] En producción, ni un adm_sistema la ve en el menú, la abre o lanza sus acciones. */
    #[Test]
    public function tf_aut_24_la_pagina_de_entornos_demo_no_existe_en_produccion(): void
    {
        $admin = $this->usuario('adm.sistema@vida360.test', 'adm_sistema');
        $this->actingAs($admin);
        $this->assertTrue(DemoWorldsPage::shouldRegisterNavigation(), 'Fuera de producción, adm_sistema la ve en el menú');
        $url = DemoWorldsPage::getUrl();
        $this->get($url)->assertOk();

        $this->app->detectEnvironment(fn () => 'production');
        $antes = $this->recuentos();

        $this->assertFalse(DemoWorldsPage::shouldRegisterNavigation());
        $this->assertFalse(DemoWorldsPage::canAccess());
        $this->get($url)->assertForbidden();
        Livewire::test(DemoWorldsPage::class)->assertForbidden();

        $this->assertSame($antes, $this->recuentos());
    }

    /** TF-MDO-07 — El backoffice conserva la carga aditiva y retira la acción de reset. */
    #[Test]
    public function tf_mdo_07_filament_no_ofrece_ni_registra_reset(): void
    {
        $this->actingAs($this->usuario('adm.sistema@vida360.test', 'adm_sistema'));
        $antes = $this->recuentos();

        Livewire::test(DemoWorldsPage::class)
            ->assertSee('Carga temporalmente deshabilitada')
            ->assertActionExists('cargar_demo_ciam')
            ->assertActionDoesNotExist('reset_ci_minimo')
            ->mountAction('reset_ci_minimo')
            ->assertActionNotMounted()
            ->mountAction('cargar_demo_ciam')
            ->assertActionMounted('cargar_demo_ciam');

        $this->assertSame($antes, $this->recuentos());
    }

    /** Fuera de producción, la acción se niega en el servidor a quien no tiene configuracion.acceder. [negativo] */
    #[Test]
    public function tf_aut_24_sin_configuracion_acceder_no_se_abre_ni_se_carga(): void
    {
        $this->actingAs($this->usuario('supervision@vida360.test', 'supervision'));
        $antes = $this->recuentos();

        $this->assertFalse(DemoWorldsPage::shouldRegisterNavigation() && DemoWorldsPage::canAccess());
        $this->get(DemoWorldsPage::getUrl())->assertForbidden();
        Livewire::test(DemoWorldsPage::class)->assertForbidden();

        $this->assertSame($antes, $this->recuentos());
    }

    private function usuario(string $email, string $rol): User
    {
        $usuario = User::factory()->create(['email' => $email, 'primer_acceso' => false]);
        $usuario->syncRoles([$rol]);

        return $usuario;
    }

    /** @return array<string, int> */
    private function recuentos(): array
    {
        return collect(self::TABLAS)->mapWithKeys(fn (string $tabla) => [$tabla => DB::table($tabla)->count()])->all();
    }
}
