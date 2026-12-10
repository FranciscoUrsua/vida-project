<?php

namespace Modules\Ciudadania\Tests\Feature\Livewire;

use App\Enums\AccionAuditEnum;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use App\Services\PresentacionPersona;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;
use Modules\Ciudadania\Http\Livewire\FichaCiudadanoPage;
use Modules\Ciudadania\Http\Livewire\RelacionesPersona;
use Modules\Ciudadania\Http\Livewire\UnidadConvivenciaPanel;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Intervencion\Http\Livewire\CiudadanoPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Relaciones y unidad de convivencia como componentes de Ciudadanía, compartidos por la ficha, la
 * Historia Social y el plan (páginas grandes, fase 3; TF-PG-15 a 28).
 *
 * Lo que ya cubren las pruebas adaptadas no se repite aquí: el CRUD detallado de relaciones
 * (`RelacionesCiudadanoTest`), la gestión de UC paso a paso (`GestionUcTest`), la presentación de
 * protegidos en ficha e Historia Social (`PersonasRelacionadasProtegidasTest`) y los techos de
 * consultas (`ConsultasExpedienteTest`). TF-PG-27 está en `VistasPaginasGrandesSinEloquentTest`.
 *
 * @see docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase3-relaciones-uc.md
 */
class RelacionesYUnidadConvivenciaTest extends TestCase
{
    use RefreshDatabase;

    private UnidadOrganizativa $uo;

    private Centro $centro;

    private User $tsr;

    private Ciudadano $titular;

    private HistoriaSocial $historia;

    private Ciudadano $visible;

    private Ciudadano $protegido;

    /**
     * TSR con centro en la UO del titular; una persona visible y otra protegida de otra UO.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(TipoRelacionSeeder::class);

        $this->uo = UnidadOrganizativa::create(['nombre' => 'CSS Fase 3', 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);
        $otraUo = UnidadOrganizativa::create(['nombre' => 'CSS Fase 3 bis', 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);
        $this->centro = Centro::create([
            'tipo_centro_id' => $this->tipoCentroId(),
            'nombre' => 'Centro Fase 3',
            'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => $this->uo->id,
            'activo' => true,
            'fecha_alta' => today()->toDateString(),
        ]);
        $this->tsr = $this->usuario('tsr.fase3', 'intervencion');

        $this->titular = $this->persona('Lucía', 'Titular');
        $this->historia = $this->historia($this->titular, $this->uo);
        $this->visible = $this->persona('Marcos', 'Visible');
        $this->historia($this->visible, $otraUo);
        $this->protegido = $this->persona('Remedios', 'Oculta', ['colectivo_extra_protegido' => true]);
        $this->historia($this->protegido, $otraUo);
    }

    // -------------------------------------------------------------------------
    // RelacionesPersona
    // -------------------------------------------------------------------------

    /** TF-PG-15 — Alta de una relación con una persona visible desde la ficha: queda vigente. */
    #[Test]
    public function tf_pg_15_alta_de_relacion_visible_desde_la_ficha(): void
    {
        $this->relaciones()
            ->call('abrirModalNuevaRelacion')
            ->set('relacionTipo', 'hermano')
            ->call('seleccionarCiudadanoRelacion', $this->visible->id)
            ->call('guardarRelacion')
            ->assertHasNoErrors()
            ->assertSet('modalRelacionAbierto', false)
            ->assertSee('Marcos Visible');

        $this->assertTrue(CiudadanoRelacion::where('ciudadano_id', $this->titular->id)
            ->where('ciudadano_relacionado_id', $this->visible->id)->whereNull('fecha_fin')->exists());

        // La ficha pinta el mismo bloque (componente hijo)
        $this->actingAs($this->tsr);
        Livewire::test(FichaCiudadanoPage::class, ['ciudadano' => $this->titular->id])->assertSee('Marcos Visible');
    }

    /** TF-PG-16 — Cerrar la relación la pasa al historial. */
    #[Test]
    public function tf_pg_16_cerrar_la_relacion_la_pasa_al_historial(): void
    {
        $relacion = $this->relacionar($this->visible, 'hermano');

        $componente = $this->relaciones()->call('cerrarRelacion', $relacion->id);

        $this->assertNotNull($relacion->fresh()->fecha_fin);
        $this->assertTrue($componente->get('relacionesActivas')->isEmpty());
        $componente->call('toggleHistorialRelaciones')->assertSee('Marcos Visible')->assertSee('hasta');
    }

