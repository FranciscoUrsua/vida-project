<?php

namespace Tests\Support;

use Symfony\Component\Finder\Finder;

/**
 * Recorrido común de los tests `ComentariosSinRellenoTest` de cada módulo (TF-QC-19 a 31,
 * docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md): busca `@return void`
 * y los patrones de resumen de relleno que tenía el módulo antes de limpiarlo.
 *
 * Las comprobaciones de TF-QC-32 y 33 son estructurales, sobre los tokens: no dependen de una lista
 * de frases (calidad del 9 y 10 dic, tarea 2).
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

    /**
     * Ficheros PHP de `app/` y de la carpeta `app` de cada módulo, con la ruta relativa a la raíz de la aplicación.
     *
     * @return array<string, string> ruta relativa => código
     */
    public static function codigoDeLaAplicacion(): array
    {
        $base = base_path();
        $codigo = [];
        $carpetas = ["{$base}/app", ...(glob("{$base}/Modules/*/app", GLOB_ONLYDIR) ?: [])];

        foreach ((new Finder)->files()->name('*.php')->in($carpetas) as $fichero) {
            $codigo[str_replace("{$base}/", '', $fichero->getPathname())] = (string) file_get_contents($fichero->getPathname());
        }
        ksort($codigo);

        return $codigo;
    }

    /**
     * TF-QC-32: un docblock seguido de otro sin código entre medias (el primero no documenta nada) y
     * un docblock al final de un bloque, sin declaración detrás.
     *
     * @return list<string> «línea: motivo»
     */
    public static function docblocksHuerfanos(string $codigo): array
    {
        $tokens = self::significativos($codigo);
        $hallazgos = [];

        foreach ($tokens as $i => $token) {
            if (! self::esTipo($token, T_DOC_COMMENT)) {
                continue;
            }
            $siguiente = $tokens[$i + 1] ?? null;
            if (self::esTipo($siguiente, T_DOC_COMMENT)) {
                $hallazgos[] = "{$token[2]}: docblock seguido de otro docblock";
            } elseif ($siguiente === '}' || $siguiente === null) {
                $hallazgos[] = "{$token[2]}: docblock sin declaración detrás";
            }
        }

        return $hallazgos;
    }

    /**
     * TF-QC-33 (a): `@param` de un tipo nativo simple que la firma ya declara, sin descripción o con
     * una que solo repite el tipo o el nombre. Los tipos que PHPStan necesita no entran.
     *
     * @return list<string> «línea: @param tipo $nombre»
     */
    public static function paramsQueRepitenLaFirma(string $codigo): array
    {
        $tokens = self::significativos($codigo);
        $hallazgos = [];

        foreach ($tokens as $i => $token) {
            if (! self::esTipo($token, T_DOC_COMMENT)) {
                continue;
            }
            $firma = self::firmaTrasDocblock($tokens, $i);
            if ($firma === null) {
                continue;
            }
            preg_match_all('/@param\s+(\??)(int|string|bool|float)\s+\$(\w+)[ \t]*([^\n]*?)\s*(?:\*\/)?$/m', $token[1], $params, PREG_SET_ORDER);
            foreach ($params as [, $nulo, $tipo, $nombre, $descripcion]) {
                if (preg_match('/(^|[(,])\s*'.preg_quote($nulo, '/').$tipo.'\s+\$'.$nombre.'\b/', $firma) !== 1) {
                    continue;
                }
                $resto = mb_strtolower(trim($descripcion, " \t.*"));
                if ($resto === '' || $resto === mb_strtolower($nombre) || $resto === $tipo) {
                    $hallazgos[] = "{$token[2]}: @param {$nulo}{$tipo} \${$nombre}".($resto === '' ? '' : " {$descripcion}");
                }
            }
        }

        return $hallazgos;
    }

    /**
     * TF-QC-33 (b): un docblock de una línea en un método público de una policy que solo es una
     * orden en infinitivo, corta y sin matiz (sin «:», paréntesis, comas, código ni referencias).
     *
     * @return list<string> «línea: método — resumen»
     */
    public static function resumenesQueSoloSonElVerbo(string $codigo): array
    {
        $tokens = self::significativos($codigo);
        $hallazgos = [];

        foreach ($tokens as $i => $token) {
            if (! self::esTipo($token, T_DOC_COMMENT) || preg_match('#^/\*\* ([^\n]*) \*/$#u', $token[1], $m) !== 1) {
                continue;
            }
            if (! self::esTipo($tokens[$i + 1] ?? null, T_PUBLIC) || ! self::esTipo($tokens[$i + 2] ?? null, T_FUNCTION)) {
                continue;
            }
            $resumen = $m[1];
            $palabras = preg_split('/\s+/u', trim($resumen, '.')) ?: [];
            if (count($palabras) <= 8
                && preg_match('/[:(),;`\d—]|\bRN\b|@/u', $resumen) !== 1
                && preg_match('/^\p{Lu}\p{Ll}*(ar|er|ir)$/u', $palabras[0]) === 1) {
                $metodo = self::esTipo($tokens[$i + 3] ?? null, T_STRING) ? $tokens[$i + 3][1] : '?';
                $hallazgos[] = "{$token[2]}: {$metodo} — {$resumen}";
            }
        }

        return $hallazgos;
    }

    /**
     * Tokens sin espacios ni comentarios normales: lo que separa dos docblocks es código o nada.
     *
     * @return list<array{0: int, 1: string, 2: int}|string>
     */
    private static function significativos(string $codigo): array
    {
        return array_values(array_filter(
            token_get_all($codigo),
            fn (array|string $token): bool => ! is_array($token) || ! in_array($token[0], [T_WHITESPACE, T_COMMENT], true),
        ));
    }

    /**
     * La firma de la función que sigue al docblock (de `function` a `{` o `;`), o null si lo que
     * sigue no es una función.
     *
     * @param list<array{0: int, 1: string, 2: int}|string> $tokens
     */
    private static function firmaTrasDocblock(array $tokens, int $i): ?string
    {
        $j = $i + 1;
        while (isset($tokens[$j]) && is_array($tokens[$j]) && in_array($tokens[$j][0], [T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_ABSTRACT, T_FINAL], true)) {
            $j++;
        }
        if (! self::esTipo($tokens[$j] ?? null, T_FUNCTION)) {
            return null;
        }
        $firma = '';
        for (; isset($tokens[$j]) && $tokens[$j] !== '{' && $tokens[$j] !== ';'; $j++) {
            $firma .= (is_array($tokens[$j]) ? $tokens[$j][1] : $tokens[$j]).' ';
        }

        return $firma;
    }

    /**
     * @param array{0: int, 1: string, 2: int}|string|null $token
     *
     * @phpstan-assert-if-true array{0: int, 1: string, 2: int} $token
     */
    private static function esTipo(array|string|null $token, int $tipo): bool
    {
        return is_array($token) && $token[0] === $tipo;
    }
}
