<?php

namespace Modules\Intervencion\Http\Livewire;

use App\Models\HistoriaSocial;
use App\Services\AccesoExpediente;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Centro\Models\Prescripcion;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\PrescripcionService;

/**
 * Recursos prescritos en curso de la persona en la Historia Social: la banda con cada recurso, la
 * modal de resumen y la cancelación motivada (U2; páginas grandes, fase 5).
 *
 * La página ya auditó la apertura del expediente: el componente autoriza la historia en cada
 * petición sin registrar otra lectura (PG-3). Cancelar es una actuación: exige la policy `cancel`
 * de la prescripción y poder actuar en el centro (RN-15, U2.2); la plaza, la lista de espera y la
 * inscripción las resuelve `PrescripcionService::cancelar()`.
 *
 * @property-read HistoriaSocial $historia
 * @property-read Collection<int, Prescripcion> $prescripcionesActivas
 * @property-read Prescripcion|null $prescripcionAbierta
 * @property-read bool $modoLectura
 */
class PrescripcionesHistoria extends Component
{
    /** Historia Social de la persona. */
    #[Locked]
    public int $historiaId;

    /** Prescripción abierta en la modal de resumen (U2). */
    public ?int $prescripcionAbiertaId = null;

    /** Formulario de cancelación visible en la modal (U2.1). */
    public bool $cancelandoPrescripcion = false;

    /** Motivo de la cancelación (U2.1). */
    public string $motivoCancelacion = '';

    /**
     * Historia que la página ya autorizó en esta petición (solo el primer pintado; no se serializa).
     */
    protected ?HistoriaSocial $historiaAutorizada = null;

    /**
     * Toma la historia autorizada por la página (o la autoriza aquí, 403 sin acceso).
     *
     * @param HistoriaSocial|null $historia Historia autorizada por la página en esta petición.
     *
     * @return void
     */
    public function mount(?HistoriaSocial $historia = null): void
    {
        // Sin la página delante (montaje directo) se autoriza aquí: 403 si no la puede leer
        $this->historiaAutorizada = $historia?->id === $this->historiaId
            ? $historia
            : app(AccesoExpediente::class)->historia(Auth::user(), $this->historiaId, registrar: false);
    }

    /**
     * Historia Social autorizada por la policy en cada petición, sin anotar otra lectura (PG-3).
     *
     * @return HistoriaSocial
     */
    #[Computed]
    public function historia(): HistoriaSocial
    {
        return $this->historiaAutorizada
            ?? app(AccesoExpediente::class)->historia(Auth::user(), $this->historiaId, registrar: false);
    }

    /**
     * Modo lectura (R1): sin centro no se ofrece cancelar.
     *
     * @return bool
     */
    #[Computed]
    public function modoLectura(): bool
    {
        return app(CentroDeUsuario::class)->sinCentro(Auth::user());
    }

    /**
     * Prescripciones en curso de la persona (pendiente, en lista de espera, asignada, activa), con lo
     * necesario para el nombre del recurso y la modal de resumen cargado de una vez.
     *
     * @return Collection<int, Prescripcion>
     */
    #[Computed]
    public function prescripcionesActivas(): Collection
    {
        if ($this->historia->estado === 'cerrada') {
            return collect();
        }

        return Prescripcion::where('ciudadano_id', $this->historia->ciudadano_id)
            ->enCurso()
            ->with([
                'prestacion',
                'sesionActividad.actividad.centro',
                'coleccionPlazas.centro',
                'plaza',
                'listaEspera',
                'planIntervencion.tipoPlan',
                'compromiso.prestacion',
                'profesional',
            ])
            ->orderByDesc('fecha_prescripcion')
            ->get();
    }

    /**
     * Prescripción abierta en la modal de resumen, si la hay (U2).
     *
     * @return Prescripcion|null
     */
    #[Computed]
    public function prescripcionAbierta(): ?Prescripcion
    {
        return $this->prescripcionAbiertaId === null
            ? null
            : $this->prescripcionesActivas->firstWhere('id', $this->prescripcionAbiertaId);
    }

    /**
     * Vuelve a leer la banda tras prescribir un recurso desde la modal de prescripción.
     *
     * @return void
     */
    #[On('prescripcion-creada')]
    public function refrescar(): void
    {
        unset($this->prescripcionesActivas, $this->prescripcionAbierta);
    }

    /**
     * Abre la modal de resumen de una prescripción de la banda (U2).
     *
     * @param int $prescripcionId
     *
     * @return void
     */
    public function verPrescripcion(int $prescripcionId): void
    {
        $this->cerrarPrescripcion();

        if ($this->prescripcionesActivas->firstWhere('id', $prescripcionId) !== null) {
            $this->prescripcionAbiertaId = $prescripcionId;
        }
    }

    /**
     * Cierra la modal de resumen y descarta el formulario de cancelación.
     *
     * @return void
     */
    public function cerrarPrescripcion(): void
    {
        $this->prescripcionAbiertaId = null;
        $this->cancelandoPrescripcion = false;
        $this->motivoCancelacion = '';
        $this->resetValidation('motivoCancelacion');
        unset($this->prescripcionAbierta);
    }

    /**
     * Muestra el formulario de cancelación en la modal (U2.1), si el usuario puede cancelar.
     *
     * @return void
     *
     * @throws AuthorizationException
     */
    public function iniciarCancelacionPrescripcion(): void
    {
        $prescripcion = $this->prescripcionAbierta;

        if ($prescripcion === null) {
            return;
        }

        Gate::authorize('cancel', $prescripcion);
        $this->cancelandoPrescripcion = true;
    }

    /**
     * Cancela la prescripción abierta con un motivo obligatorio (U2.1). Es una actuación: exige la
     * policy y RN-15 (U2.2).
     *
     * @return void
     *
     * @throws AuthorizationException Si el usuario no puede cancelarla.
     */
    public function cancelarPrescripcion(): void
    {
        $prescripcion = $this->prescripcionAbiertaId === null
            ? null
            : Prescripcion::where('ciudadano_id', $this->historia->ciudadano_id)->enCurso()->find($this->prescripcionAbiertaId);

        if ($prescripcion === null) {
            $this->cerrarPrescripcion();

            return;
        }

        Gate::authorize('cancel', $prescripcion);
        app(CentroDeUsuario::class)->exigirActuacion(Auth::user());

        $this->validate(
            ['motivoCancelacion' => ['required', 'string', 'min:10', 'max:1000']],
            [
                'motivoCancelacion.required' => 'Indica el motivo de la cancelación.',
                'motivoCancelacion.min' => 'El motivo tiene que tener al menos 10 caracteres.',
            ],
        );

        app(PrescripcionService::class)->cancelar($prescripcion, trim($this->motivoCancelacion));

        $this->cerrarPrescripcion();
        unset($this->prescripcionesActivas);
        $this->dispatch('actuacion-registrada');
    }

    /**
     * Renderiza el componente.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.prescripciones-historia');
    }
}
