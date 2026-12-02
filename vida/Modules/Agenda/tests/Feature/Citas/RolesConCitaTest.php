<?php

namespace Modules\Agenda\Tests\Feature\Citas;

use App\Filament\Resources\TipoCentroResource\Pages\EditTipoCentro;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Enums\ModoAsignacionCita;
use Modules\Agenda\Enums\MotivoReasignacion;
use Modules\Agenda\Enums\PedidoPor;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Agenda\Services\DisponibilidadService;
use Modules\Agenda\Services\GestionAusenciaService;
use Modules\Agenda\Tests\Concerns\AgendaCentroTestSetup;
use Modules\Centro\Models\SegmentoPoblacion;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Centro\Services\TipoCentro\TipoCentroService;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Usuarios\Models\Cargo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Solo tienen cita los profesionales con alguno de los roles que el tipo de centro
 * configura (DS-2026-12-02-12): la agenda del centro, los huecos que se ofrecen, la
 * citación, la reprogramación y la reasignación.
 */
class RolesConCitaTest extends TestCase
{
    use AgendaCentroTestSetup;
    use RefreshDatabase;

    private const LUNES_SIGUIENTE = '2026-10-12';

    /** Auxiliar solo con consulta básica, con perfil horario y huecos en el centro. */
    private User $soloConsulta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAgendaCentro();

