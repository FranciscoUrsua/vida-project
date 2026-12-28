<?php

namespace Modules\Agenda\Tests\Feature\Supervisor;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Livewire\ExcepcionesComponent;
use Modules\Agenda\Livewire\Supervisor\ExcepcionesSupervisorPage;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Models\ExcepcionProfesional;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoSlot;
use Modules\Agenda\Services\AjusteCuadranteService;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Agenda\Services\GestionAusenciaService;
use Modules\Agenda\Services\SlotMaterializadorService;
use Modules\Agenda\Tests\Concerns\CitasTestSetup;
use Modules\Centro\Models\TipoCentro;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Borrar una ausencia devuelve la agenda de hoy en adelante (DS-2026-12-28-02).
 *
 * Hoy es martes 15 de diciembre de 2026 a las 08:00; la ausencia va del lunes 14 al jueves 17. El
 * cuadrante tiene un descanso de 15 minutos a las 10:15 esos cuatro días y un 20 % de urgencias.
 */
class RetirarAusenciaTest extends TestCase
{
    use CitasTestSetup;
    use RefreshDatabase;

    private const LUNES = '2026-12-14';

    private const HOY = '2026-12-15';

    private const MIERCOLES = '2026-12-16';

    private const JUEVES = '2026-12-17';

    private CuadranteMes $cuadrante;

    private TipoSlot $descanso;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEscenarioCitas();
        Carbon::setTestNow('2026-12-13 10:00');
        $this->configurarRejillaCitas($this->centro, $this->slotEntrevista, 30, 20);

        $this->descanso = TipoSlot::factory()->create(['nombre' => 'Descanso']);
        $trabajoPropio = TipoSlot::factory()->create(['nombre' => 'Trabajo propio']);
        $tipo = TipoCentro::findOrFail($this->centro->tipo_centro_id);
        $tipo->tiposSlot()->sync([$this->slotEntrevista->id, $this->descanso->id, $trabajoPropio->id]);
        $tipo->update(['tipo_slot_resto_id' => $trabajoPropio->id]);

