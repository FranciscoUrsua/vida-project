<?php

namespace Tests\Feature\Cierre;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\UsuariosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Cierre de la 1.0, fase 3: los seeders de desarrollo se niegan en producción sin crear nada;
 * `DatosInicialesSeeder` sí corre (TF-CIE-22 y 23).
 */
class SeedersProduccionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->detectEnvironment(fn () => 'production');
    }

    /** TF-CIE-22 — Con `APP_ENV=production`, `DatabaseSeeder` y `UsuariosSeeder` se niegan y no crean nada. [negativo] */
    #[Test]
    public function tf_cie_22_seeders_de_desarrollo_en_produccion(): void
    {
        $antes = $this->conteos();

        foreach ([DatabaseSeeder::class, UsuariosSeeder::class] as $seeder) {
            try {
                $this->artisan('db:seed', ['--class' => $seeder, '--force' => true])->run();
                $this->fail("{$seeder} se ha ejecutado en producción");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('DatosInicialesSeeder', $e->getMessage());
            }
        }

        $this->assertSame($antes, $this->conteos());
    }

    /** TF-CIE-23 — `DatosInicialesSeeder` sí corre en producción. */
    #[Test]
    public function tf_cie_23_datos_iniciales_en_produccion(): void
    {
        $this->artisan('db:seed', ['--class' => DatosInicialesSeeder::class, '--force' => true])->assertSuccessful();

        $this->assertTrue(Role::where('name', 'adm_sistema')->exists());
        $this->assertSame(0, User::count());
    }

    /**
     * @return array<string, int>
     */
    private function conteos(): array
    {
        return [
            'permisos' => DB::table('permissions')->count(),
            'roles' => Role::count(),
            'usuarios' => User::count(),
            'uo' => DB::table('unidades_organizativas')->count(),
            'centros' => DB::table('centros')->count(),
        ];
    }
}
