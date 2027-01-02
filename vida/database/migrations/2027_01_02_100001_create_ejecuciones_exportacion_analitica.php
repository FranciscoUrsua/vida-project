<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ejecuciones_exportacion_analitica', function (Blueprint $table): void {
            $table->id();
            $table->uuid('identificador')->unique();
            $table->foreignId('perfil_version_id')->constrained('perfil_exportacion_versiones')->restrictOnDelete();
            $table->foreignId('solicitante_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_servicio_id')->constrained('users')->restrictOnDelete();
            $table->string('estado', 32)->default('pendiente')->index();
            $table->string('tipo_ambito', 16);
            $table->json('unidades_organizativas');
            $table->timestampTz('desde')->nullable();
            $table->timestampTz('hasta')->nullable();
            $table->timestampTz('corte')->nullable();
            $table->string('codigo_resultado', 64)->nullable();
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->timestampTz('iniciada_en')->nullable();
            $table->timestampTz('finalizada_en')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ejecuciones_exportacion_analitica');
    }
};
