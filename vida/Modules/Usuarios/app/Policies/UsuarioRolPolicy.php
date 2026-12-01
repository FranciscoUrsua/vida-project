<?php

namespace Modules\Usuarios\Policies;

use App\Models\User;
use App\Support\Ambito\AmbitoGestionUsuarios;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\ResolucionRolesService;

/**
 * Quién aprueba o deniega una asignación de rol pendiente (RN-03 y supervisión de roles).
 *
 * Nunca la propia ni una ya resuelta. La supervisión, si alguna UO de adscripción del usuario
 * está en su ámbito. La administración del sistema solo como respaldo: si no hay supervisores
 * competentes y no la asignó ella. Es la regla que tenía `ResolucionRolesService::puedeResolver()`,
 * movida aquí sin cambios (autorización solo en policies, Fase 1).
 *
 * Solo define esta acción: Filament no consulta la policy para los métodos que no existen.
 */
class UsuarioRolPolicy
{
    /**
     * Si el actor puede aprobar o denegar la solicitud de rol.
     *
     * @param User $actor Quien resuelve.
     * @param UsuarioRol $solicitud Asignación pendiente de aprobación.
     *
     * @return bool
     */
    public function resolver(User $actor, UsuarioRol $solicitud): bool
    {
        if ($solicitud->estado !== 'pendiente_aprobacion' || $solicitud->usuario_id === $actor->id) {
            return false;
        }

        $servicio = app(ResolucionRolesService::class);

        // Pendiente D-0 (DS-2026-12-01-10): sustituir el rol `supervision` por el permiso `rol.aprobar`
        if ($actor->hasRole('supervision') && array_intersect($actor->uoSubtreeIds(), $servicio->uosDelUsuario($solicitud)) !== []) {
            return true;
        }

        return app(AmbitoGestionUsuarios::class)->esGlobal($actor)
            && $solicitud->asignado_por !== $actor->id
            && $servicio->supervisoresCompetentes($solicitud)->isEmpty();
    }
}
