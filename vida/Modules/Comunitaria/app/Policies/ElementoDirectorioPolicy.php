<?php

namespace Modules\Comunitaria\Policies;

use App\Models\User;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Models\EspacioComunitario;
use Modules\Comunitaria\Policies\Concerns\ReglasComunitaria;

/**
 * Permisos sobre un espacio o una entidad del directorio comunitario (§6 del diseño). El
 * directorio es común: lo ve cualquiera con `comunitaria.ver` y el módulo disponible, también de
 * otros centros; lo editan los profesionales con `comunitaria.directorio_editar` cuyo centro
 * activo tiene el módulo; lo da de baja solo quien tiene `comunitaria.directorio_baja`.
 */
abstract class ElementoDirectorioPolicy
{
    use ReglasComunitaria;

    /** Ver el directorio. */
    public function viewAny(User $usuario): bool
    {
        return $usuario->can('comunitaria.ver') && $this->moduloDisponible($usuario);
    }

    /** Ver la ficha y sus contactos. */
    public function view(User $usuario, EspacioComunitario|EntidadComunitaria $elemento): bool
    {
        return $this->viewAny($usuario);
    }

    public function create(User $usuario): bool
    {
        return $usuario->can('comunitaria.directorio_editar') && $this->moduloEnSuCentro($usuario);
    }

    /** Editar los datos (solo si está activo). */
    public function update(User $usuario, EspacioComunitario|EntidadComunitaria $elemento): bool
    {
        return $elemento->activo && $this->create($usuario);
    }

    public function darDeBaja(User $usuario, EspacioComunitario|EntidadComunitaria $elemento): bool
    {
        return $elemento->activo && $usuario->can('comunitaria.directorio_baja');
    }
}
