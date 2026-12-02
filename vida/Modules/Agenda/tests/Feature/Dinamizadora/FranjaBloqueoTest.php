<?php

namespace Modules\Agenda\Tests\Feature\Dinamizadora;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Franja de bloqueo de los eventos dinamizadores (paso 1.2): hora más desplazamiento, criterio
 * «se solapa», liberación que respeta otros eventos y recálculo al cambiar la franja. Un evento
 * cancelado no cubre slots.
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md
 */
class FranjaBloqueoTest extends TestCase
{
    use ComunitariaTestSetup;
    use RefreshDatabase;

    /**
     * Escenario de intervención comunitaria.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarComunitaria();
    }

    /** La franja suma el desplazamiento y un dinamizador bloquea los slots que solapan. */
    #[Test]
    public function franja_con_desplazamiento_y_solape(): void
    {
        $evento = $this->dinamizador('10:00', '11:00', 20, 25);

        $franja = $evento->franjaBloqueo();
        $this->assertSame(['09:40', '11:25'], [$franja['inicio']->format('H:i'), $franja['fin']->format('H:i')]);

        app(BloqueoAgendaEventoService::class)->agregarProfesionales($evento, [$this->abogadaVallecas->id]);
        $this->assertSame(['09:30', '10:00', '10:30', '11:00'], $this->horasEn($this->abogadaVallecas, '2026-12-16', EstadoSlot::BloqueadoEvento));
    }

    /** Recalcular tras mover el evento libera lo que sale de la franja y bloquea lo nuevo. */
    #[Test]
    public function recalcular_al_mover(): void
    {
        $evento = $this->dinamizador('10:00', '11:00', 0, 0);
        app(BloqueoAgendaEventoService::class)->agregarProfesionales($evento, [$this->abogadaVallecas->id]);
        $anterior = $evento->franjaBloqueo();

        $evento->update(['hora_inicio' => '12:00', 'hora_fin' => '13:00']);
        app(BloqueoAgendaEventoService::class)->recalcular($evento, $anterior);

        $this->assertSame(['12:00', '12:30'], $this->horasEn($this->abogadaVallecas, '2026-12-16', EstadoSlot::BloqueadoEvento));
    }

    /** Un evento cancelado no mantiene bloqueado un slot al liberar otro que lo cubría. [negativo] */
    #[Test]
    public function cancelado_no_cubre(): void
    {
        $cancelado = $this->dinamizador('10:00', '11:00', 0, 0);
        app(BloqueoAgendaEventoService::class)->agregarProfesionales($cancelado, [$this->abogadaVallecas->id]);
        $cancelado->update(['estado' => 'cancelado']);

        $otro = $this->dinamizador('10:00', '10:30', 0, 0);
        app(BloqueoAgendaEventoService::class)->agregarProfesionales($otro, [$this->abogadaVallecas->id]);
        app(BloqueoAgendaEventoService::class)->liberarTodo($otro);

        // El de 10:00 lo cubrían los dos; el cancelado no cuenta: queda libre
        $this->assertSame(EstadoSlot::Disponible, $this->slotDe($this->abogadaVallecas, '2026-12-16', '10:00')->estado);
    }

    /**
     * Evento dinamizador externo el 16 de diciembre en el CIAM.
     *
     * @param string $inicio
     * @param string $fin
     * @param int $ida
     * @param int $vuelta
     *
     * @return EventoAgenda
     */
    private function dinamizador(string $inicio, string $fin, int $ida, int $vuelta): EventoAgenda
    {
        return EventoAgenda::create([
            'centro_id' => $this->ciamVallecas->id, 'tipo_evento' => 'reunion_espacio', 'titulo' => 'Mesa',
            'categoria' => 'dinamizadora', 'estado' => 'programado', 'modalidad' => 'externa', 'ubicacion_externa' => 'C/ Mesa 3',
            'desplazamiento_ida_min' => $ida, 'desplazamiento_vuelta_min' => $vuelta,
            'fecha' => '2026-12-16', 'hora_inicio' => $inicio, 'hora_fin' => $fin, 'creado_por_id' => $this->directoraVallecas->id,
        ]);
    }
}
