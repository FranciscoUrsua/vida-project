<?php

namespace Modules\Documentos\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Documentos\Models\ParametroInforme;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\EjemplosInforme;
use Tests\TestCase;

class EjemplosInformeTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    /** TF-ECF-02 — La plantilla de ejemplo es de la UO y el autor indicados, y nace inactiva. */
    #[Test]
    public function tf_ecf_02_plantilla_de_la_uo_y_el_autor_indicados(): void
    {
        $this->montarTipoCentro();

        $plantilla = EjemplosInforme::plantillaInformeSocial($this->uoCssSur, $this->directoraSur)->fresh();

        $this->assertSame([$this->uoCssSur->id, $this->directoraSur->id, false], [$plantilla->unidad_organizativa_id, $plantilla->creada_por, $plantilla->activa]);
        $this->assertSame(['automatico', 'texto_libre'], array_column($plantilla->secciones, 'tipo'));
    }

    /** TF-ECF-03 — Los cuatro parámetros de ejemplo se resuelven como variables de informe. */
    #[Test]
    public function tf_ecf_03_parametros_como_variables(): void
    {
        EjemplosInforme::parametros();

        $this->assertEqualsCanonicalizing(array_column(EjemplosInforme::PARAMETROS, 'clave'), array_keys(ParametroInforme::comoMapa()));
        foreach (EjemplosInforme::PARAMETROS as $parametro) {
            $this->assertMatchesRegularExpression(ParametroInforme::REGEX_CLAVE, $parametro['clave']);
        }
    }
}
