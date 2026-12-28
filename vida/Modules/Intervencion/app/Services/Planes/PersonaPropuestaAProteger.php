<?php

namespace Modules\Intervencion\Services\Planes;

use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Models\PlanDeIntervencion;

/** A quién se propone proteger en el borrador de un plan cuyo tipo lo tiene activado (DS-2026-12-27-06). */
class PersonaPropuestaAProteger
{
    /** La persona del plan, si este usuario la puede marcar ahora. */
    public function de(PlanDeIntervencion $plan, User $usuario): ?Ciudadano
    {
        if ($plan->estado !== EstadoPlan::Borrador || ! $plan->tipoPlan?->propone_proteccion) {
            return null;
        }

        // Sin ámbito: la historia puede ser de otro centro; decide la policy
        $persona = Ciudadano::sinAmbito()->find($plan->historia()->withoutGlobalScopes()->value('ciudadano_id'));

        return $persona !== null && Gate::forUser($usuario)->allows('marcarProtegida', $persona) ? $persona : null;
    }
}
