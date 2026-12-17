<?php

namespace Modules\Supervision\Tests\Feature\Livewire;

use App\Livewire\MenuOperativo;
use App\Models\AccesoProtegido;
use App\Services\ResolucionAccesoProtegido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use Modules\Mensajes\Livewire\BandejaAlertas;
use Modules\Supervision\Http\Livewire\AprobacionesPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * La supervisión llega a las solicitudes de acceso a personas protegidas (ensayo de la demo del
 * CIAM, 17 dic 2026): la alerta lleva a Aprobaciones y el menú tiene la entrada con el número de
 * pendientes. Antes, la directora reconocía la alerta y no encontraba dónde resolverla.
 */
class AprobacionesAccesoProtegidoTest extends TestCase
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

    /** TF-APR-01 — El menú de Supervisión tiene «Aprobaciones» con el número de solicitudes que el usuario resuelve. */
    #[Test]
    public function tf_apr_01_entrada_de_menu_con_contador(): void
    {
        [$protegida] = $this->personaEnCentro($this->ciamVallecas, protegida: true);

        $menu = Livewire::actingAs($this->directoraVallecas)->test(MenuOperativo::class);
        $this->assertSame(0, $this->menuDe($menu)->contador('aprobaciones'));
        $this->assertSame('', $this->contadorDeLaEntrada($menu));

        app(ResolucionAccesoProtegido::class)->solicitar($this->tsNorte, $protegida->id, 'Coordinación del caso con el CSS Norte');

        $menu = Livewire::actingAs($this->directoraVallecas)->test(MenuOperativo::class);
        $this->assertSame(1, $this->menuDe($menu)->contador('aprobaciones'));
        $this->assertSame('1', $this->contadorDeLaEntrada($menu));

        // [negativo] La supervisión de otro centro no la resuelve ni la cuenta; quien no supervisa no tiene la entrada
        $this->assertSame(0, $this->menuDe(Livewire::actingAs($this->supNorte)->test(MenuOperativo::class))->contador('aprobaciones'));
        $this->assertStringNotContainsString('data-menu="supervision.aprobaciones"', Livewire::actingAs($this->tsNorte)->test(MenuOperativo::class)->html());
    }

    /** TF-APR-02 — La alerta de la solicitud enlaza a Aprobaciones, y desde allí la directora la aprueba. */
    #[Test]
    public function tf_apr_02_de_la_alerta_a_aprobarla(): void
    {
        [$protegida] = $this->personaEnCentro($this->ciamVallecas, protegida: true);
        $acceso = app(ResolucionAccesoProtegido::class)->solicitar($this->tsNorte, $protegida->id, 'Coordinación del caso con el CSS Norte');

        Livewire::actingAs($this->directoraVallecas)->test(BandejaAlertas::class, ['tipo' => 'alerta'])
            ->assertSee('Solicitud de acceso a ciudadano protegido')
            ->assertSee('Ver origen')
            ->assertSee(route('supervision.aprobaciones'));

        Livewire::actingAs($this->directoraVallecas)->test(AprobacionesPage::class)
            ->assertSee('Coordinación del caso con el CSS Norte')
            ->call('iniciarAcceso', $acceso->id, 'aprobar')
            ->call('resolverAcceso')
            ->assertHasNoErrors();

        $this->assertSame('aprobado', AccesoProtegido::findOrFail($acceso->id)->estado);
        $this->assertSame(0, $this->menuDe(Livewire::actingAs($this->directoraVallecas)->test(MenuOperativo::class))->contador('aprobaciones'));
    }

    /**
     * Número del contador que pinta la entrada «Aprobaciones» del menú, o '' si no lleva.
     *
     * @param Testable<Component> $menu
     */
    private function contadorDeLaEntrada(Testable $menu): string
    {
        $html = $menu->html();
        $this->assertMatchesRegularExpression('/data-menu="supervision\.aprobaciones"/', $html);

        preg_match('/data-menu="supervision\.aprobaciones".*?<\/a>/s', $html, $entrada);
        preg_match('/op-nav-badge[^>]*>\s*(\d+)/', $entrada[0] ?? '', $contador);

        return $contador[1] ?? '';
    }

    /**
     * Instancia del menú probado.
     *
     * @param Testable<Component> $menu
     */
    private function menuDe(Testable $menu): MenuOperativo
    {
        $instancia = $menu->instance();
        $this->assertInstanceOf(MenuOperativo::class, $instancia);

        return $instancia;
    }
}
