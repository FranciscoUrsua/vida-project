<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Retira la tabla `apuntes` del stub de marzo (DS-2026-12-29-01). Los apuntes reales están en
 * `plan_apuntes`, que no se toca.
 *
 * Solo se borra si no tiene ninguna fila, contando las dadas de baja, y nada depende de ella.
 * El recuento y el borrado van en la misma transacción con la tabla bloqueada, para que nadie
 * escriba entre los dos. Si no se cumple, la migración falla y todo queda como estaba.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('apuntes')) {
            return;
        }

        DB::transaction(function (): void {
            DB::statement('LOCK TABLE apuntes IN ACCESS EXCLUSIVE MODE');

            $filas = DB::table('apuntes')->count();
            if ($filas > 0) {
                throw new RuntimeException("La tabla heredada «apuntes» tiene {$filas} filas (contando las dadas de baja): no se retira. Hay que revisarlas antes (DS-2026-12-29-01).");
            }

            $dependencias = $this->dependencias();
            if ($dependencias !== []) {
                throw new RuntimeException('La tabla heredada «apuntes» no se retira porque dependen de ella: '.implode(', ', $dependencias).' (DS-2026-12-29-01).');
            }

            // RESTRICT: si quedara otra dependencia no prevista, PostgreSQL rechaza el borrado
            DB::statement('DROP TABLE apuntes RESTRICT');
        });
    }

    /** Recrea la estructura vacía original (2026_03_11_153336). */
    public function down(): void
    {
        if (Schema::hasTable('apuntes')) {
            return;
        }

        Schema::create('apuntes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('historia_social_id')
                ->constrained('historias_sociales')
                ->onDelete('restrict');
            $table->foreignId('profesional_id')
                ->constrained('users')
                ->onDelete('restrict');
            $table->string('tipo', 50)
                ->comment('Tipo de apunte: valoracion, seguimiento, anotacion, entrevista, gestion, informe, derivacion');
            $table->boolean('privada')
                ->default(false)
                ->comment('Si true, solo el autor tiene acceso. Precedencia absoluta sobre cualquier rol.');
            $table->timestamps();
            $table->softDeletes();
            $table->index('profesional_id');
            $table->index(['historia_social_id', 'privada']);
        });
    }

    /**
     * Claves foráneas de otras tablas y vistas que apuntan a `apuntes`.
     *
     * @return list<string>
     */
    private function dependencias(): array
    {
        $filas = DB::select(<<<'SQL'
            SELECT 'clave foránea ' || conname || ' de ' || conrelid::regclass::text AS dependencia
            FROM pg_constraint
            WHERE contype = 'f' AND confrelid = 'apuntes'::regclass AND conrelid <> confrelid
            UNION
            SELECT 'vista ' || r.ev_class::regclass::text
            FROM pg_depend d
            JOIN pg_rewrite r ON r.oid = d.objid
            WHERE d.classid = 'pg_rewrite'::regclass
              AND d.refclassid = 'pg_class'::regclass
              AND d.refobjid = 'apuntes'::regclass
              AND r.ev_class <> d.refobjid
            ORDER BY 1
            SQL);

        return array_column($filas, 'dependencia');
    }
};
