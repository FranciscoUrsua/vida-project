<?php

namespace Modules\Agenda\Tests\Feature\AgendaCentro;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Agenda\Enums\CategoriaBloqueAgenda;
use Modules\Agenda\Services\Citas\AgendaCentro\AgendaCentro;
use Modules\Agenda\Services\Citas\AgendaCentro\BloqueAgenda;
use Modules\Agenda\Services\Citas\AgendaCentro\FiltrosAgendaCentro;
use Modules\Agenda\Tests\Concerns\AgendaCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Agenda del centro, grupo C: privacidad en el servicio de lectura (TF-AGC-14 a 18). La parte
 * de interfaz (HTML de las vistas y del detalle, TF-AGC-14 a 16) se añade con el paso 3.
 *
 * @see docs/instrucciones-cli/2026-12-agenda-centro.md
 */
class PrivacidadTest extends TestCase
{
    use AgendaCentroTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAgendaCentro();
    }

    /** TF-AGC-14 — Ni el motivo de la solicitud ni el nombre interno del tipo. [negativo] */
    #[Test]
    public function tf_agc_14_nunca_lo_interno_de_la_cita(): void
    {
        // Supervisión ve el nombre interno del tipo en otras pantalla (TipoCita::nombreParaUsuario); aquí, tampoco
        foreach ([$this->consulta, $this->supervisor] as $usuario) {
            $json = $this->serializada($this->agenda($usuario, filtros: new FiltrosAgendaCentro(mostrarAnuladas: true)));

            $this->assertStringNotContainsString(self::MOTIVO_SECRETO, $json);
            $this->assertStringNotContainsString($this->tipoSeguimiento->nombre, $json);
            $this->assertStringNotContainsString('No puede venir', $json, 'Motivo de la cancelación');
        }

        $bloque = $this->agenda($this->consulta)->bloque(fn (BloqueAgenda $b) => $b->citaId === $this->citaFutura->id);
        $this->assertSame('Entrevista', $bloque?->detalle);
    }

    /** TF-AGC-15 (servicio) — El nombre del ciudadano va en el bloque de la cita, para la vista de día. */
    #[Test]
    public function tf_agc_15_nombre_en_el_bloque(): void
    {
        $bloque = $this->agenda($this->consulta)->bloque(fn (BloqueAgenda $b) => $b->citaId === $this->citaFutura->id);

        $this->assertSame($this->maria->nombre_completo, $bloque?->ciudadano);
        $this->assertContains(BloqueAgenda::ABRIR_FICHA, $bloque->acciones);
    }

    /** TF-AGC-16 — Persona protegida: «Cita», sin nombre ni enlace; reprogramar y cancelar siguen. [negativo] */
    #[Test]
    public function tf_agc_16_persona_protegida(): void
    {
        $agenda = $this->agenda($this->consulta);
        $bloque = $agenda->bloque(fn (BloqueAgenda $b) => $b->citaId === $this->citaMarta->id);

        $this->assertNotNull($bloque);
        $this->assertSame('Cita', $bloque->etiqueta);
        $this->assertTrue($bloque->protegida);
        $this->assertNull($bloque->ciudadano);
        $this->assertNull($bloque->ciudadanoId);
        $this->assertSame([BloqueAgenda::REPROGRAMAR, BloqueAgenda::CANCELAR], $bloque->acciones);

        $json = $this->serializada($agenda);
        $this->assertStringNotContainsString('Reservada', $json);
        $this->assertStringNotContainsString('600111222', $json);
    }

    /** TF-AGC-17 — Evento interno: el tipo, ni el título ni la ciudadana referenciada (AC-2). [negativo] */
    #[Test]
    public function tf_agc_17_evento_interno_sin_titulo_ni_ciudadanos(): void
    {
        $agenda = $this->agenda($this->consulta);
        $bloque = $agenda->bloque(fn (BloqueAgenda $b) => $b->eventoId === $this->eventoInterno->id);

        $this->assertSame('Reunión de equipo', $bloque?->etiqueta);
        $this->assertNull($bloque->ciudadano);

        $json = $this->serializada($agenda);
        $this->assertStringNotContainsString('Coordinación caso Ana', $json);
        $this->assertStringNotContainsString('Mesa del barrio', $json, 'Título de la reunión dinamizadora');
        // El nombre de Ana sale en sus citas, pero no ligado al evento
        $this->assertStringNotContainsString($this->maria->nombre_completo, $this->serializada($bloque));
    }

    /** TF-AGC-18 — Ausencia: «No disponible hasta» el último día, sin el tipo ni la nota (AC-1). [negativo] */
    #[Test]
    public function tf_agc_18_ausencia_sin_motivo(): void
    {
        $agenda = $this->agenda($this->consulta, '2026-10-12');
        $tsr2 = $agenda->profesional($this->tsr2->id);
        $this->assertNotNull($tsr2);

        foreach (['2026-10-14', '2026-10-15', '2026-10-16'] as $dia) {
            $bloques = $tsr2->bloques($dia);
            $this->assertSame([CategoriaBloqueAgenda::NoDisponible], array_map(fn (BloqueAgenda $b) => $b->categoria, $bloques), $dia);
            $this->assertSame(['No disponible', 'hasta 16/10'], [$bloques[0]->etiqueta, $bloques[0]->detalle]);
            // Ocupa su jornada en el centro, no todo el horario
            $this->assertSame(['09:00', '14:00'], [$bloques[0]->inicio, $bloques[0]->fin]);
            // Bajo la ausencia no se ofrece ningún hueco
            $this->assertSame(0, $tsr2->libres($dia));
        }
        $this->assertGreaterThan(0, $tsr2->libres('2026-10-13'));

        $json = mb_strtolower($this->serializada($agenda));
        // «baja» a secas está en «trabajador/a social»
        foreach (['baja médica', 'baja_medica', 'baja medica', 'quirúrgica', 'vacaciones'] as $prohibido) {
            $this->assertStringNotContainsString($prohibido, $json);
        }
    }

    private function serializada(AgendaCentro|BloqueAgenda $datos): string
    {
        return (string) json_encode($datos, JSON_UNESCAPED_UNICODE);
    }
}
