<?php

namespace Modules\Comunicaciones\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Modules\Comunicaciones\Avisos\Aviso;
use Modules\Comunicaciones\Avisos\Destinatario;
use Modules\Comunicaciones\Avisos\PlantillaWhatsapp;
use Modules\Comunicaciones\Avisos\TextoCorreo;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;
use Modules\Comunicaciones\Notifications\AvisoNotification;
use Modules\Comunicaciones\Services\Comunicaciones;
use Modules\Comunicaciones\Services\PurgaSimulados;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P9a a P9c: un único punto de entrada, correo real en cola, SMS y WhatsApp
 * simulados, texto por canal y elección del canal (TF-CIE-27 a 32 y 34).
 */
class AvisosTest extends TestCase
{
    use RefreshDatabase;

    private const ENLACE = 'https://vida.test/restablecer-contrasena/0123456789abcdef0123456789abcdef?email=ana%40vida.local';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'comunicaciones.canales' => ['correo' => false, 'sms' => false, 'whatsapp' => false],
            'comunicaciones.orden' => ['correo', 'sms', 'whatsapp'],
        ]);
    }

    /** TF-CIE-27 — Con todos los canales desactivados, el aviso vuelve «sin canal» y no se encola nada. */
    #[Test]
    public function tf_cie_27_canales_inactivos(): void
    {
        Queue::fake();

        $resultado = $this->comunicaciones()->avisar($this->destinatario(), $this->aviso());

        $this->assertTrue($resultado->sinCanal());
        $this->assertNull($resultado->canal);
        $this->assertSame(EstadoEnvio::SinCanal, $resultado->envio->fresh()?->estado);
        Queue::assertNothingPushed();
    }

    /** TF-CIE-28 — Con el correo activo, se encola y queda «encolado», sin cuerpo ni token en el registro. [negativo] */
    #[Test]
    public function tf_cie_28_correo_activo(): void
    {
        config(['comunicaciones.canales.correo' => true]);
        Queue::fake();

        $resultado = $this->comunicaciones()->avisar($this->destinatario(), $this->aviso());

        $this->assertSame(CanalAviso::Correo, $resultado->canal);
        $this->assertSame(EstadoEnvio::Encolado, $resultado->estado);
        Queue::assertPushed(fn (SendQueuedNotifications $job) => $job->notification instanceof AvisoNotification);

        $fila = EnvioAviso::sole();
        $this->assertNull($fila->texto);
        $this->assertStringNotContainsString('0123456789abcdef', (string) json_encode($fila->getAttributes()));
    }

    /** TF-CIE-28 bis — Al salir de la cola, el correo se entrega por el sistema de correo de Laravel y queda «enviado». */
    #[Test]
    public function tf_cie_28_bis_correo_enviado(): void
    {
        config(['comunicaciones.canales.correo' => true]);
        Mail::fake();

        $resultado = $this->comunicaciones()->avisar($this->destinatario(), $this->aviso());

        $this->assertSame(EstadoEnvio::Enviado, $resultado->estado);
        $this->assertNotNull($resultado->envio->enviado_en);
    }

    /** TF-CIE-29 — Con el SMS activo, el aviso queda «simulado» con su texto y no sale nada al exterior. */
    #[Test]
    public function tf_cie_29_sms_simulado(): void
    {
        config(['comunicaciones.canales.sms' => true]);
        Mail::fake();

        $resultado = $this->comunicaciones()->avisar($this->destinatario(), $this->aviso());

        $this->assertSame(CanalAviso::Sms, $resultado->canal);
        $this->assertSame(EstadoEnvio::Simulado, $resultado->estado);
        $this->assertSame('VIDA: tu contraseña se ha cambiado.', $resultado->envio->texto);
        Mail::assertNothingOutgoing();
    }

    /** TF-CIE-30 — Un SMS de más de 160 caracteres se rechaza al construir el aviso. [negativo] */
    #[Test]
    public function tf_cie_30_sms_largo(): void
    {
        new Aviso('prueba', sms: str_repeat('a', 160));

        $this->expectException(InvalidArgumentException::class);
        new Aviso('prueba', sms: str_repeat('a', 161));
    }

    /** TF-CIE-31 — Con correo y SMS activos y el SMS preferido, se usa el SMS. */
    #[Test]
    public function tf_cie_31_canal_preferido(): void
    {
        config(['comunicaciones.canales.correo' => true, 'comunicaciones.canales.sms' => true]);

        $this->assertSame(CanalAviso::Correo, $this->comunicaciones()->canalPara($this->destinatario(), $this->aviso()));
        $this->assertSame(CanalAviso::Sms, $this->comunicaciones()->canalPara($this->destinatario(CanalAviso::Sms), $this->aviso()));
    }

    /** TF-CIE-32 — Con el preferido inactivo, sin datos del destinatario o sin texto para él, se usa el siguiente del orden. */
    #[Test]
    public function tf_cie_32_siguiente_canal(): void
    {
        config(['comunicaciones.canales.correo' => true, 'comunicaciones.canales.whatsapp' => true]);

        // SMS preferido pero inactivo: el primero del orden
        $this->assertSame(CanalAviso::Correo, $this->comunicaciones()->canalPara($this->destinatario(CanalAviso::Sms), $this->aviso()));

        // Correo preferido pero el destinatario no tiene correo: el siguiente activo con datos
        $sinCorreo = new Destinatario(userId: null, telefono: '600000000', preferido: CanalAviso::Correo);
        $this->assertSame(CanalAviso::Whatsapp, $this->comunicaciones()->canalPara($sinCorreo, $this->aviso()));

        // El aviso no tiene texto de correo
        $soloSms = new Aviso('prueba', sms: 'VIDA: prueba.', whatsapp: new PlantillaWhatsapp('vida_prueba'));
        $this->assertSame(CanalAviso::Whatsapp, $this->comunicaciones()->canalPara($this->destinatario(), $soloSms));
    }

    /** TF-CIE-34 — La purga borra los simulados de más de 30 días y deja los recientes y los demás estados. */
    #[Test]
    public function tf_cie_34_purga_de_simulados(): void
    {
        $antiguo = EnvioAviso::create(['tipo' => 'prueba', 'canal' => CanalAviso::Sms, 'estado' => EstadoEnvio::Simulado, 'texto' => 'viejo']);
        $antiguo->forceFill(['created_at' => now()->subDays(31)])->save();
        $reciente = EnvioAviso::create(['tipo' => 'prueba', 'canal' => CanalAviso::Sms, 'estado' => EstadoEnvio::Simulado, 'texto' => 'nuevo']);
        $reciente->forceFill(['created_at' => now()->subDays(29)])->save();
        $correoAntiguo = EnvioAviso::create(['tipo' => 'prueba', 'canal' => CanalAviso::Correo, 'estado' => EstadoEnvio::Enviado]);
        $correoAntiguo->forceFill(['created_at' => now()->subDays(60)])->save();

        $this->assertSame(1, app(PurgaSimulados::class)->purgar());
        $this->assertEqualsCanonicalizing([$reciente->id, $correoAntiguo->id], EnvioAviso::pluck('id')->all());
        $this->artisan('comunicaciones:purgar-simulados')->assertSuccessful();
    }

    /** El comando de prueba sale solo por el canal indicado. */
    #[Test]
    public function comando_de_prueba(): void
    {
        $this->artisan('comunicaciones:probar', ['canal' => 'sms', 'destino' => '600000000'])->assertFailed();

        config(['comunicaciones.canales.sms' => true]);
        $this->artisan('comunicaciones:probar', ['canal' => 'sms', 'destino' => '600000000'])
            ->expectsOutputToContain('SMS: Simulado')
            ->assertSuccessful();
    }

    private function comunicaciones(): Comunicaciones
    {
        return app(Comunicaciones::class);
    }

    private function destinatario(?CanalAviso $preferido = null): Destinatario
    {
        return new Destinatario(userId: null, referencia: 'ana', correo: 'ana@vida.local', telefono: '600000000', preferido: $preferido);
    }

    private function aviso(): Aviso
    {
        return new Aviso(
            tipo: 'contrasena_cambiada',
            correo: new TextoCorreo('VIDA: contraseña cambiada', ['Tu contraseña se ha cambiado.'], 'Entrar', self::ENLACE),
            sms: 'VIDA: tu contraseña se ha cambiado.',
            whatsapp: new PlantillaWhatsapp('vida_contrasena_cambiada'),
        );
    }
}
