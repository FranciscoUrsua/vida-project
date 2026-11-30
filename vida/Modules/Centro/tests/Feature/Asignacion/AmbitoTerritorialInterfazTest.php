<?php

namespace Modules\Centro\Tests\Feature\Asignacion;

use App\Filament\Resources\CentroResource;
use App\Filament\Resources\CentroResource\Pages\EditCentro;
use App\Filament\Resources\CentroResource\RelationManagers\AmbitosTerritorialesRelationManager;
use App\Filament\Resources\CuadranteMesResource;
use App\Filament\Resources\PrestacionResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Centro\Models\AmbitoTerritorial;
use Modules\Centro\Models\Centro;
use Modules\Centro\Tests\Concerns\AsignacionTestSetup;
use Modules\Organizacion\Models\Barrio;
use Modules\Organizacion\Models\Distrito;
use Modules\Organizacion\Models\SeccionCensal;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ámbito territorial de un centro desde su pantalla de configuración de Filament: nivel de
 * detalle (ciudad completa, distritos, barrios o secciones censales) y selección múltiple de
 * unidades, con un solo nivel por centro (decisión del desarrollador, 30 nov 2026).
 *
 * Escenario de asignación: el CSS Norte tiene el barrio 011 y el CSS Sur los barrios 012 y 021.
 * Se configura un CSS Este nuevo; el barrio 031 y sus dos secciones se crean aquí.
 *
 * @see docs/modulo-asignacion.md §3.1
 */
class AmbitoTerritorialInterfazTest extends TestCase
{
    use AsignacionTestSetup;
    use RefreshDatabase;

    private User $admin;

    private Centro $cssEste;

    private Barrio $barrio031;

    /**
     * Escenario de asignación, un CSS Este sin ámbito y un administrador del sistema.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEscenarioAsignacion();

        $this->cssEste = $this->crearCentro('CSS Este', $this->tipoCss);
        $d03 = Distrito::where('codigo', '03')->firstOrFail();
        $this->barrio031 = Barrio::create(['distrito_id' => $d03->id, 'codigo' => '031', 'codigo_en_distrito' => '1', 'nombre' => 'Barrio Retiro Uno']);
        foreach (['2807903001', '2807903002'] as $codigo) {
            SeccionCensal::create(['distrito_id' => $d03->id, 'barrio_id' => $this->barrio031->id, 'codigo_ine' => $codigo, 'codigo_en_distrito' => ltrim(substr($codigo, 7), '0')]);
        }

        $this->admin = User::factory()->create();
        $this->admin->assignRole('adm_sistema');
    }

    /** TF-AMB-01 — La pantalla del centro muestra el ámbito; Prestación y Cuadrante recuperan sus pestañas. */
    #[Test]
    public function la_pantalla_del_centro_muestra_el_ambito_territorial(): void
    {
        $this->assertContains(AmbitosTerritorialesRelationManager::class, CentroResource::getRelations());
        $this->assertNotEmpty(PrestacionResource::getRelations());
        $this->assertNotEmpty(CuadranteMesResource::getRelations());

        $this->actingAs($this->admin)
            ->get(CentroResource::getUrl('edit', ['record' => $this->cssEste]))
            ->assertOk()
            ->assertSee('Ámbito territorial');

        $this->gestor($this->cssEste)->assertSee('Sin ámbito territorial')->assertSee('Definir ámbito territorial');
    }

    /** TF-AMB-02 — Varios distritos. */
    #[Test]
    public function se_definen_varios_distritos(): void
    {
        $ids = Distrito::whereIn('codigo', ['03', '04'])->pluck('id')->all();

        $this->gestor($this->cssEste)
            ->callTableAction('definir', data: ['nivel' => 'demarcacion_oficial', 'distritos' => $ids])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Ámbito territorial guardado');

        $this->assertSame(['demarcacion_oficial'], $this->cssEste->ambitosTeritoriales()->distinct()->pluck('tipo')->all());
        $this->assertEqualsCanonicalizing($ids, $this->cssEste->ambitosTeritoriales()->pluck('referencia_id')->all());
    }

    /** TF-AMB-03 — Cambiar de nivel sustituye las unidades: de distritos a barrios. */
    #[Test]
    public function cambiar_de_nivel_sustituye_el_ambito(): void
    {
        $this->anadirAmbito($this->cssEste, 'demarcacion_oficial', Distrito::where('codigo', '04')->value('id'));

        $this->gestor($this->cssEste)
            ->callTableAction('definir', data: ['nivel' => 'barrios', 'barrios' => [$this->barrio031->id]])
            ->assertHasNoTableActionErrors();

        $ambitos = $this->cssEste->ambitosTeritoriales()->get();
        $this->assertCount(1, $ambitos);
        $this->assertSame('barrios', $ambitos->first()->tipo);
        $this->assertStringContainsString('Barrio Retiro Uno', $ambitos->first()->descripcion);
    }

