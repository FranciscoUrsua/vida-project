<?php

namespace Modules\Supervision\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-25 — `Modules/Supervision/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes ni las descripciones de `@param` de relleno que tenía antes
 * de la limpieza (una lista corta de ese módulo, no una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 7
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*(Renderiza la pantalla de [\wáéíóú ]+|Pinta (la bandeja|la lista|el selector)|Usuario autenticado)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Registra los servicios singleton del módulo|Carga configuración, rutas, vistas y componentes del módulo)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Muestra los inscritos de una sesión|Abre el modal de alta de profesional|Centro de los casos|Devuelve una colección de profesionales a partir de una lista de IDs)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*@param \S+ \$\w+ (ID de la sala a eliminar|ID de la Unidad Organizativa)\.?\s*$#mu',
    ];

    #[Test]
    public function tf_qc_25_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Supervision/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
