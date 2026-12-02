<?php

namespace Modules\Comunitaria\Http\Livewire;

use App\Models\CatalogoSistema;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Comunitaria\Data\DatosEventoComunitario;
use Modules\Comunitaria\Enums\EstadoActividadComunitaria;
use Modules\Comunitaria\Http\Livewire\Concerns\FormularioEventoComunitario;
use Modules\Comunitaria\Http\Livewire\Concerns\ResuelveCentroComunitario;
use Modules\Comunitaria\Models\ActividadComunitaria;
use Modules\Comunitaria\Models\SesionActividadComunitaria;
use Modules\Comunitaria\Models\VinculoComunitario;
use Modules\Comunitaria\Services\ActividadComunitariaService;

/**
 * Actividad comunitaria (paso 6.5): alta y edición (supervisión del centro), lista de sesiones
 * con alta, cambio, cancelación y cierre con el recuento de asistentes en tres casillas y el total
 * calculado (RN-09, RN-12), marcar realizada, cancelar y borrar si sigue acordada sin sesiones.
 * Todas las acciones autorizan en el servicio.
 *
 * @property-read ActividadComunitaria|null $actividad
 * @property-read Centro $centro
 * @property-read Collection<int, SesionActividadComunitaria> $sesiones
 * @property-read Collection<int, VinculoComunitario> $vinculosCentro
 */
class ActividadPage extends Component
{
    use FormularioEventoComunitario;
    use ResuelveCentroComunitario;

    /** @var int|null Actividad (null en el alta) */
    #[Locked]
    public ?int $actividadId = null;

    /** @var int|null Centro de la actividad nueva */
    #[Locked]
    public ?int $centroNuevoId = null;

    /** @var bool Formulario de datos visible */
    public bool $editando = false;

    /** @var array<string, mixed> Datos de la actividad */
    public array $form = [];

    /** @var string|null Modal de sesión: nueva, editar, cancelar, cerrar, realizada, cancelar_actividad */
    public ?string $modal = null;

    /** @var int|null Sesión del modal */
    public ?int $sesionId = null;

    /** @var int|string|null Recuento: hombres */
    public int|string|null $hombres = null;

    /** @var int|string|null Recuento: mujeres */
    public int|string|null $mujeres = null;

    /** @var int|string|null Recuento: otro / no consta */
    public int|string|null $otros = null;

    /** @var string Motivo o valoración del modal */
    public string $texto = '';

    /** @var string|null Aviso tras una acción */
    public ?string $aviso = null;

    /**
     * Abre una actividad o el alta (`?vinculo=` y `?reunion=` opcionales).
     *
     * @param ActividadComunitaria|null $actividad
     *
     * @return void
     */
    public function mount(?ActividadComunitaria $actividad = null): void
    {
        if ($actividad !== null && $actividad->exists) {
            Gate::authorize('view', $actividad);
            $this->actividadId = $actividad->id;
            $this->cargarFormulario($actividad);

            return;
        }

        $vinculo = request()->filled('vinculo') ? VinculoComunitario::findOrFail((int) request()->query('vinculo')) : null;
        $centro = $vinculo !== null ? $vinculo->centro : $this->centroTrabajo();
        abort_if($centro === null, 403);
        Gate::authorize('create', [ActividadComunitaria::class, $centro]);

        $this->centroNuevoId = $centro->id;
        $this->editando = true;
        $this->form = [
            'titulo' => '', 'tipo_actividad' => 'sensibilizacion_ciudadania', 'tematica_principal' => '', 'descripcion' => '',
            'tematicas_secundarias' => [], 'publicos' => [], 'vinculo_ids' => $vinculo !== null ? [$vinculo->id] : [],
            'reunion_origen_id' => request()->filled('reunion') ? (int) request()->query('reunion') : null,
        ];
    }

    /**
     * Actividad abierta (null en el alta).
     *
     * @return ActividadComunitaria|null
     */
    #[Computed]
    public function actividad(): ?ActividadComunitaria
    {
        return $this->actividadId === null ? null : ActividadComunitaria::with(['centro', 'vinculos.vinculable', 'reunionOrigen.evento'])->find($this->actividadId);
    }

    /**
     * Centro de la actividad.
     *
     * @return Centro
     */
    #[Computed]
    public function centro(): Centro
    {
        return $this->actividad !== null ? $this->actividad->centro : Centro::findOrFail((int) $this->centroNuevoId);
    }

    /**
     * Sesiones con su evento y profesionales.
     *
     * @return Collection<int, SesionActividadComunitaria>
     */
    #[Computed]
    public function sesiones(): Collection
    {
        return $this->actividad?->sesiones()->with('evento.profesionales')->get() ?? new Collection;
    }

