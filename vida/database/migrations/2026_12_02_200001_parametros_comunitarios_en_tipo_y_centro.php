<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Parámetros de la intervención comunitaria como propiedades sobrescribibles del tipo de centro
 * (DS-2026-12-02-01 a 07; RN-04 de Tipo de Centro): el tipo da el valor y el centro lo hereda
 * (null) o lo personaliza. El 30 + 30 por defecto, que era solo del centro, pasa al tipo: un
 * centro con el valor del tipo queda heredando y uno distinto, personalizado, así que el valor
 * efectivo de cada centro no cambia.
 */
return new class extends Migration
{
    /** Columna => valor inicial del tipo (los de Francisco, 2026-12-02). */
    private const PARAMETROS = [
        'duracion_maxima_evento_min' => 240,
        'desplazamiento_maximo_min' => 60,
        'desplazamiento_ida_defecto_min' => 30,
        'desplazamiento_vuelta_defecto_min' => 30,
        'ventana_portada_dias' => 14,
        'duracion_reunion_defecto_min' => 60,
        'duracion_sesion_defecto_min' => 120,
    ];

    /** Los que ya estaban en `centros` como `NOT NULL default 30`. */
    private const YA_EN_CENTROS = ['desplazamiento_ida_defecto_min', 'desplazamiento_vuelta_defecto_min'];

    public function up(): void
    {
        Schema::table('tipos_centro', function (Blueprint $table) {
            foreach (self::PARAMETROS as $columna => $inicial) {
                $table->smallInteger($columna)->default($inicial);
            }
        });

        Schema::table('centros', function (Blueprint $table) {
            foreach (array_keys(self::PARAMETROS) as $columna) {
                if (in_array($columna, self::YA_EN_CENTROS, true)) {
                    $table->smallInteger($columna)->nullable()->default(null)->change();
                } else {
                    $table->smallInteger($columna)->nullable();
                }
            }
        });

        foreach (self::YA_EN_CENTROS as $columna) {
            DB::statement("UPDATE centros SET {$columna} = NULL FROM tipos_centro WHERE tipos_centro.id = centros.tipo_centro_id AND centros.{$columna} = tipos_centro.{$columna}");
        }
    }

    /** Devuelve a cada centro su valor efectivo (el del tipo si heredaba) antes de quitar las columnas del tipo. */
    public function down(): void
    {
        foreach (self::YA_EN_CENTROS as $columna) {
            DB::statement("UPDATE centros SET {$columna} = tipos_centro.{$columna} FROM tipos_centro WHERE tipos_centro.id = centros.tipo_centro_id AND centros.{$columna} IS NULL");
            DB::table('centros')->whereNull($columna)->update([$columna => self::PARAMETROS[$columna]]);
        }

        Schema::table('centros', function (Blueprint $table) {
            foreach (self::YA_EN_CENTROS as $columna) {
                $table->smallInteger($columna)->nullable(false)->default(self::PARAMETROS[$columna])->change();
            }
            $table->dropColumn(array_values(array_diff(array_keys(self::PARAMETROS), self::YA_EN_CENTROS)));
        });

        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->dropColumn(array_keys(self::PARAMETROS));
        });
    }
};
