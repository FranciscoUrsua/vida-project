<?php

namespace Tests\Feature\Municipios;

use App\Models\Ciudadano;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use Database\Seeders\CargosSeeder;
use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\Demo\DemoWorldBuilder;
use Database\Seeders\Demo\DemoWorldLoader;
use Database\Seeders\Demo\PaqueteDelMundo;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\TiposRelacionProfesionalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\Centro\Models\AmbitoTerritorial;
use Modules\Centro\Models\Centro;
use Modules\Organizacion\Models\Distrito;
use Modules\Prestaciones\Database\Seeders\CatalogosSistemaSeeder;
use PHPUnit\Framework\Attributes\Test;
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
            ->expectsOutputToContain('temporalmente deshabilitado')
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
        $this->expectExceptionMessage('los módulos territorio, que no están cargados');
        PaqueteDelMundo::exigir((new DemoWorldLoader)->load('ci_minimo'));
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

        $this->artisan('demo:reset', ['--world' => 'ci_minimo', '--no-interaction' => true])
            ->expectsOutputToContain('temporalmente deshabilitado')
            ->assertExitCode(1);

        $this->assertEmpty(array_filter($sentencias, fn (string $sql) => stripos($sql, 'truncate') !== false));
        $this->assertEquals($antes, array_map(fn (string $tabla) => DB::table($tabla)->orderBy('id')->get()->toArray(), $tablas));
        $this->assertDatabaseHas('ciudadanos', ['id' => $ciudadano->id]);
    }

    /**
     * TF-MUN-15 — El distrito de un centro del mundo va por código: «Retiro» no valida y «03» deja
     * el centro con el ámbito del distrito 03. Un mundo sin `municipio` no valida.
     */
    #[Test]
    public function tf_mun_15_el_distrito_va_por_codigo(): void
    {
        $carpeta = $this->carpetaTemporalDeTest('mundos_paquete');
        File::ensureDirectoryExists($carpeta);
        $mundo = <<<'YAML'
meta: { nombre: "Distrito por código", descripcion: "TF-MUN-15" }
%s
centros:
  - { id: c1, nombre: CSS del Retiro, tipo: asp, tipo_centro: css_general, distrito: %s }
profesionales:
  - { login: tsr.retiro@demo.es, nombre: Ana Retiro, rol: intervencion, centro: c1 }
YAML;
        $paquete = "municipio: madrid\nrequiere: [organizacion, territorio, tipos_centro]";
        file_put_contents("{$carpeta}/por_nombre.yaml", sprintf($mundo, $paquete, 'Retiro'));
        file_put_contents("{$carpeta}/sin_municipio.yaml", sprintf($mundo, '', '"03"'));
        file_put_contents("{$carpeta}/por_codigo.yaml", sprintf($mundo, $paquete, '"03"'));
        $loader = new DemoWorldLoader($carpeta);

        try {
            foreach (['por_nombre' => 'el distrito va por su código', 'sin_municipio' => "La clave 'municipio' es obligatoria"] as $nombre => $mensaje) {
                try {
                    $loader->load($nombre);
                    $this->fail("El mundo «{$nombre}» no debe validar.");
                } catch (\InvalidArgumentException $e) {
                    $this->assertStringContainsString($mensaje, $e->getMessage());
                }
            }

            // Con el código, el centro queda con el ámbito de su distrito
            $this->seed([PermisosSeeder::class, RolesSeeder::class, CargosSeeder::class, TiposRelacionProfesionalSeeder::class, CatalogosSistemaSeeder::class]);
            $this->cargarPaqueteMadrid(['organizacion', 'territorio', 'tipos_centro']);
            $centros = (new DemoWorldBuilder)->build($loader->load('por_codigo'))['centros'];

            $centro = $centros['c1'];
            $this->assertSame('css_general', $centro->tipoCentro->codigo);
            $this->assertSame('centro', $centro->unidadOrganizativa->tipo);
            $this->assertSame(Distrito::where('codigo', '03')->value('id'), AmbitoTerritorial::where('centro_id', $centro->id)->sole()->referencia_id);
        } finally {
            File::deleteDirectory($carpeta);
        }
    }
}
