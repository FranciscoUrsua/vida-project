<?php

namespace Modules\Agenda\Tests\Feature\Bloqueantes;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Agenda\Livewire\Supervisor\CuadranteSupervisorPage;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Services\IncorporacionCuadranteService;
use Modules\Agenda\Services\SlotMaterializadorService;
use Modules\Agenda\Tests\Concerns\CitasTestSetup;
use Modules\Mensajes\Models\Alerta;
use Modules\Usuarios\Models\Cargo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Fase 5 de los bloqueantes de la 1.0, paso 4: personal nuevo con cuadrante publicado (B16,
 * DS-2026-12-03-08: los huecos se generan cuando la supervisión verifica el perfil horario).
 */
class IncorporacionCuadranteTest extends TestCase
{
    use CitasTestSetup;
    use RefreshDatabase;

    private const HOY = '2026-12-14';      // lunes

    private CuadranteMes $diciembre;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEscenarioCitas();
        Carbon::setTestNow(self::HOY.' 10:00');
        $this->configurarRejillaCitas($this->centro, $this->slotEntrevista, 30, 20);

        // Cuadrante publicado de diciembre con la agenda del TSR y una cita suya
        $this->diciembre = $this->cuadrante(Carbon::parse(self::HOY));
        foreach (['2026-12-14', '2026-12-15', '2026-12-16'] as $fecha) {
            LineaCuadrante::create([
                'cuadrante_mes_id' => $this->diciembre->id, 'usuario_id' => $this->tsr->id, 'centro_id' => $this->centro->id,
                'fecha' => $fecha, 'franjas' => [['tipo' => 'atencion', 'inicio' => '09:00', 'fin' => '14:00']], 'anulada' => false,
            ]);
        }
        app(SlotMaterializadorService::class)->materializar($this->diciembre);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function nuevo(): User
    {
        return $this->usuarioCitas('nuevo', ['intervencion'], Cargo::where('slug', 'ts')->sole());
    }

    private function perfil(User $usuario): PerfilHorarioProfesional
    {
        return PerfilHorarioProfesional::where('usuario_id', $usuario->id)->where('centro_id', $this->centro->id)->sole();
    }

    /** @return list<string> */
    private function avisos(): array
    {
        return Alerta::where('destinatario_rol', 'supervision')->orderBy('id')->pluck('cuerpo')->all();
    }

    /**
     * TF-BLQ-50 — Personal nuevo: al verificar la supervisión su perfil horario, tiene huecos desde
     * hoy hasta fin de mes y la supervisión recibe el aviso; lo de los demás no cambia.
     */
    #[Test]
    public function tf_blq_50_personal_nuevo(): void
    {
        $cita = $this->citaConfirmada($this->maria, $this->tsr, '2026-12-15', '11:00');
        $delTsr = Slot::where('usuario_id', $this->tsr->id)->orderBy('id')->get(['id', 'estado', 'hora_inicio'])->toArray();

        $nuevo = $this->nuevo();
        // Perfil por defecto, pendiente: aún sin huecos
        $this->assertTrue($this->perfil($nuevo)->pendiente_verificar);
        $this->assertSame(0, Slot::where('usuario_id', $nuevo->id)->count());

        $this->perfil($nuevo)->update(['pendiente_verificar' => false]);

        $huecos = Slot::where('usuario_id', $nuevo->id)->get();
        $this->assertGreaterThan(0, $huecos->count());
        $this->assertSame(self::HOY, $huecos->min(fn (Slot $s) => $s->fecha->toDateString()));
        $this->assertLessThanOrEqual('2026-12-31', $huecos->max(fn (Slot $s) => $s->fecha->toDateString()));
        $this->assertTrue($huecos->every(fn (Slot $s) => $s->tipo_slot_id === $this->slotEntrevista->id));

        $this->assertSame($delTsr, Slot::where('usuario_id', $this->tsr->id)->orderBy('id')->get(['id', 'estado', 'hora_inicio'])->toArray());
        $this->assertSame($cita->slot_id, $cita->fresh()->slot_id);

        $this->assertStringContainsString('se ha añadido al cuadrante publicado', implode("\n", $this->avisos()));

        // Guardarlo otra vez no duplica
        $antes = $huecos->count();
        app(IncorporacionCuadranteService::class)->incorporar($nuevo, $this->centro, avisar: false);
        $this->assertSame($antes, Slot::where('usuario_id', $nuevo->id)->count());
    }

    /**
     * TF-BLQ-51 — Sin perfil horario verificado no se genera nada y el aviso lo dice [negativo].
     */
    #[Test]
    public function tf_blq_51_sin_perfil_verificado(): void
    {
        $nuevo = $this->nuevo();

        $this->assertSame(0, Slot::where('usuario_id', $nuevo->id)->count());
        $this->assertStringContainsString('no tendrá huecos en el cuadrante publicado', implode("\n", $this->avisos()));

        $resultado = app(IncorporacionCuadranteService::class)->incorporar($nuevo, $this->centro);
        $this->assertSame(IncorporacionCuadranteService::PENDIENTE, $resultado['motivo']);
        $this->assertSame(0, Slot::where('usuario_id', $nuevo->id)->count());

        // Sin perfil en el centro
        $sinPerfil = $this->usuarioCitas('sin.perfil', ['intervencion']);
        $resultado = app(IncorporacionCuadranteService::class)->incorporar($sinPerfil, $this->centro);
        $this->assertSame(IncorporacionCuadranteService::SIN_PERFIL, $resultado['motivo']);
        $this->assertSame(0, Slot::where('usuario_id', $sinPerfil->id)->count());
        $this->assertStringContainsString(IncorporacionCuadranteService::SIN_PERFIL, (string) last($this->avisos()));
    }

    /**
     * TF-BLQ-52 — «Añadir al cuadrante publicado» genera los huecos de un profesional cuyo perfil
     * se creó después; repetirla no duplica.
     */
    #[Test]
    public function tf_blq_52_anadir_al_cuadrante_publicado(): void
    {
        $nuevo = $this->nuevo();
        // Perfil verificado guardado sin pasar por la incorporación (p. ej. antes de este cambio)
        PerfilHorarioProfesional::withoutEvents(fn () => $this->perfil($nuevo)->update(['pendiente_verificar' => false]));
        $this->assertSame(0, Slot::where('usuario_id', $nuevo->id)->count());

        $pagina = Livewire::actingAs($this->supervisor)->test(CuadranteSupervisorPage::class)
            ->assertSeeHtml("anadirAlCuadrante({$nuevo->id})")
            ->call('anadirAlCuadrante', $nuevo->id)
            ->assertSee('añadido al cuadrante');

        $creados = Slot::where('usuario_id', $nuevo->id)->count();
        $this->assertGreaterThan(0, $creados);
        $pagina->assertDontSeeHtml("anadirAlCuadrante({$nuevo->id})");

        $lineas = LineaCuadrante::where('usuario_id', $nuevo->id)->count();
        $pagina->call('anadirAlCuadrante', $nuevo->id);
        $this->assertSame($creados, Slot::where('usuario_id', $nuevo->id)->count());
        $this->assertSame($lineas, LineaCuadrante::where('usuario_id', $nuevo->id)->count());

        // Quien no supervisa el centro no puede
        Livewire::actingAs($this->tsr)->test(CuadranteSupervisorPage::class)
            ->call('anadirAlCuadrante', $nuevo->id)
            ->assertForbidden();
    }
}
