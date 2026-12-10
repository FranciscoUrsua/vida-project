<?php

namespace Modules\Encuestas\Enums;

enum EstadoVersion: string
{
    case Borrador = 'borrador';
    case Publicada = 'publicada';
    case Retirada = 'retirada';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Publicada => 'Publicada',
            self::Retirada => 'Retirada',
        };
    }
}
