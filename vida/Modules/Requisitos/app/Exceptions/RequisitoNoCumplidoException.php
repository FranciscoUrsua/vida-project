<?php

namespace Modules\Requisitos\Exceptions;

use DomainException;
use Modules\Requisitos\Support\ResultadoVerificacion;

/** Un requisito bloqueante no se cumple o no se puede comprobar: la acción no se hace (RN-14). */
class RequisitoNoCumplidoException extends DomainException
{
    public function __construct(public readonly ResultadoVerificacion $resultado)
    {
        parent::__construct('No se puede hacer: hay un requisito obligatorio sin cumplir.');
    }
}
