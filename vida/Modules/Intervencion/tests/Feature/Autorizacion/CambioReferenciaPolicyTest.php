<?php

namespace Modules\Intervencion\Tests\Feature\Autorizacion;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Intervencion\Http\Livewire\CambioReferencia;
use Modules\Intervencion\Services\Asignacion\AsignacionReferenciaService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use Modules\Supervision\Http\Livewire\CasosProfesional;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-04 — Cambiar la referencia y ver los casos de un profesional se deciden con una sola
 * regla (`CentroPolicy::cambiarReferencias`): la supervisión adscrita al centro.
 *
 * @see docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md
 */
class CambioReferenciaPolicyTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    /**
     * Escenario del circuito: Ana en el CSS Norte con `$tsNorte` de referencia.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** TF-AUT-04 — La supervisión adscrita al centro, sí; la de UO superior (el centro solo en su ámbito), no; `intervencion` del centro, no. [positivo + negativo] */
    #[Test]
    public function tf_aut_04_cambio_de_referencia_y_casos(): void
    {
        // La coordinación de Primaria supervisa el CSS Norte por la jerarquía funcional, sin estar adscrita a él
        $this->assertTrue(app(CentroDeUsuario::class)->supervisa($this->coordPrimaria, $this->cssNorte));
        $this->assertFalse(app(CentroDeUsuario::class)->adscritoA($this->coordPrimaria, $this->cssNorte));

        foreach ([[$this->supNorte, true], [$this->coordPrimaria, false], [$this->tsNorte, false]] as [$usuario, $puede]) {
            $this->assertSame($puede, $usuario->can('cambiarReferencias', $this->cssNorte), "policy: {$usuario->email}");

            Livewire::actingAs($usuario)->test(CambioReferencia::class, ['historiaId' => $this->historiaAna->id])
                ->assertSet('puedeCambiar', $puede);
            Livewire::actingAs($usuario)->test(CasosProfesional::class, ['usuarioId' => $this->tsNorte->id, 'centroId' => $this->cssNorte->id])
                ->assertSet('autorizado', $puede);
        }

        // [negativo] El servicio rechaza a la supervisión de UO superior y a `intervencion`
        foreach ([$this->coordPrimaria, $this->tsNorte] as $usuario) {
            try {
                app(AsignacionReferenciaService::class)->cambiarManual($this->historiaAna, $this->tsNorte2, 'Reparto de casos', $usuario, $this->cssNorte);
                $this->fail("{$usuario->email} no debía poder cambiar la referencia");
            } catch (AuthorizationException) {
            }
        }
    }
}
