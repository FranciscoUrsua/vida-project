<?php

namespace Modules\Ciudadania\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\AccesoExpediente;
use App\Services\Busqueda\IndiceBusquedaCiudadanos;
use App\Services\PresentacionPersona;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use LogicException;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Ciudadania\Enums\EstadoConsultaPadron;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Ciudadania\Models\UnidadConvivenciaMiembro;
use Modules\Ciudadania\Services\Padron\ConvivientesPadronService;
use Modules\Ciudadania\Services\Padron\PadronService;
use Modules\Ciudadania\Services\UnidadConvivenciaService;

/**
 * Unidad de convivencia de una persona: sus convivientes, con el tipo de relación respecto al
 * titular y la verificación de residencia; en la Historia Social, además, la gestión (constituir
 * la UC, añadir, dar de baja y verificar miembros).
 *
 * Es la única implementación de este bloque (páginas grandes, fase 3), con tres superficies:
 * `historia` (acordeón y modal de gestión), `ficha` (tarjeta y modal de gestión, padrón D1) y
 * `plan` (insignias de solo lectura, con la UC del plan si la tiene). La página que lo monta ya auditó la apertura:
 * este componente autoriza en cada petición con `AccesoExpediente` sin registrar otra lectura
 * (PG-3). Las escrituras pasan por `UnidadConvivenciaService` y emiten `uc-cambiada`.
 *
 * La gestión exige poder actuar en el centro (RN-15/R1: en modo lectura no se ofrece y el servidor
 * la rechaza) y `CiudadanoPolicy::gestionarUnidadConvivencia` con la superficie: en la Historia
 * Social, `update` del titular (30 nov 2026); en la ficha y en el alta, `gestionarConvivencia`
 * (padrón D1, 10 dic 2026); el plan, solo lectura. El botón del Padrón exige además la regla
 * `padron` (DS-2026-12-14-07).
 *
 * Restricción de dominio (CLAUDE.md §3): un conviviente de un colectivo protegido que la policy no
 * deja ver se muestra como «Persona con protección especial», sin enlace ni acciones; el buscador
 * no lo devuelve y el servicio rechaza cualquier escritura sobre él.
 *
 * @property-read Ciudadano $ciudadano
 * @property-read Collection<int, UnidadConvivencia> $unidadMostrada
 * @property-read UnidadConvivencia|null $ucVigente
 * @property-read Collection<int, UnidadConvivenciaMiembro> $ucMiembrosActivos
 * @property-read Collection<int, string> $relacionesMiembrosUc
 * @property-read array<int, array{visible: bool, id: int|null, nombre: string, url: string|null, ciudadano: Ciudadano|null}> $personasUc
 * @property-read bool $puedeGestionar
 * @property-read CiudadanoIdentificador|null $documentoParaPadron
 * @property-read bool $puedeConsultarPadron
 * @property-read Collection<int, Ciudadano> $ucResultadosBusqueda
 * @property-read Ciudadano|null $ciudadanoSeleccionadoUc
 */
class UnidadConvivenciaPanel extends Component
{
    public const SUPERFICIES = ['historia', 'ficha', 'plan'];

    #[Locked]
    public int $ciudadanoId;

    /** UC concreta que muestra el plan (la del plan); null para la vigente del titular. */
    #[Locked]
    public ?int $ucId = null;

    /** Dónde se pinta: `historia`, `ficha` o `plan`. */
    #[Locked]
    public string $superficie = 'ficha';

    /**
     * Titular que la página ya autorizó en esta petición (solo el primer pintado; no se serializa).
     * En las peticiones siguientes es null y el hijo vuelve a autorizar (PG-3).
     */
    protected ?Ciudadano $titularAutorizado = null;

    /** Acordeón desplegado (Historia Social). */
    public bool $ucExpandida = false;

    /** Modal de gestión abierto. */
    public bool $modalUcAbierto = false;

    /** Texto del buscador de personas para añadir a la UC. */
    public string $ucBusqueda = '';

    /** Membresía pendiente de confirmar la baja. */
    public ?int $ucMiembroParaBaja = null;

    /** Persona elegida en el buscador, pendiente de confirmar. */
    public ?int $ucCiudadanoSeleccionado = null;

    /** Aviso tras una operación correcta. */
    public string $ucMensaje = '';

    /** Aviso de una operación rechazada (RN-15, ya es miembro…). */
    public string $ucError = '';

    /** Convivientes que propone el Padrón, cifrados (PAD-5); vacío con la lista cerrada. */
    #[Locked]
    public string $padronPropuestos = '';

    /** Resultado de la consulta al Padrón cuando no hay lista que enseñar. */
    public string $padronMensaje = '';

