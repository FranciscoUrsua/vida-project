<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registros_atencion', function (Blueprint $table): void {
            $table->foreignId('centro_id')->nullable()->after('profesional_id')->constrained('centros')->restrictOnDelete();
            $table->string('atribucion_centro', 24)->default('desconocida')->after('centro_id');
        });

        DB::statement("ALTER TABLE registros_atencion ADD CONSTRAINT registros_atencion_atribucion_centro_check CHECK (atribucion_centro IN ('registrada', 'reconstruida_fiable', 'desconocida'))");
        DB::statement("UPDATE registros_atencion AS ra SET centro_id = c.centro_id, atribucion_centro = 'reconstruida_fiable' FROM citas AS c WHERE c.id = ra.cita_id AND ra.centro_id IS NULL");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE registros_atencion DROP CONSTRAINT IF EXISTS registros_atencion_atribucion_centro_check');
        Schema::table('registros_atencion', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('centro_id');
            $table->dropColumn('atribucion_centro');
        });
    }
};
