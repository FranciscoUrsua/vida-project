<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Categoría, estado, modalidad y desplazamiento de los eventos de agenda (intervención
 * comunitaria, paso 1.1). Los eventos que ya existen quedan `interna` y `programado`, sin
 * modalidad y con desplazamiento 0: su comportamiento no cambia.
 */
return new class extends Migration
{
    /**
     * Añade las columnas con sus valores por defecto (sirven de relleno de lo existente).
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('eventos_agenda', function (Blueprint $table) {
            $table->string('categoria')->default('interna')->after('tipo_evento');
            $table->string('estado')->default('programado')->after('categoria');
            $table->string('modalidad')->nullable()->after('estado');
            $table->string('ubicacion_externa')->nullable()->after('modalidad');
            $table->smallInteger('desplazamiento_ida_min')->default(0)->after('ubicacion_externa');
            $table->smallInteger('desplazamiento_vuelta_min')->default(0)->after('desplazamiento_ida_min');
            $table->index(['categoria', 'estado']);
        });
    }

    /**
     * Quita las columnas.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('eventos_agenda', function (Blueprint $table) {
            $table->dropIndex(['categoria', 'estado']);
            $table->dropColumn(['categoria', 'estado', 'modalidad', 'ubicacion_externa', 'desplazamiento_ida_min', 'desplazamiento_vuelta_min']);
        });
    }
};
