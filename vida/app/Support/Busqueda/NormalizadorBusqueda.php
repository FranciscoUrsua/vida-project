<?php

namespace App\Support\Busqueda;

use Illuminate\Support\Str;

/**
 * Normalización única del índice de búsqueda (B15): minúsculas, sin tildes ni diéresis, ñ → n,
 * sin signos; separa por espacios y guiones. La usan el índice y la búsqueda, para que lo que se
 * escribe y lo que se guardó coincidan.
 */
final class NormalizadorBusqueda
{
    /** Letras mínimas de una palabra o prefijo que se indexa y se busca. */
    public const MINIMO = 3;

    /** @return list<string> */
    public static function palabras(?string $texto): array
    {
        if ($texto === null || trim($texto) === '') {
            return [];
        }

        $plano = Str::lower(Str::ascii($texto));
        $plano = preg_replace('/[\s\-]+/u', ' ', $plano) ?? '';
        $plano = preg_replace('/[^a-z0-9 ]/', '', $plano) ?? '';

        return array_values(array_filter(explode(' ', $plano), fn (string $p) => $p !== ''));
    }

    /**
     * Palabras que se pueden buscar (3 letras o más).
     *
     * @return list<string>
     */
    public static function buscables(?string $texto): array
    {
        return array_values(array_unique(array_filter(self::palabras($texto), fn (string $p) => strlen($p) >= self::MINIMO)));
    }

    /**
     * Prefijos de 3 o más letras de una palabra, sin la palabra completa.
     *
     * @return list<string>
     */
    public static function prefijos(string $palabra): array
    {
        $prefijos = [];
        for ($n = self::MINIMO; $n < strlen($palabra); $n++) {
            $prefijos[] = substr($palabra, 0, $n);
        }

        return $prefijos;
    }
}
