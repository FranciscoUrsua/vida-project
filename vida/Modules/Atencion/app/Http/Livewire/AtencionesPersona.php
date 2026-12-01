<?php

namespace Modules\Atencion\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\User;
use App\Services\AccesoExpediente;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Agenda\Livewire\Citas\Concerns\VinculaCita;
use Modules\Atencion\Models\RegistroAtencion;
use Modules\Atencion\Services\RegistroAtencionService;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;

/**
 * Atenciones de una persona en su ficha: historial y registro de una atención nueva con la cita
 * propuesta (páginas grandes, fase 5; antes, en `FichaCiudadanoPage`).
 *
 * La ficha ya auditó la apertura: el componente autoriza a la persona en cada petición con
 * `AccesoExpediente` sin registrar otra lectura (PG-3). Escribe solo por `RegistroAtencionService`.
 * La ficha abre el formulario con el evento `abrir-atencion` (botón «Nueva atención» de su cabecera).
 *
 * @property-read Ciudadano $ciudadano
 * @property-read Collection<int, RegistroAtencion> $historialAtenciones
 * @property-read bool $puedeCrearAtencion
 * @property-read bool $puedeDarCita
 * @property-read bool $puedeElegirTipo
 */
class AtencionesPersona extends Component
{
    use VinculaCita;

    /** Persona atendida. */
    #[Locked]
    public int $ciudadanoId;

    /** Si el formulario de nueva atención está abierto. */
    public bool $modalAtencionAbierto = false;

    /** Tipo de atención: información u orientación, o contacto. */
    public string $atencionTipo = 'informacion';

    /** Fecha de la atención (Y-m-d). */
    public string $atencionFecha = '';

    /** Prestación sobre la que se atiende, si la hay. */
    public ?int $atencionPrestacionId = null;

    /** Qué solicita o comunica la persona. */
    public string $atencionDemanda = '';

    /** Qué se le informa, orienta o tramita. */
    public string $atencionRespuesta = '';

    /** Aviso tras registrar una atención. */
    public string $atencionMensaje = '';

    /** Última atención registrada aquí, para dar cita desde ella. */
    public ?int $ultimaAtencionId = null;

    /**
     * Persona que la ficha ya autorizó en esta petición (solo el primer pintado; no se serializa).
     */
    protected ?Ciudadano $titularAutorizado = null;

    /**
     * Si el usuario puede registrar atenciones: permiso `atencion.crear` y algún centro (R1). La
     * ficha lo usa para su botón «Nueva atención».
     *
     * @param User $usuario
     *
     * @return bool
     */
    public static function puedeCrear(User $usuario): bool
    {
        return $usuario->can('atencion.crear') && ! app(CentroDeUsuario::class)->sinCentro($usuario);
    }

    /**
     * Recibe la persona autorizada por la ficha y, si se entra desde «Atender» en la agenda
     * (?cita=), abre el registro con la cita propuesta.
     *
     * @param Ciudadano|null $titular Persona autorizada por la ficha en esta petición.
     *
     * @return void
     */
    public function mount(?Ciudadano $titular = null): void
    {
        // Sin la ficha delante (montaje directo) se autoriza aquí: 403 si no la puede leer
        $this->titularAutorizado = $titular?->id === $this->ciudadanoId
            ? $titular
            : app(AccesoExpediente::class)->ciudadano(Auth::user(), $this->ciudadanoId, registrar: false);

        if ($this->citaPedida !== null && $this->puedeCrearAtencion && $this->citaVinculable !== null) {
            $this->abrirModalAtencion();
        }
    }

    /**
     * Persona autorizada por la policy en cada petición, sin anotar otra lectura (PG-3).
     *
     * @return Ciudadano
     */
    #[Computed]
    public function ciudadano(): Ciudadano
    {
        return $this->titularAutorizado
            ?? app(AccesoExpediente::class)->ciudadano(Auth::user(), $this->ciudadanoId, registrar: false);
    }

    /**
     * Si el usuario elige el tipo de atención en el formulario (RegistroAtencionPolicy::elegirTipo).
     *
     * @return bool
     */
    #[Computed]
    public function puedeElegirTipo(): bool
    {
        return Gate::allows('elegirTipo', RegistroAtencion::class);
    }

