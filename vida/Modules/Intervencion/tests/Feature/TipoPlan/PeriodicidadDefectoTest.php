<?php

namespace Modules\Intervencion\Tests\Feature\TipoPlan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Enums\PeriodicidadSeguimiento;
use Modules\Intervencion\Http\Livewire\PlanPage;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Services\PlanDeIntervencionService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Periodicidad de seguimiento por defecto del tipo de plan (TF-PFE-03, RN-PFE-05).
 */
class PeriodicidadDefectoTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** TF-PFE-03 — Servicio: el plan nuevo toma la periodicidad del tipo; uno existente no cambia. */
    #[Test]
    public function tf_pfe_03_el_servicio_propone_la_periodicidad_del_tipo(): void
    {
        $this->planPsicologico->update(['periodicidad_defecto' => 'semestral']);
        $this->actingAs($this->psicologoNorte);

        $plan = app(PlanDeIntervencionService::class)->crear([
            'historia_id' => $this->historiaAna->id,
            'tipo_plan_id' => $this->planPsicologico->id,
            'estado' => EstadoPlan::Borrador,
            'fecha_inicio' => today()->toDateString(),
            'version' => 1,
        ]);
        $this->assertSame('semestral', $plan->fresh()->periodicidad_seguimiento);

        // Los planes existentes conservan la suya al cambiar el tipo
        $this->planPsicologico->update(['periodicidad_defecto' => 'anual']);
        $this->planPiso->update(['periodicidad_defecto' => 'mensual']);
        $this->assertSame('semestral', PlanDeIntervencion::withoutGlobalScopes()->findOrFail($plan->id)->periodicidad_seguimiento);
        $this->assertSame('trimestral', $this->pisoAna->fresh()->periodicidad_seguimiento);
    }

    /** TF-PFE-03 — Pantalla: el plan nace con la periodicidad del tipo y el profesional la cambia. [negativo] */
    #[Test]
    public function tf_pfe_03_la_pantalla_usa_la_periodicidad_del_tipo_y_se_puede_cambiar(): void
    {
        $this->planPsicologico->update(['periodicidad_defecto' => 'semestral']);
        $this->actingAs($this->psicologoNorte);

        Livewire::test(PlanPage::class, ['historia' => $this->historiaAna->id])
            ->set('tipoPlanId', $this->planPsicologico->id)
            ->assertHasNoErrors();

        $plan = PlanDeIntervencion::withoutGlobalScopes()->where('historia_id', $this->historiaAna->id)
            ->where('tipo_plan_id', $this->planPsicologico->id)->sole();
        $this->assertSame('semestral', $plan->periodicidad_seguimiento, 'Sin la periodicidad del tipo saldría «trimestral»');

        Livewire::test(PlanPage::class, ['plan' => $plan])
            ->assertSet('periodicidadSeguimiento', 'semestral')
            ->set('periodicidadSeguimiento', 'mensual')
            ->call('guardarSeguimiento');

        $this->assertSame('mensual', $plan->fresh()->periodicidad_seguimiento);
    }

    /** TF-PFE-03 — Un tipo creado sin configurar propone «trimestral», como hasta ahora. */
    #[Test]
    public function tf_pfe_03_sin_configurar_es_trimestral(): void
    {
        $tipo = TipoPlan::create(['slug' => 'plan-jovenes', 'nombre' => 'Plan de jóvenes', 'ambito' => 'asp']);
        $this->assertSame(PeriodicidadSeguimiento::Trimestral, $tipo->fresh()->periodicidad_defecto);
    }
}
