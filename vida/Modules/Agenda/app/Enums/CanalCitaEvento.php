<?php

namespace Modules\Agenda\Enums;

/**
 * Canal por el que se hace una acción registrada en el historial de la cita.
 */
enum CanalCitaEvento: string
{
    case Presencial = 'presencial';
    case Telefonico = 'telefonico';
    case Interno = 'interno';
    case Api = 'api';

    public function label(): string
    {
        return match ($this) {
            self::Presencial => 'Presencial',
            self::Telefonico => 'Teléfono',
            self::Interno => 'Interno',
            self::Api => 'API externa',
        };
    }

    /** Canal de una acción hecha desde una pantalla (P7 del cierre de la 1.0): sin canal conocido, interno. */
    public static function desdeFormulario(?string $valor): self
    {
        return match ($valor) {
            self::Presencial->value => self::Presencial,
            self::Telefonico->value => self::Telefonico,
            default => self::Interno,
        };
    }

    /** Canal de la cita que se da en el momento de crear su solicitud (ventanilla o teléfono). */
    public static function desdeSolicitud(CanalSolicitudCita $canal): self
    {
        return self::desdeFormulario($canal->value);
    }

    /** Valores que ofrecen las pantallas que actúan en nombre de una persona. */
    public const VALORES_FORMULARIO = 'presencial,telefonico,interno';
}
