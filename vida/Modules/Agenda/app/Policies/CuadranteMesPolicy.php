<?php

namespace Modules\Agenda\Policies;

use App\Models\User;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;

class CuadranteMesPolicy
{
    public function __construct(private readonly CentroDeUsuario $centros) {}

    /**
     * Ajustar el cuadrante (DS-2026-12-03-07): la supervisión adscrita al centro, como el resto
     * de la organización de su agenda (B7: los casos y la agenda son del centro).
     */
    public function ajustar(User $usuario, CuadranteMes $cuadrante): bool
    {
        $centro = Centro::find($cuadrante->centro_id);

        return $centro !== null
            && $this->centros->supervisa($usuario, $centro)
            && $this->centros->adscritoA($usuario, $centro);
    }
}
