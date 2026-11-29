<?php

namespace Modules\Intervencion\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\AccesoExpediente;
use App\Services\PresentacionPersona;
use App\Support\Fichas\ValorCampo;
use App\Support\Ui\Tono;
use DomainException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\TipoRelacion;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Enums\VisibilidadApunte;
use Modules\Intervencion\Models\Derivacion;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\FirmaPlan;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\PlanActuacionAyuntamiento;
use Modules\Intervencion\Models\PlanActuacionCiudadano;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanObjetivo;
use Modules\Intervencion\Models\PlanObjetivoIndicador;
use Modules\Intervencion\Models\PlanParticipante;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Services\Actuaciones\AnotacionService;
use Modules\Intervencion\Services\Actuaciones\ContextoActuacion;
use Modules\Intervencion\Services\PlanDeIntervencionService;
use Modules\Intervencion\Services\Planes\TiposPlanAbribles;
use Modules\Intervencion\Services\PlanPdfService;
use Modules\Prestaciones\Models\Prestacion;
use Modules\Prestaciones\Models\PrestacionPersona;
use Modules\Prestaciones\Models\SolicitudPrestacion;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Página completa del Plan de Intervención Social (PISO).
 *
 * Gestiona diagnóstico, objetivos, actuaciones, participantes, firmas y
 * generación de PDF. Requiere motivo explícito para cualquier cambio sobre
 * un plan ya firmado (estado activo).
 *
 * @property int|null $planId
 * @property int|null $historiaId
 * @property int|null $ucId
 * @property PlanDeIntervencion|null $plan
 * @property bool $drawerAbierto
 * @property array<int, int> $fichasSeleccionadas
 * @property string $drawerFiltroTipo
 * @property string $drawerFiltroFecha
 * @property bool $modalMotivoAbierto
 * @property string $motivoTexto
 * @property string $motivoAccionPendiente
 * @property array<string, mixed> $motivoAccionParams
 * @property string $diagnosticoTexto
 * @property string $periodicidadSeguimiento
 * @property string $observacionesSeguimiento
 * @property bool $profesionalFirmado
 * @property bool $ciudadanoFirmado
 * @property string|null $fechaFirmaPresencial
 * @property string $mensajeExito
 * @property bool $modalObjetivoAbierto
 * @property string $modoObjetivo
 * @property array<int, int> $objetivosCatalogoSeleccionados
 * @property string $nuevoObjetivoTexto
 * @property bool $modalCompromisoAbierto
 * @property string $nuevoCompromisoDescripcion
 * @property bool $modalActuacionAytoAbierto
 * @property int|null $nuevaActuacionPrestacionId
 * @property string $nuevaActuacionDescripcion
 * @property bool $modalParticipanteAbierto
 * @property int|null $nuevoParticipanteUserId
 * @property string $nuevoParticipanteRol
 * @property bool $modalCierreAbierto
 * @property string $motivoCierre
 * @property string $notasCierre
 * @property array<int, mixed> $valoracionesIndicadores
 * @property bool $modalEditarObjetivoAbierto
 * @property int|null $editarObjetivoId
 * @property string $editarObjetivoTexto
 * @property string $editarObjetivoEstado
 * @property bool $modalEditarCompromisoCiudadanoAbierto
 * @property int|null $editarCompromisoCiudadanoId
 * @property string $editarCompromisoCiudadanoDescripcion
 * @property bool $modalEditarActuacionAytoAbierto
 * @property int|null $editarActuacionAytoId
 * @property int|null $editarActuacionAytoPrestacionId
 * @property string $editarActuacionAytoDescripcion
 * @property-read Ciudadano|null $ciudadano
 * @property-read UnidadConvivencia|null $ucVigente
 * @property-read bool $planFirmado
 * @property-read FirmaPlan|null $firmaVigente
 * @property-read bool $puedeActivarse
 * @property-read array<int, int> $catalogoIdsEnPlan
 * @property-read CiudadanoIdentificador|null $documentoVigente
 * @property-read Collection<int, mixed> $fichasDiagnostico
 * @property-read array<int, list<array{etiqueta: string, valor: string}>> $camposConDatoPorFicha
 * @property-read Collection<int, PlanObjetivo> $objetivosGenerales
 * @property-read Collection<int, PlanActuacionAyuntamiento> $actuacionesAyuntamiento
 * @property-read Collection<int, PlanActuacionCiudadano> $actuacionesCiudadano
 * @property-read array<int, string> $tiposPlanes
 */
class PlanPage extends Component
{
    use AuthorizesRequests;

    // --- Parámetros de ruta ---
    public ?int $planId = null;

    public ?int $historiaId = null;

    public ?int $ucId = null;

    // --- Plan cargado ---
    public ?PlanDeIntervencion $plan = null;

    // --- Tipo de plan (solo en modo creación) ---
    /** @var int|null ID del TipoPlan seleccionado antes de crear el plan */
    public ?int $tipoPlanId = null;

    // --- Estado del drawer ---
    public bool $drawerAbierto = false;

    /** @var array<int, int> */
    public array $fichasSeleccionadas = [];

    public string $drawerFiltroTipo = 'todas';

    public string $drawerFiltroFecha = 'todas';

    // --- Modal de motivo ---
    public bool $modalMotivoAbierto = false;

    public string $motivoTexto = '';

    public string $motivoAccionPendiente = '';

    /** @var array<string, mixed> */
    public array $motivoAccionParams = [];

    // --- Edición inline ---
    public string $diagnosticoTexto = '';

    public string $periodicidadSeguimiento = 'trimestral';

    public string $observacionesSeguimiento = '';

    // --- Firmas ---
    public bool $profesionalFirmado = false;

    public bool $ciudadanoFirmado = false;

    public ?string $fechaFirmaPresencial = null;

    // --- Feedback ---
    public string $mensajeExito = '';

    // --- Modales de creación ---
    public bool $modalObjetivoAbierto = false;

    /** @var string Modo activo del modal de objetivo: 'catalogo' | 'libre' */
    public string $modoObjetivo = 'catalogo';

    /** @var array<int> IDs de ObjetivoCatalogo (nivel general) seleccionados en el modal */
    public array $objetivosCatalogoSeleccionados = [];

    public string $nuevoObjetivoTexto = '';

    public bool $modalCompromisoAbierto = false;

    public string $nuevoCompromisoDescripcion = '';

    public bool $modalActuacionAytoAbierto = false;

    public ?int $nuevaActuacionPrestacionId = null;

    public string $nuevaActuacionDescripcion = '';

    public bool $modalParticipanteAbierto = false;

    public ?int $nuevoParticipanteUserId = null;

    public string $nuevoParticipanteRol = '';

    // --- Cierre del plan ---
    public bool $modalCierreAbierto = false;

    public string $motivoCierre = '';

    public string $notasCierre = '';

    // --- Valoración de indicadores: [plan_objetivo_indicador_id => valor] ---
    /** @var array<int, mixed> */
    public array $valoracionesIndicadores = [];

    // --- Edición de objetivo existente ---
    public bool $modalEditarObjetivoAbierto = false;

    public ?int $editarObjetivoId = null;

    public string $editarObjetivoTexto = '';

    public string $editarObjetivoEstado = 'pendiente';

    // --- Edición de compromiso del ciudadano ---
    public bool $modalEditarCompromisoCiudadanoAbierto = false;

    public ?int $editarCompromisoCiudadanoId = null;

    public string $editarCompromisoCiudadanoDescripcion = '';

