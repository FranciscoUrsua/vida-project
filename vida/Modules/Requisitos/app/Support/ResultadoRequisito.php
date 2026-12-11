<?php

namespace Modules\Requisitos\Support;

use Modules\Requisitos\Enums\EstadoVerificacion;

/**
 * Resultado de un requisito para una persona. El motivo es para el profesional: no lleva datos de
 * la persona, y si el requisito es reservado se sustituye al mostrarlo (TipoRequisito::descripcion).
 */
final readonly class ResultadoRequisito
{
    /**
     * @param string|null $motivo Por qué no cumple o qué dato falta («Falta la fecha de nacimiento»).
     * @param bool $borrador El requisito se cumple con un texto aún no validado (RN-18): solo se señala.
     * @param string|null $atajo URL para resolverlo (p. ej. la ficha de la persona).
     */
    public function __construct(
        public EstadoVerificacion $estado,
        public ?string $motivo = null,
        public bool $borrador = false,
        public ?string $atajo = null,
    ) {}

    public static function cumple(bool $borrador = false): self
    {
        return new self(EstadoVerificacion::Cumple, borrador: $borrador);
    }

    public static function noCumple(string $motivo, ?string $atajo = null): self
    {
        return new self(EstadoVerificacion::NoCumple, $motivo, atajo: $atajo);
    }

    public static function indeterminado(string $motivo, ?string $atajo = null): self
    {
        return new self(EstadoVerificacion::Indeterminado, $motivo, atajo: $atajo);
    }
}
