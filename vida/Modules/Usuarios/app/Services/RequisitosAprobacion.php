<?php

namespace Modules\Usuarios\Services;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use App\Services\AmbitoUsuario;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Modules\Usuarios\Contracts\SolicitudAprobable;
use Modules\Usuarios\Models\AmpliacionOrganigrama;
use Modules\Usuarios\Models\AprobacionResolucion;
use Modules\Usuarios\Models\AprobacionRevision;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Support\RequisitoAprobacion;

/**
 * Único cálculo de qué aprobaciones le faltan a una solicitud y quién puede darlas (§2.8). Lo usan
 * la policy, los listados, los contadores y el servicio que resuelve.
 *
 * 1. Aprobador ordinario: `supervision` y `adm_usuarios`, adscrito a una UO orgánicamente superior a
 *    la de origen y a todas las del destinatario. Resuelve el conjunto.
 * 2. Si no lo hay y el destinatario está en varias UO, el supervisor competente de cada una (con
 *    ambos roles), que puede ser del propio centro.
 * 3. `adm_sistema`, solo para las UO donde no hay ninguno de los anteriores.
 *
 * Nunca quien asignó, quien formuló alguna revisión ni el destinatario. Solo cuenta la jerarquía
 * orgánica, no la funcional de `uoSubtreeIds()`.
 */
class RequisitosAprobacion
{
    public function __construct(private readonly AmbitoUsuario $ambito) {}

    /** Revisión que se puede resolver, o null si hay que reformular (o la solicitud no está abierta). */
    public function revisionResoluble(SolicitudAprobable $solicitud): ?AprobacionRevision
    {
        $destinatario = $solicitud->destinatario();
        if (! $solicitud->estaPendiente() || $destinatario === null || $destinatario->estaDesactivado()) {
            return null;
        }

        $revision = $this->ultimaRevision($solicitud);

        return $revision !== null && $revision->denegacion() === null && $solicitud->ambitoVigente($revision) ? $revision : null;
    }

    public function ultimaRevision(SolicitudAprobable $solicitud): ?AprobacionRevision
    {
        /** @var AprobacionRevision|null */
        return $solicitud->revisiones()->with('resoluciones')->reorder('numero', 'desc')->first();
    }

    /** Si la solicitud está abierta pero nadie puede resolverla sin una revisión nueva. */
    public function hayQueReformular(SolicitudAprobable $solicitud): bool
    {
        return $solicitud->estaPendiente() && $this->revisionResoluble($solicitud) === null;
    }

    /**
     * Aprobaciones que faltan. Las ya dadas solo cuentan mientras quien las dio siga siendo
     * competente. Vacío con una revisión resoluble significa que la solicitud está completa.
     *
     * @return list<RequisitoAprobacion>
     */
    public function pendientes(SolicitudAprobable $solicitud): array
    {
        $revision = $this->revisionResoluble($solicitud);
        if ($revision === null) {
            return [];
        }

        $excluidos = $this->excluidos($solicitud);
        $aprobadas = $revision->resoluciones->where('aprobada', true);
        $ambito = $solicitud->ambitoReal();

        if ($ambito === []) {
            $respaldo = $this->administradores($excluidos);

            return $aprobadas->contains(fn (AprobacionResolucion $r) => $respaldo->contains('id', $r->resolutor_id))
                ? []
                : [new RequisitoAprobacion([], AprobacionResolucion::RESPALDO, $respaldo)];
        }

        $superiores = $this->superiores();
        $afectados = AmpliacionOrganigrama::pendientes()->pluck('usuario_id');
        // Quien espera su propia ampliación por un cambio del organigrama aún no es competente ahí
        $alcanza = fn (User $u, array $uoIds): bool => ! $afectados->contains($u->id) || array_diff($uoIds, $this->ambito->uoIds($u)) === [];
        $candidatos = $this->aprobadoresOrdinarios($excluidos);
        $comunes = $revision->uo_origen_id === null ? collect() : $candidatos->filter(
            fn (User $u) => $this->esSuperiorATodas($u, [...$ambito, $revision->uo_origen_id], $superiores)
                && $alcanza($u, [...$ambito, $revision->uo_origen_id])
        )->values();
        $respaldo = null;
        $porResolver = [];

        foreach ($solicitud->uosPorAprobar() as $uoId) {
            $delCentro = count($ambito) === 1 ? collect() : $candidatos->filter(
                fn (User $u) => array_intersect($this->uosDe($u), [$uoId, ...($superiores[$uoId] ?? [])]) !== []
                    && $alcanza($u, [$uoId])
            )->values();
            $ordinarios = $comunes->isNotEmpty() || $delCentro->isNotEmpty();
            $dadas = $aprobadas->where('unidad_organizativa_id', $uoId);

            $cubierta = $dadas->contains(fn (AprobacionResolucion $r) => match ($r->base) {
                AprobacionResolucion::CONJUNTO => $comunes->contains('id', $r->resolutor_id),
                AprobacionResolucion::CENTRO => $delCentro->contains('id', $r->resolutor_id),
                default => ($respaldo ??= $this->administradores($excluidos))->contains('id', $r->resolutor_id),
            });
            if ($cubierta) {
                continue;
            }

            $porResolver[$uoId] = $delCentro->isNotEmpty()
                ? new RequisitoAprobacion([$uoId], AprobacionResolucion::CENTRO, $delCentro)
                : new RequisitoAprobacion([$uoId], AprobacionResolucion::RESPALDO, $ordinarios ? collect() : ($respaldo ??= $this->administradores($excluidos)));
        }

        if ($porResolver !== [] && $comunes->isNotEmpty()) {
            return [new RequisitoAprobacion(array_keys($porResolver), AprobacionResolucion::CONJUNTO, $comunes)];
        }

        return array_values($porResolver);
    }

