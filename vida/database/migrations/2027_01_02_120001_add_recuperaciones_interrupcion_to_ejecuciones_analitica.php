<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ejecuciones_exportacion_analitica', function (Blueprint $table): void {
            $table->unsignedSmallInteger('recuperaciones_interrupcion')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('ejecuciones_exportacion_analitica', function (Blueprint $table): void {
            $table->dropColumn('recuperaciones_interrupcion');
        });
    }
};
