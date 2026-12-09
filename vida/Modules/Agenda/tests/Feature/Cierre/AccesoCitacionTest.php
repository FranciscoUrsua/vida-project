<?php

namespace Modules\Agenda\Tests\Feature\Cierre;

use App\Enums\AccionAuditEnum;
use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Livewire\Citas\BandejaCitacionPage;
use Modules\Agenda\Livewire\Citas\CitaPage;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Agenda\Tests\Concerns\CitasTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P5: abrir una solicitud en la bandeja de citación y abrir el detalle de una cita
 * registran el acceso a la persona, como la Agenda del centro (DS-2026-12-02-08); ver la lista, no
 * (TF-CIE-20 y 21).
 */
class AccesoCitacionTest extends TestCase
{
    use CitasTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEscenarioCitas();
    }

    /** TF-CIE-20 — Abrir una solicitud en la bandeja deja una fila de acceso; ver la lista, ninguna. [negativo] */
    #[Test]
    public function tf_cie_20_registro_en_la_bandeja_de_citacion(): void
    {
        $solicitud = app(SolicitudCitaService::class)->crear([
            'ciudadano_id' => $this->maria->id,
            'centro_id' => $this->centro->id,
            'tipo_cita_id' => $this->tipoSeguimiento->id,
            'urgencia' => 'ordinaria',
            'destino' => 'referencia',
        ], $this->consulta);

        $pagina = Livewire::actingAs($this->consulta)->test(BandejaCitacionPage::class)->assertSee($this->maria->nombre);
        $this->assertSame(0, $this->accesos());

        $pagina->call('buscarHuecos', $solicitud->id);
        $this->assertSame(1, $this->accesos());
        $this->assertSame(['pantalla' => 'bandeja_citacion', 'solicitud_id' => $solicitud->id], array_intersect_key(
            (array) Audit::where('ciudadano_id', $this->maria->id)->value('contexto'),
            ['pantalla' => true, 'solicitud_id' => true],
        ));
    }

    /** TF-CIE-21 — Abrir `CitaPage` deja una fila de acceso. */
    #[Test]
    public function tf_cie_21_registro_en_el_detalle_de_cita(): void
    {
        $cita = $this->citaConfirmada($this->maria, $this->tsr, '2026-10-14');
        $this->assertSame(0, $this->accesos());

        Livewire::actingAs($this->consulta)->test(CitaPage::class, ['cita' => $cita])->assertOk();

        $this->assertSame(1, $this->accesos());
        $this->assertSame('cita', Audit::where('ciudadano_id', $this->maria->id)->value('contexto')['pantalla'] ?? null);
    }

    private function accesos(): int
    {
        return Audit::where('ciudadano_id', $this->maria->id)
            ->where('user_id', $this->consulta->id)
            ->where('accion', AccionAuditEnum::Ver->value)
            ->count();
    }
}
