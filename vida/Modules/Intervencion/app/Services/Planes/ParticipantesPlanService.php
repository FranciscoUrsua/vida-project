<?php

namespace Modules\Intervencion\Services\Planes;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanParticipante;

/**
 * Profesionales participantes de un plan de intervención (páginas grandes, fase 6). Es el único
 * punto de escritura de los participantes desde el editor del plan; exige poder editarlo.
 */
class ParticipantesPlanService
{
    /**
     * Recibe las dependencias del servicio.
     *
     * @param EdicionPlan $edicion
     */
    public function __construct(private readonly EdicionPlan $edicion) {}

    /**
     * Añade un profesional al plan con su rol, desde hoy.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario Quien lo añade.
     * @param int $participanteId Usuario que participa (ya validado).
     * @param string $rol Rol en el plan.
     *
     * @return PlanParticipante
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function anadir(PlanDeIntervencion $plan, User $usuario, int $participanteId, string $rol): PlanParticipante
    {
        $this->edicion->exigir($plan, $usuario);

        return PlanParticipante::create([
            'plan_id' => $plan->id,
            'user_id' => $participanteId,
            'rol_en_plan' => trim($rol),
            'fecha_inicio' => now()->toDateString(),
        ]);
    }
}
