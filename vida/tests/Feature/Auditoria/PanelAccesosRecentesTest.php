<?php

namespace Tests\Feature\Auditoria;

use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Ciudadania\Http\Livewire\FichaCiudadanoPage;
use Modules\Intervencion\Database\Factories\PlanDeIntervencionFactory;
use Modules\Intervencion\Http\Livewire\AccesosRecientes;
use Modules\Intervencion\Http\Livewire\CiudadanoPage;
use Modules\Intervencion\Http\Livewire\DetalleAccesoDrawer;
use Modules\Intervencion\Models\PlanDeIntervencion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests funcionales — Módulo Auditoría §10.3: los accesos al expediente, fuera de la ficha.
 *
 * El panel «Últimos accesos» está en la Historia Social (widget `AccesosRecientes`, que monta
 * `CiudadanoPage`, y su drawer `DetalleAccesoDrawer`). La ficha del ciudadano no lo pinta ni lo calcula (PG-1, confirmada
 * el 30 nov de 2026): TF-AUD-12 a 15, que probaban una computed de la ficha que nadie pintaba,
 * pasan a probarse sobre la Historia Social como TF-PG-05.
 *
 * @see docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase1-consultas-vistas.md
 * @see docs/modulo-auditoria.md §10.3
 */
class PanelAccesosRecentesTest extends TestCase
{
    use RefreshDatabase;

    private User $tsr;

    private User $profesional;

    private User $supervisor;

    private Ciudadano $ciudadano;

