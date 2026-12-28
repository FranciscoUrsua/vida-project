<?php

namespace Modules\Agenda\Tests\Feature\Supervisor;

use App\Models\Ciudadano;
use App\Models\UnidadOrganizativa;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Enums\AccionCitaEvento;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Livewire\Supervisor\AusenciasSupervisorPage;
use Modules\Agenda\Livewire\Supervisor\Partials\ReasignacionPanel;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CitaEvento;
use Modules\Agenda\Models\ExcepcionProfesional;
use Modules\Agenda\Models\ReasignacionCita;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Models\Centro;
use Modules\Supervision\Services\SupervisionSidebarDataService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests funcionales TF-AGS-10 a TF-AGS-18 — Ausencias y reasignación.
 */
class AusenciasSupervisorTest extends TestCase
{
    use AgendaSupervisorTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->construirFixturesSupervisor();
    }

    // -------------------------------------------------------------------------
    // Helpers internos
    // -------------------------------------------------------------------------

    private function crearCiudadano(): Ciudadano
    {
        return Ciudadano::create([
            'nombre' => 'Ciudadana',
            'apellido1' => 'Test',
            'sexo' => 'F',
            'fecha_nacimiento' => '1985-06-15',
        ]);
    }

    private function crearExcepcionHoy(): ExcepcionProfesional
    {
        return ExcepcionProfesional::create([
            'usuario_id' => $this->profesional1->id,
            'centro_id' => $this->centro->id,
            'tipo' => 'baja_medica',
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->toDateString(),
            'afecta_disponibilidad' => true,
            'origen' => 'manual',
            'creado_por_id' => $this->supervisor->id,
        ]);
    }

    private function crearCitaCanceladaAusencia(int $ciudadanoId): Cita
    {
        $tipoSlot = $this->crearTipoSlot();

        return Cita::create([
            'slot_id' => $this->slotDeCita($tipoSlot, now()->toDateString(), EstadoSlot::Anulado)->id,
            'ciudadano_id' => $ciudadanoId,
            'profesional_id' => $this->profesional1->id,
            'tipo_slot_id' => $tipoSlot->id,
            'centro_id' => $this->centro->id,
            'fecha' => now()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
            'estado' => EstadoCita::Cancelada->value,
            'motivo_cancelacion' => 'Ausencia del profesional',
            'origen' => 'interno',
        ]);
    }

    /**
     * Slot del profesional 1 a las 10:00 en la fecha y estado dados. Toda cita
     * tiene slot (citas.slot_id no admite nulos): al cancelarse por ausencia
     * conserva el suyo, que queda anulado.
     *
     * @param TipoSlot $tipoSlot
     * @param string $fecha
     * @param EstadoSlot $estado
     *
     * @return Slot
     */
    private function slotDeCita(TipoSlot $tipoSlot, string $fecha, EstadoSlot $estado): Slot
    {
        $linea = $this->crearLineaCuadrante($this->profesional1);

        return Slot::create([
            'linea_cuadrante_id' => $linea->id,
            'usuario_id' => $this->profesional1->id,
            'centro_id' => $this->centro->id,
            'tipo_slot_id' => $tipoSlot->id,
            'fecha' => $fecha,
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
            'estado' => $estado->value,
        ]);
    }

    private function crearSlotUrgencia(): Slot
    {
        $tipoSlot = $this->crearTipoSlot();
        $linea = $this->crearLineaCuadrante($this->profesional2);

        return Slot::create([
            'linea_cuadrante_id' => $linea->id,
            'usuario_id' => $this->profesional2->id,
            'centro_id' => $this->centro->id,
            'tipo_slot_id' => $tipoSlot->id,
            'fecha' => now()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
            'estado' => EstadoSlot::BloqueadoUrgencia->value,
        ]);
    }

    // -------------------------------------------------------------------------
    // Tests
    // -------------------------------------------------------------------------

    /**
     * TF-AGS-10 — Profesional con ausencia sobrevenida aparece en el panel de ausencias.
     */
    #[Test]
    public function profesional_con_ausencia_aparece_en_panel(): void
    {
        $this->crearExcepcionHoy();
        $ciudadano = $this->crearCiudadano();
        $this->crearCitaCanceladaAusencia($ciudadano->id);
        $this->crearCitaCanceladaAusencia($ciudadano->id);
        $this->crearCitaCanceladaAusencia($ciudadano->id);

        $component = Livewire::actingAs($this->supervisor)
            ->test(AusenciasSupervisorPage::class);

        $this->assertCount(1, $component->get('ausenciasHoy'));
        $this->assertCount(3, $component->get('citasPendientes'));
    }

    /**
     * TF-AGS-12 — El panel de reasignación muestra los slots de urgencia primero.
     */
    #[Test]
    public function panel_reasignacion_muestra_urgencias_primero(): void
    {
        $ciudadano = $this->crearCiudadano();
        $cita = $this->crearCitaCanceladaAusencia($ciudadano->id);

        // Dos urgencias de profesional2 y profesional3
        $tipoSlot = $this->crearTipoSlot();
        $linea2 = $this->crearLineaCuadrante($this->profesional2);
        $linea3 = $this->crearLineaCuadrante($this->profesional3);

        $urg2 = Slot::create(['linea_cuadrante_id' => $linea2->id, 'usuario_id' => $this->profesional2->id, 'centro_id' => $this->centro->id, 'tipo_slot_id' => $tipoSlot->id, 'fecha' => now()->toDateString(), 'hora_inicio' => '10:00', 'hora_fin' => '10:30', 'estado' => EstadoSlot::BloqueadoUrgencia->value]);
        $urg3 = Slot::create(['linea_cuadrante_id' => $linea3->id, 'usuario_id' => $this->profesional3->id, 'centro_id' => $this->centro->id, 'tipo_slot_id' => $tipoSlot->id, 'fecha' => now()->toDateString(), 'hora_inicio' => '10:00', 'hora_fin' => '10:30', 'estado' => EstadoSlot::BloqueadoUrgencia->value]);

        // Un slot ordinario
        $ord = Slot::create(['linea_cuadrante_id' => $linea2->id, 'usuario_id' => $this->profesional2->id, 'centro_id' => $this->centro->id, 'tipo_slot_id' => $tipoSlot->id, 'fecha' => now()->toDateString(), 'hora_inicio' => '11:00', 'hora_fin' => '11:30', 'estado' => EstadoSlot::Disponible->value]);

        // Actualizar la cita con el tipo_slot_id correcto
        $cita->update(['tipo_slot_id' => $tipoSlot->id]);

        $panel = Livewire::actingAs($this->supervisor)
            ->test(ReasignacionPanel::class, ['citaId' => $cita->id]);

        $slots = $panel->get('slotsDisponiblesHoy');

        $this->assertCount(3, $slots);
        // Los primeros 2 deben ser urgencias
        $this->assertEquals(EstadoSlot::BloqueadoUrgencia, $slots->first()->estado);
    }

    /**
     * TF-AGS-13 — Reasignar una cita crea ReasignacionCita y actualiza la cita y el slot.
     */
    #[Test]
    public function reasignar_cita_crea_registro_y_actualiza_estado(): void
    {
        $ciudadano = $this->crearCiudadano();
        $cita = $this->crearCitaCanceladaAusencia($ciudadano->id);
        $slotUrg = $this->crearSlotUrgencia();

        $cita->update(['tipo_slot_id' => $slotUrg->tipo_slot_id]);

        Livewire::actingAs($this->supervisor)
            ->test(ReasignacionPanel::class, ['citaId' => $cita->id])
            ->call('confirmarReasignacion', $slotUrg->id);

        $this->assertDatabaseHas('reasignaciones_cita', [
            'cita_id' => $cita->id,
            'slot_nuevo_id' => $slotUrg->id,
            'profesional_nuevo_id' => $this->profesional2->id,
        ]);

        $this->assertEquals(EstadoCita::Confirmada, $cita->fresh()->estado);
        $this->assertEquals(EstadoSlot::Reservado, $slotUrg->fresh()->estado);
    }

    /**
     * TF-AGS-15 — Descartar una cita la deja cancelada con el motivo correcto.
     */
    #[Test]
    public function descartar_cita_actualiza_motivo_sin_reasignacion(): void
    {
        $ciudadano = $this->crearCiudadano();
        $cita = $this->crearCitaCanceladaAusencia($ciudadano->id);

        Livewire::actingAs($this->supervisor)
            ->test(AusenciasSupervisorPage::class)
            ->call('descartar', $cita->id);

        $citaActualizada = $cita->fresh();
        $this->assertStringContainsString('descartada', $citaActualizada->motivo_cancelacion);
        $this->assertEquals(EstadoCita::Cancelada, $citaActualizada->estado);
        $this->assertNull(ReasignacionCita::where('cita_id', $cita->id)->first());
    }

    /**
     * TF-AGS-16 — Si no hay slots disponibles hoy, el panel lo indica.
     */
    #[Test]
    public function panel_indica_cuando_no_hay_slots_disponibles(): void
    {
        $ciudadano = $this->crearCiudadano();
        $cita = $this->crearCitaCanceladaAusencia($ciudadano->id);

        $panel = Livewire::actingAs($this->supervisor)
            ->test(ReasignacionPanel::class, ['citaId' => $cita->id]);

        $this->assertCount(0, $panel->get('slotsDisponiblesHoy'));
        $panel->assertSee('No hay slots disponibles');
    }

    /**
     * TF-AGS-17 — Un no-show de ciudadano aparece en su sección y no en ausencias sobrevenidas.
     */
    #[Test]
    public function noshow_ciudadano_aparece_en_seccion_correcta(): void
    {
        $tipoSlot = $this->crearTipoSlot();
        $ciudadano = $this->crearCiudadano();

        Cita::create([
            'slot_id' => $this->slotDeCita($tipoSlot, now()->toDateString(), EstadoSlot::Reservado)->id,
            'ciudadano_id' => $ciudadano->id,
            'profesional_id' => $this->profesional1->id,
            'tipo_slot_id' => $tipoSlot->id,
            'centro_id' => $this->centro->id,
            'fecha' => now()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
            'estado' => EstadoCita::NoShowCiudadano->value,
            'origen' => 'interno',
        ]);

        $component = Livewire::actingAs($this->supervisor)
            ->test(AusenciasSupervisorPage::class);

        $this->assertCount(1, $component->get('noshowsCiudadanos'));
        $this->assertCount(0, $component->get('citasPendientes'));
    }

    /**
     * TF-AGS-18 — La pantalla de ausencias no muestra citas de días anteriores.
     */
    #[Test]
    public function ausencias_no_muestra_citas_de_ayer(): void
    {
        $tipoSlot = $this->crearTipoSlot();
        $ciudadano = $this->crearCiudadano();

        Cita::create([
            'slot_id' => $this->slotDeCita($tipoSlot, now()->subDay()->toDateString(), EstadoSlot::Anulado)->id,
            'ciudadano_id' => $ciudadano->id,
            'profesional_id' => $this->profesional1->id,
            'tipo_slot_id' => $tipoSlot->id,
            'centro_id' => $this->centro->id,
            'fecha' => now()->subDay()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
            'estado' => EstadoCita::Cancelada->value,
            'motivo_cancelacion' => 'Ausencia del profesional',
            'origen' => 'interno',
        ]);

        $component = Livewire::actingAs($this->supervisor)
            ->test(AusenciasSupervisorPage::class);

        $this->assertCount(0, $component->get('citasPendientes'));
    }

    /**
     * TF-LFM-01 — Registrar una ausencia con el cuadrante publicado cancela la cita, deja su evento, y
     * el menú y la bandeja la cuentan hasta que se gestiona, aunque la ausencia se retire (D-05).
     */
    #[Test]
    public function tf_lfm_01_el_contador_y_la_bandeja_coinciden(): void
    {
        $cita = $this->crearCitaCanceladaAusencia($this->crearCiudadano()->id);
        $cita->slot->update(['estado' => EstadoSlot::Reservado]);
        $cita->slot->lineaCuadrante->update(['fecha' => now()->toDateString()]);
        $cita->update(['estado' => EstadoCita::Confirmada, 'motivo_cancelacion' => null]);
        $contador = fn (): int => app(SupervisionSidebarDataService::class)->citasPorReasignar($this->supervisor);
        $this->assertSame(0, $contador());

        $excepcion = $this->crearExcepcionHoy();

        $this->assertSame(EstadoCita::Cancelada, $cita->fresh()->estado);
        $this->assertSame(1, CitaEvento::where('cita_id', $cita->id)->where('accion', AccionCitaEvento::CitaCancelada)->count());
        $this->assertSame(1, $contador());
        $pagina = Livewire::actingAs($this->supervisor)->test(AusenciasSupervisorPage::class);
        $this->assertCount(1, $pagina->get('citasPendientes'));
        $this->assertCount(0, $pagina->get('citasSinAusencia'));

        $excepcion->delete();
        $pagina = Livewire::actingAs($this->supervisor)->test(AusenciasSupervisorPage::class)
            ->assertSee('Canceladas por una ausencia ya retirada');
        $this->assertSame(1, $contador());

        $pagina->call('descartar', $cita->id)->assertDontSee('Canceladas por una ausencia ya retirada');
        $this->assertSame(0, $contador());
    }

    /** TF-LFM-02 — Ni las canceladas por otro motivo ni las de otro centro cuentan, se ven o se reasignan. [negativo] */
    #[Test]
    public function tf_lfm_02_solo_las_del_centro_y_por_ausencia(): void
    {
        $slot = $this->crearSlotUrgencia();
        $otroMotivo = $this->crearCitaCanceladaAusencia($this->crearCiudadano()->id);
        $otroMotivo->update(['motivo_cancelacion' => 'A solicitud del ciudadano']);
        $otroCentro = Centro::create(['tipo_centro_id' => $this->tipoCentroId(), 'nombre' => 'Otro centro', 'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => UnidadOrganizativa::create(['nombre' => 'Otra UO', 'tipo' => 'centro', 'activa' => true])->id, 'fecha_alta' => now()->toDateString()]);
        $ajena = $this->crearCitaCanceladaAusencia($this->crearCiudadano()->id);
        $ajena->update(['centro_id' => $otroCentro->id]);

        $this->assertSame(0, app(SupervisionSidebarDataService::class)->citasPorReasignar($this->supervisor));
        foreach ([$otroMotivo, $ajena] as $cita) {
            Livewire::actingAs($this->supervisor)->test(AusenciasSupervisorPage::class)->call('descartar', $cita->id);
            Livewire::actingAs($this->supervisor)->test(ReasignacionPanel::class, ['citaId' => $cita->id])->call('confirmarReasignacion', $slot->id);
            $this->assertSame([EstadoCita::Cancelada, $cita->motivo_cancelacion], [$cita->fresh()->estado, $cita->fresh()->motivo_cancelacion]);
        }
        $this->assertSame(0, ReasignacionCita::count());
    }
}
