<?php

namespace App\Exceptions\Anonimizacion;

use LogicException;

class PerfilExportacionNoEliminableException extends LogicException
{
    public function __construct(string $codigo)
    {
        parent::__construct("El perfil de exportación '{$codigo}' se conserva y no puede borrarse.");
    }
}
