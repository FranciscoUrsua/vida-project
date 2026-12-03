<?php

namespace Modules\Agenda\Livewire\Supervisor;

use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Models\AjusteCuadrante;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Models\TipoSlot;
use Modules\Agenda\Services\AjusteCuadranteService;
use Modules\Agenda\Services\CuadranteGeneratorService;
use Modules\Agenda\Services\CuadrantePublicadorService;
use Modules\Agenda\Services\IncorporacionCuadranteService;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;

/**
 * Página de cuadrante mensual para el supervisor de centro.
 *
 * Permite visualizar el cuadrante del mes actual en vista semanal o mensual,
 * publicarlo y regenerar el borrador a partir de los perfiles horarios vigentes.
 * Solo disponible en modo de agenda estándar o avanzado.
 *
 * @property string $vistaActiva
 * @property-read CuadranteMes|null $cuadrante
 * @property-read array<int, Carbon> $diasEnVista
 * @property-read array<string, LineaCuadrante> $lineasIndexadas
 * @property-read bool $modoManual
 * @property string|null $errorPublicacion
 * @property string|null $avisoPublicacion
 * @property-read bool $puedeAjustar
 * @property-read Collection<int, User> $profesionales
 * @property-read list<int> $sinLineas
 * @property-read Collection<int, TipoSlot> $tiposSlotAjuste
 * @property-read Collection<int, AjusteCuadrante> $ajustes
 */
#[Layout('agenda::layouts.agenda-supervisor')]
class CuadranteSupervisorPage extends Component
{
    /** @var string Vista activa del grid: 'semana' o 'mes' */
    public string $vistaActiva = 'semana';

    /** @var string|null Mensaje de error al intentar publicar */
    public ?string $errorPublicacion = null;

    /** Advertencia tras publicar un cuadrante que no ha generado huecos (horario, tipos de slot o perfiles). */
    public ?string $avisoPublicacion = null;

    /** Formulario de ajuste (DS-2026-12-03-07): profesional, tipo de slot, días, hora y duración. */
    public ?int $ajusteUsuarioId = null;

    public ?int $ajusteTipoSlotId = null;

    /** @var list<int|string> */
    public array $ajusteDias = [1, 2, 3, 4, 5];

    public string $ajusteHora = '';

    public int $ajusteDuracion = 30;

    public ?string $errorAjuste = null;

    /** Resultado de «Añadir al cuadrante publicado» (B16). */
    public ?string $avisoIncorporacion = null;

    /** @var list<string> Citas que impiden aplicar el último ajuste algún día («15/12 10:30») */
    public array $conflictosAjuste = [];

    // -------------------------------------------------------------------------
    // Computed
    // -------------------------------------------------------------------------

    /**
     * Cuadrante del mes actual para el centro del supervisor.
     *
     * Devuelve el borrador o el publicado; prioriza el borrador si ambos existen.
     *
     * @return CuadranteMes|null
     */
    #[Computed]
    public function cuadrante(): ?CuadranteMes
    {
        $centro = $this->centroDelSupervisor();
        if ($centro === null) {
            return null;
        }

        return CuadranteMes::where('centro_id', $centro->id)
            ->where('anyo', now()->year)
            ->where('mes', now()->month)
            ->orderByRaw("CASE WHEN estado = 'borrador' THEN 0 ELSE 1 END")
            ->first();
    }

