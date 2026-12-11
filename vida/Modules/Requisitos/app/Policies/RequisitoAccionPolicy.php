<?php

namespace Modules\Requisitos\Policies;

use App\Models\User;
use Modules\Requisitos\Models\RequisitoAccion;

/**
 * Los requisitos de acción los configura solo adm_sistema (§8 del diseño), con el permiso de la
 * configuración del sistema. No se borran: se desactivan (las justificaciones los citan).
 */
class RequisitoAccionPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $this->configura($usuario);
    }

    public function view(User $usuario, RequisitoAccion $requisito): bool
    {
        return $this->configura($usuario);
    }

    public function create(User $usuario): bool
    {
        return $this->configura($usuario);
    }

    public function update(User $usuario, RequisitoAccion $requisito): bool
    {
        return $this->configura($usuario);
    }

    public function delete(User $usuario, RequisitoAccion $requisito): bool
    {
        return false;
    }

    private function configura(User $usuario): bool
    {
        return $usuario->can('configuracion.acceder');
    }
}
