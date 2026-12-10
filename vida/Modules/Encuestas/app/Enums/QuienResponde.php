<?php

namespace Modules\Encuestas\Enums;

enum QuienResponde: string
{
    case PersonaAtendida = 'persona_atendida';
    case FamiliarCuidador = 'familiar_cuidador';

    public function label(): string
    {
        return match ($this) {
            self::PersonaAtendida => 'La persona atendida',
            self::FamiliarCuidador => 'Un familiar o persona cuidadora',
        };
    }
}
