<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sigla o nombre corto del tipo de plan, con el que lo nombran las pantallas (DS-2026-12-15-02). Los
 * tipos existentes quedan sin ella y muestran su nombre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_plan', function (Blueprint $table) {
            $table->string('sigla', 30)->nullable()->after('nombre');
        });
    }

    public function down(): void
    {
        Schema::table('tipos_plan', function (Blueprint $table) {
            $table->dropColumn('sigla');
        });
    }
};
