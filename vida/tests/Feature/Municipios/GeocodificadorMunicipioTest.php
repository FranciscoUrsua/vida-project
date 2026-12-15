<?php

namespace Tests\Feature\Municipios;

use App\Enums\TipoNumeracion;
use App\Enums\TipoNumeroCallejero;
use App\Services\Geocodificacion\Adaptadores\CallejeroLocalGeocodificador;
use App\Services\Geocodificacion\Callejero\TextoBusqueda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Organizacion\Services\ConfiguracionService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El geocodificador del callejero local es del municipio configurado, no de Madrid (separación del
 * municipio de Madrid, tarea 3.4).
 */
class GeocodificadorMunicipioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TF-MUN-20 — Con el municipio Getafe y un portal de su callejero, «…, Getafe» se normaliza con
     * `municipio = Getafe` y «…, Madrid» se rechaza con un mensaje que nombra Getafe.
     * [negativo: con la localidad «madrid» fija en el adaptador, la primera dirección se rechaza]
     */
    #[Test]
    public function tf_mun_20_el_geocodificador_es_del_municipio_configurado(): void
    {
        // Dado el municipio de Getafe, sin paquete cargado (las localidades salen del nombre configurado)
        $configuracion = app(ConfiguracionService::class);
        $configuracion->set('municipio', 'Getafe');
        $configuracion->set('codigo_ine', '28065');
        // y la calle de Toledo 5 en su callejero
        DB::table('callejero_portales')->insert([
            'cod_ndp' => '90000001', 'cod_via' => '900001', 'clase_via' => 'CALLE', 'particula_via' => 'DE',
            'nombre_via' => 'TOLEDO', 'nombre_via_mostrar' => 'TOLEDO', 'nombre_via_busqueda' => TextoBusqueda::normalizar('TOLEDO'),
            'clase_numero' => TipoNumeracion::Numero->value, 'numero' => '5', 'calificador' => null,
            'tipo_numero' => TipoNumeroCallejero::Portal->value, 'codigo_postal' => '28901',
            'distrito_codigo' => '01', 'barrio_codigo' => '011', 'seccion_censal_codigo' => '2806501001',
            'lat' => 40.3083, 'lng' => -3.7327, 'importado_en' => now(),
        ]);
        $geocodificador = app(CallejeroLocalGeocodificador::class);

        // Cuando se normaliza una dirección de Getafe, entonces casa con su portal
        $getafe = $geocodificador->normalizar('Calle de Toledo 5, Getafe');
        $this->assertTrue($getafe->exito, (string) $getafe->errorMensaje);
        $this->assertSame('Getafe', $getafe->municipio);
        $this->assertSame('2806501001', $getafe->seccionCensal);

        // Cuando es de Madrid, entonces queda fuera y el motivo nombra el municipio configurado
        $madrid = $geocodificador->normalizar('Calle de Toledo 5, Madrid');
        $this->assertFalse($madrid->exito);
        $this->assertSame('Fuera del municipio de Getafe (Madrid).', $madrid->errorMensaje);
    }
}
