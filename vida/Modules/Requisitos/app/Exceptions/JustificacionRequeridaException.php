<?php

namespace Modules\Requisitos\Exceptions;

use DomainException;
use Modules\Requisitos\Support\ResultadoVerificacion;

/** Hay requisitos salvables sin cumplir y falta una justificación de al menos 20 caracteres. */
class JustificacionRequeridaException extends DomainException
{
    public function __construct(public readonly ResultadoVerificacion $resultado, string $mensaje)
    {
        parent::__construct($mensaje);
    }
}
