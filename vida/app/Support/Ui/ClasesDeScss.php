<?php

namespace App\Support\Ui;

/** Clases que definen los parciales SCSS propios. */
final class ClasesDeScss
{
    /**
     * Las que no son de Bootstrap, con el sitio de su primera definición.
     *
     * @param array<string, string> $parciales ruta relativa => contenido
     * @param array<string, true> $clasesBootstrap
     *
     * @return array<string, array{0: string, 1: int}> clase => [fichero, línea]
     */
    public function propias(array $parciales, array $clasesBootstrap): array
    {
        $propias = [];
        foreach ($parciales as $relativa => $contenido) {
            foreach ($this->clasesDefinidasEnScss($contenido) as $clase => $linea) {
                if (! isset($clasesBootstrap[$clase])) {
                    $propias[$clase] ??= [$relativa, $linea];
                }
            }
        }

        return $propias;
    }

    /**
     * Clases que aparecen en los selectores de un SCSS, resolviendo el anidamiento
     * (`&__elemento`, `&--modificador`, `.padre .hijo`).
     *
     * @return array<string, int> clase => línea de la primera definición
     */
    private function clasesDefinidasEnScss(string $contenido): array
    {
        $codigo = AnalisisTexto::sinComentariosScss($contenido);
        $codigo = preg_replace_callback('/#\{[^}]*\}/', fn (array $m) => str_pad(AnalisisTexto::INTERPOLACION, strlen($m[0]), '_'), $codigo) ?? $codigo;

        $clases = [];
        // Pila de marcos: selectores resueltos o null si el bloque no genera selectores (mixin, función).
        $pila = [[]];
        $buffer = '';
        $inicioBuffer = 0;
        $longitud = strlen($codigo);

        for ($i = 0; $i < $longitud; $i++) {
            $caracter = $codigo[$i];

            if ($caracter === '{') {
                $cabecera = trim($buffer);
                $padre = end($pila);

                if ($padre === null || preg_match('/^@(mixin|function)\b/', $cabecera)) {
                    $pila[] = null;
                } elseif (str_starts_with($cabecera, '@') || str_ends_with($cabecera, ':')) {
                    // @media, @include con bloque, @if…, o propiedad anidada: mismos selectores
                    $pila[] = $padre;
                } else {
                    $selectores = $this->resolverSelectores($padre, $cabecera);
                    $linea = AnalisisTexto::linea($codigo, $inicioBuffer + (strlen($buffer) - strlen(ltrim($buffer))));
                    foreach ($selectores as $selector) {
                        if (preg_match_all('/\.(-?[_a-zA-Z][\w-]*)/', $selector, $m)) {
                            foreach ($m[1] as $clase) {
                                if (! str_contains($clase, AnalisisTexto::INTERPOLACION)) {
                                    $clases[$clase] ??= $linea;
                                }
                            }
                        }
                    }
                    $pila[] = $selectores;
                }
                $buffer = '';
                $inicioBuffer = $i + 1;
            } elseif ($caracter === '}') {
                if (count($pila) > 1) {
                    array_pop($pila);
                }
                $buffer = '';
                $inicioBuffer = $i + 1;
            } elseif ($caracter === ';') {
                $buffer = '';
                $inicioBuffer = $i + 1;
            } else {
                $buffer .= $caracter;
            }
        }

        return $clases;
    }

    /**
     * Combina los selectores del bloque padre con los de una regla anidada.
     *
     * @param list<string> $padres
     *
     * @return list<string>
     */
    private function resolverSelectores(array $padres, string $cabecera): array
    {
        $hijos = array_map('trim', AnalisisTexto::dividirNivelSuperior($cabecera, ','));
        if ($padres === []) {
            return $hijos;
        }

        $resueltos = [];
        foreach ($padres as $padre) {
            foreach ($hijos as $hijo) {
                $resueltos[] = str_contains($hijo, '&') ? str_replace('&', $padre, $hijo) : "{$padre} {$hijo}";
            }
        }

        return $resueltos;
    }
}
