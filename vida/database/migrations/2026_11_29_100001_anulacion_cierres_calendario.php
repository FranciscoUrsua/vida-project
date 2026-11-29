<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anulación de cierres de calendario futuros (fase 4 de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md, decisión 0.8 bis): un cierre no se
 * borra, se anula con fecha y autor. Solo añade columnas; no toca ninguna fila.
 */
return new class extends Migration
{
    /**
     * Añade la fecha y el autor de la anulación.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('cierres_calendario', function (Blueprint $table): void {
            $table->timestamp('anulado_en')->nullable();
            $table->foreignId('anulado_por_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Retira las columnas de la anulación.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('cierres_calendario', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('anulado_por_id');
            $table->dropColumn('anulado_en');
        });
    }
};
