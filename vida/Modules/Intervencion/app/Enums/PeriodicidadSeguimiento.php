<?php

namespace Modules\Intervencion\Enums;

/**
 * Periodicidad de seguimiento de un plan: los valores de la columna enum
 * `planes_intervencion.periodicidad_seguimiento`. El tipo de plan propone una (RN-PFE-05).
 */
enum PeriodicidadSeguimiento: string
{
    case Mensual = 'mensual';
    case Bimestral = 'bimestral';
    case Trimestral = 'trimestral';
    case Semestral = 'semestral';
    case Anual = 'anual';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Mensual => 'Mensual',
            self::Bimestral => 'Bimestral',
            self::Trimestral => 'Trimestral',
            self::Semestral => 'Semestral',
            self::Anual => 'Anual',
        };
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        $opciones = [];
        foreach (self::cases() as $caso) {
            $opciones[$caso->value] = $caso->etiqueta();
        }

        return $opciones;
    }
}
