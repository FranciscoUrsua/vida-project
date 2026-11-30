<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Da al tipo de relación «Padre/Madre» la implicación funcional `progenitor`.
 *
 * La cabecera de la persona muestra, para un menor, el bloque «Padre, madre o tutor» con sus
 * representantes legales; el código decide por la implicación funcional, nunca por el slug
 * (`ImplicacionFuncional`). Solo cambia el catálogo, y solo si el tipo no tiene ya otra
 * implicación asignada a mano.
 */
return new class extends Migration
{
    /**
     * Asigna la implicación.
     *
     * @return void
     */
    public function up(): void
    {
        DB::table('tipos_relacion')
            ->where('slug', 'padre')
            ->whereNull('implicacion_funcional')
            ->update(['implicacion_funcional' => 'progenitor', 'updated_at' => now()]);
    }

    /**
     * La retira.
     *
     * @return void
     */
    public function down(): void
    {
        DB::table('tipos_relacion')
            ->where('slug', 'padre')
            ->where('implicacion_funcional', 'progenitor')
            ->update(['implicacion_funcional' => null, 'updated_at' => now()]);
    }
};
