<?php

namespace Modules\Intervencion\Services\Planes;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Models\PlanDeIntervencion;

/**
 * Reglas comunes de escritura sobre un plan de intervención, que aplican todos los servicios de
 * sus secciones (páginas grandes, fase 6): quién puede editarlo y cuándo un cambio exige motivo.
 *
 * - Editar un plan exige la policy `update` (F3-3: su responsable, la supervisión de su centro y,
 *   en el principal, la referencia vigente) y poder actuar en el centro del plan (R1, RN-15).
 * - Con el plan activo o en revisión (ya firmado), los cambios del diagnóstico, de «Guardar plan»
 *   y quitar una ficha del diagnóstico exigen un motivo, que queda en el historial del plan
 *   (`PlanDeIntervencion::registrarCambio`, con la foto anterior al cambio). Decisión del
 *   desarrollador (30 nov): el alcance del motivo es el que ya tenía la página, ahora en el servicio.
 */
class EdicionPlan
{
    /** Estados en los que el plan ya está firmado y los cambios con motivo lo exigen. */
    private const ESTADOS_CON_MOTIVO = [EstadoPlan::Activo, EstadoPlan::EnRevision];

    /**
     * Recibe las dependencias del servicio.
     *
     * @param CentroDeUsuario $centros
     */
    public function __construct(private readonly CentroDeUsuario $centros) {}

    /**
     * Exige que el usuario pueda editar el plan.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     *
     * @return void
     *
     * @throws AuthorizationException Si la policy no le deja editarlo (403).
     * @throws DomainException Con el mensaje de RN-15 si no puede actuar en el centro del plan.
     */
    public function exigir(PlanDeIntervencion $plan, User $usuario): void
    {
        Gate::forUser($usuario)->authorize('update', $plan);
        $this->centros->exigirActuacion($usuario, $plan->centro);
    }

    /**
     * Si los cambios con motivo lo exigen en este plan (activo o en revisión).
     *
     * @param PlanDeIntervencion $plan
     *
     * @return bool
     */
    public function exigeMotivo(PlanDeIntervencion $plan): bool
    {
        return in_array($plan->estado, self::ESTADOS_CON_MOTIVO, true);
    }

    /**
     * Exige el motivo si el plan lo pide y lo deja en su historial antes del cambio.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param string|null $motivo Motivo del cambio; null o vacío si no se ha dado.
     *
     * @return void
     *
     * @throws DomainException Si el plan exige motivo y no se ha dado.
     */
    public function registrarMotivo(PlanDeIntervencion $plan, User $usuario, ?string $motivo): void
    {
        if (! $this->exigeMotivo($plan)) {
            return;
        }

        $motivo = trim((string) $motivo);
        if ($motivo === '') {
            throw new DomainException('El plan ya está firmado: indica el motivo del cambio.');
        }

        $plan->registrarCambio($usuario->id, $motivo, 'discrecional');
    }
}
