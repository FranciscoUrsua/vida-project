<?php

namespace Modules\Ciudadania\Enums;

/**
 * Ámbitos del alcance de una medida de apoyo o de una guarda de hecho, y del ámbito de
 * representación de un tipo de consentimiento (docs/modulo-consentimientos.md §3 y §5).
 */
enum AmbitoRepresentacion: string
{
    case Datos = 'datos';
    case Imagen = 'imagen';
    case AtencionPsicologica = 'atencion_psicologica';
    case Actividades = 'actividades';
    case IntervencionSocial = 'intervencion_social';
    case Economico = 'economico';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Datos => 'Datos personales',
            self::Imagen => 'Imagen',
            self::AtencionPsicologica => 'Atención psicológica',
            self::Actividades => 'Actividades',
            self::IntervencionSocial => 'Intervención social',
            self::Economico => 'Económico',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
