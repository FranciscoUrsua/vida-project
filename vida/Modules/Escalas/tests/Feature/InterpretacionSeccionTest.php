<?php

namespace Modules\Escalas\Tests\Feature;

use App\Support\Ui\Tono;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Escalas\Database\Seeders\EscalaSeeder;
use Modules\Escalas\Enums\EstadoPase;
use Modules\Escalas\Models\PaseEscala;
use Modules\Escalas\Models\TipoEscala;
use Modules\Escalas\Tests\Concerns\EscalaSeccionesSetup;
use Modules\Intervencion\Enums\TipoApunte;
use Modules\Intervencion\Http\Livewire\RegistrarEscalaPage;
use Modules\Intervencion\Http\Livewire\TimelineHistoriaSocial;
use Modules\Intervencion\Models\Apunte;
use Modules\Intervencion\Services\Actuaciones\ContextoActuacion;
use Modules\Intervencion\Services\Actuaciones\PaseEscalaService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Interpretación por sección, tono y valoración profesional de las escalas (paso 4,
 * TF-PFE-17 a 22, 24, 25 y 33 a 35).
 */
class InterpretacionSeccionTest extends TestCase
{
    use CircuitoTestSetup;
    use EscalaSeccionesSetup;
    use RefreshDatabase;

    private const VALORACION = 'Resultado coherente con la entrevista; se mantiene el objetivo de autonomía.';

