<?php

namespace Modules\Escalas\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-30 — `Modules/Escalas/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes ni las descripciones de `@param` de relleno que tenía antes
 * de la limpieza (una lista corta de ese módulo, no una heurística general). El módulo no tenía
 * `@return void`; sus resúmenes de relleno sí cuentan.
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 12
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*(Provider del módulo Escalas|Registra los servicios del módulo|Arranca el módulo Escalas)\.?\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Instrumento aplicado en este pase|Historia social del ciudadano al que se aplica la escala|Profesional que aplicó la escala|Pases realizados de este instrumento|ID del ciudadano titular de la historia social asociada al pase)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Escalas disponibles para aplicar a un ciudadano|Devuelve el id del TipoEscala con el código dado, desde caché)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*@param \S+ \$\w+ Código funcional de la escala\.\s*$#mu',
    ];

    #[Test]
    public function tf_qc_30_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Escalas/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
