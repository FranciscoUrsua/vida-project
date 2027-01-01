<?php

namespace Modules\Centro\Tests\Feature\Actividades;

use App\Models\Audit;
use App\Models\Version;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Centro\Enums\AsistenciaSesion;
use Modules\Centro\Enums\EstadoInscripcionSesion;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\InscripcionSesion;
use Modules\Centro\Models\Prescripcion;
use Modules\Centro\Models\SesionActividad;
use Modules\Centro\Services\Actividades\AsistenciaActividadService;
use Modules\Centro\Services\Actividades\CicloVidaActividadService;
use Modules\Centro\Services\Actividades\InscripcionActividadService;
use Modules\Centro\Tests\Concerns\ActividadesTestSetup;
use Modules\Mensajes\Models\Alerta;
use Modules\Supervision\Http\Livewire\ActividadesPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo D — Ciclo de vida de actividades y sesiones (TF-ACT-17 a 21; fase 6, F6-5 y F6-6).
 *
 * Nada con personas se borra: la actividad se da de baja y la sesión con inscripciones o
 * prescripciones se cancela, con aviso a quien inscribió o prescribió.
 */
class CicloVidaActividadTest extends TestCase
{
    use ActividadesTestSetup;
    use RefreshDatabase;

    /**
     * Escenario de actividades.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarActividades();
    }

    /**
     * TF-ACT-17 — La directora da de baja el taller: sigue existiendo, sale del listado por
     * defecto (sí con el filtro) y no admite inscripciones.
     *
     * @return void
     */
    #[Test]
    public function tf_act_17_baja_de_actividad(): void
    {
        $componente = Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->assertSee('Taller de autonomía')
            ->call('abrirBaja', $this->tallerCiam->id)
            ->call('confirmarBaja')
            ->assertHasErrors('motivoBaja')
            ->set('motivoBaja', 'Fin de la financiación')
            ->call('confirmarBaja')
            ->assertHasNoErrors();

        $taller = Actividad::find($this->tallerCiam->id);
        $this->assertNotNull($taller);
        $this->assertFalse($taller->activa);
        $this->assertEquals(today(), $taller->fecha_baja);
        $this->assertSame('Fin de la financiación', $taller->motivo_baja);

        $componente->assertDontSee('Taller de autonomía')
            ->set('verBajas', true)
            ->assertSee('Taller de autonomía');

        // Sus sesiones futuras quedan canceladas; la pasada, no
        $this->assertSame('cancelada', $this->sesion9->fresh()->estado);
        $this->assertSame('programada', $this->sesionPasada->fresh()->estado);

        $this->expectException(\DomainException::class);
        app(InscripcionActividadService::class)->inscribir($this->sesion9->fresh(), $this->persona($this->tallerCiam), $this->psicologaVallecas);
    }

    /**
     * TF-ACT-18 — La sesión con inscritos no se elimina; se cancela con motivo, sus
     * inscripciones se dan de baja con «Sesión cancelada» y se avisa a quien inscribió
     * cada una. [negativo]
     *
     * @return void
     */
    #[Test]
    public function tf_act_18_cancelar_sesion_con_inscritos(): void
    {
        $this->llenarLibre($this->sesion9, 2);
        $this->prescribir($this->sesion9, $this->ana);

        $componente = Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->call('abrirSesiones', $this->tallerCiam->id)
            ->call('eliminarSesion', $this->sesion9->id)
            ->assertHasErrors('sesiones');

        $this->assertNotNull(SesionActividad::find($this->sesion9->id));

        $componente->call('abrirCancelacion', $this->sesion9->id)
            ->set('motivoCancelacion', 'Baja de la monitora')
            ->call('confirmarCancelacion')
            ->assertHasNoErrors();

        $sesion = $this->sesion9->fresh();
        $this->assertSame('cancelada', $sesion->estado);
        $this->assertSame('Baja de la monitora', $sesion->motivo_cancelacion);
        $this->assertSame($this->directoraVallecas->id, $sesion->cancelada_por_id);

        $inscripciones = InscripcionSesion::where('sesion_actividad_id', $sesion->id)->get();
        $this->assertCount(3, $inscripciones);
        $this->assertTrue($inscripciones->every(fn ($i) => $i->estado === EstadoInscripcionSesion::Baja && $i->motivo_baja === CicloVidaActividadService::MOTIVO_SESION_CANCELADA));

        // Un aviso por quien inscribió: la psicóloga (2 personas) y el TS que prescribió (1)
        $avisos = Alerta::where('origen_type', SesionActividad::class)->where('origen_id', $sesion->id)->get();
        $this->assertEqualsCanonicalizing([$this->psicologaVallecas->id, $this->tsNorte->id], $avisos->pluck('destinatario_usuario_id')->all());
        $this->assertStringContainsString('2 personas', $avisos->firstWhere('destinatario_usuario_id', $this->psicologaVallecas->id)->cuerpo);
        $this->assertStringNotContainsString($this->ana->nombre, $avisos->firstWhere('destinatario_usuario_id', $this->tsNorte->id)->cuerpo);

        // La prescripción también se cancela
        $this->assertSame('cancelada', Prescripcion::where('ciudadano_id', $this->ana->id)->value('estado'));
    }

