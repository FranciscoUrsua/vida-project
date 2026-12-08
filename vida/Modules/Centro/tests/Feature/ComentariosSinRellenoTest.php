<?php

namespace Modules\Centro\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-22 — `Modules/Centro/app` sigue la regla de comentarios de CLAUDE.md §2: sin
 * `@return void` y sin los resúmenes ni las descripciones de `@param` de relleno que tenía antes
 * de la limpieza (una lista corta de ese módulo, no una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md paso 4
 */
class ComentariosSinRellenoTest extends TestCase
{
    private const RESUMENES_DE_RELLENO = [
        '#^\s*(/\*\*|\*)\s*Etiqueta (para la interfaz|legible( del (tipo de pendiente|modo|motivo))?)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Tono de color del estado\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Ver el listado de (centros|tipos)|Ver un tipo|Crear un tipo|Dar de alta un centro)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Filtra (plazas con estado|registros de lista de espera con estado|solo las salas activas|colecciones de plazas activas|redes activas|sesiones con estado|prescripciones con estado|las entradas abiertas)#mu',
        '#^\s*(/\*\*|\*)\s*[\wáéíóú ]+ a(l| la) que pertenece (est[ae] [\wáéíóú ]+|la colección de plazas)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*Usuario que (lo registró|lo anuló|registró la denominación|dio de baja la inscripción|canceló la sesión)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Inyecta (lo que se hace al|el aviso de)|Arranca con el cálculo de centros del usuario)#mu',
        '#^\s*(/\*\*|\*)\s*(Ejecuta la (comprobación y muestra los huecos|migración de datos)|Evalúa la asignación de centro de la persona)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*(Tipo del centro|Fecha y hora de inicio de la sesión|Etiqueta del estado de la prescripción para la interfaz|Quita una exclusión)\.\s*(\*/)?$#mu',
        '#^\s*(/\*\*|\*)\s*@param \S+ \$\w+ (Centro|Clase de elemento|Tipo|Tipo de centro|Fecha|Fecha de referencia|Día|Obligatorio|Usuario|Usuario que actúa|Usuario que (lo|la) (crea|programa|cambia))\.\s*$#mu',
    ];

    #[Test]
    public function tf_qc_22_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $hallazgos = ComentariosDeRelleno::hallazgos('Modules/Centro/app', self::RESUMENES_DE_RELLENO);

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
