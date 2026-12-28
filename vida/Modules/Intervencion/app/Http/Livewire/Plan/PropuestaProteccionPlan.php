<?php

namespace Modules\Intervencion\Http\Livewire\Plan;

use App\Models\Ciudadano;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Ciudadania\Services\ProteccionCiudadanoService;
use Modules\Intervencion\Http\Livewire\Concerns\SeccionDePlan;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\Planes\PersonaPropuestaAProteger;

/**
 * Propuesta de marcar la protección especial de la persona al abrir un plan de un tipo que la tiene
 * activada (DS-2026-12-27-06). Va en el borrador y no en el formulario de apertura: quien no lleva la
 * historia de la persona solo puede marcarla cuando el plan de su centro ya existe
 * (`CiudadanoPolicy::marcarProtegida`). No condiciona el plan.
 *
 * @property-read Ciudadano|null $persona
 */
class PropuestaProteccionPlan extends Component
{
    use SeccionDePlan;

    public string $motivo = '';

    public bool $descartada = false;

    public function mount(?PlanDeIntervencion $plan = null, ?bool $editable = null): void
    {
        $this->iniciarSeccion($plan, $editable);
    }

    /** La persona, solo si se le propone la protección a este usuario ahora. */
    #[Computed]
    public function persona(): ?Ciudadano
    {
        return $this->editable ? app(PersonaPropuestaAProteger::class)->de($this->plan, Auth::user()) : null;
    }

    public function proteger(): void
    {
        $this->validate(['motivo' => ['required', 'string', 'max:1000']], ['motivo.required' => 'Indica el motivo.']);

        $personaId = $this->persona->id ?? abort(403);
        app(ProteccionCiudadanoService::class)->marcarSiPropuesta($personaId, Auth::user(), $this->motivo, function (): ?Ciudadano {
            unset($this->persona);

            return $this->persona;
        }) ?? abort(403);

        $this->motivo = '';
        unset($this->persona);
        $this->avisarCambio('Protección especial marcada.');
    }

    public function descartar(): void
    {
        $this->descartada = true;
    }

    public function render(): View
    {
        return view('intervencion::livewire.plan.propuesta-proteccion');
    }
}