    /**
     * TF-ACT-19 — Una sesión sin inscripciones ni prescripciones se puede eliminar.
     *
     * @return void
     */
    #[Test]
    public function tf_act_19_eliminar_sesion_vacia(): void
    {
        Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->call('abrirSesiones', $this->tallerCiam->id)
            ->call('eliminarSesion', $this->sesion23->id)
            ->assertHasNoErrors();

        $this->assertNull(SesionActividad::find($this->sesion23->id));
    }

    /**
     * TF-ACT-20 — Una sesión pasada se marca como celebrada, sin registrar asistencia; una
     * futura, no.
     *
     * @return void
     */
    #[Test]
    public function tf_act_20_marcar_celebrada(): void
    {
        Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->call('abrirSesiones', $this->tallerCiam->id)
            ->call('marcarCelebrada', $this->sesionPasada->id)
            ->assertHasNoErrors()
            ->call('marcarCelebrada', $this->sesion9->id)
            ->assertHasErrors('sesiones');

        $this->assertSame('celebrada', $this->sesionPasada->fresh()->estado);
        $this->assertSame('programada', $this->sesion9->fresh()->estado);
    }

    /**
     * TF-ACT-21 — La dirección ve los inscritos de la sesión con vía, quién inscribió y
     * cuándo, y el aforo ocupado por vía.
     *
     * @return void
     */
    #[Test]
    public function tf_act_21_vista_de_inscritos(): void
    {
        [$libre] = $this->llenarLibre($this->sesion9, 1);
        $this->prescribir($this->sesion9, $this->ana);

        $componente = Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->call('abrirSesiones', $this->tallerCiam->id)
            ->call('verInscritos', $this->sesion9->id);

        $filas = $componente->get('inscritos');
        $this->assertCount(2, $filas);
        $this->assertSame($libre->ciudadano->nombre_completo, $filas[0]['persona']['nombre']);
        $this->assertSame('Acceso libre', $filas[0]['via']->label());
        $this->assertSame($this->psicologaVallecas->nombreVisible(), $filas[0]['inscrita_por']);
        $this->assertSame('02/11/2026 10:00', $filas[0]['fecha']);
        $this->assertSame('Prescripción', $filas[1]['via']->label());

        $componente->assertSee('Acceso libre:')->assertSee('1 / 6')->assertSee('Prescripción:')->assertSee('1 / 4');
    }

