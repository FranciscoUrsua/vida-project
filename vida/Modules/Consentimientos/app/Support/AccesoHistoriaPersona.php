<?php

namespace Modules\Consentimientos\Support;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Si el usuario ve la Historia Social de la persona, aunque aún no exista (RN-13): con historia, su
 * policy; sin ella, `historia.leer` y acceso a la persona (DS-2026-12-11-02, D3). Decide quién ve
 * los consentimientos reservados.
 */
class AccesoHistoriaPersona
{
    public function ve(User $usuario, Ciudadano $persona): bool
    {
        // También la cerrada: los reservados de una historia cerrada siguen siendo de quien la ve.
        // No es la de `ConsentimientoPolicy::enAmbito`, que solo mira la vigente (DS-2026-12-14-05)
        $historia = HistoriaSocial::masSignificativaDe($persona->id);

        if ($historia !== null) {
            return Gate::forUser($usuario)->allows('view', $historia);
        }

        return $usuario->can('historia.leer') && Gate::forUser($usuario)->allows('view', $persona);
    }
}
