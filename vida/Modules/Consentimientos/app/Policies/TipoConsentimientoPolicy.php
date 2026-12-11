<?php

namespace Modules\Consentimientos\Policies;

use App\Models\User;
use Modules\Consentimientos\Models\TipoConsentimiento;

/**
 * El catálogo (tipos, versiones, reglas y vías) lo gestiona solo adm_sistema (RN-01), con el permiso
 * de la configuración del sistema. Un tipo con registros no se borra: se desactiva.
 */
class TipoConsentimientoPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $this->configura($usuario);
    }

    public function view(User $usuario, TipoConsentimiento $tipo): bool
    {
        return $this->configura($usuario);
    }

    public function create(User $usuario): bool
    {
        return $this->configura($usuario);
    }

    public function update(User $usuario, TipoConsentimiento $tipo): bool
    {
        return $this->configura($usuario);
    }

    public function delete(User $usuario, TipoConsentimiento $tipo): bool
    {
        return $this->configura($usuario) && ! $tipo->tieneRegistros();
    }

    private function configura(User $usuario): bool
    {
        return $usuario->can('configuracion.acceder');
    }
}