    /**
     * Valida la superficie y recibe el titular ya autorizado por la página, si lo pasa, para no
     * repetir la policy en el primer pintado.
     *
     * @param Ciudadano|null $titular Titular autorizado por la página en esta petición.
     */
    public function mount(?Ciudadano $titular = null): void
    {
        abort_unless(in_array($this->superficie, self::SUPERFICIES, true), 500);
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
     * La UC que se muestra, como colección de cero o una: Livewire no recuerda un `#[Computed]`
     * nulo, y sin UC cada lectura de `ucVigente` repetía la consulta.
     *
     * @return Collection<int, UnidadConvivencia>
     */
    #[Computed]
    public function unidadMostrada(): Collection
    {
        $consulta = $this->ucId !== null
            ? UnidadConvivencia::whereKey($this->ucId)
            : $this->ciudadano->unidadesConvivenciaActivas();

        return $consulta->limit(1)->get()->toBase();
    }

    /**
     * UC que se muestra: la del plan si se indicó, o la vigente del titular.
     * Sin AmbitoUoScope: la UC no tiene ámbito propio.
     */
    #[Computed]
    public function ucVigente(): ?UnidadConvivencia
    {
        return $this->unidadMostrada->first();
    }

    /**
     * Miembros activos de la UC. El conviviente se carga sin AmbitoUoScope porque puede ser de
     * otra UO; qué se muestra de él lo decide `personasUc` (PresentacionPersona).
     *
     * @return Collection<int, UnidadConvivenciaMiembro>
     */
    #[Computed]
    public function ucMiembrosActivos(): Collection
    {
        if ($this->ucVigente === null) {
            return collect();
        }

        return $this->ucVigente->miembrosActivos()
            ->with(['ciudadano' => fn ($q) => $q->withoutGlobalScope(AmbitoUoScope::class)])
            ->get();
    }

    /**
     * Etiqueta del tipo de relación vigente del titular con cada conviviente, por ciudadano_id.
     *
     * @return Collection<int, string>
     */
    #[Computed]
    public function relacionesMiembrosUc(): Collection
    {
        $ids = $this->ucMiembrosActivos->pluck('ciudadano_id')->all();

        if ($ids === []) {
            return collect();
        }

        return CiudadanoRelacion::where('ciudadano_id', $this->ciudadanoId)
            ->whereIn('ciudadano_relacionado_id', $ids)
            ->whereNull('fecha_fin')
            ->with('tipoRelacion')
            ->get()
            ->filter(fn (CiudadanoRelacion $r) => $r->tipoRelacion?->activo)
            ->mapWithKeys(fn (CiudadanoRelacion $r) => [$r->ciudadano_relacionado_id => (string) $r->tipoRelacion?->etiqueta]);
    }

    /**
     * Cómo se muestra cada conviviente, por ciudadano_id (PresentacionPersona).
     *
     * @return array<int, array{visible: bool, id: int|null, nombre: string, url: string|null, ciudadano: Ciudadano|null}>
     */
    #[Computed]
    public function personasUc(): array
    {
        $resultado = [];

        foreach ($this->ucMiembrosActivos as $miembro) {
            $resultado[$miembro->ciudadano_id] ??= PresentacionPersona::paraListado($miembro->ciudadano, $this->usuario());
        }

        return $resultado;
    }

    /** Si se ofrece la gestión: la regla de la superficie y poder actuar en el centro (RN-15/R1). */
    #[Computed]
    public function puedeGestionar(): bool
    {
        return app(CentroDeUsuario::class)->puedeActuar($this->usuario())
            && Gate::allows('gestionarUnidadConvivencia', [$this->ciudadano, $this->superficie]);
    }

    /** Documento vigente del titular con el que se pregunta al Padrón: NIF o NIE. */
    #[Computed]
    public function documentoParaPadron(): ?CiudadanoIdentificador
    {
        return CiudadanoIdentificador::where('ciudadano_id', $this->ciudadanoId)
            ->whereIn('tipo', ['nif', 'nie'])
            ->whereNull('fecha_fin')
            ->latest('id')
            ->first();
    }

    /** Principio 4.1: a una persona VVG no se la consulta en el Padrón, tampoco desde aquí. */
    #[Computed]
    public function puedeConsultarPadron(): bool
    {
        $titular = $this->ciudadano;

        // La lista además da altas: la misma regla que ConvivientesPadron
        return $this->puedeGestionar
            && app(ConvivientesPadronService::class)->puedeGestionar($this->usuario(), $titular)
            && ! $titular->es_vvg
            && $titular->contexto_alta !== 'vvg'
            && $this->documentoParaPadron !== null;
    }

    /**
     * Personas que coinciden con el buscador (máximo 8), sin los miembros actuales ni el titular.
     *
     * Los nombres están cifrados: se filtra en memoria. Un colectivo protegido que el usuario no
     * puede ver no aparece (CLAUDE.md §3).
     *
     * @return Collection<int, Ciudadano>
     */
    #[Computed]
    public function ucResultadosBusqueda(): Collection
    {
        $indice = app(IndiceBusquedaCiudadanos::class);

        if (! $this->puedeGestionar || ! $indice->buscable($this->ucBusqueda)) {
            return collect();
        }

        $excluidos = $this->ucMiembrosActivos->pluck('ciudadano_id')->push($this->ciudadanoId)->all();

        return $indice->buscar(Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->whereNotIn('id', $excluidos), $this->ucBusqueda)
            ->reject(fn (Ciudadano $c) => ! PresentacionPersona::visible($c, $this->usuario()))
            ->take(8)
            ->values();
    }

    /**
     * Persona elegida para añadir, pendiente de confirmar. Sin AmbitoUoScope (puede ser de otra
     * UO: antes salía sin nombre) y null si es un protegido que no se puede ver.
     */
    #[Computed]
    public function ciudadanoSeleccionadoUc(): ?Ciudadano
    {
        if ($this->ucCiudadanoSeleccionado === null) {
            return null;
        }

        $persona = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($this->ucCiudadanoSeleccionado);

        return $persona !== null && PresentacionPersona::visible($persona, $this->usuario()) ? $persona : null;
    }

    /** Recarga las etiquetas de relación cuando cambian las relaciones del titular. */
    #[On('relaciones-cambiadas')]
    public function refrescarRelaciones(): void
    {
        unset($this->relacionesMiembrosUc);
    }

    // -------------------------------------------------------------------------
    // Interfaz
    // -------------------------------------------------------------------------

    /** Despliega o pliega el acordeón de la Historia Social. */
    public function toggleUC(): void
    {
        $this->ucExpandida = ! $this->ucExpandida;
    }

    /** Abre el modal de gestión con el estado limpio. */
    public function abrirModalUc(): void
    {
        if (! $this->puedeGestionar) {
            return;
        }

        $this->modalUcAbierto = true;
        $this->ucBusqueda = '';
        $this->ucMiembroParaBaja = null;
        $this->ucCiudadanoSeleccionado = null;
        $this->ucMensaje = '';
        $this->ucError = '';
        $this->padronPropuestos = '';
        $this->padronMensaje = '';
    }

    public function cerrarModalUc(): void
    {
        $this->modalUcAbierto = false;
    }

    /**
     * Consulta al Padrón con el documento del titular y abre la lista de convivientes.
     * Sin documento o con una persona VVG se rechaza antes de llegar al servicio.
     */
    public function consultarConvivientesPadron(): void
    {
        abort_unless($this->puedeConsultarPadron, 403);
        if (! $this->autorizarGestion()) {
            return;
        }

        $documento = $this->documentoParaPadron;
        $resultado = app(PadronService::class)->consultar($this->ciudadano, (string) $documento?->tipo, (string) $documento?->valor);

        $this->padronPropuestos = '';
        $this->padronMensaje = '';
        if ($resultado->estado !== EstadoConsultaPadron::Encontrado) {
            $this->padronMensaje = $resultado->mensaje;
        } elseif ($resultado->convivientes === []) {
            $this->padronMensaje = $resultado->mensaje !== '' ? $resultado->mensaje : 'El Padrón no da convivientes para esta persona.';
        } else {
            $this->padronPropuestos = ConvivientesPadronService::cifrar($resultado->convivientes);
        }
    }

    #[On('convivientes-padron-terminados')]
    public function convivientesPadronTerminados(int $anadidas = 0): void
    {
        if ($this->padronPropuestos === '') {
            return;
        }
        $this->padronPropuestos = '';
        if ($anadidas > 0) {
            $this->trasCambio($anadidas === 1 ? 'Añadida 1 persona a la unidad de convivencia.' : "Añadidas {$anadidas} personas a la unidad de convivencia.");
        }
    }

    /** PAD-8: quien no figura en el Padrón se añade con el buscador de siempre. */
    #[On('abrir-alta-conviviente-manual')]
    public function altaConvivienteManual(): void
    {
        $this->padronPropuestos = '';
        $this->ucCiudadanoSeleccionado = null;
        // En el alta, la lista va fuera del modal: se abre aquí
        if (! $this->modalUcAbierto) {
            $this->abrirModalUc();
        }
    }

    /** Elige una persona del buscador para confirmar su incorporación. */
    public function seleccionarCiudadanoUc(int $ciudadanoId): void
    {
        $this->ucCiudadanoSeleccionado = $ciudadanoId;
        $this->ucBusqueda = '';
    }

    /** Descarta la persona elegida. */
    public function cancelarSeleccionUc(): void
    {
        $this->ucCiudadanoSeleccionado = null;
    }

    /**
     * Prepara la confirmación de baja de un miembro (no de un protegido que no se puede ver).
     *
     * @param int $miembroId Membresía.
     */
    public function iniciarBajaMiembro(int $miembroId): void
    {
        if ($this->miembroGestionable($miembroId) === null) {
            return;
        }

        $this->ucMiembroParaBaja = $miembroId;
    }

    /** Descarta la baja pendiente. */
    public function cancelarBajaMiembro(): void
    {
        $this->ucMiembroParaBaja = null;
    }

    // -------------------------------------------------------------------------
    // Escrituras (vía UnidadConvivenciaService)
    // -------------------------------------------------------------------------

    /** Constituye la UC con el domicilio del titular, si no tiene una vigente. */
    public function crearUc(): void
    {
        if ($this->ucVigente !== null || ! $this->autorizarGestion()) {
            return;
        }

        app(UnidadConvivenciaService::class)->crear($this->ciudadano);
        $this->trasCambio('Unidad de convivencia creada.');
    }

    /** Añade a la UC la persona elegida. */
    public function confirmarAnadirMiembro(): void
    {
        if ($this->ucCiudadanoSeleccionado === null || $this->ucVigente === null || ! $this->autorizarGestion()) {
            return;
        }

        try {
            app(UnidadConvivenciaService::class)->anadirMiembro($this->usuario(), $this->ucVigente, $this->ucCiudadanoSeleccionado);
        } catch (LogicException $e) {
            $this->ucError = $e->getMessage();

            return;
        }

        $this->ucCiudadanoSeleccionado = null;
        $this->trasCambio('Miembro añadido correctamente.');
    }

    /** Da de baja al miembro pendiente de confirmar. */
    public function confirmarBajaMiembro(): void
    {
        $miembroId = $this->ucMiembroParaBaja;
        $this->ucMiembroParaBaja = null;

        if ($miembroId === null || $this->ucVigente === null || ! $this->autorizarGestion()) {
            return;
        }

        $miembro = $this->miembroGestionable($miembroId);
        if ($miembro === null) {
            return;
        }

        app(UnidadConvivenciaService::class)->darDeBaja($this->usuario(), $this->ucVigente, $miembro);
        $this->trasCambio('Miembro dado de baja correctamente.');
    }

    /**
     * Verifica manualmente la residencia de un miembro.
     *
     * @param int $miembroId Membresía.
     */
    public function verificarMiembro(int $miembroId): void
    {
        if ($this->ucVigente === null || ! $this->autorizarGestion()) {
            return;
        }

        $miembro = $this->miembroGestionable($miembroId);
        if ($miembro === null) {
            return;
        }

        app(UnidadConvivenciaService::class)->verificar($this->usuario(), $this->ucVigente, $miembro);
        $this->trasCambio('Residencia verificada.');
    }

    public function render(): View
    {
        return view('ciudadania::livewire.unidad-convivencia-panel');
    }

    // -------------------------------------------------------------------------
    // Auxiliares
    // -------------------------------------------------------------------------

    private function usuario(): User
    {
        /** @var User */
        return auth()->user();
    }

    /**
     * Autoriza una escritura: la policy de la superficie (403) y RN-15 (aviso sin romper el modal).
     *
     * @return bool false si RN-15 la rechaza (el motivo queda en `ucError`).
     */
    private function autorizarGestion(): bool
    {
        Gate::authorize('gestionarUnidadConvivencia', [$this->ciudadano, $this->superficie]);

        try {
            app(CentroDeUsuario::class)->exigirActuacion($this->usuario());
        } catch (DomainException $e) {
            $this->ucError = $e->getMessage();

            return false;
        }

        $this->ucError = '';

        return true;
    }

    /**
     * Membresía activa de la UC mostrada cuyo conviviente se puede ver; null en otro caso.
     *
     * De un conviviente protegido ajeno solo se sabe que forma parte de la UC: ni baja ni
     * verificación (CLAUDE.md §3).
     *
     * @param int $miembroId Membresía.
     */
    private function miembroGestionable(int $miembroId): ?UnidadConvivenciaMiembro
    {
        $miembro = $this->ucMiembrosActivos->firstWhere('id', $miembroId);

        if ($miembro === null || ! ($this->personasUc[$miembro->ciudadano_id]['visible'] ?? false)) {
            return null;
        }

        return $miembro;
    }

    /** Tras una escritura: aviso, recarga de los datos y evento para la página. */
    private function trasCambio(string $mensaje): void
    {
        $this->ucMensaje = $mensaje;
        unset($this->unidadMostrada, $this->ucVigente, $this->ucMiembrosActivos, $this->relacionesMiembrosUc, $this->personasUc, $this->ucResultadosBusqueda);
        $this->dispatch('uc-cambiada', ciudadanoId: $this->ciudadanoId);
    }
}
