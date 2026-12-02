<?php

namespace Modules\Agenda\Tests\Feature\Dinamizadora;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Tests\TestCase;

/**
 * Bloqueo de slots de los convocados fuera del modelo (informe de calidad del 2026-12-02, hallazgo 1).
 *
 * @see docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md tarea 3
 */
class BloqueoAgendaEventoServiceTest extends TestCase
{
    use ComunitariaTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarComunitaria();
    }

    /** TF-QC-04 — Con dos convocados y otro evento que solapa solo a uno, se libera todo al otro y solo lo no cubierto al primero (TF-COM-27 con varios). */
    #[Test]
    public function tf_qc_04_liberar_varios_respeta_otros_eventos_de_cada_uno(): void
    {
        $evento = $this->evento('10:00', '11:00');
        $this->servicio()->agregarProfesionales($evento, [$this->abogadaVallecas->id, $this->psicologaVallecas->id]);
        $otro = $this->evento('10:00', '10:30');
        $this->servicio()->agregarProfesionales($otro, [$this->psicologaVallecas->id]);

        $liberados = $this->servicio()->liberar($evento, [$this->abogadaVallecas->id, $this->psicologaVallecas->id]);

        $this->assertSame(3, $liberados);
        $this->assertSame([], $this->horasEn($this->abogadaVallecas, '2026-12-16', EstadoSlot::BloqueadoEvento));
        // [negativo] el de las 10:00 de la psicóloga lo sigue cubriendo el otro evento
        $this->assertSame(['10:00'], $this->horasEn($this->psicologaVallecas, '2026-12-16', EstadoSlot::BloqueadoEvento));
    }

    /** TF-QC-05 — Liberar tres profesionales consulta `eventos_agenda` las mismas veces que liberar uno. [negativo] */
    #[Test]
    public function tf_qc_05_consultas_constantes_al_liberar(): void
    {
        $uno = $this->evento('10:00', '11:00');
        $this->servicio()->agregarProfesionales($uno, [$this->abogadaVallecas->id]);
        $consultasUno = $this->consultasAEventos(fn () => $this->servicio()->liberar($uno, [$this->abogadaVallecas->id]));

        $tres = $this->evento('12:00', '13:00');
        $convocados = [$this->abogadaVallecas->id, $this->psicologaVallecas->id, $this->directoraVallecas->id];
        $this->servicio()->agregarProfesionales($tres, $convocados);
        $consultasTres = $this->consultasAEventos(fn () => $this->servicio()->liberar($tres, $convocados));

        $this->assertGreaterThan(0, $consultasUno);
        $this->assertSame($consultasUno, $consultasTres);
        $this->assertSame([], $this->horasEn($this->directoraVallecas, '2026-12-16', EstadoSlot::BloqueadoEvento));
    }

    /** TF-QC-06 — La baja lógica del evento libera los slots de sus convocados (hook `deleted`). */
    #[Test]
    public function tf_qc_06_borrar_el_evento_libera_sus_slots(): void
    {
        $evento = $this->evento('10:00', '11:00');
        $this->servicio()->agregarProfesionales($evento, [$this->abogadaVallecas->id]);
        $this->assertSame(['10:00', '10:30'], $this->horasEn($this->abogadaVallecas, '2026-12-16', EstadoSlot::BloqueadoEvento));

        $evento->delete();

        $this->assertSame([], $this->horasEn($this->abogadaVallecas, '2026-12-16', EstadoSlot::BloqueadoEvento));
        $this->assertSoftDeleted($evento);
    }

    /** TF-QC-07 — El modelo ya no escribe slots: no define los métodos movidos al servicio. [negativo] */
    #[Test]
    public function tf_qc_07_el_modelo_no_define_los_metodos_movidos(): void
    {
        $modelo = new ReflectionClass(EventoAgenda::class);

        foreach (['agregarProfesionales', 'citasAfectadas', 'liberarTodo', 'liberarSlots', 'liberarProfesionales', 'recalcularBloqueo', 'liberarEnFranja', 'filtrarFranja'] as $metodo) {
            $this->assertFalse($modelo->hasMethod($metodo), "EventoAgenda::{$metodo}() debe vivir en BloqueoAgendaEventoService");
        }
    }

    private function servicio(): BloqueoAgendaEventoService
    {
        return app(BloqueoAgendaEventoService::class);
    }

    private function consultasAEventos(callable $accion): int
    {
        $n = 0;
        DB::listen(function (QueryExecuted $q) use (&$n) {
            if (str_contains($q->sql, 'from "eventos_agenda"')) {
                $n++;
            }
        });
        // Cada llamada tiene su contador: los oyentes anteriores siguen vivos, pero cuentan en el suyo
        $accion();

        return $n;
    }

    private function evento(string $inicio, string $fin): EventoAgenda
    {
        return EventoAgenda::create([
            'centro_id' => $this->ciamVallecas->id, 'tipo_evento' => 'reunion_espacio', 'titulo' => 'Mesa',
            'categoria' => 'dinamizadora', 'estado' => 'programado', 'modalidad' => 'centro',
            'fecha' => '2026-12-16', 'hora_inicio' => $inicio, 'hora_fin' => $fin, 'creado_por_id' => $this->directoraVallecas->id,
        ]);
    }
}
