<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permite entradas de auditoría sin modelo auditado (L5 de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md): un intento de inicio de sesión
 * con un identificador que no existe no tiene usuario ni modelo. El resto de eventos de
 * autenticación y los cambios de permisos de un rol sí lo llevan.
 */
return new class extends Migration
{
    /**
     * Hace opcionales las columnas del modelo auditado.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('audits', function (Blueprint $table): void {
            $table->string('auditable_type')->nullable()->change();
            $table->unsignedBigInteger('auditable_id')->nullable()->change();
        });
    }

    /**
     * Vuelve a exigirlas (falla si ya hay entradas sin modelo).
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('audits', function (Blueprint $table): void {
            $table->string('auditable_type')->nullable(false)->change();
            $table->unsignedBigInteger('auditable_id')->nullable(false)->change();
        });
    }
};
