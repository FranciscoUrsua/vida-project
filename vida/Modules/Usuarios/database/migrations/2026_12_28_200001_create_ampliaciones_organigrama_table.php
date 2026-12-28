<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ampliaciones de ámbito por mover una UO, pendientes de aprobación (Usuarios y permisos §2.8,
 * decisión del 28 dic 2026). Solo añade la tabla: los movimientos anteriores no se revisan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ampliaciones_organigrama', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('unidad_organizativa_id')->constrained('unidades_organizativas')->restrictOnDelete()
                ->comment('UO movida que entra en el ámbito');
            $table->json('uo_conservadas')->comment('UO que ya tenía, movidas después dentro de la pendiente');
            $table->foreignId('solicitada_por')->nullable()->constrained('users')->restrictOnDelete()
                ->comment('Quien movió la UO');
            $table->string('estado', 20)->default('pendiente')->comment('pendiente, activada o sin_efecto');
            $table->timestamps();
        });

        DB::statement("CREATE UNIQUE INDEX ampliaciones_organigrama_una_pendiente ON ampliaciones_organigrama (usuario_id, unidad_organizativa_id) WHERE estado = 'pendiente'");
    }

    public function down(): void
    {
        Schema::dropIfExists('ampliaciones_organigrama');
    }
};
