<?php

namespace Modules\Encuestas\Tests\Feature;

use App\Models\User;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\EstadoFolio;
use Modules\Encuestas\Enums\QuienResponde;
use Modules\Encuestas\Enums\TipoPregunta;
use Modules\Encuestas\Http\Livewire\GrabarEncuestaPage;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Models\GrabacionDiaria;
use Modules\Encuestas\Models\RespuestaEncuesta;
use Modules\Encuestas\Models\RespuestaEncuestaItem;
use Modules\Encuestas\Services\GrabacionService;
use Modules\Encuestas\Services\VersionService;
use Modules\Encuestas\Support\DatosGrabacion;
use Modules\Encuestas\Support\FolioGenerator;
use Modules\Encuestas\Tests\Concerns\EncuestasTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo D (grabación): el servicio y, en TF-ESA-20, el componente.
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo D (TF-ENC, aquí TF-ESA: DS-2026-12-10-01)
 */
class GrabacionTest extends TestCase
{
    use EncuestasTestSetup;
    use RefreshDatabase;

    private GrabacionService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncuestas();
        $this->servicio = app(GrabacionService::class);
    }

    /** TF-ESA-13 — Papel completo: respuesta del mes con 8 ítems, folio grabado y recuento diario. */
    #[Test]
    public function tf_esa_13_papel_completo(): void
    {
        $folio = $this->folio($this->ciamVallecas);

        $this->servicio->grabar($this->ciamVallecas, $this->papel(FolioGenerator::formatear($folio->codigo), actividad: $this->tallerAutoestima->id), $this->auxVallecas);

        $respuesta = RespuestaEncuesta::sole();
        $this->assertSame('2026-12-01', $respuesta->periodo->toDateString());
        $this->assertSame(CanalEncuesta::Papel, $respuesta->canal);
        $this->assertSame(QuienResponde::PersonaAtendida, $respuesta->responde);
        $this->assertSame($this->tallerAutoestima->id, $respuesta->actividad_id);
        $this->assertNull($respuesta->prestacion_id);
        $this->assertSame(EncuestaVersion::vigente()->sole()->id, $respuesta->encuesta_version_id);

        $items = $respuesta->items()->get()->keyBy('codigo');
        $this->assertCount(8, $items);
        foreach ($this->respuestasCompletas() as $codigo => $valor) {
            $this->assertFalse($items[$codigo]->nsnc, $codigo);
            $codigo === 'recomienda'
                ? $this->assertSame($valor, $items[$codigo]->valor_opcion)
                : $this->assertSame($valor, $items[$codigo]->valor_escala, $codigo);
        }

        $folio->refresh();
        $this->assertSame(EstadoFolio::Grabado, $folio->estado);
        $this->assertSame('2026-12-01', $folio->periodo_grabacion->toDateString());

        $recuento = GrabacionDiaria::sole();
        $this->assertSame('2026-12-15', $recuento->fecha->toDateString());
        $this->assertSame($this->ciamVallecas->id, $recuento->centro_id);
        $this->assertSame($this->auxVallecas->id, $recuento->usuario_id);
        $this->assertSame(CanalEncuesta::Papel, $recuento->canal);
        $this->assertSame(1, $recuento->total);

        // Una segunda hoja del mismo día suma en la misma fila
        $this->servicio->grabar($this->ciamVallecas, $this->papel($this->folio($this->ciamVallecas)->codigo), $this->auxVallecas);
        $this->assertSame(2, GrabacionDiaria::sole()->total);
    }

    /**
     * TF-ESA-14 — Una pregunta sin valor ni NS/NC se rechaza (puede ser un olvido al grabar); con
     * NS/NC marcado se guarda como NS/NC (RN-10, DS-2026-12-11-01).
     */
    #[Test]
    public function tf_esa_14_preguntas_vacias(): void
    {
        $folio = $this->folio($this->ciamVallecas);
        $resto = ['trato', 'claridad', 'escucha', 'utilidad', 'instalaciones', 'espera', 'recomienda'];

        // [negativo] Solo `global`, o una pregunta en blanco: nada guardado, el folio sigue pendiente
        $this->rechaza($this->papel($folio->codigo, ['global' => 3]), 'Faltan por marcar las preguntas 2, 3, 4, 5, 6, 7, 8');
        $sinEspera = $this->respuestasCompletas();
        unset($sinEspera['espera']);
        $this->rechaza($this->papel($folio->codigo, [...$sinEspera, 'trato' => '']), 'Faltan por marcar las preguntas 2, 7');
        $this->rechaza($this->papel($folio->codigo, $sinEspera), 'Falta por marcar la pregunta 7: marca un valor o NS/NC.');
        $this->assertSame(0, RespuestaEncuesta::count());
        $this->assertSame(EstadoFolio::Pendiente, $folio->fresh()->estado);
        $this->assertSame(0, GrabacionDiaria::count());

        // Con NS/NC marcado en las demás, se guarda
        $this->servicio->grabar($this->ciamVallecas, $this->papel($folio->codigo, ['global' => 3], nsnc: $resto), $this->auxVallecas);

        $items = RespuestaEncuesta::sole()->items()->get()->keyBy('codigo');
        $this->assertCount(8, $items);
        $this->assertSame(3, $items['global']->valor_escala);
        foreach ($items->reject(fn (RespuestaEncuestaItem $i) => $i->codigo === 'global') as $codigo => $item) {
            $this->assertSame([true, null, null], [$item->nsnc, $item->valor_escala, $item->valor_opcion], $codigo);
        }
    }

    /** TF-ESA-15 — Entrevista sin folio: ningún folio cambia; con folio, rechazada [negativo]. */
    #[Test]
    public function tf_esa_15_entrevista(): void
    {
        $folio = $this->folio($this->ciamVallecas);

        $this->servicio->grabar($this->ciamVallecas, new DatosGrabacion(CanalEncuesta::Entrevista, QuienResponde::FamiliarCuidador, respuestas: $this->respuestasCompletas()), $this->psicologaVallecas);

        $respuesta = RespuestaEncuesta::sole();
        $this->assertSame(CanalEncuesta::Entrevista, $respuesta->canal);
        $this->assertSame(QuienResponde::FamiliarCuidador, $respuesta->responde);
        $this->assertSame(EstadoFolio::Pendiente, $folio->fresh()->estado);
        $recuento = GrabacionDiaria::sole();
        $this->assertSame(CanalEncuesta::Entrevista, $recuento->canal);
        $this->assertSame($this->psicologaVallecas->id, $recuento->usuario_id);
        $this->assertSame(1, $recuento->total);

        // [negativo] Entrevista con folio
        $this->rechaza(new DatosGrabacion(CanalEncuesta::Entrevista, QuienResponde::PersonaAtendida, folio: $folio->codigo, respuestas: $this->respuestasCompletas()));
        $this->assertSame(EstadoFolio::Pendiente, $folio->fresh()->estado);
        $this->assertSame(1, RespuestaEncuesta::count());
    }

    /** TF-ESA-16 [negativo] — El mismo folio no se graba dos veces; la grabación bloquea la fila del folio. */
    #[Test]
    public function tf_esa_16_folio_reutilizado(): void
    {
        $folio = $this->folio($this->ciamVallecas);

        DB::enableQueryLog();
        $this->servicio->grabar($this->ciamVallecas, $this->papel($folio->codigo), $this->auxVallecas);
        $consultas = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        // Dos grabaciones simultáneas: la segunda espera al bloqueo y ve el folio ya grabado
        $this->assertTrue(
            $consultas->contains(fn (string $sql) => str_contains($sql, 'from "encuesta_folios"') && str_contains($sql, 'for update')),
            'La lectura del folio debe bloquear la fila (lockForUpdate).',
        );

        $this->rechaza($this->papel($folio->codigo), 'ya está grabada', $this->psicologaVallecas);
        $this->assertSame(1, RespuestaEncuesta::count());
        $this->assertSame(1, (int) GrabacionDiaria::sum('total'));
    }

    /** TF-ESA-17 [negativo] — Folio de otro centro, anulado, inexistente o con el control mal: rechazado. */
    #[Test]
    public function tf_esa_17_folio_de_otro_centro_o_anulado(): void
    {
        $deUsera = $this->folio($this->ciamUsera);
        $anulado = $this->folio($this->ciamVallecas, EstadoFolio::Anulado);
        $cuerpo = '0123ABCD';
        $inexistente = $cuerpo.FolioGenerator::caracterControl($cuerpo);
        $control = FolioGenerator::caracterControl($cuerpo);
        $malControl = $cuerpo.($control === 'A' ? 'B' : 'A');

        $this->rechaza($this->papel($deUsera->codigo), 'no es de una hoja impresa en este centro');
        $this->rechaza($this->papel($anulado->codigo), 'anulado');
        $this->rechaza($this->papel($inexistente), 'no es de una hoja impresa en este centro');
        $this->rechaza($this->papel($malControl), 'Folio no válido');
        $this->rechaza($this->papel(null), 'Folio no válido');

        $this->assertSame(0, RespuestaEncuesta::count());
        $this->assertSame(EstadoFolio::Pendiente, $deUsera->fresh()->estado);
        $this->assertSame(0, GrabacionDiaria::count());
    }

    /** TF-ESA-18 [negativo] — Fuera de rango, opción inexistente o valor y NS/NC a la vez: rechazado (servicio y BD). */
    #[Test]
    public function tf_esa_18_valores_fuera_de_rango(): void
    {
        $folio = $this->folio($this->ciamVallecas);

        foreach ([
            [['global' => 11], 'entre 0 y 10'],
            [['global' => -1], 'entre 0 y 10'],
            [['global' => '7.5'], 'entre 0 y 10'],
            [['global' => 'mucho'], 'entre 0 y 10'],
            [['recomienda' => 'quizas'], 'no es una de las opciones'],
            [['recomienda' => 3], 'no es una de las opciones'],
        ] as [$respuestas, $mensaje]) {
            $this->rechaza($this->papel($folio->codigo, $this->respuestasCompletas($respuestas)), $mensaje);
        }
        $this->rechaza($this->papel($folio->codigo, $this->respuestasCompletas(), nsnc: ['global']), 'no los dos');

        $this->assertSame(0, RespuestaEncuesta::count());
        $this->assertSame(EstadoFolio::Pendiente, $folio->fresh()->estado);

        // Los checks de la BD lo impiden también por debajo del servicio
        $this->servicio->grabar($this->ciamVallecas, $this->papel($folio->codigo), $this->auxVallecas);
        $respuesta = RespuestaEncuesta::sole();
        $pregunta = EncuestaVersion::vigente()->sole()->preguntas()->where('tipo', TipoPregunta::Escala010->value)->firstOrFail();
        foreach ([
            ['valor_escala' => 11, 'valor_opcion' => null, 'nsnc' => false],
            ['valor_escala' => -1, 'valor_opcion' => null, 'nsnc' => false],
            ['valor_escala' => 8, 'valor_opcion' => null, 'nsnc' => true],
            ['valor_escala' => null, 'valor_opcion' => null, 'nsnc' => false],
        ] as $valores) {
            try {
                DB::transaction(fn () => DB::table('encuesta_respuesta_items')->insert([
                    'id' => (string) Str::uuid(),
                    'encuesta_respuesta_id' => $respuesta->id,
                    'encuesta_pregunta_id' => $pregunta->id,
                    'codigo' => 'otra',
                    ...$valores,
                ]));
                $this->fail('La BD debe rechazar el ítem: '.json_encode($valores));
            } catch (QueryException) {
                // Esperado
            }
        }
    }

    /** TF-ESA-19 [negativo] — El autorrelleno no se graba en la v1. */
    #[Test]
    public function tf_esa_19_autorrelleno(): void
    {
        $this->rechaza(new DatosGrabacion(CanalEncuesta::Autorrelleno, QuienResponde::PersonaAtendida, respuestas: $this->respuestasCompletas()), 'autorrelleno');
        $this->assertSame(0, RespuestaEncuesta::count());
        $this->assertSame(0, GrabacionDiaria::count());
    }

    /** TF-ESA-20 — Continuar muestra el resumen sin guardar; Corregir conserva los valores; Confirmar guarda una sola y limpia. */
    #[Test]
    public function tf_esa_20_confirmacion(): void
    {
        $folio = $this->folio($this->ciamVallecas);

        $componente = Livewire::actingAs($this->auxVallecas)->test(GrabarEncuestaPage::class)
            ->assertSet('canal', 'papel')
            ->set('folio', strtolower(substr($folio->codigo, 0, 4)).' '.substr($folio->codigo, 4))
            ->assertSet('folio', FolioGenerator::formatear($folio->codigo))
            ->set('responde', QuienResponde::PersonaAtendida->value)
            ->set('contexto', 'actividad:'.$this->tallerAutoestima->id)
            ->set('respuestas.global', '8')
            ->set('respuestas.recomienda', 'si')
            ->set('respuestas.trato', 'nsnc')
            // [negativo] Con preguntas sin marcar no pasa al resumen y señala cada una
            ->call('continuar')
            ->assertHasErrors(['preguntas', 'respuestas.claridad', 'respuestas.escucha', 'respuestas.utilidad', 'respuestas.instalaciones', 'respuestas.espera'])
            ->assertHasNoErrors(['respuestas.global', 'respuestas.trato', 'respuestas.recomienda', 'folio', 'responde'])
            ->assertSet('enResumen', false)
            ->assertSee('Hay 5 preguntas sin marcar')
            ->set('respuestas.claridad', 'nsnc')
            ->set('respuestas.escucha', '9')
            ->set('respuestas.utilidad', '6')
            ->set('respuestas.instalaciones', '5')
            ->set('respuestas.espera', 'nsnc')
            ->call('continuar')
            ->assertHasNoErrors()
            ->assertSet('enResumen', true)
            ->assertSee('Revisa lo grabado antes de guardar')
            ->assertSee('Taller de autoestima');
        // El resumen, en el HTML (la respuesta de Livewire va en JSON, con «/» escapado)
        $this->assertMatchesRegularExpression('#satisfecho o satisfecha.*?>8<.*?el trato.*?>NS/NC<.*?forma clara.*?>NS/NC<.*?Recomendar.*?>Sí<#s', html_entity_decode($componente->html()));
        $this->assertSame(0, RespuestaEncuesta::count());

        // Corregir vuelve al formulario con lo marcado
        $componente->call('corregir')
            ->assertSet('enResumen', false)
            ->assertSet('respuestas.global', '8')
            ->assertSet('folio', FolioGenerator::formatear($folio->codigo))
            ->set('respuestas.global', '9')
            ->call('continuar')
            ->call('confirmar')
            ->assertHasNoErrors()
            ->assertSet('enResumen', false)
            ->assertSet('guardada', true)
            ->assertSet('canal', 'papel')
            ->assertSet('folio', '')
            ->assertSet('responde', '')
            ->assertSet('contexto', '')
            ->assertSet('respuestas', [])
            ->assertSee('Encuesta guardada');

        $respuesta = RespuestaEncuesta::sole();
        $items = $respuesta->items()->get()->keyBy('codigo');
        $this->assertSame(9, $items['global']->valor_escala);
        $this->assertTrue($items['trato']->nsnc);
        $this->assertSame('si', $items['recomienda']->valor_opcion);
        $this->assertSame($this->tallerAutoestima->id, $respuesta->actividad_id);
        // El mensaje final no lleva ningún identificador
        $componente->assertDontSee($respuesta->id)->assertDontSee($folio->codigo)->assertDontSee(FolioGenerator::formatear($folio->codigo));

        // [negativo] Sin quién responde o con un folio mal tecleado no pasa al resumen
        $componente->set('folio', 'ABCD-EFGH-J')->assertHasErrors('folio')
            ->call('continuar')->assertHasErrors(['folio', 'responde'])->assertSet('enResumen', false);

        // Un error al guardar (la hoja ya grabada) vuelve al formulario con el aviso
        $componente->set('folio', $folio->codigo)->set('responde', QuienResponde::FamiliarCuidador->value)
            ->set('respuestas', array_map(strval(...), $this->respuestasCompletas()))
            ->call('continuar')->assertSet('enResumen', true)
            ->call('confirmar')->assertHasErrors('grabar')->assertSet('enResumen', false)->assertSee('Esta hoja ya está grabada');
        $this->assertSame(1, RespuestaEncuesta::count());
    }

    /** TF-ESA-21 — Hoja de la versión 1 grabada con la 2 vigente: `limpieza` NS/NC (marcada) y nada de `espera`. */
    #[Test]
    public function tf_esa_21_cambio_de_version(): void
    {
        $folio = $this->folio($this->ciamVallecas);

        $versiones = app(VersionService::class);
        $v1 = EncuestaVersion::vigente()->sole();
        $borrador = $versiones->crearBorrador($v1, $this->admin);
        $preguntas = $borrador->preguntas->reject(fn ($p) => $p->codigo === 'espera')
            ->map(fn ($p) => $p->only(['codigo', 'tipo', 'texto', 'ayuda', 'opciones']))
            ->map(fn (array $p) => [...$p, 'tipo' => $p['tipo']->value])
            ->push(['codigo' => 'limpieza', 'tipo' => TipoPregunta::Escala010->value, 'texto' => '¿Cómo valora la limpieza?', 'ayuda' => null, 'opciones' => null])
            ->values()->all();
        $versiones->guardar($borrador, ['preguntas' => $preguntas], $this->admin);
        $v2 = $versiones->publicar($borrador, $this->admin);

        // La pantalla muestra las preguntas de la versión 2: `limpieza` hay que marcarla (en la hoja no está)
        $this->rechaza($this->papel($folio->codigo), 'Falta por marcar la pregunta');
        $this->servicio->grabar($this->ciamVallecas, $this->papel($folio->codigo, nsnc: ['limpieza']), $this->auxVallecas);

        $respuesta = RespuestaEncuesta::sole();
        $this->assertSame($v2->id, $respuesta->encuesta_version_id);
        $items = $respuesta->items()->get()->keyBy('codigo');
        $this->assertCount(8, $items);
        $this->assertArrayNotHasKey('espera', $items->all());
        $this->assertTrue($items['limpieza']->nsnc);
        $this->assertSame(8, $items['global']->valor_escala);
        $this->assertSame(0, RespuestaEncuestaItem::query()->where('codigo', 'espera')->count());
    }

    /**
     * @param array<string, int|string|null> $respuestas
     * @param list<string> $nsnc
     */
    private function papel(?string $folio, ?array $respuestas = null, ?int $actividad = null, array $nsnc = []): DatosGrabacion
    {
        return new DatosGrabacion(CanalEncuesta::Papel, QuienResponde::PersonaAtendida, $folio, null, $actividad, $respuestas ?? $this->respuestasCompletas(), $nsnc);
    }

    private function folio(Centro $centro, EstadoFolio $estado = EstadoFolio::Pendiente): EncuestaFolio
    {
        return EncuestaFolio::create([
            'codigo' => FolioGenerator::nuevo(),
            'centro_id' => $centro->id,
            'periodo_impresion' => '2026-12-01',
            'estado' => $estado,
        ]);
    }

    private function rechaza(DatosGrabacion $datos, ?string $mensaje = null, ?User $usuario = null): void
    {
        try {
            $this->servicio->grabar($this->ciamVallecas, $datos, $usuario ?? $this->auxVallecas);
            $this->fail('La grabación debe rechazarse.');
        } catch (DomainException $e) {
            if ($mensaje !== null) {
                $this->assertStringContainsString($mensaje, $e->getMessage());
            }
        }
    }
}
