<?php

namespace Modules\Supervision\Tests\Feature\Livewire;

use App\Enums\AccionAuditEnum;
use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use App\Services\AuditService;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Intervencion\Http\Livewire\DetalleAccesoDrawer;
use Modules\Supervision\Http\Livewire\AuditoriaPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Detalle de un acceso desde la auditoría de Supervisión: el mismo `DetalleAccesoDrawer` que
 * «Últimos accesos» de la Historia Social, sin historia y con el ámbito del supervisor como
 * visibilidad (`AccesosExpedienteQuery::delAmbito`, la consulta del propio listado).
 *
 * TF-SUP-DET-01 a 06.
 */
class DetalleAccesoSupervisionTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    private UnidadOrganizativa $uoCentro;

    private UnidadOrganizativa $uoParalela;

    /**
     * Supervisor de una UO con centro y una UO paralela fuera de su ámbito.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);

        $raiz = UnidadOrganizativa::create(['nombre' => 'Raíz Det', 'tipo' => 'organizacion', 'parent_id' => null, 'activa' => true]);
        $this->uoCentro = UnidadOrganizativa::create(['nombre' => 'CSS Det', 'tipo' => 'centro', 'parent_id' => $raiz->id, 'activa' => true]);
        $this->uoParalela = UnidadOrganizativa::create(['nombre' => 'CSS Paralela Det', 'tipo' => 'centro', 'parent_id' => $raiz->id, 'activa' => true]);

        $this->supervisor = $this->usuario('sup.det@vida360.test', 'supervision', $this->uoCentro);
        $this->centroParaUo($this->uoCentro);
    }

    /** TF-SUP-DET-01 — El listado de auditoría monta el drawer y ofrece «Ver detalle» en cada fila. */
    #[Test]
    public function el_listado_monta_el_drawer_y_ofrece_ver_detalle(): void
    {
        $acceso = $this->acceso($this->uoCentro, 'Pérez');

        $this->actingAs($this->supervisor);
        Livewire::test(AuditoriaPage::class)
            ->assertSeeHtml('wire:name="intervencion.detalle-acceso-drawer"')
            ->assertSeeHtml("\$dispatch('abrir-detalle-acceso', { id: {$acceso->id} })")
            ->assertSee('Ver detalle');
    }

    /** TF-SUP-DET-02 — El supervisor abre el detalle de un acceso de su ámbito: persona, quién y acción. */
    #[Test]
    public function el_supervisor_abre_el_detalle_de_un_acceso_de_su_ambito(): void
    {
        $acceso = $this->acceso($this->uoCentro, 'Pérez');

        $this->drawer()
            ->dispatch('abrir-detalle-acceso', id: $acceso->id)
            ->assertSet('abierto', true)
            ->assertSee('Detalle del acceso')
            ->assertSee('Ciudadano Pérez')
            ->assertSee($acceso->user->nombreVisible());
    }

    /** TF-SUP-DET-03 [negativo] — Un acceso a una persona fuera de su ámbito no se abre (403). */
    #[Test]
    public function un_acceso_fuera_de_su_ambito_no_se_abre(): void
    {
        $ajeno = $this->acceso($this->uoParalela, 'Ajeno');

        $this->drawer()
            ->dispatch('abrir-detalle-acceso', id: $ajeno->id)
            ->assertForbidden();
    }

    /** TF-SUP-DET-04 [negativo] — Sin la superficie de Supervisión no se monta el drawer sin historia (403). */
    #[Test]
    public function sin_supervision_no_se_monta_sin_historia(): void
    {
        $profesional = $this->usuario('ts.det@vida360.test', 'intervencion', $this->uoCentro);
        $this->actingAs($profesional);

        Livewire::test(DetalleAccesoDrawer::class)->assertForbidden();
    }

    /** TF-SUP-DET-05 — Sin historia no hay «historial completo»: lo es el propio listado. */
    #[Test]
    public function sin_historia_no_se_abre_el_historial_completo(): void
    {
        $this->drawer()->call('abrirLista')->assertNotFound();
    }

    /** TF-SUP-DET-06 [negativo] — La supervisión sola no abre la Historia Social (R2): el registro no se enlaza. */
    #[Test]
    public function la_supervision_sola_no_ve_enlace_a_la_historia(): void
    {
        $historia = $this->historia($this->uoCentro, 'Enlace');
        $profesional = $this->usuario('accede2@vida360.test', 'intervencion', $this->uoCentro);
        app(AuditService::class)->registrarAcceso(user: $profesional, modelo: $historia, accion: AccionAuditEnum::Ver, ciudadanoId: $historia->ciudadano_id);
        $acceso = Audit::latest('id')->firstOrFail();

        $this->drawer()
            ->dispatch('abrir-detalle-acceso', id: $acceso->id)
            ->assertSee('Detalle del acceso')
            ->assertDontSeeHtml(route('intervencion.ciudadano.show', $historia->id));
    }

    /**
     * Drawer como lo monta la auditoría de Supervisión (sin historia).
     *
     * @return Testable<DetalleAccesoDrawer>
     */
    private function drawer(): Testable
    {
        $this->actingAs($this->supervisor);

        return Livewire::test(DetalleAccesoDrawer::class);
    }

    /**
     * Acceso de un profesional a una persona con historia en la UO dada.
     *
     * @return Audit
     */
    private function acceso(UnidadOrganizativa $uo, string $apellido): Audit
    {
        $historia = $this->historia($uo, $apellido);
        $profesional = $this->usuario('accede.'.mb_strtolower($apellido).'@vida360.test', 'intervencion', $uo);

        app(AuditService::class)->registrarAcceso(user: $profesional, modelo: $historia->ciudadano, accion: AccionAuditEnum::Ver, ciudadanoId: $historia->ciudadano_id);

        return Audit::with('user')->latest('id')->firstOrFail();
    }

    /**
     * Persona con historia abierta en una UO.
     *
     * @return HistoriaSocial
     */
    private function historia(UnidadOrganizativa $uo, string $apellido): HistoriaSocial
    {
        $ciudadano = Ciudadano::create(['nombre' => 'Ciudadano', 'apellido1' => $apellido, 'sexo' => 'M', 'fecha_nacimiento' => '1980-01-01']);

        return HistoriaSocial::create(['ciudadano_id' => $ciudadano->id, 'unidad_organizativa_id' => $uo->id, 'estado' => 'abierta', 'fecha_apertura' => today()->toDateString()]);
    }

    /**
     * Usuario con un rol, adscrito a una UO.
     *
     * @return User
     */
    private function usuario(string $email, string $rol, UnidadOrganizativa $uo): User
    {
        $usuario = User::create(['name' => $email, 'email' => $email, 'password' => 'secreto', 'email_verified_at' => now(), 'primer_acceso' => false]);
        $usuario->assignRole($rol);
        UsuarioUo::create(['usuario_id' => $usuario->id, 'unidad_organizativa_id' => $uo->id, 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()->toDateString()]);

        return $usuario;
    }
}
