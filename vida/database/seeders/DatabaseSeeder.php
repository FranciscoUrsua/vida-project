<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SoloFueraDeProduccion;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use SoloFueraDeProduccion;

    public function run(): void
    {
        $this->call(DatosInicialesSeeder::class);
    }
}
