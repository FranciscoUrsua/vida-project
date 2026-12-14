<?php

namespace Modules\Organizacion\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Lo general del módulo Organizacion: las claves de configuración y los colectivos protegidos.
 * El SAMUR Social y el territorio son del paquete de Madrid (`database/municipios/madrid/`).
 */
class OrganizacionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ConfiguracionSeeder::class,
            ColectivosProtegidosSeeder::class,
        ]);
    }
}
