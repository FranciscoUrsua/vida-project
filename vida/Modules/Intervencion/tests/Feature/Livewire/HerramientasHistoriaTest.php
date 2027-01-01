<?php

namespace Modules\Intervencion\Tests\Feature\Livewire;

use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Modules\Agenda\Database\Factories\CitaFactory;
use Modules\Agenda\Database\Factories\SlotFactory;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Models\Cita;
use Modules\Atencion\Http\Livewire\AtencionesPersona;
use Modules\Atencion\Models\RegistroAtencion;
use Modules\Atencion\Services\RegistroAtencionService;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Ciudadania\Http\Livewire\FichaCiudadanoPage;
use Modules\Intervencion\Enums\TipoApunte;
use Modules\Intervencion\Enums\TipoEntrevista;
use Modules\Intervencion\Enums\VisibilidadApunte;
use Modules\Intervencion\Http\Livewire\CiudadanoPage;
use Modules\Intervencion\Http\Livewire\Herramientas\HerramientaAnotacion;
use Modules\Intervencion\Http\Livewire\Herramientas\HerramientaEntrevista;
use Modules\Intervencion\Http\Livewire\Herramientas\HerramientaEscala;
use Modules\Intervencion\Http\Livewire\Herramientas\HerramientaGestion;
use Modules\Intervencion\Http\Livewire\Herramientas\HerramientaValoracion;
use Modules\Intervencion\Http\Livewire\PrescripcionesHistoria;
use Modules\Intervencion\Http\Livewire\RegistrarEscalaPage;
use Modules\Intervencion\Http\Livewire\RegistrarValoracionPage;
use Modules\Intervencion\Http\Livewire\TimelineHistoriaSocial;
use Modules\Intervencion\Models\Apunte;
use Modules\Intervencion\Models\Entrevista;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Services\Actuaciones\ContextoActuacion;
use Modules\Intervencion\Services\Actuaciones\EntrevistaService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Herramientas y timeline de la Historia Social en hijos y servicios, y atención de la ficha en el
 * módulo Atención (páginas grandes, fase 5; TF-PG-35 a 48).
 *
 * TF-PG-42 (cancelar una prescripción) se prueba además, con el detalle de U2, en
 * `Usabilidad/PrescripcionesHistoriaTest`, ya sobre `PrescripcionesHistoria`; TF-PG-48 completa
 * `Rendimiento/ConsultasExpedienteTest`.
 *
 * @see docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase5-herramientas-timeline.md
 */
class HerramientasHistoriaTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    /**
     * Escenario del circuito: Ana con Historia Social en el CSS Norte y PISO de `tsNorte`.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** TF-PG-35 — El timeline muestra los apuntes de la historia y el filtro sigue funcionando. */
    #[Test]
    public function tf_pg_35_el_timeline_muestra_y_filtra(): void
    {
        $this->apunte(TipoApunte::Entrevista, 'Entrevista de acogida');
        $this->apunte(TipoApunte::Anotacion, 'Llama la hermana');
        $this->actingAs($this->tsNorte);

        Livewire::test(CiudadanoPage::class, ['historia' => $this->historiaAna])
            ->assertSeeHtml('wire:name="intervencion.timeline-historia-social"')
            ->assertSee('Entrevista de acogida')
            ->assertSee('Llama la hermana');

        $timeline = Livewire::test(TimelineHistoriaSocial::class, ['historiaId' => $this->historiaAna->id]);
        $this->assertCount(2, $timeline->get('apuntes'));

        $timeline->call('setFiltroHS', 'anotacion')
            ->assertSee('Llama la hermana')
            ->assertDontSee('Entrevista de acogida');
        $this->assertCount(1, $timeline->get('apuntes'));

        // Un filtro desconocido vuelve a «todos»
        $timeline->call('setFiltroHS', 'inventado')->assertSet('filtroHS', 'todos');
    }

    /** TF-PG-36 — Una anotación privada solo la lee su autor; otro profesional con acceso, ni el texto. [negativo] */
    #[Test]
    public function tf_pg_36_la_anotacion_privada_solo_para_su_autor(): void
    {
        $privada = $this->apunte(TipoApunte::Anotacion, 'Impresión personal del caso', VisibilidadApunte::Privada);

        $this->actingAs($this->tsNorte);
        Livewire::test(TimelineHistoriaSocial::class, ['historiaId' => $this->historiaAna->id])
            ->assertSee('Impresión personal del caso')
            ->call('verApunte', $privada->id)
            ->assertSet('modalApunteId', $privada->id);

        $this->actingAs($this->tsNorte2);
        $this->assertTrue($this->tsNorte2->can('view', $this->historiaAna), 'El otro profesional lee la historia');
        $timeline = Livewire::test(TimelineHistoriaSocial::class, ['historiaId' => $this->historiaAna->id])
            ->assertDontSee('Impresión personal del caso')
            ->call('verApunte', $privada->id)
            ->assertSet('modalApunteAbierto', false)
            ->assertSet('modalApunteDatos', []);
        $this->assertNotContains($privada->id, $timeline->get('apuntes')->pluck('id')->all());

        // Tampoco por el enlace ?apunte= de la página
        Livewire::withQueryParams(['apunte' => $privada->id])
            ->test(CiudadanoPage::class, ['historia' => $this->historiaAna])
            ->assertDontSee('Impresión personal del caso');
    }

    /** TF-PG-37 — La anotación pasa por AnotacionService, refresca el timeline y no anota otra lectura. [positivo + negativo de auditoría] */
    #[Test]
    public function tf_pg_37_la_anotacion_por_su_servicio_sin_otra_lectura(): void
    {
        $this->actingAs($this->tsNorte);
        Livewire::test(CiudadanoPage::class, ['historia' => $this->historiaAna]);
        $lecturas = $this->lecturas();

        Livewire::test(HerramientaAnotacion::class, ['historiaId' => $this->historiaAna->id])
            ->set('formAnotacion.contenido', 'Llamada de seguimiento')
            ->call('guardarAnotacion')
            ->assertHasNoErrors()
            ->assertDispatched('actuacion-registrada')
            ->assertDispatched('herramienta-cerrada')
            ->assertSet('formAnotacion.contenido', '');

        $apunte = Apunte::withoutGlobalScopes()->where('historia_id', $this->historiaAna->id)->sole();
        $this->assertSame(TipoApunte::Anotacion, $apunte->tipo);
        $this->assertSame($this->pisoAna->id, $apunte->plan_id);

        // El timeline ya montado la enseña al recibir el evento
        Livewire::test(TimelineHistoriaSocial::class, ['historiaId' => $this->historiaAna->id])
            ->dispatch('actuacion-registrada')
            ->assertSee('Llamada de seguimiento');

        $this->assertSame($lecturas, $this->lecturas(), 'Ni la herramienta ni el timeline anotan otra apertura');

        // La herramienta no escribe a mano: delega en el servicio
        $fuente = $this->fuente(HerramientaAnotacion::class);
        $this->assertStringContainsString('AnotacionService::class', $fuente);
        $this->assertStringNotContainsString('Apunte::create', $fuente);
    }

    /** TF-PG-38 — La gestión se guarda como antes: autorizada y visible en el timeline. */
    #[Test]
    public function tf_pg_38_la_gestion_como_antes(): void
    {
        $this->actingAs($this->tsNorte);

        Livewire::test(HerramientaGestion::class, ['historiaId' => $this->historiaAna->id])
            ->set('formGestion', ['tipo_gestion' => 'coordinacion', 'recurso_interlocutor' => 'Servicio de Dependencia', 'descripcion' => 'Ayuda a domicilio'])
            ->call('guardarGestion')
            ->assertDispatched('actuacion-registrada');

        $apunte = Apunte::withoutGlobalScopes()->where('tipo', TipoApunte::GestionCoordinacion)->sole();
        $this->assertSame("Tipo: coordinacion\nInterlocutor: Servicio de Dependencia\nAyuda a domicilio", $apunte->contenido);
        $this->assertSame($this->tsNorte->id, $apunte->autor_id);

        Livewire::test(TimelineHistoriaSocial::class, ['historiaId' => $this->historiaAna->id])
            ->assertSee('Servicio de Dependencia');
    }

    /** TF-PG-39 — Entrevista con cita vinculable: se registra, completa la cita y la olvida; sin poder actuar, no se guarda. [positivo + negativo] */
    #[Test]
    public function tf_pg_39_entrevista_con_cita_y_sin_poder_actuar(): void
    {
        $cita = $this->citaDeHoy($this->tsNorte);
        $this->actingAs($this->tsNorte);

        Livewire::withQueryParams(['cita' => $cita->id])
            ->test(HerramientaEntrevista::class, ['historiaId' => $this->historiaAna->id, 'tipo' => 'inicial'])
            ->assertSet('formEntrevista.tipo', 'inicial')
            ->assertSet('citaVinculable.id', $cita->id)
            ->set('formEntrevista.notas', 'Primera entrevista')
            ->call('guardarEntrevista')
            ->assertHasNoErrors()
            ->assertSet('citaPedida', null)
            ->assertDispatched('actuacion-registrada')
            ->assertDispatched('seguimiento-registrado');

        $entrevista = Entrevista::where('historia_id', $this->historiaAna->id)->sole();
        $this->assertSame($cita->id, $entrevista->cita_id);
        $this->assertSame($cita->centro_id, $entrevista->centro_id);
        $this->assertSame('registrada', $entrevista->atribucion_centro->value);
        $this->assertSame(TipoEntrevista::Inicial, $entrevista->tipo);
        $this->assertSame(EstadoCita::Completada, $cita->fresh()->estado);
        $this->assertSame($cita->id, Apunte::withoutGlobalScopes()->where('tipo', TipoApunte::Entrevista)->sole()->cita_id);

        // Sin poder actuar (sin centro): rechazo con el aviso de RN-15 y nada guardado
        $enLectura = $this->historiaEnLectura();
        Livewire::test(HerramientaEntrevista::class, ['historiaId' => $enLectura->id])
            ->set('formEntrevista.notas', 'No debe guardarse')
            ->call('guardarEntrevista')
            ->assertDispatched('toast');
        $this->assertSame(1, Entrevista::count());
    }

    /** TF-PG-40 — Valoración: la HS solo elige la ficha; la registra RegistrarValoracionPage con ValoracionService. Sin ::create en las páginas. */
    #[Test]
    public function tf_pg_40_valoracion_por_su_servicio(): void
    {
        foreach ([CiudadanoPage::class, HerramientaValoracion::class, RegistrarValoracionPage::class] as $clase) {
            $fuente = $this->fuente($clase);
            foreach (['Valoracion::create', 'Ficha::create', 'Apunte::create'] as $prohibido) {
                $this->assertStringNotContainsString($prohibido, $fuente, "{$clase} no escribe a mano");
            }
        }
        $this->assertStringContainsString('ValoracionService::class', $this->fuente(RegistrarValoracionPage::class));
        $this->assertFalse(method_exists(CiudadanoPage::class, 'guardarValoracion'));

        // La herramienta abre la pantalla completa con la ficha elegida
        $this->actingAs($this->tsNorte);
        $tipo = TipoFicha::factory()->create(['activo' => true]);
        Livewire::test(HerramientaValoracion::class, ['historiaId' => $this->historiaAna->id])
            ->set('tipoFichaId', (string) $tipo->id)
            ->assertSeeHtml(e(route('intervencion.valoracion.nueva', ['historia' => $this->historiaAna->id, 'tipo_ficha' => $tipo->id])));
    }

    /** TF-PG-41 — Escala: igual, con PaseEscalaService desde RegistrarEscalaPage. */
    #[Test]
    public function tf_pg_41_escala_por_su_servicio(): void
    {
        foreach ([CiudadanoPage::class, HerramientaEscala::class, RegistrarEscalaPage::class] as $clase) {
            $fuente = $this->fuente($clase);
            foreach (['PaseEscala::create', 'Apunte::create'] as $prohibido) {
                $this->assertStringNotContainsString($prohibido, $fuente, "{$clase} no escribe a mano");
            }
        }
        $this->assertStringContainsString('PaseEscalaService::class', $this->fuente(RegistrarEscalaPage::class));
        $this->assertFalse(method_exists(CiudadanoPage::class, 'guardarEscala'));
    }

    /** TF-PG-42 — Cancelar prescripciones vive en el hijo; la página ya no tiene la acción. [estructura; el detalle, en PrescripcionesHistoriaTest] */
    #[Test]
    public function tf_pg_42_cancelar_prescripcion_en_el_hijo(): void
    {
        foreach (['cancelarPrescripcion', 'verPrescripcion', 'iniciarCancelacionPrescripcion', 'prescripcionesActivas'] as $metodo) {
            $this->assertFalse(method_exists(CiudadanoPage::class, $metodo), "CiudadanoPage::{$metodo}");
            $this->assertTrue(method_exists(PrescripcionesHistoria::class, $metodo), "PrescripcionesHistoria::{$metodo}");
        }

        $this->actingAs($this->tsNorte);
        Livewire::test(CiudadanoPage::class, ['historia' => $this->historiaAna])
            ->assertSeeHtml('wire:name="intervencion.prescripciones-historia"');
    }

    /** TF-PG-43 — En modo lectura (sin centro) no se ofrecen herramientas de escritura. [negativo] */
    #[Test]
    public function tf_pg_43_modo_lectura_sin_herramientas(): void
    {
        $enLectura = $this->historiaEnLectura();

        $pagina = Livewire::test(CiudadanoPage::class, ['historia' => $enLectura])
            ->assertSee('Consulta en modo lectura')
            ->assertDontSeeHtml("seleccionarHerramienta('anotacion')")
            ->assertDontSeeHtml("seleccionarHerramienta('entrevista')");

        // Ni forzando la herramienta: se rechaza al abrirla y no se monta el hijo
        $pagina->call('seleccionarHerramienta', 'anotacion')
            ->assertSet('herramientaActiva', null)
            ->assertDispatched('toast')
            ->assertDontSeeHtml('wire:name="intervencion.herramienta-anotacion"');

        // Ni montando el hijo directamente: el servicio lo rechaza
        Livewire::test(HerramientaAnotacion::class, ['historiaId' => $enLectura->id])
            ->set('formAnotacion.contenido', 'Forzada')
            ->call('guardarAnotacion')
            ->assertDispatched('toast');
        $this->assertSame(0, Apunte::withoutGlobalScopes()->where('historia_id', $enLectura->id)->count());
    }

    /** TF-PG-44 — Sin acceso a la historia, el hijo responde 403 (no 404); sin poder editar el plan, el seguimiento también. [negativo] */
    #[Test]
    public function tf_pg_44_sin_autorizacion_403(): void
    {
        // Sin ningún rol: la policy de la historia no le deja leerla
        $ajeno = User::factory()->create();
        $this->actingAs($ajeno);

        $this->assertFalse($ajeno->can('view', $this->historiaAna));
        foreach ([HerramientaAnotacion::class, HerramientaEntrevista::class, HerramientaGestion::class, TimelineHistoriaSocial::class, PrescripcionesHistoria::class] as $hijo) {
            Livewire::test($hijo, ['historiaId' => $this->historiaAna->id])->assertForbidden();
        }

        // Quien lee la historia pero no edita el plan no programa seguimientos: 403 en el servicio
        $this->actingAs($this->tsNorte2);
        $this->assertFalse($this->tsNorte2->can('update', $this->pisoAna));
        $this->expectException(AuthorizationException::class);
        app(EntrevistaService::class)->registrar(
            ContextoActuacion::desdeHistoria($this->historiaAna, $this->tsNorte2, $this->pisoAna->id),
            TipoEntrevista::Seguimiento,
            'presencial',
            null,
            ['fecha_siguiente' => today()->addWeek()->toDateString(), 'valoraciones' => [], 'estados' => []],
        );
    }

    /** TF-PG-45 — Atención en la ficha: alta por el servicio, historial visible, cita opcional. */
    #[Test]
    public function tf_pg_45_atencion_por_su_servicio(): void
    {
        $cita = $this->citaDeHoy($this->tsNorte);
        $this->actingAs($this->tsNorte);

        Livewire::withQueryParams(['cita' => $cita->id])
            ->test(AtencionesPersona::class, ['ciudadanoId' => $this->ana->id])
            ->assertSet('modalAtencionAbierto', true)
            ->set('atencionDemanda', 'Información sobre el bono social')
            ->call('guardarAtencion')
            ->assertHasNoErrors()
            ->assertSet('modalAtencionAbierto', false)
            ->assertSee('Historial de atenciones')
            ->assertSee('Atención registrada correctamente.');

        $registro = RegistroAtencion::where('ciudadano_id', $this->ana->id)->sole();
        $this->assertSame($cita->id, $registro->cita_id);
        $this->assertSame($cita->centro_id, $registro->centro_id);
        $this->assertSame('registrada', $registro->atribucion_centro->value);
        $this->assertSame('manual', $registro->origen);
        $this->assertSame(EstadoCita::Completada, $cita->fresh()->estado);

        // Sin cita: también se registra
        Livewire::test(AtencionesPersona::class, ['ciudadanoId' => $this->ana->id])
            ->call('abrirModalAtencion')
            ->set('vincularCita', false)
            ->set('atencionDemanda', 'Pregunta por el horario')
            ->call('guardarAtencion')
            ->assertHasNoErrors();
        $this->assertSame(2, RegistroAtencion::where('ciudadano_id', $this->ana->id)->count());
        $this->assertSame($this->cssNorte->id, RegistroAtencion::where('ciudadano_id', $this->ana->id)->latest('id')->value('centro_id'));

        // La ficha monta el componente
        Livewire::test(FichaCiudadanoPage::class, ['ciudadano' => $this->ana->id])
            ->assertSeeHtml('wire:name="atencion.atenciones-persona"')
            ->assertSee('Pregunta por el horario');
    }

    /** TF-PG-46 — Ni la ficha ni el componente crean registros a mano; sin permiso no se registra. [negativo] */
    #[Test]
    public function tf_pg_46_atencion_sin_create_directo_ni_permiso(): void
    {
        foreach ([FichaCiudadanoPage::class, AtencionesPersona::class] as $clase) {
            $this->assertStringNotContainsString('RegistroAtencion::create', $this->fuente($clase), $clase);
        }
        $this->assertFalse(method_exists(FichaCiudadanoPage::class, 'guardarAtencion'));

        // tsNorte sin el permiso atencion.crear
        foreach ($this->tsNorte->getRoleNames() as $nombre) {
            Role::where('name', $nombre)->firstOrFail()->revokePermissionTo('atencion.crear');
        }
        $this->tsNorte->forgetCachedPermissions();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($this->tsNorte->fresh());

        Livewire::test(AtencionesPersona::class, ['ciudadanoId' => $this->ana->id])
            ->assertDontSee('Nueva atención')
            ->set('modalAtencionAbierto', true)
            ->set('atencionDemanda', 'Intento sin permiso')
            ->call('guardarAtencion')
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(RegistroAtencionService::class)->registrar($this->ana->id, $this->tsNorte->fresh(), ['tipo' => 'informacion', 'fecha' => today()->toDateString(), 'prestacion_id' => null, 'demanda' => 'Forzada', 'respuesta' => null]);
    }

    /** TF-PG-47 — Abrir la página anota una lectura; montar los hijos y guardar actuaciones, ninguna más (PG-3). [negativo de auditoría] */
    #[Test]
    public function tf_pg_47_una_sola_apertura(): void
    {
        $this->actingAs($this->tsNorte);
        $antes = $this->lecturas();

        Livewire::test(CiudadanoPage::class, ['historia' => $this->historiaAna]);
        $this->assertSame($antes + 1, $this->lecturas(), 'El mount de la página registra una apertura');

        foreach ([HerramientaEntrevista::class, HerramientaAnotacion::class, HerramientaGestion::class, HerramientaValoracion::class, HerramientaEscala::class, TimelineHistoriaSocial::class, PrescripcionesHistoria::class] as $hijo) {
            Livewire::test($hijo, ['historiaId' => $this->historiaAna->id]);
        }
        Livewire::test(HerramientaGestion::class, ['historiaId' => $this->historiaAna->id])
            ->set('formGestion.descripcion', 'Coordinación')
            ->call('guardarGestion');
        Livewire::test(AtencionesPersona::class, ['ciudadanoId' => $this->ana->id]);

        $this->assertSame($antes + 1, $this->lecturas(), 'Los hijos no anotan otra apertura');
    }

    /** TF-PG-48 — Un wire:model.live de una herramienta no vuelve a pintar la página: unas pocas consultas, lejos del techo. [techo] */
    #[Test]
    public function tf_pg_48_wire_model_live_de_una_herramienta_es_ligero(): void
    {
        $this->actingAs($this->tsNorte);
        $tipo = TipoFicha::factory()->create(['activo' => true]);
        $herramienta = Livewire::test(HerramientaValoracion::class, ['historiaId' => $this->historiaAna->id]);

        $consultas = 0;
        DB::listen(function (QueryExecuted $consulta) use (&$consultas): void {
            $consultas++;
        });
        $herramienta->set('tipoFichaId', (string) $tipo->id);

        // La página completa pasa de 50; el selector solo autoriza la historia y lee su catálogo
        $this->assertLessThanOrEqual(25, $consultas, "Consultas al elegir la ficha: {$consultas}");
    }

    // -------------------------------------------------------------------------
    // Ayudas
    // -------------------------------------------------------------------------

    /**
     * Apunte de la historia de Ana escrito por `tsNorte`.
     *
     * @param TipoApunte $tipo
     * @param string $contenido
     * @param VisibilidadApunte $visibilidad
     *
     * @return Apunte
     */
    private function apunte(TipoApunte $tipo, string $contenido, VisibilidadApunte $visibilidad = VisibilidadApunte::Profesionales): Apunte
    {
        $this->actingAs($this->tsNorte);

        return Apunte::create([
            'historia_id' => $this->historiaAna->id,
            'plan_id' => $this->pisoAna->id,
            'autor_id' => $this->tsNorte->id,
            'fecha' => today()->toDateString(),
            'tipo' => $tipo,
            'contenido' => $contenido,
            'visibilidad' => $visibilidad,
        ]);
    }

    /**
     * Cita confirmada de hoy del profesional con Ana en el CSS Norte.
     *
     * @param User $profesional
     *
     * @return Cita
     */
    private function citaDeHoy(User $profesional): Cita
    {
        $slot = SlotFactory::new()->reservado()->create([
            'usuario_id' => $profesional->id,
            'centro_id' => $this->cssNorte->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '10:45',
        ]);

        return CitaFactory::new()->create([
            'slot_id' => $slot->id,
            'tipo_slot_id' => $slot->tipo_slot_id,
            'ciudadano_id' => $this->ana->id,
            'profesional_id' => $profesional->id,
            'centro_id' => $this->cssNorte->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '10:45',
            'estado' => EstadoCita::Confirmada->value,
        ]);
    }

    /**
     * Historia de una persona del CIAM de Vallecas que lee, sin ningún centro, la técnica de la UO
     * funcional (modo lectura, R1); deja autenticada a la técnica.
     *
     * @return HistoriaSocial
     */
    private function historiaEnLectura(): HistoriaSocial
    {
        [, $historia] = $this->personaEnCentro($this->ciamVallecas, referencia: $this->psicologaVallecas);
        $this->actingAs($this->tecnicaIgualdad);
        $this->assertTrue(app(CentroDeUsuario::class)->sinCentro($this->tecnicaIgualdad));

        return $historia;
    }

    /**
     * Lecturas registradas del expediente de Ana.
     *
     * @return int
     */
    private function lecturas(): int
    {
        return DB::table('audits')->where('ciudadano_id', $this->ana->id)->where('accion', 'ver')->count();
    }

    /**
     * Fuente PHP de una clase.
     *
     * @param class-string $clase
     *
     * @return string
     */
    private function fuente(string $clase): string
    {
        return File::get((string) (new ReflectionClass($clase))->getFileName());
    }
}
