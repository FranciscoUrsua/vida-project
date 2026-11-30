<?php

namespace Modules\Intervencion\Http\Livewire\Plan;

use App\Support\Ui\Tono;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Intervencion\Http\Livewire\Concerns\SeccionDePlan;
use Modules\Intervencion\Models\Derivacion;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanObjetivo;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Services\PlanDeIntervencionService;
use Modules\Intervencion\Services\Planes\ObjetivosPlanService;
use Modules\Prestaciones\Models\PrestacionPersona;
use Modules\Prestaciones\Models\SolicitudPrestacion;

/**
 * Sección «Objetivos» del editor del plan (páginas grandes, fase 6): objetivos generales y
 * específicos con su indicador y su evolución, lo derivado o pedido desde cada objetivo, el modal
 * para añadirlos (catálogo del tipo de plan o texto libre) y el de edición. Escribe solo por
 * `ObjetivosPlanService` (y `PlanDeIntervencionService::asignarTipo` en planes antiguos sin tipo).
 *
 * El catálogo y lo ya añadido solo se consultan con el modal abierto; un `wire:model` del modal
 * repinta solo esta sección, no la página.
 *
 * @property-read Collection<int, PlanObjetivo> $objetivosConIndicadores
 * @property-read Collection<int, PlanObjetivo> $objetivosEspecificosIndependientes
 * @property-read Collection<int, ObjetivoCatalogo> $objetivosCatalogo
 * @property-read Collection<int, ObjetivoCatalogo> $objetivosEspecificosCatalogo
 * @property-read array<int, int> $catalogoIdsEnPlan
 * @property-read Collection<int|string, EloquentCollection<int, Derivacion>> $derivacionesPorObjetivo
 * @property-read Collection<int|string, Collection<int, array{objetivo: int|null, nombre: string, estado: string, tono: Tono, url: string|null}>> $prestacionesPorObjetivo
 * @property-read array<int, string> $tiposPlanes
 */
class ObjetivosPlan extends Component
{
    use SeccionDePlan;

    /** Modal de alta de objetivos abierto. */
    public bool $modalObjetivoAbierto = false;

    /** Modo del modal de alta: 'catalogo' o 'libre'. */
    public string $modoObjetivo = 'catalogo';

    /** @var array<int, int|string> Objetivos del catálogo elegidos en el modal. */
    public array $objetivosCatalogoSeleccionados = [];

    /** Texto del objetivo libre. */
    public string $nuevoObjetivoTexto = '';

    /** Tipo de plan elegido para un plan antiguo sin tipo (selector del modal). */
    public ?int $tipoPlanId = null;

    /** Modal de edición abierto. */
    public bool $modalEditarObjetivoAbierto = false;

    /** Objetivo en edición. */
    public ?int $editarObjetivoId = null;

    /** Texto del objetivo en edición. */
    public string $editarObjetivoTexto = '';

    /**
     * Toma el plan autorizado por la página (o lo autoriza aquí, 403 sin acceso).
     *
     * @param PlanDeIntervencion|null $plan Plan autorizado por la página en esta petición.
     * @param bool|null $editable Si la página ya calculó que el usuario puede editarlo.
     *
     * @return void
     */
    public function mount(?PlanDeIntervencion $plan = null, ?bool $editable = null): void
    {
        $this->iniciarSeccion($plan, $editable);
    }

    // -------------------------------------------------------------------------
    // Datos
    // -------------------------------------------------------------------------

    /**
     * Objetivos generales con su indicador y el historial de valoraciones (evolución, fase 3 C5).
     *
     * @return Collection<int, PlanObjetivo>
     */
    #[Computed]
    public function objetivosConIndicadores(): Collection
    {
        return $this->plan->objetivosGenerales()->with('indicador.valoraciones')->get();
    }

    /**
     * Objetivos específicos del plan sin objetivo general padre.
     *
     * @return Collection<int, PlanObjetivo>
     */
    #[Computed]
    public function objetivosEspecificosIndependientes(): Collection
    {
        return $this->plan->objetivos()
            ->where('nivel', 'especifico')
            ->with(['indicador', 'tipoFicha'])
            ->orderBy('tipo_ficha_id')
            ->orderBy('orden')
            ->get();
    }

    /**
     * Objetivos generales del catálogo del tipo de plan; solo con el modal abierto.
     *
     * @return Collection<int, ObjetivoCatalogo>
     */
    #[Computed]
    public function objetivosCatalogo(): Collection
    {
        if (! $this->modalObjetivoAbierto || ! $this->plan->tipo_plan_id) {
            return collect();
        }

        return ObjetivoCatalogo::where('tipo_plan_id', $this->plan->tipo_plan_id)
            ->where('nivel', 'general')
            ->where('activo', true)
            ->with('indicador')
            ->orderBy('orden')
            ->get();
    }

