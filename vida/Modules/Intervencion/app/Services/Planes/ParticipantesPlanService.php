<?php

namespace Modules\Intervencion\Services\Planes;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanParticipante;

/**
 * Profesionales participantes de un plan de intervención (páginas grandes, fase 6). Es el único
 * punto de escritura de los participantes desde el editor del plan; exige poder editarlo.
 *
 * Quitar un participante no borra su fila: cierra la participación con `fecha_fin` (el pasado es
 * inmutable, principio 4.2), y queda en la auditoría. El responsable del plan no se quita aquí: su
 * cambio es el cambio de responsable del plan. Quitar no pide motivo y no se permite con el plan
 * cerrado (DS-2026-12-01-01).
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

    /**
     * Quita un profesional del plan: cierra su participación con la fecha de hoy.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario Quien lo quita.
     * @param int $participacionId Participación (`plan_participantes.id`) que se cierra.
     *
     * @return PlanParticipante
     *
     * @throws AuthorizationException Si no puede editar el plan (403).
     * @throws DomainException Si no puede actuar en el centro del plan, si el plan está cerrado, si
     *                         la participación ya está cerrada o si es la del responsable del plan.
     */
    public function retirar(PlanDeIntervencion $plan, User $usuario, int $participacionId): PlanParticipante
    {
        $this->edicion->exigir($plan, $usuario);

        // Un plan cerrado conserva el equipo con el que se cerró
        if ($plan->estado === EstadoPlan::Cerrado) {
            throw new DomainException('El plan está cerrado: su equipo ya no cambia.');
        }

        // Solo participaciones de este plan: un id de otro plan responde 404
        $participacion = $plan->participantes()->findOrFail($participacionId);

        if ($participacion->user_id === $plan->profesional_responsable_id) {
            throw new DomainException('El responsable del plan no se quita de los participantes: cambia antes el responsable.');
        }

        if ($participacion->fecha_fin !== null) {
            throw new DomainException('Ese profesional ya no participa en el plan.');
        }

        $participacion->update(['fecha_fin' => now()->toDateString()]);

        return $participacion;
    }
}
