<?php

namespace Tests\Support;

use Symfony\Component\Finder\Finder;

/**
 * Recorrido común de los tests `ComentariosSinRellenoTest` de cada módulo (TF-QC-19 a 31,
 * docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md): busca `@return void`
 * y los patrones de resumen de relleno que tenía el módulo antes de limpiarlo.
 */
final class ComentariosDeRelleno
{
    /**
     * @param list<string> $patrones Expresiones regulares (con delimitadores) de resúmenes de relleno.
     *
     * @return list<string> Un hallazgo por fichero y patrón, con la ruta relativa a la raíz de la aplicación.
     */
    public static function hallazgos(string $carpeta, array $patrones): array
    {
        $base = base_path();
        $hallazgos = [];

        foreach ((new Finder)->files()->name('*.php')->in("{$base}/{$carpeta}")->sortByName() as $fichero) {
            $codigo = (string) file_get_contents($fichero->getPathname());
            $relativo = str_replace("{$base}/", '', $fichero->getPathname());

            if (preg_match('/@return\s+void\b/', $codigo) === 1) {
                $hallazgos[] = "{$relativo}: @return void";
            }
            foreach ($patrones as $patron) {
                if (preg_match($patron, $codigo, $m) === 1) {
                    $hallazgos[] = "{$relativo}: ".trim($m[0]);
                }
            }
        }

        return $hallazgos;
    }
}
