<?php

namespace Modules\Agenda\Tests\Feature\AgendaCentro;

use App\Enums\AccionAuditEnum;
use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\ModoAgenda;
use Modules\Agenda\Livewire\Citas\AgendaCentroPage;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Tests\Concerns\AgendaCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Agenda del centro: lo que pinta la pantalla (TF-AGC-13, la parte de HTML de TF-AGC-14 a 16,
 * TF-AGC-31 y TF-AGC-32).
 *
 * @see docs/instrucciones-cli/2026-12-agenda-centro.md
 */
class InterfazTest extends TestCase
{
    use AgendaCentroTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAgendaCentro();
    }

    /** TF-AGC-13 — Contador de libres en la semana: el número de libres y «Completo» si no queda ninguno. */
    #[Test]
    public function tf_agc_13_contador_de_libres(): void
    {
        $html = $this->pagina($this->consulta, 'semana', self::LUNES)->html();

        $this->assertContador('1 libre', $this->tsr, '2026-10-08', $html);
        $this->assertContador('3 libres', $this->tsr, '2026-10-09', $html);
        // Martes, ya pasado: con bloques y sin libres
        $this->assertContador('Completo', $this->tsr, '2026-10-06', $html);
    }

    /** TF-AGC-14 — Ni el motivo ni el nombre interno del tipo en ninguna vista ni en el detalle. [negativo] */
    #[Test]
    public function tf_agc_14_nunca_lo_interno_en_el_html(): void
    {
        foreach ([$this->consulta, $this->supervisor] as $usuario) {
            $paginas = [
                $this->pagina($usuario, 'semana', self::LUNES),
                $this->pagina($usuario, 'dia', '2026-10-07'),
                $this->pagina($usuario, 'dia', '2026-10-08'),
                $this->pagina($usuario, 'profesional', self::LUNES, ['profesional' => $this->tsr->id]),
                $this->pagina($usuario, 'dia', '2026-10-07')->call('abrirCita', $this->citaFutura->id)->assertSet('panel', 'cita'),
                $this->pagina($usuario, 'dia', '2026-10-08')->set('mostrarAnuladas', true)->call('abrirCita', $this->citaCancelada->id),
            ];

            foreach ($paginas as $pagina) {
                $html = $pagina->html();
                $this->assertStringNotContainsString(self::MOTIVO_SECRETO, $html);
                $this->assertStringNotContainsString($this->tipoSeguimiento->nombre, $html);
                $this->assertStringNotContainsString('No puede venir', $html, 'Motivo de la cancelación');
                $this->assertStringNotContainsString('Coordinación caso Ana', $html, 'Título del evento interno');
                $this->assertStringNotContainsString('Baja por intervención', $html, 'Notas de la ausencia');
            }
        }
    }

    /** TF-AGC-15 — La semana del centro no lleva nombres de ciudadanos; el día, sí. */
    #[Test]
    public function tf_agc_15_semana_sin_nombres_y_dia_con_nombres(): void
    {
        $semana = $this->pagina($this->consulta, 'semana', self::LUNES);
        $semana->assertSee($this->tsr->nombreVisible())
            ->assertDontSee($this->maria->nombre_completo)
            ->assertDontSee($this->juan->nombre_completo);

        $this->pagina($this->consulta, 'dia', '2026-10-07')
            ->assertSee($this->maria->nombre_completo);
        $this->pagina($this->consulta, 'profesional', self::LUNES, ['profesional' => $this->auxiliar->id])
            ->assertSee($this->juan->nombre_completo);
    }

    /** TF-AGC-16 — Persona protegida: «Cita» y «Persona con protección especial», sin datos; acciones si la policy deja. [negativo] */
    #[Test]
    public function tf_agc_16_persona_protegida_en_pantalla(): void
    {
        $dia = $this->pagina($this->consulta, 'dia', '2026-10-08');
        $dia->assertDontSee('Reservada')->assertDontSee('600111222');

        $dia->call('abrirCita', $this->citaMarta->id)
            ->assertSet('panel', 'cita')
            ->assertSee('Persona con protección especial')
            ->assertDontSee('Reservada')
            ->assertDontSee('600111222')
            ->assertDontSee('Abrir ficha')
            ->assertSeeHtml('wire:click="empezarModoMover('.$this->citaMarta->id.')"')
            ->assertSeeHtml('wire:click="abrirCancelar('.$this->citaMarta->id.')"');

        // Abrir su detalle no consulta su expediente: no queda registro de acceso a ella
        $this->assertSame(0, $this->lecturas($this->marta, $this->consulta));
    }

    /** TF-AGC-31 — Modo básico: carga sin filtro de tipo de slot y se puede dar cita. */
    #[Test]
    public function tf_agc_31_modo_basico(): void
    {
        $this->pagina($this->consulta, 'semana', self::LUNES)->assertSeeHtml('data-filtro="tipo-slot"');

        $this->horario->update(['modo_agenda' => ModoAgenda::Basico]);
        $slot = $this->slotDe($this->tsr, '2026-10-12', '09:00');

        $this->pagina($this->consulta, 'semana', '2026-10-12')
            ->assertOk()
            ->assertDontSeeHtml('data-filtro="tipo-slot"')
            ->call('elegirHueco', $slot->id)
            ->call('elegirPersonaDar', $this->juan->id)
            ->set('dar.tipo_cita_id', (string) $this->tipoInformacion->id)
            ->call('confirmarDar')
            ->assertHasNoErrors()
            ->assertSet('panel', 'dada');

        $this->assertSame(EstadoCita::Confirmada, Cita::where('slot_id', $slot->id)->sole()->estado);
    }

    /** TF-AGC-32 — Pintar la rejilla no registra accesos; abrir el detalle de una cita, sí (AC-5). */
    #[Test]
    public function tf_agc_32_auditoria(): void
    {
        $antes = $this->lecturas($this->maria, $this->consulta);

        $this->pagina($this->consulta, 'semana', self::LUNES);
        $pagina = $this->pagina($this->consulta, 'dia', '2026-10-07')->assertSee($this->maria->nombre_completo);
        $this->assertSame($antes, $this->lecturas($this->maria, $this->consulta), 'La rejilla no registra');

        $pagina->call('abrirCita', $this->citaFutura->id)->assertSet('panel', 'cita');
        $this->assertSame($antes + 1, $this->lecturas($this->maria, $this->consulta), 'El detalle registra');
    }

    // ------------------------------------------------------------------

    /**
     * @param array<string, int|string> $parametros
     *
     * @return Testable<AgendaCentroPage>
     */
    private function pagina(User $usuario, string $vista, string $fecha, array $parametros = []): Testable
    {
        return Livewire::actingAs($usuario)
            ->withQueryParams(['vista' => $vista, 'fecha' => $fecha] + $parametros)
            ->test(AgendaCentroPage::class);
    }

    private function assertContador(string $esperado, User $profesional, string $fecha, string $html): void
    {
        $this->assertMatchesRegularExpression(
            '/data-contador="'.$profesional->id.'-'.$fecha.'">\s*'.preg_quote($esperado, '/').'\s*</u',
            $html,
        );
    }

    private function lecturas(Ciudadano $ciudadano, User $usuario): int
    {
        return Audit::where('ciudadano_id', $ciudadano->id)
            ->where('user_id', $usuario->id)
            ->where('accion', AccionAuditEnum::Ver->value)
            ->count();
    }
}
