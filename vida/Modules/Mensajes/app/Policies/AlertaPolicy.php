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
        // Pendiente D-0 (DS-2026-12-01-10): sustituir el rol `supervision` por el permiso `mensajes.aviso_uo`
        return $usuario->hasRole('supervision');
    }

    /**
     * Si el usuario puede enviar un aviso de supervisor a la UO: además, adscripción vigente en ella.
     *
     * @param User $usuario
     * @param UnidadOrganizativa $uo UO destinataria.
     *
     * @return bool
     */
    public function crearAvisoUo(User $usuario, UnidadOrganizativa $uo): bool
    {
        return $this->crearAvisoEquipo($usuario)
            && $usuario->adscripcionesVigentes()->where('unidad_organizativa_id', $uo->id)->exists();
    }
}
