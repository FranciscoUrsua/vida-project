<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Instrumentos de valoración que recomienda un tipo de plan (RN-PFE-06): recomiendan, no obligan
 * (D3). Un tipo de ficha o de escala una sola vez por tipo de plan, en orden.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipo_plan_fichas_recomendadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_plan_id')->constrained('tipos_plan')->cascadeOnDelete();
            $table->foreignId('tipo_ficha_id')->constrained('tipo_fichas')->restrictOnDelete();
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
            $table->unique(['tipo_plan_id', 'tipo_ficha_id']);
        });

        Schema::create('tipo_plan_escalas_recomendadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_plan_id')->constrained('tipos_plan')->cascadeOnDelete();
            $table->foreignId('tipo_escala_id')->constrained('tipo_escalas')->restrictOnDelete();
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
            $table->unique(['tipo_plan_id', 'tipo_escala_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipo_plan_escalas_recomendadas');
        Schema::dropIfExists('tipo_plan_fichas_recomendadas');
    }
};
