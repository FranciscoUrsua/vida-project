<?php

namespace Modules\Intervencion\Tests\Feature\Livewire;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Centro\Enums\ModoAsignacionCentro;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Intervencion\Http\Livewire\CiudadanoPage;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Centro de la persona en la cabecera del expediente (TF-LHF-44; paso 6.1 de la fase 6 de low
 * hanging fruit), con la misma fuente que el bloque «Centro y referencia» de la ficha.
 */
class CabeceraExpedienteTest extends TestCase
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

    /** TF-LHF-44 — La cabecera muestra el centro de la persona y «Sin centro asignado» si no tiene. */
    #[Test]
    public function tf_lhf_44_centro_en_la_cabecera(): void
    {
        AsignacionCentro::create([
            'ciudadano_id' => $this->ana->id,
            'tipo_centro_id' => $this->tipoCss->id,
            'centro_id' => $this->cssNorte->id,
            'modo' => ModoAsignacionCentro::Geografico,
            'fecha_inicio' => '2026-01-01',
        ]);
        // Una asignación cerrada no cuenta
        AsignacionCentro::create([
            'ciudadano_id' => $this->ana->id,
            'tipo_centro_id' => $this->tipoCss->id,
            'centro_id' => $this->cssSur->id,
            'modo' => ModoAsignacionCentro::Geografico,
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => '2025-12-31',
        ]);

        Livewire::actingAs($this->tsNorte)->test(CiudadanoPage::class, ['historia' => $this->historiaAna])
            ->assertSeeInOrder(['Centro:', $this->cssNorte->nombre])
            ->assertDontSee($this->cssSur->nombre)
            ->assertDontSee('Sin centro asignado');

        // [negativo] Marta no tiene centro asignado
        Livewire::actingAs($this->tsNorte)->test(CiudadanoPage::class, ['historia' => $this->historiaMarta])
            ->assertSeeInOrder(['Centro:', 'Sin centro asignado']);
    }
}
