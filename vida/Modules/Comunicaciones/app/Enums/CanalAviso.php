<?php

namespace Modules\Comunicaciones\Enums;

use Modules\Comunicaciones\Channels\SmsSimuladoChannel;
use Modules\Comunicaciones\Channels\WhatsappSimuladoChannel;

enum CanalAviso: string
{
    case Correo = 'correo';
    case Sms = 'sms';
    case Whatsapp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Correo => 'Correo',
            self::Sms => 'SMS',
            self::Whatsapp => 'WhatsApp',
        };
    }

    public function activo(): bool
    {
        return (bool) config("comunicaciones.canales.{$this->value}", false);
    }

    /** SMS y WhatsApp no envían nada en la 1.0 (P9b): guardan el texto para la bandeja de pruebas. */
    public function simulado(): bool
    {
        return $this !== self::Correo;
    }

    /** Canal de Laravel por el que sale (el nombre de la ruta de la notificación). */
    public function canalLaravel(): string
    {
        return match ($this) {
            self::Correo => 'mail',
            self::Sms => SmsSimuladoChannel::class,
            self::Whatsapp => WhatsappSimuladoChannel::class,
        };
    }
}
