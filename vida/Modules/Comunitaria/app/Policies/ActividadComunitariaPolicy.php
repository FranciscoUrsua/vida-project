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

    public function view(User $usuario, ActividadComunitaria $actividad): bool
    {
        return $this->leeCentro($usuario, $actividad->centro);
    }

    public function create(User $usuario, Centro $centro): bool
    {
        return $this->gestionaCentro($usuario, $centro);
    }

    /** Cambiar la actividad, sus sesiones, cancelarla, borrarla o marcarla realizada. */
    public function update(User $usuario, ActividadComunitaria $actividad): bool
    {
        return $this->gestionaCentro($usuario, $actividad->centro);
    }

    /** Cerrar una sesión con el recuento y corregirlo: la supervisión o un profesional de la sesión. */
    public function cerrarSesion(User $usuario, SesionActividadComunitaria $sesion): bool
    {
        return ReunionComunitariaPolicy::gestionaOEstaConvocado($this, $usuario, $sesion->evento);
    }

    /** Acceso público a la regla de gestión (para ReunionComunitariaPolicy::gestionaOEstaConvocado()). */
    public function gestiona(User $usuario, Centro $centro): bool
    {
        return $this->gestionaCentro($usuario, $centro);
    }
}
