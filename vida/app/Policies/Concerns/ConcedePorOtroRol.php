<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Si un permiso le llega al usuario por un rol distinto del excluido. Lo usan las reglas de «la
 * supervisión sola no…, salvo que otro rol del usuario lo conceda» (B3 de estabilización y
 * B3/B5 de los bloqueantes de la 1.0).
 */
trait ConcedePorOtroRol
{
    private function otroRolConcede(User $usuario, string $permiso, string $rolExcluido): bool
    {
        return $usuario->roles()
            ->where('name', '!=', $rolExcluido)
            ->whereHas('permissions', fn (Builder $permisos) => $permisos->where('name', $permiso))
            ->exists();
    }
}
