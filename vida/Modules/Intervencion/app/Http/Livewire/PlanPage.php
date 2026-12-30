<?php

namespace Modules\Intervencion\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Services\AccesoExpediente;
use App\Support\Fichas\ValorCampo;
use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Ciudadania\Support\ResumenPersona;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Enums\PeriodicidadSeguimiento;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\FirmaPlan;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Services\PlanDeIntervencionService;
use Modules\Intervencion\Services\Planes\DiagnosticoPlanService;
use Modules\Intervencion\Services\Planes\EdicionPlan;
use Modules\Intervencion\Services\Planes\FirmasPlanService;
use Modules\Intervencion\Services\Planes\TiposPlanAbribles;
use Modules\Intervencion\Services\PlanPdfService;
use Modules\Organizacion\Services\IdentidadMunicipio;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Livewire\Concerns\VerificaRequisitos;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoVerificacion;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Página completa de un plan de intervención: el circuito (creación, firmas, activación, cierre y
 * PDF), el diagnóstico y las condiciones de seguimiento.
 *
 * Desde las páginas grandes (fase 6), los objetivos, los compromisos del Ayuntamiento y de la
 * persona y los participantes son componentes propios (`intervencion.plan.*`), y toda escritura
 * pasa por los servicios de `Services/Planes` y `PlanDeIntervencionService`. Con el plan firmado
 * (activo o en revisión), la síntesis, «Guardar plan» y quitar una ficha piden motivo en el drawer
 * de esta página; la regla la aplica el servicio (`EdicionPlan`).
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
 * @property bool $modalCierreAbierto
 * @property string $motivoCierre
 * @property string $notasCierre
 * @property-read Ciudadano|null $ciudadano
 * @property-read FirmaPlan|null $firmaVigente
 * @property-read bool $puedeActivarse
 * @property-read array{nombre: string, nacimiento: string|null, domicilio: string|null, contacto: list<string>}|null $resumenPersona
 * @property-read array{objetivos: bool, ayto: bool, ciudadano: bool, participantes: bool} $seccionesConContenido
 * @property-read Collection<int, mixed> $fichasDiagnostico
 * @property-read array<int, list<array{etiqueta: string, valor: string}>> $camposConDatoPorFicha
 * @property-read array<int, string> $tiposPlanes
 */
class PlanPage extends Component
{
    use AuthorizesRequests;
    use VerificaRequisitos;

    // --- Parámetros de ruta ---
    public ?int $planId = null;

    /** Bloqueada: el acceso a la historia se autoriza en mount() y crearNuevoPlan() la busca sin ámbito. */
    #[Locked]
    public ?int $historiaId = null;

    public ?int $ucId = null;

    // --- Plan cargado ---
    public ?PlanDeIntervencion $plan = null;

    // --- Tipo de plan (solo en modo creación) ---
    /** ID del TipoPlan seleccionado antes de crear el plan */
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

    public string $periodicidadSeguimiento = '';

    public string $observacionesSeguimiento = '';

    // --- Firmas ---
    public bool $profesionalFirmado = false;

    public bool $ciudadanoFirmado = false;

    public ?string $fechaFirmaPresencial = null;

    // --- Feedback ---
    public string $mensajeExito = '';

    // --- Cierre del plan ---
    public bool $modalCierreAbierto = false;

    public string $motivoCierre = '';

