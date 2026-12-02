<?php

namespace Modules\Comunitaria\Http\Livewire;

use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Comunitaria\Data\PreparacionReunion;
use Modules\Comunitaria\Http\Livewire\Concerns\FormularioEventoComunitario;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Models\VinculoComunitario;
use Modules\Comunitaria\Services\ReunionComunitariaService;

/**
 * Reunión comunitaria (paso 6.4). En alta y edición (supervisión del centro) enseña, antes de
 * confirmar, las citas confirmadas de cada convocado que caen en la franja (RN-08), con los
 * objetivos y el orden del día. En la vista, el cierre con notas, acuerdos, acta y contactos
 * asistentes (supervisión o convocados, RN-12), con el aviso de RN-14, y la cancelación con motivo. Todas las acciones autorizan en el servicio.
 *
 * @property-read ReunionComunitaria|null $reunion
 * @property-read VinculoComunitario $vinculo
 */
class ReunionPage extends Component
{
    use FormularioEventoComunitario;

    /** @var int|null Reunión (null en el alta) */
    #[Locked]
    public ?int $reunionId = null;

    /** @var int Vínculo de la reunión */
    #[Locked]
    public int $vinculoId;

    /** @var bool Formulario de alta o edición visible */
    public bool $editando = false;

    /** @var string Objetivos de la reunión (preparación) */
    public string $objetivos = '';

    /** @var string Orden del día (preparación) */
    public string $ordenDelDia = '';

    /** @var string Acta del cierre */
    public string $acta = '';

    /** @var string Notas del cierre */
    public string $notas = '';

    /** @var string Acuerdos del cierre */
    public string $acuerdos = '';

    /** @var list<int> Contactos asistentes */
    public array $contactoIds = [];

    /** @var string Motivo de cancelación */
    public string $motivo = '';

    /** @var string|null Aviso tras una acción */
    public ?string $aviso = null;

    /**
     * Abre una reunión o el alta con un vínculo (`?vinculo=`).
     *
     * @param ReunionComunitaria|null $reunion
     *
     * @return void
     */
    public function mount(?ReunionComunitaria $reunion = null): void
    {
        if ($reunion !== null && $reunion->exists) {
            Gate::authorize('view', $reunion);
            $this->reunionId = $reunion->id;
            $this->vinculoId = $reunion->vinculo_comunitario_id;
            $this->cargarEvento($reunion->evento);
            $this->notas = (string) $reunion->notas;
            $this->acuerdos = (string) $reunion->acuerdos;
            $this->objetivos = (string) $reunion->objetivos;
            $this->ordenDelDia = (string) $reunion->orden_del_dia;
            $this->acta = (string) $reunion->acta;
            $this->contactoIds = $reunion->contactosAsistentes()->allRelatedIds()->map(fn ($id) => (int) $id)->all();
            $this->editando = request()->boolean('editar') && Gate::allows('update', $reunion);

            return;
        }

        $vinculo = VinculoComunitario::findOrFail((int) request()->query('vinculo'));
        Gate::authorize('programar', [ReunionComunitaria::class, $vinculo->centro]);
        $this->vinculoId = $vinculo->id;
        $this->editando = true;
        $this->fecha = today()->addDay()->toDateString();
        $this->tipoEvento = $vinculo->esDeEspacio() ? 'reunion_espacio' : 'coordinacion_entidad';
    }

    protected function centroDelEvento(): Centro
    {
        return $this->vinculo->centro;
    }

    /** Solo en el alta: al editar no se propone nada. */
    protected function duracionPropuesta(): ?int
    {
        return $this->reunionId === null ? app(ConfiguracionEfectivaCentro::class)->duracionReunionDefecto($this->centroDelEvento()) : null;
    }

    /**
     * Reunión abierta (null en el alta).
     *
     * @return ReunionComunitaria|null
     */
    #[Computed]
    public function reunion(): ?ReunionComunitaria
    {
        return $this->reunionId === null ? null : ReunionComunitaria::with(['evento.profesionales', 'vinculo.vinculable', 'contactosAsistentes', 'cerradaPor'])->find($this->reunionId);
    }

