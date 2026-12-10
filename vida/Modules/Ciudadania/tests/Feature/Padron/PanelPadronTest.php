<?php

namespace Modules\Ciudadania\Tests\Feature\Padron;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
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
use Modules\Ciudadania\Http\Livewire\ConvivientesPadron;
use Modules\Ciudadania\Http\Livewire\UnidadConvivenciaPanel;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Services\UnidadConvivenciaService;
use Modules\Ciudadania\Tests\Concerns\ConectorPadronFalso;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-PAD-29 y 30: consultar los convivientes en el Padrón desde el panel de unidad de convivencia.
 * TF-PAD-31: desde la ficha, también `consulta_basica` (decisión D1 del 10 dic 2026).
 *
 * @see docs/instrucciones-cli/2026-12-padron-conectores.md (grupo F)
 */
class PanelPadronTest extends TestCase
{
    use ConectorPadronFalso;
    use RefreshDatabase;

    private UnidadOrganizativa $uo;

    private User $tsr;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(TipoRelacionSeeder::class);

        $this->uo = UnidadOrganizativa::create(['nombre' => 'CSS Panel Padrón', 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);
        Centro::create([
            'tipo_centro_id' => $this->tipoCentroId(),
            'nombre' => 'Centro Panel Padrón',
            'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => $this->uo->id,
            'activo' => true,
            'fecha_alta' => today()->toDateString(),
        ]);
        $this->tsr = User::create(['name' => 'tsr.panel', 'email' => 'tsr.panel@vida360.test', 'password' => 'secreto', 'email_verified_at' => now(), 'primer_acceso' => false]);
        $this->tsr->assignRole('intervencion');
        UsuarioUo::create(['usuario_id' => $this->tsr->id, 'unidad_organizativa_id' => $this->uo->id, 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()->toDateString()]);
    }

    // TF-PAD-29 [negativo]
    #[Test]
    public function el_boton_exige_documento_y_permiso_y_nunca_sale_para_una_vvg(): void
    {
        $espia = $this->conectorPadronFalso();

        $conDocumento = $this->persona('Marta', 'Ibáñez', '33333333P');
        $this->panel($conDocumento)->assertSee('Consultar convivientes en el Padrón');

        $sinDocumento = $this->persona('Pedro', 'Sindoc', null);
        $this->panel($sinDocumento)
            ->assertDontSee('Consultar convivientes en el Padrón')
            ->call('consultarConvivientesPadron')
            ->assertForbidden();

        // Desde el plan (siempre de solo lectura), tampoco; la ficha sí gestiona desde D1 (TF-PAD-31)
        $this->actingAs($this->tsr);
        Livewire::test(UnidadConvivenciaPanel::class, ['ciudadanoId' => $conDocumento->id, 'superficie' => 'plan'])
            ->assertDontSee('Consultar convivientes en el Padrón')
            ->call('consultarConvivientesPadron')
            ->assertForbidden();

        $vvg = $this->persona('Rosa', 'Vvg', '13131313S', ['es_vvg' => true, 'contexto_alta' => 'vvg']);
        $this->panel($vvg)
            ->assertDontSee('Consultar convivientes en el Padrón')
            ->call('consultarConvivientesPadron')
            ->assertForbidden();

        $this->assertSame([], $espia->llamadas);
    }

    // TF-PAD-30
    #[Test]
    public function con_33333333p_propone_un_conviviente_y_lo_anade_a_la_unidad_existente(): void
    {
        $marta = $this->persona('Marta', 'Ibáñez', '33333333P');
        $uc = app(UnidadConvivenciaService::class)->crear($marta);

        $panel = $this->panel($marta)
            ->call('consultarConvivientesPadron')
            ->assertSee('Convivientes según el Padrón');
        $propuestos = $panel->get('padronPropuestos');
        $this->assertNotSame('', $propuestos);

        $lista = $this->lista($marta, $propuestos)
            ->assertSee('Irene Soler')
            ->assertDontSee('Tomás');
        $this->assertCount(1, $lista->instance()->filas);

        $lista->set('marcadas.0', true)->set('relaciones.0', 'padre')
            ->call('confirmar')
            ->assertHasNoErrors()
            ->assertDispatched('convivientes-padron-terminados', anadidas: 1);

        $panel->dispatch('convivientes-padron-terminados', anadidas: 1)
            ->assertSet('padronPropuestos', '')
            ->assertSee('Añadida 1 persona a la unidad de convivencia.');

        $this->assertSame(1, $marta->unidadesConvivenciaActivas()->count());
        $this->assertSame(2, $uc->miembrosActivos()->count());
        $this->assertSame('padron', $uc->miembrosActivos()->where('ciudadano_id', '!=', $marta->id)->value('fuente'));
    }

