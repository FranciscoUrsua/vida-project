<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 de los bloqueantes de la 1.0: cambio obligatorio de la contraseña asignada por otro.
 * Los usuarios existentes quedan sin marcar (no se toca ninguna fila: valor por defecto).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('debe_cambiar_contrasena')->default(false)->after('primer_acceso');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('debe_cambiar_contrasena');
        });
    }
};
