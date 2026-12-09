<?php

namespace Modules\Organizacion\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-28 — `Modules/Organizacion/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes ni las descripciones de `@param` de relleno que tenía antes
 * de la limpieza (una lista corta de ese módulo, no una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 10
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*(Nombre del módulo|Registra los servicios del módulo en el contenedor|Arranca los servicios del módulo)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Filtra (únicamente (los|las) [\wáéíóú ]+ activ[oa]s|colectivos que requieren aprobación previa de acceso|por tipo de configuración)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*((Distrito|Barrio) al que pertenece (el barrio|la sección)|(Barrios|Secciones censales) del (distrito|barrio))\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*@param string \$clave Clave de configuración\s*$#mu',
    ];

    #[Test]
    public function tf_qc_28_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Organizacion/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
