<?php

namespace Modules\Agenda\Tests\Feature\Bloqueantes;

use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use LogicException;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Enums\ModoAsignacionCita;
use Modules\Agenda\Enums\PedidoPor;
use Modules\Agenda\Livewire\Supervisor\CuadranteSupervisorPage;
use Modules\Agenda\Models\AjusteCuadrante;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoSlot;
use Modules\Agenda\Services\AjusteCuadranteService;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Agenda\Services\DisponibilidadService;
use Modules\Agenda\Services\RegeneracionRejillaService;
use Modules\Agenda\Services\SlotMaterializadorService;
use Modules\Agenda\Tests\Concerns\CitasTestSetup;
use Modules\Centro\Models\TipoCentro;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Fase 5 de los bloqueantes de la 1.0, paso 3: ajustes de la supervisión al cuadrante
 * (DS-2026-12-03-07 y 11).
 */
class AjustesCuadranteTest extends TestCase
{
    use CitasTestSetup;
    use RefreshDatabase;

    private const HOY = '2026-12-14';      // lunes

    private const MARTES = '2026-12-15';

    private const MIERCOLES = '2026-12-16';

    private TipoSlot $descanso;

    private TipoSlot $trabajoPropio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEscenarioCitas();
        Carbon::setTestNow(self::HOY.' 10:00');
        $this->configurarRejillaCitas($this->centro, $this->slotEntrevista, 30, 20);

        $this->descanso = TipoSlot::factory()->create(['nombre' => 'Descanso']);
        $this->trabajoPropio = TipoSlot::factory()->create(['nombre' => 'Trabajo propio']);
        $tipo = TipoCentro::findOrFail($this->centro->tipo_centro_id);
        $tipo->tiposSlot()->sync([$this->slotEntrevista->id, $this->descanso->id, $this->trabajoPropio->id]);
        $tipo->update(['tipo_slot_resto_id' => $this->trabajoPropio->id]);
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

    private function cuadranteDiciembre(): CuadranteMes
    {
        foreach ([self::HOY, self::MARTES, self::MIERCOLES] as $fecha) {
            $this->linea($fecha);
        }
        $cuadrante = $this->cuadrante(Carbon::parse(self::HOY));
        app(SlotMaterializadorService::class)->materializar($cuadrante);

        return $cuadrante;
    }

    /** @return array<string, string> «hora inicio–fin» => tipo de slot, del profesional ese día (sin los sustituidos) */
    private function huecos(string $fecha): array
    {
        return Slot::sinSustituidos()->with('tipoSlot')->where('usuario_id', $this->tsr->id)->whereDate('fecha', $fecha)->orderBy('hora_inicio')->get()
            ->mapWithKeys(fn (Slot $s) => [substr((string) $s->hora_inicio, 0, 5).'–'.substr((string) $s->hora_fin, 0, 5) => $s->tipoSlot->nombre])
            ->all();
    }

    /**
     * @param list<int> $dias
     *
     * @return array{ajuste: AjusteCuadrante, conflictos: Collection<int, Cita>}
     */
    private function ajustar(CuadranteMes $cuadrante, TipoSlot $tipo, array $dias, string $hora, int $duracion): array
    {
        return app(AjusteCuadranteService::class)->crear($cuadrante, $this->tsr, $tipo, $dias, $hora, $duracion, $this->supervisor);
    }

    /**
     * Un descanso de 15 min a las 10:15 los martes: el hueco de cita de las 10:00 se parte, y su
     * primer cuarto de hora pasa a trabajo propio. Los otros días y hoy no cambian.
     */
    #[Test]
    public function el_ajuste_sustituye_la_hora_y_el_resto_es_trabajo_propio(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $antesHoy = $this->huecos(self::HOY);

        $resultado = $this->ajustar($cuadrante, $this->descanso, [2], '10:15', 15);

        $this->assertCount(0, $resultado['conflictos']);
        $martes = $this->huecos(self::MARTES);
        $this->assertSame('Trabajo propio', $martes['10:00–10:15']);
        $this->assertSame('Descanso', $martes['10:15–10:30']);
        $this->assertArrayNotHasKey('10:00–10:30', $martes);
        $this->assertSame('Entrevista', $martes['10:30–11:00']);
        $this->assertCount(11, $martes);

        $this->assertCount(10, $this->huecos(self::MIERCOLES));
        $this->assertSame($antesHoy, $this->huecos(self::HOY));

        // Aplicarlo otra vez no cambia nada
        app(AjusteCuadranteService::class)->aplicarCuadrante($cuadrante);
        $this->assertSame($martes, $this->huecos(self::MARTES));
    }