    private TipoEscala $escalaSecciones;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 10:00');
        $this->montarCircuito();
        $this->escalaSecciones = $this->crearEscalaSecciones();
    }

    /**
     * @param array<string, int> $respuestas
     */
    private function registrar(TipoEscala $tipo, array $respuestas, ?string $valoracion = self::VALORACION): PaseEscala
    {
        return app(PaseEscalaService::class)->registrar(
            ContextoActuacion::desdeHistoria($this->historiaAna, $this->tsNorte),
            $tipo,
            $respuestas,
            $valoracion,
        );
    }

    private function barthel(): TipoEscala
    {
        $this->seed(EscalaSeeder::class);

        return TipoEscala::where('codigo', 'barthel')->firstOrFail();
    }

    /** TF-PFE-17 — Máximo de sección: suma del valor máximo de cada ítem por su peso. */
    #[Test]
    public function tf_pfe_17_maximo_de_seccion(): void
    {
        $this->assertSame(20, $this->escalaSecciones->maximoSeccion('s1'));
        $this->assertSame(12, $this->escalaSecciones->maximoSeccion('s2'));
        $this->assertSame(6, $this->escalaSecciones->maximoSeccion('s3'));
    }

    /**
     * @return array<string, array{int, int, string}>
     */
    public static function porcentajes(): array
    {
        return [
            '8 → 40 % alerta' => [8, 40, 'bajo'],
            '9 → 45 % atención' => [9, 45, 'medio'],
            '14 → 70 % atención' => [14, 70, 'medio'],
            '15 → 75 % favorable' => [15, 75, 'bueno'],
        ];
    }

    /** TF-PFE-18 — Porcentaje sobre el máximo de la sección y su rango. */
    #[Test]
    #[DataProvider('porcentajes')]
    public function tf_pfe_18_porcentaje(int $puntos, int $porcentaje, string $codigo): void
    {
        $interpretacion = $this->escalaSecciones->interpretarSecciones(['s1' => $puntos])['s1'];

        $this->assertSame($porcentaje, $interpretacion['porcentaje'] ?? null);
        $this->assertSame($codigo, $interpretacion['codigo']);
    }

    /** TF-PFE-18 — Redondeo: medios hacia arriba (36,67 → 37; 62,5 → 63). */
    #[Test]
    public function tf_pfe_18_redondeo_medios_hacia_arriba(): void
    {
        $seccion = fn (string $id, int $items, int $max) => [
            'id' => $id, 'titulo' => $id, 'orden' => 1,
            'items' => array_map(fn (int $i) => [
                'id' => "{$id}_{$i}", 'orden' => $i, 'texto' => "Ítem {$i}",
                'opciones' => [['valor' => 0, 'etiqueta' => 'No'], ['valor' => $max, 'etiqueta' => 'Sí']],
            ], range(1, $items)),
        ];
        $rangos = ['modo' => 'porcentaje', 'rangos' => [
            ['desde' => 0, 'hasta' => 36, 'etiqueta' => 'A', 'codigo' => 'a'],
            ['desde' => 37, 'hasta' => 62, 'etiqueta' => 'B', 'codigo' => 'b'],
            ['desde' => 63, 'hasta' => 100, 'etiqueta' => 'C', 'codigo' => 'c'],
        ]];
        $tipo = TipoEscala::factory()->create([
            'schema' => ['secciones' => [$seccion('x', 6, 5), $seccion('y', 2, 4)]],
            'rangos_interpretacion' => ['rangos' => [], 'por_seccion' => ['x' => $rangos, 'y' => $rangos]],
        ]);

        $this->assertSame(30, $tipo->maximoSeccion('x'));
        $this->assertSame(8, $tipo->maximoSeccion('y'));
        $interpretaciones = $tipo->interpretarSecciones(['x' => 11, 'y' => 5]);
        $this->assertSame(37, $interpretaciones['x']['porcentaje'] ?? null);
        $this->assertSame('b', $interpretaciones['x']['codigo']);
        $this->assertSame(63, $interpretaciones['y']['porcentaje'] ?? null);
        $this->assertSame('c', $interpretaciones['y']['codigo']);
    }

    /** TF-PFE-19 — Absoluto: la puntuación de la sección contra sus rangos. */
    #[Test]
    public function tf_pfe_19_absoluto(): void
    {
        foreach ([4 => 'favorable', 5 => 'atencion', 9 => 'alerta'] as $puntos => $tono) {
            $interpretacion = $this->escalaSecciones->interpretarSecciones(['s2' => $puntos])['s2'];
            $this->assertSame($tono, $interpretacion['tono'] ?? null, "s2 con {$puntos}");
            $this->assertNull($interpretacion['porcentaje'] ?? null);
        }
    }

    /** TF-PFE-20 — Foto en el pase: se guarda al completar y no cambia después. */
    #[Test]
    public function tf_pfe_20_foto_en_el_pase(): void
    {
        $pase = $this->registrar($this->escalaSecciones, $this->respuestasQueSuman(['s1' => 11, 's2' => 9, 's3' => 4]))->fresh();

        $this->assertSame(['s1' => 11, 's2' => 9, 's3' => 4], $pase->scores_seccion);
        $this->assertSame(
            ['codigo' => 'medio', 'etiqueta' => 'Atención', 'tono' => 'atencion', 'porcentaje' => 55],
            $pase->interpretaciones_seccion['s1'] ?? null,
        );
        $this->assertSame(
            ['codigo' => 'alto', 'etiqueta' => 'Malestar alto', 'tono' => 'alerta', 'porcentaje' => null],
            $pase->interpretaciones_seccion['s2'] ?? null,
        );
        $this->assertArrayNotHasKey('s3', $pase->interpretaciones_seccion ?? []);

        // [negativo] Cambiar los rangos del tipo no reescribe el pase
        $rangos = $this->rangosSecciones();
        $rangos['por_seccion']['s1']['rangos'][1]['etiqueta'] = 'Otra etiqueta';
        $this->escalaSecciones->update(['rangos_interpretacion' => $rangos]);
        $this->assertSame('Atención', $pase->fresh()->interpretaciones_seccion['s1']['etiqueta'] ?? null);

        // [negativo] El pase completado no admite modificar la foto
        $this->expectException(\LogicException::class);
        $pase->update(['interpretaciones_seccion' => ['s1' => null]]);
    }

    /** TF-PFE-21 — Sin rangos del total: se guarda y el pase queda sin interpretación del total, sin aviso. */
    #[Test]
    public function tf_pfe_21_total_opcional(): void
    {
        $log = Log::spy();

        $pase = $this->registrar($this->escalaSecciones, $this->respuestasQueSuman(['s1' => 11]));

        $this->assertNull($pase->fresh()->interpretacion_codigo);
        $log->shouldNotHaveReceived('warning');

        // [negativo] Ni total ni secciones → no se guarda
        $this->expectException(\InvalidArgumentException::class);
        TipoEscala::factory()->create([
            'schema' => $this->schemaSecciones(),
            'rangos_interpretacion' => ['rangos' => [], 'nota_interpretacion' => null],
        ]);
    }

    /**
     * @return array<string, array{\Closure(array<string, mixed>): array<string, mixed>}>
     */
    public static function rangosInvalidos(): array
    {
        return [
            'sección inexistente' => [function (array $r) {
                $r['por_seccion']['s9'] = $r['por_seccion']['s2'];

                return $r;
            }],
            'modo desconocido' => [function (array $r) {
                $r['por_seccion']['s2']['modo'] = 'decil';

                return $r;
            }],
            'solape' => [function (array $r) {
                $r['por_seccion']['s2']['rangos'][1]['desde'] = 4;

                return $r;
            }],
            'hueco' => [function (array $r) {
                $r['por_seccion']['s2']['rangos'][1]['desde'] = 6;

                return $r;
            }],
            'porcentaje que no empieza en 0' => [function (array $r) {
                $r['por_seccion']['s1']['rangos'][0]['desde'] = 1;

                return $r;
            }],
            'porcentaje que no termina en 100' => [function (array $r) {
                $r['por_seccion']['s1']['rangos'][2]['hasta'] = 99;

                return $r;
            }],
            'tono desconocido' => [function (array $r) {
                $r['por_seccion']['s1']['rangos'][0]['tono'] = 'rojo';

                return $r;
            }],
        ];
    }

    /**
     * TF-PFE-22 — Validación de rangos por sección [negativo].
     *
     * @param \Closure(array<string, mixed>): array<string, mixed> $estropear
     */
    #[Test]
    #[DataProvider('rangosInvalidos')]
    public function tf_pfe_22_validacion_de_rangos_por_seccion(\Closure $estropear): void
    {
        $this->expectException(\InvalidArgumentException::class);

        TipoEscala::factory()->create([
            'schema' => $this->schemaSecciones(),
            'rangos_interpretacion' => $estropear($this->rangosSecciones()),
        ]);
    }

    /** TF-PFE-24 — Visualización al cerrar el pase y en el timeline; un pase anterior, como hoy. */
    #[Test]
    public function tf_pfe_24_visualizacion(): void
    {
        $this->actingAs($this->tsNorte);
        $respuestas = $this->respuestasQueSuman(['s1' => 11, 's2' => 0, 's3' => 4]);

        Livewire::test(RegistrarEscalaPage::class, ['historia' => $this->historiaAna])
            ->set('tipoEscalaId', $this->escalaSecciones->id)
            ->set('respuestas', $respuestas)
            ->assertSee('s1 · 11/20 · 55 %')
            ->assertSeeHtml('<span class="badge '.Tono::Aviso->clasesSuave().'">Atención</span>')
            ->assertSee('s3 · 4/6');

        $pase = $this->registrar($this->escalaSecciones, $respuestas);
        $this->verEnTimeline($pase)
            ->assertSee('s1 · 11/20 · 55 %')
            ->assertSeeHtml('<span class="badge '.Tono::Aviso->clasesSuave().'">Atención</span>')
            ->assertSee('s3 · 4/6');

        // Un pase anterior (sin foto ni valoración) se pinta como antes: secciones con su puntuación
        $anterior = $this->registrar($this->escalaSecciones, $respuestas);
        PaseEscala::withoutEvents(fn () => $anterior->forceFill(['interpretaciones_seccion' => null, 'valoracion_profesional' => null])->saveQuietly());
        $this->verEnTimeline($anterior)
            ->assertSee('s1 · 11')
            ->assertDontSee('s1 · 11/20')
            ->assertDontSee('Valoración profesional');
    }

    /** TF-PFE-25 — Barthel: misma puntuación e interpretación que con las reglas del modelo. */
    #[Test]
    public function tf_pfe_25_escalas_existentes_intactas(): void
    {
        $barthel = $this->barthel();
        $planas = [];
        $anidadas = [];
        foreach ($barthel->schema['secciones'] as $seccion) {
            foreach ($seccion['items'] as $item) {
                $valor = max(array_column($item['opciones'], 'valor'));
                $planas[$item['id']] = $valor;
                $anidadas[$seccion['id']][$item['id']] = $valor;
            }
        }

        $pase = $this->registrar($barthel, $planas)->fresh();

        $referencia = PaseEscala::factory()->make(['tipo_escala_id' => $barthel->id, 'respuestas' => $anidadas]);
        $referencia->calcularScores();
        $referencia->asignarInterpretacion();

        $this->assertSame(100, $pase->score_total);
        $this->assertSame($referencia->score_total, $pase->score_total);
        $this->assertNotNull($pase->interpretacion_codigo);
        $this->assertSame($referencia->interpretacion_codigo, $pase->interpretacion_codigo);
        $this->assertNull($pase->interpretaciones_seccion);
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function valoracionesInsuficientes(): array
    {
        return [
            'sin valoración' => [null],
            'vacía' => ['   '],
            '19 caracteres' => [str_repeat('a', 19)],
        ];
    }

    /** TF-PFE-33 — Valoración obligatoria en el servicio [negativo], con la escala nueva y con Barthel. */
    #[Test]
    #[DataProvider('valoracionesInsuficientes')]
    public function tf_pfe_33_valoracion_obligatoria_en_el_servicio(?string $valoracion): void
    {
        foreach ([$this->escalaSecciones, $this->barthel()] as $tipo) {
            try {
                $this->registrar($tipo, [], $valoracion);
                $this->fail("Se completó un pase de {$tipo->codigo} sin valoración profesional suficiente.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('valoracionProfesional', $e->errors());
            }
        }

        $this->assertSame(0, PaseEscala::count());
        $this->assertSame(0, Apunte::where('tipo', TipoApunte::Escala)->count());
    }

    /** TF-PFE-33 — En la pantalla, también invocando la acción directamente [negativo]. */
    #[Test]
    public function tf_pfe_33_valoracion_obligatoria_en_la_pantalla(): void
    {
        $this->actingAs($this->tsNorte);

        Livewire::test(RegistrarEscalaPage::class, ['historia' => $this->historiaAna])
            ->assertDontSee('Valoración profesional')
            ->set('tipoEscalaId', $this->escalaSecciones->id)
            ->assertSee('Valoración profesional')
            ->assertSee('La escala la sustenta, no la sustituye')
            ->set('respuestas', $this->respuestasQueSuman(['s1' => 11]))
            ->set('valoracionProfesional', str_repeat('b', 19))
            ->call('guardar')
            ->assertHasErrors('valoracionProfesional')
            ->assertNoRedirect();
        $this->assertSame(0, PaseEscala::count());

        Livewire::test(RegistrarEscalaPage::class, ['historia' => $this->historiaAna])
            ->set('tipoEscalaId', $this->escalaSecciones->id)
            ->set('respuestas', $this->respuestasQueSuman(['s1' => 11]))
            ->set('valoracionProfesional', str_repeat('b', 20))
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertRedirect();
        $this->assertSame(str_repeat('b', 20), PaseEscala::sole()->valoracion_profesional);
    }

    /** TF-PFE-33 — Borrador sin valoración, sí; completar sin ella, no; completada, no se cambia. */
    #[Test]
    public function tf_pfe_33_borrador_y_completado(): void
    {
        $borrador = PaseEscala::factory()->create([
            'tipo_escala_id' => $this->escalaSecciones->id,
            'historia_id' => $this->historiaAna->id,
            'respuestas' => $this->anidadas($this->respuestasQueSuman(['s1' => 11])),
        ]);
        $this->assertSame(EstadoPase::Borrador, $borrador->estado);

        try {
            $borrador->completar();
            $this->fail('Se completó un borrador sin valoración profesional.');
        } catch (\LogicException) {
            $this->assertSame(EstadoPase::Borrador, $borrador->fresh()->estado);
        }

        $borrador->valoracion_profesional = self::VALORACION;
        $borrador->completar();
        $this->assertSame(EstadoPase::Completado, $borrador->fresh()->estado);

        $this->expectException(\LogicException::class);
        $borrador->fresh()->update(['valoracion_profesional' => 'Otra valoración que ya no debería entrar.']);
    }

    /** TF-PFE-34 — Valoración y notas en campos distintos; en el timeline, la valoración primero. */
    #[Test]
    public function tf_pfe_34_valoracion_y_notas_distintas(): void
    {
        $pase = $this->registrar($this->escalaSecciones, $this->respuestasQueSuman(['s1' => 11]), 'V-456 valoración del resultado del pase');
        $pase->update(['notas' => 'N-123']);
        $pase = $pase->fresh();

        $this->assertSame('N-123', $pase->notas);
        $this->assertSame('V-456 valoración del resultado del pase', $pase->valoracion_profesional);

        $html = $this->verEnTimeline($pase)->html();
        $posiciones = array_map(fn (string $texto) => mb_strpos($html, $texto), ['Valoración profesional', 'V-456', 's1 · 11/20']);
        $this->assertNotContains(false, $posiciones);
        $this->assertSame($posiciones, array_values(array_unique($posiciones)));
        $ordenadas = $posiciones;
        sort($ordenadas);
        $this->assertSame($ordenadas, $posiciones, 'La valoración va antes que las puntuaciones.');
        $this->assertStringNotContainsString('N-123', $html, 'Las notas no se muestran como valoración.');
    }

    /** TF-PFE-35 — Los pases completados de las factorías tienen valoración profesional. */
    #[Test]
    public function tf_pfe_35_factorias_con_valoracion(): void
    {
        $pase = PaseEscala::factory()->completado()->create();

        $this->assertTrue(PaseEscala::valoracionSuficiente($pase->fresh()->valoracion_profesional));
    }

    /**
     * Respuestas planas (por ítem) en el formato anidado del modelo (por sección).
     *
     * @param array<string, int> $planas
     *
     * @return array<string, array<string, int>>
     */
    private function anidadas(array $planas): array
    {
        $anidadas = [];
        foreach ($planas as $item => $valor) {
            $anidadas[explode('_', $item)[0]][$item] = $valor;
        }

        return $anidadas;
    }

    /**
     * @return Testable<TimelineHistoriaSocial>
     */
    private function verEnTimeline(PaseEscala $pase): Testable
    {
        $this->actingAs($this->tsNorte);
        $apunte = Apunte::where('tipo', TipoApunte::Escala)->where('apuntable_id', $pase->id)->firstOrFail();

        return Livewire::test(TimelineHistoriaSocial::class, ['historiaId' => $this->historiaAna->id])
            ->call('verApunte', $apunte->id);
    }
}
