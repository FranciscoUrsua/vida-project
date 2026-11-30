<?php

namespace Modules\Ciudadania\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\AccesoExpediente;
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
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Ciudadania\Models\UnidadConvivenciaMiembro;
use Modules\Ciudadania\Services\UnidadConvivenciaService;

/**
 * Unidad de convivencia de una persona: sus convivientes, con el tipo de relación respecto al
 * titular y la verificación de residencia; en la Historia Social, además, la gestión (constituir
 * la UC, añadir, dar de baja y verificar miembros).
 *
 * Es la única implementación de este bloque (páginas grandes, fase 3), con tres superficies:
 * `historia` (acordeón y modal de gestión), `ficha` (tarjeta de solo lectura) y `plan` (insignias
 * de solo lectura, con la UC del plan si la tiene). La página que lo monta ya auditó la apertura:
 * este componente autoriza en cada petición con `AccesoExpediente` sin registrar otra lectura
 * (PG-3). Las escrituras pasan por `UnidadConvivenciaService` y emiten `uc-cambiada`.
 *
 * La gestión exige poder actuar en el centro (RN-15/R1: en modo lectura no se ofrece y el servidor
 * la rechaza) y la policy `update` del titular (decisión del desarrollador, 30 nov 2026: la misma
 * regla que editar sus datos; la supervisión sola no la gestiona).
 *
 * Restricción de dominio (CLAUDE.md §3): un conviviente de un colectivo protegido que la policy no
 * deja ver se muestra como «Persona con protección especial», sin enlace ni acciones; el buscador
 * no lo devuelve y el servicio rechaza cualquier escritura sobre él.
 *
 * @property-read Ciudadano $ciudadano
 * @property-read UnidadConvivencia|null $ucVigente
 * @property-read Collection<int, UnidadConvivenciaMiembro> $ucMiembrosActivos
 * @property-read Collection<int, string> $relacionesMiembrosUc
 * @property-read array<int, array{visible: bool, id: int|null, nombre: string, url: string|null, ciudadano: Ciudadano|null}> $personasUc
 * @property-read bool $puedeGestionar
 * @property-read Collection<int, Ciudadano> $ucResultadosBusqueda
 * @property-read Ciudadano|null $ciudadanoSeleccionadoUc
 */
class UnidadConvivenciaPanel extends Component
{
    /** Superficies admitidas. */
    public const SUPERFICIES = ['historia', 'ficha', 'plan'];

    /** Titular. */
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

    /**
     * Valida la superficie y recibe el titular ya autorizado por la página, si lo pasa, para no
     * repetir la policy en el primer pintado.
     *
     * @param Ciudadano|null $titular Titular autorizado por la página en esta petición.
     *
     * @return void
     */
    public function mount(?Ciudadano $titular = null): void
    {
        abort_unless(in_array($this->superficie, self::SUPERFICIES, true), 500);
        $this->titularAutorizado = $titular?->id === $this->ciudadanoId ? $titular : null;
    }

    // -------------------------------------------------------------------------
    // Datos
    // -------------------------------------------------------------------------

    /**
     * Titular autorizado por la policy en cada petición, sin anotar otra lectura (PG-3).
     *
     * @return Ciudadano
     */
    #[Computed]
    public function ciudadano(): Ciudadano
    {
        return $this->titularAutorizado
            ?? app(AccesoExpediente::class)->ciudadano($this->usuario(), $this->ciudadanoId, registrar: false);
    }

    /**
     * UC que se muestra: la del plan si se indicó, o la vigente del titular.
     * Sin AmbitoUoScope: la UC no tiene ámbito propio.
     *
     * @return UnidadConvivencia|null
     */
    #[Computed]
    public function ucVigente(): ?UnidadConvivencia
    {
        $titular = $this->ciudadano;

        if ($this->ucId !== null) {
            return UnidadConvivencia::find($this->ucId);
        }

        return $titular->unidadesConvivenciaActivas()->first();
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

    /**
     * Si se ofrece la gestión: solo en la Historia Social, pudiendo actuar en el centro (RN-15/R1)
     * y con la policy `update` del titular.
     *
     * @return bool
     */
    #[Computed]
    public function puedeGestionar(): bool
    {
        return $this->superficie === 'historia'
            && app(CentroDeUsuario::class)->puedeActuar($this->usuario())
            && Gate::allows('update', $this->ciudadano);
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
        $texto = mb_strtolower(trim($this->ucBusqueda));

        if (mb_strlen($texto) < 2 || ! $this->puedeGestionar) {
            return collect();
        }

        $excluidos = $this->ucMiembrosActivos->pluck('ciudadano_id')->push($this->ciudadanoId)->all();

        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)
            ->whereNotIn('id', $excluidos)
            ->limit(500)
            ->get()
            ->filter(fn (Ciudadano $c) => str_contains(mb_strtolower($c->nombre.' '.$c->apellido1.' '.($c->apellido2 ?? '')), $texto))
            ->reject(fn (Ciudadano $c) => ! PresentacionPersona::visible($c, $this->usuario()))
            ->take(8)
            ->values();
    }

