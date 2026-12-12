<?php

namespace Modules\Intervencion\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Intervencion\Enums\EstadoDerivacion;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Enums\ModalidadDerivacion;
use Modules\Intervencion\Http\Livewire\Concerns\SeccionDePlan;
use Modules\Intervencion\Models\Derivacion;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanObjetivo;
use Modules\Intervencion\Services\DerivacionService;
use Modules\Prestaciones\Models\Prestacion;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Livewire\Concerns\VerificaRequisitos;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoVerificacion;

/**
 * Sección «Derivaciones» del plan principal y modal «Derivar a atención especializada»
 * (fase 3, B4.1).
 *
 * Se incrusta en PlanPage. Autoriza el plan en cada petición como las demás secciones
 * (`SeccionDePlan`: la persona y la policy `view`, 403 sin acceso), de modo que no se leen
 * ni se anulan derivaciones de un plan que el usuario no puede ver. Solo deriva quien puede
 * editar el plan principal activo; todas las reglas las aplica DerivacionService, esta
 * pantalla solo las refleja.
 *
 * @property-read PlanDeIntervencion $plan
 * @property-read bool $puedeDerivar
 * @property-read Collection<int, Prestacion> $prestaciones
 * @property-read Collection<int, Centro> $centrosDestino
 * @property-read Collection<int, PlanObjetivo> $objetivos
 * @property-read Collection<int, Derivacion> $derivaciones
 * @property-read ResultadoVerificacion|null $requisitosDerivar
 */
class DerivacionesPlan extends Component
{
    use SeccionDePlan;
    use VerificaRequisitos;

    public bool $modalAbierto = false;

    public ?int $prestacionId = null;

    public ?int $centroDestinoId = null;

    public ?int $objetivoId = null;

    public string $motivo = '';

    /** Derivación cuyo historial se despliega. */
    public ?int $historialDe = null;

    /** Derivación que se va a anular. */
    public ?int $anularId = null;

    public string $motivoAnulacion = '';

    /**
     * Toma el plan autorizado por la página (o lo autoriza aquí, 403 sin acceso).
     *
     * @param PlanDeIntervencion|null $plan Plan autorizado por la página en esta petición.
     * @param bool|null $editable Si la página ya calculó que el usuario puede editarlo.
     */
    public function mount(?PlanDeIntervencion $plan = null, ?bool $editable = null): void
    {
        $this->iniciarSeccion($plan, $editable);
    }

    /** Si el usuario puede derivar desde este plan: principal, activo y editable por él. */
    #[Computed]
    public function puedeDerivar(): bool
    {
        return $this->plan->esPrincipal()
            && $this->plan->estado === EstadoPlan::Activo
            && Auth::user()->can('update', $this->plan)
            // R1: derivar es una actuación en el centro del plan
            && app(CentroDeUsuario::class)->puedeActuar(Auth::user(), $this->plan->centro);
    }

    /**
     * Prestaciones de derivación activas.
     *
     * @return Collection<int, Prestacion>
     */
    #[Computed]
    public function prestaciones(): Collection
    {
        return Prestacion::query()->derivaciones()->activas()->with('tipoPlanDerivacion')->orderBy('nombre')->get();
    }

    /**
     * Centros activos que ofrecen el tipo de plan de la prestación elegida; primero el
     * centro de ese tipo que la persona tenga asignado, si lo tiene.
     *
     * @return Collection<int, Centro>
     */
    #[Computed]
    public function centrosDestino(): Collection
    {
        $prestacion = $this->prestaciones->firstWhere('id', $this->prestacionId);

        if ($prestacion === null) {
            return collect();
        }

        $configuracion = app(ConfiguracionEfectivaCentro::class);
        $centros = Centro::where('activo', true)->whereNotNull('tipo_centro_id')->orderBy('nombre')->get()
            ->filter(fn (Centro $centro) => $configuracion->tiposPlan($centro)->contains('id', $prestacion->tipo_plan_derivacion_id));

        $asignados = AsignacionCentro::query()->vigentes()
            ->where('ciudadano_id', $this->plan->historia()->withoutGlobalScopes()->value('ciudadano_id'))
            ->pluck('centro_id')
            ->all();

        return $centros->sortBy(fn (Centro $centro) => in_array($centro->id, $asignados, true) ? 0 : 1)->values();
    }

    /**
     * Objetivos del plan principal, para derivar desde uno de ellos.
     *
     * @return Collection<int, PlanObjetivo>
     */
    #[Computed]
    public function objetivos(): Collection
    {
        return PlanObjetivo::where('plan_id', $this->planId)->orderBy('orden')->get();
    }

