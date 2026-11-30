<?php

namespace Modules\Intervencion\Services\Planes;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Modules\Intervencion\Models\PlanActuacionAyuntamiento;
use Modules\Intervencion\Models\PlanActuacionCiudadano;
use Modules\Intervencion\Models\PlanDeIntervencion;

/**
 * Compromisos de un plan de intervención: los de la persona (`PlanActuacionCiudadano`) y las
 * actuaciones del Ayuntamiento (`PlanActuacionAyuntamiento`, siempre sobre una prestación)
 * (páginas grandes, fase 6). Es el único punto de escritura de esas dos secciones del plan; toda
 * escritura exige poder editar el plan (`EdicionPlan`).
 */
class CompromisosPlanService
{
    /**
     * Recibe las dependencias del servicio.
     *
     * @param EdicionPlan $edicion
     */
    public function __construct(private readonly EdicionPlan $edicion) {}

    /**
     * Añade un compromiso de la persona al final de la lista.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param string $descripcion
     *
     * @return PlanActuacionCiudadano
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function crearCompromisoPersona(PlanDeIntervencion $plan, User $usuario, string $descripcion): PlanActuacionCiudadano
    {
        $this->edicion->exigir($plan, $usuario);

        return PlanActuacionCiudadano::create([
            'plan_id' => $plan->id,
            'descripcion' => trim($descripcion),
            'estado' => 'pendiente',
            'orden' => $plan->actuacionesCiudadano()->count() + 1,
        ]);
    }

    /**
     * Cambia la descripción de un compromiso de la persona.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param int $id
     * @param string $descripcion
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function editarCompromisoPersona(PlanDeIntervencion $plan, User $usuario, int $id, string $descripcion): void
    {
        $this->edicion->exigir($plan, $usuario);
        PlanActuacionCiudadano::where('plan_id', $plan->id)->find($id)?->update(['descripcion' => trim($descripcion)]);
    }

    /**
     * Quita un compromiso de la persona del plan.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param int $id
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function eliminarCompromisoPersona(PlanDeIntervencion $plan, User $usuario, int $id): void
    {
        $this->edicion->exigir($plan, $usuario);
        PlanActuacionCiudadano::where('plan_id', $plan->id)->find($id)?->delete();
    }

    /**
     * Añade una actuación del Ayuntamiento sobre una prestación al final de la lista.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param int $prestacionId Prestación que se compromete (ya validada).
     * @param string|null $descripcion Concreción específica, opcional.
     *
     * @return PlanActuacionAyuntamiento
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function crearActuacionAyuntamiento(PlanDeIntervencion $plan, User $usuario, int $prestacionId, ?string $descripcion): PlanActuacionAyuntamiento
    {
        $this->edicion->exigir($plan, $usuario);

        return PlanActuacionAyuntamiento::create([
            'plan_id' => $plan->id,
            'prestacion_id' => $prestacionId,
            'descripcion_especifica' => $descripcion ?: null,
            'estado' => 'pendiente',
            'orden' => $plan->actuacionesAyuntamiento()->count() + 1,
        ]);
    }

    /**
     * Cambia la prestación y la concreción de una actuación del Ayuntamiento.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param int $id
     * @param int $prestacionId Prestación (ya validada).
     * @param string|null $descripcion Concreción específica, opcional.
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function editarActuacionAyuntamiento(PlanDeIntervencion $plan, User $usuario, int $id, int $prestacionId, ?string $descripcion): void
    {
        $this->edicion->exigir($plan, $usuario);
        PlanActuacionAyuntamiento::where('plan_id', $plan->id)->find($id)?->update([
            'prestacion_id' => $prestacionId,
            'descripcion_especifica' => $descripcion ?: null,
        ]);
    }

    /**
     * Quita una actuación del Ayuntamiento del plan.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param int $id
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function eliminarActuacionAyuntamiento(PlanDeIntervencion $plan, User $usuario, int $id): void
    {
        $this->edicion->exigir($plan, $usuario);
        PlanActuacionAyuntamiento::where('plan_id', $plan->id)->find($id)?->delete();
    }
}
