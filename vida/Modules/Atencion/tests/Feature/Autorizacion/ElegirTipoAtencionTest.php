<?php

namespace Modules\Atencion\Tests\Feature\Autorizacion;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Atencion\Http\Livewire\AtencionesPersona;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-06 — El selector «Tipo de atención» se muestra u oculta con
 * `RegistroAtencionPolicy::elegirTipo`, igual que antes: oculto a quien tenga `consulta_basica`,
 * aunque tenga además `intervencion` (D-4 pregunta si cambia).
 *
 * @see docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md
 */
class ElegirTipoAtencionTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    /**
     * Escenario del circuito: Ana en el CSS Norte.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** TF-AUT-06 — `intervencion` lo ve; `consulta_basica`, sola o con `intervencion`, no. [positivo + negativo] */
    #[Test]
    public function tf_aut_06_selector_de_tipo_de_atencion(): void
    {
        $ventanilla = $this->profesionalCon('ventanilla.norte', 'consulta_basica', $this->cssNorte, 'Auxiliar administrativo/a');
        $doble = $this->profesionalCon('doble.norte', 'intervencion', $this->cssNorte, 'Trabajador/a social');
        $doble->assignRole('consulta_basica');

        foreach ([[$this->tsNorte, true], [$ventanilla, false], [$doble, false]] as [$usuario, $ve]) {
            $componente = Livewire::actingAs($usuario)
                ->test(AtencionesPersona::class, ['ciudadanoId' => $this->ana->id])
                ->call('abrirModalAtencion')
                ->assertSet('modalAtencionAbierto', true)
                ->assertSet('puedeElegirTipo', $ve);

            $ve ? $componente->assertSee('Tipo de atención') : $componente->assertDontSee('Tipo de atención');
        }
    }
}
