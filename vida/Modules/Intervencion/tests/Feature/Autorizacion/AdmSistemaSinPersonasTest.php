<?php

namespace Modules\Intervencion\Tests\Feature\Autorizacion;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-14 y 15 — D-2 (DS-2026-12-01-11) y D-3 (DS-2026-12-01-12): `adm_sistema` no trabaja con
 * personas. Aunque tiene `ciudadano.leer` (y `historia.abrir`, que usan los seeders; `historia.leer`
 * se le retiró en el cierre de la 1.0, P3), no abre la ficha ni la cabecera (`ciudadano.abrir_ficha`) ni entra por URL en la
 * Historia Social, el plan o los informes de una persona (`historia.acceder`, solo
 * `intervencion`).
 *
 * @see docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md
 */
class AdmSistemaSinPersonasTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    /**
     * Escenario del circuito: Ana en el CSS Norte, con PISO activo y `$tsNorte` de referencia.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** TF-AUT-14 — Ficha y cabecera: `adm_sistema`, 403 aunque tenga `ciudadano.leer`; quien tiene `ciudadano.abrir_ficha`, 200. [negativo] */
    #[Test]
    public function tf_aut_14_adm_sistema_no_abre_la_ficha(): void
    {
        $this->assertTrue($this->admin->can('ciudadano.leer'));

        $this->actingAs($this->admin);
        $this->get(route('ciudadania.ciudadano.ficha', $this->ana->id))->assertForbidden();
        $this->get(route('ciudadania.ciudadano.cabecera', $this->ana->id))->assertForbidden();

        $this->actingAs($this->supNorte);
        $this->get(route('ciudadania.ciudadano.ficha', $this->ana->id))->assertOk();
        $this->get(route('ciudadania.ciudadano.cabecera', $this->ana->id))->assertOk();
    }

    /** TF-AUT-15 — Historia Social, plan, valoración e informes por URL: `adm_sistema`, 403 aunque tenga `historia.abrir` (sin `historia.leer` desde P3); el TS de referencia, 200. [negativo] */
    #[Test]
    public function tf_aut_15_adm_sistema_no_entra_en_la_historia_por_url(): void
    {
        $this->assertTrue($this->admin->can('historia.abrir'));
        $this->assertFalse($this->admin->can('historia.leer'));

        $urls = [
            route('intervencion.ciudadano.show', $this->historiaAna),
            route('intervencion.plan.show', $this->pisoAna),
            route('intervencion.valoracion.nueva', $this->historiaAna),
            route('intervencion.informes.nuevo', $this->historiaAna),
        ];

        $this->actingAs($this->admin);
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }

        // La supervisión sola tampoco (no tiene `intervencion`, R2)
        $this->actingAs($this->supNorte);
        $this->get(route('intervencion.ciudadano.show', $this->historiaAna))->assertForbidden();

        $this->actingAs($this->tsNorte);
        $this->get(route('intervencion.ciudadano.show', $this->historiaAna))->assertOk();
        $this->get(route('intervencion.plan.show', $this->pisoAna))->assertOk();
    }
}
