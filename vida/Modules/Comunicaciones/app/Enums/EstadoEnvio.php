<?php

namespace Modules\Comunicaciones\Enums;

enum EstadoEnvio: string
{
    case Encolado = 'encolado';
    case Enviado = 'enviado';
    case Simulado = 'simulado';
    case Fallido = 'fallido';
    case SinCanal = 'sin_canal';

    public function label(): string
    {
        return match ($this) {
            self::Encolado => 'En cola',
            self::Enviado => 'Enviado',
            self::Simulado => 'Simulado',
            self::Fallido => 'Fallido',
            self::SinCanal => 'Sin canal',
        };
    }
}
