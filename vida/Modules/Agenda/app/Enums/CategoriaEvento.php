<?php

namespace Modules\Agenda\Enums;

/**
 * Categoría de un evento de agenda. Decide cómo bloquea slots y si admite ciudadanos
 * referenciados: la agenda dinamizadora (intervención comunitaria) bloquea los slots que se
 * solapan con su franja, desplazamiento incluido (DS-2026-12-01-16), y no admite ciudadanos
 * (RN-14 del módulo de intervención comunitaria).
 */
enum CategoriaEvento: string
{
    case Interna = 'interna';
    case Dinamizadora = 'dinamizadora';

    /**
     * Etiqueta legible de la categoría.
     *
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Interna => 'Agenda interna',
            self::Dinamizadora => 'Agenda dinamizadora',
        };
    }
}
