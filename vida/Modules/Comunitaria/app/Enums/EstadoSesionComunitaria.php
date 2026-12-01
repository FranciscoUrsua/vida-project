<?php

namespace Modules\Comunitaria\Enums;

/**
 * Estado de una sesión de actividad comunitaria (§2.6.1 del diseño). Solo la programada se
 * mueve, se cancela o se cierra con el recuento; la realizada guarda los asistentes.
 */
enum EstadoSesionComunitaria: string
{
    case Programada = 'programada';
    case Realizada = 'realizada';
    case Cancelada = 'cancelada';

    /**
     * Etiqueta legible del estado.
     *
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Programada => 'Programada',
            self::Realizada => 'Realizada',
            self::Cancelada => 'Cancelada',
        };
    }
}
