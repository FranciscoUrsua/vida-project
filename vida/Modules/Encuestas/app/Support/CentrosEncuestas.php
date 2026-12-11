<?php

namespace Modules\Encuestas\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;

/**
 * Centros cuya recogida puede ver el usuario en la pantalla de gestión (paso 6.3). La decisión es
 * de GestionRecogidaPolicy; aquí solo se arma la lista de candidatos: sus centros y los que
 * supervisa o, con ámbito global, todos. Entran los que tienen la opción activa y también los que
 * la tuvieron y conservan folios o grabaciones: desactivarla no oculta lo registrado (TF-ESA-03).
 */
final class CentrosEncuestas
{
    /** @return Collection<int, Centro> Por nombre. */
    public static function gestionables(User $usuario): Collection
    {
        $centros = app(CentroDeUsuario::class);
        $candidatos = $usuario->can('ambito.global')
            ? Centro::query()->with('tipoCentro')->get()
            : $centros->centros($usuario)->concat($centros->centrosSupervisables($usuario))->unique('id');

        if ($candidatos->isEmpty()) {
            return collect();
        }

        $conRecogida = DB::table('encuesta_folios')->select('centro_id')
            ->union(DB::table('encuesta_grabaciones_diarias')->select('centro_id'))
            ->pluck('centro_id')->map(fn ($id) => (int) $id)->all();

        return $candidatos
            ->filter(fn (Centro $c) => ($c->usaEncuestasSatisfaccion() || in_array($c->id, $conRecogida, true))
                && Gate::forUser($usuario)->allows('encuestas-gestion-ver', $c))
            ->sortBy('nombre')
            ->values();
    }
}