    /** TF-AMB-04 — Secciones censales: «todas las de un barrio» las añade a la selección y se guardan. */
    #[Test]
    public function se_definen_secciones_censales_y_se_anaden_las_de_un_barrio(): void
    {
        $secciones = SeccionCensal::where('barrio_id', $this->barrio031->id)->pluck('id')->all();

        $this->gestor($this->cssEste)
            ->mountTableAction('definir')
            ->setTableActionData(['nivel' => 'secciones_censales'])
            ->setTableActionData(['filtro_barrio' => (string) $this->barrio031->id])
            ->assertTableActionDataSet(fn (array $datos) => collect($datos['secciones'] ?? [])->map(fn ($id) => (int) $id)->sort()->values()->all() === collect($secciones)->sort()->values()->all())
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertSame(['secciones_censales'], $this->cssEste->ambitosTeritoriales()->distinct()->pluck('tipo')->all());
        $this->assertEqualsCanonicalizing($secciones, $this->cssEste->ambitosTeritoriales()->pluck('referencia_id')->all());
    }

    /** TF-AMB-05 — Ciudad completa: un solo registro, sin unidades. */
    #[Test]
    public function se_define_ciudad_completa(): void
    {
        $this->anadirAmbito($this->cssEste, 'barrios', $this->barrio031->id);

        $this->gestor($this->cssEste)
            ->callTableAction('definir', data: ['nivel' => 'ciudad_completa'])
            ->assertHasNoTableActionErrors();

        $ambitos = $this->cssEste->ambitosTeritoriales()->get();
        $this->assertCount(1, $ambitos);
        $this->assertSame('ciudad_completa', $ambitos->first()->tipo);
        $this->assertNull($ambitos->first()->referencia_id);
    }

    /** TF-AMB-06 — El formulario se abre con el ámbito actual. */
    #[Test]
    public function el_formulario_se_abre_con_el_ambito_actual(): void
    {
        $this->gestor($this->cssSur)
            ->mountTableAction('definir')
            ->assertTableActionDataSet(fn (array $datos) => $datos['nivel'] === 'barrios'
                && collect($datos['barrios'])->sort()->values()->all() === Barrio::whereIn('codigo', ['012', '021'])->pluck('id')->sort()->values()->all());
    }

    /** TF-AMB-07 [negativo] — Una unidad de otro centro del mismo tipo no se guarda y el ámbito anterior se conserva. */
    #[Test]
    public function un_solape_no_guarda_nada_y_conserva_el_ambito_anterior(): void
    {
        // Ámbito previo distinto de lo que se intenta guardar: sin transacción quedaría el barrio 031
        $distrito04 = Distrito::where('codigo', '04')->value('id');
        $this->anadirAmbito($this->cssEste, 'demarcacion_oficial', $distrito04);
        $barrio011 = Barrio::where('codigo', '011')->value('id');

        $this->gestor($this->cssEste)
            ->callTableAction('definir', data: ['nivel' => 'barrios', 'barrios' => [$this->barrio031->id, $barrio011]])
            ->assertNotified('No se puede guardar el ámbito');

        $this->assertSame([['demarcacion_oficial', $distrito04]], $this->cssEste->ambitosTeritoriales()->get()->map(fn ($a) => [$a->tipo, $a->referencia_id])->all());
        $this->assertSame(1, AmbitoTerritorial::where('referencia_id', $barrio011)->where('tipo', 'barrios')->count());
    }

    /** TF-AMB-08 [negativo] — Sin unidades no se guarda un nivel que las necesita. */
    #[Test]
    public function sin_unidades_no_se_guarda(): void
    {
        $this->gestor($this->cssEste)
            ->callTableAction('definir', data: ['nivel' => 'barrios', 'barrios' => []])
            ->assertHasTableActionErrors(['barrios' => 'required']);

        $this->assertSame(0, $this->cssEste->ambitosTeritoriales()->count());
    }

    /** TF-AMB-09 — En un centro de libre elección se avisa de que el ámbito no se usa para asignar. */
    #[Test]
    public function un_centro_de_libre_eleccion_avisa_de_que_no_se_usa_para_asignar(): void
    {
        $this->gestor($this->ciam)->assertSee('Centro de libre elección: el ámbito no se usa para asignar personas por domicilio.');
        $this->gestor($this->cssEste)->assertDontSee('Centro de libre elección');
    }

    /**
     * Gestor del ámbito de un centro, como lo monta su pantalla de edición.
     *
     * @return Testable<AmbitosTerritorialesRelationManager>
     */
    private function gestor(Centro $centro): Testable
    {
        $this->actingAs($this->admin);

        return Livewire::test(AmbitosTerritorialesRelationManager::class, [
            'ownerRecord' => $centro,
            'pageClass' => EditCentro::class,
        ]);
    }
}
