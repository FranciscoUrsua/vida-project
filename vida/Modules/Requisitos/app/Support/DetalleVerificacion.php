<?php

namespace Modules\Requisitos\Support;

use Modules\Requisitos\Models\RequisitoAccion;

final readonly class DetalleVerificacion
{
    public function __construct(
        public RequisitoAccion $requisito,
        public ResultadoRequisito $resultado,
    ) {}

    /** No pasa: no cumple o indeterminado (RN-10). */
    public function falla(): bool
    {
        return ! $this->resultado->estado->pasa();
    }
}
