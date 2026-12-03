<?php

namespace Modules\Mensajes\Policies;

use App\Models\UnidadOrganizativa;
use App\Models\User;

/**
 * Quién envía avisos de supervisor a su equipo (mensajería y alertas).
 *
 * La supervisión, y solo a una UO en la que tiene adscripción vigente (sin extenderse a las
 * UO hijas). Es la regla que tenían `NuevoAvisoSupervisor` y `AlertaService::crearAvisoSupervisor()`,
 * movida aquí sin cambios (autorización solo en policies, Fase 1). Los dos métodos se llaman con
 * `Alerta::class`.
 *
 * Solo define estas acciones: Filament (`LogAlertasResource`) no consulta la policy para los
 * métodos que no existen.
 */
class AlertaPolicy
{
    /**
     * Si el usuario puede enviar avisos de supervisor (abrir el formulario y enviar).
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function crearAvisoEquipo(User $usuario): bool
    {
        return $usuario->can('mensajes.aviso_uo');
    }

    /**
     * Si el usuario puede enviar un aviso de supervisor a la UO: además, que la UO esté en su ámbito,
     * su adscripción o una UO descendiente (B10 de los bloqueantes de la 1.0: quien está en una UO
     * superior actúa según su rol sobre todas las descendientes).
     *
     * @param User $usuario
     * @param UnidadOrganizativa $uo UO destinataria.
     *
     * @return bool
     */
    public function crearAvisoUo(User $usuario, UnidadOrganizativa $uo): bool
    {
        return $this->crearAvisoEquipo($usuario) && in_array($uo->id, $usuario->uoSubtreeIds(), true);
    }
}
