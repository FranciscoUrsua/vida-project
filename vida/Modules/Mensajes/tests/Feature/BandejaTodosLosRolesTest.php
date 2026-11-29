<?php

namespace Modules\Mensajes\Tests\Feature;

use App\Models\User;
use App\Support\Menu\EntradaMenu;
use App\Support\Menu\RegistroMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Ciudadania\Tests\Concerns\ConsultaBasicaTestSetup;
use Modules\Mensajes\Enums\DestinatarioType;
use Modules\Mensajes\Enums\TipoAlerta;
use Modules\Mensajes\Http\Livewire\ControlAlertasPage;
use Modules\Mensajes\Livewire\BandejaAlertas;
use Modules\Mensajes\Models\Alerta;
use Modules\Mensajes\Services\AlertaService;
use Modules\Usuarios\Models\UsuarioRol;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Bandeja de alertas para todos los roles operativos y su seguimiento (fase 5 de low hanging
 * fruit): TF-LHF-39 (Control de alertas sin corte a 100), TF-LHF-41 (bandeja para
 * `consulta_basica`, L8), TF-LHF-42 (un aviso por usuario) y TF-LHF-43 (enlace al origen).
 *
 * Escenario de la fase 4: `$ventanillaNorte` (`consulta_basica`) y `$adminNorte`
 * (`tramitacion`) en el CSS Norte, que supervisa `$directoraNorte`. Lunes 2 nov 2026.
 */
