<?php

namespace App\Support\Ui;

/** Clases que usa una vista Blade, también dentro de expresiones, y si se pueden comprobar. */
final class ClasesDeBlade
{
    /** Nombre de clase CSS válido (incluye formas Tailwind como `md:flex` o `w-1/2`). */
    private const PATRON_TOKEN_CLASE = '/^-?[A-Za-z_][\w:\/.\[\]%#-]*$/';

    /**
     * Clases literales usadas en una vista, con su posición.
     *
     * Devuelve también los prefijos de clases construidas dinámicamente
     * (`badge-{{ $tipo }}`), de tipo `dinamica`, y las interpolaciones que no se
     * pueden comprobar, de tipo `opaca` (con la expresión en lugar de la clase).
     *
     * @return list<array{0: string, 1: int, 2: string}> [clase, offset, tipo: clase|dinamica|opaca]
     */
    public function clasesUsadas(string $contenido): array
    {
        $clases = [];

        // class="…" y wire:loading.class="…" (no :class ni x-bind:class, que son JS)
        $patron = '/(?<![\w:.-])(?:wire:[\w.-]*\.)?class\s*=\s*"([^"]*)"/';
        if (preg_match_all($patron, $contenido, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[1] as [$valor, $offset]) {
                foreach ($this->clasesDeValorBlade($valor) as [$clase, $tipo]) {
                    $clases[] = [$clase, $offset, $tipo];
                }
            }
        }

        // :class="{ 'a': cond }" y x-bind:class: las claves literales de objeto o array
        if (preg_match_all('/(?:x-bind)?:class\s*=\s*"([^"]*)"/', $contenido, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[1] as [$valor, $offset]) {
                foreach ($this->literalesDeExpresion($valor) as $literal) {
                    foreach (preg_split('/\s+/', trim($literal)) ?: [] as $clase) {
                        $clases[] = [$clase, $offset, 'clase'];
                    }
                }
            }
        }

        // @class([...])
        if (preg_match_all('/@class\s*\(/', $contenido, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as [$inicio, $offset]) {
                $argumentos = AnalisisTexto::entreParentesis($contenido, $offset + strlen($inicio) - 1);
                foreach ($this->clasesDeArrayPhp($argumentos) as $clase) {
                    $clases[] = [$clase, $offset, 'clase'];
                }
            }
        }

        // 'class' => '…' en @php, componentes y $attributes->merge()
        if (preg_match_all("/'class'\s*=>\s*'([^']*)'/", $contenido, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[1] as [$valor, $offset]) {
                foreach (preg_split('/\s+/', trim($valor)) ?: [] as $clase) {
                    $clases[] = [$clase, $offset, 'clase'];
                }
            }
        }

        return array_values(array_filter(
            $clases,
            fn (array $c) => $c[0] !== '' && ($c[2] !== 'clase' || preg_match(self::PATRON_TOKEN_CLASE, $c[0]) === 1),
        ));
    }

    /**
     * Badges cuyo color se elige en la propia vista: un literal de tono dentro de `{{ }}` o con
     * condición en `@class`. Un badge de color fijo no lo es.
     *
     * @return list<array{0: string, 1: int}> [clases de tono, offset]
     */
    public function badgesConColorEnLaVista(string $contenido): array
    {
        $candidatos = [];

        if (preg_match_all('/(?<![\w:.-])class\s*=\s*"([^"]*)"/', $contenido, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[1] as [$valor, $offset]) {
                if (preg_match('/(?<![\w-])badge(?![\w-])/', $valor) === 1 && preg_match_all('/\{\{(.*?)\}\}/s', $valor, $expresiones)) {
                    $candidatos[] = [implode(' ', array_merge(...array_map($this->literalesDeExpresion(...), $expresiones[1]))), $offset];
                }
            }
        }

        if (preg_match_all('/@class\s*\(/', $contenido, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as [$inicio, $offset]) {
                $argumentos = AnalisisTexto::entreParentesis($contenido, $offset + strlen($inicio) - 1);
                if (preg_match('/(?<![\w-])badge(?![\w-])/', $argumentos) === 1 && preg_match_all('/[\'"]([^\'"]*)[\'"]\s*=>/', $argumentos, $condicionales)) {
                    $candidatos[] = [implode(' ', $condicionales[1]), $offset];
                }
            }
        }

        $tonos = implode('|', array_column(Tono::cases(), 'value'));
        $encontrados = [];
        foreach ($candidatos as [$literales, $offset]) {
            if (preg_match_all("/(?<![\\w-])(?:text-)?bg-(?:{$tonos})(?:-subtle)?(?![\\w-])/", $literales, $clases)) {
                $encontrados[] = [implode(', ', array_unique($clases[0])), $offset];
            }
        }

        return $encontrados;
    }

