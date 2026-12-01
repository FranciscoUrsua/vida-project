<?php

namespace Modules\Comunitaria\Policies;

use App\Models\User;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Policies\Concerns\ReglasComunitaria;

/**
 * Permisos sobre las personas de contacto del directorio (§6 del diseño): son del directorio,
 * no del vínculo. Las añaden, editan y dan de baja quienes editan el directorio.
 */
class ContactoComunitarioPolicy
{
    use ReglasComunitaria;

    /**
     * Añadir un contacto a un espacio o una entidad.
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function create(User $usuario): bool
    {
        return $usuario->can('comunitaria.directorio_editar') && $this->moduloEnSuCentro($usuario);
    }

    /**
     * Editar un contacto activo o marcarlo como referencia.
     *
     * @param User $usuario
     * @param ContactoComunitario $contacto
     *
     * @return bool
     */
    public function update(User $usuario, ContactoComunitario $contacto): bool
    {
        return $contacto->activo && $this->create($usuario);
    }

    /**
     * Dar de baja un contacto (el servicio comprueba RN-04).
     *
     * @param User $usuario
     * @param ContactoComunitario $contacto
     *
     * @return bool
     */
    public function darDeBaja(User $usuario, ContactoComunitario $contacto): bool
    {
        return $this->update($usuario, $contacto);
    }
}
