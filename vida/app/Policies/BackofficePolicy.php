<?php

namespace App\Policies;

use App\Models\User;

/**
 * Quién entra a cada superficie del backoffice que no tiene un modelo propio que decida
 * (listados de supervisión, catálogos de agenda, widgets del panel).
 *
 * Cada método es una habilidad de Gate (`AppServiceProvider::registrarHabilidadesBackoffice()`)
 * con los mismos roles que antes estaban en el recurso o el widget. Hay una habilidad por
 * permiso propuesto en D-0 (DS-2026-12-01-10), para que la Fase 2 cambie cada rol por su
 * permiso sin tocar los recursos (autorización solo en policies, Fase 1). El ámbito por UO,
 * donde lo hay, sigue en el recurso con `AmbitoGestionUsuarios`.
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
        // Pendiente D-0 (DS-2026-12-01-10): permiso `backoffice.documentos_ver`
        return $usuario->hasAnyRole(['adm_sistema', 'supervision']);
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
        // Pendiente D-0 (DS-2026-12-01-10): permiso `informes.plantillas_gestionar`
        return $usuario->hasAnyRole(['adm_sistema', 'supervision']);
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
        // Pendiente D-0 (DS-2026-12-01-10): permiso `red.ver`
        return $usuario->hasAnyRole(['adm_sistema', 'supervision']);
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
        // Pendiente D-0 (DS-2026-12-01-10): permiso `alertas.log_ver`
        return $usuario->hasAnyRole(['adm_sistema', 'supervision']);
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
        // Pendiente D-0 (DS-2026-12-01-10): permiso `agenda.tipos_slot_gestionar`
        return $usuario->hasAnyRole(['supervision', 'adm_sistema']);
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
        // Pendiente D-0 (DS-2026-12-01-10): permiso `backoffice.estado_ver`
        return $usuario->hasAnyRole(['adm_sistema', 'adm_usuarios']);
    }
}
