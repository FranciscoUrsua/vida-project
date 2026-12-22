<?php

namespace Tests\Feature\Municipios;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DatosInicialesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\Finder;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Instalación general sin datos de Madrid (separación del municipio, fase 1).
 */
class InstalacionGeneralTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    private const MIGRACION_TERRITORIAL = 'Modules/Organizacion/database/migrations/2026_09_30_100003_cargar_unidades_territoriales.php';

    /** TF-MUN-01 — El seeder general no trae nada de Madrid. [negativo] */
    #[Test]
    public function tf_mun_01_el_general_no_trae_nada_de_madrid(): void
    {
        // Dado una base migrada, cuando se lanzan los datos iniciales
        $this->seed(DatosInicialesSeeder::class);

        // Entonces no hay territorio, UO, tipos de centro ni de plan, prestaciones ni servicios de emergencia
        foreach (['distritos', 'barrios', 'secciones_censales', 'unidades_organizativas', 'tipos_centro', 'tipos_plan', 'prestaciones', 'servicios_emergencia_preautorizados'] as $tabla) {
            $this->assertSame(0, DB::table($tabla)->count(), "El seeder general no crea filas en {$tabla}.");
        }
        $this->assertFalse(DB::table('catalogos_sistema')->where('grupo', 'centro.tipo')->exists(), 'El grupo centro.tipo es del municipio.');

        // Y la configuración tiene sus claves, vacías
        $valores = DB::table('organizacion_configuracion')->pluck('valor', 'clave');
        foreach (['nombre_organizacion', 'municipio', 'codigo_ine'] as $clave) {
            $this->assertSame('', $valores[$clave] ?? null, "La clave {$clave} existe y está vacía.");
        }
        $this->assertSame([], $valores->filter(fn (?string $v) => str_contains((string) $v, 'Madrid') || str_contains((string) $v, '28079'))->all());

        // Y nada de la aplicación lee de la carpeta de documentación
        $leenDocs = Finder::create()->files()->in([app_path(), base_path('Modules'), database_path()])->contains('../docs');
        $this->assertSame([], array_keys(iterator_to_array($leenDocs)), 'Ficheros que leen de ../docs.');
    }

    /** TF-MDO-01 — El seeding ordinario funciona sin municipio y sin datos de ejemplo. */
    #[Test]
    public function tf_mdo_01_el_seeding_ordinario_solo_carga_la_base(): void
    {
        $this->artisan('db:seed')->assertSuccessful();

        foreach (['unidades_organizativas', 'centros', 'tipos_centro', 'tipos_plan', 'prestaciones', 'distritos', 'municipio_paquetes', 'users', 'profesionales', 'ciudadanos', 'demo_world_registros', 'tipos_slot', 'horarios_centro', 'plantillas_informe'] as $tabla) {
            $this->assertSame(0, DB::table($tabla)->count(), "El seeding ordinario no crea filas en {$tabla}.");
        }
        $this->assertDatabaseHas('roles', ['name' => 'adm_sistema']);
        $this->assertDatabaseHas('organizacion_configuracion', ['clave' => 'municipio', 'valor' => '']);
        $this->assertGreaterThan(0, DB::table('tipos_documentales')->where('codigo', 'informe_medico')->value('max_bytes'));

        $this->cargarTiposCentroMadrid();
        $antes = DB::table('unidades_organizativas')->orderBy('id')->get()->toArray();
        $this->seed(DatabaseSeeder::class);
        $this->assertEquals($antes, DB::table('unidades_organizativas')->orderBy('id')->get()->toArray());
        $this->assertSame(0, DB::table('centros')->count());
        $this->assertSame(0, DB::table('ciudadanos')->count());
    }

    /** TF-MUN-03 — Migrar no carga el territorio de Madrid, y la migración territorial ya no lo toca. [negativo] */
    #[Test]
    public function tf_mun_03_migrar_no_carga_territorio(): void
    {
        // Dado una base recién migrada
        // Entonces no hay distritos, barrios ni secciones
        $this->assertSame(0, DB::table('distritos')->count(), 'Migrar no crea distritos.');
        $this->assertSame(0, DB::table('barrios')->count());
        $this->assertSame(0, DB::table('secciones_censales')->count());

        // Dado el territorio ya cargado, cuando se ejecutan el up() y el down() de la migración territorial
        $this->cargarTerritorioMadrid();
        $antes = $this->recuentoTerritorial();
        $migracion = require base_path(self::MIGRACION_TERRITORIAL);
        $migracion->up();
        $this->assertSame($antes, $this->recuentoTerritorial(), 'El up() no carga nada.');
        $migracion->down();

        // Entonces no cambia ni borra nada
        $this->assertSame($antes, $this->recuentoTerritorial(), 'El down() no borra barrios ni secciones.');
    }

    /** @return array<string, int> */
    private function recuentoTerritorial(): array
    {
        return [
            'distritos' => DB::table('distritos')->count(),
            'barrios' => DB::table('barrios')->count(),
            'secciones' => DB::table('secciones_censales')->count(),
        ];
    }
}
