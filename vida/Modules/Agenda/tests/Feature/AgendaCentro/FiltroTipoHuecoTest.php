<?php

namespace Modules\Agenda\Tests\Feature\AgendaCentro;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Agenda\Livewire\Citas\AgendaCentroPage;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Services\Citas\AgendaCentro\BloqueAgenda;
use Modules\Agenda\Tests\Concerns\AgendaCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P6: el filtro «Tipo de hueco» de la Agenda del centro sale de los tipos de slot
 * permitidos del tipo de centro y muestra solo los huecos de ese tipo (TF-CIE-13 y 14).
 */
class FiltroTipoHuecoTest extends TestCase
{
    use AgendaCentroTestSetup;
    use RefreshDatabase;

    private const DIA = '2026-10-12';

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAgendaCentro();
    }

    /** TF-CIE-13 — Con dos tipos de slot en el tipo de centro, el filtro sale y, al elegir uno, solo muestra huecos de ese tipo. */
    #[Test]
    public function tf_cie_13_filtro_por_tipo_de_hueco(): void
    {
        $this->centro->tipoCentro->tiposSlot()->sync([$this->slotEntrevista->id, $this->slotGrupal->id]);
        $entrevista = $this->slotDe($this->tsr, self::DIA, '09:00');
        $grupal = $this->slot($entrevista->lineaCuadrante, $this->tsr, $this->slotGrupal, self::DIA, '16:00');

        $pagina = $this->pagina()
            ->assertSeeHtml('data-filtro="tipo-slot"')
            ->assertSeeHtml('<option value="'.$this->slotGrupal->id.'">Grupal</option>');
        $this->assertContains($entrevista->id, $this->huecos($pagina));
        $this->assertContains($grupal->id, $this->huecos($pagina));

        $pagina->set('tipoSlotId', $this->slotGrupal->id);
        $this->assertSame([$grupal->id], $this->huecos($pagina));
    }

    /** TF-CIE-14 — Un tipo de centro sin tipos de slot no muestra el filtro. [negativo] */
    #[Test]
    public function tf_cie_14_sin_tipos_de_slot(): void
    {
        $this->centro->tipoCentro->tiposSlot()->sync([]);

        $this->pagina()->assertDontSeeHtml('data-filtro="tipo-slot"');
    }

    /**
     * @return Testable<AgendaCentroPage>
     */
    private function pagina(): Testable
    {
        return Livewire::actingAs($this->consulta)->withQueryParams(['vista' => 'dia', 'fecha' => self::DIA])->test(AgendaCentroPage::class);
    }

    /**
     * @param Testable<AgendaCentroPage> $pagina
     *
     * @return list<int>
     */
    private function huecos(Testable $pagina): array
    {
        $bloques = $pagina->instance()->agenda->profesional($this->tsr->id)?->bloques(self::DIA) ?? [];

        return array_values(array_filter(array_map(fn (BloqueAgenda $b) => $b->slotId, $bloques), fn ($id) => $id !== null && Slot::whereKey($id)->exists()));
    }
}
