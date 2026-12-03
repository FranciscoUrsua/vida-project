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
    ];

    /**
     * Listados de documentos e informes del backoffice (`DocumentoResource`, `InformeResource`).
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function verDocumentos(User $usuario): bool
    {
        // Además, `documento.ver_carpeta`: la supervisión sola no ve documentos, ni en la ficha (R2)
        // ni aquí (B4 de los bloqueantes de la 1.0); con `intervencion` o `adm_sistema`, sí
        return $usuario->can('backoffice.documentos_ver') && $usuario->can('documento.ver_carpeta');
    }

    /**
     * Plantillas, estilos y parámetros de informe (`PlantillaInformeResource`,
     * `EstiloInformeResource`, `ParametroInformeResource`).
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function gestionarPlantillasInforme(User $usuario): bool
    {
        return $usuario->can('informes.plantillas_gestionar');
    }

    /**
     * Redes de centros (`RedResource`).
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function verRedes(User $usuario): bool
    {
        return $usuario->can('red.ver');
    }

    /**
     * Registro de alertas (`LogAlertasResource`, `AlertasSistemaWidget`).
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function verLogAlertas(User $usuario): bool
    {
        return $usuario->can('alertas.log_ver');
    }

    /**
     * Tipos de slot de agenda (`TipoSlotResource`).
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function gestionarTiposSlot(User $usuario): bool
    {
        return $usuario->can('agenda.tipos_slot_gestionar');
    }

    /**
     * Widgets de estado del sistema y actividad de catálogos (`EstadoSistemaWidget`,
     * `ActividadCatalogosWidget`).
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function verEstadoSistema(User $usuario): bool
    {
        return $usuario->can('backoffice.estado_ver');
    }
}