    /**
     * Usuarios con perfil horario activo y vigente hoy en el centro del supervisor
     * (el mismo criterio que el sorteo de referencias).
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function profesionales(): Collection
    {
        $centro = $this->centroDelSupervisor();
        if ($centro === null) {
            return new Collection;
        }

        $userIds = PerfilHorarioProfesional::delCentro($centro->id)
            ->activos()
            ->vigentes()
            ->pluck('usuario_id');

        return User::whereIn('id', $userIds)
            ->with('profesional')
            ->orderBy('name')
            ->get();
    }

    /**
     * Días laborables que se deben mostrar según la vista activa.
     *
     * En modo 'semana': días L-V de la semana actual.
     * En modo 'mes': todos los días L-V del mes del cuadrante.
     *
     * @return array<int, Carbon>
     */
    #[Computed]
    public function diasEnVista(): array
    {
        $cuadrante = $this->cuadrante;
        $anyo = $cuadrante instanceof CuadranteMes ? $cuadrante->anyo : now()->year;
        $mes = $cuadrante instanceof CuadranteMes ? $cuadrante->mes : now()->month;

        $inicio = $this->vistaActiva === 'semana'
            ? now()->startOfWeek(Carbon::MONDAY)
            : Carbon::create($anyo, $mes, 1);

        $fin = $this->vistaActiva === 'semana'
            ? now()->startOfWeek(Carbon::MONDAY)->addDays(4)
            : Carbon::create($anyo, $mes, 1)->endOfMonth();

        $dias = [];
        $cursor = $inicio->copy()->startOfDay();
        while ($cursor->lte($fin)) {
            if ($cursor->isWeekday()) {
                $dias[] = $cursor->copy();
            }
            $cursor->addDay();
        }

        return $dias;
    }

    /**
     * Líneas del cuadrante indexadas por 'usuarioId_fecha' para búsqueda O(1) en la vista.
     *
     * @return array<string, LineaCuadrante>
     */
    #[Computed]
    public function lineasIndexadas(): array
    {
        $cuadrante = $this->cuadrante;
        if ($cuadrante === null) {
            return [];
        }

        return $cuadrante->lineas()
            ->with('excepcion')
            ->get()
            ->keyBy(fn (LineaCuadrante $l) => $l->usuario_id.'_'.$l->fecha->toDateString())
            ->all();
    }

    /**
     * Indica si el modo de agenda del centro permite gestión manual del cuadrante.
     *
     * @return bool
     */
    #[Computed]
    public function modoManual(): bool
    {
        $centro = $this->centroDelSupervisor();
        if ($centro === null) {
            return false;
        }

        $horario = HorarioCentro::where('centro_id', $centro->id)
            ->activos()
            ->vigentes()
            ->orderByDesc('vigente_desde')
            ->first();

        return $horario !== null && ! $horario->esModoBasico();
    }

    /**
     * Si el usuario puede ajustar el cuadrante (CuadranteMesPolicy::ajustar).
     */
    #[Computed]
    public function puedeAjustar(): bool
    {
        return $this->cuadrante !== null && (auth()->user()?->can('ajustar', $this->cuadrante) ?? false);
    }

    /**
     * Tipos de slot con que se puede ajustar: los del tipo de centro (B8).
     *
     * @return Collection<int, TipoSlot>
     */
    #[Computed]
    public function tiposSlotAjuste(): Collection
    {
        $centro = $this->centroDelSupervisor();

        return $centro === null ? new Collection : app(ConfiguracionEfectivaCentro::class)->tiposSlot($centro);
    }

    /**
     * Ajustes del cuadrante, por profesional.
     *
     * @return Collection<int, AjusteCuadrante>
     */
    #[Computed]
    public function ajustes(): Collection
    {
        if ($this->cuadrante === null) {
            return new Collection;
        }

        return AjusteCuadrante::where('cuadrante_mes_id', $this->cuadrante->id)
            ->with(['usuario.profesional', 'tipoSlot'])
            ->orderBy('usuario_id')->orderBy('hora_inicio')
            ->get();
    }

    /**
     * Profesionales con perfil horario que no tienen ninguna línea en el cuadrante publicado: a
     * ellos se les ofrece «Añadir al cuadrante publicado» (B16).
     *
     * @return list<int>
     */
    #[Computed]
    public function sinLineas(): array
    {
        $cuadrante = $this->cuadrante;
        if ($cuadrante === null || $cuadrante->estado !== EstadoCuadrante::Publicado || ! $this->puedeAjustar) {
            return [];
        }

        $conLineas = $cuadrante->lineas()->distinct()->pluck('usuario_id')->all();

        return array_values(array_diff($this->profesionales->modelKeys(), $conLineas));
    }

    // -------------------------------------------------------------------------
    // Acciones
    // -------------------------------------------------------------------------

