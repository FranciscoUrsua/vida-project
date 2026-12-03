<?php

namespace Tests\Feature\Auth;

use App\Enums\AccionAuditEnum;
use App\Filament\Pages\Auth\Login as LoginBackoffice;
use App\Filament\Resources\UsuarioResource\Pages\CreateUsuario;
use App\Filament\Resources\UsuarioResource\Pages\EditUsuario;
use App\Livewire\CambiarContrasena;
use App\Models\Audit;
use App\Models\User;
use App\Services\Auth\LimiteIntentosAcceso;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * B2 de los bloqueantes de la 1.0: cambio obligatorio de la contraseña asignada por otro
 * (TF-BLQ-09) y bloqueo temporal por intentos fallidos (TF-BLQ-10).
 */
class PoliticaAccesoTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private const CONTRASENA = 'ClaveDePrueba2026';

    private User $ts;

    private User $admUsuarios;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
        $this->ts = $this->usuario('ts.acceso', 'intervencion', $this->uoArea);
        $this->ts->forceFill(['password' => self::CONTRASENA])->save();
        $this->admUsuarios = $this->usuario('adm.acceso', 'adm_usuarios', $this->uoArea);
    }

    private function asignarContrasenaDesdeBackoffice(User $usuario, string $contrasena): void
    {
        Livewire::actingAs($this->admUsuarios)->test(EditUsuario::class, ['record' => $usuario->getKey()])
            ->fillForm(['password' => $contrasena])
            ->call('save')
            ->assertHasNoFormErrors();
        auth()->logout();
    }

    /**
     * @param array<string, string> $servidor
     *
     * @return TestResponse<Response>
     */
    private function intentarLogin(string $email, string $contrasena, array $servidor = []): TestResponse
    {
        return $this->withServerVariables($servidor + ['REMOTE_ADDR' => '10.0.0.1'])
            ->post(route('login.post'), ['email' => $email, 'password' => $contrasena]);
    }

    /**
     * TF-BLQ-09 — Tras una contraseña asignada por adm_usuarios, el usuario solo puede abrir
     * «Cambiar contraseña»; tras cambiarla, navega con normalidad.
     */
    #[Test]
    public function tf_blq_09_cambio_obligatorio_tras_contrasena_asignada(): void
    {
        $this->asignarContrasenaDesdeBackoffice($this->ts, 'AsignadaPorAdmin2026');
        $this->assertTrue($this->ts->fresh()->debe_cambiar_contrasena);

        $this->intentarLogin($this->ts->email, 'AsignadaPorAdmin2026')->assertRedirect(route('cuenta.contrasena'));

        // Cualquier otra ruta, también la raíz y el backoffice, lleva a cambiarla
        $this->get(route('inicio'))->assertRedirect(route('cuenta.contrasena'));
        $this->get(route('sin-rol'))->assertRedirect(route('cuenta.contrasena'));
        $this->get(route('cuenta.contrasena'))->assertOk()->assertSee('Tu contraseña la ha asignado otra persona');

        Livewire::actingAs($this->ts->fresh())->test(CambiarContrasena::class)
            ->set('actual', 'AsignadaPorAdmin2026')
            ->set('nueva', 'MiClavePropia2027')
            ->set('nuevaConfirmacion', 'MiClavePropia2027')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertFalse($this->ts->fresh()->debe_cambiar_contrasena);
        $destino = $this->get(route('inicio'));
        $destino->assertRedirect();
        $this->assertNotSame(route('cuenta.contrasena'), $destino->headers->get('Location'));
    }

    /** TF-BLQ-09 quater — El backoffice también lleva a cambiarla, a quien puede entrar en él. */
    #[Test]
    public function tf_blq_09_quater_backoffice(): void
    {
        $this->actingAs($this->admUsuarios)->get('/admin')->assertOk();

        $this->admUsuarios->forceFill(['debe_cambiar_contrasena' => true])->save();
        $this->actingAs($this->admUsuarios->fresh())->get('/admin')->assertRedirect(route('cuenta.contrasena'));
    }

    /** TF-BLQ-09 bis — Un usuario dado de alta en el backoffice también cambia la contraseña al entrar. */
    #[Test]
    public function tf_blq_09_bis_alta_en_backoffice(): void
    {
        Livewire::actingAs($this->admUsuarios)->test(CreateUsuario::class)
            ->fillForm([
                'email' => 'nuevo.acceso@vida360.test',
                'password' => 'AltaPorAdmin2026',
                'roles' => [Role::findByName('consulta_basica')->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(User::where('email', 'nuevo.acceso@vida360.test')->sole()->debe_cambiar_contrasena);
    }

    /**
     * TF-BLQ-09 ter — El cambio propio no obliga [negativo]: desde «Cambiar contraseña» no marca el
     * cambio obligatorio ni redirige. (En el backoffice nadie edita su propio usuario: canEdit.)
     */
    #[Test]
    public function tf_blq_09_ter_la_contrasena_propia_no_obliga(): void
    {
        Livewire::actingAs($this->ts)->test(CambiarContrasena::class)
            ->set('actual', self::CONTRASENA)
            ->set('nueva', 'OtraClaveNueva2027')
            ->set('nuevaConfirmacion', 'OtraClaveNueva2027')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertNoRedirect();
        $this->assertFalse($this->ts->fresh()->debe_cambiar_contrasena);
    }

    /**
     * TF-BLQ-10 — El sexto intento tras 5 fallos en 15 minutos se rechaza aunque la contraseña sea
     * correcta; a los 15 minutos vuelve a entrar. El mensaje es el mismo exista o no el usuario.
     */
    #[Test]
    public function tf_blq_10_bloqueo_por_intentos(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intentarLogin($this->ts->email, 'Equivocada-'.$i)->assertSessionHasErrors('email');
        }

        $this->intentarLogin($this->ts->email, self::CONTRASENA)
            ->assertSessionHasErrors(['email' => LimiteIntentosAcceso::MENSAJE]);
        $this->assertGuest();

        // El bloqueo deja una sola entrada, sin la contraseña
        $bloqueo = Audit::where('accion', AccionAuditEnum::AccesoBloqueado->value)->sole();
        $this->assertSame($this->ts->id, $bloqueo->auditable_id);
        $this->assertSame($this->ts->email, $bloqueo->contexto['identificador']);

        // Usuario inexistente: el mismo mensaje
        for ($i = 0; $i < 6; $i++) {
            $respuesta = $this->intentarLogin('nadie@vida360.test', 'Equivocada-'.$i);
        }
        $respuesta->assertSessionHasErrors(['email' => LimiteIntentosAcceso::MENSAJE]);

        // Por identificador e IP: desde otra IP no está bloqueado
        $this->intentarLogin($this->ts->email, self::CONTRASENA, ['REMOTE_ADDR' => '10.0.0.2'])->assertRedirect();
        $this->assertAuthenticatedAs($this->ts);
        auth()->logout();

        $this->travel(15)->minutes();
        $this->intentarLogin($this->ts->email, self::CONTRASENA)->assertRedirect();
        $this->assertAuthenticatedAs($this->ts);
    }

    /** TF-BLQ-10 bis — Cuatro fallos y un acceso correcto ponen la cuenta a cero [negativo del bloqueo]. */
    #[Test]
    public function tf_blq_10_bis_un_acceso_correcto_reinicia_la_cuenta(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->intentarLogin($this->ts->email, 'Equivocada-'.$i);
        }
        $this->intentarLogin($this->ts->email, self::CONTRASENA)->assertRedirect();
        auth()->logout();

        for ($i = 0; $i < 4; $i++) {
            $this->intentarLogin($this->ts->email, 'Equivocada-'.$i);
        }
        $this->intentarLogin($this->ts->email, self::CONTRASENA)->assertSessionHasNoErrors();
        $this->assertSame(0, Audit::where('accion', AccionAuditEnum::AccesoBloqueado->value)->count());
    }

    /** TF-BLQ-10 ter — El backoffice comparte el bloqueo: no sirve para seguir probando contraseñas. */
    #[Test]
    public function tf_blq_10_ter_el_backoffice_respeta_el_bloqueo(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intentarLogin($this->admUsuarios->email, 'Equivocada-'.$i, ['REMOTE_ADDR' => '127.0.0.1']);
        }

        $this->admUsuarios->forceFill(['password' => self::CONTRASENA])->save();
        Filament::setCurrentPanel('admin');

        Livewire::test(LoginBackoffice::class)
            ->set('data.email', $this->admUsuarios->email)
            ->set('data.password', self::CONTRASENA)
            ->call('authenticate')
            ->assertHasErrors(['data.email']);
        $this->assertGuest();
    }
}
