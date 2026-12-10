<?php

use Illuminate\Database\Migrations\Migration;
use Modules\Encuestas\Database\Seeders\EncuestaVersionInicialSeeder;

/**
 * Versión 1 de la encuesta (§3.2 del diseño) en todos los entornos con el despliegue. El seeder es
 * idempotente y también lo llama DatosInicialesSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new EncuestaVersionInicialSeeder)->run();
    }

    public function down(): void
    {
        // Sin vuelta atrás: la versión 1 la borra la migración de las tablas
    }
};
