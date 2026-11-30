<?php

namespace Modules\Intervencion\Services\Planes;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanObjetivo;
use Modules\Intervencion\Models\PlanObjetivoIndicador;

/**
 * Objetivos de un plan de intervención: alta desde el catálogo (con sus indicadores) o como texto
 * libre, edición del texto, baja y valoración de indicadores (páginas grandes, fase 6). Es el único
 * punto de escritura de los objetivos desde el editor del plan.
 *
 * El seguimiento con evaluación de objetivos desde la Historia Social sigue en
 * `EvaluacionObjetivosService`. Toda escritura exige poder editar el plan (`EdicionPlan`).
 */
class ObjetivosPlanService
{
    /**
     * Recibe las dependencias del servicio.
     *
     * @param EdicionPlan $edicion
     */
    public function __construct(private readonly EdicionPlan $edicion) {}

    /**
     * Instancia en el plan los objetivos del catálogo elegidos (generales y específicos) con su
     * indicador. Los que ya están en el plan se saltan.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param array<int, int|string> $catalogoIds Objetivos del catálogo elegidos.
     *
     * @return int Objetivos añadidos.
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function anadirDesdeCatalogo(PlanDeIntervencion $plan, User $usuario, array $catalogoIds): int
    {
        $this->edicion->exigir($plan, $usuario);

        return DB::transaction(function () use ($plan, $catalogoIds): int {
            $yaEnPlan = $plan->objetivos()->whereNotNull('objetivo_catalogo_id')->pluck('objetivo_catalogo_id')->map(fn ($id): int => (int) $id)->all();
            $ordenGeneral = $plan->objetivosGenerales()->count();
            $anadidos = 0;

            $catalogo = ObjetivoCatalogo::with('indicador')
                ->whereIn('id', array_map('intval', $catalogoIds))
                // Solo del tipo de plan: no se cuela un objetivo de otro catálogo por la petición
                ->where('tipo_plan_id', $plan->tipo_plan_id)
                ->get();

            foreach ($catalogo as $objetivo) {
                if (in_array($objetivo->id, $yaEnPlan, true) || ! in_array($objetivo->nivel, ['general', 'especifico'], true)) {
                    continue;
                }

                $general = $objetivo->nivel === 'general';
                $planObjetivo = PlanObjetivo::create([
                    'plan_id' => $plan->id,
                    'objetivo_catalogo_id' => $objetivo->id,
                    'nivel' => $objetivo->nivel,
                    'tipo_ficha_id' => $general ? null : $objetivo->tipo_ficha_id,
                    'texto' => $objetivo->texto,
                    'estado' => 'pendiente',
                    'orden' => $general ? ++$ordenGeneral : $objetivo->orden,
                ]);

                if ($objetivo->indicador) {
                    $planObjetivo->setRelation('objetivoCatalogo', $objetivo);
                    $planObjetivo->instanciarIndicador();
                }

                $yaEnPlan[] = $objetivo->id;
                $anadidos++;
            }

            return $anadidos;
        });
    }

    /**
     * Añade un objetivo general de texto libre al final del plan.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param string $texto
     *
     * @return PlanObjetivo
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function crearLibre(PlanDeIntervencion $plan, User $usuario, string $texto): PlanObjetivo
    {
        $this->edicion->exigir($plan, $usuario);

        return PlanObjetivo::create([
            'plan_id' => $plan->id,
            'nivel' => 'general',
            'texto' => trim($texto),
            'estado' => 'pendiente',
            'orden' => $plan->objetivosGenerales()->count() + 1,
        ]);
    }

    /**
     * Cambia el texto de un objetivo del plan.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param int $objetivoId
     * @param string $texto
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function editarTexto(PlanDeIntervencion $plan, User $usuario, int $objetivoId, string $texto): void
    {
        $this->edicion->exigir($plan, $usuario);
        $this->objetivo($plan, $objetivoId)?->update(['texto' => $texto]);
    }

    /**
     * Quita un objetivo del plan.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param int $objetivoId
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function eliminar(PlanDeIntervencion $plan, User $usuario, int $objetivoId): void
    {
        $this->edicion->exigir($plan, $usuario);
        $this->objetivo($plan, $objetivoId)?->delete();
    }

    /**
     * Registra la valoración de un indicador de un objetivo del plan (deja historial).
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param int $indicadorId
     * @param string $valor
     *
     * @return bool Si el indicador es del plan y se ha valorado.
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function valorarIndicador(PlanDeIntervencion $plan, User $usuario, int $indicadorId, string $valor): bool
    {
        $this->edicion->exigir($plan, $usuario);

        $indicador = PlanObjetivoIndicador::with('planObjetivo')->find($indicadorId);
        if ($indicador === null || $indicador->planObjetivo?->plan_id !== $plan->id) {
            return false;
        }

        $indicador->registrarValoracion($valor);

        return true;
    }

    /**
     * Objetivo del plan por su id, o null si no es de este plan.
     *
     * @param PlanDeIntervencion $plan
     * @param int $objetivoId
     *
     * @return PlanObjetivo|null
     */
    private function objetivo(PlanDeIntervencion $plan, int $objetivoId): ?PlanObjetivo
    {
        return PlanObjetivo::where('plan_id', $plan->id)->find($objetivoId);
    }
}
