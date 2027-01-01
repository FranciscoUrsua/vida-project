<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unidades_organizativas', function (Blueprint $table): void {
            $table->date('vigente_desde')->nullable()->after('activa');
            $table->date('vigente_hasta')->nullable()->after('vigente_desde');
        });
    }

    public function down(): void
    {
        Schema::table('unidades_organizativas', function (Blueprint $table): void {
            $table->dropColumn(['vigente_desde', 'vigente_hasta']);
        });
    }
};
