<?php

namespace Modules\Intervencion\Http\Livewire\Plan;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Intervencion\Http\Livewire\Concerns\SeccionDePlan;
use Modules\Intervencion\Models\PlanActuacionCiudadano;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\Planes\CompromisosPlanService;

/**
 * Sección «Compromisos de la persona» del editor del plan, con alta, edición y baja (páginas
 * grandes, fase 6). Escribe solo por `CompromisosPlanService`.
 *
 * @property-read Collection<int, PlanActuacionCiudadano> $actuacionesCiudadano
 */
class CompromisosPersonaPlan extends Component
{
    use SeccionDePlan;

    /** Modal de alta abierto. */
    public bool $modalCompromisoAbierto = false;

    /** Descripción del compromiso nuevo. */
    public string $nuevoCompromisoDescripcion = '';

    /** Modal de edición abierto. */
    public bool $modalEditarCompromisoCiudadanoAbierto = false;

    /** Compromiso en edición. */
    public ?int $editarCompromisoCiudadanoId = null;

    /** Descripción del compromiso en edición. */
    public string $editarCompromisoCiudadanoDescripcion = '';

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
     * Compromisos de la persona en el plan.
     *
     * @return Collection<int, PlanActuacionCiudadano>
     */
    #[Computed]
    public function actuacionesCiudadano(): Collection
    {
        return $this->plan->actuacionesCiudadano()->with('prestacion')->get();
    }

    /**
     * Abre el modal de alta.
     *
     * @return void
     */
    public function abrirModalCompromiso(): void
    {
        $this->nuevoCompromisoDescripcion = '';
        $this->resetErrorBag();
        $this->modalCompromisoAbierto = true;
    }

    /**
     * Añade el compromiso nuevo.
     *
     * @return void
     */
    public function guardarCompromisoCiudadano(): void
    {
        $this->validate(['nuevoCompromisoDescripcion' => 'required|string|min:3|max:500']);

        app(CompromisosPlanService::class)->crearCompromisoPersona($this->plan, Auth::user(), $this->nuevoCompromisoDescripcion);

        $this->modalCompromisoAbierto = false;
        $this->nuevoCompromisoDescripcion = '';
        unset($this->actuacionesCiudadano);
        $this->avisarCambio('Compromiso añadido.');
    }

    /**
     * Abre el modal de edición de un compromiso del plan.
     *
     * @param int $id
     *
     * @return void
     */
    public function abrirEditarCompromisoCiudadano(int $id): void
    {
        $compromiso = PlanActuacionCiudadano::where('plan_id', $this->planId)->find($id);

        if ($compromiso === null) {
            return;
        }

        $this->editarCompromisoCiudadanoId = $compromiso->id;
        $this->editarCompromisoCiudadanoDescripcion = $compromiso->descripcion;
        $this->resetErrorBag();
        $this->modalEditarCompromisoCiudadanoAbierto = true;
    }

    /**
     * Guarda la descripción del compromiso en edición.
     *
     * @return void
     */
    public function guardarEdicionCompromisoCiudadano(): void
    {
        $this->validate(['editarCompromisoCiudadanoDescripcion' => 'required|string|min:3|max:500']);

        if ($this->editarCompromisoCiudadanoId !== null) {
            app(CompromisosPlanService::class)->editarCompromisoPersona($this->plan, Auth::user(), $this->editarCompromisoCiudadanoId, $this->editarCompromisoCiudadanoDescripcion);
        }

        $this->cerrarEdicion();
        $this->avisarCambio('Compromiso actualizado.');
    }

    /**
     * Quita del plan el compromiso en edición.
     *
     * @return void
     */
    public function eliminarCompromisoCiudadano(): void
    {
        if ($this->editarCompromisoCiudadanoId === null) {
            return;
        }

        app(CompromisosPlanService::class)->eliminarCompromisoPersona($this->plan, Auth::user(), $this->editarCompromisoCiudadanoId);

        $this->cerrarEdicion();
        $this->avisarCambio('Compromiso eliminado.');
    }

    /**
     * Renderiza la sección.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.plan.compromisos-persona');
    }

    /**
     * Cierra el modal de edición y vuelve a leer los compromisos.
     *
     * @return void
     */
    private function cerrarEdicion(): void
    {
        $this->modalEditarCompromisoCiudadanoAbierto = false;
        $this->editarCompromisoCiudadanoId = null;
        $this->editarCompromisoCiudadanoDescripcion = '';
        unset($this->actuacionesCiudadano);
    }
}