    // --- Edición de actuación del Ayuntamiento ---
    public bool $modalEditarActuacionAytoAbierto = false;

    public ?int $editarActuacionAytoId = null;

    public ?int $editarActuacionAytoPrestacionId = null;

    public string $editarActuacionAytoDescripcion = '';

    /**
     * Inicializa el componente con el plan si se accede en modo edición,
     * o prepara el estado para creación si no hay plan.
     *
     * `$historia` y `$uc` son parámetros de ruta cuando se usan, pero el acceso
     * a /plan/crear?historia=X los pasa como query string. Livewire 3 no inyecta
     * query string en mount(), por lo que se leen manualmente del request.
     */
    public function mount(?PlanDeIntervencion $plan = null, ?int $historia = null, ?int $uc = null): void
    {
        $acceso = app(AccesoExpediente::class);

        if ($plan && $plan->exists) {
            // Policy de la persona (colectivo protegido) y fila de auditoría de la apertura
            $acceso->historia(auth()->user(), $plan->historia_id);
            $this->authorize('view', $plan);
            $this->plan = $plan;
            $this->planId = $plan->id;
            $this->diagnosticoTexto = $plan->diagnostico_social ?? '';
            $this->periodicidadSeguimiento = $plan->periodicidad_seguimiento ?? 'trimestral';

            $firma = $this->firmaVigente;
            if ($firma) {
                $this->profesionalFirmado = $firma->profesional_firmado;
                $this->ciudadanoFirmado = $firma->ciudadano_firmado;
                $this->fechaFirmaPresencial = $firma->fecha_firma?->format('Y-m-d');
                $this->observacionesSeguimiento = $firma->observaciones_seguimiento ?? '';
            }

            $this->fichasSeleccionadas = $plan->fichasDiagnostico()
                ->pluck('ficha_id')
                ->toArray();

            // Inicializar tipoPlanId para el selector de tipo en modo edición.
            $this->tipoPlanId = $plan->tipo_plan_id;
        } else {
            $this->historiaId = $historia ?? ((int) request()->query('historia') ?: null);
            if ($this->historiaId !== null) {
                $acceso->historia(auth()->user(), $this->historiaId);
            }

            // R1: abrir un plan es una actuación; sin centro no se abre el formulario
            app(CentroDeUsuario::class)->exigirActuacionAlAbrir(auth()->user());
            $this->ucId = $uc ?? ((int) request()->query('uc') ?: null);

            // Un solo tipo posible: se preselecciona, pero se muestra y hay que confirmarlo (A1.5).
            if ($this->historiaId !== null && count($this->tiposPlanes) === 1) {
                $this->tipoPlanId = (int) array_key_first($this->tiposPlanes);
            }
        }
    }

    // =========================================================
    // COMPUTEDS
    // =========================================================

    /**
     * Ciudadano titular de la historia social del plan.
     * En modo creación (sin plan) resuelve desde $historiaId.
     */
    #[Computed]
    public function ciudadano(): ?Ciudadano
    {
        $historiaId = $this->plan->historia_id ?? $this->historiaId;

        if ($historiaId === null) {
            return null;
        }

        // Autoriza en cada petición sin anotar otra lectura: la apertura se auditó en mount
        $acceso = app(AccesoExpediente::class);
        $historia = $acceso->historia(auth()->user(), $historiaId, registrar: false);

        return $acceso->ciudadano(auth()->user(), $historia->ciudadano_id, registrar: false);
    }

    /**
     * Unidad de convivencia vigente del ciudadano o la del plan.
     */
    #[Computed]
    public function ucVigente(): ?UnidadConvivencia
    {
        return $this->plan->unidadConvivencia
            ?? $this->ciudadano?->unidadesConvivenciaActivas()->first();
    }

    /**
     * Miembros activos de la unidad de convivencia con relación y verificación.
     *
     * Cada elemento: persona (salida de PresentacionPersona::paraListado()), relacion (etiqueta o null) y verificado.
     *
     * @return Collection<int, array{persona: mixed, relacion: mixed, verificado: mixed}>
     */
    #[Computed]
    public function miembrosUc(): Collection
    {
        if (! $this->ucVigente) {
            return collect();
        }

        $slugsEtiquetas = TipoRelacion::activos()->pluck('etiqueta', 'slug');

        // Sin AmbitoUoScope: un conviviente puede ser de otra UO. Qué se muestra de él lo
        // decide PresentacionPersona (CLAUDE.md §3).
        $miembros = $this->ucVigente->miembrosActivos()
            ->with(['ciudadano' => fn ($q) => $q->withoutGlobalScope(AmbitoUoScope::class)])
            ->get();

        /** @var array<int, array{persona: mixed, relacion: mixed, verificado: mixed}> $filas */
        $filas = [];
        foreach ($miembros as $m) {
            $relacion = CiudadanoRelacion::where('ciudadano_id', $this->ciudadano?->id)
                ->where('ciudadano_relacionado_id', $m->ciudadano_id)
                ->whereNull('fecha_fin')
                ->value('tipo_relacion');

            $filas[] = [
                'persona' => PresentacionPersona::paraListado($m->ciudadano, auth()->user()),
                'relacion' => $relacion ? ($slugsEtiquetas[$relacion] ?? null) : null,
                'verificado' => $m->verificado,
            ];
        }

        return collect($filas);
    }

    /**
     * Documento de identidad vigente de la persona, cargado una vez por petición.
     *
     * @return CiudadanoIdentificador|null
     */
    #[Computed]
    public function documentoVigente(): ?CiudadanoIdentificador
    {
        return $this->ciudadano?->documentoVigente;
    }

    /**
     * Campos con respuesta de cada ficha del diagnóstico, con su etiqueta y el valor ya
     * formateado (SD-5), por id de ficha: se calcula una vez en lugar de en el bucle de la vista.
     *
     * @return array<int, list<array{etiqueta: string, valor: string}>>
     */
    #[Computed]
    public function camposConDatoPorFicha(): array
    {
        $porFicha = [];
        foreach ($this->fichasDiagnostico as $pfd) {
            $ficha = $pfd->ficha;
            if (! $ficha instanceof Ficha) {
                continue;
            }

            $datos = $ficha->datos ?? [];
            $campos = [];
            foreach ($ficha->schema_snapshot['campos'] ?? [] as $campo) {
                if (! is_array($campo) || ! ValorCampo::tieneValor($datos[$campo['id'] ?? ''] ?? null)) {
                    continue;
                }
                // La unidad acompaña al valor salvo en booleanos y fechas
                $unidad = ($campo['unidad'] ?? null) && ! in_array($campo['tipo'] ?? '', ['booleano', 'fecha'], true) ? ' '.$campo['unidad'] : '';
                $campos[] = [
                    'etiqueta' => (string) ($campo['etiqueta'] ?? $campo['id']),
                    'valor' => ValorCampo::mostrar($campo, $datos[$campo['id']]).$unidad,
                ];
            }
            $porFicha[(int) $ficha->id] = $campos;
        }

        return $porFicha;
    }

    /**
     * Fichas de valoración incluidas en el diagnóstico del plan.
     * En modo creación devuelve las fichas preseleccionadas envueltas en objetos
     * compatibles con la forma que espera la vista (id, ficha_id, ficha).
     *
     * @return Collection<int, mixed>
     */
    #[Computed]
    public function fichasDiagnostico(): Collection
    {
        if ($this->plan) {
            return $this->plan->fichasDiagnostico()->with('ficha.tipoFicha')->get();
        }

        if (empty($this->fichasSeleccionadas)) {
            return collect();
        }

        return Ficha::whereIn('id', $this->fichasSeleccionadas)
            ->with('tipoFicha')
            ->get()
            ->map(fn (Ficha $ficha) => (object) [
                'id' => $ficha->id,
                'ficha_id' => $ficha->id,
                'ficha' => $ficha,
            ]);
    }

