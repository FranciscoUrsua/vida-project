<?php

namespace Modules\Usuarios\Services;

use App\Enums\AccionAuditEnum;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Services\AuditService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Usuarios\Contracts\SolicitudAprobable;
use Modules\Usuarios\Models\AmpliacionAdscripcion;
use Modules\Usuarios\Models\AmpliacionOrganigrama;
use Modules\Usuarios\Models\AprobacionResolucion;
use Modules\Usuarios\Models\AprobacionRevision;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Support\RequisitoAprobacion;

/** Formulación, reformulación, retirada y consulta de las solicitudes con aprobación previa (§2.8). */
class SolicitudesAprobacion
{
    public function __construct(
        private readonly RequisitosAprobacion $requisitos,
        private readonly AuditService $auditoria,
    ) {}

    /**
     * UO desde las que el autor puede asignar: las de sus adscripciones vigentes.
     *
     * @return array<int, string>
     */
    public function origenesDe(User $autor): array
    {
        return UnidadOrganizativa::activas()
            ->whereIn('id', $autor->adscripcionesVigentes()->pluck('unidad_organizativa_id'))
            ->orderBy('nombre')->pluck('nombre', 'id')->all();
    }

    /**
     * Deja la solicitud con una revisión nueva sobre el ámbito real. Llamar dentro de una transacción.
     *
     * @param bool $exigirOrigen Al mover una UO no se elige origen: con varias adscripciones queda sin él
     *
     * @throws DomainException Si el origen no es del autor o tiene varios y no elige.
     */
    public function emitirRevision(SolicitudAprobable $solicitud, ?User $autor, ?int $uoOrigenId = null, ?string $motivo = null, bool $exigirOrigen = true): AprobacionRevision
    {
        /** @var AprobacionRevision $revision */
        $revision = $solicitud->revisiones()->create([
            'numero' => 1 + (int) $solicitud->revisiones()->max('numero'),
            'autor_id' => $autor?->id,
            'uo_origen_id' => $this->origen($autor, $uoOrigenId, $exigirOrigen),
            'ambito' => $solicitud->ambitoReal(),
            'motivo' => $motivo,
        ]);

        $this->auditoria->registrarEvento(AccionAuditEnum::SolicitudAprobacionRol, $autor, $solicitud->modelo(), [
            'destinatario_id' => $solicitud->destinatario()?->id,
            'solicitud' => $solicitud->descripcion(),
            'revision' => $revision->numero,
            'uo_origen_id' => $revision->uo_origen_id,
            'ambito' => $revision->ambito,
            'motivo' => $motivo,
        ]);

        return $revision;
    }

    /**
     * Tras una denegación o un cambio de adscripciones: revisión nueva que necesita todas las
     * aprobaciones de nuevo (DS-2026-12-27-04). El ámbito es el real, no se elige: para dejar fuera
     * un centro hay que cerrar antes la adscripción.
     *
     * @throws AuthorizationException|DomainException
     */
    public function reformular(SolicitudAprobable $solicitud, User $actor, string $motivo, ?int $uoOrigenId = null): AprobacionRevision
    {
        if (trim($motivo) === '') {
            throw new DomainException('Explica qué cambia en la solicitud.');
        }

        return $this->bloqueada($solicitud, function (SolicitudAprobable $solicitud) use ($actor, $motivo, $uoOrigenId): AprobacionRevision {
            Gate::forUser($actor)->authorize('reformular', $solicitud);

            if (! $this->requisitos->hayQueReformular($solicitud)) {
                throw new DomainException('La solicitud sigue en trámite: no hace falta reformularla.');
            }
            if ($solicitud instanceof AmpliacionAdscripcion && $solicitud->fecha_fin?->lt(today())) {
                throw new DomainException('La adscripción solicitada ya ha terminado: retírala y pide otra.');
            }

            return $this->emitirRevision($solicitud, $actor, $uoOrigenId, trim($motivo));
        });
    }

    /**
     * Retira una ampliación pendiente. (Un rol pendiente se retira desmarcándolo en el usuario.)
     *
     * @throws AuthorizationException
     */
    public function retirar(AmpliacionAdscripcion $ampliacion, User $actor): void
    {
        $this->bloqueada($ampliacion, function (SolicitudAprobable $solicitud) use ($actor): void {
            Gate::forUser($actor)->authorize('reformular', $solicitud);
            $solicitud->update(['estado' => AmpliacionAdscripcion::RETIRADA]);
            $this->auditoria->registrarEvento(AccionAuditEnum::ResolucionAprobacionRol, $actor, $solicitud->modelo(), [
                'destinatario_id' => $solicitud->destinatario()?->id,
                'solicitud' => $solicitud->descripcion(),
                'resultado' => 'retirada',
            ]);
        });
    }

