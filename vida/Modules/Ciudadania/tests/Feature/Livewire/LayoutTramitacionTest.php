<?php

namespace Modules\Ciudadania\Tests\Feature\Livewire;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ciudadania\Tests\Concerns\ConsultaBasicaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ficha, buscador y alta con el layout del usuario (TF-LHF-40; paso 5.3 de la fase 5 de low
 * hanging fruit): `User::layoutOperativo()` en lugar de fijar `layouts.operativo`. Rótulo del
 * layout operativo por usuario (TF-LHF-41, petición del desarrollador del 1 dic, DS-2026-12-01-20):
 * «Consulta» para quien no tiene superficie de trabajo propia ni supervisión.
 */
class LayoutTramitacionTest extends TestCase
{
    use ConsultaBasicaTestSetup;
    use RefreshDatabase;

    /**
     * Escenario de la fase 4.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsultaBasica();
    }

    /** TF-LHF-40 — Un usuario `tramitacion` abre ficha, buscador y alta con su layout; los demás roles, sin cambios. */
    #[Test]
    public function tf_lhf_40_layout_de_tramitacion(): void
    {
        $tramitacion = config('app.name').' — Tramitación';
        $intervencion = config('app.name').' — Intervención';
        $paginas = [
            'Ficha del ciudadano' => route('ciudadania.ciudadano.ficha', $this->pedro),
            'Buscar ciudadano/a' => route('ciudadania.buscar'),
            'Alta de ciudadano/a' => route('ciudadania.alta'),
        ];

        foreach ($paginas as $seccion => $url) {
            $this->actingAs($this->adminNorte)->get($url)
                ->assertOk()
                ->assertSee($tramitacion, false)
                ->assertDontSee($intervencion, false)
                // La barra superior nombra la pantalla también en el layout de tramitación
                ->assertSee($seccion, false);

            // [negativo] consulta_basica sigue con el layout operativo, rotulado «Consulta» (TF-LHF-41)
            $this->actingAs($this->ventanillaNorte)->get($url)
                ->assertOk()
                ->assertSee(config('app.name').' — Consulta', false)
                ->assertDontSee($intervencion, false)
                ->assertDontSee($tramitacion, false);
        }
    }

    /** TF-LHF-41 — El layout operativo dice «Consulta» a `consulta_basica` e «Intervención» a quien lleva casos, también en pantallas de layout fijo. */
    #[Test]
    public function tf_lhf_41_rotulo_consulta(): void
    {
        $this->assertSame('Consulta', $this->ventanillaNorte->areaOperativa());
        $this->assertSame('Intervención', $this->tsNorte->areaOperativa());

        // El buscador fija `layouts.operativo` o usa el del usuario: el rótulo sale del usuario
        $this->actingAs($this->ventanillaNorte)->get(route('ciudadania.buscar'))
            ->assertOk()
            ->assertSee('<span>Consulta</span>', false)
            ->assertDontSee('<span>Intervención</span>', false);

        // [negativo] la trabajadora social conserva «Intervención»
        $this->actingAs($this->tsNorte)->get(route('ciudadania.buscar'))
            ->assertOk()
            ->assertSee('<span>Intervención</span>', false)
            ->assertDontSee('<span>Consulta</span>', false);
    }
}