    /**
     * Objetivos generales del plan con sus específicos anidados.
     *
     * @return Collection<int, PlanObjetivo>
     */
    #[Computed]
    public function objetivosGenerales(): Collection
    {
        if (! $this->plan) {
            return collect();
        }

        return $this->plan->objetivosGenerales()
            ->with('indicador')
            ->get();
    }

    /**
     * Objetivos generales con sus específicos e indicadores cargados para la vista.
     *
     * @return Collection<int, PlanObjetivo>
     */
    #[Computed]
    public function objetivosConIndicadores(): Collection
    {
        if (! $this->plan) {
            return collect();
        }

        return $this->plan->objetivosGenerales()
            ->with('indicador.valoraciones') // con el historial para la evolución (fase 3, C5)
            ->get();
    }

    /**
     * Etiquetas de los motivos de cierre del plan.
     *
     * @return array<string,string>
     */
    #[Computed]
    public function motivosCierre(): array
    {
        return [
            'negativa_firma' => 'Cerrado por negativa a la firma / falta de colaboración',
            'consecucion_objetivos' => 'Cerrado por consecución de objetivos',
            'cambio_residencia' => 'Cerrado por cambio de residencia',
            'imposibilidad_localizacion' => 'Cerrado por imposibilidad de localizar a la familia',
            'fallecimiento' => 'Cerrado por fallecimiento',
            'fin_intervencion' => 'Cerrado por finalización de la intervención',
        ];
    }

    /**
     * Actuaciones del Ayuntamiento en el plan.
     *
     * @return Collection<int, PlanActuacionAyuntamiento>
     */
    #[Computed]
    public function actuacionesAyuntamiento(): Collection
    {
        if (! $this->plan) {
            return collect();
        }

        return $this->plan->actuacionesAyuntamiento()
            ->with(['prestacion', 'responsable'])
            ->get();
    }

    /**
     * Compromisos del ciudadano en el plan.
     *
     * @return Collection<int, PlanActuacionCiudadano>
     */
    #[Computed]
    public function actuacionesCiudadano(): Collection
    {
        if (! $this->plan) {
            return collect();
        }

        return $this->plan->actuacionesCiudadano()
            ->with('prestacion')
            ->get();
    }

    /**
     * Profesionales participantes en el plan.
     *
     * @return Collection<int, PlanParticipante>
     */
    #[Computed]
    public function participantes(): Collection
    {
        if (! $this->plan) {
            return collect();
        }

        return $this->plan->participantes()
            ->with(['profesional', 'servicio'])
            ->get();
    }

    /**
     * Indica si el plan puede activarse (ambas firmas marcadas y en borrador).
     */
    #[Computed]
    public function puedeActivarse(): bool
    {
        return $this->profesionalFirmado && $this->ciudadanoFirmado
            && $this->plan?->estado === EstadoPlan::Borrador;
    }

    /**
     * Registro de firmas de la versión vigente del plan, o null si aún no hay ninguna marca.
     *
     * La vista lo usa para la fecha de cada firma: no consulta `FirmaPlan` por su cuenta.
     *
     * @return FirmaPlan|null
     */
    #[Computed]
    public function firmaVigente(): ?FirmaPlan
    {
        if (! $this->plan) {
            return null;
        }

        return FirmaPlan::where('plan_id', $this->plan->id)
            ->where('version', $this->plan->version)
            ->first();
    }

    /**
     * Indica si el plan está en estado activo (firmado y vigente).
     */
    #[Computed]
    public function planFirmado(): bool
    {
        return $this->plan?->estado === EstadoPlan::Activo;
    }

    /**
     * Fichas del historial de la historia social disponibles para añadir al diagnóstico.
     *
     * Consulta Ficha directamente por historia_id porque valoracion_id es nullable:
     * las fichas creadas sin valoración formal no se recuperarían vía Valoracion→fichas.
     *
     * @return Collection<int, Ficha>
     */
    #[Computed]
    public function fichasHistorial(): Collection
    {
        $historiaId = $this->plan->historia_id ?? $this->historiaId;

        if (! $historiaId) {
            return collect();
        }

        $query = Ficha::where('historia_id', $historiaId)
            ->with('tipoFicha');

        if ($this->drawerFiltroFecha === 'mes') {
            $query->where('created_at', '>=', now()->subMonth());
        } elseif ($this->drawerFiltroFecha === 'anio') {
            $query->where('created_at', '>=', now()->subYear());
        }

        return $query->orderByDesc('created_at')->get();
    }

    /**
     * Nombre corto del plan según la configuración de la UO del profesional.
     */
    #[Computed]
    public function planNombreCorto(): string
    {
        return auth()->user()->profesional()->with('unidadOrganizativa')->first()?->unidadOrganizativa->plan_nombre_corto ?? 'Plan';
    }

    /**
     * Tipos de plan activos disponibles para la selección en modo creación.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function tiposPlanes(): array
    {
        // Solo los tipos de plan del centro en que se abre (docs/modulo-tipo-centro.md §6.2)
        $centro = app(CentroDeUsuario::class)->centroActivo(auth()->user());
        if ($centro !== null) {
            // Al crear, solo los que se pueden abrir aquí (fase 3, A1.5; regla única en
            // TiposPlanAbribles, U1); el servicio lo vuelve a comprobar.
            $historia = $this->plan === null && $this->historiaId !== null
                ? HistoriaSocial::withoutGlobalScopes()->find($this->historiaId)
                : null;

            $tipos = $historia !== null
                ? app(TiposPlanAbribles::class)->para($historia, $centro)
                : app(ConfiguracionEfectivaCentro::class)->tiposPlan($centro);

            return $tipos->pluck('nombre', 'id')->toArray();
        }

        return TipoPlan::activos()
            ->orderBy('nombre')
            ->pluck('nombre', 'id')
            ->toArray();
    }

    /**
     * Objetivos generales del catálogo disponibles para el tipo de plan.
     * Solo se consulta cuando el modal está abierto en modo catálogo.
     *
     * @return Collection<int, ObjetivoCatalogo>
     */
    #[Computed]
    public function objetivosCatalogo(): Collection
    {
        if (! $this->modalObjetivoAbierto || ! $this->plan?->tipo_plan_id) {
            return collect();
        }

        return ObjetivoCatalogo::where('tipo_plan_id', $this->plan->tipo_plan_id)
            ->where('nivel', 'general')
            ->where('activo', true)
            ->with(['indicador'])
            ->orderBy('orden')
            ->get();
    }

