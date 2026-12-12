<?php

namespace Modules\Requisitos\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Services\VerificadorRequisitos;
use Modules\Requisitos\Support\ResultadoVerificacion;
use Modules\Requisitos\Tests\Concerns\RequisitosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** `<x-requisitos::resultado>`: lo que ve el profesional antes de la acción (§7.3 del diseño de consentimientos). */
class ResultadoComponenteTest extends TestCase
{
    use RefreshDatabase;
    use RequisitosTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarRequisitos();
        $this->actingAs($this->psicologaVallecas);
        // Lo comparte el middleware de sesión en una petición
        view()->share('errors', new ViewErrorBag);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Sin requisitos no pinta nada; con un salvable sin cumplir pide la justificación. */
    #[Test]
    public function salvable_pide_justificacion(): void
    {
        $this->assertSame('', trim($this->pintar($this->verificar())));

        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'cumple');
        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple', NivelRequisito::Salvable);
        $html = $this->pintar($this->verificar());

        $this->assertStringContainsString('Requisitos de esta acción', $html);
        $this->assertStringContainsString('Cumple', $html);
        $this->assertStringContainsString('No cumple', $html);
        $this->assertStringContainsString('wire:model="justificacionRequisitos"', $html);
        $this->assertStringContainsString('bg-warning-subtle', $html);
        $this->assertStringNotContainsString('No se puede hacer', $html);
    }

    /** Un bloqueante sin cumplir se pinta en rojo y sin campo de justificación. [negativo] */
    #[Test]
    public function bloqueante_sin_justificacion(): void
    {
        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple', NivelRequisito::Salvable);
        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple');
        $html = $this->pintar($this->verificar());

        $this->assertStringContainsString('No se puede hacer', $html);
        $this->assertStringContainsString('bg-danger-subtle', $html);
        $this->assertStringNotContainsString('justificacionRequisitos', $html);
    }

    private function verificar(): ResultadoVerificacion
    {
        return app(VerificadorRequisitos::class)->verificar($this->contextoCita(), $this->personaAdulta());
    }

    private function pintar(ResultadoVerificacion $resultado): string
    {
        return Blade::render('<x-requisitos::resultado :resultado="$resultado" />', ['resultado' => $resultado]);
    }
}
