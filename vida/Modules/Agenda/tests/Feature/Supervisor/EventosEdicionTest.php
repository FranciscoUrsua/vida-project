<?php

namespace Modules\Agenda\Tests\Feature\Supervisor;

use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Livewire\Supervisor\EventosSupervisorPage;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoSlot;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Agenda\Services\EventoInternoService;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Cierre de la 1.0, fase 1, paso 2: editar un evento interno libera los huecos que ya no corresponden
 * y bloquea los nuevos, en una transacción (TF-CIE-05 a 07).
 */
class EventosEdicionTest extends TestCase
{
    use AgendaSupervisorTestHelpers;
    use RefreshDatabase;

    private TipoSlot $tipoSlot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->construirFixturesSupervisor();
        $this->tipoSlot = $this->crearTipoSlot();

        // 10:00 a 13:00 en huecos de 30 minutos para los dos primeros profesionales
        foreach ([$this->profesional1, $this->profesional2] as $profesional) {
            $linea = $this->crearLineaCuadrante($profesional);
            foreach (['10:00', '10:30', '11:00', '11:30', '12:00', '12:30'] as $hora) {
                Slot::create([
                    'linea_cuadrante_id' => $linea->id, 'usuario_id' => $profesional->id, 'centro_id' => $this->centro->id,
                    'tipo_slot_id' => $this->tipoSlot->id, 'fecha' => now()->toDateString(), 'hora_inicio' => $hora,
                    'hora_fin' => now()->setTimeFromTimeString($hora)->addMinutes(30)->format('H:i'),
                    'estado' => EstadoSlot::Disponible->value,
                ]);
            }
        }
    }

    /** TF-CIE-05 — Al cambiar la hora de un evento, los huecos antiguos quedan libres y los nuevos bloqueados. [negativo] */
    #[Test]
    public function tf_cie_05_mover_un_evento(): void
    {
        $evento = $this->crearEvento('10:00', [$this->profesional1->id]);
        $this->assertSame(['10:00', '10:30'], $this->bloqueados($this->profesional1));

        $this->editar($evento, '12:00', [$this->profesional1->id]);

        $this->assertSame(['12:00', '12:30'], $this->bloqueados($this->profesional1));
        $this->assertSame('12:00', substr((string) $evento->fresh()->hora_inicio, 0, 5));
    }

    /** TF-CIE-06 — Al quitar un convocado, sus huecos quedan libres; los del resto siguen bloqueados. [negativo] */
    #[Test]
    public function tf_cie_06_quitar_un_convocado(): void
    {
        $evento = $this->crearEvento('11:00', [$this->profesional1->id, $this->profesional2->id]);
        $this->assertSame(['11:00', '11:30'], $this->bloqueados($this->profesional2));

        $this->editar($evento, '11:00', [$this->profesional1->id]);

        $this->assertSame([], $this->bloqueados($this->profesional2));
        $this->assertSame(['11:00', '11:30'], $this->bloqueados($this->profesional1));
        $this->assertSame([$this->profesional1->id], $evento->fresh()->profesionales()->pluck('users.id')->map(fn ($id) => (int) $id)->all());
    }

    /** TF-CIE-07 — Un fallo a mitad de la edición no deja huecos a medias ni el evento cambiado (transacción). [negativo] */
    #[Test]
    public function tf_cie_07_edicion_atomica(): void
    {
        $evento = $this->crearEvento('10:00', [$this->profesional1->id]);

        // El bloqueo de la franja nueva falla después de liberar la anterior
        $this->app->instance(BloqueoAgendaEventoService::class, new class extends BloqueoAgendaEventoService
        {
            public function agregarProfesionales(EventoAgenda $evento, array $usuarioIds): array
            {
                throw new RuntimeException('Fallo simulado al bloquear');
            }
        });

        try {
            app(EventoInternoService::class)->modificar($evento->fresh(), $this->datos('12:00'), [$this->profesional1->id]);
            $this->fail('La edición tenía que fallar.');
        } catch (RuntimeException $e) {
            $this->assertSame('Fallo simulado al bloquear', $e->getMessage());
        }

        $this->assertSame(['10:00', '10:30'], $this->bloqueados($this->profesional1));
        $this->assertSame('10:00', substr((string) $evento->fresh()->hora_inicio, 0, 5));
    }

    /**
     * @param list<int> $convocados
     */
    private function crearEvento(string $hora, array $convocados): EventoAgenda
    {
        Livewire::actingAs($this->supervisor)->test(EventosSupervisorPage::class)
            ->set('form.nombre', 'Reunión de equipo')
            ->set('form.fecha', now()->toDateString())
            ->set('form.hora_inicio', $hora)
            ->set('form.duracion_minutos', '60')
            ->set('form.tipo_evento', 'coordinacion')
            ->set('form.profesionales_ids', $convocados)
            ->call('crear')
            ->assertHasNoErrors();

        return EventoAgenda::where('titulo', 'Reunión de equipo')->latest('id')->firstOrFail();
    }

    /**
     * @param list<int> $convocados
     */
    private function editar(EventoAgenda $evento, string $hora, array $convocados): void
    {
        Livewire::actingAs($this->supervisor)->test(EventosSupervisorPage::class)
            ->call('abrirEdicion', $evento->id)
            ->set('formEdicion.hora_inicio', $hora)
            ->set('formEdicion.duracion_minutos', '60')
            ->set('formEdicion.profesionales_ids', $convocados)
            ->call('actualizar')
            ->assertHasNoErrors();
    }

    /**
     * @return array{titulo: string, fecha: string, hora_inicio: string, hora_fin: string, tipo_evento: string, espacio_id: null}
     */
    private function datos(string $hora): array
    {
        return [
            'titulo' => 'Reunión de equipo', 'fecha' => now()->toDateString(), 'hora_inicio' => $hora,
            'hora_fin' => now()->setTimeFromTimeString($hora)->addHour()->format('H:i'), 'tipo_evento' => 'coordinacion', 'espacio_id' => null,
        ];
    }

    /**
     * @return list<string>
     */
    private function bloqueados(User $profesional): array
    {
        return Slot::where('usuario_id', $profesional->id)->where('estado', EstadoSlot::BloqueadoEvento->value)
            ->orderBy('hora_inicio')->pluck('hora_inicio')->map(fn ($h) => substr((string) $h, 0, 5))->all();
    }
}
