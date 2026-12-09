<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de los avisos de VIDA (módulo Comunicaciones, P9 del cierre de la 1.0). Del correo real no
 * se guarda nunca el cuerpo ni tokens; de los simulados, el texto, que se purga a los 30 días.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('envios_aviso', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 60);
            $table->string('canal', 20)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('referencia')->nullable();
            $table->string('estado', 20);
            $table->text('texto')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('enviado_en')->nullable();
            $table->timestamps();

            $table->index(['estado', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('envios_aviso');
    }
};
