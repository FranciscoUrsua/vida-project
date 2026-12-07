<?php

namespace Modules\Agenda\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-20 — `Modules/Agenda/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes de relleno que tenía antes de la limpieza (una lista corta
 * de ese módulo, no una heurística general). Los patrones casan la línea del resumen tanto en
 * un docblock de una línea como en uno de varias.
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 2
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*Etiqueta (para la interfaz|legible (del estado|de la modalidad|de la categoría))\.#mu',
        '#^\s*(/\*\*|\*)\s*Tono con que se pinta (el estado|la urgencia)\.#mu',
        '#^\s*(/\*\*|\*)\s*Color del badge (de estado del cuadrante|del tipo de excepción de horario)\.#mu',
        '#^\s*(/\*\*|\*)\s*Renderiza (la vista del componente|la vista del cuadrante mensual|la pantalla de [a-z ]+|la pantalla del cuadrante|el panel de reasignación)\.#mu',
        '#^\s*(/\*\*|\*)\s*Pinta (la página|la bandeja)\.#mu',
        '#^\s*(/\*\*|\*)\s*Inicializa el componente#mu',
        '#^\s*(/\*\*|\*)\s*Indica si el horario usa modo#mu',
        '#^\s*(/\*\*|\*)\s*Filtra [\wáéíóú ]+ (de un centro|de un profesional|de una fecha concreta)\.#mu',
        '#^\s*(/\*\*|\*)\s*Filtra (cuadrantes publicados|cuadrantes en borrador|citas confirmadas|slots disponibles|slots anulados|slots por estado|perfiles activos|horarios activos|los tipos activos|tipos de slot activos)\.#mu',
        '#^\s*(/\*\*|\*)\s*(Usuario que (creó|canceló|publicó|registró) (la cita|el cuadrante|la excepción|el evento)|Quién lo registró|Quién la registró)\.#mu',
    ];

    #[Test]
    public function tf_qc_20_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Agenda/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
