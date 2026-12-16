<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Centro desde el que se marcó o retiró la protección (DS-2026-12-16-02): la retira quien la marcó
 * o la dirección de ese centro. Las filas anteriores quedan sin centro y no se rellenan (el
 * historial es inmutable); para ellas sigue valiendo la dirección del centro de la historia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('protecciones_ciudadano', function (Blueprint $table) {
            $table->foreignId('centro_id')->nullable()->after('usuario_id')->constrained('centros');
        });
    }

    public function down(): void
    {
        Schema::table('protecciones_ciudadano', function (Blueprint $table) {
            $table->dropConstrainedForeignId('centro_id');
        });
    }
};