    /** TF-PG-17 — Una relación con un protegido ajeno se muestra sin identidad, enlace ni id, en los dos modos. [negativo] */
    #[Test]
    public function tf_pg_17_la_relacion_con_un_protegido_ajeno_no_dice_quien_es(): void
    {
        $relacion = $this->relacionar($this->protegido, 'hermano');

        foreach ([false, true] as $soloLectura) {
            $componente = $this->relaciones($soloLectura);
            if ($soloLectura) {
                $componente->call('abrirModalRelaciones');
            }

            $componente->assertSee(PresentacionPersona::NOMBRE_PROTEGIDO)
                ->assertDontSee('Remedios')
                ->assertDontSee('Oculta')
                ->assertDontSeeHtml(route('ciudadania.ciudadano.cabecera', $this->protegido->id).'"')
                ->assertDontSeeHtml('abrirModalEditarRelacion('.$relacion->id.')');
        }
    }

    /** TF-PG-18 — El buscador del alta no devuelve al protegido ajeno; sí a la persona visible. [negativo] */
    #[Test]
    public function tf_pg_18_el_buscador_del_alta_no_devuelve_al_protegido(): void
    {
        $resultados = $this->relaciones()->call('abrirModalNuevaRelacion')->set('relacionBusqueda', 'e')->set('relacionBusqueda', 'Remedios')
            ->get('relacionResultadosBusqueda');
        $this->assertFalse($resultados->contains('id', $this->protegido->id));

        $resultados = $this->relaciones()->call('abrirModalNuevaRelacion')->set('relacionBusqueda', 'Marcos')
            ->get('relacionResultadosBusqueda');
        $this->assertTrue($resultados->contains('id', $this->visible->id));

        // Tampoco con una llamada directa
        $this->relaciones()
            ->set('relacionTipo', 'hermano')
            ->set('relacionCiudadanoSeleccionado', $this->protegido->id)
            ->set('relacionFechaInicio', today()->toDateString())
            ->call('guardarRelacion')
            ->assertForbidden();
        $this->assertDatabaseMissing('ciudadano_relaciones', ['ciudadano_relacionado_id' => $this->protegido->id]);
    }

    /** TF-PG-19 — Sin `editarRelaciones` no se crea ni se cierra ninguna relación. [negativo] */
    #[Test]
    public function tf_pg_19_sin_permiso_no_se_crean_ni_cierran_relaciones(): void
    {
        $supervision = $this->usuario('sup.fase3', 'supervision');
        $relacion = $this->relacionar($this->visible, 'hermano');

        $this->relaciones(usuario: $supervision)
            ->assertSet('puedeEditarRelaciones', false)
            ->assertDontSee('Añadir relación')
            ->call('cerrarRelacion', $relacion->id)
            ->assertForbidden();

        $this->relaciones(usuario: $supervision)
            ->set('relacionTipo', 'conyuge')
            ->set('relacionCiudadanoSeleccionado', $this->visible->id)
            ->set('relacionFechaInicio', today()->toDateString())
            ->call('guardarRelacion')
            ->assertForbidden();

        $this->assertNull($relacion->fresh()->fecha_fin);
        $this->assertSame(0, CiudadanoRelacion::where('tipo_relacion', 'conyuge')->count());
    }

    /** TF-PG-20 — La HS monta el mismo componente en solo lectura: lista las relaciones y no ofrece alta ni cierre. */
    #[Test]
    public function tf_pg_20_la_historia_muestra_las_relaciones_en_solo_lectura(): void
    {
        $relacion = $this->relacionar($this->visible, 'hermano');

        $this->actingAs($this->tsr);
        Livewire::test(CiudadanoPage::class, ['historia' => $this->historia])
            ->assertSeeHtml('wire:name="ciudadania.relaciones-persona"')
            ->assertSee('Ver todas las relaciones');

        // El TSR puede editar relaciones en la ficha, pero en la HS no se le ofrece ni se le deja
        $this->relaciones(soloLectura: true)
            ->assertSet('puedeEditarRelaciones', false)
            ->call('abrirModalRelaciones')
            ->assertSee('Marcos Visible')
            ->assertDontSee('Añadir relación')
            ->call('abrirModalNuevaRelacion')
            ->assertSet('modalRelacionAbierto', false)
            ->call('cerrarRelacion', $relacion->id)
            ->assertForbidden();

        $this->assertNull($relacion->fresh()->fecha_fin);
    }

    // -------------------------------------------------------------------------
    // UnidadConvivenciaPanel
    // -------------------------------------------------------------------------

