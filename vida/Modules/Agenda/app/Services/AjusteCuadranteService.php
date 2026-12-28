<?php

namespace Modules\Agenda\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\AjusteCuadrante;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;

/**
 * Ajustes de la supervisión al cuadrante (DS-2026-12-03-07 y 11).
 *
 * El sistema propone la rejilla ideal (todo citas) y la supervisión la ajusta por profesional y
 * mes: un tipo de slot a una hora, con una duración, ciertos días de la semana. En cada día al que
 * se aplica, los huecos libres de ese intervalo se sustituyen por un hueco del tipo del ajuste; si
 * un hueco de cita queda cubierto solo en parte, el resto pasa al tipo de slot del tiempo sobrante
 * del tipo de centro.
 *
 * Una cita confirmada en el intervalo no se toca: ese día el ajuste no se aplica y la cita se
 * devuelve como conflicto para que la supervisión la reprograme (como con los eventos, RN-08). Un
 * evento o una ausencia en el intervalo también dejan el día sin aplicar.
 *
 * Solo se aplica desde mañana, en cuadrantes publicados; al publicar se aplican todos.
 *
 * Al anular o mover la última cita que lo impedía, el ajuste se aplica ese día (DS-2026-12-26-05):
 * el hueco de la cita anulada no se borra, pasa a «sustituido por un ajuste».
 */
class AjusteCuadranteService
{
    public function __construct(
        private readonly ConfiguracionEfectivaCentro $config,
        private readonly SlotMaterializadorService $materializador,
    ) {}

