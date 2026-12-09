<?php

namespace Tests\Feature\Arquitectura;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-31 — `vida/app` sigue la regla de comentarios de CLAUDE.md §2: sin `@return void` y sin
 * los resúmenes, las descripciones de `@param` y los separadores de relleno que tenía antes de la
 * limpieza (una lista corta de lo que había en `app/`, no una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 13
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*Página de (creación|edición|listado|detalle) de [^:;.]*\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Define|Configura|Construye|Declara) (el|la|los|las) (formulario|tabla|listado|páginas|relation managers)\b[^:;]*\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Indica|Determina) si el usuario puede (ver|crear|editar|eliminar) (el listado de |un |una |cualquier |recursos de )[^:;]*\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Gestor de relación de [^:;]*|Inyecta el servicio de auditoría|Renderiza el componente|Ejecuta el comando|Registra los servicios de la aplicación|Arranca los servicios de la aplicación|Registra el Global Scope de ámbito de UO para filtrado automático)\.\s*(\*/)?$#mu',
        '#@param \S+ \$\w+ (Tabla base|Esquema base( del formulario| del infolist)?|Registro objetivo|Petición entrante|Usuario autenticado|Siguiente middleware)\.?\s*(\*/)?$#mu',
        '#^\s*// -{20,}\s*$#mu',
    ];

    #[Test]
    public function tf_qc_31_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
