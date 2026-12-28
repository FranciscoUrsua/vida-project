<?php

namespace App\Support\Ui\Reglas;

use App\Support\Ui\AnalisisTexto;
use App\Support\Ui\ContextoAuditoria;
use App\Support\Ui\Infraccion;
use App\Support\Ui\ReglaUi;

/** R6: ninguna hoja del ámbito carga Tailwind. */
final class SinTailwind implements ReglaUi
{
    public function comprobar(ContextoAuditoria $contexto): array
    {
        $hallazgos = [];

        $ficheros = [];
        foreach ($contexto->config['bundles'] as $bundle) {
            $ficheros[$bundle['entrada']] = (string) @file_get_contents("{$contexto->base}/{$bundle['entrada']}");
        }
        $ficheros += $contexto->parcialesScss;

        foreach ($ficheros as $relativa => $contenido) {
            $limpio = AnalisisTexto::sinComentariosScss($contenido);
            if (preg_match_all('/@import\s+[\'"]tailwindcss[\'"]|@tailwind\b|@source\b|@theme\b|@apply\b/', $limpio, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[0] as [$directiva, $offset]) {
                    $hallazgos[] = new Infraccion('R6', $relativa, AnalisisTexto::linea($limpio, $offset), "Tailwind: {$directiva}", 'scss');
                }
            }
        }

        return $hallazgos;
    }
}
