<?php

namespace Modules\Encuestas\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Models\Centro;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\EstadoFolio;

/**
 * Recuentos de la gestión de la recogida (paso 4.5, §7.2 del diseño). Salen de los folios, del
 * registro de impresiones y del recuento diario de grabaciones. **Nunca** leen las respuestas: la
 * gestión no muestra ningún resultado de satisfacción.
 *
 * Pendientes y anulados se cuentan en el mes de impresión de la hoja; los grabados, en el mes de
 * grabación.
 *
 * @phpstan-type FilaMes array{periodo: string, impresos: int, grabados: int, pendientes: int, anulados: int, por_canal: array<string, int>}
 * @phpstan-type FilaProfesional array{usuario: User, hojas_impresas: int, por_canal: array<string, int>}
 */
class GestionRecogidaService
{
    /**
     * @return Collection<int, FilaMes> Un mes por fila, del primero al último, también los vacíos.
     *
     * @throws AuthorizationException Si el centro no está en su ámbito de gestión.
     */
    public function resumenMensual(Centro $centro, CarbonImmutable $desde, CarbonImmutable $hasta, User $actor): Collection
    {
        Gate::forUser($actor)->authorize('encuestas-gestion-ver', $centro);

        $inicio = $desde->startOfMonth();
        $fin = $hasta->startOfMonth();
        $rango = [$inicio->toDateString(), $fin->toDateString()];

        $impresos = DB::table('encuesta_folios')
            ->where('centro_id', $centro->id)
            ->whereBetween('periodo_impresion', $rango)
            ->groupBy('periodo_impresion')
            ->selectRaw('periodo_impresion AS periodo, COUNT(*) AS impresos')
            ->selectRaw('COUNT(*) FILTER (WHERE estado = ?) AS pendientes', [EstadoFolio::Pendiente->value])
            ->selectRaw('COUNT(*) FILTER (WHERE estado = ?) AS anulados', [EstadoFolio::Anulado->value])
            ->get()->keyBy(fn (object $fila) => substr((string) $fila->periodo, 0, 10));

        $grabados = DB::table('encuesta_folios')
            ->where('centro_id', $centro->id)
            ->where('estado', EstadoFolio::Grabado->value)
            ->whereBetween('periodo_grabacion', $rango)
            ->groupBy('periodo_grabacion')
            ->selectRaw('periodo_grabacion AS periodo, COUNT(*) AS total')
            ->pluck('total', 'periodo')->mapWithKeys(fn ($total, $periodo) => [substr((string) $periodo, 0, 10) => (int) $total]);

        $porCanal = DB::table('encuesta_grabaciones_diarias')
            ->where('centro_id', $centro->id)
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->endOfMonth()->toDateString()])
            ->groupByRaw("DATE_TRUNC('month', fecha), canal")
            ->selectRaw("TO_CHAR(DATE_TRUNC('month', fecha), 'YYYY-MM-DD') AS periodo, canal, SUM(total) AS total")
            ->get()->groupBy('periodo');

        $filas = collect();
        for ($mes = $inicio; $mes <= $fin; $mes = $mes->addMonth()) {
            $periodo = $mes->toDateString();
            $folios = $impresos->get($periodo);
            $filas->push([
                'periodo' => $periodo,
                'impresos' => (int) ($folios->impresos ?? 0),
                'grabados' => $grabados->get($periodo, 0),
                'pendientes' => (int) ($folios->pendientes ?? 0),
                'anulados' => (int) ($folios->anulados ?? 0),
                'por_canal' => $this->porCanal($porCanal->get($periodo, collect())),
            ]);
        }

        return $filas;
    }

    /**
     * @return Collection<int, FilaProfesional> Quien imprimió o grabó en el mes, por nombre visible.
     *
     * @throws AuthorizationException Si el centro no está en su ámbito de gestión.
     */
    public function porProfesional(Centro $centro, CarbonImmutable $mes, User $actor): Collection
    {
        Gate::forUser($actor)->authorize('encuestas-gestion-ver', $centro);

        $inicio = $mes->startOfMonth();
        $fin = $mes->endOfMonth();

        $hojas = DB::table('encuesta_impresiones')
            ->where('centro_id', $centro->id)
            ->whereBetween('created_at', [$inicio, $fin])
            ->groupBy('usuario_id')
            ->selectRaw('usuario_id, SUM(cantidad) AS total')
            ->pluck('total', 'usuario_id');

        $grabadas = DB::table('encuesta_grabaciones_diarias')
            ->where('centro_id', $centro->id)
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->groupBy('usuario_id', 'canal')
            ->selectRaw('usuario_id, canal, SUM(total) AS total')
            ->get()->groupBy('usuario_id');

        $ids = $hojas->keys()->merge($grabadas->keys())->map(fn ($id) => (int) $id)->unique();

        return User::query()->whereIn('id', $ids)->get()
            ->map(fn (User $usuario) => [
                'usuario' => $usuario,
                'hojas_impresas' => (int) $hojas->get($usuario->id, 0),
                'por_canal' => $this->porCanal($grabadas->get($usuario->id, collect())),
            ])
            ->sortBy(fn (array $fila) => $fila['usuario']->nombreVisible())
            ->values();
    }

    /**
     * @param Collection<int, object> $filas Filas con `canal` y `total`.
     *
     * @return array<string, int> Total por canal, con todos los canales.
     */
    private function porCanal(Collection $filas): array
    {
        $totales = array_fill_keys(array_map(fn (CanalEncuesta $c) => $c->value, CanalEncuesta::cases()), 0);
        foreach ($filas as $fila) {
            $totales[$fila->canal] = (int) $fila->total;
        }

        return $totales;
    }
}
