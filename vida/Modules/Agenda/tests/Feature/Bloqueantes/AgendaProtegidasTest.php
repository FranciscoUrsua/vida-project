<?php

namespace Modules\Agenda\Tests\Feature\Bloqueantes;

use App\Models\Ciudadano;
use App\Models\User;
use App\Services\AmbitoUsuario;
use App\Services\PresentacionPersona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Enums\HerramientaCita;
use Modules\Agenda\Enums\ModalidadCita;
use Modules\Agenda\Enums\OrigenPermitidoSlot;
use Modules\Agenda\Livewire\Citas\AgendaCentroPage;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Models\Centro;
use Modules\Intervencion\Http\Livewire\AgendaPage;
use Modules\Intervencion\Services\EncargoService;
use Modules\Intervencion\Tests\Concerns\EncargoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El nombre de una persona protegida en la agenda sigue la regla de la ficha para cada rol (B12
 * de los bloqueantes de la 1.0, `PresentacionPersona::nombreEnAgenda`): quien no la gestiona la
 * ve enmascarada; su profesional y la dirección del centro, con su identidad.
 *
 * @see docs/instrucciones-cli/2026-12-bloqueantes-1-0.md (fase 3, TF-BLQ-29 y 30)
 */
class AgendaProtegidasTest extends TestCase
{
    use EncargoTestSetup;
    use RefreshDatabase;

    private TipoCita $tipoCita;

    private TipoSlot $tipoSlot;

