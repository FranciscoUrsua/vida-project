<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;

/**
 * Cierre de la 1.0, P3 (DS-2026-12-09-07, 08 y 09): `adm_sistema` deja de leer el contenido de la
 * Historia Social. Se le retiran `historia.leer` y `documento.ver_carpeta` (sin este, seguía abriendo
 * los documentos de las personas que ve: 11 de los 14 de staging el 9 dic 2026). Sigue viendo los
 * metadatos en el backoffice con `backoffice.documentos_ver`, que se retira a `supervision`: la
 * supervisión ve esos listados solo con `intervencion` (B4), como hasta ahora. Idempotente; deja en
 * el log cuántas filas retira.
 */
return new class extends Migration
{
    /** @var array<string, list<string>> */
    public const RETIRADAS = [
        'adm_sistema' => ['historia.leer', 'documento.ver_carpeta'],
        'supervision' => ['backoffice.documentos_ver'],
    ];

    public function up(): void
    {
        $filas = [];
        foreach (self::RETIRADAS as $rol => $permisos) {
            $rolId = DB::table('roles')->where('name', $rol)->where('guard_name', 'web')->value('id');
            if ($rolId === null) {
                continue;
            }

            $filas[$rol] = DB::table('role_has_permissions')
                ->where('role_id', $rolId)
                ->whereIn('permission_id', DB::table('permissions')->whereIn('name', $permisos)->select('id'))
                ->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Log::info('Cierre de la 1.0, P3: permisos retirados.', ['filas' => $filas]);
    }

    public function down(): void
    {
        foreach (self::RETIRADAS as $rol => $permisos) {
            $rolId = DB::table('roles')->where('name', $rol)->where('guard_name', 'web')->value('id');
            if ($rolId === null) {
                continue;
            }

            foreach (DB::table('permissions')->whereIn('name', $permisos)->pluck('id') as $permisoId) {
                DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $rolId, 'permission_id' => $permisoId]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
