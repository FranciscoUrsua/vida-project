<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos de las encuestas de satisfacción en una BD ya sembrada (paso 5, DS-2026-12-10-01).
 * PermisosSeeder y RolesSeeder hacen lo mismo en una BD nueva. adm_sistema diseña la encuesta
 * y gestiona la recogida, pero no imprime ni graba.
 */
return new class extends Migration
{
    private const ROLES = [
        'adm_sistema' => ['encuestas.gestionar_recogida'],
        'supervision' => ['encuestas.grabar', 'encuestas.gestionar_recogida'],
        'intervencion' => ['encuestas.grabar'],
        'tramitacion' => ['encuestas.grabar'],
        'consulta_basica' => ['encuestas.grabar'],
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
