<?php

namespace App\Enums;

/** Tipos de documento que admiten el alta y la ficha de la persona. */
enum TipoDocumento: string
{
    case Nif = 'nif';
    case Nie = 'nie';
    case Pasaporte = 'pasaporte';

    /** Si tiene letra de control que comprobar (LHF-04). */
    public function comprobable(): bool
    {
        return match ($this) {
            self::Nif, self::Nie => true,
            self::Pasaporte => false,
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
