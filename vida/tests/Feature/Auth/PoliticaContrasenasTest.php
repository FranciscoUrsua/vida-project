<?php

namespace Tests\Feature\Auth;

use App\Enums\AccionAuditEnum;
use App\Filament\Resources\ConfiguracionOrganizacionResource;
use App\Filament\Resources\ConfiguracionOrganizacionResource\Pages\CreateConfiguracion;
use App\Filament\Resources\ConfiguracionOrganizacionResource\Pages\ListConfiguracion;
use App\Filament\Resources\UsuarioResource\Pages\CreateUsuario;
use App\Filament\Resources\UsuarioResource\Pages\EditUsuario;
use App\Livewire\CambiarContrasena;
use App\Models\Audit;
use App\Models\User;
use App\Services\Auth\PoliticaContrasenas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Organizacion\Models\Configuracion;
use Modules\Organizacion\Services\ConfiguracionService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Bloque A de los bloqueantes de la 1.0: política de contraseñas única y configurable (TF-PCO-01 a 06). */
class PoliticaContrasenasTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private const EXIGENTE = ['longitud_minima' => 20, 'letras' => true, 'numeros' => true, 'mayusculas_minusculas' => true, 'simbolos' => true];

    /** Cumple la política inicial, no la exigente. */
    private const SENCILLA = 'ClaveDePrueba2026';

    private const ANTERIOR = 'la-de-siempre-2025';

    private const FUERTE = 'Clave-De-Prueba-Larga-2026';

    private User $admSistema;

    private User $admUsuarios;

    private User $ts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
        $this->admSistema = $this->usuario('adm.sistema.politica', 'adm_sistema', $this->uoArea);
        $this->admUsuarios = $this->usuario('adm.usuarios.politica', 'adm_usuarios', $this->uoArea);
        $this->ts = $this->usuario('ts.politica', 'intervencion', $this->uoArea);
        $this->ts->forceFill(['password' => self::ANTERIOR])->save();
    }

    private function politica(): PoliticaContrasenas
    {
        return app(PoliticaContrasenas::class);
    }

    private function admite(string $contrasena): bool
    {
        return Validator::make(['c' => $contrasena], ['c' => [$this->politica()->regla()]])->passes();
    }

    /** TF-PCO-01 — Sin configuración guardada rigen 12 caracteres con letras y números. */
    #[Test]
    public function tf_pco_01_politica_inicial(): void
    {
        $this->assertSame(0, Configuracion::where('clave', PoliticaContrasenas::CLAVE)->count());
        $this->assertSame('mínimo 12 caracteres, con letras y números', $this->politica()->descripcion());
        $this->assertTrue($this->admite('abcdefghij12'));
        $this->assertFalse($this->admite('abcdefghi12'));
        $this->assertFalse($this->admite('abcdefghijkl'));
        $this->assertFalse($this->admite('123456789012'));
    }

    /** TF-PCO-02 — adm_sistema la cambia desde Configuración; queda auditada y visible. */
    #[Test]
    public function tf_pco_02_adm_sistema_la_configura(): void
    {
        Livewire::actingAs($this->admSistema)->test(ListConfiguracion::class)
            ->callAction('politica_contrasenas', self::EXIGENTE)
            ->assertHasNoActionErrors();

        $this->assertSame(self::EXIGENTE, $this->politica()->parametros());
        $this->assertSame('mínimo 20 caracteres, con mayúsculas, minúsculas, números y símbolos', $this->politica()->descripcion());

        $entrada = Audit::where('accion', AccionAuditEnum::CambioPoliticaContrasenas->value)->sole();
        $this->assertSame($this->admSistema->id, $entrada->user_id);
        $this->assertEquals(PoliticaContrasenas::INICIAL, $entrada->contexto['antes']);
        $this->assertEquals(self::EXIGENTE, $entrada->contexto['despues']);

        // No obliga a nadie a cambiar la contraseña que ya tiene
        $this->assertFalse($this->ts->fresh()->debe_cambiar_contrasena);
    }

    /** TF-PCO-03 — [negativo] Nadie más la cambia, tampoco llamando al servicio. */
    #[Test]
    public function tf_pco_03_solo_adm_sistema(): void
    {
        Livewire::actingAs($this->admUsuarios)->test(ListConfiguracion::class)->assertForbidden();

        try {
            $this->politica()->guardar($this->admUsuarios, self::EXIGENTE);
            $this->fail('adm_usuarios no puede cambiar la política.');
        } catch (AuthorizationException) {
            $this->assertSame(PoliticaContrasenas::INICIAL, $this->politica()->parametros());
        }
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function politicasInvalidas(): array
    {
        return [
            'por debajo del suelo' => [['longitud_minima' => 11] + self::EXIGENTE],
            'por encima del techo' => [['longitud_minima' => 65] + self::EXIGENTE],
            'sin longitud' => [['longitud_minima' => null] + self::EXIGENTE],
            'mayúsculas sin letras' => [['letras' => false] + self::EXIGENTE],
            'requisito que no es sí o no' => [['numeros' => 'quizá'] + self::EXIGENTE],
        ];
    }

    /**
     * TF-PCO-04 — [negativo] Una política inválida no se guarda por ninguna vía: servicio, modelo
     * (paquetes, `ConfiguracionService`) ni el formulario genérico de parámetros.
     *
     * @param array<string, mixed> $parametros
     */
    #[Test]
    #[DataProvider('politicasInvalidas')]
    public function tf_pco_04_politica_invalida(array $parametros): void
    {
        foreach ([
            fn () => $this->politica()->guardar($this->admSistema, $parametros),
            fn () => app(ConfiguracionService::class)->set(PoliticaContrasenas::CLAVE, $parametros),
        ] as $via) {
            try {
                $via();
                $this->fail('Debería rechazarse.');
            } catch (ValidationException) {
                $this->assertSame(PoliticaContrasenas::INICIAL, $this->politica()->parametros());
            }
        }
    }

    /** TF-PCO-04 bis — [negativo] El formulario genérico no crea, edita ni borra la política. */
    #[Test]
    public function tf_pco_04_bis_formulario_generico(): void
    {
        Livewire::actingAs($this->admSistema)->test(ListConfiguracion::class)
            ->callAction('politica_contrasenas', ['longitud_minima' => 8] + self::EXIGENTE)
            ->assertHasActionErrors(['longitud_minima']);

        Livewire::actingAs($this->admSistema)->test(CreateConfiguracion::class)
            ->fillForm(['clave' => PoliticaContrasenas::CLAVE, 'tipo' => 'json', 'valor' => json_encode(self::EXIGENTE)])
            ->call('create')
            ->assertHasFormErrors(['clave']);

        $this->politica()->guardar($this->admSistema, self::EXIGENTE);
        $registro = Configuracion::where('clave', PoliticaContrasenas::CLAVE)->sole();
        $this->actingAs($this->admSistema)
            ->get(ConfiguracionOrganizacionResource::getUrl('edit', ['record' => $registro]))->assertForbidden();
        Livewire::actingAs($this->admSistema)->test(ListConfiguracion::class)
            ->assertTableActionHidden('edit', $registro)
            ->assertTableActionHidden('delete', $registro);
    }

    /** TF-PCO-05 — Una política más exigente rige en todos los circuitos; lo rechazado no cambia nada. */
    #[Test]
    public function tf_pco_05_rige_en_todos_los_circuitos(): void
    {
        $this->politica()->guardar($this->admSistema, self::EXIGENTE);
        $hash = $this->ts->fresh()->password;

        // Alta y asignación por adm_usuarios
        $alta = fn (string $contrasena) => Livewire::actingAs($this->admUsuarios)->test(CreateUsuario::class)
            ->fillForm(['email' => 'alta.politica@vida360.test', 'password' => $contrasena, 'roles' => [Role::findByName('consulta_basica')->id]])
            ->call('create');
        $alta(self::SENCILLA)->assertHasFormErrors(['password']);
        $this->assertSame(0, User::where('email', 'alta.politica@vida360.test')->count());
        $alta(self::FUERTE)->assertHasNoFormErrors();
        $this->assertTrue(User::where('email', 'alta.politica@vida360.test')->sole()->debe_cambiar_contrasena);

        $edicion = fn (?string $contrasena) => Livewire::actingAs($this->admUsuarios)
            ->test(EditUsuario::class, ['record' => $this->ts->getKey()])
            ->fillForm(['password' => $contrasena])->call('save');
        $edicion(self::SENCILLA)->assertHasFormErrors(['password']);
        $this->assertSame($hash, $this->ts->fresh()->password);
        $edicion(null)->assertHasNoFormErrors();
        $this->assertSame($hash, $this->ts->fresh()->password);
        $edicion(self::FUERTE)->assertHasNoFormErrors();
        $this->assertTrue($this->ts->fresh()->debe_cambiar_contrasena);

        // Cambio propio
        $cambio = fn (string $nueva) => Livewire::actingAs($this->ts->fresh())->test(CambiarContrasena::class)
            ->assertSee('mínimo 20 caracteres')
            ->set('actual', self::FUERTE)->set('nueva', $nueva)->set('nuevaConfirmacion', $nueva)
            ->call('guardar');
        $cambio(self::SENCILLA)->assertHasErrors(['nueva']);
        $this->assertTrue(Hash::check(self::FUERTE, $this->ts->fresh()->password));
        $cambio('Otra-'.self::FUERTE)->assertHasNoErrors();
        $this->assertTrue(Hash::check('Otra-'.self::FUERTE, $this->ts->fresh()->password));

        // Recuperación con enlace
        auth()->logout();
        $token = Password::broker()->createToken($this->ts->fresh());
        $recuperar = fn (string $nueva) => $this->post(route('password.update'), [
            'token' => $token, 'email' => $this->ts->email, 'password' => $nueva, 'password_confirmation' => $nueva,
        ]);
        $this->get(route('password.reset', ['token' => $token]))->assertOk()->assertSee('mínimo 20 caracteres');
        $recuperar(self::SENCILLA)->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('Otra-'.self::FUERTE, $this->ts->fresh()->password));
        $recuperar('Tercera-'.self::FUERTE)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Tercera-'.self::FUERTE, $this->ts->fresh()->password));
    }

    /** TF-PCO-06 — El administrador inicial, preguntado o generado, también la cumple. */
    #[Test]
    public function tf_pco_06_administrador_inicial(): void
    {
        $this->politica()->guardar($this->admSistema, self::EXIGENTE);

        $this->artisan('vida:crear-admin', ['--email' => 'inicial.politica@vida360.test'])
            ->expectsQuestion("Contraseña ({$this->politica()->descripcion()})", self::SENCILLA)
            ->expectsQuestion('Repite la contraseña', self::SENCILLA)
            ->assertFailed();
        $this->assertSame(0, User::where('email', 'inicial.politica@vida360.test')->count());

        $this->assertSame(0, Artisan::call('vida:crear-admin', ['--email' => 'generado.politica@vida360.test', '--generar' => true, '--no-interaction' => true]));
        $this->assertSame(1, preg_match('/Contraseña \(solo se muestra ahora\): (\S+)/', Artisan::output(), $m));
        $this->assertTrue($this->admite($m[1]));
        $this->assertTrue(User::where('email', 'generado.politica@vida360.test')->sole()->debe_cambiar_contrasena);
        $this->assertStringNotContainsString($m[1], (string) DB::table('audits')->get()->toJson());
    }
}
