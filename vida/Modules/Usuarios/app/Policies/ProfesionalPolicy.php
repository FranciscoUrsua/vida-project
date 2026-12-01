<?php

namespace Modules\Usuarios\Policies;

use App\Models\User;
use App\Support\Ambito\AmbitoGestionUsuarios;
use Illuminate\Support\Facades\Gate;
use Modules\Usuarios\Models\Profesional;

/**
 * Quién puede desactivar y reactivar a un profesional (RN-20, L9 bis).
 *
 * Con cuenta, manda la cuenta (`UserPolicy`). Sin cuenta, la UO de adscripción directa del
 * profesional: la administración del sistema, a cualquiera; la de usuarios y la supervisión,
 * si esa UO está en su subárbol. Es la regla que tenía `SalidaCentroService`, movida aquí sin
 * cambios (autorización solo en policies, Fase 1).
 *
 * Solo define estas dos acciones: el resto de comprobaciones sobre profesionales (Filament)
 * siguen como sin policy, porque Filament no la consulta si el método no existe.
 */
class ProfesionalPolicy
{
    /**
     * Si el actor puede desactivar al profesional.
     *
     * @param User $actor Quien desactiva.
     * @param Profesional $profesional Profesional que se desactiva.
     *
     * @return bool
     */
    public function desactivar(User $actor, Profesional $profesional): bool
    {
        $usuario = $profesional->usuario;

        return $usuario !== null
            ? Gate::forUser($actor)->allows('desactivar', $usuario)
            : $this->porUoDeAdscripcion($actor, $profesional);
    }

    /**
     * Si el actor puede reactivar al profesional: por su cuenta, si la tiene (L9 bis); si no,
     * por la UO de adscripción directa, como al desactivarlo.
     *
     * @param User $actor Quien reactiva.
     * @param Profesional $profesional Profesional inactivo.
     *
     * @return bool
     */
    public function reactivar(User $actor, Profesional $profesional): bool
    {
        if ($profesional->activo) {
            return false;
        }

        $usuario = $profesional->usuario;

        if ($usuario === null) {
            return $this->porUoDeAdscripcion($actor, $profesional);
        }

        // Una cuenta ya activa (reactivada desde el backoffice) se juzga como si siguiera
        // desactivada: lo que cuenta es quién la tenía en su ámbito
        return $usuario->estaDesactivado()
            ? Gate::forUser($actor)->allows('reactivar', $usuario)
            : ! $actor->is($usuario)
                && (app(AmbitoGestionUsuarios::class)->esGlobal($actor) || Gate::forUser($actor)->allows('desactivar', $usuario));
    }

    /**
     * Profesional sin cuenta: por la UO de su adscripción directa.
     *
     * @param User $actor
     * @param Profesional $profesional
     *
     * @return bool
     */
    private function porUoDeAdscripcion(User $actor, Profesional $profesional): bool
    {
        if (app(AmbitoGestionUsuarios::class)->esGlobal($actor)) {
            return true;
        }

        // Pendiente D-0 (DS-2026-12-01-10): sustituir el rol `supervision` por el permiso `usuario.desactivar_equipo`
        return ($actor->can('usuario.dar_baja') || $actor->hasRole('supervision'))
            && $profesional->unidad_organizativa_id !== null
            && in_array($profesional->unidad_organizativa_id, $actor->uoSubtreeIds(), true);
    }
}
