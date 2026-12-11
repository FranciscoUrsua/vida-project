<?php

namespace Modules\Encuestas\Tests\Feature;

use App\Models\Audit;
use App\Models\Version;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use LogicException;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\QuienResponde;
use Modules\Encuestas\Http\Livewire\GrabarEncuestaPage;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Models\RespuestaEncuesta;
use Modules\Encuestas\Models\RespuestaEncuestaItem;
use Modules\Encuestas\Services\GrabacionService;
use Modules\Encuestas\Services\ImpresionService;
use Modules\Encuestas\Support\DatosGrabacion;
use Modules\Encuestas\Tests\Concerns\EncuestasTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo F (anonimato): lo que garantiza el esquema y el modelo.
 *
 * Las respuestas se crean aquí con el modelo para comprobar el esquema; en la aplicación solo las
 * escribe GrabacionService (paso 4), cuyos tests cubren la grabación real.
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo F (TF-ENC, aquí TF-ESA: DS-2026-12-10-01)
 */
class AnonimatoTest extends TestCase
{
    use EncuestasTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncuestas();
    }

    /** TF-ESA-24 — Respuestas e ítems sin fecha y hora, usuario, persona, cita ni folio; periodo siempre día 1. */
    #[Test]
    public function tf_esa_24_sin_marcas_de_tiempo_ni_usuario(): void
    {
        $this->assertEqualsCanonicalizing(
            ['id', 'encuesta_version_id', 'centro_id', 'canal', 'responde', 'prestacion_id', 'actividad_id', 'periodo'],
            Schema::getColumnListing('encuesta_respuestas'),
        );
        $this->assertEqualsCanonicalizing(
            ['id', 'encuesta_respuesta_id', 'encuesta_pregunta_id', 'codigo', 'valor_escala', 'valor_opcion', 'nsnc'],
            Schema::getColumnListing('encuesta_respuesta_items'),
        );

        $respuesta = $this->respuesta();
        $this->assertSame('2026-12-01', $respuesta->fresh()->periodo->toDateString());

        // [negativo] La BD rechaza un periodo que no es el día 1 del mes
        $this->expectException(QueryException::class);
        DB::table('encuesta_respuestas')->insert([
            'id' => (string) Str::uuid(),
            'encuesta_version_id' => EncuestaVersion::vigente()->sole()->id,
            'centro_id' => $this->ciamVallecas->id,
            'canal' => 'papel',
            'responde' => 'persona_atendida',
            'periodo' => '2026-12-15',
        ]);
    }

    /** TF-ESA-25 — UUID v4: 50 respuestas creadas en serie no siguen el orden de creación. */
    #[Test]
    public function tf_esa_25_identificador_aleatorio(): void
    {
        $ids = [];
        for ($i = 0; $i < 50; $i++) {
            $ids[] = $this->respuesta()->id;
        }

        foreach ($ids as $id) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);
        }
        $ordenados = $ids;
        sort($ordenados);
        $this->assertNotSame($ids, $ordenados);
    }

    /** TF-ESA-25 — Con el servicio: 50 respuestas grabadas en serie tienen UUID v4 y no siguen el orden de grabación. */
    #[Test]
    public function tf_esa_25_identificador_aleatorio_con_el_servicio(): void
    {
        $servicio = app(GrabacionService::class);
        $ids = [];
        for ($i = 0; $i < 50; $i++) {
            $servicio->grabar($this->ciamVallecas, new DatosGrabacion(CanalEncuesta::Entrevista, QuienResponde::PersonaAtendida, respuestas: $this->respuestasCompletas(['global' => $i % 11])), $this->psicologaVallecas);
            // El servicio no devuelve el id: se toma la única respuesta nueva
            $ids[] = RespuestaEncuesta::query()->whereNotIn('id', $ids)->sole()->id;
        }

        foreach ($ids as $id) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);
        }
        $ordenados = $ids;
        sort($ordenados);
        $this->assertNotSame($ids, $ordenados);
    }

    /** TF-ESA-26 [negativo] — Grabar no deja nada en la auditoría ni en `versiones`: ni la respuesta, ni sus ítems, ni el folio grabado. */
    #[Test]
    public function tf_esa_26_fuera_de_auditoria_y_versiones(): void
    {
        app(ImpresionService::class)->imprimir($this->ciamVallecas, 1, null, null, $this->auxVallecas);
        $folio = EncuestaFolio::sole();
        // Con sesión, como desde la interfaz: el observer de auditoría solo actúa con usuario autenticado
        $this->actingAs($this->auxVallecas);
        $auditorias = Audit::count();
        $versiones = Version::count();

        app(GrabacionService::class)->grabar($this->ciamVallecas, new DatosGrabacion(CanalEncuesta::Papel, QuienResponde::PersonaAtendida, $folio->codigo, respuestas: $this->respuestasCompletas(['global' => 9])), $this->auxVallecas);
        app(GrabacionService::class)->grabar($this->ciamVallecas, new DatosGrabacion(CanalEncuesta::Entrevista, QuienResponde::PersonaAtendida, respuestas: $this->respuestasCompletas(['global' => 4])), $this->auxVallecas);

        $this->assertSame(2, RespuestaEncuesta::count());
        $this->assertSame('grabado', $folio->fresh()->estado->value);
        $this->assertSame($auditorias, Audit::count());
        $this->assertSame($versiones, Version::count());

        $modelos = [RespuestaEncuesta::class, RespuestaEncuestaItem::class, EncuestaFolio::class];
        $this->assertSame(0, Audit::query()->whereIn('auditable_type', $modelos)->count());
        $this->assertSame(0, Version::query()->whereIn('versionable_type', $modelos)->count());
    }

    /** TF-ESA-27 — Ni el log ni la respuesta de la acción Livewire contienen el id de la respuesta o lo grabado. */
    #[Test]
    public function tf_esa_27_ni_en_logs_ni_en_la_respuesta(): void
    {
        app(ImpresionService::class)->imprimir($this->ciamVallecas, 1, null, null, $this->auxVallecas);
        $folio = EncuestaFolio::sole();
        $lineas = [];
        Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$lineas): void {
            $lineas[] = $e->message.' '.json_encode($e->context);
        });
        Log::info('control: el registro de líneas funciona');

        $componente = Livewire::actingAs($this->auxVallecas)->test(GrabarEncuestaPage::class)
            ->set('folio', $folio->codigo)
            ->set('responde', QuienResponde::FamiliarCuidador->value)
            ->set('respuestas', [...array_map(strval(...), $this->respuestasCompletas(['global' => 3])), 'recomienda' => 'no_lo_se'])
            ->call('continuar')
            ->call('confirmar')
            ->assertHasNoErrors()
            ->assertSet('guardada', true);

        $respuesta = RespuestaEncuesta::sole();
        $ids = [$respuesta->id, ...$respuesta->items()->pluck('id')->all()];

        // La respuesta de la acción: HTML, estado y efectos
        $salida = $componente->html().json_encode($componente->snapshot).json_encode($componente->effects);
        foreach ($ids as $id) {
            $this->assertStringNotContainsString($id, $salida);
        }
        $this->assertStringNotContainsString('no_lo_se', json_encode($componente->snapshot));

        // El log: solo la línea de control; nada de la encuesta
        $this->assertCount(1, $lineas, implode("\n", $lineas));
        foreach ($lineas as $linea) {
            foreach ($ids as $id) {
                $this->assertStringNotContainsString($id, $linea);
            }
            $this->assertStringNotContainsString('no_lo_se', $linea);
            $this->assertStringNotContainsString($folio->codigo, $linea);
        }
    }

    /** TF-ESA-28 [negativo] — Una respuesta o un ítem no se modifican ni se borran; no hay rutas ni recurso que los muestren. */
    #[Test]
    public function tf_esa_28_inmutable(): void
    {
        $respuesta = $this->respuesta();
        $item = $respuesta->items()->firstOrFail();

        foreach ([
            fn () => $respuesta->update(['canal' => CanalEncuesta::Entrevista]),
            fn () => $respuesta->delete(),
            fn () => $item->update(['valor_escala' => 3]),
            fn () => $item->delete(),
        ] as $intento) {
            try {
                $intento();
                $this->fail('Una respuesta guardada no se modifica ni se borra (RN-12).');
            } catch (LogicException) {
                // Esperado
            }
        }

        // Tampoco por debajo del modelo: la BD lo impide
        foreach ([
            fn () => DB::table('encuesta_respuestas')->where('id', $respuesta->id)->update(['canal' => 'entrevista']),
            fn () => DB::table('encuesta_respuestas')->where('id', $respuesta->id)->delete(),
            fn () => DB::table('encuesta_respuesta_items')->where('id', $item->id)->update(['valor_escala' => 3]),
            fn () => DB::table('encuesta_respuesta_items')->where('id', $item->id)->delete(),
        ] as $intento) {
            try {
                DB::transaction($intento);
                $this->fail('La BD debe rechazar la modificación o el borrado.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('solo inserción', $e->getMessage());
            }
        }
        $this->assertSame('papel', DB::table('encuesta_respuestas')->where('id', $respuesta->id)->value('canal'));
        $this->assertSame(8, DB::table('encuesta_respuesta_items')->where('encuesta_respuesta_id', $respuesta->id)->count());

        // Ninguna ruta ni recurso de Filament lista o muestra respuestas
        foreach (Route::getRoutes()->getRoutes() as $ruta) {
            $this->assertStringNotContainsString('respuesta', strtolower($ruta->uri()), "Ruta {$ruta->uri()}");
        }
        foreach (Filament::getPanel('admin')->getResources() as $recurso) {
            $this->assertNotContains($recurso::getModel(), [RespuestaEncuesta::class, RespuestaEncuestaItem::class]);
        }
    }

    /** Respuesta con un ítem por pregunta de la versión vigente (la primera con valor, el resto NS/NC). */
    private function respuesta(): RespuestaEncuesta
    {
        $version = EncuestaVersion::vigente()->sole();
        $respuesta = RespuestaEncuesta::create([
            'encuesta_version_id' => $version->id,
            'centro_id' => $this->ciamVallecas->id,
            'canal' => CanalEncuesta::Papel,
            'responde' => QuienResponde::PersonaAtendida,
            'periodo' => now()->startOfMonth()->toDateString(),
        ]);
        foreach ($version->preguntas as $i => $pregunta) {
            $respuesta->items()->create([
                'encuesta_pregunta_id' => $pregunta->id,
                'codigo' => $pregunta->codigo,
                'valor_escala' => $i === 0 ? 8 : null,
                'nsnc' => $i !== 0,
            ]);
        }

        return $respuesta;
    }
}
