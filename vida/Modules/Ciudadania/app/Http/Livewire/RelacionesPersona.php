<?php

namespace Modules\Ciudadania\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\AccesoExpediente;
use App\Services\Busqueda\IndiceBusquedaCiudadanos;
use App\Services\PresentacionPersona;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Ciudadania\Enums\ImplicacionFuncional;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\TipoRelacion;
use Modules\Ciudadania\Models\TutelaEntidadPublica;
use Modules\Ciudadania\Services\RelacionCiudadanoService;
use Modules\Ciudadania\Services\TutelaEntidadPublicaService;
use Modules\Documentos\Models\Documento;

/**
 * Relaciones de una persona con otras: listado, historial y gestión (alta, observaciones y
 * cierre) en la ficha del ciudadano, y consulta compacta (representante y modal con todas las
 * relaciones) en la Historia Social.
 *
 * Es la única implementación de este bloque (páginas grandes, fase 3). La página que lo monta ya
 * auditó la apertura del expediente: este componente autoriza en cada petición con
 * `AccesoExpediente` sin registrar otra lectura (PG-3). Las escrituras pasan por
 * `RelacionCiudadanoService` y, tras cada una, se emite `relaciones-cambiadas`.
 *
 * Restricción de dominio (CLAUDE.md §3): una persona relacionada de un colectivo protegido que la
 * policy no deja ver se muestra como «Persona con protección especial», sin enlace, contacto ni
 * acciones; el buscador no la devuelve y el servicio rechaza cualquier escritura sobre ella.
 *
 * @property-read Ciudadano $ciudadano
 * @property-read bool $puedeEditarRelaciones
 * @property-read array<string, string> $tiposRelacion
 * @property-read Collection<int, CiudadanoRelacion> $relacionesHistoricas
 * @property-read Collection<int, CiudadanoRelacion> $relacionesActivas
 * @property-read Collection<int|string, array{etiqueta: string, miembros: Collection<int, Ciudadano>}> $relacionesAgrupadas
 * @property-read Ciudadano|null $representante
 * @property-read array<int, array{visible: bool, id: int|null, nombre: string, url: string|null, ciudadano: Ciudadano|null}> $personasRelacionadas
 * @property-read Collection<int, Ciudadano> $relacionResultadosBusqueda
 * @property-read Ciudadano|null $ciudadanoSeleccionadoRelacion
 * @property-read ImplicacionFuncional|null $implicacionEnEdicion
 * @property-read array<int, string> $documentosPersona
 * @property-read TutelaEntidadPublica|null $tutelaVigente
 */
class RelacionesPersona extends Component
{
    /** Titular de las relaciones. */
    #[Locked]
    public int $ciudadanoId;

    /** Consulta compacta de la Historia Social: sin alta, edición ni cierre. */
    #[Locked]
    public bool $soloLectura = false;

    /**
     * Titular que la página ya autorizó en esta petición (solo el primer pintado; no se serializa).
     * En las peticiones siguientes es null y el hijo vuelve a autorizar (PG-3).
     */
    protected ?Ciudadano $titularAutorizado = null;

    /** Modal de alta o edición de una relación (ficha). */
    public bool $modalRelacionAbierto = false;

    /** Relación en edición; null cuando se crea una nueva. */
    public ?int $relacionId = null;

    /** Historial de relaciones cerradas desplegado (ficha). */
    public bool $mostrarHistorialRelaciones = false;

    /** Texto del buscador de personas para el alta. */
    public string $relacionBusqueda = '';

    /** Persona elegida en el buscador para el alta. */
    public ?int $relacionCiudadanoSeleccionado = null;

    /** Slug del tipo de relación del alta. */
    public string $relacionTipo = '';

    /** Fecha de inicio del alta (Y-m-d). */
    public string $relacionFechaInicio = '';

    /** Observaciones del alta o de la edición. */
    public string $relacionObservaciones = '';

    /** Aviso tras una operación correcta. */
    public string $relacionMensaje = '';

    /**
     * Alcance de la representación en edición (valores de AmbitoRepresentacion). Al desmarcar
     * casillas Livewire puede dejar huecos en las claves.
     *
     * @var array<int, string>
     */
    public array $relacionAlcance = [];

    /** Patria potestad limitada del progenitor en edición. */
    public bool $relacionLimitada = false;

    /** Motivo de la limitación de la patria potestad. */
    public string $relacionMotivoLimitacion = '';

    /** Documento de soporte de la representación (de la custodia de la persona). */
    public ?int $relacionDocumentoSoporte = null;

    /** Modal de alta de la tutela de entidad pública. */
    public bool $modalTutelaAbierto = false;

