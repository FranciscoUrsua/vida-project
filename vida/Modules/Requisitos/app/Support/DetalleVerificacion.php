<?php

namespace Modules\Requisitos\Support;

use App\Support\Ui\Tono;
use Modules\Requisitos\Enums\EstadoVerificacion;
use Modules\Requisitos\Enums\NivelRequisito;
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

    /** Verde si cumple, gris si no se puede comprobar, rojo si bloquea y ámbar si avisa o se salva con justificación (§7.3). */
    public function tono(): Tono
    {
        return match (true) {
            $this->resultado->estado === EstadoVerificacion::Cumple => Tono::Exito,
            $this->resultado->estado === EstadoVerificacion::Indeterminado => Tono::Neutro,
            $this->resultado->estado === EstadoVerificacion::CumpleConAviso => Tono::Aviso,
            $this->requisito->nivel === NivelRequisito::Bloqueante => Tono::Peligro,
            default => Tono::Aviso,
        };
    }
}
