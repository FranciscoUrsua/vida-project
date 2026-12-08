<?php

namespace Modules\Documentos\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-21 — `Modules/Documentos/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes ni las descripciones de `@param` de relleno que tenía antes
 * de la limpieza (una lista corta de ese módulo, no una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 3
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*Etiqueta legible (para la interfaz|para mostrar el (estado del informe|método de firma))\.#mu',
        '#^\s*(/\*\*|\*)\s*Tono con el que se pinta el estado#mu',
        '#^\s*(/\*\*|\*)\s*(Crea el servicio|Crea el validador|Crea el observer con el resolutor de estilos|Inyecta (el|la|almacén)[\wáéíóú, ]*)\.#mu',
        '#^\s*(/\*\*|\*)\s*Crea el rechazo a partir de su código de motivo\.#mu',
        '#^\s*(/\*\*|\*)\s*Renderiza (el asistente|la tarjeta)\.#mu',
        '#^\s*(/\*\*|\*)\s*Decide si el usuario puede (ver el PISO firmado del plan|visualizar el documento)\.#mu',
        '#^\s*(/\*\*|\*)\s*Indica si el informe está (en borrador|firmado|anulado)\.#mu',
        '#^\s*(/\*\*|\*)\s*Usuario que (subió la versión|creó la plantilla|creó el estilo|subió el escaneo|aprobó la eliminación|dio de baja el vínculo|dio de alta el documento)\.#mu',
        '#^\s*(/\*\*|\*)\s*Filtra los informes (en estado borrador|en estado firmado|por identificador de autor)\.#mu',
        '#^\s*(/\*\*|\*)\s*@param \S+ \$\w+ (Usuario|Usuario autenticado|Informe|Documento|Plan|Plan de intervención|Petición|Resolutor de estilos)\.\s*$#mu',
    ];

    #[Test]
    public function tf_qc_21_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Documentos/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