    #[Test]
    public function tf_act_22_asistencia_se_registra_y_corrige_con_auditoria(): void
    {
        $this->travelTo(Carbon::parse('2026-11-08 09:00:00'));
        [$inscripcion] = $this->llenarLibre($this->sesion9, 1);
        $this->travelTo(Carbon::parse('2026-11-10 09:00:00'));
        app(CicloVidaActividadService::class)->marcarCelebrada($this->sesion9, $this->directoraVallecas);
        $this->actingAs($this->directoraVallecas);

        $servicio = app(AsistenciaActividadService::class);
        $servicio->registrar($inscripcion, AsistenciaSesion::Asistio, $this->directoraVallecas);
        $servicio->registrar($inscripcion->fresh(), AsistenciaSesion::NoAsistio, $this->directoraVallecas);

        $inscripcion->refresh();
        $this->assertSame(AsistenciaSesion::NoAsistio, $inscripcion->asistencia);
        $this->assertSame($this->directoraVallecas->id, $inscripcion->asistencia_registrada_por_id);
        $this->assertNotNull($inscripcion->asistencia_registrada_en);
        $this->assertSame(2, Version::where('versionable_type', InscripcionSesion::class)->where('versionable_id', $inscripcion->id)->count());
        $this->assertSame(2, Audit::where('auditable_type', InscripcionSesion::class)->where('auditable_id', $inscripcion->id)->where('accion', 'editar')->count());

        Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->call('abrirSesiones', $this->tallerCiam->id)
            ->call('verInscritos', $this->sesion9->id)
            ->assertSee('Asistencia')
            ->assertSee('No asistió');
    }

    #[Test]
    public function tf_act_23_la_interfaz_registra_asistencia_de_la_inscripcion(): void
    {
        $this->travelTo(Carbon::parse('2026-11-08 09:00:00'));
        [$inscripcion] = $this->llenarLibre($this->sesion9, 1);
        $this->travelTo(Carbon::parse('2026-11-10 09:00:00'));
        app(CicloVidaActividadService::class)->marcarCelebrada($this->sesion9, $this->directoraVallecas);

        Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->call('abrirSesiones', $this->tallerCiam->id)
            ->call('verInscritos', $this->sesion9->id)
            ->assertSee('Sin registrar')
            ->call('registrarAsistencia', $inscripcion->id, AsistenciaSesion::Asistio->value)
            ->assertHasNoErrors()
            ->assertSee('Asistió');

        $this->assertSame(AsistenciaSesion::Asistio, $inscripcion->fresh()->asistencia);
        $this->assertSame($this->directoraVallecas->id, $inscripcion->fresh()->asistencia_registrada_por_id);
    }

