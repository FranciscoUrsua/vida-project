<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos de la Fase 2 de «autorización solo en policies», en una BD ya sembrada.
 * PermisosSeeder y RolesSeeder hacen lo mismo en una BD nueva.
 *
 * - D-0 (DS-2026-12-01-10): permisos que sustituyen a las comprobaciones por nombre de rol que
 *   quedaban en las policies, asignados exactamente a los roles que usaba el código, para que
 *   nadie gane ni pierda acceso.
 * - D-1 (DS-2026-12-01-09): `centro.configurar` para `supervision`; con la adscripción directa a
 *   la UO del centro sustituye al nombramiento de director como autoridad del centro.
 * - D-2 (DS-2026-12-01-11): `ciudadano.abrir_ficha`, los cuatro roles que abrían la ficha, sin
 *   `adm_sistema`.
 * - D-3 (DS-2026-12-01-12): `historia.acceder`, solo `intervencion`, para las pantallas de
 *   Historia Social, plan, informes y documentos.
 */
return new class extends Migration
{
    /** Permisos nuevos por rol (su descripción está en PermisosSeeder). */
    private const ROLES = [
        'adm_sistema' => [
            'backoffice.acceder', 'agenda.cuadrante_gestionar', 'informes.plantillas_gestionar',
            'backoffice.documentos_ver', 'red.ver', 'alertas.log_ver', 'agenda.tipos_slot_gestionar',
            'backoffice.estado_ver', 'documento.resolver_destruccion', 'informe.anular_backoffice', 'ambito.global',
        ],
        'supervision' => [
            'backoffice.acceder', 'referencia.cambiar', 'asignacion_centro.resolver', 'derivacion.supervisar',
            'mensajes.aviso_uo', 'agenda.cuadrante_gestionar', 'usuario.desactivar_equipo', 'rol.aprobar',
            'solicitud.anular_supervision', 'ciudadano.alta_sin_padron_protegida', 'informes.plantillas_gestionar',
            'backoffice.documentos_ver', 'red.ver', 'alertas.log_ver', 'agenda.tipos_slot_gestionar',
            'centro.supervisar', 'centro.configurar', 'ciudadano.abrir_ficha',
        ],
        'adm_usuarios' => ['backoffice.acceder', 'backoffice.estado_ver'],
        'intervencion' => ['ciudadano.alta_sin_padron_protegida', 'ciudadano.abrir_ficha', 'historia.acceder'],
        'tramitacion' => ['ciudadano.abrir_ficha'],
        'consulta_basica' => ['ciudadano.abrir_ficha'],
    ];

    /**
     * Crea los permisos y los asigna a sus roles.
     *
     * @return void
     */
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

    /**
     * Quita los permisos nuevos (y con ellos sus asignaciones).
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