class BandejaTodosLosRolesTest extends TestCase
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

    /** TF-LHF-39 — Con 120 alertas recientes, Control de alertas pagina y la página 2 contiene las que faltan. */
    #[Test]
    public function tf_lhf_39_control_de_alertas_sin_corte(): void
    {
        $servicio = app(AlertaService::class);
        for ($i = 1; $i <= 120; $i++) {
            $alerta = $servicio->crear($this->aviso(sprintf('Aviso %03d', $i), $this->ventanillaNorte->id));
            // La 120 es la más reciente
            $alerta->forceFill(['created_at' => now()->subMinutes(121 - $i)])->save();
        }

        $control = Livewire::actingAs($this->directoraNorte)->test(ControlAlertasPage::class)->set('filtro', 'recientes');
        $pagina1 = $control->get('alertasEquipo');
        $this->assertSame(120, $pagina1->total());
        $this->assertCount(100, $pagina1->items());
        $control->assertSee('Aviso 120')->assertSee('Aviso 021')->assertDontSee('Aviso 020');

        // Antes, las 20 más antiguas no se veían nunca
        $control->call('gotoPage', 2);
        $pagina2 = $control->get('alertasEquipo');
        $this->assertSame(
            array_map(fn (int $i) => sprintf('Aviso %03d', $i), range(20, 1)),
            collect($pagina2->items())->pluck('titulo')->all()
        );
        $control->assertSee('Aviso 001')->assertDontSee('Aviso 021');
    }

    /** TF-LHF-41 — La bandeja responde 200 a `consulta_basica` y lista sus avisos de solicitud de cita; sin el permiso, 403. */
    #[Test]
    public function tf_lhf_41_bandeja_para_consulta_basica(): void
    {
        $this->solicitarCita();

        $this->actingAs($this->ventanillaNorte)
            ->get(route('intervencion.mensajes.index', 'avisos'))
            ->assertOk()
            ->assertSee('Nueva solicitud de cita');
        $this->assertContains('bandeja.avisos', $this->entradasDelMenu($this->ventanillaNorte));

        // Tramitación también la tiene, con su layout
        $this->actingAs($this->adminNorte)
            ->get(route('intervencion.mensajes.index', 'avisos'))
            ->assertOk()
            ->assertSee(config('app.name').' — Tramitación', false);

        // [negativo] Sin `mensajes.bandeja`, ni ruta ni menú
        Role::findByName('consulta_basica')->revokePermissionTo('mensajes.bandeja');
        $this->ventanillaNorte->refresh();
        $this->actingAs($this->ventanillaNorte)->get(route('intervencion.mensajes.index', 'avisos'))->assertForbidden();
        $this->assertNotContains('bandeja.avisos', $this->entradasDelMenu($this->ventanillaNorte));
    }

    /** TF-LHF-42 — Quien tiene `consulta_basica` y `tramitacion` recibe un solo aviso por solicitud de cita. */
    #[Test]
    public function tf_lhf_42_un_aviso_por_usuario(): void
    {
        $this->ventanillaNorte->assignRole('tramitacion');

        $this->solicitarCita();

        $avisos = fn (User $usuario): int => Alerta::pendientesPara($usuario)->where('titulo', 'Nueva solicitud de cita')->count();
        $this->assertSame(1, $avisos($this->ventanillaNorte));
        // Los demás lo siguen recibiendo: la tramitadora sola, por su rol
        $this->assertSame(1, $avisos($this->adminNorte));

        // [negativo] Si todos los de tramitación ya lo tienen por `consulta_basica`, no se crea un segundo aviso vacío
        $this->adminNorte->assignRole('consulta_basica');
        $antes = Alerta::where('titulo', 'Nueva solicitud de cita')->count();
        $this->solicitarCita();
        $this->assertSame($antes + 1, Alerta::where('titulo', 'Nueva solicitud de cita')->count());
        $this->assertSame(2, $avisos($this->ventanillaNorte));
        $this->assertSame(2, $avisos($this->adminNorte));
    }

    /** TF-LHF-43 — Una alerta de solicitud de rol enlaza a su origen para quien puede abrirlo; sin permiso, sin enlace. */
    #[Test]
    public function tf_lhf_43_enlace_al_origen(): void
    {
        $servicio = app(AlertaService::class);
        foreach ([$this->directoraNorte, $this->ventanillaNorte] as $usuario) {
            $servicio->crear([
                'tipo' => TipoAlerta::Alerta,
                'origen_type' => UsuarioRol::class,
                'origen_id' => 1,
                'titulo' => 'Rol asignado',
                'cuerpo' => 'Revisa la asignación.',
                'destinatario_type' => DestinatarioType::Usuario,
                'destinatario_usuario_id' => $usuario->id,
            ]);
        }

        Livewire::actingAs($this->directoraNorte)->test(BandejaAlertas::class, ['tipo' => 'alerta'])
            ->assertSee('Rol asignado')
            ->assertSee('Ver origen')
            ->assertSee(route('supervision.aprobaciones'));

        // [negativo] Sin la superficie de Supervisión no puede abrir Aprobaciones: sin enlace
        Livewire::actingAs($this->ventanillaNorte)->test(BandejaAlertas::class, ['tipo' => 'alerta'])
            ->assertSee('Rol asignado')
            ->assertDontSee('Ver origen')
            ->assertDontSee(route('supervision.aprobaciones'));

        // Un origen sin pantalla de destino no lleva enlace
        $servicio->crear($this->aviso('Aviso sin destino', $this->directoraNorte->id));
        Livewire::actingAs($this->directoraNorte)->test(BandejaAlertas::class, ['tipo' => 'aviso'])
            ->assertSee('Aviso sin destino')
            ->assertDontSee('Ver origen');
    }

    /**
     * Crea una solicitud de cita en el CSS Norte, que avisa a quienes dan citas allí.
     *
     * @return void
     */
    private function solicitarCita(): void
    {
        app(SolicitudCitaService::class)->crear([
            'ciudadano_id' => $this->pedro->id,
            'centro_id' => $this->cssNorte->id,
            'tipo_cita_id' => TipoCita::generico()->id,
            'urgencia' => 'ordinaria',
            'destino' => 'profesional_concreto',
            'profesional_destino_id' => $this->tsNorte->id,
        ], $this->tsNorte);
    }

    /**
     * Datos de un aviso a un usuario, sin pantalla de origen.
     *
     * @param string $titulo
     * @param int $usuarioId
     *
     * @return array<string, mixed>
     */
    private function aviso(string $titulo, int $usuarioId): array
    {
        return [
            'tipo' => TipoAlerta::Aviso,
            'origen_type' => 'prueba',
            'origen_id' => 1,
            'titulo' => $titulo,
            'cuerpo' => 'Cuerpo del aviso',
            'destinatario_type' => DestinatarioType::Usuario,
            'destinatario_usuario_id' => $usuarioId,
        ];
    }

    /**
     * Claves de las entradas del menú operativo del usuario.
     *
     * @param User $usuario
     *
     * @return list<string>
     */
    private function entradasDelMenu(User $usuario): array
    {
        return collect(RegistroMenu::para($usuario))->flatten()->map(fn (EntradaMenu $e) => $e->clave)->values()->all();
    }
}
