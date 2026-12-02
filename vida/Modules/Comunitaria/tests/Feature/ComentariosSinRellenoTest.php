<?php

namespace Modules\Comunitaria\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * TF-QC-18 — `Modules/Comunitaria/app` sigue la regla de comentarios de CLAUDE.md §2
 * (DS-2026-12-02-04): sin `@return void` y sin docblocks que solo repiten el nombre del método.
 * El primer caso se comprueba de forma exacta; el segundo, con una lista corta de patrones de
 * resumen de relleno que había antes de la limpieza (no es una heurística general).
 *
 * @see docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md tarea 5
 */
class ComentariosSinRellenoTest extends TestCase
{
    /** Docblocks de una línea que solo dicen lo que ya dice el nombre del método. */
    private const RESUMENES_DE_RELLENO = [
        '#/\*\*\s*Pinta (la|el) [^*]*\*/#u',
        '#/\*\*\s*Etiqueta legible del estado\.?\s*\*/#u',
        '#/\*\*\s*(Solo los activos|Los de un centro)\.?\s*\*/#u',
        '#/\*\*\s*Quién la (cerró|creó)\.?\s*\*/#u',
        '#/\*\*\s*Usuario que l[ao] dio de alta\.?\s*\*/#u',
        '#/\*\*\s*Registra dependencias del módulo\.?\s*\*/#u',
        '#/\*\*\s*(Abre un formulario|Cierra el modal|Cierra el formulario abierto)\.?\s*\*/#u',
    ];

    #[Test]
    public function tf_qc_18_sin_return_void_ni_resumenes_de_relleno(): void
    {
        $base = base_path();
        $hallazgos = [];

        foreach ((new Finder)->files()->name('*.php')->in("{$base}/Modules/Comunitaria/app") as $fichero) {
            $codigo = (string) file_get_contents($fichero->getPathname());
            $relativo = str_replace("{$base}/", '', $fichero->getPathname());

            if (preg_match('/@return\s+void\b/', $codigo) === 1) {
                $hallazgos[] = "{$relativo}: @return void";
            }
            foreach (self::RESUMENES_DE_RELLENO as $patron) {
                if (preg_match($patron, $codigo, $m) === 1) {
                    $hallazgos[] = "{$relativo}: {$m[0]}";
                }
            }
        }

        $this->assertSame([], $hallazgos, implode("\n", $hallazgos));
    }
}
