<?php

namespace Modules\Intervencion\Tests\Feature\Livewire;

use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Escalas\Database\Seeders\EscalaSeeder;
use Modules\Escalas\Models\TipoEscala;
use Modules\Escalas\Tests\Concerns\EscalaSeccionesSetup;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Http\Livewire\Herramientas\HerramientaEntrevista;
use Modules\Intervencion\Http\Livewire\Plan\InstrumentosPlan;
use Modules\Intervencion\Http\Livewire\PlanPage;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanFichaDiagnostico;
use Modules\Intervencion\Models\SeguimientoPlan;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Models\TipoPlanEscalaRecomendada;
use Modules\Intervencion\Models\TipoPlanFichaRecomendada;
use Modules\Intervencion\Services\Actuaciones\ContextoActuacion;
use Modules\Intervencion\Services\Actuaciones\PaseEscalaService;
use Modules\Intervencion\Services\Planes\InstrumentosPlanService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Instrumentos recomendados en el plan y en el seguimiento (paso 5.3 a 5.5, TF-PFE-27 a 31).
 */
class InstrumentosPlanTest extends TestCase
{
    use CircuitoTestSetup;
    use EscalaSeccionesSetup;
    use RefreshDatabase;

    private TipoPlan $tipoPlanMayores;

    private TipoPlan $tipoPlanJovenes;

    private TipoFicha $fichaAutonomia;

    private TipoEscala $escalaSecciones;

    private HistoriaSocial $historiaRosa;

    private PlanDeIntervencion $planRosa;

    private User $auxNorte;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 10:00');
        $this->montarCircuito();
        $this->seed(EscalaSeeder::class);

        $this->tipoPlanMayores = TipoPlan::factory()->asp()->create(['nombre' => 'Plan de apoyo a la autonomía']);
        $this->tipoPlanJovenes = TipoPlan::factory()->asp()->create(['nombre' => 'Plan de jóvenes']);
        $this->tipoCss->tiposPlan()->attach([$this->tipoPlanMayores->id, $this->tipoPlanJovenes->id]);

        $this->fichaAutonomia = TipoFicha::factory()->create(['nombre' => 'Valoración de autonomía']);
        $this->escalaSecciones = $this->crearEscalaSecciones();
        TipoPlanFichaRecomendada::create(['tipo_plan_id' => $this->tipoPlanMayores->id, 'tipo_ficha_id' => $this->fichaAutonomia->id, 'orden' => 0]);
        TipoPlanEscalaRecomendada::create(['tipo_plan_id' => $this->tipoPlanMayores->id, 'tipo_escala_id' => $this->escalaSecciones->id, 'orden' => 0]);
        TipoPlanEscalaRecomendada::create(['tipo_plan_id' => $this->tipoPlanMayores->id, 'tipo_escala_id' => TipoEscala::where('codigo', 'barthel')->value('id'), 'orden' => 1]);

