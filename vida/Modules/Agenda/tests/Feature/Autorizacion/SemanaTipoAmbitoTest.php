<?php

namespace Modules\Agenda\Tests\Feature\Autorizacion;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-16 — D-5 (DS-2026-12-01-14): la semana tipo de un centro sigue el mismo criterio que su
 * cuadrante: la administración del sistema o la supervisión con el centro en su ámbito. Antes,
 * cualquier supervisión abría la de cualquier centro.
 *
 * @see docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md
 */
class SemanaTipoAmbitoTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    /**
     * Organigrama de Tipo de Centro.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
    }

    /** TF-AUT-16 — La supervisión del CSS Norte, la de su junta y la administración abren su semana tipo; la del CIAM Vallecas, no. [negativo] */
    #[Test]
    public function tf_aut_16_semana_tipo_con_el_criterio_del_cuadrante(): void
    {
        $jefaJuntaNorte = $this->usuario('jefa.junta.norte', 'supervision', $this->uoJuntaNorte);
        $directoraVallecas = $this->directora('directora.vallecas', $this->ciamVallecas);

        foreach ([$this->directoraNorte, $jefaJuntaNorte, $this->admin] as $usuario) {
            $this->assertTrue($usuario->can('gestionarSemanaTipo', $this->cssNorte), "{$usuario->email} debía gestionarla");
            $this->assertSame(
                $usuario->can('gestionarCuadrante', $this->cssNorte),
                $usuario->can('gestionarSemanaTipo', $this->cssNorte),
                "{$usuario->email}: mismo criterio que el cuadrante"
            );
            $this->actingAs($usuario)->get(route('agenda.semana-tipo', $this->cssNorte))->assertOk();
        }

        // [negativo] Supervisión de otro centro: antes entraba solo por el rol
        $this->assertFalse($directoraVallecas->can('gestionarSemanaTipo', $this->cssNorte));
        $this->actingAs($directoraVallecas)->get(route('agenda.semana-tipo', $this->cssNorte))->assertForbidden();

        // [negativo] `intervencion` del centro, tampoco
        $this->actingAs($this->psicologa)->get(route('agenda.semana-tipo', $this->ciamVallecas))->assertForbidden();
    }
}
