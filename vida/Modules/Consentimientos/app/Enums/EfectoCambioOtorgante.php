<?php

namespace Modules\Consentimientos\Enums;

/** Qué pasa cuando cambia quién debería consentir o se publica una versión que exige renovar (RN-07). */
enum EfectoCambioOtorgante: string
{
    case SigueVigente = 'sigue_vigente';
    case RequiereRenovacion = 'requiere_renovacion';
    case Caduca = 'caduca';

    public function etiqueta(): string
    {
        return match ($this) {
            self::SigueVigente => 'Sigue vigente',
            self::RequiereRenovacion => 'Requiere renovación (con periodo de gracia)',
            self::Caduca => 'Caduca',
        };
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $e) => [$e->value => $e->etiqueta()])->all();
    }
}