    /** TF-PG-21 — Crear la UC y añadir un miembro desde el panel de la HS; el buscador no está en la página. */
    #[Test]
    public function tf_pg_21_crear_uc_y_anadir_miembro_desde_el_panel(): void
    {
        $panel = $this->panel()
            ->call('toggleUC')
            ->assertSee('Gestionar UC')
            ->call('abrirModalUc')
            ->call('crearUc')
            ->assertSet('ucMensaje', 'Unidad de convivencia creada.')
            ->set('ucBusqueda', 'Marcos')
            ->call('seleccionarCiudadanoUc', $this->visible->id)
            ->assertSeeHtml('<strong>Marcos Visible</strong>')
            ->call('confirmarAnadirMiembro')
            ->assertSet('ucError', '');

        $uc = $this->titular->unidadesConvivenciaActivas()->firstOrFail();
        $this->assertEqualsCanonicalizing([$this->titular->id, $this->visible->id], $uc->miembrosActivos()->pluck('ciudadano_id')->all());
        $panel->assertSee('2 miembros');

        $this->assertFalse(property_exists(CiudadanoPage::class, 'ucBusqueda'));
        $this->assertFalse(method_exists(CiudadanoPage::class, 'confirmarAnadirMiembro'));
    }

    /** TF-PG-22 — Baja y verificación de un miembro. */
    #[Test]
    public function tf_pg_22_baja_y_verificacion_de_un_miembro(): void
    {
        $uc = $this->uc([$this->titular, $this->visible]);
        $miembro = $uc->miembrosActivos()->where('ciudadano_id', $this->visible->id)->firstOrFail();

        $this->panel()
            ->call('abrirModalUc')
            ->call('verificarMiembro', $miembro->id)
            ->assertSet('ucMensaje', 'Residencia verificada.')
            ->call('iniciarBajaMiembro', $miembro->id)
            ->call('confirmarBajaMiembro')
            ->assertSet('ucMensaje', 'Miembro dado de baja correctamente.');

        $miembro->refresh();
        $this->assertTrue($miembro->verificado);
        $this->assertSame($this->tsr->id, $miembro->verificado_por);
        $this->assertNotNull($miembro->fecha_fin);
    }

    /** TF-PG-23 — Un conviviente protegido sale enmascarado y el buscador no lo devuelve. [negativo] */
    #[Test]
    public function tf_pg_23_conviviente_protegido_enmascarado_y_fuera_del_buscador(): void
    {
        $this->uc([$this->titular, $this->protegido]);

        $this->panel()
            ->call('toggleUC')
            ->assertSee(PresentacionPersona::NOMBRE_PROTEGIDO)
            ->assertDontSee('Remedios')
            ->assertDontSeeHtml(route('ciudadania.ciudadano.cabecera', $this->protegido->id).'"');

        // Otro titular de la UO, con UC propia: el buscador no devuelve al protegido
        $otroTitular = $this->persona('Andrés', 'Vecino');
        $this->historia($otroTitular, $this->uo);
        $this->uc([$otroTitular]);
        $resultados = $this->panel(ciudadano: $otroTitular)->call('abrirModalUc')->set('ucBusqueda', 'Remedios')->get('ucResultadosBusqueda');
        $this->assertTrue($resultados->isEmpty());
        $resultados = $this->panel(ciudadano: $otroTitular)->call('abrirModalUc')->set('ucBusqueda', 'Marcos')->get('ucResultadosBusqueda');
        $this->assertTrue($resultados->contains('id', $this->visible->id));

        // Ni eligiéndolo a mano: el servicio lo rechaza
        $this->panel(ciudadano: $otroTitular)
            ->set('ucCiudadanoSeleccionado', $this->protegido->id)
            ->assertSet('ciudadanoSeleccionadoUc', null)
            ->call('confirmarAnadirMiembro')
            ->assertForbidden();
    }

    /** TF-PG-24 — Sin centro de actuación (modo lectura) la HS no ofrece la gestión ni la ejecuta; sin la policy, 403. [negativo] */
    #[Test]
    public function tf_pg_24_sin_centro_no_se_gestiona_la_uc(): void
    {
        $this->centro->update(['activo' => false]);

        $this->panel()
            ->call('toggleUC')
            ->assertSet('puedeGestionar', false)
            ->assertDontSee('Gestionar UC')
            ->call('abrirModalUc')
            ->assertSet('modalUcAbierto', false)
            ->call('crearUc');
        $this->assertDatabaseCount('unidades_convivencia', 0);

        // Con centro pero sin la policy `update` del titular (supervisión sola): 403
        $this->centro->update(['activo' => true]);
        $supervision = $this->usuario('sup.uc', 'supervision');
        $this->panel(usuario: $supervision)
            ->assertSet('puedeGestionar', false)
            ->call('crearUc')
            ->assertForbidden();
        $this->assertDatabaseCount('unidades_convivencia', 0);
    }

