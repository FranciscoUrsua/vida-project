<?php

namespace Modules\Agenda\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Models\Slot;
use RuntimeException;

/**
 * Paso de los cuadrantes ya publicados a la rejilla única (DS-2026-12-03-11): borra los huecos
 * futuros libres y sin cita, los vuelve a generar con la rejilla del tipo de centro, vuelve a
 * bloquear los de los eventos convocados y aplica los ajustes de la supervisión.
 *
 * Empieza mañana: la agenda del día en curso se queda como está. No toca los huecos con cita
 * (aunque esté cancelada: la cita guarda su hueco), los reservados ni los anulados; la rejilla
 * nueva salta sus horas.
 */
class RegeneracionRejillaService
{
    /** Estados de los huecos que se borran si no tienen cita. */
    private const ESTADOS_LIBRES = [
        EstadoSlot::Disponible,
        EstadoSlot::BloqueadoUrgencia,
        EstadoSlot::BloqueadoEvento,
    ];

    public function __construct(
        private readonly SlotMaterializadorService $materializador,
        private readonly BloqueoAgendaEventoService $bloqueos,
    ) {}

    /**
     * @param bool $simular Hace todo y lo deshace: los recuentos son los reales
     *
     * @return list<array{centro_id: int, mes: string, borrados: int, conservados: int, creados: int, eventos: int}>
     */
    public function regenerar(bool $simular): array
    {
        $resultado = [];

        try {
            DB::transaction(function () use ($simular, &$resultado): void {
                $manana = Carbon::tomorrow();

                foreach ($this->cuadrantesAfectados($manana) as $cuadrante) {
                    $resultado[] = $this->regenerarCuadrante($cuadrante, $manana);
                }

                if ($simular) {
                    throw new RuntimeException('simulacion');
                }
            });
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== 'simulacion') {
                throw $e;
            }
        }

        return $resultado;
    }

    /** @return iterable<CuadranteMes> */
    private function cuadrantesAfectados(Carbon $desde): iterable
    {
        return CuadranteMes::query()
            ->where('estado', EstadoCuadrante::Publicado->value)
            ->where(fn ($q) => $q->where('anyo', '>', $desde->year)
                ->orWhere(fn ($q) => $q->where('anyo', $desde->year)->where('mes', '>=', $desde->month)))
            ->orderBy('centro_id')->orderBy('anyo')->orderBy('mes')
            ->get();
    }

    /**
     * @return array{centro_id: int, mes: string, borrados: int, conservados: int, creados: int, eventos: int}
     */
    private function regenerarCuadrante(CuadranteMes $cuadrante, Carbon $desde): array
    {
        $futuros = Slot::query()
            ->whereIn('linea_cuadrante_id', $cuadrante->lineas()->select('id'))
            ->whereDate('fecha', '>=', $desde->toDateString());

        $borrados = (clone $futuros)
            ->whereIn('estado', array_map(fn (EstadoSlot $e) => $e->value, self::ESTADOS_LIBRES))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('citas')->whereColumn('citas.slot_id', 'slots.id'))
            ->delete();

        $conservados = (clone $futuros)->count();
        $creados = $this->materializador->materializar($cuadrante, $desde);

        $eventos = EventoAgenda::query()
            ->where('centro_id', $cuadrante->centro_id)
            ->whereYear('fecha', $cuadrante->anyo)
            ->whereMonth('fecha', $cuadrante->mes)
            ->whereDate('fecha', '>=', $desde->toDateString())
            ->where('estado', '!=', EstadoEvento::Cancelado->value)
            ->get();

        foreach ($eventos as $evento) {
            $this->bloqueos->agregarProfesionales($evento, $evento->profesionales()->pluck('users.id')->all());
        }

        // Después de los eventos: un ajuste no se aplica el día que choca con uno
        app(AjusteCuadranteService::class)->aplicarCuadrante($cuadrante, $desde);

        return [
            'centro_id' => $cuadrante->centro_id,
            'mes' => sprintf('%02d/%d', $cuadrante->mes, $cuadrante->anyo),
            'borrados' => $borrados,
            'conservados' => $conservados,
            'creados' => $creados,
            'eventos' => $eventos->count(),
        ];
    }
}
