<?php

namespace App\Services;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\Centro;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Usuarios\Models\AmpliacionOrganigrama;
use Modules\Usuarios\Services\AmpliacionAdscripcionService;

/**
 * Único punto de cálculo del ámbito de un usuario (RN-13 de docs/modulo-tipo-centro.md).
 *
 * El ámbito es la unión de las dos jerarquías: las UO de sus adscripciones
 * vigentes con sus descendientes orgánicas, más las UO de los centros activos
 * cuyo tipo tiene la UO funcional dentro de ese ámbito orgánico. Dentro de él el
 * usuario actúa según su rol. Se calcula con una sola consulta y se cachea por
 * usuario durante la petición (servicio con ámbito de petición).
 *
 * Personas protegidas (RN-17): el nivel 1 sobre una persona de colectivo
 * especialmente protegido se reduce a quien está adscrito directamente a la UO
 * del centro de su historia, más (salvedad del 12 nov 2026) quien tiene rol
 * `intervencion` y el centro en su ámbito. Para el resto está fuera de ámbito:
 * la ve como «Persona con protección especial» y necesita un acceso aprobado
 * (RN-18). Restricción de dominio crítica (CLAUDE.md §3): las policies, el
 * AmbitoUoScope y el scope de apuntes la toman de aquí.
 *
 * Equipo del plan (fase 3, F3-3 y F3-4): el personal de los centros de los planes
 * en curso de una persona (no cerrados) lee su Historia Social completa, aunque la
 * historia sea de otro centro (p. ej. un centro especializado con el plan de una persona de otro centro).
 * Cuenta quien está adscrito directamente a ese centro y quien tiene rol
 * `intervencion` y el centro en su ámbito: las mismas UO que `uoIdsProtegidos()`, por
 * lo que la regla vale igual para personas protegidas (RN-17 ampliada). Esta vía da
 * lectura, nunca gestión de la ficha ni de la historia (`gestionaHistoria()` no cambia).
 */
class AmbitoUsuario
{
    /** @var array<int, list<int>> UO del ámbito por id de usuario */
    private array $cache = [];

    /** @var array<int, list<int>> UO con nivel 1 sobre personas protegidas, por id de usuario */
    private array $cacheProtegidos = [];

    /** @var array<int, list<int>> UO de los centros de los planes en curso, por id de historia */
    private array $cachePlanes = [];

    /** Sube con cada olvidar(): CentroDeUsuario lo mira para olvidar a la vez lo suyo. */
    private int $generacion = 0;

    /**
     * UO del ámbito del usuario (orgánica + funcional).
     *
     * @return list<int>
     */
    public function uoIds(User $usuario): array
    {
        return $this->cache[$usuario->id] ??= $this->calcular($usuario);
    }

    /** Si el centro está dentro del ámbito del usuario. */
    public function incluyeCentro(User $usuario, Centro $centro): bool
    {
        return $centro->unidad_organizativa_id !== null && in_array($centro->unidad_organizativa_id, $this->uoIds($usuario), true);
    }

    /**
     * Centros activos dentro del ámbito del usuario.
     *
     * @return Collection<int, Centro>
     */
    public function centrosEnAmbito(User $usuario): Collection
    {
        return Centro::whereIn('unidad_organizativa_id', $this->uoIds($usuario))->where('activo', true)->orderBy('nombre')->get();
    }

    /** Olvida lo calculado (tras cambiar adscripciones o la UO funcional de un tipo en la misma petición). */
    public function olvidar(): void
    {
        $this->cache = [];
        $this->cacheProtegidos = [];
        $this->cachePlanes = [];
        $this->generacion++;
    }

    public function generacion(): int
    {
        return $this->generacion;
    }

    /**
     * UO en las que el usuario gestiona personas protegidas (RN-17): sus
     * adscripciones directas vigentes y, con rol `intervencion`, todo su ámbito.
     *
     * @return list<int>
     */
    public function uoIdsProtegidos(User $usuario): array
    {
        return $this->cacheProtegidos[$usuario->id] ??= $usuario->hasRole('intervencion')
            ? $this->uoIds($usuario)
            : array_values(array_map('intval', $usuario->adscripcionesVigentes()->pluck('unidad_organizativa_id')->all()));
    }

    /** Si el usuario tiene nivel 1 (gestión) sobre una persona de la historia (RN-13 y RN-17). */
    public function gestionaHistoria(User $usuario, HistoriaSocial $historia): bool
    {
        $uoId = $historia->unidad_organizativa_id;
        if (! in_array($uoId, $this->uoIds($usuario), true)) {
            return false;
        }

        return ! $this->historiaProtegida($historia) || in_array($uoId, $this->uoIdsProtegidos($usuario), true);
    }

