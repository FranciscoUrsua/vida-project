<?php

namespace Modules\Comunicaciones\Channels;

use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;
use Modules\Comunicaciones\Notifications\AvisoNotification;

/** SMS y WhatsApp de la 1.0 (P9b): no sale nada; el registro ya tiene el texto y queda como simulado. */
abstract class CanalSimulado
{
    public function send(object $notifiable, AvisoNotification $notificacion): void
    {
        EnvioAviso::whereKey($notificacion->envioId)->update([
            'estado' => EstadoEnvio::Simulado->value,
            'enviado_en' => now(),
        ]);
    }
}
