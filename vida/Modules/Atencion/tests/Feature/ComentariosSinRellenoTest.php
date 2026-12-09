<?php

namespace Modules\Atencion\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-29 — `Modules/Atencion/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes ni las descripciones de `@param` de relleno que tenía antes
 * de la limpieza (una lista corta de ese módulo, no una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 11
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*(Nombre del módulo nwidart|Registra dependencias del módulo|Renderiza el componente|Cierra el formulario de nueva atención|Devuelve la factory específica del módulo Atencion|Si el formulario de nueva atención está abierto|Si el usuario puede registrar una atención nueva)\.?\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Determina si el usuario puede (crear|ver|listar) (un )?registros? de atención( concreto)?\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Ciudadano titular de la atención|Prestación del catálogo vinculada a la atención)\.\s*(\*/)?$#mu',
        '#@var \S+ (Tabla de la base de datos|Campos asignables en masa|Conversiones de tipo)#u',
        '#^\s*(/\*\*|\*)\s*@param \S+ \$\w+ (Usuario autenticado|Registro de atención a consultar|Profesional que atiende)\.\s*$#mu',
    ];

    #[Test]
    public function tf_qc_29_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Atencion/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
