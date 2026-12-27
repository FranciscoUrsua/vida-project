<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aprobación independiente de roles (Usuarios y permisos §2.8; DS-2026-12-27-01, 02 y 04).
 *
 * Solo añade tablas. Las solicitudes pendientes anteriores no tienen revisión: no se inventa su
 * origen ni su ámbito, hay que reformularlas para que se puedan resolver.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Fuera de `usuario_uo` a propósito: allí cualquier fila sin cerrar ya da ámbito
        Schema::create('ampliaciones_adscripcion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('unidad_organizativa_id')->constrained('unidades_organizativas')->restrictOnDelete();
            $table->string('tipo_vinculo', 20);
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->foreignId('solicitada_por')->constrained('users')->restrictOnDelete();
            $table->string('estado', 20)->default('pendiente')->comment('pendiente, activada o retirada');
            $table->foreignId('usuario_uo_id')->nullable()->constrained('usuario_uo')->restrictOnDelete()
                ->comment('Adscripción creada al aprobarla');
            $table->timestamps();
            $table->index(['estado', 'usuario_id']);
        });

        Schema::create('aprobacion_revisiones', function (Blueprint $table) {
            $table->id();
            $table->morphs('solicitud');
            $table->unsignedSmallInteger('numero');
            $table->foreignId('autor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('uo_origen_id')->nullable()->constrained('unidades_organizativas')->restrictOnDelete()
                ->comment('UO desde la que asigna el autor');
            $table->json('ambito')->comment('UO del destinatario al formularla');
            $table->text('motivo')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['solicitud_type', 'solicitud_id', 'numero']);
        });

        Schema::create('aprobacion_resoluciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revision_id')->constrained('aprobacion_revisiones')->restrictOnDelete();
            $table->foreignId('unidad_organizativa_id')->nullable()->constrained('unidades_organizativas')->restrictOnDelete()
                ->comment('Sin valor si el destinatario no tiene adscripciones');
            $table->foreignId('resolutor_id')->constrained('users')->restrictOnDelete();
            $table->string('base', 20)->comment('conjunto, centro o respaldo');
            $table->boolean('aprobada');
            $table->text('motivo')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aprobacion_resoluciones');
        Schema::dropIfExists('aprobacion_revisiones');
        Schema::dropIfExists('ampliaciones_adscripcion');
    }
};
