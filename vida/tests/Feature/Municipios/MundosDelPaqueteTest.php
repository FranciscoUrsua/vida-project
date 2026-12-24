<?php

namespace Tests\Feature\Municipios;

use App\Filament\Pages\DemoWorldsPage;
use App\Models\Ciudadano;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Services\Mundos\CargaMundo;
use App\Services\Mundos\ExclusionOperaciones;
use App\Services\Mundos\SolicitudesMundos;
use App\Services\Municipios\Carga\CodigosPaquete;
use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoWorldLoader;
use Database\Seeders\Demo\PaqueteDelMundo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use PHPUnit\Framework\Attributes\Test;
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
}
