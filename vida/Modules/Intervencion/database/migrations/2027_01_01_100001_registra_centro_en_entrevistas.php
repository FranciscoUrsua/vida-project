<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entrevistas', function (Blueprint $table): void {
            $table->foreignId('centro_id')->nullable()->after('profesional_id')->constrained('centros')->restrictOnDelete();
            $table->string('atribucion_centro', 24)->default('desconocida')->after('centro_id');
        });

        DB::statement("ALTER TABLE entrevistas ADD CONSTRAINT entrevistas_atribucion_centro_check CHECK (atribucion_centro IN ('registrada', 'reconstruida_fiable', 'desconocida'))");
        DB::statement("UPDATE entrevistas AS e SET centro_id = c.centro_id, atribucion_centro = 'reconstruida_fiable' FROM citas AS c WHERE c.id = e.cita_id AND e.centro_id IS NULL");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE entrevistas DROP CONSTRAINT IF EXISTS entrevistas_atribucion_centro_check');
        Schema::table('entrevistas', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('centro_id');
            $table->dropColumn('atribucion_centro');
        });
    }
};