    /**
     * Derivaciones a atención especializada hechas desde este plan, las más recientes primero.
     * Los encargos profesionales tienen su propia sección (EncargosProfesionales).
     *
     * @return Collection<int, Derivacion>
     */
    #[Computed]
    public function derivaciones(): Collection
    {
        return Derivacion::where('plan_origen_id', $this->planId)
            ->where('modalidad', ModalidadDerivacion::PlanEspecializado->value)
            ->with(['centroDestino', 'tipoPlan', 'prestacion', 'objetivo', 'eventos.actor.profesional', 'profesionalResponsable.profesional'])
            ->latest()
            ->get();
    }

    /** Abre el modal de derivación, opcionalmente desde un objetivo (evento de PlanPage). */
    #[On('abrir-derivacion')]
    public function abrir(?int $objetivoId = null): void
    {
        // R1: rechazo al abrir, con el mensaje de RN-15
        app(CentroDeUsuario::class)->exigirActuacion(Auth::user(), $this->plan->centro);

        if (! $this->puedeDerivar) {
            return;
        }

        $this->reset(['prestacionId', 'centroDestinoId', 'motivo', 'justificacionRequisitos']);
        $this->resetErrorBag();
        $this->objetivoId = $objetivoId;
        $this->modalAbierto = true;

        // Con una sola prestación de derivación, se preselecciona.
        if ($this->prestaciones->count() === 1) {
            $this->prestacionId = $this->prestaciones->first()->id;
        }
    }

    /** Requisitos de derivar a la persona del plan, en el centro del plan, como el servicio (consentimientos, §7.3). */
    #[Computed]
    public function requisitosDerivar(): ?ResultadoVerificacion
    {
        if (! $this->modalAbierto) {
            return null;
        }

        $persona = Ciudadano::withoutGlobalScopes()->find(HistoriaSocial::withoutGlobalScopes()->find($this->plan->historia_id)?->ciudadano_id);

        return $this->previaRequisitos(new ContextoAccion(AccionRequisito::Derivar, $this->plan->centro, Auth::user()), $persona);
    }

    /** Cierra el modal sin derivar. */
    public function cerrar(): void
    {
        $this->modalAbierto = false;
    }

    /** Al cambiar de prestación, el centro elegido puede dejar de valer. */
    public function updatedPrestacionId(): void
    {
        $this->centroDestinoId = null;
        unset($this->centrosDestino);
    }

    public function derivar(): void
    {
        $this->validate([
            'prestacionId' => ['required', 'integer'],
            'centroDestinoId' => ['required', 'integer'],
            'motivo' => ['required', 'string', 'min:3', 'max:2000'],
        ], [], ['prestacionId' => 'prestación', 'centroDestinoId' => 'centro de destino', 'motivo' => 'motivo']);

        try {
            $derivacion = $this->conRequisitos(fn (?string $justificacion) => app(DerivacionService::class)->derivar(
                $this->plan,
                Prestacion::findOrFail($this->prestacionId),
                Centro::findOrFail($this->centroDestinoId),
                $this->motivo,
                $this->objetivoId !== null ? PlanObjetivo::where('plan_id', $this->planId)->findOrFail($this->objetivoId) : null,
                Auth::user(),
                $justificacion,
            ));
        } catch (DomainException $e) {
            $this->addError('motivo', $e->getMessage());

            return;
        }

        if ($derivacion === null) {
            return;
        }

        $this->modalAbierto = false;
        unset($this->derivaciones);
        $this->dispatch('derivaciones-cambiadas');
    }

    /** Muestra u oculta el historial de una derivación. */
    public function verHistorial(int $derivacionId): void
    {
        $this->historialDe = $this->historialDe === $derivacionId ? null : $derivacionId;
    }

    /** Prepara la anulación de una derivación pendiente. */
    public function prepararAnulacion(int $derivacionId): void
    {
        $this->anularId = $derivacionId;
        $this->motivoAnulacion = '';
        $this->resetErrorBag();
    }

    /** Anula la derivación preparada (el servicio decide si el usuario puede). */
    public function anular(): void
    {
        $derivacion = Derivacion::where('plan_origen_id', $this->planId)->findOrFail($this->anularId);

        try {
            app(DerivacionService::class)->anular($derivacion, $this->motivoAnulacion, Auth::user());
        } catch (DomainException $e) {
            $this->addError('motivoAnulacion', $e->getMessage());

            return;
        }

        $this->anularId = null;
        unset($this->derivaciones);
        $this->dispatch('derivaciones-cambiadas');
    }

    /** Si el usuario puede anular la derivación (para mostrar la acción). */
    public function puedeAnular(Derivacion $derivacion): bool
    {
        return $derivacion->estado === EstadoDerivacion::Pendiente && $derivacion->derivada_por_id === Auth::id();
    }

    public function render(): View
    {
        return view('intervencion::livewire.derivaciones-plan');
    }
}
