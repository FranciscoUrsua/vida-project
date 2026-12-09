<?php

namespace Modules\Agenda\Tests\Feature\AgendaCentro;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Agenda\Enums\AccionCitaEvento;
use Modules\Agenda\Enums\CanalCitaEvento;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\ModoAsignacionCita;
use Modules\Agenda\Jobs\CitaCierreJob;
use Modules\Agenda\Livewire\Citas\AgendaCentroPage;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CitaEvento;
use Modules\Agenda\Services\Citas\AvisosCitas;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Agenda\Services\Citas\RegistroEventosCita;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Agenda\Tests\Concerns\AgendaCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P7: `cita_eventos` guarda el canal real de cada acción; sin canal conocido,
 * interno (TF-CIE-11 y 12).
 */
class CanalHistorialTest extends TestCase
{
    use AgendaCentroTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAgendaCentro();
    }

    /** TF-CIE-11 — Dar, reprogramar y cancelar una cita por teléfono desde la Agenda del centro deja `telefonico` en cada evento. [negativo] */
    #[Test]
    public function tf_cie_11_canal_en_el_historial(): void
    {
        $hueco = $this->slotDe($this->tsr, '2026-10-12', '09:00');
        $this->pagina($this->consulta, '2026-10-12')
            ->call('elegirHueco', $hueco->id)
            ->call('elegirPersonaDar', $this->juan->id)
            ->set('dar.tipo_cita_id', (string) $this->tipoInformacion->id)
            ->set('dar.canal', 'telefonico')
            ->call('confirmarDar')
            ->assertHasNoErrors();
        $dada = Cita::where('slot_id', $hueco->id)->sole();
        $this->assertSame([CanalCitaEvento::Telefonico], $this->canales($dada, AccionCitaEvento::CitaCreada));

        $destino = $this->slotDe($this->tsr, '2026-10-13', '11:00');
        $this->pagina($this->consulta, '2026-10-12')
            ->call('abrirCita', $dada->id)
            ->call('empezarModoMover', $dada->id)
            ->call('elegirHueco', $destino->id)
            ->set('mover.canal', 'telefonico')
            ->call('confirmarReprogramar')
            ->assertHasNoErrors();
        $nueva = Cita::where('slot_id', $destino->id)->where('estado', EstadoCita::Confirmada)->sole();
        $this->assertSame([CanalCitaEvento::Telefonico], $this->canales($dada, AccionCitaEvento::CitaReprogramada));
        $this->assertSame([CanalCitaEvento::Telefonico], $this->canales($nueva, AccionCitaEvento::CitaReprogramada));

        $this->pagina($this->consulta, '2026-10-13')
            ->call('abrirCancelar', $nueva->id)
            ->set('cancelacion.canal', 'telefonico')
            ->set('cancelacion.motivo', 'Llama para anularla')
            ->call('confirmarCancelar')
            ->assertHasNoErrors();
        $this->assertSame([CanalCitaEvento::Telefonico], $this->canales($nueva, AccionCitaEvento::CitaCancelada));

        // [negativo] Un canal que no es de las pantallas se rechaza
        $this->pagina($this->consulta, '2026-10-07')
            ->call('abrirCancelar', $this->citaFutura->id)
            ->set('cancelacion.canal', 'api')
            ->set('cancelacion.motivo', 'Prueba')
            ->call('confirmarCancelar')
            ->assertHasErrors('cancelacion.canal');
    }

    /** TF-CIE-12 — Una acción automática (y citar desde la bandeja, DS-2026-12-09-08) deja `interno`. */
    #[Test]
    public function tf_cie_12_canal_interno_por_defecto(): void
    {
        Carbon::setTestNow('2026-10-07 12:00:00');
        app(CitaCierreJob::class)->handle(app(RegistroEventosCita::class), app(AvisosCitas::class));
        $this->assertSame([CanalCitaEvento::Interno], $this->canales($this->citaFutura, AccionCitaEvento::MarcadaPendienteCierre));

        $solicitud = app(SolicitudCitaService::class)->crear([
            'ciudadano_id' => $this->juan->id, 'centro_id' => $this->centro->id, 'tipo_cita_id' => $this->tipoInformacion->id,
            'urgencia' => 'ordinaria', 'destino' => 'profesional_concreto', 'profesional_destino_id' => $this->tsr->id, 'canal' => 'telefonico',
        ], $this->consulta);
        $cita = app(CitacionService::class)->citar($solicitud, $this->slotDe($this->tsr, '2026-10-12', '11:00'), ModoAsignacionCita::ProfesionalConcreto, $this->consulta);
        $this->assertSame([CanalCitaEvento::Interno], $this->canales($cita, AccionCitaEvento::CitaCreada));
    }

    /**
     * @return list<CanalCitaEvento|null>
     */
    private function canales(Cita $cita, AccionCitaEvento $accion): array
    {
        return CitaEvento::where('cita_id', $cita->id)->where('accion', $accion->value)->get()->pluck('canal')->all();
    }

    /**
     * @return Testable<AgendaCentroPage>
     */
    private function pagina(User $usuario, string $fecha): Testable
    {
        return Livewire::actingAs($usuario)->withQueryParams(['fecha' => $fecha])->test(AgendaCentroPage::class);
    }
}
