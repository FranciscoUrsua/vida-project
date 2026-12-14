<?php

namespace Modules\Mensajes\Exceptions;

use RuntimeException;

/**
 * Excepción lanzada cuando un usuario intenta realizar una acción
 * para la que no tiene autorización dentro del módulo de Mensajes.
 *
 * Ejemplo: intentar registrar un mensaje en la Historia Social de un
 * ciudadano del que no se es TSR responsable.
 */
class UnauthorizedException extends RuntimeException
{
    /** Construye la excepción cuando el usuario no es TSR responsable. */
    public static function noEsTsr(int $usuarioId, int $ciudadanoId): self
    {
        return new self(
            "El usuario #{$usuarioId} no es el TSR responsable del expediente del ciudadano #{$ciudadanoId}."
        );
    }

    /** Construye la excepción cuando el usuario no puede enviar avisos al equipo. */
    public static function noEsSupervisor(int $usuarioId): self
    {
        return new self("El usuario #{$usuarioId} no tiene permiso para enviar avisos al equipo.");
    }

    /** Construye la excepción cuando la UO del aviso está fuera del ámbito del supervisor. */
    public static function uoAjena(int $usuarioId, int $uoId): self
    {
        return new self("El usuario #{$usuarioId} no puede enviar avisos a la UO #{$uoId}: está fuera de su ámbito.");
    }
}