    /**
     * @param list<int> $diasSemana Días ISO (1 = lunes … 7 = domingo)
     *
     * @return array{ajuste: AjusteCuadrante, conflictos: Collection<int, Cita>}
     *
     * @throws DomainException Si el ajuste no es válido
     */
    public function crear(CuadranteMes $cuadrante, User $profesional, TipoSlot $tipoSlot, array $diasSemana, string $horaInicio, int $duracion, User $autor): array
    {
        Gate::forUser($autor)->authorize('ajustar', $cuadrante);

        $centro = Centro::findOrFail($cuadrante->centro_id);
        if (! $this->config->tiposSlot($centro)->contains('id', $tipoSlot->id)) {
            throw new DomainException("El tipo de centro no permite ajustar con «{$tipoSlot->nombre}».");
        }

        $diasSemana = array_values(array_unique(array_map('intval', $diasSemana)));
        if ($diasSemana === [] || array_diff($diasSemana, range(1, 7)) !== []) {
            throw new DomainException('Elige al menos un día de la semana.');
        }
        if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $horaInicio)) {
            throw new DomainException('La hora va en formato HH:MM.');
        }
        if ($duracion < 5 || $duracion > 480 || $duracion % 5 !== 0) {
            throw new DomainException('La duración va de 5 a 480 minutos, en múltiplos de 5.');
        }
        if (! $cuadrante->lineas()->where('usuario_id', $profesional->id)->exists()) {
            throw new DomainException('El profesional no tiene agenda en este cuadrante.');
        }

        $nuevo = new AjusteCuadrante([
            'cuadrante_mes_id' => $cuadrante->id,
            'usuario_id' => $profesional->id,
            'tipo_slot_id' => $tipoSlot->id,
            'dias_semana' => $diasSemana,
            'hora_inicio' => $horaInicio,
            'duracion_min' => $duracion,
            'creado_por_id' => $autor->id,
        ]);
        $this->exigirSinSolapes($nuevo);

        return DB::transaction(function () use ($nuevo, $cuadrante) {
            $nuevo->save();
            $conflictos = $cuadrante->estado === EstadoCuadrante::Publicado
                ? $this->aplicar($nuevo, Carbon::tomorrow())
                : collect();

            return ['ajuste' => $nuevo, 'conflictos' => $conflictos];
        });
    }

    /**
     * Quita un ajuste: desde mañana, sus huecos libres desaparecen y vuelve la rejilla de citas.
     * El ajuste queda dado de baja (borrado lógico), no se borra.
     */
    public function retirar(AjusteCuadrante $ajuste, User $autor): void
    {
        $cuadrante = $ajuste->cuadranteMes;
        Gate::forUser($autor)->authorize('ajustar', $cuadrante);

        DB::transaction(function () use ($ajuste, $cuadrante): void {
            $desde = Carbon::tomorrow();
            $ajuste->slots()
                ->whereDate('fecha', '>=', $desde->toDateString())
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('citas')->whereColumn('citas.slot_id', 'slots.id'))
                ->delete();
            $ajuste->delete();

            if ($cuadrante->estado === EstadoCuadrante::Publicado) {
                $this->materializador->materializar($cuadrante, $desde, [$ajuste->usuario_id]);
            }
        });
    }

    /**
     * Aplica todos los ajustes del cuadrante (al publicarlo o tras regenerar su rejilla).
     *
     * @return Collection<int, Cita> Citas en conflicto
     */
    public function aplicarCuadrante(CuadranteMes $cuadrante, ?Carbon $desde = null): Collection
    {
        $conflictos = collect();
        foreach (AjusteCuadrante::where('cuadrante_mes_id', $cuadrante->id)->orderBy('id')->get() as $ajuste) {
            $conflictos = $conflictos->concat($this->aplicar($ajuste, $desde ?? Carbon::tomorrow()));
        }

        return $conflictos->values();
    }

    /**
     * Copia al cuadrante nuevo los ajustes del mes anterior de los profesionales que siguen en él
     * (DS-2026-12-03-11). No hace nada si el cuadrante ya tiene ajustes.
     */
    public function copiarDelMesAnterior(CuadranteMes $cuadrante): int
    {
        if (AjusteCuadrante::where('cuadrante_mes_id', $cuadrante->id)->exists()) {
            return 0;
        }

        $anterior = Carbon::create($cuadrante->anyo, $cuadrante->mes, 1)->subMonth();
        $previo = CuadranteMes::delCentro($cuadrante->centro_id)->delMes($anterior->year, $anterior->month)->first();
        if ($previo === null) {
            return 0;
        }

        $siguen = $cuadrante->lineas()->distinct()->pluck('usuario_id')->all();
        $copiados = 0;
        foreach (AjusteCuadrante::where('cuadrante_mes_id', $previo->id)->whereIn('usuario_id', $siguen)->get() as $ajuste) {
            $copia = $ajuste->replicate(['created_at', 'updated_at']);
            $copia->cuadrante_mes_id = $cuadrante->id;
            $copia->save();
            $copiados++;
        }

        return $copiados;
    }

    /**
     * Aplica los ajustes que impedía una cita que acaba de dejar libre su hueco. Va en la transacción
     * de quien la anula o la mueve. Bloquea la línea del profesional ese día: dos citas liberadas a
     * la vez se resuelven una detrás de otra, y la segunda ve lo que hizo la primera.
     */
    public function reaplicarTrasLiberar(Cita $cita): void
    {
        $hueco = Slot::with('lineaCuadrante.cuadranteMes')->find($cita->slot_id);
        $linea = $hueco?->lineaCuadrante;
        if ($hueco === null || $linea === null || $linea->anulada
            || $hueco->fecha->lt(Carbon::tomorrow())
            || $linea->cuadranteMes->estado !== EstadoCuadrante::Publicado) {
            return;
        }

        $ajustes = AjusteCuadrante::where('cuadrante_mes_id', $linea->cuadrante_mes_id)
            ->where('usuario_id', $linea->usuario_id)
            ->orderBy('id')
            ->get()
            ->filter(fn (AjusteCuadrante $a) => $a->aplicaA($hueco->fecha)
                && $a->inicioMin() < $this->minutos($hueco->hora_fin) && $this->minutos($hueco->hora_inicio) < $a->finMin()
                && $this->dentroDeLaJornada($a, $linea));
        if ($ajustes->isEmpty()) {
            return;
        }

        LineaCuadrante::whereKey($linea->id)->lockForUpdate()->first();
        $tipoResto = $this->config->tipoSlotResto(Centro::findOrFail($linea->centro_id));
        foreach ($ajustes as $ajuste) {
            $this->aplicarDia($ajuste, $linea, $tipoResto, sustituir: true);
        }
    }

    /**
     * Aplica los ajustes de un día que vuelve a la agenda al borrar una ausencia, también si es hoy
     * (DS-2026-12-28-02).
     */
    public function aplicarEnLinea(LineaCuadrante $linea): void
    {
        $tipoResto = $this->config->tipoSlotResto(Centro::findOrFail($linea->centro_id));
        $ajustes = AjusteCuadrante::where('cuadrante_mes_id', $linea->cuadrante_mes_id)
            ->where('usuario_id', $linea->usuario_id)
            ->orderBy('id')
            ->get();

        foreach ($ajustes as $ajuste) {
            if ($ajuste->aplicaA($linea->fecha) && $this->dentroDeLaJornada($ajuste, $linea)) {
                $this->aplicarDia($ajuste, $linea, $tipoResto);
            }
        }
    }

    /**
     * @return Collection<int, Cita> Citas confirmadas que impiden aplicarlo algún día
     */
    private function aplicar(AjusteCuadrante $ajuste, Carbon $desde): Collection
    {
        $conflictos = collect();
        $centro = Centro::findOrFail($ajuste->cuadranteMes->centro_id);
        $tipoResto = $this->config->tipoSlotResto($centro);

        $lineas = LineaCuadrante::query()
            ->where('cuadrante_mes_id', $ajuste->cuadrante_mes_id)
            ->where('usuario_id', $ajuste->usuario_id)
            ->activas()
            ->whereDate('fecha', '>=', $desde->toDateString())
            ->orderBy('fecha')
            ->get();

        foreach ($lineas as $linea) {
            if ($ajuste->aplicaA(Carbon::parse($linea->fecha)) && $this->dentroDeLaJornada($ajuste, $linea)) {
                $conflictos = $conflictos->concat($this->aplicarDia($ajuste, $linea, $tipoResto));
            }
        }

        return $conflictos->values();
    }

    /**
     * @param bool $sustituir Los huecos libres que guardan una cita anulada se sustituyen en vez de impedir el ajuste
     *
     * @return Collection<int, Cita>
     */
    private function aplicarDia(AjusteCuadrante $ajuste, LineaCuadrante $linea, ?TipoSlot $tipoResto, bool $sustituir = false): Collection
    {
        $inicio = $ajuste->inicioMin();
        $fin = $ajuste->finMin();

        $solapados = Slot::query()
            ->sinSustituidos()
            ->with('cita')
            ->where('usuario_id', $linea->usuario_id)
            ->where('centro_id', $linea->centro_id)
            ->whereDate('fecha', $linea->fecha->toDateString())
            ->where('hora_inicio', '<', AjusteCuadrante::hora($fin))
            ->where('hora_fin', '>', AjusteCuadrante::hora($inicio))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        // Ya aplicado ese día: aplicar otra vez no cambia nada
        if ($solapados->contains('ajuste_cuadrante_id', $ajuste->id)) {
            return collect();
        }

        $citas = $solapados->map->cita->filter(fn (?Cita $c) => $c !== null && $c->estado === EstadoCita::Confirmada)->values();
        $intocables = $solapados->filter(fn (Slot $s) => ($s->cita !== null && ! ($sustituir && in_array($s->cita->estado, [EstadoCita::Cancelada, EstadoCita::Reprogramada], true)))
            || ! in_array($s->estado, [EstadoSlot::Disponible, EstadoSlot::BloqueadoUrgencia], true));
        if ($intocables->isNotEmpty()) {
            return $citas;
        }

        $nuevos = [];
        foreach ($solapados as $slot) {
            $sInicio = $this->minutos($slot->hora_inicio);
            $sFin = $this->minutos($slot->hora_fin);
            // El resto del hueco que el ajuste no cubre: tiempo sobrante (DS-2026-12-03-07)
            foreach ([[$sInicio, $inicio], [$fin, $sFin]] as [$rInicio, $rFin]) {
                if ($tipoResto !== null && $rFin > $rInicio) {
                    $nuevos[] = $this->fila($linea, $ajuste, $tipoResto->id, $rInicio, $rFin);
                }
            }
            if ($slot->cita !== null) {
                $slot->update(['estado' => EstadoSlot::SustituidoAjuste]);
            } else {
                $slot->delete();
            }
        }
        $nuevos[] = $this->fila($linea, $ajuste, $ajuste->tipo_slot_id, $inicio, $fin);
        Slot::insert($nuevos);

        return collect();
    }

    /** Solo dentro de una franja de la jornada del profesional ese día. */
    private function dentroDeLaJornada(AjusteCuadrante $ajuste, LineaCuadrante $linea): bool
    {
        foreach ($linea->franjas as $franja) {
            if ($this->minutos($franja['inicio']) <= $ajuste->inicioMin() && $ajuste->finMin() <= $this->minutos($franja['fin'])) {
                return true;
            }
        }

        return false;
    }

    /** Dos ajustes del mismo profesional y mes no pueden coincidir en día y hora. */
    private function exigirSinSolapes(AjusteCuadrante $nuevo): void
    {
        $otros = AjusteCuadrante::where('cuadrante_mes_id', $nuevo->cuadrante_mes_id)
            ->where('usuario_id', $nuevo->usuario_id)
            ->get();

        foreach ($otros as $otro) {
            $comparten = array_intersect(array_map('intval', $otro->dias_semana), $nuevo->dias_semana) !== [];
            if ($comparten && $nuevo->inicioMin() < $otro->finMin() && $otro->inicioMin() < $nuevo->finMin()) {
                throw new DomainException('Se solapa con otro ajuste del profesional: '.$otro->resumen().'.');
            }
        }
    }

    /** @return array<string, mixed> */
    private function fila(LineaCuadrante $linea, AjusteCuadrante $ajuste, int $tipoSlotId, int $inicio, int $fin): array
    {
        return [
            'linea_cuadrante_id' => $linea->id,
            'usuario_id' => $linea->usuario_id,
            'centro_id' => $linea->centro_id,
            'tipo_slot_id' => $tipoSlotId,
            'ajuste_cuadrante_id' => $ajuste->id,
            'fecha' => $linea->fecha->toDateString(),
            'hora_inicio' => AjusteCuadrante::hora($inicio),
            'hora_fin' => AjusteCuadrante::hora($fin),
            'estado' => EstadoSlot::Disponible->value,
            'espacio_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function minutos(string $hora): int
    {
        [$h, $m] = explode(':', $hora);

        return (int) $h * 60 + (int) $m;
    }
}
