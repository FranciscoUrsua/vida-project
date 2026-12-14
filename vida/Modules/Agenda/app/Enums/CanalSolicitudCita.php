<?php

namespace Modules\Agenda\Enums;

/**
 * Por dónde llega la petición de una cita del canal interno. Se guarda para
 * medir demanda y demora por canal (docs/modulo-citas.md §2.2).
 */
enum CanalSolicitudCita: string
{
    case Presencial = 'presencial';
    case Telefonico = 'telefonico';
    case Interno = 'interno';
    case Seguimiento = 'seguimiento';

    public function label(): string
    {
        return match ($this) {
            self::Presencial => 'Presencial',
            self::Telefonico => 'Teléfono',
            self::Interno => 'Solicitud interna',
            self::Seguimiento => 'Seguimiento de plan',
        };
    }

    /**
     * Canales de la ventanilla (dar cita, cita nueva y cita directa): la persona está delante o
     * al teléfono.
     *
     * @return list<self>
     */
    public static function deVentanilla(): array
    {
        return [self::Presencial, self::Telefonico];
    }

    /** El canal elegido en la ventanilla: lo que no es teléfono es presencial. */
    public static function desdeVentanilla(?string $valor): self
    {
        return $valor === self::Telefonico->value ? self::Telefonico : self::Presencial;
    }
}
