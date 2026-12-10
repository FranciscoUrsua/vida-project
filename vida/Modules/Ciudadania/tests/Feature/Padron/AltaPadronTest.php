<?php

namespace Modules\Ciudadania\Tests\Feature\Padron;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;
use Modules\Ciudadania\Http\Livewire\AltaCiudadano;
use Modules\Ciudadania\Http\Livewire\ConvivientesPadron;
use Modules\Ciudadania\Http\Livewire\UnidadConvivenciaPanel;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\UnidadConvivencia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-PAD-19 a 23: el alta con el Padrón (mock, documentos fijos de config/padron.php).
 * TF-PAD-32: en el alta también se añade a mano a quien no figura en el Padrón (decisión D2 del
 * 10 dic 2026), y `consulta_basica` ve la lista (D1).
 *
 * @see docs/instrucciones-cli/2026-12-padron-conectores.md (grupo D)
 */
class AltaPadronTest extends TestCase
{
    use RefreshDatabase;

    private User $tsr;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(TipoRelacionSeeder::class);

        $uo = UnidadOrganizativa::create(['nombre' => 'CSS Alta Padrón', 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);
        Centro::create([
            'tipo_centro_id' => $this->tipoCentroId(),
            'nombre' => 'Centro Alta Padrón',
            'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => $uo->id,
            'activo' => true,
            'fecha_alta' => today()->toDateString(),
        ]);
        $this->tsr = User::create(['name' => 'tsr.alta', 'email' => 'tsr.alta@vida360.test', 'password' => 'secreto', 'email_verified_at' => now(), 'primer_acceso' => false]);
        $this->tsr->assignRole('intervencion');
        UsuarioUo::create(['usuario_id' => $this->tsr->id, 'unidad_organizativa_id' => $uo->id, 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()->toDateString()]);
    }

    // TF-PAD-19
    #[Test]
    public function encontrado_precarga_y_tras_guardar_propone_los_convivientes(): void
    {
        $alta = $this->consultar('11111111H')
            ->assertSet('fase', 'formulario')
            ->assertSet('nombre', 'Lucía')
            ->assertSet('apellido1', 'Romero')
            ->assertSet('fuenteCampos.nombre', 'padron')
            ->assertSet('fuenteCampos.fecha_nacimiento', 'padron')
            ->assertSet('fuenteCampos.direccion_texto', 'padron');

        // Los convivientes no están en claro en la página (PAD-5)
        $this->assertStringNotContainsString('Andrés', $alta->get('convivientesPadron'));

        $alta->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('fase', 'convivientes')
            ->assertSeeLivewire(ConvivientesPadron::class);

        $titular = $this->titular('Lucía');
        $lista = $this->lista($titular, $alta->get('convivientesPadron'));
        $this->assertCount(3, $lista->instance()->filas);
        $lista->assertSee('Andrés Molina Ortega')->assertSee('****8888Y')->assertSee('Sin documento');
    }

    // TF-PAD-20
    #[Test]
    public function no_encontrado_ofrece_las_excepciones(): void
    {
        $this->consultar('44444444A')
            ->assertSet('fase', 'padron')
            ->assertSet('padronEncontrado', false)
            ->assertSee('La persona no figura en el Padrón.')
            ->assertSee('Representante')
            ->assertSee('Otra excepción')
            ->assertDontSee('Reintentar');
    }

    // TF-PAD-21
    #[Test]
    public function varios_resultados_y_no_disponible_dan_su_mensaje_y_las_excepciones(): void
    {
        $this->consultar('55555555K')
            ->assertSet('fase', 'padron')
            ->assertSee('El Padrón devuelve más de una persona con ese documento.')
            ->assertSee('Otra excepción')
            ->assertDontSee('Reintentar');

        $this->consultar('66666666Q')
            ->assertSet('fase', 'padron')
            ->assertSee('El Padrón no responde ahora mismo.')
            ->assertSee('Otra excepción')
            ->assertSee('Reintentar')
            // Reintentar vuelve a preguntar (el mock sigue sin responder)
            ->call('consultarPadron')
            ->assertSet('estadoPadron', 'no_disponible');
    }

    // TF-PAD-22
    #[Test]
    public function el_identificador_es_del_padron_solo_si_no_se_cambia(): void
    {
        $this->consultar('22222222J')->call('guardar')->assertHasNoErrors()->assertSet('fase', 'confirmacion');
        $this->assertSame('padron', $this->identificadorDe('Ernesto')->fuente);
        $this->assertFalse($this->identificadorDe('Ernesto')->verificado);

        // Cambiar el documento tras la consulta: lo que se guarda ya no es lo que dio el Padrón
        $this->consultar('11111111H')->set('valorDocumento', '12345678Z')->call('guardar')->assertHasNoErrors();
        $this->assertSame('manual', $this->identificadorDe('Lucía')->fuente);
    }

