<?php

namespace Database\Seeders\Municipios;

use Database\Seeders\Municipios\Madrid\CatalogoTiposCentroSeeder;
use Database\Seeders\Municipios\Madrid\ConfiguracionMadridSeeder;
use Database\Seeders\UnidadOrganizativaRaizSeeder;
use Illuminate\Database\Seeder;
use Modules\Centro\Database\Seeders\TiposCentroSeeder;
use Modules\Consentimientos\Database\Seeders\TiposConsentimientoCiamSeeder;
use Modules\Intervencion\Database\Seeders\TipoPlanSeeder;
use Modules\Organizacion\Database\Seeders\DistritosSeeder;
use Modules\Organizacion\Database\Seeders\ServiciosEmergenciaSeeder;
use Modules\Organizacion\Database\Seeders\UnidadesTerritorialesSeeder;
use Modules\Prestaciones\Database\Seeders\PrestacionesSeeder;

/**
 * Provisional: los datos de producción de Madrid que hasta ahora cargaba `DatosInicialesSeeder`.
 * Lo sustituye `vida:municipio:cargar madrid` (separación del municipio, tarea 2.4).
 *
 * Nadie lo llama por defecto: se lanza a mano, después de `DatosInicialesSeeder`, con
 * `db:seed --class='Database\Seeders\Municipios\MadridSeeder'`. Corre también en producción.
 * Va en el orden en que `DatosInicialesSeeder` llamaba a cada pieza, y cada una solo crea lo que falta.
 */
class MadridSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ConfiguracionMadridSeeder::class,
            ServiciosEmergenciaSeeder::class,
            DistritosSeeder::class,
            UnidadesTerritorialesSeeder::class,
            // Necesita `nombre_organizacion`
            UnidadOrganizativaRaizSeeder::class,
            CatalogoTiposCentroSeeder::class,
            TiposCentroSeeder::class,
            TipoPlanSeeder::class,
            PrestacionesSeeder::class,
            TiposConsentimientoCiamSeeder::class,
        ]);
    }
}
