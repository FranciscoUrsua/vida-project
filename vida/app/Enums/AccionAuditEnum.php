<?php

namespace App\Enums;

/**
 * Tipos de acción registrables en la tabla de auditoría.
 *
 * @see docs/modulo-auditoria.md §2 y §5
 */
enum AccionAuditEnum: string
{
    case Ver = 'ver';
    case Crear = 'crear';
    case Editar = 'editar';
    case Eliminar = 'eliminar';
    // Borrado irreversible (documentos purgados o destruidos). «eliminar» es la baja lógica.
    case Borrar = 'borrar';
    case Exportar = 'exportar';
    case Imprimir = 'imprimir';
    case AccesoRestringido = 'acceso_restringido';
    // Autenticación y roles (L5 y L6, 28 nov 2026): sin ciudadano, solo en el backoffice
    case InicioSesion = 'inicio_sesion';
    case InicioSesionFallido = 'inicio_sesion_fallido';
    case AccesoBloqueado = 'acceso_bloqueado';
    case CierreSesion = 'cierre_sesion';
    case CambioContrasena = 'cambio_contrasena';
    case ContrasenaAsignada = 'contrasena_asignada';
    case PermisosRol = 'permisos_rol';
    // Usuarios y permisos §2.10: sin contraseñas, solo los requisitos antes y después
    case CambioPoliticaContrasenas = 'cambio_politica_contrasenas';
    // Roles y adscripciones con aprobación previa (Usuarios y permisos §2.8)
    case SolicitudAprobacionRol = 'solicitud_aprobacion_rol';
    case ResolucionAprobacionRol = 'resolucion_aprobacion_rol';
    // Baja y vuelta de un usuario o profesional (RN-20 y L9)
    case Desactivacion = 'desactivacion';
    case Reactivacion = 'reactivacion';
    // Verificación de un requisito de acción que no da «cumple» (requisitos, RN-09)
    case VerificacionRequisito = 'verificacion_requisito';

    /** Etiqueta en lenguaje natural para la vista del ciudadano.
     *
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Ver => 'Consultó el expediente',
            self::Crear => 'Registró nueva información',
            self::Editar => 'Modificó información existente',
            self::Eliminar => 'Eliminó un registro',
            self::Borrar => 'Borró definitivamente un documento',
            self::Exportar => 'Exportó datos',
            self::Imprimir => 'Generó un documento',
            self::AccesoRestringido => 'Accedió a expediente con protección especial',
            self::InicioSesion => 'Inició sesión',
            self::InicioSesionFallido => 'Intento fallido de inicio de sesión',
            self::AccesoBloqueado => 'Acceso bloqueado 15 minutos por intentos fallidos',
            self::CierreSesion => 'Cerró la sesión',
            self::CambioContrasena => 'Cambió su contraseña',
            self::ContrasenaAsignada => 'Asignó una contraseña a otro usuario',
            self::PermisosRol => 'Cambió los permisos de un rol',
            self::CambioPoliticaContrasenas => 'Cambió la política de contraseñas',
            self::SolicitudAprobacionRol => 'Solicitó la aprobación de un rol o una adscripción',
            self::ResolucionAprobacionRol => 'Resolvió la solicitud de un rol o una adscripción',
            self::Desactivacion => 'Desactivó a un usuario',
            self::Reactivacion => 'Reactivó a un usuario',
            self::VerificacionRequisito => 'Comprobó un requisito que no se cumplía',
        };
    }

    /** Color semántico para el badge en Filament.
     *
     */
    public function color(): string
    {
        return match ($this) {
            self::Ver => 'gray',
            self::Crear => 'success',
            self::Editar => 'warning',
            self::Eliminar => 'danger',
            self::Borrar => 'danger',
            self::Exportar => 'info',
            self::Imprimir => 'info',
            self::AccesoRestringido => 'danger',
            self::InicioSesion, self::CierreSesion => 'gray',
            self::InicioSesionFallido, self::AccesoBloqueado => 'danger',
            self::CambioContrasena, self::ContrasenaAsignada, self::PermisosRol, self::CambioPoliticaContrasenas, self::SolicitudAprobacionRol, self::ResolucionAprobacionRol, self::Desactivacion, self::Reactivacion, self::VerificacionRequisito => 'warning',
        };
    }
}
