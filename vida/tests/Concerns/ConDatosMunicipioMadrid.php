<?php

namespace Tests\Concerns;

use Database\Seeders\Municipios\Madrid\CatalogoTiposCentroSeeder;
use Database\Seeders\Municipios\MadridSeeder;
use Database\Seeders\UnidadOrganizativaRaizSeeder;
use Modules\Centro\Database\Seeders\TiposCentroSeeder;
use Modules\Organizacion\Database\Seeders\DistritosSeeder;
use Modules\Organizacion\Database\Seeders\UnidadesTerritorialesSeeder;

/**
 * Datos de Madrid para los tests que los necesitan: una base migrada ya no los trae
 * (separación del municipio, tarea 1.2). En la fase 2, con el cargador del paquete.
 */
trait ConDatosMunicipioMadrid
{
    /** Solo los 21 distritos de Madrid: para los tests que montan sus propios barrios y secciones. */
    protected function cargarDistritosMadrid(): void
    {
        $this->seed(DistritosSeeder::class);
    }

    /** La UO raíz y los 13 tipos de centro de Madrid: para los seeders que los necesitan (planes, prestaciones). */
    protected function cargarTiposCentroMadrid(): void
    {
        $this->seed([UnidadOrganizativaRaizSeeder::class, CatalogoTiposCentroSeeder::class, TiposCentroSeeder::class]);
    }

    /** Distritos, barrios y secciones censales de Madrid. */
    protected function cargarTerritorioMadrid(): void
    {
        $this->seed([DistritosSeeder::class, UnidadesTerritorialesSeeder::class]);
    }

    /** Todo lo de Madrid; antes, lo general (`DatosInicialesSeeder` o lo que el test necesite). */
    protected function cargarMunicipioMadrid(): void
    {
        $this->seed(MadridSeeder::class);
    }
}
