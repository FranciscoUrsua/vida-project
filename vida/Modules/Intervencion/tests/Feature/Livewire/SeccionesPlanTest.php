<?php

namespace Modules\Intervencion\Tests\Feature\Livewire;

use App\Models\User;
use App\Support\Auditoria\NombreModeloAuditoria;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use LogicException;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Http\Livewire\DerivacionesPlan;
use Modules\Intervencion\Http\Livewire\EncargosProfesionales;
use Modules\Intervencion\Http\Livewire\Plan\ActuacionesAyuntamientoPlan;
use Modules\Intervencion\Http\Livewire\Plan\CompromisosPersonaPlan;
use Modules\Intervencion\Http\Livewire\Plan\ObjetivosPlan;
use Modules\Intervencion\Http\Livewire\Plan\ParticipantesPlan;
use Modules\Intervencion\Http\Livewire\PlanPage;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\PlanActuacionAyuntamiento;
use Modules\Intervencion\Models\PlanCambio;
use Modules\Intervencion\Models\PlanParticipante;
use Modules\Intervencion\Services\PlanDeIntervencionService;
use Modules\Intervencion\Services\Planes\DiagnosticoPlanService;
use Modules\Intervencion\Services\Planes\FirmasPlanService;
use Modules\Intervencion\Services\Planes\ParticipantesPlanService;
use Modules\Intervencion\Services\PlanPdfService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use Modules\Organizacion\Services\ConfiguracionService;
use Modules\Prestaciones\Models\Prestacion;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Tests\TestCase;

/**
 * Secciones del editor del plan en componentes y servicios (páginas grandes, fase 6; TF-PG-49 a 60;
 * deuda de la fase, 1 dic: quitar participante, TF-PG-61, y autorización de DerivacionesPlan, TF-PG-62,
 * y de EncargosProfesionales, TF-PG-63).
 *
 * Alcance del motivo (decisión del desarrollador, 30 nov): con el plan activo o en revisión, la
 * síntesis del diagnóstico, «Guardar plan» y quitar una ficha exigen motivo, ahora en el servicio;
 * objetivos, compromisos, participantes y firmas no lo piden.
 *
 * @see docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase6-secciones-plan.md
 */
class SeccionesPlanTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    /** Vistas de las secciones extraídas. */
    private const VISTAS_SECCIONES = [
        'Modules/Intervencion/resources/views/livewire/plan/objetivos.blade.php',
        'Modules/Intervencion/resources/views/livewire/plan/actuaciones-ayuntamiento.blade.php',
        'Modules/Intervencion/resources/views/livewire/plan/compromisos-persona.blade.php',
        'Modules/Intervencion/resources/views/livewire/plan/participantes.blade.php',
    ];

    /**
     * Escenario del circuito: PISO activo de Ana, responsable `tsNorte`.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** TF-PG-49 — Objetivos del catálogo: quedan en el plan; el catálogo de otro tipo no se cuela; la sección no vive en PlanPage. */
    #[Test]
    public function tf_pg_49_objetivos_desde_el_catalogo(): void
    {
        $general = ObjetivoCatalogo::create(['tipo_plan_id' => $this->pisoAna->tipo_plan_id, 'nivel' => 'general', 'texto' => 'Mejorar la red de apoyo', 'activo' => true, 'orden' => 1]);
        $otroTipo = ObjetivoCatalogo::create(['tipo_plan_id' => $this->planPsicologico->id, 'nivel' => 'general', 'texto' => 'De otro tipo de plan', 'activo' => true, 'orden' => 1]);
        $this->actingAs($this->tsNorte);

        Livewire::test(ObjetivosPlan::class, ['planId' => $this->pisoAna->id])
            ->call('abrirModalObjetivo')
            ->assertSee('Mejorar la red de apoyo')
            ->set('objetivosCatalogoSeleccionados', [$general->id, $otroTipo->id])
            ->call('guardarObjetivosDesdeCatalogo')
            ->assertDispatched('plan-actualizado', mensaje: 'Objetivo añadido.')
            ->assertSee('Mejorar la red de apoyo');

        $this->assertTrue($this->pisoAna->objetivos()->where('objetivo_catalogo_id', $general->id)->exists());
        $this->assertFalse($this->pisoAna->objetivos()->where('objetivo_catalogo_id', $otroTipo->id)->exists());

        // Repetir no lo duplica
        Livewire::test(ObjetivosPlan::class, ['planId' => $this->pisoAna->id])
            ->call('abrirModalObjetivo')->assertSee('ya añadido')
            ->set('objetivosCatalogoSeleccionados', [$general->id])->call('guardarObjetivosDesdeCatalogo');
        $this->assertSame(1, $this->pisoAna->objetivos()->where('objetivo_catalogo_id', $general->id)->count());

        // La página monta la sección y ya no tiene sus acciones; la vista no consulta Eloquent
        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna])->assertSeeHtml('wire:name="intervencion.plan.objetivos"');
        foreach (['guardarObjetivosDesdeCatalogo', 'guardarObjetivo', 'objetivosCatalogo', 'catalogoIdsEnPlan'] as $metodo) {
            $this->assertFalse(method_exists(PlanPage::class, $metodo), "PlanPage::{$metodo}");
        }
        foreach (self::VISTAS_SECCIONES as $vista) {
            $this->assertDoesNotMatchRegularExpression('/\b[A-Z]\w+::(where|find|query|create|all|with)\b/', File::get(base_path($vista)), $vista);
        }
    }

    /** TF-PG-50 — Alta y edición de un objetivo por el servicio; quien no edita el plan, no. [positivo + negativo] */
    #[Test]
    public function tf_pg_50_objetivo_suelto_y_plan_no_editable(): void
    {
        $this->actingAs($this->tsNorte);
        $seccion = Livewire::test(ObjetivosPlan::class, ['planId' => $this->pisoAna->id])
            ->call('abrirModalObjetivo')
            ->set('modoObjetivo', 'libre')
            ->set('nuevoObjetivoTexto', 'Recuperar la rutina escolar')
            ->call('guardarObjetivo')
            ->assertHasNoErrors();

        $objetivo = $this->pisoAna->objetivos()->where('texto', 'Recuperar la rutina escolar')->sole();
        $seccion->call('abrirEditarObjetivo', $objetivo->id)
            ->set('editarObjetivoTexto', 'Recuperar la rutina escolar y deportiva')
            ->call('guardarEdicionObjetivo');
        $this->assertSame('Recuperar la rutina escolar y deportiva', $objetivo->fresh()->texto);

        // Otro TS del centro lee el plan pero no lo edita: sin botones y 403 al forzar
        $this->actingAs($this->tsNorte2);
        $this->assertFalse($this->tsNorte2->can('update', $this->pisoAna));
        Livewire::test(ObjetivosPlan::class, ['planId' => $this->pisoAna->id])
            ->assertDontSee('Añadir objetivo')
            ->set('nuevoObjetivoTexto', 'Objetivo forzado')
            ->call('guardarObjetivo')
            ->assertForbidden();
        $this->assertFalse($this->pisoAna->objetivos()->where('texto', 'Objetivo forzado')->exists());
    }

    /** TF-PG-51 — Plan firmado: la síntesis sin motivo no se guarda (también por el servicio); con motivo, sí, y queda en el historial. [negativo + positivo] */
    #[Test]
    public function tf_pg_51_motivo_en_el_servicio(): void
    {
        $this->actingAs($this->tsNorte);
        $this->assertSame(EstadoPlan::Activo, $this->pisoAna->estado);
        $antes = $this->pisoAna->diagnostico_social;

        // Por la página: abre el drawer de motivo y no guarda hasta confirmarlo
        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna])
            ->set('diagnosticoTexto', 'Síntesis revisada')
            ->call('guardarDiagnostico')
            ->assertSet('modalMotivoAbierto', true)
            ->call('confirmarCambioConMotivo')
            ->assertSet('modalMotivoAbierto', true);
        $this->assertSame($antes, $this->pisoAna->fresh()->diagnostico_social);

        // Por el servicio, otro punto de entrada: sin motivo, rechazado y nada guardado
        try {
            app(DiagnosticoPlanService::class)->guardarSintesis($this->pisoAna, $this->tsNorte, 'Forzada sin motivo');
            $this->fail('Un plan firmado exige motivo');
        } catch (DomainException) {
        }
        $this->assertSame($antes, $this->pisoAna->fresh()->diagnostico_social);
        $this->assertSame(0, PlanCambio::where('plan_id', $this->pisoAna->id)->count());

        // Con motivo: se guarda y el motivo queda en el historial con la foto anterior
        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna])
            ->set('diagnosticoTexto', 'Síntesis revisada')
            ->call('guardarDiagnostico')
            ->set('motivoTexto', 'Visita domiciliaria del día 28')
            ->call('confirmarCambioConMotivo')
            ->assertSet('modalMotivoAbierto', false)
            ->assertSet('mensajeExito', 'Cambio registrado.');
        $this->assertSame('Síntesis revisada', $this->pisoAna->fresh()->diagnostico_social);
        $cambio = PlanCambio::where('plan_id', $this->pisoAna->id)->sole();
        $this->assertSame('Visita domiciliaria del día 28', $cambio->motivo);
        $this->assertSame($antes, $cambio->snapshot['diagnostico_social']);

        // En revisión también lo exige; en borrador, no
        $this->pisoAna->update(['estado' => EstadoPlan::EnRevision]);
        $this->expectException(DomainException::class);
        try {
            app(DiagnosticoPlanService::class)->quitarFicha($this->pisoAna->fresh(), $this->tsNorte, 999);
        } finally {
            $this->pisoAna->update(['estado' => EstadoPlan::Borrador]);
            app(DiagnosticoPlanService::class)->guardarSintesis($this->pisoAna->fresh(), $this->tsNorte, 'En borrador, sin motivo');
            $this->assertSame('En borrador, sin motivo', $this->pisoAna->fresh()->diagnostico_social);
        }
    }

    /** TF-PG-52 — Compromisos de la persona y del Ayuntamiento por el servicio; quien no edita el plan, 403. [positivo + negativo] */
    #[Test]
    public function tf_pg_52_compromisos(): void
    {
        $prestacion = Prestacion::activas()->first() ?? $this->derivPia;
        $this->actingAs($this->tsNorte);

        Livewire::test(CompromisosPersonaPlan::class, ['planId' => $this->pisoAna->id])
            ->call('abrirModalCompromiso')
            ->set('nuevoCompromisoDescripcion', 'Acudir al taller de empleo')
            ->call('guardarCompromisoCiudadano')
            ->assertDispatched('plan-actualizado')
            ->assertSee('Acudir al taller de empleo');
        Livewire::test(ActuacionesAyuntamientoPlan::class, ['planId' => $this->pisoAna->id])
            ->call('abrirModalActuacionAyto')
            ->set('nuevaActuacionPrestacionId', $prestacion->id)
            ->set('nuevaActuacionDescripcion', 'Dos horas semanales')
            ->call('guardarActuacionAyto')
            ->assertHasNoErrors()
            ->assertSee('Dos horas semanales');

        $this->assertSame(1, $this->pisoAna->actuacionesCiudadano()->count());
        $this->assertSame(1, $this->pisoAna->actuacionesAyuntamiento()->count());
        // Sin motivo también con el plan activo (alcance del motivo decidido el 30 nov)
        $this->assertSame(0, PlanCambio::where('plan_id', $this->pisoAna->id)->count());

        $this->actingAs($this->tsNorte2);
        Livewire::test(CompromisosPersonaPlan::class, ['planId' => $this->pisoAna->id])
            ->set('nuevoCompromisoDescripcion', 'Forzado')->call('guardarCompromisoCiudadano')->assertForbidden();
        Livewire::test(ActuacionesAyuntamientoPlan::class, ['planId' => $this->pisoAna->id])
            ->set('nuevaActuacionPrestacionId', $prestacion->id)->call('guardarActuacionAyto')->assertForbidden();
        $this->assertSame(1, $this->pisoAna->actuacionesCiudadano()->count());
    }

    /** TF-MUN-30 — La sección, el índice y el error nombran a la entidad configurada; sin ella, un texto neutro (DS-2026-12-15-02). */
    #[Test]
    public function tf_mun_30_los_compromisos_nombran_a_la_entidad(): void
    {
        $this->actingAs($this->tsNorte);
        $casos = [
            'Ayuntamiento de Madrid' => ['del Ayuntamiento de Madrid', 'Ayuntamiento de Madrid'],
            'Diputación de Ejemplo' => ['de la Diputación de Ejemplo', 'Diputación de Ejemplo'],
            'Bienestar Social de Ejemplo' => ['de Bienestar Social de Ejemplo', 'Bienestar Social de Ejemplo'],
            '' => ['de la entidad', 'Entidad'],
        ];

        foreach ($casos as $entidad => [$deLaEntidad, $enElIndice]) {
            app(ConfiguracionService::class)->set('nombre_organizacion', $entidad);

            Livewire::test(ActuacionesAyuntamientoPlan::class, ['planId' => $this->pisoAna->id])
                ->assertSee("Compromisos {$deLaEntidad}")
                ->call('abrirModalActuacionAyto')
                ->assertSee("Nueva actuación {$deLaEntidad}");
            Livewire::test(PlanPage::class, ['plan' => $this->pisoAna])
                ->assertSeeInOrder(['Objetivos', $enElIndice, 'Ciudadano', 'Participantes']);
            $this->assertSame("un compromiso {$deLaEntidad} en el plan", NombreModeloAuditoria::de(PlanActuacionAyuntamiento::class));
            try {
                PlanActuacionAyuntamiento::create(['plan_id' => $this->pisoAna->id]);
                $this->fail('Sin prestación no se guarda');
            } catch (LogicException $e) {
                $this->assertStringContainsString("Las actuaciones {$deLaEntidad} deben", $e->getMessage());
            }
        }
    }

    /** TF-PG-53 — Alta de participante autorizada; quien no edita el plan, no. [positivo + negativo] */
    #[Test]
    public function tf_pg_53_participantes(): void
    {
        $this->actingAs($this->tsNorte);
        Livewire::test(ParticipantesPlan::class, ['planId' => $this->pisoAna->id])
            ->call('abrirModalParticipante')
            ->set('nuevoParticipanteUserId', $this->tsNorte2->id)
            ->set('nuevoParticipanteRol', 'Trabajadora social de apoyo')
            ->call('guardarParticipante')
            ->assertHasNoErrors()
            ->assertSee('Trabajadora social de apoyo');
        $this->assertTrue($this->pisoAna->participantes()->where('user_id', $this->tsNorte2->id)->exists());

        $this->actingAs($this->tsNorte2);
        Livewire::test(ParticipantesPlan::class, ['planId' => $this->pisoAna->id])
            ->set('nuevoParticipanteUserId', $this->supNorte->id)
            ->set('nuevoParticipanteRol', 'Forzado')
            ->call('guardarParticipante')
            ->assertForbidden();
        $this->assertFalse($this->pisoAna->participantes()->where('user_id', $this->supNorte->id)->exists());
    }

    /** TF-PG-54 — Fichas del diagnóstico por el servicio: se añaden y se quitan; la de otra historia no entra; la página no escribe el pivot. */
    #[Test]
    public function tf_pg_54_fichas_por_el_servicio(): void
    {
        $this->pisoAna->update(['estado' => EstadoPlan::Borrador]);
        $propia = Ficha::factory()->create(['historia_id' => $this->historiaAna->id, 'valoracion_id' => null]);
        $ajena = Ficha::factory()->create(['historia_id' => $this->historiaMarta->id, 'valoracion_id' => null]);
        $this->actingAs($this->tsNorte);

        $pagina = Livewire::test(PlanPage::class, ['plan' => $this->pisoAna->fresh()])
            ->call('abrirDrawer')
            ->set('fichasSeleccionadas', [$propia->id, $ajena->id])
            ->call('aplicarSeleccionFichas')
            ->assertSet('fichasSeleccionadas', [$propia->id]);
        $this->assertSame([$propia->id], $this->pisoAna->fichasDiagnostico()->pluck('ficha_id')->map(fn ($id): int => (int) $id)->all());

        $pagina->call('eliminarFichaDiagnostico', $propia->id);
        $this->assertSame(0, $this->pisoAna->fichasDiagnostico()->count());

        $fuente = File::get((string) (new ReflectionClass(PlanPage::class))->getFileName());
        $this->assertDoesNotMatchRegularExpression('/fichasDiagnostico\(\)->(create|delete|firstOrCreate|whereIn)/', $fuente);
    }

    /** TF-PG-55 — Firmas por el servicio, con su fecha en la vista; nada de `FirmaPlan::` en Blade ni en la página. */
    #[Test]
    public function tf_pg_55_firmas_por_el_servicio(): void
    {
        $this->pisoAna->update(['estado' => EstadoPlan::Borrador]);
        $this->actingAs($this->tsNorte);

        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna->fresh()])
            ->call('marcarFirmaProfesional', true)
            ->assertSet('profesionalFirmado', true)
            ->assertSee('Registrado: '.now()->format('d/m/Y'));

        $firma = app(FirmasPlanService::class)->vigente($this->pisoAna->fresh());
        $this->assertTrue($firma->profesional_firmado);
        $this->assertNotNull($firma->profesional_firmado_en);

        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna->fresh()])->call('marcarFirmaProfesional', false);
        $this->assertFalse($firma->fresh()->profesional_firmado);

        foreach ([...self::VISTAS_SECCIONES, 'Modules/Intervencion/resources/views/livewire/plan-page.blade.php'] as $vista) {
            $this->assertStringNotContainsString('FirmaPlan::', File::get(base_path($vista)), $vista);
        }
        $this->assertStringNotContainsString('FirmaPlan::', File::get((string) (new ReflectionClass(PlanPage::class))->getFileName()));
    }

    /** TF-PG-56 — Activar y cerrar desde la página; sin firmas no se activa; sin motivo de cierre no se cierra. [positivo + negativo] */
    #[Test]
    public function tf_pg_56_activar_y_cerrar(): void
    {
        $this->pisoAna->update(['estado' => EstadoPlan::Borrador]);
        $this->actingAs($this->tsNorte);

        // Sin firmas, el servicio no lo activa aunque se llame directamente
        try {
            app(PlanDeIntervencionService::class)->activar($this->pisoAna->fresh(), $this->tsNorte);
            $this->fail('Sin firmas no se activa');
        } catch (DomainException) {
        }
        $this->assertSame(EstadoPlan::Borrador, $this->pisoAna->fresh()->estado);

        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna->fresh()])
            ->call('marcarFirmaProfesional', true)
            ->call('marcarFirmaCiudadano', true)
            ->call('activarPlan')
            ->assertSet('mensajeExito', 'Plan activado correctamente.');
        $this->assertSame(EstadoPlan::Activo, $this->pisoAna->fresh()->estado);

        // Cierre: sin motivo no hace nada; con un motivo que no existe, el servicio lo rechaza
        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna->fresh()])
            ->call('abrirModalCierre')
            ->call('confirmarCierrePlan');
        $this->assertNull($this->pisoAna->fresh()->fecha_cierre, 'Sin motivo no se cierra');
        try {
            app(PlanDeIntervencionService::class)->cerrar($this->pisoAna->fresh(), $this->tsNorte, 'inventado');
            $this->fail('Motivo de cierre no válido');
        } catch (DomainException) {
        }

        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna->fresh()])
            ->call('abrirModalCierre')
            ->set('motivoCierre', 'consecucion_objetivos')
            ->set('notasCierre', 'Objetivos cumplidos')
            ->call('confirmarCierrePlan')
            ->assertSet('mensajeExito', 'Plan cerrado correctamente.');
        $plan = $this->pisoAna->fresh();
        $this->assertSame(EstadoPlan::Cerrado, $plan->estado);
        $this->assertSame('consecucion_objetivos', $plan->motivo_cierre?->value);
        $this->assertStringContainsString('Cierre del plan: Cerrado por consecución de objetivos', (string) PlanCambio::where('plan_id', $plan->id)->latest('id')->value('motivo'));
    }

    /** TF-PG-57 — «Generar PDF» sigue descargando el PDF del plan. */
    #[Test]
    public function tf_pg_57_pdf(): void
    {
        $this->actingAs($this->tsNorte);

        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna])
            ->call('generarPdf')
            ->assertFileDownloaded(app(PlanPdfService::class)->nombre($this->pisoAna));
    }

    /** TF-PG-58 — Sin acceso al plan, cada sección responde 403 (no 404); sin edición, 403 en sus acciones. [negativo] */
    #[Test]
    public function tf_pg_58_secciones_403(): void
    {
        $sinRol = User::factory()->create();
        $this->actingAs($sinRol);
        foreach ([ObjetivosPlan::class, CompromisosPersonaPlan::class, ActuacionesAyuntamientoPlan::class, ParticipantesPlan::class] as $seccion) {
            Livewire::test($seccion, ['planId' => $this->pisoAna->id])->assertForbidden();
        }

        $this->actingAs($this->tsNorte2);
        $objetivo = $this->pisoAna->objetivos()->first();
        Livewire::test(ObjetivosPlan::class, ['planId' => $this->pisoAna->id])
            ->set('editarObjetivoId', $objetivo->id)
            ->call('eliminarObjetivo')
            ->assertForbidden();
        $this->assertNotNull($objetivo->fresh());

        $this->expectException(AuthorizationException::class);
        app(FirmasPlanService::class)->marcar($this->pisoAna, $this->tsNorte2, 'profesional', false);
    }

    /** TF-PG-61 — Quitar un participante cierra su participación (la fila queda); ni el responsable, ni en un plan cerrado, ni quien no edita. [positivo + negativo] */
    #[Test]
    public function tf_pg_61_quitar_participante(): void
    {
        $apoyo = PlanParticipante::create(['plan_id' => $this->pisoAna->id, 'user_id' => $this->tsNorte2->id, 'rol_en_plan' => 'Trabajadora social de apoyo', 'fecha_inicio' => now()->subMonth()->toDateString()]);
        $responsable = PlanParticipante::create(['plan_id' => $this->pisoAna->id, 'user_id' => $this->tsNorte->id, 'rol_en_plan' => 'Responsable', 'fecha_inicio' => now()->subMonth()->toDateString()]);

        // Quien no edita el plan: 403 y la participación sigue abierta
        $this->actingAs($this->tsNorte2);
        Livewire::test(ParticipantesPlan::class, ['planId' => $this->pisoAna->id])
            ->assertDontSeeHtml('quitarParticipante(')
            ->call('quitarParticipante', $apoyo->id)
            ->assertForbidden();
        $this->assertNull($apoyo->fresh()->fecha_fin);

        // El responsable del plan la quita: fecha de fin hoy, la fila no se borra y deja de verse
        $this->actingAs($this->tsNorte);
        Livewire::test(ParticipantesPlan::class, ['planId' => $this->pisoAna->id])
            ->assertSeeHtml('quitarParticipante('.$apoyo->id.')')
            ->assertDontSeeHtml('quitarParticipante('.$responsable->id.')')
            ->call('quitarParticipante', $apoyo->id)
            ->assertDispatched('plan-actualizado', mensaje: 'Participante retirado del plan.')
            ->assertDontSee('Trabajadora social de apoyo');
        $this->assertSame(now()->toDateString(), $apoyo->refresh()->fecha_fin?->toDateString());
        $this->assertFalse($this->pisoAna->participantesActivos()->whereKey($apoyo->id)->exists());

        // El responsable no se quita por aquí; una participación ya cerrada no se vuelve a cerrar
        Livewire::test(ParticipantesPlan::class, ['planId' => $this->pisoAna->id])
            ->call('quitarParticipante', $responsable->id)
            ->assertDispatched('toast', type: 'danger');
        $this->assertNull($responsable->fresh()->fecha_fin);

        try {
            app(ParticipantesPlanService::class)->retirar($this->pisoAna, $this->tsNorte, $apoyo->id);
            $this->fail('Una participación cerrada no se vuelve a cerrar');
        } catch (DomainException) {
        }

        // En un plan cerrado el equipo ya no cambia, y no se ofrece «Quitar»
        $otro = PlanParticipante::create(['plan_id' => $this->pisoAna->id, 'user_id' => $this->supNorte->id, 'rol_en_plan' => 'Supervisión', 'fecha_inicio' => now()->subWeek()->toDateString()]);
        DB::table('planes_intervencion')->where('id', $this->pisoAna->id)->update(['estado' => EstadoPlan::Cerrado->value]);
        Livewire::test(ParticipantesPlan::class, ['planId' => $this->pisoAna->id])
            ->assertDontSeeHtml('quitarParticipante(')
            ->call('quitarParticipante', $otro->id)
            ->assertDispatched('toast', type: 'danger');
        $this->assertNull($otro->fresh()->fecha_fin);
    }

    /** TF-PG-62 — DerivacionesPlan autoriza el plan en cada petición: sin acceso, 403 al montar y en las acciones siguientes. [negativo] */
    #[Test]
    public function tf_pg_62_derivaciones_plan_autoriza(): void
    {
        $sinRol = User::factory()->create();

        $this->actingAs($sinRol);
        Livewire::test(DerivacionesPlan::class, ['planId' => $this->pisoAna->id])->assertForbidden();

        // Montada por quien lo ve, una petición posterior de alguien sin acceso responde 403
        $this->actingAs($this->tsNorte);
        $seccion = Livewire::test(DerivacionesPlan::class, ['planId' => $this->pisoAna->id])->assertOk();
        $this->actingAs($sinRol);
        $seccion->call('verHistorial', 1)->assertForbidden();

        // PlanPage la monta con el plan ya autorizado
        $this->actingAs($this->tsNorte);
        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna])->assertSeeHtml('wire:name="intervencion.derivaciones-plan"');
    }

    /** TF-PG-63 — EncargosProfesionales autoriza historia y plan en cada petición: sin acceso, 403 al montar y después; un plan de otra historia, 404. [negativo] */
    #[Test]
    public function tf_pg_63_encargos_profesionales_autoriza(): void
    {
        $sinRol = User::factory()->create();
        $enHistoria = ['historiaId' => $this->historiaAna->id];
        $enPlan = ['historiaId' => $this->historiaAna->id, 'planId' => $this->pisoAna->id];

        $this->actingAs($sinRol);
        Livewire::test(EncargosProfesionales::class, $enHistoria)->assertForbidden();
        Livewire::test(EncargosProfesionales::class, $enPlan)->assertForbidden();

        // Montado por quien lo ve, una petición posterior de alguien sin acceso responde 403
        foreach ([$enHistoria, $enPlan] as $parametros) {
            $this->actingAs($this->tsNorte);
            $componente = Livewire::test(EncargosProfesionales::class, $parametros)->assertOk();
            $this->actingAs($sinRol);
            $componente->call('verHistorial', 1)->assertForbidden();
        }

        // El plan tiene que ser de la historia: con otra historia que sí ve, 404
        [, $otraHistoria] = $this->personaEnCentro($this->cssNorte, protegida: false, referencia: $this->tsNorte);
        $this->actingAs($this->tsNorte);
        Livewire::test(EncargosProfesionales::class, ['historiaId' => $otraHistoria->id, 'planId' => $this->pisoAna->id])->assertNotFound();

        // Las páginas lo montan con lo ya autorizado
        $this->actingAs($this->tsNorte);
        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna])->assertSeeHtml('wire:name="intervencion.encargos-profesionales"');
    }

    /** TF-PG-59 — Abrir el plan anota una lectura; montar las secciones y guardar en ellas, ninguna más (PG-3). [negativo de auditoría] */
    #[Test]
    public function tf_pg_59_una_sola_apertura(): void
    {
        $this->actingAs($this->tsNorte);
        $antes = $this->lecturas();

        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna]);
        $this->assertSame($antes + 1, $this->lecturas());

        foreach ([ObjetivosPlan::class, CompromisosPersonaPlan::class, ActuacionesAyuntamientoPlan::class, ParticipantesPlan::class] as $seccion) {
            Livewire::test($seccion, ['planId' => $this->pisoAna->id]);
        }
        Livewire::test(CompromisosPersonaPlan::class, ['planId' => $this->pisoAna->id])
            ->set('nuevoCompromisoDescripcion', 'Compromiso sin lectura')
            ->call('guardarCompromisoCiudadano');

        $this->assertSame($antes + 1, $this->lecturas(), 'Las secciones no anotan otra apertura');
    }

    /** TF-PG-60 — Un `wire:model.live` del catálogo de objetivos no toca firmas, UC ni PDF, y pesa poco. [techo] */
    #[Test]
    public function tf_pg_60_el_catalogo_no_repinta_el_plan(): void
    {
        $this->actingAs($this->tsNorte);
        $seccion = Livewire::test(ObjetivosPlan::class, ['planId' => $this->pisoAna->id])->call('abrirModalObjetivo');

        $consultas = [];
        DB::listen(function (QueryExecuted $consulta) use (&$consultas): void {
            $consultas[] = $consulta->sql;
        });
        $seccion->set('modoObjetivo', 'libre');

        $sql = implode("\n", $consultas);
        foreach (['firmas_plan', 'unidades_convivencia', 'piso_firmados'] as $tabla) {
            $this->assertStringNotContainsString($tabla, $sql, "El modal no consulta {$tabla}");
        }
        $this->assertLessThanOrEqual(30, count($consultas), 'Consultas al cambiar de modo: '.count($consultas));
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
}
