<?php

namespace Modules\Agenda\Tests\Feature\AgendaCentro;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Agenda\Enums\CanalSolicitudCita;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Enums\EstadoSolicitudCita;
use Modules\Agenda\Enums\HerramientaCita;
use Modules\Agenda\Enums\ModalidadCita;
use Modules\Agenda\Enums\ModoAsignacionCita;
use Modules\Agenda\Enums\PedidoPor;
use Modules\Agenda\Livewire\Citas\AgendaCentroPage;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CitaEvento;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\SolicitudCita;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Agenda\Tests\Concerns\AgendaCentroTestSetup;
use Modules\Mensajes\Models\AlertaDestinatario;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Agenda del centro, grupo D: acciones desde la pantalla (TF-AGC-19 a 29). Todas pasan por
 * CitacionService; aquí se comprueba que la pantalla las ofrece cuando toca, que lo que manda
 * llega bien al servicio y que lo que el servicio o la policy rechazan no se hace.
 *
 * @see docs/instrucciones-cli/2026-12-agenda-centro.md
 */
class AccionesTest extends TestCase
{
    use AgendaCentroTestSetup;
    use RefreshDatabase;

    /** Lunes de la semana siguiente: todos los huecos de los profesionales están libres. */
    private const LUNES_SIGUIENTE = '2026-10-12';

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAgendaCentro();
    }

    /** TF-AGC-19 — Dar cita en un hueco: solicitud presencial, cita confirmada, slot reservado y evento. */
    #[Test]
    public function tf_agc_19_dar_cita_en_un_hueco(): void
    {
        $slot = $this->slotDe($this->tsr, self::LUNES_SIGUIENTE, '09:00');

        $this->pagina($this->consulta, self::LUNES_SIGUIENTE)
            ->call('elegirHueco', $slot->id)
            ->assertSet('panel', 'dar')
            ->call('elegirPersonaDar', $this->juan->id)
            ->set('dar.tipo_cita_id', (string) $this->tipoInformacion->id)
            ->call('confirmarDar')
            ->assertHasNoErrors()
            ->assertSet('panel', 'dada')
            ->assertSee('Abrir ficha');

        $cita = Cita::where('slot_id', $slot->id)->sole();
        $this->assertSame(EstadoCita::Confirmada, $cita->estado);
        $this->assertSame($this->juan->id, $cita->ciudadano_id);
        $this->assertSame(CanalSolicitudCita::Presencial, $cita->solicitud->canal);
        $this->assertSame(EstadoSlot::Reservado, $slot->fresh()->estado);
        $this->assertTrue(CitaEvento::where('cita_id', $cita->id)->exists());
    }

    /** TF-AGC-19 bis — Por teléfono: el canal queda en la solicitud (DS-2026-12-02-09). */
    #[Test]
    public function tf_agc_19_canal_telefono_en_la_solicitud(): void
    {
        $slot = $this->slotDe($this->tsr, self::LUNES_SIGUIENTE, '09:00');

        $this->darCita($this->consulta, $slot, $this->juan->id, $this->tipoInformacion, ['dar.canal' => 'telefonico'])
            ->assertHasNoErrors();

        $this->assertSame(CanalSolicitudCita::Telefonico, Cita::where('slot_id', $slot->id)->sole()->solicitud->canal);
    }

    /** TF-AGC-20 — Solo tipos compatibles con el tipo de slot; uno incompatible forzado se rechaza. [negativo] */
    #[Test]
    public function tf_agc_20_tipo_de_cita_compatible(): void
    {
        $taller = TipoCita::create([
            'codigo' => 'taller_grupal', 'nombre' => 'Taller grupal interno', 'etiqueta_publica' => 'Taller',
            'herramienta' => HerramientaCita::Atencion, 'modalidad_defecto' => ModalidadCita::Presencial,
            'requiere_historia_social' => false, 'activo' => true,
        ]);
        $taller->tiposSlot()->attach($this->slotGrupal);
        $slot = $this->slotDe($this->tsr, self::LUNES_SIGUIENTE, '09:00');

        $pagina = $this->pagina($this->consulta, self::LUNES_SIGUIENTE)->call('elegirHueco', $slot->id);
        $tipos = $this->instancia($pagina)->tiposDelHueco;
        $this->assertArrayHasKey($this->tipoInformacion->id, $tipos);
        $this->assertArrayNotHasKey($taller->id, $tipos);
        $this->assertSame('Entrevista', $tipos[$this->tipoSeguimiento->id], 'Etiqueta pública, nunca el nombre interno');

        $pagina->call('elegirPersonaDar', $this->juan->id)
            ->set('dar.tipo_cita_id', (string) $taller->id)
            ->call('confirmarDar')
            ->assertHasErrors('dar');

        $this->assertFalse(Cita::where('slot_id', $slot->id)->exists());
        $this->assertSame(EstadoSlot::Disponible, $slot->fresh()->estado);
    }

    /** TF-AGC-21 — Reserva de urgencias: ordinaria rechazada [negativo]; urgente, creada con aviso al supervisor. */
    #[Test]
    public function tf_agc_21_reserva_de_urgencias(): void
    {
        $slot = $this->slotDe($this->tsr, self::LUNES_SIGUIENTE, '13:00');
        $this->assertSame(EstadoSlot::BloqueadoUrgencia, $slot->estado);

        $pagina = $this->pagina($this->consulta, self::LUNES_SIGUIENTE)
            ->call('elegirHueco', $slot->id)
            ->assertSet('dar.urgencia', 'urgente')
            ->assertDontSeeHtml('value="ordinaria"')
            ->call('elegirPersonaDar', $this->juan->id)
            ->set('dar.tipo_cita_id', (string) $this->tipoInformacion->id)
            ->set('dar.urgencia', 'ordinaria')
            ->call('confirmarDar')
            ->assertHasErrors('dar');
        $this->assertFalse(Cita::where('slot_id', $slot->id)->exists());

        $pagina->set('dar.urgencia', 'urgente')
            ->call('confirmarDar')
            ->assertHasNoErrors()
            ->assertSet('panel', 'dada');

        $this->assertSame(EstadoSlot::Reservado, $slot->fresh()->estado);
        $this->assertTrue(AlertaDestinatario::where('usuario_id', $this->supervisor->id)
            ->whereHas('alerta', fn ($q) => $q->where('titulo', 'Slot de urgencia consumido'))->exists());
    }

    /** TF-AGC-22 — Solicitud pendiente (RN-AC-07): se ofrece citarla y no se crea otra. */
    #[Test]
    public function tf_agc_22_solicitud_pendiente(): void
    {
        $pendiente = app(SolicitudCitaService::class)->crear([
            'ciudadano_id' => $this->maria->id, 'centro_id' => $this->centro->id, 'tipo_cita_id' => $this->tipoSeguimiento->id,
            'urgencia' => 'ordinaria', 'destino' => 'referencia',
        ], $this->tsr);
        $solicitudes = SolicitudCita::where('ciudadano_id', $this->maria->id)->count();
        $slot = $this->slotDe($this->tsr, self::LUNES_SIGUIENTE, '09:00');

        $this->darCita($this->consulta, $slot, $this->maria->id, $this->tipoSeguimiento)
            ->assertSet('avisosVistos', true)
            ->assertSee('Citar esa solicitud')
            ->call('citarSolicitudExistente')
            ->assertHasNoErrors()
            ->assertSet('panel', 'dada');

        $this->assertSame(EstadoSolicitudCita::Citada, $pendiente->fresh()->estado);
        $this->assertSame($pendiente->id, Cita::where('slot_id', $slot->id)->sole()->solicitud_cita_id);
        $this->assertSame($solicitudes, SolicitudCita::where('ciudadano_id', $this->maria->id)->count());
    }

    /** TF-AGC-22 bis — En gestión por otra persona: solo se avisa (DS-2026-12-02-11). [negativo] */
    #[Test]
    public function tf_agc_22_en_gestion_por_otra_persona_solo_avisa(): void
    {
        $pendiente = app(SolicitudCitaService::class)->crear([
            'ciudadano_id' => $this->maria->id, 'centro_id' => $this->centro->id, 'tipo_cita_id' => $this->tipoSeguimiento->id,
            'urgencia' => 'ordinaria', 'destino' => 'referencia',
        ], $this->tsr);
        app(SolicitudCitaService::class)->tomar($pendiente, $this->supervisor);
        $slot = $this->slotDe($this->tsr, self::LUNES_SIGUIENTE, '09:00');

        $this->darCita($this->consulta, $slot, $this->maria->id, $this->tipoSeguimiento)
            ->assertSee('La está gestionando otra persona')
            ->assertDontSee('Citar esa solicitud')
            ->call('citarSolicitudExistente');

        $this->assertSame(EstadoSolicitudCita::EnGestion, $pendiente->fresh()->estado);
        $this->assertFalse(Cita::where('slot_id', $slot->id)->exists());
    }

    /** TF-AGC-23 — Con su referencia, modo `referencia`; con otra persona, aviso y `profesional_concreto`. */
    #[Test]
    public function tf_agc_23_modo_de_asignacion(): void
    {
        $conReferencia = $this->slotDe($this->tsr, self::LUNES_SIGUIENTE, '09:00');
        $this->darCita($this->consulta, $conReferencia, $this->maria->id, $this->tipoSeguimiento)
            ->assertHasNoErrors()
            ->assertSet('panel', 'dada');
        $this->assertSame(ModoAsignacionCita::Referencia, Cita::where('slot_id', $conReferencia->id)->sole()->modo_asignacion);

        $conOtra = $this->slotDe($this->tsr2, '2026-10-13', '09:00');
        $this->darCita($this->consulta, $conOtra, $this->maria->id, $this->tipoSeguimiento)
            ->assertSet('avisosVistos', true)
            ->assertSee('Su profesional de referencia es '.$this->tsr->nombreVisible())
            ->call('confirmarDar')
            ->assertHasNoErrors()
            ->assertSet('panel', 'dada');
        $this->assertSame(ModoAsignacionCita::ProfesionalConcreto, Cita::where('slot_id', $conOtra->id)->sole()->modo_asignacion);
    }

    /** TF-AGC-24 — Reprogramar con el modo mover: cita nueva enlazada, original reprogramada y su slot libre. */
    #[Test]
    public function tf_agc_24_reprogramar(): void
    {
        $destino = $this->slotDe($this->tsr, '2026-10-09', '11:00');
        $origen = $this->citaFutura->slot_id;

        $pagina = $this->pagina($this->consulta, self::LUNES)
            ->call('abrirCita', $this->citaFutura->id)
            ->call('empezarModoMover', $this->citaFutura->id)
            ->assertSet('moviendoCitaId', $this->citaFutura->id);
        $this->assertContains($destino->id, $this->instancia($pagina)->huecosResaltados);
        $this->assertNotContains($this->slotDe($this->tsr, '2026-10-08', '13:00')->id, $this->instancia($pagina)->huecosResaltados, 'La reserva de urgencias no admite una cita ordinaria');

        $pagina->call('elegirHueco', $destino->id)
            ->assertSet('panel', 'reprogramar')
            ->assertSet('mover.motivo', 'A solicitud del ciudadano')
            ->set('mover.pedido_por', 'centro')
            ->call('confirmarReprogramar')
            ->assertHasNoErrors()
            ->assertSet('moviendoCitaId', null);

        $nueva = Cita::where('slot_id', $destino->id)->where('estado', EstadoCita::Confirmada)->sole();
        $this->assertSame($this->citaFutura->id, $nueva->cita_anterior_id);
        $this->assertSame(EstadoCita::Reprogramada, $this->citaFutura->fresh()->estado);
        $this->assertSame(EstadoSlot::Disponible, Slot::find($origen)->estado);
        $this->assertTrue(CitaEvento::whereIn('cita_id', [$this->citaFutura->id, $nueva->id])->where('pedido_por', PedidoPor::Centro)->exists());
    }

    /** TF-AGC-24 bis — Un hueco no resaltado no se acepta como destino. [negativo] */
    #[Test]
    public function tf_agc_24_destino_no_compatible(): void
    {
        $urgencias = $this->slotDe($this->tsr, '2026-10-08', '13:00');

        $this->pagina($this->consulta, self::LUNES)
            ->call('empezarModoMover', $this->citaFutura->id)
            ->call('elegirHueco', $urgencias->id)
            ->assertHasErrors('mover')
            ->assertSet('destinoId', null);
    }

    /** TF-AGC-25 — Cancelar: sin motivo, no; con motivo, cancelada y slot libre; con la casilla, solicitud nueva enlazada. */
    #[Test]
    public function tf_agc_25_cancelar(): void
    {
        $slot = $this->citaFutura->slot_id;

        $pagina = $this->pagina($this->consulta, self::LUNES)
            ->call('abrirCita', $this->citaFutura->id)
            ->call('abrirCancelar', $this->citaFutura->id)
            ->assertSet('panel', 'cancelar')
            ->assertSet('cancelacion.abrir_solicitud', false)
            ->call('confirmarCancelar')
            ->assertHasErrors('cancelacion.motivo');
        $this->assertSame(EstadoCita::Confirmada, $this->citaFutura->fresh()->estado);

        $pagina->set('cancelacion.motivo', 'No puede venir esa semana')
            ->set('cancelacion.abrir_solicitud', true)
            ->call('confirmarCancelar')
            ->assertHasNoErrors()
            ->assertSet('panel', null);

        $cancelada = $this->citaFutura->fresh();
        $this->assertSame(EstadoCita::Cancelada, $cancelada->estado);
        $this->assertSame(PedidoPor::Ciudadano, $cancelada->pedido_por_cancelacion);
        $this->assertSame(EstadoSlot::Disponible, Slot::find($slot)->estado);
        $nueva = SolicitudCita::where('solicitud_anterior_id', $cancelada->solicitud_cita_id)->sole();
        $this->assertSame(EstadoSolicitudCita::Pendiente, $nueva->estado);
    }

    /** TF-AGC-26 — Las propias no (RN-05 bis): ni en el panel ni por petición directa; las de otra persona, sí. [negativo] */
    #[Test]
    public function tf_agc_26_las_propias_no(): void
    {
        $pagina = $this->pagina($this->auxiliar, '2026-10-09')->call('abrirCita', $this->citaPropiaAux->id);
        $detalle = $this->instancia($pagina)->detalleCita;
        $this->assertFalse($detalle['puede_reprogramar']);
        $this->assertFalse($detalle['puede_cancelar']);
        $pagina->assertDontSeeHtml('wire:click="empezarModoMover(')->assertDontSeeHtml('wire:click="abrirCancelar(');

        $pagina->call('empezarModoMover', $this->citaPropiaAux->id)
            ->assertHasErrors('cita')
            ->assertSet('moviendoCitaId', null)
            ->call('abrirCancelar', $this->citaPropiaAux->id)
            ->assertSet('panel', 'cita');

        // Petición directa, saltándose el panel: la rechaza la policy en el servicio
        $pagina->set('citaId', $this->citaPropiaAux->id)
            ->set('cancelacion.motivo', 'Intento directo')
            ->call('confirmarCancelar')
            ->assertHasErrors('cancelar');
        $pagina->set('moviendoCitaId', $this->citaPropiaAux->id)
            ->set('destinoId', $this->slotDe($this->auxiliar, self::LUNES_SIGUIENTE, '09:00')->id)
            ->call('confirmarReprogramar')
            ->assertHasErrors('reprogramar');
        $this->assertSame(EstadoCita::Confirmada, $this->citaPropiaAux->fresh()->estado);

        $ajena = $this->pagina($this->auxiliar, self::LUNES)->call('abrirCita', $this->citaFutura->id);
        $this->assertTrue($this->instancia($ajena)->detalleCita['puede_reprogramar']);
        $this->assertTrue($this->instancia($ajena)->detalleCita['puede_cancelar']);
    }

    /** TF-AGC-27 — Citas pasadas sin acciones; las peticiones directas se rechazan. [negativo] */
    #[Test]
    public function tf_agc_27_citas_pasadas(): void
    {
        $destino = $this->slotDe($this->tsr, self::LUNES_SIGUIENTE, '09:00');

        foreach ([$this->citaAtendida, $this->citaIncomparecencia, $this->citaPendienteCierre] as $cita) {
            $estado = $cita->fresh()->estado;
            $pagina = $this->pagina($this->consulta, self::LUNES)->call('abrirCita', $cita->id);
            $detalle = $this->instancia($pagina)->detalleCita;
            $this->assertFalse($detalle['puede_reprogramar']);
            $this->assertFalse($detalle['puede_cancelar']);

            $pagina->call('empezarModoMover', $cita->id)->assertHasErrors('cita');
            $pagina->set('cancelacion.motivo', 'Intento directo')->call('confirmarCancelar')->assertHasErrors('cancelar');
            $pagina->set('moviendoCitaId', $cita->id)->set('destinoId', $destino->id)->call('confirmarReprogramar')->assertHasErrors('reprogramar');

            $this->assertSame($estado, $cita->fresh()->estado);
        }
        $this->assertSame(EstadoSlot::Disponible, $destino->fresh()->estado);
    }

    /** TF-AGC-28 — Concurrencia (RN-AC-08): el hueco se ocupa con el panel abierto; mensaje y sin segunda cita. */
    #[Test]
    public function tf_agc_28_concurrencia(): void
    {
        $slot = $this->slotDe($this->tsr, self::LUNES_SIGUIENTE, '09:00');

        $pagina = $this->pagina($this->consulta, self::LUNES_SIGUIENTE)
            ->call('elegirHueco', $slot->id)
            ->call('elegirPersonaDar', $this->juan->id)
            ->set('dar.tipo_cita_id', (string) $this->tipoInformacion->id);

        // Otra sesión se adelanta
        $this->citaConfirmada($this->maria, $this->tsr, self::LUNES_SIGUIENTE, '09:00');

        $pagina->call('confirmarDar')->assertHasErrors('dar');
        $this->assertSame(AgendaCentroPage::MENSAJE_HUECO_OCUPADO, $pagina->errors()->first('dar'));
        $pagina->assertSee('Este hueco acaba de ocuparse. La agenda se ha actualizado.');
        $this->assertSame(1, Cita::where('slot_id', $slot->id)->count());
    }

    /** TF-AGC-29 — Buscador de citas: las de este centro con «Ver en la agenda»; las de otro, en lectura con su dirección. */
    #[Test]
    public function tf_agc_29_buscador_de_citas(): void
    {
        $lineaCiam = $this->linea($this->psiMulti, $this->ciamVallecas, '2026-10-13', [['inicio' => '09:00', 'fin' => '14:00']]);
        $slotCiam = Slot::create([
            'linea_cuadrante_id' => $lineaCiam->id, 'usuario_id' => $this->psiMulti->id, 'centro_id' => $this->ciamVallecas->id,
            'tipo_slot_id' => $this->slotEntrevista->id, 'fecha' => '2026-10-13', 'hora_inicio' => '10:00', 'hora_fin' => '10:45',
            'estado' => EstadoSlot::Reservado->value,
        ]);
        $citaCiam = Cita::factory()->create([
            'slot_id' => $slotCiam->id, 'ciudadano_id' => $this->maria->id, 'profesional_id' => $this->psiMulti->id,
            'tipo_slot_id' => $this->slotEntrevista->id, 'tipo_cita_id' => $this->tipoInformacion->id, 'modalidad' => ModalidadCita::Presencial->value,
            'centro_id' => $this->ciamVallecas->id, 'fecha' => '2026-10-13', 'hora_inicio' => '10:00', 'hora_fin' => '10:45',
        ]);

        $pagina = $this->pagina($this->consulta, self::LUNES)
            ->call('abrirBuscador')
            ->set('busquedaCitas', 'María')
            ->call('buscarCitas');

        $persona = collect($pagina->get('resultadosCitas'))->firstWhere('id', $this->maria->id);
        $this->assertNotNull($persona);
        $citas = collect($persona['citas'])->keyBy('id');
        $this->assertTrue($citas[$this->citaFutura->id]['de_este_centro']);
        $this->assertFalse($citas[$citaCiam->id]['de_este_centro']);
        $this->assertSame('CIAM Vallecas Prueba', $citas[$citaCiam->id]['centro']);
        $this->assertArrayNotHasKey($this->citaAtendida->id, $citas->all(), 'Solo las próximas');
        $pagina->assertSee('Ver en la agenda')->assertSee('CIAM Vallecas Prueba');

        $pagina->call('verCitaEnAgenda', $this->citaFutura->id)
            ->assertSet('vista', 'dia')
            ->assertSet('fecha', '2026-10-07')
            ->assertSet('panel', 'cita')
            ->assertSet('citaId', $this->citaFutura->id);

        // Una cita de otro centro no se abre en esta agenda
        $pagina->call('verCitaEnAgenda', $citaCiam->id)->assertNotFound();
    }

    // ------------------------------------------------------------------

    /**
     * @return Testable<AgendaCentroPage>
     */
    private function pagina(User $usuario, string $fecha): Testable
    {
        return Livewire::actingAs($usuario)
            ->withQueryParams(['fecha' => $fecha])
            ->test(AgendaCentroPage::class);
    }

    /**
     * @param array<string, string> $campos
     *
     * @return Testable<AgendaCentroPage>
     */
    private function darCita(User $usuario, Slot $slot, int $ciudadanoId, TipoCita $tipo, array $campos = []): Testable
    {
        $pagina = $this->pagina($usuario, $slot->fecha->toDateString())
            ->call('elegirHueco', $slot->id)
            ->call('elegirPersonaDar', $ciudadanoId)
            ->set('dar.tipo_cita_id', (string) $tipo->id);

        foreach ($campos as $campo => $valor) {
            $pagina->set($campo, $valor);
        }

        return $pagina->call('confirmarDar');
    }

    /**
     * @param Testable<AgendaCentroPage> $pagina
     */
    private function instancia(Testable $pagina): AgendaCentroPage
    {
        $this->assertInstanceOf(AgendaCentroPage::class, $instancia = $pagina->instance());

        return $instancia;
    }
}