    /**
     * Vínculo de la reunión.
     *
     * @return VinculoComunitario
     */
    #[Computed]
    public function vinculo(): VinculoComunitario
    {
        return VinculoComunitario::with(['vinculable', 'centro'])->findOrFail($this->vinculoId);
    }

    /**
     * Calcula sin guardar las citas afectadas por convocado.
     *
     * @return void
     */
    public function previsualizar(): void
    {
        $this->resetErrorBag();

        try {
            $this->mostrarCitasAfectadas(app(ReunionComunitariaService::class)->previsualizar($this->vinculo, $this->datosEvento(), Auth::user()));
            $this->aviso = $this->citasAfectadas === [] ? 'Ningún convocado tiene citas confirmadas en esa franja.' : null;
        } catch (DomainException $e) {
            $this->addError('evento', $e->getMessage());
        }
    }

    /**
     * Programa la reunión o guarda los cambios.
     *
     * @return mixed
     */
    public function guardar(): mixed
    {
        $this->resetErrorBag();
        $servicio = app(ReunionComunitariaService::class);
        $preparacion = new PreparacionReunion($this->objetivos, $this->ordenDelDia);

        try {
            $resultado = $this->reunion === null
                ? $servicio->programar($this->vinculo, $this->datosEvento(), Auth::user(), $preparacion)
                : $servicio->modificar($this->reunion, $this->datosEvento(), Auth::user(), $preparacion);
        } catch (DomainException $e) {
            $this->addError('evento', $e->getMessage());

            return null;
        }

        $this->mostrarCitasAfectadas($resultado->citasAfectadas);
        session()->flash('aviso', $resultado->citasAfectadas === []
            ? 'Reunión guardada. Se ha avisado a los convocados.'
            : 'Reunión guardada. Algunos convocados tienen citas confirmadas en esa franja: no se han movido.');

        return $this->redirect(route('comunitaria.reunion', $resultado->registro), navigate: true);
    }

    /**
     * Marca la reunión celebrada o corrige su cierre.
     *
     * @return void
     */
    public function cerrarReunion(): void
    {
        $reunion = $this->reunion;
        abort_if($reunion === null, 404);
        $servicio = app(ReunionComunitariaService::class);

        try {
            $reunion->cerrada_en === null
                ? $servicio->cerrar($reunion, $this->notas ?: null, $this->acuerdos ?: null, $this->contactoIds, Auth::user(), trim($this->acta) ?: null)
                : $servicio->corregirCierre($reunion, $this->notas ?: null, $this->acuerdos ?: null, $this->contactoIds, Auth::user(), trim($this->acta) ?: null);
        } catch (DomainException $e) {
            $this->addError('cierre', $e->getMessage());

            return;
        }

        $this->aviso = 'Cierre guardado.';
        unset($this->reunion);
    }

    /**
     * Cancela la reunión con motivo.
     *
     * @return void
     */
    public function cancelar(): void
    {
        $reunion = $this->reunion;
        abort_if($reunion === null, 404);

        try {
            app(ReunionComunitariaService::class)->cancelar($reunion, $this->motivo, Auth::user());
        } catch (DomainException $e) {
            $this->addError('motivo', $e->getMessage());

            return;
        }

        $this->aviso = 'Reunión cancelada. Se ha liberado la agenda y avisado a los convocados.';
        unset($this->reunion);
    }

    /**
     * Si la reunión ya ha empezado (para ofrecer el cierre).
     *
     * @return bool
     */
    public function empezada(): bool
    {
        $evento = $this->reunion?->evento;

        return $evento !== null && Carbon::parse($evento->fecha->toDateString().' '.$evento->hora_inicio)->isPast();
    }

    /**
     * Pinta la reunión.
     *
     * @return View
     */
    public function render(): View
    {
        $centro = $this->vinculo->centro;

        return view('comunitaria::livewire.reunion-page', [
            'tipos' => $this->tiposDinamizadores(),
            'convocables' => $this->editando ? $this->convocables($centro) : collect(),
            'salas' => $this->editando ? $this->salasDe($centro) : collect(),
        ])->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }
}
