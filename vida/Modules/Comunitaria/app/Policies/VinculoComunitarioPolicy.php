<?php

namespace Modules\Comunitaria\Policies;

use App\Models\User;
use Modules\Centro\Models\Centro;
use Modules\Comunitaria\Models\VinculoComunitario;
use Modules\Comunitaria\Policies\Concerns\ReglasComunitaria;

/**
 * Permisos sobre los vínculos de un centro con el directorio (§6 del diseño). Los ven quienes
 * leen el centro; los crean, editan y dan de baja la supervisión del centro y, por
 * `comunitaria.vinculos_administrar`, la administración del sistema (DS-2026-12-01-17).
 */
class VinculoComunitarioPolicy
{
    use ReglasComunitaria;

    /**
     * Ver los vínculos del centro.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function viewAny(User $usuario, Centro $centro): bool
    {
        return $this->leeCentro($usuario, $centro);
    }

    /**
     * Ver un vínculo.
     *
     * @param User $usuario
     * @param VinculoComunitario $vinculo
     *
     * @return bool
     */
    public function view(User $usuario, VinculoComunitario $vinculo): bool
    {
        return $this->leeCentro($usuario, $vinculo->centro) || $usuario->can('comunitaria.vinculos_administrar');
    }

    /**
     * Crear un vínculo del centro.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function create(User $usuario, Centro $centro): bool
    {
        return $this->gestionaCentro($usuario, $centro) || $usuario->can('comunitaria.vinculos_administrar');
    }

    /**
     * Editar un vínculo activo.
     *
     * @param User $usuario
     * @param VinculoComunitario $vinculo
     *
     * @return bool
     */
    public function update(User $usuario, VinculoComunitario $vinculo): bool
    {
        return $vinculo->activo && $this->create($usuario, $vinculo->centro);
    }

    /**
     * Dar de baja un vínculo activo (el servicio comprueba lo programado).
     *
     * @param User $usuario
     * @param VinculoComunitario $vinculo
     *
     * @return bool
     */
    public function darDeBaja(User $usuario, VinculoComunitario $vinculo): bool
    {
        return $this->update($usuario, $vinculo);
    }
}
