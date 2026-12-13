<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Interpretación por sección guardada en el pase (RN-PFE-17, D8) y valoración profesional
 * del pase (cifrada: es una valoración sobre la persona). Nulas en los pases anteriores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pases_escala', function (Blueprint $table) {
            $table->json('interpretaciones_seccion')->nullable();
            $table->text('valoracion_profesional')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pases_escala', function (Blueprint $table) {
            $table->dropColumn(['interpretaciones_seccion', 'valoracion_profesional']);
        });
    }
};
