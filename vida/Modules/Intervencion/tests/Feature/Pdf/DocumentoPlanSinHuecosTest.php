<?php

namespace Modules\Intervencion\Tests\Feature\Pdf;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Documentos\Models\EstiloInforme;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\PlanPdfService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El documento del plan sin huecos ni marcadores sin sustituir (correcciones 11-14, tarea 5):
 * el domicilio de la persona (TF-PFE-36) y el número de página del pie (TF-PFE-37).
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

    /** TF-PFE-37 — Con el pie por defecto y con un pie que lleva el marcador, el PDF es válido, sin el marcador y con una sola numeración. [negativo] */
    #[Test]
    public function tf_pfe_37_pie_con_y_sin_marcador(): void
    {
        $porDefecto = $this->textoPdf($this->pisoAna->fresh());
        $this->assertStringNotContainsString('numero_pagina', $porDefecto);
        $this->assertSame(1, substr_count($porDefecto, 'pág.'));

        EstiloInforme::create([
            'unidad_organizativa_id' => $this->historiaAna->unidad_organizativa_id,
            'html_pie' => 'Ayuntamiento de Madrid — '.EstiloInforme::MARCADOR_NUMERO_PAGINA,
            'creado_por' => $this->tsNorte->id,
        ]);
        Cache::flush();

        $pdf = app(PlanPdfService::class)->generar($this->pisoAna->fresh());
        $this->assertStringStartsWith('%PDF-', $pdf);

        $texto = $this->textoPdf($this->pisoAna->fresh());
        $this->assertStringContainsString('ayuntamiento de madrid —', $texto);
        $this->assertStringNotContainsString('numero_pagina', $texto);
        $this->assertStringNotContainsString('{{', $texto);
        $this->assertSame(1, substr_count($texto, 'pág.'));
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
