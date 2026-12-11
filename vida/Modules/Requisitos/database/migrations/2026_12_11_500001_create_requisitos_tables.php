<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Motor de requisitos de acción (docs/modulo-consentimientos.md §7 y §10).
 *
 * `requisito_justificaciones` es de solo inserción, con trigger como las respuestas de las
 * encuestas: una justificación queda como se escribió (principio 4.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requisitos_accion', function (Blueprint $table) {
            $table->id();
            $table->string('accion', 40);
            $table->string('ambito_tipo', 20);
            $table->unsignedBigInteger('ambito_id')->nullable();
            $table->jsonb('condicion')->nullable();
            $table->string('tipo_requisito', 60);
            $table->jsonb('parametros')->default('{}');
            $table->string('nivel', 20);
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['accion', 'activo']);
        });

        DB::statement("ALTER TABLE requisitos_accion ADD CONSTRAINT requisitos_accion_nivel_check CHECK (nivel IN ('bloqueante', 'salvable', 'aviso'))");
        DB::statement("ALTER TABLE requisitos_accion ADD CONSTRAINT requisitos_accion_ambito_check CHECK ((ambito_tipo = 'global') = (ambito_id IS NULL))");

        Schema::create('requisito_justificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisito_accion_id')->constrained('requisitos_accion');
            $table->string('accion', 40);
            $table->foreignId('ciudadano_id')->constrained('ciudadanos');
            $table->nullableMorphs('sujeto');
            $table->text('texto')->comment('Cifrado');
            $table->foreignId('usuario_id')->constrained('users');
            $table->foreignId('centro_id')->constrained('centros');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ciudadano_id', 'created_at']);
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION requisito_justificaciones_solo_insercion() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Las justificaciones de requisitos son de solo inserción: no se modifican ni se borran';
            END;
            $$ LANGUAGE plpgsql
        SQL);
        DB::statement('CREATE TRIGGER requisito_justificaciones_inmutable BEFORE UPDATE OR DELETE ON requisito_justificaciones FOR EACH ROW EXECUTE FUNCTION requisito_justificaciones_solo_insercion()');
    }

    public function down(): void
    {
        Schema::dropIfExists('requisito_justificaciones');
        DB::unprepared('DROP FUNCTION IF EXISTS requisito_justificaciones_solo_insercion()');
        Schema::dropIfExists('requisitos_accion');
    }
};
