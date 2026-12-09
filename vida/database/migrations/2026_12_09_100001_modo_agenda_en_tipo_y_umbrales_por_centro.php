<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Organizacion\Services\ConfiguracionService;

/**
 * Cierre de la 1.0, P1 (DS-2026-12-09-07 y 08): el modo de agenda pasa al tipo de centro (el tipo
 * manda; el de `horarios_centro` deja de leerse) y los umbrales del panel de supervisión pasan a
 * cada centro, con el valor global como defecto (null en el centro = el global).
 *
 * Datos: todos los tipos toman el modo global anterior (`organizacion_configuracion.modo_agenda`),
 * que deja de existir. En staging, el 9 dic 2026: 14 tipos de centro, modo global `estandar`
 * (el mismo que los 3 horarios vigentes).
 */
return new class extends Migration
{
    public function up(): void
    {
        $modo = DB::table('organizacion_configuracion')->where('clave', 'modo_agenda')->value('valor');
        $modo = in_array($modo, ['basico', 'estandar', 'avanzado'], true) ? $modo : 'estandar';

        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->string('modo_agenda', 20)->default('estandar');
        });
        DB::table('tipos_centro')->update(['modo_agenda' => $modo]);

        Schema::table('centros', function (Blueprint $table) {
            $table->decimal('umbral_ratio_carga', 5, 1)->nullable();
            $table->unsignedSmallInteger('umbral_espera_dias')->nullable();
        });

        DB::table('organizacion_configuracion')->where('clave', 'modo_agenda')->delete();
        app(ConfiguracionService::class)->limpiarCache();
    }

    public function down(): void
    {
        $modo = DB::table('tipos_centro')->value('modo_agenda') ?? 'estandar';
        DB::table('organizacion_configuracion')->updateOrInsert(['clave' => 'modo_agenda'], ['valor' => $modo]);

        Schema::table('centros', function (Blueprint $table) {
            $table->dropColumn(['umbral_ratio_carga', 'umbral_espera_dias']);
        });
        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->dropColumn('modo_agenda');
        });
    }
};
