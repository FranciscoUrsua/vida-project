<?php

namespace Tests\Feature\Demo;

use App\Models\User;
use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoWorldLoader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

class ContrasenasMundosDemoTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    private const MUNDO = 'prueba_atencion';

    #[Test]
    public function tf_aut_22_colision_de_usuario_no_adopta_la_cuenta(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarMunicipioMadrid();
        $usuario = User::factory()->create(['email' => $this->login(), 'password' => 'conservada-por-el-test']);
        $this->artisan('demo:load', ['--world' => self::MUNDO])->expectsOutputToContain('no pertenece')->assertExitCode(1);
        $this->assertTrue(Hash::check('conservada-por-el-test', $usuario->fresh()->password));
        $this->assertFileDoesNotExist(app(CredencialesDemo::class)->ruta());
    }

    #[Test]
    public function tf_aut_22_un_mundo_con_password_se_rechaza(): void
    {
        $carpeta = $this->carpetaTemporalDeTest('mundo_con_password');
        File::ensureDirectoryExists($carpeta);
        $yaml = (string) file_get_contents(database_path('seeders/worlds/'.self::MUNDO.'.yaml'));
        file_put_contents($carpeta.'/con_password.yaml', str_replace('login: '.$this->login(), 'login: '.$this->login()."\n    password: cualquiera", $yaml));
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($carpeta));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("'password' no se admite");
        (new DemoWorldLoader($carpeta))->load('con_password');
    }

    private function login(): string
    {
        return (new DemoWorldLoader)->load(self::MUNDO)['profesionales'][0]['login'];
    }
}
