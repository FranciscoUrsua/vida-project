<?php

namespace Modules\Intervencion\Http\Livewire;

use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Queries\AccesosExpedienteQuery;
use App\Services\AccesoExpediente;
use App\Services\PresentacionPersona;
use App\Support\Fichas\ValorCampo;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Agenda\Enums\CanalSolicitudCita;
use Modules\Agenda\Enums\DestinoCita;
use Modules\Agenda\Enums\HerramientaCita;
use Modules\Agenda\Enums\UrgenciaCita;
use Modules\Agenda\Livewire\Citas\Concerns\FormularioSolicitudCita;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\SolicitudCita;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Services\Citas\AtencionCitaService;
use Modules\Agenda\Services\Citas\ResumenCita;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Plaza;
use Modules\Centro\Models\Prescripcion;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Centro\Services\PrescripcionService;
use Modules\Ciudadania\Enums\ImplicacionFuncional;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\TipoRelacion;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Ciudadania\Models\UnidadConvivenciaMiembro;
use Modules\Escalas\Models\PaseEscala;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Enums\TipoApunte;
use Modules\Intervencion\Enums\TipoEntrevista;
use Modules\Intervencion\Enums\VisibilidadApunte;
use Modules\Intervencion\Models\Apunte;
use Modules\Intervencion\Models\Entrevista;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanObjetivo;
use Modules\Intervencion\Models\SeguimientoPlan;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoValoracion;
use Modules\Intervencion\Models\Valoracion;
use Modules\Intervencion\Services\Actuaciones\AnotacionService;
use Modules\Intervencion\Services\Actuaciones\ContextoActuacion;
use Modules\Intervencion\Services\Actuaciones\PaseEscalaService;
use Modules\Intervencion\Services\Asignacion\AsignacionReferenciaService;
use Modules\Intervencion\Services\EvaluacionObjetivosService;
use Modules\Intervencion\Services\Planes\TiposPlanAbribles;
use Modules\Intervencion\Services\PlanPdfService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pantalla principal de trabajo con el ciudadano.
 *
 * Concentra el timeline de la Historia Social y las siete herramientas de registro.
 * La ruta aplica `can:view,historia` usando HistoriaSocialPolicy.
 *
 * @see docs/instrucciones-cli/ui-intervencion-entrega3.md
 *
 * Propiedades computadas expuestas como propiedades mágicas por Livewire 4 #[Computed]:
 *
 * @property-read Ciudadano|null $ciudadano
 * @property-read list<string> $centrosDeLaPersona
 * @property-read Ciudadano|null $ciudadanoSeleccionadoUc
 * @property-read Collection<int, Apunte> $apuntesHS
 * @property-read PlanDeIntervencion|null $planPrincipalActivo
 * @property-read PlanDeIntervencion|null $planActivo
 * @property-read UnidadConvivencia|null $ucVigente
 * @property-read Collection<int, UnidadConvivenciaMiembro> $ucMiembrosActivos
 * @property-read Ciudadano|null $representante
 * @property-read Collection<int|string, array{etiqueta: string, miembros: Collection<int, Ciudadano>}> $relacionesAgrupadas
 * @property-read array<int, array{visible: bool, id: int|null, nombre: string, url: string|null, ciudadano: Ciudadano|null}> $personasRelacionadas
 * @property-read Collection<int, Audit> $accesosRecientes
 * @property-read bool $puedeVerTodosLosAccesos
 * @property-read Collection<int, Prescripcion> $prescripcionesActivas
 * @property-read Prescripcion|null $prescripcionAbierta
 * @property-read Cita|null $citaVinculable
 * @property-read bool $puedeSolicitarCita
 * @property-read array<int, string> $tiposCitaSeguimiento
 * @property-read bool $modoLectura
 * @property-read bool $puedeAbrirPlan
 * @property-read string $planNombreCorto
 * @property-read bool $puedeActuar
 * @property-read bool $puedeSeguirPlan
 * @property-read Collection<int, PlanObjetivo> $objetivosParaEvaluar
 */
#[Layout('layouts.operativo')]
class CiudadanoPage extends Component
{
    use FormularioSolicitudCita;

    /**
     * Caja de herramientas del expediente, en el orden en que se pintan. `fullpage` indica
     * si la herramienta abre su propia pantalla en lugar de un panel.
     *
     * @var list<array{id: string, label: string, icon: string, fullpage: bool}>
     */
    public const HERRAMIENTAS = [
        ['id' => 'entrevista', 'label' => 'Entrevista',  'icon' => 'chat-bubble-left',         'fullpage' => false],
        ['id' => 'anotacion',  'label' => 'Anotación',   'icon' => 'pencil',                   'fullpage' => false],
        ['id' => 'gestion',    'label' => 'Gestión',     'icon' => 'share',                    'fullpage' => false],
        ['id' => 'valoracion', 'label' => 'Valoración',  'icon' => 'clipboard-document-check', 'fullpage' => true],
        ['id' => 'escala',     'label' => 'Escala',      'icon' => 'chart-bar',                'fullpage' => true],
        ['id' => 'informes',   'label' => 'Informes',    'icon' => 'document-text',            'fullpage' => true],
        ['id' => 'encargo',    'label' => 'Encargo profesional', 'icon' => 'briefcase',        'fullpage' => false],
    ];

    /** @var HistoriaSocial Inyectada por route model binding */
    public HistoriaSocial $historia;

    /** @var string Filtro del timeline: 'todos' | 'plan' | 'entrevista' */
    public string $filtroHS = 'todos';

    /** @var int|null Prescripción abierta en la modal de resumen (U2) */
    public ?int $prescripcionAbiertaId = null;

    /** @var bool Formulario de cancelación visible en la modal (U2.1) */
    public bool $cancelandoPrescripcion = false;

    /** @var string Motivo de la cancelación de la prescripción (U2.1) */
    public string $motivoCancelacion = '';

    /** @var bool Unidad de convivencia expandida */
    public bool $ucExpandida = false;

    /** @var array<int, bool> IDs de apuntes expandidos en el timeline */
    public array $apuntesExpandidos = [];

    /** @var string|null Herramienta activa */
    public ?string $herramientaActiva = null;

    /** Herramientas de la caja que son actuaciones sobre la persona (R1): exigen poder actuar. */
    private const HERRAMIENTAS_DE_ACTUACION = ['entrevista', 'anotacion', 'gestion', 'valoracion', 'escala', 'cita'];

    /** @var int|null Cita con la que se abrió el expediente desde la agenda (?cita=). */
    #[Url(as: 'cita', except: null)]
    public ?int $citaPedida = null;

    /** @var bool Si el apunte que se guarde se vincula a la cita propuesta (marcado por defecto). */
    public bool $vincularCita = true;

    /** Tipo de apunte sugerido visualmente según la herramienta activa. No filtra solo. */
    public ?string $filtroSugerido = null;

    /** ID del apunte cuyo detalle se muestra en el modal. */
    public ?int $modalApunteId = null;

    /** Valor del enum TipoApunte del apunte en el modal. */
    public ?string $modalApunteTipo = null;

    /** Datos del apunte para el modal (array serializable para Livewire). */
    /** @var array<string, mixed> */
    public array $modalApunteDatos = [];