    /**
     * Objetivos específicos del catálogo cuya área temática coincide con alguna ficha del diagnóstico.
     * Solo se consulta cuando el modal está abierto.
     *
     * @return Collection<int, ObjetivoCatalogo>
     */
    #[Computed]
    public function objetivosEspecificosCatalogo(): Collection
    {
        if (! $this->modalObjetivoAbierto || ! $this->plan?->tipo_plan_id) {
            return collect();
        }

        $tipoFichaIds = $this->plan->fichasDiagnostico()
            ->with('ficha')
            ->get()
            ->pluck('ficha.tipo_ficha_id')
            ->filter()
            ->unique()
            ->values();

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
     * IDs de ObjetivoCatalogo ya instanciados en el plan (generales e independientes).
     * Usado en el modal para marcar los ya añadidos.
     *
     * @return array<int>
     */
    #[Computed]
    public function catalogoIdsEnPlan(): array
    {
        if (! $this->plan) {
            return [];
        }

        return $this->plan->objetivos()
            ->whereNotNull('objetivo_catalogo_id')
            ->pluck('objetivo_catalogo_id')
            ->map(fn ($id) => (int) $id)
            ->toArray();
    }

    /**
     * Objetivos específicos del plan creados de forma independiente (sin objetivo general padre).
     *
     * @return Collection<int, PlanObjetivo>
     */
    #[Computed]
    public function objetivosEspecificosIndependientes(): Collection
    {
        if (! $this->plan) {
            return collect();
        }

        return $this->plan->objetivos()
            ->where('nivel', 'especifico')
            ->with(['indicador', 'tipoFicha'])
            ->orderBy('tipo_ficha_id')
            ->orderBy('orden')
            ->get();
    }

    /**
     * Catálogo de prestaciones activas para el selector de actuaciones del Ayuntamiento.
     *
     * @return Collection<int, Prestacion>
     */
    #[Computed]
    public function prestacionesCatalogo(): Collection
    {
        if (! $this->modalActuacionAytoAbierto && ! $this->modalEditarActuacionAytoAbierto) {
            return collect();
        }

        return Prestacion::activas()->orderBy('nombre')->get(['id', 'nombre', 'codigo']);
    }

    /**
     * Listado de profesionales disponibles para el selector de participantes.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function usuariosProfesionales(): Collection
    {
        if (! $this->modalParticipanteAbierto) {
            return collect();
        }

        return User::orderBy('name')->get(['id', 'name']);
    }

    // =========================================================
    // ACCIONES — DRAWER
    // =========================================================

    /**
     * Abre el drawer de selección de fichas del historial.
     */
    public function abrirDrawer(): void
    {
        $this->drawerAbierto = true;
    }

    /**
     * Cierra el drawer de selección de fichas.
     */
    public function cerrarDrawer(): void
    {
        $this->drawerAbierto = false;
    }

    /**
     * Aplica la selección de fichas al diagnóstico del plan.
     * wire:model actualiza fichasSeleccionadas antes de que este método se ejecute.
     * Pide motivo si el plan ya está firmado.
     */
    public function aplicarSeleccionFichas(): void
    {
        $this->exigirEdicion();
        // En modo creación: wire:model ya actualizó $fichasSeleccionadas; solo cerrar.
        if (! $this->plan) {
            unset($this->fichasDiagnostico, $this->camposConDatoPorFicha);
            $this->cerrarDrawer();

            return;
        }

        // wire:model devuelve strings desde el value del checkbox; normalizar a int
        $fichasNuevas = array_map('intval', $this->fichasSeleccionadas);
        $fichasEnBd = $this->plan->fichasDiagnostico()->pluck('ficha_id')->map(fn ($id) => (int) $id)->toArray();

        $anadir = array_diff($fichasNuevas, $fichasEnBd);
        $eliminar = array_diff($fichasEnBd, $fichasNuevas);

        if (empty($anadir) && empty($eliminar)) {
            $this->cerrarDrawer();

            return;
        }

        $this->_aplicarFichas($fichasNuevas);
        $this->cerrarDrawer();
    }

    /**
     * Sincroniza las fichas seleccionadas en la tabla pivote comparando contra el estado en BD.
     * wire:model ya actualiza fichasSeleccionadas antes de que se ejecute este método,
     * por eso la comparación se hace contra la BD y no contra la propiedad en memoria.
     *
     * @param array<int> $fichas IDs de fichas a vincular (como enteros).
     */
    private function _aplicarFichas(array $fichas): void
    {
        $fichasInt = array_map('intval', $fichas);
        $fichasEnBd = $this->plan->fichasDiagnostico()
            ->pluck('ficha_id')
            ->map(fn ($id) => (int) $id)
            ->toArray();

        $eliminar = array_diff($fichasEnBd, $fichasInt);
        if ($eliminar) {
            $this->plan->fichasDiagnostico()
                ->whereIn('ficha_id', $eliminar)
                ->delete();
        }

        $anadir = array_diff($fichasInt, $fichasEnBd);
        foreach ($anadir as $fichaId) {
            $this->plan->fichasDiagnostico()->firstOrCreate(['ficha_id' => $fichaId]);
        }

        $this->fichasSeleccionadas = $fichasInt;
        unset($this->fichasDiagnostico, $this->camposConDatoPorFicha);
    }

    /**
     * Elimina una ficha del diagnóstico del plan.
     * Si el plan está activo pide motivo antes de persistir.
     */
    public function eliminarFichaDiagnostico(int $fichaId): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            // En modo creación: solo quitar del array local.
            $this->fichasSeleccionadas = array_values(
                array_filter($this->fichasSeleccionadas, fn ($id) => (int) $id !== $fichaId)
            );
            unset($this->fichasDiagnostico, $this->camposConDatoPorFicha);

            return;
        }

        if ($this->planFirmado) {
            $this->encolarAccion('eliminarFichaDiagnostico', ['fichaId' => $fichaId]);

            return;
        }

