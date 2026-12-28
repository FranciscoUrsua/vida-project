<?php

namespace App\Support\Ui\Reglas;

use App\Support\Ui\AnalisisTexto;
use App\Support\Ui\ContextoAuditoria;
use App\Support\Ui\FuenteClasesCss;
use App\Support\Ui\Infraccion;
use App\Support\Ui\ReglaUi;
use Symfony\Component\Finder\Finder;

/**
 * R1 en las fuentes de clases: toda clase que declara una {@see FuenteClasesCss} existe en el CSS
 * compilado del bundle operativo. Las fuentes se localizan buscando `implements … FuenteClasesCss`
 * en los directorios de uso: una nueva queda auditada sin registrarla.
 */
final class FuentesDeClases implements ReglaUi
{
    public function comprobar(ContextoAuditoria $contexto): array
    {
        $hallazgos = [];

        $bundle = (string) ($contexto->config['bundle_fuentes'] ?? 'operativo');
        $clasesValidas = $contexto->clasesBundle[$bundle] ?? [];

        foreach ($contexto->config['directorios_uso'] as $directorio) {
            $ruta = "{$contexto->base}/{$directorio}";
            if (! is_dir($ruta)) {
                continue;
            }
            foreach (Finder::create()->files()->in($ruta)->name('*.php')->notName('*.blade.php') as $fichero) {
                $contenido = $fichero->getContents();
                if (! preg_match('/\bimplements\s+[\w\\\\,\s]*\bFuenteClasesCss\b/', $contenido)
                    || ! preg_match('/^\s*(?:final\s+|abstract\s+|readonly\s+)*(?:class|enum)\s+(\w+)/m', $contenido, $nombre)) {
                    continue;
                }
                $espacio = preg_match('/^namespace\s+([\w\\\\]+);/m', $contenido, $m) ? $m[1].'\\' : '';
                $fqcn = $espacio.$nombre[1];
                if (! class_exists($fqcn) && ! enum_exists($fqcn)) {
                    require_once $fichero->getRealPath();
                }
                $relativa = substr($fichero->getRealPath(), strlen((string) realpath($contexto->base)) + 1);

                foreach ($fqcn::clasesCss() as $clase) {
                    if (! isset($clasesValidas[$clase]) && ($contexto->catalogo[$clase]['tipo'] ?? null) !== 'gancho') {
                        $posicion = strpos($contenido, $clase);
                        $linea = $posicion === false ? 0 : AnalisisTexto::linea($contenido, $posicion);
                        $hallazgos[] = new Infraccion('R1', $relativa, $linea, $clase, 'php');
                    }
                }
            }
        }

        return $hallazgos;
    }
}