    /** Controla si el modal de detalle de apunte está abierto. */
    public bool $modalApunteAbierto = false;

    // --- Modal UC ---

    /** @var bool Modal de gestión de UC abierto */
    public bool $modalUcAbierto = false;

    /** @var string Texto de búsqueda para añadir miembro a la UC */
    public string $ucBusqueda = '';

    /** @var int|null ID de UnidadConvivenciaMiembro en proceso de confirmación de baja */
    public ?int $ucMiembroParaBaja = null;

    /** @var int|null ciudadano_id seleccionado para confirmar su adición a la UC */
    public ?int $ucCiudadanoSeleccionado = null;

    /** @var string Mensaje de feedback de operación exitosa o error */
    public string $ucMensaje = '';

    // --- Modal relaciones ---

    /** @var bool Modal de todas las relaciones abierto */
    public bool $modalRelacionesAbierto = false;

    /** @var bool Modal de datos de contacto del representante abierto */
    public bool $modalRepresentanteAbierto = false;

    // -------------------------------------------------------------------------
    // Formularios de herramientas inline
    // -------------------------------------------------------------------------

    /** @var array<string, mixed> */
    public array $formEntrevista = [
        'tipo' => 'seguimiento',
        'modalidad' => 'presencial',
        'notas' => '',
        'generar_valoracion' => false,
        'programar_seguimiento' => false,
        'fecha_siguiente_seguimiento' => '',
        'solicitar_cita' => false,
        'tipo_cita_id' => '',
    ];

    /** @var array<int|string, string> Valoración del seguimiento por id de indicador (fase 3, bloque C). */
    public array $valoracionesSeguimiento = [];

    /** @var array<int|string, string> Estado confirmado por id de objetivo (fase 3, bloque C). */
    public array $estadosObjetivos = [];

    /** Último seguimiento registrado aquí, para solicitar prestaciones desde él (fase 3 bis, paso 7). */
    public ?int $ultimoSeguimientoId = null;

    /** @var string|null Aviso tras solicitar una cita (o por qué no se pudo). */
    public ?string $avisoCita = null;

    /** @var array<string, mixed> */
    public array $formAnotacion = [
        'contenido' => '',
        'visibilidad' => 'profesionales',
    ];

    /** @var array<string, mixed> */
    public array $formGestion = [
        'tipo_gestion' => '',
        'recurso_interlocutor' => '',
        'descripcion' => '',
    ];

    /** @var array<string, mixed> */
    public array $formValoracion = [
        'tipo_ficha_id' => '',
    ];

    /** @var array<string, mixed> */
    public array $formEscala = [
        'tipo_escala_id' => '',
    ];

    // -------------------------------------------------------------------------
    // Propiedades computadas
    // -------------------------------------------------------------------------

    /**
     * Ciudadano titular de la Historia Social, autorizado por la policy en cada
     * petición (la apertura ya se auditó en mount).
     *
     * @return Ciudadano|null
     */
    #[Computed]
    public function ciudadano(): ?Ciudadano
    {
        return app(AccesoExpediente::class)->ciudadano(Auth::user(), $this->historia->ciudadano_id, registrar: false);
    }

    /**
     * Apuntes visibles de la Historia Social, aplicando el filtro activo.
     *
     * @return Collection<int, Apunte>
     */
    #[Computed]
    public function apuntesHS(): Collection
    {
        $query = Apunte::withoutGlobalScopes()
            ->where('historia_id', $this->historia->id)
            ->visiblesParaUsuario(Auth::id())
            // La marca del encargo (EA-6) necesita el área y el centro del encargo
            ->with(['autor.profesional', 'derivacion.area', 'derivacion.centroDestino'])
            ->latest();

        $mapaFiltro = [
            'plan' => TipoApunte::PlanIntervencion,
            'entrevista' => TipoApunte::Entrevista,
            'anotacion' => TipoApunte::Anotacion,
            'derivacion' => TipoApunte::Derivacion,
            'gestion' => TipoApunte::GestionCoordinacion,
            'valoracion' => TipoApunte::Valoracion,
            'escala' => TipoApunte::Escala,
        ];

        if (isset($mapaFiltro[$this->filtroHS])) {
            $query->where('tipo', $mapaFiltro[$this->filtroHS]);
        }

        return $query->get();
    }

    /**
     * Plan principal (el PISO) activo de la Historia Social.
     *
     * Antes `pisoActivo()`, que lo buscaba por `tipo = general_asp` y confundía con el
     * PISO cualquier otro plan de ASP. Desde la fase 3 (F3-1) el plan principal lo
     * decide su tipo de plan (`tipos_plan.es_principal`).
     *
     * @return PlanDeIntervencion|null
     */
    #[Computed]
    public function planPrincipalActivo(): ?PlanDeIntervencion
    {
        return PlanDeIntervencion::withoutGlobalScopes()
            ->where('historia_id', $this->historia->id)
            ->principal()
            ->where('estado', EstadoPlan::Activo)
            ->latest()
            ->first();
    }

    /**
     * Plan en curso al que se vinculan los apuntes y la cita de seguimiento de esta pantalla.
     *
     * Con varios planes por persona (fase 3, F3-1), el plan principal en curso; si no hay,
     * el último en curso del que el usuario es responsable (p. ej. el PIA en el CIAM).
     *
     * @return PlanDeIntervencion|null
     */
    #[Computed]
    public function planActivo(): ?PlanDeIntervencion
    {
        return PlanDeIntervencion::enCursoParaApuntes($this->historia->id, (int) Auth::id());
    }

    /**
     * Planes en curso de la persona para el bloque «Planes de la persona» (fase 3, A3.5).
     *
     * Uno por tipo de plan (la versión vigente; la sustituida en revisión solo si no hay
     * otra), el principal primero. El enlace solo se da a quien puede ver el plan.
     *
     * @return Collection<int, array{plan: PlanDeIntervencion, principal: bool, tipo: string, centro: string, responsable: string, estado: string, proximo_seguimiento: string|null, url: string|null}>
     */
    #[Computed]
    public function planesDeLaPersona(): Collection
    {
        $usuario = Auth::user();

        return PlanDeIntervencion::withoutGlobalScopes()
            ->with(['tipoPlan', 'centro', 'profesionalResponsable.profesional'])
            ->where('historia_id', $this->historia->id)
            ->whereIn('estado', ['borrador', 'activo', 'en_revision'])
            ->orderByRaw("CASE estado WHEN 'activo' THEN 0 WHEN 'borrador' THEN 1 ELSE 2 END")
            ->latest()
            ->get()
            ->unique(fn (PlanDeIntervencion $plan) => $plan->tipo_plan_id ?? 'sin_tipo_'.$plan->id)
            ->sortByDesc(fn (PlanDeIntervencion $plan) => $plan->esPrincipal())
            ->map(fn (PlanDeIntervencion $plan) => [
                'plan' => $plan,
                'principal' => $plan->esPrincipal(),
                'tipo' => $plan->tipoPlan->nombre ?? $this->planNombreCorto,
                'centro' => $plan->centro->nombre_corto ?? $plan->centro->nombre ?? '—',
                'responsable' => $plan->profesionalResponsable?->nombreVisible() ?? '—',
                'estado' => $plan->estado->label(),
                'proximo_seguimiento' => $plan->seguimientos()->latest()->value('fecha_siguiente_seguimiento'),
                'url' => $usuario->can('view', $plan) ? route('intervencion.plan.show', $plan) : null,
            ])
            ->values();
    }