    /** Una cita confirmada en esa hora se queda: ese día no se aplica y se devuelve para reprogramarla. */
    #[Test]
    public function la_cita_se_queda_y_se_avisa(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $cita = $this->citaConfirmada($this->maria, $this->tsr, self::MARTES, '11:00');

        $resultado = $this->ajustar($cuadrante, $this->descanso, [2, 3], '11:00', 30);

        $this->assertSame([$cita->id], $resultado['conflictos']->pluck('id')->all());
        $this->assertSame('Entrevista', $this->huecos(self::MARTES)['11:00–11:30']);
        $this->assertSame($cita->slot_id, Slot::find($cita->slot_id)?->id);
        $this->assertSame('Descanso', $this->huecos(self::MIERCOLES)['11:00–11:30']);
    }

    /** TF-BLQ-46 — Solo con los tipos de slot del tipo de centro [negativo]. */
    #[Test]
    public function tf_blq_46_solo_tipos_del_tipo_de_centro(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $ajeno = TipoSlot::factory()->create(['nombre' => 'Mesa de trabajo']);

        try {
            $this->ajustar($cuadrante, $ajeno, [2], '10:00', 30);
            $this->fail('Se ha ajustado con un tipo de slot que el tipo de centro no permite');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Mesa de trabajo', $e->getMessage());
        }

        $this->assertSame(0, AjusteCuadrante::count());
        $this->assertCount(10, $this->huecos(self::MARTES));
    }

    /** Ni fuera de la jornada ni solapado con otro ajuste [negativo]. */
    #[Test]
    public function rechaza_solapes_entre_ajustes(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $this->ajustar($cuadrante, $this->descanso, [2], '10:00', 30);

        $this->expectException(DomainException::class);
        $this->ajustar($cuadrante, $this->trabajoPropio, [1, 2], '10:15', 60);
    }

    /** Solo la supervisión del centro ajusta su cuadrante [negativo]. */
    #[Test]
    public function solo_la_supervision_del_centro(): void
    {
        $cuadrante = $this->cuadranteDiciembre();

        $this->expectException(AuthorizationException::class);
        app(AjusteCuadranteService::class)->crear($cuadrante, $this->tsr, $this->descanso, [2], '10:00', 30, $this->tsr);
    }

    /** Quitar el ajuste devuelve la rejilla de citas desde mañana; el ajuste queda de baja. */
    #[Test]
    public function quitar_el_ajuste_devuelve_las_citas(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $ajuste = $this->ajustar($cuadrante, $this->descanso, [2], '10:15', 15)['ajuste'];

        app(AjusteCuadranteService::class)->retirar($ajuste, $this->supervisor);

        $martes = $this->huecos(self::MARTES);
        $this->assertSame('Entrevista', $martes['10:00–10:30']);
        $this->assertCount(10, $martes);
        $this->assertSoftDeleted($ajuste);
    }

    /** Los ajustes pasan al cuadrante del mes siguiente de los profesionales que siguen en él. */
    #[Test]
    public function los_ajustes_pasan_al_mes_siguiente(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $this->ajustar($cuadrante, $this->descanso, [2], '10:15', 15);

        $this->linea('2027-01-05');
        $enero = $this->cuadrante(Carbon::parse('2027-01-05'));
        $servicio = app(AjusteCuadranteService::class);

        $this->assertSame(1, $servicio->copiarDelMesAnterior($enero));
        $this->assertSame(0, $servicio->copiarDelMesAnterior($enero), 'Copiar otra vez no duplica');

        app(SlotMaterializadorService::class)->materializar($enero);
        $servicio->aplicarCuadrante($enero);
        $this->assertSame('Descanso', $this->huecos('2027-01-05')['10:15–10:30']);
    }

