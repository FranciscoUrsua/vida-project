<?php

namespace Tests\Feature\Municipios;

use App\Services\Geocodificacion\ParserDireccion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Organizacion\Services\ConfiguracionService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El parser de direcciones reconoce el código postal de la provincia del municipio configurado, no
 * el de Madrid (separación del municipio de Madrid, tarea 3.5).
 */
class CodigoPostalProvinciaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TF-MUN-21 — Con el código INE 08019, se extrae 08013 de una dirección de Barcelona y nada de
     * una de Madrid. [negativo: con el regex fijo de la provincia 28, el primer caso falla]
     */
    #[Test]
    public function tf_mun_21_el_codigo_postal_es_el_de_la_provincia_configurada(): void
    {
        // Dado el municipio de Barcelona
        app(ConfiguracionService::class)->set('codigo_ine', '08019');
        $parser = app(ParserDireccion::class);

        // Entonces el código postal de Barcelona se extrae y el de Madrid no
        $this->assertSame('08013', $parser->analizar('Carrer de Mallorca 1, 08013 Barcelona')->codigoPostal);
        $this->assertNull($parser->analizar('Calle Mayor 1, 28013 Madrid')->codigoPostal);
    }

    /** TF-MUN-21 — Sin código INE configurado, se extrae cualquier código postal español. */
    #[Test]
    public function tf_mun_21_sin_codigo_ine_se_extrae_cualquier_codigo_postal(): void
    {
        app(ConfiguracionService::class)->set('codigo_ine', '');
        $parser = app(ParserDireccion::class);

        $this->assertSame('08013', $parser->analizar('Carrer de Mallorca 1, 08013 Barcelona')->codigoPostal);
        $this->assertSame('28013', $parser->analizar('Calle Mayor 1, 28013 Madrid')->codigoPostal);
        // 53 no es una provincia
        $this->assertNull($parser->analizar('Calle Mayor 1, 53013 Ninguna')->codigoPostal);
    }
}
