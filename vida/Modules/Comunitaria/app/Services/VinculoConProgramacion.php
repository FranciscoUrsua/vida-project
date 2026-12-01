<?php

namespace Modules\Comunitaria\Services;

use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Modules\Agenda\Models\EventoAgenda;

/**
 * Rechazo de la baja de un vínculo con reuniones o sesiones futuras programadas: lleva esos
 * eventos para enseñarlos, y no deja continuar hasta que se cancelen (§2.4 del diseño).
 */
class VinculoConProgramacion extends DomainException
{
    /**
     * @param Collection<int, EventoAgenda> $eventos Reuniones o sesiones pendientes.
     */
    public function __construct(public readonly Collection $eventos)
    {
        parent::__construct('El vínculo tiene reuniones o sesiones programadas: cancélalas antes de darlo de baja ('
            .$eventos->map(fn (EventoAgenda $e) => $e->titulo.', '.$e->fecha->format('d/m/Y'))->implode('; ').').');
    }
}
