<?php

namespace Modules\Centro\Tests\Feature\TipoCentro;

use App\Filament\Resources\TipoCentroResource;
use App\Filament\Resources\TipoCentroResource\Pages\EditTipoCentro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Centro\Services\TipoCentro\TiposSlotEnUso;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Fase 5 de los bloqueantes de la 1.0, paso 1: duración de la cita, reserva de urgencias y tipo
 * de slot de la rejilla en el tipo de centro (DS-2026-12-03-07) y tipos de slot por tipo (B8).
 */
class CitasYTiposSlotTipoCentroTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private TipoSlot $entrevista;

    private TipoSlot $descanso;

    private TipoSlot $trabajoPropio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
        $this->entrevista = TipoSlot::factory()->create(['nombre' => 'Entrevista', 'duracion_minutos' => 30, 'porcentaje_urgencias' => 20]);
        $this->descanso = TipoSlot::factory()->create(['nombre' => 'Descanso', 'duracion_minutos' => 30, 'porcentaje_urgencias' => 0]);
        $this->trabajoPropio = TipoSlot::factory()->create(['nombre' => 'Trabajo propio', 'duracion_minutos' => 30, 'porcentaje_urgencias' => 0]);
    }

    /** TF-BLQ-47 — Cada tipo de centro queda con los tipos de slot que usaban los horarios de sus centros. */
    #[Test]
    public function tf_blq_47_tipos_de_slot_en_uso(): void
    {
        // La tabla de origen se retiró después (DS-2026-12-26-04): se recrea para probar la copia
        (require module_path('Agenda', 'database/migrations/2026_12_27_200001_drop_horario_centro_tipo_slot_table.php'))->down();
        foreach ([
            [$this->cssNorte, [$this->entrevista, $this->descanso]],
            [$this->cssSur, [$this->descanso, $this->trabajoPropio]],
            [$this->ciamVallecas, [$this->entrevista]],
        ] as [$centro, $tipos]) {
            $horario = HorarioCentro::factory()->create(['centro_id' => $centro->id]);
            DB::table('horario_centro_tipo_slot')->insert(array_map(fn (TipoSlot $t) => ['horario_centro_id' => $horario->id, 'tipo_slot_id' => $t->id], $tipos));
        }

        $this->assertSame(4, app(TiposSlotEnUso::class)->asignar());

        $this->assertEqualsCanonicalizing(
            [$this->entrevista->id, $this->descanso->id, $this->trabajoPropio->id],
            $this->tipoCss->tiposSlot->modelKeys()
        );
        $this->assertSame([$this->entrevista->id], $this->tipoCiam->tiposSlot->modelKeys());
        $this->assertSame(0, $this->tipoVacio->tiposSlot()->count());

        // Idempotente
        $this->assertSame(0, app(TiposSlotEnUso::class)->asignar());
        $this->assertSame(4, DB::table('tipo_centro_tipo_slot')->count());
    }

    /** El administrador fija la duración, la reserva, el tipo de la rejilla y los tipos de ajuste; los centros los heredan. */
    #[Test]
    public function el_administrador_configura_las_citas_del_tipo(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditTipoCentro::class, ['record' => $this->tipoCss->getRouteKey()])
            ->assertFormSet(['duracion_cita_min' => 30, 'porcentaje_urgencias' => 20])
            ->fillForm([
                'duracion_cita_min' => 45,
                'porcentaje_urgencias' => 10,
                'tipo_slot_citas_id' => $this->entrevista->id,
                'tiposSlot' => [$this->descanso->id, $this->trabajoPropio->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $config = app(ConfiguracionEfectivaCentro::class);
        $this->assertSame(45, $config->duracionCita($this->cssNorte));
        $this->assertSame(10, $config->porcentajeUrgencias($this->cssNorte));
        $this->assertTrue($config->tipoSlotCitas($this->cssNorte)?->is($this->entrevista));
        $this->assertSame(['Descanso', 'Trabajo propio'], $config->tiposSlot($this->cssNorte)->pluck('nombre')->all());

        // Un tipo de slot dado de baja no se ofrece para ajustar
        $this->descanso->update(['activo' => false]);
        $this->assertSame(['Trabajo propio'], $config->tiposSlot($this->cssSur)->pluck('nombre')->all());
    }

    /** El tipo del tiempo sobrante lo fija el administrador; uno dado de baja no se usa. */
    #[Test]
    public function el_tipo_del_tiempo_sobrante(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditTipoCentro::class, ['record' => $this->tipoCss->getRouteKey()])
            ->fillForm(['tipo_slot_resto_id' => $this->trabajoPropio->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $config = app(ConfiguracionEfectivaCentro::class);
        $this->assertTrue($config->tipoSlotResto($this->cssNorte->fresh())?->is($this->trabajoPropio));

        $this->trabajoPropio->update(['activo' => false]);
        $this->assertNull($config->tipoSlotResto($this->cssNorte->fresh()));
    }

    /** La duración y la reserva tienen límites [negativo]. */
    #[Test]
    public function la_duracion_y_la_reserva_se_validan(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditTipoCentro::class, ['record' => $this->tipoCss->getRouteKey()])
            ->fillForm(['duracion_cita_min' => 5, 'porcentaje_urgencias' => 101])
            ->call('save')
            ->assertHasFormErrors(['duracion_cita_min', 'porcentaje_urgencias']);

        $this->assertSame([30, 20], [$this->tipoCss->fresh()->duracion_cita_min, $this->tipoCss->fresh()->porcentaje_urgencias]);
    }

    /** Solo el administrador del sistema gestiona el tipo de centro [negativo]: la supervisión de un centro no. */
    #[Test]
    public function la_supervision_no_edita_el_tipo(): void
    {
        $this->actingAs($this->directoraNorte);

        $this->assertFalse(TipoCentroResource::canEdit($this->tipoCss));
    }
}
