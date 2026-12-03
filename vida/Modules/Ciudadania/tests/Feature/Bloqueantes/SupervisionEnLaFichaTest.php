<?php

namespace Modules\Ciudadania\Tests\Feature\Bloqueantes;

use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Modules\Atencion\Models\RegistroAtencion;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use Modules\Prestaciones\Enums\EstadoPrestacionPersona;
use Modules\Prestaciones\Models\Prestacion;
use Modules\Prestaciones\Models\PrestacionPersona;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * La supervisión en la ficha de la persona (B3 y B5 de los bloqueantes de la 1.0): la supervisión
 * sola ve un resumen de las prestaciones activas y no ve las atenciones; con otro rol que lo
 * conceda, da de alta y de baja.
 *
 * @see docs/instrucciones-cli/2026-12-bloqueantes-1-0.md (fase 2, TF-BLQ-12, 13, 15 y 16)
 */
class SupervisionEnLaFichaTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    private const DEMANDA = 'Demanda de la atención de prueba';

    /** Directora del CSS Norte con `supervision` e `intervencion`. */
    private User $directoraConIntervencion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();

        $this->directoraConIntervencion = $this->directoraNorte;
        $this->directoraConIntervencion->assignRole('intervencion');

        $this->prestacionDe('Ayuda a domicilio', EstadoPrestacionPersona::Activa);
        $this->prestacionDe('Teleasistencia', EstadoPrestacionPersona::Concedida);
        RegistroAtencion::factory()->create(['ciudadano_id' => $this->ana->id, 'profesional_id' => $this->tsNorte->id, 'demanda' => self::DEMANDA]);
    }

    /** TF-BLQ-12 — La supervisión sola ve en la ficha el resumen de las prestaciones activas (nombre y estado), sin gestionarlas. */
    #[Test]
    public function tf_blq_12_supervision_sola_ve_el_resumen_de_prestaciones_activas(): void
    {
        $this->actingAs($this->supNorte)->get(route('ciudadania.ciudadano.ficha', $this->ana->id))
            ->assertOk()
            ->assertSee('Ayuda a domicilio')
            ->assertSee(EstadoPrestacionPersona::Activa->label())
            ->assertDontSee('Teleasistencia')
            ->assertDontSee('Suspender')
            ->assertDontSee('Finalizar');

        // Quien interviene las ve todas y las gestiona
        $this->actingAs($this->tsNorte)->get(route('ciudadania.ciudadano.ficha', $this->ana->id))
            ->assertSee('Ayuda a domicilio')
            ->assertSee('Teleasistencia')
            ->assertSee('Suspender');
    }

    /** TF-BLQ-13 — La supervisión sola no ve las atenciones, ni en la ficha ni por la policy; con `intervencion`, sí. [negativo] */
    #[Test]
    public function tf_blq_13_supervision_sola_sin_atenciones(): void
    {
        $atencion = RegistroAtencion::where('demanda', self::DEMANDA)->sole();

        $this->actingAs($this->supNorte)->get(route('ciudadania.ciudadano.ficha', $this->ana->id))
            ->assertOk()
            ->assertDontSee('Historial de atenciones')
            ->assertDontSee(self::DEMANDA);
        $this->assertFalse(Gate::forUser($this->supNorte)->allows('viewAny', RegistroAtencion::class));
        $this->assertFalse(Gate::forUser($this->supNorte)->allows('view', $atencion));

        foreach ([$this->tsNorte, $this->directoraConIntervencion] as $usuario) {
            $this->actingAs($usuario)->get(route('ciudadania.ciudadano.ficha', $this->ana->id))
                ->assertSee('Historial de atenciones')
                ->assertSee(self::DEMANDA);
        }
    }

    /** TF-BLQ-15 — La directora con `intervencion` ve y abre «Alta de ciudadano/a»; la supervisión sola, no. [negativo] */
    #[Test]
    public function tf_blq_15_alta_para_supervision_con_intervencion(): void
    {
        $this->assertTrue(Gate::forUser($this->directoraConIntervencion)->allows('create', Ciudadano::class));
        $this->actingAs($this->directoraConIntervencion)->get(route('ciudadania.alta'))->assertOk();

        $this->assertFalse(Gate::forUser($this->supNorte)->allows('create', Ciudadano::class));
        $this->actingAs($this->supNorte)->get(route('ciudadania.alta'))->assertForbidden();
    }

    /** TF-BLQ-16 — Baja lógica: la supervisión no la impide si otro rol del usuario la concede; la supervisión sola no da de baja. [negativo] */
    #[Test]
    public function tf_blq_16_baja_con_otro_rol(): void
    {
        $sinHistoria = Ciudadano::factory()->create();
        $admConSupervision = $this->admin;
        $admConSupervision->assignRole('supervision');

        $this->assertTrue(Gate::forUser($admConSupervision)->allows('delete', $sinHistoria));
        $this->assertFalse(Gate::forUser($this->supNorte)->allows('delete', $sinHistoria));
    }

    private function prestacionDe(string $nombre, EstadoPrestacionPersona $estado): PrestacionPersona
    {
        return PrestacionPersona::create([
            'ciudadano_id' => $this->ana->id,
            'prestacion_id' => Prestacion::factory()->create(['nombre' => $nombre])->id,
            'estado' => $estado,
            'fecha_concesion' => '2026-11-01',
            'fecha_inicio' => $estado === EstadoPrestacionPersona::Activa ? '2026-11-02' : null,
            'registrada_por_id' => $this->tsNorte->id,
        ]);
    }
}
