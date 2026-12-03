<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Centro\Services\TipoCentro\TiposSlotEnUso;

/**
 * Fase 5 de los bloqueantes de la 1.0 (B8 y B17 según DS-2026-12-03-07 y 11):
 * - el tipo de centro fija la duración de la cita, el porcentaje de reserva de urgencias y el
 *   tipo de slot con que se genera la rejilla de citas;
 * - y elige los tipos de slot que pueden usar sus centros (los de los ajustes de la supervisión).
 *
 * Datos: la rejilla toma «Entrevista» (30 min, 20 %, los valores con que se generaba hasta hoy) y
 * cada tipo recibe los tipos de slot que usaban los horarios de sus centros. En staging, el 3 dic
 * 2026: 14 tipos de centro con tipo de slot de citas y 10 filas de tipos de slot (CIAM y CSS).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->unsignedSmallInteger('duracion_cita_min')->default(30);
            $table->unsignedTinyInteger('porcentaje_urgencias')->default(20);
            $table->foreignId('tipo_slot_citas_id')->nullable()->constrained('tipos_slot')->nullOnDelete();
        });

        Schema::create('tipo_centro_tipo_slot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_centro_id')->constrained('tipos_centro')->cascadeOnDelete();
            $table->foreignId('tipo_slot_id')->constrained('tipos_slot')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['tipo_centro_id', 'tipo_slot_id']);
        });

        $entrevista = DB::table('tipos_slot')->where('nombre', 'Entrevista')->first();
        if ($entrevista !== null) {
            DB::table('tipos_centro')->update([
                'tipo_slot_citas_id' => $entrevista->id,
                'duracion_cita_min' => $entrevista->duracion_minutos,
                'porcentaje_urgencias' => $entrevista->porcentaje_urgencias,
            ]);
        }

        app(TiposSlotEnUso::class)->asignar();
    }

    public function down(): void
    {
        Schema::dropIfExists('tipo_centro_tipo_slot');
        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tipo_slot_citas_id');
            $table->dropColumn(['duracion_cita_min', 'porcentaje_urgencias']);
        });
    }
};
