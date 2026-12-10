<?php

namespace Modules\Encuestas\Enums;

enum CanalEncuesta: string
{
    /** Sin pantalla en la v1: llegará con el portal del ciudadano (§2.1 del diseño). */
    case Autorrelleno = 'autorrelleno';
    case Papel = 'papel';
    case Entrevista = 'entrevista';

    public function label(): string
    {
        return match ($this) {
            self::Autorrelleno => 'Autorrelleno',
            self::Papel => 'Hoja en papel',
            self::Entrevista => 'Entrevista',
        };
    }
}
