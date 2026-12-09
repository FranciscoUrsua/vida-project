<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Comunicaciones\Models\EnvioAviso;
use Modules\Comunicaciones\Notifications\AvisoNotification;
use Modules\Mensajes\Models\Alerta;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P9d: recuperación de contraseña. Con el correo activo, el enlace estándar de
 * Laravel por el módulo Comunicaciones; sin canal, `AvisoContrasenaOlvidada`. La pantalla dice lo
 * mismo en los dos casos y si la cuenta no existe (TF-CIE-35 a 37).
 */
class RecuperacionContrasenaTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private const MENSAJE = 'Si el correo corresponde a una cuenta de VIDA, te hemos enviado un enlace para restablecer la contraseña o hemos avisado a la supervisión de tu centro.';

    private User $tsNorte;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
        RateLimiter::clear('contrasena-olvidada:127.0.0.1');
        config(['comunicaciones.canales' => ['correo' => false, 'sms' => false, 'whatsapp' => false]]);

        $this->tsNorte = $this->usuario('ts.olvido', 'intervencion', $this->uoCssNorte);
        $this->usuario('adm.norte', 'adm_usuarios', $this->uoJuntaNorte);
    }

    /** TF-CIE-35 — Con el correo activo, el usuario recibe el enlace estándar; no se avisa a la supervisión. El enlace cambia la contraseña. */
    #[Test]
    public function tf_cie_35_recuperacion_con_correo(): void
    {
        config(['comunicaciones.canales.correo' => true]);
        Notification::fake();

        $this->pedir('TS.Olvido@vida360.test')->assertSee(self::MENSAJE);

        $this->assertSame(0, Alerta::count(), 'AvisoContrasenaOlvidada no se dispara.');
        $this->assertSame(1, DB::table('password_reset_tokens')->where('email', $this->tsNorte->email)->count());
        $envio = EnvioAviso::sole();
        $this->assertSame(['recuperacion_contrasena', $this->tsNorte->id, null], [$envio->tipo, $envio->user_id, $envio->texto]);

        $enlace = null;
        Notification::assertSentOnDemand(AvisoNotification::class, function (AvisoNotification $aviso) use (&$enlace): bool {
            $enlace = $aviso->aviso->correo?->accionUrl;

            return $enlace !== null && str_contains($enlace, '/restablecer-contrasena/');
        });

        $this->get((string) $enlace)->assertOk()->assertSee('Restablecer la contraseña');
        preg_match('~/restablecer-contrasena/([^?]+)~', (string) $enlace, $token);
        $this->post(route('password.update'), [
            'token' => $token[1], 'email' => $this->tsNorte->email, 'password' => 'NuevaClave2026x', 'password_confirmation' => 'NuevaClave2026x',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NuevaClave2026x', (string) $this->tsNorte->fresh()?->password));
        $this->assertSame(0, DB::table('password_reset_tokens')->count(), 'El enlace solo sirve una vez.');
        $this->assertSame(1, EnvioAviso::where('tipo', 'contrasena_cambiada')->where('user_id', $this->tsNorte->id)->count(), 'Aviso de contraseña cambiada (TF-CIE-38).');
    }

    /** TF-CIE-36 — Sin el correo activo, `AvisoContrasenaOlvidada` avisa a la supervisión y la pantalla dice lo mismo. */
    #[Test]
    public function tf_cie_36_recuperacion_sin_canal(): void
    {
        Notification::fake();

        $this->pedir('ts.olvido@vida360.test')->assertSee(self::MENSAJE);

        $this->assertGreaterThan(0, Alerta::where('origen_id', $this->tsNorte->id)->count());
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
        $this->assertSame(0, EnvioAviso::count());
        Notification::assertNothingSent();
    }

    /** TF-CIE-37 — Un usuario inexistente recibe la misma respuesta y no se envía nada. [negativo] */
    #[Test]
    public function tf_cie_37_usuario_inexistente(): void
    {
        config(['comunicaciones.canales.correo' => true]);
        Notification::fake();

        $this->pedir('nadie@vida360.test')->assertSee(self::MENSAJE);

        $this->assertSame(0, EnvioAviso::count());
        $this->assertSame(0, Alerta::count());
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
        Notification::assertNothingSent();
    }

    /** Un enlace inventado no cambia la contraseña. [negativo] */
    #[Test]
    public function un_token_falso_no_restablece(): void
    {
        $this->post(route('password.update'), [
            'token' => 'inventado', 'email' => $this->tsNorte->email, 'password' => 'NuevaClave2026x', 'password_confirmation' => 'NuevaClave2026x',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('secreto', (string) $this->tsNorte->fresh()?->password));
    }

    /**
     * @return TestResponse<Response>
     */
    private function pedir(string $email): TestResponse
    {
        return $this->followingRedirects()->post(route('contrasena.olvidada.enviar'), ['email' => $email])->assertOk();
    }
}
