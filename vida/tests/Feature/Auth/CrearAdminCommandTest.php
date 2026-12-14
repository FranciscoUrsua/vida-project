<?php

namespace Tests\Feature\Auth;

use App\Console\Commands\CrearAdminCommand;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

/**
 * TF-AUT-25 — `vida:crear-admin` crea el `adm_sistema` inicial con la contraseña pedida o con
 * una generada que se muestra una vez; no pisa a un usuario que ya existe; funciona en
 * producción. Sustituye a los usuarios con contraseña escrita de los seeders.
 */
class CrearAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    private const CONTRASENA = 'Administracion2026';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PermisosSeeder::class, RolesSeeder::class]);
    }

    #[Test]
    public function tf_aut_25_crea_el_administrador_con_la_contrasena_pedida(): void
    {
        $this->artisan('vida:crear-admin')
            ->expectsQuestion('Correo del administrador', 'admin.inicial@ayto.test')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, con letras y números)', self::CONTRASENA)
            ->expectsQuestion('Repite la contraseña', self::CONTRASENA)
            ->assertSuccessful();

        $admin = User::where('email', 'admin.inicial@ayto.test')->firstOrFail();
        $this->assertTrue(Hash::check(self::CONTRASENA, $admin->password));
        $this->assertTrue($admin->hasRole(CrearAdminCommand::ROL));
        $this->assertSame([CrearAdminCommand::ROL], $admin->getRoleNames()->all());
        $this->assertTrue($admin->debe_cambiar_contrasena);
    }

    #[Test]
    public function tf_aut_25_genera_la_contrasena_y_la_muestra_una_vez(): void
    {
        $salida = new BufferedOutput;
        $codigo = Artisan::call('vida:crear-admin', ['--email' => 'admin.generado@ayto.test', '--generar' => true, '--no-interaction' => true], $salida);
        $texto = $salida->fetch();

        $this->assertSame(0, $codigo, $texto);
        $this->assertSame(1, preg_match('/Contraseña \(solo se muestra ahora\): (\S+)/', $texto, $m));
        $this->assertSame(1, substr_count($texto, $m[1]));
        $this->assertTrue(Hash::check($m[1], User::where('email', 'admin.generado@ayto.test')->value('password')));
    }

    /** [negativo] Con un correo que ya existe, también desactivado (RN-20), se niega y no toca su contraseña. */
    #[Test]
    public function tf_aut_25_no_pisa_a_un_usuario_que_ya_existe(): void
    {
        $existente = User::factory()->create(['email' => 'ya.existe@ayto.test', 'password' => 'la-de-siempre-2026']);
        User::factory()->create(['email' => 'de.baja@ayto.test', 'password' => 'la-de-siempre-2026'])
            ->forceFill(['desactivado_en' => now()])->save();

        foreach (['ya.existe@ayto.test', 'de.baja@ayto.test'] as $email) {
            $codigo = Artisan::call('vida:crear-admin', ['--email' => $email, '--generar' => true, '--no-interaction' => true]);
            $salida = Artisan::output();
            $this->assertSame(1, $codigo, $salida);
            $this->assertStringContainsString('Ya existe un usuario', $salida);
        }

        $this->assertTrue(Hash::check('la-de-siempre-2026', $existente->fresh()->password));
        $this->assertFalse($existente->fresh()->hasRole(CrearAdminCommand::ROL));
        $this->assertSame(2, User::withTrashed()->count());
    }

    #[Test]
    public function tf_aut_25_una_contrasena_debil_o_distinta_no_crea_nada(): void
    {
        $this->artisan('vida:crear-admin', ['--email' => 'admin.debil@ayto.test'])
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, con letras y números)', 'corta')
            ->expectsQuestion('Repite la contraseña', 'corta')
            ->assertFailed();

        $this->artisan('vida:crear-admin', ['--email' => 'admin.debil@ayto.test'])
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, con letras y números)', self::CONTRASENA)
            ->expectsQuestion('Repite la contraseña', self::CONTRASENA.'x')
            ->assertFailed();

        $this->assertSame(1, Artisan::call('vida:crear-admin', ['--email' => 'admin.debil@ayto.test', '--no-interaction' => true]));
        $this->assertSame(0, User::count());
    }

    #[Test]
    public function tf_aut_25_funciona_en_produccion(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $codigo = Artisan::call('vida:crear-admin', ['--email' => 'admin.produccion@ayto.test', '--generar' => true, '--no-interaction' => true]);

        $this->assertSame(0, $codigo, Artisan::output());
        $this->assertTrue(User::where('email', 'admin.produccion@ayto.test')->firstOrFail()->hasRole(CrearAdminCommand::ROL));
    }
}
