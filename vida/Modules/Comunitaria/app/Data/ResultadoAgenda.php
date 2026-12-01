<?php

namespace Modules\Comunitaria\Data;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\EventoAgenda;

/**
 * Resultado de programar o cambiar una reunión o sesión: el registro comunitario, su evento y
 * las citas confirmadas de cada convocado que caen en la franja (RN-08: no se mueven, se avisa).
 *
 * @template TRegistro of Model
 */
final readonly class ResultadoAgenda
{
    /**
     * @param TRegistro $registro Reunión o sesión.
     * @param EventoAgenda $evento
     * @param array<int, Collection<int, Cita>> $citasAfectadas usuarioId → citas
     */
    public function __construct(
        public Model $registro,
        public EventoAgenda $evento,
        public array $citasAfectadas,
    ) {}
}