    /**
     * Ejecuta con el destinatario y la solicitud bloqueados y recién leídos: dos resoluciones, o una
     * resolución y un cambio de adscripciones, no se cruzan.
     *
     * @template T
     *
     * @param callable(SolicitudAprobable): T $operacion
     *
     * @return T
     */
    public function bloqueada(SolicitudAprobable $solicitud, callable $operacion): mixed
    {
        return DB::transaction(function () use ($solicitud, $operacion): mixed {
            User::withTrashed()->whereKey($solicitud->destinatario()?->id)->lockForUpdate()->first();
            /** @var SolicitudAprobable $fresca */
            $fresca = $solicitud->newQuery()->whereKey($solicitud->getKey())->lockForUpdate()->firstOrFail();
            $resultado = $operacion($fresca);
            $solicitud->refresh();

            return $resultado;
        });
    }

    /**
     * Todas las que siguen abiertas, de las más antiguas a las más recientes.
     *
     * @return Collection<int, UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama>
     */
    public function abiertas(?User $destinatario = null): Collection
    {
        $roles = UsuarioRol::pendientes()->with(['usuario.profesional', 'rol'])
            ->when($destinatario !== null, fn ($q) => $q->where('usuario_id', $destinatario?->id))->get();
        $ampliaciones = AmpliacionAdscripcion::pendientes()->with(['usuario.profesional', 'unidadOrganizativa'])
            ->when($destinatario !== null, fn ($q) => $q->where('usuario_id', $destinatario?->id))->get();

        $organigrama = AmpliacionOrganigrama::pendientes()->with(['usuario.profesional', 'unidadOrganizativa'])
            ->when($destinatario !== null, fn ($q) => $q->where('usuario_id', $destinatario?->id))->get();

        return collect([...$roles->all(), ...$ampliaciones->all(), ...$organigrama->all()])->sortBy('created_at')->values();
    }

    /**
     * Las que este usuario puede resolver, con la misma regla que las acciones.
     *
     * @return Collection<int, UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama>
     */
    public function resolublesPor(User $actor, ?User $destinatario = null): Collection
    {
        if (! Gate::forUser($actor)->any(['aprobarRolesOrdinario', 'aprobarRolesRespaldo'], UsuarioRol::class)) {
            return collect();
        }

        return $this->abiertas($destinatario)->filter(fn (SolicitudAprobable $s) => Gate::forUser($actor)->allows('resolver', $s))->values();
    }

    /** Solicitud por su clave de formulario («rol-12»). */
    public function porClave(string $clave): UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama
    {
        [$tipo, $id] = array_pad(explode('-', $clave, 2), 2, '');

        return match ($tipo) {
            'ampliacion' => AmpliacionAdscripcion::findOrFail((int) $id),
            'organigrama' => AmpliacionOrganigrama::findOrFail((int) $id),
            default => UsuarioRol::findOrFail((int) $id),
        };
    }

    /** En qué punto está, para quien la pidió o la resuelve. */
    public function situacion(SolicitudAprobable $solicitud): string
    {
        $revision = $this->requisitos->ultimaRevision($solicitud);
        if ($revision === null) {
            return 'Anterior al 28 de diciembre de 2026, sin UO de origen: hay que reformularla.';
        }
        if (($denegacion = $revision->denegacion()) !== null) {
            return "Denegada: {$denegacion->motivo} Hay que reformularla.";
        }
        if ($this->requisitos->hayQueReformular($solicitud)) {
            return $solicitud->destinatario()?->estaDesactivado()
                ? 'El usuario está desactivado.'
                : 'Han cambiado las adscripciones del usuario: hay que reformularla.';
        }

        $nombres = UnidadOrganizativa::withTrashed()->pluck('nombre', 'id');

        return collect($this->requisitos->pendientes($solicitud))->map(function (RequisitoAprobacion $r) use ($nombres): string {
            $uos = $r->uoIds === [] ? 'sin adscripciones' : collect($r->uoIds)->map(fn (int $id) => $nombres[$id] ?? '—')->join(', ', ' y ');
            $quien = $r->base === AprobacionResolucion::RESPALDO ? 'adm_sistema (no hay supervisor competente)' : 'la supervisión competente';

            return "Falta la aprobación de {$quien} ({$uos}).";
        })->join(' ');
    }

    /**
     * @throws DomainException
     */
    private function origen(?User $autor, ?int $uoOrigenId, bool $exigir): ?int
    {
        // Sin adscripciones no hay origen y, por tanto, tampoco superior ordinario
        $origenes = $autor === null ? [] : array_keys($this->origenesDe($autor));

        if ($uoOrigenId !== null) {
            return in_array($uoOrigenId, $origenes, true)
                ? $uoOrigenId
                : throw new DomainException('La unidad desde la que asignas tiene que ser una de tus adscripciones.');
        }

        return count($origenes) <= 1 || ! $exigir
            ? (count($origenes) === 1 ? $origenes[0] : null)
            : throw new DomainException('Elige la unidad desde la que haces la asignación.');
    }
}
