<?php

namespace App\Services;

use App\Models\AccesoProtegido;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Policies\CiudadanoPolicy;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Modules\Intervencion\Services\EncargosDeUsuario;

/**
 * Personas protegidas que un usuario no ve, en SQL, para los listados (RN-17, F3-3). Quien decide es
 * `CiudadanoPolicy::view()`; el test de paridad TF-AUT-17 ata esta consulta a esa decisión.
 */
class VisibilidadProtegidas
{
    public function __construct(
        private readonly AmbitoUsuario $ambito,
        private readonly EncargosDeUsuario $encargos,
    ) {}

    /** Subconsulta de ids de las personas protegidas que el usuario no puede ver. */
    public function ocultasPara(User $usuario): QueryBuilder
    {
        $consulta = DB::table('ciudadanos as cp')
            ->select('cp.id')
            ->where('cp.colectivo_extra_protegido', true)
            ->whereNull('cp.deleted_at');

        if ($usuario->can(CiudadanoPolicy::PERMISO_LEER_POR_ENCARGO)) {
            $consulta->whereNotIn('cp.id', $this->encargos->personaIds($usuario));
        }

        if (! $usuario->can(CiudadanoPolicy::PERMISO_LEER)) {
            return $consulta;
        }

        $protegidas = $this->ambito->uoIdsProtegidos($usuario);

        return $consulta
            // Gestiona su historia principal o es del equipo de un plan en curso en una UO de protegidas
            ->whereNotExists(fn (QueryBuilder $historia) => $historia->from('historias_sociales as h')
                ->where('h.id', '=', HistoriaSocial::withoutGlobalScope(AmbitoUoScope::class)
                    ->select('historias_sociales.id')->whereColumn('historias_sociales.ciudadano_id', 'cp.id')->principal()->limit(1))
                ->where(fn (QueryBuilder $q) => $q->whereIn('h.unidad_organizativa_id', $protegidas)
                    ->orWhereIn('h.id', $this->ambito->historiasConPlanEnCursoEn($protegidas))))
            ->whereNotIn('cp.id', AccesoProtegido::vigentes()->where('usuario_id', $usuario->id)->select('ciudadano_id'));
    }
}
