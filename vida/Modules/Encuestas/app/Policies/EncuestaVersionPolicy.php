<?php

namespace Modules\Encuestas\Policies;

use App\Models\User;
use Modules\Encuestas\Enums\EstadoVersion;
use Modules\Encuestas\Models\EncuestaVersion;

/**
 * La encuesta la diseña solo adm_sistema (RN-01, §8 del diseño), con el permiso de configuración
 * del backoffice. Una versión publicada o retirada no se toca (RN-02); un borrador se puede borrar.
 */
class EncuestaVersionPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $this->disena($usuario);
    }

    public function view(User $usuario, EncuestaVersion $version): bool
    {
        return $this->disena($usuario);
    }

    public function create(User $usuario): bool
    {
        return $this->disena($usuario);
    }

    public function update(User $usuario, EncuestaVersion $version): bool
    {
        return $this->disena($usuario) && $version->estado === EstadoVersion::Borrador;
    }

    public function publicar(User $usuario, EncuestaVersion $version): bool
    {
        return $this->update($usuario, $version);
    }

    public function delete(User $usuario, EncuestaVersion $version): bool
    {
        return $this->update($usuario, $version);
    }

    private function disena(User $usuario): bool
    {
        return $usuario->can('configuracion.acceder');
    }
}
