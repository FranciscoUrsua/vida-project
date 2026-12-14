<?php

namespace Tests\Feature\Demo;

use App\Models\User;
use Database\Seeders\CargosSeeder;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoWorldBuilder;
use Database\Seeders\Demo\DemoWorldLoader;
use Database\Seeders\Municipios\Madrid\CatalogoTiposCentroSeeder;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\TiposRelacionProfesionalSeeder;
use Database\Seeders\UnidadOrganizativaRaizSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Modules\Prestaciones\Database\Seeders\CatalogosSistemaSeeder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-22 — Ningún mundo trae contraseña ni hay una por defecto en el código: los usuarios que
 * crea un mundo de reset (`DemoWorldBuilder`) reciben la del fichero local de credenciales o una
 * aleatoria, y el que ya existe conserva la suya. El repositorio es público. La carga completa,
 * con la salida, está en `DemoAditivoTest` (TF-AUT-21).
 */
class ContrasenasMundosDemoTest extends TestCase
{
    use RefreshDatabase;

    private const MUNDO = 'ci_minimo';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PermisosSeeder::class, RolesSeeder::class, CargosSeeder::class, TiposRelacionProfesionalSeeder::class, UnidadOrganizativaRaizSeeder::class, CatalogosSistemaSeeder::class, CatalogoTiposCentroSeeder::class]);
    }

    /**
     * Dado un usuario del mundo que ya existe y un fichero local con otra contraseña para él;
     * cuando se construye el mundo; entonces ninguna cuenta entra con la contraseña por defecto
     * de antes [negativo: con el código anterior falla], la que ya existía se conserva y las
     * demás entran con la del fichero.
     */
    #[Test]
    public function tf_aut_22_sin_contrasena_por_defecto_y_la_existente_se_conserva(): void
    {
        $logins = $this->loginsDelMundo();
        $existente = User::factory()->create(['email' => $logins[0], 'password' => 'conservada-por-el-test']);
        $fichero = app(CredencialesDemo::class)->ruta();
        File::ensureDirectoryExists(dirname($fichero));
        file_put_contents($fichero, json_encode([$logins[0] => 'otra-del-fichero']));

        $credenciales = app(CredencialesDemo::class);
        (new DemoWorldBuilder(null, $credenciales))->build((new DemoWorldLoader)->load(self::MUNDO));
        $credenciales->guardar();

        foreach (User::whereIn('email', $logins)->get() as $usuario) {
            // La contraseña por defecto que tenían los constructores, escrita aquí sin el literal
            $this->assertFalse(Hash::check('demo'.'1234', $usuario->password), "{$usuario->email} entra con la contraseña por defecto");
        }
        $this->assertTrue(Hash::check('conservada-por-el-test', $existente->fresh()->password));
        $this->assertArrayNotHasKey($logins[0], $credenciales->nuevas());
        $guardadas = json_decode((string) file_get_contents($fichero), true);
        $this->assertSame('otra-del-fichero', $guardadas[$logins[0]], 'El fichero tampoco se pisa');
        foreach (array_slice($logins, 1) as $login) {
            $this->assertTrue(Hash::check($guardadas[$login], User::where('email', $login)->value('password')), "{$login} entra con la del fichero");
        }
    }

    /** Un mundo con `password` en un profesional no se carga. */
    #[Test]
    public function tf_aut_22_un_mundo_con_password_se_rechaza(): void
    {
        $carpeta = $this->carpetaTemporalDeTest('mundo_con_password');
        File::ensureDirectoryExists($carpeta);
        $yaml = (string) file_get_contents(database_path('seeders/worlds/'.self::MUNDO.'.yaml'));
        $login = $this->loginsDelMundo()[0];
        file_put_contents($carpeta.'/con_password.yaml', str_replace("login: {$login}", "login: {$login}\n    password: cualquiera", $yaml));

        try {
            (new DemoWorldLoader($carpeta))->load('con_password');
            $this->fail('Ha cargado un mundo con password');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString("'password' no se admite", $e->getMessage());
            $this->assertStringContainsString(CredencialesDemo::FICHERO, $e->getMessage());
        } finally {
            File::deleteDirectory($carpeta);
        }
    }

    /** @return list<string> */
    private function loginsDelMundo(): array
    {
        return array_column((new DemoWorldLoader)->load(self::MUNDO)['profesionales'], 'login');
    }
}
