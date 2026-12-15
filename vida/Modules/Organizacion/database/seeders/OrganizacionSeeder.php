<?php

namespace Modules\Organizacion\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Lo general del módulo Organizacion: las claves de configuración y los colectivos protegidos.
 * Los servicios de emergencia y el territorio son del paquete del municipio (`database/municipios/`).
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
