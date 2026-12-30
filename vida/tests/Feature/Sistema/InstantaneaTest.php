<?php

namespace Tests\Feature\Sistema;

use App\Models\User;
use App\Services\Instantaneas\GestorInstantaneas;
use App\Services\Mundos\DestinoMundos;
use App\Services\Mundos\ExclusionOperaciones;
use App\Services\Mundos\SolicitudesMundos;
use Database\Seeders\DatosInicialesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * TF-INST-01 a 06 — Puntos de restauración (`vida:instantanea:*`,
 * docs/instrucciones-cli/2026-12-datos-demo-ciam.md, paso 2.4).
 *
 * Volcado y restauración reales con pg_dump y pg_restore sobre la base de tests, sin la
 * transacción de RefreshDatabase (pg_dump no vería lo escrito dentro de ella). El dato que
 * cambia es una tabla propia del test, que se borra al terminar. Las carpetas de ficheros son
 * temporales del proceso; ni el mantenimiento ni los comandos de después se lanzan.
 */
class InstantaneaTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    /** @var array<int, string> */
    protected $connectionsToTransact = [];

    private const TABLA = 'instantanea_prueba';

    /** Tabla creada después de la instantánea, con clave foránea a TABLA (como una migración posterior). */
    private const POSTERIOR = 'instantanea_posterior';

    /** Migración que retira la tabla heredada `apuntes` (DS-2026-12-29-01). */
    private const RETIRADA_APUNTES = '2026_12_30_100001_retira_tabla_heredada_apuntes';

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();

        $efectiva = DB::selectOne('SELECT current_database() AS base, current_user AS usuario');
        $this->assertMatchesRegularExpression('/^vida_testing(?:_test_[0-9]+)?$/', $efectiva->base);
        $this->assertSame(DB::connection()->getConfig('username'), $efectiva->usuario);

        $raiz = $this->carpetaTemporalDeTest('instantaneas');
        File::deleteDirectory($raiz);
        $this->storage = $raiz.'/storage/app';
        File::ensureDirectoryExists($this->storage.'/documentos');
        File::put($this->storage.'/documentos/hoja.txt', 'original');

        config([
            'vida.instantaneas.ruta' => $raiz.'/guardadas',
            'vida.instantaneas.carpetas' => ['storage' => $this->storage],
            'vida.instantaneas.mantenimiento' => false,
            'vida.instantaneas.tras_restaurar' => [],
            'vida.mundos.control' => $raiz.'/control',
            'vida.mundos.destructivos' => true,
            'filesystems.disks.documentos.root' => $this->storage.'/documentos',
        ]);
        config(['vida.mundos.destino' => app(DestinoMundos::class)->huella()]);

        Schema::dropIfExists(self::POSTERIOR);
        Schema::dropIfExists(self::TABLA);
        Schema::create(self::TABLA, function ($tabla): void {
            $tabla->id();
            $tabla->string('valor');
        });
        DB::table(self::TABLA)->insert(['valor' => 'original']);

        $this->beforeApplicationDestroyed(function () use ($raiz): void {
            Schema::dropIfExists(self::POSTERIOR);
            Schema::dropIfExists(self::TABLA);
            File::deleteDirectory($raiz);
        });
    }

    private function cambiarDatos(): void
    {
        DB::table(self::TABLA)->update(['valor' => 'cambiado']);
        File::put($this->storage.'/documentos/hoja.txt', 'cambiado');
        File::put($this->storage.'/documentos/nueva.txt', 'después de la instantánea');
    }

    private function valor(): string
    {
        return (string) DB::table(self::TABLA)->value('valor');
    }

    #[Test]
    public function tf_inst_01_restaurar_devuelve_la_base_y_los_ficheros_al_momento_de_la_instantanea(): void
    {
        $codigo = Artisan::call('vida:instantanea:crear', ['nombre' => 'prueba']);
        $this->assertSame(0, $codigo, Artisan::output());

        $manifiesto = app(GestorInstantaneas::class)->manifiesto('prueba');
        $this->assertSame(DB::connection()->getDatabaseName(), $manifiesto['base']);
        $this->assertNotEmpty($manifiesto['ultima_migracion']);
        $this->assertSame(['base.dump', 'storage.tar.gz'], array_keys($manifiesto['ficheros']));

        $this->cambiarDatos();

        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba'])
            ->expectsQuestion('Escribe «prueba» para confirmar', 'prueba')
            ->assertSuccessful();

        $this->assertSame('original', $this->valor());
        $this->assertSame('original', File::get($this->storage.'/documentos/hoja.txt'));
        $this->assertFileDoesNotExist($this->storage.'/documentos/nueva.txt');

        $this->artisan('vida:instantanea:listar')->expectsOutputToContain('prueba')->assertSuccessful();
    }

    #[Test]
    public function tf_inst_02_no_restaura_en_produccion(): void
    {
        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba'])->assertSuccessful();
        $this->cambiarDatos();
        $this->app['env'] = 'production';

        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--confirmar' => true])
            ->expectsOutputToContain('no se restauran en producción')
            ->assertFailed();

        $this->assertSame('cambiado', $this->valor());
        $this->assertSame('cambiado', File::get($this->storage.'/documentos/hoja.txt'));
    }

    #[Test]
    public function tf_inst_03_no_restaura_una_instantanea_de_otra_base(): void
    {
        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba'])->assertSuccessful();
        $ruta = config('vida.instantaneas.ruta').'/prueba/manifiesto.json';
        $manifiesto = json_decode(File::get($ruta), true);
        $manifiesto['base'] = 'otra_base';
        File::put($ruta, (string) json_encode($manifiesto));
        $this->cambiarDatos();

        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--confirmar' => true])
            ->expectsOutputToContain('«otra_base»')
            ->assertFailed();

        $this->assertSame('cambiado', $this->valor());
    }

    #[Test]
    public function tf_inst_04_un_tar_que_se_corta_a_mitad_no_deja_vacio_storage_ni_toca_la_base(): void
    {
        // Más de un bloque comprimido, para que el corte caiga en mitad del contenido
        File::put($this->storage.'/documentos/grande.bin', random_bytes(256 * 1024));
        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba'])->assertSuccessful();

        // Se corta el tar y se rehace su suma, para que sea tar quien falle al desempaquetar
        $carpeta = config('vida.instantaneas.ruta').'/prueba';
        $tar = File::get($carpeta.'/storage.tar.gz');
        File::put($carpeta.'/storage.tar.gz', substr($tar, 0, intdiv(strlen($tar), 2)));
        $manifiesto = json_decode(File::get($carpeta.'/manifiesto.json'), true);
        $manifiesto['ficheros']['storage.tar.gz']['sha256'] = hash_file('sha256', $carpeta.'/storage.tar.gz');
        $manifiesto['ficheros']['storage.tar.gz']['bytes'] = File::size($carpeta.'/storage.tar.gz');
        File::put($carpeta.'/manifiesto.json', (string) json_encode($manifiesto));
        $this->cambiarDatos();

        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--confirmar' => true])
            ->expectsOutputToContain('No se ha podido desempaquetar')
            ->assertFailed();

        $this->assertSame('cambiado', File::get($this->storage.'/documentos/hoja.txt'));
        $this->assertFileExists($this->storage.'/documentos/nueva.txt');
        $this->assertSame([], glob(dirname($this->storage).'/app.restaurando-*'));
        $this->assertSame('cambiado', $this->valor());
    }

    /**
     * TF-INST-07 — Una migración posterior a la instantánea con clave foránea a una tabla del volcado
     * no impide restaurar (demo del CIAM, 17 dic 2026: `protecciones_ciudadano.centro_id` bloqueaba
     * el borrado de `centros_pkey`). Lo posterior desaparece; la base vuelve a la instantánea.
     */
    #[Test]
    public function tf_inst_07_restaura_aunque_despues_se_creasen_claves_foraneas_a_tablas_del_volcado(): void
    {
        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba'])->assertSuccessful();
        $this->cambiarDatos();
        Schema::create(self::POSTERIOR, function ($tabla): void {
            $tabla->id();
            $tabla->foreignId('prueba_id')->constrained(self::TABLA);
        });

        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--confirmar' => true])->assertSuccessful();

        $this->assertSame('original', $this->valor());
        $this->assertFalse(Schema::hasTable(self::POSTERIOR));
        $this->assertTrue(Schema::hasTable('migrations'));
    }

    /** TF-INST-08 — Un volcado que pg_restore no puede leer deja la base como estaba. [negativo] */
    #[Test]
    public function tf_inst_08_un_volcado_danado_no_toca_la_base(): void
    {
        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba'])->assertSuccessful();

        $carpeta = config('vida.instantaneas.ruta').'/prueba';
        $volcado = File::get($carpeta.'/base.dump');
        File::put($carpeta.'/base.dump', substr($volcado, 0, intdiv(strlen($volcado), 2)));
        $manifiesto = json_decode(File::get($carpeta.'/manifiesto.json'), true);
        $manifiesto['ficheros']['base.dump']['sha256'] = hash_file('sha256', $carpeta.'/base.dump');
        $manifiesto['ficheros']['base.dump']['bytes'] = File::size($carpeta.'/base.dump');
        File::put($carpeta.'/manifiesto.json', (string) json_encode($manifiesto));
        $this->cambiarDatos();

        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--confirmar' => true])->assertFailed();

        $this->assertSame('cambiado', $this->valor());
        $this->assertTrue(Schema::hasTable('migrations'));
    }

    /**
     * TF-INST-09 — Una instantánea anterior a la retirada de la tabla heredada `apuntes` se restaura
     * y las migraciones pendientes la retiran, si está vacía (DS-2026-12-29-01).
     */
    #[Test]
    public function tf_inst_09_una_instantanea_con_la_tabla_heredada_vacia_se_restaura_y_la_retira(): void
    {
        $this->instantaneaConTablaHeredada(conFila: false);

        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--confirmar' => true])->assertSuccessful();

        $this->assertSame('original', $this->valor());
        $this->assertFalse(Schema::hasTable('apuntes'));
        $this->assertTrue(DB::table('migrations')->where('migration', self::RETIRADA_APUNTES)->exists());
    }

    /** TF-INST-10 — Con filas, la restauración falla, se recupera el estado previo y la instantánea se conserva. [negativo] */
    #[Test]
    public function tf_inst_10_una_instantanea_con_filas_en_la_tabla_heredada_no_las_borra(): void
    {
        $this->instantaneaConTablaHeredada(conFila: true);
        $volcado = config('vida.instantaneas.ruta').'/prueba/base.dump';
        $suma = hash_file('sha256', $volcado);

        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--confirmar' => true])
            ->expectsOutputToContain('Se recuperó el estado previo')
            ->assertFailed();

        $this->assertSame('cambiado', $this->valor());
        $this->assertFalse(Schema::hasTable('apuntes'));
        $this->assertSame($suma, hash_file('sha256', $volcado));
    }

    /** Instantánea de una base anterior a la retirada; después, la base queda ya sin la tabla. */
    private function instantaneaConTablaHeredada(bool $conFila): void
    {
        $registro = (array) DB::table('migrations')->where('migration', self::RETIRADA_APUNTES)->sole();
        $dejarComoEstaba = function () use ($registro): void {
            Schema::dropIfExists('apuntes');
            DB::table('migrations')->updateOrInsert(['migration' => self::RETIRADA_APUNTES], $registro);
        };
        $this->beforeApplicationDestroyed($dejarComoEstaba);

        (require database_path('migrations/2026_03_11_153336_create_apuntes_table.php'))->up();
        DB::table('migrations')->where('migration', self::RETIRADA_APUNTES)->delete();
        if ($conFila) {
            // Sin claves foráneas: la fila no necesita crear una historia fuera de la transacción de los tests
            DB::statement('ALTER TABLE apuntes DROP CONSTRAINT apuntes_historia_social_id_foreign, DROP CONSTRAINT apuntes_profesional_id_foreign');
            DB::table('apuntes')->insert(['historia_social_id' => 1, 'profesional_id' => 1, 'tipo' => 'anotacion']);
        }
        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba'])->assertSuccessful();

        $dejarComoEstaba();
        $this->cambiarDatos();
        config(['vida.instantaneas.tras_restaurar' => ['migrate' => ['--force' => true]]]);
    }

    #[Test]
    public function tf_mdo_06_fallo_posterior_recupera_el_estado_previo(): void
    {
        $veces = 0;
        Artisan::command('demo:prueba:comprobar', function () use (&$veces): int {
            return ++$veces === 1 ? 1 : 0;
        });
        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba'])->assertSuccessful();
        $this->cambiarDatos();
        config(['vida.instantaneas.tras_restaurar' => ['demo:prueba:comprobar' => []]]);

        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--confirmar' => true])
            ->expectsOutputToContain('Se recuperó el estado previo')
            ->assertFailed();
        $this->assertSame('cambiado', $this->valor());
        $this->assertSame('cambiado', File::get($this->storage.'/documentos/hoja.txt'));
        $this->assertFileExists($this->storage.'/documentos/nueva.txt');
        $this->assertCount(2, app(GestorInstantaneas::class)->listar());
    }

    #[Test]
    public function tf_inst_05_crear_con_un_nombre_que_ya_existe_pide_confirmacion(): void
    {
        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba'])->assertSuccessful();
        $fecha = app(GestorInstantaneas::class)->manifiesto('prueba')['fecha'];
        $this->cambiarDatos();

        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba'])
            ->expectsConfirmation('Ya existe la instantánea «prueba». ¿Sustituirla?', 'no')
            ->assertFailed();
        $this->assertSame($fecha, app(GestorInstantaneas::class)->manifiesto('prueba')['fecha']);

        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba'])
            ->expectsQuestion('Escribe «prueba» para confirmar', 'otra cosa')
            ->assertFailed();
        $this->assertSame('cambiado', $this->valor());

        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba', '--sobrescribir' => true])->assertSuccessful();
        $this->artisan('vida:instantanea:crear', ['nombre' => '../fuera'])->assertFailed();
    }

    #[Test]
    public function tf_mdo_07_sin_habilitacion_confirmacion_o_exclusion_no_hay_restauracion(): void
    {
        $this->artisan('vida:instantanea:crear', ['nombre' => 'prueba'])->assertSuccessful();
        $this->cambiarDatos();
        config(['vida.mundos.destructivos' => false]);
        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--confirmar' => true])->assertFailed();
        config(['vida.mundos.destructivos' => true]);
        $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--no-interaction' => true])->assertFailed();
        $salir = app(ExclusionOperaciones::class)->adquirirCompartido(app(DestinoMundos::class)->recursos());
        try {
            $this->artisan('vida:instantanea:restaurar', ['nombre' => 'prueba', '--confirmar' => true])->assertFailed();
        } finally {
            $salir();
        }
        $this->assertSame('cambiado', $this->valor());
    }

    #[Test]
    public function tf_mdo_05_reemplaza_desde_limpio_y_restaura_trabajo(): void
    {
        $gestor = app(GestorInstantaneas::class);
        $gestor->crear('base-antes');
        try {
            $this->seed(DatosInicialesSeeder::class);
            $this->cargarMunicipioMadrid();
            $admin = User::factory()->create();
            $admin->assignRole('adm_sistema');
            $this->artisan('vida:instantanea:crear', ['nombre' => 'limpio', '--limpia' => true, '--certificar' => true])->assertSuccessful();
            $this->artisan('demo:load', ['--world' => 'prueba_atencion'])->assertSuccessful();
            $this->assertSame(2, DB::table('ciudadanos')->count());
            $centros = DB::table('centros')->count();
            $this->cambiarDatos();
            $gestor->crear('trabajo');
            DB::table(self::TABLA)->update(['valor' => 'posterior']);
            $solicitudes = app(SolicitudesMundos::class);
            $solicitud = $solicitudes->solicitar($admin, 'restaurar', punto: 'trabajo', confirmacion: 'trabajo');
            $this->artisan('vida:mundos:procesar')->assertSuccessful();
            $this->assertSame('completada', collect($solicitudes->listar())->firstWhere('id', $solicitud)['estado']);
            $this->assertSame('cambiado', $this->valor());
            $this->artisan('demo:reset', ['--world' => 'prueba_atencion', '--punto-limpio' => 'trabajo', '--confirmar' => true])->assertFailed();
            $this->artisan('demo:reset', ['--world' => 'prueba_atencion', '--punto-limpio' => 'limpio', '--confirmar' => true])->assertSuccessful();
            $this->assertSame('original', $this->valor());
            $this->assertSame(2, DB::table('ciudadanos')->count());
            $this->assertSame($centros, DB::table('centros')->count());
            $this->assertFileDoesNotExist($this->storage.'/documentos/nueva.txt');
        } finally {
            $gestor->restaurar('base-antes', 'base-antes');
        }
    }
}
