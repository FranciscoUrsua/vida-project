<?php

namespace Tests\Feature\Municipios;

use App\Models\MunicipioPaquete;
use App\Models\UnidadOrganizativa;
use Database\Migrations\Legacy\MigracionTipoCentro20261112;
use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\Municipios\Madrid\CatalogoTiposCentroSeeder;
use Database\Seeders\Municipios\Madrid\ConfiguracionMadridSeeder;
use Database\Seeders\UoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Database\Seeders\CentroSeeder;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Organizacion\Database\Seeders\DistritosSeeder;
use Modules\Organizacion\Database\Seeders\ServiciosEmergenciaSeeder;
use Modules\Organizacion\Database\Seeders\UnidadesTerritorialesSeeder;
use Modules\Prestaciones\Database\Seeders\PrestacionesSeeder;
use Modules\Prestaciones\Models\Prestacion;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Transición de staging (separación del municipio de Madrid, tarea 2.5): cargar el paquete en una
 * instalación que ya tiene los datos de Madrid, sembrados por los seeders y editados en el
 * backoffice, no cambia nada de lo que hay.
 */
class TransicionStagingTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    /** Tablas que no son datos (colas, caché, sesiones) o que la carga escribe por definición. */
    private const FUERA = ['migrations', 'cache', 'cache_locks', 'jobs', 'failed_jobs', 'sessions', 'municipio_paquetes', 'municipio_paquete_codigos'];

    /**
     * TF-MUN-12 — En una base como staging, con ediciones de administrador, `vida:municipio:cargar
     * madrid` no duplica nada, no modifica ni borra ninguna fila, no reactiva lo desactivado y deja
     * su fila en `municipio_paquetes`. Crea lo que el paquete trae y staging no tiene (D1). [negativo]
     */
    #[Test]
    public function tf_mun_12_cargar_en_staging_no_cambia_lo_que_hay(): void
    {
        // Dado una base sembrada como staging: lo general, lo de Madrid de los seeders de antes del
        // paquete (configuración, SAMUR Social, territorio, catálogo de tipos y prestaciones), las UO y
        // los centros de desarrollo y los tipos de plan, sin rastro de una carga del paquete
        $this->seed([
            DatosInicialesSeeder::class, ConfiguracionMadridSeeder::class, ServiciosEmergenciaSeeder::class, DistritosSeeder::class,
            UnidadesTerritorialesSeeder::class, UoSeeder::class, CatalogoTiposCentroSeeder::class,
        ]);
        // Los tipos de centro de staging los creó la migración de la fase Tipo de Centro, desde el catálogo
        require_once database_path('migrations/legacy/MigracionTipoCentro20261112.php');
        (new MigracionTipoCentro20261112)->ejecutar();
        $this->seed([CentroSeeder::class, PrestacionesSeeder::class]);
        $this->cargarPaqueteMadrid(['tipos_plan']);
        DB::table('municipio_paquetes')->delete();
        $this->assertSame(0, DB::table('municipio_paquete_codigos')->count());

        // Y el administrador ha cambiado la UO funcional de un tipo, desactivado y borrado prestaciones y renombrado un plan
        $raiz = UnidadOrganizativa::whereNull('parent_id')->orderBy('id')->firstOrFail();
        TipoCentro::where('codigo', 'css_general')->firstOrFail()->update(['unidad_organizativa_id' => $raiz->id]);
        Prestacion::where('codigo', '010100')->firstOrFail()->update(['activa' => false]);
        Prestacion::where('codigo', '010101')->firstOrFail()->delete();
        TipoPlan::where('slug', 'esp_mayores')->firstOrFail()->update(['nombre' => 'Plan de Mayores (revisado)']);
        $antes = $this->filas();
        $nombresAntes = $this->nombresRepetidos();

        // Cuando se carga el paquete
        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid'])->assertExitCode(0);

        // Entonces ninguna fila de antes ha cambiado ni ha desaparecido
        $despues = $this->filas();
        foreach ($antes as $tabla => $filas) {
            $this->assertSame([], array_values(array_diff($filas, $despues[$tabla] ?? [])), "La carga ha cambiado o borrado filas de {$tabla}.");
        }
        // Y lo editado sigue como lo dejó el administrador, sin reactivar nada
        $this->assertSame($raiz->id, TipoCentro::where('codigo', 'css_general')->value('unidad_organizativa_id'));
        $this->assertFalse(Prestacion::where('codigo', '010100')->firstOrFail()->activa);
        $this->assertTrue(Prestacion::withTrashed()->where('codigo', '010101')->firstOrFail()->trashed());
        $this->assertSame('Plan de Mayores (revisado)', TipoPlan::where('slug', 'esp_mayores')->value('nombre'));
        // Y no hay duplicados: ni tipos, ni planes, ni prestaciones, ni más nombres repetidos de UO o de centro que antes
        $this->assertSame(TipoCentro::count(), TipoCentro::distinct()->count('codigo'));
        $this->assertSame(TipoPlan::count(), TipoPlan::distinct()->count('slug'));
        $this->assertSame(Prestacion::withTrashed()->count(), Prestacion::withTrashed()->distinct()->count('codigo'));
        $this->assertEquals($nombresAntes, $this->nombresRepetidos());
        // Y queda registrada la carga
        $this->assertSame('madrid', MunicipioPaquete::sole()->slug);
    }

    /**
     * Huella de cada fila de cada tabla de datos.
     *
     * @return array<string, list<string>>
     */
    private function filas(): array
    {
        $filas = [];
        foreach (DB::select("select tablename from pg_tables where schemaname = 'public' order by tablename") as $tabla) {
            if (in_array($tabla->tablename, self::FUERA, true)) {
                continue;
            }
            $filas[$tabla->tablename] = array_map(fn (object $f) => (string) $f->h, DB::select("select md5(t::text) as h from \"{$tabla->tablename}\" t"));
        }

        return $filas;
    }

    /** @return array{uo: array<string, int>, centros: array<string, int>} Nombres que aparecen más de una vez. */
    private function nombresRepetidos(): array
    {
        $repetidos = fn (string $modelo) => $modelo::withTrashed()->select('nombre', DB::raw('count(*) as n'))->groupBy('nombre')->having(DB::raw('count(*)'), '>', 1)->pluck('n', 'nombre')->all();

        return ['uo' => $repetidos(UnidadOrganizativa::class), 'centros' => $repetidos(Centro::class)];
    }
}
