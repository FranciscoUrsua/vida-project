<?php

namespace Modules\Comunitaria\Policies;

use App\Models\User;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Centro\Models\Centro;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Policies\Concerns\ReglasComunitaria;

/**
 * Permisos sobre las reuniones comunitarias (§6 del diseño): las ve quien lee el centro; las
 * programa, cambia y cancela la supervisión del centro (RN-05); las cierra y corrige la
 * supervisión o cualquier profesional convocado (RN-12).
 */
class ReunionComunitariaPolicy
{
    use ReglasComunitaria;

    /**
     * Ver una reunión (con notas y acuerdos).
     *
     * @param User $usuario
     * @param ReunionComunitaria $reunion
     *
     * @return bool
     */
    public function view(User $usuario, ReunionComunitaria $reunion): bool
    {
        return $this->leeCentro($usuario, $reunion->evento->centro);
    }

    /**
     * Programar una reunión en el centro.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function programar(User $usuario, Centro $centro): bool
    {
        return $this->gestionaCentro($usuario, $centro);
    }

    /**
     * Cambiar una reunión.
     *
     * @param User $usuario
     * @param ReunionComunitaria $reunion
     *
     * @return bool
     */
    public function update(User $usuario, ReunionComunitaria $reunion): bool
    {
        return $this->gestionaCentro($usuario, $reunion->evento->centro);
    }

    /**
     * Cancelar una reunión.
     *
     * @param User $usuario
     * @param ReunionComunitaria $reunion
     *
     * @return bool
     */
    public function cancelar(User $usuario, ReunionComunitaria $reunion): bool
    {
        return $this->update($usuario, $reunion);
    }

    /**
     * Marcarla celebrada y corregir su cierre: la supervisión o un convocado (RN-12).
     *
     * @param User $usuario
     * @param ReunionComunitaria $reunion
     *
     * @return bool
     */
    public function cerrar(User $usuario, ReunionComunitaria $reunion): bool
    {
        return self::gestionaOEstaConvocado($this, $usuario, $reunion->evento);
    }

    /**
     * Si el usuario gestiona el centro del evento o está convocado a él, con el módulo activo.
     *
     * @param ReunionComunitariaPolicy|ActividadComunitariaPolicy $policy
     * @param User $usuario
     * @param EventoAgenda $evento
     *
     * @return bool
     */
    public static function gestionaOEstaConvocado(ReunionComunitariaPolicy|ActividadComunitariaPolicy $policy, User $usuario, EventoAgenda $evento): bool
    {
        $centro = $evento->centro;
        if (! $centro->tieneComunitaria()) {
            return false;
        }

        return $policy->gestiona($usuario, $centro)
            || $evento->profesionales()->where('users.id', $usuario->id)->exists();
    }

    /**
     * Acceso público a la regla de gestión (para gestionaOEstaConvocado()).
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function gestiona(User $usuario, Centro $centro): bool
    {
        return $this->gestionaCentro($usuario, $centro);
    }
}
