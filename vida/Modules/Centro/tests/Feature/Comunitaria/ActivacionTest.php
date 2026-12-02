<?php

namespace Modules\Centro\Tests\Feature\Comunitaria;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Centro\Services\TipoCentro\CentroService;
use Modules\Comunitaria\Services\ReunionComunitariaService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use Modules\Supervision\Http\Livewire\ConfiguracionCentroPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo A — Activación del módulo en el centro (TF-COM-01, 02, 04 y 45). Propiedad heredable del
 * tipo que la supervisión adscrita al centro personaliza en Supervisión → Configuración
 * (DS-2026-12-01-15 y 18).
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md
 */
class ActivacionTest extends TestCase
{
    use ComunitariaTestSetup;
    use RefreshDatabase;

    /**
     * Escenario de intervención comunitaria.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarComunitaria();
    }

    /** TF-COM-01 — Heredado del tipo: activo en el CIAM e inactivo en el CSS; la configuración lo muestra. */
    #[Test]
    public function tf_com_01_valor_heredado_del_tipo(): void
    {
        $this->assertTrue($this->ciamVallecas->tieneComunitaria());
        $this->assertFalse($this->cssNorte->tieneComunitaria());

        Livewire::actingAs($this->directoraVallecas)->test(ConfiguracionCentroPage::class)
            ->assertSet('comunitariaActiva', true)
            ->assertSee('Intervención comunitaria')
            ->assertSee('Heredado del tipo')
            // El 30 de ida es el valor efectivo, heredado del tipo (DS-2026-12-02-06)
            ->assertSet('parametros.desplazamiento_ida_defecto_min', 30);
    }

    /** TF-COM-02 — La supervisión del CSS la activa y vuelve al valor del tipo; el TS no la cambia. [negativo] */
    #[Test]
    public function tf_com_02_la_supervision_la_cambia(): void
    {
        Livewire::actingAs($this->supNorte)->test(ConfiguracionCentroPage::class)
            ->assertSet('comunitariaActiva', false)
            ->set('comunitariaActiva', true)
            ->call('guardarComunitaria')
            ->assertHasNoErrors()
            ->assertSee('Personalizado');
        $this->assertTrue($this->cssNorte->fresh()->tieneComunitaria());
        $this->assertTrue($this->cssNorte->fresh()->intervencion_comunitaria);

        Livewire::actingAs($this->supNorte)->test(ConfiguracionCentroPage::class)->call('volverComunitariaAlTipo');
        $this->assertNull($this->cssNorte->fresh()->intervencion_comunitaria);
        $this->assertFalse($this->cssNorte->fresh()->tieneComunitaria());

        // [negativo] El TS del centro no puede, ni por la pantalla ni por el servicio
        Livewire::actingAs($this->tsNorte)->test(ConfiguracionCentroPage::class)
            ->assertDontSee('Guardar intervención comunitaria')
            ->call('guardarComunitaria')
            ->assertForbidden();
        $this->expectException(AuthorizationException::class);
        app(CentroService::class)->actualizar($this->cssNorte, ['intervencion_comunitaria' => true], $this->tsNorte);
    }

    /** TF-COM-04 — Desactivar no borra: la reunión futura sigue y sigue bloqueando; al reactivar, se gestiona de nuevo. */
    #[Test]
    public function tf_com_04_desactivar_no_borra(): void
    {
        $reunion = app(ReunionComunitariaService::class)->programar($this->vinculoMesa, $this->datosReunion(), $this->directoraVallecas)->registro;

        Livewire::actingAs($this->directoraVallecas)->test(ConfiguracionCentroPage::class)
            ->set('comunitariaActiva', false)->call('guardarComunitaria')->assertHasNoErrors();

        $this->assertFalse($this->ciamVallecas->fresh()->tieneComunitaria());
        $this->assertSame('programado', $reunion->evento->fresh()->estado);
        $this->assertSame(['12:00', '12:30'], $this->horasEn($this->psicologaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento));
        $this->assertFalse($this->directoraVallecas->can('update', $reunion->fresh()), 'Sin módulo no se edita');

        Livewire::actingAs($this->directoraVallecas)->test(ConfiguracionCentroPage::class)->call('volverComunitariaAlTipo');
        $this->assertTrue($this->directoraVallecas->can('update', $reunion->fresh()));
    }

    /** TF-COM-45 — La supervisión del CSS no cambia el módulo ni los desplazamientos del CIAM. [negativo] */
    #[Test]
    public function tf_com_45_configuracion_solo_del_propio_centro(): void
    {
        foreach ([['intervencion_comunitaria' => false], ['desplazamiento_ida_defecto_min' => 10]] as $cambio) {
            try {
                app(CentroService::class)->actualizar($this->ciamVallecas, $cambio, $this->supNorte);
                $this->fail('La supervisión de otro centro no configura el CIAM');
            } catch (AuthorizationException) {
            }
        }
        $this->assertTrue($this->ciamVallecas->fresh()->tieneComunitaria());
        $this->assertNull($this->ciamVallecas->fresh()->desplazamiento_ida_defecto_min, 'Sigue heredando del tipo');
        $this->assertSame(30, app(ConfiguracionEfectivaCentro::class)->desplazamientoIdaDefecto($this->ciamVallecas->fresh()));
    }
}
