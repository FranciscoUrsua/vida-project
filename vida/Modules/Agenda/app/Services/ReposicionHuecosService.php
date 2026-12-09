<?php

namespace Modules\Agenda\Services;

use Illuminate\Support\Carbon;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Centro\Models\Centro;

/**
 * Repone los huecos de unos días concretos de un centro con el cuadrante ya publicado, p. ej. al
 * anular un cierre de calendario (cierre de la 1.0, fase 1, paso 3). No duplica ni toca lo que
 * existe: el materializador se salta los huecos que solapan con otro del mismo día, los eventos
 * vuelven a bloquear los suyos y los ajustes se aplican una sola vez por día.
 */
class ReposicionHuecosService
{
    public function __construct(
        private readonly SlotMaterializadorService $materializador,
        private readonly BloqueoAgendaEventoService $bloqueos,
        private readonly AjusteCuadranteService $ajustes,
    ) {}

    /**
     * @param list<string> $fechas Días (Y-m-d); los de hoy o pasados se ignoran.
     *
     * @return int Huecos creados.
     */
    public function reponer(Centro $centro, array $fechas): int
    {
        $fechas = array_values(array_filter(array_unique($fechas), fn (string $f) => Carbon::parse($f)->isAfter(today())));
        if ($fechas === []) {
            return 0;
        }

        $creados = 0;
        foreach (collect($fechas)->groupBy(fn (string $f) => substr($f, 0, 7)) as $mes => $diasDelMes) {
            [$anyo, $numMes] = array_map('intval', explode('-', (string) $mes));
            $cuadrante = CuadranteMes::where('centro_id', $centro->id)->where('anyo', $anyo)->where('mes', $numMes)
                ->where('estado', EstadoCuadrante::Publicado->value)->first();
            if ($cuadrante === null) {
                continue;
            }

            $dias = $diasDelMes->values()->all();
            $creados += $this->materializador->materializar($cuadrante, null, null, $dias);

            $eventos = EventoAgenda::where('centro_id', $centro->id)->whereIn('fecha', $dias)
                ->where('estado', '!=', EstadoEvento::Cancelado->value)->get();
            foreach ($eventos as $evento) {
                $this->bloqueos->agregarProfesionales($evento, $evento->profesionales()->pluck('users.id')->all());
            }

            $this->ajustes->aplicarCuadrante($cuadrante, Carbon::parse(min($dias)));
        }

        return $creados;
    }
}
