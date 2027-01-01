<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestaciones_persona', function (Blueprint $table): void {
            $table->foreignId('centro_prestador_id')->nullable()->after('prestacion_id')->constrained('centros')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('prestaciones_persona', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('centro_prestador_id');
        });
    }
};
