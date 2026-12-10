<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Encuestas de satisfacción, paso 1: opción «usa las encuestas de satisfacción de VIDA», solo del
 * tipo (RN-04 del diseño). Ningún tipo la tiene al principio; en staging la activa el seeder de
 * demo, no una migración (paso 8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->boolean('usa_encuestas_satisfaccion')->default(false);
        });
        DB::table('tipos_centro')->update(['usa_encuestas_satisfaccion' => false]);
    }

    public function down(): void
    {
        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->dropColumn('usa_encuestas_satisfaccion');
        });
    }
};
