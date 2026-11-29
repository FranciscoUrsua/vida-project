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
use Livewire\Livewire;
use Modules\Ciudadania\Http\Livewire\FichaCiudadanoPage;
use Modules\Intervencion\Database\Factories\PlanDeIntervencionFactory;
use Modules\Intervencion\Http\Livewire\CiudadanoPage;
use Modules\Intervencion\Http\Livewire\DetalleAccesoDrawer;
use Modules\Intervencion\Models\PlanDeIntervencion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests funcionales — Módulo Auditoría §10.3: los accesos al expediente, fuera de la ficha.
 *
 * El panel «Últimos accesos» está en la Historia Social (`CiudadanoPage` y su drawer
 * `DetalleAccesoDrawer`). La ficha del ciudadano no lo pinta ni lo calcula (PG-1, confirmada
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
        return Audit::withoutEvents(fn () => Audit::create(array_merge([
            'user_id' => $user->id,
            'accion' => 'ver',
            'auditable_type' => Ciudadano::class,
            'auditable_id' => $this->ciudadano->id,
            'ciudadano_id' => $this->ciudadano->id,
            'ip' => '127.0.0.1',
            'user_agent' => 'Test Browser/1.0',
        ], $overrides)));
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

        $accesos = Livewire::actingAs($this->tsr)
            ->test(CiudadanoPage::class, ['historia' => $this->historia()])
            ->assertSee('Últimos accesos')
            ->get('accesosRecientes');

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

        $accesos = Livewire::actingAs($this->supervisor)
            ->test(CiudadanoPage::class, ['historia' => $this->historia()])
            ->get('accesosRecientes');

        $this->assertCount(3, $accesos);
    }

    /**
     * TF-PG-05 (antes TF-AUD-14) — Un profesional no asignado solo ve sus accesos y no abre los ajenos en el drawer.
     */
    #[Test]
    public function un_profesional_no_asignado_solo_ve_y_abre_sus_propios_accesos(): void
    {
        $ajeno = $this->crearAcceso($this->tsr);
        $propio = $this->crearAcceso($this->profesional);

        $accesos = Livewire::actingAs($this->profesional)
            ->test(CiudadanoPage::class, ['historia' => $this->historia()])
            ->assertSet('puedeVerTodosLosAccesos', false)
            ->get('accesosRecientes');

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

        $accesos = Livewire::actingAs($this->tsr)
            ->test(CiudadanoPage::class, ['historia' => $this->historia()])
            ->get('accesosRecientes');

        $this->assertCount(5, $accesos);
        $this->assertNotContains($creados->first()->id, $accesos->pluck('id')->all());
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
