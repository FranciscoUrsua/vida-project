<?php

namespace Modules\Agenda\Tests\Feature\Dinamizadora;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Comunitaria\Services\ReunionComunitariaService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use Modules\Intervencion\Http\Livewire\AgendaPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-COM-48 — Calendario del profesional con la agenda dinamizadora: el desplazamiento delante y
 * detrás, el filtro que la oculta y la muestra, y el total de horas con la reunión y el
 * desplazamiento por separado. El evento interno no entra en el total.
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md
 */
class CalendarioTest extends TestCase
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

    /** TF-COM-48 — Semana del 14: «Desplazamiento» delante y detrás, filtro, y 1 h + 1 h en el total. */
    #[Test]
    public function tf_com_48_calendario(): void
    {
        app(ReunionComunitariaService::class)->programar($this->vinculoMesa, $this->datosReunion(['modalidad' => 'externa', 'hora_inicio' => '11:00', 'hora_fin' => '12:00']), $this->directoraVallecas);
        $interno = EventoAgenda::create([
            'centro_id' => $this->ciamVallecas->id, 'tipo_evento' => 'reunion_equipo', 'titulo' => 'Reunión de equipo',
            'fecha' => '2026-12-16', 'hora_inicio' => '13:00', 'hora_fin' => '14:00', 'creado_por_id' => $this->directoraVallecas->id,
        ]);
        app(BloqueoAgendaEventoService::class)->agregarProfesionales($interno, [$this->psicologaVallecas->id]);

        $componente = Livewire::actingAs($this->psicologaVallecas)->test(AgendaPage::class);
        $componente->call('setVista', 'semana')
            ->assertSee('Agenda dinamizadora')
            ->assertSeeInOrder(['10:30', 'Desplazamiento', '11:00', 'Mesa de Igualdad de Puente de Vallecas', '12:00', 'Desplazamiento'])
            ->assertSee('Reunión de equipo');

        $this->assertSame(['reunion' => 60, 'desplazamiento' => 60], $componente->get('horasDinamizadora'));

        $componente->set('filtroDinamizadora', 'ocultar');
        $componente
            ->assertDontSee('Mesa de Igualdad de Puente de Vallecas')
            ->assertSee('Reunión de equipo')
            ->set('filtroDinamizadora', 'solo')
            ->assertSee('Mesa de Igualdad de Puente de Vallecas')
            ->assertDontSee('Reunión de equipo');
    }
}
