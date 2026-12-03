<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial inmutable de la protección especial de una persona (B11 de los bloqueantes de la
 * 1.0): cada marca o desmarca es una fila nueva con su motivo (cifrado) y quién lo hizo
 * (principio 4.2). El estado vigente sigue en `ciudadanos.colectivo_extra_protegido`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('protecciones_ciudadano', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ciudadano_id')->constrained('ciudadanos');
            $table->string('accion', 10);
            $table->text('motivo');
            $table->foreignId('usuario_id')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['ciudadano_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('protecciones_ciudadano');
    }
};
