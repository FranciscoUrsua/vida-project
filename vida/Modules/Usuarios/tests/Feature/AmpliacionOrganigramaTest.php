<?php

namespace Modules\Usuarios\Tests\Feature;

use App\Filament\Resources\UnidadOrganizativaResource\Pages\EditUnidadOrganizativa;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Supervision\Http\Livewire\AprobacionesPage;
use Modules\Usuarios\Models\AmpliacionOrganigrama;
use Modules\Usuarios\Tests\Concerns\AprobacionRolesTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Mover una UO en el organigrama no extiende un rol con aprobación previa hasta que se aprueba
 * (Usuarios y permisos §2.8, 28 dic 2026).
 *
 * `jefaJuntaVallecas` tiene supervision en la Junta de Vallecas. Se mueve el CSS Sur de la Junta
 * Norte a la de Vallecas: gana el CSS Sur. Lo resuelve la supervisión del propio CSS Sur.
 */
class AmpliacionOrganigramaTest extends TestCase
{
    use AprobacionRolesTestSetup;
    use RefreshDatabase;

    private User $supSur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAprobaciones();
        $this->supSur = $this->aprobador('sup.css.sur', $this->uoCssSur);
    }

    private function mover(UnidadOrganizativa $uo, ?UnidadOrganizativa $padre): void
    {
        $uo->fresh()->update(['parent_id' => $padre?->id]);
    }

    private function alcanza(User $usuario, UnidadOrganizativa $uo): bool
    {
        return in_array($uo->id, $usuario->fresh()->uoSubtreeIds(), true);
    }

    /** TF-APR-37 — Queda pendiente y sin acceso, conserva lo que tenía, y al aprobarla entra en su ámbito. */
    #[Test]
    public function tf_apr_37_pendiente_hasta_aprobarla(): void
    {
        $this->actingAs($this->admin);
        $this->mover($this->uoCssSur, $this->uoJuntaVallecas);

        $ampliacion = AmpliacionOrganigrama::sole();
        $this->assertSame([$this->jefaJuntaVallecas->id, $this->uoCssSur->id, $this->admin->id, 'pendiente'],
            [$ampliacion->usuario_id, $ampliacion->unidad_organizativa_id, $ampliacion->solicitada_por, $ampliacion->estado]);
        $this->assertSame($this->uoJuntaVallecas->id, $this->uoCssSur->fresh()->parent_id);
        $this->assertFalse($this->alcanza($this->jefaJuntaVallecas, $this->uoCssSur));
        $this->assertTrue($this->alcanza($this->jefaJuntaVallecas, $this->uoCiamVallecas));
        $this->assertTrue($this->jefaJuntaVallecas->fresh()->hasRole('supervision'));

        Livewire::actingAs($this->supSur)->test(AprobacionesPage::class)
            ->assertSee('la extensión de su ámbito a CSS Sur')
            ->call('aprobarSolicitud', $ampliacion->clave());

        $this->assertSame(AmpliacionOrganigrama::ACTIVADA, $ampliacion->fresh()->estado);
        $this->assertTrue($this->alcanza($this->jefaJuntaVallecas, $this->uoCssSur));
    }

    /** TF-APR-38 — Lo mismo desde Filament y desde un guardado sin usuario autenticado. */
    #[Test]
    public function tf_apr_38_desde_filament_y_desde_consola(): void
    {
        DB::table('tipos_unidad_organizativa')->insertOrIgnore(['codigo' => $this->uoCssSur->tipo, 'nombre' => 'Tipo de prueba']);
        Livewire::actingAs($this->admin)->test(EditUnidadOrganizativa::class, ['record' => $this->uoCssSur->getRouteKey()])
            ->fillForm(['parent_id' => $this->uoJuntaVallecas->id])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame($this->uoCssSur->id, AmpliacionOrganigrama::sole()->unidad_organizativa_id);
        $this->assertFalse($this->alcanza($this->jefaJuntaVallecas, $this->uoCssSur));

        auth()->logout();
        $norte = $this->uoCssNorte->fresh();
        $norte->parent_id = $this->uoJuntaVallecas->id;
        $norte->saveQuietly();

        $consola = AmpliacionOrganigrama::where('unidad_organizativa_id', $this->uoCssNorte->id)->sole();
        $this->assertNull($consola->solicitada_por);
        $this->assertFalse($this->alcanza($this->jefaJuntaVallecas, $this->uoCssNorte));
    }

    /** TF-APR-39 — Denegar no da acceso ni deshace el movimiento; se puede reformular. [negativo] */
    #[Test]
    public function tf_apr_39_denegar_no_da_acceso(): void
    {
        $this->actingAs($this->admin);
        $this->mover($this->uoCssSur, $this->uoJuntaVallecas);
        $ampliacion = AmpliacionOrganigrama::sole();

        $this->resolucion()->denegar($ampliacion, 'No procede.', $this->supSur);

        $this->assertSame('pendiente', $ampliacion->fresh()->estado);
        $this->assertFalse($this->alcanza($this->jefaJuntaVallecas, $this->uoCssSur));
        $this->assertTrue($this->alcanza($this->jefaJuntaVallecas, $this->uoCiamVallecas));
        $this->assertSame($this->uoJuntaVallecas->id, $this->uoCssSur->fresh()->parent_id);
        $this->assertTrue($this->requisitos()->hayQueReformular($ampliacion->fresh()));
    }

    /** TF-APR-40 — Sin ampliar a nadie, o sin roles con aprobación previa, no hay solicitud. [negativo] */
    #[Test]
    public function tf_apr_40_sin_ampliacion_no_hay_solicitud(): void
    {
        $tecnica = $this->usuario('ts.junta.vallecas', 'intervencion', $this->uoJuntaVallecas);

        // A la raíz: nadie gana nada
        $this->mover($this->uoCssNorte, null);
        // Dentro de lo que ya tenía quien está adscrito al Área
        $this->mover($this->uoIgualdad, $this->uoPrimaria);
        $this->assertSame(0, AmpliacionOrganigrama::where('usuario_id', $this->admin->id)->count());
        AmpliacionOrganigrama::query()->delete();

        $this->mover($this->uoCssSur, $this->uoJuntaVallecas);
        $this->assertSame([$this->jefaJuntaVallecas->id], AmpliacionOrganigrama::pluck('usuario_id')->all());
        $this->assertTrue($this->alcanza($tecnica, $this->uoCssSur), 'Sin rol con aprobación previa, es inmediato');
    }

    /** TF-APR-41 — Nadie afectado la aprueba: ni la suya, ni la de otra persona a quien amplía el mismo movimiento, ni quien movió la UO. [negativo] */
    #[Test]
    public function tf_apr_41_los_afectados_no_aprueban(): void
    {
        $afectada = $this->aprobador('sup.junta.vallecas', $this->uoJuntaVallecas);
        $this->actingAs($this->admin);
        $this->mover($this->uoCssSur, $this->uoJuntaVallecas);
        $suya = AmpliacionOrganigrama::where('usuario_id', $afectada->id)->sole();
        $ajena = AmpliacionOrganigrama::where('usuario_id', $this->jefaJuntaVallecas->id)->sole();

        foreach ([[$afectada, $suya], [$afectada, $ajena], [$this->admin, $ajena]] as [$actor, $solicitud]) {
            $this->assertFalse(Gate::forUser($actor->fresh())->allows('resolver', $solicitud));
            $this->assertThrows(fn () => $this->resolucion()->aprobar($solicitud, $actor->fresh()), AuthorizationException::class);
        }
        $this->assertFalse($this->alcanza($afectada, $this->uoCssSur));

        // Con la suya aprobada, ya es competente sobre el CSS Sur
        $this->resolucion()->aprobar($suya, $this->supSur);
        $this->assertTrue(Gate::forUser($afectada->fresh())->allows('resolver', $ajena->fresh()));
    }

    /** TF-APR-42 — Si la UO sale del ámbito antes de resolverse, la solicitud queda sin efecto; si vuelve, se pide otra vez. [negativo] */
    #[Test]
    public function tf_apr_42_vuelve_a_su_sitio(): void
    {
        $this->mover($this->uoCssSur, $this->uoJuntaVallecas);
        $this->mover($this->uoCssSur, $this->uoJuntaNorte);
        $this->assertSame(['sin_efecto'], AmpliacionOrganigrama::pluck('estado')->all());

        $this->mover($this->uoCssSur, $this->uoJuntaVallecas);
        $this->assertSame(['sin_efecto', 'pendiente'], AmpliacionOrganigrama::orderBy('id')->pluck('estado')->all());
        $this->assertFalse($this->alcanza($this->jefaJuntaVallecas, $this->uoCssSur));
    }

    /** TF-APR-43 — Lo que ya tenía y se mueve dentro de una UO pendiente sigue siendo suyo. */
    #[Test]
    public function tf_apr_43_conserva_lo_que_ya_tenia(): void
    {
        $departamento = $this->uo('Departamento ajeno', 'departamento', $this->uoJuntaNorte);
        $this->mover($departamento, $this->uoJuntaVallecas);
        $this->mover($this->uoCiamVallecas, $departamento);

        $this->assertFalse($this->alcanza($this->jefaJuntaVallecas, $departamento));
        $this->assertFalse($this->alcanza($this->jefaJuntaVallecas, $this->uo('UO nueva', 'departamento', $departamento)), 'Lo que se crea dentro tampoco entra');
        $this->assertTrue($this->alcanza($this->jefaJuntaVallecas, $this->uoCiamVallecas));

        // Y deja de serlo si sale del todo de su ámbito
        $this->mover($this->uoCiamVallecas, $this->uoJuntaNorte);
        $this->assertFalse($this->alcanza($this->jefaJuntaVallecas, $this->uoCiamVallecas));
    }
}
