<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revelaciones_identidad', function (Blueprint $table): void {
            $table->string('alias', 36)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('revelaciones_identidad')->whereRaw('length(alias) > 20')->exists()) {
            return;
        }

        Schema::table('revelaciones_identidad', function (Blueprint $table): void {
            $table->string('alias', 20)->change();
        });
    }
};