    /**
     * «Añadir al cuadrante publicado» (B16): para quien tiene el perfil horario creado después de
     * publicar. Genera sus huecos desde hoy sin tocar lo existente; repetirlo no duplica.
     */
    public function anadirAlCuadrante(int $usuarioId): void
    {
        $cuadrante = $this->cuadrante;
        $centro = $this->centroDelSupervisor();
        if ($cuadrante === null || $centro === null) {
            return;
        }
        $this->authorize('ajustar', $cuadrante);

        $profesional = User::findOrFail($usuarioId);
        $resultado = app(IncorporacionCuadranteService::class)->incorporar($profesional, $centro, avisar: false);

        $this->avisoIncorporacion = $resultado['motivo'] !== null
            ? "No se ha añadido a {$profesional->nombre_completo}: {$resultado['motivo']}."
            : "{$profesional->nombre_completo} añadido al cuadrante: {$resultado['huecos']} huecos de cita desde hoy.";
        unset($this->cuadrante, $this->lineasIndexadas, $this->sinLineas);
    }

    /**
     * Añade un ajuste al cuadrante. Las citas que chocan se quedan y se listan para reprogramarlas.
     */
    public function anadirAjuste(): void
    {
        $this->errorAjuste = null;
        $this->conflictosAjuste = [];
        $cuadrante = $this->cuadrante;
        $profesional = $this->ajusteUsuarioId !== null ? User::find($this->ajusteUsuarioId) : null;
        $tipo = $this->ajusteTipoSlotId !== null ? TipoSlot::find($this->ajusteTipoSlotId) : null;

        if ($cuadrante === null || $profesional === null || $tipo === null) {
            $this->errorAjuste = 'Elige el profesional y el tipo de slot.';

            return;
        }

        try {
            $resultado = app(AjusteCuadranteService::class)->crear(
                $cuadrante, $profesional, $tipo, array_map('intval', $this->ajusteDias), $this->ajusteHora, $this->ajusteDuracion, auth()->user()
            );
        } catch (DomainException $e) {
            $this->errorAjuste = $e->getMessage();

            return;
        }

        $this->conflictosAjuste = $resultado['conflictos']
            ->map(fn (Cita $c) => $c->fecha->format('d/m').' '.substr((string) $c->hora_inicio, 0, 5))
            ->values()->all();
        $this->reset('ajusteHora');
        unset($this->ajustes);
    }

    /**
     * Quita un ajuste: vuelve la rejilla de citas en esas horas desde mañana.
     */
    public function quitarAjuste(int $ajusteId): void
    {
        $ajuste = AjusteCuadrante::where('cuadrante_mes_id', $this->cuadrante?->id)->findOrFail($ajusteId);
        app(AjusteCuadranteService::class)->retirar($ajuste, auth()->user());
        $this->conflictosAjuste = [];
        unset($this->ajustes);
    }

    /**
     * Publica el cuadrante en borrador y materializa los slots.
     *
     * @return void
     */
    public function publicar(): void
    {
        $cuadrante = $this->cuadrante;

        if ($cuadrante === null || $cuadrante->estado === EstadoCuadrante::Publicado) {
            return;
        }

        try {
            $this->avisoPublicacion = app(CuadrantePublicadorService::class)->publicar($cuadrante, auth()->id());
            $this->errorPublicacion = null;
            unset($this->cuadrante);
        } catch (DomainException $e) {
            $this->errorPublicacion = $e->getMessage();
        }
    }

    /**
     * Regenera el borrador del cuadrante a partir de los perfiles horarios actuales.
     *
     * Elimina las líneas existentes y recalcula desde cero. Solo disponible en borrador.
     *
     * @return void
     */
    public function regenerar(): void
    {
        $cuadrante = $this->cuadrante;

        if ($cuadrante === null || $cuadrante->estado !== EstadoCuadrante::Borrador) {
            return;
        }

        $cuadrante->lineas()->delete();
        app(CuadranteGeneratorService::class)->generarBorrador($cuadrante);
        unset($this->cuadrante);
        unset($this->lineasIndexadas);
    }

    /**
     * Renderiza la pantalla del cuadrante.
     *
     * @return View
     */
    public function render(): View
    {
        return view('agenda::livewire.supervisor.cuadrante-supervisor-page');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Resuelve el Centro del supervisor autenticado.
     *
     * @return Centro|null
     */
    private function centroDelSupervisor(): ?Centro
    {
        return app(CentroDeUsuario::class)->centroSupervisado(auth()->user());
    }
}
