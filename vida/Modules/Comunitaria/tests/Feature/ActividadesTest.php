<?php

namespace Modules\Comunitaria\Tests\Feature;

use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Comunitaria\Data\ResultadoAgenda;
use Modules\Comunitaria\Enums\EstadoActividadComunitaria;
use Modules\Comunitaria\Enums\EstadoSesionComunitaria;
use Modules\Comunitaria\Models\ActividadComunitaria;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Models\SesionActividadComunitaria;
use Modules\Comunitaria\Models\VinculoComunitario;
use Modules\Comunitaria\Services\ActividadComunitariaService;
use Modules\Comunitaria\Services\ReunionComunitariaService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use Modules\Mensajes\Models\Alerta;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo E — Actividades comunitarias (TF-COM-31 a 39).
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md
 */
class ActividadesTest extends TestCase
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

    /** TF-COM-31 — Crear acordada desde la reunión celebrada: enlazada, sin agenda. */
    #[Test]
    public function tf_com_31_crear_acordada(): void
    {
        $reunion = $this->reunionCelebrada();

        $actividad = $this->crearActividad(['reunion_origen_id' => $reunion->id]);

        $this->assertSame(EstadoActividadComunitaria::Acordada, $actividad->estado);
        $this->assertSame($reunion->id, $actividad->reunion_origen_id);
        $this->assertSame(['poblacion_general'], $actividad->publicos());
        $this->assertEqualsCanonicalizing([$this->vinculoMesa->id, $this->vinculoSalud->id], $actividad->vinculos()->allRelatedIds()->all());
        $this->assertSame(1, EventoAgenda::count(), 'Solo el evento de la reunión: la actividad acordada no ocupa agenda');
    }

    /** TF-COM-32 — Sin público, sin vínculo o con un vínculo de otro centro se rechaza. [negativo] */
    #[Test]
    public function tf_com_32_validaciones(): void
    {
        $vinculoNorte = new VinculoComunitario(['centro_id' => $this->cssNorte->id, 'desde' => '2026-01-01', 'activo' => true]);
        $vinculoNorte->vinculable()->associate($this->centroSalud);
        $vinculoNorte->save();

        foreach ([['publicos' => []], ['vinculo_ids' => []], ['vinculo_ids' => [$vinculoNorte->id]]] as $cambio) {
            try {
                $this->crearActividad($cambio);
                $this->fail('Debía rechazarse: '.json_encode($cambio));
            } catch (DomainException) {
            }
        }
        $this->assertSame(0, ActividadComunitaria::count());
    }

    /** TF-COM-33 — Primera sesión: actividad programada, evento de tipo sesion_actividad, slots de las dos con desplazamiento. */
    #[Test]
    public function tf_com_33_primera_sesion(): void
    {
        $actividad = $this->crearActividad();

        $sesion = $this->primeraSesion($actividad)->registro;

        $this->assertSame(EstadoActividadComunitaria::Programada, $actividad->fresh()->estado);
        $evento = $sesion->evento;
        $this->assertSame(['dinamizadora', 'sesion_actividad'], [$evento->categoria, $evento->tipo_evento]);
        // Vínculo principal (la mesa, sin desplazamiento propio): 30 / 30 del centro → 9:30–12:30
        foreach ([$this->psicologaVallecas, $this->abogadaVallecas] as $profesional) {
            $this->assertSame(['09:30', '10:00', '10:30', '11:00', '11:30', '12:00'], $this->horasEn($profesional, '2026-12-16', EstadoSlot::BloqueadoEvento));
        }
    }

    /** TF-COM-34 — La segunda sesión propone los profesionales de la primera. */
    #[Test]
    public function tf_com_34_propone_profesionales(): void
    {
        $actividad = $this->crearActividad();
        $this->primeraSesion($actividad);

        $this->assertEqualsCanonicalizing([$this->psicologaVallecas->id, $this->abogadaVallecas->id], $this->servicio()->profesionalesPropuestos($actividad));
    }

    /** TF-COM-35 — Recuento: 4 + 11 + 1 = 16 y evento celebrado; sin cifras o negativas, no; las tres a 0, sí. [negativo] */
    #[Test]
    public function tf_com_35_recuento(): void
    {
        $actividad = $this->crearActividad();
        $sesion = $this->primeraSesion($actividad)->registro;
        Carbon::setTestNow('2026-12-16 12:15');

        foreach ([[null, 11, 1], [4, -1, 1]] as [$h, $m, $o]) {
            try {
                $this->servicio()->cerrarSesion($sesion, $h, $m, $o, $this->psicologaVallecas);
                $this->fail('Debía rechazarse');
            } catch (DomainException) {
            }
        }

        $this->servicio()->cerrarSesion($sesion, 4, 11, 1, $this->psicologaVallecas);
        $sesion->refresh();
        $this->assertSame(EstadoSesionComunitaria::Realizada, $sesion->estado);
        $this->assertSame(16, $sesion->totalAsistentes());
        $this->assertSame(EstadoEvento::Celebrado->value, $sesion->evento->estado);

        $otra = $this->servicio()->anadirSesion($actividad, $this->datosReunion(['fecha' => '2026-12-16', 'hora_inicio' => '13:00', 'hora_fin' => '13:30', 'profesional_ids' => [$this->psicologaVallecas->id]]), $this->directoraVallecas)->registro;
        Carbon::setTestNow('2026-12-16 13:45');
        $this->servicio()->cerrarSesion($otra, 0, 0, 0, $this->psicologaVallecas);
        $this->assertSame(0, $otra->fresh()->totalAsistentes());
    }

    /** TF-COM-36 — Totales: suman solo las realizadas y la duración excluye la cancelada. */
    #[Test]
    public function tf_com_36_totales(): void
    {
        $actividad = $this->crearActividad();
        $s1 = $this->primeraSesion($actividad)->registro;
        $s2 = $this->servicio()->anadirSesion($actividad, $this->datosReunion(['fecha' => '2026-12-15', 'hora_inicio' => '09:00', 'hora_fin' => '10:00', 'profesional_ids' => [$this->abogadaVallecas->id]]), $this->directoraVallecas)->registro;
        $s3 = $this->servicio()->anadirSesion($actividad, $this->datosReunion(['fecha' => '2026-12-15', 'hora_inicio' => '13:00', 'hora_fin' => '14:00', 'profesional_ids' => [$this->abogadaVallecas->id]]), $this->directoraVallecas)->registro;
        $this->servicio()->cancelarSesion($s3, 'No hay sala', $this->directoraVallecas);

        Carbon::setTestNow('2026-12-17 09:00');
        $this->servicio()->cerrarSesion($s1, 4, 11, 1, $this->psicologaVallecas);
        $this->servicio()->cerrarSesion($s2, 2, 6, 1, $this->abogadaVallecas);

        $this->assertSame(['hombres' => 6, 'mujeres' => 17, 'otros' => 2, 'total' => 25], $actividad->asistentes());
        $this->assertSame(120 + 60, $actividad->duracionTotalMinutos());
    }

    /** TF-COM-37 — Marcar realizada: con una sesión programada, no; sin pendientes y con una realizada, sí. [negativo] */
    #[Test]
    public function tf_com_37_marcar_realizada(): void
    {
        $actividad = $this->crearActividad();
        $s1 = $this->primeraSesion($actividad)->registro;

        try {
            $this->servicio()->marcarRealizada($actividad, null, $this->directoraVallecas);
            $this->fail('Con una sesión programada no se marca realizada');
        } catch (DomainException) {
        }

        Carbon::setTestNow('2026-12-17 09:00');
        $this->servicio()->cerrarSesion($s1, 1, 2, 0, $this->directoraVallecas);
        $this->servicio()->marcarRealizada($actividad, 'Buena acogida', $this->directoraVallecas);

        $this->assertSame(EstadoActividadComunitaria::Realizada, $actividad->fresh()->estado);
        $this->assertSame('Buena acogida', $actividad->fresh()->valoracion);
    }

    /** TF-COM-38 — Cancelar la actividad cancela las sesiones programadas, libera y avisa; las realizadas no cambian. */
    #[Test]
    public function tf_com_38_cancelar_actividad(): void
    {
        $actividad = $this->crearActividad();
        $realizada = $this->servicio()->anadirSesion($actividad, $this->datosReunion(['fecha' => '2026-12-15', 'hora_inicio' => '09:00', 'hora_fin' => '10:00', 'profesional_ids' => [$this->abogadaVallecas->id]]), $this->directoraVallecas)->registro;
        $programada = $this->primeraSesion($actividad)->registro;
        Carbon::setTestNow('2026-12-15 11:00');
        $this->servicio()->cerrarSesion($realizada, 3, 3, 0, $this->abogadaVallecas);

        $this->servicio()->cancelar($actividad, 'Se suspende el programa', $this->directoraVallecas);

        $this->assertSame(EstadoActividadComunitaria::Cancelada, $actividad->fresh()->estado);
        $this->assertSame(EstadoSesionComunitaria::Cancelada, $programada->fresh()->estado);
        $this->assertSame(EstadoSesionComunitaria::Realizada, $realizada->fresh()->estado);
        $this->assertSame([], $this->horasEn($this->psicologaVallecas, '2026-12-16', EstadoSlot::BloqueadoEvento));
        $this->assertTrue(Alerta::where('origen_id', $programada->evento_agenda_id)->where('titulo', 'Cancelación')->where('destinatario_usuario_id', $this->psicologaVallecas->id)->exists());
    }

    /** TF-COM-39 — Borrar: acordada sin sesiones, sí; con sesiones, no; cancelar la única sesión la devuelve a acordada. [negativo] */
    #[Test]
    public function tf_com_39_borrar(): void
    {
        $sinSesiones = $this->crearActividad();
        $this->servicio()->borrar($sinSesiones, $this->directoraVallecas);
        $this->assertNull(ActividadComunitaria::find($sinSesiones->id));

        $conSesion = $this->crearActividad();
        $sesion = $this->primeraSesion($conSesion)->registro;
        $this->servicio()->cancelarSesion($sesion, 'No hay sala', $this->directoraVallecas);
        $this->assertSame(EstadoActividadComunitaria::Acordada, $conSesion->fresh()->estado);

        $this->expectException(DomainException::class);
        $this->servicio()->borrar($conSesion->fresh(), $this->directoraVallecas);
    }

    /**
     * Servicio de actividades.
     *
     * @return ActividadComunitariaService
     */
    private function servicio(): ActividadComunitariaService
    {
        return app(ActividadComunitariaService::class);
    }

    /**
     * Actividad de sensibilización con la mesa y el centro de salud.
     *
     * @param array<string, mixed> $cambios
     *
     * @return ActividadComunitaria
     */
    private function crearActividad(array $cambios = []): ActividadComunitaria
    {
        return $this->servicio()->crear($this->ciamVallecas, array_merge([
            'titulo' => 'Jornada de sensibilización', 'tipo_actividad' => 'sensibilizacion_ciudadania', 'tematica_principal' => 'igualdad',
            'publicos' => ['poblacion_general'], 'vinculo_ids' => [$this->vinculoMesa->id, $this->vinculoSalud->id],
        ], $cambios), $this->directoraVallecas);
    }

    /**
     * Sesión del 16 de 10:00 a 12:00, externa, con la psicóloga y la abogada.
     *
     * @param ActividadComunitaria $actividad
     *
     * @return ResultadoAgenda<SesionActividadComunitaria>
     */
    private function primeraSesion(ActividadComunitaria $actividad): ResultadoAgenda
    {
        return $this->servicio()->anadirSesion($actividad, $this->datosReunion([
            'fecha' => '2026-12-16', 'hora_inicio' => '10:00', 'hora_fin' => '12:00', 'modalidad' => 'externa',
            'profesional_ids' => [$this->psicologaVallecas->id, $this->abogadaVallecas->id],
        ]), $this->directoraVallecas);
    }

    /**
     * Reunión del 15 de 12:00 a 13:00 cerrada por la psicóloga.
     *
     * @return ReunionComunitaria
     */
    private function reunionCelebrada(): ReunionComunitaria
    {
        $reunion = app(ReunionComunitariaService::class)->programar($this->vinculoMesa, $this->datosReunion(), $this->directoraVallecas)->registro;
        Carbon::setTestNow('2026-12-15 13:30');
        app(ReunionComunitariaService::class)->cerrar($reunion, 'Notas', 'Organizar una jornada', [], $this->psicologaVallecas);
        Carbon::setTestNow('2026-12-14 09:00');

        /** @var ReunionComunitaria */
        return $reunion->fresh();
    }
}
