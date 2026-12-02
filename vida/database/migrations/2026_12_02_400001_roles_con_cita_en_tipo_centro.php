<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Roles que tienen cita en los centros del tipo (DS-2026-12-02-12). Nombres de rol y no
 * una pivote con `roles`: los tipos se crean antes que los roles en seeders y tests, y
 * todo tipo debe nacer con la regla del desarrollador (intervención y consulta profesional).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->jsonb('roles_con_cita')->default(DB::raw("'[\"intervencion\", \"consulta_profesional\"]'::jsonb"));
        });
    }

    public function down(): void
    {
        Schema::table('tipos_centro', function (Blueprint $table) {
            $table->dropColumn('roles_con_cita');
        });
    }
};
