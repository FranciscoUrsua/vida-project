<?php

namespace Modules\Mensajes\Services;

use App\Models\HistoriaSocial;
use App\Models\User;
use Modules\Agenda\Models\Cita;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Mensajes\Enums\TipoContextoMensaje;
use Modules\Mensajes\Models\Alerta;
use Modules\Usuarios\Models\UsuarioRol;

/**
 * Enlace al elemento que originó una alerta o aviso («Ver origen»), compartido por los
 * toasts y la bandeja (fase 5 de low hanging fruit).
 *
 * Solo hay enlace si el usuario puede abrir el destino: planes, fichas, Historias Sociales y
 * citas se autorizan con `ContextoMensajeService` (la misma regla que los mensajes, por
 * policy); las solicitudes de rol llevan a Aprobaciones a quien tiene la superficie de
 * Supervisión. Cualquier otro origen no tiene pantalla de destino y no lleva enlace.
 */
class EnlaceOrigenAlerta
{
    /**
     * Inyecta el resolutor de contextos de mensaje.
     *
     * @param ContextoMensajeService $contextos Resolutor de contextos (con su autorización).
     */
    public function __construct(private readonly ContextoMensajeService $contextos) {}

    /**
     * URL del origen de la alerta para el usuario, o null si no puede abrirlo o no hay destino.
     *
     * @param Alerta $alerta Alerta o aviso.
     * @param User $usuario Usuario que lo ve.
     *
     * @return string|null
     */
    public function para(Alerta $alerta, User $usuario): ?string
    {
        $contexto = match ($alerta->origen_type) {
            PlanDeIntervencion::class => TipoContextoMensaje::Plan,
            Ficha::class => TipoContextoMensaje::Ficha,
            HistoriaSocial::class => TipoContextoMensaje::Historia,
            Cita::class => TipoContextoMensaje::Cita,
            default => null,
        };

        if ($contexto !== null) {
            $url = $this->contextos->resolver($contexto->value, (int) $alerta->origen_id, $usuario)['url'] ?? '';

            return $url !== '' ? $url : null;
        }

        // Aprobaciones está en la superficie de Supervisión: el mismo permiso que su ruta
        if ($alerta->origen_type === UsuarioRol::class && $usuario->can('supervision.panel')) {
            return route('supervision.aprobaciones');
        }

        return null;
    }
}
