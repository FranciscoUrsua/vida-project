<?php

namespace Tests\Feature\Arquitectura;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ComentariosDeRelleno;
use Tests\TestCase;

/**
 * TF-QC-32 y 33 — La regla de comentarios de CLAUDE.md §2 en `app/` y en la carpeta `app` de cada
 * módulo, con comprobaciones sobre los tokens y no con frases conocidas: así ven también el ruido
 * que entre después (calidad del 9 y 10 dic, tarea 2). Un comentario obsoleto no se detecta así; lo
 * cubren la regla y la revisión.
 */
class DocblocksEstructuralesTest extends TestCase
{
    /**
     * Resúmenes que la heurística de TF-QC-33 (b) toma por relleno y no lo son, por fichero y
     * método (no por frase), con el motivo.
     */
    private const RESUMENES_CON_MATIZ = [
        // «Subir el firmado de una hoja generada»: dice qué es «registrar» frente a «generar»
        'Modules/Consentimientos/app/Policies/ConsentimientoPolicy.php::registrar',
    ];

    /** TF-QC-32 — Ningún docblock va seguido de otro sin código entre medias ni queda al final de un bloque sin declaración. [negativo] */
    #[Test]
    public function tf_qc_32_sin_docblocks_apilados_ni_huerfanos(): void
    {
        $hallazgos = [];
        foreach (ComentariosDeRelleno::codigoDeLaAplicacion() as $ruta => $codigo) {
            foreach (ComentariosDeRelleno::docblocksHuerfanos($codigo) as $hallazgo) {
                $hallazgos[] = "{$ruta}:{$hallazgo}";
            }
        }

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }

    /**
     * TF-QC-33 — Sin `@param` de un tipo nativo simple que la firma ya dice, vacío o que solo repite el
     * tipo o el nombre (a), y sin resúmenes de una línea en métodos públicos de policy que solo son la
     * orden en infinitivo (b). [negativo]
     */
    #[Test]
    public function tf_qc_33_sin_params_que_repiten_la_firma_ni_resumenes_que_solo_son_el_verbo(): void
    {
        $hallazgos = [];
        foreach (ComentariosDeRelleno::codigoDeLaAplicacion() as $ruta => $codigo) {
            foreach (ComentariosDeRelleno::paramsQueRepitenLaFirma($codigo) as $hallazgo) {
                $hallazgos[] = "{$ruta}:{$hallazgo}";
            }
            if (! str_contains($ruta, '/Policies/')) {
                continue;
            }
            foreach (ComentariosDeRelleno::resumenesQueSoloSonElVerbo($codigo) as $hallazgo) {
                [, $resto] = explode(': ', $hallazgo, 2);
                [$metodo] = explode(' — ', $resto, 2);
                if (! in_array("{$ruta}::{$metodo}", self::RESUMENES_CON_MATIZ, true)) {
                    $hallazgos[] = "{$ruta}:{$hallazgo}";
                }
            }
        }

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
