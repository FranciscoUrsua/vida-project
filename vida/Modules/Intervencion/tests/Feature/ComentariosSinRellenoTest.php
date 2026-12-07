<?php

namespace Modules\Intervencion\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-19 — `Modules/Intervencion/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes de relleno que tenía antes de la limpieza (una lista corta
 * de ese módulo, no una heurística general). Los patrones casan la línea del resumen tanto en
 * un docblock de una línea como en uno de varias.
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 1
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*Renderiza (la página|el componente|la sección|el formulario|las tarjetas|el timeline)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Texto del enlace de vuelta\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Recibe|Inyecta) las dependencias( de la policy| del servicio)?\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Etiqueta (para la interfaz|legible del estado)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Factoría del modelo\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Resetea la paginación al cambiar#mu',
        '#^\s*(/\*\*|\*)\s*Solo (tipos|planes|derivaciones|tipos de valoración) (activos|pendientes)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Decide si el usuario puede ver (el pase|la ficha)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Plan al que pertenece est[ae] [a-zé ]+\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Ficha que se muestra\.\s*(\*/)?$#mu',
    ];

    #[Test]
    public function tf_qc_19_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Intervencion/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