    public string $tutelaOrgano = '';

    public string $tutelaFechaInicio = '';

    public ?int $tutelaDocumento = null;

    public string $tutelaObservaciones = '';

    /** Modal con todas las relaciones vigentes (Historia Social). */
    public bool $modalRelacionesAbierto = false;

    /** Modal con el contacto del representante (Historia Social). */
    public bool $modalRepresentanteAbierto = false;

    /**
     * Recibe el titular ya autorizado por la página, si lo pasa, para no repetir la policy en el
     * primer pintado.
     *
     * @param Ciudadano|null $titular Titular autorizado por la página en esta petición.
     */
    public function mount(?Ciudadano $titular = null): void
    {
        $this->titularAutorizado = $titular?->id === $this->ciudadanoId ? $titular : null;
    }

    // -------------------------------------------------------------------------
    // Datos
    // -------------------------------------------------------------------------

    /** Titular autorizado por la policy en cada petición, sin anotar otra lectura (PG-3). */
    #[Computed]
    public function ciudadano(): Ciudadano
    {
        return $this->titularAutorizado
            ?? app(AccesoExpediente::class)->ciudadano($this->usuario(), $this->ciudadanoId, registrar: false);
    }

    /**
     * Si el usuario puede crear, editar y cerrar relaciones: fuera de la consulta compacta y con
     * `CiudadanoPolicy::editarRelaciones` (permiso `ciudadano.editar_relaciones` y su ámbito).
     */
    #[Computed]
    public function puedeEditarRelaciones(): bool
    {
        return ! $this->soloLectura && Gate::allows('editarRelaciones', $this->ciudadano);
    }

    /**
     * Tipos de relación activos para el alta (slug => etiqueta).
     *
     * @return array<string, string>
     */
    #[Computed]
    public function tiposRelacion(): array
    {
        return TipoRelacion::opcionesParaSelect();
    }

    /**
     * Todas las relaciones del titular (vigentes primero, después por fecha de inicio).
     *
     * La persona relacionada se carga sin AmbitoUoScope: puede pertenecer a cualquier UO. Qué
     * se muestra de ella lo decide `personasRelacionadas` (PresentacionPersona).
     *
     * @return Collection<int, CiudadanoRelacion>
     */
    #[Computed]
    public function relacionesHistoricas(): Collection
    {
        return CiudadanoRelacion::where('ciudadano_id', $this->ciudadanoId)
            ->with([
                'ciudadanoRelacionado' => fn ($q) => $q->withoutGlobalScope(AmbitoUoScope::class),
                'tipoRelacion',
            ])
            ->orderByRaw('fecha_fin is null desc')
            ->orderByDesc('fecha_inicio')
            ->get();
    }

    /**
     * Relaciones vigentes del titular, por fecha de inicio descendente.
     *
     * @return Collection<int, CiudadanoRelacion>
     */
    #[Computed]
    public function relacionesActivas(): Collection
    {
        return $this->relacionesHistoricas->filter(fn (CiudadanoRelacion $r) => $r->fecha_fin === null)->values();
    }

    /**
     * Relaciones vigentes agrupadas por tipo, solo de tipos activos del catálogo (modal de la HS).
     *
     * @return Collection<int|string, array{etiqueta: string, miembros: Collection<int, Ciudadano>}>
     */
    #[Computed]
    public function relacionesAgrupadas(): Collection
    {
        return $this->relacionesActivas
            ->filter(fn (CiudadanoRelacion $r) => $r->tipoRelacion?->activo && $r->ciudadanoRelacionado !== null)
            ->groupBy('tipo_relacion')
            ->map(fn (Collection $grupo) => [
                'etiqueta' => (string) $grupo->first()?->tipoRelacion?->etiqueta,
                'miembros' => $grupo->map(fn (CiudadanoRelacion $r) => $r->ciudadanoRelacionado)->filter()->values(),
            ]);
    }

    /**
     * Representante vigente del titular: la primera relación activa cuyo tipo tiene la
     * implicación funcional de representante (nunca por slug).
     */
    #[Computed]
    public function representante(): ?Ciudadano
    {
        return $this->relacionesActivas
            ->first(fn (CiudadanoRelacion $r) => $r->tipoRelacion?->implicacion_funcional === ImplicacionFuncional::Representante->value)
            ?->ciudadanoRelacionado;
    }