    /**
     * Si el usuario gestiona a la persona protegida de esta historia o ciudadano
     * (RN-17): la UO de la historia está entre sus adscripciones directas o, con
     * rol `intervencion`, en su ámbito. Sin historia, nadie la gestiona por ámbito.
     */
    public function gestionaProtegido(User $usuario, Ciudadano|HistoriaSocial $objetivo): bool
    {
        $historia = $objetivo instanceof HistoriaSocial ? $objetivo : $this->historiaPrincipalDe($objetivo->id);

        if ($historia === null) {
            return false;
        }

        $protegidos = $this->uoIdsProtegidos($usuario);

        // La UO de la historia o la del centro de un plan en curso (F3-4).
        return in_array($historia->unidad_organizativa_id, $protegidos, true)
            || array_intersect($this->uoIdsPlanesEnCurso($historia), $protegidos) !== [];
    }

    /**
     * Si el usuario lee la historia por ser del equipo de un plan en curso de la persona (F3-3).
     *
     * Solo lectura: no da gestión de la ficha ni de la historia.
     */
    public function leePorPlan(User $usuario, HistoriaSocial $historia): bool
    {
        return array_intersect($this->uoIdsPlanesEnCurso($historia), $this->uoIdsProtegidos($usuario)) !== [];
    }

    /**
     * Centros de la persona: el de su historia y los de sus planes en curso (F3-3, A3.1).
     *
     * @return Collection<int, Centro>
     */
    public function centrosDeLaPersona(Ciudadano|HistoriaSocial $objetivo): Collection
    {
        $historia = $objetivo instanceof HistoriaSocial ? $objetivo : $this->historiaPrincipalDe($objetivo->id);

        if ($historia === null) {
            return new Collection;
        }

        $uoIds = array_values(array_unique(array_filter([$historia->unidad_organizativa_id, ...$this->uoIdsPlanesEnCurso($historia)])));

        return Centro::whereIn('unidad_organizativa_id', $uoIds)->orderBy('nombre')->get();
    }

    /**
     * UO de los centros de los planes no cerrados de la historia.
     *
     * @return list<int>
     */
    public function uoIdsPlanesEnCurso(HistoriaSocial $historia): array
    {
        return $this->cachePlanes[$historia->id] ??= array_values(array_map('intval', DB::table('planes_intervencion as p')
            ->join('centros as c', 'c.id', '=', 'p.centro_id')
            ->where('p.historia_id', $historia->id)
            ->where('p.estado', '<>', EstadoPlan::Cerrado->value)
            ->whereNull('p.deleted_at')
            ->whereNotNull('c.unidad_organizativa_id')
            ->distinct()
            ->pluck('c.unidad_organizativa_id')
            ->all()));
    }

    /**
     * Si la persona de la historia es de colectivo especialmente protegido. Manda
     * el indicador de la persona; el de la historia se suma por si lo tuviera.
     */
    public function historiaProtegida(HistoriaSocial $historia): bool
    {
        return (bool) $historia->ciudadano_protegido
            || (bool) Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->whereKey($historia->ciudadano_id)->value('colectivo_extra_protegido');
    }

    /**
     * Limita una subconsulta sobre `historias_sociales` a las que el usuario
     * gestiona (nivel 1): las de su ámbito no protegidas, más las de las UO
     * donde gestiona protegidas (RN-17), más las de las personas con un plan en
     * curso en un centro de su equipo (F3-3; lectura, las escrituras las decide la
     * policy). La usan AmbitoUoScope y el scope de apuntes.
     *
     * @param QueryBuilder $historias Subconsulta sobre la tabla historias_sociales.
     */
    public function restringirHistoriasGestionables(QueryBuilder $historias, User $usuario): QueryBuilder
    {
        $uoIds = $this->uoIds($usuario);
        $protegidas = $this->uoIdsProtegidos($usuario);

        return $historias->where(function (QueryBuilder $q) use ($uoIds, $protegidas): void {
            $q->whereIn('historias_sociales.unidad_organizativa_id', $protegidas)
                // Equipo de un plan en curso de la persona (F3-3, F3-4): lectura.
                ->orWhereIn('historias_sociales.id', $this->historiasConPlanEnCursoEn($protegidas))
                ->orWhere(function (QueryBuilder $libres) use ($uoIds): void {
                    $libres->whereIn('historias_sociales.unidad_organizativa_id', $uoIds)
                        ->where('historias_sociales.ciudadano_protegido', false)
                        ->whereNotIn('historias_sociales.ciudadano_id', function (QueryBuilder $p): void {
                            $p->select('id')->from('ciudadanos')->where('colectivo_extra_protegido', true);
                        });
                });
        });
    }

