<?php

namespace Modules\Agenda\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\EjemploAgenda;
use Tests\TestCase;

class EjemploAgendaTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    /** TF-ECF-01 — La agenda de ejemplo va al centro indicado y a su tipo, no al primero de la base. */
    #[Test]
    public function tf_ecf_01_solo_toca_el_centro_y_el_tipo_indicados(): void
    {
        $this->montarTipoCentro();
        $otroTipo = $this->cssNorte->tipoCentro;
        $this->assertNotSame($otroTipo->id, $this->ciamUsera->tipo_centro_id);
        $previos = [$otroTipo->tiposSlot()->count(), $otroTipo->tipo_slot_citas_id, HorarioCentro::where('centro_id', '<>', $this->ciamUsera->id)->count()];

        $horario = EjemploAgenda::crear($this->ciamUsera);

        $this->assertSame($this->ciamUsera->id, $horario->centro_id);
        $tipo = $this->ciamUsera->tipoCentro->fresh();
        $this->assertSame(['Entrevista TSR', 'Primera atención SIA', 'Reunión de coordinación'], $tipo->tiposSlot()->orderBy('tipos_slot.id')->pluck('nombre')->all());
        $this->assertSame('Entrevista TSR', TipoSlot::findOrFail($tipo->tipo_slot_citas_id)->nombre);

        $otroTipo->refresh();
        $this->assertSame($previos, [$otroTipo->tiposSlot()->count(), $otroTipo->tipo_slot_citas_id, HorarioCentro::where('centro_id', '<>', $this->ciamUsera->id)->count()]);
    }
}
