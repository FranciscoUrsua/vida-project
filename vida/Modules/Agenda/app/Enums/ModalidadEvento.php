<?php

namespace Modules\Agenda\Enums;

/**
 * Dónde se celebra un evento. Solo la modalidad externa tiene ubicación propia y
 * desplazamiento (RN-07 del módulo de intervención comunitaria).
 */
enum ModalidadEvento: string
{
    case Centro = 'centro';
    case Externa = 'externa';
    case EnLinea = 'en_linea';

    /**
     * Etiqueta legible de la modalidad.
     *
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Centro => 'En el centro',
            self::Externa => 'Externa',
            self::EnLinea => 'En línea',
        };
    }
}