        $cargo = Cargo::where('slug', 'auxss')->sole();
        $this->soloConsulta = $this->usuarioCitas('soloconsulta', ['consulta_basica'], $cargo);
        $this->perfilHorario($this->soloConsulta, $this->centro);
        $this->materializarSlots($this->soloConsulta);
    }

    /** TF-RCC-01 — Un tipo de centro nuevo da cita a intervención y consulta profesional. */
    #[Test]
    public function tf_rcc_01_valor_por_defecto(): void
    {
        $this->assertSame(['intervencion', 'consulta_profesional'], $this->centro->tipoCentro->fresh()->roles_con_cita);
        $this->assertSame(['intervencion', 'consulta_profesional'], app(ConfiguracionEfectivaCentro::class)->rolesConCita($this->centro));
    }

    /** TF-RCC-02 — La agenda del centro no pinta a quien no tiene un rol con cita. [negativo] */
    #[Test]
    public function tf_rcc_02_agenda_del_centro(): void
    {
        $agenda = $this->agenda($this->consulta, self::LUNES_SIGUIENTE);

        $this->assertNotNull($agenda->profesional($this->tsr->id));
        // Intervención + consulta básica: tiene cita por intervención
        $this->assertNotNull($agenda->profesional($this->auxiliar->id));
        $this->assertNull($agenda->profesional($this->soloConsulta->id));
    }

    /** TF-RCC-03 — Los huecos que se ofrecen (bandeja, nueva cita, Cita Previa) no incluyen los suyos. [negativo] */
    #[Test]
    public function tf_rcc_03_huecos_ofrecidos(): void
    {
        $slots = app(DisponibilidadService::class)->obtenerSlotsDe(
            null, $this->centro->id, [$this->slotEntrevista->id], Carbon::parse(self::LUNES_SIGUIENTE), Carbon::parse(self::LUNES_SIGUIENTE)->addDays(4),
        );

        $this->assertContains($this->tsr->id, $slots->pluck('usuario_id'));
        $this->assertNotContains($this->soloConsulta->id, $slots->pluck('usuario_id'));
    }

    /** TF-RCC-04 — Citar en su agenda se rechaza y no queda nada. [negativo] */
    #[Test]
    public function tf_rcc_04_citar_rechazado(): void
    {
        $slot = $this->slotDe($this->soloConsulta, self::LUNES_SIGUIENTE, '09:00');

        try {
            app(CitacionService::class)->citarDirecto([
                'ciudadano_id' => $this->juan->id,
                'centro_id' => $this->centro->id,
                'tipo_cita_id' => $this->tipoInformacion->id,
                'urgencia' => 'ordinaria',
                'destino' => 'profesional_concreto',
                'profesional_destino_id' => $this->soloConsulta->id,
            ], $slot, ModoAsignacionCita::ProfesionalConcreto, $this->consulta);
            $this->fail('Se ha dado cita a un profesional sin rol con cita.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('no da citas', $e->getMessage());
        }

        $this->assertFalse(Cita::where('slot_id', $slot->id)->exists());
        $this->assertSame(EstadoSlot::Disponible, $slot->fresh()->estado);
    }

    /** TF-RCC-05 — Reprogramar a un hueco suyo se rechaza; la cita sigue como estaba. [negativo] */
    #[Test]
    public function tf_rcc_05_reprogramar_rechazado(): void
    {
        $slot = $this->slotDe($this->soloConsulta, self::LUNES_SIGUIENTE, '11:00');

        $this->expectException(LogicException::class);
        try {
            app(CitacionService::class)->reprogramar($this->citaFutura, $slot, PedidoPor::Ciudadano, 'A solicitud del ciudadano', $this->consulta);
        } finally {
            $this->assertSame($this->tsr->id, $this->citaFutura->fresh()->profesional_id);
            $this->assertFalse(Cita::where('slot_id', $slot->id)->exists());
        }
    }

    /** TF-RCC-06 — La reasignación del supervisor tampoco lo admite. [negativo] */
    #[Test]
    public function tf_rcc_06_reasignar_rechazado(): void
    {
        $slot = $this->slotDe($this->soloConsulta, self::LUNES_SIGUIENTE, '13:00');

        $this->expectException(LogicException::class);
        try {
            app(GestionAusenciaService::class)->reasignar($this->citaFutura, $slot, $this->supervisor->id, MotivoReasignacion::BajaSobrevenida->value);
        } finally {
            $this->assertSame($this->tsr->id, $this->citaFutura->fresh()->profesional_id);
        }
    }

    /** TF-RCC-07 — Lo decide la configuración del tipo, no el código: con consulta básica, al revés. */
    #[Test]
    public function tf_rcc_07_configurable(): void
    {
        app(TipoCentroService::class)->actualizar($this->centro->tipoCentro, ['roles_con_cita' => ['consulta_basica']], $this->admin);

        $agenda = $this->agenda($this->consulta, self::LUNES_SIGUIENTE);
        $this->assertNotNull($agenda->profesional($this->soloConsulta->id));
        // La auxiliar tiene también consulta básica
        $this->assertNotNull($agenda->profesional($this->auxiliar->id));
        $this->assertNull($agenda->profesional($this->tsr->id));

        $slot = $this->slotDe($this->tsr, self::LUNES_SIGUIENTE, '09:00');
        $this->expectException(LogicException::class);
        app(CitacionService::class)->reprogramar($this->citaFutura, $slot, PedidoPor::Ciudadano, 'A solicitud del ciudadano', $this->consulta);
    }

    /** TF-RCC-08 — Sin ningún rol marcado, nadie tiene cita en los centros del tipo. */
    #[Test]
    public function tf_rcc_08_sin_roles(): void
    {
        app(TipoCentroService::class)->actualizar($this->centro->tipoCentro, ['roles_con_cita' => []], $this->admin);

        $this->assertSame([], $this->agenda($this->consulta, self::LUNES_SIGUIENTE)->profesionales);
        $this->assertTrue(app(DisponibilidadService::class)->obtenerSlotsDe(
            null, $this->centro->id, [$this->slotEntrevista->id], Carbon::parse(self::LUNES_SIGUIENTE), Carbon::parse(self::LUNES_SIGUIENTE)->addDays(4),
        )->isEmpty());
    }

    /** TF-RCC-09 — Se configura en Filament; un rol que no existe se rechaza. [negativo] */
    #[Test]
    public function tf_rcc_09_filament(): void
    {
        $this->actingAs($this->admin);
        $tipo = $this->centro->tipoCentro;
        // El formulario exige público y tipos de plan, que el escenario de citas no tiene
        $tipo->segmentos()->attach(SegmentoPoblacion::firstOrCreate(['slug' => 'poblacion_general'], ['nombre' => 'Población general', 'activo' => true]));
        $tipo->tiposPlan()->attach(TipoPlan::updateOrCreate(['slug' => 'piso'], ['nombre' => 'PISO', 'ambito' => 'asp', 'es_principal' => true, 'activo' => true]));

        Livewire::test(EditTipoCentro::class, ['record' => $tipo->getRouteKey()])
            ->assertFormSet(['roles_con_cita' => ['intervencion', 'consulta_profesional']])
            ->fillForm(['roles_con_cita' => ['intervencion']])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(['intervencion'], $tipo->fresh()->roles_con_cita);

        $this->expectException(DomainException::class);
        app(TipoCentroService::class)->actualizar($tipo->fresh(), ['roles_con_cita' => ['intervencion', 'no_existe']], $this->admin);
    }
}
