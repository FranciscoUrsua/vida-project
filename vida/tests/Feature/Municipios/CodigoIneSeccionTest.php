<?php

namespace Tests\Feature\Municipios;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Organizacion\Models\SeccionCensal;
use Modules\Organizacion\Services\ConfiguracionService;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * El código INE de una sección lleva el prefijo del municipio configurado, no el de Madrid
 * (separación del municipio de Madrid, tarea 3.1).
 */
class CodigoIneSeccionTest extends TestCase
{
    use RefreshDatabase;

    /** TF-MUN-17 — Con el código INE de Barcelona, la sección lleva su prefijo. */
    #[Test]
    public function tf_mun_17_el_prefijo_es_el_del_municipio_configurado(): void
    {
        // Dado un municipio con código INE 08019
        app(ConfiguracionService::class)->set('codigo_ine', '08019');

        // Cuando se construye el código de la sección 28 del distrito 2
        // Entonces lleva el prefijo 08019
        $this->assertSame('0801902028', SeccionCensal::codigoIne('2', '28'));
    }

    /** TF-MUN-17 [negativo] — Sin código INE configurado no hay prefijo que suponer: falla con un mensaje. */
    #[Test]
    public function tf_mun_17_sin_codigo_ine_lanza_una_excepcion(): void
    {
        // Dado un municipio sin código INE
        app(ConfiguracionService::class)->set('codigo_ine', '');

        // Entonces construir el código de una sección falla diciendo qué falta
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Falta el código INE del municipio');

        SeccionCensal::codigoIne('2', '28');
    }
}
