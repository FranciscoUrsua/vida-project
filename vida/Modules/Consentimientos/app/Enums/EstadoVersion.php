<?php

namespace Modules\Consentimientos\Enums;

enum EstadoVersion: string
{
    case Borrador = 'borrador';
    case Publicada = 'publicada';
    case Retirada = 'retirada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Publicada => 'Publicada',
            self::Retirada => 'Retirada',
        };
    }
}
