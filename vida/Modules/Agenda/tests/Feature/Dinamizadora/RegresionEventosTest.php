<?php

namespace Modules\Agenda\Tests\Feature\Dinamizadora;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-COM-47 — Los eventos internos no cambian con la agenda dinamizadora: categoría `interna`,
 * estado `programado`, sin desplazamiento, y el mismo bloqueo que antes (el slot cae en el evento
 * si empieza dentro de su hora; DS-2026-12-01-16).
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md
 */
class RegresionEventosTest extends TestCase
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

    /** TF-COM-47 — Un evento creado como antes es interno y programado, y bloquea con el criterio de siempre. [negativo] */
    #[Test]
    public function tf_com_47_eventos_internos_sin_cambios(): void
    {
        // Insertado sin las columnas nuevas, como los que ya existían: toma los valores por defecto
        $id = DB::table('eventos_agenda')->insertGetId([
            'centro_id' => $this->ciamVallecas->id, 'tipo_evento' => 'reunion_equipo', 'titulo' => 'Equipo',
            'fecha' => '2026-12-15', 'hora_inicio' => '12:15', 'hora_fin' => '12:45', 'creado_por_id' => $this->directoraVallecas->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $evento = EventoAgenda::findOrFail($id);
        $this->assertSame(['interna', 'programado', null, 0, 0], [$evento->categoria, $evento->estado, $evento->modalidad, $evento->desplazamiento_ida_min, $evento->desplazamiento_vuelta_min]);

        $conflictos = app(BloqueoAgendaEventoService::class)->agregarProfesionales($evento, [$this->psicologaVallecas->id]);

        // [negativo] Con «se solapa» bloquearía también el de 12:00; el interno solo el que empieza dentro
        $this->assertSame(['12:30'], $this->horasEn($this->psicologaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento));
        $this->assertSame([], $conflictos);

        $evento->delete();
        $this->assertSame([], $this->horasEn($this->psicologaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento));
    }
}
