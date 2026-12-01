<?php

namespace Modules\Comunitaria\Support;

use Modules\Agenda\Models\EventoAgenda;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Models\EspacioComunitario;

/**
 * Enlaces y textos de presentación del módulo: a dónde lleva un evento dinamizador (su reunión o
 * su actividad, que es donde se edita, paso 1.3) y la ficha de un espacio o una entidad.
 */
final class EnlaceComunitario
{
    /**
     * Pantalla del módulo de un evento dinamizador, o null si no es de comunitaria.
     *
     * @param EventoAgenda $evento
     *
     * @return string|null
     */
    public static function deEvento(EventoAgenda $evento): ?string
    {
        if ($evento->reunionComunitaria !== null) {
            return route('comunitaria.reunion', $evento->reunionComunitaria);
        }

        if ($evento->sesionActividadComunitaria !== null) {
            return route('comunitaria.actividad', $evento->sesionActividadComunitaria->actividad_comunitaria_id);
        }

        return null;
    }

    /**
     * Ficha de un espacio o una entidad.
     *
     * @param EspacioComunitario|EntidadComunitaria $elemento
     *
     * @return string
     */
    public static function deElemento(EspacioComunitario|EntidadComunitaria $elemento): string
    {
        return $elemento instanceof EspacioComunitario
            ? route('comunitaria.espacio', $elemento)
            : route('comunitaria.entidad', $elemento);
    }

    /**
     * «Reunión» o «Sesión» y su contexto (espacio, entidad o actividad).
     *
     * @param EventoAgenda $evento
     *
     * @return string
     */
    public static function contexto(EventoAgenda $evento): string
    {
        if ($evento->reunionComunitaria !== null) {
            return 'Reunión · '.$evento->reunionComunitaria->vinculo->vinculable->nombre;
        }

        if ($evento->sesionActividadComunitaria !== null) {
            return 'Sesión · '.$evento->sesionActividadComunitaria->actividad->titulo;
        }

        return $evento->titulo;
    }
}
