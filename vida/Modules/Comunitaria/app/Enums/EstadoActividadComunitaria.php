<?php

namespace Modules\Comunitaria\Enums;

/**
 * Estado de una actividad comunitaria (§2.6 del diseño). Decide qué se puede hacer con ella:
 * solo la acordada se borra; la programada tiene sesiones no canceladas; la realizada y la
 * cancelada ya no cambian.
 */
enum EstadoActividadComunitaria: string
{
    case Acordada = 'acordada';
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
            self::Acordada => 'Acordada',
            self::Programada => 'Programada',
            self::Realizada => 'Realizada',
            self::Cancelada => 'Cancelada',
        };
    }
}
