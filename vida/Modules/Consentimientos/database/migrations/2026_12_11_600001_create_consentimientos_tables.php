<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Consentimientos (docs/modulo-consentimientos.md §10, con las precisiones del paso 3.2 de las
 * instrucciones). Los textos libres que pueden llevar datos de la persona van cifrados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_consentimiento', function (Blueprint $table) {
            $table->id();
            $table->string('propietario_type');
            $table->unsignedBigInteger('propietario_id');
            $table->string('codigo', 100);
            $table->string('clave_comun', 100)->nullable()->index();
            $table->string('nombre', 200);
            $table->string('naturaleza', 20);
            $table->string('ambito_representacion', 30)->nullable();
            $table->foreignId('tipo_documental_id')->constrained('tipos_documentales');
            $table->unsignedSmallInteger('vigencia_meses')->nullable();
            $table->boolean('vigencia_hasta_cierre_hs')->default(false);
            $table->string('efecto_cambio_otorgante', 30)->default('requiere_renovacion');
            $table->unsignedSmallInteger('dias_gracia')->default(30);
            $table->boolean('exige_escaneo')->default(true);
            $table->boolean('reservado')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['propietario_type', 'propietario_id', 'codigo']);
        });

        DB::statement("ALTER TABLE tipos_consentimiento ADD CONSTRAINT tipos_consentimiento_naturaleza_check CHECK (naturaleza IN ('consentimiento', 'autorizacion', 'informacion'))");
        DB::statement("ALTER TABLE tipos_consentimiento ADD CONSTRAINT tipos_consentimiento_escaneo_check CHECK (exige_escaneo OR naturaleza = 'informacion')");
        DB::statement('ALTER TABLE tipos_consentimiento ADD CONSTRAINT tipos_consentimiento_vigencia_check CHECK (NOT (vigencia_hasta_cierre_hs AND vigencia_meses IS NOT NULL))');

        Schema::create('consentimiento_versiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_consentimiento_id')->constrained('tipos_consentimiento')->cascadeOnDelete();
            $table->unsignedInteger('numero');
            $table->text('texto');
            $table->string('estado', 20)->default('borrador');
            $table->boolean('validada')->default(false);
            $table->boolean('exige_renovar')->default(false);
            $table->timestamp('publicada_at')->nullable();
            $table->foreignId('publicada_por_id')->nullable()->constrained('users');
            $table->timestamp('retirada_at')->nullable();
            $table->foreignId('creada_por_id')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['tipo_consentimiento_id', 'numero']);
        });

        DB::statement("CREATE UNIQUE INDEX consentimiento_versiones_una_publicada ON consentimiento_versiones (tipo_consentimiento_id) WHERE estado = 'publicada'");

        Schema::create('consentimiento_apartados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('consentimiento_versiones')->cascadeOnDelete();
            $table->string('codigo', 60);
            $table->text('texto');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();

            $table->unique(['version_id', 'codigo']);
        });

        Schema::create('consentimiento_reglas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_consentimiento_id')->constrained('tipos_consentimiento')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->jsonb('condicion');
            $table->string('otorgante', 40);
            $table->boolean('firma_persona')->default(false);
            $table->timestamps();
        });

        Schema::create('consentimiento_vias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_consentimiento_id')->constrained('tipos_consentimiento')->cascadeOnDelete();
            $table->string('via', 40);
            // Null en la resolución judicial: firma quien designe la resolución (hueco libre)
            $table->string('otorgante', 40)->nullable();
            $table->timestamps();

            $table->unique(['tipo_consentimiento_id', 'via']);
        });

        Schema::create('consentimientos', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('codigo_hoja', 9)->nullable()->index();
            $table->foreignId('tipo_consentimiento_id')->constrained('tipos_consentimiento');
            $table->foreignId('version_id')->nullable()->constrained('consentimiento_versiones');
            $table->foreignId('titular_id')->constrained('ciudadanos');
            $table->string('estado', 30);
            $table->string('via', 40)->nullable();
            $table->boolean('reservado')->default(false);
            $table->date('fecha_firma')->nullable();
            $table->date('vigente_desde')->nullable();
            $table->date('vigente_hasta')->nullable();
            $table->date('pendiente_hasta')->nullable();
            $table->foreignId('revisado_por')->nullable()->constrained('users');
            $table->timestamp('revisado_at')->nullable();
            $table->timestamp('revocado_at')->nullable();
            $table->foreignId('revocado_por')->nullable()->constrained('users');
            $table->text('motivo_revocacion')->nullable()->comment('Cifrado');
            $table->timestamp('anulado_at')->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users');
            $table->text('motivo_anulacion')->nullable()->comment('Cifrado');
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->index(['titular_id', 'tipo_consentimiento_id', 'estado']);
        });

        DB::statement("ALTER TABLE consentimientos ADD CONSTRAINT consentimientos_estado_check CHECK (estado IN ('pendiente_firma', 'pendiente_revision', 'otorgado', 'denegado', 'revocado', 'caducado', 'anulado'))");

        Schema::create('consentimiento_resultados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consentimiento_id')->constrained('consentimientos');
            $table->foreignId('apartado_id')->nullable()->constrained('consentimiento_apartados');
            $table->boolean('otorgado');
            $table->timestamps();

            $table->unique(['consentimiento_id', 'apartado_id']);
        });

        DB::statement('CREATE UNIQUE INDEX consentimiento_resultados_uno_sin_apartado ON consentimiento_resultados (consentimiento_id) WHERE apartado_id IS NULL');

        Schema::create('consentimiento_otorgantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consentimiento_id')->constrained('consentimientos');
            $table->string('rol_otorgante', 40);
            $table->foreignId('ciudadano_id')->nullable()->constrained('ciudadanos');
            $table->string('entidad', 200)->nullable();
            $table->foreignId('relacion_id')->nullable()->constrained('ciudadano_relaciones');
            $table->boolean('firmo')->nullable();
            $table->text('datos_informado')->nullable()->comment('Cifrado: fecha y medio con que se informó al otro progenitor (art. 156)');
            $table->timestamps();
        });

        Schema::create('consentimiento_documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consentimiento_id')->constrained('consentimientos');
            $table->foreignId('documento_id')->constrained('documentos');
            $table->string('rol', 20);
            $table->timestamps();

            $table->unique(['consentimiento_id', 'documento_id', 'rol']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consentimiento_documentos');
        Schema::dropIfExists('consentimiento_otorgantes');
        Schema::dropIfExists('consentimiento_resultados');
        Schema::dropIfExists('consentimientos');
        Schema::dropIfExists('consentimiento_vias');
        Schema::dropIfExists('consentimiento_reglas');
        Schema::dropIfExists('consentimiento_apartados');
        Schema::dropIfExists('consentimiento_versiones');
        Schema::dropIfExists('tipos_consentimiento');
    }
};