    /**
     * Las aprobaciones pendientes que puede dar este usuario.
     *
     * @return list<RequisitoAprobacion>
     */
    public function resolublesPor(SolicitudAprobable $solicitud, User $actor): array
    {
        // Sin calcular nada para quien no puede ser ni aprobador ordinario ni respaldo
        if (! Gate::forUser($actor)->any(['aprobarRolesOrdinario', 'aprobarRolesRespaldo'], UsuarioRol::class)) {
            return [];
        }

        return array_values(array_filter($this->pendientes($solicitud), fn (RequisitoAprobacion $r) => $r->loResuelve($actor)));
    }

    /**
     * Quienes no pueden resolver: el destinatario y cualquiera que haya hecho o reformulado la asignación.
     *
     * @return list<int>
     */
    public function excluidos(SolicitudAprobable $solicitud): array
    {
        return collect([$solicitud->destinatario()?->id, $solicitud->solicitanteId(), ...$solicitud->revisiones()->pluck('autor_id')->all()])
            ->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /**
     * @param list<int> $excluidos
     *
     * @return Collection<int, User>
     */
    private function aprobadoresOrdinarios(array $excluidos): Collection
    {
        return User::permission('rol.aprobar')->whereNull('desactivado_en')->whereKeyNot($excluidos)
            ->with('adscripcionesVigentes.unidadOrganizativa')->get()->toBase()
            ->filter(fn (User $u) => Gate::forUser($u)->allows('aprobarRolesOrdinario', UsuarioRol::class))->values();
    }

    /**
     * @param list<int> $excluidos
     *
     * @return Collection<int, User>
     */
    private function administradores(array $excluidos): Collection
    {
        return User::permission('ambito.global')->whereNull('desactivado_en')->whereKeyNot($excluidos)->get()->toBase()
            ->filter(fn (User $u) => Gate::forUser($u)->allows('aprobarRolesRespaldo', UsuarioRol::class))->values();
    }

    /**
     * Si alguna adscripción del usuario está por encima de todas las UO indicadas.
     *
     * @param list<int> $uoIds
     * @param array<int, list<int>> $superiores
     */
    private function esSuperiorATodas(User $usuario, array $uoIds, array $superiores): bool
    {
        $comunes = array_intersect(...array_map(fn (int $id) => $superiores[$id] ?? [], [...$uoIds, $uoIds[0]]));

        return array_intersect($this->uosDe($usuario), $comunes) !== [];
    }

    /**
     * UO activas de adscripción directa, como en `AmbitoUsuario`.
     *
     * @return list<int>
     */
    private function uosDe(User $usuario): array
    {
        return array_values($usuario->adscripcionesVigentes
            ->filter(fn (UsuarioUo $a) => (bool) $a->unidadOrganizativa?->activa)
            ->map(fn (UsuarioUo $a) => (int) $a->unidad_organizativa_id)->all());
    }

    /**
     * UO por encima de cada UO en la jerarquía orgánica.
     *
     * @return array<int, list<int>>
     */
    private function superiores(): array
    {
        $padres = UnidadOrganizativa::query()->toBase()->pluck('parent_id', 'id')->all();
        $superiores = [];

        foreach (array_keys($padres) as $id) {
            $cadena = [];
            $padre = $padres[$id];
            while ($padre !== null && array_key_exists($padre, $padres) && ! in_array((int) $padre, $cadena, true)) {
                $cadena[] = (int) $padre;
                $padre = $padres[$padre];
            }
            $superiores[(int) $id] = $cadena;
        }

        return $superiores;
    }
}