    /**
     * Atenciones de la persona, de la más reciente a la más antigua.
     *
     * @return Collection<int, RegistroAtencion>
     */
    #[Computed]
    public function historialAtenciones(): Collection
    {
        return $this->ciudadano
            ->registrosAtencion()
            ->with(['profesional.profesional', 'prestacion'])
            ->get();
    }

    /**
     * Si el usuario puede registrar una atención nueva.
     *
     * @return bool
     */
    #[Computed]
    public function puedeCrearAtencion(): bool
    {
        return self::puedeCrear(Auth::user());
    }

    /**
     * Si el usuario da citas: tras registrar una atención se le ofrece dar cita (queda como cita
     * generada del registro).
     *
     * @return bool
     */
    #[Computed]
    public function puedeDarCita(): bool
    {
        return Auth::user()->can('citas.gestionar') || Auth::user()->can('citas.supervisar');
    }

    /**
     * Abre el formulario de nueva atención con los valores por defecto. RN-15 se exige al abrirlo,
     * no solo al guardar (R1).
     *
     * @return void
     *
     * @throws DomainException Con el mensaje de RN-15.
     */
    #[On('abrir-atencion')]
    public function abrirModalAtencion(): void
    {
        app(CentroDeUsuario::class)->exigirActuacion(Auth::user(), $this->centroDeLaAtencion());
        $this->modalAtencionAbierto = true;
        $this->atencionFecha = now()->toDateString();
        $this->atencionTipo = 'informacion';
        $this->atencionDemanda = '';
        $this->atencionRespuesta = '';
        $this->atencionPrestacionId = null;
        $this->atencionMensaje = '';
    }

    /**
     * Cierra el formulario de nueva atención.
     *
     * @return void
     */
    public function cerrarModalAtencion(): void
    {
        $this->modalAtencionAbierto = false;
    }

    /**
     * Valida y registra la atención. Si el usuario no puede actuar en el centro (RN-15), deja el
     * motivo en el error `atencion` sin cerrar el formulario.
     *
     * @return void
     */
    public function guardarAtencion(): void
    {
        // 403 antes que los errores del formulario (el servicio lo vuelve a exigir)
        Gate::authorize('create', RegistroAtencion::class);

        $this->validate([
            'atencionTipo' => ['required', Rule::in(['informacion', 'contacto'])],
            'atencionFecha' => 'required|date|before_or_equal:today',
            'atencionDemanda' => 'required|string|min:5|max:2000',
            'atencionRespuesta' => 'nullable|string|max:2000',
        ], [
            'atencionFecha.required' => 'La fecha es obligatoria.',
            'atencionFecha.before_or_equal' => 'La fecha no puede ser futura.',
            'atencionDemanda.required' => 'La demanda es obligatoria.',
            'atencionDemanda.min' => 'Describe la demanda con al menos 5 caracteres.',
        ]);

        try {
            $registro = app(RegistroAtencionService::class)->registrar($this->ciudadanoId, Auth::user(), [
                'tipo' => $this->atencionTipo,
                'fecha' => $this->atencionFecha,
                'prestacion_id' => $this->atencionPrestacionId,
                'demanda' => $this->atencionDemanda,
                'respuesta' => $this->atencionRespuesta,
            ], $this->citaParaVincular());
        } catch (DomainException $e) {
            // RN-15: sin adscripción al centro no se registra; el formulario sigue abierto con el motivo
            $this->addError('atencion', $e->getMessage());

            return;
        }

        $this->atencionMensaje = 'Atención registrada correctamente.';
        $this->ultimaAtencionId = $registro->id;
        $this->modalAtencionAbierto = false;
        $this->olvidarCita();
        unset($this->historialAtenciones);
    }

    /**
     * Persona de la ficha, para proponer la cita que completa el registro (`VinculaCita`).
     *
     * @return int|null
     */
    protected function ciudadanoIdParaCita(): ?int
    {
        return $this->ciudadanoId;
    }

    /**
     * Renderiza el componente.
     *
     * @return View
     */
    public function render(): View
    {
        return view('atencion::livewire.atenciones-persona');
    }

    /**
     * Centro de la cita que se vincularía a la atención, si la hay: es el centro de la operación
     * (RN-16), el mismo que comprueba `RegistroAtencion` al crearse.
     *
     * @return Centro|null
     */
    private function centroDeLaAtencion(): ?Centro
    {
        return $this->vincularCita ? $this->citaVinculable?->centro : null;
    }
}