    /**
     * Cómo se muestra cada persona relacionada, por id (PresentacionPersona).
     *
     * @return array<int, array{visible: bool, id: int|null, nombre: string, url: string|null, ciudadano: Ciudadano|null}>
     */
    #[Computed]
    public function personasRelacionadas(): array
    {
        $usuario = $this->usuario();
        $resultado = [];

        foreach ($this->relacionesHistoricas as $relacion) {
            $persona = $relacion->ciudadanoRelacionado;
            if ($persona !== null) {
                $resultado[$persona->id] ??= PresentacionPersona::paraListado($persona, $usuario);
            }
        }

        return $resultado;
    }

    /**
     * Personas que coinciden con el buscador del alta (máximo 8), sin el titular.
     *
     * Los nombres están cifrados: se filtra en memoria, como el buscador de ciudadanos. Un
     * colectivo protegido que el usuario no puede ver no aparece (CLAUDE.md §3).
     *
     * @return Collection<int, Ciudadano>
     */
    #[Computed]
    public function relacionResultadosBusqueda(): Collection
    {
        $indice = app(IndiceBusquedaCiudadanos::class);

        if (! $this->puedeEditarRelaciones || ! $indice->buscable($this->relacionBusqueda)) {
            return collect();
        }

        return $indice->buscar(Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->where('id', '!=', $this->ciudadanoId), $this->relacionBusqueda)
            ->reject(fn (Ciudadano $c) => ! PresentacionPersona::visible($c, $this->usuario()))
            ->take(8)
            ->values();
    }

    /** Persona elegida para el alta; null si no la hay o si es un protegido que no se puede ver. */
    #[Computed]
    public function ciudadanoSeleccionadoRelacion(): ?Ciudadano
    {
        if ($this->relacionCiudadanoSeleccionado === null) {
            return null;
        }

        $persona = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($this->relacionCiudadanoSeleccionado);

        return $persona !== null && PresentacionPersona::visible($persona, $this->usuario()) ? $persona : null;
    }

    /**
     * Implicación funcional de la relación en edición: decide si se piden el alcance (medidas de
     * apoyo y guarda de hecho) o la patria potestad limitada (progenitores).
     */
    #[Computed]
    public function implicacionEnEdicion(): ?ImplicacionFuncional
    {
        if ($this->relacionId === null) {
            return null;
        }

        return ImplicacionFuncional::tryFrom((string) $this->relacionDelTitular($this->relacionId)?->tipoRelacion?->implicacion_funcional);
    }

    /**
     * Documentos disponibles de la persona para elegir el soporte (id => tipo y fecha).
     *
     * @return array<int, string>
     */
    #[Computed]
    public function documentosPersona(): array
    {
        return Documento::disponibles()->vinculadosA($this->ciudadano)
            ->with('tipo')
            ->latest()
            ->get()
            ->mapWithKeys(fn (Documento $d) => [$d->id => ($d->tipo->nombre ?? 'Documento').' · '.$d->created_at->format('d/m/Y')])
            ->all();
    }

    #[Computed]
    public function tutelaVigente(): ?TutelaEntidadPublica
    {
        return TutelaEntidadPublica::where('ciudadano_id', $this->ciudadanoId)->whereNull('fecha_fin')->first();
    }

    /**
     * Ámbitos del alcance para la casilla de cada uno (valor => etiqueta).
     *
     * @return array<string, string>
     */
    public function ambitosRepresentacion(): array
    {
        return collect(AmbitoRepresentacion::cases())->mapWithKeys(fn (AmbitoRepresentacion $a) => [$a->value => $a->etiqueta()])->all();
    }

    // -------------------------------------------------------------------------
    // Ficha: alta, edición y cierre
    // -------------------------------------------------------------------------

    /** Abre el modal para crear una relación. */
    public function abrirModalNuevaRelacion(): void
    {
        if (! $this->puedeEditarRelaciones) {
            return;
        }

        $this->limpiarFormulario();
        $this->relacionFechaInicio = today()->toDateString();
        $this->modalRelacionAbierto = true;
    }

    /**
     * Abre el modal con una relación del titular para cambiar sus observaciones o cerrarla.
     *
     * @param int $relacionId Relación del titular.
     */
    public function abrirModalEditarRelacion(int $relacionId): void
    {
        if (! $this->puedeEditarRelaciones) {
            return;
        }

        $relacion = $this->relacionDelTitular($relacionId);

        // Una relación con una persona protegida que no se puede ver no se edita (CLAUDE.md §3)
        if ($relacion === null || ! app(RelacionCiudadanoService::class)->personaVisible($this->usuario(), $relacion->ciudadano_relacionado_id)) {
            return;
        }

        $this->relacionId = $relacion->id;
        $this->relacionTipo = $relacion->tipo_relacion;
        $this->relacionCiudadanoSeleccionado = $relacion->ciudadano_relacionado_id;
        $this->relacionBusqueda = '';
        $this->relacionFechaInicio = $relacion->fecha_inicio->toDateString();
        $this->relacionObservaciones = $relacion->observaciones ?? '';
        $this->relacionAlcance = $relacion->alcance_representacion ?? [];
        $this->relacionLimitada = $relacion->patria_potestad_limitada;
        $this->relacionMotivoLimitacion = $relacion->motivo_limitacion ?? '';
        $this->relacionDocumentoSoporte = $relacion->documento_soporte_id;
        unset($this->implicacionEnEdicion);
        $this->modalRelacionAbierto = true;
    }

