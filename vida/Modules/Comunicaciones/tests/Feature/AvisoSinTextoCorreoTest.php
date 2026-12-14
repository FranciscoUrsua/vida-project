<?php

namespace Modules\Comunicaciones\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Modules\Comunicaciones\Avisos\Aviso;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;
use Modules\Comunicaciones\Notifications\AvisoNotification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Throwable;

/**
 * TF-CIE-43 — Un aviso sin texto de correo que llega al transporte del correo falla con un error de
 * programación, no con uno HTTP, y lo deja en `envios_aviso.error` (calidad del 9 y 10 dic, tarea 5b).
 */
class AvisoSinTextoCorreoTest extends TestCase
{
    use RefreshDatabase;

    /** TF-CIE-43 — Falla con `LogicException` y el envío queda fallido con ese motivo. [negativo] */
    #[Test]
    public function tf_cie_43_aviso_sin_texto_de_correo(): void
    {
        config(['comunicaciones.intentos_correo' => 1]);
        $envio = EnvioAviso::create(['tipo' => 'solo_sms', 'canal' => CanalAviso::Correo, 'estado' => EstadoEnvio::Encolado]);

        $error = null;
        try {
            Notification::route('mail', 'ana@vida.local')
                ->notify(new AvisoNotification(new Aviso('solo_sms', sms: 'Solo por SMS'), CanalAviso::Correo, $envio->id));
        } catch (Throwable $e) {
            $error = $e;
        }

        $this->assertInstanceOf(LogicException::class, $error);
        $envio->refresh();
        $this->assertSame(EstadoEnvio::Fallido, $envio->estado);
        $this->assertSame('LogicException: El aviso «solo_sms» no tiene texto de correo.', $envio->error);
    }
}