    public string $notasCierre = '';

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
            // Recién creado sin periodicidad, el modelo aún no tiene el valor por defecto de la columna
            $this->periodicidadSeguimiento = $plan->periodicidad_seguimiento ?? PeriodicidadSeguimiento::Trimestral->value;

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
     * Resumen de solo lectura de la persona para la tarjeta «Datos de la persona», el mismo que
     * la cabecera de la Historia Social (páginas grandes, fase 4); null sin persona.
     *
     * @return array{nombre: string, nacimiento: string|null, domicilio: string|null, contacto: list<string>}|null
     */
    #[Computed]
    public function resumenPersona(): ?array
    {
        return $this->ciudadano ? ResumenPersona::de($this->ciudadano) : null;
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
     * Qué secciones del plan tienen contenido, para el índice lateral. Solo su existencia: el
     * contenido lo carga el componente de cada sección. En una consulta aparte y no con
     * `loadExists()`, que dejaría atributos sin columna en el plan que se guarda.
     *
     * @return array{objetivos: bool, ayto: bool, ciudadano: bool, participantes: bool}
     */
    #[Computed]
    public function seccionesConContenido(): array
    {
        $fila = $this->plan === null ? null : PlanDeIntervencion::withoutGlobalScopes()
            ->whereKey($this->plan->id)
            ->select('id')
            ->withExists(['objetivosGenerales', 'actuacionesAyuntamiento', 'actuacionesCiudadano', 'participantesActivos'])
            ->first();

        return [
            'objetivos' => (bool) $fila?->getAttribute('objetivos_generales_exists'),
            'ayto' => (bool) $fila?->getAttribute('actuaciones_ayuntamiento_exists'),
            'ciudadano' => (bool) $fila?->getAttribute('actuaciones_ciudadano_exists'),
            'participantes' => (bool) $fila?->getAttribute('participantes_activos_exists'),
        ];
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
     * Etiquetas de los motivos de cierre del plan (las mismas que valida el servicio).
     *
     * @return array<string, string>
     */
    #[Computed]
    public function motivosCierre(): array
    {
        return PlanDeIntervencionService::MOTIVOS_CIERRE;
    }

    /** Si el plan puede activarse: en borrador y con las dos firmas marcadas. */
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
     */
    #[Computed]
    public function firmaVigente(): ?FirmaPlan
    {
        return $this->plan ? app(FirmasPlanService::class)->vigente($this->plan) : null;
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

    // =========================================================
    // ACCIONES — FICHAS DEL DIAGNÓSTICO
    // =========================================================

    /** Abre el drawer de selección de fichas del historial. */
    public function abrirDrawer(): void
    {
        $this->drawerAbierto = true;
    }

    public function cerrarDrawer(): void
    {
        $this->drawerAbierto = false;
    }

    /**
     * Aplica la selección del drawer al diagnóstico (`wire:model` ya actualizó la selección). En
     * modo creación solo se guarda en la página, hasta crear el plan.
     */
    public function aplicarSeleccionFichas(): void
    {
        $this->exigirEdicion();

        if ($this->plan) {
            $this->fichasSeleccionadas = app(DiagnosticoPlanService::class)->sincronizarFichas($this->plan, auth()->user(), $this->fichasSeleccionadas);
        }

        unset($this->fichasDiagnostico, $this->camposConDatoPorFicha);
        $this->cerrarDrawer();
    }

    /** Quita una ficha del diagnóstico; con el plan firmado pide antes el motivo. */
    public function eliminarFichaDiagnostico(int $fichaId): void
    {
        $this->exigirEdicion();

        if ($this->plan && $this->exigeMotivo()) {
            $this->encolarAccion('eliminarFichaDiagnostico', ['fichaId' => $fichaId]);

            return;
        }

        $this->quitarFicha($fichaId, null);
    }

    // =========================================================
    // ACCIONES — DIAGNÓSTICO Y SEGUIMIENTO
    // =========================================================

    /**
     * Recibe el HTML del editor (al perder el foco) y guarda la síntesis.
     *
     * @param string $html Contenido HTML del editor.
     */
    public function guardarDiagnosticoDesdeEditor(string $html): void
    {
        $this->exigirEdicion();
        $this->diagnosticoTexto = $html;
        $this->guardarDiagnostico();
    }

    /** Guarda la síntesis del diagnóstico; con el plan firmado pide antes el motivo. */
    public function guardarDiagnostico(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        if ($this->exigeMotivo()) {
            $this->encolarAccion('guardarDiagnostico', []);

            return;
        }

        app(DiagnosticoPlanService::class)->guardarSintesis($this->plan, auth()->user(), $this->diagnosticoTexto);
        $this->plan = $this->plan->fresh();
    }

    /** Guarda la periodicidad y las observaciones del seguimiento. */
    public function guardarSeguimiento(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        app(DiagnosticoPlanService::class)->guardarSeguimiento($this->plan, auth()->user(), $this->periodicidadSeguimiento, $this->observacionesSeguimiento);
        unset($this->firmaVigente);
        $this->mensajeExito = 'Condiciones de seguimiento guardadas.';
    }

    /** «Guardar plan»: síntesis y condiciones de seguimiento; con el plan firmado pide antes el motivo. */
    public function guardarPlan(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        if ($this->exigeMotivo()) {
            $this->encolarAccion('guardarPlan', []);

            return;
        }

        $this->guardarPlanCon(null);
        $this->mensajeExito = 'Plan guardado.';
    }

    // =========================================================
    // ACCIONES — FIRMAS Y ACTIVACIÓN
    // =========================================================

    /** Marca o desmarca la firma en papel del profesional responsable. */
    public function marcarFirmaProfesional(bool $valor): void
    {
        $this->marcarFirma('profesional', $valor);
        $this->profesionalFirmado = $valor;
    }

    /** Marca o desmarca la firma en papel de la persona. */
    public function marcarFirmaCiudadano(bool $valor): void
    {
        $this->marcarFirma('ciudadano', $valor);
        $this->ciudadanoFirmado = $valor;
    }

    public function guardarFechaFirma(): void
    {
        $this->exigirEdicion();
        if (! $this->plan) {
            return;
        }

        app(FirmasPlanService::class)->guardarFecha($this->plan, auth()->user(), $this->fechaFirmaPresencial);
        unset($this->firmaVigente);
    }

    /** Activa el plan cuando las dos firmas están marcadas. */
    public function activarPlan(): void
    {
        $this->exigirEdicion();
        if (! $this->plan || ! $this->puedeActivarse) {
            return;
        }

        app(PlanDeIntervencionService::class)->activar($this->plan, auth()->user(), $this->fechaFirmaPresencial);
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
     * Ejecuta la acción pendiente con el motivo escrito: el servicio lo exige y lo deja en el
     * historial del plan antes del cambio.
     */
    public function confirmarCambioConMotivo(): void
    {
        $this->exigirEdicion();
        if (trim($this->motivoTexto) === '' || ! $this->plan) {
            return;
        }

        $motivo = trim($this->motivoTexto);
        match ($this->motivoAccionPendiente) {
            'guardarPlan' => $this->guardarPlanCon($motivo),
            'guardarDiagnostico' => app(DiagnosticoPlanService::class)->guardarSintesis($this->plan, auth()->user(), $this->diagnosticoTexto, $motivo),
            'eliminarFichaDiagnostico' => $this->quitarFicha((int) $this->motivoAccionParams['fichaId'], $motivo),
            default => null,
        };

        $this->cancelarCambio();
        $this->mensajeExito = 'Cambio registrado.';
        $this->plan = $this->plan->fresh();
        unset($this->fichasDiagnostico, $this->camposConDatoPorFicha);
    }

    /** Cancela el cambio pendiente y cierra el modal sin persistir. */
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

        // Con requisitos que aplican, primero se enseña el resultado y se crea con el botón
        if ($this->requisitosPlan() !== null) {
            return;
        }

        $this->crearNuevoPlan();
    }

    /** Requisitos de abrir el plan del tipo elegido en el centro activo (consentimientos, §7.3). */
    #[Computed]
    public function requisitosPlan(): ?ResultadoVerificacion
    {
        if ($this->plan !== null || ! $this->tipoPlanId) {
            return null;
        }

        $centro = app(CentroDeUsuario::class)->centroActivo(auth()->user());

        return $this->previaRequisitos(
            $centro === null ? null : new ContextoAccion(AccionRequisito::CrearPlan, $centro, auth()->user(), tipoPlanId: (int) $this->tipoPlanId),
            $this->ciudadano,
        );
    }

    /**
     * Crea un plan de intervención en estado borrador, con las fichas ya elegidas, y redirige a su
     * página de edición.
     *
     * @return mixed Redirección a la página del plan recién creado.
     */
    public function crearNuevoPlan(): mixed
    {
        if (! $this->historiaId || ! $this->tipoPlanId) {
            return null;
        }

        // Sin el ámbito: la historia de otra UO (entrada directa a un centro especializado) no se vería y daría 404;
        // el acceso ya se autorizó en mount() y las reglas de apertura están en el servicio.
        $historia = HistoriaSocial::withoutGlobalScope(AmbitoUoScope::class)->findOrFail($this->historiaId);

        // Todas las reglas de apertura (tipo del centro, plan principal, entrada directa,
        // un plan vigente por tipo) están en el servicio (fase 3, A2.2).
        try {
            $plan = $this->conRequisitos(fn (?string $justificacion) => app(PlanDeIntervencionService::class)->crear([
                'historia_id' => $historia->id,
                'tipo_plan_id' => (int) $this->tipoPlanId,
                'estado' => EstadoPlan::Borrador,
                'fecha_inicio' => today()->toDateString(),
                'version' => 1,
                'diagnostico_social' => $this->diagnosticoTexto ?: null,
            ], justificacionRequisitos: $justificacion));
        } catch (DomainException $e) {
            $this->addError('tipoPlanId', $e->getMessage());

            return null;
        }

        if ($plan === null) {
            return null;
        }

        if ($this->fichasSeleccionadas !== []) {
            app(DiagnosticoPlanService::class)->sincronizarFichas($plan, auth()->user(), $this->fichasSeleccionadas);
        }

        return $this->redirect(route('intervencion.plan.show', $plan), navigate: true);
    }

    // =========================================================
    // SECCIONES EN COMPONENTES PROPIOS
    // =========================================================

    /**
     * Una sección (objetivos, compromisos, participantes) ha cambiado el plan: se enseña su
     * mensaje y se vuelve a leer el plan para el índice lateral.
     */
    #[On('plan-actualizado')]
    public function alActualizarSeccion(string $mensaje = ''): void
    {
        $this->mensajeExito = $mensaje;
        $this->plan = $this->plan?->fresh();
        // Una sección puede añadir fichas al diagnóstico (instrumentos recomendados): el cajón parte de lo guardado
        $this->fichasSeleccionadas = $this->plan?->fichasDiagnostico()->pluck('ficha_id')->toArray() ?? [];
        unset($this->fichasDiagnostico, $this->camposConDatoPorFicha);
    }

    // =========================================================
    // ACCIONES — CIERRE DEL PLAN
    // =========================================================

    /** Abre el modal de cierre del plan limpiando el estado previo. */
    public function abrirModalCierre(): void
    {
        $this->modalCierreAbierto = true;
        $this->motivoCierre = '';
        $this->notasCierre = '';
    }

    /** Cierra el modal de cierre sin persistir ningún cambio. */
    public function cerrarModalCierre(): void
    {
        $this->modalCierreAbierto = false;
    }

    /**
     * Cierra el plan con el motivo elegido (el servicio deja el cambio en el historial y, con
     * observaciones, una anotación en la Historia Social).
     */
    public function confirmarCierrePlan(): void
    {
        $this->exigirEdicion();
        if (! $this->plan || $this->motivoCierre === '') {
            return;
        }

        app(PlanDeIntervencionService::class)->cerrar($this->plan, auth()->user(), $this->motivoCierre, $this->notasCierre ?: null);

        $this->modalCierreAbierto = false;
        $this->mensajeExito = 'Plan cerrado correctamente.';
        $this->plan = $this->plan->fresh();
    }

    // =========================================================
    // GENERACIÓN PDF
    // =========================================================

    /** Genera y descarga el PDF del plan de intervención (`PlanPdfService`). */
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
    // AYUDAS DE ESCRITURA
    // =========================================================

    /** Si los cambios con motivo lo exigen en este plan (activo o en revisión). */
    private function exigeMotivo(): bool
    {
        return $this->plan !== null && app(EdicionPlan::class)->exigeMotivo($this->plan);
    }

    /** Quita una ficha del diagnóstico (en modo creación, solo de la selección). */
    private function quitarFicha(int $fichaId, ?string $motivo): void
    {
        if ($this->plan) {
            app(DiagnosticoPlanService::class)->quitarFicha($this->plan, auth()->user(), $fichaId, $motivo);
        }

        $this->fichasSeleccionadas = array_values(array_filter($this->fichasSeleccionadas, fn ($id): bool => (int) $id !== $fichaId));
        unset($this->fichasDiagnostico, $this->camposConDatoPorFicha);
    }

    /** Guarda síntesis, periodicidad y observaciones con el motivo dado (null si no se exige). */
    private function guardarPlanCon(?string $motivo): void
    {
        app(DiagnosticoPlanService::class)->guardarPlan($this->plan, auth()->user(), $this->diagnosticoTexto, $this->periodicidadSeguimiento, $this->observacionesSeguimiento, $motivo);
        $this->plan = $this->plan->fresh();
        unset($this->firmaVigente);
    }

    /**
     * Marca o desmarca una firma por el servicio.
     *
     * @param string $firmante 'profesional' o 'ciudadano'.
     */
    private function marcarFirma(string $firmante, bool $valor): void
    {
        $this->exigirEdicion();
        if (! $this->plan || $this->plan->estado === EstadoPlan::Cerrado) {
            return;
        }

        app(FirmasPlanService::class)->marcar($this->plan, auth()->user(), $firmante, $valor);
        // La fecha que pinta la vista sale de aquí: que no se quede con la de antes del cambio
        unset($this->firmaVigente);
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
     * Rechaza en el servidor cualquier escritura sobre un plan que el usuario no puede editar (F3-3).
     *
     * Ocultar los botones no basta: quien ve un plan ajeno (el TSR ante el PIA, el
     * psicólogo ante el PISO) no debe poder escribir llamando a la acción por Livewire.
     * En modo creación (sin plan) no hay nada que comprobar todavía.
     */
    private function exigirEdicion(): void
    {
        if ($this->plan !== null) {
            $this->authorize('update', $this->plan);
        }

        // R1: crear o editar un plan es una actuación en el centro del plan (o el activo, al crearlo)
        app(CentroDeUsuario::class)->exigirActuacion(auth()->user(), $this->plan?->centro);
    }

    /** Si el usuario puede editar el plan (para mostrar u ocultar las acciones). */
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
        return view('intervencion::livewire.plan-page', ['entidad' => app(IdentidadMunicipio::class)->entidad() ?: 'Entidad'])
            ->layout('layouts.operativo');
    }
}
