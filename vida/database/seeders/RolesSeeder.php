<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeder de roles del sistema VIDA 360.
 *
 * Crea los 7 roles iniciales y les asigna los permisos atómicos
 * correspondientes según la especificación del módulo de usuarios
 * (docs/modulo-usuarios-permisos.md sección 2).
 *
 * Los roles son configurables desde el backoffice: el administrador
 * puede añadir o quitar permisos de un rol sin necesidad de desarrollo.
 * Lo que sí requiere código es crear un nuevo permiso atómico.
 *
 * Debe ejecutarse después de PermisosSeeder.
 *
 * @see PermisosSeeder
 */
class RolesSeeder extends Seeder
{
    /**
     * Definición de roles y sus permisos.
     * Clave: nombre del rol (guard web). Valor: lista de permisos atómicos.
     *
     * @var array<string, list<string>>
     */
    public const ROLES = [
        // -----------------------------------------------------------------
        // ROL 1: Administración del Sistema
        // Acceso global, configuración de toda la aplicación.
        // Nota: adm_sistema NO tiene acceso privilegiado sobre datos de ciudadanos;
        // también debe pasar los filtros de UO y colectivo protegido (principio 3.3).
        // -----------------------------------------------------------------
        'adm_sistema' => [
            'ciudadano.ver_ficha',
            'ciudadano.ver_datos_contacto',
            'ciudadano.leer',
            'ciudadano.crear',
            'ciudadano.editar',
            'ciudadano.eliminar',
            // Sin `historia.leer` ni `documento.ver_carpeta`: no lee el contenido de la Historia Social (P3 del cierre de la 1.0)
            'historia.abrir',
            'historia.crear',
            'historia.editar',
            'historia.cerrar',
            'historia.eliminar',
            'apunte.crear',
            'apunte.leer',
            'apunte.leer_propio',
            'apunte.leer_ajeno',
            'apunte.editar',
            'apunte.eliminar',
            'plan.leer',
            'plan.crear',
            'plan.editar',
            'plan.eliminar',
            'prestacion.asignar',
            'usuario.crear',
            'usuario.editar',
            'usuario.dar_baja',
            'centro.gestionar',
            'configuracion.acceder',
            'trazabilidad.consultar',
            'colectivo_protegido.solicitar_acceso',
            'colectivo_protegido.aprobar_acceso',
            'documento.subir',
            // Autorización solo en policies, Fase 2 (DS-2026-12-01-09 a 14)
            'backoffice.acceder',
            'agenda.cuadrante_gestionar',
            'informes.plantillas_gestionar',
            'backoffice.documentos_ver',
            'red.ver',
            'alertas.log_ver',
            'agenda.tipos_slot_gestionar',
            'backoffice.estado_ver',
            'documento.resolver_destruccion',
            'informe.anular_backoffice',
            'ambito.global',
            // Intervención comunitaria (DS-2026-12-01-17)
            'comunitaria.ver',
            'comunitaria.directorio_editar',
            'comunitaria.directorio_baja',
            'comunitaria.vinculos_administrar',
            // Encuestas de satisfacción (DS-2026-12-10-01)
            'encuestas.gestionar_recogida',
            // Consentimientos (DS-2026-12-12-01)
            'consentimientos.generar',
            'consentimientos.revisar',
            'consentimientos.anular',
        ],

        // -----------------------------------------------------------------
        // ROL 2: Supervisión
        // Gestión del centro, auditoría, aprobación de accesos protegidos.
        // Ficha de la persona en lectura, sin Historia Social, planes ni documentos (R2).
        // -----------------------------------------------------------------
        'supervision' => [
            'supervision.panel',
            // Bandeja de alertas, avisos y mensajes (L8)
            'mensajes.bandeja',
            'ciudadano.buscar',
            'solicitud.crear',
            'solicitud.ver',
            'solicitud.tramitar',
            'solicitud.registrar_manual',
            'prestacion_persona.gestionar',
            'ciudadano.ver_ficha',
            'ciudadano.ver_datos_contacto',
            'ciudadano.leer',
            // Fichas de la persona en lectura (SD-10)
            'ciudadano.leer_fichas_persona',
            // Sin `plan.leer` (fase 3, decisión del 14 nov 2026) ni `historia.leer`, `apunte.leer`,
            // `apunte.leer_ajeno` y `documento.ver_carpeta` (R2, 23 nov 2026): la supervisión sola
            // ve la ficha en lectura; quien necesite la Historia Social tiene además `intervencion`.
            'trazabilidad.consultar',
            'colectivo_protegido.aprobar_acceso',
            // Sin `atencion.leer` ni `atencion.leer_ajeno`: la supervisión sola no ve las atenciones (B3, 3 dic 2026)
            'citas.solicitar',
            'citas.gestionar',
            'agenda.ver_centro',
            'citas.atender',
            'citas.supervisar',
            'historia.ver_estado',
            'cita.ver_historial',
            // Autorización solo en policies, Fase 2 (DS-2026-12-01-09 a 14)
            'backoffice.acceder',
            'referencia.cambiar',
            'asignacion_centro.resolver',
            'derivacion.supervisar',
            'mensajes.aviso_uo',
            'agenda.cuadrante_gestionar',
            'usuario.desactivar_equipo',
            'rol.aprobar',
            'solicitud.anular_supervision',
            'ciudadano.alta_sin_padron_protegida',
            'informes.plantillas_gestionar',
            // Sin `backoffice.documentos_ver`: documentos del backoffice solo con `intervencion` (DS-2026-12-09-09)
            'red.ver',
            'alertas.log_ver',
            // Sin `agenda.tipos_slot_gestionar`: el catálogo de tipos de slot es de adm_sistema (B8, 3 dic 2026)
            'centro.supervisar',
            'centro.configurar',
            'ciudadano.abrir_ficha',
            // Intervención comunitaria (DS-2026-12-01-17)
            'comunitaria.ver',
            'comunitaria.directorio_editar',
            'comunitaria.gestionar',
            // Encuestas de satisfacción (DS-2026-12-10-01)
            'encuestas.grabar',
            'encuestas.gestionar_recogida',
            // Consentimientos: anular en su centro o servicio (DS-2026-12-12-01)
            'consentimientos.anular',
        ],

        // -----------------------------------------------------------------
        // ROL 3: Administración de Usuarios
        // Gestión de usuarios en su UO (no configura permisos por rol).
        // -----------------------------------------------------------------
        'adm_usuarios' => [
            'usuario.crear',
            'usuario.editar',
            'usuario.dar_baja',
            // Autorización solo en policies, Fase 2 (DS-2026-12-01-09 a 14)
            'backoffice.acceder',
            'backoffice.estado_ver',
        ],

        // -----------------------------------------------------------------
        // ROL 4: Intervención
        // Gestión completa de Historias en su UO; consulta libre fuera.
        // -----------------------------------------------------------------
        'intervencion' => [
            'agenda.ver_propia',
            'ciudadano.buscar',
            // Bandeja de alertas, avisos y mensajes (L8)
            'mensajes.bandeja',
            'solicitud.crear',
            'solicitud.ver',
            'prestacion_persona.gestionar',
            'ciudadano.ver_ficha',
            'ciudadano.ver_datos_contacto',
            'ciudadano.leer',
            // Fichas de la persona (SD-10)
            'ciudadano.leer_fichas_persona',
            'ciudadano.registrar_fichas_persona',
            'ciudadano.crear',
            'ciudadano.editar',
            'historia.leer',
            'historia.abrir',
            'historia.crear',
            'historia.editar',
            'historia.cerrar',
            'historia.reabrir',
            'apunte.crear',
            'apunte.leer',
            'apunte.leer_propio',
            'apunte.leer_ajeno',
            'apunte.editar',
            'apunte.eliminar',
            'plan.leer',
            'plan.crear',
            'plan.editar',
            'prestacion.asignar',
            'colectivo_protegido.solicitar_acceso',
            'atencion.crear',
            'atencion.leer',
            'atencion.leer_ajeno',
            'citas.solicitar',
            'citas.atender',
            'ciudadano.editar_relaciones',
            'historia.ver_estado',
            'cita.ver_historial',
            'documento.ver_carpeta',
            'documento.subir',
            // Autorización solo en policies, Fase 2 (DS-2026-12-01-09 a 14)
            'ciudadano.alta_sin_padron_protegida',
            'ciudadano.abrir_ficha',
            'historia.acceder',
            // Intervención comunitaria (DS-2026-12-01-17)
            'comunitaria.ver',
            'comunitaria.directorio_editar',
            // Encuestas de satisfacción (DS-2026-12-10-01)
            'encuestas.grabar',
            // Consentimientos (DS-2026-12-12-01)
            'consentimientos.generar',
            'consentimientos.revisar',
        ],

        // -----------------------------------------------------------------
        // ROL 5: Tramitación
        // Gestión administrativa. No abre ni cierra Historias Sociales: solo un
        // profesional con rol intervención (decisiones del 25 nov 2026; antes tenía
        // historia.abrir, historia.crear e historia.cerrar por error). Consulta su
        // estado (historia.ver_estado). Sin acceso a contenido clínico/social ni apuntes.
        // -----------------------------------------------------------------
        'tramitacion' => [
            'tramitacion.bandeja',
            // Bandeja de alertas, avisos y mensajes (L8)
            'mensajes.bandeja',
            'ciudadano.buscar',
            'solicitud.tramitar',
            'solicitud.registrar_manual',
            'prestacion_persona.gestionar',
            'ciudadano.ver_ficha',
            'ciudadano.ver_datos_contacto',
            'ciudadano.leer',
            'ciudadano.crear',
            'ciudadano.editar',
            'prestacion.asignar',
            'atencion.leer',
            'ciudadano.editar_relaciones',
            'historia.ver_estado',
            'cita.ver_historial',
            'citas.solicitar',
            'citas.gestionar',
            'agenda.ver_centro',
            'documento.subir',
            'documento.gestionar_propios',
            // Autorización solo en policies, Fase 2 (DS-2026-12-01-09 a 14)
            'ciudadano.abrir_ficha',
            // Intervención comunitaria (DS-2026-12-01-17)
            'comunitaria.ver',
            // Encuestas de satisfacción (DS-2026-12-10-01)
            'encuestas.grabar',
        ],

        // -----------------------------------------------------------------
        // ROL 6: Consulta Profesional (encargo profesional)
        // Trabaja con las personas de sus encargos sin acceso a la Historia Social
        // (docs/rol-consulta-profesional.md): ficha en lectura solo de esas personas,
        // resultado del encargo y documentos propios. Sin ciudadano.leer (que daría la
        // consulta libre de cualquier persona), historia, apuntes, planes ni carpeta.
        // -----------------------------------------------------------------
        'consulta_profesional' => [
            'ciudadano.ver_ficha',
            'ciudadano.leer_por_encargo',
            'derivacion.ver_asignadas',
            'derivacion.registrar_resultado',
            'documento.subir',
            // Agenda y citas del profesional de encargo (EP-9, bloque E)
            'agenda.ver_propia',
            'citas.solicitar',
            'citas.atender',
            // Bandeja de alertas, avisos y mensajes (L8)
            'mensajes.bandeja',
            // Intervención comunitaria (DS-2026-12-01-17)
            'comunitaria.ver',
        ],

        // -----------------------------------------------------------------
        // ROL 7: Consulta y Gestión Básica
        // Ficha del ciudadano y citas. Sin acceso a Historia ni apuntes.
        // -----------------------------------------------------------------
        'consulta_basica' => [
            'ciudadano.buscar',
            'ciudadano.ver_ficha',
            'ciudadano.ver_datos_contacto',
            'ciudadano.leer',
            // Fichas de la persona: se pueden recoger en la acogida (SD-10)
            'ciudadano.leer_fichas_persona',
            'ciudadano.registrar_fichas_persona',
            'ciudadano.editar',  // Modificar datos de identificación básicos
            'atencion.crear',
            'atencion.leer',
            'citas.solicitar',
            'citas.gestionar',
            'agenda.ver_centro',
            'ciudadano.crear',
            'ciudadano.editar_relaciones',
            'historia.ver_estado',
            'cita.ver_historial',
            'documento.subir',
            'documento.gestionar_propios',
            // Bandeja de alertas, avisos y mensajes (L8)
            'mensajes.bandeja',
            // Autorización solo en policies, Fase 2 (DS-2026-12-01-09 a 14)
            'ciudadano.abrir_ficha',
            // Intervención comunitaria (DS-2026-12-01-17)
            'comunitaria.ver',
            'comunitaria.directorio_editar',
            // Encuestas de satisfacción (DS-2026-12-10-01)
            'encuestas.grabar',
            // Consentimientos: no reservados, sin revisar (DS-2026-12-12-01)
            'consentimientos.generar',
        ],
    ];

    /**
     * Crea los roles y les añade los permisos que les falten.
     *
     * Es aditivo (fase 4, TF-CBA-29): re-ejecutarlo no quita los permisos que se hayan
     * configurado en el backoffice. Retirar un permiso de un rol se hace con una
     * migración de datos, como la que quitó `plan.leer` a `supervision`.
     *
     * @return void
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::ROLES as $nombreRol => $permisos) {
            $rol = Role::firstOrCreate(
                ['name' => $nombreRol, 'guard_name' => 'web'],
            );

            // givePermissionTo no duplica los que ya tiene; solo se pasan los que faltan
            $faltan = array_values(array_diff($permisos, $rol->permissions()->pluck('name')->all()));
            if ($faltan !== []) {
                $rol->givePermissionTo($faltan);
            }
        }

        $this->command->info('✓ '.count(self::ROLES).' roles creados o actualizados con sus permisos.');
    }
}