    /** Cierra el modal y limpia el formulario. */
    public function cerrarModalRelacion(): void
    {
        $this->modalRelacionAbierto = false;
        $this->limpiarFormulario();
        $this->relacionFechaInicio = '';
    }

    public function toggleHistorialRelaciones(): void
    {
        $this->mostrarHistorialRelaciones = ! $this->mostrarHistorialRelaciones;
    }

    /**
     * Elige la persona del buscador para el alta.
     *
     * @param int $ciudadanoId Persona relacionada.
     */
    public function seleccionarCiudadanoRelacion(int $ciudadanoId): void
    {
        if (! $this->puedeEditarRelaciones || $ciudadanoId === $this->ciudadanoId) {
            return;
        }

        $this->relacionCiudadanoSeleccionado = $ciudadanoId;
        $this->relacionBusqueda = '';
    }

    /** Crea la relación (sin `relacionId`) o guarda sus observaciones (con `relacionId`). */
    public function guardarRelacion(): void
    {
        if (! $this->puedeEditarRelaciones) {
            abort(403);
        }

        $servicio = app(RelacionCiudadanoService::class);

        if ($this->relacionId !== null) {
            $this->validate(['relacionObservaciones' => 'nullable|string|max:1000']);

            $relacion = $this->relacionDelTitular($this->relacionId) ?? abort(404);

            if ($this->implicacionEnEdicion?->llevaAlcance() || $this->implicacionEnEdicion === ImplicacionFuncional::Progenitor) {
                $this->validate([
                    'relacionAlcance' => 'array',
                    'relacionAlcance.*' => 'string|in:'.implode(',', AmbitoRepresentacion::valores()),
                    'relacionMotivoLimitacion' => $this->relacionLimitada ? 'required|string|max:1000' : 'nullable|string|max:1000',
                    'relacionDocumentoSoporte' => 'nullable|integer',
                ], ['relacionMotivoLimitacion.required' => 'Indica el motivo de la limitación de la patria potestad.']);

                try {
                    $servicio->actualizarRepresentacion($this->usuario(), $relacion, array_values($this->relacionAlcance), $this->relacionLimitada, $this->relacionMotivoLimitacion, $this->relacionDocumentoSoporte);
                } catch (DomainException $e) {
                    $this->addError('relacionAlcance', $e->getMessage());

                    return;
                }
            }

            $servicio->actualizarObservaciones($this->usuario(), $relacion, $this->relacionObservaciones);
            $this->relacionMensaje = 'Relación actualizada correctamente.';
        } else {
            $this->validate([
                'relacionCiudadanoSeleccionado' => 'required|integer|exists:ciudadanos,id|different:ciudadanoId',
                'relacionTipo' => 'required|string|exists:tipos_relacion,slug',
                'relacionFechaInicio' => 'required|date',
                'relacionObservaciones' => 'nullable|string|max:1000',
            ]);

            try {
                $servicio->crear(
                    $this->usuario(),
                    $this->ciudadano,
                    (int) $this->relacionCiudadanoSeleccionado,
                    $this->relacionTipo,
                    $this->relacionFechaInicio,
                    $this->relacionObservaciones,
                );
            } catch (DomainException $e) {
                $this->addError('relacionTipo', $e->getMessage());

                return;
            }

            $this->relacionMensaje = 'Relación añadida correctamente.';
        }

        $this->trasCambio();
    }

    /**
     * Cierra una relación vigente con fecha de hoy (el modelo cierra también la recíproca).
     *
     * @param int $relacionId Relación vigente del titular.
     */
    public function cerrarRelacion(int $relacionId): void
    {
        if (! $this->puedeEditarRelaciones) {
            abort(403);
        }

        $relacion = $this->relacionDelTitular($relacionId);
        if ($relacion === null || $relacion->fecha_fin !== null) {
            return;
        }

        app(RelacionCiudadanoService::class)->cerrar($this->usuario(), $relacion);
        $this->relacionMensaje = 'Relación cerrada correctamente.';
        $this->trasCambio();
    }