    /**
     * Clases de un valor de atributo class con Blade dentro.
     *
     * Los literales de `{{ }}` que actúan como resultado (tras `?`, `:`, `=>`…)
     * se tratan como clases; las directivas (`@if`, `@error`…) se ignoran; un
     * texto pegado a `{{` o `}}` es una clase dinámica. Una expresión cuyo
     * resultado no se puede comprobar se devuelve entera, como `opaca`.
     *
     * @return list<array{0: string, 1: string}> [clase, tipo: clase|dinamica|opaca]
     */
    private function clasesDeValorBlade(string $valor): array
    {
        $clases = [];

        $valor = preg_replace_callback('/\{\{(.*?)\}\}|\{!!(.*?)!!\}/s', function (array $m) use (&$clases) {
            $expresion = $m[1] !== '' ? $m[1] : ($m[2] ?? '');
            if (! $this->esResultadoComprobable($expresion)) {
                $clases[] = [trim($expresion), 'opaca'];
            }
            foreach ($this->literalesDeExpresion($expresion) as $literal) {
                foreach (preg_split('/\s+/', trim($literal)) ?: [] as $clase) {
                    $clases[] = [$clase, 'clase'];
                }
            }

            return AnalisisTexto::INTERPOLACION;
        }, $valor) ?? $valor;

        // Directivas Blade dentro del atributo: @if(...), @endif, @error('x')…
        $valor = preg_replace('/@\w+(\s*\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\))?/', ' ', $valor) ?? $valor;

        foreach (preg_split('/\s+/', trim($valor)) ?: [] as $token) {
            if ($token === '') {
                continue;
            }
            if (str_contains($token, AnalisisTexto::INTERPOLACION)) {
                $prefijo = explode(AnalisisTexto::INTERPOLACION, $token)[0];
                if ($prefijo !== '') {
                    $clases[] = [$prefijo, 'dinamica'];
                }

                continue;
            }
            $clases[] = [$token, 'clase'];
        }

        return $clases;
    }

