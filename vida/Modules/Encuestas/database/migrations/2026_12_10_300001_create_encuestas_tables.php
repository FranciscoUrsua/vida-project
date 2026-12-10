<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Encuestas de satisfacción, paso 2. El anonimato es la regla principal (RN-05 del diseño):
 * - `encuesta_respuestas` e ítems sin marcas de tiempo, sin FK a usuarios, personas, citas ni folios,
 *   con UUID v4 y periodo de año y mes (día 1, con check);
 * - de solo inserción, con trigger, como `cita_eventos` (RN-12: ni siquiera adm_sistema las cambia);
 * - `encuesta_folios` no guarda versión, contexto, quién imprimió o grabó ni cuándo;
 * - la grabación queda como recuento diario por profesional (`encuesta_grabaciones_diarias`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encuesta_versiones', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('numero')->unique();
            $table->string('estado', 20);
            $table->text('notas')->nullable();
            $table->timestamp('publicada_en')->nullable();
            $table->foreignId('publicada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('retirada_en')->nullable();
            // Nulo solo en la versión 1, que crea el sistema
            $table->foreignId('creada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE encuesta_versiones ADD CONSTRAINT encuesta_versiones_estado_check CHECK (estado IN ('borrador', 'publicada', 'retirada'))");
        // RN-02: una sola versión vigente
        DB::statement("CREATE UNIQUE INDEX encuesta_versiones_una_publicada ON encuesta_versiones (estado) WHERE estado = 'publicada'");

        Schema::create('encuesta_preguntas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encuesta_version_id')->constrained('encuesta_versiones')->cascadeOnDelete();
            $table->string('codigo', 60);
            $table->unsignedSmallInteger('orden');
            $table->string('tipo', 20);
            $table->text('texto');
            $table->text('ayuda')->nullable();
            $table->json('opciones')->nullable();
            $table->timestamps();

            $table->unique(['encuesta_version_id', 'codigo']);
        });
        DB::statement("ALTER TABLE encuesta_preguntas ADD CONSTRAINT encuesta_preguntas_tipo_check CHECK (tipo IN ('escala_0_10', 'opcion_unica', 'si_no'))");
        DB::statement("ALTER TABLE encuesta_preguntas ADD CONSTRAINT encuesta_preguntas_codigo_check CHECK (codigo ~ '^[a-z][a-z0-9]*(_[a-z0-9]+)*$')");

        Schema::create('encuesta_folios', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 9)->unique();
            $table->foreignId('centro_id')->constrained('centros');
            $table->date('periodo_impresion');
            $table->string('estado', 20);
            $table->date('periodo_grabacion')->nullable();
            $table->string('motivo_anulacion', 500)->nullable();
            $table->foreignId('anulado_por_id')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['centro_id', 'estado']);
        });
        DB::statement("ALTER TABLE encuesta_folios ADD CONSTRAINT encuesta_folios_estado_check CHECK (estado IN ('pendiente', 'grabado', 'anulado'))");
        DB::statement('ALTER TABLE encuesta_folios ADD CONSTRAINT encuesta_folios_periodos_check CHECK (EXTRACT(DAY FROM periodo_impresion) = 1 AND (periodo_grabacion IS NULL OR EXTRACT(DAY FROM periodo_grabacion) = 1))');

        Schema::create('encuesta_respuestas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('encuesta_version_id')->constrained('encuesta_versiones');
            $table->foreignId('centro_id')->constrained('centros');
            $table->string('canal', 20);
            $table->string('responde', 30);
            $table->foreignId('prestacion_id')->nullable()->constrained('prestaciones');
            $table->foreignId('actividad_id')->nullable()->constrained('actividades');
            $table->date('periodo');

            $table->index(['centro_id', 'periodo']);
        });
        DB::statement("ALTER TABLE encuesta_respuestas ADD CONSTRAINT encuesta_respuestas_canal_check CHECK (canal IN ('autorrelleno', 'papel', 'entrevista'))");
        DB::statement("ALTER TABLE encuesta_respuestas ADD CONSTRAINT encuesta_respuestas_responde_check CHECK (responde IN ('persona_atendida', 'familiar_cuidador'))");
        DB::statement('ALTER TABLE encuesta_respuestas ADD CONSTRAINT encuesta_respuestas_contexto_check CHECK (prestacion_id IS NULL OR actividad_id IS NULL)');
        DB::statement('ALTER TABLE encuesta_respuestas ADD CONSTRAINT encuesta_respuestas_periodo_check CHECK (EXTRACT(DAY FROM periodo) = 1)');

        Schema::create('encuesta_respuesta_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('encuesta_respuesta_id')->constrained('encuesta_respuestas');
            $table->foreignId('encuesta_pregunta_id')->constrained('encuesta_preguntas');
            $table->string('codigo', 60);
            $table->smallInteger('valor_escala')->nullable();
            $table->string('valor_opcion', 60)->nullable();
            $table->boolean('nsnc')->default(false);

            $table->unique(['encuesta_respuesta_id', 'encuesta_pregunta_id']);
        });
        DB::statement('ALTER TABLE encuesta_respuesta_items ADD CONSTRAINT encuesta_respuesta_items_escala_check CHECK (valor_escala IS NULL OR valor_escala BETWEEN 0 AND 10)');
        // Exactamente uno: valor de escala, valor de opción o NS/NC
        DB::statement('ALTER TABLE encuesta_respuesta_items ADD CONSTRAINT encuesta_respuesta_items_un_valor_check CHECK ((valor_escala IS NOT NULL)::int + (valor_opcion IS NOT NULL)::int + nsnc::int = 1)');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION encuesta_respuestas_solo_insercion() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Las respuestas de las encuestas son de solo inserción: no se modifican ni se borran';
            END;
            $$ LANGUAGE plpgsql
        SQL);
        DB::statement('CREATE TRIGGER encuesta_respuestas_inmutable BEFORE UPDATE OR DELETE ON encuesta_respuestas FOR EACH ROW EXECUTE FUNCTION encuesta_respuestas_solo_insercion()');
        DB::statement('CREATE TRIGGER encuesta_respuesta_items_inmutable BEFORE UPDATE OR DELETE ON encuesta_respuesta_items FOR EACH ROW EXECUTE FUNCTION encuesta_respuestas_solo_insercion()');

        Schema::create('encuesta_grabaciones_diarias', function (Blueprint $table) {
            $table->date('fecha');
            $table->foreignId('centro_id')->constrained('centros');
            $table->foreignId('usuario_id')->constrained('users');
            $table->string('canal', 20);
            $table->unsignedInteger('total')->default(0);

            $table->primary(['fecha', 'centro_id', 'usuario_id', 'canal']);
        });

        Schema::create('encuesta_impresiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centro_id')->constrained('centros');
            $table->foreignId('usuario_id')->constrained('users');
            $table->unsignedSmallInteger('cantidad');
            $table->foreignId('prestacion_id')->nullable()->constrained('prestaciones');
            $table->foreignId('actividad_id')->nullable()->constrained('actividades');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['centro_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encuesta_impresiones');
        Schema::dropIfExists('encuesta_grabaciones_diarias');
        Schema::dropIfExists('encuesta_respuesta_items');
        Schema::dropIfExists('encuesta_respuestas');
        DB::statement('DROP FUNCTION IF EXISTS encuesta_respuestas_solo_insercion()');
        Schema::dropIfExists('encuesta_folios');
        Schema::dropIfExists('encuesta_preguntas');
        Schema::dropIfExists('encuesta_versiones');
    }
};
