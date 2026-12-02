<?php

namespace Modules\Comunitaria\Tests\Feature;

use App\Models\Ciudadano;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Comunitaria\Data\DatosEventoComunitario;
use Modules\Comunitaria\Data\PreparacionReunion;
use Modules\Comunitaria\Data\ResultadoAgenda;
use Modules\Comunitaria\Http\Livewire\ReunionPage;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Services\ReunionComunitariaService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use Modules\Mensajes\Models\Alerta;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo D — Reuniones comunitarias y agenda (TF-COM-18 a 30) y contenido de la reunión: objetivos,
 * orden del día y acta (TF-COM-49 a 52, petición del desarrollador del 1 dic, DS-2026-12-01-19).
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md
 */
class ReunionesTest extends TestCase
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

    /** TF-COM-18 — Reunión en el centro con dos profesionales: evento dinamizador, slots de las dos bloqueados, sin desplazamiento, avisos. */
    #[Test]
    public function tf_com_18_reunion_en_el_centro_con_dos_profesionales(): void
    {
        $resultado = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion([
            'profesional_ids' => [$this->psicologaVallecas->id, $this->abogadaVallecas->id],
        ]), $this->directoraVallecas);

        $evento = $resultado->evento->fresh();
        $this->assertSame('dinamizadora', $evento->categoria);
        $this->assertSame('programado', $evento->estado);
        $this->assertSame([0, 0], [$evento->desplazamiento_ida_min, $evento->desplazamiento_vuelta_min]);

        foreach ([$this->psicologaVallecas, $this->abogadaVallecas] as $profesional) {
            $this->assertSame(['12:00', '12:30'], $this->horasEn($profesional, '2026-12-15', EstadoSlot::BloqueadoEvento));
            $this->assertTrue(Alerta::where('origen_type', EventoAgenda::class)->where('origen_id', $evento->id)->where('destinatario_usuario_id', $profesional->id)->exists());
        }
    }

    /** TF-COM-19 — Externa con el desplazamiento del centro (30 / 30): bloqueo de 10:30 a 12:30 y dirección del espacio. */
    #[Test]
    public function tf_com_19_externa_con_desplazamiento_del_centro(): void
    {
        $evento = $this->reunionExterna()->evento->fresh();

        $this->assertSame([30, 30], [$evento->desplazamiento_ida_min, $evento->desplazamiento_vuelta_min]);
        $this->assertSame('C/ Mesa 3', $evento->ubicacion_externa);
        // 10:30 es la cita: su slot sigue reservado; el resto de la franja se bloquea
        $this->assertSame(['11:00', '11:30', '12:00'], $this->horasEn($this->psicologaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento));
        $this->assertSame(['11:00', '11:30', '12:00'], array_values(array_intersect(['10:30', '11:00', '11:30', '12:00'], $this->horasEn($this->psicologaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento))));
    }

    /** TF-COM-20 — Desplazamiento del vínculo (20 / 25): franja de 9:40 a 11:25, se bloquean los slots que solapan (9:30–11:30). */
    #[Test]
    public function tf_com_20_desplazamiento_del_vinculo(): void
    {
        $evento = $this->servicio()->programar($this->vinculoSalud, $this->datosReunion([
            'tipo_evento' => 'coordinacion_entidad', 'fecha' => '2026-12-16', 'hora_inicio' => '10:00', 'hora_fin' => '11:00', 'modalidad' => 'externa',
        ]), $this->directoraVallecas)->evento->fresh();

        $this->assertSame([20, 25], [$evento->desplazamiento_ida_min, $evento->desplazamiento_vuelta_min]);
        $this->assertSame('C/ Ejemplo 1', $evento->ubicacion_externa);
        $this->assertSame(['09:30', '10:00', '10:30', '11:00'], $this->horasEn($this->psicologaVallecas, '2026-12-16', EstadoSlot::BloqueadoEvento));
    }

    /** TF-COM-21 — Desplazamiento editado: se usa el que pone la supervisión. */
    #[Test]
    public function tf_com_21_desplazamiento_editado(): void
    {
        $evento = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion([
            'modalidad' => 'externa', 'desplazamiento_ida_min' => 0, 'desplazamiento_vuelta_min' => 45,
        ]), $this->directoraVallecas)->evento->fresh();

        $this->assertSame([0, 45], [$evento->desplazamiento_ida_min, $evento->desplazamiento_vuelta_min]);
        $this->assertSame(['12:00', '12:30', '13:00', '13:30'], $this->horasEn($this->psicologaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento));
    }

    /** TF-COM-22 — En línea: el desplazamiento se guarda 0 / 0 y nunca bloquea fuera de la hora. [negativo] */
    #[Test]
    public function tf_com_22_en_linea_sin_desplazamiento(): void
    {
        $evento = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion([
            'modalidad' => 'en_linea', 'desplazamiento_ida_min' => 30, 'desplazamiento_vuelta_min' => 30,
        ]), $this->directoraVallecas)->evento->fresh();

        $this->assertSame([0, 0], [$evento->desplazamiento_ida_min, $evento->desplazamiento_vuelta_min]);
        $this->assertSame(['12:00', '12:30'], $this->horasEn($this->psicologaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento));

        // También en el modelo, aunque se escriba a mano
        $evento->update(['desplazamiento_ida_min' => 30]);
        $this->assertSame(0, $evento->fresh()->desplazamiento_ida_min);
    }

    /** TF-COM-23 — Citas afectadas: la previsualización y el resultado listan la cita, que sigue confirmada y con su slot reservado. */
    #[Test]
    public function tf_com_23_citas_afectadas(): void
    {
        $previa = $this->servicio()->previsualizar($this->vinculoMesa, $this->datosExterna(), $this->directoraVallecas);
        $this->assertSame([$this->cita1030->id], $previa[$this->psicologaVallecas->id]->pluck('id')->all());
        $this->assertSame(0, EventoAgenda::count(), 'Previsualizar no guarda nada');

        $resultado = $this->reunionExterna();
        $this->assertSame([$this->cita1030->id], $resultado->citasAfectadas[$this->psicologaVallecas->id]->pluck('id')->all());
        $this->assertSame(EstadoCita::Confirmada, $this->cita1030->fresh()->estado);
        $this->assertSame(EstadoSlot::Reservado, $this->slotDe($this->psicologaVallecas, '2026-12-15', '10:30')->estado);
    }

    /** TF-COM-24 — Solo la supervisión programa. [negativo] */
    #[Test]
    public function tf_com_24_solo_supervision_programa(): void
    {
        foreach ([$this->psicologaVallecas, $this->auxVallecas] as $usuario) {
            try {
                $this->servicio()->programar($this->vinculoMesa, $this->datosReunion(), $usuario);
                $this->fail("{$usuario->email} no debía poder programar");
            } catch (AuthorizationException) {
            }
        }
        $this->assertSame(0, ReunionComunitaria::count());
    }

    /** TF-COM-25 — Convocados del centro: alguien de otro centro, o nadie, se rechaza. [negativo] */
    #[Test]
    public function tf_com_25_convocados_del_centro(): void
    {
        foreach ([[$this->tsNorte->id], []] as $ids) {
            try {
                $this->servicio()->programar($this->vinculoMesa, $this->datosReunion(['profesional_ids' => $ids]), $this->directoraVallecas);
                $this->fail('Debía rechazarse');
            } catch (DomainException) {
            }
        }
        $this->assertSame(0, EventoAgenda::count());
    }

    /** TF-COM-26 — Modificar: mover a 13:00–14:00 y quitar a la abogada libera, bloquea y avisa. */
    #[Test]
    public function tf_com_26_modificar(): void
    {
        $reunion = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion([
            'profesional_ids' => [$this->psicologaVallecas->id, $this->abogadaVallecas->id],
        ]), $this->directoraVallecas)->registro;

        $this->servicio()->modificar($reunion, $this->datosReunion(['hora_inicio' => '13:00', 'hora_fin' => '14:00']), $this->directoraVallecas);

        $this->assertSame(['13:00', '13:30'], $this->horasEn($this->psicologaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento));
        $this->assertSame([], $this->horasEn($this->abogadaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento));
        $avisos = Alerta::where('origen_type', EventoAgenda::class)->where('origen_id', $reunion->evento_agenda_id);
        $this->assertTrue((clone $avisos)->where('destinatario_usuario_id', $this->abogadaVallecas->id)->where('titulo', 'Ya no estás convocado/a')->exists());
        $this->assertTrue((clone $avisos)->where('destinatario_usuario_id', $this->psicologaVallecas->id)->where('titulo', 'Cambio de fecha u hora')->exists());
    }

    /** TF-COM-27 — Liberación con solape: cancelar la reunión no libera lo que cubre otro evento interno. [negativo] */
    #[Test]
    public function tf_com_27_liberacion_con_solape(): void
    {
        $interno = EventoAgenda::create([
            'centro_id' => $this->ciamVallecas->id, 'tipo_evento' => 'reunion_equipo', 'titulo' => 'Equipo',
            'fecha' => '2026-12-15', 'hora_inicio' => '12:00', 'hora_fin' => '12:30', 'creado_por_id' => $this->directoraVallecas->id,
        ]);
        app(BloqueoAgendaEventoService::class)->agregarProfesionales($interno, [$this->psicologaVallecas->id]);
        $reunion = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion(), $this->directoraVallecas)->registro;

        $this->servicio()->cancelar($reunion, 'Se aplaza', $this->directoraVallecas);

        $this->assertSame(['12:00'], $this->horasEn($this->psicologaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento));
        $this->assertSame(EstadoSlot::Disponible, $this->slotDe($this->psicologaVallecas, '2026-12-15', '12:30')->estado);
    }

    /** TF-COM-28 — Cancelar: sin motivo se rechaza; con motivo, evento cancelado, slots y desplazamiento liberados, avisos. */
    #[Test]
    public function tf_com_28_cancelar(): void
    {
        $reunion = $this->reunionExterna()->registro;

        try {
            $this->servicio()->cancelar($reunion, '  ', $this->directoraVallecas);
            $this->fail('Sin motivo debía rechazarse');
        } catch (DomainException) {
        }

        $this->servicio()->cancelar($reunion, 'La mesa se suspende', $this->directoraVallecas);

        $this->assertSame(EstadoEvento::Cancelado->value, $reunion->evento->fresh()->estado);
        $this->assertSame([], $this->horasEn($this->psicologaVallecas, '2026-12-15', EstadoSlot::BloqueadoEvento));
        $this->assertTrue(Alerta::where('origen_id', $reunion->evento_agenda_id)->where('titulo', 'Cancelación')->where('destinatario_usuario_id', $this->psicologaVallecas->id)->exists());
    }

    /** TF-COM-29 — Cierre por una convocada, corrección después; la no convocada y una reunión futura, no. [negativo] */
    #[Test]
    public function tf_com_29_cierre_por_un_convocado(): void
    {
        $reunion = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion([
            'profesional_ids' => [$this->psicologaVallecas->id, $this->abogadaVallecas->id],
        ]), $this->directoraVallecas)->registro;

        // Futura: no se cierra
        try {
            $this->servicio()->cerrar($reunion, 'Notas', 'Acuerdos', [], $this->abogadaVallecas);
            $this->fail('Una reunión futura no se cierra');
        } catch (DomainException) {
        }

        Carbon::setTestNow('2026-12-15 13:30');

        try {
            $this->servicio()->cerrar($reunion, 'Notas', 'Acuerdos', [], $this->auxVallecas);
            $this->fail('La no convocada no cierra');
        } catch (AuthorizationException) {
        }

        $this->servicio()->cerrar($reunion, 'Se revisa el protocolo', 'Preparar una jornada', [$this->contactoMesa->id], $this->abogadaVallecas);
        $reunion->refresh();
        $this->assertSame(EstadoEvento::Celebrado->value, $reunion->evento->estado);
        $this->assertSame($this->abogadaVallecas->id, $reunion->cerrada_por_id);
        $this->assertNotNull($reunion->cerrada_en);
        $this->assertSame([$this->contactoMesa->id], $reunion->contactosAsistentes()->allRelatedIds()->all());

        $this->servicio()->corregirCierre($reunion, 'Se revisa el protocolo', 'Preparar una jornada en marzo', [$this->contactoMesa->id], $this->abogadaVallecas);
        $this->assertSame('Preparar una jornada en marzo', $reunion->fresh()->acuerdos);
        $this->assertTrue($reunion->versiones()->exists(), 'La corrección queda versionada');
    }

    /** TF-COM-30 — Sin ciudadanos en un evento dinamizador (modelo y servicio). [negativo] */
    #[Test]
    public function tf_com_30_sin_ciudadanos(): void
    {
        $evento = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion(), $this->directoraVallecas)->evento;

        $this->expectException(DomainException::class);
        $evento->ciudadanos()->attach(Ciudadano::factory()->create()->id);
    }

    /** TF-COM-49 — Programar con objetivos y orden del día los guarda; sin ellos, quedan vacíos. */
    #[Test]
    public function tf_com_49_programar_con_objetivos_y_orden_del_dia(): void
    {
        $reunion = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion(), $this->directoraVallecas,
            new PreparacionReunion('Acordar el calendario de 2027', "1. Bienvenida\n2. Calendario"))->registro->fresh();

        $this->assertSame('Acordar el calendario de 2027', $reunion->objetivos);
        $this->assertSame("1. Bienvenida\n2. Calendario", $reunion->orden_del_dia);
        $this->assertNull($reunion->acta);

        $sin = $this->servicio()->programar($this->vinculoSalud, $this->datosReunion(['tipo_evento' => 'coordinacion_entidad', 'hora_inicio' => '16:00', 'hora_fin' => '17:00']), $this->directoraVallecas)->registro->fresh();
        $this->assertNull($sin->objetivos);
        $this->assertNull($sin->orden_del_dia);
    }

    /** TF-COM-50 — La supervisión cambia objetivos y orden del día mientras está programada; sin preparación no se tocan; la convocada y la reunión celebrada, no. [negativo] */
    #[Test]
    public function tf_com_50_cambiar_objetivos_y_orden_del_dia(): void
    {
        $reunion = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion([
            'profesional_ids' => [$this->psicologaVallecas->id],
        ]), $this->directoraVallecas, new PreparacionReunion('Objetivo inicial', 'Orden inicial'))->registro;

        $this->servicio()->modificar($reunion, $this->datosReunion(['profesional_ids' => [$this->psicologaVallecas->id]]), $this->directoraVallecas, new PreparacionReunion('Objetivo nuevo', null));
        $this->assertSame('Objetivo nuevo', $reunion->fresh()->objetivos);
        $this->assertNull($reunion->fresh()->orden_del_dia, 'Vaciar el orden del día lo deja vacío');

        // Cambiar la hora sin preparación no toca el contenido
        $this->servicio()->modificar($reunion, $this->datosReunion(['profesional_ids' => [$this->psicologaVallecas->id], 'hora_inicio' => '13:00', 'hora_fin' => '14:00']), $this->directoraVallecas);
        $this->assertSame('Objetivo nuevo', $reunion->fresh()->objetivos);

        try {
            $this->servicio()->modificar($reunion, $this->datosReunion(['profesional_ids' => [$this->psicologaVallecas->id]]), $this->psicologaVallecas, new PreparacionReunion('Forzado', 'Forzado'));
            $this->fail('La convocada no cambia la preparación');
        } catch (AuthorizationException) {
        }

        Carbon::setTestNow('2026-12-15 14:30');
        $this->servicio()->cerrar($reunion->fresh(), null, null, [], $this->psicologaVallecas);

        try {
            $this->servicio()->modificar($reunion->fresh(), $this->datosReunion(['profesional_ids' => [$this->psicologaVallecas->id]]), $this->directoraVallecas, new PreparacionReunion('Después', 'Después'));
            $this->fail('Celebrada, la preparación ya no cambia');
        } catch (DomainException) {
        }

        $this->assertSame('Objetivo nuevo', $reunion->fresh()->objetivos);
    }

    /** TF-COM-51 — El acta se registra al cerrar y se corrige después, versionada; la no convocada no la escribe. [negativo] */
    #[Test]
    public function tf_com_51_acta_al_cerrar_y_corregir(): void
    {
        $reunion = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion([
            'profesional_ids' => [$this->psicologaVallecas->id],
        ]), $this->directoraVallecas)->registro;
        Carbon::setTestNow('2026-12-15 13:30');

        try {
            $this->servicio()->cerrar($reunion, null, null, [], $this->auxVallecas, 'Acta forzada');
            $this->fail('La no convocada no cierra ni escribe el acta');
        } catch (AuthorizationException) {
        }
        $this->assertNull($reunion->fresh()->acta);

        $this->servicio()->cerrar($reunion, 'Notas', 'Acuerdos', [], $this->psicologaVallecas, 'Asisten la Mesa y el CIAM. Se revisa el protocolo.');
        $this->assertSame('Asisten la Mesa y el CIAM. Se revisa el protocolo.', $reunion->fresh()->acta);

        $this->servicio()->corregirCierre($reunion->fresh(), 'Notas', 'Acuerdos', [], $this->psicologaVallecas, 'Acta corregida');
        $this->assertSame('Acta corregida', $reunion->fresh()->acta);
        $this->assertSame('Acuerdos', $reunion->fresh()->acuerdos);
        $this->assertTrue($reunion->versiones()->exists(), 'La corrección del acta queda versionada');
    }

    /** TF-COM-52 — En la pantalla: la supervisión escribe objetivos y orden del día, la convocada el acta al cerrar y la auxiliar lo lee todo sin formulario. */
    #[Test]
    public function tf_com_52_pantalla_de_la_reunion(): void
    {
        $reunion = $this->servicio()->programar($this->vinculoMesa, $this->datosReunion([
            'profesional_ids' => [$this->psicologaVallecas->id],
        ]), $this->directoraVallecas)->registro;

        Livewire::actingAs($this->directoraVallecas)->test(ReunionPage::class, ['reunion' => $reunion])
            ->set('editando', true)
            ->assertSee('Orden del día')
            ->set('objetivos', 'Acordar el calendario')
            ->set('ordenDelDia', 'Calendario de 2027')
            ->call('guardar')
            ->assertHasNoErrors();
        $this->assertSame('Acordar el calendario', $reunion->fresh()->objetivos);
        $this->assertSame('Calendario de 2027', $reunion->fresh()->orden_del_dia);

        Carbon::setTestNow('2026-12-15 13:30');
        Livewire::actingAs($this->psicologaVallecas)->test(ReunionPage::class, ['reunion' => $reunion->fresh()])
            ->assertSee('Acordar el calendario')
            ->assertSee('Calendario de 2027')
            ->set('acta', 'Se aprueba el calendario')
            ->call('cerrarReunion')
            ->assertHasNoErrors();
        $this->assertSame('Se aprueba el calendario', $reunion->fresh()->acta);

        Livewire::actingAs($this->auxVallecas)->test(ReunionPage::class, ['reunion' => $reunion->fresh()])
            ->assertSee('Acordar el calendario')
            ->assertSee('Calendario de 2027')
            ->assertSee('Se aprueba el calendario')
            ->assertDontSeeHtml('id="cierre-acta"');
    }

    /**
     * Servicio de reuniones.
     *
     * @return ReunionComunitariaService
     */
    private function servicio(): ReunionComunitariaService
    {
        return app(ReunionComunitariaService::class);
    }

    /**
     * Datos de la reunión externa de TF-COM-19.
     *
     * @return DatosEventoComunitario
     */
    private function datosExterna(): DatosEventoComunitario
    {
        return $this->datosReunion(['modalidad' => 'externa', 'hora_inicio' => '11:00', 'hora_fin' => '12:00']);
    }

    /**
     * Programa la reunión externa de TF-COM-19 con la psicóloga.
     *
     * @return ResultadoAgenda<ReunionComunitaria>
     */
    private function reunionExterna(): ResultadoAgenda
    {
        return $this->servicio()->programar($this->vinculoMesa, $this->datosExterna(), $this->directoraVallecas);
    }
}
