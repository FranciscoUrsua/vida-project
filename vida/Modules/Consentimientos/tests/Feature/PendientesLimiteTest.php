<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\Ciudadano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Consentimientos\Livewire\PendientesPage;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-CON-52 y 53 — «Consentimientos pendientes» filtra lo que el usuario no ve antes de cortar a
 * `PendientesPage::LIMITE`, y avisa si quedan más (correcciones 11-14, tarea 4).
 */
class PendientesLimiteTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsentimientos();
    }

    /** TF-CON-52 — Con más pendientes de personas protegidas que el límite por delante, el del usuario aparece. [negativo] */
    #[Test]
    public function tf_con_52_el_pendiente_visible_aparece_tras_el_limite(): void
    {
        foreach ($this->personas(PendientesPage::LIMITE + 1, protegidas: true) as $protegida) {
            $this->pendiente($protegida, dias: 1);
        }
        $visible = $this->pendiente($this->ana, dias: 30);

        $pagina = Livewire::actingAs($this->psicologaVallecas)->test(PendientesPage::class);

        $this->assertSame([$visible->id], $pagina->get('pendientesFirma')->map(fn ($f) => $f['consentimiento']->id)->all());
        $this->assertFalse($pagina->get('limiteAlcanzado'));
        $pagina->assertDontSee('acota por tipo o por centro');
    }

    /** TF-CON-53 — Un reservado que el usuario no puede ver no sale ni cuenta para el aviso de límite; pasado el límite, el aviso sale. [negativo] */
    #[Test]
    public function tf_con_53_reservado_no_cuenta_y_aviso_de_limite(): void
    {
        $personas = $this->personas(PendientesPage::LIMITE);
        foreach ($personas as $persona) {
            $this->pendiente($persona, dias: 30);
        }
        $reservado = $this->pendiente($this->hugo, dias: 1);
        $reservado->update(['reservado' => true]);

        $pagina = Livewire::actingAs($this->auxVallecas)->test(PendientesPage::class);
        $ids = $pagina->get('pendientesFirma')->map(fn ($f) => $f['consentimiento']->id);
        $this->assertCount(PendientesPage::LIMITE, $ids);
        $this->assertNotContains($reservado->id, $ids->all());
        $this->assertFalse($pagina->get('limiteAlcanzado'), 'El reservado que no ve no cuenta.');

        $this->pendiente($this->ana, dias: 30);
        $pagina = Livewire::actingAs($this->auxVallecas)->test(PendientesPage::class);
        $this->assertCount(PendientesPage::LIMITE, $pagina->get('pendientesFirma'));
        $this->assertTrue($pagina->get('limiteAlcanzado'));
        $pagina->assertSee('acota por tipo o por centro');
    }

    /** @return list<Ciudadano> */
    private function personas(int $cuantas, bool $protegidas = false): array
    {
        return array_values(Ciudadano::factory()->count($cuantas)->create(['colectivo_extra_protegido' => $protegidas])->all());
    }

    private function pendiente(Ciudadano $titular, int $dias): Consentimiento
    {
        $consentimiento = $this->consentimientoPendiente($this->tipoImagen, $titular);
        $consentimiento->update(['pendiente_hasta' => now()->addDays($dias)->toDateString()]);

        return $consentimiento;
    }
}
