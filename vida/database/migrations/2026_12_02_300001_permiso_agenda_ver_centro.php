<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Agenda del centro (paso 1 de docs/instrucciones-cli/2026-12-agenda-centro.md): crea
 * `agenda.ver_centro` y lo da a `consulta_basica`, `tramitacion` y `supervision`. Mismo
 * resultado que `PermisosSeeder` y `RolesSeeder`, para las BD ya sembradas.
 */
return new class extends Migration
{
    private const PERMISO = 'agenda.ver_centro';

    private const ROLES = ['consulta_basica', 'tramitacion', 'supervision'];

    public function up(): void
    {
        if (DB::table('roles')->doesntExist()) {
            return; // BD sin sembrar (tests): lo hacen los seeders
        }

        DB::table('permissions')->insertOrIgnore(['name' => self::PERMISO, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        $permisoId = DB::table('permissions')->where('name', self::PERMISO)->where('guard_name', 'web')->value('id');

        foreach (DB::table('roles')->whereIn('name', self::ROLES)->where('guard_name', 'web')->pluck('id') as $rolId) {
            DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $rolId, 'permission_id' => $permisoId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permisoId = DB::table('permissions')->where('name', self::PERMISO)->where('guard_name', 'web')->value('id');
        if ($permisoId === null) {
            return;
        }

        DB::table('role_has_permissions')->where('permission_id', $permisoId)->delete();
        DB::table('model_has_permissions')->where('permission_id', $permisoId)->delete();
        DB::table('permissions')->where('id', $permisoId)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
