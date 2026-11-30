<?php

namespace Modules\Intervencion\Services\Planes;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\PlanDeIntervencion;

/**
 * Diagnóstico y condiciones de seguimiento de un plan: fichas de valoración incluidas en el
 * diagnóstico (`plan_fichas_diagnostico`), síntesis profesional, periodicidad y observaciones
 * (páginas grandes, fase 6). Es el único punto de escritura de estas partes del plan.
 *
 * Con el plan ya firmado (activo o en revisión), cambiar la síntesis, «Guardar plan» y quitar una
 * ficha exigen motivo (`EdicionPlan::registrarMotivo`); añadir fichas desde el historial y las
 * condiciones de seguimiento, no (alcance decidido por el desarrollador el 30 nov).
 */
class DiagnosticoPlanService
{
    /**
     * Recibe las dependencias del servicio.
     *
     * @param EdicionPlan $edicion
     * @param FirmasPlanService $firmas
     */
    public function __construct(
        private readonly EdicionPlan $edicion,
        private readonly FirmasPlanService $firmas,
    ) {}

    /**
     * Deja en el diagnóstico exactamente las fichas indicadas (añade las nuevas, quita las que ya
     * no están). Solo fichas de la misma Historia Social que el plan.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param array<int, int|string> $fichaIds
     *
     * @return list<int> Fichas que quedan en el diagnóstico.
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function sincronizarFichas(PlanDeIntervencion $plan, User $usuario, array $fichaIds): array
    {
        $this->edicion->exigir($plan, $usuario);

        return DB::transaction(function () use ($plan, $fichaIds): array {
            $nuevas = $this->fichasDeLaHistoria($plan, $fichaIds);
            $actuales = $plan->fichasDiagnostico()->pluck('ficha_id')->map(fn ($id): int => (int) $id)->all();

            $quitar = array_diff($actuales, $nuevas);
            if ($quitar !== []) {
                $plan->fichasDiagnostico()->whereIn('ficha_id', $quitar)->delete();
            }

            $orden = count($actuales) - count($quitar);
            foreach (array_diff($nuevas, $actuales) as $fichaId) {
                $plan->fichasDiagnostico()->firstOrCreate(['ficha_id' => $fichaId], ['orden' => $orden++]);
            }

            return $nuevas;
        });
    }

    /**
     * Quita una ficha del diagnóstico; con el plan firmado, exige motivo.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param int $fichaId
     * @param string|null $motivo
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan o falta el motivo.
     */
    public function quitarFicha(PlanDeIntervencion $plan, User $usuario, int $fichaId, ?string $motivo = null): void
    {
        $this->edicion->exigir($plan, $usuario);

        DB::transaction(function () use ($plan, $usuario, $fichaId, $motivo): void {
            $this->edicion->registrarMotivo($plan, $usuario, $motivo);
            $plan->fichasDiagnostico()->where('ficha_id', $fichaId)->delete();
        });
    }

    /**
     * Guarda la síntesis profesional del diagnóstico; con el plan firmado, exige motivo.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param string $texto HTML del editor.
     * @param string|null $motivo
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan o falta el motivo.
     */
    public function guardarSintesis(PlanDeIntervencion $plan, User $usuario, string $texto, ?string $motivo = null): void
    {
        $this->edicion->exigir($plan, $usuario);

        DB::transaction(function () use ($plan, $usuario, $texto, $motivo): void {
            $this->edicion->registrarMotivo($plan, $usuario, $motivo);
            $plan->update(['diagnostico_social' => $texto]);
        });
    }

    /**
     * «Guardar plan»: síntesis, periodicidad y observaciones del seguimiento a la vez; con el plan
     * firmado, exige motivo.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param string $texto
     * @param string $periodicidad
     * @param string $observaciones
     * @param string|null $motivo
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan o falta el motivo.
     */
    public function guardarPlan(PlanDeIntervencion $plan, User $usuario, string $texto, string $periodicidad, string $observaciones, ?string $motivo = null): void
    {
        $this->edicion->exigir($plan, $usuario);

        DB::transaction(function () use ($plan, $usuario, $texto, $periodicidad, $observaciones, $motivo): void {
            $this->edicion->registrarMotivo($plan, $usuario, $motivo);
            $plan->update(['diagnostico_social' => $texto, 'periodicidad_seguimiento' => $periodicidad]);
            $this->firmas->guardarObservaciones($plan, $usuario, $observaciones);
        });
    }

    /**
     * Guarda la periodicidad y las observaciones del seguimiento.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param string $periodicidad
     * @param string $observaciones
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function guardarSeguimiento(PlanDeIntervencion $plan, User $usuario, string $periodicidad, string $observaciones): void
    {
        $this->edicion->exigir($plan, $usuario);

        DB::transaction(function () use ($plan, $usuario, $periodicidad, $observaciones): void {
            $plan->update(['periodicidad_seguimiento' => $periodicidad]);
            $this->firmas->guardarObservaciones($plan, $usuario, $observaciones);
        });
    }

    /**
     * De las fichas pedidas, las que son de la Historia Social del plan (en el orden pedido).
     *
     * @param PlanDeIntervencion $plan
     * @param array<int, int|string> $fichaIds
     *
     * @return list<int>
     */
    private function fichasDeLaHistoria(PlanDeIntervencion $plan, array $fichaIds): array
    {
        $pedidas = array_values(array_unique(array_map('intval', $fichaIds)));
        $validas = Ficha::where('historia_id', $plan->historia_id)->whereIn('id', $pedidas)->pluck('id')->map(fn ($id): int => (int) $id)->all();

        return array_values(array_filter($pedidas, fn (int $id): bool => in_array($id, $validas, true)));
    }
}
