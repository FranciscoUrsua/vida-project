<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perfiles_exportacion', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 100)->unique();
            $table->string('estado', 32)->default('borrador')->index();
            $table->unsignedInteger('version_actual')->default(0);
            $table->foreignId('sustituido_por_id')->nullable()->constrained('perfiles_exportacion')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('perfil_exportacion_versiones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('perfil_id')->constrained('perfiles_exportacion')->restrictOnDelete();
            $table->unsignedInteger('numero_version');
            $table->json('configuracion');
            $table->foreignId('configurador_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->unique(['perfil_id', 'numero_version']);
        });

        Schema::create('autorizaciones_perfiles_exportacion', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('perfil_version_id')->constrained('perfil_exportacion_versiones')->restrictOnDelete();
            $table->foreignId('autorizador_id')->constrained('users')->restrictOnDelete();
            $table->string('referencia', 200);
            $table->timestamp('created_at');
            $table->unique('perfil_version_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autorizaciones_perfiles_exportacion');
        Schema::dropIfExists('perfil_exportacion_versiones');
        Schema::dropIfExists('perfiles_exportacion');
    }
};
