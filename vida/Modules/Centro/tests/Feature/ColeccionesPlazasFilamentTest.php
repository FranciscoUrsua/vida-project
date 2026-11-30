<?php

namespace Modules\Centro\Tests\Feature;

use App\Filament\Resources\CentroResource\Pages\EditCentro;
use App\Filament\Resources\CentroResource\RelationManagers\ColeccionesPlazasRelationManager;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\ColeccionPlazas;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Colecciones de plazas desde la pestaña de la pantalla del centro en Filament.
 *
 * La pestaña no se pintaba hasta el 30 nov 2026 (`getRelations()`); al aparecer, el alta fallaba
 * con un error de BD porque el formulario no pedía `fecha_alta`, obligatoria en la tabla.
 */
class ColeccionesPlazasFilamentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Centro $centro;

    /**
     * Administrador del sistema y un centro.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('adm_sistema');
        $this->centro = Centro::create([
            'tipo_centro_id' => $this->tipoCentroId(),
            'nombre' => 'Centro con plazas',
            'tipo_gestion' => 'municipal_directo',
            'activo' => true,
            'fecha_alta' => '2020-01-01',
        ]);
    }

    /** TF-PLZ-F01 — El alta de una colección se guarda, con fecha de alta de hoy por defecto. */
    #[Test]
    public function el_alta_de_una_coleccion_se_guarda(): void
    {
        $this->gestor()
            ->callTableAction('create', data: [
                'nombre' => 'Albergue de invierno',
                'tipo_plaza' => 'pernocta',
                'modo_acceso' => 'prescripcion_directa',
                'capacidad' => 20,
                'activa' => true,
            ])
            ->assertHasNoTableActionErrors();

        $coleccion = ColeccionPlazas::where('centro_id', $this->centro->id)->firstOrFail();
        $this->assertSame('Albergue de invierno', $coleccion->nombre);
        $this->assertSame(today()->toDateString(), $coleccion->fecha_alta->toDateString());
    }

    /** TF-PLZ-F02 [negativo] — Sin nombre ni capacidad no se guarda. */
    #[Test]
    public function sin_datos_obligatorios_no_se_guarda(): void
    {
        $this->gestor()
            ->callTableAction('create', data: ['nombre' => '', 'capacidad' => null])
            ->assertHasTableActionErrors(['nombre' => 'required', 'capacidad' => 'required']);

        $this->assertSame(0, ColeccionPlazas::count());
    }

    /**
     * Gestor de colecciones como lo monta la pantalla de edición del centro.
     *
     * @return Testable<ColeccionesPlazasRelationManager>
     */
    private function gestor(): Testable
    {
        $this->actingAs($this->admin);

        return Livewire::test(ColeccionesPlazasRelationManager::class, [
            'ownerRecord' => $this->centro,
            'pageClass' => EditCentro::class,
        ]);
    }
}
