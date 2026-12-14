<?php

namespace Modules\Comunicaciones\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use LogicException;
use Modules\Comunicaciones\Avisos\Aviso;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;
use Throwable;

/**
 * Transporte de un aviso por un canal de Laravel. Solo la crea `Comunicaciones::avisar()`: ninguna
 * otra parte de VIDA envía nada (P9a). El nombre `Notification` es el de Laravel; para VIDA es un aviso (P9f).
 */
class AvisoNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(
        public readonly Aviso $aviso,
        public readonly CanalAviso $canal,
        public readonly int $envioId,
    ) {
        $this->tries = $canal === CanalAviso::Correo ? max(1, (int) config('comunicaciones.intentos_correo')) : 1;
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return [$this->canal->canalLaravel()];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Fuera de una petición: un error HTTP dejaría en `envios_aviso.error` un motivo engañoso
        $correo = $this->aviso->correo ?? throw new LogicException("El aviso «{$this->aviso->tipo}» no tiene texto de correo.");

        return (new MailMessage)
            ->from((string) config('comunicaciones.remitente.direccion'), (string) config('comunicaciones.remitente.nombre'))
            ->subject($correo->asunto)
            ->markdown('comunicaciones::correo.aviso', ['correo' => $correo]);
    }

    /** Agotados los intentos: el error, sin el mensaje ni el destinatario. */
    public function failed(Throwable $error): void
    {
        EnvioAviso::whereKey($this->envioId)->update([
            'estado' => EstadoEnvio::Fallido->value,
            'error' => Str::limit(class_basename($error).': '.$error->getMessage(), 500),
        ]);
    }
}