    // TF-PAD-23 [negativo]
    #[Test]
    public function omitir_los_convivientes_no_guarda_nada_mas_que_el_titular(): void
    {
        $alta = $this->consultar('11111111H')->call('guardar')->assertSet('fase', 'convivientes');
        $titular = $this->titular('Lucía');

        $this->lista($titular, $alta->get('convivientesPadron'))
            ->set('marcadas.0', true)->set('relaciones.0', 'conyuge')
            ->call('omitir')
            ->assertDispatched('convivientes-padron-terminados', anadidas: 0);

        $alta->dispatch('convivientes-padron-terminados', anadidas: 0)
            ->assertSet('fase', 'confirmacion')
            ->assertSet('convivientesPadron', '');

        $this->assertSame(1, Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->count());
        $this->assertSame(0, UnidadConvivencia::count());
        $this->assertSame(0, CiudadanoRelacion::count());
        $this->assertSame(1, CiudadanoIdentificador::count());
    }

    // TF-PAD-32 (padrón D2 y D1)
    #[Test]
    public function en_el_alta_se_anade_a_mano_a_quien_no_figura_en_el_padron(): void
    {
        $tia = Ciudadano::factory()->create(['nombre' => 'Carmen', 'apellido1' => 'Gallego', 'fecha_nacimiento' => '1950-03-03', 'sexo' => 'F', 'activo' => true, 'colectivo_extra_protegido' => false]);

        $alta = $this->consultar('11111111H')->call('guardar')
            ->assertSet('fase', 'convivientes')
            ->assertSee('Añadir conviviente que no figura en el Padrón')
            ->assertSeeHtml('wire:name="ciudadania.unidad-convivencia-panel"');
        $titular = $this->titular('Lucía');

        $this->lista($titular, $alta->get('convivientesPadron'))
            ->call('anadirManual')
            ->assertDispatched('abrir-alta-conviviente-manual');

        Livewire::test(UnidadConvivenciaPanel::class, ['ciudadanoId' => $titular->id, 'superficie' => 'ficha', 'titular' => $titular])
            ->dispatch('abrir-alta-conviviente-manual')
            ->assertSet('modalUcAbierto', true)
            ->call('crearUc')
            ->set('ucCiudadanoSeleccionado', $tia->id)
            ->call('confirmarAnadirMiembro')
            ->assertHasNoErrors();

        $uc = $titular->unidadesConvivenciaActivas()->first();
        $this->assertNotNull($uc);
        $this->assertEqualsCanonicalizing([$titular->id, $tia->id], $uc->miembrosActivos()->pluck('ciudadano_id')->all());

        // D1: con consulta_básica el alta también propone los convivientes
        $ventanilla = User::create(['name' => 'ventanilla.alta', 'email' => 'ventanilla.alta@vida360.test', 'password' => 'secreto', 'email_verified_at' => now(), 'primer_acceso' => false]);
        $ventanilla->assignRole('consulta_basica');
        UsuarioUo::create(['usuario_id' => $ventanilla->id, 'unidad_organizativa_id' => UsuarioUo::where('usuario_id', $this->tsr->id)->value('unidad_organizativa_id'), 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()->toDateString()]);
        $this->tsr = $ventanilla;
        $this->consultar('33333333P')->call('guardar')->assertSet('fase', 'convivientes');
    }

    /**
     * Búsqueda previa sin resultados y consulta al Padrón con el documento.
     *
     * @return Testable<AltaCiudadano>
     */
    private function consultar(string $documento): Testable
    {
        $this->actingAs($this->tsr);

        return Livewire::test(AltaCiudadano::class)
            ->set('busquedaTipoDoc', 'nif')
            ->set('busquedaValorDoc', $documento)
            ->call('buscar')
            ->call('continuarConNuevoAlta')
            ->assertSet('fase', 'padron')
            ->call('consultarPadron');
    }

    /** @return Testable<ConvivientesPadron> */
    private function lista(Ciudadano $titular, string $propuestos): Testable
    {
        return Livewire::test(ConvivientesPadron::class, ['titularId' => $titular->id, 'propuestos' => $propuestos]);
    }

    private function titular(string $nombre): Ciudadano
    {
        $titular = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->get()->firstWhere('nombre', $nombre);
        $this->assertInstanceOf(Ciudadano::class, $titular);

        return $titular;
    }

    private function identificadorDe(string $nombre): CiudadanoIdentificador
    {
        return CiudadanoIdentificador::where('ciudadano_id', $this->titular($nombre)->id)->firstOrFail();
    }
}
