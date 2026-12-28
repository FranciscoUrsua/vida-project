<?php

namespace Modules\Agenda\Services;

use Illuminate\Support\Facades\DB;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Models\ExcepcionProfesional;
use Modules\Agenda\Models\LineaCuadrante;

/**
 * Devuelve la agenda que anuló una ausencia que se borra (DS-2026-12-28-02): la línea del
 * cuadrante, sus huecos libres y los ajustes, de hoy en adelante. Los días pasados y las citas
 * canceladas no cambian: los huecos de esas citas siguen reservados.
 *
 * Tiene que ir antes del borrado: la clave ajena deja `lineas_cuadrante.excepcion_id` a null.
 */
class RetiradaAusenciaService
{
    public function __construct(
        private readonly SlotMaterializadorService $materializador,
        private readonly BloqueoAgendaEventoService $bloqueos,
        private readonly AjusteCuadranteService $ajustes,
    ) {}

    public function devolverAgenda(ExcepcionProfesional $ausencia): void
    {
        DB::transaction(function () use ($ausencia): void {
            $lineas = LineaCuadrante::with('cuadranteMes')
                ->where('excepcion_id', $ausencia->id)
                ->where('anulada', true)
                ->whereDate('fecha', '>=', today()->toDateString())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($lineas as $linea) {
                $otra = $this->otraAusencia($ausencia, $linea);
                if ($otra !== null) {
                    // El día pasa a depender de la otra: al borrarla, será ella quien lo devuelva
                    $linea->update(['excepcion_id' => $otra->id]);

                    continue;
                }

                $linea->update(['anulada' => false, 'excepcion_id' => null]);
                if ($linea->cuadranteMes->estado === EstadoCuadrante::Publicado) {
                    $this->devolverHuecos($linea);
                }
            }
        });
    }

    private function otraAusencia(ExcepcionProfesional $ausencia, LineaCuadrante $linea): ?ExcepcionProfesional
    {
        $fecha = $linea->fecha->toDateString();

        return ExcepcionProfesional::query()
            ->whereKeyNot($ausencia->id)
            ->delProfesional($linea->usuario_id)
            ->where('centro_id', $linea->centro_id)
            ->queAfectanDisponibilidad()
            ->enPeriodo($fecha, $fecha)
            ->orderBy('id')
            ->first();
    }

    /**
     * Al anular un hueco se pierde si era de urgencia, así que los de la rejilla se vuelven a
     * generar. Los de un ajuste y los que guardan una cita o una reasignación se conservan.
     */
    private function devolverHuecos(LineaCuadrante $linea): void
    {
        $fecha = $linea->fecha->toDateString();

        $linea->slots()->anulados()
            ->whereNull('ajuste_cuadrante_id')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('citas')->whereColumn('citas.slot_id', 'slots.id'))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('reasignaciones_cita')
                ->where(fn ($q) => $q->whereColumn('slot_original_id', 'slots.id')->orWhereColumn('slot_nuevo_id', 'slots.id')))
            ->delete();
        $linea->slots()->anulados()->update(['estado' => EstadoSlot::Disponible->value]);

        $this->materializador->materializar($linea->cuadranteMes, null, [$linea->usuario_id], [$fecha]);

        // Los eventos convocados durante la ausencia no encontraron huecos libres que bloquear
        $eventos = EventoAgenda::query()
            ->where('centro_id', $linea->centro_id)
            ->whereDate('fecha', $fecha)
            ->where('estado', '!=', EstadoEvento::Cancelado->value)
            ->whereHas('profesionales', fn ($q) => $q->whereKey($linea->usuario_id))
            ->get();
        foreach ($eventos as $evento) {
            $this->bloqueos->agregarProfesionales($evento, [$linea->usuario_id]);
        }

        $this->ajustes->aplicarEnLinea($linea);
    }
}
