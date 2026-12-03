<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DS-2026-12-03-07: cuando un ajuste de la supervisión (p. ej. un descanso de 30 min) cae sobre
 * parte de un hueco de cita más largo, el resto del hueco pasa a este tipo de slot («tiempo de
 * trabajo personal»). Datos: «Trabajo propio» en todos los tipos de centro, si existe (en staging,
 * el 3 dic 2026, 14 tipos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->foreignId('tipo_slot_resto_id')->nullable()->constrained('tipos_slot')->nullOnDelete();
        });

        $trabajoPropio = DB::table('tipos_slot')->where('nombre', 'Trabajo propio')->value('id');
        if ($trabajoPropio !== null) {
            DB::table('tipos_centro')->update(['tipo_slot_resto_id' => $trabajoPropio]);
        }
    }

    public function down(): void
    {
        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tipo_slot_resto_id');
        });
    }
};
