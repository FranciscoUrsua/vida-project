<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DNI o NIE del profesional, cifrado (B18, DS-2026-12-03-04).
 *
 * Se compara con el titular del certificado con que firma sus informes. Es texto
 * porque guarda el valor cifrado por el cast `encrypted`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profesionales', function (Blueprint $table) {
            $table->text('dni')->nullable()->after('apellido2');
        });
    }

    public function down(): void
    {
        Schema::table('profesionales', function (Blueprint $table) {
            $table->dropColumn('dni');
        });
    }
};
