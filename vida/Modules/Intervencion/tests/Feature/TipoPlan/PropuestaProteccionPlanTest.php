<?php

namespace Modules\Intervencion\Tests\Feature\TipoPlan;

use App\Services\AmbitoUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Ciudadania\Models\ProteccionCiudadano;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Http\Livewire\Plan\PropuestaProteccionPlan;
use Modules\Intervencion\Http\Livewire\PlanPage;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Propuesta de protección especial al abrir un plan (D-01, DS-2026-12-27-06). */
class PropuestaProteccionPlanTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    private const TITULO = 'Valore la protección especial';

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
        $this->planPia->update(['admite_entrada_directa' => true]);
    }

    /** La psicóloga del CIAM abre el PIA de Ana, cuya historia es de otro centro. */
    private function abrirPia(): PlanDeIntervencion
    {
        Livewire::actingAs($this->psicologaVallecas)->test(PlanPage::class, ['historia' => $this->historiaAna->id])
            ->set('tipoPlanId', $this->planPia->id)->assertHasNoErrors();
        app(AmbitoUsuario::class)->olvidar();

        return PlanDeIntervencion::withoutGlobalScopes()->where('historia_id', $this->historiaAna->id)->where('tipo_plan_id', $this->planPia->id)->sole();
    }

    /** @return array<string, mixed> */
    private function parametros(PlanDeIntervencion $plan): array
    {
        return ['planId' => $plan->id, 'estadoPlan' => $plan->estado->value];
    }

    /** TF-LFM-03 — Al abrir el plan se propone; confirmada con motivo, la persona queda protegida y la propuesta desaparece. */
    #[Test]
    public function tf_lfm_03_se_propone_y_se_marca_con_motivo(): void
    {
        $this->planPia->update(['propone_proteccion' => true]);
        $plan = $this->abrirPia();
        $this->assertFalse($this->ana->fresh()->colectivo_extra_protegido, 'Abrir el plan no marca a nadie');

        Livewire::test(PlanPage::class, ['plan' => $plan])->assertSee(self::TITULO);
        $propuesta = Livewire::test(PropuestaProteccionPlan::class, $this->parametros($plan))
            ->set('motivo', '  ')->call('proteger')->assertHasErrors('motivo');
        $this->assertFalse($this->ana->fresh()->colectivo_extra_protegido);

        $propuesta->set('motivo', 'Riesgo valorado en la acogida')->call('proteger')->assertHasNoErrors()->assertDontSee(self::TITULO);

        $this->assertTrue($this->ana->fresh()->colectivo_extra_protegido);
        $registro = ProteccionCiudadano::where('ciudadano_id', $this->ana->id)->sole();
        $this->assertSame(['Riesgo valorado en la acogida', $this->psicologaVallecas->id, $this->ciamVallecas->id], [$registro->motivo, $registro->usuario_id, $registro->centro_id]);
    }

    /** TF-LFM-04 — Continuar sin marcar no protege a nadie y el plan sigue. */
    #[Test]
    public function tf_lfm_04_continuar_sin_marcar(): void
    {
        $this->planPia->update(['propone_proteccion' => true]);
        $plan = $this->abrirPia();

        Livewire::test(PropuestaProteccionPlan::class, $this->parametros($plan))->assertSee(self::TITULO)->call('descartar')->assertDontSee(self::TITULO);

        $this->assertFalse($this->ana->fresh()->colectivo_extra_protegido);
        $this->assertSame(EstadoPlan::Borrador, $plan->fresh()->estado);
    }

    /** TF-LFM-05 — Sin la opción en el tipo, con el plan ya activo o con la persona protegida no se propone ni se puede confirmar. [negativo] */
    #[Test]
    public function tf_lfm_05_cuando_no_se_propone(): void
    {
        $this->assertSame(0, TipoPlan::where('propone_proteccion', true)->count(), 'Desactivada por defecto');
        $plan = $this->abrirPia();
        $intentar = fn () => Livewire::test(PropuestaProteccionPlan::class, $this->parametros($plan->fresh()))
            ->assertDontSee(self::TITULO)->set('motivo', 'Intento')->call('proteger')->assertForbidden();
        $intentar();

        $this->planPia->update(['propone_proteccion' => true]);
        // Sin pasar por el circuito de firmas, que aquí no se prueba
        PlanDeIntervencion::withoutGlobalScopes()->whereKey($plan->id)->toBase()->update(['estado' => EstadoPlan::Activo->value]);
        $intentar();

        PlanDeIntervencion::withoutGlobalScopes()->whereKey($plan->id)->toBase()->update(['estado' => EstadoPlan::Borrador->value]);
        $this->ana->update(['colectivo_extra_protegido' => true]);
        app(AmbitoUsuario::class)->olvidar();
        $intentar();

        $this->assertSame(0, ProteccionCiudadano::count());
    }

    /** TF-LFM-06 — Quien no puede marcar a la persona no ve la propuesta aunque vea el plan. [negativo] */
    #[Test]
    public function tf_lfm_06_sin_permiso_no_se_ofrece(): void
    {
        $this->planPia->update(['propone_proteccion' => true]);
        $plan = $this->abrirPia();

        $this->actingAs($this->tsNorte2);
        Livewire::test(PropuestaProteccionPlan::class, $this->parametros($plan))
            ->assertDontSee(self::TITULO)->set('motivo', 'Intento')->call('proteger')->assertForbidden();
        $this->assertFalse($this->ana->fresh()->colectivo_extra_protegido);
    }

    /** TF-CPE-09 — Confirmar desde dos ventanas abiertas a la vez deja un solo registro. [negativo] */
    #[Test]
    public function tf_cpe_09_segunda_confirmacion(): void
    {
        $this->planPia->update(['propone_proteccion' => true]);
        $plan = $this->abrirPia();
        $abrir = fn () => Livewire::test(PropuestaProteccionPlan::class, $this->parametros($plan))->assertSee(self::TITULO);
        [$primera, $segunda] = [$abrir(), $abrir()];

        $primera->set('motivo', 'Primera')->call('proteger')->assertHasNoErrors();
        $segunda->set('motivo', 'Segunda')->call('proteger')->assertForbidden();

        $this->assertSame('Primera', ProteccionCiudadano::sole()->motivo);
    }
}