    /**
     * Tipos de ficha disponibles para la herramienta de Valoración.
     *
     * @return Collection<int, TipoFicha>
     */
    #[Computed]
    public function tiposFicha(): Collection
    {
        // Solo las fichas del centro en que se atiende (docs/modulo-tipo-centro.md §6.2)
        $centro = app(CentroDeUsuario::class)->centroActivo(auth()->user());

        return $centro !== null
            ? app(ConfiguracionEfectivaCentro::class)->tiposFicha($centro)->sortBy('nombre')->values()
            : TipoFicha::where('activo', true)->deValoracion()->orderBy('nombre')->get();
    }

    /**
     * Tipos de escala disponibles para la herramienta de Escala.
     *
     * @return Collection<int, TipoEscala>
     */
    #[Computed]
    public function tiposEscala(): Collection
    {
        return TipoEscala::where('activa', true)->orderBy('nombre')->get();
    }

    /**
     * Últimos 5 accesos al expediente filtrados según la visibilidad del usuario.
     *
     * @return Collection<int, Audit>
     */
    #[Computed]
    public function accesosRecientes(): Collection
    {
        $ciudadano = $this->ciudadano;
        if (! $ciudadano) {
            return collect();
        }

        return app(AccesosExpedienteQuery::class)
            ->paraUsuario(Auth::user(), $ciudadano, $this->historia)
            ->limit(5)
            ->get();
    }

    /**
     * Indica si el usuario puede ver todos los accesos o únicamente los propios.
     * Controla la visibilidad del enlace "Ver todo" en el widget.
     */
    #[Computed]
    public function puedeVerTodosLosAccesos(): bool
    {
        return app(AccesosExpedienteQuery::class)->puedeVerTodos(Auth::user(), $this->historia);
    }

    /**
     * Persona elegida para añadir a la unidad de convivencia, pendiente de confirmar.
     *
     * @return Ciudadano|null
     */
    #[Computed]
    public function ciudadanoSeleccionadoUc(): ?Ciudadano
    {
        return $this->ucCiudadanoSeleccionado !== null ? Ciudadano::find($this->ucCiudadanoSeleccionado) : null;
    }

    /**
     * Centros asignados a la persona (vigentes), para la cabecera del expediente: la misma
     * fuente que el bloque «Centro y referencia» de la ficha (`AsignacionCentro`). Vacío si no
     * tiene ninguno («Sin centro asignado»).
     *
     * @return list<string>
     */
    #[Computed]
    public function centrosDeLaPersona(): array
    {
        return AsignacionCentro::where('ciudadano_id', $this->historia->ciudadano_id)
            ->vigentes()
            // Solo con el centro vivo (un centro dado de baja no se nombra)
            ->whereHas('centro')
            ->with('centro')
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->get()
            ->map(fn (AsignacionCentro $asignacion): string => $asignacion->centro->nombre)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Nombre corto (o completo) de la UO responsable de la Historia Social.
     * Se muestra en la cabecera del ciudadano sustituyendo al ID numérico de UO.
     */
    #[Computed]
    public function uoNombre(): ?string
    {
        return $this->historia->unidadOrganizativa->nombre_corto
            ?? $this->historia->unidadOrganizativa->nombre
            ?? null;
    }

    /**
     * Nombre corto del Plan de Intervención según la UO de la Historia Social.
     * Fallback: «Plan».
     */
    #[Computed]
    public function planNombreCorto(): string
    {
        return $this->historia->unidadOrganizativa->plan_nombre_corto ?? 'Plan';
    }

    /**
     * Nombre completo del Plan de Intervención según la UO de la Historia Social.
     * Fallback: «Plan de intervención».
     */
    #[Computed]
    public function planNombreCompleto(): string
    {
        return $this->historia->unidadOrganizativa->plan_nombre_completo ?? 'Plan de intervención';
    }

    /**
     * Documento de identidad vigente del ciudadano.
     */
    #[Computed]
    public function ciudadanoDocumento(): ?string
    {
        $doc = $this->ciudadano?->documentoVigente;

        return $doc ? strtoupper($doc->tipo).' '.$doc->valor : null;
    }

    /**
     * Teléfono de contacto del ciudadano.
     */
    #[Computed]
    public function ciudadanoTelefono(): ?string
    {
        return $this->ciudadano->telefono ?? null;
    }

    /**
     * Correo electrónico de contacto del ciudadano.
     */
    #[Computed]
    public function ciudadanoEmail(): ?string
    {
        return $this->ciudadano->email ?? null;
    }

    /**
     * UC vigente del ciudadano (primera activa), con miembros y ciudadanos cargados.
     */
    #[Computed]
    public function ucVigente(): ?UnidadConvivencia
    {
        if (! $this->ciudadano) {
            return null;
        }

        return $this->ciudadano
            ->unidadesConvivenciaActivas()
            ->with(['miembrosActivos.ciudadano'])
            ->first();
    }

    /**
     * Miembros activos de la UC vigente con datos de ciudadano cargados.
     *
     * @return Collection<int, UnidadConvivenciaMiembro>
     */
    #[Computed]
    public function ucMiembrosActivos(): Collection
    {
        // Sin AmbitoUoScope: un conviviente puede ser de otra UO. Qué se muestra de él
        // lo decide PresentacionPersona (personasRelacionadas).
        return $this->ucVigente
            ? $this->ucVigente->miembrosActivos()
                ->with(['ciudadano' => fn ($q) => $q->withoutGlobalScope(AmbitoUoScope::class)])
                ->get()
            : collect();
    }

    /**
     * Ciudadanos que coinciden con la búsqueda, excluyendo miembros actuales y titular.
     * Carga en PHP porque los campos de nombre están cifrados (mismo patrón que BuscarCiudadanoPage).
     *
     * @return Collection<int, Ciudadano>
     */
    #[Computed]
    public function ucResultadosBusqueda(): Collection
    {
        if (strlen(trim($this->ucBusqueda)) < 2 || ! $this->ciudadano) {
            return collect();
        }

        $excluidos = $this->ucMiembrosActivos
            ->pluck('ciudadano_id')
            ->push($this->ciudadano->id)
            ->all();

        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)
            ->whereNotIn('id', $excluidos)
            ->limit(500)
            ->get()
            ->filter(fn ($c) => str_contains(
                mb_strtolower($c->nombre.' '.$c->apellido1.' '.($c->apellido2 ?? '')),
                mb_strtolower(trim($this->ucBusqueda))
            ))
            // Colectivos protegidos: quien no puede ver a la persona no la encuentra (CLAUDE.md §3)
            ->reject(fn ($c) => ! PresentacionPersona::visible($c, auth()->user()))
            ->take(8)
            ->values();
    }

