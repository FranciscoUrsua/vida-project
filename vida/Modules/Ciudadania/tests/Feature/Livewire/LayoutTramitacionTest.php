<?php

namespace Modules\Ciudadania\Tests\Feature\Livewire;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ciudadania\Tests\Concerns\ConsultaBasicaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ficha, buscador y alta con el layout del usuario (TF-LHF-40; paso 5.3 de la fase 5 de low
 * hanging fruit): `User::layoutOperativo()` en lugar de fijar `layouts.operativo`.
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

            // [negativo] consulta_basica sigue con el layout operativo de siempre
            $this->actingAs($this->ventanillaNorte)->get($url)
                ->assertOk()
                ->assertSee($intervencion, false)
                ->assertDontSee($tramitacion, false);
        }
    }
}
