<?php

namespace Modules\Encuestas\Policies;

use App\Models\User;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;

/**
 * Gestión de la recogida (§7.2 y §8 del diseño): `encuestas.gestionar_recogida` con el centro en
 * su ámbito de supervisión (su centro o, desde una UO superior, sus descendientes, en lectura) o
 * `ambito.global`. No depende de la opción del tipo: desactivarla no oculta lo registrado (TF-ESA-03).
 * Se registra con Gate::define (`encuestas-gestion-ver`), porque no hay modelo de la gestión.
 */
class GestionRecogidaPolicy
{
    public function __construct(private readonly CentroDeUsuario $centros) {}

    public function ver(User $usuario, Centro $centro): bool
    {
        return $usuario->can('encuestas.gestionar_recogida')
            && ($usuario->can('ambito.global') || $this->centros->supervisa($usuario, $centro));
    }
}
