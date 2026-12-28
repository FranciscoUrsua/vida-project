<?php

namespace App\Support\Ui\Reglas;

use App\Support\Ui\AnalisisTexto;
use App\Support\Ui\ContextoAuditoria;
use App\Support\Ui\Infraccion;
use App\Support\Ui\ReglaUi;

/** R3 en los parciales SCSS: sin colores literales (salvo en los ficheros de tokens) ni variables sin definir. */
final class TokensEnScss implements ReglaUi
{
    public function comprobar(ContextoAuditoria $contexto): array
    {
        $hallazgos = [];

        $tokens = $contexto->config['scss_tokens'];

        foreach ($contexto->parcialesScss as $relativa => $contenido) {
            $limpio = AnalisisTexto::sinComentariosScss($contenido);

            if (! in_array(basename($relativa), $tokens, true)) {
                if (preg_match_all('/#[0-9a-fA-F]{3,8}\b|(?:rgba?|hsla?)\(\s*[\d.][^)]*\)/', $limpio, $m, PREG_OFFSET_CAPTURE)) {
                    foreach ($m[0] as [$color, $offset]) {
                        // `#{…}` es interpolación Sass, no un color
                        if (str_starts_with($color, '#') && ($limpio[$offset + 1] ?? '') === '{') {
                            continue;
                        }
                        $hallazgos[] = new Infraccion('R3', $relativa, AnalisisTexto::linea($limpio, $offset), "color literal {$color}", 'scss');
                    }
                }
            }

            if (preg_match_all('/var\(\s*(--[\w-]+)/', $limpio, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[1] as [$variable, $offset]) {
                    if (! isset($contexto->variablesDefinidas[$variable])) {
                        $hallazgos[] = new Infraccion('R3', $relativa, AnalisisTexto::linea($limpio, $offset), "variable no definida {$variable}", 'scss');
                    }
                }
            }
        }

        return $hallazgos;
    }
}
