<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscripciones_sesion', function (Blueprint $table): void {
            $table->string('asistencia', 16)->nullable()->after('estado');
            $table->foreignId('asistencia_registrada_por_id')->nullable()->after('asistencia')->constrained('users')->restrictOnDelete();
            $table->timestamp('asistencia_registrada_en')->nullable()->after('asistencia_registrada_por_id');
        });

        DB::statement("ALTER TABLE inscripciones_sesion ADD CONSTRAINT inscripciones_sesion_asistencia_check CHECK (asistencia IS NULL OR asistencia IN ('asistio', 'no_asistio', 'desconocida'))");
        DB::statement('ALTER TABLE inscripciones_sesion ADD CONSTRAINT inscripciones_sesion_asistencia_registro_check CHECK ((asistencia IS NULL AND asistencia_registrada_por_id IS NULL AND asistencia_registrada_en IS NULL) OR (asistencia IS NOT NULL AND asistencia_registrada_por_id IS NOT NULL AND asistencia_registrada_en IS NOT NULL))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE inscripciones_sesion DROP CONSTRAINT IF EXISTS inscripciones_sesion_asistencia_registro_check');
        DB::statement('ALTER TABLE inscripciones_sesion DROP CONSTRAINT IF EXISTS inscripciones_sesion_asistencia_check');
        Schema::table('inscripciones_sesion', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('asistencia_registrada_por_id');
            $table->dropColumn(['asistencia', 'asistencia_registrada_en']);
        });
    }
};