    // -------------------------------------------------------------------------
    // Ficha: tutela de entidad pública
    // -------------------------------------------------------------------------

    public function abrirModalTutela(): void
    {
        if (! $this->puedeEditarRelaciones || $this->tutelaVigente !== null) {
            return;
        }

        $this->tutelaOrgano = '';
        $this->tutelaFechaInicio = today()->toDateString();
        $this->tutelaDocumento = null;
        $this->tutelaObservaciones = '';
        $this->resetErrorBag();
        $this->modalTutelaAbierto = true;
    }

    public function cerrarModalTutela(): void
    {
        $this->modalTutelaAbierto = false;
    }

    public function guardarTutela(): void
    {
        if (! $this->puedeEditarRelaciones) {
            abort(403);
        }

        $this->validate([
            'tutelaOrgano' => 'required|string|max:200',
            'tutelaFechaInicio' => 'required|date',
            'tutelaDocumento' => 'nullable|integer',
            'tutelaObservaciones' => 'nullable|string|max:1000',
        ], ['tutelaOrgano.required' => 'Indica el órgano que ejerce la tutela.']);

        try {
            app(TutelaEntidadPublicaService::class)->registrar($this->ciudadano, $this->tutelaOrgano, Carbon::parse($this->tutelaFechaInicio), $this->tutelaDocumento, $this->tutelaObservaciones);
        } catch (DomainException $e) {
            $this->addError('tutelaOrgano', $e->getMessage());

            return;
        }

        $this->modalTutelaAbierto = false;
        $this->relacionMensaje = 'Tutela de entidad pública registrada.';
        unset($this->tutelaVigente);
    }

    /** Cierra la tutela vigente con fecha de hoy: deja de tener efecto desde hoy. */
    public function cerrarTutela(): void
    {
        if (! $this->puedeEditarRelaciones) {
            abort(403);
        }

        $tutela = $this->tutelaVigente;
        if ($tutela === null) {
            return;
        }

        try {
            app(TutelaEntidadPublicaService::class)->cerrar($tutela, today());
        } catch (DomainException $e) {
            $this->addError('tutelaOrgano', $e->getMessage());

            return;
        }

        $this->relacionMensaje = 'Tutela de entidad pública cerrada.';
        unset($this->tutelaVigente);
    }

    // -------------------------------------------------------------------------
    // Historia Social: modales de consulta
    // -------------------------------------------------------------------------

    /** Abre el modal con todas las relaciones vigentes. */
    public function abrirModalRelaciones(): void
    {
        $this->modalRelacionesAbierto = true;
    }

    public function cerrarModalRelaciones(): void
    {
        $this->modalRelacionesAbierto = false;
    }

    /** Abre el modal de contacto del representante; no con un protegido que no se puede ver. */
    public function abrirModalRepresentante(): void
    {
        if ($this->representante === null || ! PresentacionPersona::visible($this->representante, $this->usuario())) {
            return;
        }

        $this->modalRepresentanteAbierto = true;
    }

    public function cerrarModalRepresentante(): void
    {
        $this->modalRepresentanteAbierto = false;
    }

    public function render(): View
    {
        return view('ciudadania::livewire.relaciones-persona');
    }

    // -------------------------------------------------------------------------
    // Auxiliares
    // -------------------------------------------------------------------------

    private function usuario(): User
    {
        /** @var User */
        return auth()->user();
    }

    /** Relación del titular con id dado (cualquier otra se ignora). */
    private function relacionDelTitular(int $relacionId): ?CiudadanoRelacion
    {
        return CiudadanoRelacion::where('ciudadano_id', $this->ciudadanoId)->where('id', $relacionId)->first();
    }

    private function limpiarFormulario(): void
    {
        $this->relacionId = null;
        $this->relacionTipo = '';
        $this->relacionCiudadanoSeleccionado = null;
        $this->relacionBusqueda = '';
        $this->relacionObservaciones = '';
        $this->relacionAlcance = [];
        $this->relacionLimitada = false;
        $this->relacionMotivoLimitacion = '';
        $this->relacionDocumentoSoporte = null;
    }

    /**
     * Tras una escritura: cierra el modal, recarga los listados y avisa a la página y a los
     * bloques que dependen de las relaciones (la UC muestra el tipo de relación de cada conviviente).
     */
    private function trasCambio(): void
    {
        $this->cerrarModalRelacion();
        unset($this->relacionesHistoricas, $this->relacionesActivas, $this->relacionesAgrupadas, $this->representante, $this->personasRelacionadas);
        $this->dispatch('relaciones-cambiadas', ciudadanoId: $this->ciudadanoId);
    }
}
