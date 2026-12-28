<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Si al abrir un plan del tipo se propone marcar la protección especial de la persona
 * (DS-2026-12-27-06). Los tipos existentes quedan sin la propuesta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_plan', function (Blueprint $table) {
            $table->boolean('propone_proteccion')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('tipos_plan', function (Blueprint $table) {
            $table->dropColumn('propone_proteccion');
        });
    }
};