    /** TF-PG-25 — Ficha y plan muestran la UC con el mismo componente; el plan, la suya y en solo lectura; la ficha, gestionable con `gestionarConvivencia` (padrón D1). */
    #[Test]
    public function tf_pg_25_ficha_y_plan_muestran_la_uc_y_solo_la_ficha_se_gestiona(): void
    {
        $this->uc([$this->titular, $this->visible]);
        $delPlan = $this->uc([$this->persona('Teresa', 'DelPlan')]);

        $this->actingAs($this->tsr);
        Livewire::test(FichaCiudadanoPage::class, ['ciudadano' => $this->titular->id])
            ->assertSeeHtml('wire:name="ciudadania.unidad-convivencia-panel"')
            ->assertSee('Unidad de convivencia');

        // Padrón D1: en la ficha gestiona quien edita relaciones; sin ese permiso, solo lectura
        $this->panel(superficie: 'ficha')->assertSee('Marcos Visible')->assertSee('Gestionar UC')->assertSet('puedeGestionar', true);
        $supervisora = $this->usuario('sup.fase3', 'supervision');
        $this->panel(superficie: 'ficha', usuario: $supervisora)->assertSee('Marcos Visible')->assertDontSee('Gestionar UC')->assertSet('puedeGestionar', false);
        $this->panel(superficie: 'plan', ucId: $delPlan->id)->assertSee('Teresa DelPlan')->assertDontSee('Marcos Visible');

        // La ficha sin permiso y el plan no escriben: 403
        $this->panel(superficie: 'ficha', usuario: $supervisora)->set('ucCiudadanoSeleccionado', $this->visible->id)->call('confirmarAnadirMiembro')->assertForbidden();
        $this->panel(superficie: 'plan', ucId: $delPlan->id)->set('ucCiudadanoSeleccionado', $this->visible->id)->call('confirmarAnadirMiembro')->assertForbidden();

        $vistaPlan = File::get(base_path('Modules/Intervencion/resources/views/livewire/plan-page.blade.php'));
        $this->assertStringContainsString('<livewire:ciudadania.unidad-convivencia-panel', $vistaPlan);
        $this->assertStringContainsString('superficie="plan"', $vistaPlan);
    }

    /** TF-PG-26 — Un cambio emite su evento, refresca el bloque dependiente y no registra otra lectura del expediente. [negativo de auditoría] */
    #[Test]
    public function tf_pg_26_los_cambios_emiten_evento_sin_registrar_otra_lectura(): void
    {
        $this->uc([$this->titular, $this->visible]);
        $panel = $this->panel(superficie: 'ficha')->assertDontSee('Hermano/a');
        $lecturas = $this->lecturasDelTitular();

        $this->relaciones()
            ->call('abrirModalNuevaRelacion')
            ->set('relacionTipo', 'hermano')
            ->call('seleccionarCiudadanoRelacion', $this->visible->id)
            ->call('guardarRelacion')
            ->assertDispatched('relaciones-cambiadas', ciudadanoId: $this->titular->id);

        // El panel de UC escucha el evento y pinta el tipo de relación del conviviente
        $panel->dispatch('relaciones-cambiadas', ciudadanoId: $this->titular->id)->assertSee('Hermano/a');

        $miembro = $this->titular->unidadesConvivenciaActivas()->firstOrFail()->miembrosActivos()->where('ciudadano_id', $this->visible->id)->firstOrFail();
        $this->panel()->call('verificarMiembro', $miembro->id)->assertDispatched('uc-cambiada', ciudadanoId: $this->titular->id);

        $this->assertSame($lecturas, $this->lecturasDelTitular(), 'Los hijos no registran otra apertura del expediente (PG-3).');
    }

    /** TF-PG-28 — Escribir en el buscador del panel no repinta la HS: pocas consultas y ninguna del timeline. */
    #[Test]
    public function tf_pg_28_el_buscador_del_panel_no_ejecuta_las_consultas_de_la_pagina(): void
    {
        $this->uc([$this->titular]);
        $panel = $this->panel()->call('abrirModalUc');

        $consultas = [];
        DB::listen(function ($consulta) use (&$consultas): void {
            $consultas[] = $consulta->sql;
        });

        $panel->set('ucBusqueda', 'Marcos');

        $this->assertSame([], array_values(array_filter($consultas, fn (string $sql) => preg_match('/\bfrom\s+"?(apuntes|planes_intervencion|prescripciones)"?/i', $sql) === 1)));
        // Techo de la HS completa: 60 (ConsultasExpedienteTest); el panel solo hace una fracción
        $this->assertLessThan(30, count($consultas), implode("\n", $consultas));
    }

