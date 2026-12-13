<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Documento del plan y periodicidad por defecto configurables por tipo de plan
 * (docs/evolucion-planes-fichas-escalas.md §3 y §4). Los tipos existentes quedan con
 * `referencia` (D2, DS-2026-12-13-02).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_plan', function (Blueprint $table) {
            $table->string('titulo_documento', 120)->nullable();
            $table->string('rotulo_diagnostico', 60)->nullable();
            $table->string('valoraciones_en_documento')->default('referencia');
            $table->string('escalas_en_documento')->default('no');
            $table->string('periodicidad_defecto')->default('trimestral');
        });

        DB::statement("ALTER TABLE tipos_plan ADD CONSTRAINT tipos_plan_valoraciones_documento_check CHECK (valoraciones_en_documento IN ('completo', 'referencia', 'ninguno'))");
        DB::statement("ALTER TABLE tipos_plan ADD CONSTRAINT tipos_plan_escalas_documento_check CHECK (escalas_en_documento IN ('no', 'resultado'))");
        DB::statement("ALTER TABLE tipos_plan ADD CONSTRAINT tipos_plan_periodicidad_defecto_check CHECK (periodicidad_defecto IN ('mensual', 'bimestral', 'trimestral', 'semestral', 'anual'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE tipos_plan DROP CONSTRAINT IF EXISTS tipos_plan_valoraciones_documento_check');
        DB::statement('ALTER TABLE tipos_plan DROP CONSTRAINT IF EXISTS tipos_plan_escalas_documento_check');
        DB::statement('ALTER TABLE tipos_plan DROP CONSTRAINT IF EXISTS tipos_plan_periodicidad_defecto_check');

        Schema::table('tipos_plan', function (Blueprint $table) {
            $table->dropColumn(['titulo_documento', 'rotulo_diagnostico', 'valoraciones_en_documento', 'escalas_en_documento', 'periodicidad_defecto']);
        });
    }
};
