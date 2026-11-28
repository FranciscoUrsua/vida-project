<?php

namespace Tests\Feature\Auditoria;

use App\Enums\AccionAuditEnum;
use App\Filament\Resources\RolResource\Pages\EditRol;
use App\Filament\Resources\UsuarioResource\Pages\EditUsuario;
use App\Livewire\CambiarContrasena;
use App\Models\Audit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * TF-LHF-18 a 25 — Auditoría de autenticación (L5) y de los permisos de los roles (L6) de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md.
 */
class AutenticacionYRolesTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private const CONTRASENA = 'ClaveDePrueba2026';

    private User $ts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
        $this->ts = $this->usuario('ts.audit', 'intervencion', $this->uoArea);
        // Sin usuario autenticado: no deja rastro de contraseña
        $this->ts->forceFill(['password' => self::CONTRASENA])->save();
    }

    /** TF-LHF-18 — Un login correcto deja una entrada con usuario, IP y fecha. */
    #[Test]
    public function tf_lhf_18_inicio_de_sesion(): void
    {
        $this->post(route('login.post'), ['email' => $this->ts->email, 'password' => self::CONTRASENA])->assertRedirect();

        $entrada = Audit::where('accion', AccionAuditEnum::InicioSesion->value)->sole();
        $this->assertSame($this->ts->id, $entrada->user_id);
        $this->assertNotNull($entrada->ip);
        $this->assertNotNull($entrada->created_at);
        $this->assertNull($entrada->ciudadano_id);
    }

    /** TF-LHF-19 — Un intento fallido deja el identificador escrito y nunca la contraseña. [negativo] */
    #[Test]
    public function tf_lhf_19_inicio_fallido(): void
    {
        $this->post(route('login.post'), ['email' => $this->ts->email, 'password' => 'Equivocada-777'])->assertSessionHasErrors('email');
        $this->post(route('login.post'), ['email' => 'nadie@vida360.test', 'password' => 'Equivocada-888'])->assertSessionHasErrors('email');

        $entradas = Audit::where('accion', AccionAuditEnum::InicioSesionFallido->value)->orderBy('id')->get();
        $this->assertCount(2, $entradas);
        $this->assertSame($this->ts->email, $entradas[0]->contexto['identificador']);
        $this->assertSame($this->ts->id, $entradas[0]->user_id);
        $this->assertSame('nadie@vida360.test', $entradas[1]->contexto['identificador']);
        $this->assertNull($entradas[1]->user_id);
        $this->assertNull($entradas[1]->auditable_id);

        // [negativo] La contraseña escrita no aparece en ninguna columna
        $filas = json_encode(DB::table('audits')->get()->all());
        $this->assertStringNotContainsString('Equivocada', (string) $filas);
    }

    /** TF-LHF-20 — El cierre de sesión deja una entrada. */
    #[Test]
    public function tf_lhf_20_cierre_de_sesion(): void
    {
        $this->actingAs($this->ts)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertSame($this->ts->id, Audit::where('accion', AccionAuditEnum::CierreSesion->value)->sole()->user_id);
    }

    /** TF-LHF-21 — El cambio de la propia contraseña deja una entrada sin la contraseña ni su hash. */
    #[Test]
    public function tf_lhf_21_cambio_de_contrasena_propia(): void
    {
        Livewire::actingAs($this->ts)->test(CambiarContrasena::class)
            ->set('actual', self::CONTRASENA)
            ->set('nueva', 'OtraClaveNueva2027')
            ->set('nuevaConfirmacion', 'OtraClaveNueva2027')
            ->call('guardar')
            ->assertHasNoErrors();

        $entrada = Audit::where('accion', AccionAuditEnum::CambioContrasena->value)->sole();
        $this->assertSame($this->ts->id, $entrada->user_id);
        $this->assertSame($this->ts->id, $entrada->auditable_id);
        $fila = (string) json_encode(DB::table('audits')->where('id', $entrada->id)->first());
        $this->assertStringNotContainsString('OtraClaveNueva2027', $fila);
        $this->assertStringNotContainsString((string) $this->ts->fresh()->password, $fila);
    }

    /** TF-LHF-22 — La contraseña asignada por adm_usuarios deja quién la asignó y a quién. */
    #[Test]
    public function tf_lhf_22_contrasena_asignada(): void
    {
        $admUsuarios = $this->usuario('adm.usuarios', 'adm_usuarios', $this->uoArea);

        Livewire::actingAs($admUsuarios)->test(EditUsuario::class, ['record' => $this->ts->getKey()])
            ->fillForm(['password' => 'AsignadaPorAdmin2026'])
            ->call('save')
            ->assertHasNoFormErrors();

        $entrada = Audit::where('accion', AccionAuditEnum::ContrasenaAsignada->value)->sole();
        $this->assertSame($admUsuarios->id, $entrada->user_id);
        $this->assertSame(User::class, $entrada->auditable_type);
        $this->assertSame($this->ts->id, $entrada->auditable_id);
        $this->assertStringNotContainsString('AsignadaPorAdmin2026', (string) json_encode(DB::table('audits')->get()->all()));
    }

    /** TF-LHF-23 — Quitar y añadir permisos desde RolResource deja añadidos, quitados y autor. */
    #[Test]
    public function tf_lhf_23_permisos_de_un_rol(): void
    {
        $rol = Role::findByName('consulta_basica');
        $actuales = $rol->permissions()->pluck('id')->all();
        $quitado = Permission::findByName('atencion.crear');
        $anadido = Permission::findByName('plan.leer');
        $nuevos = array_values(array_merge(array_diff($actuales, [$quitado->id]), [$anadido->id]));

        Livewire::actingAs($this->admin)->test(EditRol::class, ['record' => $rol->getKey()])
            ->fillForm(['permissions' => $nuevos])
            ->call('save')
            ->assertHasNoFormErrors();

        $entrada = Audit::where('accion', AccionAuditEnum::PermisosRol->value)->sole();
        $this->assertSame($this->admin->id, $entrada->user_id);
        $this->assertSame($rol->id, $entrada->auditable_id);
        $this->assertSame(['plan.leer'], $entrada->contexto['anadidos']);
        $this->assertSame(['atencion.crear'], $entrada->contexto['quitados']);
    }

    /** TF-LHF-24 — El comparador lista el permiso de más del rol; sin diferencias no lista nada; no escribe. */
    #[Test]
    public function tf_lhf_24_comparador(): void
    {
        $this->artisan('permisos:comparar-seeder')
            ->expectsOutputToContain('coinciden con RolesSeeder')
            ->assertSuccessful();

        Role::findByName('supervision')->givePermissionTo('centro.gestionar');
        $filas = DB::table('role_has_permissions')->count();

        $this->artisan('permisos:comparar-seeder')
            ->expectsOutputToContain('supervision')
            ->expectsOutputToContain('+ centro.gestionar')
            ->doesntExpectOutputToContain('coinciden')
            ->assertSuccessful();
        $this->assertSame($filas, DB::table('role_has_permissions')->count());
    }

    /** TF-LHF-25 — La ficha del rol con diferencias muestra el aviso; la de uno sin diferencias, no. */
    #[Test]
    public function tf_lhf_25_aviso_en_rol_resource(): void
    {
        Role::findByName('supervision')->givePermissionTo('centro.gestionar');

        Livewire::actingAs($this->admin)->test(EditRol::class, ['record' => Role::findByName('supervision')->getKey()])
            ->assertSee('no coinciden con los del código')
            ->assertSee('centro.gestionar');

        Livewire::actingAs($this->admin)->test(EditRol::class, ['record' => Role::findByName('intervencion')->getKey()])
            ->assertDontSee('no coinciden con los del código');
    }
}
