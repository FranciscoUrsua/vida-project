<?php

namespace Modules\Supervision\Tests\Feature\Livewire;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Intervencion\Enums\OrigenAsignacionReferencia;
use Modules\Intervencion\Http\Livewire\CambioReferencia;
use Modules\Intervencion\Models\AsignacionProfesional;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use Modules\Supervision\Http\Livewire\AsignacionesPage;
use Modules\Supervision\Http\Livewire\CasosProfesional;
use Modules\Supervision\Http\Livewire\EquipoPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * «Casos» con «Cambiar referencia» desde Mi equipo y desde la bandeja de asignaciones
 * (TF-LHF-27 y 28; fase 4 de low hanging fruit, decisión 0.9 bis).
 *
 * La pieza compartida lista las historias de las que el profesional es referencia en el
 * centro e incrusta `intervencion.cambio-referencia` tal cual: el cambio queda igual que
 * desde la ficha y solo lo hace la supervisión adscrita al centro (TF-CIR-37).
 */
class CasosProfesionalTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    /**
     * Escenario del circuito; los dos TS del CSS Norte pueden ser referencia.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();

        $this->tsNorte->profesional->cargo->update(['puede_ser_referencia' => true]);
        foreach ([$this->tsNorte, $this->tsNorte2] as $ts) {
            PerfilHorarioProfesional::factory()->create(['usuario_id' => $ts->id, 'centro_id' => $this->cssNorte->id, 'vigente_desde' => '2026-01-01']);
        }
    }

    /** TF-LHF-27 — La dirección adscrita cambia la referencia desde Mi equipo, igual que desde la ficha. */
    #[Test]
    public function tf_lhf_27_cambiar_referencia_desde_mi_equipo(): void
    {
        $equipo = Livewire::actingAs($this->directoraNorte)->test(EquipoPage::class)
            ->assertSee('Casos')
            ->call('verCasos', $this->tsNorte->profesional->id)
            ->assertSet('casosDeProfesionalId', $this->tsNorte->profesional->id);
        $this->assertIncrusta($equipo, 'supervision.casos-profesional');

        $casos = Livewire::actingAs($this->directoraNorte)
            ->test(CasosProfesional::class, ['usuarioId' => $this->tsNorte->id, 'centroId' => $this->cssNorte->id])
            ->assertSee($this->ana->nombre_completo);
        $this->assertIncrusta($casos, 'intervencion.cambio-referencia');

        Livewire::actingAs($this->directoraNorte)->test(CambioReferencia::class, ['historiaId' => $this->historiaAna->id])
            ->assertSee('Cambiar referencia')
            ->call('abrir')
            ->set('profesionalId', $this->tsNorte2->id)
            ->set('motivo', 'otro')
            ->set('motivoTexto', 'Reparto de carga')
            ->call('cambiar')
            ->assertHasNoErrors()
            ->assertDispatched('referencia-cambiada');

        // Mismo registro que desde la ficha (TF-CIR-36): manual, fuera del reparto, con motivo y autor
        $nueva = AsignacionProfesional::vigente()->where('historia_id', $this->historiaAna->id)->sole();
        $this->assertSame(
            [$this->tsNorte2->id, OrigenAsignacionReferencia::Manual, false, 'Otro: Reparto de carga', $this->directoraNorte->id],
            [$nueva->profesional_id, $nueva->origen, $nueva->cuenta_en_reparto, $nueva->motivo, $nueva->asignado_por_id],
        );

        // El caso deja de ser suyo y desaparece de su lista
        $casos->dispatch('referencia-cambiada')->assertDontSee($this->ana->nombre_completo);
    }

    /** TF-LHF-28 — Desde la bandeja de asignaciones; la supervisión no adscrita al centro no puede. [negativo] */
    #[Test]
    public function tf_lhf_28_cambiar_referencia_desde_la_bandeja(): void
    {
        $bandeja = Livewire::actingAs($this->directoraNorte)->test(AsignacionesPage::class, ['pestana' => 'actividad'])
            ->assertSee($this->tsNorte->nombre_completo)
            ->call('verCasos', $this->tsNorte->id)
            ->assertSet('casosDeUsuarioId', $this->tsNorte->id);
        $this->assertIncrusta($bandeja, 'supervision.casos-profesional');

        Livewire::actingAs($this->directoraNorte)
            ->test(CasosProfesional::class, ['usuarioId' => $this->tsNorte->id, 'centroId' => $this->cssNorte->id])
            ->assertSee($this->ana->nombre_completo);

        // La supervisión de otro centro no ve los casos del CSS Norte ni puede cambiar su referencia
        $ajena = Livewire::actingAs($this->directoraSur)
            ->test(CasosProfesional::class, ['usuarioId' => $this->tsNorte->id, 'centroId' => $this->cssNorte->id])
            ->assertSet('autorizado', false)
            ->assertDontSee($this->ana->nombre_completo);
        $this->assertIncrusta($ajena, 'intervencion.cambio-referencia', false);

        Livewire::actingAs($this->directoraSur)->test(CambioReferencia::class, ['historiaId' => $this->historiaAna->id])
            ->call('abrir')
            ->assertSet('abierto', false)
            ->set('profesionalId', $this->tsNorte2->id)
            ->set('motivo', 'conflicto')
            ->call('cambiar')
            ->assertHasErrors('profesionalId');

        // Tampoco un profesional sin supervisión del propio centro
        Livewire::actingAs($this->tsNorte2)
            ->test(CasosProfesional::class, ['usuarioId' => $this->tsNorte->id, 'centroId' => $this->cssNorte->id])
            ->assertDontSee($this->ana->nombre_completo);

        $this->assertSame($this->tsNorte->id, AsignacionProfesional::vigente()->where('historia_id', $this->historiaAna->id)->value('profesional_id'));
    }

    /**
     * Comprueba si la vista incrusta (o no) un componente Livewire, como assertSeeLivewire.
     *
     * @param Testable<Component> $componente
     * @param string $nombre Nombre del componente incrustado.
     * @param bool $esperado
     *
     * @return void
     */
    private function assertIncrusta(Testable $componente, string $nombre, bool $esperado = true): void
    {
        $marca = trim(htmlspecialchars((string) json_encode(['name' => $nombre])), '{}');

        $esperado
            ? $this->assertStringContainsString($marca, $componente->html(), "No se incrusta {$nombre}")
            : $this->assertStringNotContainsString($marca, $componente->html(), "Se incrusta {$nombre}");
    }
}
