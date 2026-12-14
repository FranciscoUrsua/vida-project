<?php

namespace Modules\Agenda\Tests\Feature\AgendaCentro;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Enums\CanalCitaEvento;
use Modules\Agenda\Enums\CanalSolicitudCita;
use Modules\Agenda\Livewire\Citas\AgendaCentroPage;
use Modules\Agenda\Livewire\Citas\CitaPage;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Tests\Concerns\AgendaCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-CIE-41 — Los canales de los formularios de la cita salen de `CanalCitaEvento::deFormulario()`:
 * lo que se ofrece y lo que se acepta es lo mismo (calidad del 9 y 10 dic, tarea 4).
 */
class CanalesFormularioTest extends TestCase
{
    use AgendaCentroTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAgendaCentro();
    }

    /** TF-CIE-41 — En la cita, reprogramar y cancelar ofrecen los canales del enum, con su etiqueta, y rechazan los demás. [negativo] */
    #[Test]
    public function tf_cie_41_la_cita_ofrece_y_acepta_los_canales_del_enum(): void
    {
        $this->assertSame(['presencial', 'telefonico', 'interno'], array_column(CanalCitaEvento::deFormulario(), 'value'));
        $this->assertSame('Sin la persona', CanalCitaEvento::Interno->etiquetaFormulario());
        $this->assertSame('Teléfono', CanalCitaEvento::Telefonico->etiquetaFormulario());

        $pagina = Livewire::actingAs($this->consulta)->test(CitaPage::class, ['cita' => $this->citaFutura]);

        foreach (['reprogramar', 'cancelar'] as $accion) {
            $pagina->call('abrir', $accion);
            foreach (CanalCitaEvento::deFormulario() as $canal) {
                $pagina->assertSeeHtml('<option value="'.$canal->value.'">'.e($canal->etiquetaFormulario()).'</option>');
            }
            $pagina->assertDontSeeHtml('<option value="api">');
        }

        // [negativo] Un canal que no ofrece el formulario no se acepta
        $pagina->set('formCancelar.canal', CanalCitaEvento::Api->value)
            ->set('formCancelar.motivo', 'Prueba')
            ->call('cancelar')
            ->assertHasErrors('formCancelar.canal');
        $pagina->call('abrir', 'reprogramar')
            ->set('formReprogramar.canal', CanalCitaEvento::Api->value)
            ->set('formReprogramar.motivo', 'Prueba')
            ->call('reprogramar', $this->citaFutura->slot_id)
            ->assertHasErrors('formReprogramar.canal');
    }

    /** TF-CIE-41 — En la agenda del centro, cancelar ofrece los mismos canales como radios. */
    #[Test]
    public function tf_cie_41_la_agenda_del_centro_ofrece_los_canales_del_enum(): void
    {
        $pagina = Livewire::actingAs($this->consulta)->withQueryParams(['fecha' => '2026-10-07'])->test(AgendaCentroPage::class)
            ->call('abrirCancelar', $this->citaFutura->id);

        foreach (CanalCitaEvento::deFormulario() as $canal) {
            $pagina->assertSeeHtml('id="cancelar-canal-'.$canal->value.'" value="'.$canal->value.'"')
                ->assertSeeHtml('for="cancelar-canal-'.$canal->value.'">'.e($canal->etiquetaFormulario()).'</label>');
        }
        $pagina->assertDontSeeHtml('value="api"');
    }

    /** TF-CIE-41 (4.2) — Dar cita ofrece los canales de ventanilla y deja el elegido en la solicitud; otro se rechaza. [negativo] */
    #[Test]
    public function tf_cie_41_dar_cita_ofrece_los_canales_de_ventanilla(): void
    {
        $this->assertSame(['presencial', 'telefonico'], array_column(CanalSolicitudCita::deVentanilla(), 'value'));
        $this->assertSame(CanalSolicitudCita::Presencial, CanalSolicitudCita::desdeVentanilla(null));

        $hueco = $this->slotDe($this->tsr, '2026-10-12', '09:00');
        $pagina = Livewire::actingAs($this->consulta)->withQueryParams(['fecha' => '2026-10-12'])->test(AgendaCentroPage::class)
            ->call('elegirHueco', $hueco->id)
            ->call('elegirPersonaDar', $this->juan->id)
            ->set('dar.tipo_cita_id', (string) $this->tipoInformacion->id);
        foreach (CanalSolicitudCita::deVentanilla() as $canal) {
            $pagina->assertSeeHtml('for="dar-canal-'.$canal->value.'">'.e($canal->label()).'</label>');
        }
        $pagina->assertDontSeeHtml('id="dar-canal-interno"');

        // [negativo] Sin la persona no se da una cita en ventanilla
        $pagina->set('dar.canal', CanalSolicitudCita::Interno->value)->call('confirmarDar')->assertHasErrors('dar.canal');

        $pagina->set('dar.canal', CanalSolicitudCita::Telefonico->value)->call('confirmarDar')->assertHasNoErrors();
        $this->assertSame(CanalSolicitudCita::Telefonico, Cita::where('slot_id', $hueco->id)->sole()->solicitud?->canal);
    }
}