    private Carbon $dia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncargo();
        $this->dia = today()->nextWeekday();
        $this->tipoSlot = TipoSlot::factory()->create(['nombre' => 'Entrevista', 'duracion_minutos' => 45, 'origen_permitido' => OrigenPermitidoSlot::Ambos->value]);
        $this->tipoCita = TipoCita::create([
            'codigo' => 'entrevista', 'nombre' => 'Entrevista', 'etiqueta_publica' => 'Entrevista',
            'herramienta' => HerramientaCita::Ninguna, 'modalidad_defecto' => ModalidadCita::Presencial,
            'requiere_historia_social' => false, 'activo' => true,
        ]);
        $this->tipoCita->tiposSlot()->attach($this->tipoSlot);
    }

    /** TF-BLQ-29 — En la agenda del centro, quien no gestiona a la protegida (la ventanilla, con una protegida de otro centro) la ve enmascarada; su profesional y la dirección, con identidad. [negativo] */
    #[Test]
    public function tf_blq_29_agenda_enmascara(): void
    {
        $this->citaDe($this->marta, $this->tsNorte, $this->cssNorte, '10:00');
        $nombre = $this->marta->nombre_completo;
        // Protegida del CSS Sur con una cita en el CSS Norte: la ventanilla del Norte no la gestiona (F4-1)
        [$deSur] = $this->personaEnCentro($this->cssSur, protegida: true);
        $citaSur = $this->citaDe($deSur, $this->tsNorte2, $this->cssNorte, '12:00');
        $ventanilla = $this->profesionalCon('ventanilla.norte', 'consulta_basica', $this->cssNorte, 'Auxiliar administrativo/a');

        $this->agendaCentro($ventanilla)
            ->assertSee($this->tsNorte2->nombreVisible())
            ->assertDontSee($deSur->nombre_completo);
        // Ni en el detalle de la cita (antes sin filtro)
        $this->actingAs($ventanilla)->get(route('agenda.citas.show', $citaSur))
            ->assertOk()
            ->assertDontSee($deSur->nombre_completo)
            ->assertSee(PresentacionPersona::NOMBRE_PROTEGIDO);
        $this->flushSession();
        $this->agendaCentro($this->directoraNorte)->assertSee($nombre);

        // Su profesional, en su agenda propia
        $this->actingAs($this->tsNorte);
        Livewire::test(AgendaPage::class)->set('vista', 'dia')->set('fechaAncla', $this->dia->toDateString())->assertSee($nombre);

        // El punto único decide igual para cada rol
        $this->assertSame(PresentacionPersona::NOMBRE_PROTEGIDO, PresentacionPersona::nombreEnAgenda($deSur, $ventanilla));
        $this->assertSame($nombre, PresentacionPersona::nombreEnAgenda($this->marta, $this->directoraNorte));
    }

    /** TF-BLQ-30 — El profesional de encargo con el encargo cerrado ve su cita con la protegida enmascarada; con el encargo abierto, con identidad. [negativo] */
    #[Test]
    public function tf_blq_30_encargo_cerrado(): void
    {
        $encargo = $this->encargoAceptado($this->historiaMarta, $this->abogadaVallecas);
        $this->citaDe($this->marta, $this->abogadaVallecas, $this->ciamVallecas, '11:00');
        $nombre = $this->marta->nombre_completo;

        $this->agendaPropia($this->abogadaVallecas)->assertSee($nombre);

        app(EncargoService::class)->cerrar($encargo, 'Se informa de los recursos de defensa.', $this->abogadaVallecas);
        app(AmbitoUsuario::class)->olvidar();

        $this->agendaPropia($this->abogadaVallecas)
            ->assertDontSee($nombre)
            ->assertSee(PresentacionPersona::NOMBRE_PROTEGIDO);
    }

    /** @return Testable<AgendaCentroPage> */
    private function agendaCentro(User $usuario): Testable
    {
        app(AmbitoUsuario::class)->olvidar();

        return Livewire::actingAs($usuario)
            ->withQueryParams(['centro' => $this->cssNorte->id, 'vista' => 'dia', 'fecha' => $this->dia->toDateString()])
            ->test(AgendaCentroPage::class);
    }

    /** @return Testable<Component> */
    private function agendaPropia(User $usuario): Testable
    {
        return Livewire::actingAs($usuario)->test(AgendaPage::class)
            ->set('vista', 'dia')
            ->set('fechaAncla', $this->dia->toDateString());
    }

    private function citaDe(Ciudadano $persona, User $profesional, Centro $centro, string $hora): Cita
    {
        $cuadrante = CuadranteMes::firstOrCreate(
            ['centro_id' => $centro->id, 'anyo' => $this->dia->year, 'mes' => $this->dia->month],
            ['estado' => EstadoCuadrante::Publicado->value, 'generado_con_ia' => false, 'generado_automaticamente' => false, 'publicado_en' => now()],
        );
        $linea = LineaCuadrante::firstOrCreate(
            ['cuadrante_mes_id' => $cuadrante->id, 'usuario_id' => $profesional->id, 'fecha' => $this->dia->toDateString()],
            ['centro_id' => $centro->id, 'franjas' => [['tipo' => 'atencion', 'inicio' => '09:00', 'fin' => '14:00']], 'anulada' => false],
        );
        // La agenda del centro solo pinta a quien tiene perfil horario vigente en él
        PerfilHorarioProfesional::updateOrCreate(
            ['usuario_id' => $profesional->id, 'centro_id' => $centro->id],
            ['jornada_semanal_horas' => 25, 'horario_habitual' => ['1' => [['inicio' => '09:00', 'fin' => '14:00']]], 'vigente_desde' => '2026-01-01', 'activo' => true],
        );
        $fin = Carbon::parse($hora)->addMinutes(45)->format('H:i');
        $slot = Slot::create([
            'linea_cuadrante_id' => $linea->id, 'usuario_id' => $profesional->id, 'centro_id' => $centro->id,
            'tipo_slot_id' => $this->tipoSlot->id, 'fecha' => $this->dia->toDateString(),
            'hora_inicio' => $hora, 'hora_fin' => $fin, 'estado' => EstadoSlot::Reservado->value,
        ]);

        return Cita::create([
            'slot_id' => $slot->id, 'tipo_slot_id' => $slot->tipo_slot_id, 'modo_asignacion' => 'profesional_concreto',
            'ciudadano_id' => $persona->id, 'profesional_id' => $profesional->id, 'centro_id' => $centro->id,
            'tipo_cita_id' => $this->tipoCita->id, 'fecha' => $this->dia->toDateString(),
            'hora_inicio' => $hora, 'hora_fin' => $fin, 'estado' => 'confirmada', 'origen' => 'interno', 'modalidad' => 'presencial',
        ]);
    }
}