    /**
     * Vínculos activos del centro (con quién se organiza).
     *
     * @return Collection<int, VinculoComunitario>
     */
    #[Computed]
    public function vinculosCentro(): Collection
    {
        return VinculoComunitario::activos()->delCentro($this->centro->id)->with('vinculable')->get();
    }

    /**
     * Si el usuario gestiona la actividad.
     *
     * @return bool
     */
    public function gestiona(): bool
    {
        return $this->actividad !== null ? Gate::allows('update', $this->actividad) : Gate::allows('create', [ActividadComunitaria::class, $this->centro]);
    }

    /**
     * Guarda la actividad (alta o cambios).
     *
     * @return mixed
     */
    public function guardar(): mixed
    {
        $this->resetErrorBag();
        $servicio = app(ActividadComunitariaService::class);

        try {
            $actividad = $this->actividad === null
                ? $servicio->crear($this->centro, $this->form, Auth::user())
                : $servicio->actualizar($this->actividad, $this->form, Auth::user());
        } catch (DomainException $e) {
            $this->addError('form', $e->getMessage());

            return null;
        }

        session()->flash('aviso', 'Actividad guardada.');

        return $this->redirect(route('comunitaria.actividad', $actividad), navigate: true);
    }

    /**
     * Abre un modal de sesión o de la actividad.
     *
     * @param string $modal
     * @param int|null $sesionId
     *
     * @return void
     */
    public function abrir(string $modal, ?int $sesionId = null): void
    {
        $this->resetErrorBag();
        $this->modal = $modal;
        $this->sesionId = $sesionId;
        $this->texto = '';
        $this->citasAfectadas = [];

        if ($modal === 'nueva') {
            $this->fecha = today()->addDay()->toDateString();
            $this->horaInicio = $this->horaFin = '';
            $this->horaFinPropuesta = null;
            $this->modalidad = 'centro';
            $this->ubicacion = '';
            $this->salaId = null;
            $this->desplazamientoIda = $this->desplazamientoVuelta = null;
            $this->profesionalIds = $this->actividad !== null ? app(ActividadComunitariaService::class)->profesionalesPropuestos($this->actividad) : [];
        } elseif ($modal === 'editar' && $sesionId !== null) {
            $this->cargarEvento($this->sesion($sesionId)->evento);
        } elseif ($modal === 'cerrar' && $sesionId !== null) {
            $sesion = $this->sesion($sesionId);
            [$this->hombres, $this->mujeres, $this->otros] = [$sesion->asistentes_hombres, $sesion->asistentes_mujeres, $sesion->asistentes_otros];
        }
    }

    protected function centroDelEvento(): Centro
    {
        return $this->centro;
    }

    /** Solo en una sesión nueva: al editar no se propone nada. */
    protected function duracionPropuesta(): ?int
    {
        return $this->modal === 'nueva' ? app(ConfiguracionEfectivaCentro::class)->duracionSesionDefecto($this->centro) : null;
    }

    /**
     * Cierra el modal.
     *
     * @return void
     */
    public function cerrarModal(): void
    {
        $this->modal = null;
    }

    /**
     * Añade una sesión o guarda sus cambios.
     *
     * @return void
     */
    public function guardarSesion(): void
    {
        $actividad = $this->actividad;
        abort_if($actividad === null, 404);
        $servicio = app(ActividadComunitariaService::class);

        $this->ejecutar(function () use ($servicio, $actividad): void {
            $datos = $this->datosEventoSesion();
            $resultado = $this->modal === 'editar'
                ? $servicio->modificarSesion($this->sesion((int) $this->sesionId), $datos, Auth::user())
                : $servicio->anadirSesion($actividad, $datos, Auth::user());
            $this->mostrarCitasAfectadas($resultado->citasAfectadas);
        }, 'Sesión guardada. Se ha avisado a sus profesionales.');
    }

    /**
     * Cancela la sesión del modal con motivo.
     *
     * @return void
     */
    public function cancelarSesion(): void
    {
        $this->ejecutar(fn () => app(ActividadComunitariaService::class)->cancelarSesion($this->sesion((int) $this->sesionId), $this->texto, Auth::user()), 'Sesión cancelada.');
    }

    /**
     * Cierra la sesión con el recuento, o lo corrige si ya estaba realizada.
     *
     * @return void
     */
    public function cerrarSesion(): void
    {
        $sesion = $this->sesion((int) $this->sesionId);
        $cifras = array_map(fn ($v) => $v === null || $v === '' ? null : (int) $v, [$this->hombres, $this->mujeres, $this->otros]);
        $servicio = app(ActividadComunitariaService::class);

        $this->ejecutar(fn () => $sesion->estado->value === 'realizada'
            ? $servicio->corregirRecuento($sesion, $cifras[0], $cifras[1], $cifras[2], Auth::user())
            : $servicio->cerrarSesion($sesion, $cifras[0], $cifras[1], $cifras[2], Auth::user()), 'Recuento guardado.');
    }

