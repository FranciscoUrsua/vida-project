<?php

namespace Modules\Intervencion\Http\Livewire\Plan;

use App\Models\Ciudadano;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Ciudadania\Services\ProteccionCiudadanoService;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Http\Livewire\Concerns\SeccionDePlan;
use Modules\Intervencion\Models\PlanDeIntervencion;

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
        if (! $this->editable || $this->plan->estado !== EstadoPlan::Borrador || ! $this->plan->tipoPlan?->propone_proteccion) {
            return null;
        }

        $persona = Ciudadano::sinAmbito()->find($this->plan->historia()->withoutGlobalScopes()->value('ciudadano_id'));

        return $persona !== null && Gate::allows('marcarProtegida', $persona) ? $persona : null;
    }

    public function proteger(): void
    {
        $this->validate(['motivo' => ['required', 'string', 'max:1000']], ['motivo.required' => 'Indica el motivo.']);

        DB::transaction(function (): void {
            // Dos confirmaciones a la vez dejan un solo registro
            Ciudadano::sinAmbito()->whereKey($this->persona?->id)->lockForUpdate()->first();
            unset($this->persona);

            $persona = $this->persona ?? abort(403);
            app(ProteccionCiudadanoService::class)->marcar($persona, Auth::user(), $this->motivo);
        });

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
