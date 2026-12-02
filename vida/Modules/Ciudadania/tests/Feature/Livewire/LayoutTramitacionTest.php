<?php

namespace Modules\Ciudadania\Tests\Feature\Livewire;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ciudadania\Tests\Concerns\ConsultaBasicaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Ficha, buscador y alta con el layout del usuario (TF-LHF-40; paso 5.3 de la fase 5 de low
 * hanging fruit): `User::layoutOperativo()` en lugar de fijar `layouts.operativo`. Rótulo del
 * layout operativo por usuario (TF-LHF-41, petición del desarrollador del 1 dic, DS-2026-12-01-20):
 * «Consulta» para quien no tiene superficie de trabajo propia ni supervisión.
 */
class LayoutTramitacionTest extends TestCase
{
    use ConsultaBasicaTestSetup;
    use RefreshDatabase;

    /**
     * Escenario de la fase 4.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsultaBasica();
    }

    /** TF-LHF-40 — Un usuario `tramitacion` abre ficha, buscador y alta con su layout; los demás roles, sin cambios. */
    #[Test]
    public function tf_lhf_40_layout_de_tramitacion(): void
    {
        $tramitacion = config('app.name').' — Tramitación';
        $intervencion = config('app.name').' — Intervención';
        $paginas = [
            'Ficha del ciudadano' => route('ciudadania.ciudadano.ficha', $this->pedro),
            'Buscar ciudadano/a' => route('ciudadania.buscar'),
            'Alta de ciudadano/a' => route('ciudadania.alta'),
        ];

        foreach ($paginas as $seccion => $url) {
            $this->actingAs($this->adminNorte)->get($url)
                ->assertOk()
                ->assertSee($tramitacion, false)
                ->assertDontSee($intervencion, false)
                // La barra superior nombra la pantalla también en el layout de tramitación
                ->assertSee($seccion, false);

            // [negativo] consulta_basica sigue con el layout operativo, rotulado «Consulta» (TF-LHF-41)
            $this->actingAs($this->ventanillaNorte)->get($url)
                ->assertOk()
                ->assertSee(config('app.name').' — Consulta', false)
                ->assertDontSee($intervencion, false)
                ->assertDontSee($tramitacion, false);
        }
    }

    /** TF-LHF-41 — El layout operativo dice «Consulta» a `consulta_basica` e «Intervención» a quien lleva casos, también en pantallas de layout fijo. */
    #[Test]
    public function tf_lhf_41_rotulo_consulta(): void
    {
        $this->assertSame('Consulta', $this->ventanillaNorte->areaOperativa());
        $this->assertSame('Intervención', $this->tsNorte->areaOperativa());

        // El buscador fija `layouts.operativo` o usa el del usuario: el rótulo sale del usuario
        $this->actingAs($this->ventanillaNorte)->get(route('ciudadania.buscar'))
            ->assertOk()
            ->assertSee('<span>Consulta</span>', false)
            ->assertDontSee('<span>Intervención</span>', false);

        // [negativo] la trabajadora social conserva «Intervención»
        $this->actingAs($this->tsNorte)->get(route('ciudadania.buscar'))
            ->assertOk()
            ->assertSee('<span>Intervención</span>', false)
            ->assertDontSee('<span>Consulta</span>', false);
    }

    /**
     * TF-QC-02 — Layout y rótulo, rol por rol, salen del mismo criterio y no se contradicen:
     * «Consulta» solo aparece con `layouts.operativo` (informe de calidad del 2026-12-02, hallazgo 5).
     */
    #[Test]
    public function tf_qc_02_layout_y_rotulo_por_rol(): void
    {
        $esperado = [
            'supervision' => ['layouts.supervision', 'Supervisión'],
            'intervencion' => ['layouts.operativo', 'Intervención'],
            'tramitacion' => ['layouts.tramitacion', 'Tramitación'],
            'consulta_profesional' => ['layouts.operativo', 'Intervención'],
            'consulta_basica' => ['layouts.operativo', 'Consulta'],
            'adm_usuarios' => ['layouts.operativo', 'Consulta'],
            'adm_sistema' => ['layouts.operativo', 'Consulta'],
        ];

        foreach ($esperado as $rol => [$layout, $rotulo]) {
            $usuario = $this->profesionalCon('qc.'.$rol, $rol, $this->cssNorte, 'Auxiliar administrativo');

            $this->assertSame($layout, $usuario->layoutOperativo(), $rol);
            $this->assertSame($rotulo, $this->rotuloVisible($usuario), $rol);

            // La página real pinta ese rótulo en el título, y nunca «Consulta» fuera del layout operativo
            if ($usuario->can('ciudadano.buscar')) {
                $this->actingAs($usuario)->get(route('ciudadania.buscar'))
                    ->assertOk()
                    ->assertSee(config('app.name').' — '.$rotulo, false);
            }
        }

        // La única diferencia con el criterio por nombre de rol (declarada en el CHANGELOG): con agenda propia y
        // tramitación, el layout operativo, porque la agenda manda
        $mixto = $this->profesionalCon('qc.mixto', 'consulta_profesional', $this->cssNorte, 'Auxiliar administrativo');
        $mixto->assignRole('tramitacion');
        $this->assertSame('layouts.operativo', $mixto->fresh()->layoutOperativo());
        $this->assertSame('Intervención', $mixto->fresh()->areaOperativa());
    }

    /** TF-QC-03 — Lo decide el permiso, no el nombre del rol: un rol nuevo con agenda propia sale «Intervención» y operativo. [negativo] */
    #[Test]
    public function tf_qc_03_decide_el_permiso_no_el_nombre(): void
    {
        Role::create(['name' => 'trabajo_de_calle', 'guard_name' => 'web'])->givePermissionTo('agenda.ver_propia');
        $usuario = $this->profesionalCon('qc.calle', 'trabajo_de_calle', $this->cssNorte, 'Auxiliar administrativo');

        $this->assertSame('Intervención', $usuario->areaOperativa());
        $this->assertSame('layouts.operativo', $usuario->layoutOperativo());

        // Con tramitación además, sigue en el operativo: un criterio por nombre de rol lo habría mandado a tramitación
        $usuario->assignRole('tramitacion');
        $this->assertSame('layouts.operativo', $usuario->fresh()->layoutOperativo());
    }

    /**
     * Rótulo que ve el usuario: el layout de supervisión y el de tramitación llevan el suyo; el operativo, `areaOperativa()`.
     */
    private function rotuloVisible(User $usuario): string
    {
        return match ($usuario->layoutOperativo()) {
            'layouts.supervision' => 'Supervisión',
            'layouts.tramitacion' => 'Tramitación',
            default => $usuario->areaOperativa(),
        };
    }
}