    /**
     * TF-LH1-21 — Al cancelar la cita que lo impedía, el ajuste se aplica ese día: el hueco de la
     * cita queda sustituido y la cita conserva su hueco, su hora y su profesional.
     */
    #[Test]
    public function tf_lh1_21_al_cancelar_la_cita_se_aplica_el_ajuste(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $cita = $this->citaConfirmada($this->maria, $this->tsr, self::MARTES, '11:00');
        $this->ajustar($cuadrante, $this->descanso, [2], '11:15', 15);
        $this->assertArrayNotHasKey('11:15–11:30', $this->huecos(self::MARTES));

        app(CitacionService::class)->cancelar($cita, PedidoPor::Ciudadano, 'No puede venir', $this->consulta);

        $this->assertSame(EstadoSlot::SustituidoAjuste, Slot::findOrFail($cita->slot_id)->estado);
        $martes = $this->huecos(self::MARTES);
        $this->assertSame('Trabajo propio', $martes['11:00–11:15']);
        $this->assertSame('Descanso', $martes['11:15–11:30']);
        $this->assertCount(11, $martes);

        $despues = $cita->fresh();
        $this->assertSame(EstadoCita::Cancelada, $despues->estado);
        $this->assertSame([$cita->slot_id, $this->tsr->id, '11:00:00'], [$despues->slot_id, $despues->profesional_id, $despues->hora_inicio]);
    }

    /** TF-LH1-22 — Lo mismo al reprogramar; si la cita nueva cae en la hora del ajuste, sigue sin aplicarse [negativo]. */
    #[Test]
    public function tf_lh1_22_al_reprogramar_se_aplica_el_ajuste(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $cita = $this->citaConfirmada($this->maria, $this->tsr, self::MARTES, '11:00');
        $this->ajustar($cuadrante, $this->descanso, [2], '11:00', 60);
        $citacion = app(CitacionService::class);

        $segunda = $citacion->reprogramar($cita, $this->slotDe($this->tsr, self::MARTES, '11:30'), PedidoPor::Ciudadano, 'Más tarde', $this->consulta);
        $this->assertSame('Entrevista', $this->huecos(self::MARTES)['11:00–11:30']);

        $citacion->reprogramar($segunda, $this->slotDe($this->tsr, self::MIERCOLES, '10:00'), PedidoPor::Ciudadano, 'Otro día', $this->consulta);

        $this->assertSame('Descanso', $this->huecos(self::MARTES)['11:00–12:00']);
        $this->assertCount(9, $this->huecos(self::MARTES));
        foreach ([$cita, $segunda] as $movida) {
            $this->assertSame(EstadoCita::Reprogramada, $movida->fresh()->estado);
            $this->assertSame(EstadoSlot::SustituidoAjuste, Slot::findOrFail($movida->slot_id)->estado);
        }

        // Repetir no duplica: ni liberar otra vez, ni reaplicar, ni regenerar la rejilla
        $antes = $this->huecos(self::MARTES);
        $total = Slot::count();
        app(AjusteCuadranteService::class)->reaplicarTrasLiberar($cita->fresh());
        app(AjusteCuadranteService::class)->aplicarCuadrante($cuadrante);
        $this->assertSame($total, Slot::count());
        app(RegeneracionRejillaService::class)->regenerar(false);
        $this->assertSame($antes, $this->huecos(self::MARTES));
        $this->assertSame($cita->slot_id, $cita->fresh()?->slot_id);
    }

    /** TF-LH1-22 — El día en curso no cambia: el hueco vuelve a quedar libre [negativo]. */
    #[Test]
    public function tf_lh1_22_el_dia_en_curso_no_cambia(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $cita = $this->citaConfirmada($this->maria, $this->tsr, self::MARTES, '11:00');
        $this->ajustar($cuadrante, $this->descanso, [2], '11:00', 30);

        Carbon::setTestNow(self::MARTES.' 09:00');
        app(CitacionService::class)->cancelar($cita, PedidoPor::Ciudadano, 'No puede venir', $this->consulta);

        $this->assertSame(EstadoSlot::Disponible, Slot::findOrFail($cita->slot_id)->estado);
        $this->assertSame('Entrevista', $this->huecos(self::MARTES)['11:00–11:30']);
    }

