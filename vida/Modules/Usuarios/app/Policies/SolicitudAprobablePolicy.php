<?php

namespace Modules\Usuarios\Policies;

use App\Models\User;
use App\Support\Ambito\AmbitoGestionUsuarios;
use Modules\Usuarios\Contracts\SolicitudAprobable;
use Modules\Usuarios\Services\RequisitosAprobacion;

/**
 * Quién aprueba, deniega o reformula un rol o una ampliación de adscripción con aprobación previa
 * (§2.8). No tiene nada que ver con el acceso a personas protegidas (`AccesoProtegidoPolicy`).
 *
 * Solo define estas acciones: Filament no consulta la policy para los métodos que no existen.
 */
class SolicitudAprobablePolicy
{
    public function __construct(private readonly RequisitosAprobacion $requisitos) {}

    /** Si le falta alguna aprobación que este usuario puede dar (o denegar). */
    public function resolver(User $actor, SolicitudAprobable $solicitud): bool
    {
        return $this->requisitos->resolublesPor($solicitud, $actor) !== [];
    }

    /** Emitir una revisión nueva o retirar la solicitud: quien gestiona al destinatario, nunca él mismo. */
    public function reformular(User $actor, SolicitudAprobable $solicitud): bool
    {
        $destinatario = $solicitud->destinatario();

        return $solicitud->estaPendiente()
            && $destinatario !== null
            && ! $actor->is($destinatario)
            && $actor->can('usuario.editar')
            && app(AmbitoGestionUsuarios::class)->usuarioEnAmbito($actor, $destinatario->id);
    }

    /**
     * Ver el estado del trámite: quien lo resuelve, quien lo pidió y su destinatario.
     */
    public function verTramite(User $actor, SolicitudAprobable $solicitud): bool
    {
        return in_array($actor->id, $this->requisitos->excluidos($solicitud), true) || $this->resolver($actor, $solicitud);
    }

    /** Condición de rol del aprobador ordinario: los dos roles a la vez; el ámbito lo mira `RequisitosAprobacion`. */
    public function aprobarRolesOrdinario(User $actor): bool
    {
        return ! $actor->estaDesactivado()
            && $actor->hasRole('supervision')
            && $actor->hasRole('adm_usuarios')
            && $actor->can('rol.aprobar');
    }

    public function aprobarRolesRespaldo(User $actor): bool
    {
        return ! $actor->estaDesactivado() && app(AmbitoGestionUsuarios::class)->esGlobal($actor);
    }
}