    /**
     * Persona elegida para añadir, pendiente de confirmar. Sin AmbitoUoScope (puede ser de otra
     * UO: antes salía sin nombre) y null si es un protegido que no se puede ver.
     *
     * @return Ciudadano|null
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

    /**
     * Recarga las etiquetas de relación cuando cambian las relaciones del titular.
     *
     * @return void
     */
    #[On('relaciones-cambiadas')]
    public function refrescarRelaciones(): void
    {
        unset($this->relacionesMiembrosUc);
    }

    // -------------------------------------------------------------------------
    // Interfaz
    // -------------------------------------------------------------------------

    /**
     * Despliega o pliega el acordeón de la Historia Social.
     *
     * @return void
     */
    public function toggleUC(): void
    {
        $this->ucExpandida = ! $this->ucExpandida;
    }

    /**
     * Abre el modal de gestión con el estado limpio.
     *
     * @return void
     */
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
    }

    /**
     * Cierra el modal de gestión.
     *
     * @return void
     */
    public function cerrarModalUc(): void
    {
        $this->modalUcAbierto = false;
    }

    /**
     * Elige una persona del buscador para confirmar su incorporación.
     *
     * @param int $ciudadanoId Persona elegida.
     *
     * @return void
     */
    public function seleccionarCiudadanoUc(int $ciudadanoId): void
    {
        $this->ucCiudadanoSeleccionado = $ciudadanoId;
        $this->ucBusqueda = '';
    }

    /**
     * Descarta la persona elegida.
     *
     * @return void
     */
    public function cancelarSeleccionUc(): void
    {
        $this->ucCiudadanoSeleccionado = null;
    }

    /**
     * Prepara la confirmación de baja de un miembro (no de un protegido que no se puede ver).
     *
     * @param int $miembroId Membresía.
     *
     * @return void
     */
    public function iniciarBajaMiembro(int $miembroId): void
    {
        if ($this->miembroGestionable($miembroId) === null) {
            return;
        }

        $this->ucMiembroParaBaja = $miembroId;
    }

    /**
     * Descarta la baja pendiente.
     *
     * @return void
     */
    public function cancelarBajaMiembro(): void
    {
        $this->ucMiembroParaBaja = null;
    }

    // -------------------------------------------------------------------------
    // Escrituras (vía UnidadConvivenciaService)
    // -------------------------------------------------------------------------

    /**
     * Constituye la UC con el domicilio del titular, si no tiene una vigente.
     *
     * @return void
     */
    public function crearUc(): void
    {
        if ($this->ucVigente !== null || ! $this->autorizarGestion()) {
            return;
        }

        app(UnidadConvivenciaService::class)->crear($this->ciudadano);
        $this->trasCambio('Unidad de convivencia creada.');
    }

    /**
     * Añade a la UC la persona elegida.
     *
     * @return void
     */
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

    /**
     * Da de baja al miembro pendiente de confirmar.
     *
     * @return void
     */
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
     *
     * @return void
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

    /**
     * Pinta el bloque.
     *
     * @return View
     */
    public function render(): View
    {
        return view('ciudadania::livewire.unidad-convivencia-panel');
    }

    // -------------------------------------------------------------------------
    // Auxiliares
    // -------------------------------------------------------------------------

    /**
     * Usuario autenticado.
     *
     * @return User
     */
    private function usuario(): User
    {
        /** @var User */
        return auth()->user();
    }

    /**
     * Autoriza una escritura: policy `update` del titular (403) y RN-15 (aviso sin romper el modal).
     *
     * @return bool false si RN-15 la rechaza (el motivo queda en `ucError`).
     */
    private function autorizarGestion(): bool
    {
        abort_unless($this->superficie === 'historia', 403);
        Gate::authorize('update', $this->ciudadano);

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
     *
     * @return UnidadConvivenciaMiembro|null
     */
    private function miembroGestionable(int $miembroId): ?UnidadConvivenciaMiembro
    {
        $miembro = $this->ucMiembrosActivos->firstWhere('id', $miembroId);

        if ($miembro === null || ! ($this->personasUc[$miembro->ciudadano_id]['visible'] ?? false)) {
            return null;
        }

        return $miembro;
    }

    /**
     * Tras una escritura: aviso, recarga de los datos y evento para la página.
     *
     * @param string $mensaje Aviso para el usuario.
     *
     * @return void
     */
    private function trasCambio(string $mensaje): void
    {
        $this->ucMensaje = $mensaje;
        unset($this->ucVigente, $this->ucMiembrosActivos, $this->relacionesMiembrosUc, $this->personasUc, $this->ucResultadosBusqueda);
        $this->dispatch('uc-cambiada', ciudadanoId: $this->ciudadanoId);
    }
}