    /**
     * Representante legal/designado del ciudadano, si existe relación activa.
     * Busca por implicacion_funcional = 'representante', nunca por slug directamente.
     */
    #[Computed]
    public function representante(): ?Ciudadano
    {
        $slugsRepresentante = TipoRelacion::where(
            'implicacion_funcional',
            ImplicacionFuncional::Representante->value
        )->pluck('slug')->toArray();

        if (empty($slugsRepresentante) || ! $this->ciudadano) {
            return null;
        }

        $relacion = CiudadanoRelacion::where('ciudadano_id', $this->ciudadano->id)
            ->whereIn('tipo_relacion', $slugsRepresentante)
            ->whereNull('fecha_fin')
            ->first();

        // Se carga sin AmbitoUoScope porque el representante puede pertenecer
        // a una UO diferente a la del titular del expediente.
        return $relacion
            ? Ciudadano::withoutGlobalScope(AmbitoUoScope::class)
                ->find($relacion->ciudadano_relacionado_id)
            : null;
    }

    /**
     * Relaciones activas del ciudadano agrupadas por tipo (para el modal completo).
     * Excluye tipos no presentes en el catálogo activo.
     *
     * @return Collection<int|string, array{etiqueta: string, miembros: mixed}>
     */
    #[Computed]
    public function relacionesAgrupadas(): Collection
    {
        if (! $this->ciudadano) {
            return collect();
        }

        $slugsActivos = TipoRelacion::activos()->pluck('etiqueta', 'slug');

        // Sin AmbitoUoScope: la persona relacionada puede ser de otra UO (antes llegaba
        // null y rompía el modal). Qué se muestra lo decide personasRelacionadas.
        return CiudadanoRelacion::where('ciudadano_id', $this->ciudadano->id)
            ->whereNull('fecha_fin')
            ->with(['ciudadanoRelacionado' => fn ($q) => $q->withoutGlobalScope(AmbitoUoScope::class)])
            ->get()
            ->filter(fn ($r) => $slugsActivos->has($r->tipo_relacion) && $r->ciudadanoRelacionado !== null)
            ->groupBy('tipo_relacion')
            ->map(fn ($grupo, $slug) => [
                'etiqueta' => (string) $slugsActivos->get($slug),
                'miembros' => $grupo->map(fn ($r) => $r->ciudadanoRelacionado)->values(),
            ]);
    }

    /**
     * Cómo se muestra cada persona relacionada (representante, convivientes y
     * relaciones), por id.
     *
     * Un colectivo protegido que la policy no deja ver sale como «Persona con
     * protección especial», sin enlace, contacto ni datos (CLAUDE.md §3).
     *
     * @return array<int, array{visible: bool, id: int|null, nombre: string, url: string|null, ciudadano: Ciudadano|null}>
     */
    #[Computed]
    public function personasRelacionadas(): array
    {
        /** @var User $usuario */
        $usuario = auth()->user();
        /** @var Collection<int, Ciudadano|null> $personas */
        $personas = collect([$this->representante]);
        $personas = $personas
            ->merge($this->ucMiembrosActivos->map(fn (UnidadConvivenciaMiembro $m) => $m->ciudadano))
            ->merge($this->relacionesAgrupadas->flatMap(fn (array $grupo) => $grupo['miembros']))
            ->filter();

        $resultado = [];
        foreach ($personas as $persona) {
            $resultado[$persona->id] ??= PresentacionPersona::paraListado($persona, $usuario);
        }

        return $resultado;
    }

    /**
     * Tipo de relación (etiqueta) de cada miembro de la UC respecto al titular,
     * indexado por ciudadano_id. Enriquece el widget UC.
     *
     * @return Collection<int, string|null>
     */
    #[Computed]
    public function relacionesMiembrosUc(): Collection
    {
        if (! $this->ucVigente || ! $this->ciudadano) {
            return collect();
        }

        $idsMiembros = $this->ucMiembrosActivos->pluck('ciudadano_id')->toArray();

        if (empty($idsMiembros)) {
            return collect();
        }

        $slugsEtiquetas = TipoRelacion::activos()->pluck('etiqueta', 'slug');

        return CiudadanoRelacion::where('ciudadano_id', $this->ciudadano->id)
            ->whereIn('ciudadano_relacionado_id', $idsMiembros)
            ->whereNull('fecha_fin')
            ->get()
            ->mapWithKeys(fn ($r) => [
                $r->ciudadano_relacionado_id => $slugsEtiquetas[$r->tipo_relacion] ?? null,
            ]);
    }

    // -------------------------------------------------------------------------
    // Métodos de UI
    // -------------------------------------------------------------------------

    /**
     * Expande o contrae la sección de unidad de convivencia.
     */
    public function toggleUC(): void
    {
        $this->ucExpandida = ! $this->ucExpandida;
    }

    /**
     * Abre el modal con todas las relaciones del ciudadano.
     */
    public function abrirModalRelaciones(): void
    {
        $this->modalRelacionesAbierto = true;
    }

    /**
     * Cierra el modal con todas las relaciones del ciudadano.
     */
    public function cerrarModalRelaciones(): void
    {
        $this->modalRelacionesAbierto = false;
    }

    /**
     * Abre el modal de datos del representante.
     */
    public function abrirModalRepresentante(): void
    {
        // El modal muestra contacto: no se abre si el representante es un colectivo protegido que no se puede ver.
        if ($this->representante !== null && ! PresentacionPersona::visible($this->representante, auth()->user())) {
            return;
        }

        $this->modalRepresentanteAbierto = true;
    }

    /**
     * Cierra el modal de datos del representante.
     */
    public function cerrarModalRepresentante(): void
    {
        $this->modalRepresentanteAbierto = false;
    }

    /**
     * Abre el modal de gestión de UC y reinicia su estado interno.
     */
    public function abrirModalUc(): void
    {
        $this->modalUcAbierto = true;
        $this->ucBusqueda = '';
        $this->ucMiembroParaBaja = null;
        $this->ucCiudadanoSeleccionado = null;
        $this->ucMensaje = '';
    }

    /**
     * Cierra el modal de gestión de UC.
     */
    public function cerrarModalUc(): void
    {
        $this->modalUcAbierto = false;
    }

    /**
     * Selecciona un ciudadano de los resultados de búsqueda para confirmar su adición.
     *
     * @param int $ciudadanoId ID del ciudadano seleccionado.
     */
    public function seleccionarCiudadanoUc(int $ciudadanoId): void
    {
        $this->ucCiudadanoSeleccionado = $ciudadanoId;
        $this->ucBusqueda = '';
    }

    /**
     * Confirma la adición del ciudadano seleccionado a la UC vigente.
     */
    public function confirmarAnadirMiembro(): void
    {
        if (! $this->ucCiudadanoSeleccionado || ! $this->ucVigente) {
            return;
        }

        try {
            $this->ucVigente->agregarMiembro($this->ucCiudadanoSeleccionado);
            $this->ucCiudadanoSeleccionado = null;
            $this->ucMensaje = 'Miembro añadido correctamente.';
            unset($this->ucMiembrosActivos, $this->personasRelacionadas);
            unset($this->ucVigente);
        } catch (\LogicException $e) {
            $this->ucMensaje = $e->getMessage();
        }
    }

    /**
     * Cancela la selección de ciudadano para añadir a la UC.
     */
    public function cancelarSeleccionUc(): void
    {
        $this->ucCiudadanoSeleccionado = null;
    }

