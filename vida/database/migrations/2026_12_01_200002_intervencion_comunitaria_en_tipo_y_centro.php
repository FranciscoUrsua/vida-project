<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Activación de la intervención comunitaria (paso 2 de sus instrucciones, RN-01).
 *
 * - `tipos_centro.intervencion_comunitaria`: valor del tipo; `true` en el CIAM y `false` en el resto.
 * - `centros.intervencion_comunitaria`: personalización del centro (sobrescribible, RN-04 de
 *   Tipo de Centro); null hereda del tipo, como `protocolo`.
 * - `centros.desplazamiento_ida_defecto_min` / `_vuelta_`: desplazamiento por defecto de las
 *   reuniones y sesiones externas del centro (solo centro), 30 / 30.
 */
return new class extends Migration
{
    /**
     * Añade las columnas y marca el tipo CIAM.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->boolean('intervencion_comunitaria')->default(false);
        });

        Schema::table('centros', function (Blueprint $table) {
            $table->boolean('intervencion_comunitaria')->nullable();
            $table->smallInteger('desplazamiento_ida_defecto_min')->default(30);
            $table->smallInteger('desplazamiento_vuelta_defecto_min')->default(30);
        });

        DB::table('tipos_centro')->where('codigo', 'ciam')->update(['intervencion_comunitaria' => true]);
    }

    /**
     * Quita las columnas.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('centros', function (Blueprint $table) {
            $table->dropColumn(['intervencion_comunitaria', 'desplazamiento_ida_defecto_min', 'desplazamiento_vuelta_defecto_min']);
        });

        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->dropColumn('intervencion_comunitaria');
        });
    }
};
