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

    /** TF-AGC-34 — La semana del centro resume cada día sin dibujar los huecos; la celda lleva al día (DS-2026-12-03-01). */
    #[Test]
    public function tf_agc_34_semana_resumida(): void
    {
        $pagina = $this->pagina($this->consulta, 'semana', self::LUNES);
        $html = $pagina->html();

        // La leyenda usa los mismos bloques: se mira solo la tabla de la semana
        $tabla = substr($html, (int) strpos($html, 'data-vista="semana"'));
        $tabla = substr($tabla, 0, (int) strpos($tabla, '</table>'));
        $this->assertStringNotContainsString('op-agenda-bloque', $tabla, 'La semana no dibuja bloques');
        $this->assertContador('1 libre', $this->tsr, '2026-10-08', $html);
        $pagina->assertSee('1 cita')->assertSee('Primer hueco 09:00')->assertSeeHtml('aria-valuenow="50"');

        $pagina->call('verDia', '2026-10-08')
            ->assertSet('vista', 'dia')
            ->assertSet('fecha', '2026-10-08');

        // La baja: «No disponible» y hasta cuándo, sin el tipo de excepción
        $siguiente = $this->pagina($this->consulta, 'semana', '2026-10-12');
        $this->assertContador('No disponible', $this->tsr2, '2026-10-14', $siguiente->html());
        $siguiente->assertSee('hasta 16/10')->assertDontSee('baja_medica')->assertDontSee('médica');
    }

    /** TF-AGC-34 bis — En el modo mover, la semana marca cuántos huecos compatibles tiene cada celda. */
    #[Test]
    public function tf_agc_34_semana_marca_los_propuestos(): void
    {
        $pagina = $this->pagina($this->consulta, 'semana', '2026-10-12')
            ->call('empezarModoMover', $this->citaFutura->id);

        // Mismo profesional por defecto: los tres libres del lunes siguiente del TSR
        $pagina->assertSeeHtml('data-propuestos="'.$this->tsr->id.'-2026-10-12"')->assertSee('3 propuestos')
            ->assertDontSeeHtml('data-propuestos="'.$this->tsr2->id.'-2026-10-12"');
    }

    /** TF-AGC-35 — La celda de la semana abre el día de ese profesional en una ventana, sin salir de la semana. */
    #[Test]
    public function tf_agc_35_celda_abre_el_dia_del_profesional(): void
    {
        $pagina = $this->pagina($this->consulta, 'semana', self::LUNES)
            ->assertSeeHtml('wire:click="abrirDiaProfesional('.$this->tsr->id.', \'2026-10-07\')"')
            ->assertDontSeeHtml('data-dia-profesional');

        $pagina->call('abrirDiaProfesional', $this->tsr->id, '2026-10-07')
            ->assertSet('vista', 'semana')
            ->assertSeeHtml('data-dia-profesional="'.$this->tsr->id.'-2026-10-07"')
            ->assertSee($this->maria->nombre_completo)
            ->assertSeeHtml('wire:click="abrirCita('.$this->citaFutura->id.')"');

        // Solo ese profesional: nada del otro TSR ni del auxiliar
        $ventana = $this->ventana($pagina->html());
        $this->assertStringNotContainsString($this->auxiliar->nombreVisible(), $ventana);
        $this->assertStringNotContainsString($this->juan->nombre_completo, $ventana);

        // Esc cierra la ventana
        $pagina->call('escape')->assertDontSeeHtml('data-dia-profesional');
    }

    /** TF-AGC-36 — Desde la ventana del día, una cita abre su detalle y un hueco libre, dar cita; la ventana se cierra. */
    #[Test]
    public function tf_agc_36_ventana_del_dia_lleva_al_detalle_o_a_dar_cita(): void
    {
        $libre = $this->slotDe($this->tsr, '2026-10-08', '09:00');

        $pagina = $this->pagina($this->consulta, 'semana', self::LUNES)
            ->call('abrirDiaProfesional', $this->tsr->id, '2026-10-08')
            ->assertSeeHtml('wire:click="elegirHueco('.$libre->id.')"')
            ->assertSeeHtml('wire:click="abrirCita('.$this->citaMarta->id.')"')
            // Protegida: en la ventana tampoco sale su nombre
            ->assertDontSee($this->marta->nombre_completo);

        $pagina->call('abrirCita', $this->citaMarta->id)
            ->assertSet('panel', 'cita')
            ->assertSet('diaProfesionalId', null)
            ->assertDontSeeHtml('data-dia-profesional');

        $pagina->call('abrirDiaProfesional', $this->tsr->id, '2026-10-08')
            ->call('elegirHueco', $libre->id)
            ->assertSet('panel', 'dar')
            ->assertSet('diaProfesionalId', null);
    }

    /** TF-AGC-37 — Ventana del día: ni profesionales ajenos al centro ni fechas fuera de la semana; la semana, sin leyenda ni filtros que no usa. [negativo] */
    #[Test]
    public function tf_agc_37_ventana_del_dia_solo_lo_de_la_semana(): void
    {
        $semana = $this->pagina($this->consulta, 'semana', self::LUNES);
        $semana->call('abrirDiaProfesional', 999999, '2026-10-07')->assertSet('diaProfesionalId', null);
        $semana->call('abrirDiaProfesional', $this->tsr->id, '2026-10-20')->assertSet('diaProfesionalId', null);
        $semana->call('abrirDiaProfesional', $this->tsr->id, 'no-es-fecha')->assertSet('diaProfesionalId', null);

        $semana->assertDontSeeHtml('aria-label="Leyenda de colores"')
            ->assertDontSeeHtml('id="agenda-centro-libres"')
            ->assertDontSeeHtml('id="agenda-centro-anuladas"')
            ->assertDontSeeHtml('id="agenda-centro-dinamizadora"')
            ->assertDontSeeHtml('data-filtro="tipo-slot"');

        // Un filtro puesto en el día no cambia el resumen de la semana
        $this->pagina($this->consulta, 'dia', '2026-10-08')->set('soloLibres', true)
            ->call('verVista', 'semana')
            ->assertSee('1 cita');

        $this->pagina($this->consulta, 'dia', '2026-10-08')
            ->assertSeeHtml('aria-label="Leyenda de colores"')
            ->assertSeeHtml('id="agenda-centro-libres"');
    }

    /** TF-AGC-38 — Día del centro: sin columna de horas y con la cabecera de cada profesional destacada; el slot no repite en texto su categoría, que va en la leyenda y en la descripción; urgencias sin trama. */
    #[Test]
    public function tf_agc_38_dia_del_centro_sin_texto_de_categoria(): void
    {
        $jueves = $this->pagina($this->consulta, 'dia', '2026-10-08')->html();
        $this->assertStringNotContainsString('op-agenda-fija', $jueves, 'Sin columna de horas');
        $this->assertMatchesRegularExpression('/class="[^"]*bg-primary text-white[^"]*" data-cabecera="'.$this->tsr->id.'"/u', $jueves, 'Cabecera del profesional destacada');
        $this->assertStringContainsString('aria-label="Leyenda de colores"', $jueves);

        [$atributos, $texto] = $this->bloque($jueves, 'libre');
        $this->assertStringNotContainsString('Libre', $texto);
        $this->assertStringContainsString('09:00', $texto);
        $this->assertMatchesRegularExpression('/aria-label="09:00–\d\d:\d\d · Hueco libre"/u', $atributos);

        // Protegida: ni su nombre ni «Cita» en el texto; la categoría, en la descripción
        [$atributos, $texto] = $this->bloque($jueves, 'cita');
        $this->assertStringNotContainsString('Cita', $texto);
        $this->assertStringContainsString('· Cita', $atributos);

        [$atributos] = $this->bloque($jueves, 'urgencias');
        $this->assertStringContainsString('bg-danger-subtle', $atributos);
        $this->assertStringNotContainsString('op-agenda-trama', $atributos, 'Urgencias, color sólido');

        // Lo que no es la categoría sí se ve: el nombre y el tipo de cita (con un apóstrofo, que el HTML escapa)
        $this->maria->update(['apellido1' => "O'Hara"]);
        [, $texto] = $this->bloque($this->pagina($this->consulta, 'dia', '2026-10-07')->html(), 'cita');
        $this->assertStringContainsString($this->maria->nombre_completo, $texto);
        $this->assertStringContainsString('Entrevista', $texto);
    }

    /** TF-AGC-39 — La descripción de un bloque no repite ninguna parte («Cita · José Pérez · Cita»). [negativo] */
    #[Test]
    public function tf_agc_39_descripcion_sin_repeticiones(): void
    {
        $this->tipoSeguimiento->update(['etiqueta_publica' => 'Cita']);

        foreach (['2026-10-06', '2026-10-07', '2026-10-08'] as $fecha) {
            $html = $this->pagina($this->consulta, 'dia', $fecha)->html();
            preg_match_all('/class="op-agenda-bloque[^"]*"[^>]*?title="([^"]+)"/u', $html, $m);
            $titulos = $m[1];
            $this->assertNotEmpty($titulos);

            foreach ($titulos as $titulo) {
                $partes = explode(' · ', html_entity_decode($titulo));
                $this->assertSame(array_unique($partes), $partes, "Repetido en «{$titulo}»");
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
        // Desde la rejilla única (B17) el horario no enlaza tipos de slot y el filtro tampoco sale
        // en modo estándar; queda la parte de este test que no depende de eso (ver BACKLOG).
        $this->horario->centro->tipoCentro->update(['modo_agenda' => ModoAgenda::Basico]);
        $slot = $this->slotDe($this->tsr, '2026-10-12', '09:00');

        $this->pagina($this->consulta, 'dia', '2026-10-12')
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

    /**
     * Primer bloque de la categoría en la rejilla: sus atributos y su texto visible.
     *
     * @return array{0: string, 1: string}
     */
    private function bloque(string $html, string $categoria): array
    {
        $this->assertMatchesRegularExpression('/<(button|div)([^>]*class="op-agenda-bloque[^>]*data-categoria="'.$categoria.'"[^>]*)>(.*?)<\/\1>/su', $html);
        preg_match('/<(button|div)([^>]*class="op-agenda-bloque[^>]*data-categoria="'.$categoria.'"[^>]*)>(.*?)<\/\1>/su', $html, $m);

        // El texto visible, con las entidades decodificadas: un apellido como «O'Hara» llega como O&#039;Hara
        return [$m[2], trim(html_entity_decode(strip_tags(preg_replace('/<span class="visually-hidden">.*?<\/span>/su', '', $m[3])), ENT_QUOTES | ENT_HTML5))];
    }

    private function ventana(string $html): string
    {
        $ventana = substr($html, (int) strpos($html, 'data-dia-profesional'));

        return substr($ventana, 0, (int) strpos($ventana, 'modal-backdrop'));
    }

    private function lecturas(Ciudadano $ciudadano, User $usuario): int
    {
        return Audit::where('ciudadano_id', $ciudadano->id)
            ->where('user_id', $usuario->id)
            ->where('accion', AccionAuditEnum::Ver->value)
            ->count();
    }
}
