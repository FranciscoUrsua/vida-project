<?php

namespace Modules\Intervencion\Http\Livewire\Plan;

use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Centro\Models\Prescripcion;
use Modules\Intervencion\Http\Livewire\Concerns\SeccionDePlan;
use Modules\Intervencion\Models\PlanDeIntervencion;

/**
 * Recursos prescritos desde este plan (`prescripciones.plan_intervencion_id`), con su estado y sin
 * acciones de escritura: prescribir y cancelar siguen en la Historia Social. A diferencia de
 * `PrescripcionesHistoria`, que trae lo que está en curso de la persona sea cual sea su plan,
 * aquí van solo las de este plan e incluye las finalizadas y canceladas.
 *
 * @property-read Collection<int, Prescripcion> $prescripciones
 */
class PrescripcionesPlan extends Component
{
    use SeccionDePlan;

    /**
     * Toma el plan autorizado por la página (o lo autoriza aquí, 403 sin acceso).
     *
     * @param PlanDeIntervencion|null $plan Plan autorizado por la página en esta petición.
     * @param bool|null $editable Si la página ya calculó que el usuario puede editarlo.
     */
    public function mount(?PlanDeIntervencion $plan = null, ?bool $editable = null): void
    {
        $this->iniciarSeccion($plan, $editable);
    }

    /**
     * @return Collection<int, Prescripcion>
     * @return Collection<int, Prescripcion>
     */
    #[Computed]
    public function prescripciones(): Collection
    {
        return Prescripcion::query()
            ->where('plan_intervencion_id', $this->plan->id)
            ->with(['prestacion', 'sesionActividad.actividad', 'coleccionPlazas'])
            ->orderByDesc('fecha_prescripcion')
            ->orderByDesc('id')
            ->get();
    }

    /** Actualiza el bloque cuando el modal de prescripción crea un recurso desde este plan. */
    #[On('prescripcion-creada')]
    public function refrescar(): void
    {
        unset($this->prescripciones);
    }

    public function render(): View
    {
        return view('intervencion::livewire.plan.prescripciones');
    }
}
