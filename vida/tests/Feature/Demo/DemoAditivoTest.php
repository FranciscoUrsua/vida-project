<?php

namespace Tests\Feature\Demo;

use App\Models\Ciudadano;
use App\Models\DemoWorldRegistro;
use App\Models\HistoriaSocial;
use App\Models\MunicipioPaquete;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use App\Services\Municipios\Carga\CodigosPaquete;
use Database\Seeders\CargosSeeder;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoRegistrador;
use Database\Seeders\Demo\DemoWorldLoader;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\InscripcionCentro;
use Modules\Centro\Models\Prescripcion;
use Modules\Centro\Models\Sala;
use Modules\Centro\Models\SesionActividad;
use Modules\Centro\Models\TipoActividad;
use Modules\Intervencion\Models\AsignacionProfesional;
use Modules\Intervencion\Models\Entrevista;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\SeguimientoPlan;
use Modules\Intervencion\Models\SiaContacto;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\AsignacionRolesService;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/**
 * Tests funcionales del modo aditivo de mundos demo y del mundo «Prueba CIAM».
 *
 * TF-DEMO-CIAM-01 a 07: modo aditivo (loader, demo:load, demo:reset, dry-run, entorno).
 * TF-DEMO-CIAM-08 a 11: referencias a entidades existentes y etiquetado.
 * TF-DEMO-CIAM-15 y 16: contenido del mundo demo_ciam.
 * (TF-DEMO-CIAM-12 a 14 están en Modules/Intervencion/tests/Feature/PlanEntradaDirectaTest.php.)
 */
class DemoAditivoTest extends TestCase
{
    use RefreshDatabase;

    /** Tablas cuyo recuento se compara antes y después de las cargas. */
    private const TABLAS = [
        'ciudadanos', 'users', 'profesionales', 'centros', 'unidades_organizativas', 'salas',
        'cargos', 'tipos_actividad', 'tipos_plan', 'historias_sociales', 'planes_intervencion',
        'seguimientos_plan', 'entrevistas', 'asignaciones_profesional', 'sia_contactos',
        'actividades', 'sesiones_actividad', 'actividad_profesional', 'sesion_actividad_profesional',
        'prescripciones', 'inscripciones_centro', 'usuario_uo', 'usuario_rol', 'model_has_roles',
        'demo_world_registros', 'audits', 'versiones',
    ];

    private Centro $centroCiam;

    /**
     * Prepara el entorno que el mundo demo_ciam referencia (lo que en staging ya existe).
     *
     * La Sala Polivalente se deja sin crear a propósito
     * para ejercitar crear_si_no_existe.
     */
    protected function setUp(): void
    {
        parent::setUp();
        // Fixture del constructor declarativo; el guion completo se prueba sobre Madrid real.
        $carpeta = $this->directorioTemporal();
        $definicion = Yaml::parseFile(database_path('seeders/worlds/demo_ciam.yaml'));
        unset($definicion['extensiones']);
        $definicion['requiere'] = ['organizacion', 'tipos_centro', 'centros'];
        $definicion['existentes']['centros'] = [$definicion['existentes']['centros'][0]];
        $definicion['profesionales'] = array_slice($definicion['profesionales'], 0, 10);
        File::put($carpeta.'/demo_ciam.yaml', Yaml::dump($definicion, 8));
        $this->app->instance(DemoWorldLoader::class, new DemoWorldLoader($carpeta));

        // Como en staging, el paquete de Madrid está cargado; lo que el mundo usa de él se monta a mano
        MunicipioPaquete::create(['slug' => 'madrid', 'version' => 1, 'usuario' => 'consola', 'modulos' => ['organizacion', 'tipos_centro', 'centros'], 'resumen' => []]);

        $uo = UnidadOrganizativa::create(['nombre' => 'CIAM Puente de Vallecas', 'tipo' => 'centro', 'activa' => true]);

        $this->centroCiam = Centro::create(['tipo_centro_id' => $this->tipoCentroId(),
            'nombre' => 'CIAM Puente de Vallecas',
            'tipo_gestion' => 'municipal_concertado',
            'unidad_organizativa_id' => $uo->id,
            'codigo_postal' => '28053',
            'activo' => true,
            'fecha_alta' => '2026-06-26',
        ]);

        app(CodigosPaquete::class)->registrar('madrid', 'centro', 'MAD-C-CIAM-PUENTE-VALLECAS', $this->centroCiam->id);

        Sala::create(['centro_id' => $this->centroCiam->id, 'nombre' => 'Sala Girasol', 'capacidad' => 20, 'accesible' => true, 'activa' => true]);

        TipoPlan::create([
            'slug' => 'pia', 'nombre' => 'PIA', 'ambito' => 'especializado',
            'admite_entrada_directa' => true, 'activo' => true, 'eliminable' => true,
        ]);

        $this->seed([PermisosSeeder::class, RolesSeeder::class, CargosSeeder::class]);

        TipoRelacionProfesional::create(['nombre' => 'Funcionario/a de carrera', 'slug' => 'funcionario', 'activo' => true]);

        foreach (['formacion' => 'Formación y alfabetización', 'taller-empleo' => 'Taller de empleo', 'charla' => 'Charla'] as $slug => $nombre) {
            TipoActividad::create(['slug' => $slug, 'nombre' => $nombre, 'activo' => true]);
        }
    }

