<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retira los tipos de slot por horario de centro (LHF-05, DS-2026-12-26-04): desde
 * `2026_12_03_500001` están en el tipo de centro (`tipo_centro_tipo_slot`) y nada los lee aquí.
 *
 * Borra sus filas. `down()` recrea la estructura, vacía.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('horario_centro_tipo_slot');
    }

    public function down(): void
    {
        Schema::create('horario_centro_tipo_slot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('horario_centro_id')->constrained('horarios_centro')->cascadeOnDelete();
            $table->foreignId('tipo_slot_id')->constrained('tipos_slot')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['horario_centro_id', 'tipo_slot_id']);
        });
    }
};
