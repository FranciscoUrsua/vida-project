<?php

namespace Modules\Usuarios\Services;

use App\Enums\AccionAuditEnum;
use App\Models\User;
use App\Services\AuditService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Mensajes\Enums\DestinatarioType;
use Modules\Mensajes\Enums\TipoAlerta;
use Modules\Mensajes\Services\AlertaService;
use Modules\Usuarios\Contracts\SolicitudAprobable;

/**
 * Único punto donde se aprueban o deniegan los roles y las ampliaciones de adscripción con
 * aprobación previa (§2.8). Quién puede lo decide `SolicitudAprobablePolicy::resolver()`.
 */
class ResolucionRolesService
{
    public function __construct(
        private readonly AlertaService $alertas,
        private readonly RequisitosAprobacion $requisitos,
        private readonly SolicitudesAprobacion $solicitudes,
        private readonly AuditService $auditoria,
    ) {}

    /**
     * Da todas las aprobaciones que le tocan al actor. La solicitud solo se activa con la última:
     * los roles son globales y no se pueden activar por centros (DS-2026-12-27-01).
     *
     * @return bool Si con esta aprobación ha quedado activada.
     *
     * @throws AuthorizationException
     */
    public function aprobar(SolicitudAprobable $solicitud, User $actor): bool
    {
        return $this->solicitudes->bloqueada($solicitud, function (SolicitudAprobable $solicitud) use ($actor): bool {
            $this->registrar($solicitud, $actor, true, null);

            if ($this->requisitos->revisionResoluble($solicitud) === null || $this->requisitos->pendientes($solicitud) !== []) {
                return false;
            }

            $solicitud->activar();
            $this->avisar($solicitud, [$solicitud->destinatario()?->id, $solicitud->solicitanteId()], 'aprobada');

            return true;
        });
    }

    /**
     * Deniega con motivo. No activa nada y deja la solicitud abierta para reformularla.
     *
     * @throws AuthorizationException|DomainException
     */
    public function denegar(SolicitudAprobable $solicitud, string $motivo, User $actor): void
    {
        $this->solicitudes->bloqueada($solicitud, function (SolicitudAprobable $solicitud) use ($actor, $motivo): void {
            $this->exigir($actor, $solicitud);

            if (trim($motivo) === '') {
                throw new DomainException('El motivo es obligatorio para denegar una solicitud.');
            }

            $autorRevision = $this->requisitos->ultimaRevision($solicitud)?->autor_id;
            $this->registrar($solicitud, $actor, false, trim($motivo));
            $this->avisar($solicitud, [$solicitud->destinatario()?->id, $solicitud->solicitanteId(), $autorRevision], 'denegada', trim($motivo));
        });
    }

    private function registrar(SolicitudAprobable $solicitud, User $actor, bool $aprobada, ?string $motivo): void
    {
        $this->exigir($actor, $solicitud);
        $revision = $this->requisitos->revisionResoluble($solicitud);

        foreach ($this->requisitos->resolublesPor($solicitud, $actor) as $requisito) {
            foreach ($requisito->uoIds === [] ? [null] : $requisito->uoIds as $uoId) {
                $revision?->resoluciones()->create([
                    'unidad_organizativa_id' => $uoId,
                    'resolutor_id' => $actor->id,
                    'base' => $requisito->base,
                    'aprobada' => $aprobada,
                    'motivo' => $motivo,
                ]);
            }

            $this->auditoria->registrarEvento(AccionAuditEnum::ResolucionAprobacionRol, $actor, $solicitud->modelo(), [
                'destinatario_id' => $solicitud->destinatario()?->id,
                'solicitud' => $solicitud->descripcion(),
                'revision' => $revision?->numero,
                'base' => $requisito->base,
                'uo_ids' => $requisito->uoIds,
                'resultado' => $aprobada ? 'aprobada' : 'denegada',
                'motivo' => $motivo,
            ]);
        }
    }

    /**
     * @throws AuthorizationException Con el motivo concreto del rechazo.
     */
    private function exigir(User $actor, SolicitudAprobable $solicitud): void
    {
        if (Gate::forUser($actor)->allows('resolver', $solicitud)) {
            return;
        }

        throw new AuthorizationException(match (true) {
            $solicitud->destinatario()?->is($actor) => 'No puedes resolver tus propias solicitudes.',
            ! $solicitud->estaPendiente() => 'La solicitud ya está resuelta.',
            in_array($actor->id, $this->requisitos->excluidos($solicitud), true) => 'No puedes resolver una asignación que has hecho tú.',
            $this->requisitos->hayQueReformular($solicitud) => 'Hay que reformular la solicitud antes de resolverla.',
            default => 'No te corresponde resolver esta solicitud.',
        });
    }

    /** @param list<int|null> $destinatarios */
    private function avisar(SolicitudAprobable $solicitud, array $destinatarios, string $resultado, ?string $motivo = null): void
    {
        $persona = $solicitud->destinatario()->email ?? '—';

        foreach (array_unique(array_filter($destinatarios)) as $usuarioId) {
            $titulo = $usuarioId === $solicitud->destinatario()?->id
                ? "Tu solicitud de {$solicitud->descripcion()} ha sido {$resultado}."
                : "La solicitud de {$solicitud->descripcion()} para {$persona} ha sido {$resultado}.";

            $this->alertas->crear([
                'tipo' => TipoAlerta::Aviso,
                'origen_type' => $solicitud::class,
                'origen_id' => $solicitud->getKey(),
                'titulo' => $titulo,
                'cuerpo' => $motivo === null ? $titulo : "{$titulo} Motivo: {$motivo}",
                'destinatario_type' => DestinatarioType::Usuario,
                'destinatario_usuario_id' => $usuarioId,
            ]);
        }
    }
}
