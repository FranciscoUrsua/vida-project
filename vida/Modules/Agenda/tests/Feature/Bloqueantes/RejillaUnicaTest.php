<?php

namespace Modules\Agenda\Tests\Feature\Bloqueantes;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Agenda\Services\RegeneracionRejillaService;
use Modules\Agenda\Services\SlotMaterializadorService;
use Modules\Agenda\Tests\Concerns\CitasTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Fase 5 de los bloqueantes de la 1.0, paso 2: rejilla única de citas (DS-2026-12-03-07 y 11) y
 * paso de los cuadrantes publicados a ella.
 */
class RejillaUnicaTest extends TestCase
{
    use CitasTestSetup;
    use RefreshDatabase;

    private const HOY = '2026-12-14';

    private const MANANA = '2026-12-15';

    protected function setUp(): void
    {
        parent::setUp();
        // El escenario fija su propio reloj (octubre); estas pruebas viven en diciembre
        $this->montarEscenarioCitas();
        Carbon::setTestNow(self::HOY.' 10:00');
        // Huecos de 30 minutos con un 20 % de urgencias, del tipo de slot de las citas
        $this->configurarRejillaCitas($this->centro, $this->slotEntrevista, 30, 20);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function linea(string $fecha): LineaCuadrante
    {
        return LineaCuadrante::create([
            'cuadrante_mes_id' => $this->cuadrante(Carbon::parse($fecha))->id,
            'usuario_id' => $this->tsr->id,
            'centro_id' => $this->centro->id,
            'fecha' => $fecha,
            'franjas' => [['tipo' => 'atencion', 'inicio' => '09:00', 'fin' => '14:00']],
            'anulada' => false,
        ]);
    }

    /** @return list<string> Horas de inicio de los huecos del profesional ese día, ordenadas */
    private function horas(string $fecha): array
    {
        return Slot::where('usuario_id', $this->tsr->id)->whereDate('fecha', $fecha)->orderBy('hora_inicio')
            ->pluck('hora_inicio')->map(fn ($h) => substr((string) $h, 0, 5))->all();
    }

    private function sinSolapes(string $fecha): void
    {
        $slots = Slot::where('usuario_id', $this->tsr->id)->whereDate('fecha', $fecha)->orderBy('hora_inicio')->get();
        foreach ($slots->values() as $i => $slot) {
            if ($i > 0) {
                $this->assertGreaterThanOrEqual((string) $slots[$i - 1]->hora_fin, (string) $slot->hora_inicio, "Huecos solapados el {$fecha}");
            }
        }
    }

    /**
     * TF-BLQ-48 — Una sola rejilla por franja: huecos de la duración del tipo de centro, del tipo de
     * slot de las citas, con la reserva de urgencias al final; sin huecos superpuestos.
     */
    #[Test]
    public function tf_blq_48_una_sola_rejilla_por_franja(): void
    {
        $linea = $this->linea(self::MANANA);

        $creados = app(SlotMaterializadorService::class)->materializar($linea->cuadranteMes);

        $this->assertSame(10, $creados);
        $this->assertSame(['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00', '12:30', '13:00', '13:30'], $this->horas(self::MANANA));
        $this->assertSame(1, Slot::whereDate('fecha', self::MANANA)->distinct()->count('tipo_slot_id'));
        $this->assertSame($this->slotEntrevista->id, Slot::whereDate('fecha', self::MANANA)->value('tipo_slot_id'));
        $this->assertSame(
            ['13:00', '13:30'],
            Slot::whereDate('fecha', self::MANANA)->where('estado', EstadoSlot::BloqueadoUrgencia->value)->orderBy('hora_inicio')
                ->pluck('hora_inicio')->map(fn ($h) => substr((string) $h, 0, 5))->all()
        );
        $this->sinSolapes(self::MANANA);
    }

    /** TF-BLQ-49 — Materializar otra vez no duplica [negativo]: no se crea un hueco donde ya hay otro. */
    #[Test]
    public function tf_blq_49_rematerializar_no_duplica(): void
    {
        $linea = $this->linea(self::MANANA);
        $materializador = app(SlotMaterializadorService::class);
        $materializador->materializar($linea->cuadranteMes);

        $this->assertSame(0, $materializador->materializar($linea->cuadranteMes));
        $this->assertCount(10, $this->horas(self::MANANA));
    }

    /**
     * Regenerar: desde mañana, los huecos libres del modelo antiguo (superpuestos) se borran y se
     * genera la rejilla única; los que tienen cita, los de hoy y los anulados se quedan, y los
     * eventos vuelven a bloquear. El simulado no cambia nada y repetir no duplica.
     */
    #[Test]
    public function regenerar_pasa_los_cuadrantes_publicados_a_la_rejilla_unica(): void
    {
        $manana = $this->linea(self::MANANA);
        $hoy = $this->linea(self::HOY);

        // Modelo antiguo: dos rejillas superpuestas y una cita a las 11:00
        $this->slot($manana, $this->tsr, $this->slotEntrevista, self::MANANA, '09:00');
        $this->slot($manana, $this->tsr, $this->slotGrupal, self::MANANA, '09:00');
        $this->slot($manana, $this->tsr, $this->slotEntrevista, self::MANANA, '11:00');
        $this->slot($manana, $this->tsr, $this->slotGrupal, self::MANANA, '13:00', EstadoSlot::Anulado);
        $cita = $this->citaConfirmada($this->maria, $this->tsr, self::MANANA, '11:00');
        $this->slot($hoy, $this->tsr, $this->slotGrupal, self::HOY, '12:00');

        $evento = EventoAgenda::factory()->create([
            'centro_id' => $this->centro->id, 'fecha' => self::MANANA, 'hora_inicio' => '12:00', 'hora_fin' => '13:00',
        ]);
        app(BloqueoAgendaEventoService::class)->agregarProfesionales($evento, [$this->tsr->id]);

        $antes = Slot::count();
        $simulado = app(RegeneracionRejillaService::class)->regenerar(simular: true);
        $this->assertSame($antes, Slot::count());
        $this->assertSame(2, $simulado[0]['borrados']);

        $real = app(RegeneracionRejillaService::class)->regenerar(simular: false);
        $this->assertSame($simulado, $real);

        // La cita (11:00-11:45) y el anulado (13:00-13:45) se quedan; la rejilla salta sus horas
        $this->assertSame(['09:00', '09:30', '10:00', '10:30', '11:00', '12:00', '12:30', '13:00'], $this->horas(self::MANANA));
        $this->assertSame($cita->slot_id, Slot::whereDate('fecha', self::MANANA)->where('hora_inicio', '11:00')->sole()->id);
        $this->sinSolapes(self::MANANA);

        // El evento vuelve a bloquear sus huecos
        $this->assertSame(
            [EstadoSlot::BloqueadoEvento, EstadoSlot::BloqueadoEvento],
            Slot::whereDate('fecha', self::MANANA)->whereIn('hora_inicio', ['12:00', '12:30'])->orderBy('hora_inicio')->get()->pluck('estado')->all()
        );

        // Hoy no se toca
        $this->assertSame(['12:00'], $this->horas(self::HOY));

        // Repetir no duplica
        app(RegeneracionRejillaService::class)->regenerar(simular: false);
        $this->assertSame(['09:00', '09:30', '10:00', '10:30', '11:00', '12:00', '12:30', '13:00'], $this->horas(self::MANANA));
    }

    /** Sin tipo de slot de citas en el tipo de centro no se genera nada [negativo]. */
    #[Test]
    public function sin_tipo_de_slot_de_citas_no_hay_huecos(): void
    {
        $this->centro->tipoCentro->update(['tipo_slot_citas_id' => null]);
        $linea = $this->linea(self::MANANA);

        $this->assertSame(0, app(SlotMaterializadorService::class)->materializar($linea->cuadranteMes));
    }
}