    /**
     * Inicia el flujo de confirmación de baja de un miembro.
     *
     * @param int $miembroId ID de UnidadConvivenciaMiembro.
     */
    public function iniciarBajaMiembro(int $miembroId): void
    {
        if (! $this->miembroVisible($miembroId)) {
            return;
        }

        $this->ucMiembroParaBaja = $miembroId;
    }

    /**
     * Confirma la baja del miembro seleccionado, estableciendo su fecha_fin.
     */
    public function confirmarBajaMiembro(): void
    {
        if (! $this->ucMiembroParaBaja || ! $this->ucVigente) {
            return;
        }

        $miembro = UnidadConvivenciaMiembro::find($this->ucMiembroParaBaja);

        if (! $miembro || $miembro->unidad_convivencia_id !== $this->ucVigente->id || ! $this->miembroVisible($miembro->id)) {
            $this->ucMiembroParaBaja = null;

            return;
        }

        $this->ucVigente->darDeBajaMiembro($miembro->ciudadano_id);
        $this->ucMiembroParaBaja = null;
        $this->ucMensaje = 'Miembro dado de baja correctamente.';
        unset($this->ucMiembrosActivos, $this->personasRelacionadas);
        unset($this->ucVigente);
    }

    /**
     * Cancela el flujo de confirmación de baja.
     */
    public function cancelarBajaMiembro(): void
    {
        $this->ucMiembroParaBaja = null;
    }

    /**
     * Verifica manualmente la residencia de un miembro en la UC vigente.
     *
     * @param int $miembroId ID de UnidadConvivenciaMiembro.
     */
    public function verificarMiembro(int $miembroId): void
    {
        $miembro = UnidadConvivenciaMiembro::find($miembroId);

        if (! $miembro || $miembro->unidad_convivencia_id !== $this->ucVigente?->id || ! $this->miembroVisible($miembro->id)) {
            return;
        }

        $miembro->verificar(auth()->user());
        $this->ucMensaje = 'Residencia verificada.';
        unset($this->ucMiembrosActivos, $this->personasRelacionadas);
    }

    /**
     * Crea la UC tomando el domicilio del ciudadano titular y lo añade como primer miembro.
     * Solo actúa si el ciudadano no tiene UC vigente.
     */
    public function crearUc(): void
    {
        if ($this->ucVigente || ! $this->ciudadano) {
            return;
        }

        $uc = UnidadConvivencia::create([
            'domicilio' => $this->ciudadano->direccion_texto,
            'latitud' => $this->ciudadano->coordenadas_lat,
            'longitud' => $this->ciudadano->coordenadas_lng,
            'fecha_constitucion' => now()->toDateString(),
        ]);

        $uc->agregarMiembro($this->ciudadano->id, fuente: 'manual');

        unset($this->ucVigente);
        unset($this->ucMiembrosActivos, $this->personasRelacionadas);
        $this->ucMensaje = 'Unidad de convivencia creada.';
    }

    /**
     * Expande o contrae un apunte del timeline.
     *
     * @param int $apunteId ID del apunte.
     */
    public function toggleApunte(int $apunteId): void
    {
        $this->apuntesExpandidos[$apunteId] = ! ($this->apuntesExpandidos[$apunteId] ?? false);
    }

    /**
     * @param string $filtro 'todos' | 'plan' | 'entrevista'
     */
    public function setFiltroHS(string $filtro): void
    {
        $this->filtroHS = $filtro;
        unset($this->apuntesHS);
    }

    /**
     * Prescripciones activas del ciudadano (en curso: pendiente, en_lista_espera, asignada, activa).
     * Se muestra en la banda de recursos bajo la banda del PISO, con lo necesario para el nombre
     * del recurso y la modal de resumen (U2) cargado de una vez.
     *
     * @return Collection<int, Prescripcion>
     */
    #[Computed]
    public function prescripcionesActivas(): Collection
    {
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
     * Cancela la prescripción abierta con un motivo obligatorio (U2.1). Es una actuación:
     * exige la policy y RN-15 (U2.2). La plaza, la lista de espera y la inscripción las
     * resuelve `PrescripcionService::cancelar()` en una transacción.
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
        $this->exigirActuacion();

        $this->validate(
            ['motivoCancelacion' => ['required', 'string', 'min:10', 'max:1000']],
            [
                'motivoCancelacion.required' => 'Indica el motivo de la cancelación.',
                'motivoCancelacion.min' => 'El motivo tiene que tener al menos 10 caracteres.',
            ],
        );

        app(PrescripcionService::class)->cancelar($prescripcion, trim($this->motivoCancelacion));

        $this->cerrarPrescripcion();
        unset($this->prescripcionesActivas, $this->accesosRecientes);
    }

    /**
     * Abre el modal de prescripción de recurso si la Historia Social está abierta.
     */
    public function abrirPrescribirRecurso(): void
    {
        if ($this->historia->estado === 'cerrada') {
            return;
        }

        $this->exigirActuacion();

        $this->dispatch('abrir-prescribir-recurso');
    }

    /**
     * Cita que se propone vincular al apunte: la de la agenda o la de hoy con
     * este profesional (docs/modulo-citas.md §3.5).
     *
     * @return Cita|null
     */
    #[Computed]
    public function citaVinculable(): ?Cita
    {
        return app(AtencionCitaService::class)->citaVinculable($this->historia->ciudadano_id, Auth::user(), $this->citaPedida);
    }

    /**
     * Si el usuario puede hacer actuaciones desde esta Historia Social (R1): está adscrito al
     * centro de la operación, el activo (RN-16).
     *
     * @return bool
     */
    #[Computed]
    public function puedeActuar(): bool
    {
        return app(CentroDeUsuario::class)->puedeActuar(Auth::user());
    }

    /**
     * Si se ofrece «+ Abrir plan» (U1): fuera del modo lectura, con centro activo y algún tipo de
     * plan que se pueda abrir para esta historia en ese centro (regla única de `TiposPlanAbribles`).
     *
     * @return bool
     */
    #[Computed]
    public function puedeAbrirPlan(): bool
    {
        if ($this->modoLectura) {
            return false;
        }

        $centro = app(CentroDeUsuario::class)->centroActivo(Auth::user());

        return $centro !== null && app(TiposPlanAbribles::class)->para($this->historia, $centro)->isNotEmpty();
    }

    /**
     * Modo lectura (R1): el usuario no está adscrito a ningún centro, así que la Historia Social
     * se muestra sin ninguna actuación (caja de herramientas, abrir plan, prescribir, solicitar).
     *
     * @return bool
     */
    #[Computed]
    public function modoLectura(): bool
    {
        return app(CentroDeUsuario::class)->sinCentro(Auth::user());
    }

    /**
     * Rechaza la actuación si el usuario no puede hacerla en el centro de la operación (R1).
     *
     * @param Centro|null $contexto Centro del contexto (la cita que se atiende), si lo hay.
     *
     * @return void
     *
     * @throws DomainException Con el mensaje de RN-15; se avisa sin perder el formulario.
     */
    private function exigirActuacion(?Centro $contexto = null): void
    {
        app(CentroDeUsuario::class)->exigirActuacion(Auth::user(), $contexto);
    }

