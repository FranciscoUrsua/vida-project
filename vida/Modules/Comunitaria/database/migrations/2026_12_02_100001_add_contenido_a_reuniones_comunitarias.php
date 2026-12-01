<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contenido de la reunión comunitaria (petición del desarrollador del 1 dic 2026,
 * DS-2026-12-01-19): objetivos y orden del día, que se preparan al programarla, y acta, que se
 * registra al cerrarla. Texto libre, sin datos de ciudadanos (RN-14). Aditiva.
 */
return new class extends Migration
{
    /**
     * Añade los tres campos.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('reuniones_comunitarias', function (Blueprint $table) {
            $table->text('objetivos')->nullable()->after('vinculo_comunitario_id');
            $table->text('orden_del_dia')->nullable()->after('objetivos');
            $table->text('acta')->nullable()->after('acuerdos');
        });
    }

    /**
     * Retira los tres campos.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('reuniones_comunitarias', function (Blueprint $table) {
            $table->dropColumn(['objetivos', 'orden_del_dia', 'acta']);
        });
    }
};
