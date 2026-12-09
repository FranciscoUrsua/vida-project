<?php

namespace Modules\Supervision\Tests\Feature\Cierre;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Enums\ModoAgenda;
use Modules\Centro\Models\TipoCentro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Centro\Services\TipoCentro\TipoCentroService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use Modules\Organizacion\Services\ConfiguracionService;
use Modules\Supervision\Http\Livewire\ConfiguracionCentroPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P1: modo de agenda del tipo de centro y umbrales del panel por centro, editados
 * con la regla de D-1 (TF-CIE-01 a 04).
 */
class ConfiguracionCentroTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    private const MIGRACION = 'database/migrations/2026_12_09_100001_modo_agenda_en_tipo_y_umbrales_por_centro.php';

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
        app(ConfiguracionService::class)->set('umbral_ratio_carga', 5);
        app(ConfiguracionService::class)->set('umbral_espera_dias', 14);
    }

    /** TF-CIE-01 — La supervisión del centro A cambia un umbral; el centro B conserva el suyo y el global no cambia. [negativo] */
    #[Test]
    public function tf_cie_01_umbrales_por_centro(): void
    {
        Livewire::actingAs($this->supNorte)->test(ConfiguracionCentroPage::class)
            ->assertSet('umbralRatio', 5.0)
            ->set('umbralRatio', 8.5)
            ->set('umbralEsperaDias', 30)
            ->call('guardar')
            ->assertHasNoErrors();

        $config = app(ConfiguracionEfectivaCentro::class);
        $this->assertSame(8.5, $config->umbralRatioCarga($this->cssNorte->fresh()));
        $this->assertSame(30, $config->umbralEsperaDias($this->cssNorte->fresh()));

        // [negativo] Otro centro sigue con el valor global, que no se ha tocado
        $this->assertSame(5.0, $config->umbralRatioCarga($this->ciamVallecas->fresh()));
        $this->assertSame(14, $config->umbralEsperaDias($this->ciamVallecas->fresh()));
        $this->assertEquals(5, app(ConfiguracionService::class)->get('umbral_ratio_carga'));
        $this->assertEquals(14, app(ConfiguracionService::class)->get('umbral_espera_dias'));

        Livewire::actingAs($this->directoraVallecas)->test(ConfiguracionCentroPage::class)->assertSet('umbralRatio', 5.0);
        Livewire::actingAs($this->supNorte)->test(ConfiguracionCentroPage::class)->assertSet('umbralRatio', 8.5);
    }

    /** TF-CIE-02 — Cambiar el modo en un tipo de centro afecta a sus centros y no a los de otro tipo; la página solo lo muestra. */
    #[Test]
    public function tf_cie_02_modo_de_agenda_del_tipo(): void
    {
        app(TipoCentroService::class)->actualizar($this->tipoCiam, ['modo_agenda' => ModoAgenda::Basico->value], $this->admin);

        $config = app(ConfiguracionEfectivaCentro::class);
        $this->assertSame(ModoAgenda::Basico, $config->modoAgenda($this->ciamVallecas->fresh()));
        $this->assertSame(ModoAgenda::Basico, $config->modoAgenda($this->ciamUsera->fresh()));
        $this->assertSame(ModoAgenda::Estandar, $config->modoAgenda($this->cssNorte->fresh()));

        Livewire::actingAs($this->directoraVallecas)->test(ConfiguracionCentroPage::class)
            ->assertSee(ModoAgenda::Basico->label())
            ->assertSee('Lo fija el tipo de centro')
            ->assertDontSeeHtml('wire:model.live="modoAgenda"');
    }

    /** TF-CIE-03 — Una supervisión de UO superior, no adscrita al centro, no guarda su configuración (regla de D-1). [negativo] */
    #[Test]
    public function tf_cie_03_configuracion_con_la_regla_de_d1(): void
    {
        $centro = app(CentroDeUsuario::class)->centroSupervisado($this->coordIgualdad);
        $this->assertNotNull($centro, 'La supervisión superior supervisa algún centro de su ámbito.');

        Livewire::actingAs($this->coordIgualdad)->test(ConfiguracionCentroPage::class)
            ->assertDontSee('Guardar cambios')
            ->set('umbralRatio', 50)
            ->call('guardar')
            ->assertForbidden();

        $this->assertNull($centro->fresh()->umbral_ratio_carga);
        $this->assertEquals(5, app(ConfiguracionService::class)->get('umbral_ratio_carga'));
    }

    /** TF-CIE-04 — La migración deja en todos los tipos el modo global anterior y retira el valor global. */
    #[Test]
    public function tf_cie_04_migracion_del_modo(): void
    {
        $migracion = require base_path(self::MIGRACION);
        $migracion->down();
        app(ConfiguracionService::class)->set('modo_agenda', 'avanzado');

        $migracion->up();

        $this->assertGreaterThan(1, TipoCentro::count());
        foreach (TipoCentro::all() as $tipo) {
            $this->assertSame(ModoAgenda::Avanzado, $tipo->modo_agenda, $tipo->codigo);
        }
        $this->assertNull(app(ConfiguracionService::class)->get('modo_agenda'));
    }
}