    // -------------------------------------------------------------------------
    // Auxiliares
    // -------------------------------------------------------------------------

    /**
     * Componente de relaciones del titular (o de otra persona).
     *
     * @return Testable<RelacionesPersona>
     */
    private function relaciones(bool $soloLectura = false, ?User $usuario = null): Testable
    {
        $this->actingAs($usuario ?? $this->tsr);

        return Livewire::test(RelacionesPersona::class, ['ciudadanoId' => $this->titular->id, 'soloLectura' => $soloLectura]);
    }

    /**
     * Panel de UC.
     *
     * @return Testable<UnidadConvivenciaPanel>
     */
    private function panel(string $superficie = 'historia', ?User $usuario = null, ?Ciudadano $ciudadano = null, ?int $ucId = null): Testable
    {
        $this->actingAs($usuario ?? $this->tsr);

        return Livewire::test(UnidadConvivenciaPanel::class, [
            'ciudadanoId' => ($ciudadano ?? $this->titular)->id,
            'superficie' => $superficie,
            'ucId' => $ucId,
        ]);
    }

    /**
     * Relación vigente del titular con una persona.
     *
     * @return CiudadanoRelacion
     */
    private function relacionar(Ciudadano $persona, string $tipo): CiudadanoRelacion
    {
        return CiudadanoRelacion::create([
            'ciudadano_id' => $this->titular->id,
            'ciudadano_relacionado_id' => $persona->id,
            'tipo_relacion' => $tipo,
            'fecha_inicio' => '2026-01-01',
        ]);
    }

    /**
     * UC con los miembros dados.
     *
     * @param list<Ciudadano> $miembros
     *
     * @return UnidadConvivencia
     */
    private function uc(array $miembros): UnidadConvivencia
    {
        $uc = UnidadConvivencia::create(['domicilio' => 'Calle Fase 3, 1', 'fecha_constitucion' => '2026-01-01']);
        foreach ($miembros as $miembro) {
            $uc->agregarMiembro($miembro->id);
        }

        return $uc;
    }

    /**
     * Lecturas del expediente del titular registradas en la auditoría.
     *
     * @return int
     */
    private function lecturasDelTitular(): int
    {
        return DB::table('audits')
            ->where('ciudadano_id', $this->titular->id)
            ->whereIn('accion', [AccionAuditEnum::Ver->value, AccionAuditEnum::AccesoRestringido->value])
            ->count();
    }

    /**
     * Usuario adscrito a la UO del titular.
     *
     * @return User
     */
    private function usuario(string $alias, string $rol): User
    {
        $usuario = User::create([
            'name' => $alias,
            'email' => "{$alias}@vida360.test",
            'password' => 'secreto',
            'email_verified_at' => now(),
            'primer_acceso' => false,
        ]);
        $usuario->assignRole($rol);

        UsuarioUo::create([
            'usuario_id' => $usuario->id,
            'unidad_organizativa_id' => $this->uo->id,
            'tipo_vinculo' => 'interno',
            'fecha_inicio' => today()->toDateString(),
        ]);

        return $usuario;
    }

    /**
     * Persona identificada.
     *
     * @param array<string, mixed> $atributos
     *
     * @return Ciudadano
     */
    private function persona(string $nombre, string $apellido, array $atributos = []): Ciudadano
    {
        return Ciudadano::factory()->create(array_merge([
            'nombre' => $nombre,
            'apellido1' => $apellido,
            'fecha_nacimiento' => '1980-01-01',
            'sexo' => 'F',
            'nivel_identificacion' => 'identificado',
            'activo' => true,
            'colectivo_extra_protegido' => false,
        ], $atributos));
    }

    /**
     * Historia Social abierta.
     *
     * @return HistoriaSocial
     */
    private function historia(Ciudadano $ciudadano, UnidadOrganizativa $uo): HistoriaSocial
    {
        return HistoriaSocial::create([
            'ciudadano_id' => $ciudadano->id,
            'unidad_organizativa_id' => $uo->id,
            'ciudadano_protegido' => false,
            'estado' => 'abierta',
        ]);
    }
}
