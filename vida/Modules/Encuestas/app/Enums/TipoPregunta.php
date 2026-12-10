<?php

namespace Modules\Encuestas\Enums;

enum TipoPregunta: string
{
    case Escala010 = 'escala_0_10';
    case OpcionUnica = 'opcion_unica';
    case SiNo = 'si_no';

    public function label(): string
    {
        return match ($this) {
            self::Escala010 => 'Escala de 0 a 10',
            self::OpcionUnica => 'Opción única',
            self::SiNo => 'Sí / No',
        };
    }
}
