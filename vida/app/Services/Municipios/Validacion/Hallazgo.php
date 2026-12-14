<?php

namespace App\Services\Municipios\Validacion;

/** Un error o un aviso de la validación de un paquete municipal: en qué fichero, dónde y qué pasa. */
final class Hallazgo
{
    public function __construct(
        public readonly string $fichero,
        public readonly string $donde,
        public readonly string $mensaje,
    ) {}

    public function __toString(): string
    {
        return $this->fichero.($this->donde !== '' ? ' · '.$this->donde : '').': '.$this->mensaje;
    }
}
