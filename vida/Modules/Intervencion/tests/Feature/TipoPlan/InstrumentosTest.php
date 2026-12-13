<?php

namespace Modules\Intervencion\Tests\Feature\TipoPlan;

use App\Filament\Resources\TipoPlanResource\Pages\EditTipoPlan;
use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Escalas\Database\Seeders\EscalaSeeder;
use Modules\Escalas\Models\TipoEscala;
use Modules\Escalas\Tests\Concerns\EscalaSeccionesSetup;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Models\TipoPlanEscalaRecomendada;
use Modules\Intervencion\Models\TipoPlanFichaRecomendada;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Instrumentos de valoración del tipo de plan en Filament (paso 5.1 y 5.2, TF-PFE-26).
 */
class InstrumentosTest extends TestCase
{
    use CircuitoTestSetup;
    use EscalaSeccionesSetup;
    use RefreshDatabase;

    private TipoPlan $tipoPlanMayores;

    private TipoFicha $fichaAutonomia;

    private TipoEscala $escalaSecciones;

    private TipoEscala $barthel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
        $this->seed(EscalaSeeder::class);

        $this->tipoPlanMayores = TipoPlan::factory()->asp()->create(['nombre' => 'Plan de mayores']);
        $this->fichaAutonomia = TipoFicha::factory()->create(['nombre' => 'Valoración de autonomía']);
        $this->escalaSecciones = $this->crearEscalaSecciones();
        $this->barthel = TipoEscala::where('codigo', 'barthel')->firstOrFail();
    }

    /** TF-PFE-26 — `$admin` asigna la ficha y, en orden, `$escalaSecciones` y `$barthel`; el orden se respeta. */
    #[Test]
    public function tf_pfe_26_configuracion_en_orden(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditTipoPlan::class, ['record' => $this->tipoPlanMayores->getRouteKey()])
            ->set('data.recomendacionesFicha', ['f1' => ['tipo_ficha_id' => $this->fichaAutonomia->id]])
            ->set('data.recomendacionesEscala', [
                'e1' => ['tipo_escala_id' => $this->escalaSecciones->id],
                'e2' => ['tipo_escala_id' => $this->barthel->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $tipo = $this->tipoPlanMayores->fresh();
        $this->assertSame([$this->fichaAutonomia->id], $tipo->fichasRecomendadas->pluck('id')->all());
        $this->assertSame([$this->escalaSecciones->id, $this->barthel->id], $tipo->escalasRecomendadas->pluck('id')->all());

        // Reordenadas, se respeta el nuevo orden
        Livewire::test(EditTipoPlan::class, ['record' => $this->tipoPlanMayores->getRouteKey()])
            ->set('data.recomendacionesEscala', [
                'e2' => ['tipo_escala_id' => $this->barthel->id],
                'e1' => ['tipo_escala_id' => $this->escalaSecciones->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame([$this->barthel->id, $this->escalaSecciones->id], $this->tipoPlanMayores->fresh()->escalasRecomendadas->pluck('id')->all());

        // Auditadas como el resto de la configuración
        $this->assertTrue(Audit::where('auditable_type', TipoPlanEscalaRecomendada::class)->exists());
    }

    /** TF-PFE-26 — Un tipo de ficha de uso persona o una escala inactiva → rechazado [negativo]. */
    #[Test]
    public function tf_pfe_26_solo_fichas_de_valoracion_y_escalas_activas(): void
    {
        $this->actingAs($this->admin);
        $fichaPersona = TipoFicha::factory()->create(['nombre' => 'Datos de la persona', 'uso' => 'persona']);
        $escalaInactiva = TipoEscala::factory()->create(['nombre' => 'Escala retirada', 'activa' => false]);

        Livewire::test(EditTipoPlan::class, ['record' => $this->tipoPlanMayores->getRouteKey()])
            ->set('data.recomendacionesFicha', ['f1' => ['tipo_ficha_id' => $fichaPersona->id]])
            ->call('save')
            ->assertHasFormErrors(['recomendacionesFicha.f1.tipo_ficha_id']);

        Livewire::test(EditTipoPlan::class, ['record' => $this->tipoPlanMayores->getRouteKey()])
            ->set('data.recomendacionesEscala', ['e1' => ['tipo_escala_id' => $escalaInactiva->id]])
            ->call('save')
            ->assertHasFormErrors(['recomendacionesEscala.e1.tipo_escala_id']);

        $this->assertSame(0, TipoPlanFichaRecomendada::count() + TipoPlanEscalaRecomendada::count());

        // También fuera de Filament
        foreach ([
            fn () => TipoPlanFichaRecomendada::create(['tipo_plan_id' => $this->tipoPlanMayores->id, 'tipo_ficha_id' => $fichaPersona->id]),
            fn () => TipoPlanEscalaRecomendada::create(['tipo_plan_id' => $this->tipoPlanMayores->id, 'tipo_escala_id' => $escalaInactiva->id]),
        ] as $crear) {
            try {
                $crear();
                $this->fail('Se guardó una recomendación no válida.');
            } catch (\DomainException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
