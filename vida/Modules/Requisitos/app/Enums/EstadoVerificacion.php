<?php

namespace Modules\Requisitos\Enums;

/** RN-10: indeterminado nunca es cumple; a efectos del nivel cuenta como no cumple. */
enum EstadoVerificacion: string
{
    case Cumple = 'cumple';
    case CumpleConAviso = 'cumple_con_aviso';
    case NoCumple = 'no_cumple';
    case Indeterminado = 'indeterminado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Cumple => 'Cumple',
            self::CumpleConAviso => 'Cumple, con aviso',
            self::NoCumple => 'No cumple',
            self::Indeterminado => 'No se puede comprobar',
        };
    }

    public function pasa(): bool
    {
        return $this === self::Cumple || $this === self::CumpleConAviso;
    }
}
