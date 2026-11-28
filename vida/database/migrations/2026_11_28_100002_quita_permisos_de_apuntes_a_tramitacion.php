<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;

/**
 * Quita a `tramitacion` los permisos de apuntes y atenciones (L2 de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md).
 *
 * `RolesSeeder` nunca se los ha dado, pero estaban en la BD compartida y contradicen
 * `docs/roles-consulta-basica-tramitacion.md` («sin acceso a apuntes»). Conserva
 * `atencion.leer`, que sí le da el seeder. Idempotente.
 */
return new class extends Migration
{
    /** @var list<string> */
    public const PERMISOS = ['apunte.leer', 'apunte.leer_propio', 'apunte.leer_ajeno', 'atencion.crear', 'atencion.leer_ajeno'];

    /**
     * Retira los permisos al rol, con recuento en el log.
     *
     * @return void
     */
    public function up(): void
    {
        $rolId = DB::table('roles')->where('name', 'tramitacion')->value('id');
        if ($rolId === null) {
            return;
        }

        $quitados = DB::table('role_has_permissions')
            ->where('role_id', $rolId)
            ->whereIn('permission_id', DB::table('permissions')->whereIn('name', self::PERMISOS)->select('id'))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Log::info('Migración L2: permisos de apuntes retirados a tramitacion.', ['filas' => $quitados]);
    }

    /**
     * Devuelve los permisos al rol.
     *
     * @return void
     */
    public function down(): void
    {
        $rolId = DB::table('roles')->where('name', 'tramitacion')->value('id');
        if ($rolId === null) {
            return;
        }

        foreach (DB::table('permissions')->whereIn('name', self::PERMISOS)->pluck('id') as $permisoId) {
            DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $rolId, 'permission_id' => $permisoId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