        $this->_eliminarFichaDirecto($fichaId);
    }

    /**
     * Elimina la asociación de una ficha al diagnóstico sin verificar estado del plan.
     */
    private function _eliminarFichaDirecto(int $fichaId): void
    {
        $this->plan->fichasDiagnostico()->where('ficha_id', $fichaId)->delete();
        $this->fichasSeleccionadas = array_values(
            array_filter($this->fichasSeleccionadas, fn ($id) => (int) $id !== $fichaId)
        );
        unset($this->fichasDiagnostico, $this->camposConDatoPorFicha);
    }

    // =========================================================
    // ACCIONES — DIAGNÓSTICO TEXTO
    // =========================================================

    /**
     * Guarda el texto de síntesis del diagnóstico social.
     * Si el plan está activo pide motivo antes de persistir.
     */
    /**
     * Recibe el HTML del editor contenteditable, actualiza la propiedad y persiste.
     * Llamado desde el x-on:blur del editor, reemplazando el botón explícito.
     *
     * @param string $html Contenido HTML del editor.
     */
    public function guardarDiagnosticoDesdeEditor(string $html): void
    {
        $this->exigirEdicion();
        $this->diagnosticoTexto = $html;
        $this->guardarDiagnostico();
    }

    /**
     * Guarda el diagnóstico social del plan (solo quien puede editarlo).
     *
     * @return void
     */
    public function guardarDiagnostico(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        if ($this->planFirmado) {
            $this->encolarAccion('guardarDiagnostico', []);

            return;
        }

        $this->_guardarDiagnosticoDirecto();
    }

    /**
     * Abre el modal de edición para un objetivo existente del plan.
     *
     * @param int $objetivoId ID del PlanObjetivo a editar.
     */
    public function abrirEditarObjetivo(int $objetivoId): void
    {
        $objetivo = PlanObjetivo::where('id', $objetivoId)
            ->where('plan_id', $this->plan?->id)
            ->first();

        if (! $objetivo) {
            return;
        }

        $this->editarObjetivoId = $objetivo->id;
        $this->editarObjetivoTexto = $objetivo->texto;
        $this->editarObjetivoEstado = $objetivo->estado;
        $this->modalEditarObjetivoAbierto = true;
    }

    /**
     * Persiste el texto del objetivo que se está editando.
     */
    public function guardarEdicionObjetivo(): void
    {
        $this->exigirEdicion();
        $this->validate([
            'editarObjetivoTexto' => 'required|string|max:500',
        ]);

        $objetivo = PlanObjetivo::where('id', $this->editarObjetivoId)
            ->where('plan_id', $this->plan?->id)
            ->first();

        if (! $objetivo) {
            return;
        }

        $objetivo->update(['texto' => $this->editarObjetivoTexto]);

        $this->modalEditarObjetivoAbierto = false;
        $this->editarObjetivoId = null;
        $this->editarObjetivoTexto = '';
        $this->editarObjetivoEstado = 'pendiente';

        unset($this->objetivosConIndicadores, $this->objetivosGenerales, $this->objetivosEspecificosIndependientes);
        $this->mensajeExito = 'Objetivo actualizado.';
    }

    /**
     * Elimina el objetivo que se está editando del plan.
     */
    public function eliminarObjetivo(): void
    {
        $this->exigirEdicion();
        if (! $this->editarObjetivoId || ! $this->plan) {
            return;
        }

        $objetivo = PlanObjetivo::where('id', $this->editarObjetivoId)
            ->where('plan_id', $this->plan->id)
            ->first();

        if (! $objetivo) {
            return;
        }

        $objetivo->delete();

        $this->modalEditarObjetivoAbierto = false;
        $this->editarObjetivoId = null;
        $this->editarObjetivoTexto = '';
        $this->editarObjetivoEstado = 'pendiente';

        unset($this->objetivosConIndicadores, $this->objetivosGenerales, $this->objetivosEspecificosIndependientes);
        $this->mensajeExito = 'Objetivo eliminado.';
    }

    /**
     * Persiste el diagnóstico sin verificar estado del plan.
     */
    private function _guardarDiagnosticoDirecto(): void
    {
        $this->plan->update(['diagnostico_social' => $this->diagnosticoTexto]);
        $this->plan = $this->plan->fresh();
    }

    // =========================================================
    // ACCIONES — SEGUIMIENTO Y FIRMAS
    // =========================================================

    /**
     * Guarda la periodicidad y observaciones del seguimiento.
     */
    public function guardarSeguimiento(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        $this->plan->update([
            'periodicidad_seguimiento' => $this->periodicidadSeguimiento,
        ]);

        $this->_actualizarOServicioFirma(['observaciones_seguimiento' => $this->observacionesSeguimiento]);
        $this->mensajeExito = 'Condiciones de seguimiento guardadas.';
    }

    /**
     * Registra o revoca la firma del profesional responsable.
     */
    public function marcarFirmaProfesional(bool $valor): void
    {
        $this->exigirEdicion();
        if (! $this->plan || $this->plan->estado === EstadoPlan::Cerrado) {
            return;
        }

        $this->profesionalFirmado = $valor;
        $this->_actualizarOServicioFirma([
            'profesional_firmado' => $valor,
            'profesional_firmado_en' => $valor ? now() : null,
        ]);
    }

    /**
     * Registra o revoca la firma del ciudadano.
     */
    public function marcarFirmaCiudadano(bool $valor): void
    {
        $this->exigirEdicion();
        if (! $this->plan || $this->plan->estado === EstadoPlan::Cerrado) {
            return;
        }

        $this->ciudadanoFirmado = $valor;
        $this->_actualizarOServicioFirma([
            'ciudadano_firmado' => $valor,
            'ciudadano_firmado_en' => $valor ? now() : null,
        ]);
    }

    /**
     * Guarda la fecha de la firma presencial en el registro de firmas.
     */
    public function guardarFechaFirma(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }
        $this->_actualizarOServicioFirma(['fecha_firma' => $this->fechaFirmaPresencial]);
    }

    /**
     * Crea o actualiza el registro FirmaPlan para la versión actual del plan.
     *
     * @param array<string, mixed> $datos
     */
    private function _actualizarOServicioFirma(array $datos): void
    {
        $firma = FirmaPlan::firstOrNew([
            'plan_id' => $this->plan->id,
            'version' => $this->plan->version,
        ]);

        $firma->setAttribute('metodo_firma', 'manuscrita');
        foreach ($datos as $atributo => $valor) {
            $firma->setAttribute($atributo, $valor);
        }

        $firma->save();
        // La fecha que pinta la vista sale de aquí: que no se quede con la de antes del cambio
        unset($this->firmaVigente);
    }

    /**
     * Activa el plan cuando ambas firmas están marcadas.
     */
    public function activarPlan(): void
    {
        $this->exigirEdicion();
        if (! $this->plan || ! $this->puedeActivarse) {
            return;
        }
        $this->exigirEdicion();

        $this->plan->update([
            'estado' => 'activo',
            'fecha_firma' => $this->fechaFirmaPresencial ?? now()->toDateString(),
        ]);
        $this->plan = $this->plan->fresh();
        $this->mensajeExito = 'Plan activado correctamente.';
    }

    // =========================================================
    // ACCIONES — MODAL DE MOTIVO
    // =========================================================

    /**
     * Encola la acción pendiente y abre el modal de motivo obligatorio.
     *
     * @param array<string, mixed> $params
     */
    private function encolarAccion(string $accion, array $params): void
    {
        $this->motivoAccionPendiente = $accion;
        $this->motivoAccionParams = $params;
        $this->motivoTexto = '';
        $this->modalMotivoAbierto = true;
    }

    /**
     * Confirma el cambio con motivo, registra en historial y ejecuta la acción.
     */
    public function confirmarCambioConMotivo(): void
    {
        $this->exigirEdicion();
        if (empty(trim($this->motivoTexto))) {
            return;
        }
        if (! $this->plan) {
            return;
        }

        $this->plan->registrarCambio(
            auth()->id(),
            trim($this->motivoTexto),
            'discrecional'
        );

        match ($this->motivoAccionPendiente) {
            'guardarPlan' => $this->_guardarPlanDirecto(),
            'guardarDiagnostico' => $this->_guardarDiagnosticoDirecto(),
            'eliminarFichaDiagnostico' => $this->_eliminarFichaDirecto($this->motivoAccionParams['fichaId']),
            default => null,
        };

        $this->modalMotivoAbierto = false;
        $this->motivoAccionPendiente = '';
        $this->motivoAccionParams = [];
        $this->motivoTexto = '';
        $this->mensajeExito = 'Cambio registrado.';
        $this->plan = $this->plan->fresh();
        unset($this->fichasDiagnostico, $this->camposConDatoPorFicha);
    }

    /**
     * Cancela el cambio pendiente y cierra el modal sin persistir.
     */
    public function cancelarCambio(): void
    {
        $this->modalMotivoAbierto = false;
        $this->motivoAccionPendiente = '';
        $this->motivoAccionParams = [];
        $this->motivoTexto = '';
    }

    // =========================================================
    // ACCIONES — CREAR PLAN (modo creación, sin plan previo)
    // =========================================================

    /**
     * Hook de Livewire: crea el borrador en cuanto el usuario elige el tipo de plan.
     * Solo actúa en modo creación (sin plan previo).
     */
    public function updatedTipoPlanId(): void
    {
        if ($this->plan !== null || ! $this->tipoPlanId) {
            return;
        }

        $this->crearNuevoPlan();
    }

    /**
     * Crea un plan de intervención en estado borrador y redirige a su página de edición.
     *
     * @return mixed Redirección a la página del plan recién creado.
     */
    public function crearNuevoPlan(): mixed
    {
        if (! $this->historiaId || ! $this->tipoPlanId) {
            return null;
        }

        $historia = HistoriaSocial::findOrFail($this->historiaId);

        // Todas las reglas de apertura (tipo del centro, plan principal, entrada directa,
        // un plan vigente por tipo) están en el servicio (fase 3, A2.2).
        try {
            $plan = app(PlanDeIntervencionService::class)->crear([
                'historia_id' => $historia->id,
                'tipo_plan_id' => (int) $this->tipoPlanId,
                'estado' => EstadoPlan::Borrador,
                'fecha_inicio' => today()->toDateString(),
                'version' => 1,
                'diagnostico_social' => $this->diagnosticoTexto ?: null,
                'periodicidad_seguimiento' => $this->periodicidadSeguimiento,
            ]);
        } catch (DomainException $e) {
            $this->addError('tipoPlanId', $e->getMessage());

            return null;
        }

        foreach ($this->fichasSeleccionadas as $orden => $fichaId) {
            $plan->fichasDiagnostico()->create([
                'ficha_id' => $fichaId,
                'orden' => $orden,
            ]);
        }

        return $this->redirect(route('intervencion.plan.show', $plan), navigate: true);
    }

    /**
     * Asigna el tipo de plan a un plan existente que no lo tenga.
     * Solo aplicable a planes en borrador.
     */
    public function asignarTipoPlan(): void
    {
        $this->exigirEdicion();
        if (! $this->plan || ! $this->tipoPlanId) {
            return;
        }

        $this->validate([
            'tipoPlanId' => ['required', 'integer', 'exists:tipos_plan,id'],
        ]);

        $this->plan->update(['tipo_plan_id' => $this->tipoPlanId]);
        $this->plan = $this->plan->fresh();
        unset($this->objetivosCatalogo);
        $this->mensajeExito = 'Tipo de plan asignado.';
    }

    // =========================================================
    // ACCIONES — GUARDAR PLAN COMPLETO
    // =========================================================

    /**
     * Guarda en bloque el diagnóstico y las condiciones de seguimiento.
     * Si el plan está firmado y hay cambios, abre el modal de motivo.
     */
    public function guardarPlan(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        if ($this->planFirmado) {
            $this->encolarAccion('guardarPlan', []);

            return;
        }

        $this->_guardarPlanDirecto();
        $this->mensajeExito = 'Plan guardado.';
    }

    /**
     * Persiste diagnóstico y condiciones de seguimiento sin verificar estado del plan.
     */
    private function _guardarPlanDirecto(): void
    {
        $this->plan->update([
            'diagnostico_social' => $this->diagnosticoTexto,
            'periodicidad_seguimiento' => $this->periodicidadSeguimiento,
        ]);
        $this->_actualizarOServicioFirma(['observaciones_seguimiento' => $this->observacionesSeguimiento]);
        $this->plan = $this->plan->fresh();
    }

    // =========================================================
    // ACCIONES — OBJETIVOS
    // =========================================================

    /**
     * Abre el modal de creación de un objetivo general, priorizando el modo catálogo si hay objetivos disponibles.
     */
    public function abrirModalObjetivo(): void
    {
        $this->nuevoObjetivoTexto = '';
        $this->objetivosCatalogoSeleccionados = [];
        $this->modoObjetivo = 'catalogo';
        $this->resetErrorBag();
        $this->modalObjetivoAbierto = true;
        unset($this->objetivosCatalogo, $this->objetivosEspecificosCatalogo);
    }

    /**
     * Instancia en el plan los objetivos generales seleccionados del catálogo,
     * incluyendo sus específicos e indicadores.
     */
    public function guardarObjetivosDesdeCatalogo(): void
    {
        $this->exigirEdicion();
        if (! $this->plan || empty($this->objetivosCatalogoSeleccionados)) {
            return;
        }

        $yaEnPlan = $this->catalogoIdsEnPlan;
        $ordenGeneral = $this->objetivosGenerales->count();

        foreach ($this->objetivosCatalogoSeleccionados as $catalogoId) {
            $catalogoId = (int) $catalogoId;

            if (in_array($catalogoId, $yaEnPlan, true)) {
                continue;
            }

            $objCatalogo = ObjetivoCatalogo::with(['indicador'])
                ->find($catalogoId);

            if (! $objCatalogo) {
                continue;
            }

            if ($objCatalogo->nivel === 'general') {
                $planObjetivo = PlanObjetivo::create([
                    'plan_id' => $this->plan->id,
                    'objetivo_catalogo_id' => $objCatalogo->id,
                    'nivel' => 'general',
                    'texto' => $objCatalogo->texto,
                    'estado' => 'pendiente',
                    'orden' => ++$ordenGeneral,
                ]);

                if ($objCatalogo->indicador) {
                    $planObjetivo->setRelation('objetivoCatalogo', $objCatalogo);
                    $planObjetivo->instanciarIndicador();
                }
            } elseif ($objCatalogo->nivel === 'especifico') {
                $planEsp = PlanObjetivo::create([
                    'plan_id' => $this->plan->id,
                    'objetivo_catalogo_id' => $objCatalogo->id,
                    'nivel' => 'especifico',
                    'tipo_ficha_id' => $objCatalogo->tipo_ficha_id,
                    'texto' => $objCatalogo->texto,
                    'estado' => 'pendiente',
                    'orden' => $objCatalogo->orden,
                ]);

                if ($objCatalogo->indicador) {
                    $planEsp->setRelation('objetivoCatalogo', $objCatalogo);
                    $planEsp->instanciarIndicador();
                }
            }

            $yaEnPlan[] = $catalogoId;
        }

        $añadidos = count($this->objetivosCatalogoSeleccionados);
        $this->modalObjetivoAbierto = false;
        $this->objetivosCatalogoSeleccionados = [];
        unset($this->objetivosGenerales, $this->objetivosConIndicadores, $this->objetivosEspecificosIndependientes, $this->catalogoIdsEnPlan);
        $this->mensajeExito = $añadidos === 1 ? 'Objetivo añadido.' : 'Objetivos añadidos.';
    }

    /**
     * Persiste un nuevo objetivo general de texto libre en el plan.
     */
    public function guardarObjetivo(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        $this->validate(['nuevoObjetivoTexto' => 'required|string|min:3|max:500']);

        PlanObjetivo::create([
            'plan_id' => $this->plan->id,
            'nivel' => 'general',
            'texto' => trim($this->nuevoObjetivoTexto),
            'estado' => 'pendiente',
            'orden' => $this->objetivosGenerales->count() + 1,
        ]);

        $this->modalObjetivoAbierto = false;
        $this->nuevoObjetivoTexto = '';
        unset($this->objetivosGenerales, $this->objetivosConIndicadores);
        $this->mensajeExito = 'Objetivo añadido.';
    }

    // =========================================================
    // ACCIONES — COMPROMISOS CIUDADANO
    // =========================================================

    /**
     * Abre el modal de edición de un compromiso existente del ciudadano.
     *
     * @param int $id ID del PlanActuacionCiudadano a editar.
     */
    public function abrirEditarCompromisoCiudadano(int $id): void
    {
        $compromiso = PlanActuacionCiudadano::where('id', $id)
            ->where('plan_id', $this->plan?->id)
            ->first();

        if (! $compromiso) {
            return;
        }

        $this->editarCompromisoCiudadanoId = $compromiso->id;
        $this->editarCompromisoCiudadanoDescripcion = $compromiso->descripcion;
        $this->resetErrorBag();
        $this->modalEditarCompromisoCiudadanoAbierto = true;
    }

    /**
     * Persiste el texto del compromiso del ciudadano que se está editando.
     */
    public function guardarEdicionCompromisoCiudadano(): void
    {
        $this->exigirEdicion();
        $this->validate([
            'editarCompromisoCiudadanoDescripcion' => 'required|string|min:3|max:500',
        ]);

        $compromiso = PlanActuacionCiudadano::where('id', $this->editarCompromisoCiudadanoId)
            ->where('plan_id', $this->plan?->id)
            ->first();

        if (! $compromiso) {
            return;
        }

        $compromiso->update(['descripcion' => trim($this->editarCompromisoCiudadanoDescripcion)]);

        $this->modalEditarCompromisoCiudadanoAbierto = false;
        $this->editarCompromisoCiudadanoId = null;
        $this->editarCompromisoCiudadanoDescripcion = '';
        unset($this->actuacionesCiudadano);
        $this->mensajeExito = 'Compromiso actualizado.';
    }

    /**
     * Elimina el compromiso del ciudadano que se está editando.
     */
    public function eliminarCompromisoCiudadano(): void
    {
        $this->exigirEdicion();
        if (! $this->editarCompromisoCiudadanoId || ! $this->plan) {
            return;
        }

        $compromiso = PlanActuacionCiudadano::where('id', $this->editarCompromisoCiudadanoId)
            ->where('plan_id', $this->plan->id)
            ->first();

        if (! $compromiso) {
            return;
        }

        $compromiso->delete();

        $this->modalEditarCompromisoCiudadanoAbierto = false;
        $this->editarCompromisoCiudadanoId = null;
        $this->editarCompromisoCiudadanoDescripcion = '';
        unset($this->actuacionesCiudadano);
        $this->mensajeExito = 'Compromiso eliminado.';
    }

    /**
     * Abre el modal de creación de un compromiso del ciudadano.
     */
    public function abrirModalCompromiso(): void
    {
        $this->nuevoCompromisoDescripcion = '';
        $this->resetErrorBag();
        $this->modalCompromisoAbierto = true;
    }

    /**
     * Persiste un nuevo compromiso del ciudadano en el plan.
     */
    public function guardarCompromisoCiudadano(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        $this->validate(['nuevoCompromisoDescripcion' => 'required|string|min:3|max:500']);

        PlanActuacionCiudadano::create([
            'plan_id' => $this->plan->id,
            'descripcion' => trim($this->nuevoCompromisoDescripcion),
            'estado' => 'pendiente',
            'orden' => $this->actuacionesCiudadano->count() + 1,
        ]);

        $this->modalCompromisoAbierto = false;
        $this->nuevoCompromisoDescripcion = '';
        unset($this->actuacionesCiudadano);
        $this->mensajeExito = 'Compromiso añadido.';
    }

    // =========================================================
    // ACCIONES — ACTUACIONES AYUNTAMIENTO
    // =========================================================

    /**
     * Abre el modal de creación de una actuación del Ayuntamiento.
     */
    public function abrirModalActuacionAyto(): void
    {
        $this->nuevaActuacionPrestacionId = null;
        $this->nuevaActuacionDescripcion = '';
        $this->resetErrorBag();
        $this->modalActuacionAytoAbierto = true;
    }

    /**
     * Persiste una nueva actuación del Ayuntamiento vinculada a una prestación.
     */
    public function guardarActuacionAyto(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        $this->validate(['nuevaActuacionPrestacionId' => 'required|exists:prestaciones,id']);

        PlanActuacionAyuntamiento::create([
            'plan_id' => $this->plan->id,
            'prestacion_id' => $this->nuevaActuacionPrestacionId,
            'descripcion_especifica' => $this->nuevaActuacionDescripcion ?: null,
            'estado' => 'pendiente',
            'orden' => $this->actuacionesAyuntamiento->count() + 1,
        ]);

        $this->modalActuacionAytoAbierto = false;
        $this->nuevaActuacionPrestacionId = null;
        $this->nuevaActuacionDescripcion = '';
        unset($this->actuacionesAyuntamiento);
        $this->mensajeExito = 'Actuación añadida.';
    }

    /**
     * Abre el modal de edición de una actuación del Ayuntamiento existente.
     *
     * @param int $id ID del PlanActuacionAyuntamiento a editar.
     */
    public function abrirEditarActuacionAyto(int $id): void
    {
        $actuacion = PlanActuacionAyuntamiento::where('id', $id)
            ->where('plan_id', $this->plan?->id)
            ->first();

        if (! $actuacion) {
            return;
        }

        $this->editarActuacionAytoId = $actuacion->id;
        $this->editarActuacionAytoPrestacionId = $actuacion->prestacion_id;
        $this->editarActuacionAytoDescripcion = $actuacion->descripcion_especifica ?? '';
        $this->resetErrorBag();
        unset($this->prestacionesCatalogo);
        $this->modalEditarActuacionAytoAbierto = true;
    }

    /**
     * Persiste los cambios de la actuación del Ayuntamiento que se está editando.
     */
    public function guardarEdicionActuacionAyto(): void
    {
        $this->exigirEdicion();
        $this->validate([
            'editarActuacionAytoPrestacionId' => 'required|exists:prestaciones,id',
        ]);

        $actuacion = PlanActuacionAyuntamiento::where('id', $this->editarActuacionAytoId)
            ->where('plan_id', $this->plan?->id)
            ->first();

        if (! $actuacion) {
            return;
        }

        $actuacion->update([
            'prestacion_id' => $this->editarActuacionAytoPrestacionId,
            'descripcion_especifica' => $this->editarActuacionAytoDescripcion ?: null,
        ]);

        $this->modalEditarActuacionAytoAbierto = false;
        $this->editarActuacionAytoId = null;
        $this->editarActuacionAytoPrestacionId = null;
        $this->editarActuacionAytoDescripcion = '';
        unset($this->actuacionesAyuntamiento, $this->prestacionesCatalogo);
        $this->mensajeExito = 'Actuación actualizada.';
    }

    /**
     * Elimina la actuación del Ayuntamiento que se está editando.
     */
    public function eliminarActuacionAyto(): void
    {
        $this->exigirEdicion();
        if (! $this->editarActuacionAytoId || ! $this->plan) {
            return;
        }

        $actuacion = PlanActuacionAyuntamiento::where('id', $this->editarActuacionAytoId)
            ->where('plan_id', $this->plan->id)
            ->first();

        if (! $actuacion) {
            return;
        }

        $actuacion->delete();

        $this->modalEditarActuacionAytoAbierto = false;
        $this->editarActuacionAytoId = null;
        $this->editarActuacionAytoPrestacionId = null;
        $this->editarActuacionAytoDescripcion = '';
        unset($this->actuacionesAyuntamiento, $this->prestacionesCatalogo);
        $this->mensajeExito = 'Actuación eliminada.';
    }

    // =========================================================
    // ACCIONES — PARTICIPANTES
    // =========================================================

    /**
     * Abre el modal de adición de un profesional participante.
     */
    public function abrirModalParticipante(): void
    {
        $this->nuevoParticipanteUserId = null;
        $this->nuevoParticipanteRol = '';
        $this->resetErrorBag();
        $this->modalParticipanteAbierto = true;
    }

    /**
     * Persiste un nuevo participante profesional en el plan.
     */
    public function guardarParticipante(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        $this->validate([
            'nuevoParticipanteUserId' => 'required|exists:users,id',
            'nuevoParticipanteRol' => 'required|string|min:2|max:200',
        ]);

        PlanParticipante::create([
            'plan_id' => $this->plan->id,
            'user_id' => $this->nuevoParticipanteUserId,
            'rol_en_plan' => trim($this->nuevoParticipanteRol),
            'fecha_inicio' => now()->toDateString(),
        ]);

        $this->modalParticipanteAbierto = false;
        $this->nuevoParticipanteUserId = null;
        $this->nuevoParticipanteRol = '';
        unset($this->participantes);
        $this->mensajeExito = 'Participante añadido.';
    }

    // =========================================================
    // ACCIONES — CIERRE DEL PLAN
    // =========================================================

    /**
     * Abre el modal de cierre del plan limpiando el estado previo.
     */
    public function abrirModalCierre(): void
    {
        $this->modalCierreAbierto = true;
        $this->motivoCierre = '';
        $this->notasCierre = '';
    }

    /**
     * Cierra el modal de cierre sin persistir ningún cambio.
     */
    public function cerrarModalCierre(): void
    {
        $this->modalCierreAbierto = false;
    }

    /**
     * Cierra el plan con el motivo seleccionado y registra el cambio en el historial.
     * Si hay notas y el plan tiene historia_id, crea un apunte privado.
     */
    public function confirmarCierrePlan(): void
    {
        $this->exigirEdicion();
        if (! $this->plan || empty($this->motivoCierre)) {
            return;
        }
        $this->exigirEdicion();

        $this->plan->registrarCambio(
            auth()->id(),
            'Cierre del plan: '.($this->motivosCierre[$this->motivoCierre] ?? $this->motivoCierre)
                .($this->notasCierre ? ". {$this->notasCierre}" : ''),
            'discrecional'
        );

        $this->plan->update([
            'estado' => 'cerrado',
            'fecha_cierre' => now()->toDateString(),
            'motivo_cierre' => $this->motivoCierre,
        ]);

        if ($this->notasCierre && $this->plan->historia_id) {
            app(AnotacionService::class)->registrar(
                ContextoActuacion::desdeHistoria(HistoriaSocial::withoutGlobalScopes()->findOrFail($this->plan->historia_id), auth()->user(), $this->plan->id),
                "Cierre del plan: {$this->notasCierre}",
                VisibilidadApunte::Profesionales,
            );
        }

        $this->modalCierreAbierto = false;
        $this->mensajeExito = 'Plan cerrado correctamente.';
        $this->plan = $this->plan->fresh();
        unset($this->objetivosGenerales, $this->objetivosConIndicadores);
    }

    // =========================================================
    // ACCIONES — VALORACIÓN DE INDICADORES
    // =========================================================

    /**
     * Guarda la valoración de un indicador del plan.
     * Verifica que el indicador pertenece al plan antes de persistir.
     *
     * @param int $indicadorId ID de PlanObjetivoIndicador
     * @param string $valor Valor de la valoración
     */
    public function guardarValoracionIndicador(int $indicadorId, string $valor): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        $indicador = PlanObjetivoIndicador::findOrFail($indicadorId);

        if ($indicador->planObjetivo->plan_id !== $this->plan->id) {
            return;
        }

        $indicador->registrarValoracion($valor);
        $this->valoracionesIndicadores[$indicadorId] = $valor;
        $this->mensajeExito = 'Valoración guardada.';
    }

    // =========================================================
    // GENERACIÓN PDF
    // =========================================================

    /**
     * Genera y descarga el PDF del plan de intervención.
     */
    public function generarPdf(): StreamedResponse
    {
        if (! $this->plan) {
            abort(404);
        }
        $this->authorize('view', $this->plan);

        $service = app(PlanPdfService::class);

        return response()->streamDownload(
            fn () => print ($service->generar($this->plan)),
            $service->nombre($this->plan),
            ['Content-Type' => 'application/pdf']
        );
    }

    // =========================================================
    // RENDER
    // =========================================================

    /**
     * Origen de un plan especializado nacido de una derivación (fase 3, B4.3): centro del
     * plan principal y si el usuario puede verlo.
     *
     * @return array{centro: string, url: string|null}|null
     */
    #[Computed]
    public function origenDerivacion(): ?array
    {
        if ($this->plan?->plan_asp_id === null) {
            return null;
        }

        $principal = PlanDeIntervencion::withoutGlobalScopes()->with('centro')->find($this->plan->plan_asp_id);

        if ($principal === null) {
            return null;
        }

        return [
            'centro' => $principal->centro->nombre ?? 'su centro',
            'url' => auth()->user()->can('view', $principal) ? route('intervencion.plan.show', $principal) : null,
        ];
    }

    /**
     * Derivaciones hechas desde cada objetivo del plan principal (fase 3, TF-CIR-27).
     *
     * @return Collection<int|string, EloquentCollection<int, Derivacion>>
     */
    #[Computed]
    public function derivacionesPorObjetivo(): Collection
    {
        if ($this->plan === null) {
            return collect();
        }

        return Derivacion::where('plan_origen_id', $this->plan->id)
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
        if ($this->plan === null || ! auth()->user()->can('solicitud.ver')) {
            return collect();
        }

        $solicitudes = SolicitudPrestacion::with('prestacion')->where('plan_id', $this->plan->id)->whereNotNull('plan_objetivo_id')->get()
            ->map(fn ($s) => ['objetivo' => $s->plan_objetivo_id, 'nombre' => 'Solicitud: '.$s->prestacion->nombre, 'estado' => $s->estado->label(), 'tono' => $s->estado->tono(), 'url' => route('prestaciones.solicitud', $s)]);
        $prestaciones = PrestacionPersona::with('prestacion')->where('plan_id', $this->plan->id)->whereNotNull('plan_objetivo_id')->get()
            ->map(fn ($p) => ['objetivo' => $p->plan_objetivo_id, 'nombre' => $p->prestacion->nombre, 'estado' => $p->estado->label(), 'tono' => $p->estado->tono(), 'url' => null]);

        return $solicitudes->concat($prestaciones)->groupBy('objetivo');
    }

    /**
     * Refresca lo que depende de las derivaciones cuando el componente de derivaciones avisa.
     *
     * @return void
     */
    #[On('derivaciones-cambiadas')]
    public function refrescarDerivaciones(): void
    {
        unset($this->derivacionesPorObjetivo);
    }

    /**
     * Rechaza en el servidor cualquier escritura sobre un plan que el usuario no puede editar (F3-3).
     *
     * Ocultar los botones no basta: quien ve un plan ajeno (el TSR ante el PIA, el
     * psicólogo ante el PISO) no debe poder escribir llamando a la acción por Livewire.
     * En modo creación (sin plan) no hay nada que comprobar todavía.
     *
     * @return void
     */
    private function exigirEdicion(): void
    {
        if ($this->plan !== null) {
            $this->authorize('update', $this->plan);
        }

        // R1: crear o editar un plan es una actuación en el centro del plan (o el activo, al crearlo)
        app(CentroDeUsuario::class)->exigirActuacion(auth()->user(), $this->plan?->centro);
    }

    /**
     * Si el usuario puede editar el plan (para mostrar u ocultar las acciones).
     *
     * @return bool
     */
    #[Computed]
    public function puedeEditar(): bool
    {
        // R1: sin adscripción al centro del plan, el plan se ve en lectura
        return app(CentroDeUsuario::class)->puedeActuar(auth()->user(), $this->plan?->centro)
            && ($this->plan === null || auth()->user()->can('update', $this->plan));
    }

    /**
     * Renderiza la vista del plan de intervención con el layout operativo.
     */
    public function render(): View
    {
        return view('intervencion::livewire.plan-page')
            ->layout('layouts.operativo');
    }
}
