<?php

namespace Modules\Agenda\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Centro\Models\Centro;

/**
 * Eventos internos de la agenda de la supervisión (cierre de la 1.0, fase 1, paso 2): crear y editar
 * pasan por aquí, en una transacción, con el bloqueo de agenda de los convocados. Al editar se liberan
 * los huecos que ya no corresponden y se bloquean los nuevos (fecha, hora o convocados); con citas
 * confirmadas en la franja nueva se hace lo mismo que al crear: el hueco reservado no se toca.
 */
class EventoInternoService
{
    public function __construct(private readonly BloqueoAgendaEventoService $bloqueo) {}

    /**
     * @param array{titulo: string, fecha: string, hora_inicio: string, hora_fin: string, tipo_evento: string, espacio_id: int|null} $datos
     * @param list<int> $profesionalIds
     *
     * @return array{evento: EventoAgenda, conflictos: array<int, Collection<int, Cita>>}
     */
    public function crear(Centro $centro, array $datos, array $profesionalIds, User $actor): array
    {
        return DB::transaction(function () use ($centro, $datos, $profesionalIds, $actor): array {
            $evento = EventoAgenda::create($datos + ['centro_id' => $centro->id, 'creado_por_id' => $actor->id]);
            $conflictos = $profesionalIds === [] ? [] : $this->bloqueo->agregarProfesionales($evento, $profesionalIds);

            return ['evento' => $evento, 'conflictos' => $conflictos];
        });
    }

    /**
     * @param array{titulo: string, fecha: string, hora_inicio: string, hora_fin: string, tipo_evento: string, espacio_id: int|null} $datos
     * @param list<int> $profesionalIds Convocados que quedan.
     *
     * @return array<int, Collection<int, Cita>> Citas confirmadas que chocan con la franja nueva, por profesional.
     */
    public function modificar(EventoAgenda $evento, array $datos, array $profesionalIds): array
    {
        return DB::transaction(function () use ($evento, $datos, $profesionalIds): array {
            $franjaAnterior = $evento->franjaBloqueo();
            $antes = $evento->profesionales()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
            $profesionalIds = array_values(array_unique(array_map('intval', $profesionalIds)));
            $salen = array_values(array_diff($antes, $profesionalIds));
            $entran = array_values(array_diff($profesionalIds, $antes));

            // Quien sale recupera su franja (la anterior) antes de cambiar nada
            if ($salen !== []) {
                $this->bloqueo->liberar($evento, $salen);
                $evento->profesionales()->detach($salen);
            }

            $evento->update($datos);
            $evento->profesionales()->syncWithoutDetaching($entran);

            return $this->bloqueo->recalcular($evento, $franjaAnterior);
        });
    }
}
