<?php

namespace Modules\Supervision\Tests\Feature\Livewire;

use App\Livewire\MenuOperativo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Intervencion\Services\DerivacionService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Contador de derivaciones pendientes en el menú de Supervisión (TF-LHF-31; fase 4 de low
 * hanging fruit), con el mismo mecanismo que el de asignaciones.
 */
class ContadorDerivacionesTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    /**
     * Escenario del circuito.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** TF-LHF-31 — Con dos derivaciones pendientes en su centro, el menú muestra 2; con ninguna, no hay contador. */
    #[Test]
    public function tf_lhf_31_contador_de_derivaciones(): void
    {
        // Sin derivaciones: la entrada está, sin contador
        $menu = Livewire::actingAs($this->directoraVallecas)->test(MenuOperativo::class);
        $this->assertSame(0, $this->menuDe($menu)->contador('derivaciones'));
        $this->assertSame('', $this->contadorDeLaEntrada($menu));

        $servicio = app(DerivacionService::class);
        $servicio->derivar($this->pisoAna, $this->derivPia, $this->ciamVallecas, 'Atención integral', null, $this->tsNorte);
        $servicio->derivar($this->pisoMarta, $this->derivPia, $this->ciamVallecas, 'Protocolo VG', null, $this->tsNorte);
        // La de otro centro no cuenta
        $servicio->derivar($this->pisoAna, $this->derivPia, $this->ciamUsera, 'Alternativa', null, $this->tsNorte);

        $menu = Livewire::actingAs($this->directoraVallecas)->test(MenuOperativo::class);
        $this->assertSame(2, $this->menuDe($menu)->contador('derivaciones'));
        $this->assertSame('2', $this->contadorDeLaEntrada($menu));

        // Quien no supervisa el CIAM Vallecas no lo cuenta
        $this->assertSame(0, $this->menuDe(Livewire::actingAs($this->supNorte)->test(MenuOperativo::class))->contador('derivaciones'));
    }

    /**
     * Número del contador que pinta la entrada «Derivaciones» del menú, o '' si no lleva.
     *
     * @param Testable<Component> $menu
     *
     * @return string
     */
    private function contadorDeLaEntrada(Testable $menu): string
    {
        $html = $menu->html();
        $this->assertMatchesRegularExpression('/data-menu="supervision\.derivaciones"/', $html);

        preg_match('/data-menu="supervision\.derivaciones".*?<\/a>/s', $html, $entrada);
        preg_match('/op-nav-badge[^>]*>\s*(\d+)/', $entrada[0] ?? '', $contador);

        return $contador[1] ?? '';
    }

    /**
     * Instancia del menú probado.
     *
     * @param Testable<Component> $menu
     *
     * @return MenuOperativo
     */
    private function menuDe(Testable $menu): MenuOperativo
    {
        $instancia = $menu->instance();
        $this->assertInstanceOf(MenuOperativo::class, $instancia);

        return $instancia;
    }
}
