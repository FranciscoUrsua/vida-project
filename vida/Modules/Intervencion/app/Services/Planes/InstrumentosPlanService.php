<?php

namespace Modules\Intervencion\Services\Planes;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Modules\Escalas\Enums\EstadoPase;
use Modules\Escalas\Models\PaseEscala;
use Modules\Escalas\Models\TipoEscala;
use Modules\Escalas\Support\ResultadoEscala;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\TipoFicha;

/**
 * Instrumentos de valoración recomendados por el tipo del plan (paso 5, RN-PFE-06 y 07), con lo
 * que ya hay en la Historia Social. Solo lectura: incluir una ficha en el diagnóstico es de
 * `DiagnosticoPlanService`, y registrar una valoración o aplicar una escala, de sus herramientas.
 *
 * Recomiendan, no obligan (D3): nada de aquí bloquea crear, firmar ni seguir el plan. Solo los
 * tipos activos; uno desactivado sigue en la configuración pero ya no se ofrece.
 *
 * @phpstan-type Valoracion array{tipo: TipoFicha, ultima: Ficha|null, fecha: Carbon|null, en_diagnostico: bool}
 *
 * @phpstan-import-type Resultado from ResultadoEscala
 *
 * @phpstan-type Escala array{tipo: TipoEscala, pases: Collection<int, PaseEscala>, resultados: array<int, Resultado>, ultimo_pase: string}
 */
class InstrumentosPlanService
{
    /**
     * Valoraciones y escalas del bloque del plan, con una sola autorización (correcciones 11-14, tarea 9.3).
     *
     * @return array{valoraciones: list<Valoracion>, escalas: list<Escala>}
     *
     * @throws AuthorizationException Sin acceso a la Historia Social (RN-PFE-07).
     */
    public function instrumentos(PlanDeIntervencion $plan, User $usuario, ?Carbon $fecha = null): array
    {
        $this->autorizar($plan, $usuario);

        return ['valoraciones' => $this->cargarValoraciones($plan), 'escalas' => $this->cargarEscalas($plan, $fecha)];
    }

    /**
     * Por cada tipo de ficha recomendado y activo, la última ficha de ese tipo en la Historia
     * Social del plan (o ninguna) y si ya está en el diagnóstico.
     *
     * @return list<Valoracion>
     *
     * @throws AuthorizationException Sin acceso a la Historia Social (RN-PFE-07).
     */
    public function valoraciones(PlanDeIntervencion $plan, User $usuario): array
    {
        $this->autorizar($plan, $usuario);

        return $this->cargarValoraciones($plan);
    }

    /**
     * Por cada escala recomendada y activa, los dos últimos pases completados de la Historia
     * Social del plan hasta `$fecha` (incluida), el más reciente primero.
     *
     * @return list<Escala>
     *
     * @throws AuthorizationException Sin acceso a la Historia Social (RN-PFE-07).
     */
    public function escalas(PlanDeIntervencion $plan, User $usuario, ?Carbon $fecha = null): array
    {
        $this->autorizar($plan, $usuario);

        return $this->cargarEscalas($plan, $fecha);
    }

    /** Si el tipo del plan recomienda algún instrumento activo (sin ellos, el bloque no aparece). */
    public function tieneInstrumentos(PlanDeIntervencion $plan): bool
    {
        $tipo = $plan->tipoPlan;

        return $tipo !== null
            && ($tipo->fichasRecomendadas()->where('activo', true)->exists()
                || $tipo->escalasRecomendadas()->where('activa', true)->exists());
    }

    /**
     * Las últimas fichas de todos los tipos recomendados, en una consulta.
     *
     * @return list<Valoracion>
     */
    private function cargarValoraciones(PlanDeIntervencion $plan): array
    {
        $tipos = $plan->tipoPlan?->fichasRecomendadas()->where('activo', true)->get() ?? collect();
        if ($tipos->isEmpty()) {
            return [];
        }

        $enDiagnostico = $plan->fichasDiagnostico()->pluck('ficha_id')->map(fn ($id): int => (int) $id)->all();
        $ultimas = Ficha::where('historia_id', $plan->historia_id)
            ->whereIn('tipo_ficha_id', $tipos->pluck('id'))
            ->with('valoracion')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->unique('tipo_ficha_id')
            ->keyBy('tipo_ficha_id');

        $resultado = [];
        foreach ($tipos as $tipo) {
            $ultima = $ultimas->get($tipo->id);
            $resultado[] = [
                'tipo' => $tipo,
                'ultima' => $ultima,
                'fecha' => $ultima === null ? null : ($ultima->valoracion->fecha ?? $ultima->created_at),
                'en_diagnostico' => $ultima !== null && in_array($ultima->id, $enDiagnostico, true),
            ];
        }

        return $resultado;
    }

    /**
     * Los pases completados de todas las escalas recomendadas, en una consulta.
     *
     * @return list<Escala>
     */
    private function cargarEscalas(PlanDeIntervencion $plan, ?Carbon $fecha): array
    {
        $tipos = $plan->tipoPlan?->escalasRecomendadas()->where('activa', true)->get() ?? collect();
        if ($tipos->isEmpty()) {
            return [];
        }

        $pases = PaseEscala::where('historia_id', $plan->historia_id)
            ->whereIn('tipo_escala_id', $tipos->pluck('id'))
            ->where('estado', EstadoPase::Completado)
            ->when($fecha !== null, fn ($q) => $q->whereDate('fecha', '<=', $fecha))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get()
            ->groupBy('tipo_escala_id');

        $resultado = [];
        foreach ($tipos as $tipo) {
            $deLaEscala = $pases->get($tipo->id, collect())->take(2)->values()
                ->each(fn (PaseEscala $pase) => $pase->setRelation('tipoEscala', $tipo));
            $ultimo = $deLaEscala->first();

            $resultado[] = [
                'tipo' => $tipo,
                'pases' => $deLaEscala,
                'resultados' => $deLaEscala->mapWithKeys(fn (PaseEscala $pase) => [$pase->id => ResultadoEscala::dePase($pase)])->all(),
                'ultimo_pase' => $ultimo?->fecha === null ? 'Sin pases' : 'Último pase: '.$ultimo->fecha->format('d/m/Y'),
            ];
        }

        return $resultado;
    }

    private function autorizar(PlanDeIntervencion $plan, User $usuario): void
    {
        Gate::forUser($usuario)->authorize('view', $plan->historia);
    }
}
