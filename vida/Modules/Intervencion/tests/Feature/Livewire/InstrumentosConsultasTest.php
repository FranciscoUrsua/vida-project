<?php

namespace Modules\Intervencion\Tests\Feature\Livewire;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Escalas\Database\Seeders\EscalaSeeder;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Http\Livewire\Plan\InstrumentosPlan;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Models\TipoPlanEscalaRecomendada;
use Modules\Intervencion\Models\TipoPlanFichaRecomendada;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-PFE-39 — El bloque de instrumentos del plan no cuesta una consulta por instrumento
 * recomendado (correcciones 11-14, tarea 9.3).
 */
class InstrumentosConsultasTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-PFE-39 — Cinco instrumentos: una consulta de fichas, una de pases y el tipo del plan una vez. [negativo] */
    #[Test]
    public function tf_pfe_39_consultas_acotadas_con_cinco_instrumentos(): void
    {
        Carbon::setTestNow('2026-12-15 10:00');
        $this->montarCircuito();
        $this->seed(EscalaSeeder::class);

        $tipoPlan = TipoPlan::factory()->asp()->create(['nombre' => 'Plan con cinco instrumentos']);
        $this->tipoCss->tiposPlan()->attach($tipoPlan->id);
        [, $historia] = $this->personaEnCentro($this->cssNorte, referencia: $this->tsNorte);
        $plan = $this->planActivo($historia, $tipoPlan, $this->cssNorte, $this->tsNorte);

        foreach (['Autonomía', 'Vivienda', 'Red de apoyo'] as $orden => $nombre) {
            $tipoFicha = TipoFicha::factory()->create(['nombre' => $nombre]);
            TipoPlanFichaRecomendada::create(['tipo_plan_id' => $tipoPlan->id, 'tipo_ficha_id' => $tipoFicha->id, 'orden' => $orden]);
            Ficha::factory()->create(['historia_id' => $historia->id, 'tipo_ficha_id' => $tipoFicha->id, 'schema_snapshot' => $tipoFicha->schema]);
        }
        foreach (['barthel', 'lawton_brody'] as $orden => $codigo) {
            TipoPlanEscalaRecomendada::create(['tipo_plan_id' => $tipoPlan->id, 'tipo_escala_id' => TipoEscala::where('codigo', $codigo)->value('id'), 'orden' => $orden]);
        }

        $this->actingAs($this->tsNorte);
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test(InstrumentosPlan::class, ['planId' => $plan->id, 'estadoPlan' => $plan->estado->value])
            ->assertSee('Autonomía')->assertSee('Red de apoyo')->assertSee('Barthel');
        DB::disableQueryLog();

        $consultas = array_column(DB::getQueryLog(), 'query');
        $de = fn (string $tabla): int => count(array_filter($consultas, fn (string $q) => str_contains($q, 'from "'.$tabla.'"')));
        $this->assertSame(1, $de('fichas'), 'Una consulta de fichas por tipo recomendado.');
        $this->assertSame(1, $de('pases_escala'), 'Una consulta de pases por escala.');
        $this->assertLessThanOrEqual(1, $de('tipos_plan'), 'El tipo del plan, una vez.');
    }
}
