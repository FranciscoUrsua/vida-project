<?php

namespace Modules\Prestaciones\Tests\Feature\Solicitudes;

use App\Models\AccesoProtegido;
use App\Models\Ciudadano;
use App\Services\PresentacionPersona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Prestaciones\Http\Livewire\SolicitudPrestacionPage;
use Modules\Prestaciones\Models\SolicitudPrestacion;
use Modules\Prestaciones\Tests\Concerns\SolicitudesTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-19 — La solicitud de prestación no enseña el nombre de una conviviente protegida que el
 * usuario no ve, ni la ofrece como persona afectada (calidad del 9 y 10 dic, tarea 1.4).
 */
class ConvivientesProtegidosSolicitudTest extends TestCase
{
    use RefreshDatabase;
    use SolicitudesTestSetup;

    private Ciudadano $luis;

    private Ciudadano $protegida;

    private Ciudadano $protegidaAfectada;

    private SolicitudPrestacion $solicitud;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarSolicitudes();

        // Convivientes de Ana: Luis (visible) y dos protegidas con la historia en CSS Sur, que `$tsNorte` no ve
        [$this->luis] = $this->personaEnCentro($this->cssNorte);
        [$this->protegida] = $this->personaEnCentro($this->cssSur, protegida: true);
        [$this->protegidaAfectada] = $this->personaEnCentro($this->cssSur, protegida: true);
        $uc = UnidadConvivencia::create(['domicilio' => 'Calle Prueba 1', 'fecha_constitucion' => '2026-01-01']);
        foreach ([$this->ana, $this->luis, $this->protegida, $this->protegidaAfectada] as $persona) {
            $uc->agregarMiembro($persona->id);
        }

        // Una la añadió como afectada quien sí la veía; el servicio no decide qué se pinta
        $this->solicitud = $this->solicitudSad();
        $this->servicio()->anadirPersona($this->solicitud, $this->protegidaAfectada, $this->tsNorte);
    }

    /** TF-AUT-19 — Ni en el desplegable de convivientes ni en «Otras personas afectadas» sale el nombre de la protegida que no se ve; un id manipulado no la añade. [negativo] */
    #[Test]
    public function tf_aut_19_convivientes_protegidas_ocultas_en_la_solicitud(): void
    {
        $this->assertFalse($this->tsNorte->can('view', $this->protegida), 'El escenario supone que no la ve');

        $pagina = Livewire::actingAs($this->tsNorte)->test(SolicitudPrestacionPage::class, ['solicitud' => $this->solicitud->fresh()]);

        $this->assertSame([$this->luis->id], $this->ofrecidas($pagina));
        $pagina->assertSee($this->luis->nombre_completo)
            ->assertDontSee($this->protegida->nombre_completo)
            ->assertDontSee($this->protegidaAfectada->nombre_completo)
            ->assertSee(PresentacionPersona::NOMBRE_PROTEGIDO);

        $pagina->set('personaId', $this->protegida->id)->call('anadirPersona')->assertHasErrors('personaId');
        $this->assertFalse($this->solicitud->personasAfectadas()->whereKey($this->protegida->id)->exists());
    }

    /** TF-AUT-19 — Con un acceso aprobado vigente, la protegida sí se ofrece y sale con su nombre. */
    #[Test]
    public function tf_aut_19_convivientes_protegidas_con_acceso(): void
    {
        foreach ([$this->protegida, $this->protegidaAfectada] as $persona) {
            AccesoProtegido::create([
                'usuario_id' => $this->tsNorte->id,
                'ciudadano_id' => $persona->id,
                'solicitante_id' => $this->tsNorte->id,
                'justificacion' => 'Solicitud de la unidad de convivencia',
                'estado' => AccesoProtegido::ESTADO_APROBADO,
                'aprobado_por' => $this->supNorte->id,
                'fecha_resolucion' => now(),
                'acceso_valido_hasta' => now()->addDay(),
            ]);
        }

        $pagina = Livewire::actingAs($this->tsNorte)->test(SolicitudPrestacionPage::class, ['solicitud' => $this->solicitud->fresh()]);

        $this->assertEqualsCanonicalizing([$this->luis->id, $this->protegida->id], $this->ofrecidas($pagina));
        $pagina->assertSee($this->protegida->nombre_completo)->assertSee($this->protegidaAfectada->nombre_completo);

        $pagina->set('personaId', $this->protegida->id)->call('anadirPersona')->assertHasNoErrors();
        $this->assertTrue($this->solicitud->personasAfectadas()->whereKey($this->protegida->id)->exists());
    }

    /**
     * Ids de los convivientes que la página ofrece como afectados.
     *
     * @param Testable<Component> $pagina
     *
     * @return list<int>
     */
    private function ofrecidas(Testable $pagina): array
    {
        $componente = $pagina->instance();
        $this->assertInstanceOf(SolicitudPrestacionPage::class, $componente);

        return $componente->miembrosUc->pluck('id')->all();
    }
}
