<?php

namespace Modules\Organizacion\Database\Seeders;

/**
 * Datos de ejemplo basados en la estructura del Ayuntamiento de Madrid.
 * Deben adaptarse a la organización que despliega VIDA 360.
 */

use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Database\Seeder;
use Modules\Organizacion\Models\Distrito;

/**
 * Seeder de los 21 distritos del municipio de Madrid.
 *
 * Datos basados en el Reglamento Orgánico 6/2021 del Ayuntamiento de Madrid, en
 * `territorio/distritos.csv` del paquete. Las coordenadas son aproximadas (centroides).
 */
class DistritosSeeder extends Seeder
{
    /**
     * Crea los 21 distritos de Madrid si no existen.
     *
     * @return void
     */
    public function run(): void
    {
        $distritos = PaqueteMunicipal::porSlug('madrid')->csv('territorio/distritos.csv', ';');
        foreach ($distritos as $datos) {
            Distrito::firstOrCreate(
                ['codigo' => $datos['codigo']],
                [...$datos, 'latitud' => (float) $datos['latitud'], 'longitud' => (float) $datos['longitud'], 'activo' => true]
            );
        }

        $this->command?->info('✓ '.count($distritos).' distritos de Madrid creados.');
    }
}
