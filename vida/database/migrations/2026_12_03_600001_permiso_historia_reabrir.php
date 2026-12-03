<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * `historia.reabrir` para el rol `intervencion` (B19, DS-2026-12-03-05) en una BD ya
 * sembrada; PermisosSeeder y RolesSeeder hacen lo mismo en una BD nueva. `historia.cerrar`
 * ya existía y deja de cubrir la reapertura.
 */
return new class extends Migration
{
    private const PERMISO = 'historia.reabrir';

    public function up(): void
    {
        if (DB::table('roles')->doesntExist()) {
            return; // BD sin sembrar (tests): lo hacen los seeders
        }

        DB::table('permissions')->insertOrIgnore([
            'name' => self::PERMISO,
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rolId = DB::table('roles')->where('name', 'intervencion')->value('id');
        $permisoId = DB::table('permissions')->where('name', self::PERMISO)->value('id');
        if ($rolId !== null && $permisoId !== null) {
            DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $rolId, 'permission_id' => $permisoId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', self::PERMISO)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
