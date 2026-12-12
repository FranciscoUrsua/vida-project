<?php

namespace Modules\Requisitos\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\EstadoVerificacion;
use Modules\Requisitos\Services\RequisitosDePersona;
use Modules\Requisitos\Support\RequisitoEnCentro;
use Modules\Requisitos\Tests\Concerns\RequisitosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Los requisitos que aplican a una persona en sus centros, para la tarjeta de la ficha (§7.3 del
 * diseño de consentimientos): los del centro, los de un tipo de plan y los de una actividad del
 * centro, sin repetir y sin los de otros centros.
 */
class RequisitosDePersonaTest extends TestCase
{
    use RefreshDatabase;
    use RequisitosTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarRequisitos();
    }

    #[Test]
    public function requisitos_de_la_persona_en_sus_centros(): void
    {
        $cita = $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Centro, $this->ciamVallecas->id, 'no_cumple');
        $global = $this->requisito(AccionRequisito::RegistrarAtencion, AmbitoRequisito::Global, null, 'cumple');
        $plan = $this->requisito(AccionRequisito::CrearPlan, AmbitoRequisito::TipoPlan, $this->planPia->id, 'cumple');
        $actividad = $this->requisito(AccionRequisito::InscribirActividad, AmbitoRequisito::Actividad, $this->actividadEn($this->ciamVallecas, 'Taller')->id, 'no_cumple');
        $deUsera = $this->requisito(AccionRequisito::InscribirActividad, AmbitoRequisito::Actividad, $this->actividadEn($this->ciamUsera, 'Taller de Usera')->id, 'cumple');
        $otroCentro = $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Centro, $this->ciamUsera->id, 'cumple');

        $filas = app(RequisitosDePersona::class)->enCentros($this->ana, [$this->ciamVallecas], $this->psicologaVallecas);

        $ids = array_map(fn (RequisitoEnCentro $f) => $f->detalle->requisito->id, $filas);
        sort($ids);
        $this->assertSame([$cita->id, $global->id, $plan->id, $actividad->id], $ids);
        $this->assertNotContains($deUsera->id, $ids);
        $this->assertNotContains($otroCentro->id, $ids);

        $porId = collect($filas)->keyBy(fn (RequisitoEnCentro $f) => $f->detalle->requisito->id);
        $this->assertSame(EstadoVerificacion::NoCumple, $porId[$cita->id]->detalle->resultado->estado);
        $this->assertSame($this->ciamVallecas->id, $porId[$actividad->id]->centro->id);

        // En dos centros, el global sale una vez por centro
        $enDos = app(RequisitosDePersona::class)->enCentros($this->ana, [$this->ciamVallecas, $this->ciamUsera], $this->psicologaVallecas);
        $this->assertCount(2, array_filter($enDos, fn (RequisitoEnCentro $f) => $f->detalle->requisito->id === $global->id));
    }
}
