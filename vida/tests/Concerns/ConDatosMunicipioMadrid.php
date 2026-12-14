<?php

namespace Tests\Concerns;

use Database\Seeders\Municipios\MadridSeeder;
use Modules\Organizacion\Database\Seeders\DistritosSeeder;
use Modules\Organizacion\Database\Seeders\UnidadesTerritorialesSeeder;

/**
 * Datos de Madrid para los tests que los necesitan: una base migrada ya no los trae
 * (separación del municipio, tarea 1.2). En la fase 2, con el cargador del paquete.
 */
trait ConDatosMunicipioMadrid
{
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
