<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Ambito\AmbitoGestionUsuarios;
use Modules\Intervencion\Services\Asignacion\SalidaCentroService;

/**
 * Quién puede desactivar y reactivar la cuenta de un usuario (RN-20, L9 bis).
 *
 * Nunca uno mismo. La administración del sistema (sin límite de ámbito), a cualquiera.
 * La administración de usuarios y la supervisión, a quien está (o estaba, al reactivar)
 * adscrito a una UO de su subárbol. Es la regla que tenía `SalidaCentroService`, movida aquí
 * sin cambios (autorización solo en policies, Fase 1).
 *
 * Solo define estas dos acciones: el resto de comprobaciones sobre usuarios (Filament) siguen
 * como sin policy, porque Filament no la consulta si el método no existe.
 */
class UserPolicy
{
    /**
     * Si el actor puede desactivar la cuenta del usuario.
     *
     * @param User $actor Quien desactiva.
     * @param User $usuario Cuenta que se desactiva.
     *
     * @return bool
     */
    public function desactivar(User $actor, User $usuario): bool
    {
        if ($actor->is($usuario)) {
            return false;
        }

        if (app(AmbitoGestionUsuarios::class)->esGlobal($actor)) {
            return true;
        }

        if (! $this->gestionaEquipo($actor)) {
            return false;
        }

        return $usuario->adscripcionesVigentes()->whereIn('unidad_organizativa_id', $actor->uoSubtreeIds())->exists();
    }

    /**
     * Si el actor puede reactivar la cuenta del usuario: solo una cuenta desactivada, y quien
     * tenía en su ámbito alguna de las adscripciones que se cerraron al desactivarla.
     *
     * @param User $actor Quien reactiva.
     * @param User $usuario Cuenta desactivada.
     *
     * @return bool
     */
    public function reactivar(User $actor, User $usuario): bool
    {
        if ($actor->is($usuario) || ! $usuario->estaDesactivado()) {
            return false;
        }

        if (app(AmbitoGestionUsuarios::class)->esGlobal($actor)) {
            return true;
        }

        if (! $this->gestionaEquipo($actor)) {
            return false;
        }

        return app(SalidaCentroService::class)->adscripcionesCerradasAlDesactivar($usuario)
            ->whereIn('unidad_organizativa_id', $actor->uoSubtreeIds())
            ->exists();
    }

    /**
     * Si el actor gestiona cuentas de su ámbito: la administración de usuarios (`usuario.dar_baja`;
     * la del sistema ya pasó por el ámbito global) o la supervisión.
     *
     * @param User $actor
     *
     * @return bool
     */
    private function gestionaEquipo(User $actor): bool
    {
        // Pendiente D-0 (DS-2026-12-01-10): sustituir el rol `supervision` por el permiso `usuario.desactivar_equipo`
        return $actor->can('usuario.dar_baja') || $actor->hasRole('supervision');
    }
}
