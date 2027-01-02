<?php

namespace App\Exceptions\Anonimizacion;

use RuntimeException;

class PerfilAnonimizacionInvalidoException extends RuntimeException
{
    public function __construct(string $perfilId, string $motivo)
    {
        parent::__construct("El perfil de anonimización '{$perfilId}' no es válido: {$motivo}");
    }
}
