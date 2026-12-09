<?php

namespace App\Services\Auth;

use App\Models\User;
use Modules\Comunicaciones\Avisos\Destinatario;
use Modules\Comunicaciones\Avisos\ResultadoAviso;
use Modules\Comunicaciones\Services\Comunicaciones;

/**
 * «Tu contraseña se ha cambiado» (P9d del cierre de la 1.0): tras el cambio propio, la recuperación
 * por enlace y la asignación por la administración de usuarios. Es informativo: sin canal no hay
 * alternativa, y queda registrado como `sin_canal`.
 */
class AvisoContrasenaCambiada
{
    public function __construct(private readonly Comunicaciones $comunicaciones) {}

    public function avisar(User $usuario): ResultadoAviso
    {
        return $this->comunicaciones->avisar(Destinatario::deUsuario($usuario), AvisosContrasena::cambiada());
    }
}