    // -------------------------------------------------------------------------
    // Modo aditivo
    // -------------------------------------------------------------------------

    /**
     * TF-DEMO-CIAM-01: el loader rechaza un mundo aditivo sin etiqueta.
     *
     * Dado un YAML con modo: aditivo y sin etiqueta; cuando se carga; entonces
     * lanza InvalidArgumentException. Con etiqueta y el resto igual, se acepta.
     */
    #[Test]
    public function tf_demo_ciam_01_loader_rechaza_mundo_aditivo_sin_etiqueta(): void
    {
        $dir = $this->directorioTemporal();
        $base = <<<'YAML'
meta: { nombre: "Aditivo", descripcion: "Test" }
modo: aditivo
municipio: madrid
requiere: [organizacion, tipos_centro, centros]
%s
existentes:
  centros:
    - { id: c1, buscar_por: { nombre: "CIAM Puente de Vallecas" } }
  cargos:
    - { id: ts, buscar_por: { nombre: "Trabajador/a Social" } }
profesionales:
  - { login: a@test.es, nombre: Ana, apellido1: Test, centro: c1, cargo: ts, roles: [intervencion] }
YAML;
        file_put_contents("{$dir}/sin_etiqueta.yaml", sprintf($base, ''));
        file_put_contents("{$dir}/con_etiqueta.yaml", sprintf($base, 'etiqueta: TEST_X'));
        file_put_contents("{$dir}/etiqueta_mal.yaml", sprintf($base, 'etiqueta: test-x'));

        $loader = new DemoWorldLoader($dir);

        // Positivo de control: con etiqueta válida el mismo mundo es válido.
        $this->assertSame('TEST_X', $loader->load('con_etiqueta')['etiqueta']);

        try {
            $loader->load('etiqueta_mal');
            $this->fail('Una etiqueta con formato no válido debe rechazarse.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('etiqueta', $e->getMessage());
        }

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches("/'etiqueta' es obligatoria/");

        $loader->load('sin_etiqueta');
    }

    /**
     * TF-DEMO-CIAM-02: demo:reset rechaza un mundo aditivo y no ejecuta ningún TRUNCATE.
     *
     * Dado un centro preexistente; cuando se lanza demo:reset con demo_ciam; entonces
     * el comando falla, no se emite ninguna sentencia TRUNCATE y el centro sigue existiendo.
     */
    #[Test]
    public function tf_demo_ciam_02_demo_reset_rechaza_mundo_aditivo_sin_truncar(): void
    {
        $sentencias = [];
        DB::listen(function ($query) use (&$sentencias) {
            $sentencias[] = $query->sql;
        });

        $exitCode = Artisan::call('demo:reset', ['--world' => 'demo_ciam', '--no-interaction' => true]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('El reset antiguo permanece deshabilitado', Artisan::output());
        $this->assertEmpty(array_filter($sentencias, fn (string $sql) => stripos($sql, 'truncate') !== false));
        $this->assertDatabaseHas('centros', ['id' => $this->centroCiam->id, 'deleted_at' => null]);
    }

    /**
     * TF-DEMO-CIAM-03: demo:load rechaza un mundo de modo reset.
     *
     * Dado el mundo ci_minimo (sin modo = reset); cuando se lanza demo:load; entonces
     * termina con error, explica que la carga está temporalmente deshabilitada y no crea nada.
     */
    #[Test]
    public function tf_demo_ciam_03_demo_load_rechaza_mundo_reset(): void
    {
        $antes = $this->recuentos();

        $exitCode = Artisan::call('demo:load', ['--world' => 'ci_minimo']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('No existe el fichero', Artisan::output());
        $this->assertSame($antes, $this->recuentos());
    }

    /**
     * TF-DEMO-CIAM-04: demo:load no borra datos preexistentes.
     *
     * Dado un conjunto previo de ciudadanos, usuarios y centros; cuando se carga
     * demo_ciam; entonces el recuento de cada tabla es igual o mayor y todos los
     * ids previos siguen existiendo (y sin soft delete).
     */
    #[Test]
    public function tf_demo_ciam_04_demo_load_no_borra_datos_preexistentes(): void
    {
        $ciudadanos = Ciudadano::factory()->count(3)->create()->pluck('id');
        $usuarios = User::factory()->count(3)->create()->pluck('id');
        $otroCentro = Centro::create(['tipo_centro_id' => $this->tipoCentroId(), 'nombre' => 'CSS Entrevías', 'tipo_gestion' => 'municipal_directo', 'activo' => true, 'fecha_alta' => '2026-01-01']);
        $centros = collect([$this->centroCiam->id, $otroCentro->id]);
        $antes = $this->recuentos();

        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam']), Artisan::output());

        $despues = $this->recuentos();

        foreach (self::TABLAS as $tabla) {
            $this->assertGreaterThanOrEqual($antes[$tabla], $despues[$tabla], "La tabla {$tabla} ha perdido filas.");
        }

        $this->assertSame($ciudadanos->count(), Ciudadano::withoutGlobalScopes()->whereIn('id', $ciudadanos)->count());
        $this->assertSame($usuarios->count(), User::whereIn('id', $usuarios)->count());
        $this->assertSame($centros->count(), Centro::whereIn('id', $centros)->count());
    }

    /**
     * TF-DEMO-CIAM-05: demo:load es idempotente.
     *
     * Dada una primera carga de demo_ciam; cuando se ejecuta una segunda vez; entonces
     * ninguna tabla cambia su recuento y el comando informa de 0 registros creados.
     */
    #[Test]
    public function tf_demo_ciam_05_demo_load_es_idempotente(): void
    {
        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam']), Artisan::output());
        $trasPrimera = $this->recuentos();

        // Buffer propio: la segunda llamada al mismo comando no deja su salida en Artisan::output().
        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('demo:load', ['--world' => 'demo_ciam'], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('0 registros creados', $output);
        $this->assertSame($trasPrimera, $this->recuentos());
    }

    /** TF-MDO-03 — Una baja y una desaparición física nunca provocan recreaciones. */
    #[Test]
    public function tf_mdo_03_identidad_de_registros_y_bajas(): void
    {
        $registro = new DemoRegistrador('TEST_IDENTIDAD');
        $persona = $registro->obtenerOCrear('persona', Ciudadano::class, fn () => Ciudadano::factory()->create());
        DB::table('ciudadanos')->where('id', $persona->id)->update(['deleted_at' => now()]);

        $reutilizada = $registro->obtenerOCrear('persona', Ciudadano::class, fn () => Ciudadano::factory()->create());
        $this->assertSame($persona->id, $reutilizada->id);
        $this->assertNotNull($reutilizada->deleted_at);

        DemoWorldRegistro::create(['etiqueta' => 'TEST_IDENTIDAD', 'clave' => 'desaparecida', 'registrable_type' => $persona->getMorphClass(), 'registrable_id' => 999999999]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('ha desaparecido físicamente');
        $registro->obtenerOCrear('desaparecida', Ciudadano::class, fn () => Ciudadano::factory()->create());
    }

    /** TF-MDO-03 — Un mundo no puede registrar una entidad de otro mundo como propia. */
    #[Test]
    public function tf_mdo_03_no_adopta_entidades_de_otro_mundo(): void
    {
        $persona = (new DemoRegistrador('TEST_ORIGEN'))->obtenerOCrear('persona', Ciudadano::class, fn () => Ciudadano::factory()->create());

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('ya está registrada');
        (new DemoRegistrador('TEST_AJENO'))->obtenerOCrear('persona', Ciudadano::class, fn () => $persona);
    }

    /**
     * TF-DEMO-CIAM-06: --dry-run no persiste nada.
     *
     * Dado el entorno sin el mundo cargado; cuando se lanza demo:load --dry-run;
     * entonces el comando termina bien, muestra el resumen y ningún recuento cambia.
     */
    #[Test]
    public function tf_demo_ciam_06_dry_run_no_persiste_nada(): void
    {
        $antes = $this->recuentos();

        $exitCode = Artisan::call('demo:load', ['--world' => 'demo_ciam', '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('DRY-RUN', $output);
        $this->assertStringContainsString('Ciudadano', $output);
        $this->assertSame($antes, $this->recuentos());
    }

    /**
     * TF-DEMO-CIAM-07: demo:load se niega a ejecutarse en producción.
     *
     * Dado APP_ENV=production; cuando se lanza demo:load; entonces sale con código 1
     * sin crear nada.
     */
    #[Test]
    public function tf_demo_ciam_07_demo_load_se_niega_en_produccion(): void
    {
        $antes = $this->recuentos();
        $this->app['env'] = 'production';

        $exitCode = Artisan::call('demo:load', ['--world' => 'demo_ciam']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('producción', Artisan::output());
        $this->assertSame($antes, $this->recuentos());
    }

    // -------------------------------------------------------------------------
    // Referencias y etiquetado
    // -------------------------------------------------------------------------

    /**
     * TF-DEMO-CIAM-08: una referencia sin resultado y sin crear_si_no_existe hace fallar toda la carga.
     *
     * Dado que no existe el cargo «Abogado/a» (referencia sin crear_si_no_existe); cuando
     * se carga demo_ciam; entonces falla indicando la entrada y no queda nada a medias
     * (tampoco lo que se habría creado antes de llegar a esa referencia).
     */
    #[Test]
    public function tf_demo_ciam_08_referencia_inexistente_falla_sin_dejar_datos(): void
    {
        Cargo::where('nombre', 'Abogado/a')->delete();
        $antes = $this->recuentos();

        $exitCode = Artisan::call('demo:load', ['--world' => 'demo_ciam']);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString("existentes.cargos 'abogacia'", $output);
        $this->assertStringContainsString('no existe', $output);
        $this->assertSame($antes, $this->recuentos());
    }

    /**
     * TF-DEMO-CIAM-09: una referencia ambigua hace fallar la carga.
     *
     * Dadas dos salas «Sala Girasol» en el centro (aunque la entrada tenga
     * crear_si_no_existe); cuando se carga demo_ciam; entonces falla por ambigüedad.
     */
    #[Test]
    public function tf_demo_ciam_09_referencia_ambigua_falla(): void
    {
        Sala::create(['centro_id' => $this->centroCiam->id, 'nombre' => 'Sala Girasol', 'capacidad' => 10, 'accesible' => false, 'activa' => true]);
        $antes = $this->recuentos();

        $exitCode = Artisan::call('demo:load', ['--world' => 'demo_ciam']);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString("existentes.salas 'girasol'", $output);
        $this->assertStringContainsString('ambigua', $output);
        $this->assertSame($antes, $this->recuentos());
    }

    /**
     * TF-DEMO-CIAM-10: el centro referenciado no se modifica.
     *
     * Dado el centro CIAM preexistente; cuando se carga demo_ciam; entonces todos sus
     * campos, incluido updated_at, quedan exactamente igual (y también los de su UO).
     */
    #[Test]
    public function tf_demo_ciam_10_centro_referenciado_no_se_modifica(): void
    {
        $this->travel(-3)->days();
        $this->centroCiam->touch();
        $this->travelBack();

        $centroAntes = (array) DB::table('centros')->where('id', $this->centroCiam->id)->first();
        $uoAntes = (array) DB::table('unidades_organizativas')->where('id', $this->centroCiam->unidad_organizativa_id)->first();

        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam']), Artisan::output());

        $this->assertSame($centroAntes, (array) DB::table('centros')->where('id', $this->centroCiam->id)->first());
        $this->assertSame($uoAntes, (array) DB::table('unidades_organizativas')->where('id', $this->centroCiam->unidad_organizativa_id)->first());
    }

    /**
     * TF-DEMO-CIAM-11: todo lo creado queda registrado; nada de lo referenciado.
     *
     * Dado el entorno de referencia; cuando se carga demo_ciam; entonces cada fila nueva
     * de las tablas de dominio está registrada con TEST_CIAM, lo creado por
     * crear_si_no_existe también, y el centro, el tipo pia, los cargos y la sala
     * preexistente no aparecen registrados.
     */
    #[Test]
    public function tf_demo_ciam_11_todo_lo_creado_queda_registrado_y_nada_referenciado(): void
    {
        $antes = $this->recuentos();

        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam']), Artisan::output());

        $despues = $this->recuentos();
        $registrados = fn (string $clase) => DemoWorldRegistro::de('TEST_CIAM')->deTipo($clase)->count();

        $tablasPorModelo = [
            Ciudadano::class => 'ciudadanos',
            User::class => 'users',
            Profesional::class => 'profesionales',
            Sala::class => 'salas',
            TipoActividad::class => 'tipos_actividad',
            HistoriaSocial::class => 'historias_sociales',
            PlanDeIntervencion::class => 'planes_intervencion',
            SeguimientoPlan::class => 'seguimientos_plan',
            Entrevista::class => 'entrevistas',
            AsignacionProfesional::class => 'asignaciones_profesional',
            SiaContacto::class => 'sia_contactos',
            Actividad::class => 'actividades',
            SesionActividad::class => 'sesiones_actividad',
            Prescripcion::class => 'prescripciones',
            InscripcionCentro::class => 'inscripciones_centro',
            UsuarioUo::class => 'usuario_uo',
            UsuarioRol::class => 'usuario_rol',
        ];

        foreach ($tablasPorModelo as $clase => $tabla) {
            $this->assertSame(
                $despues[$tabla] - $antes[$tabla],
                $registrados($clase),
                "Filas nuevas de {$tabla} sin registrar (o registradas de más)."
            );
        }

        // Creados mediante crear_si_no_existe: registrados.
        $this->assertSame(1, $registrados(Sala::class), 'Solo Sala Polivalente se crea.');
        $this->assertSame(0, $registrados(TipoActividad::class), 'Los tipos de actividad pertenecen al catálogo base.');

        // Referenciados: nunca registrados.
        $this->assertSame(0, $registrados(Centro::class));
        $this->assertSame(0, $registrados(TipoPlan::class));
        $this->assertSame(0, $registrados(Cargo::class));
        $girasol = Sala::where('nombre', 'Sala Girasol')->first();
        $this->assertFalse(DemoWorldRegistro::where('registrable_type', $girasol->getMorphClass())->where('registrable_id', $girasol->id)->exists());
    }

    // -------------------------------------------------------------------------
    // Contenido del mundo
    // -------------------------------------------------------------------------

    /**
     * TF-DEMO-CIAM-15: contenido del mundo demo_ciam.
     *
     * Dado un fichero local de credenciales con contraseñas al azar; cuando se carga demo_ciam;
     * entonces hay 10 profesionales y 10 usuarios TEST_CIAM con los correos y roles de la tabla
     * 5.2, que pueden iniciar sesión con la contraseña del fichero y sin onboarding; 100 ciudadanas, todas mujeres; y exactamente 50 planes pia (30 activos,
     * 20 cerrados), todos especializados y sin plan ASP.
     */
    #[Test]
    public function tf_demo_ciam_15_contenido_del_mundo(): void
    {
        $roles = [
            'dir.ciam@vida.local' => ['adm_usuarios', 'intervencion', 'supervision'],
            'ts1.ciam@vida.local' => ['intervencion'],
            'ts2.ciam@vida.local' => ['intervencion'],
            'ts3.ciam@vida.local' => ['intervencion'],
            'abogada.ciam@vida.local' => ['intervencion'],
            'psicologa.ciam@vida.local' => ['intervencion'],
            'adm1.ciam@vida.local' => ['tramitacion'],
            'adm2.ciam@vida.local' => ['tramitacion'],
            // Auxiliares: atención sin casos ni agenda propia (DS-2026-12-01-20)
            'aux1.ciam@vida.local' => ['consulta_basica'],
            'aux2.ciam@vida.local' => ['consulta_basica'],
        ];
        $contrasenas = array_map(fn () => Str::random(16), $roles);
        $fichero = app(CredencialesDemo::class)->ruta();
        File::ensureDirectoryExists(dirname($fichero));
        file_put_contents($fichero, json_encode($contrasenas));

        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam']), Artisan::output());

        $esperados = array_map(null, $contrasenas, $roles);
        $esperados = array_combine(array_keys($roles), $esperados);

        $idsUsuarios = DemoWorldRegistro::de('TEST_CIAM')->deTipo(User::class)->pluck('registrable_id');
        $usuarios = User::whereIn('id', $idsUsuarios)->get()->keyBy('email');

        $this->assertCount(10, $usuarios);
        $this->assertSame(10, DemoWorldRegistro::de('TEST_CIAM')->deTipo(Profesional::class)->count());

        foreach ($esperados as $email => [$password, $roles]) {
            $user = $usuarios[$email] ?? null;
            $this->assertNotNull($user, "Falta el usuario {$email}.");
            $this->assertTrue(Hash::check($password, $user->password), "Contraseña incorrecta para {$email}.");
            $this->assertFalse((bool) $user->primer_acceso);
            $this->assertEqualsCanonicalizing($roles, $user->getRoleNames()->all(), "Roles incorrectos para {$email}.");
            $this->assertSame('F', Profesional::find($user->profesional_id)->sexo);
            $this->assertTrue($user->unidadesOrganizativas()->where('unidades_organizativas.id', $this->centroCiam->unidad_organizativa_id)->exists());
        }

        $idsCiudadanas = DemoWorldRegistro::de('TEST_CIAM')->deTipo(Ciudadano::class)->pluck('registrable_id');
        $this->assertCount(100, $idsCiudadanas);
        $this->assertSame(100, Ciudadano::withoutGlobalScopes()->whereIn('id', $idsCiudadanas)->where('sexo', 'F')->count());

        $idsPlanes = DemoWorldRegistro::de('TEST_CIAM')->deTipo(PlanDeIntervencion::class)->pluck('registrable_id');
        $planes = PlanDeIntervencion::withoutGlobalScopes()->whereIn('id', $idsPlanes)->get();
        $pia = TipoPlan::where('slug', 'pia')->value('id');

        $this->assertCount(50, $planes);
        $this->assertTrue($planes->every(fn ($p) => $p->tipo_plan_id === $pia && $p->tipo->value === 'especializado' && $p->plan_asp_id === null));
        $this->assertSame(30, $planes->where('estado.value', 'activo')->count());
        $this->assertSame(20, $planes->where('estado.value', 'cerrado')->count());

        // Ninguna usuaria tiene PISO (plan general ASP).
        $this->assertSame(0, PlanDeIntervencion::withoutGlobalScopes()
            ->whereIn('historia_id', DB::table('historias_sociales')->whereIn('ciudadano_id', $idsCiudadanas)->pluck('id'))
            ->where('tipo', 'general_asp')->count());
    }

    /**
     * TF-DEMO-CIAM-16: ninguna ciudadana TEST_CIAM es de colectivo protegido ni tiene prestaciones de VG.
     *
     * Cuando se carga demo_ciam; entonces ninguna ciudadana registrada está marcada como VVG
     * ni como colectivo protegido, ninguna historia suya es protegida y no tienen prestaciones
     * (ni resumen de prestaciones ni planes de tipo violencia de género).
     */
    #[Test]
    public function tf_demo_ciam_16_ninguna_ciudadana_es_de_colectivo_protegido_ni_tiene_prestaciones_vg(): void
    {
        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam']), Artisan::output());

        $ids = DemoWorldRegistro::de('TEST_CIAM')->deTipo(Ciudadano::class)->pluck('registrable_id');
        $this->assertCount(100, $ids);

        $protegidas = DB::table('ciudadanos')->whereIn('id', $ids)
            ->where(fn ($q) => $q->where('es_vvg', true)
                ->orWhere('colectivo_extra_protegido', true)
                ->orWhereNotNull('colectivo_principal'))
            ->count();
        $this->assertSame(0, $protegidas);

        $this->assertSame(0, DB::table('historias_sociales')->whereIn('ciudadano_id', $ids)->where('ciudadano_protegido', true)->count());
        $this->assertSame(0, DB::table('ciudadano_prestaciones_resumen')->whereIn('ciudadano_id', $ids)->count());

        $tiposVg = DB::table('tipos_plan')->where('slug', 'like', '%violencia%')->pluck('id');
        $this->assertSame(0, DB::table('planes_intervencion')
            ->whereIn('historia_id', DB::table('historias_sociales')->whereIn('ciudadano_id', $ids)->pluck('id'))
            ->whereIn('tipo_plan_id', $tiposVg)->count());
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Recuento de filas de las tablas vigiladas.
     *
     * @return array<string, int>
     */
    private function recuentos(): array
    {
        return collect(self::TABLAS)
            ->mapWithKeys(fn (string $tabla) => [$tabla => DB::table($tabla)->count()])
            ->all();
    }

    /**
     * Directorio temporal para YAML de prueba.
     */
    private function directorioTemporal(): string
    {
        $dir = sys_get_temp_dir().'/demo_aditivo_'.uniqid();
        mkdir($dir);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($dir));

        return $dir;
    }

    /**
     * TF-DEMO-CIAM-17: el cargador no deja dar casos a quien solo tiene `consulta_basica`
     * (DS-2026-12-01-20).
     *
     * `consulta_basica` e `intervencion` no se declaran juntos; un escenario que asigna referencia,
     * abre planes o prescribe exige `intervencion`; el de atención informativa admite
     * `consulta_basica` (control positivo: el propio `demo_ciam`, con las auxiliares).
     */
    #[Test]
    public function tf_demo_ciam_17_consulta_basica_sin_casos_en_los_mundos(): void
    {
        $dir = $this->directorioTemporal();
        $base = <<<'YAML'
meta: { nombre: "Aditivo", descripcion: "Test" }
modo: aditivo
municipio: madrid
requiere: [organizacion, tipos_centro, centros]
etiqueta: TEST_X
existentes:
  centros:
    - { id: c1, buscar_por: { nombre: "CIAM Puente de Vallecas" } }
  cargos:
    - { id: aux, buscar_por: { nombre: "Auxiliar de Servicios Sociales" } }
profesionales:
  - { login: a@test.es, nombre: Ana, apellido1: Test, centro: c1, cargo: aux, roles: %s }
%s
YAML;
        file_put_contents("{$dir}/ambos.yaml", sprintf($base, '[consulta_basica, intervencion]', ''));
        file_put_contents("{$dir}/casos.yaml", sprintf(str_replace('TEST_X', 'TEST_CASOS', $base), '[consulta_basica]', "escenarios:\n  - { profesional: a@test.es, ciudadanos: [{ escenario: ciam_pia_activa, cantidad: 1 }] }"));
        file_put_contents("{$dir}/prescribe.yaml", sprintf(str_replace('TEST_X', 'TEST_PRESCRIBE', $base), '[consulta_basica]', "escenarios:\n  - { profesional: a@test.es, ciudadanos: [{ escenario: ciam_participante_actividad, cantidad: 1 }] }"));
        file_put_contents("{$dir}/tramita.yaml", sprintf(str_replace('TEST_X', 'TEST_TRAMITA', $base), '[tramitacion]', "escenarios:\n  - { profesional: a@test.es, ciudadanos: [{ escenario: ciam_informacion, cantidad: 1 }] }"));
        $loader = new DemoWorldLoader($dir);

        $rechazos = [
            'ambos' => 'no se declaran juntos',
            'casos' => "no tiene rol 'intervencion'",
            'prescribe' => "no tiene rol 'intervencion'",
            'tramita' => "necesita 'intervencion' o 'consulta_basica'",
        ];
        foreach ($rechazos as $mundo => $mensaje) {
            try {
                $loader->load($mundo);
                $this->fail("El mundo '{$mundo}' debe rechazarse.");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString($mensaje, $e->getMessage(), $mundo);
            }
        }

        // Control positivo: demo_ciam da atención informativa a las auxiliares con consulta_basica
        $ciam = (new DemoWorldLoader)->load('demo_ciam');
        $aux = collect($ciam['profesionales'])->firstWhere('login', 'aux1.ciam@vida.local');
        $this->assertSame(['consulta_basica'], data_get($aux, 'roles'));
        $this->assertContains('aux1.ciam@vida.local', collect($ciam['escenarios'])->pluck('profesional')->all());
    }

    /**
     * TF-DEMO-CIAM-18: recargar el mundo no devuelve un rol retirado después de la primera carga
     * (DS-2026-12-01-20: así reapareció `intervencion` en una auxiliar de staging).
     */
    #[Test]
    public function tf_demo_ciam_18_recargar_no_devuelve_un_rol_retirado(): void
    {
        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam']), Artisan::output());
        $ts = User::where('email', 'ts1.ciam@vida.local')->firstOrFail();
        $tramita = User::where('email', 'adm1.ciam@vida.local')->firstOrFail();

        app(AsignacionRolesService::class)->retirar($tramita, Role::where('name', 'tramitacion')->where('guard_name', 'web')->firstOrFail());
        $this->assertFalse($tramita->fresh()->hasRole('tramitacion'));

        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam']), Artisan::output());

        $this->assertFalse($tramita->fresh()->hasRole('tramitacion'), 'El rol retirado no vuelve al recargar');
        // [control] los roles que siguen activos se conservan
        $this->assertTrue($ts->fresh()->hasRole('intervencion'));
    }

    /**
     * TF-AUT-21 (mundo): sin fichero local, cargar demo_ciam da a cada usuaria una contraseña
     * aleatoria distinta, la guarda en el fichero local (0600) y la muestra una vez; el dry-run
     * no la muestra ni la guarda; una segunda carga usa la guardada y no la vuelve a mostrar.
     * TF-AUT-22: ninguna entra con el patrón de antes, «usuario sin dominio + 987» [negativo:
     * con el código anterior falla].
     */
    #[Test]
    public function tf_aut_21_cargar_el_mundo_genera_guarda_y_muestra_una_vez(): void
    {
        $fichero = app(CredencialesDemo::class)->ruta();

        $buffer = new BufferedOutput;
        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam', '--dry-run' => true], $buffer));
        $this->assertStringNotContainsString(CredencialesDemo::CABECERA_NUEVAS, $buffer->fetch());
        $this->assertFileDoesNotExist($fichero);

        $buffer = new BufferedOutput;
        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam'], $buffer));
        $salida = $buffer->fetch();
        $this->assertStringContainsString(CredencialesDemo::CABECERA_NUEVAS, $salida);
        $this->assertSame(0600, fileperms($fichero) & 0777);

        $guardadas = json_decode((string) file_get_contents($fichero), true);
        $usuarios = User::whereIn('id', DemoWorldRegistro::de('TEST_CIAM')->deTipo(User::class)->pluck('registrable_id'))->get();
        $this->assertCount(10, $usuarios);

        foreach ($usuarios as $usuario) {
            $contrasena = $guardadas[$usuario->email] ?? '';
            $this->assertNotSame('', $contrasena, "Falta la contraseña de {$usuario->email} en el fichero local");
            $this->assertTrue(Hash::check($contrasena, $usuario->password), "{$usuario->email} no entra con la guardada");
            $this->assertSame(1, substr_count($salida, $contrasena), "La de {$usuario->email} se muestra una vez");
            $this->assertFalse(Hash::check(Str::before($usuario->email, '@').'987', $usuario->password), "{$usuario->email} entra con el patrón de antes");
        }
        $this->assertCount(10, array_unique($usuarios->map(fn (User $u) => $guardadas[$u->email])->all()), 'Cada usuaria, una contraseña distinta');

        $hashes = $usuarios->pluck('password', 'email')->all();
        $buffer = new BufferedOutput;
        $this->assertSame(0, Artisan::call('demo:load', ['--world' => 'demo_ciam'], $buffer));
        $this->assertStringNotContainsString(CredencialesDemo::CABECERA_NUEVAS, $buffer->fetch());
        $this->assertSame($guardadas, json_decode((string) file_get_contents($fichero), true));
        $this->assertSame($hashes, User::whereIn('email', array_keys($hashes))->pluck('password', 'email')->all());
    }
}
