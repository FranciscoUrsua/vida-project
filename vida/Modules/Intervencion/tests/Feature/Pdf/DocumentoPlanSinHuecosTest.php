<?php

namespace Modules\Intervencion\Tests\Feature\Pdf;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\PlanPdfService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El documento del plan sin huecos ni marcadores sin sustituir (correcciones 11-14, tarea 5):
 * el domicilio de la persona y el número de página del pie.
 */
class DocumentoPlanSinHuecosTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
        $this->actingAs($this->tsNorte);
    }

    /** TF-PFE-36 — El plan lleva el domicilio de la persona, con la regla de la ficha, y ningún marcador sin sustituir. [negativo] */
    #[Test]
    public function tf_pfe_36_domicilio_y_sin_marcadores(): void
    {
        $this->ana->update(['direccion_texto' => 'Calle de Alcalá 123, 3º B']);

        $texto = $this->textoPdf($this->pisoAna->fresh());

        $this->assertStringContainsString('domicilio: calle de alcalá 123, 3º b', $texto);
        $this->assertStringNotContainsString('{{', $texto);
        $this->assertStringNotContainsString('}}', $texto);
        $this->assertStringNotContainsString('numero_pagina', $texto);

        // Quien no puede ver a la persona (aquí, nadie autenticado) no recibe el domicilio
        auth()->logout();
        $this->assertStringContainsString('domicilio: —', $this->textoPdf($this->pisoAna->fresh()));
    }

    private function textoPdf(PlanDeIntervencion $plan): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'plan');
        file_put_contents($ruta, app(PlanPdfService::class)->generar($plan));
        $texto = (string) shell_exec('pdftotext -enc UTF-8 '.escapeshellarg($ruta).' -');
        unlink($ruta);

        return mb_strtolower((string) preg_replace('/\s+/u', ' ', $texto));
    }
}
