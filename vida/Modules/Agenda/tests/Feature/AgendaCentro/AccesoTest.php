<?php

namespace Modules\Agenda\Tests\Feature\AgendaCentro;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use App\Support\Menu\RegistroMenu;
use App\Support\Superficie\DestinoInicial;
use App\Support\Superficie\Superficie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Livewire\Citas\AgendaCentroPage;
use Modules\Agenda\Tests\Concerns\CitasTestSetup;
use Modules\Centro\Models\Centro;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Agenda del centro, grupo A: acceso y ámbito (TF-AGC-01 a 05).
 *
 * Un centro por UO (índice `centros_una_por_uo`): el «otro centro» de la ventanilla es el de
 * otra UO a la que también está adscrita; el de una UO ajena queda fuera de su ámbito.
 *
 * @see docs/instrucciones-cli/2026-12-agenda-centro.md
 */
class AccesoTest extends TestCase
{
    use CitasTestSetup;
    use RefreshDatabase;

    private Centro $centro2;

    private Centro $centroAjeno;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEscenarioCitas();

        $this->centro2 = $this->centroDeUoNueva('CSS Citas Dos');
        $this->centroAjeno = $this->centroDeUoNueva('CIAM Ajeno');

        UsuarioUo::create([
            'usuario_id' => $this->consulta->id,
            'unidad_organizativa_id' => $this->centro2->unidad_organizativa_id,
            'tipo_vinculo' => 'interno',
            'fecha_inicio' => '2020-01-01',
        ]);
    }

    /** TF-AGC-01 — Acceso por permiso: ventanilla, tramitación y supervisión entran; intervención sola, no. [negativo] */
    #[Test]
    public function tf_agc_01_acceso_por_permiso(): void
    {
        $tramitacion = $this->usuarioCitas('tramitacion', ['tramitacion']);

        foreach ([$this->consulta, $tramitacion, $this->supervisor] as $usuario) {
            $this->actingAs($usuario)->get(route('agenda.centro'))->assertOk()->assertSee('Agenda del centro');
        }

        $this->actingAs($this->tsr)->get(route('agenda.centro'))->assertForbidden();
    }

    /** TF-AGC-02 — La decide el permiso, no el rol: dárselo abre la pantalla; quitarlo la cierra y oculta el menú. */
    #[Test]
    public function tf_agc_02_decision_por_permiso(): void
    {
        Role::findByName('intervencion', 'web')->givePermissionTo('agenda.ver_centro');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($this->tsr->fresh())->get(route('agenda.centro'))->assertOk();

        $this->assertContains('agenda_centro', $this->clavesMenu($this->consulta));
        Role::findByName('consulta_basica', 'web')->revokePermissionTo('agenda.ver_centro');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $consulta = $this->consulta->fresh();
        $this->actingAs($consulta)->get(route('agenda.centro'))->assertForbidden();
        $this->assertNotContains('agenda_centro', $this->clavesMenu($consulta));
    }

    /** TF-AGC-03 — Centro por defecto el activo; el selector ofrece solo los de sus UO. */
    #[Test]
    public function tf_agc_03_centro_por_defecto_y_selector(): void
    {
        $this->actingAs($this->consulta);

        $pagina = Livewire::test(AgendaCentroPage::class);
        $this->assertInstanceOf(AgendaCentroPage::class, $instancia = $pagina->instance());
        $this->assertSame(
            [$this->centro->id, $this->centro2->id],
            $instancia->centros->pluck('id')->sort()->values()->all(),
        );
        $pagina->assertSee('CSS Citas Dos')->assertDontSee('CIAM Ajeno');

        $pagina->call('elegirCentro', $this->centro2->id)->assertSet('centroId', $this->centro2->id);

        // Con un solo centro no hay selector
        $this->actingAs($this->supervisor);
        Livewire::test(AgendaCentroPage::class)
            ->assertSet('centroId', $this->centro->id)
            ->assertDontSeeHtml('id="agenda-centro-selector"');
    }

    /** TF-AGC-04 — Un centro de una UO ajena en la URL o en el selector se rechaza. [negativo] */
    #[Test]
    public function tf_agc_04_centro_fuera_de_su_uo(): void
    {
        $this->actingAs($this->consulta)
            ->get(route('agenda.centro', ['centro' => $this->centroAjeno->id]))
            ->assertForbidden();

        $this->actingAs($this->consulta)
            ->get(route('agenda.centro', ['centro' => $this->centro2->id]))
            ->assertOk()->assertSee('CSS Citas Dos');

        Livewire::actingAs($this->consulta)->test(AgendaCentroPage::class)
            ->call('elegirCentro', $this->centroAjeno->id)
            ->assertForbidden();
    }

    /** TF-AGC-05 — Entrada de menú junto a la bandeja de citación y elegible como página de inicio. */
    #[Test]
    public function tf_agc_05_menu_y_pagina_de_inicio(): void
    {
        $secciones = RegistroMenu::para($this->consulta);
        $citacion = collect($secciones['citacion'] ?? [])->map(fn ($entrada) => $entrada->clave)->values()->all();
        $this->assertSame(['citacion', 'agenda_centro'], $citacion);

        $this->assertContains(Superficie::AgendaCentro, DestinoInicial::opcionesPreferencia($this->consulta));
        $this->actingAs($this->consulta)
            ->post(route('preferencias.pagina-inicio'), ['pagina_inicio' => 'agenda_centro'])
            ->assertSessionHasNoErrors();
        $this->assertSame(route('agenda.centro'), DestinoInicial::para($this->consulta->fresh()));

        // Sin preferencia, la bandeja de citación va antes en la prioridad
        $this->consulta->fresh()->forceFill(['pagina_inicio' => null])->save();
        $this->assertSame(route('agenda.citas.bandeja'), DestinoInicial::para($this->consulta->fresh()));
    }

    /**
     * @return list<string>
     */
    private function clavesMenu(User $usuario): array
    {
        return collect(RegistroMenu::para($usuario))->flatten()->map(fn ($entrada) => $entrada->clave)->values()->all();
    }

    private function centroDeUoNueva(string $nombre): Centro
    {
        $uo = UnidadOrganizativa::create(['nombre' => "UO {$nombre}", 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);

        return Centro::create([
            'tipo_centro_id' => $this->centro->tipo_centro_id,
            'nombre' => $nombre,
            'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => $uo->id,
            'activo' => true,
            'fecha_alta' => '2020-01-01',
        ]);
    }
}