    /**
     * Centro de la cita que se vincula al apunte, si la hay: es el centro de la operación (RN-16),
     * el mismo que comprueba `Apunte` al crearse.
     *
     * @return Centro|null
     */
    private function centroDeLaCita(): ?Centro
    {
        $citaId = $this->citaParaApunte();

        return $citaId !== null ? Cita::find($citaId)?->centro : null;
    }

    /**
     * Abre la herramienta del tipo de cita cuando se entra desde la agenda (?herramienta=) y el
     * detalle de un apunte con ?apunte=.
     *
     * @return void
     */
    public function mount(): void
    {
        // El binding de {historia} carga sin scope para poder responder 403: se autoriza
        // y se audita la apertura antes de leer ningún atributo (AccesoExpediente).
        $this->historia = app(AccesoExpediente::class)->historia(Auth::user(), $this->historia->id);

        $herramienta = request()->query('herramienta');

        // «informes»: vuelta desde el asistente de informes (fase 5)
        // Una herramienta de actuación solo se abre a quien puede actuar (R1); informes y encargos se consultan
        if (in_array($herramienta, ['informes', 'encargo'], true) || (in_array($herramienta, ['entrevista', 'valoracion', 'anotacion'], true) && $this->puedeActuar)) {
            $this->seleccionarHerramienta($herramienta);
        }

        // Entrevista inicial o de seguimiento, según el tipo de cita que se atiende
        if ($herramienta === 'entrevista' && in_array(request()->query('tipo'), ['inicial', 'seguimiento'], true)) {
            $this->formEntrevista['tipo'] = request()->query('tipo');
        }

        // Enlace a un apunte (seguimiento de un encargo, EA-12): abre su detalle. verApunte() solo
        // lo busca en el timeline visible, así que una anotación privada ajena no se abre.
        $apunte = request()->query('apunte');
        if (is_numeric($apunte)) {
            $this->verApunte((int) $apunte);
        }
    }

    /**
     * Id de la cita a la que se vincula el apunte que se va a guardar, o null.
     *
     * @return int|null
     */
    private function citaParaApunte(): ?int
    {
        return $this->vincularCita ? $this->citaVinculable?->id : null;
    }

    /**
     * Tras guardar un apunte, la propuesta de vinculación se recalcula.
     *
     * @return void
     */
    private function olvidarCita(): void
    {
        $this->citaPedida = null;
        $this->vincularCita = true;
        unset($this->citaVinculable);
    }

    /**
     * Si el usuario puede pedir citas (herramienta «Solicitar cita»).
     *
     * @return bool
     */
    #[Computed]
    public function puedeSolicitarCita(): bool
    {
        return Auth::user()->can('create', SolicitudCita::class) && $this->centroDeLaSolicitud() !== null;
    }

    /**
     * Tipos de cita para pedir la del siguiente seguimiento: primero los de
     * entrevista de seguimiento.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function tiposCitaSeguimiento(): array
    {
        return TipoCita::activos()->get()
            ->sortBy(fn (TipoCita $t) => [$t->herramienta === HerramientaCita::EntrevistaSeguimiento ? 0 : 1, $t->nombre])
            ->mapWithKeys(fn (TipoCita $t) => [$t->id => $t->nombreParaUsuario(Auth::user())])
            ->all();
    }

    /**
     * Crea la solicitud de cita con el formulario de la herramienta: cae en la
     * bandeja de citación del centro (docs/modulo-citas.md §3.1).
     *
     * @return void
     */
    public function solicitarCita(): void
    {
        $this->exigirActuacion();
        $centro = $this->centroDeLaSolicitud();
        abort_if($centro === null, 403);

        app(SolicitudCitaService::class)->crear(
            $this->datosSolicitud($this->historia->ciudadano_id, $centro->id, CanalSolicitudCita::Interno->value),
            Auth::user(),
        );

        $this->reiniciarFormularioSolicitud();
        $this->herramientaActiva = null;
        $this->avisoCita = 'Solicitud de cita enviada a la bandeja de citación del centro.';
    }

    /**
     * Centro en el que se pide la cita: el del profesional que la pide.
     *
     * @return Centro|null
     */
    protected function centroDeLaSolicitud(): ?Centro
    {
        return app(CentroDeUsuario::class)->centroActivo(Auth::user());
    }

    /**
     * Destino por defecto: la referencia si la persona la tiene; si no, el primer libre.
     *
     * @return void
     */
    private function prepararSolicitudCita(): void
    {
        $this->reiniciarFormularioSolicitud();
        $this->resetErrorBag();
        $tieneReferencia = app(AsignacionReferenciaService::class)->vigente($this->historia) !== null;
        $this->formSolicitud['destino'] = ($tieneReferencia ? DestinoCita::Referencia : DestinoCita::PrimerLibre)->value;
    }

    /**
     * Pide la cita del siguiente seguimiento programado al guardar una entrevista:
     * para el propio profesional, desde la fecha prevista y con el plazo
     * ordinario a partir de ella. La entrevista ya está guardada; si la solicitud
     * no es válida, se avisa sin deshacerla.
     *
     * @param SeguimientoPlan $seguimiento
     *
     * @return void
     */
    private function solicitarCitaSeguimiento(SeguimientoPlan $seguimiento): void
    {
        $centro = $this->centroDeLaSolicitud();
        $servicio = app(SolicitudCitaService::class);
        $desde = Carbon::parse($this->formEntrevista['fecha_siguiente_seguimiento']);

        try {
            abort_if($centro === null, 403);
            $servicio->crear([
                'ciudadano_id' => $this->historia->ciudadano_id,
                'centro_id' => $centro->id,
                'canal' => CanalSolicitudCita::Seguimiento->value,
                'tipo_cita_id' => $this->formEntrevista['tipo_cita_id'] !== '' ? (int) $this->formEntrevista['tipo_cita_id'] : null,
                'urgencia' => UrgenciaCita::Ordinaria->value,
                'destino' => DestinoCita::ProfesionalConcreto->value,
                'profesional_destino_id' => Auth::id(),
                'no_antes_de' => $desde->toDateString(),
                'no_despues_de' => $servicio->fechaLimite($centro->id, UrgenciaCita::Ordinaria, $desde)->toDateString(),
                'contexto_type' => $seguimiento->getMorphClass(),
                'contexto_id' => $seguimiento->id,
            ], Auth::user());
            $this->avisoCita = 'Seguimiento programado y cita solicitada a la bandeja de citación.';
        } catch (ValidationException $e) {
            $this->avisoCita = 'La entrevista se ha guardado, pero no se ha podido solicitar la cita: '.collect($e->errors())->flatten()->first();
        }
    }

    /**
     * Activa una herramienta del panel lateral.
     *
     * @param string $herramienta Identificador de la herramienta.
     */
    public function seleccionarHerramienta(string $herramienta): void
    {
        // R1: las herramientas de actuación se rechazan al abrirlas, no solo al guardar
        if (in_array($herramienta, self::HERRAMIENTAS_DE_ACTUACION, true)) {
            $this->exigirActuacion();
        }

        $this->herramientaActiva = $herramienta;

        if ($herramienta === 'cita') {
            $this->prepararSolicitudCita();
        }

        $mapa = [
            'entrevista' => 'entrevista',
            'anotacion' => 'anotacion',
            'gestion' => 'gestion',
            'valoracion' => 'valoracion',
            'escala' => 'escala',
            'informes' => null,
        ];
        $this->filtroSugerido = $mapa[$herramienta] ?? null;
    }