    /** TF-LH1-23 — Un hueco sustituido no se ofrece, no se puede citar y no cuenta como ocupado [negativo]. */
    #[Test]
    public function tf_lh1_23_el_hueco_sustituido_no_se_ofrece_ni_ocupa(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $cita = $this->citaConfirmada($this->maria, $this->tsr, self::MARTES, '11:00');
        $ajuste = $this->ajustar($cuadrante, $this->descanso, [2], '11:00', 30)['ajuste'];
        app(CitacionService::class)->cancelar($cita, PedidoPor::Ciudadano, 'No puede venir', $this->consulta);

        $ofrecidos = app(DisponibilidadService::class)->obtenerSlotsDe(null, $this->centro->id, [$this->slotEntrevista->id], Carbon::parse(self::MARTES), Carbon::parse(self::MARTES), true);
        $this->assertNotEmpty($ofrecidos);
        $this->assertNotContains($cita->slot_id, $ofrecidos->pluck('id')->all());

        try {
            app(CitacionService::class)->citarDirecto([
                'ciudadano_id' => $this->maria->id, 'centro_id' => $this->centro->id, 'tipo_cita_id' => $this->tipoSeguimiento->id,
                'urgencia' => 'ordinaria', 'destino' => 'profesional_concreto', 'profesional_destino_id' => $this->tsr->id,
            ], Slot::findOrFail($cita->slot_id), ModoAsignacionCita::ProfesionalConcreto, $this->consulta);
            $this->fail('Se ha dado una cita en un hueco sustituido');
        } catch (LogicException $e) {
            $this->assertStringContainsString('ya no está libre', $e->getMessage());
        }

        // Al retirar el ajuste, la rejilla vuelve a ocupar esa hora y la cita anulada conserva su hueco
        app(AjusteCuadranteService::class)->retirar($ajuste, $this->supervisor);
        $this->assertSame('Entrevista', $this->huecos(self::MARTES)['11:00–11:30']);
        $this->assertCount(10, $this->huecos(self::MARTES));
        $this->assertSame(EstadoSlot::SustituidoAjuste, Slot::findOrFail($cita->fresh()->slot_id)->estado);
    }

    /**
     * TF-LH1-23 — Dos citas que impiden el mismo ajuste: solo se aplica al liberar la última, una vez,
     * y cada liberación bloquea la línea del profesional ese día antes de mirar los huecos.
     */
    #[Test]
    public function tf_lh1_23_dos_liberaciones_no_duplican_huecos(): void
    {
        $cuadrante = $this->cuadranteDiciembre();
        $primera = $this->citaConfirmada($this->maria, $this->tsr, self::MARTES, '11:00');
        $segunda = $this->citaConfirmada($this->maria, $this->tsr, self::MARTES, '11:30');
        $this->ajustar($cuadrante, $this->descanso, [2], '11:00', 60);

        $bloqueos = [];
        DB::listen(function ($consulta) use (&$bloqueos): void {
            if (preg_match('/from "(lineas_cuadrante|slots)".*for update$/', $consulta->sql, $m) === 1) {
                $bloqueos[] = $m[1];
            }
        });

        app(CitacionService::class)->cancelar($primera, PedidoPor::Ciudadano, 'No puede venir', $this->consulta);
        $this->assertArrayNotHasKey('11:00–12:00', $this->huecos(self::MARTES));
        app(CitacionService::class)->cancelar($segunda, PedidoPor::Ciudadano, 'No puede venir', $this->consulta);
        app(AjusteCuadranteService::class)->reaplicarTrasLiberar($primera->fresh());

        $this->assertSame(['lineas_cuadrante', 'slots'], array_slice($bloqueos, 0, 2));
        $this->assertSame('Descanso', $this->huecos(self::MARTES)['11:00–12:00']);
        $this->assertSame(1, Slot::whereDate('fecha', self::MARTES)->where('tipo_slot_id', $this->descanso->id)->count());
        $this->assertSame(2, Slot::whereDate('fecha', self::MARTES)->where('estado', EstadoSlot::SustituidoAjuste)->count());
    }

    /** Desde la pantalla del cuadrante: añade el ajuste y lista las citas en conflicto. */
    #[Test]
    public function desde_la_pantalla_del_cuadrante(): void
    {
        $this->cuadranteDiciembre();
        $this->citaConfirmada($this->maria, $this->tsr, self::MARTES, '11:00');

        Livewire::actingAs($this->supervisor)->test(CuadranteSupervisorPage::class)
            ->assertSee('Ajustes del cuadrante')
            ->set('ajusteUsuarioId', $this->tsr->id)
            ->set('ajusteTipoSlotId', $this->descanso->id)
            ->set('ajusteDias', [2])
            ->set('ajusteHora', '11:00')
            ->set('ajusteDuracion', 30)
            ->call('anadirAjuste')
            ->assertSet('errorAjuste', null)
            ->assertSee('15/12 11:00')
            ->assertSee('M 11:00–11:30');

        // Quien no supervisa el centro no ve los ajustes
        Livewire::actingAs($this->tsr)->test(CuadranteSupervisorPage::class)
            ->assertDontSee('Ajustes del cuadrante');
    }
}