    /**
     * Ids de las historias con un plan no cerrado en un centro de estas UO: el equipo del plan
     * (F3-3, F3-4). Lo comparten el scope de ámbito y los listados de protegidas.
     *
     * @param list<int> $uoIds
     */
    public function historiasConPlanEnCursoEn(array $uoIds): QueryBuilder
    {
        return DB::table('planes_intervencion as p')
            ->select('p.historia_id')
            ->join('centros as c', 'c.id', '=', 'p.centro_id')
            ->where('p.estado', '<>', EstadoPlan::Cerrado->value)
            ->whereNull('p.deleted_at')
            ->whereIn('c.unidad_organizativa_id', $uoIds);
    }

    /**
     * Historia principal de la persona, la que da su UO. Sin AmbitoUoScope: con él, la historia de
     * otra UO no se encontraría y se confundiría con «sin historia» (B3 de estabilización).
     */
    public function historiaPrincipalDe(int $ciudadanoId): ?HistoriaSocial
    {
        return HistoriaSocial::query()->deCiudadanoSinAmbito($ciudadanoId)->principal()->first();
    }

    /**
     * Ámbito que daría el organigrama sin descontar las ampliaciones pendientes de aprobar. No es el
     * del usuario: solo para saber si una ampliación sigue teniendo sentido (§2.8).
     *
     * @return list<int>
     */
    public function uoIdsSegunOrganigrama(User $usuario): array
    {
        return $this->consultar($usuario)['uoIds'];
    }

    /**
     * El ámbito del organigrama sin lo que han metido en él movimientos de UO aún sin aprobar, si
     * el usuario tiene un rol con aprobación previa (Usuarios y permisos §2.8).
     *
     * @return list<int>
     */
    private function calcular(User $usuario): array
    {
        ['uoIds' => $uoIds, 'conPendientes' => $conPendientes] = $this->consultar($usuario);

        if (! $conPendientes || ! app(AmpliacionAdscripcionService::class)->tieneRolConAprobacionPrevia($usuario->id)) {
            return $uoIds;
        }

        $pendientes = AmpliacionOrganigrama::pendientes()->where('usuario_id', $usuario->id)->get();
        $efectivo = $this->consultar(
            $usuario,
            $pendientes->pluck('unidad_organizativa_id')->all(),
            $pendientes->pluck('uo_conservadas')->flatten()->all(),
        )['uoIds'];

        return array_values(array_intersect($efectivo, $uoIds));
    }

    /**
     * Calcula el ámbito con una CTE recursiva (orgánica) unida a los centros por la funcional.
     *
     * @param array<int> $cortadas UO por las que no se baja desde su padre
     * @param array<int> $conservadas UO que se añaden como punto de partida
     *
     * @return array{uoIds: list<int>, conPendientes: bool}
     */
    private function consultar(User $usuario, array $cortadas = [], array $conservadas = []): array
    {
        $filas = DB::select(<<<'SQL'
            WITH RECURSIVE organicas AS (
                SELECT uo.id
                FROM unidades_organizativas uo
                WHERE uo.deleted_at IS NULL
                  AND (uo.id = ANY(CAST(:conservadas AS bigint[]))
                    OR (uo.activa = true AND EXISTS (
                        SELECT 1 FROM usuario_uo a
                        WHERE a.unidad_organizativa_id = uo.id
                          AND a.usuario_id = :usuario
                          AND (a.fecha_fin IS NULL OR a.fecha_fin >= CURRENT_DATE)
                    )))
                UNION
                SELECT hija.id
                FROM unidades_organizativas hija
                JOIN organicas o ON hija.parent_id = o.id
                WHERE hija.deleted_at IS NULL
                  AND hija.id <> ALL(CAST(:cortadas AS bigint[]))
            ), ambito AS (
                SELECT id FROM organicas
                UNION
                SELECT c.unidad_organizativa_id
                FROM centros c
                JOIN tipos_centro t ON t.id = c.tipo_centro_id
                WHERE c.activo = true
                  AND c.deleted_at IS NULL
                  AND c.unidad_organizativa_id IS NOT NULL
                  AND t.unidad_organizativa_id IN (SELECT id FROM organicas)
            )
            SELECT id, EXISTS (
                SELECT 1 FROM ampliaciones_organigrama p WHERE p.usuario_id = :afectado AND p.estado = 'pendiente'
            ) AS con_pendientes
            FROM ambito
            SQL, [
            'conservadas' => '{'.implode(',', array_map('intval', $conservadas)).'}',
            'usuario' => $usuario->id,
            'cortadas' => '{'.implode(',', array_map('intval', $cortadas)).'}',
            'afectado' => $usuario->id,
        ]);

        return [
            'uoIds' => array_values(array_map(fn ($fila) => (int) $fila->id, $filas)),
            'conPendientes' => $filas !== [] && (bool) $filas[0]->con_pendientes,
        ];
    }
}