    /**
     * Cancela la herramienta activa y limpia su estado visual.
     */
    public function cancelarHerramienta(): void
    {
        $this->herramientaActiva = null;
    }

    /**
     * Abre el modal de detalle de un apunte en modo solo lectura.
     * El pasado es inmutable: este modal nunca ofrece edición.
     *
     * @param int $apunteId ID del apunte que se muestra.
     */
    public function verApunte(int $apunteId): void
    {
        $apunte = $this->apuntesHS->firstWhere('id', $apunteId);

        if (! $apunte) {
            return;
        }

        $this->modalApunteId = $apunte->id;
        $this->modalApunteTipo = $apunte->tipo->value;

        $this->modalApunteDatos = [
            'fecha' => $apunte->fecha->format('d/m/Y').' '.$apunte->created_at->format('H:i'),
            'autor' => $apunte->autor?->nombreVisible() ?? '—',
            'contenido' => $apunte->contenido,
            'tipo_label' => $apunte->tipo->label(),
        ];

        if ($apunte->tipo === TipoApunte::Escala && $apunte->apuntable_id) {
            $pase = PaseEscala::with('tipoEscala')->find($apunte->apuntable_id);
            if ($pase) {
                $this->modalApunteDatos['escala_nombre'] = $pase->tipoEscala?->nombre;
                $this->modalApunteDatos['escala_score'] = $pase->score_total;
                $this->modalApunteDatos['escala_interpretacion'] = $pase->interpretacion_codigo;
                $this->modalApunteDatos['escala_secciones'] = $pase->scores_seccion ?? [];
            }
        }

        if ($apunte->tipo === TipoApunte::Valoracion && $apunte->apuntable_id) {
            $ficha = Ficha::find($apunte->apuntable_id);
            if ($ficha) {
                $this->modalApunteDatos['ficha_url'] = route(
                    'intervencion.ficha.show',
                    ['historia' => $this->historia->id, 'ficha' => $ficha->id]
                );
                $camposFicha = $ficha->schema_snapshot['campos'] ?? [];
                if (! is_array($camposFicha)) {
                    $camposFicha = [];
                }

                $this->modalApunteDatos['ficha_campos'] = collect($camposFicha)
                    ->filter(fn (mixed $c): bool => is_array($c))
                    ->map(fn (array $c) => [
                        'etiqueta' => $c['etiqueta'] ?? $c['id'],
                        'tipo' => $c['tipo'] ?? 'texto',
                        'valor' => ($ficha->datos ?? [])[$c['id']] ?? null,
                        'texto' => ValorCampo::mostrar($c, ($ficha->datos ?? [])[$c['id']] ?? null),
                        'unidad' => $c['unidad'] ?? null,
                    ])
                    ->all();
                $this->modalApunteDatos['ficha_notas'] = $ficha->notas;
            }
        }

        // Sección Cita / Coordinación: solo en el detalle, no en el resumen (docs/modulo-citas.md §5)
        $this->modalApunteDatos['cita'] = app(ResumenCita::class)->deApunte($apunte);
        $this->modalApunteDatos['coordinacion'] = app(ResumenCita::class)->coordinacion($apunte);

        $this->modalApunteAbierto = true;
    }

    /**
     * Cierra el modal de detalle de apunte.
     */
    public function cerrarModalApunte(): void
    {
        $this->modalApunteAbierto = false;
        $this->modalApunteId = null;
        $this->modalApunteDatos = [];
    }

    // -------------------------------------------------------------------------
    // Herramientas inline
    // -------------------------------------------------------------------------

    /**
     * Si el usuario puede registrar seguimientos del plan en curso (lo edita, F3-3).
     *
     * @return bool
     */
    #[Computed]
    public function puedeSeguirPlan(): bool
    {
        return $this->planActivo !== null && Auth::user()->can('update', $this->planActivo);
    }

    /**
     * Objetivos activos del plan en curso con su indicador, para evaluarlos en el seguimiento (F3-7).
     *
     * @return Collection<int, PlanObjetivo>
     */
    #[Computed]
    public function objetivosParaEvaluar(): Collection
    {
        if (! $this->puedeSeguirPlan) {
            return collect();
        }

        return PlanObjetivo::where('plan_id', $this->planActivo->id)
            ->whereIn('estado', ['pendiente', 'en_proceso'])
            ->with('indicador')
            ->orderBy('orden')
            ->get();
    }

    /**
     * Al valorar un indicador, propone el estado de su objetivo (el profesional lo confirma o cambia).
     *
     * @param string|null $valor
     * @param int|string $indicadorId
     *
     * @return void
     */
    public function updatedValoracionesSeguimiento(?string $valor, int|string $indicadorId): void
    {
        $objetivo = $this->objetivosParaEvaluar->first(fn (PlanObjetivo $o) => $o->indicador?->id === (int) $indicadorId);
        $propuesta = $valor ? app(EvaluacionObjetivosService::class)->propuestaDeEstado($valor) : null;

        if ($objetivo !== null && $propuesta !== null) {
            $this->estadosObjetivos[$objetivo->id] = $propuesta;
        }
    }

    /**
     * Guarda una entrevista y su apunte en la Historia Social.
     *
     * El apunte siempre se crea; plan_id se añade si hay un plan en curso. Si se programa
     * el siguiente seguimiento, se registra con la evaluación de los objetivos (fase 3,
     * bloque C): todo en una transacción, de modo que si falla una valoración no queda ni
     * la entrevista ni el seguimiento a medias.
     *
     * @return void
     */
    public function guardarEntrevista(): void
    {
        $this->exigirActuacion($this->centroDeLaCita());
        $plan = $this->planActivo;
        $conSeguimiento = $plan && $this->formEntrevista['programar_seguimiento'] && $this->formEntrevista['fecha_siguiente_seguimiento'];

        if ($conSeguimiento && ! $this->puedeSeguirPlan) {
            $this->addError('evaluacion', 'No puedes registrar seguimientos de este plan.');

            return;
        }

        try {
            $seguimiento = DB::transaction(function () use ($plan, $conSeguimiento): ?SeguimientoPlan {
                $entrevista = Entrevista::create([
                    'historia_id' => $this->historia->id,
                    'profesional_id' => Auth::id(),
                    'cita_id' => $citaId = $this->citaParaApunte(),
                    'plan_intervencion_id' => $plan?->id,
                    'fecha_hora' => now()->toDateTimeString(),
                    'modalidad' => $this->formEntrevista['modalidad'],
                    'tipo' => TipoEntrevista::from($this->formEntrevista['tipo']),
                    'notas_generales' => $this->formEntrevista['notas'] ?: null,
                    'estado' => 'realizada',
                ]);

                Apunte::create([
                    'historia_id' => $this->historia->id,
                    'plan_id' => $plan?->id,
                    'autor_id' => Auth::id(),
                    'fecha' => today()->toDateString(),
                    'tipo' => TipoApunte::Entrevista,
                    'apuntable_type' => Entrevista::class,
                    'apuntable_id' => $entrevista->id,
                    'cita_id' => $citaId,
                    'contenido' => $this->formEntrevista['notas'] ?: null,
                    'visibilidad' => VisibilidadApunte::Profesionales,
                ]);

                if (! $conSeguimiento) {
                    return null;
                }

                return app(EvaluacionObjetivosService::class)->registrarSeguimiento(
                    $plan,
                    ['entrevista_id' => $entrevista->id, 'fecha_siguiente_seguimiento' => $this->formEntrevista['fecha_siguiente_seguimiento']],
                    $this->valoracionesSeguimiento,
                    $this->estadosObjetivos,
                    Auth::user(),
                );
            });
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('evaluacion', $e->getMessage());

            return;
        }

        $this->ultimoSeguimientoId = $seguimiento?->id;

        if ($seguimiento !== null && $this->formEntrevista['solicitar_cita']) {
            $this->solicitarCitaSeguimiento($seguimiento);
        }

        $this->valoracionesSeguimiento = [];
        $this->estadosObjetivos = [];
        unset($this->objetivosParaEvaluar);
        $this->formEntrevista = ['tipo' => 'seguimiento', 'modalidad' => 'presencial', 'notas' => '', 'generar_valoracion' => false, 'programar_seguimiento' => false, 'fecha_siguiente_seguimiento' => '', 'solicitar_cita' => false, 'tipo_cita_id' => ''];
        $this->herramientaActiva = null;
        unset($this->apuntesHS);
        $this->olvidarCita();
    }

