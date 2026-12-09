<?php

namespace Modules\Agenda\Tests\Feature\Citas;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\PedidoPor;
use Modules\Agenda\Livewire\Citas\CitaPage;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Agenda\Tests\Concerns\CitasTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P2: una cita confirmada cuya hora ya pasó solo la reprograma la supervisión, como
 * la cancelación retroactiva; lo comprueban el servicio y la policy (TF-CIE-09 y 10).
 */
class ReprogramarPasadaTest extends TestCase
{
    use CitasTestSetup;
    use RefreshDatabase;

    private Cita $deAyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEscenarioCitas();

        // La cita es del miércoles 7 a las 11:00; hoy es jueves 8
        $this->deAyer = $this->citaConfirmada($this->maria, $this->tsr, '2026-10-07');
        $this->assertTrue($this->consulta->can('reprogramar', $this->deAyer), 'Antes de su hora, la reprograma.');
        Carbon::setTestNow('2026-10-08 10:00');
    }

    /** TF-CIE-09 — Un profesional que gestiona citas no reprograma una cita de ayer, tampoco llamando al servicio. [negativo] */
    #[Test]
    public function tf_cie_09_reprogramar_una_cita_pasada(): void
    {
        $this->assertFalse($this->consulta->can('reprogramar', $this->deAyer));

        Livewire::actingAs($this->consulta)->test(CitaPage::class, ['cita' => $this->deAyer])
            ->assertDontSee('Reprogramar</button>', false)
            ->call('abrir', 'reprogramar')
            ->set('formReprogramar.pedido_por', 'ciudadano')
            ->set('formReprogramar.motivo', 'No vino')
            ->call('reprogramar', $this->slotDe($this->tsr, '2026-10-09', '11:00')->id)
            ->assertHasErrors('reprogramar')
            ->assertSee('Solo la supervisión puede reprogramar una cita cuya hora ya pasó.')
            ->call('buscarHuecos')
            ->assertForbidden();

        try {
            app(CitacionService::class)->reprogramar($this->deAyer, $this->slotDe($this->tsr, '2026-10-09', '11:00'), PedidoPor::Ciudadano, 'No vino', $this->consulta);
            $this->fail('El servicio tenía que negarlo.');
        } catch (AuthorizationException $e) {
            $this->assertSame('Solo la supervisión puede reprogramar una cita cuya hora ya pasó.', $e->getMessage());
        }

        $this->assertSame(EstadoCita::Confirmada, $this->deAyer->fresh()->estado);
    }

    /** TF-CIE-10 — La supervisión sí reprograma la cita de ayer. */
    #[Test]
    public function tf_cie_10_la_supervision_si(): void
    {
        $this->assertTrue($this->supervisor->can('reprogramar', $this->deAyer));

        $nueva = app(CitacionService::class)->reprogramar($this->deAyer, $this->slotDe($this->tsr, '2026-10-09', '11:00'), PedidoPor::Centro, 'No pudo venir', $this->supervisor);

        $this->assertSame(EstadoCita::Reprogramada, $this->deAyer->fresh()->estado);
        $this->assertSame(EstadoCita::Confirmada, $nueva->estado);
        $this->assertSame('2026-10-09', $nueva->fecha->toDateString());
    }
}