    #[Test]
    public function no_se_registra_asistencia_en_sesion_cancelada_ni_por_quien_no_gestiona(): void
    {
        $this->travelTo(Carbon::parse('2026-11-08 09:00:00'));
        [$inscripcion] = $this->llenarLibre($this->sesion9, 1);
        app(CicloVidaActividadService::class)->cancelarSesion($this->sesion9, 'Cambio de fecha', $this->directoraVallecas);

        try {
            app(AsistenciaActividadService::class)->registrar($inscripcion, AsistenciaSesion::Asistio, $this->directoraVallecas);
            $this->fail('Una sesión cancelada no admite asistencia.');
        } catch (\DomainException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(AuthorizationException::class);
        app(AsistenciaActividadService::class)->registrar($inscripcion, AsistenciaSesion::Asistio, $this->psicologaVallecas);
    }

    #[Test]
    public function la_baja_previa_no_admite_asistencia_y_la_reinscripcion_es_otra_fila(): void
    {
        $this->travelTo(Carbon::parse('2026-11-08 09:00:00'));
        [$anterior] = $this->llenarLibre($this->sesion9, 1);
        app(InscripcionActividadService::class)->darDeBaja($anterior, 'No puede acudir', $this->psicologaVallecas);
        $nueva = app(InscripcionActividadService::class)->inscribir($this->sesion9, $anterior->ciudadano, $this->psicologaVallecas);

        $this->travelTo(Carbon::parse('2026-11-10 09:00:00'));
        app(CicloVidaActividadService::class)->marcarCelebrada($this->sesion9, $this->directoraVallecas);
        try {
            app(AsistenciaActividadService::class)->registrar($anterior, AsistenciaSesion::Asistio, $this->directoraVallecas);
            $this->fail('Una baja anterior a la sesión no admite asistencia.');
        } catch (\DomainException) {
            $this->addToAssertionCount(1);
        }

        app(AsistenciaActividadService::class)->registrar($nueva, AsistenciaSesion::Asistio, $this->directoraVallecas);
        $this->assertSame(1, InscripcionSesion::where('sesion_actividad_id', $this->sesion9->id)->vigentes()->count());
        $this->assertSame(AsistenciaSesion::Asistio, $nueva->fresh()->asistencia);
    }

    #[Test]
    public function la_baja_posterior_conserva_la_asistencia_registrada(): void
    {
        $this->travelTo(Carbon::parse('2026-11-08 09:00:00'));
        [$inscripcion] = $this->llenarLibre($this->sesion9, 1);
        $this->travelTo(Carbon::parse('2026-11-10 09:00:00'));
        app(CicloVidaActividadService::class)->marcarCelebrada($this->sesion9, $this->directoraVallecas);
        app(AsistenciaActividadService::class)->registrar($inscripcion, AsistenciaSesion::Asistio, $this->directoraVallecas);

        app(InscripcionActividadService::class)->darDeBaja($inscripcion->fresh(), 'No continuará en el grupo', $this->psicologaVallecas);

        $this->assertSame(EstadoInscripcionSesion::Baja, $inscripcion->fresh()->estado);
        $this->assertSame(AsistenciaSesion::Asistio, $inscripcion->fresh()->asistencia);
    }

    /**
     * El estado de una sesión no se cambia desde el formulario: «cancelada» a mano dejaría
     * las inscripciones vigentes. [negativo]
     *
     * @return void
     */
    #[Test]
    public function el_formulario_no_cambia_el_estado(): void
    {
        $this->llenarLibre($this->sesion9, 1);

        $this->assertFalse(property_exists(ActividadesPage::class, 'sesionEstado'));

        Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->call('abrirSesiones', $this->tallerCiam->id)
            ->call('editarSesion', $this->sesion9->id)
            ->set('sesionNotas', 'Traer ropa cómoda')
            ->call('guardarSesion')
            ->assertHasNoErrors();

        $this->assertSame('programada', $this->sesion9->fresh()->estado);
        $this->assertSame('Traer ropa cómoda', $this->sesion9->fresh()->notas);
    }

    /**
     * El aforo de una sesión no baja de las plazas ya ocupadas.
     *
     * @return void
     */
    #[Test]
    public function el_aforo_no_baja_de_lo_ocupado(): void
    {
        $this->llenarLibre($this->sesion9, 3);

        Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->call('abrirSesiones', $this->tallerCiam->id)
            ->call('editarSesion', $this->sesion9->id)
            ->set('sesionAforoTotal', 6)
            ->call('guardarSesion')
            ->assertHasErrors('sesionAforoTotal');

        $this->assertNull($this->sesion9->fresh()->aforo_total);
    }

    /**
     * Fuera de la supervisión del centro no se gestionan sus actividades. [negativo]
     *
     * @return void
     */
    #[Test]
    public function solo_la_supervision_del_centro_gestiona(): void
    {
        $this->expectException(AuthorizationException::class);

        app(CicloVidaActividadService::class)->cancelarSesion($this->sesion9, 'Prueba', $this->psicologaVallecas);
    }

    /**
     * Una sesión nueva lleva por defecto los profesionales de la actividad; se pueden
     * cambiar, y editar una sesión mantiene los suyos.
     *
     * @return void
     */
    #[Test]
    public function la_sesion_nueva_hereda_los_profesionales_de_la_actividad(): void
    {
        $responsables = [$this->psicologaVallecas->profesional_id, $this->directoraVallecas->profesional_id];
        $this->tallerCiam->profesionales()->sync($responsables);
        $this->sesion9->profesionales()->sync([$this->psicologaVallecas->profesional_id]);

        $componente = Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->call('abrirSesiones', $this->tallerCiam->id)
            ->call('nuevaSesion');

        $this->assertEqualsCanonicalizing($responsables, $componente->get('sesionProfesionalesIds'));

        $componente->call('quitarSesionProfesional', $this->directoraVallecas->profesional_id)
            ->set('sesionFecha', '2026-11-30')
            ->call('guardarSesion')
            ->assertHasNoErrors();

        $nueva = SesionActividad::where('actividad_id', $this->tallerCiam->id)->whereDate('fecha', '2026-11-30')->sole();
        $this->assertSame([$this->psicologaVallecas->profesional_id], $nueva->profesionales()->pluck('profesionales.id')->all());

        $componente->call('editarSesion', $this->sesion9->id);
        $this->assertSame([$this->psicologaVallecas->profesional_id], $componente->get('sesionProfesionalesIds'));
    }
}
