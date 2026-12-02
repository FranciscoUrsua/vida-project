<?php

namespace Modules\Comunitaria\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * TF-QC-17 — Los parámetros de la intervención comunitaria no quedan como literales: sus defectos
 * viven solo en las migraciones, en `TipoCentro::$attributes` y en `TipoCentroResource`
 * (DS-2026-12-02-01 a 07).
 *
 * @see docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md tarea 4, §4.8
 */
class SinLiteralesDeParametrosTest extends TestCase
{
    private const PATRON = '/max:240\b|max="240"|maxValue\(240\)|addDays\(14\)|\'10:00\'|\'11:00\'|\'12:00\'/';

    #[Test]
    public function tf_qc_17_sin_literales_de_los_parametros(): void
    {
        $base = base_path();
        $encontrados = [];

        $finder = (new Finder)->files()->name('*.php')->in([
            "{$base}/Modules/Comunitaria/app", "{$base}/Modules/Comunitaria/resources/views",
            "{$base}/Modules/Supervision/app", "{$base}/Modules/Supervision/resources/views",
        ]);
        $ficheros = iterator_to_array($finder);
        $ficheros[] = new \SplFileInfo("{$base}/Modules/Centro/app/Services/TipoCentro/CentroService.php");

        foreach ($ficheros as $fichero) {
            foreach (file($fichero->getPathname()) ?: [] as $n => $linea) {
                if (preg_match(self::PATRON, $linea) === 1) {
                    $encontrados[] = str_replace("{$base}/", '', $fichero->getPathname()).':'.($n + 1).': '.trim($linea);
                }
            }
        }

        $centroResource = (string) file_get_contents("{$base}/app/Filament/Resources/CentroResource.php");
        if (str_contains($centroResource, 'default(30)')) {
            $encontrados[] = 'app/Filament/Resources/CentroResource.php: default(30)';
        }

        $this->assertSame([], $encontrados, implode("\n", $encontrados));
    }
}
