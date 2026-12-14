<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de las cargas de paquetes municipales y correspondencia entre los códigos del paquete y
 * los registros (separación del municipio de Madrid, tarea 2.3).
 *
 * `municipio_paquete_codigos` existe porque UO y centros no tienen columna de código: así una UO o
 * un centro que el paquete ya cargó, o que se reconoció por su nombre, se encuentra por su código
 * aunque después lo renombren en el backoffice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('municipio_paquetes', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->index();
            $table->unsignedInteger('version');
            $table->string('usuario', 255)->comment('Nombre del usuario o «consola»');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('modulos')->comment('Módulos cargados en esta ejecución');
            $table->json('resumen')->comment('Informe de la carga: recuentos, distintos del paquete, omitidos y avisos');
            $table->timestamps();
        });

        Schema::create('municipio_paquete_codigos', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50);
            $table->string('entidad', 30)->comment('uo | centro');
            $table->string('codigo', 100)->comment('Código del registro en el paquete');
            $table->unsignedBigInteger('registro_id');
            $table->timestamps();

            $table->unique(['slug', 'entidad', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('municipio_paquete_codigos');
        Schema::dropIfExists('municipio_paquetes');
    }
};
