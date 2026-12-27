<?php

namespace Modules\Agenda\Services;

use Carbon\Carbon;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;

/**
 * Materializa los slots de un CuadranteMes publicado: la rejilla única de citas (DS-2026-12-03-07).
 *
 * Cada franja del profesional, recortada a la atención del día y a los márgenes del horario, se
 * divide en huecos de la duración de cita del tipo de centro, todos del tipo de slot de las citas
 * del tipo. El último porcentaje de urgencias del tipo de cada franja nace en
 * 'bloqueado_urgencia'. Sobre esta rejilla ideal la supervisión ajusta el cuadrante.
 *
 * No crea un hueco que se solape con otro ya existente del profesional ese día (con cita, de un
 * ajuste, anulado o de una materialización anterior): rematerializar un día no duplica nada.
 */
class SlotMaterializadorService
{
    /**
     * Genera los slots de las líneas activas del cuadrante publicado.
     *
     * @param CuadranteMes $cuadrante Cuadrante (idealmente en estado 'publicado')
     * @param Carbon|null $desde Solo los días desde esta fecha (regeneración, personal nuevo)
     * @param list<int>|null $usuarioIds Solo las líneas de estos profesionales
     * @param list<string>|null $fechas Solo estos días (Y-m-d), p. ej. los de un cierre anulado
     *
     * @return int Número de slots creados
     */
    public function materializar(CuadranteMes $cuadrante, ?Carbon $desde = null, ?array $usuarioIds = null, ?array $fechas = null): int
    {
        $primerDia = Carbon::create($cuadrante->anyo, $cuadrante->mes, 1)->toDateString();

        $horario = HorarioCentro::where('centro_id', $cuadrante->centro_id)
            ->where('activo', true)
            ->where('vigente_desde', '<=', $primerDia)
            ->where(function ($q) use ($primerDia) {
                $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $primerDia);
            })
            ->first();

        if (! $horario) {
            return 0;
        }

        $config = app(ConfiguracionEfectivaCentro::class);
        $centro = Centro::findOrFail($cuadrante->centro_id);
        $tipoSlot = $config->tipoSlotCitas($centro);

        if ($tipoSlot === null || ! $tipoSlot->activo) {
            return 0;
        }

        $duracion = $config->duracionCita($centro);
        $porcentajeUrgencias = $config->porcentajeUrgencias($centro);

        // Horario de cada día con herencia del tipo y cierres de calendario (docs/modulo-tipo-centro.md §5):
        // un día cerrado no tiene slots y uno con horario reducido se recorta a su franja
        $dias = [];
        $slotsParaCrear = [];
        $now = now();

        $lineas = $cuadrante->lineas()->activas()
            ->when($desde !== null, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($usuarioIds !== null, fn ($q) => $q->whereIn('usuario_id', $usuarioIds))
            ->when($fechas !== null, fn ($q) => $q->whereIn('fecha', $fechas))
            ->get();

        foreach ($lineas as $linea) {
            $fecha = Carbon::parse($linea->fecha);
            $dia = $dias[$fecha->toDateString()] ??= $config->dia($centro, $fecha);
            if (! $dia->abierto) {
                continue;
            }

            // Ventana de atención efectiva en minutos desde medianoche, con los márgenes del horario
            $atencionInicioMin = $this->toMinutes($dia->inicioAtencion) + $horario->buffer_inicio_minutos;
            $atencionFinMin = $this->toMinutes($dia->finAtencion) - $horario->buffer_fin_minutos;
            $ocupados = $this->ocupados($linea);

            foreach ($linea->franjas as $franja) {
                $ventanaInicioMin = max($this->toMinutes($franja['inicio']), $atencionInicioMin);
                $ventanaFinMin = min($this->toMinutes($franja['fin']), $atencionFinMin);

                $totalSlots = $ventanaFinMin > $ventanaInicioMin ? intdiv($ventanaFinMin - $ventanaInicioMin, $duracion) : 0;
                if ($totalSlots === 0) {
                    continue;
                }

                $slotsNormales = $totalSlots - (int) floor($totalSlots * $porcentajeUrgencias / 100);

                for ($i = 0; $i < $totalSlots; $i++) {
                    $inicio = $ventanaInicioMin + $i * $duracion;
                    if ($this->seSolapa($inicio, $inicio + $duracion, $ocupados)) {
                        continue;
                    }

                    $estado = $i < $slotsNormales ? EstadoSlot::Disponible : EstadoSlot::BloqueadoUrgencia;
                    $slotsParaCrear[] = $this->buildRow($linea, $tipoSlot, $inicio, $duracion, $estado, $now);
                }
            }
        }

        if (! empty($slotsParaCrear)) {
            Slot::insert($slotsParaCrear);
        }

        return count($slotsParaCrear);
    }

    /**
     * Intervalos [inicio, fin) en minutos de los slots que el profesional ya tiene ese día en el
     * centro, en cualquier estado: un hueco anulado tampoco se vuelve a ofrecer. Los sustituidos por
     * un ajuste no cuentan: su tiempo es del ajuste o, si se retira, de la rejilla.
     *
     * @return list<array{0: int, 1: int}>
     */
    private function ocupados(LineaCuadrante $linea): array
    {
        return Slot::query()
            ->sinSustituidos()
            ->where('usuario_id', $linea->usuario_id)
            ->where('centro_id', $linea->centro_id)
            ->whereDate('fecha', $linea->fecha->toDateString())
            ->get(['hora_inicio', 'hora_fin'])
            ->map(fn (Slot $s) => [$this->toMinutes($s->hora_inicio), $this->toMinutes($s->hora_fin)])
            ->all();
    }

    /** @param list<array{0: int, 1: int}> $ocupados */
    private function seSolapa(int $inicio, int $fin, array $ocupados): bool
    {
        foreach ($ocupados as [$oInicio, $oFin]) {
            if ($inicio < $oFin && $oInicio < $fin) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function buildRow(
        LineaCuadrante $linea,
        TipoSlot $tipoSlot,
        int $inicioMin,
        int $duracion,
        EstadoSlot $estado,
        \Illuminate\Support\Carbon $now
    ): array {
        return [
            'linea_cuadrante_id' => $linea->id,
            'usuario_id' => $linea->usuario_id,
            'centro_id' => $linea->centro_id,
            'tipo_slot_id' => $tipoSlot->id,
            'fecha' => $linea->fecha->toDateString(),
            'hora_inicio' => $this->fromMinutes($inicioMin),
            'hora_fin' => $this->fromMinutes($inicioMin + $duracion),
            'estado' => $estado->value,
            'espacio_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /** Converts "HH:MM" or "HH:MM:SS" to minutes since midnight. */
    private function toMinutes(string $time): int
    {
        [$h, $m] = explode(':', $time);

        return (int) $h * 60 + (int) $m;
    }

    /** Converts minutes since midnight to "HH:MM". */
    private function fromMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
