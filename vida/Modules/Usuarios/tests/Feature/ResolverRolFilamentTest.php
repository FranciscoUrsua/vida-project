<?php

namespace Modules\Usuarios\Tests\Feature;

use App\Filament\Resources\UsuarioResource\Pages\EditUsuario;
use App\Filament\Resources\UsuarioResource\Pages\ListUsuarios;
use App\Models\User;
use Database\Seeders\ConfiguracionRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Mensajes\Models\Alerta;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\AsignacionRolesService;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Aprobar y denegar solicitudes de rol desde Filament (TF-LHF-32 y 33; fase 4 de low
 * hanging fruit, punto 4).
 *
 * La acción sale en la fila y en la ficha del usuario a quien llega a ellas (adm_sistema y
 * adm_usuarios) y puede resolver la solicitud con las reglas de siempre
 * (ResolucionRolesService): en la práctica, la supervisión competente que además administra
 * usuarios y `adm_sistema` cuando no hay supervisor competente (decisión del 29 nov 2026).
 */
class ResolverRolFilamentTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private User $admUsuarios;

    private User $coordCss;

    /**
     * Escenario de Tipo de Centro; la directora del CSS Norte también administra usuarios.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
        $this->seed(ConfiguracionRolesSeeder::class);

        $this->admUsuarios = $this->usuario('adm.usuarios', 'adm_usuarios', $this->uoArea);
        $this->coordCss = $this->usuario('coord.css', 'intervencion', $this->uoCssNorte);
        $this->directoraNorte->syncRoles(['supervision', 'adm_usuarios']);
    }

    /**
     * Solicitud del rol `supervision` para un usuario, hecha por quien se indique.
     *
     * @param User $usuario
     * @param User $asignadoPor
     *
     * @return UsuarioRol
     */
    private function solicitudDe(User $usuario, User $asignadoPor): UsuarioRol
    {
        $solicitud = app(AsignacionRolesService::class)->asignar($usuario, Role::where('name', 'supervision')->firstOrFail(), $asignadoPor);
        $this->assertSame('pendiente_aprobacion', $solicitud->estado);

        return $solicitud;
    }

    /** TF-LHF-32 — La supervisión competente aprueba desde la ficha del usuario y deniega desde la fila. */
    #[Test]
    public function tf_lhf_32_aprobar_desde_filament(): void
    {
        $solicitud = $this->solicitudDe($this->coordCss, $this->admUsuarios);

        Livewire::actingAs($this->directoraNorte)
            ->test(EditUsuario::class, ['record' => $this->coordCss->getRouteKey()])
            ->assertActionVisible('resolverRol')
            ->callAction('resolverRol', data: ['solicitud_id' => $solicitud->id, 'decision' => 'aprobar'])
            ->assertHasNoActionErrors();

        // Lo mismo que desde el escritorio: rol efectivo y aviso al usuario
        $this->assertSame('activo', $solicitud->fresh()->estado);
        $this->assertTrue($this->coordCss->fresh()->hasRole('supervision'));
        $this->assertTrue(Alerta::where('origen_type', UsuarioRol::class)->where('origen_id', $solicitud->id)
            ->where('destinatario_usuario_id', $this->coordCss->id)->where('titulo', 'like', '%aprobada%')->exists());

        // Denegar desde la fila exige motivo
        $otro = $this->usuario('ts.css', 'intervencion', $this->uoCssNorte);
        $otraSolicitud = $this->solicitudDe($otro, $this->admUsuarios);

        Livewire::actingAs($this->directoraNorte)->test(ListUsuarios::class)
            ->assertTableActionVisible('resolverRol', $otro)
            ->assertTableActionHidden('resolverRol', $this->coordCss)
            ->callTableAction('resolverRol', $otro, data: ['solicitud_id' => $otraSolicitud->id, 'decision' => 'denegar'])
            ->assertHasTableActionErrors(['motivo']);
        $this->assertSame('pendiente_aprobacion', $otraSolicitud->fresh()->estado);

        Livewire::actingAs($this->directoraNorte)->test(ListUsuarios::class)
            ->callTableAction('resolverRol', $otro, data: ['solicitud_id' => $otraSolicitud->id, 'decision' => 'denegar', 'motivo' => 'No le corresponde'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('denegado', $otraSolicitud->fresh()->estado);
        $this->assertFalse($otro->fresh()->hasRole('supervision'));
    }

    /** TF-LHF-33 — `adm_sistema` no ve la acción sobre una asignación hecha por él. [negativo] */
    #[Test]
    public function tf_lhf_33_aprobar_lo_propio(): void
    {
        // Sin supervisores competentes, la resuelve adm_sistema… salvo la que asignó él
        $this->coordPrimaria->syncRoles([]);
        $this->directoraNorte->syncRoles([]);

        $propia = $this->solicitudDe($this->coordCss, $this->admin);
        $otro = $this->usuario('ts.css', 'intervencion', $this->uoCssNorte);
        $ajena = $this->solicitudDe($otro, $this->admUsuarios);

        Livewire::actingAs($this->admin)
            ->test(EditUsuario::class, ['record' => $this->coordCss->getRouteKey()])
            ->assertActionHidden('resolverRol');

        Livewire::actingAs($this->admin)->test(ListUsuarios::class)
            ->assertTableActionHidden('resolverRol', $this->coordCss)
            // Control: la que asignó otro sí le sale
            ->assertTableActionVisible('resolverRol', $otro);

        // adm_usuarios sin supervisión tampoco la ve
        Livewire::actingAs($this->admUsuarios)->test(ListUsuarios::class)
            ->assertTableActionHidden('resolverRol', $this->coordCss)
            ->assertTableActionHidden('resolverRol', $otro);

        $this->assertSame('pendiente_aprobacion', $propia->fresh()->estado);
        $this->assertSame('pendiente_aprobacion', $ajena->fresh()->estado);
    }
}