    /**
     * Indica si todo lo que puede devolver una expresión de un atributo de clase
     * es comprobable: un literal, una llamada a un método `clases…()` (sus clases
     * se comprueban en su {@see FuenteClasesCss}), o un ternario o `??` cuyas
     * ramas lo son. Las condiciones de los ternarios no cuentan.
     *
     * @param string $expresion Código PHP de dentro de `{{ }}`.
     */
    private function esResultadoComprobable(string $expresion): bool
    {
        $tokens = @token_get_all('<?php '.$expresion.';');
        $tokens = array_values(array_filter(
            $tokens,
            fn ($t) => ! is_array($t) || ! in_array($t[0], [T_OPEN_TAG, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true),
        ));
        array_pop($tokens);

        return $this->tokensComprobables($tokens);
    }

    /**
     * Parte recursiva de {@see esResultadoComprobable()} sobre tokens de PHP.
     *
     * @param list<string|array{0: int, 1: string, 2: int}> $tokens
     */
    private function tokensComprobables(array $tokens): bool
    {
        // Paréntesis que envuelven toda la expresión
        while (count($tokens) >= 2 && $tokens[0] === '(' && $this->cierreDe($tokens, 0) === count($tokens) - 1) {
            $tokens = array_slice($tokens, 1, -1);
        }
        if ($tokens === []) {
            return false;
        }

        // Ternario de nivel superior (en PHP 8 los anidados van entre paréntesis)
        $pregunta = $this->posicionNivelSuperior($tokens, fn ($t) => $t === '?');
        if ($pregunta !== null) {
            $resto = array_slice($tokens, $pregunta + 1);
            $dosPuntos = $this->posicionNivelSuperior($resto, fn ($t) => $t === ':');
            if ($dosPuntos === null) {
                return false;
            }
            $siVerdadero = array_slice($resto, 0, $dosPuntos);
            if ($siVerdadero === []) {
                // `a ?: b` devuelve la propia condición
                $siVerdadero = array_slice($tokens, 0, $pregunta);
            }

            return $this->tokensComprobables($siVerdadero)
                && $this->tokensComprobables(array_slice($resto, $dosPuntos + 1));
        }

        // `a ?? b`: puede salir cualquiera de las dos partes
        $coalesce = $this->posicionNivelSuperior($tokens, fn ($t) => is_array($t) && $t[0] === T_COALESCE);
        if ($coalesce !== null) {
            return $this->tokensComprobables(array_slice($tokens, 0, $coalesce))
                && $this->tokensComprobables(array_slice($tokens, $coalesce + 1));
        }

        if (count($tokens) === 1) {
            return is_array($tokens[0]) && $tokens[0][0] === T_CONSTANT_ENCAPSED_STRING;
        }

        // Llamada final a un método clases…(): `$x->clasesSuave()`, `Clase::clasesPunto($v)`
        $ultimo = count($tokens) - 1;
        if ($tokens[$ultimo] !== ')') {
            return false;
        }
        $apertura = $this->aperturaDe($tokens, $ultimo);
        $nombre = $tokens[$apertura - 1] ?? null;
        $operador = $tokens[$apertura - 2] ?? null;

        return is_array($nombre) && $nombre[0] === T_STRING && preg_match('/^clases[A-Z]/', $nombre[1]) === 1
            && is_array($operador) && in_array($operador[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON], true);
    }

    /**
     * Primera posición de nivel superior (fuera de paréntesis, corchetes y
     * llaves) cuyo token cumple la condición.
     *
     * @param list<string|array{0: int, 1: string, 2: int}> $tokens
     * @param callable(string|array{0: int, 1: string, 2: int}): bool $condicion
     */
    private function posicionNivelSuperior(array $tokens, callable $condicion): ?int
    {
        $nivel = 0;
        foreach ($tokens as $i => $token) {
            if (in_array($token, ['(', '[', '{'], true)) {
                $nivel++;
            } elseif (in_array($token, [')', ']', '}'], true)) {
                $nivel--;
            } elseif ($nivel === 0 && $condicion($token)) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Posición del paréntesis que cierra el que abre en `$inicio`.
     *
     * @param list<string|array{0: int, 1: string, 2: int}> $tokens
     */
    private function cierreDe(array $tokens, int $inicio): ?int
    {
        $nivel = 0;
        for ($i = $inicio, $n = count($tokens); $i < $n; $i++) {
            $nivel += match ($tokens[$i]) {
                '(' => 1, ')' => -1, default => 0
            };
            if ($nivel === 0) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Posición del paréntesis que abre el que cierra en `$fin`.
     *
     * @param list<string|array{0: int, 1: string, 2: int}> $tokens
     */
    private function aperturaDe(array $tokens, int $fin): int
    {
        $nivel = 0;
        for ($i = $fin; $i >= 0; $i--) {
            $nivel += match ($tokens[$i]) {
                ')' => 1, '(' => -1, default => 0
            };
            if ($nivel === 0) {
                return $i;
            }
        }

        return 0;
    }

    /**
     * Literales de cadena de una expresión PHP/JS que actúan como valor devuelto.
     *
     * Se descartan los que se comparan (`=== 'x'`), los que son claves de `match`
     * o de array seguidas de `=>` y los argumentos de funciones (`route('x')`).
     * En objetos JS (`{ 'a': cond }`) se toman las claves.
     *
     * @return list<string>
     */
    private function literalesDeExpresion(string $expresion): array
    {
        $literales = [];
        if (! preg_match_all('/([\'"])((?:(?!\1)[^\\\\]|\\\\.)*)\1/', $expresion, $m, PREG_OFFSET_CAPTURE)) {
            return [];
        }
        foreach ($m[0] as $i => [$completo, $offset]) {
            $antes = rtrim(substr($expresion, 0, $offset));
            $despues = ltrim(substr($expresion, $offset + strlen($completo)));
            $previo = $antes === '' ? '' : substr($antes, -1);

            $esClaveObjetoJs = in_array($previo, ['{', ','], true) && str_starts_with($despues, ':');
            $esResultado = in_array($previo, ['', '?', ':', '>', '.'], true)
                && ! str_starts_with($despues, '=')
                && ! str_starts_with($despues, '!')
                && ! ($previo === '>' && ! str_ends_with($antes, '=>'));

            if ($esClaveObjetoJs || $esResultado) {
                $literales[] = $m[2][$i][0];
            }
        }

        return $literales;
    }

    /**
     * Clases de los argumentos de `@class([...])`: claves de los pares
     * `'clase' => condición` y valores sueltos.
     *
     * @return list<string>
     */
    private function clasesDeArrayPhp(string $argumentos): array
    {
        $interior = trim($argumentos);
        if (str_starts_with($interior, '[') && str_ends_with($interior, ']')) {
            $interior = substr($interior, 1, -1);
        }

        $clases = [];
        foreach (AnalisisTexto::dividirNivelSuperior($interior, ',') as $elemento) {
            $partes = AnalisisTexto::dividirNivelSuperior($elemento, '=>');
            $literal = trim($partes[0]);
            if (preg_match('/^([\'"])(.*)\1$/s', $literal, $m)) {
                foreach (preg_split('/\s+/', trim($m[2])) ?: [] as $clase) {
                    $clases[] = $clase;
                }
            }
        }

        return $clases;
    }
}
