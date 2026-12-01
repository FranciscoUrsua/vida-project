<?php

namespace Modules\Atencion\Tests\Feature\Autorizacion;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Atencion\Http\Livewire\AtencionesPersona;
use Modules\Atencion\Models\RegistroAtencion;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-06 — D-4 (DS-2026-12-01-13): todo el formulario de atención, con sus dos tipos
 * (información y contacto), es de quien tiene `atencion.crear`. El selector «Tipo de atención»
 * ya no se oculta a `consulta_basica`, sola o con `intervencion`.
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

    /** TF-AUT-06 — `intervencion`, `consulta_basica` y quien tiene los dos ven el selector. */
    #[Test]
    public function tf_aut_06_selector_de_tipo_para_quien_registra_atenciones(): void
    {
        $ventanilla = $this->profesionalCon('ventanilla.norte', 'consulta_basica', $this->cssNorte, 'Auxiliar administrativo/a');
        $doble = $this->profesionalCon('doble.norte', 'intervencion', $this->cssNorte, 'Trabajador/a social');
        $doble->assignRole('consulta_basica');

        foreach ([$this->tsNorte, $ventanilla, $doble] as $usuario) {
            Livewire::actingAs($usuario)
                ->test(AtencionesPersona::class, ['ciudadanoId' => $this->ana->id])
                ->call('abrirModalAtencion')
                ->assertSet('modalAtencionAbierto', true)
                ->assertSee('Tipo de atención')
                ->assertSee('Contacto (llamada, email…)');
        }
    }

    /** TF-AUT-06 bis — `consulta_basica` registra un contacto; sin `atencion.crear`, nadie registra nada. [negativo] */
    #[Test]
    public function tf_aut_06_bis_contacto_con_atencion_crear(): void
    {
        $ventanilla = $this->profesionalCon('ventanilla.norte', 'consulta_basica', $this->cssNorte, 'Auxiliar administrativo/a');

        Livewire::actingAs($ventanilla)
            ->test(AtencionesPersona::class, ['ciudadanoId' => $this->ana->id])
            ->call('abrirModalAtencion')
            ->set('atencionTipo', 'contacto')
            ->set('atencionFecha', today()->toDateString())
            ->set('atencionDemanda', 'Llama para preguntar por su cita')
            ->call('guardarAtencion')
            ->assertHasNoErrors();

        $this->assertTrue(RegistroAtencion::where('ciudadano_id', $this->ana->id)->where('tipo', 'contacto')->exists());

        // [negativo] Sin `atencion.crear` (supervisión sola), 403 aunque elija el tipo
        Livewire::actingAs($this->supNorte)
            ->test(AtencionesPersona::class, ['ciudadanoId' => $this->ana->id])
            ->set('atencionTipo', 'contacto')
            ->set('atencionFecha', today()->toDateString())
            ->set('atencionDemanda', 'No debería guardarse')
            ->call('guardarAtencion')
            ->assertForbidden();
    }
}
