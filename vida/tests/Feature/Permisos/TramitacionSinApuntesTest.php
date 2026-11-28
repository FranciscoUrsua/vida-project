<?php

namespace Tests\Feature\Permisos;

use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * TF-LHF-09 — `tramitacion` sin permisos de apuntes (L2 de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md).
 */
class TramitacionSinApuntesTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const PERMISOS = ['apunte.leer', 'apunte.leer_propio', 'apunte.leer_ajeno', 'atencion.crear', 'atencion.leer_ajeno'];

    /** TF-LHF-09 — Tras la migración no tiene ninguno de los cinco; dos ejecuciones, mismo resultado. [negativo] */
    #[Test]
    public function tf_lhf_09_tramitacion_sin_apuntes(): void
    {
        // Dado: el rol como estaba en la BD compartida, con los cinco permisos de más
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        Role::findByName('tramitacion')->givePermissionTo(self::PERMISOS);
        $usuario = User::factory()->create();
        $usuario->assignRole('tramitacion');
        $this->assertTrue($usuario->fresh()->can('apunte.leer'));

        // Cuando: la migración se ejecuta dos veces
        $migracion = require database_path('migrations/2026_11_28_100002_quita_permisos_de_apuntes_a_tramitacion.php');
        $migracion->up();
        $tras1 = Role::findByName('tramitacion')->permissions()->pluck('name')->sort()->values()->all();
        $migracion->up();

        // Entonces: ninguno de los cinco, conserva el resto y la segunda no cambia nada
        $usuario = User::find($usuario->id);
        foreach (self::PERMISOS as $permiso) {
            $this->assertFalse($usuario->can($permiso), "tramitacion no debe tener {$permiso}");
        }
        $this->assertTrue($usuario->can('atencion.leer'));
        $this->assertSame($tras1, Role::findByName('tramitacion')->permissions()->pluck('name')->sort()->values()->all());

        // Y: el seeder no se los vuelve a dar
        $this->assertSame([], array_values(array_intersect(self::PERMISOS, RolesSeeder::ROLES['tramitacion'])));
    }
}