    // TF-PAD-31 (padrón D1)
    #[Test]
    public function consulta_basica_consulta_y_anade_convivientes_desde_la_ficha(): void
    {
        $ventanilla = User::create(['name' => 'ventanilla.panel', 'email' => 'ventanilla.panel@vida360.test', 'password' => 'secreto', 'email_verified_at' => now(), 'primer_acceso' => false]);
        $ventanilla->assignRole('consulta_basica');
        UsuarioUo::create(['usuario_id' => $ventanilla->id, 'unidad_organizativa_id' => $this->uo->id, 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()->toDateString()]);
        $marta = $this->persona('Marta', 'Ibáñez', '33333333P');

        $this->actingAs($ventanilla);
        $panel = Livewire::test(UnidadConvivenciaPanel::class, ['ciudadanoId' => $marta->id, 'superficie' => 'ficha'])
            ->assertSee('Gestionar UC')
            ->call('abrirModalUc')
            ->assertSee('Consultar convivientes en el Padrón')
            ->call('consultarConvivientesPadron')
            ->assertSee('Convivientes según el Padrón');

        Livewire::test(ConvivientesPadron::class, ['titularId' => $marta->id, 'propuestos' => $panel->get('padronPropuestos')])
            ->set('marcadas.0', true)->set('relaciones.0', 'padre')
            ->call('confirmar')
            ->assertHasNoErrors();

        $uc = $marta->unidadesConvivenciaActivas()->first();
        $this->assertNotNull($uc);
        $this->assertSame(2, $uc->miembrosActivos()->count());
    }

    #[Test]
    public function sin_resultado_el_panel_da_el_mensaje_del_padron(): void
    {
        $persona = $this->persona('Nadie', 'Empadronado', '44444444A');

        $this->panel($persona)
            ->call('consultarConvivientesPadron')
            ->assertSet('padronPropuestos', '')
            ->assertSee('La persona no figura en el Padrón.');
    }

    /** @return Testable<UnidadConvivenciaPanel> */
    private function panel(Ciudadano $titular): Testable
    {
        $this->actingAs($this->tsr);

        return Livewire::test(UnidadConvivenciaPanel::class, ['ciudadanoId' => $titular->id, 'superficie' => 'historia'])
            ->call('abrirModalUc');
    }

    /** @return Testable<ConvivientesPadron> */
    private function lista(Ciudadano $titular, string $propuestos): Testable
    {
        $this->actingAs($this->tsr);

        return Livewire::test(ConvivientesPadron::class, ['titularId' => $titular->id, 'propuestos' => $propuestos]);
    }

    /** @param array<string, mixed> $atributos */
    private function persona(string $nombre, string $apellido, ?string $documento, array $atributos = []): Ciudadano
    {
        $persona = Ciudadano::factory()->create(array_merge([
            'nombre' => $nombre,
            'apellido1' => $apellido,
            'fecha_nacimiento' => '1975-02-11',
            'sexo' => 'F',
            'direccion_texto' => 'Calle de Ejemplo 3, 1º A, 28003 Madrid',
            'nivel_identificacion' => 'identificado',
            'activo' => true,
            'colectivo_extra_protegido' => false,
        ], $atributos));
        HistoriaSocial::create(['ciudadano_id' => $persona->id, 'unidad_organizativa_id' => $this->uo->id, 'ciudadano_protegido' => false, 'estado' => 'abierta']);

        if ($documento !== null) {
            CiudadanoIdentificador::create(['ciudadano_id' => $persona->id, 'tipo' => 'nif', 'valor' => $documento, 'fecha_inicio' => '2020-01-01', 'verificado' => true, 'fuente' => 'manual']);
        }

        return $persona;
    }
}
