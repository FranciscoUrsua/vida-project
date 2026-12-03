<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Índice de búsqueda ciego (B15 de los bloqueantes de la 1.0): una fila por huella HMAC de cada
 * palabra normalizada del nombre y los apellidos, de sus prefijos de 3 o más letras y de la fecha
 * de nacimiento. No guarda texto en claro. Lo llena el observer de Ciudadano y `busqueda:reindexar`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ciudadano_tokens_busqueda', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ciudadano_id')->constrained('ciudadanos')->cascadeOnDelete();
            $table->string('campo', 20);
            $table->char('token', 64);
            $table->boolean('completa')->default(false);
            $table->unique(['ciudadano_id', 'campo', 'token']);
            $table->index(['token', 'ciudadano_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ciudadano_tokens_busqueda');
    }
};
