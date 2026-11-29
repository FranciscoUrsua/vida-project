<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permiso de la bandeja de alertas, avisos y mensajes (L8 y L8 bis de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md, fase 5).
 *
 * Crea `mensajes.bandeja` y se lo da a todos los roles que reciben alertas:
 * `supervision`, `intervencion`, `tramitacion`, `consulta_profesional` y `consulta_basica`
 * (este último recibía los avisos de solicitud de cita sin tener bandeja). Idempotente y
 * aditiva, como `RolesSeeder`: no quita ningún permiso.
 */
return new class extends Migration
{
    private const PERMISO = 'mensajes.bandeja';

    private const DESCRIPCION = 'Entrar en la bandeja de alertas, avisos y mensajes';

    /** @var list<string> Roles que reciben alertas o avisos. */
    private const ROLES = ['supervision', 'intervencion', 'tramitacion', 'consulta_profesional', 'consulta_basica'];

    /**
     * Crea el permiso y lo asigna a los roles que no lo tengan.
     *
     * @return void
     */
    public function up(): void
    {
        $permisoId = DB::table('permissions')->where('name', self::PERMISO)->where('guard_name', 'web')->value('id');

        if ($permisoId === null) {
            $datos = ['name' => self::PERMISO, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()];
            // La columna de descripción existe si la creó la migración de permisos del proyecto
            if (DB::getSchemaBuilder()->hasColumn('permissions', 'descripcion')) {
                $datos['descripcion'] = self::DESCRIPCION;
            }
            $permisoId = DB::table('permissions')->insertGetId($datos);
        }

        foreach (DB::table('roles')->whereIn('name', self::ROLES)->where('guard_name', 'web')->pluck('id') as $rolId) {
            DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $rolId, 'permission_id' => $permisoId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Retira el permiso (y con él sus asignaciones).
     *
     * @return void
     */
    public function down(): void
    {
        $permisoId = DB::table('permissions')->where('name', self::PERMISO)->where('guard_name', 'web')->value('id');

        if ($permisoId !== null) {
            DB::table('role_has_permissions')->where('permission_id', $permisoId)->delete();
            DB::table('model_has_permissions')->where('permission_id', $permisoId)->delete();
            DB::table('permissions')->where('id', $permisoId)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
