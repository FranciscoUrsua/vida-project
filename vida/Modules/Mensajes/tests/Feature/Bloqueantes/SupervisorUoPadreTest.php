<?php

namespace Modules\Mensajes\Tests\Feature\Bloqueantes;

use App\Models\CatalogoSistema;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use App\Services\AmbitoUsuario;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Mensajes\Enums\DestinatarioType;
use Modules\Mensajes\Enums\EstadoAlerta;
use Modules\Mensajes\Enums\TipoAlerta;
use Modules\Mensajes\Http\Livewire\ControlAlertasPage;
use Modules\Mensajes\Models\Alerta;
use Modules\Mensajes\Services\AlertaService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El supervisor de una UO padre sigue a los equipos de las UO descendientes (B10 de los bloqueantes
 * de la 1.0): les envía avisos, recibe sus escaladas si la UO no tiene supervisor propio y ve sus
 * alertas en el seguimiento. Una UO hermana o superior queda fuera.
 *
 * @see docs/instrucciones-cli/2026-12-bloqueantes-1-0.md (fase 2, TF-BLQ-21)
 */
class SupervisorUoPadreTest extends TestCase
{
    use RefreshDatabase;

    private UnidadOrganizativa $departamento;

    private UnidadOrganizativa $servicio;

    private UnidadOrganizativa $hermana;

    private User $coordinacion;

    private User $tecnica;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        CatalogoSistema::create([
            'grupo' => 'sistema.configuracion',
            'clave' => 'horario_laboral_defecto',
            'etiqueta' => 'Horario laboral por defecto',
            'valor' => json_encode(['inicio' => '00:00', 'fin' => '23:59', 'dias_semana' => [1, 2, 3, 4, 5, 6, 7]]),
            'orden' => 1,
            'activo' => true,
        ]);

        $area = UnidadOrganizativa::create(['nombre' => 'Área', 'tipo' => 'area_gobierno', 'activa' => true]);
        $this->departamento = UnidadOrganizativa::create(['nombre' => 'Departamento', 'tipo' => 'departamento', 'parent_id' => $area->id, 'activa' => true]);
        $this->servicio = UnidadOrganizativa::create(['nombre' => 'Servicio', 'tipo' => 'servicio', 'parent_id' => $this->departamento->id, 'activa' => true]);
        $this->hermana = UnidadOrganizativa::create(['nombre' => 'Departamento hermano', 'tipo' => 'departamento', 'parent_id' => $area->id, 'activa' => true]);

        $this->coordinacion = $this->adscrito($this->departamento, 'supervision');
        $this->tecnica = $this->adscrito($this->servicio, 'intervencion');
        app(AmbitoUsuario::class)->olvidar();
    }

    /** TF-BLQ-21 — El supervisor de la UO padre avisa, recibe la escalada y ve el seguimiento de la UO descendiente; no la de una hermana. [negativo] */
    #[Test]
    public function tf_blq_21_supervisor_de_uo_padre(): void
    {
        $alertas = app(AlertaService::class);

        // Avisos: a la UO descendiente, sí; a la hermana, no
        $this->assertTrue(Gate::forUser($this->coordinacion)->allows('crearAvisoUo', [Alerta::class, $this->servicio]));
        $this->assertFalse(Gate::forUser($this->coordinacion)->allows('crearAvisoUo', [Alerta::class, $this->hermana]));
        $aviso = $alertas->crearAvisoSupervisor($this->coordinacion, $this->servicio, 'Reunión de equipo', 'El jueves a las 10:00');
        $this->assertTrue($aviso->destinatarios()->where('usuario_id', $this->tecnica->id)->exists(), 'El aviso llega al equipo de la UO descendiente');

        // Escalada: el servicio no tiene supervisor propio, sube al departamento
        $alerta = $alertas->crear([
            'tipo' => TipoAlerta::Alerta,
            'origen_type' => User::class,
            'origen_id' => $this->tecnica->id,
            'titulo' => 'Alerta sin atender',
            'cuerpo' => 'Vencida sin reconocer',
            'destinatario_type' => DestinatarioType::Usuario,
            'destinatario_usuario_id' => $this->tecnica->id,
        ]);
        $alertas->escalar($alerta);
        $this->assertSame(EstadoAlerta::Escalada, $alerta->fresh()->estado);
        $this->assertSame($this->coordinacion->id, $alerta->fresh()->escalada_a_usuario_id);

        // Seguimiento del equipo: ve las alertas de la técnica del servicio
        $equipo = $this->alertasEquipo($this->coordinacion);
        $this->assertTrue(collect($equipo->items())->contains('id', $alerta->id));

        // [negativo] La coordinación del departamento hermano no ve ni recibe nada del servicio
        $otra = $this->adscrito($this->hermana, 'supervision');
        $this->assertFalse(Gate::forUser($otra)->allows('crearAvisoUo', [Alerta::class, $this->servicio]));
        $equipoAjeno = $this->alertasEquipo($otra);
        $this->assertFalse(collect($equipoAjeno->items())->contains('id', $alerta->id));
    }

    /** @return LengthAwarePaginator<int, Alerta> */
    private function alertasEquipo(User $supervisor): LengthAwarePaginator
    {
        /** @var ControlAlertasPage $pagina */
        $pagina = Livewire::actingAs($supervisor)->test(ControlAlertasPage::class)->instance();

        return $pagina->alertasEquipo;
    }

    private function adscrito(UnidadOrganizativa $uo, string $rol): User
    {
        $usuario = User::factory()->create();
        UsuarioUo::create([
            'usuario_id' => $usuario->id,
            'unidad_organizativa_id' => $uo->id,
            'tipo_vinculo' => 'adscripcion',
            'fecha_inicio' => now()->subYear()->toDateString(),
        ]);
        $usuario->assignRole($rol);

        return $usuario;
    }
}
