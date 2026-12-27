<?php

namespace Modules\Intervencion\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Las tres fichas de valoración generales, que enlazan las áreas del encargo (DS-2026-12-14-11). Solo
 * crea las que faltan; va antes de `AreasEncargoSeeder`.
 */
class FichasGeneralesSeeder extends Seeder
{
    public function run(): void
    {
        IntervencionFichaSeeder::crearLasQueFalten();
    }
}
