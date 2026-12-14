<?php

namespace Modules\Intervencion\Http\Livewire\Plan;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Intervencion\Http\Livewire\Concerns\SeccionDePlan;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\Planes\DiagnosticoPlanService;
use Modules\Intervencion\Services\Planes\InstrumentosPlanService;

/**
 * Bloque «Instrumentos recomendados para este plan», junto al diagnóstico (paso 5): las fichas
 * de valoración y escalas que recomienda el tipo del plan, con lo que ya hay en la Historia
 * Social. Recomiendan, no obligan (D3). Sin instrumentos configurados no se pinta.
 *
 * Lee con `InstrumentosPlanService` (policy de la Historia Social, RN-PFE-07) e incluye fichas
 * en el diagnóstico con `DiagnosticoPlanService`, que exige poder editar el plan.
 *
 * @property-read array{valoraciones: array<int, array<string, mixed>>, escalas: array<int, array<string, mixed>>} $instrumentos
 * @property-read array<int, array<string, mixed>> $valoraciones
 * @property-read array<int, array<string, mixed>> $escalas
 */
class InstrumentosPlan extends Component
{
    use SeccionDePlan;

    /**
     * @param PlanDeIntervencion|null $plan Plan autorizado por la página en esta petición.
     * @param bool|null $editable Si la página ya calculó que el usuario puede editarlo.
     */
    public function mount(?PlanDeIntervencion $plan = null, ?bool $editable = null): void
    {
        $this->iniciarSeccion($plan, $editable);
    }

    /**
     * Valoraciones y escalas con una sola autorización y una consulta por clase de instrumento.
     *
     * @return array{valoraciones: array<int, array<string, mixed>>, escalas: array<int, array<string, mixed>>}
     */
    #[Computed]
    public function instrumentos(): array
    {
        return app(InstrumentosPlanService::class)->instrumentos($this->plan, Auth::user());
    }

    /** @return array<int, array<string, mixed>> */
    #[Computed]
    public function valoraciones(): array
    {
        return $this->instrumentos['valoraciones'];
    }

    /** @return array<int, array<string, mixed>> */
    #[Computed]
    public function escalas(): array
    {
        return $this->instrumentos['escalas'];
    }

    /** Si se ofrecen las acciones de registrar, aplicar e incluir. */
    #[Computed]
    public function puedeActuar(): bool
    {
        return $this->editable && ! $this->cerrado();
    }

    /** «Incluir en el diagnóstico» la última ficha de un tipo recomendado. */
    public function incluirEnDiagnostico(int $fichaId): void
    {
        app(DiagnosticoPlanService::class)->incluirFicha($this->plan, Auth::user(), $fichaId);

        unset($this->instrumentos, $this->valoraciones);
        $this->avisarCambio('Ficha incluida en el diagnóstico.');
    }

    public function render(): View
    {
        return view('intervencion::livewire.plan.instrumentos');
    }
}
