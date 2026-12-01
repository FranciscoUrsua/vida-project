<?php

namespace Modules\Comunitaria\Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Comunitaria\Http\Livewire\ListadoPeriodoPage;
use Modules\Comunitaria\Models\ActividadComunitaria;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Services\ActividadComunitariaService;
use Modules\Comunitaria\Services\ReunionComunitariaService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo F (1/2) — Visibilidad (TF-COM-40 a 43): todo el centro ve lo suyo, otros centros solo el
 * directorio y la supervisión de UO superior lee sus centros descendientes (RN-11).
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md
 */
class VisibilidadTest extends TestCase
{
    use ComunitariaTestSetup;
    use RefreshDatabase;

    private ReunionComunitaria $reunion;

    private ActividadComunitaria $actividad;

    /**
     * Escenario con una reunión celebrada con acuerdos, una externa futura y una actividad con sesión.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarComunitaria();

        $reuniones = app(ReunionComunitariaService::class);
        $this->reunion = $reuniones->programar($this->vinculoMesa, $this->datosReunion(), $this->directoraVallecas)->registro;
        Carbon::setTestNow('2026-12-15 13:30');
        $reuniones->cerrar($this->reunion, 'Se revisa el protocolo', 'Preparar una jornada en marzo', [$this->contactoMesa->id], $this->psicologaVallecas);
        Carbon::setTestNow('2026-12-14 09:00');
        $reuniones->programar($this->vinculoSalud, $this->datosReunion(['tipo_evento' => 'coordinacion_entidad', 'fecha' => '2026-12-16', 'hora_inicio' => '10:00', 'hora_fin' => '11:00', 'modalidad' => 'externa']), $this->directoraVallecas);

        $actividades = app(ActividadComunitariaService::class);
        $this->actividad = $actividades->crear($this->ciamVallecas, [
            'titulo' => 'Jornada de sensibilización', 'tipo_actividad' => 'sensibilizacion_ciudadania', 'tematica_principal' => 'igualdad',
            'publicos' => ['poblacion_general'], 'vinculo_ids' => [$this->vinculoMesa->id],
        ], $this->directoraVallecas);
        $actividades->anadirSesion($this->actividad, $this->datosReunion(['fecha' => '2026-12-16', 'hora_inicio' => '12:00', 'hora_fin' => '13:00', 'profesional_ids' => [$this->abogadaVallecas->id]]), $this->directoraVallecas);
    }

    /** TF-COM-40 — `consulta_basica` del centro ve portada, vínculos, reuniones con notas y acuerdos, actividades y el contacto de referencia. */
    #[Test]
    public function tf_com_40_todo_el_centro_lo_ve(): void
    {
        $this->actingAs($this->auxVallecas);

        $this->get(route('comunitaria.inicio'))->assertOk()->assertSee('Mesa de Igualdad de Puente de Vallecas')->assertSee('Centro de Salud Ejemplo')->assertSee('Jornada de sensibilización');
        $this->get(route('comunitaria.reunion', $this->reunion))->assertOk()->assertSee('Preparar una jornada en marzo');
        $this->get(route('comunitaria.actividad', $this->actividad))->assertOk()->assertSee('Jornada de sensibilización');
        $this->get(route('comunitaria.entidad', $this->centroSalud))->assertOk()->assertSee('Marta Salud')->assertSee('Referencia')->assertSee('Mi centro');
    }

    /** TF-COM-41 — Otro centro con el módulo ve el directorio y los contactos, pero nada del CIAM (vista, listado e id directo). [negativo] */
    #[Test]
    public function tf_com_41_otros_centros_solo_el_directorio(): void
    {
        $this->cssNorte->update(['intervencion_comunitaria' => true]);
        $this->actingAs($this->tsNorte);

        $this->get(route('comunitaria.entidad', $this->centroSalud))->assertOk()->assertSee('Marta Salud')->assertDontSee($this->ciamVallecas->nombre);
        $this->get(route('comunitaria.inicio'))->assertOk()->assertDontSee('Mesa de Igualdad de Puente de Vallecas')->assertDontSee('Jornada de sensibilización');
        $this->get(route('comunitaria.reunion', $this->reunion))->assertForbidden();
        $this->get(route('comunitaria.actividad', $this->actividad))->assertForbidden();

        Livewire::actingAs($this->tsNorte)->withQueryParams(['desde' => '2026-12-14', 'hasta' => '2026-12-20'])
            ->test(ListadoPeriodoPage::class)
            ->assertDontSee('Mesa de Igualdad de Puente de Vallecas');
    }

    /** TF-COM-42 — La supervisión de UO superior lee el CIAM, nada del CSS Norte, y no programa, cierra ni cancela. [negativo] */
    #[Test]
    public function tf_com_42_uo_superior(): void
    {
        $this->cssNorte->update(['intervencion_comunitaria' => true]);
        $this->actingAs($this->coordIgualdad);

        $this->get(route('comunitaria.inicio'))->assertOk()->assertSee('Mesa de Igualdad de Puente de Vallecas');
        $this->get(route('comunitaria.reunion', $this->reunion))->assertOk()->assertSee('Se revisa el protocolo');
        $this->get(route('comunitaria.actividad', $this->actividad))->assertOk();
        $this->get(route('comunitaria.inicio', ['centro' => $this->cssNorte->id]))->assertOk()->assertDontSee($this->cssNorte->nombre);

        foreach ([
            fn () => app(ReunionComunitariaService::class)->programar($this->vinculoMesa, $this->datosReunion(), $this->coordIgualdad),
            fn () => app(ReunionComunitariaService::class)->corregirCierre($this->reunion, 'x', 'y', [], $this->coordIgualdad),
            fn () => app(ActividadComunitariaService::class)->cancelar($this->actividad, 'No', $this->coordIgualdad),
        ] as $accion) {
            try {
                $accion();
                $this->fail('La supervisión de UO superior no actúa');
            } catch (AuthorizationException) {
            }
        }
    }

    /** TF-COM-43 — Listado del 14 al 20: reuniones y sesiones del CIAM con profesionales, horas y desplazamiento aparte; sin las canceladas. */
    #[Test]
    public function tf_com_43_listado_de_uo_superior(): void
    {
        $cancelada = app(ReunionComunitariaService::class)->programar($this->vinculoMesa, $this->datosReunion(['fecha' => '2026-12-17', 'hora_inicio' => '09:00', 'hora_fin' => '10:00', 'titulo' => 'Reunión que se cancela']), $this->directoraVallecas)->registro;
        app(ReunionComunitariaService::class)->cancelar($cancelada, 'No se celebra', $this->directoraVallecas);

        $filas = Livewire::actingAs($this->coordIgualdad)->withQueryParams(['desde' => '2026-12-14', 'hasta' => '2026-12-20'])
            ->test(ListadoPeriodoPage::class)
            ->assertSee('Reunión · Mesa de Igualdad de Puente de Vallecas')
            ->assertSee('Sesión · Jornada de sensibilización')
            ->get('filas');

        $this->assertCount(3, $filas, 'La celebrada, la externa y la sesión; no la cancelada');
        $externa = $filas->firstWhere('contexto', 'Reunión · Centro de Salud Ejemplo');
        // Externa de 10:00 a 11:00 con 20 + 25 de desplazamiento, una profesional
        $this->assertSame([60, 45], [$externa['minutos'], $externa['minutos_desplazamiento']]);
    }
}