    private UnidadOrganizativa $uo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);

        $this->tsr = User::factory()->create();
        $this->tsr->assignRole('intervencion');

        $this->profesional = User::factory()->create();
        $this->profesional->assignRole('intervencion');

        $this->supervisor = User::factory()->create();
        $this->supervisor->assignRole('supervision');

        $this->ciudadano = Ciudadano::factory()->create();

        $this->uo = UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'UO Panel Accesos Test'],
            ['tipo' => 'centro', 'parent_id' => null, 'activa' => true]
        );

        // El supervisor debe estar adscrito a la UO de la historia para ver todos los accesos
        UsuarioUo::create([
            'usuario_id' => $this->supervisor->id,
            'unidad_organizativa_id' => $this->uo->id,
            'tipo_vinculo' => 'interno',
            'fecha_inicio' => today()->toDateString(),
        ]);

        // Asignar $tsr como profesional de referencia del plan de $ciudadano
        $historia = HistoriaSocial::withoutGlobalScopes()->create([
            'ciudadano_id' => $this->ciudadano->id,
            'unidad_organizativa_id' => $this->uo->id,
            'ciudadano_protegido' => false,
            'estado' => 'abierta',
        ]);

        PlanDeIntervencion::withoutGlobalScopes()->create([
            'historia_id' => $historia->id,
            'tipo' => 'general_asp',
            'tipo_plan_id' => PlanDeIntervencionFactory::tipoPlanPara('general_asp'),
            'profesional_responsable_id' => $this->tsr->id,
            'estado' => 'borrador',
            'fecha_inicio' => today()->toDateString(),
            'objetivos' => 'test',
            'version' => 1,
        ]);
    }

    /**
     * Crea un registro de auditoría directamente sin pasar por el service (sin efectos secundarios).
     */
    private function crearAcceso(User $user, array $overrides = []): Audit
    {
        // forceFill: `created_at` no es asignable en masa y, sin él, los accesos empataban en la
        // fecha y el orden del listado era aleatorio (fallo intermitente en la ejecución en lote)
        return Audit::withoutEvents(function () use ($user, $overrides): Audit {
            $audit = (new Audit)->forceFill(array_merge([
                'user_id' => $user->id,
                'accion' => 'ver',
                'auditable_type' => Ciudadano::class,
                'auditable_id' => $this->ciudadano->id,
                'ciudadano_id' => $this->ciudadano->id,
                'ip' => '127.0.0.1',
                'user_agent' => 'Test Browser/1.0',
            ], $overrides));
            $audit->save();

            return $audit;
        });
    }

    /**
     * Historia Social del ciudadano del escenario.
     *
     * @return HistoriaSocial
     */
    private function historia(): HistoriaSocial
    {
        return HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $this->ciudadano->id)->firstOrFail();
    }

    /**
     * Abre la Historia Social como el usuario (registra la apertura) y devuelve el widget
     * «Últimos accesos» que la página monta (páginas grandes, fase 2).
     *
     * @param User $usuario
     *
     * @return Testable<Component> El widget `AccesosRecientes`.
     */
    private function widgetAccesos(User $usuario): Testable
    {
        Livewire::actingAs($usuario)->test(CiudadanoPage::class, ['historia' => $this->historia()]);

        return Livewire::actingAs($usuario)->test(AccesosRecientes::class, ['historiaId' => $this->historia()->id]);
    }

    /**
     * TF-PG-04 — Abrir la ficha no consulta los accesos al expediente.
     *
     * Antes leía hasta 10 filas de `audits` en cada apertura y no las pintaba. La apertura sí
     * se registra (un INSERT en `mount`), pero no se lee ninguna fila.
     */
    #[Test]
    public function abrir_la_ficha_no_consulta_los_accesos_al_expediente(): void
    {
        $this->crearAcceso($this->profesional);

        $lecturas = [];
        DB::listen(function ($consulta) use (&$lecturas): void {
            if (preg_match('/^\s*select\b.*\bfrom\s+"?audits"?/is', $consulta->sql)) {
                $lecturas[] = $consulta->sql;
            }
        });

        Livewire::actingAs($this->tsr)
            ->test(FichaCiudadanoPage::class, ['ciudadano' => $this->ciudadano->id])
            ->assertOk()
            ->assertDontSee('Últimos accesos');

        $this->assertSame([], $lecturas, 'La ficha ha leído la tabla audits.');
        // La apertura sigue auditada (TF-ACC-01)
        $this->assertSame(1, Audit::where('user_id', $this->tsr->id)->where('ciudadano_id', $this->ciudadano->id)->count());
    }

    /**
     * TF-PG-05 (antes TF-AUD-12) — El TSR asignado ve en la Historia Social todos los accesos.
     */
    #[Test]
    public function el_tsr_asignado_ve_todos_los_accesos_en_la_historia(): void
    {
        $this->crearAcceso($this->tsr);
        $this->crearAcceso($this->profesional);
        $this->crearAcceso($this->supervisor);

        $accesos = $this->widgetAccesos($this->tsr)
            ->assertSee('Últimos accesos')
            ->get('accesos');

        // La propia apertura de la Historia también queda en audits
        $this->assertCount(4, $accesos);
        $this->assertEqualsCanonicalizing(
            [$this->tsr->id, $this->profesional->id, $this->supervisor->id],
            $accesos->pluck('user_id')->unique()->values()->all()
        );
    }

    /**
     * TF-PG-05 (antes TF-AUD-13) — El supervisor de la UO, que además interviene, ve todos los accesos.
     */
    #[Test]
    public function el_supervisor_de_la_uo_ve_todos_los_accesos_en_la_historia(): void
    {
        // Desde R2 (24 nov 2026) la supervisión sola no abre la Historia Social
        $this->supervisor->assignRole('intervencion');
        $this->crearAcceso($this->tsr);
        $this->crearAcceso($this->profesional);

        $accesos = $this->widgetAccesos($this->supervisor)
            ->get('accesos');

        $this->assertCount(3, $accesos);
    }

    /**
     * TF-PG-05 y TF-PG-11 (antes TF-AUD-14) — Un profesional no asignado solo ve sus accesos y no abre los ajenos en el drawer.
     */
    #[Test]
    public function un_profesional_no_asignado_solo_ve_y_abre_sus_propios_accesos(): void
    {
        $ajeno = $this->crearAcceso($this->tsr);
        $propio = $this->crearAcceso($this->profesional);

        $accesos = $this->widgetAccesos($this->profesional)
            ->assertSet('puedeVerTodos', false)
            ->get('accesos');

        $this->assertSame([$this->profesional->id], $accesos->pluck('user_id')->unique()->values()->all());
        $this->assertNotContains($ajeno->id, $accesos->pluck('id')->all());

        Livewire::actingAs($this->profesional)
            ->test(DetalleAccesoDrawer::class, ['historiaId' => $this->historia()->id])
            ->call('abrirDetalle', $ajeno->id)
            ->assertForbidden();

        Livewire::actingAs($this->profesional)
            ->test(DetalleAccesoDrawer::class, ['historiaId' => $this->historia()->id])
            ->call('abrirDetalle', $propio->id)
            ->assertOk();
    }

    /**
     * TF-PG-05 (antes TF-AUD-15) — El listado corto de la Historia Social enseña como máximo 5 accesos, los más recientes.
     */
    #[Test]
    public function el_listado_corto_de_la_historia_muestra_como_maximo_cinco_accesos(): void
    {
        $creados = collect();
        for ($i = 0; $i < 15; $i++) {
            $creados->push($this->crearAcceso($this->tsr, ['created_at' => now()->subMinutes(15 - $i)]));
        }

        $accesos = $this->widgetAccesos($this->tsr)
            ->get('accesos');

        $this->assertCount(5, $accesos);
        $this->assertNotContains($creados->first()->id, $accesos->pluck('id')->all());
    }

    /**
     * TF-PG-10 — La Historia Social monta el widget, que lista los accesos y se pone al día cuando
     * la página avisa de una actuación registrada.
     */
    #[Test]
    public function la_historia_monta_el_widget_y_este_se_refresca_tras_una_actuacion(): void
    {
        $this->crearAcceso($this->profesional);

        Livewire::actingAs($this->tsr)
            ->test(CiudadanoPage::class, ['historia' => $this->historia()])
            ->assertSeeHtml('wire:name="intervencion.accesos-recientes"');

        $widget = Livewire::actingAs($this->tsr)
            ->test(AccesosRecientes::class, ['historiaId' => $this->historia()->id])
            ->assertSee('Últimos accesos')
            ->assertSee('Ver todo');
        $antes = $widget->get('accesos')->count();

        $this->crearAcceso($this->profesional, ['accion' => 'editar']);
        $widget->dispatch('actuacion-registrada');

        $this->assertSame($antes + 1, $widget->get('accesos')->count());
    }

    /**
     * TF-PG-12 — Ni el widget ni su drawer registran otra lectura del expediente: solo la apertura
     * de la página (PG-3). [negativo de auditoría]
     */
    #[Test]
    public function el_widget_y_el_drawer_no_registran_otra_lectura(): void
    {
        $ajeno = $this->crearAcceso($this->profesional);
        $lecturas = fn (): int => Audit::where('user_id', $this->tsr->id)->where('ciudadano_id', $this->ciudadano->id)->count();

        Livewire::actingAs($this->tsr)->test(CiudadanoPage::class, ['historia' => $this->historia()]);
        $this->assertSame(1, $lecturas(), 'La apertura de la Historia Social se registra una vez');

        Livewire::actingAs($this->tsr)
            ->test(AccesosRecientes::class, ['historiaId' => $this->historia()->id])
            ->call('refrescar')
            ->assertOk();
        Livewire::actingAs($this->tsr)
            ->test(DetalleAccesoDrawer::class, ['historiaId' => $this->historia()->id])
            ->call('abrirDetalle', $ajeno->id)
            ->assertOk();

        $this->assertSame(1, $lecturas());
    }

    /**
     * TF-PG-12 (negativo) — Quien no puede ver la Historia Social no monta el widget.
     */
    #[Test]
    public function quien_no_ve_la_historia_no_monta_el_widget(): void
    {
        $tramitacion = User::factory()->create();
        $tramitacion->assignRole('tramitacion');

        Livewire::actingAs($tramitacion)
            ->test(AccesosRecientes::class, ['historiaId' => $this->historia()->id])
            ->assertForbidden();
    }

    /**
     * TF-PG-13 — La ficha del ciudadano no monta el widget de accesos (PG-1).
     */
    #[Test]
    public function la_ficha_no_monta_el_widget_de_accesos(): void
    {
        Livewire::actingAs($this->tsr)
            ->test(FichaCiudadanoPage::class, ['ciudadano' => $this->ciudadano->id])
            ->assertDontSeeHtml('intervencion.accesos-recientes')
            ->assertDontSee('Últimos accesos');
    }

    /**
     * TF-PG-14 — El widget carga los profesionales de una vez: cinco accesos de cinco personas
     * no disparan una consulta de usuario por fila.
     */
    #[Test]
    public function el_widget_no_consulta_un_usuario_por_fila(): void
    {
        foreach (range(1, 5) as $i) {
            $otro = User::factory()->create();
            $this->crearAcceso($otro, ['created_at' => now()->subMinutes($i)]);
        }
        Livewire::actingAs($this->tsr)->test(CiudadanoPage::class, ['historia' => $this->historia()]);

        $deUsuarios = 0;
        DB::listen(function ($consulta) use (&$deUsuarios): void {
            if (preg_match('/^\s*select\b.*\bfrom\s+"?users"?\s+where\s+"?users"?\."?id"?\s+in\b/is', $consulta->sql)
                || preg_match('/^\s*select\b.*\bfrom\s+"?users"?\s+where\s+"?users"?\."?id"?\s*=/is', $consulta->sql)) {
                $deUsuarios++;
            }
        });

        Livewire::actingAs($this->tsr)
            ->test(AccesosRecientes::class, ['historiaId' => $this->historia()->id])
            ->assertOk();

        $this->assertLessThanOrEqual(1, $deUsuarios, 'Se ha consultado un usuario por cada acceso');
    }

    /**
     * TF-AUD-16 — El panel no expone la IP ni el user agent en el HTML.
     */
    #[Test]
    public function el_panel_no_expone_ip_ni_user_agent(): void
    {
        $this->crearAcceso($this->tsr, [
            'ip' => '192.168.1.55',
            'user_agent' => 'Mozilla/5.0 SentinelBrowser/99',
        ]);

        $html = Livewire::actingAs($this->tsr)
            ->test(FichaCiudadanoPage::class, ['ciudadano' => $this->ciudadano->id])
            ->html();

        $this->assertStringNotContainsString('192.168.1.55', $html);
        $this->assertStringNotContainsString('SentinelBrowser', $html);
    }

    /**
     * TF-AUD-17 — La ficha ciudadana no renderiza marcadores visuales de accesos.
     *
     * El marcador visual de accesos propios se muestra en la pantalla de intervencion,
     * no en la ficha ciudadana general.
     */
    #[Test]
    public function la_ficha_ciudadana_no_renderiza_marcadores_visuales_de_accesos(): void
    {
        $this->crearAcceso($this->tsr);
        $this->crearAcceso($this->profesional);

        $html = Livewire::actingAs($this->tsr)
            ->test(FichaCiudadanoPage::class, ['ciudadano' => $this->ciudadano->id])
            ->html();

        // La ficha ciudadana ya no renderiza el panel visual de accesos.
        $this->assertStringNotContainsString('acceso-fila--propio', $html);
    }
}
