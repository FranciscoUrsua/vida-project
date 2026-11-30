<?php

namespace App\Queries;

use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Modules\Intervencion\Models\PlanDeIntervencion;

/**
 * Query object para obtener los accesos al expediente de un ciudadano
 * filtrados por la visibilidad del usuario autenticado.
 *
 * Visibilidad (spec §5 docs/modulo-auditoria.md):
 *   - adm_sistema → todos los accesos sin restricción.
 *   - TSR responsable del plan activo de la historia → todos los accesos.
 *   - Supervisor con la UO de la historia en su árbol → todos los accesos.
 *   - Cualquier otro profesional → únicamente sus propios accesos.
 *
 * @see docs/modulo-auditoria.md §5
 * @see docs/instrucciones-cli/ui-intervencion-accesos-auditoria.md §2
 */
class AccesosExpedienteQuery
{
    /**
     * Construye el Builder de auditoría filtrado según el rol del usuario.
     *
     * @param User $user Usuario autenticado
     * @param Ciudadano $ciudadano Ciudadano cuyo expediente se consulta
     * @param HistoriaSocial $historia Historia social asociada
     *
     * @return Builder<Audit>
     */
    public function paraUsuario(User $user, Ciudadano $ciudadano, HistoriaSocial $historia): Builder
    {
        $base = Audit::where('ciudadano_id', $ciudadano->id)
            ->with('user.profesional')
            ->orderBy('created_at', 'desc');

        if ($user->hasRole('adm_sistema')) {
            return $base;
        }

        // TSR: profesional responsable de cualquier plan de la historia
        $esTSR = PlanDeIntervencion::withoutGlobalScopes()
            ->where('historia_id', $historia->id)
            ->where('profesional_responsable_id', $user->id)
            ->exists();

        if ($esTSR) {
            return $base;
        }

        // Supervisor cuya UO incluye la UO de la historia
        if ($user->hasRole('supervision')
            && in_array($historia->unidad_organizativa_id, $user->uoSubtreeIds())) {
            return $base;
        }

        // Resto: solo sus propios accesos
        return $base->where('user_id', $user->id);
    }

    /**
     * Accesos a las personas con Historia Social en las UO dadas: el ámbito de la pantalla de
     * auditoría de Supervisión (`AuditoriaPage`) y del detalle de un acceso abierto desde ella
     * (`DetalleAccesoDrawer` sin Historia). Un solo sitio para las dos.
     *
     * @param list<int> $uoIds UO del supervisor y su subárbol.
     *
     * @return Builder<Audit>
     */
    public function delAmbito(array $uoIds): Builder
    {
        return Audit::query()
            ->whereNotNull('audits.ciudadano_id')
            ->whereIn('audits.ciudadano_id', fn (QueryBuilder $sub) => $sub
                ->select('ciudadano_id')
                ->from('historias_sociales')
                ->whereIn('unidad_organizativa_id', $uoIds));
    }

    /**
     * Indica si el usuario puede ver todos los accesos o únicamente los propios.
     *
     * @param User $user Usuario autenticado.
     * @param HistoriaSocial $historia Historia social consultada.
     */
    public function puedeVerTodos(User $user, HistoriaSocial $historia): bool
    {
        if ($user->hasRole('adm_sistema')) {
            return true;
        }

        $esTSR = PlanDeIntervencion::withoutGlobalScopes()
            ->where('historia_id', $historia->id)
            ->where('profesional_responsable_id', $user->id)
            ->exists();

        if ($esTSR) {
            return true;
        }

        return $user->hasRole('supervision')
            && in_array($historia->unidad_organizativa_id, $user->uoSubtreeIds());
    }
}