    /**
     * Guarda una anotación en la Historia Social.
     * El apunte siempre se crea; plan_id se añade si hay un plan en curso.
     */
    public function guardarAnotacion(): void
    {
        app(AnotacionService::class)->registrar(
            $this->contextoActuacion(),
            $this->formAnotacion['contenido'],
            VisibilidadApunte::from($this->formAnotacion['visibilidad']),
        );

        $this->formAnotacion = ['contenido' => '', 'visibilidad' => 'profesionales'];
        $this->herramientaActiva = null;
        unset($this->apuntesHS);
        $this->olvidarCita();
    }

    /**
     * Guarda una gestión / coordinación como apunte en la Historia Social.
     */
    public function guardarGestion(): void
    {
        $this->exigirActuacion($this->centroDeLaCita());

        Apunte::create([
            'historia_id' => $this->historia->id,
            'plan_id' => $this->planActivo?->id,
            'autor_id' => Auth::id(),
            'fecha' => today()->toDateString(),
            'tipo' => TipoApunte::GestionCoordinacion,
            'cita_id' => $this->citaParaApunte(),
            'contenido' => trim(
                'Tipo: '.($this->formGestion['tipo_gestion'] ?? '')."\n".
                'Interlocutor: '.($this->formGestion['recurso_interlocutor'] ?? '')."\n".
                $this->formGestion['descripcion']
            ),
            'visibilidad' => VisibilidadApunte::Profesionales,
        ]);

        $this->formGestion = ['tipo_gestion' => '', 'recurso_interlocutor' => '', 'descripcion' => ''];
        $this->herramientaActiva = null;
        unset($this->apuntesHS);
        $this->olvidarCita();
    }

    /**
     * Guarda una valoración y su apunte en la Historia Social (desde RegistrarValoracionPage).
     *
     * @param int $tipoFichaId ID del tipo de ficha.
     * @param array<string, mixed> $datos
     * @param int|null $entrevistaId ID de la entrevista vinculada, si existe.
     */
    public function guardarValoracion(int $tipoFichaId, array $datos, ?int $entrevistaId = null): void
    {
        $this->exigirActuacion($this->centroDeLaCita());
        $tipoVal = TipoValoracion::first();

        // Valoración y apunte juntos: si el apunte se rechaza no queda la valoración a medias
        DB::transaction(function () use ($datos, $entrevistaId, $tipoVal): void {
            $valoracion = Valoracion::create([
                'historia_id' => $this->historia->id,
                'entrevista_id' => $entrevistaId,
                'profesional_id' => Auth::id(),
                'tipo_valoracion_id' => $tipoVal?->id ?? 1,
                'fecha' => today()->toDateString(),
                'estado' => 'completada',
                'resumen' => implode(' | ', array_map(
                    fn ($k, $v) => "$k: $v",
                    array_keys($datos),
                    $datos
                )),
            ]);

            Apunte::create([
                'historia_id' => $this->historia->id,
                'plan_id' => $this->planActivo?->id,
                'autor_id' => Auth::id(),
                'fecha' => today()->toDateString(),
                'tipo' => TipoApunte::Valoracion,
                'cita_id' => $this->citaParaApunte(),
                'apuntable_type' => Valoracion::class,
                'apuntable_id' => $valoracion->id,
                'contenido' => 'Valoración registrada.',
                'visibilidad' => VisibilidadApunte::Profesionales,
            ]);
        });

        $this->herramientaActiva = null;
        unset($this->apuntesHS);
        $this->olvidarCita();
    }

    /**
     * Guarda un pase de escala y su apunte en la Historia Social (desde RegistrarEscalaPage).
     *
     * @param int $tipoEscalaId ID del tipo de escala.
     * @param array<string, mixed> $respuestas [item_id => valor]
     */
    public function guardarEscala(int $tipoEscalaId, array $respuestas): void
    {
        app(PaseEscalaService::class)->registrar(
            $this->contextoActuacion(),
            TipoEscala::findOrFail($tipoEscalaId),
            $respuestas,
        );

        $this->herramientaActiva = null;
        unset($this->apuntesHS);
        $this->olvidarCita();
    }

    /**
     * Contexto de las actuaciones registradas desde la Historia Social: el plan en curso y la
     * cita propuesta, si se vincula (bloque B de las actuaciones del encargo).
     *
     * @return ContextoActuacion
     */
    private function contextoActuacion(): ContextoActuacion
    {
        return ContextoActuacion::desdeHistoria($this->historia, Auth::user(), $this->planActivo?->id, $this->citaParaApunte());
    }

    /**
     * Genera y descarga el PDF del plan de intervención indicado.
     */
    public function generarPdfPlan(int $planId): StreamedResponse
    {
        $plan = PlanDeIntervencion::findOrFail($planId);

        $this->authorize('view', $plan);

        $service = app(PlanPdfService::class);

        return response()->streamDownload(
            fn () => print ($service->generar($plan)),
            $service->nombre($plan),
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Renderiza la vista principal del expediente del ciudadano.
     */
    public function render(): View
    {
        return view('intervencion::livewire.ciudadano-page');
    }

    /**
     * Si el usuario puede ver al conviviente de un registro de la UC.
     *
     * Las acciones sobre un conviviente (baja, verificar residencia) solo se ofrecen
     * y se ejecutan si se le puede ver: de un colectivo protegido ajeno solo se sabe
     * que forma parte de la UC (CLAUDE.md §3).
     *
     * @param int $miembroId ID de UnidadConvivenciaMiembro.
     *
     * @return bool
     */
    private function miembroVisible(int $miembroId): bool
    {
        $miembro = UnidadConvivenciaMiembro::find($miembroId);
        $persona = $miembro
            ? Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($miembro->ciudadano_id)
            : null;

        return $persona !== null && PresentacionPersona::visible($persona, auth()->user());
    }
}