        $this->cuadrante = $this->cuadrante(Carbon::parse(self::LUNES));
        foreach ([self::LUNES, self::HOY, self::MIERCOLES, self::JUEVES] as $fecha) {
            LineaCuadrante::create([
                'cuadrante_mes_id' => $this->cuadrante->id, 'usuario_id' => $this->tsr->id, 'centro_id' => $this->centro->id,
                'fecha' => $fecha, 'franjas' => [['tipo' => 'atencion', 'inicio' => '09:00', 'fin' => '14:00']], 'anulada' => false,
            ]);
        }
        app(SlotMaterializadorService::class)->materializar($this->cuadrante);
        $this->ajustar('10:15', 15);
        Carbon::setTestNow(self::HOY.' 08:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function ajustar(string $hora, int $duracion): void
    {
        app(AjusteCuadranteService::class)->crear($this->cuadrante, $this->tsr, $this->descanso, [1, 2, 3, 4], $hora, $duracion, $this->supervisor);
    }

    private function ausencia(string $desde = self::LUNES, string $hasta = self::JUEVES): ExcepcionProfesional
    {
        return ExcepcionProfesional::create([
            'usuario_id' => $this->tsr->id, 'centro_id' => $this->centro->id, 'tipo' => 'vacaciones',
            'fecha_inicio' => $desde, 'fecha_fin' => $hasta, 'afecta_disponibilidad' => true,
            'origen' => 'manual', 'creado_por_id' => $this->supervisor->id,
        ]);
    }

    /** @return array<string, string> «hora inicio–fin» => «tipo de slot, estado» */
    private function huecos(string $fecha): array
    {
        return Slot::with('tipoSlot')->where('usuario_id', $this->tsr->id)->whereDate('fecha', $fecha)->orderBy('hora_inicio')->get()
            ->mapWithKeys(fn (Slot $s) => [substr((string) $s->hora_inicio, 0, 5).'–'.substr((string) $s->hora_fin, 0, 5) => "{$s->tipoSlot->nombre}, {$s->estado->value}"])
            ->all();
    }

    private function lineaDe(string $fecha): LineaCuadrante
    {
        return LineaCuadrante::where('usuario_id', $this->tsr->id)->whereDate('fecha', $fecha)->sole();
    }

    private function borrarComoSupervision(ExcepcionProfesional $ausencia): void
    {
        Livewire::actingAs($this->supervisor)->test(ExcepcionesSupervisorPage::class)->call('eliminar', $ausencia->id);
        $this->assertModelMissing($ausencia);
    }

    /** TF-AGS-43 — Vuelven la línea, los huecos libres (también los de urgencia) y los ajustes de hoy y los días siguientes. */
    #[Test]
    public function tf_ags_43_devuelve_hoy_y_los_dias_siguientes(): void
    {
        $dias = [self::HOY, self::MIERCOLES, self::JUEVES];
        $antes = array_map($this->huecos(...), $dias);
        $this->assertSame('Descanso, disponible', $antes[0]['10:15–10:30']);
        $this->assertContains('Entrevista, bloqueado_urgencia', $antes[0]);

        $ausencia = $this->ausencia();
        $this->assertSame(['anulado'], array_values(array_unique(array_map(fn (string $h) => explode(', ', $h)[1], $this->huecos(self::HOY)))));

        $this->borrarComoSupervision($ausencia);

        $this->assertSame($antes, array_map($this->huecos(...), $dias));
        foreach ($dias as $dia) {
            $this->assertFalse($this->lineaDe($dia)->anulada);
            $this->assertNull($this->lineaDe($dia)->excepcion_id);
        }
    }

    /** TF-AGS-44 — Lo mismo desde la vista del profesional. */
    #[Test]
    public function tf_ags_44_desde_la_vista_del_profesional(): void
    {
        $antes = $this->huecos(self::MIERCOLES);
        $ausencia = $this->ausencia();

        Livewire::actingAs($this->supervisor)
            ->test(ExcepcionesComponent::class, ['profesional' => $this->tsr, 'centro' => $this->centro])
            ->call('eliminar', $ausencia->id);

        $this->assertModelMissing($ausencia);
        $this->assertSame($antes, $this->huecos(self::MIERCOLES));
    }

    /** TF-AGS-45 — Los días pasados se quedan como están [negativo]. */
    #[Test]
    public function tf_ags_45_los_dias_pasados_no_cambian(): void
    {
        $ausencia = $this->ausencia();
        $antes = $this->huecos(self::LUNES);

        $this->borrarComoSupervision($ausencia);

        $this->assertTrue($this->lineaDe(self::LUNES)->anulada);
        $this->assertSame($antes, $this->huecos(self::LUNES));
    }

    /** TF-AGS-46 — Las citas canceladas siguen canceladas, y la reasignada, con quien la tiene [negativo]. */
    #[Test]
    public function tf_ags_46_las_citas_canceladas_no_vuelven(): void
    {
        $cancelada = $this->citaConfirmada($this->maria, $this->tsr, self::MIERCOLES, '11:00');
        $reasignada = $this->citaConfirmada($this->juan, $this->tsr, self::MIERCOLES, '12:00', $this->tipoInformacion);
        $ausencia = $this->ausencia();
        $destino = Slot::where('usuario_id', $this->tsr2->id)->where('estado', EstadoSlot::Disponible)->first()
            ?? Slot::factory()->create([
                'linea_cuadrante_id' => LineaCuadrante::create([
                    'cuadrante_mes_id' => $this->cuadrante->id, 'usuario_id' => $this->tsr2->id, 'centro_id' => $this->centro->id,
                    'fecha' => self::MIERCOLES, 'franjas' => [['inicio' => '09:00', 'fin' => '14:00']], 'anulada' => false,
                ])->id,
                'usuario_id' => $this->tsr2->id, 'centro_id' => $this->centro->id, 'tipo_slot_id' => $this->slotEntrevista->id,
                'fecha' => self::MIERCOLES, 'hora_inicio' => '12:00', 'hora_fin' => '12:30',
            ]);
        app(GestionAusenciaService::class)->reasignar($reasignada->fresh(), $destino, $this->supervisor->id, 'no_show_profesional');

        $this->borrarComoSupervision($ausencia);

        $this->assertSame(EstadoCita::Cancelada, $cancelada->fresh()->estado);
        $this->assertSame(Cita::MOTIVO_CANCELACION_EXCEPCION, $cancelada->fresh()->motivo_cancelacion);
        $this->assertSame([EstadoCita::Confirmada, $this->tsr2->id, $destino->id], [$reasignada->fresh()->estado, $reasignada->fresh()->profesional_id, $reasignada->fresh()->slot_id]);
        // Los huecos de esas citas no estaban libres: no se ofrecen
        $this->assertSame('Entrevista, reservado', $this->huecos(self::MIERCOLES)['11:00–11:30']);
        $this->assertSame('Entrevista, disponible', $this->huecos(self::MIERCOLES)['09:00–09:30']);
    }

    /** TF-AGS-47 — Un día cubierto por otra ausencia no vuelve hasta que se borra también la otra [negativo]. */
    #[Test]
    public function tf_ags_47_otra_ausencia_cubre_el_dia(): void
    {
        $antes = $this->huecos(self::MIERCOLES);
        $primera = $this->ausencia();
        $segunda = $this->ausencia(self::MIERCOLES, self::MIERCOLES);

        $this->borrarComoSupervision($primera);

        $this->assertFalse($this->lineaDe(self::HOY)->anulada);
        $this->assertFalse($this->lineaDe(self::JUEVES)->anulada);
        $this->assertTrue($this->lineaDe(self::MIERCOLES)->anulada);
        $this->assertNotContains('Entrevista, disponible', $this->huecos(self::MIERCOLES));

        $this->borrarComoSupervision($segunda);
        $this->assertFalse($this->lineaDe(self::MIERCOLES)->anulada);
        $this->assertSame($antes, $this->huecos(self::MIERCOLES));
    }

    /** TF-AGS-48 — Un ajuste y un evento añadidos durante la ausencia se aplican al volver, también hoy. */
    #[Test]
    public function tf_ags_48_ajustes_y_eventos_de_durante_la_ausencia(): void
    {
        $ausencia = $this->ausencia();
        $this->ajustar('12:00', 30);
        $evento = EventoAgenda::create([
            'centro_id' => $this->centro->id, 'tipo_evento' => 'reunion_equipo', 'titulo' => 'Reunión', 'fecha' => self::MIERCOLES,
            'hora_inicio' => '09:00', 'hora_fin' => '09:30', 'creado_por_id' => $this->supervisor->id,
        ]);
        app(BloqueoAgendaEventoService::class)->agregarProfesionales($evento, [$this->tsr->id]);

        $this->borrarComoSupervision($ausencia);

        $this->assertSame('Descanso, disponible', $this->huecos(self::HOY)['12:00–12:30']);
        $this->assertSame('Descanso, disponible', $this->huecos(self::JUEVES)['12:00–12:30']);
        $this->assertSame('Entrevista, bloqueado_evento', $this->huecos(self::MIERCOLES)['09:00–09:30']);
        $this->assertSame('Entrevista, disponible', $this->huecos(self::JUEVES)['09:00–09:30']);
    }
}
