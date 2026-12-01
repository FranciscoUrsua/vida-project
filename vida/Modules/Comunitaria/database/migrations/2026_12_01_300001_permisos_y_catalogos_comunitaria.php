<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Modules\Comunitaria\Database\Seeders\CatalogosComunitariaSeeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos y catálogos de la intervención comunitaria en una BD ya sembrada. PermisosSeeder,
 * RolesSeeder y CatalogosComunitariaSeeder hacen lo mismo en una BD nueva.
 *
 * Permisos (DS-2026-12-01-17): `comunitaria.ver`, `comunitaria.directorio_editar`,
 * `comunitaria.directorio_baja`, `comunitaria.gestionar` y `comunitaria.vinculos_administrar`.
 */
return new class extends Migration
{
    /** Permisos nuevos por rol (su descripción está en PermisosSeeder). */
    private const ROLES = [
        'adm_sistema' => ['comunitaria.ver', 'comunitaria.directorio_editar', 'comunitaria.directorio_baja', 'comunitaria.vinculos_administrar'],
        'supervision' => ['comunitaria.ver', 'comunitaria.directorio_editar', 'comunitaria.gestionar'],
        'intervencion' => ['comunitaria.ver', 'comunitaria.directorio_editar'],
        'tramitacion' => ['comunitaria.ver'],
        'consulta_profesional' => ['comunitaria.ver'],
        'consulta_basica' => ['comunitaria.ver', 'comunitaria.directorio_editar'],
    ];

    /**
     * Carga los catálogos y, si la BD está sembrada, crea y asigna los permisos.
     *
     * @return void
     */
    public function up(): void
    {
        CatalogosComunitariaSeeder::cargar();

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

    /**
     * Quita los permisos (los valores de catálogo se quedan: pueden estar en uso).
     *
     * @return void
     */
    public function down(): void
    {
        DB::table('permissions')->whereIn('name', $this->nuevos())->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Todos los permisos nuevos, sin repetir.
     *
     * @return list<string>
     */
    private function nuevos(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::ROLES))));
    }
};