    /**
     * Objetivos específicos del catálogo cuya área temática coincide con alguna ficha del
     * diagnóstico; solo con el modal abierto.
     *
     * @return Collection<int, ObjetivoCatalogo>
     */
    #[Computed]
    public function objetivosEspecificosCatalogo(): Collection
    {
        if (! $this->modalObjetivoAbierto || ! $this->plan->tipo_plan_id) {
            return collect();
        }

        $tipoFichaIds = $this->plan->fichasDiagnostico()->with('ficha')->get()
            ->pluck('ficha.tipo_ficha_id')->filter()->unique()->values();

        if ($tipoFichaIds->isEmpty()) {
            return collect();
        }

        return ObjetivoCatalogo::where('tipo_plan_id', $this->plan->tipo_plan_id)
            ->where('nivel', 'especifico')
            ->where('activo', true)
            ->whereIn('tipo_ficha_id', $tipoFichaIds)
            ->with(['tipoFicha', 'indicador'])
            ->orderBy('tipo_ficha_id')
            ->orderBy('orden')
            ->get();
    }

    /**
     * Objetivos del catálogo ya instanciados en el plan, para marcarlos en el modal.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function catalogoIdsEnPlan(): array
    {
        if (! $this->modalObjetivoAbierto) {
            return [];
        }

        return $this->plan->objetivos()
            ->whereNotNull('objetivo_catalogo_id')
            ->pluck('objetivo_catalogo_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Derivaciones hechas desde cada objetivo del plan (fase 3, TF-CIR-27).
     *
     * @return Collection<int|string, EloquentCollection<int, Derivacion>>
     */
    #[Computed]
    public function derivacionesPorObjetivo(): Collection
    {
        return Derivacion::where('plan_origen_id', $this->planId)
            ->whereNotNull('plan_objetivo_id')
            ->with('centroDestino')
            ->latest()
            ->get()
            ->groupBy('plan_objetivo_id')
            // Mapa objetivo → derivaciones: los valores son colecciones, no modelos
            ->toBase();
    }

    /**
     * Solicitudes y prestaciones de la persona vinculadas a cada objetivo (fase 3 bis, paso 5.6).
     *
     * @return Collection<int|string, Collection<int, array{objetivo: int|null, nombre: string, estado: string, tono: Tono, url: string|null}>>
     */
    #[Computed]
    public function prestacionesPorObjetivo(): Collection
    {
        if (! Auth::user()->can('solicitud.ver')) {
            return collect();
        }

        $solicitudes = SolicitudPrestacion::with('prestacion')->where('plan_id', $this->planId)->whereNotNull('plan_objetivo_id')->get()
            ->map(fn ($s) => ['objetivo' => $s->plan_objetivo_id, 'nombre' => 'Solicitud: '.$s->prestacion->nombre, 'estado' => $s->estado->label(), 'tono' => $s->estado->tono(), 'url' => route('prestaciones.solicitud', $s)]);
        $prestaciones = PrestacionPersona::with('prestacion')->where('plan_id', $this->planId)->whereNotNull('plan_objetivo_id')->get()
            ->map(fn ($p) => ['objetivo' => $p->plan_objetivo_id, 'nombre' => $p->prestacion->nombre, 'estado' => $p->estado->label(), 'tono' => $p->estado->tono(), 'url' => null]);

        return $solicitudes->concat($prestaciones)->groupBy('objetivo');
    }

    /**
     * Tipos de plan para asignar a un plan antiguo sin tipo: los del centro del usuario o, sin
     * centro, los activos. Solo con el modal abierto.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function tiposPlanes(): array
    {
        if (! $this->modalObjetivoAbierto || $this->plan->tipo_plan_id) {
            return [];
        }

        $centro = app(CentroDeUsuario::class)->centroActivo(Auth::user());

        return ($centro !== null
            ? app(ConfiguracionEfectivaCentro::class)->tiposPlan($centro)
            : TipoPlan::activos()->orderBy('nombre')->get()
        )->pluck('nombre', 'id')->all();
    }

    /**
     * Vuelve a leer las derivaciones cuando el componente de derivaciones avisa.
     *
     * @return void
     */
    #[On('derivaciones-cambiadas')]
    public function refrescarDerivaciones(): void
    {
        unset($this->derivacionesPorObjetivo);
    }

    // -------------------------------------------------------------------------
    // Alta
    // -------------------------------------------------------------------------

    /**
     * Abre el modal de alta en modo catálogo.
     *
     * @return void
     */
    public function abrirModalObjetivo(): void
    {
        $this->nuevoObjetivoTexto = '';
        $this->objetivosCatalogoSeleccionados = [];
        $this->modoObjetivo = 'catalogo';
        $this->resetErrorBag();
        $this->modalObjetivoAbierto = true;
    }

