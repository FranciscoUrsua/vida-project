<?php

namespace Modules\Usuarios\Tests\Feature;

use App\Enums\AccionAuditEnum;
use App\Filament\Widgets\RolesPendientesWidget;
use App\Models\Audit;
use App\Models\UsuarioUo;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Mensajes\Models\Alerta;
use Modules\Supervision\Http\Livewire\AprobacionesPage;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\AsignacionRolesService;
use Modules\Usuarios\Services\SolicitudesAprobacion;
use Modules\Usuarios\Tests\Concerns\AprobacionRolesTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Quién resuelve una solicitud de rol con aprobación previa cuando el destinatario está en una sola
 * UO (§2.8, regla del 26 y 27 dic 2026): `supervision` y `adm_usuarios` desde una UO orgánicamente
 * superior a la de origen; si no hay nadie, `adm_sistema`. Nunca quien asignó ni el destinatario.
 */
class ResolucionRolesTest extends TestCase
{
    use AprobacionRolesTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAprobaciones();
    }

    /** TF-APR-01 — El superior con ambos roles aprueba desde Aprobaciones; queda aviso y auditoría. */
    #[Test]
    public function tf_apr_01_aprueba_el_superior_con_ambos_roles(): void
    {
        $superior = $this->aprobador('sup.junta', $this->uoJuntaNorte);
        $solicitud = $this->solicitar($this->coordinador);

        Livewire::actingAs($superior)->test(AprobacionesPage::class)
            ->assertSee('rol «supervision»')
            ->call('aprobarSolicitud', $solicitud->clave())
            ->assertDontSee('rol «supervision»');

        $this->assertSame('activo', $solicitud->fresh()->estado);
        $this->assertTrue($this->coordinador->fresh()->hasRole('supervision'));
        $this->assertSame(1, Alerta::where('destinatario_usuario_id', $this->coordinador->id)->where('titulo', 'like', '%aprobada%')->count());

        $entrada = Audit::where('accion', AccionAuditEnum::ResolucionAprobacionRol->value)->sole();
        $this->assertSame($superior->id, $entrada->user_id);
        $this->assertSame([$this->uoCssNorte->id], $entrada->contexto['uo_ids']);

        // Repetir la aprobación no hace nada
        $this->expectException(AuthorizationException::class);
        $this->resolucion()->aprobar($solicitud, $superior);
    }

    /** TF-APR-02 — [negativo] Con aprobador competente, nadie más resuelve, tampoco con una petición directa. */
    #[Test]
    public function tf_apr_02_nadie_mas_resuelve(): void
    {
        $superior = $this->aprobador('sup.junta', $this->uoJuntaNorte);
        $solicitud = $this->solicitar($this->coordinador);

        $rechazados = [
            'destinatario' => $this->coordinador,
            'mismo nivel con ambos roles' => $this->aprobador('sup.css', $this->uoCssNorte),
            'otra rama' => $this->aprobador('sup.vallecas', $this->uoJuntaVallecas),
            // Atención Primaria llega al CSS por la jerarquía funcional, no por la orgánica
            'superior solo funcional' => $this->aprobador('sup.primaria', $this->uoPrimaria),
            'solo supervision' => $this->usuario('solo.sup', 'supervision', $this->uoJuntaNorte),
            'solo adm_usuarios' => $this->usuario('solo.adm', 'adm_usuarios', $this->uoJuntaNorte),
            'adm_sistema con aprobador ordinario' => $this->admin,
        ];

        foreach ($rechazados as $caso => $actor) {
            $this->assertFalse(Gate::forUser($actor)->allows('resolver', $solicitud), $caso);
            foreach ([fn () => $this->resolucion()->aprobar($solicitud, $actor), fn () => $this->resolucion()->denegar($solicitud, 'No', $actor)] as $accion) {
                try {
                    $accion();
                    $this->fail("Debería rechazarse: {$caso}.");
                } catch (AuthorizationException) {
                    $this->assertSinRol($this->coordinador);
                }
            }
        }
        $this->assertSame(0, $solicitud->revisiones()->sole()->resoluciones()->count());

        // Una petición manipulada en Aprobaciones tampoco
        Livewire::actingAs($rechazados['solo supervision'])->test(AprobacionesPage::class)
            ->assertDontSee('rol «supervision»')
            ->call('aprobarSolicitud', $solicitud->clave())->assertForbidden();

        // Un cambio de actor entre listar y resolver: deja de tener uno de los roles
        $this->assertTrue(Gate::forUser($superior)->allows('resolver', $solicitud));
        $superior->syncRoles(['supervision']);
        $this->expectException(AuthorizationException::class);
        $this->resolucion()->aprobar($solicitud, $superior->fresh());
    }

    /** TF-APR-03 — [negativo] Quien asigna no aprueba ni deniega, aunque tenga ambos roles y ámbito. */
    #[Test]
    public function tf_apr_03_el_asignador_no_resuelve(): void
    {
        $asignador = $this->aprobador('sup.junta', $this->uoJuntaNorte);
        $solicitud = $this->solicitar($this->coordinador, $asignador);
        $this->assertFalse(Gate::forUser($asignador)->allows('resolver', $solicitud));

        // Tampoco por estar adscrito, además, a una UO superior a la de origen
        $this->adscribir($asignador, $this->uoCssNorte);
        $desdeAbajo = $this->solicitar($this->tecnicaArea, $asignador, origen: $this->uoCssNorte);
        $this->assertFalse(Gate::forUser($asignador->fresh())->allows('resolver', $desdeAbajo));

        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('No puedes resolver una asignación que has hecho tú.');
        $this->resolucion()->denegar($solicitud, 'Motivo', $asignador);
    }

    /** TF-APR-04 — Sin aprobador ordinario resuelve `adm_sistema`, desde el escritorio. */
    #[Test]
    public function tf_apr_04_respaldo_de_adm_sistema(): void
    {
        $solicitud = $this->solicitar($this->coordinador);

        Livewire::actingAs($this->admin)->test(RolesPendientesWidget::class)
            ->assertSee('adm_sistema (no hay supervisor competente)')
            ->assertTableActionVisible('aprobar', $solicitud->clave())
            ->callTableAction('aprobar', $solicitud->clave());

        $this->assertSame('activo', $solicitud->fresh()->estado);
        $this->assertTrue($this->coordinador->fresh()->hasRole('supervision'));
        $this->assertSame('respaldo', $solicitud->revisiones()->sole()->resoluciones()->sole()->base);
    }

    /** TF-APR-05 — [negativo] `adm_sistema` tampoco resuelve lo que asignó ni lo suyo; otro sí. */
    #[Test]
    public function tf_apr_05_el_respaldo_tambien_es_independiente(): void
    {
        $propia = $this->solicitar($this->coordinador, $this->admin);
        $suya = $this->solicitar($this->admin, $this->asignador);

        foreach ([$propia, $suya] as $solicitud) {
            $this->assertFalse(Gate::forUser($this->admin)->allows('resolver', $solicitud));
        }

        $otro = $this->usuario('admin.dos', 'adm_sistema', $this->uoArea);
        $this->assertTrue(Gate::forUser($otro)->allows('resolver', $propia));
        $this->assertTrue(Gate::forUser($otro)->allows('resolver', $suya));
    }

    /** TF-APR-06 — En la raíz no hay superior: resuelve el respaldo aunque haya alguien con ambos roles. */
    #[Test]
    public function tf_apr_06_asignacion_desde_la_raiz(): void
    {
        $enLaRaiz = $this->aprobador('sup.raiz', $this->uoJuntaNorte);
        $asignador = $this->usuario('adm.raiz', 'adm_usuarios', $this->uoJuntaNorte);
        $solicitud = $this->solicitar($this->coordinador, $asignador);

        $this->assertFalse(Gate::forUser($enLaRaiz)->allows('resolver', $solicitud));
        $this->assertTrue(Gate::forUser($this->admin)->allows('resolver', $solicitud));
    }

    /** TF-APR-07 — Denegar exige motivo, no activa y deja la solicitud abierta para reformular. */
    #[Test]
    public function tf_apr_07_denegar_deja_la_solicitud_abierta(): void
    {
        $superior = $this->aprobador('sup.junta', $this->uoJuntaNorte);
        $solicitud = $this->solicitar($this->coordinador);

        try {
            $this->resolucion()->denegar($solicitud, '  ', $superior);
            $this->fail('Denegar exige motivo.');
        } catch (DomainException) {
            $this->assertFalse($this->requisitos()->hayQueReformular($solicitud));
        }

        $this->resolucion()->denegar($solicitud, 'No coordina el centro.', $superior);

        $this->assertSame('pendiente_aprobacion', $solicitud->fresh()->estado);
        $this->assertSinRol($this->coordinador);
        $this->assertTrue($this->requisitos()->hayQueReformular($solicitud));
        $this->assertFalse(Gate::forUser($superior)->allows('resolver', $solicitud), 'Denegada, no se puede aprobar sin reformular');
        // El motivo llega al destinatario y a quien asignó
        foreach ([$this->coordinador, $this->asignador] as $usuario) {
            $this->assertSame(1, Alerta::where('destinatario_usuario_id', $usuario->id)->where('cuerpo', 'like', '%No coordina el centro.%')->count());
        }
    }

    /**
     * TF-APR-08 — [negativo] Una solicitud anterior, sin origen ni ámbito registrados, no la resuelve
     * nadie hasta reformularla.
     */
    #[Test]
    public function tf_apr_08_solicitud_antigua(): void
    {
        $superior = $this->aprobador('sup.junta', $this->uoJuntaNorte);
        $antigua = UsuarioRol::create([
            'usuario_id' => $this->coordinador->id, 'rol_id' => Role::findByName('supervision')->id,
            'fecha_inicio' => today(), 'asignado_por' => $this->asignador->id, 'estado' => 'pendiente_aprobacion',
        ]);

        foreach ([$superior, $this->admin] as $actor) {
            $this->assertFalse(Gate::forUser($actor)->allows('resolver', $antigua));
        }
        $this->assertTrue($this->requisitos()->hayQueReformular($antigua));

        app(SolicitudesAprobacion::class)->reformular($antigua, $this->asignador, 'Se vuelve a pedir.');
        $this->assertTrue($this->resolucion()->aprobar($antigua, $superior));
    }

    /** TF-APR-09 — El escritorio enseña a quien asignó el estado de lo suyo, sin acciones, y nada ajeno. */
    #[Test]
    public function tf_apr_09_escritorio_de_adm_usuarios(): void
    {
        $solicitud = $this->solicitar($this->coordinador);
        $ajena = $this->solicitar($this->tecnicaIgualdad, $this->usuario('adm.igualdad', 'adm_usuarios', $this->uoIgualdad));

        Livewire::actingAs($this->asignador)->test(RolesPendientesWidget::class)
            ->assertSee($this->coordinador->email)
            ->assertDontSee($ajena->usuario->email)
            ->assertTableActionHidden('aprobar', $solicitud->clave())
            ->assertTableActionHidden('denegar', $solicitud->clave());
    }

    /** TF-APR-10 — Con varias adscripciones, quien asigna elige una suya; la que manda el cliente se comprueba. */
    #[Test]
    public function tf_apr_10_unidad_de_origen(): void
    {
        $this->adscribir($this->asignador, $this->uoCssSur);

        foreach ([null, $this->uoJuntaNorte] as $origen) {
            try {
                $this->solicitar($this->coordinador, origen: $origen);
                $this->fail('Origen sin elegir o ajeno.');
            } catch (DomainException) {
                // Ni la solicitud ni la revisión quedan a medias
                $this->assertSame(0, UsuarioRol::pendientes()->count());
            }
        }

        $solicitud = $this->solicitar($this->coordinador, origen: $this->uoCssSur);
        $this->assertSame($this->uoCssSur->id, $solicitud->revisiones()->sole()->uo_origen_id);
        $this->assertSame(2, UsuarioUo::where('usuario_id', $this->asignador->id)->count());
    }

    /** TF-APR-11 — Los roles con alerta supervisada siguen siendo efectivos al momento. */
    #[Test]
    public function tf_apr_11_alerta_supervisada_intacta(): void
    {
        $asignacion = app(AsignacionRolesService::class)->asignar($this->coordinador, Role::where('name', 'tramitacion')->firstOrFail(), $this->asignador);

        $this->assertSame('activo', $asignacion->estado);
        $this->assertTrue($this->coordinador->fresh()->hasRole('tramitacion'));
        $this->assertSame(0, $asignacion->revisiones()->count());
        $this->assertSame(1, Alerta::where('origen_type', UsuarioRol::class)->where('origen_id', $asignacion->id)->count());
    }
}
