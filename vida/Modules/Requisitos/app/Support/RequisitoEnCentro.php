<?php

namespace Modules\Requisitos\Support;

use Modules\Centro\Models\Centro;

/** Un requisito que aplica a la persona en uno de sus centros, con su resultado de hoy. */
final readonly class RequisitoEnCentro
{
    public function __construct(
        public Centro $centro,
        public DetalleVerificacion $detalle,
        public ResultadoVerificacion $verificacion,
    ) {}
}
