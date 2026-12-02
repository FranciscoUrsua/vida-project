<?php

namespace Modules\Agenda\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Models\Slot;

/**
 * Bloqueo y liberación de los slots de los convocados a un evento. La franja y el criterio
 * de «cubre» los da el evento (`franjaBloqueo()`, `cubre()`): en los internos, los slots que
 * empiezan dentro de la hora del evento; en los dinamizadores, los que se solapan con la
 * franja ampliada por el desplazamiento (DS-2026-12-01-16).
 */
class BloqueoAgendaEventoService
{
    /**
     * Convoca y bloquea los slots disponibles de la franja. Los reservados no se bloquean: las
     * citas confirmadas afectadas se devuelven como conflictos para el supervisor (RN-08).
     *
     * @param array<int> $usuarioIds
     *
     * @return array<int, Collection<int, Cita>> usuarioId → citas en conflicto
     */
    public function agregarProfesionales(EventoAgenda $evento, array $usuarioIds): array
    {
        $conflictos = [];
        $franja = $evento->franjaBloqueo();

        foreach ($usuarioIds as $usuarioId) {
            $evento->profesionales()->syncWithoutDetaching([$usuarioId]);

            if ($evento->estaCancelado()) {
                continue;
            }

            $this->filtrarFranja($evento, Slot::query(), [$usuarioId], $franja['inicio'], $franja['fin'])
                ->where('estado', EstadoSlot::Disponible->value)
                ->update(['estado' => EstadoSlot::BloqueadoEvento->value]);

            $citasAfectadas = $this->citasAfectadas($evento, $usuarioId);

            if ($citasAfectadas->isNotEmpty()) {
                $conflictos[$usuarioId] = $citasAfectadas;
            }
        }

        return $conflictos;
    }

    /**
     * Citas confirmadas del profesional en la franja, con el criterio del bloqueo. Sirve también
     * para previsualizar antes de guardar.
     *
     * @return Collection<int, Cita>
     */
    public function citasAfectadas(EventoAgenda $evento, int $usuarioId): Collection
    {
        $franja = $evento->franjaBloqueo();

        return $this->filtrarFranja($evento, Cita::query(), [$usuarioId], $franja['inicio'], $franja['fin'], 'profesional_id')
            ->where('estado', EstadoCita::Confirmada->value)
            ->get();
    }

    /**
     * Libera los slots de la franja de esos profesionales. No los desconvoca: eso lo hace quien
     * llama, después.
     *
     * @param array<int> $usuarioIds
     *
     * @return int Slots liberados.
     */
    public function liberar(EventoAgenda $evento, array $usuarioIds): int
    {
        $franja = $evento->franjaBloqueo();

        return $this->liberarEnFranja($evento, $usuarioIds, $franja['inicio'], $franja['fin']);
    }

    /**
     * Se llama al cancelar y al eliminar el evento (hook `deleted` del modelo).
     *
     * @return int Slots liberados.
     */
    public function liberarTodo(EventoAgenda $evento): int
    {
        return $this->liberar($evento, $evento->profesionales()->pluck('users.id')->all());
    }

    /**
     * Tras cambiar fecha, hora, modalidad o desplazamiento: libera lo que quedaba en la franja
     * anterior y bloquea lo que cubre la nueva.
     *
     * @param array{inicio: CarbonImmutable, fin: CarbonImmutable} $franjaAnterior `franjaBloqueo()` antes del cambio
     *
     * @return array<int, Collection<int, Cita>> usuarioId → citas en conflicto en la franja nueva
     */
    public function recalcular(EventoAgenda $evento, array $franjaAnterior): array
    {
        $convocados = $evento->profesionales()->pluck('users.id')->all();

        $this->liberarEnFranja($evento, $convocados, $franjaAnterior['inicio'], $franjaAnterior['fin']);

        // Lo que la franja nueva cubre vuelve a bloquearse (también lo recién liberado que solapa)
        return $this->agregarProfesionales($evento, $convocados);
    }

    /**
     * Los otros eventos vigentes del día y los slots se leen una vez para todos los profesionales
     * (no una consulta por profesional), y se decide en memoria qué slot sigue cubierto.
     *
     * @param array<int> $usuarioIds
     */
    private function liberarEnFranja(EventoAgenda $evento, array $usuarioIds, CarbonImmutable $inicio, CarbonImmutable $fin): int
    {
        $usuarioIds = array_values(array_unique(array_map('intval', $usuarioIds)));

        if ($usuarioIds === []) {
            return 0;
        }

        $otrosEventos = EventoAgenda::query()
            ->whereKeyNot($evento->id)
            ->where('centro_id', $evento->centro_id)
            ->where('fecha', $inicio->toDateString())
            ->where('estado', '!=', EstadoEvento::Cancelado->value)
            ->whereHas('profesionales', fn (Builder $q) => $q->whereIn('users.id', $usuarioIds))
            ->with(['profesionales' => fn ($q) => $q->whereIn('users.id', $usuarioIds)])
            ->get();

        $slots = $this->filtrarFranja($evento, Slot::query(), $usuarioIds, $inicio, $fin)
            ->where('estado', EstadoSlot::BloqueadoEvento->value)
            ->get(['id', 'usuario_id', 'hora_inicio', 'hora_fin']);

        // Un slot que cubre otro evento vigente del profesional sigue bloqueado (TF-COM-27)
        $ids = $slots->reject(fn (Slot $slot) => $otrosEventos->contains(
            fn (EventoAgenda $otro) => $otro->profesionales->contains('id', $slot->usuario_id)
                && $otro->cubre($slot->hora_inicio, $slot->hora_fin),
        ))->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        return Slot::whereIn('id', $ids)->update(['estado' => EstadoSlot::Disponible->value]);
    }

    /**
     * Limita una consulta de slots o citas a las de esos profesionales, del centro del evento,
     * que caen en la franja con el criterio de su categoría (ver `EventoAgenda::cubre()`).
     *
     * @template TModelo of Model
     *
     * @param Builder<TModelo> $query
     * @param array<int> $usuarioIds
     * @param string $columnaUsuario `usuario_id` en slots, `profesional_id` en citas
     *
     * @return Builder<TModelo>
     */
    private function filtrarFranja(EventoAgenda $evento, Builder $query, array $usuarioIds, CarbonImmutable $inicio, CarbonImmutable $fin, string $columnaUsuario = 'usuario_id'): Builder
    {
        $query->whereIn($columnaUsuario, $usuarioIds)
            ->where('centro_id', $evento->centro_id)
            ->where('fecha', $inicio->toDateString());

        if ($evento->esDinamizadora()) {
            // Se solapa: empieza antes del fin de la franja y acaba después de su inicio
            return $query->where('hora_inicio', '<', $fin->format('H:i:s'))
                ->where('hora_fin', '>', $inicio->format('H:i:s'));
        }

        return $query->where('hora_inicio', '>=', $inicio->format('H:i:s'))
            ->where('hora_inicio', '<', $fin->format('H:i:s'));
    }
}
