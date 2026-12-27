<?php

namespace Tests\Feature\Sistema;

use App\Services\Mundos\DestinoMundos;
use App\Services\Mundos\ExclusionOperaciones;
use App\Services\Mundos\RegistroOperaciones;
use App\Services\Mundos\RetencionControlMundos;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\CredencialesDemo;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule as ScheduleFacade;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-LH1-09 a 15, 18, 19, 26 y 27 — Retención del control de mundos (`vida:mundos:purgar-control`,
 * DS-2026-12-25-01 y DS-2026-12-26-03; LHF-10 de docs/instrucciones-cli/2026-12-low-hanging-fruit-1.0.md).
 *
 * Todo en una carpeta temporal del proceso: control, carpetas restaurables, instantáneas y
 * credenciales. El reloj está fijado; las fechas de fin se escriben a mano.
 */
class RetencionControlMundosTest extends TestCase
{
    use RefreshDatabase;

    private string $raiz;

    private string $control;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertMatchesRegularExpression('/^vida_testing(?:_test_[0-9]+)?$/', DB::selectOne('SELECT current_database() AS base')->base);
        $this->raiz = $this->carpetaTemporalDeTest('retencion-mundos');
        File::deleteDirectory($this->raiz);
        $this->control = $this->raiz.'/control';
        File::ensureDirectoryExists($this->control.'/solicitudes');
        File::ensureDirectoryExists($this->control.'/resultados');
        File::ensureDirectoryExists($this->raiz.'/storage');
        config([
            'vida.mundos.control' => $this->control,
            'vida.instantaneas.ruta' => $this->raiz.'/instantaneas',
            'vida.instantaneas.carpetas' => ['storage' => $this->raiz.'/storage'],
        ]);
        $this->app->instance(CredencialesDemo::class, new CredencialesDemo($this->raiz.'/credenciales.json'));
        $this->travelTo(CarbonImmutable::parse('2027-06-01 12:00:00'));
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->raiz));
    }

    /** TF-LH1-09 — Solicitudes terminadas hace más de 30 días y resultados de más de 90 salen; los recientes, no. */
    #[Test]
    public function borra_solo_lo_terminado_fuera_del_plazo(): void
    {
        $solicitudVieja = $this->solicitud('completada', 31);
        $solicitudFallida = $this->solicitud('fallida', 31);
        $solicitudReciente = $this->solicitud('completada', 29);
        $resultadoViejo = $this->resultado('completada', 91);
        $resultadoFallido = $this->resultado('fallida', 91);
        $resultadoReciente = $this->resultado('completada', 89);
        $resultadoDeSolicitudVieja = $this->resultado('completada', 31);

        $this->artisan('vida:mundos:purgar-control', ['--aplicar' => true])->assertSuccessful();

        $this->assertFileDoesNotExist($solicitudVieja);
        $this->assertFileDoesNotExist($solicitudFallida);
        $this->assertFileExists($solicitudReciente);
        $this->assertFileDoesNotExist($resultadoViejo);
        $this->assertFileDoesNotExist($resultadoFallido);
        $this->assertFileExists($resultadoReciente);
        $this->assertFileExists($resultadoDeSolicitudVieja);
    }

    /** TF-LH1-10 — Lo que no ha terminado, los estados de recuperación, los desconocidos y las solicitudes sin fin se conservan aunque sean de 2020. [negativo] */
    #[Test]
    public function conserva_lo_no_terminado_aunque_sea_antiguo(): void
    {
        $conservados = [];
        foreach (['pendiente', 'en_curso', 'interrumpida', 'otro'] as $estado) {
            $conservados[] = $this->solicitud($estado, 2000);
        }
        foreach (['en_curso', 'preparando', 'restaurando', 'recuperacion_pendiente', 'recuperada', 'rechazada', 'otro'] as $estado) {
            $conservados[] = $this->resultado($estado, 2000);
        }
        $conservados[] = $this->solicitud('completada', null);
        $conservados[] = $this->resultado('completada', 'no es una fecha');

        $this->artisan('vida:mundos:purgar-control', ['--aplicar' => true])->assertSuccessful();

        foreach ($conservados as $ruta) {
            $this->assertFileExists($ruta);
        }
    }

    /** TF-LH1-11 — El resultado de una solicitud que sigue en curso, o ilegible, se conserva aunque esté vencido. [negativo] */
    #[Test]
    public function conserva_el_resultado_de_una_solicitud_sin_terminar(): void
    {
        $enCurso = (string) Str::uuid();
        $this->solicitud('en_curso', 2000, $enCurso);
        $resultadoEnCurso = $this->resultado('completada', 2000, $enCurso);
        $ilegible = (string) Str::uuid();
        File::put($this->control."/solicitudes/{$ilegible}.json", '{no es json');
        $resultadoIlegible = $this->resultado('fallida', 2000, $ilegible);

        $this->artisan('vida:mundos:purgar-control', ['--aplicar' => true])->assertSuccessful();

        $this->assertFileExists($resultadoEnCurso);
        $this->assertFileExists($resultadoIlegible);
    }

    /** TF-LH1-12 — Registros ilegibles, con otra identidad o enlaces y los ficheros ajenos quedan intactos. [negativo] */
    #[Test]
    public function no_toca_registros_dudosos_ni_ficheros_ajenos(): void
    {
        $malo = $this->control.'/resultados/'.Str::uuid().'.json';
        File::put($malo, '{no es json');
        $otraIdentidad = $this->control.'/resultados/'.Str::uuid().'.json';
        File::put($otraIdentidad, json_encode(['id' => (string) Str::uuid(), 'estado' => 'completada', 'fin' => '2020-01-01T00:00:00+00:00'], JSON_THROW_ON_ERROR));
        $fuera = $this->raiz.'/fuera.json';
        $idEnlace = (string) Str::uuid();
        File::put($fuera, json_encode(['id' => $idEnlace, 'estado' => 'completada', 'fin' => '2020-01-01T00:00:00+00:00'], JSON_THROW_ON_ERROR));
        $enlace = $this->control."/resultados/{$idEnlace}.json";
        symlink($fuera, $enlace);
        $ajeno = $this->control.'/resultados/notas.json';
        File::put($ajeno, '{}');
        $candado = $this->control.'/solicitudes/solicitudes.lock';
        File::put($candado, '');
        $punto = $this->raiz.'/instantaneas/recuperacion-1/manifiesto.json';
        File::ensureDirectoryExists(dirname($punto));
        File::put($punto, '{}');

        $this->artisan('vida:mundos:purgar-control', ['--aplicar' => true])
            ->expectsOutputToContain('registros ilegibles')
            ->assertSuccessful();

        foreach ([$malo, $otraIdentidad, $fuera, $ajeno, $candado, $punto] as $ruta) {
            $this->assertFileExists($ruta);
        }
        $this->assertTrue(is_link($enlace));
    }

    /** TF-LH1-13 — Sin `--aplicar` solo cuenta; la segunda pasada ya no encuentra nada que borrar. */
    #[Test]
    public function previsualiza_y_es_idempotente(): void
    {
        $vieja = $this->solicitud('completada', 31);

        $this->artisan('vida:mundos:purgar-control')
            ->expectsOutputToContain('no se ha borrado nada')
            ->assertSuccessful();
        $this->assertFileExists($vieja);

        Artisan::call('vida:mundos:purgar-control', ['--aplicar' => true]);
        $this->assertFileDoesNotExist($vieja);

        Artisan::call('vida:mundos:purgar-control', ['--aplicar' => true]);
        $this->assertStringContainsString('| solicitudes | 0          | 0         | 0        |', Artisan::output());
    }

    /** TF-LH1-14 — Con una operación pendiente de verificar o en producción no se borra nada y la barrera sigue. [negativo] */
    #[Test]
    public function no_purga_con_recuperacion_pendiente_ni_en_produccion(): void
    {
        $vieja = $this->solicitud('completada', 31);
        $exclusion = app(ExclusionOperaciones::class);
        $recursos = app(DestinoMundos::class)->recursos();
        $exclusion->marcarPendiente($recursos);

        $this->artisan('vida:mundos:purgar-control', ['--aplicar' => true])->assertFailed();
        $this->assertFileExists($vieja);
        $this->assertTrue($exclusion->hayPendiente($recursos));
        $exclusion->resolverPendiente($recursos);

        $this->app['env'] = 'production';
        $this->artisan('vida:mundos:purgar-control', ['--aplicar' => true])->assertFailed();
        $this->assertFileExists($vieja);
    }

    /** TF-LH1-15 — Los resultados finales guardan su fecha de fin; los intermedios, no. */
    #[Test]
    public function los_resultados_finales_anotan_fin(): void
    {
        $registro = app(RegistroOperaciones::class);
        $id = (string) Str::uuid();
        $registro->guardar(['id' => $id, 'fecha' => now()->toIso8601String(), 'estado' => 'en_curso']);
        $this->assertArrayNotHasKey('fin', $registro->obtener($id));

        $registro->guardar(['id' => $id, 'fecha' => now()->toIso8601String(), 'estado' => 'completada']);
        $this->assertSame(now()->toIso8601String(), $registro->obtener($id)['fin']);
    }

    /** TF-LH1-18 — Un resultado antiguo sin fin cuenta 90 días desde su `fecha`; sin fecha legible se conserva. [negativo] */
    #[Test]
    public function un_resultado_sin_fin_cuenta_desde_su_fecha(): void
    {
        $viejo = $this->resultado('completada', null, fecha: now()->subDays(91)->toIso8601String());
        $viejoFallido = $this->resultado('fallida', null, fecha: now()->subDays(91)->toIso8601String());
        $conservados = [
            $this->resultado('completada', null, fecha: now()->subDays(89)->toIso8601String()),
            $this->resultado('completada', null, fecha: 'no es una fecha'),
            $this->resultado('completada', null, fecha: null),
            $this->resultado('recuperada', null, fecha: now()->subDays(2000)->toIso8601String()),
        ];

        $this->artisan('vida:mundos:purgar-control', ['--aplicar' => true])->assertSuccessful();

        $this->assertFileDoesNotExist($viejo);
        $this->assertFileDoesNotExist($viejoFallido);
        foreach ($conservados as $ruta) {
            $this->assertFileExists($ruta);
        }
    }

    /** TF-LH1-19 — La purga se programa cada semana con `--aplicar` fuera de producción; en producción, no. [negativo] */
    #[Test]
    public function la_purga_se_programa_solo_fuera_de_produccion(): void
    {
        $purgas = fn () => collect($this->planificador()->events())->filter(fn ($evento) => str_contains((string) $evento->command, 'purgar-control'))->values();

        $fuera = $purgas();
        $this->assertCount(1, $fuera);
        $this->assertStringContainsString('--aplicar', (string) $fuera[0]->command);
        $this->assertSame('0 4 * * 2', $fuera[0]->expression);
        $this->assertTrue($fuera[0]->withoutOverlapping);

        $this->app['env'] = 'production';
        $this->assertCount(0, $purgas());
    }

    /** TF-LH1-26 — Lo purgable es siempre un estado final; `recuperada` y `rechazada` son finales y no se purgan. [negativo] */
    #[Test]
    public function los_estados_purgables_son_finales_y_excluyen_la_recuperacion(): void
    {
        $this->assertSame([], array_diff(RetencionControlMundos::ESTADOS_PURGABLES, RegistroOperaciones::ESTADOS_FINALES));
        foreach (['recuperada', 'rechazada'] as $estado) {
            $this->assertContains($estado, RegistroOperaciones::ESTADOS_FINALES);
            $this->assertNotContains($estado, RetencionControlMundos::ESTADOS_PURGABLES);
        }
    }

    /** TF-LH1-27 — La descripción dice los plazos vigentes y en producción responde la guarda del servicio, sin borrar. [negativo] */
    #[Test]
    public function la_descripcion_y_la_guarda_de_produccion_salen_del_servicio(): void
    {
        $this->assertSame(
            'Retira las solicitudes ('.RetencionControlMundos::DIAS_SOLICITUDES.' días) y resultados ('.RetencionControlMundos::DIAS_RESULTADOS.' días) de mundos ya terminados.',
            Artisan::all()['vida:mundos:purgar-control']->getDescription(),
        );

        $vieja = $this->solicitud('completada', 31);
        $this->app['env'] = 'production';
        $this->artisan('vida:mundos:purgar-control', ['--aplicar' => true])
            ->expectsOutputToContain('no se ejecuta en producción')
            ->assertFailed();
        $this->assertFileExists($vieja);
    }

    /** Planificador con las tareas de `routes/console.php` leídas de nuevo, en el entorno actual. */
    private function planificador(): Schedule
    {
        $this->app->instance(Schedule::class, new Schedule);
        ScheduleFacade::clearResolvedInstances();
        require base_path('routes/console.php');

        return $this->app->make(Schedule::class);
    }

    /** Solicitud con su estado y, si se indica, terminada hace esos días. */
    private function solicitud(string $estado, int|string|null $diasDesdeFin, ?string $id = null): string
    {
        return $this->registro('solicitudes', $estado, $diasDesdeFin, $id);
    }

    private function resultado(string $estado, int|string|null $diasDesdeFin, ?string $id = null, ?string $fecha = '2020-01-01T00:00:00+00:00'): string
    {
        return $this->registro('resultados', $estado, $diasDesdeFin, $id, $fecha);
    }

    private function registro(string $carpeta, string $estado, int|string|null $diasDesdeFin, ?string $id, ?string $fecha = '2020-01-01T00:00:00+00:00'): string
    {
        $id ??= (string) Str::uuid();
        $datos = ['id' => $id, 'fecha' => $fecha, 'accion' => 'cargar', 'estado' => $estado];
        if ($diasDesdeFin !== null) {
            $datos['fin'] = is_int($diasDesdeFin) ? now()->subDays($diasDesdeFin)->toIso8601String() : $diasDesdeFin;
        }
        $ruta = $this->control."/{$carpeta}/{$id}.json";
        File::put($ruta, json_encode($datos, JSON_THROW_ON_ERROR));

        return $ruta;
    }
}
