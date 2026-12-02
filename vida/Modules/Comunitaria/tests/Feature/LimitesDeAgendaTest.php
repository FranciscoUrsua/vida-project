<?php

namespace Modules\Comunitaria\Tests\Feature;

use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\TipoCentro\CentroService;
use Modules\Comunitaria\Http\Livewire\ActividadPage;
use Modules\Comunitaria\Http\Livewire\FichaPage;
use Modules\Comunitaria\Http\Livewire\PortadaPage;
use Modules\Comunitaria\Http\Livewire\ReunionPage;
use Modules\Comunitaria\Models\ActividadComunitaria;
use Modules\Comunitaria\Services\ActividadComunitariaService;
use Modules\Comunitaria\Services\ReunionComunitariaService;
use Modules\Comunitaria\Services\VinculoService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Topes de desplazamiento y de duración, ventana de la portada y duraciones por defecto desde la
 * configuración efectiva del centro (TF-QC-12 a 15; DS-2026-12-02-01, 02 y 05).
 *
 * @see docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md tarea 4, §4.8
 */
class LimitesDeAgendaTest extends TestCase
{
    use ComunitariaTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarComunitaria();
    }

    /** TF-QC-12 — Con el máximo del centro en 45, 45 pasa y 46 falla en la ida y en la vuelta, en cada punto con servidor; otro centro con 60 acepta 46. */
    #[Test]
    public function tf_qc_12_tope_del_desplazamiento(): void
    {
        $this->ciamVallecas->update(['desplazamiento_maximo_min' => 45]);

        // EventoAgenda al guardar (cualquier camino)
        $this->eventoExterno($this->ciamVallecas, 45, 45);
        foreach ([[46, 0], [0, 46]] as [$ida, $vuelta]) {
            $this->assertRechazado(fn () => $this->eventoExterno($this->ciamVallecas, $ida, $vuelta), 'entre 0 y 45 minutos');
        }

        // AgendaDinamizadoraService, por la programación de una reunión
        $reuniones = app(ReunionComunitariaService::class);
        $reuniones->programar($this->vinculoMesa, $this->datosReunion(['modalidad' => 'externa', 'desplazamiento_ida_min' => 45, 'desplazamiento_vuelta_min' => 45]), $this->directoraVallecas);
        foreach ([['desplazamiento_ida_min' => 46], ['desplazamiento_vuelta_min' => 46]] as $exceso) {
            $this->assertRechazado(fn () => $reuniones->programar($this->vinculoMesa, $this->datosReunion(['modalidad' => 'externa', 'fecha' => '2026-12-16'] + $exceso), $this->directoraVallecas), 'entre 0 y 45 minutos');
        }

        // VinculoService
        $vinculos = app(VinculoService::class);
        $vinculos->actualizar($this->vinculoSalud, ['desplazamiento_ida_min' => 45, 'desplazamiento_vuelta_min' => 45], $this->directoraVallecas);
        foreach (['desplazamiento_ida_min', 'desplazamiento_vuelta_min'] as $campo) {
            $this->assertRechazado(fn () => $vinculos->actualizar($this->vinculoSalud, [$campo => 46], $this->directoraVallecas), 'entre 0 y 45 minutos');
        }

        // La ficha usa la misma regla, y su `max` es el efectivo
        Livewire::actingAs($this->directoraVallecas)->test(FichaPage::class, ['tipo' => 'espacio', 'id' => $this->mesaIgualdad->id])
            ->call('abrir', 'vinculo')->set('form.desplazamiento_ida_min', 46)->call('guardarVinculo')
            ->assertHasErrors('form')
            ->assertSeeHtml('max="45"');

        // CentroService: el desplazamiento por defecto no pasa del máximo
        $this->assertRechazado(fn () => app(CentroService::class)->actualizar($this->ciamVallecas, ['desplazamiento_ida_defecto_min' => 46], $this->directoraVallecas), 'no puede pasar');

        // [negativo] Otro centro, con el máximo del tipo (60), acepta 46
        $this->assertSame(60, (int) $this->tipoCss->desplazamiento_maximo_min);
        $this->assertSame(46, $this->eventoExterno($this->cssNorte, 46, 46)->desplazamiento_ida_min);
    }

    /** TF-QC-12 — El `max` de los formularios de reunión y de sesión es el efectivo del centro. */
    #[Test]
    public function tf_qc_12_max_del_formulario(): void
    {
        $this->ciamVallecas->update(['desplazamiento_maximo_min' => 45]);

        Livewire::withQueryParams(['vinculo' => $this->vinculoMesa->id])->actingAs($this->directoraVallecas)->test(ReunionPage::class)
            ->set('modalidad', 'externa')
            ->assertSeeHtml('id="ev-ida" type="number" min="0" max="45"')
            ->assertSeeHtml('id="ev-vuelta" type="number" min="0" max="45"')
            ->assertDontSeeHtml('max="240"');
    }

    /** TF-QC-13 — Con el máximo en 120, 120 minutos pasan y 121 fallan, al programar y al modificar; un evento interno de 480 sigue guardándose. */
    #[Test]
    public function tf_qc_13_tope_de_la_duracion(): void
    {
        $this->ciamVallecas->update(['duracion_maxima_evento_min' => 120]);
        $reuniones = app(ReunionComunitariaService::class);
        $actividades = app(ActividadComunitariaService::class);

        $reunion = $reuniones->programar($this->vinculoMesa, $this->datosReunion(['hora_inicio' => '11:00', 'hora_fin' => '13:00']), $this->directoraVallecas)->registro;
        $this->assertRechazado(fn () => $reuniones->programar($this->vinculoMesa, $this->datosReunion(['fecha' => '2026-12-16', 'hora_inicio' => '11:00', 'hora_fin' => '13:01']), $this->directoraVallecas), 'no puede durar más de 120 minutos');
        $this->assertRechazado(fn () => $reuniones->modificar($reunion, $this->datosReunion(['hora_inicio' => '11:00', 'hora_fin' => '13:01']), $this->directoraVallecas), 'no puede durar más de 120 minutos');
        $reuniones->modificar($reunion, $this->datosReunion(['hora_inicio' => '11:30', 'hora_fin' => '13:30']), $this->directoraVallecas);

        $actividad = $this->actividad();
        $sesion = $actividades->anadirSesion($actividad, $this->datosReunion(['fecha' => '2026-12-16', 'hora_inicio' => '09:00', 'hora_fin' => '11:00']), $this->directoraVallecas)->registro;
        $this->assertRechazado(fn () => $actividades->anadirSesion($actividad, $this->datosReunion(['fecha' => '2026-12-16', 'hora_inicio' => '11:00', 'hora_fin' => '13:01']), $this->directoraVallecas), 'no puede durar más de 120 minutos');
        $this->assertRechazado(fn () => $actividades->modificarSesion($sesion, $this->datosReunion(['fecha' => '2026-12-16', 'hora_inicio' => '09:00', 'hora_fin' => '11:01']), $this->directoraVallecas), 'no puede durar más de 120 minutos');

        // El modelo aplica el mismo tope a los dinamizadores guardados por cualquier camino
        $this->assertRechazado(fn () => $this->evento($this->ciamVallecas, 'dinamizadora', '09:00', '11:01'), 'no puede durar más de 120 minutos');

        // [negativo] Un evento interno de Agenda de 480 minutos no tiene tope
        $interno = $this->evento($this->ciamVallecas, 'interna', '08:00', '16:00');
        $this->assertTrue($interno->exists);
        $this->assertFalse($interno->esDinamizadora());
    }

    /** TF-QC-14 — La portada muestra el evento del día 14 y no el del 15; con 7 días, no el del 8; el título refleja el valor. */
    #[Test]
    public function tf_qc_14_ventana_de_la_portada(): void
    {
        // Reloj: lunes 14 de diciembre
        $dia14 = $this->eventoExterno($this->ciamVallecas, 0, 0, '2026-12-28');
        $dia15 = $this->eventoExterno($this->ciamVallecas, 0, 0, '2026-12-29');
        $dia8 = $this->eventoExterno($this->ciamVallecas, 0, 0, '2026-12-22');

        $portada = Livewire::actingAs($this->directoraVallecas)->test(PortadaPage::class)
            ->assertSee('Próximas reuniones y sesiones (14 días)');
        $this->assertInstanceOf(PortadaPage::class, $instancia = $portada->instance());
        $ids = $instancia->proximos->pluck('id');
        $this->assertTrue($ids->contains($dia14->id));
        $this->assertFalse($ids->contains($dia15->id));

        $this->ciamVallecas->update(['ventana_portada_dias' => 7]);
        $portada = Livewire::actingAs($this->directoraVallecas)->test(PortadaPage::class)
            ->assertSee('Próximas reuniones y sesiones (7 días)');
        $this->assertInstanceOf(PortadaPage::class, $instancia = $portada->instance());
        $this->assertFalse($instancia->proximos->pluck('id')->contains($dia8->id));
    }

    /** TF-QC-15 — Nueva reunión y nueva sesión nacen sin horas; al elegir el inicio se propone el fin; lo cambiado a mano no se pisa; al editar no se propone nada. */
    #[Test]
    public function tf_qc_15_formularios_sin_hora_y_con_duracion_por_defecto(): void
    {
        $reunion = Livewire::withQueryParams(['vinculo' => $this->vinculoMesa->id])->actingAs($this->directoraVallecas)->test(ReunionPage::class)
            ->assertSet('horaInicio', '')->assertSet('horaFin', '')
            ->set('horaInicio', '10:00')->assertSet('horaFin', '11:00')
            ->set('horaInicio', '10:30')->assertSet('horaFin', '11:30');
        // Lo cambiado a mano no se pisa
        $reunion->set('horaFin', '13:00')->set('horaInicio', '09:00')->assertSet('horaFin', '13:00');

        $actividad = $this->actividad();
        Livewire::actingAs($this->directoraVallecas)->test(ActividadPage::class, ['actividad' => $actividad])
            ->call('abrir', 'nueva')
            ->assertSet('horaInicio', '')->assertSet('horaFin', '')
            ->set('horaInicio', '10:00')->assertSet('horaFin', '12:00');

        // Con duración 90 en el centro
        $this->ciamVallecas->update(['duracion_reunion_defecto_min' => 90]);
        Livewire::withQueryParams(['vinculo' => $this->vinculoMesa->id])->actingAs($this->directoraVallecas)->test(ReunionPage::class)
            ->set('horaInicio', '10:00')->assertSet('horaFin', '11:30');

        // Al editar no se propone nada
        $programada = app(ReunionComunitariaService::class)->programar($this->vinculoMesa, $this->datosReunion(), $this->directoraVallecas)->registro;
        Livewire::actingAs($this->directoraVallecas)->test(ReunionPage::class, ['reunion' => $programada])
            ->set('editando', true)
            ->set('horaInicio', '10:00')->assertSet('horaFin', '13:00');

        $sesion = app(ActividadComunitariaService::class)->anadirSesion($actividad, $this->datosReunion(['fecha' => '2026-12-16']), $this->directoraVallecas)->registro;
        Livewire::actingAs($this->directoraVallecas)->test(ActividadPage::class, ['actividad' => $actividad])
            ->call('abrir', 'editar', $sesion->id)
            ->set('horaInicio', '10:00')->assertSet('horaFin', '13:00');
    }

    /** Evento dinamizador externo del centro, de 12:00 a 13:00, con un desplazamiento dado. */
    private function eventoExterno(Centro $centro, int $ida, int $vuelta, string $fecha = '2026-12-16'): EventoAgenda
    {
        return EventoAgenda::create([
            'centro_id' => $centro->id, 'tipo_evento' => 'reunion_espacio', 'titulo' => 'Mesa', 'estado' => 'programado',
            'categoria' => 'dinamizadora', 'modalidad' => 'externa', 'ubicacion_externa' => 'C/ Mesa 3',
            'desplazamiento_ida_min' => $ida, 'desplazamiento_vuelta_min' => $vuelta,
            'fecha' => $fecha, 'hora_inicio' => '12:00', 'hora_fin' => '13:00', 'creado_por_id' => $this->directoraVallecas->id,
        ]);
    }

    /** Evento en el centro, sin desplazamiento, de la categoría y las horas dadas. */
    private function evento(Centro $centro, string $categoria, string $inicio, string $fin): EventoAgenda
    {
        return EventoAgenda::create([
            'centro_id' => $centro->id, 'tipo_evento' => $categoria === 'interna' ? 'coordinacion' : 'reunion_espacio', 'titulo' => 'Evento', 'estado' => 'programado',
            'categoria' => $categoria, 'fecha' => '2026-12-16', 'hora_inicio' => $inicio, 'hora_fin' => $fin, 'creado_por_id' => $this->directoraVallecas->id,
        ]);
    }

    private function actividad(): ActividadComunitaria
    {
        return app(ActividadComunitariaService::class)->crear($this->ciamVallecas, [
            'titulo' => 'Jornada de sensibilización', 'tipo_actividad' => 'sensibilizacion_ciudadania', 'tematica_principal' => 'igualdad',
            'publicos' => ['poblacion_general'], 'vinculo_ids' => [$this->vinculoMesa->id],
        ], $this->directoraVallecas);
    }

    private function assertRechazado(callable $accion, string $mensaje): void
    {
        try {
            $accion();
        } catch (DomainException $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());

            return;
        }

        $this->fail("Se esperaba un DomainException con «{$mensaje}».");
    }
}
