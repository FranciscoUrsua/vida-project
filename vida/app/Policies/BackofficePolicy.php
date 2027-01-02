<?php

namespace App\Policies;

use App\Models\User;

/**
 * Quién entra a cada superficie del backoffice que no tiene un modelo propio que decida
 * (listados de supervisión, catálogos de agenda, widgets del panel).
 *
 * Cada método es una habilidad de Gate (`AppServiceProvider::registrarHabilidadesBackoffice()`)
 * que decide por un permiso, con los mismos roles que antes estaban en el recurso o el widget
 * (D-0, DS-2026-12-01-10). El ámbito por UO, donde lo hay, sigue en el recurso con
 * `AmbitoGestionUsuarios`.
 */
class BackofficePolicy
{
    /**
     * Habilidades de Gate que define esta policy, con su método.
     */
    public const HABILIDADES = [
        'verDocumentosBackoffice' => 'verDocumentos',
        'gestionarPlantillasInforme' => 'gestionarPlantillasInforme',
        'verRedes' => 'verRedes',
        'verLogAlertas' => 'verLogAlertas',
        'gestionarTiposSlot' => 'gestionarTiposSlot',
        'verEstadoSistema' => 'verEstadoSistema',
        'gestionarMundos' => 'gestionarMundos',
        'gestionarPoliticaContrasenas' => 'gestionarPoliticaContrasenas',
        'gestionarReconciliacionAnalitica' => 'gestionarReconciliacionAnalitica',
    ];

    /** Listados de documentos e informes del backoffice (`DocumentoResource`, `InformeResource`). */
    public function verDocumentos(User $usuario): bool
    {
        // `adm_sistema` ve los metadatos sin leer la carpeta (P3 del cierre de la 1.0); la supervisión
        // solo con `intervencion`, como en la ficha (B4, R2; DS-2026-12-09-09). El contenido decide DocumentoPolicy
        return $usuario->can('backoffice.acceder')
            && ($usuario->can('backoffice.documentos_ver') || $usuario->can('documento.ver_carpeta'));
    }

    /**
     * Plantillas, estilos y parámetros de informe (`PlantillaInformeResource`,
     * `EstiloInformeResource`, `ParametroInformeResource`).
     */
    public function gestionarPlantillasInforme(User $usuario): bool
    {
        return $usuario->can('informes.plantillas_gestionar');
    }

    /** Redes de centros (`RedResource`). */
    public function verRedes(User $usuario): bool
    {
        return $usuario->can('red.ver');
    }

    /** Registro de alertas (`LogAlertasResource`, `AlertasSistemaWidget`). */
    public function verLogAlertas(User $usuario): bool
    {
        return $usuario->can('alertas.log_ver');
    }

    /** Tipos de slot de agenda (`TipoSlotResource`). */
    public function gestionarTiposSlot(User $usuario): bool
    {
        return $usuario->can('agenda.tipos_slot_gestionar');
    }

    /**
     * Widgets de estado del sistema y actividad de catálogos (`EstadoSistemaWidget`,
     * `ActividadCatalogosWidget`).
     */
    public function verEstadoSistema(User $usuario): bool
    {
        return $usuario->can('backoffice.estado_ver');
    }

    /** Política de contraseñas: solo la administración del sistema (Usuarios y permisos §2.10). */
    public function gestionarPoliticaContrasenas(User $usuario): bool
    {
        return $usuario->can('configuracion.acceder');
    }

    /** Configura el límite operativo de recuperación de preparaciones analíticas. */
    public function gestionarReconciliacionAnalitica(User $usuario): bool
    {
        return $usuario->can('configuracion.acceder');
    }

    /** Solo administración activa y fuera de producción puede gestionar mundos e instantáneas. */
    public function gestionarMundos(User $usuario): bool
    {
        return ! app()->isProduction() && $usuario->desactivado_en === null && $usuario->can('configuracion.acceder');
    }
}
