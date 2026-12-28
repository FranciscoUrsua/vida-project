<?php

namespace App\Support\Ui;

/** Lectura de Blade, SCSS y CSS por texto que comparten las reglas de {@see AuditorUi}. */
final class AnalisisTexto
{
    /** Marcador que sustituye a una interpolación de Blade o de Sass (`#{…}`) para no romper el análisis. */
    public const INTERPOLACION = '__INTERP__';

    /**
     * Clases que aparecen en los selectores de un CSS compilado.
     *
     * @return array<string, true>
     */
    public static function clasesDeCss(string $css): array
    {
        $css = preg_replace('#/\*.*?\*/#s', '', $css) ?? $css;
        // Solo selectores: se quitan los bloques de declaraciones.
        $selectores = preg_replace('/\{[^{}]*\}/', ' ', $css) ?? $css;
        $clases = [];
        if (preg_match_all('/\.(-?[_a-zA-Z](?:[\w-]|\\\\.)*)/', $selectores, $m)) {
            foreach ($m[1] as $clase) {
                $clases[stripslashes($clase)] = true;
            }
        }

        return $clases;
    }

    /**
     * Nombres de variables CSS declaradas (`--nombre:`) en un texto.
     *
     * @return list<string>
     */
    public static function variablesDeclaradas(string $css): array
    {
        return preg_match_all('/(--[\w-]+)\s*:/', $css, $m) ? $m[1] : [];
    }

    /**
     * Valores de un atributo HTML con su offset (no los enlazados con `:` de Alpine).
     *
     * @return list<array{0: string, 1: int}>
     */
    public static function atributos(string $contenido, string $nombre): array
    {
        $patron = '/(?<![\w:.-])'.preg_quote($nombre, '/').'\s*=\s*"([^"]*)"/';

        return preg_match_all($patron, $contenido, $m, PREG_OFFSET_CAPTURE) ? $m[1] : [];
    }

    /**
     * Declaraciones de un estilo inline, sin partir las expresiones `{{ }}`.
     *
     * @return list<string>
     */
    public static function declaraciones(string $estilo): array
    {
        return array_values(array_filter(
            array_map('trim', self::dividirNivelSuperior($estilo, ';')),
            fn (string $d) => $d !== '',
        ));
    }

    /**
     * Divide un texto por un separador ignorando lo que va entre paréntesis,
     * corchetes, llaves o comillas.
     *
     * @return list<string>
     */
    public static function dividirNivelSuperior(string $texto, string $separador): array
    {
        $partes = [];
        $actual = '';
        $nivel = 0;
        $comilla = null;
        $longitud = strlen($texto);
        $largoSeparador = strlen($separador);

        for ($i = 0; $i < $longitud; $i++) {
            $c = $texto[$i];
            if ($comilla !== null) {
                $actual .= $c;
                if ($c === '\\' && $i + 1 < $longitud) {
                    $actual .= $texto[++$i];
                } elseif ($c === $comilla) {
                    $comilla = null;
                }

                continue;
            }
            if ($c === '"' || $c === "'") {
                $comilla = $c;
            } elseif (in_array($c, ['(', '[', '{'], true)) {
                $nivel++;
            } elseif (in_array($c, [')', ']', '}'], true)) {
                $nivel--;
            } elseif ($nivel === 0 && substr($texto, $i, $largoSeparador) === $separador) {
                $partes[] = $actual;
                $actual = '';
                $i += $largoSeparador - 1;

                continue;
            }
            $actual .= $c;
        }
        $partes[] = $actual;

        return $partes;
    }

    /** Contenido entre el paréntesis de apertura en `$apertura` y su cierre. */
    public static function entreParentesis(string $texto, int $apertura): string
    {
        $nivel = 0;
        $longitud = strlen($texto);
        for ($i = $apertura; $i < $longitud; $i++) {
            if ($texto[$i] === '(') {
                $nivel++;
            } elseif ($texto[$i] === ')' && --$nivel === 0) {
                return substr($texto, $apertura + 1, $i - $apertura - 1);
            }
        }

        return '';
    }

    /** Quita comentarios Blade conservando los saltos de línea. */
    public static function sinComentariosBlade(string $contenido): string
    {
        return preg_replace_callback('/\{\{--.*?--\}\}/s', fn (array $m) => preg_replace('/[^\n]/', ' ', $m[0]) ?? '', $contenido) ?? $contenido;
    }

    /** Quita comentarios SCSS (de bloque y de línea, salvo `//` en URLs) conservando los saltos de línea. */
    public static function sinComentariosScss(string $contenido): string
    {
        return preg_replace_callback('#/\*.*?\*/|(?<![:"\'])//[^\n]*#s', fn (array $m) => preg_replace('/[^\n]/', ' ', $m[0]) ?? '', $contenido) ?? $contenido;
    }

    /** Número de línea (desde 1) de un offset. */
    public static function linea(string $texto, int $offset): int
    {
        return substr_count($texto, "\n", 0, min($offset, strlen($texto))) + 1;
    }

    /**
     * Si una ruta relativa encaja con alguno de los patrones fnmatch().
     *
     * @param list<string> $patrones
     */
    public static function encaja(string $ruta, array $patrones): bool
    {
        foreach ($patrones as $patron) {
            if (fnmatch($patron, $ruta)) {
                return true;
            }
        }

        return false;
    }
}
