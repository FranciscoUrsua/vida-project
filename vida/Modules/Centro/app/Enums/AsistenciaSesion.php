<?php

namespace Modules\Centro\Enums;

enum AsistenciaSesion: string
{
    case Asistio = 'asistio';
    case NoAsistio = 'no_asistio';
    case Desconocida = 'desconocida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Asistio => 'Asistió',
            self::NoAsistio => 'No asistió',
            self::Desconocida => 'Desconocida',
        };
    }
}
