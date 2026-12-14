<?php

namespace App\Services\Auth;

use App\Models\User;
use Modules\Comunicaciones\Avisos\Destinatario;
use Modules\Comunicaciones\Avisos\ResultadoAviso;
use Modules\Comunicaciones\Services\Comunicaciones;

/**
 * El enlace de recuperación de Laravel sale por el módulo Comunicaciones, el único que envía (P9a), y
 * no por la notificación de Laravel. Así el modelo `User` no depende del módulo.
 */
class EnlaceRecuperacion
{
    public function __construct(private readonly Comunicaciones $comunicaciones) {}

    public function enviar(User $usuario, #[\SensitiveParameter] string $token): ResultadoAviso
    {
        $enlace = route('password.reset', ['token' => $token, 'email' => $usuario->email]);

        return $this->comunicaciones->avisar(Destinatario::deUsuario($usuario), AvisosContrasena::recuperacion($enlace));
    }
}
