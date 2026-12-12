<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos de los consentimientos en una BD ya sembrada (paso 5, DS-2026-12-12-01). PermisosSeeder y
 * RolesSeeder hacen lo mismo en una BD nueva. tramitacion no genera (§8 del diseño).
 */
return new class extends Migration
{
    private const ROLES = [
        'adm_sistema' => ['consentimientos.generar', 'consentimientos.revisar', 'consentimientos.anular'],
        'supervision' => ['consentimientos.anular'],
        'intervencion' => ['consentimientos.generar', 'consentimientos.revisar'],
        'consulta_basica' => ['consentimientos.generar'],
    ];

    public function up(): void
    {
        if (DB::table('roles')->doesntExist()) {
            return; // BD sin sembrar (tests): lo hacen los seeders
        }

        foreach ($this->nuevos() as $nombre) {
            DB::table('permissions')->insertOrIgnore(['name' => $nombre, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        }

        foreach (self::ROLES as $rol => $permisos) {
            $rolId = DB::table('roles')->where('name', $rol)->value('id');
            if ($rolId === null) {
                continue;
            }
            foreach (DB::table('permissions')->whereIn('name', $permisos)->pluck('id') as $permisoId) {
                DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $rolId, 'permission_id' => $permisoId]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', $this->nuevos())->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @return list<string> */
    private function nuevos(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::ROLES))));
    }
};
