<?php

namespace Modules\Intervencion\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Services\AccesoExpediente;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Agenda\Enums\CanalSolicitudCita;
use Modules\Agenda\Enums\DestinoCita;
use Modules\Agenda\Livewire\Citas\Concerns\FormularioSolicitudCita;
use Modules\Agenda\Models\SolicitudCita;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Ciudadania\Support\ResumenPersona;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\Asignacion\AsignacionReferenciaService;
use Modules\Intervencion\Services\CierreHistoriaService;
use Modules\Intervencion\Services\Planes\TiposPlanAbribles;

/**
 * Pantalla principal de trabajo con la persona: la Historia Social.
 *
 * Orquesta la cabecera, los planes, la caja de herramientas y el área de trabajo; desde las páginas
 * grandes (fase 5) no pinta el timeline ni implementa las herramientas. Cada herramienta es un hijo
 * (`intervencion.herramienta-*`) que escribe por su servicio y, al guardar, emite
 * `actuacion-registrada` (el timeline y los accesos se refrescan) y `herramienta-cerrada` (esta
 * página la cierra). El timeline es `intervencion.timeline-historia-social` y las prescripciones,
 * `intervencion.prescripciones-historia`.
 *
 * La ruta aplica `can:view,historia`; `mount()` autoriza y audita la única apertura del expediente.
 * Los hijos reciben la historia ya autorizada y no registran otra lectura (PG-3).
 *
 * @see docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase5-herramientas-timeline.md
 *
 * @property-read Ciudadano|null $ciudadano
 * @property-read list<string> $centrosDeLaPersona
 * @property-read PlanDeIntervencion|null $planPrincipalActivo
 * @property-read PlanDeIntervencion|null $planActivo
 * @property-read Collection<int, array{plan: PlanDeIntervencion, principal: bool, tipo: string, centro: string, responsable: string, estado: string, proximo_seguimiento: string|null, url: string|null}> $planesDeLaPersona
 * @property-read bool $puedeSolicitarCita
 * @property-read bool $modoLectura
 * @property-read bool $puedeAbrirPlan
 * @property-read string|null $uoNombre
 * @property-read string $planNombreCorto
 * @property-read array{nombre: string, nacimiento: string|null, domicilio: string|null, contacto: list<string>}|null $resumenPersona
 * @property-read bool $puedeActuar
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

    /** Herramientas de la caja que son actuaciones sobre la persona (R1): exigen poder actuar. */
    private const HERRAMIENTAS_DE_ACTUACION = ['entrevista', 'anotacion', 'gestion', 'valoracion', 'escala', 'cita'];

    /** Tipo de apunte que sugiere cada herramienta al timeline. */
    private const FILTRO_SUGERIDO = [
        'entrevista' => 'entrevista',
        'anotacion' => 'anotacion',
        'gestion' => 'gestion',
        'valoracion' => 'valoracion',
        'escala' => 'escala',
    ];

    /** @var HistoriaSocial Inyectada por route model binding */
    public HistoriaSocial $historia;

    /** @var string|null Herramienta activa */
    public ?string $herramientaActiva = null;

    /** Tipo de apunte sugerido visualmente según la herramienta activa. No filtra solo. */
    public ?string $filtroSugerido = null;

    /** Tipo de entrevista con que se abre la herramienta desde la agenda (?tipo=inicial|seguimiento). */
    #[Locked]
    public ?string $tipoEntrevista = null;

    /** Último seguimiento registrado aquí, para solicitar prestaciones desde él (fase 3 bis, paso 7). */
    public ?int $ultimoSeguimientoId = null;

    /** @var string|null Aviso tras solicitar una cita (o por qué no se pudo). */
    public ?string $avisoCita = null;

    /** Resultado de cerrar o reabrir la historia (B19), o el motivo por el que no se ha podido. */
    public ?string $avisoEstadoHistoria = null;

    public bool $errorEstadoHistoria = false;

    /**
     * Apunte cuyo detalle abre el timeline al montar (?apunte=, seguimiento de un encargo, EA-12).
     * Solo en el primer pintado: no se serializa.
     */
    protected ?int $apunteInicial = null;

    // -------------------------------------------------------------------------
    // Montaje
    // -------------------------------------------------------------------------

    /**
     * Autoriza y audita la apertura; abre la herramienta pedida desde la agenda (?herramienta=) y
     * pasa al timeline el apunte de ?apunte=.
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
            $this->tipoEntrevista = request()->query('tipo');
        }

        // Enlace a un apunte (seguimiento de un encargo, EA-12): el timeline abre su detalle si lo ve
        $apunte = request()->query('apunte');
        $this->apunteInicial = is_numeric($apunte) ? (int) $apunte : null;
    }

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
     * Plan principal (el PISO) activo de la Historia Social. Desde la fase 3 (F3-1) el plan
     * principal lo decide su tipo de plan (`tipos_plan.es_principal`).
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
     * Plan en curso al que se vinculan las prestaciones pedidas desde un seguimiento: el principal
     * en curso o, si no hay, el último en curso del que el usuario es responsable.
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
     * Nombre corto (o completo) de la UO responsable de la Historia Social, en la cabecera.
     *
     * @return string|null
     */
    #[Computed]
    public function uoNombre(): ?string
    {
        return $this->historia->unidadOrganizativa->nombre_corto
            ?? $this->historia->unidadOrganizativa->nombre
            ?? null;
    }

    /**
     * Nombre corto del Plan de Intervención según la UO de la Historia Social, nunca la del
     * profesional (PG-2). Fallback: «Plan».
     *
     * @return string
     */
    #[Computed]
    public function planNombreCorto(): string
    {
        return $this->historia->unidadOrganizativa->plan_nombre_corto ?? 'Plan';
    }

    /**
     * Resumen de solo lectura de la persona para la cabecera, el mismo que la del plan
     * (páginas grandes, fase 4).
     *
     * @return array{nombre: string, nacimiento: string|null, domicilio: string|null, contacto: list<string>}|null
     */
    #[Computed]
    public function resumenPersona(): ?array
    {
        return $this->ciudadano ? ResumenPersona::de($this->ciudadano) : null;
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
     * Si el usuario puede pedir citas (herramienta «Solicitar cita»).
     *
     * @return bool
     */
    #[Computed]
    public function puedeSolicitarCita(): bool
    {
        return Auth::user()->can('create', SolicitudCita::class) && $this->centroDeLaSolicitud() !== null;
    }

    // -------------------------------------------------------------------------
    // Caja de herramientas
    // -------------------------------------------------------------------------

    /**
     * Activa una herramienta de la caja. Las de actuación se rechazan al abrirlas sin poder actuar
     * (R1), no solo al guardar.
     *
     * @param string $herramienta Identificador de la herramienta.
     *
     * @return void
     */
    public function seleccionarHerramienta(string $herramienta): void
    {
        if (in_array($herramienta, self::HERRAMIENTAS_DE_ACTUACION, true)) {
            $this->exigirActuacion();
        }

        $this->herramientaActiva = $herramienta;
        $this->filtroSugerido = self::FILTRO_SUGERIDO[$herramienta] ?? null;

        if ($herramienta === 'cita') {
            $this->prepararSolicitudCita();
        }
    }

    /**
     * Cierra la herramienta activa: al cancelar o cuando la herramienta avisa de que ha terminado.
     *
     * @return void
     */
    #[On('herramienta-cerrada')]
    public function cancelarHerramienta(): void
    {
        $this->herramientaActiva = null;
    }

    /**
     * Tras una entrevista: guarda el seguimiento registrado (para ofrecer solicitar prestaciones
     * desde él) y el aviso de la cita del seguimiento, si se pidió.
     *
     * @param int|null $seguimientoId Seguimiento registrado con la entrevista, si se programó.
     * @param string|null $aviso Resultado de la solicitud de cita del seguimiento.
     *
     * @return void
     */
    #[On('seguimiento-registrado')]
    public function alRegistrarSeguimiento(?int $seguimientoId = null, ?string $aviso = null): void
    {
        $this->ultimoSeguimientoId = $seguimientoId;

        if ($aviso !== null) {
            $this->avisoCita = $aviso;
        }
    }

    /**
     * Abre el modal de prescripción de recurso si la Historia Social está abierta.
     *
     * @return void
     */
    public function abrirPrescribirRecurso(): void
    {
        if ($this->historia->estado === 'cerrada') {
            return;
        }

        $this->exigirActuacion();

        $this->dispatch('abrir-prescribir-recurso');
    }

    // -------------------------------------------------------------------------
    // Cerrar y reabrir la historia (B19)
    // -------------------------------------------------------------------------

    public function cerrarHistoria(): void
    {
        try {
            $this->historia = app(CierreHistoriaService::class)->cerrar($this->historia, Auth::user());
            $this->errorEstadoHistoria = false;
            $this->avisoEstadoHistoria = 'Historia Social cerrada. Sus documentos quedan retenidos.';
        } catch (DomainException $e) {
            $this->errorEstadoHistoria = true;
            $this->avisoEstadoHistoria = $e->getMessage();
        }
    }

    public function reabrirHistoria(): void
    {
        $this->historia = app(CierreHistoriaService::class)->reabrir($this->historia, Auth::user());
        $this->errorEstadoHistoria = false;
        $this->avisoEstadoHistoria = 'Historia Social reabierta.';
    }

    // -------------------------------------------------------------------------
    // Solicitar cita
    // -------------------------------------------------------------------------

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
     * Rechaza la actuación si el usuario no puede hacerla en su centro activo (R1).
     *
     * @return void
     *
     * @throws DomainException Con el mensaje de RN-15; se avisa sin perder el formulario.
     */
    private function exigirActuacion(): void
    {
        app(CentroDeUsuario::class)->exigirActuacion(Auth::user());
    }

    /**
     * Renderiza la vista principal del expediente del ciudadano.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.ciudadano-page', ['apunteInicial' => $this->apunteInicial]);
    }
}
