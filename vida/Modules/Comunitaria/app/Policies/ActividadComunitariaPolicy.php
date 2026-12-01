<?php

namespace Modules\Comunitaria\Policies;

use App\Models\User;
use Modules\Centro\Models\Centro;
use Modules\Comunitaria\Models\ActividadComunitaria;
use Modules\Comunitaria\Models\SesionActividadComunitaria;
use Modules\Comunitaria\Policies\Concerns\ReglasComunitaria;

/**
 * Permisos sobre las actividades comunitarias y sus sesiones (§6 del diseño): las ve quien lee el
 * centro; las crea, cambia, cancela y marca realizadas la supervisión del centro (RN-05); cada
 * sesión la cierra la supervisión o un profesional de la sesión (RN-12).
 */
class ActividadComunitariaPolicy
{
    use ReglasComunitaria;

    /**
     * Ver una actividad.
     *
     * @param User $usuario
     * @param ActividadComunitaria $actividad
     *
     * @return bool
     */
    public function view(User $usuario, ActividadComunitaria $actividad): bool
    {
        return $this->leeCentro($usuario, $actividad->centro);
    }

    /**
     * Crear una actividad del centro.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function create(User $usuario, Centro $centro): bool
    {
        return $this->gestionaCentro($usuario, $centro);
    }

    /**
     * Cambiar la actividad, sus sesiones, cancelarla, borrarla o marcarla realizada.
     *
     * @param User $usuario
     * @param ActividadComunitaria $actividad
     *
     * @return bool
     */
    public function update(User $usuario, ActividadComunitaria $actividad): bool
    {
        return $this->gestionaCentro($usuario, $actividad->centro);
    }

    /**
     * Cerrar una sesión con el recuento y corregirlo: la supervisión o un profesional de la sesión.
     *
     * @param User $usuario
     * @param SesionActividadComunitaria $sesion
     *
     * @return bool
     */
    public function cerrarSesion(User $usuario, SesionActividadComunitaria $sesion): bool
    {
        return ReunionComunitariaPolicy::gestionaOEstaConvocado($this, $usuario, $sesion->evento);
    }

    /**
     * Acceso público a la regla de gestión (para ReunionComunitariaPolicy::gestionaOEstaConvocado()).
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
