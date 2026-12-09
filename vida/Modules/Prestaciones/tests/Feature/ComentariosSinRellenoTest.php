<?php

namespace Modules\Prestaciones\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-23 — `Modules/Prestaciones/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes ni las descripciones de `@param` de relleno que tenía antes
 * de la limpieza (una lista corta de ese módulo, no una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 5
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*(Etiqueta para (la interfaz|el historial)|Tono de color del estado)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Inyecta las dependencias|Nombre del adaptador|Factoría del modelo|Solo created_at|Ejecuta la consulta)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Filtra prestaciones (activas|de tipo)|Solo prestaciones de derivación|Solo las de un estado|Solo solicitudes con alguna incidencia abierta)#mu',
        '#^\s*(/\*\*|\*)\s*(Prestación (del catálogo|resuelta|solicitada|que lo exige)|Usuario que (hizo el cambio|actuó, si lo hubo)|Quien la registró|Historial de estados|Líneas de la resolución|Solicitud resuelta|Resolución a la que pertenece)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Cambia de pestaña|Pinta la bandeja|Toma la solicitud|Abre el selector|Cierra el selector|Ver la prestación de la persona|Ver la solicitud y su historial)\.\s*(\*/)?$#mu',
        '#^\s*//\s*(Relaciones|Scopes)\s*$#mu',
        '#^\s*(/\*\*|\*)\s*@param \S+ \$\w+ (Usuario|Prestación|Descripción|Documento disponible|Fecha de la (incidencia|actualización)|Propiedad que ha cambiado|Usuario que hace el cambio|Resolución, si la hay)\.\s*$#mu',
    ];

    #[Test]
    public function tf_qc_23_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Prestaciones/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
