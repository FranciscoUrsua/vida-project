<?php

namespace App\Support\Ui\Reglas;

use App\Support\Ui\AnalisisTexto;
use App\Support\Ui\ContextoAuditoria;
use App\Support\Ui\Infraccion;
use App\Support\Ui\ReglaUi;
use Symfony\Component\Finder\Finder;

/** R5: cada clase del catálogo aparece en alguna vista, clase PHP o JS. */
final class ClasesEnUso implements ReglaUi
{
    public function comprobar(ContextoAuditoria $contexto): array
    {
        $hallazgos = [];

        $tokens = [];
        foreach ($contexto->config['directorios_uso'] as $directorio) {
            if (! is_dir("{$contexto->base}/{$directorio}")) {
                continue;
            }
            $finder = (new Finder)->files()->in("{$contexto->base}/{$directorio}")->name(['*.php', '*.js']);
            foreach ($finder as $fichero) {
                $relativa = $directorio.'/'.str_replace('\\', '/', $fichero->getRelativePathname());
                if (AnalisisTexto::encaja($relativa, $contexto->config['excluir_uso'] ?? [])) {
                    continue;
                }
                if (preg_match_all('/[\w-]+/', $this->sinNombresDeVistas($fichero->getContents(), $relativa), $m)) {
                    foreach ($m[0] as $token) {
                        $tokens[$token] = true;
                    }
                }
            }
        }

        foreach (array_keys($contexto->catalogo) as $clase) {
            if (! isset($tokens[$clase])) {
                $hallazgos[] = new Infraccion('R5', 'config/ui-catalogo.php', 0, "{$clase} no se usa en ninguna vista, clase PHP ni JS", 'catalogo');
            }
        }

        return $hallazgos;
    }

    /**
     * Quita del PHP los nombres con puntos, barras o `::` (vistas, rutas, componentes): una clase no
     * se usa porque una vista se llame igual. En JS no, donde `div.op-demo` es un selector.
     */
    private function sinNombresDeVistas(string $contenido, string $ruta): string
    {
        if (! str_ends_with($ruta, '.php')) {
            return $contenido;
        }

        return preg_replace(
            ['/([\'"])[\w-]+(?:(?:\.|\/|::)[\w-]+)+\1/', '/<\/?(?:x-|livewire:)[\w.:-]+/'],
            ' ',
            $contenido,
        ) ?? $contenido;
    }
}
