<?php

namespace Tests\Feature\Municipios;

use App\Models\UnidadOrganizativa;
use App\Services\Municipios\Carga\CodigosPaquete;
use App\Services\Municipios\Carga\Modulos\CargaOrganizacion;
use App\Services\Municipios\PaqueteMunicipal;
use Database\Seeders\DatosInicialesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\Centro;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Estructura del Área desde la RPT (separación del municipio de Madrid, tarea 2.11, D5): tipos de UO
 * `coordinacion` y `servicio`, UO reconocidas por su código de 8 dígitos y, solo como transición
 * para lo que ya existe, por su nombre o `alias_repo`.
 */
class EstructuraAreaTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    /**
     * TF-MUN-27 — La instalación general más `vida:municipio:cargar madrid` crea la estructura del
     * Área de la RPT, cuelga el CIAM de la DG de Igualdad y una segunda carga no cambia nada.
     */
    #[Test]
    public function tf_mun_27_el_paquete_carga_la_estructura_del_area(): void
    {
        $this->seed(DatosInicialesSeeder::class);

        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid'])->assertExitCode(0);

        $coordinacion = $this->uo('10215893');
        $this->assertSame('coordinacion', $coordinacion->tipo);
        $this->assertSame($this->uo('10000040')->id, $coordinacion->parent_id);
        $dgs = UnidadOrganizativa::where('tipo', 'dg')->get();
        $this->assertCount(6, $dgs);
        $this->assertSame([$coordinacion->id], $dgs->pluck('parent_id')->unique()->values()->all());
        $servicios = UnidadOrganizativa::where('tipo', 'servicio')->with('padre')->get();
        $this->assertCount(7, $servicios);
        foreach ($servicios as $servicio) {
            $this->assertSame('sg', $servicio->padre?->tipo, $servicio->nombre);
        }
        $this->assertSame($this->uo('10207500')->id, $this->uo('10002059')->parent_id);

        $codigos = DB::table('municipio_paquete_codigos')->where(['slug' => 'madrid', 'entidad' => CargaOrganizacion::ENTIDAD])->pluck('codigo');
        $this->assertCount(count(PaqueteMunicipal::porSlug('madrid')->yaml('organizacion/uo.yaml')['unidades_organizativas']), $codigos);
        foreach ($codigos as $codigo) {
            $this->assertMatchesRegularExpression('/^\d{8}$/', $codigo);
        }

        // La UO instrumental del CIAM (RN-14) cuelga de la DG de Igualdad y contra la VG
        $ciam = Centro::where('nombre', 'CIAM Puente de Vallecas')->with('unidadOrganizativa')->sole();
        $this->assertSame($this->uo('10215895')->id, $ciam->unidadOrganizativa->parent_id);

        // Una segunda carga no cambia nada
        $antes = $this->huella();
        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid'])->assertExitCode(0);
        $this->assertSame($antes, $this->huella());
    }

    /**
     * TF-MUN-27 — Una base que ya tiene el «Departamento de Atención Primaria» sin código del
     * paquete: la carga lo reconoce como 10002059 por `alias_repo` y no crea otro.
     * [negativo: sin `alias_repo` en el cargador, se crea un duplicado y el test falla]
     */
    #[Test]
    public function tf_mun_27_una_uo_existente_se_reconoce_por_su_alias(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $raiz = UnidadOrganizativa::create(['nombre' => 'Ayuntamiento de Madrid', 'tipo' => 'ayuntamiento', 'activa' => true]);
        $primaria = UnidadOrganizativa::create(['nombre' => 'Departamento de Atención Primaria', 'tipo' => 'departamento', 'parent_id' => $raiz->id, 'activa' => true]);

        $this->cargarPaqueteMadrid(['organizacion']);

        $this->assertSame($primaria->id, app(CodigosPaquete::class)->id('madrid', CargaOrganizacion::ENTIDAD, '10002059'));
        $this->assertSame(0, UnidadOrganizativa::where('nombre', 'Departamento de Coordinación y Programación de la Atención Social Primaria')->count());
        $this->assertSame(1, UnidadOrganizativa::where('nombre', 'Departamento de Atención Primaria')->count());
    }

    /**
     * TF-MUN-27 — Una UO que registró una versión anterior del paquete (la provisional del CIAM) y la
     * actual ya no trae: no se borra y el informe la avisa para que el administrador la retire.
     */
    #[Test]
    public function tf_mun_27_la_uo_retirada_del_paquete_se_avisa_y_no_se_borra(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $provisional = UnidadOrganizativa::create(['nombre' => 'CIAM - Centros Integrales de Atención a la Mujer', 'tipo' => 'departamento', 'activa' => true]);
        app(CodigosPaquete::class)->registrar('madrid', CargaOrganizacion::ENTIDAD, 'MAD-UO-PROV-CIAM', $provisional->id);
        $raiz = UnidadOrganizativa::create(['nombre' => 'Ayuntamiento de Madrid', 'tipo' => 'ayuntamiento', 'activa' => true]);
        $provisional->update(['parent_id' => $raiz->id]);

        $informe = $this->cargarPaqueteMadrid(['organizacion']);

        $avisos = $informe->modulos()[CargaOrganizacion::MODULO]['avisos'];
        $this->assertContains('UO MAD-UO-PROV-CIAM «CIAM - Centros Integrales de Atención a la Mujer»: la cargó una versión anterior del paquete y ya no está en él; no se borra', $avisos);
        $this->assertNotNull(UnidadOrganizativa::find($provisional->id));
    }

    private function uo(string $codigo): UnidadOrganizativa
    {
        $id = app(CodigosPaquete::class)->id('madrid', CargaOrganizacion::ENTIDAD, $codigo);
        $this->assertNotNull($id, "La UO {$codigo} está registrada");

        return UnidadOrganizativa::findOrFail($id);
    }

    /** @return array<string, list<string>> Huella de cada fila de lo que carga el paquete. */
    private function huella(): array
    {
        $huella = [];
        foreach (['centros', 'unidades_organizativas', 'municipio_paquete_codigos'] as $tabla) {
            $huella[$tabla] = array_map(fn (object $fila) => (string) $fila->h, DB::select("select md5(t::text) as h from \"{$tabla}\" t order by 1"));
        }

        return $huella;
    }
}