    /**
     * Añade al plan los objetivos del catálogo elegidos, con sus indicadores.
     *
     * @return void
     */
    public function guardarObjetivosDesdeCatalogo(): void
    {
        if ($this->objetivosCatalogoSeleccionados === []) {
            return;
        }

        $anadidos = app(ObjetivosPlanService::class)->anadirDesdeCatalogo($this->plan, Auth::user(), $this->objetivosCatalogoSeleccionados);

        $this->modalObjetivoAbierto = false;
        $this->objetivosCatalogoSeleccionados = [];
        $this->refrescar();
        $this->avisarCambio($anadidos === 1 ? 'Objetivo añadido.' : 'Objetivos añadidos.');
    }

    /**
     * Añade un objetivo general de texto libre.
     *
     * @return void
     */
    public function guardarObjetivo(): void
    {
        $this->validate(['nuevoObjetivoTexto' => 'required|string|min:3|max:500']);

        app(ObjetivosPlanService::class)->crearLibre($this->plan, Auth::user(), $this->nuevoObjetivoTexto);

        $this->modalObjetivoAbierto = false;
        $this->nuevoObjetivoTexto = '';
        $this->refrescar();
        $this->avisarCambio('Objetivo añadido.');
    }

    /**
     * Asigna el tipo de plan a un plan antiguo sin tipo para poder usar el catálogo.
     *
     * @return void
     */
    public function asignarTipoPlan(): void
    {
        $this->validate(['tipoPlanId' => ['required', 'integer', 'exists:tipos_plan,id']]);

        app(PlanDeIntervencionService::class)->asignarTipo($this->plan, Auth::user(), (int) $this->tipoPlanId);

        $this->planAutorizado = null;
        unset($this->plan, $this->objetivosCatalogo, $this->tiposPlanes);
        $this->avisarCambio('Tipo de plan asignado.');
    }

    // -------------------------------------------------------------------------
    // Edición
    // -------------------------------------------------------------------------

    /**
     * Abre el modal de edición de un objetivo del plan.
     *
     * @param int $objetivoId
     *
     * @return void
     */
    public function abrirEditarObjetivo(int $objetivoId): void
    {
        $objetivo = PlanObjetivo::where('plan_id', $this->planId)->find($objetivoId);

        if ($objetivo === null) {
            return;
        }

        $this->editarObjetivoId = $objetivo->id;
        $this->editarObjetivoTexto = $objetivo->texto;
        $this->resetErrorBag();
        $this->modalEditarObjetivoAbierto = true;
    }

    /**
     * Guarda el texto del objetivo en edición.
     *
     * @return void
     */
    public function guardarEdicionObjetivo(): void
    {
        $this->validate(['editarObjetivoTexto' => 'required|string|max:500']);

        if ($this->editarObjetivoId !== null) {
            app(ObjetivosPlanService::class)->editarTexto($this->plan, Auth::user(), $this->editarObjetivoId, $this->editarObjetivoTexto);
        }

        $this->cerrarEdicion();
        $this->avisarCambio('Objetivo actualizado.');
    }

    /**
     * Quita del plan el objetivo en edición.
     *
     * @return void
     */
    public function eliminarObjetivo(): void
    {
        if ($this->editarObjetivoId === null) {
            return;
        }

        app(ObjetivosPlanService::class)->eliminar($this->plan, Auth::user(), $this->editarObjetivoId);

        $this->cerrarEdicion();
        $this->avisarCambio('Objetivo eliminado.');
    }

    /**
     * Registra la valoración de un indicador de un objetivo del plan.
     *
     * @param int $indicadorId
     * @param string $valor
     *
     * @return void
     */
    public function guardarValoracionIndicador(int $indicadorId, string $valor): void
    {
        if (app(ObjetivosPlanService::class)->valorarIndicador($this->plan, Auth::user(), $indicadorId, $valor)) {
            unset($this->objetivosConIndicadores, $this->objetivosEspecificosIndependientes);
            $this->avisarCambio('Valoración guardada.');
        }
    }

    /**
     * Renderiza la sección.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.plan.objetivos');
    }

    /**
     * Cierra el modal de edición y vuelve a leer los objetivos.
     *
     * @return void
     */
    private function cerrarEdicion(): void
    {
        $this->modalEditarObjetivoAbierto = false;
        $this->editarObjetivoId = null;
        $this->editarObjetivoTexto = '';
        $this->refrescar();
    }

    /**
     * Vuelve a leer los objetivos tras un cambio.
     *
     * @return void
     */
    private function refrescar(): void
    {
        unset($this->objetivosConIndicadores, $this->objetivosEspecificosIndependientes, $this->catalogoIdsEnPlan);
    }
}
