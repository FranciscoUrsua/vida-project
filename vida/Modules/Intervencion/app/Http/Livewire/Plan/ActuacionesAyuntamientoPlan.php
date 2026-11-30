<?php

namespace Modules\Intervencion\Http\Livewire\Plan;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Intervencion\Http\Livewire\Concerns\SeccionDePlan;
use Modules\Intervencion\Models\PlanActuacionAyuntamiento;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\Planes\CompromisosPlanService;
use Modules\Prestaciones\Models\Prestacion;

/**
 * Sección «Compromisos del Ayuntamiento» del editor del plan: actuaciones sobre prestaciones del
 * catálogo, con alta, edición y baja (páginas grandes, fase 6). Escribe solo por
 * `CompromisosPlanService`.
 *
 * @property-read Collection<int, PlanActuacionAyuntamiento> $actuacionesAyuntamiento
 * @property-read Collection<int, Prestacion> $prestacionesCatalogo
 */
class ActuacionesAyuntamientoPlan extends Component
{
    use SeccionDePlan;

    /** Modal de alta abierto. */
    public bool $modalActuacionAytoAbierto = false;

    /** Prestación de la actuación nueva. */
    public ?int $nuevaActuacionPrestacionId = null;

    /** Concreción de la actuación nueva. */
    public string $nuevaActuacionDescripcion = '';

    /** Modal de edición abierto. */
    public bool $modalEditarActuacionAytoAbierto = false;

    /** Actuación en edición. */
    public ?int $editarActuacionAytoId = null;

    /** Prestación de la actuación en edición. */
    public ?int $editarActuacionAytoPrestacionId = null;

    /** Concreción de la actuación en edición. */
    public string $editarActuacionAytoDescripcion = '';

    /**
     * Toma el plan autorizado por la página (o lo autoriza aquí, 403 sin acceso).
     *
     * @param PlanDeIntervencion|null $plan Plan autorizado por la página en esta petición.
     * @param bool|null $editable Si la página ya calculó que el usuario puede editarlo.
     *
     * @return void
     */
    public function mount(?PlanDeIntervencion $plan = null, ?bool $editable = null): void
    {
        $this->iniciarSeccion($plan, $editable);
    }

    /**
     * Actuaciones del Ayuntamiento del plan.
     *
     * @return Collection<int, PlanActuacionAyuntamiento>
     */
    #[Computed]
    public function actuacionesAyuntamiento(): Collection
    {
        return $this->plan->actuacionesAyuntamiento()->with(['prestacion', 'responsable'])->get();
    }

    /**
     * Prestaciones activas para el selector; solo con un modal abierto.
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
     * Abre el modal de alta.
     *
     * @return void
     */
    public function abrirModalActuacionAyto(): void
    {
        $this->nuevaActuacionPrestacionId = null;
        $this->nuevaActuacionDescripcion = '';
        $this->resetErrorBag();
        $this->modalActuacionAytoAbierto = true;
    }

    /**
     * Añade la actuación nueva.
     *
     * @return void
     */
    public function guardarActuacionAyto(): void
    {
        $this->validate(['nuevaActuacionPrestacionId' => 'required|exists:prestaciones,id']);

        app(CompromisosPlanService::class)->crearActuacionAyuntamiento($this->plan, Auth::user(), (int) $this->nuevaActuacionPrestacionId, $this->nuevaActuacionDescripcion);

        $this->modalActuacionAytoAbierto = false;
        $this->nuevaActuacionPrestacionId = null;
        $this->nuevaActuacionDescripcion = '';
        unset($this->actuacionesAyuntamiento);
        $this->avisarCambio('Actuación añadida.');
    }

    /**
     * Abre el modal de edición de una actuación del plan.
     *
     * @param int $id
     *
     * @return void
     */
    public function abrirEditarActuacionAyto(int $id): void
    {
        $actuacion = PlanActuacionAyuntamiento::where('plan_id', $this->planId)->find($id);

        if ($actuacion === null) {
            return;
        }

        $this->editarActuacionAytoId = $actuacion->id;
        $this->editarActuacionAytoPrestacionId = $actuacion->prestacion_id;
        $this->editarActuacionAytoDescripcion = $actuacion->descripcion_especifica ?? '';
        $this->resetErrorBag();
        $this->modalEditarActuacionAytoAbierto = true;
    }

    /**
     * Guarda los cambios de la actuación en edición.
     *
     * @return void
     */
    public function guardarEdicionActuacionAyto(): void
    {
        $this->validate(['editarActuacionAytoPrestacionId' => 'required|exists:prestaciones,id']);

        if ($this->editarActuacionAytoId !== null) {
            app(CompromisosPlanService::class)->editarActuacionAyuntamiento($this->plan, Auth::user(), $this->editarActuacionAytoId, (int) $this->editarActuacionAytoPrestacionId, $this->editarActuacionAytoDescripcion);
        }

        $this->cerrarEdicion();
        $this->avisarCambio('Actuación actualizada.');
    }

    /**
     * Quita del plan la actuación en edición.
     *
     * @return void
     */
    public function eliminarActuacionAyto(): void
    {
        if ($this->editarActuacionAytoId === null) {
            return;
        }

        app(CompromisosPlanService::class)->eliminarActuacionAyuntamiento($this->plan, Auth::user(), $this->editarActuacionAytoId);

        $this->cerrarEdicion();
        $this->avisarCambio('Actuación eliminada.');
    }

    /**
     * Renderiza la sección.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.plan.actuaciones-ayuntamiento');
    }

    /**
     * Cierra el modal de edición y vuelve a leer las actuaciones.
     *
     * @return void
     */
    private function cerrarEdicion(): void
    {
        $this->modalEditarActuacionAytoAbierto = false;
        $this->editarActuacionAytoId = null;
        $this->editarActuacionAytoPrestacionId = null;
        $this->editarActuacionAytoDescripcion = '';
        unset($this->actuacionesAyuntamiento, $this->prestacionesCatalogo);
    }
}
