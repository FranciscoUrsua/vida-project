<?php

namespace Modules\Usuarios\Tests\Feature\Bloqueantes;

use App\Support\IdentificadorFiscalEspanol;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Modules\Agenda\Tests\Feature\Supervisor\AgendaSupervisorTestHelpers;
use Modules\Supervision\Http\Livewire\EquipoPage;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use Modules\Usuarios\Rules\DniNie;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * DNI del profesional (B18, DS-2026-12-03-04): cifrado, en forma canónica y con la letra
 * de control comprobada. Lo rellena quien da el alta, en el backoffice o en «Mi equipo».
 */
class DniProfesionalTest extends TestCase
{
    use AgendaSupervisorTestHelpers;
    use RefreshDatabase;

    private Profesional $profesional;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->construirFixturesSupervisor();

        $this->profesional = Profesional::create([
            'nombre' => 'Ana',
            'apellido1' => 'Prueba',
            'sexo' => 'F',
            'cargo_id' => Cargo::create(['nombre' => 'Trabajador/a Social', 'activo' => true])->id,
            'tipo_relacion_id' => TipoRelacionProfesional::create(['nombre' => 'Funcionario/a de carrera', 'es_externo' => false, 'activo' => true])->id,
            'fecha_inicio' => '2020-01-01',
            'activo' => true,
        ]);
    }

    #[Test]
    public function el_dni_se_guarda_cifrado_y_en_forma_canonica(): void
    {
        $profesional = $this->profesional;
        $profesional->update(['dni' => '12.345.678-z']);

        $this->assertSame('12345678Z', $profesional->fresh()->dni);

        $enBd = (string) DB::table('profesionales')->where('id', $profesional->id)->value('dni');
        $this->assertStringNotContainsString('12345678', $enBd);
    }

    #[Test]
    public function la_version_anterior_guarda_el_dni_cifrado(): void
    {
        $profesional = $this->profesional;
        $profesional->update(['dni' => '12345678Z']);
        $profesional->update(['dni' => 'X1234567L']);

        $version = json_encode($profesional->versiones()->first()->datos);
        $this->assertStringNotContainsString('12345678Z', (string) $version);
    }

    #[Test]
    public function un_dni_vacio_queda_sin_dni(): void
    {
        $this->profesional->update(['dni' => '  ']);

        $this->assertNull($this->profesional->fresh()->dni);
    }

    #[Test]
    public function la_regla_acepta_dni_y_nie_con_su_letra_y_rechaza_los_demas(): void
    {
        foreach (['12345678Z', '12345678-z', 'X1234567L', 'y-1234567-x', 'Z1234567R'] as $valido) {
            $this->assertTrue(DniNie::esValido($valido), $valido);
        }

        foreach (['12345678A', 'X1234567A', '1234567Z', 'A1234567Z', 'ABCDEFGHI', ''] as $invalido) {
            $this->assertFalse(DniNie::esValido($invalido), $invalido);
        }

        $this->assertTrue(Validator::make(['dni' => '12345678A'], ['dni' => [new DniNie]])->fails());
    }

    /** TF-LH1-07 — La comprobación compartida conserva los ceros, admite X/Y/Z y exige el tipo indicado. */
    #[Test]
    public function la_regla_compartida_conserva_ceros_y_valida_tipos_explicitos(): void
    {
        $this->assertTrue(IdentificadorFiscalEspanol::esValido('00.000.000-t', 'nif'));
        $this->assertTrue(IdentificadorFiscalEspanol::esValido('x-1234567-l', 'nie'));
        $this->assertTrue(IdentificadorFiscalEspanol::esValido('y1234567x', 'nie'));
        $this->assertTrue(IdentificadorFiscalEspanol::esValido('z1234567r', 'nie'));
        $this->assertFalse(IdentificadorFiscalEspanol::esValido('X1234567L', 'nif'));
        $this->assertFalse(IdentificadorFiscalEspanol::esValido('12345678T', 'nie'));
        $this->assertFalse(IdentificadorFiscalEspanol::esValido('Y1234567A', 'nie'));
        $this->assertSame('00000000T', IdentificadorFiscalEspanol::canonico('00.000.000-t'));
    }

    #[Test]
    public function el_alta_desde_mi_equipo_guarda_el_dni(): void
    {
        Livewire::actingAs($this->supervisor)->test(EquipoPage::class)
            ->call('abrirModalAlta')
            ->set('nuevoNombre', 'Nueva Profesional Prueba')
            ->set('nuevoCargo', $this->profesional->cargo_id)
            ->set('nuevoDni', 'x1234567l')
            ->set('nuevaFechaIncorporacion', today()->toDateString())
            ->call('crearProfesional')
            ->assertHasNoErrors();

        $this->assertSame('X1234567L', Profesional::where('nombre', 'Nueva')->sole()->dni);
    }

    #[Test]
    public function el_alta_desde_mi_equipo_rechaza_un_dni_con_la_letra_mal(): void
    {
        Livewire::actingAs($this->supervisor)->test(EquipoPage::class)
            ->call('abrirModalAlta')
            ->set('nuevoNombre', 'Nueva Profesional Prueba')
            ->set('nuevoCargo', $this->profesional->cargo_id)
            ->set('nuevoDni', '12345678A')
            ->set('nuevaFechaIncorporacion', today()->toDateString())
            ->call('crearProfesional')
            ->assertHasErrors('nuevoDni');

        $this->assertFalse(Profesional::where('nombre', 'Nueva')->exists());
    }
}