    /**
     * Marca la actividad realizada con valoración opcional.
     *
     * @return void
     */
    public function marcarRealizada(): void
    {
        $actividad = $this->actividad;
        abort_if($actividad === null, 404);
        $this->ejecutar(fn () => app(ActividadComunitariaService::class)->marcarRealizada($actividad, $this->texto ?: null, Auth::user()), 'Actividad realizada.');
    }

    /**
     * Cancela la actividad con motivo.
     *
     * @return void
     */
    public function cancelarActividad(): void
    {
        $actividad = $this->actividad;
        abort_if($actividad === null, 404);
        $this->ejecutar(fn () => app(ActividadComunitariaService::class)->cancelar($actividad, $this->texto, Auth::user()), 'Actividad cancelada.');
    }

    /**
     * Borra la actividad acordada sin sesiones y vuelve a la portada.
     *
     * @return mixed
     */
    public function borrar(): mixed
    {
        $actividad = $this->actividad;
        abort_if($actividad === null, 404);

        try {
            app(ActividadComunitariaService::class)->borrar($actividad, Auth::user());
        } catch (DomainException $e) {
            $this->addError('form', $e->getMessage());

            return null;
        }

        return $this->redirect(route('comunitaria.inicio'), navigate: true);
    }

    /**
     * Si la sesión ya ha empezado (para ofrecer el cierre).
     *
     * @param SesionActividadComunitaria $sesion
     *
     * @return bool
     */
    public function empezada(SesionActividadComunitaria $sesion): bool
    {
        return Carbon::parse($sesion->evento->fecha->toDateString().' '.$sesion->evento->hora_inicio)->isPast();
    }

    /**
     * Opciones de un catálogo del módulo.
     *
     * @param string $grupo
     *
     * @return array<string, string>
     */
    public function catalogo(string $grupo): array
    {
        return CatalogoSistema::deGrupo('comunitaria.'.$grupo)->pluck('etiqueta', 'clave')->all();
    }

    /**
     * Pinta la actividad.
     *
     * @return View
     */
    public function render(): View
    {
        $sesionAbierta = in_array($this->modal, ['nueva', 'editar'], true);

        return view('comunitaria::livewire.actividad-page', [
            'convocables' => $sesionAbierta ? $this->convocables($this->centro) : collect(),
            'salas' => $sesionAbierta ? $this->salasDe($this->centro) : collect(),
            'estados' => EstadoActividadComunitaria::class,
        ])->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }

    /**
     * Datos de agenda de la sesión (el tipo lo fija el servicio).
     *
     * @return DatosEventoComunitario
     */
    private function datosEventoSesion(): DatosEventoComunitario
    {
        $this->tipoEvento = ActividadComunitariaService::TIPO_SESION;

        return $this->datosEvento();
    }

    /**
     * Rellena el formulario de datos con la actividad.
     *
     * @param ActividadComunitaria $actividad
     *
     * @return void
     */
    private function cargarFormulario(ActividadComunitaria $actividad): void
    {
        $this->form = [
            'titulo' => $actividad->titulo, 'tipo_actividad' => $actividad->tipo_actividad, 'tematica_principal' => $actividad->tematica_principal,
            'descripcion' => (string) $actividad->descripcion, 'tematicas_secundarias' => $actividad->tematicasSecundarias(), 'publicos' => $actividad->publicos(),
            'vinculo_ids' => $actividad->vinculos()->allRelatedIds()->map(fn ($id) => (int) $id)->all(), 'reunion_origen_id' => $actividad->reunion_origen_id,
        ];
    }

    /**
     * Sesión de esta actividad (404 si es de otra).
     *
     * @param int $id
     *
     * @return SesionActividadComunitaria
     */
    private function sesion(int $id): SesionActividadComunitaria
    {
        return SesionActividadComunitaria::where('actividad_comunitaria_id', (int) $this->actividadId)->with('evento')->findOrFail($id);
    }

    /**
     * Ejecuta una acción del servicio: los errores de dominio se enseñan en el modal.
     *
     * @param callable $accion
     * @param string $ok
     *
     * @return void
     */
    private function ejecutar(callable $accion, string $ok): void
    {
        try {
            $accion();
        } catch (DomainException $e) {
            $this->addError('modal', $e->getMessage());

            return;
        }

        $this->modal = null;
        $this->aviso = $ok;
        unset($this->actividad, $this->sesiones);
    }
}
