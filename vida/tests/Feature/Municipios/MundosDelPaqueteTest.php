<?php

namespace Tests\Feature\Municipios;

use App\Filament\Pages\DemoWorldsPage;
use App\Models\Ciudadano;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Services\Instantaneas\FalloTecnicoInstantaneaException;
use App\Services\Instantaneas\GestorInstantaneas;
use App\Services\Instantaneas\InstantaneaException;
use App\Services\Mundos\CargaMundo;
use App\Services\Mundos\DestinoMundos;
use App\Services\Mundos\ExclusionOperaciones;
use App\Services\Mundos\SolicitudesMundos;
use App\Services\Municipios\Carga\CodigosPaquete;
use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoWorldLoader;
use Database\Seeders\Demo\PaqueteDelMundo;
use Filament\Notifications\Notification;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use Monolog\Handler\TestHandler;
use Monolog\Logger as LoggerMonolog;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Yaml\Yaml;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Los mundos de demo declaran su paquete municipal y lo exigen (separación del municipio de
 * Madrid, tarea 2.7); el distrito de sus centros va por código.
 */
class MundosDelPaqueteTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    /**
     * TF-MUN-14 — Sin el paquete `madrid`, `demo:load` se niega nombrando el paquete
     * y el comando que lo carga. El reset antiguo está deshabilitado (TF-MDO-07).
     */
    #[Test]
    public function tf_mun_14_sin_paquete_los_mundos_se_niegan(): void
    {
        // Dado una instalación sin el paquete, con un centro que un reset truncaría
        $uo = UnidadOrganizativa::create(['nombre' => 'Centro de antes', 'tipo' => 'centro', 'activa' => true]);
        $centro = Centro::create(['nombre' => 'Centro de antes', 'tipo_gestion' => 'municipal_directo', 'tipo_centro_id' => $this->tipoCentroId(), 'unidad_organizativa_id' => $uo->id, 'activo' => true, 'fecha_alta' => today()]);
        $antes = [UnidadOrganizativa::count(), Centro::count(), User::count()];

        // Cuando se carga un mundo aditivo o se resetea uno de reset, entonces se niegan sin modificar datos
        $this->artisan('demo:load', ['--world' => 'demo_ciam', '--no-interaction' => true])
            ->expectsOutputToContain('vida:municipio:cargar madrid')
            ->assertExitCode(1);
        $this->artisan('demo:reset', ['--world' => 'demo_formacion', '--no-interaction' => true])
            ->expectsOutputToContain('reset antiguo permanece deshabilitado')
            ->assertExitCode(1);

        // Y no han creado ni borrado nada
        $this->assertSame($antes, [UnidadOrganizativa::count(), Centro::count(), User::count()]);
        $this->assertTrue($centro->fresh()?->exists);
    }

    /** TF-MUN-14 — Con el paquete cargado, pero sin un módulo que el mundo requiere, también se niega. */
    #[Test]
    public function tf_mun_14_sin_un_modulo_requerido_se_niega(): void
    {
        $this->cargarTiposCentroMadrid();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('los módulos centros, que no están cargados');
        PaqueteDelMundo::exigir((new DemoWorldLoader)->load('prueba_atencion'));
    }

    /** TF-MDO-07 — El reset de un mundo histórico tampoco altera un paquete compatible. */
    #[Test]
    public function tf_mdo_07_reset_no_modifica_el_paquete_ni_los_datos_ajenos(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarMunicipioMadrid();
        foreach (['users', 'profesionales', 'ciudadanos', 'demo_world_registros'] as $tabla) {
            $this->assertSame(0, DB::table($tabla)->count(), "El paquete municipal no crea datos simulados en {$tabla}.");
        }
        $ciudadano = Ciudadano::factory()->create();
        $tablas = ['centros', 'unidades_organizativas', 'municipio_paquete_codigos', 'ciudadanos', 'demo_world_registros'];
        $antes = array_map(fn (string $tabla) => DB::table($tabla)->orderBy('id')->get()->toArray(), $tablas);
        $this->assertGreaterThan(0, DB::table('centros')->count());
        $this->assertGreaterThan(0, DB::table('municipio_paquete_codigos')->count());
        $sentencias = [];
        DB::listen(function ($consulta) use (&$sentencias) {
            $sentencias[] = $consulta->sql;
        });

        $this->artisan('demo:reset', ['--world' => 'prueba_atencion', '--no-interaction' => true])
            ->expectsOutputToContain('reset antiguo permanece deshabilitado')
            ->assertExitCode(1);

        $this->assertEmpty(array_filter($sentencias, fn (string $sql) => stripos($sql, 'truncate') !== false));
        $this->assertEquals($antes, array_map(fn (string $tabla) => DB::table($tabla)->orderBy('id')->get()->toArray(), $tablas));
        $this->assertDatabaseHas('ciudadanos', ['id' => $ciudadano->id]);
    }

    /** TF-MUN-15 y TF-MDO-03 — Dos mundos modernos se cargan sobre centros del paquete sin modificarlos. */
    #[Test]
    public function tf_mdo_03_un_mundo_usa_el_codigo_del_centro_municipal(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarMunicipioMadrid();
        $centroId = app(CodigosPaquete::class)->id('madrid', 'centro', 'MAD-C-11957');
        $centro = Centro::findOrFail($centroId);
        $centro->update(['nombre' => 'Centro renombrado para la prueba']);
        $antes = DB::table('centros')->orderBy('id')->get()->toArray();

        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'prueba_atencion']), Artisan::output());
        $this->assertEquals($antes, DB::table('centros')->orderBy('id')->get()->toArray());
        $this->assertSame(2, DB::table('ciudadanos')->count());
        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'prueba_atencion']), Artisan::output());
        $this->assertSame(2, DB::table('ciudadanos')->count());
        $ids = DB::table('ciudadanos')->orderBy('id')->pluck('id');
        $fechaOriginal = DB::table('demo_mundos')->where('identidad', 'prueba_atencion')->value('fecha_referencia');
        $persona = Ciudadano::withoutGlobalScopes()->findOrFail($ids[0]);
        $persona->update(['nombre' => 'Nombre modificado durante el ejercicio']);
        DB::table('ciudadanos')->where('id', $ids[1])->update(['deleted_at' => now()]);

        $carpeta = $this->carpetaTemporalDeTest('completar_mundo');
        File::ensureDirectoryExists($carpeta);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($carpeta));
        $definicion = Yaml::parseFile(database_path('seeders/worlds/prueba_atencion.yaml'));
        $definicion['escenarios'][0]['ciudadanos'][0]['cantidad'] = 3;
        File::put($carpeta.'/prueba_atencion.yaml', Yaml::dump($definicion, 8));
        $this->app->instance(DemoWorldLoader::class, new DemoWorldLoader($carpeta));
        $this->travel(2)->days();
        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'prueba_atencion']), Artisan::output());
        $this->assertSame(3, DB::table('ciudadanos')->count());
        $this->assertSame('Nombre modificado durante el ejercicio', $persona->fresh()->nombre);
        $this->assertNotNull(DB::table('ciudadanos')->where('id', $ids[1])->value('deleted_at'));
        $this->assertSame($fechaOriginal, DB::table('demo_mundos')->where('identidad', 'prueba_atencion')->value('fecha_referencia'));
        $this->travelBack();
        $this->app->forgetInstance(DemoWorldLoader::class);
        $registros = DB::table('demo_world_registros')->count();
        $this->artisan('demo:load', ['--world' => 'demo_ciam'])
            ->expectsOutputToContain('Habilita las encuestas de satisfacción')->assertFailed();
        $this->assertSame($registros, DB::table('demo_world_registros')->count());
        $this->assertEquals($antes, DB::table('centros')->orderBy('id')->get()->toArray());
    }

    /** TF-MDO-07 — Otra conexión no puede cargar mientras se mantiene el bloqueo de la base. */
    #[Test]
    public function tf_mdo_07_carga_excluida_por_otra_conexion(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarTiposCentroMadrid();
        app(ExclusionOperaciones::class)->ejecutar([], function (): void {
            $this->artisan('vida:municipio:cargar', ['slug' => 'madrid', '--dry-run' => true])
                ->expectsOutputToContain('otra operación incompatible')
                ->assertExitCode(1);
        });
        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid', '--solo' => 'tipos_centro', '--dry-run' => true])->assertSuccessful();
    }

    #[Test]
    public function tf_mdo_04_fallo_y_simulacion_compensan_custodia(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarMunicipioMadrid();
        Storage::fake('documentos');
        $anterior = (string) Str::uuid();
        $nuevo = (string) Str::uuid();
        $almacen = app(AlmacenDocumentos::class);
        $almacen->guardar($anterior, 'objeto previo cifrado');

        foreach ([false, true] as $simular) {
            try {
                app(CargaMundo::class)->cargar('prueba_atencion', $simular, function (string $mensaje) use ($nuevo, $simular): void {
                    if (str_starts_with($mensaje, 'Invariantes verificadas')) {
                        app(AlmacenDocumentos::class)->guardar($nuevo, 'objeto de la carga');
                        if (! $simular) {
                            throw new \RuntimeException('Fallo de prueba tras la escritura.');
                        }
                    }
                });
                $this->assertTrue($simular);
            } catch (\RuntimeException $e) {
                $this->assertFalse($simular);
                $this->assertSame('Fallo de prueba tras la escritura.', $e->getMessage());
            }
            $this->assertTrue($almacen->existe($anterior));
            $this->assertFalse($almacen->existe($nuevo));
            $this->assertSame(0, DB::table('demo_world_registros')->count());
            $this->assertFileDoesNotExist(app(CredencialesDemo::class)->ruta());
        }
    }

    #[Test]
    public function tf_mdo_08_las_solicitudes_sobreviven_a_la_peticion_y_revalidan_acceso(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarMunicipioMadrid();
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $servicio = app(SolicitudesMundos::class);
        $this->actingAs($admin);
        Livewire::test(DemoWorldsPage::class)->callAction('simular_prueba_atencion')->assertNotified('Solicitud registrada');
        $simulacion = $servicio->listar()[0]['id'];
        $this->assertSame(0, DB::table('ciudadanos')->count());
        try {
            $servicio->solicitar($admin, 'cargar', 'prueba_atencion');
            $this->fail('Se aceptaron dos operaciones incompatibles.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('pendiente', $e->getMessage());
        }

        $this->artisan('vida:mundos:procesar')->assertSuccessful();
        $resultado = collect(app(SolicitudesMundos::class)->listar())->firstWhere('id', $simulacion);
        $this->assertSame('completada', $resultado['estado']);
        $this->assertGreaterThan(0, array_sum($resultado['resultado']['creados']));
        $this->assertSame(0, DB::table('ciudadanos')->count());

        $solicitud = $servicio->solicitar($admin, 'cargar', 'prueba_atencion');
        $admin->syncRoles([]);
        $this->artisan('vida:mundos:procesar')->assertSuccessful();
        $resultado = collect($servicio->listar())->firstWhere('id', $solicitud);
        $this->assertSame('fallida', $resultado['estado']);
        $this->assertStringContainsString('autorización', $resultado['resultado']['mensaje']);
        $this->assertSame(0, DB::table('ciudadanos')->count());

        $admin->assignRole('adm_sistema');
        $solicitud = $servicio->solicitar($admin, 'cargar', 'prueba_atencion');
        $this->artisan('vida:mundos:procesar')->assertSuccessful();
        $resultado = collect(app(SolicitudesMundos::class)->listar())->firstWhere('id', $solicitud);
        $this->assertSame('completada', $resultado['estado']);
        $this->assertSame(2, DB::table('ciudadanos')->count());
        $this->assertArrayNotHasKey('credenciales', $resultado['resultado']);
    }

    /** TF-MDO-10 — Un fallo inesperado queda registrado sin copiar su causa al JSON visible. */
    #[Test]
    public function tf_mdo_10_registra_fallos_inesperados_del_procesamiento_sin_exponerlos_en_el_resultado(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarMunicipioMadrid();
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $id = app(SolicitudesMundos::class)->solicitar($admin, 'cargar', 'prueba_atencion');
        Schema::drop('demo_world_registros');
        $registroLog = new TestHandler;
        Log::swap(new LoggerMonolog('prueba', [$registroLog]));

        $this->artisan('vida:mundos:procesar')->assertSuccessful();

        $registro = collect(app(SolicitudesMundos::class)->listar())->firstWhere('id', $id);
        $this->assertSame('fallida', $registro['estado']);
        $this->assertStringContainsString('No se completó la operación', $registro['resultado']['mensaje']);
        $this->assertStringNotContainsString('demo_world_registros', $registro['resultado']['mensaje']);
        $this->assertCount(1, $registroLog->getRecords());
        $this->assertSame($id, $registroLog->getRecords()[0]['context']['solicitud_id']);
        $this->assertSame('cargar', $registroLog->getRecords()[0]['context']['accion']);
        $this->assertInstanceOf(\Throwable::class, $registroLog->getRecords()[0]['context']['exception']);
    }

    /** TF-MDO-18 — Los fallos operativos con mensajes antes excluidos se registran y no llegan al JSON. [negativo] */
    #[Test]
    public function tf_mdo_18_registra_fallos_operativos_aunque_sus_mensajes_coincidan_con_rechazos_antiguos(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $servicio = app(SolicitudesMundos::class);
        $estadoFallo = new class
        {
            private bool $activo = false;

            public string $mensaje = '';

            public function activar(string $mensaje): void
            {
                $this->mensaje = $mensaje;
                $this->activo = true;
            }

            public function consumir(): bool
            {
                $activo = $this->activo;
                $this->activo = false;

                return $activo;
            }
        };
        DB::listen(function () use ($estadoFallo): void {
            if ($estadoFallo->consumir()) {
                throw new \RuntimeException($estadoFallo->mensaje.' /var/www/vida/dato-interno');
            }
        });
        $registroLog = new TestHandler;
        Log::swap(new LoggerMonolog('prueba', [$registroLog]));

        foreach ([
            'No se pudo verificar la compensación de la carga.',
            'Se ha perdido la exclusión del destino real.',
            'No se pudo guardar el estado de la operación.',
        ] as $indice => $mensaje) {
            $id = $servicio->solicitar($admin, 'cargar', 'prueba_atencion');
            $estadoFallo->activar($mensaje);

            $this->assertTrue($servicio->procesar());

            $registro = collect($servicio->listar())->firstWhere('id', $id);
            $this->assertSame('fallida', $registro['estado']);
            $this->assertSame('No se completó la operación. Comprueba los requisitos del destino y el estado de recuperación.', $registro['resultado']['mensaje']);
            $this->assertStringNotContainsString('/var/www/vida/dato-interno', $registro['resultado']['mensaje']);
            $registrosLog = $registroLog->getRecords();
            $this->assertCount($indice + 1, $registrosLog);
            $this->assertSame($id, $registrosLog[array_key_last($registrosLog)]['context']['solicitud_id']);
            $this->assertCount(count($registrosLog), array_filter($registrosLog, fn (LogRecord $registro): bool => $registro->level->value === LoggerMonolog::ERROR));
        }
    }

    /** TF-MDO-19 — Se registra el fallo técnico encadenado, pero no un rechazo de instantánea. [negativo] */
    #[Test]
    public function tf_mdo_19_distingue_fallo_tecnico_de_rechazo_previsible_de_instantanea(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->prepararDestinoMundos('mundos-fallo-instantanea');
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $destino = app(DestinoMundos::class);
        $fallos = [
            new InstantaneaException(
                'La recuperación no pudo verificarse. El entorno queda bloqueado; punto recuperacion-prueba.',
                0,
                new FalloTecnicoInstantaneaException('pg_dump ha fallado: /srv/vida/privado/base.dump'),
            ),
            new InstantaneaException('No existe la instantánea «punto-ausente» en /srv/vida/instantaneas.'),
        ];
        $gestor = new class($destino->huella(), $fallos) extends GestorInstantaneas
        {
            /** @param list<InstantaneaException> $fallos */
            public function __construct(private readonly string $huella, private array $fallos) {}

            public function carpeta(string $nombre): string
            {
                return '/srv/vida/instantaneas/'.$nombre;
            }

            public function manifiesto(string $nombre): array
            {
                return ['huella_destino' => $this->huella, 'tipo' => 'trabajo'];
            }

            public function restaurar(string $nombre, string $confirmacion, ?string $mundo = null, ?callable $informar = null, ?string $idOperacion = null): void
            {
                $fallo = array_shift($this->fallos);
                if (! $fallo instanceof InstantaneaException) {
                    throw new \RuntimeException('Falta el fallo preparado para la prueba.');
                }

                throw $fallo;
            }

            public function resultado(string $id): ?array
            {
                return null;
            }
        };
        $this->app->instance(GestorInstantaneas::class, $gestor);
        $servicio = app(SolicitudesMundos::class);
        $registroLog = new TestHandler;
        Log::swap(new LoggerMonolog('prueba', [$registroLog]));

        $idTecnico = $servicio->solicitar($admin, 'restaurar', punto: 'punto-prueba', confirmacion: 'punto-prueba');
        $this->assertTrue($servicio->procesar());
        $idRechazo = $servicio->solicitar($admin, 'restaurar', punto: 'punto-prueba', confirmacion: 'punto-prueba');
        $this->assertTrue($servicio->procesar());

        $registros = $servicio->listar();
        $tecnico = collect($registros)->firstWhere('id', $idTecnico);
        $rechazo = collect($registros)->firstWhere('id', $idRechazo);
        $mensajeGenerico = 'No se pudo completar la operación de instantáneas. Comprueba el destino y el punto elegido.';
        $this->assertSame('fallida', $tecnico['estado']);
        $this->assertSame($mensajeGenerico, $tecnico['resultado']['mensaje']);
        $this->assertStringNotContainsString('/srv/vida', $tecnico['resultado']['mensaje']);
        $this->assertSame('fallida', $rechazo['estado']);
        $this->assertSame($mensajeGenerico, $rechazo['resultado']['mensaje']);
        $this->assertStringNotContainsString('/srv/vida', $rechazo['resultado']['mensaje']);
        $this->assertCount(1, $registroLog->getRecords());
        $this->assertSame($idTecnico, $registroLog->getRecords()[0]['context']['solicitud_id']);
        $this->assertSame('restaurar', $registroLog->getRecords()[0]['context']['accion']);
        $this->assertInstanceOf(FalloTecnicoInstantaneaException::class, $registroLog->getRecords()[0]['context']['exception']->getPrevious());
    }

    /** TF-MDO-20 — La acción real deja su solicitud visible y marca ocupada la respuesta del mismo componente. [negativo] */
    #[Test]
    public function tf_mdo_20_la_accion_filament_refresca_el_estado_de_operaciones_en_la_misma_respuesta(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->prepararDestinoMundos('mundos-accion-cache');
        $efectiva = DB::selectOne('SELECT current_database() AS base');
        $this->assertMatchesRegularExpression('/^vida_testing(?:_test_[0-9]+)?$/', $efectiva->base);
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $this->actingAs($admin);

        $pagina = Livewire::test(DemoWorldsPage::class)
            ->callAction('validar_prueba_atencion')
            ->assertNotified('Solicitud registrada');
        $instancia = $pagina->instance();
        $this->assertInstanceOf(DemoWorldsPage::class, $instancia);
        $estado = $instancia->getViewData();

        $this->assertTrue($estado['ocupada']);
        $this->assertSame('pendiente', $estado['solicitudes'][0]['estado']);
        $this->assertSame('validar', $estado['solicitudes'][0]['accion']);
        $pagina->assertSee('Operación pendiente o en curso');
    }

    /** TF-MDO-11 — Los rechazos previstos se muestran y un fallo inesperado se registra y oculta. [negativo] */
    #[Test]
    public function tf_mdo_11_la_pagina_muestra_rechazos_seguros_y_registra_fallos_inesperados(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $raiz = $this->carpetaTemporalDeTest('mundos-pagina');
        File::deleteDirectory($raiz);
        $almacenamiento = $raiz.'/storage/app';
        File::ensureDirectoryExists($almacenamiento.'/documentos');
        config([
            'vida.instantaneas.ruta' => $raiz.'/instantaneas',
            'vida.instantaneas.carpetas' => ['storage' => $almacenamiento],
            'vida.instantaneas.mantenimiento' => false,
            'vida.instantaneas.tras_restaurar' => [],
            'vida.mundos.control' => $raiz.'/control',
            'vida.mundos.destructivos' => true,
            'filesystems.disks.documentos.root' => $almacenamiento.'/documentos',
        ]);
        config(['vida.mundos.destino' => app(DestinoMundos::class)->huella()]);
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $this->actingAs($admin);

        $registroLog = new TestHandler;
        Log::swap(new LoggerMonolog('prueba', [$registroLog]));
        $pagina = Livewire::test(DemoWorldsPage::class);
        $solicitar = new ReflectionMethod(DemoWorldsPage::class, 'solicitar');
        $solicitar->invoke($pagina->instance(), 'crear', null, 'punto-prueba', '', true, false);
        $pagina->assertNotified(Notification::make()
            ->title('No se pudo registrar la solicitud')
            ->body('Certifica expresamente que el punto limpio está preparado.')
            ->danger());
        $this->assertSame([], app(SolicitudesMundos::class)->listar());
        $this->assertSame([], $registroLog->getRecords());

        app()->bind(SolicitudesMundos::class, fn () => throw new \LogicException('Fallo interno en /ruta/privada'));
        $solicitar->invoke($pagina->instance(), 'crear', null, 'punto-prueba', '', false, false);
        $pagina->assertNotified(Notification::make()
            ->title('No se pudo registrar la solicitud')
            ->body('Comprueba la selección, la confirmación y si hay otra operación en curso.')
            ->danger());
        $this->assertCount(1, $registroLog->getRecords());
    }

    /** TF-MDO-12 — La barrera bloquea las rutas ordinarias, pero deja pasar el health check exacto. */
    #[Test]
    public function tf_mdo_12_el_middleware_bloquea_peticion_ordinaria_y_deja_pasarel_health_check(): void
    {
        $this->prepararDestinoMundos('mundos-middleware');
        $efectiva = DB::selectOne('SELECT current_database() AS base');
        $this->assertMatchesRegularExpression('/^vida_testing(?:_test_[0-9]+)?$/', $efectiva->base);
        $recursos = app(DestinoMundos::class)->recursos();

        (new ExclusionOperaciones)->ejecutar($recursos, function (): void {
            $this->get('/')->assertStatus(503);
            $this->get('/up')->assertOk();
        }, global: true);

        $this->assertNotSame(503, $this->get('/')->getStatusCode());
    }

    /** TF-MDO-13 — La lista se limita a 50, pero una solicitud pendiente antigua sigue ocupando la página. */
    #[Test]
    public function tf_mdo_13_la_pagina_limita_la_lista_sin_ignorar_una_solicitud_pendiente_antigua(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $control = $this->carpetaTemporalDeTest('mundos-retencion').'/control';
        File::deleteDirectory(dirname($control));
        File::ensureDirectoryExists($control.'/solicitudes');
        config(['vida.mundos.control' => $control]);

        $pendiente = (string) Str::uuid();
        File::put($control.'/solicitudes/'.$pendiente.'.json', json_encode([
            'id' => $pendiente, 'fecha' => '2020-01-01T00:00:00+00:00', 'accion' => 'cargar',
            'mundo' => 'pendiente-antigua', 'estado' => 'pendiente', 'resultado' => [],
        ], JSON_THROW_ON_ERROR));
        for ($i = 1; $i <= 51; $i++) {
            $id = (string) Str::uuid();
            File::put($control.'/solicitudes/'.$id.'.json', json_encode([
                'id' => $id, 'fecha' => now()->subSeconds(51 - $i)->toIso8601String(), 'accion' => 'validar',
                'mundo' => 'mundo-reciente-'.$i, 'estado' => 'completada', 'resultado' => [],
            ], JSON_THROW_ON_ERROR));
        }
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $this->actingAs($admin);

        $pagina = Livewire::test(DemoWorldsPage::class);
        $instancia = $pagina->instance();
        $this->assertInstanceOf(DemoWorldsPage::class, $instancia);
        $estado = $instancia->getViewData();
        $this->assertCount(50, $estado['solicitudes']);
        $this->assertSame('mundo-reciente-51', $estado['solicitudes'][0]['mundo']);
        $this->assertSame('mundo-reciente-2', $estado['solicitudes'][49]['mundo']);
        $this->assertTrue($estado['ocupada']);
        $pagina->assertSee('mundo-reciente-51')->assertSee('Operación pendiente o en curso');
    }

    /** TF-MDO-14 — Comandos y tareas ordinarios no escriben durante una exclusión global. */
    #[Test]
    public function tf_mdo_14_comandos_y_tareas_ordinarios_respetan_la_exclusion_global(): void
    {
        $this->prepararDestinoMundos('mundos-barrera');
        $recursos = app(DestinoMundos::class)->recursos();
        $escrituras = 0;
        $tarea = Schedule::call(function () use (&$escrituras): void {
            $escrituras++;
        })->everyMinute()->name('prueba:escritora-mundos');

        (new ExclusionOperaciones)->ejecutar($recursos, function () use (&$escrituras, $tarea): void {
            $falloComando = null;
            try {
                Event::dispatch(new CommandStarting('prueba:escritora-mundos', new ArrayInput([]), new NullOutput));
            } catch (\RuntimeException $e) {
                $falloComando = $e;
            }
            $this->assertNotNull($falloComando, 'El comando ordinario no fue bloqueado.');
            $this->assertSame(0, $escrituras);

            $falloTarea = null;
            try {
                Event::dispatch(new ScheduledTaskStarting($tarea));
            } catch (\RuntimeException $e) {
                $falloTarea = $e;
            }
            $this->assertNotNull($falloTarea, 'La tarea ordinaria no fue bloqueada.');
            $this->assertSame(0, $escrituras);

            Event::dispatch(new CommandStarting('vida:mundos:procesar', new ArrayInput([]), new NullOutput));
            $tareaMundos = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
                ->first(fn ($evento): bool => $evento->description === 'mundos:procesar');
            $this->assertNotNull($tareaMundos);
            Event::dispatch(new ScheduledTaskStarting($tareaMundos));
            $this->assertSame(0, $escrituras);
        }, global: true);
    }

    /** TF-MDO-15 — Solo el proceso local terminado se marca interrumpido; un ejecutor remoto sigue activo. */
    #[Test]
    public function tf_mdo_15_interrumpe_solo_la_solicitud_del_ejecutor_local_terminado(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $control = $this->carpetaTemporalDeTest('mundos-interrumpidos').'/control';
        File::deleteDirectory(dirname($control));
        config(['vida.mundos.control' => $control]);
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $servicio = app(SolicitudesMundos::class);
        $local = $servicio->solicitar($admin, 'cargar', 'prueba_atencion');
        $rutaLocal = $control.'/solicitudes/'.$local.'.json';
        $registroLocal = json_decode(File::get($rutaLocal), true, flags: JSON_THROW_ON_ERROR);
        $registroLocal['estado'] = 'en_curso';
        $registroLocal['ejecutor'] = hash('sha256', (string) gethostname());
        $registroLocal['pid'] = 99999999;
        File::put($rutaLocal, json_encode($registroLocal, JSON_THROW_ON_ERROR));

        $remota = (string) Str::uuid();
        File::put($control.'/solicitudes/'.$remota.'.json', json_encode([
            'id' => $remota, 'fecha' => now()->subSecond()->toIso8601String(), 'solicitante' => $admin->id,
            'identidad_solicitante' => hash('sha256', $admin->email), 'destino' => 'no-se-ejecuta',
            'accion' => 'cargar', 'mundo' => 'prueba_atencion', 'estado' => 'en_curso',
            'ejecutor' => hash('sha256', 'otra-maquina'), 'pid' => 99999999, 'resultado' => [],
        ], JSON_THROW_ON_ERROR));
        $pendiente = (string) Str::uuid();
        File::put($control.'/solicitudes/'.$pendiente.'.json', json_encode([
            'id' => $pendiente, 'fecha' => now()->toIso8601String(), 'solicitante' => $admin->id,
            'identidad_solicitante' => hash('sha256', $admin->email), 'destino' => 'no-se-ejecuta',
            'accion' => 'validar', 'mundo' => 'prueba_atencion', 'estado' => 'pendiente', 'resultado' => [],
        ], JSON_THROW_ON_ERROR));

        $this->assertFalse($servicio->procesar());
        $resultadoLocal = collect($servicio->listar())->firstWhere('id', $local);
        $this->assertSame('interrumpida', $resultadoLocal['estado']);
        $this->assertNotEmpty($resultadoLocal['fin']);
        $this->assertStringContainsString('El ejecutor terminó', $resultadoLocal['resultado']['mensaje']);
        $this->assertSame('en_curso', collect($servicio->listar())->firstWhere('id', $remota)['estado']);
        $this->assertSame('pendiente', collect($servicio->listar())->firstWhere('id', $pendiente)['estado']);

        $this->assertFalse($servicio->procesar());
        $this->assertSame('en_curso', collect($servicio->listar())->firstWhere('id', $remota)['estado']);
        $this->assertSame('pendiente', collect($servicio->listar())->firstWhere('id', $pendiente)['estado']);
    }

    /** TF-MDO-16 — La policy solo autoriza a administración activa fuera de producción. [negativo] */
    #[Test]
    public function tf_mdo_16_gestionar_mundos_exige_administracion_activa_y_entorno_no_productivo(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $consulta = User::factory()->create();
        $consulta->assignRole('consulta_basica');
        $desactivado = User::factory()->create(['desactivado_en' => now()]);
        $desactivado->assignRole('adm_sistema');

        $this->assertTrue(Gate::forUser($admin)->allows('gestionarMundos'));
        $this->assertFalse(Gate::forUser($consulta)->allows('gestionarMundos'));
        $this->assertFalse(Gate::forUser($desactivado)->allows('gestionarMundos'));

        $this->app->detectEnvironment(fn (): string => 'production');
        $this->assertFalse(Gate::forUser($admin)->allows('gestionarMundos'));
    }

    /** TF-MDO-17 — Las acciones visibles rechazan datos destructivos incompatibles antes de crear solicitudes. [negativo] */
    #[Test]
    public function tf_mdo_17_las_acciones_destructivas_visibles_rechazan_puntos_no_aptos(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $raiz = $this->prepararDestinoMundos('mundos-acciones');
        $nombre = 'punto-trabajo';
        File::ensureDirectoryExists($raiz.'/instantaneas/'.$nombre);
        File::put($raiz.'/instantaneas/'.$nombre.'/manifiesto.json', json_encode([
            'formato' => 1, 'nombre' => $nombre, 'tipo' => 'trabajo', 'certificada' => false,
            'fecha' => now()->toIso8601String(), 'huella_destino' => app(DestinoMundos::class)->huella(),
        ], JSON_THROW_ON_ERROR));
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $this->actingAs($admin);
        $registroLog = new TestHandler;
        Log::swap(new LoggerMonolog('prueba', [$registroLog]));

        $pagina = Livewire::test(DemoWorldsPage::class)
            ->assertActionExists('crear_punto')
            ->assertActionExists('restaurar_punto')
            ->assertActionExists('reemplazar_mundo');
        $solicitar = new ReflectionMethod(DemoWorldsPage::class, 'solicitar');

        $solicitar->invoke($pagina->instance(), 'crear', null, 'punto-limpio', '', true, false);
        $pagina->assertNotified('No se pudo registrar la solicitud');
        $solicitar->invoke($pagina->instance(), 'restaurar', null, 'punto-trabajo', 'confirmacion-incorrecta');
        $pagina->assertNotified('No se pudo registrar la solicitud');
        $solicitar->invoke($pagina->instance(), 'reemplazar', 'prueba_atencion', 'punto-trabajo', 'punto-trabajo');
        $pagina->assertNotified('No se pudo registrar la solicitud');
        $this->assertSame([], app(SolicitudesMundos::class)->listar());
        $this->assertSame([], $registroLog->getRecords());
    }

    /** TF-MDO-21 — El saneo compartido conserva mensajes sin ruta y sustituye los dos formatos de ruta. [negativo] */
    #[Test]
    public function tf_mdo_21_sanea_rutas_con_el_texto_de_sustitucion_de_cada_interfaz(): void
    {
        $servicio = app(SolicitudesMundos::class);
        $sustitutos = [
            'No se pudo completar la operación. Comprueba los requisitos del destino y el estado de recuperación.',
            'Comprueba la selección, la confirmación y si hay otra operación en curso.',
        ];
        $mensajesConRuta = [
            'No se pudo guardar /var/www/vida/storage/registro.json.',
            'No se pudo guardar C:\\vida\\storage\\registro.json.',
        ];

        foreach ($sustitutos as $sustituto) {
            $this->assertSame('El punto elegido no es compatible.', $servicio->mensajeSeguro('El punto elegido no es compatible.', $sustituto));
            foreach ($mensajesConRuta as $mensaje) {
                $this->assertSame($sustituto, $servicio->mensajeSeguro($mensaje, $sustituto));
            }
        }
    }

    /** @return string Raíz temporal aislada para el destino habilitado en las pruebas. */
    private function prepararDestinoMundos(string $nombre): string
    {
        $raiz = $this->carpetaTemporalDeTest($nombre);
        File::deleteDirectory($raiz);
        $almacenamiento = $raiz.'/storage/app';
        File::ensureDirectoryExists($almacenamiento.'/documentos');
        config([
            'vida.instantaneas.ruta' => $raiz.'/instantaneas',
            'vida.instantaneas.carpetas' => ['storage' => $almacenamiento],
            'vida.instantaneas.mantenimiento' => false,
            'vida.instantaneas.tras_restaurar' => [],
            'vida.mundos.control' => $raiz.'/control',
            'vida.mundos.destructivos' => true,
            'filesystems.disks.documentos.root' => $almacenamiento.'/documentos',
        ]);
        config(['vida.mundos.destino' => app(DestinoMundos::class)->huella()]);

        return $raiz;
    }
}
