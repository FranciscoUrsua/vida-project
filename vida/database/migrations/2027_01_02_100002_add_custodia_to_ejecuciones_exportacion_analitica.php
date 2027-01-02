<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ejecuciones_exportacion_analitica', function (Blueprint $table): void {
            $table->uuid('resultado_objeto')->nullable()->unique();
            $table->text('resultado_clave_cifrada')->nullable();
            $table->string('resultado_id_clave_maestra', 32)->nullable();
            $table->char('resultado_sha256', 64)->nullable();
            $table->unsignedBigInteger('resultado_bytes')->nullable();
            $table->timestampTz('resultado_expira_en')->nullable()->index();
            $table->timestampTz('resultado_purgado_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ejecuciones_exportacion_analitica', function (Blueprint $table): void {
            $table->dropUnique(['resultado_objeto']);
            $table->dropIndex(['resultado_expira_en']);
            $table->dropColumn([
                'resultado_objeto', 'resultado_clave_cifrada', 'resultado_id_clave_maestra',
                'resultado_sha256', 'resultado_bytes', 'resultado_expira_en', 'resultado_purgado_en',
            ]);
        });
    }
};
