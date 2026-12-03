<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajustes de la supervisión al cuadrante (DS-2026-12-03-07 y 11): por profesional y mes, un tipo
 * de slot (descanso, trabajo propio, urgencias…) a una hora y con una duración, los días de la
 * semana indicados. Los huecos que crea un ajuste llevan su id para poder deshacerlo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ajustes_cuadrante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuadrante_mes_id')->constrained('cuadrantes_mes');
            $table->foreignId('usuario_id')->constrained('users');
            $table->foreignId('tipo_slot_id')->constrained('tipos_slot');
            $table->json('dias_semana');
            $table->time('hora_inicio');
            $table->unsignedSmallInteger('duracion_min');
            $table->foreignId('creado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['cuadrante_mes_id', 'usuario_id']);
        });

        Schema::table('slots', function (Blueprint $table) {
            $table->foreignId('ajuste_cuadrante_id')->nullable()->constrained('ajustes_cuadrante')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('slots', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ajuste_cuadrante_id');
        });
        Schema::dropIfExists('ajustes_cuadrante');
    }
};
