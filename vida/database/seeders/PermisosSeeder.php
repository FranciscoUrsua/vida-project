<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeder de permisos atómicos del sistema VIDA 360.
 *
 * Cada permiso es un contrato del sistema: corresponde a una verificación
 * en algún punto del código (Policy, middleware o Gate). Crear un permiso
 * nuevo en este seeder implica implementar la verificación correspondiente.
 *
 * Los permisos siguen el formato recurso.accion, en español
 * (principio 4.4 de principios-vida360.md).
 *
 * Fuente de referencia: docs/modulo-usuarios-permisos.md sección 4.3
 *
 * @see RolesSeeder
 */
class PermisosSeeder extends Seeder
{
    /**
     * Permisos atómicos agrupados por recurso.
     * Cada entrada es [nombre, descripcion_legible].
     *
     * @var array<int, array{string, string}>
     */
    private const PERMISOS = [
        // -----------------------------------------------------------------
        // Ciudadano
        // -----------------------------------------------------------------
        ['ciudadano.ver_ficha',          'Ver la ficha básica del ciudadano (datos de identificación)'],
        ['ciudadano.ver_datos_contacto', 'Ver datos de contacto y localización del ciudadano'],
        ['ciudadano.leer',               'Leer la ficha completa del ciudadano (alias de ver_ficha para Policies de seguridad)'],
        ['ciudadano.crear',              'Dar de alta un nuevo ciudadano en el sistema'],
        ['ciudadano.editar',             'Modificar datos de identificación del ciudadano'],
        ['ciudadano.eliminar',           'Eliminar (baja lógica) un ciudadano del sistema'],
        ['ciudadano.editar_relaciones',  'Crear, editar y cerrar relaciones entre ciudadanos'],

        // -----------------------------------------------------------------
        // Historia Social
        // -----------------------------------------------------------------
        ['historia.leer',   'Consultar el contenido de una Historia Social'],
        ['historia.abrir',  'Abrir una nueva Historia Social'],
        ['historia.crear',  'Crear una nueva Historia Social (alias de historia.abrir para Policies de seguridad)'],
        ['historia.editar', 'Editar el contenido de una Historia Social asignada'],
        ['historia.cerrar', 'Cerrar una Historia Social'],
        ['historia.reabrir', 'Reabrir una Historia Social cerrada (B19, DS-2026-12-03-05)'],
        ['historia.eliminar', 'Eliminar (baja lógica) una Historia Social'],
        ['historia.ver_estado', 'Ver si la persona tiene Historia Social, su estado y el profesional de referencia'],

        // -----------------------------------------------------------------
        // Apunte (acto profesional)
        // -----------------------------------------------------------------
        ['apunte.crear',       'Crear apuntes en una Historia Social'],
        ['apunte.leer',        'Leer apuntes en una Historia Social (alias compuesto de leer_propio + leer_ajeno)'],
        ['apunte.leer_propio', 'Leer los propios apuntes'],
        ['apunte.leer_ajeno',  'Leer apuntes de otros profesionales en una Historia Social'],
        ['apunte.editar',      'Editar apuntes propios en una Historia Social'],
        ['apunte.eliminar',    'Eliminar apuntes propios en una Historia Social'],

        // -----------------------------------------------------------------
        // Plan de Intervención
        // -----------------------------------------------------------------
        ['plan.leer',     'Consultar un Plan de Intervención'],
        ['plan.crear',    'Crear un Plan de Intervención'],
        ['plan.editar',   'Editar un Plan de Intervención existente'],
        ['plan.eliminar', 'Eliminar (baja lógica) un Plan de Intervención'],

        // -----------------------------------------------------------------
        // Prestaciones
        // -----------------------------------------------------------------
        ['prestacion.asignar', 'Asignar prestaciones a una Historia Social'],

        // Solicitudes de prestación (fase 3 bis, docs/modulo-solicitudes-expedientes.md §5)
        ['solicitud.crear', 'Crear solicitudes de prestación y registrar prestaciones directas'],
        ['solicitud.ver', 'Ver las solicitudes y prestaciones de las personas que se atienden'],
        ['solicitud.tramitar', 'Tramitar solicitudes de la bandeja de su unidad'],
        ['solicitud.registrar_manual', 'Registrar a mano estado, incidencias y resolución de un expediente'],
        ['prestacion_persona.gestionar', 'Registrar inicio, suspensión o fin de una prestación de la persona'],

        // -----------------------------------------------------------------
        // Usuarios y administración
        // -----------------------------------------------------------------
        ['usuario.crear',    'Dar de alta usuarios en el sistema'],
        ['usuario.editar',   'Modificar datos de usuarios existentes'],
        ['usuario.dar_baja', 'Dar de baja usuarios del sistema'],

        // -----------------------------------------------------------------
        // Centros
        // -----------------------------------------------------------------
        ['centro.gestionar', 'Crear, modificar y desactivar centros de servicios sociales'],

        // -----------------------------------------------------------------
        // Configuración del sistema
        // -----------------------------------------------------------------
        ['configuracion.acceder', 'Acceder al backoffice de configuración del sistema'],

        // -----------------------------------------------------------------
        // Trazabilidad y auditoría
        // -----------------------------------------------------------------
        ['trazabilidad.consultar', 'Consultar el registro de accesos a expedientes (auditoría visible)'],

        // -----------------------------------------------------------------
        // Colectivos especialmente protegidos
        // -----------------------------------------------------------------
        ['colectivo_protegido.solicitar_acceso', 'Solicitar acceso a Historia de ciudadano especialmente protegido'],
        ['colectivo_protegido.aprobar_acceso',   'Aprobar o denegar solicitudes de acceso a ciudadanos protegidos'],

        // -----------------------------------------------------------------
        // Registro de Atención
        // -----------------------------------------------------------------
        ['atencion.crear',      'Crear un Registro de Atención'],
        ['atencion.leer',       'Consultar el historial de atenciones de un ciudadano'],
        ['atencion.leer_ajeno', 'Ver atenciones registradas por otros profesionales fuera de la propia UO'],

        // Citas (docs/modulo-citas.md §7)
        ['citas.solicitar',  'Crear solicitudes de cita'],
        ['citas.gestionar',  'Dar, reprogramar y cancelar citas; bandeja de citación'],
        ['citas.atender',    'Marcar incomparecencias, registrar acompañantes y pedir cambios en las citas propias'],
        ['citas.supervisar', 'Reasignar por ausencia, cancelación retroactiva y correcciones de marcado'],
        ['cita.ver_historial', 'Ver el historial de citas de la persona en su ficha, de cualquier centro'],
        // Agenda del centro para la recepción (docs/modulo-agenda-centro.md §4)
        ['agenda.ver_centro', 'Ver la agenda del centro: huecos, citas, eventos y ausencias de sus profesionales'],

        // Documentos de la persona (fase 4, docs/roles-consulta-basica-tramitacion.md §3.3)
        ['documento.ver_carpeta', 'Ver la carpeta completa de documentos de las personas que puede consultar'],
        ['documento.subir', 'Subir documentos a la carpeta de la persona o a una solicitud'],
        ['documento.gestionar_propios', 'Ver, sustituir, recatalogar y retirar los documentos propios durante el día de la subida'],

        // Superficies operativas y su menú (R4.4, ronda 1 de staging): deciden rutas, menú y
        // página de inicio sin mirar el rol
        ['supervision.panel', 'Entrar en la superficie de Supervisión (inicio, equipo, cuadrante, reparto, accesos…)'],
        ['agenda.ver_propia', 'Entrar en la superficie de trabajo propia: agenda, casos, bandeja y recursos'],
        ['tramitacion.bandeja', 'Entrar en la bandeja de tramitación de solicitudes'],
        // Bandeja de alertas, avisos y mensajes de todo rol que los recibe (L8, 29 nov 2026)
        ['mensajes.bandeja', 'Entrar en la bandeja de alertas, avisos y mensajes'],
        ['ciudadano.buscar', 'Usar el buscador de personas'],

        // Encargo profesional (docs/instrucciones-cli/2026-11-encargo-profesional.md, C1)
        ['derivacion.ver_asignadas', 'Entrar en «Mis derivaciones»: los encargos profesionales asignados'],
        ['derivacion.registrar_resultado', 'Recibir encargos profesionales, registrar su resultado y cerrarlos'],
        ['ciudadano.leer_por_encargo', 'Ver en lectura la ficha de las personas de sus encargos profesionales'],

        // Fichas de la persona: datos sociodemográficos… (docs/instrucciones-cli/2026-11-ficha-sociodemografica.md, SD-10)
        ['ciudadano.leer_fichas_persona', 'Ver las fichas de la persona (datos sociodemográficos y similares) en su ficha'],
        ['ciudadano.registrar_fichas_persona', 'Registrar, actualizar y corregir las fichas de la persona (datos sociodemográficos y similares)'],

        // Autorización solo en policies, Fase 2 (decisiones DS-2026-12-01-09 a 14): permisos que
        // sustituyen a las comprobaciones por nombre de rol, con los mismos roles que antes (D-0)
        ['backoffice.acceder', 'Entrar en el panel de administración (backoffice)'],
        ['backoffice.documentos_ver', 'Ver los listados de documentos e informes del backoffice (dentro de su ámbito)'],
        ['backoffice.estado_ver', 'Ver los widgets de estado del sistema y actividad de catálogos del backoffice'],
        ['informes.plantillas_gestionar', 'Gestionar plantillas, estilos y parámetros de informe en el backoffice'],
        ['red.ver', 'Ver las redes de centros en el backoffice'],
        ['alertas.log_ver', 'Ver el registro de alertas del sistema'],
        ['agenda.tipos_slot_gestionar', 'Gestionar los tipos de slot de agenda'],
        ['agenda.cuadrante_gestionar', 'Gestionar la semana tipo y el cuadrante mensual de los centros de su ámbito'],
        ['referencia.cambiar', 'Cambiar el profesional de referencia y ver los casos de cada profesional en los centros a los que está adscrito'],
        ['asignacion_centro.resolver', 'Asignar o descartar a mano entradas de la bandeja de asignación de centro'],
        ['derivacion.supervisar', 'Resolver y anular derivaciones de los centros a los que está adscrito'],
        ['mensajes.aviso_uo', 'Enviar avisos de supervisor a las UO a las que está adscrito'],
        ['usuario.desactivar_equipo', 'Desactivar y reactivar a profesionales de su equipo (dentro de su ámbito)'],
        ['rol.aprobar', 'Aprobar o denegar asignaciones de rol de usuarios de su ámbito'],
        ['solicitud.anular_supervision', 'Anular solicitudes de prestación que puede ver, como supervisión'],
        ['ciudadano.alta_sin_padron_protegida', 'Dar de alta sin padrón a personas sin hogar o víctimas de violencia de género'],
        ['documento.resolver_destruccion', 'Resolver las propuestas de destrucción de documentos'],
        ['informe.anular_backoffice', 'Anular informes firmados desde el backoffice'],
        ['ambito.global', 'Ámbito sin límite de UO en la gestión (usuarios, documentos, informes, auditoría)'],
        ['centro.supervisar', 'Supervisar los centros de su ámbito (pantallas de supervisión del centro)'],
        // Decisiones que cambian el acceso (D-1, D-2 y D-3)
        ['centro.configurar', 'Editar su centro (contacto, horario, cierres, protocolo y exclusiones, §9) si está adscrito a su UO; resolver es aparte (RN-18)'],
        ['ciudadano.abrir_ficha', 'Abrir la ficha y la cabecera de una persona (pantallas operativas)'],
        ['historia.acceder', 'Entrar en las pantallas de Historia Social, plan, informes y documentos de la persona'],

        // Intervención comunitaria (DS-2026-12-01-17); el centro y el módulo activo los comprueban las policies
        ['comunitaria.ver', 'Ver el directorio comunitario y, en su centro, los vínculos, reuniones y actividades comunitarias'],
        ['comunitaria.directorio_editar', 'Dar de alta y editar espacios, entidades y contactos del directorio comunitario, y dar de baja contactos'],
        ['comunitaria.directorio_baja', 'Dar de baja espacios y entidades del directorio comunitario'],
        ['comunitaria.gestionar', 'Supervisión del centro: vínculos, reuniones, actividades y sesiones comunitarias de su centro'],
        ['comunitaria.vinculos_administrar', 'Crear, editar y dar de baja vínculos comunitarios de cualquier centro (administración)'],

        // Encuestas de satisfacción (DS-2026-12-10-01); el centro y la opción del tipo los comprueban las policies
        ['encuestas.grabar', 'Imprimir hojas de la encuesta de satisfacción y grabar respuestas en su centro'],
        ['encuestas.gestionar_recogida', 'Gestión de la recogida de encuestas: recuentos de su ámbito y anulación de folios de su centro'],
        ['consentimientos.generar', 'Generar hojas de consentimiento, subir las firmadas y registrar las firmadas fuera de VIDA, de tipos de sus centros o servicios'],
        ['consentimientos.revisar', 'Marcar como revisados y revocar consentimientos de personas de su ámbito'],
        ['consentimientos.anular', 'Anular por error consentimientos de tipos de su centro o servicio'],
    ];

    /**
     * Crea todos los permisos atómicos en la base de datos.
     * Si ya existen, los omite sin error (idempotente).
     */
    public function run(): void
    {
        // Spatie recomienda limpiar la caché antes de seedear permisos
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISOS as [$nombre, $descripcion]) {
            Permission::firstOrCreate(
                ['name' => $nombre, 'guard_name' => 'web'],
            );
        }

        $this->command->info('✓ '.count(self::PERMISOS).' permisos atómicos creados o verificados.');
    }
}