        [, $this->historiaRosa] = $this->personaEnCentro($this->cssNorte, referencia: $this->tsNorte);
        $this->planRosa = $this->planActivo($this->historiaRosa, $this->tipoPlanMayores, $this->cssNorte, $this->tsNorte);
        $this->auxNorte = $this->profesionalCon('aux.norte', 'consulta_basica', $this->cssNorte, 'Auxiliar administrativo/a');
    }

    /** TF-PFE-27 — Valoraciones: «Registrar» sin ficha; con ella, su fecha e «Incluir en el diagnóstico». */
    #[Test]
    public function tf_pfe_27_bloque_de_valoraciones(): void
    {
        $this->actingAs($this->tsNorte);
        Livewire::test(PlanPage::class, ['plan' => $this->planRosa])->assertSee('Instrumentos recomendados para este plan');

        $registrar = route('intervencion.valoracion.nueva', ['historia' => $this->historiaRosa->id, 'tipo_ficha' => $this->fichaAutonomia->id]);
        $this->bloque()
            ->assertSee('Valoración de autonomía')
            ->assertSee('Sin registrar')
            ->assertSeeHtml('href="'.e($registrar).'"')
            ->assertDontSee('Incluir en el diagnóstico');

        Carbon::setTestNow('2026-12-10 09:00');
        $ficha = Ficha::factory()->create([
            'historia_id' => $this->historiaRosa->id,
            'tipo_ficha_id' => $this->fichaAutonomia->id,
            'schema_snapshot' => $this->fichaAutonomia->schema,
        ]);
        Carbon::setTestNow('2026-12-15 10:00');

        // El plan está firmado (activo): incluir, como desde el historial, no pide motivo
        $this->assertSame(EstadoPlan::Activo, $this->planRosa->estado);
        $this->bloque()
            ->assertSee('Última: 10/12/2026')
            ->assertSee('Incluir en el diagnóstico')
            ->call('incluirEnDiagnostico', $ficha->id)
            ->assertDispatched('plan-actualizado')
            ->assertDontSee('Incluir en el diagnóstico')
            ->assertSee('En el diagnóstico');

        $this->assertTrue(PlanFichaDiagnostico::where('plan_id', $this->planRosa->id)->where('ficha_id', $ficha->id)->exists());
    }

    /** TF-PFE-28 — Escalas: último y penúltimo pase con su valoración primero; en el seguimiento, la fecha del último. */
    #[Test]
    public function tf_pfe_28_bloque_de_escalas_y_seguimiento(): void
    {
        $contexto = ContextoActuacion::desdeHistoria($this->historiaRosa, $this->tsNorte, $this->planRosa->id);
        foreach (['2026-10-01' => 'VAL-UNO valoración del primer pase', '2026-11-01' => 'VAL-DOS valoración del segundo pase', '2026-12-01' => 'VAL-TRES valoración del tercer pase'] as $fecha => $valoracion) {
            Carbon::setTestNow($fecha.' 10:00');
            app(PaseEscalaService::class)->registrar($contexto, $this->escalaSecciones, $this->respuestasQueSuman(['s1' => 11]), $valoracion);
        }
        Carbon::setTestNow('2026-12-15 10:00');
        $this->actingAs($this->tsNorte);

        $html = $this->bloque()
            ->assertSee('Escala por secciones (test)')
            ->assertSee('VAL-TRES')
            ->assertSee('VAL-DOS')
            ->assertDontSee('VAL-UNO')
            ->assertSee('Último pase · 01/12/2026')
            ->assertSee('s1 · 11/20 · 55 %')
            ->assertSee('Sin pases completados.')
            ->assertSeeHtml('href="'.e(route('intervencion.escala.nueva', ['historia' => $this->historiaRosa->id, 'tipo_escala' => $this->escalaSecciones->id])).'"')
            ->html();
        $this->assertLessThan(mb_strpos($html, 's1 · 11/20'), mb_strpos($html, 'VAL-TRES'), 'La valoración va antes que las puntuaciones.');

        Livewire::test(HerramientaEntrevista::class, ['historiaId' => $this->historiaRosa->id])
            ->set('formEntrevista.programar_seguimiento', true)
            ->assertSee('Escalas recomendadas para este plan')
            ->assertSee('Escala por secciones (test)')
            ->assertSee('Último pase: 01/12/2026')
            ->assertSee('Índice de Barthel');
    }

    /** TF-PFE-29 — Sin instrumentos no hay bloque; un tipo de ficha desactivado deja de ofrecerse y sigue configurado. */
    #[Test]
    public function tf_pfe_29_sin_instrumentos(): void
    {
        [, $historia] = $this->personaEnCentro($this->cssNorte, referencia: $this->tsNorte);
        $planJovenes = $this->planActivo($historia, $this->tipoPlanJovenes, $this->cssNorte, $this->tsNorte);
        $this->actingAs($this->tsNorte);

        Livewire::test(PlanPage::class, ['plan' => $planJovenes])->assertDontSee('Instrumentos recomendados para este plan');

        $this->fichaAutonomia->update(['activo' => false]);
        $this->bloque()->assertDontSee('Valoración de autonomía')->assertSee('Escala por secciones (test)');
        $this->assertSame([$this->fichaAutonomia->id], $this->tipoPlanMayores->fresh()->fichasRecomendadas->pluck('id')->all());
    }

    /** TF-PFE-30 — No obliga [negativo]: sin fichas ni pases, el plan se crea, se firma y recibe seguimientos. */
    #[Test]
    public function tf_pfe_30_no_obliga(): void
    {
        [, $historia] = $this->personaEnCentro($this->cssNorte, referencia: $this->tsNorte);
        $this->actingAs($this->tsNorte);

        Livewire::test(PlanPage::class, ['historia' => $historia->id])
            ->set('tipoPlanId', $this->tipoPlanMayores->id)
            ->assertHasNoErrors();
        $plan = PlanDeIntervencion::withoutGlobalScopes()->where('historia_id', $historia->id)->where('tipo_plan_id', $this->tipoPlanMayores->id)->sole();

        Livewire::test(PlanPage::class, ['plan' => $plan])
            ->call('marcarFirmaProfesional', true)
            ->call('marcarFirmaCiudadano', true)
            ->call('activarPlan')
            ->assertSet('mensajeExito', 'Plan activado correctamente.');
        $this->assertSame(EstadoPlan::Activo, $plan->fresh()->estado);

        Livewire::test(HerramientaEntrevista::class, ['historiaId' => $historia->id])
            ->set('formEntrevista.programar_seguimiento', true)
            ->set('formEntrevista.fecha_siguiente_seguimiento', '2027-01-15')
            ->call('guardarEntrevista')
            ->assertHasNoErrors();
        $this->assertTrue(SeguimientoPlan::where('plan_id', $plan->id)->exists());
    }

    /** TF-PFE-31 — Permisos [negativo]: sin acceso a la Historia Social, ni bloque ni datos; sin poder editar, no se incluye. */
    #[Test]
    public function tf_pfe_31_permisos(): void
    {
        try {
            app(InstrumentosPlanService::class)->valoraciones($this->planRosa, $this->auxNorte);
            $this->fail('consulta_basica obtuvo las valoraciones del plan.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
        try {
            app(InstrumentosPlanService::class)->escalas($this->planRosa, $this->auxNorte);
            $this->fail('consulta_basica obtuvo las escalas del plan.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        $this->actingAs($this->auxNorte);
        Livewire::test(InstrumentosPlan::class, ['planId' => $this->planRosa->id])->assertForbidden();

        // Quien ve el plan pero no lo edita no incluye fichas aunque invoque la acción
        $ficha = Ficha::factory()->create(['historia_id' => $this->historiaRosa->id, 'tipo_ficha_id' => $this->fichaAutonomia->id, 'schema_snapshot' => $this->fichaAutonomia->schema]);
        $this->actingAs($this->tsNorte2);
        $this->assertTrue($this->tsNorte2->can('view', $this->planRosa), 'Otra profesional del centro ve el plan.');
        $this->assertFalse($this->tsNorte2->can('update', $this->planRosa), 'Otra profesional del centro no edita el plan.');
        $this->bloque()->assertDontSee('Incluir en el diagnóstico')->assertDontSee('Registrar');
        try {
            $this->bloque()->call('incluirEnDiagnostico', $ficha->id);
        } catch (\Throwable) {
            // Rechazada, con 403 o excepción de dominio
        }
        $this->assertFalse(PlanFichaDiagnostico::where('plan_id', $this->planRosa->id)->exists());
    }

    /**
     * @return Testable<InstrumentosPlan>
     */
    private function bloque(): Testable
    {
        return Livewire::test(InstrumentosPlan::class, ['planId' => $this->planRosa->id, 'estadoPlan' => $this->planRosa->estado->value]);
    }
}
