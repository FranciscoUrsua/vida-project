<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retira el modo de agenda del horario de centro (LHF-06, DS-2026-12-26-04): desde
 * `2026_12_09_100001` lo manda el tipo de centro (`tipos_centro.modo_agenda`) y nada lo lee aquí.
 *
 * Borra sus valores. `down()` recrea la columna con su valor por defecto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('horarios_centro', function (Blueprint $table) {
            $table->dropColumn('modo_agenda');
        });
    }

    public function down(): void
    {
        Schema::table('horarios_centro', function (Blueprint $table) {
            $table->string('modo_agenda')->default('estandar');
        });
    }
};
