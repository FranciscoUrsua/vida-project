<?php

namespace Modules\Agenda\Livewire\Citas;

use App\Exceptions\ActuacionNoPermitida;
use App\Models\Ciudadano;
use App\Support\FechaCorta;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use LogicException;
use Modules\Agenda\Enums\CanalSolicitudCita;
use Modules\Agenda\Enums\ModoAsignacionCita;
use Modules\Agenda\Livewire\Citas\Concerns\BuscaPersonas;
use Modules\Agenda\Livewire\Citas\Concerns\ConLayoutDeCitas;
use Modules\Agenda\Livewire\Citas\Concerns\FormularioSolicitudCita;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\SolicitudCita;
use Modules\Agenda\Services\Citas\BusquedaHuecosService;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Agenda\Services\Citas\PropuestaHueco;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Atencion\Models\RegistroAtencion;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Livewire\Concerns\VerificaRequisitos;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoVerificacion;

/**
 * Cita en ventanilla o por teléfono (docs/modulo-citas.md §3.2).
 *
 * Se busca a la persona, se eligen tipo, urgencia y destino, el sistema propone
 * huecos y quien atiende elige uno. Al confirmar, CitacionService::citarDirecto()
 * crea a la vez la solicitud y la cita, o ninguna. Si se llega desde un
 * registro de atención (`?atencion=`), la cita queda como su cita generada.
 *
 * @property-read Ciudadano|null $persona
 * @property-read Centro|null $centro
 * @property-read ResultadoVerificacion|null $requisitosCita
 */
class CitaDirectaPage extends Component
{
    use BuscaPersonas;
    use ConLayoutDeCitas;
    use FormularioSolicitudCita;
    use VerificaRequisitos;

    /** Persona a la que se da la cita. */
    #[Url(as: 'ciudadano', except: null)]
    public ?int $ciudadanoId = null;

    /** Registro de atención del que nace la cita, si lo hay. */
    #[Url(as: 'atencion', except: null)]
    public ?int $atencionId = null;

    /** Uno de `CanalSolicitudCita::deVentanilla()`. */
    public string $canal = 'presencial';

    /** @var list<array{slot_id: int, fecha: string, hora: string, profesional: string, modo: string, modo_valor: string}>|null */
    public ?array $propuestas = null;

    /** El centro no tiene agenda publicada en la ventana de la búsqueda (sin cuadrante ni slots). */
    public bool $sinAgenda = false;

    /**
     * Solo quien da citas en su centro.
     *
     * @throws AuthorizationException
     */
    public function mount(): void
    {
        // RN-15: sin centro no se cita (mismo mensaje que el servicio)
        if ($this->centro === null) {
            // 403 con el motivo de RN-15 a la vista (sin centro, o multicentro sin centro activo)
            throw new ActuacionNoPermitida(app(CentroDeUsuario::class)->motivoSinActuacion(auth()->user(), null));
        }
        Gate::authorize('verBandeja', [SolicitudCita::class, $this->centro]);

        // Sin referencia no se puede pedir para la referencia: por defecto, el primer libre
        $this->formSolicitud['destino'] = 'primer_libre';
    }

    /**
     * Canales de la ventanilla que se ofrecen al dar la cita.
     *
     * @return list<CanalSolicitudCita>
     */
    #[Computed]
    public function canalesVentanilla(): array
    {
        return CanalSolicitudCita::deVentanilla();
    }

    #[Computed]
    public function persona(): ?Ciudadano
    {
        return $this->ciudadanoId ? Ciudadano::withoutGlobalScopes()->with('documentoVigente')->find($this->ciudadanoId) : null;
    }

    /** Centro de quien da la cita. */
    #[Computed]
    public function centro(): ?Centro
    {
        return app(CentroDeUsuario::class)->centroActivo(Auth::user());
    }

    public function elegirPersona(int $ciudadanoId): void
    {
        $this->ciudadanoId = $ciudadanoId;
        $this->propuestas = null;
        $this->limpiarBusquedaPersona();
        unset($this->persona);
    }

    /** Vuelve a buscar a otra persona. */
    public function cambiarPersona(): void
    {
        $this->ciudadanoId = null;
        $this->propuestas = null;
        unset($this->persona);
    }

    /** Propone huecos con los datos del formulario (sin guardar nada). */
    public function buscarHuecos(): void
    {
        if ($this->persona === null) {
            return;
        }

        $borrador = app(SolicitudCitaService::class)->borrador($this->datos(), Auth::user());

        $this->sinAgenda = ! app(BusquedaHuecosService::class)->hayAgendaPublicada($borrador);

        $this->propuestas = app(BusquedaHuecosService::class)->buscar($borrador)
            ->map(fn (PropuestaHueco $p) => [
                'slot_id' => $p->slot->id,
                'fecha' => FechaCorta::de($p->slot->fecha, 'ddd D MMM YYYY'),
                'hora' => substr((string) $p->slot->hora_inicio, 0, 5),
                'profesional' => $p->profesional->nombre_completo,
                'modo' => $p->modo->label(),
                'modo_valor' => $p->modo->value,
            ])
            ->all();
    }

    /** Requisitos de dar cita a la persona en el centro de la solicitud, con los huecos ya propuestos (consentimientos, §7.3). */
    #[Computed]
    public function requisitosCita(): ?ResultadoVerificacion
    {
        if ($this->propuestas === null || $this->propuestas === [] || $this->centro === null) {
            return null;
        }

        return $this->previaRequisitos(new ContextoAccion(AccionRequisito::DarCita, $this->centro, Auth::user()), $this->persona);
    }

    /** Da la cita en el hueco elegido: solicitud y cita a la vez, o ninguna. */
    public function citar(int $slotId): void
    {
        $propuesta = collect($this->propuestas ?? [])->firstWhere('slot_id', $slotId);

        if ($propuesta === null || $this->persona === null) {
            return;
        }

        try {
            $cita = $this->conRequisitos(fn (?string $justificacion) => app(CitacionService::class)->citarDirecto(
                $this->datos(),
                Slot::findOrFail($slotId),
                ModoAsignacionCita::from($propuesta['modo_valor']),
                Auth::user(),
                $justificacion,
            ));
        } catch (LogicException|InvalidArgumentException $e) {
            $this->addError('citar', $e->getMessage().' Vuelve a buscar huecos.');
            $this->propuestas = null;

            return;
        }

        if ($cita === null) {
            return;
        }

        $this->anotarEnAtencion($cita->id);

        session()->flash('aviso-cita', 'Cita dada.');
        $this->redirectRoute('agenda.citas.show', $cita, navigate: true);
    }

    public function render(): View
    {
        return $this->vistaConLayout('agenda::livewire.citas.cita-directa-page');
    }

    protected function centroDeLaSolicitud(): ?Centro
    {
        return $this->centro;
    }

    /**
     * Datos de la solicitud para el servicio.
     *
     * @return array<string, mixed>
     */
    private function datos(): array
    {
        $canal = CanalSolicitudCita::desdeVentanilla($this->canal);

        return $this->datosSolicitud((int) $this->ciudadanoId, $this->centro->id, $canal->value);
    }

    /**
     * Si la cita nace de un registro de atención de la misma persona, queda
     * como su cita generada (distinta de la cita que el registro atiende).
     */
    private function anotarEnAtencion(int $citaId): void
    {
        if ($this->atencionId === null) {
            return;
        }

        RegistroAtencion::whereKey($this->atencionId)
            ->where('ciudadano_id', $this->ciudadanoId)
            ->whereNull('cita_generada_id')
            ->first()
            ?->update(['cita_generada_id' => $citaId]);
    }
}
