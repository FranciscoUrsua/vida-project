<?php

namespace Modules\Atencion\Policies;

use App\Models\User;
use Modules\Atencion\Models\RegistroAtencion;

/**
 * Policy de autorización para RegistroAtencion.
 *
 * Controla quién puede crear, ver o listar registros de atención.
 * Los registros ajenos (de otro profesional) requieren el permiso
 * atencion.leer_ajeno además de atencion.leer.
 */
class RegistroAtencionPolicy
{
    /**
     * Determina si el usuario puede crear un registro de atención.
     *
     * @param User $user Usuario autenticado.
     */
    public function create(User $user): bool
    {
        return $user->can('atencion.crear');
    }

    /**
     * Determina si el usuario puede ver un registro de atención concreto.
     *
     * El profesional autor del registro puede verlo siempre.
     * Ver registros ajenos requiere atencion.leer_ajeno.
     *
     * @param User $user Usuario autenticado.
     * @param RegistroAtencion $registro Registro de atención a consultar.
     */
    public function view(User $user, RegistroAtencion $registro): bool
    {
        if (! $user->can('atencion.leer')) {
            return false;
        }

        if ($registro->profesional_id === $user->id) {
            return true;
        }

        return $user->can('atencion.leer_ajeno');
    }

    /**
     * Determina si el usuario puede listar registros de atención.
     *
     * @param User $user Usuario autenticado.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('atencion.leer');
    }

    /**
     * Si el usuario elige el tipo de atención (información o contacto) al registrarla. Hoy se
     * oculta a quien tiene `consulta_basica`, aunque tenga además otro rol (D-4,
     * DS-2026-12-01-13); el servidor no lo restringe.
     *
     * @param User $user
     *
     * @return bool
     */
    public function elegirTipo(User $user): bool
    {
        // Pendiente D-4 (DS-2026-12-01-13): permiso propio y, si se decide, comprobación en el servidor
        return ! $user->hasRole('consulta_basica');
    }
}
