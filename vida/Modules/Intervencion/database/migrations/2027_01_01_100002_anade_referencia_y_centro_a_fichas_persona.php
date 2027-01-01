<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fichas', function (Blueprint $table): void {
            $table->foreignId('centro_id')->nullable()->after('profesional_id')->constrained('centros')->restrictOnDelete();
            $table->date('fecha_referencia')->nullable()->after('centro_id');
        });
    }

    public function down(): void
    {
        Schema::table('fichas', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('centro_id');
            $table->dropColumn('fecha_referencia');
        });
    }
};
