<?php

namespace Modules\Agenda\Tests\Feature\AgendaCentro;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Agenda\Enums\CategoriaBloqueAgenda;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Services\Citas\AgendaCentro\AgendaCentro;
use Modules\Agenda\Services\Citas\AgendaCentro\BloqueAgenda;
use Modules\Agenda\Services\Citas\AgendaCentro\FiltrosAgendaCentro;
use Modules\Agenda\Tests\Concerns\AgendaCentroTestSetup;
use Modules\Usuarios\Models\Cargo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Agenda del centro, grupo B: lo que se pinta (TF-AGC-06 a 13) y TF-AGC-30 (consultas acotadas).
 *
 * @see docs/instrucciones-cli/2026-12-agenda-centro.md
 */
class QueryTest extends TestCase
{
    use AgendaCentroTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAgendaCentro();
    }

    /** TF-AGC-06 — Aparecen los profesionales con perfil horario en el centro; sin perfil, no. */
    #[Test]
    public function tf_agc_06_profesionales_del_centro(): void
    {
        PerfilHorarioProfesional::where('usuario_id', $this->tsrOtroPerfil->id)->update(['activo' => false]);

        $ids = array_map(fn ($p) => $p->id, $this->agenda($this->consulta)->profesionales);

        foreach ([$this->tsr, $this->tsr2, $this->auxiliar, $this->psiMulti] as $profesional) {
            $this->assertContains($profesional->id, $ids);
        }
        // Tiene slots en el centro, pero no perfil horario activo
        $this->assertNotContains($this->tsrOtroPerfil->id, $ids);
    }

    /** TF-AGC-07 — Cada slot y cita sale con su categoría. */
    #[Test]
    public function tf_agc_07_categorias_de_slots_y_citas(): void
    {
        $agenda = $this->agenda($this->consulta);

        $this->assertSame(CategoriaBloqueAgenda::CitaAtendida, $this->deCita($agenda, $this->citaAtendida->id)->categoria);
        $this->assertSame(CategoriaBloqueAgenda::Incomparecencia, $this->deCita($agenda, $this->citaIncomparecencia->id)->categoria);
        $this->assertSame(CategoriaBloqueAgenda::PendienteCierre, $this->deCita($agenda, $this->citaPendienteCierre->id)->categoria);
        $this->assertSame(CategoriaBloqueAgenda::Cita, $this->deCita($agenda, $this->citaFutura->id)->categoria);

        $jueves = $this->categoriasEn($agenda, $this->tsr->id, '2026-10-08');
        $this->assertSame(CategoriaBloqueAgenda::Libre, $jueves['09:00']);
        $this->assertSame(CategoriaBloqueAgenda::Urgencias, $jueves['13:00']);
    }

    /** TF-AGC-08 — Las anuladas, solo con el filtro; su slot sigue libre. */
    #[Test]
    public function tf_agc_08_anuladas_solo_con_filtro(): void
    {
        $this->assertNull($this->agenda($this->consulta)->bloque(fn (BloqueAgenda $b) => $b->citaId === $this->citaCancelada->id));

        $conAnuladas = $this->agenda($this->consulta, filtros: new FiltrosAgendaCentro(mostrarAnuladas: true));
        $this->assertSame(CategoriaBloqueAgenda::CitaAnulada, $this->deCita($conAnuladas, $this->citaCancelada->id)->categoria);

        $libre = $conAnuladas->bloque(fn (BloqueAgenda $b) => $b->slotId === $this->citaCancelada->slot_id);
        $this->assertNotNull($libre);
        $this->assertSame(CategoriaBloqueAgenda::Libre, $libre->categoria);
    }

    /** TF-AGC-09 — Evento interno una vez, dinamizadora con su franja y desplazamientos, cancelado fuera. */
    #[Test]
    public function tf_agc_09_eventos(): void
    {
        $agenda = $this->agenda($this->consulta);

        $jueves = $agenda->profesional($this->tsr->id)?->bloques('2026-10-08') ?? [];
        $internos = array_values(array_filter($jueves, fn (BloqueAgenda $b) => $b->eventoId === $this->eventoInterno->id));
        $this->assertCount(1, $internos);
        $this->assertSame(['12:00', '12:45', CategoriaBloqueAgenda::EventoInterno], [$internos[0]->inicio, $internos[0]->fin, $internos[0]->categoria]);
        // El slot que bloquea no sale suelto
        $this->assertNotContains('12:00', array_map(fn (BloqueAgenda $b) => $b->slotId !== null ? $b->inicio : null, $jueves));

        $miercoles = $agenda->profesional($this->tsr2->id)?->bloques('2026-10-07') ?? [];
        $deReunion = array_values(array_filter($miercoles, fn (BloqueAgenda $b) => $b->eventoId === $this->reunionDinamizadora->id));
        $this->assertSame(
            [['10:30', '11:00', 'desplazamiento'], ['11:00', '12:00', 'evento_dinamizador'], ['12:00', '12:30', 'desplazamiento']],
            array_map(fn (BloqueAgenda $b) => [$b->inicio, $b->fin, $b->categoria->value], $deReunion),
        );

        $this->assertNull($agenda->bloque(fn (BloqueAgenda $b) => $b->eventoId === $this->eventoCancelado->id));

        // Con la agenda dinamizadora oculta, no sale
        $sinDinamizadora = $this->agenda($this->consulta, filtros: new FiltrosAgendaCentro(mostrarDinamizadora: false));
        $this->assertNull($sinDinamizadora->bloque(fn (BloqueAgenda $b) => $b->eventoId === $this->reunionDinamizadora->id));
    }

    /** TF-AGC-10 — El hueco entre las dos franjas de la jornada sale como pausa. */
    #[Test]
    public function tf_agc_10_pausa(): void
    {
        $lunes = $this->agenda($this->consulta)->profesional($this->psiMulti->id)?->bloques('2026-10-05') ?? [];
        $pausas = array_values(array_filter($lunes, fn (BloqueAgenda $b) => $b->categoria === CategoriaBloqueAgenda::Pausa));

        $this->assertCount(1, $pausas);
        $this->assertSame(['11:00', '12:00'], [$pausas[0]->inicio, $pausas[0]->fin]);
    }

    /** TF-AGC-11 — El martes en otro centro, sin el nombre de ese centro. [negativo] */
    #[Test]
    public function tf_agc_11_profesional_multicentro(): void
    {
        $agenda = $this->agenda($this->consulta);
        $martes = $agenda->profesional($this->psiMulti->id)?->bloques('2026-10-06') ?? [];

        $this->assertSame([CategoriaBloqueAgenda::OtroCentro], array_map(fn (BloqueAgenda $b) => $b->categoria, $martes));
        $this->assertSame(['09:00', '14:00'], [$martes[0]->inicio, $martes[0]->fin]);
        $this->assertStringNotContainsString('CIAM Vallecas Prueba', (string) json_encode($agenda));
    }

    /** TF-AGC-12 — De la apertura al cierre del centro; sin horario de sábado, no hay sábado. */
    #[Test]
    public function tf_agc_12_rango_horario_y_fin_de_semana(): void
    {
        $agenda = $this->agenda($this->consulta);

        $this->assertSame(['08:00', '15:00'], [$agenda->horaInicio, $agenda->horaFin]);
        $this->assertSame(['2026-10-05', '2026-10-06', '2026-10-07', '2026-10-08', '2026-10-09'], $agenda->dias);
    }

    /** TF-AGC-13 — Contador de libres por profesional y día; sin libres, cero («Completo»). */
    #[Test]
    public function tf_agc_13_contador_de_libres(): void
    {
        $tsr = $this->agenda($this->consulta)->profesional($this->tsr->id);
        $this->assertNotNull($tsr);

        // Jueves: 09:00 (la cancelada lo dejó libre) y 13:00 es de urgencias; 11:00 Marta, 12:00 evento
        $this->assertSame(1, $tsr->libres('2026-10-08'));
        // Viernes: 09:00, 11:00 y 12:00 libres (el evento de las 12:00 está cancelado)
        $this->assertSame(3, $tsr->libres('2026-10-09'));
        // Martes, ya pasado: ninguno
        $this->assertSame(0, $tsr->libres('2026-10-06'));
    }

    /** TF-AGC-33 — Resumen del día de cada profesional para la semana del centro (DS-2026-12-03-01). */
    #[Test]
    public function tf_agc_33_resumen_del_dia(): void
    {
        $tsr = $this->agenda($this->consulta)->profesional($this->tsr->id);
        $this->assertNotNull($tsr);

        // Jueves: libre a las 09:00, cita de Marta a las 11:00 (la cancelada no cuenta), evento y urgencias
        $jueves = $tsr->resumen('2026-10-08');
        $this->assertSame(['1 libre', 1, 1, '09:00', 50, null], [$jueves->titulo, $jueves->libres, $jueves->citas, $jueves->primerLibre, $jueves->ocupacion, $jueves->detalle]);

        // Viernes: tres libres y ninguna cita
        $viernes = $tsr->resumen('2026-10-09');
        $this->assertSame(['3 libres', 0, '09:00', 0], [$viernes->titulo, $viernes->citas, $viernes->primerLibre, $viernes->ocupacion]);

        // Martes, ya pasado: tres citas, ningún libre
        $martes = $tsr->resumen('2026-10-06');
        $this->assertSame(['Completo', 3, null, 100], [$martes->titulo, $martes->citas, $martes->primerLibre, $martes->ocupacion]);

        // Martes de la multicentro: solo «En otro centro», sin cifras ni el nombre del centro
        $otro = $this->agenda($this->consulta)->profesional($this->psiMulti->id)?->resumen('2026-10-06');
        $this->assertSame(['En otro centro', null, null], [$otro?->titulo, $otro?->ocupacion, $otro?->detalle]);

        // Baja de varios días: «No disponible» y «hasta dd/mm», nunca el tipo de excepción (AC-1)
        $baja = $this->agenda($this->consulta, '2026-10-12')->profesional($this->tsr2->id)?->resumen('2026-10-14');
        $this->assertSame(['No disponible', 'hasta 16/10', null, 0], [$baja?->titulo, $baja?->detalle, $baja?->ocupacion, $baja?->libres]);
    }

    /** TF-AGC-30 — Mismo número de consultas con 5 y con 20 profesionales (sin N+1). */
    #[Test]
    public function tf_agc_30_consultas_acotadas(): void
    {
        $cargo = Cargo::create(['nombre' => 'Educador/a de apoyo', 'slug' => 'eduapoyo', 'activo' => true]);
        $altas = 0;
        $alta = function (int $hasta) use (&$altas, $cargo): void {
            while (count($this->agenda($this->supervisor)->profesionales) < $hasta) {
                $profesional = $this->usuarioCitas('extra'.(++$altas), ['intervencion'], $cargo);
                $this->perfilHorario($profesional, $this->centro);
                $this->materializarSlots($profesional);
                $this->citaConfirmada($this->juan, $profesional, '2026-10-08', '12:00', $this->tipoInformacion);
            }
        };

        $alta(5);
        $con5 = $this->contarConsultas();
        $alta(20);
        $con20 = $this->contarConsultas();

        $this->assertCount(20, $this->agenda($this->supervisor)->profesionales);
        $this->assertSame($con5, $con20);
    }

    private function contarConsultas(): int
    {
        $this->app->forgetScopedInstances();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->agenda($this->supervisor);
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    }

    private function deCita(AgendaCentro $agenda, int $citaId): BloqueAgenda
    {
        $bloque = $agenda->bloque(fn (BloqueAgenda $b) => $b->citaId === $citaId);
        $this->assertNotNull($bloque, "La cita {$citaId} no sale en la agenda");

        return $bloque;
    }

    /**
     * @return array<string, CategoriaBloqueAgenda>
     */
    private function categoriasEn(AgendaCentro $agenda, int $profesionalId, string $fecha): array
    {
        $categorias = [];
        foreach ($agenda->profesional($profesionalId)?->bloques($fecha) ?? [] as $bloque) {
            $categorias[$bloque->inicio] = $bloque->categoria;
        }

        return $categorias;
    }
}
