<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;

/**
 * Quita permisos a `supervision` (bloqueantes de la 1.0): la lectura de atenciones (B3: la
 * supervisión sola no las ve; con `intervencion` las sigue viendo por ese rol) y el catálogo de
 * tipos de slot (B8: solo `adm_sistema`). Idempotente; deja en el log cuántas filas retira.
 */
return new class extends Migration
{
    /** @var list<string> */
    public const PERMISOS = ['atencion.leer', 'atencion.leer_ajeno', 'agenda.tipos_slot_gestionar'];

    public function up(): void
    {
        $rolId = DB::table('roles')->where('name', 'supervision')->where('guard_name', 'web')->value('id');
        if ($rolId === null) {
            return;
        }

        $quitados = DB::table('role_has_permissions')
            ->where('role_id', $rolId)
            ->whereIn('permission_id', DB::table('permissions')->whereIn('name', self::PERMISOS)->select('id'))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Log::info('Bloqueantes B3 y B8: permisos retirados a supervision.', ['filas' => $quitados]);
    }

    public function down(): void
    {
        $rolId = DB::table('roles')->where('name', 'supervision')->where('guard_name', 'web')->value('id');
        if ($rolId === null) {
            return;
        }

        foreach (DB::table('permissions')->whereIn('name', self::PERMISOS)->pluck('id') as $permisoId) {
            DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $rolId, 'permission_id' => $permisoId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
