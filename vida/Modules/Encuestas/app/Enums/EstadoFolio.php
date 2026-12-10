<?php

namespace Modules\Encuestas\Enums;

enum EstadoFolio: string
{
    case Pendiente = 'pendiente';
    case Grabado = 'grabado';
    case Anulado = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Grabado => 'Grabado',
            self::Anulado => 'Anulado',
        };
    }
}
