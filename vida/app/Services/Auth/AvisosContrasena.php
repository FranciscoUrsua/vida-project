<?php

namespace App\Services\Auth;

use Modules\Comunicaciones\Avisos\Aviso;
use Modules\Comunicaciones\Avisos\PlantillaWhatsapp;
use Modules\Comunicaciones\Avisos\TextoCorreo;

/** Textos de los avisos de la cuenta a profesionales (P9d del cierre de la 1.0). */
final class AvisosContrasena
{
    /**
     * Solo por correo: el enlace no puede ir por un canal simulado, que no llega a nadie. Sin
     * correo, `AvisoContrasenaOlvidada`.
     */
    public static function recuperacion(string $enlace): Aviso
    {
        $minutos = (int) config('auth.passwords.users.expire', 60);

        return new Aviso(
            tipo: 'recuperacion_contrasena',
            correo: new TextoCorreo(
                'VIDA: restablecer tu contraseña',
                [
                    'Has pedido restablecer tu contraseña de VIDA.',
                    "El enlace caduca en {$minutos} minutos y solo sirve una vez.",
                    'Si no lo has pedido tú, no hagas nada: tu contraseña no cambia.',
                ],
                'Restablecer la contraseña',
                $enlace,
            ),
        );
    }

    public static function cambiada(): Aviso
    {
        return new Aviso(
            tipo: 'contrasena_cambiada',
            correo: new TextoCorreo(
                'VIDA: tu contraseña se ha cambiado',
                [
                    'La contraseña de tu cuenta de VIDA se acaba de cambiar.',
                    'Si no has sido tú ni la has pedido, avisa cuanto antes a tu supervisor/a o a la administración de usuarios.',
                ],
            ),
            sms: 'VIDA: tu contraseña se ha cambiado. Si no has sido tú, avisa a tu supervisor/a.',
            whatsapp: new PlantillaWhatsapp('vida_contrasena_cambiada'),
        );
    }
}
