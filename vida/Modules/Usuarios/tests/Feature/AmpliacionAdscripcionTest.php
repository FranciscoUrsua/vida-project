<?php

namespace Modules\Usuarios\Tests\Feature;

use App\Filament\Resources\UsuarioResource\Pages\EditUsuario;
use App\Models\User;
use App\Models\UsuarioUo;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Supervision\Http\Livewire\AprobacionesPage;
use Modules\Usuarios\Models\AmpliacionAdscripcion;
use Modules\Usuarios\Services\AmpliacionAdscripcionService;
use Modules\Usuarios\Services\SolicitudesAprobacion;
use Modules\Usuarios\Tests\Concerns\AprobacionRolesTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Una adscripción nueva no lleva un rol con aprobación previa a otro centro hasta que se aprueba
 * (DS-2026-12-27-02).
 */
class AmpliacionAdscripcionTest extends TestCase
{
    use AprobacionRolesTestSetup;
    use RefreshDatabase;

    private User $admJunta;

    private User $supSur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAprobaciones();
        $this->coordinador->syncRoles(['supervision']);
        // Con ficha de profesional y agenda en el centro nuevo, adscribirse da horario
        $ficha = $this->directoraSur->profesional->replicate();
        $ficha->save();
        $this->coordinador->forceFill(['profesional_id' => $ficha->id])->save();
        HorarioCentro::create([
            'centro_id' => $this->cssSur->id, 'nombre' => 'Horario CSS Sur', 'dias_laborables' => [1, 2, 3, 4, 5],
            'hora_apertura' => '08:00', 'hora_cierre' => '18:00', 'hora_inicio_atencion' => '09:00', 'hora_fin_atencion' => '14:00',
            'buffer_inicio_minutos' => 0, 'buffer_fin_minutos' => 0, 'vigente_desde' => '2026-01-01', 'activo' => true,
        ]);
        $this->admJunta = $this->usuario('adm.junta', 'adm_usuarios', $this->uoJuntaNorte);
        // La Junta es la raíz: sin superior común, resuelve el supervisor competente del CSS Sur
        $this->supSur = $this->aprobador('sup.css.sur', $this->uoCssSur);
    }

    /** @return Testable<Component> */
    private function anadirDesdeFilament(User $usuario, int $uoId): Testable
    {
        $formulario = Livewire::actingAs($this->admJunta)->test(EditUsuario::class, ['record' => $usuario->getRouteKey()]);
        $filas = $formulario->get('data.adscripciones');
        $filas['nueva'] = ['unidad_organizativa_id' => $uoId, 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()->toDateString(), 'fecha_fin' => null];

        return $formulario->set('data.adscripciones', $filas)->call('save')->assertHasNoFormErrors();
    }

    private function assertSoloCssNorte(): void
    {
        $this->assertSame([$this->uoCssNorte->id], $this->coordinador->fresh()->uoSubtreeIds());
        $this->assertSame([$this->uoCssNorte->id], $this->coordinador->adscripcionesVigentes()->pluck('unidad_organizativa_id')->all());
        $this->assertSame(0, PerfilHorarioProfesional::where('usuario_id', $this->coordinador->id)->where('centro_id', $this->cssSur->id)->count());
    }

    /** TF-APR-30 — Queda pendiente sin dar ámbito ni horario; al aprobarla, es una adscripción normal. */
    #[Test]
    public function tf_apr_30_pendiente_hasta_aprobarla(): void
    {
        $this->anadirDesdeFilament($this->coordinador, $this->uoCssSur->id);

        $ampliacion = AmpliacionAdscripcion::sole();
        $this->assertSame(AmpliacionAdscripcion::PENDIENTE, $ampliacion->estado);
        $this->assertSoloCssNorte();
        $this->assertTrue($this->coordinador->fresh()->hasRole('supervision'), 'Conserva lo que ya tenía');

        // Guardar otra vez no la duplica, y quien la pidió no la aprueba
        $this->anadirDesdeFilament($this->coordinador, $this->uoCssSur->id);
        $this->assertSame(1, AmpliacionAdscripcion::count());
        $this->assertFalse(Gate::forUser($this->admJunta)->allows('resolver', $ampliacion));

        Livewire::actingAs($this->supSur)->test(AprobacionesPage::class)
            ->assertSee('la adscripción a CSS Sur')
            ->call('aprobarSolicitud', $ampliacion->clave());

        $this->assertSame(AmpliacionAdscripcion::ACTIVADA, $ampliacion->fresh()->estado);
        $this->assertEqualsCanonicalizing([$this->uoCssNorte->id, $this->uoCssSur->id], $this->coordinador->fresh()->uoSubtreeIds());
        $this->assertSame(1, PerfilHorarioProfesional::where('usuario_id', $this->coordinador->id)->where('centro_id', $this->cssSur->id)->count());
    }

    /** TF-APR-31 — [negativo] Denegada o retirada no da acceso y conserva lo anterior; reformulada, vuelve a pedirse. */
    #[Test]
    public function tf_apr_31_denegar_reformular_y_retirar(): void
    {
        $this->anadirDesdeFilament($this->coordinador, $this->uoCssSur->id);
        $ampliacion = AmpliacionAdscripcion::sole();

        $this->resolucion()->denegar($ampliacion, 'No hay plaza.', $this->supSur);
        $this->assertSoloCssNorte();
        $this->assertTrue($this->coordinador->fresh()->hasRole('supervision'));

        Livewire::actingAs($this->admJunta)->test(EditUsuario::class, ['record' => $this->coordinador->getRouteKey()])
            ->assertSee('No hay plaza.')
            ->callAction('reformularSolicitud', data: ['solicitud_id' => $ampliacion->clave(), 'operacion' => 'reformular', 'motivo' => 'Plaza creada.'])
            ->assertHasNoActionErrors();
        $this->assertSame(2, $ampliacion->revisiones()->count());
        $this->assertTrue(Gate::forUser($this->supSur)->allows('resolver', $ampliacion));

        app(SolicitudesAprobacion::class)->retirar($ampliacion, $this->admJunta);
        $this->assertFalse(Gate::forUser($this->supSur)->allows('resolver', $ampliacion->fresh()));
        $this->assertSoloCssNorte();
    }

    /** TF-APR-32 — [negativo] Nadie la hace efectiva por otra vía: ni creando, ni moviendo, ni alargando una adscripción. */
    #[Test]
    public function tf_apr_32_sin_atajos(): void
    {
        $adscripcion = $this->coordinador->adscripcionesVigentes()->sole();
        $adscripcion->update(['fecha_fin' => today()->addYear()]);
        $this->actingAs($this->admJunta);

        $datos = ['usuario_id' => $this->coordinador->id, 'unidad_organizativa_id' => $this->uoCssSur->id, 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()];
        foreach ([
            fn () => UsuarioUo::create($datos),
            fn () => UsuarioUo::create(['fecha_inicio' => today()->addWeek()] + $datos),
            fn () => $adscripcion->fresh()->update(['unidad_organizativa_id' => $this->uoCssSur->id]),
            fn () => $adscripcion->fresh()->update(['fecha_fin' => null]),
        ] as $atajo) {
            try {
                $atajo();
                $this->fail('La ampliación necesita aprobación.');
            } catch (DomainException) {
                $this->assertSoloCssNorte();
            }
        }

        // En el formulario, mover la fila existente se para con un aviso
        $formulario = Livewire::test(EditUsuario::class, ['record' => $this->coordinador->getRouteKey()]);
        $formulario->set("data.adscripciones.record-{$adscripcion->id}.unidad_organizativa_id", $this->uoCssSur->id)
            ->call('save')->assertNotified('Esta adscripción no se puede ampliar');
        $this->assertSoloCssNorte();
    }

    /** TF-APR-33 — Sin roles con aprobación previa, la adscripción es efectiva al momento, como siempre. */
    #[Test]
    public function tf_apr_33_sin_rol_previo_es_inmediata(): void
    {
        $tecnica = $this->usuario('ts.css.norte', 'intervencion', $this->uoCssNorte);
        $this->anadirDesdeFilament($tecnica, $this->uoCssSur->id);

        $this->assertSame(0, AmpliacionAdscripcion::count());
        $this->assertSame(2, $tecnica->adscripcionesVigentes()->count());
    }

    /** TF-APR-34 — [negativo] No se aprueba la ampliación de alguien desactivado. */
    #[Test]
    public function tf_apr_34_usuario_desactivado(): void
    {
        $this->anadirDesdeFilament($this->coordinador, $this->uoCssSur->id);
        $this->coordinador->forceFill(['desactivado_en' => now()])->save();

        $this->assertFalse(Gate::forUser($this->supSur)->allows('resolver', AmpliacionAdscripcion::sole()));
    }

    /** TF-APR-35 — [negativo] Tampoco asignando los campos y guardando el modelo: la adscripción queda como estaba. */
    #[Test]
    public function tf_apr_35_guardar_tras_asignar(): void
    {
        $adscripcion = $this->coordinador->adscripcionesVigentes()->sole();
        $adscripcion->update(['fecha_fin' => today()->addMonth()]);
        $antes = $adscripcion->fresh()->getAttributes();
        $this->actingAs($this->admJunta);

        foreach ([['unidad_organizativa_id' => $this->uoCssSur->id], ['fecha_fin' => today()->addYear()]] as $cambio) {
            $copia = $adscripcion->fresh();
            foreach ($cambio as $campo => $valor) {
                $copia->{$campo} = $valor;
            }
            $this->assertThrows(fn () => $copia->save(), DomainException::class);
            $this->assertSame($antes, $adscripcion->fresh()->getAttributes());
        }
    }

    /** TF-APR-36 — Una adscripción nueva se crea ya o queda solicitada, y el formulario avisa solo de lo segundo. */
    #[Test]
    public function tf_apr_36_crear_o_solicitar(): void
    {
        $servicio = app(AmpliacionAdscripcionService::class);
        $datos = fn (int $uoId): array => ['unidad_organizativa_id' => $uoId, 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()->toDateString()];
        $tecnica = $this->usuario('ts.css.norte', 'intervencion', $this->uoCssNorte);

        // Una UO que ya tiene, o un usuario sin roles con aprobación previa
        foreach ([[$this->coordinador, $this->uoCssNorte->id], [$tecnica, $this->uoCssSur->id]] as [$usuario, $uoId]) {
            $resultado = $servicio->crearOSolicitar($usuario, $datos($uoId), $this->admJunta);
            $this->assertSame($datos($uoId), $resultado->datos);
            $this->assertNull($resultado->solicitud);
        }
        $this->assertSame(0, AmpliacionAdscripcion::count());

        $resultado = $servicio->crearOSolicitar($this->coordinador, $datos($this->uoCssSur->id), $this->admJunta);
        $this->assertNull($resultado->datos);
        $this->assertSame(AmpliacionAdscripcion::PENDIENTE, $resultado->solicitud?->estado);
        $this->assertTrue($resultado->solicitud->is(AmpliacionAdscripcion::sole()));
        $this->assertSoloCssNorte();

        $aviso = 'Adscripción pendiente de aprobación';
        $this->anadirDesdeFilament($tecnica, $this->uoCssSur->id)->assertNotNotified($aviso);
        $this->anadirDesdeFilament($this->coordinador, $this->uoCssSur->id)->assertNotified($aviso);
    }
}
