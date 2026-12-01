<?php

namespace Modules\Agenda\Enums;

/**
 * Estado de un evento de agenda. Un evento cancelado no bloquea slots ni cuenta como
 * «otro evento que cubre el slot» al liberar; uno celebrado ya no se mueve ni se cancela.
 */
enum EstadoEvento: string
{
    case Programado = 'programado';
    case Celebrado = 'celebrado';
    case Cancelado = 'cancelado';

    /**
     * Etiqueta legible del estado.
     *
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Programado => 'Programado',
            self::Celebrado => 'Celebrado',
            self::Cancelado => 'Cancelado',
        };
    }
}
