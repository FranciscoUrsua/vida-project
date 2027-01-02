<?php

namespace App\Exceptions\Anonimizacion;

use RuntimeException;

/**
 * La validación final de k-anonimato falló: existen combinaciones de
 * cuasi-identificadores con menos de K personas distintas tras aplicar la cascada completa.
 *
 * Este error bloquea la entrega del fichero de extracción. El job queda
 * en estado 'error_k_anonimato'. Ver docs/anonimizacion.md § 6.2.
 */
class KAnonimatoValidacionException extends RuntimeException
{
    /**
     * @param  array<string>  $combinacionesProblematicas  Referencias opacas a combinaciones < K
     */
    public function __construct(private readonly array $combinacionesProblematicas)
    {
        $n = count($combinacionesProblematicas);
        parent::__construct("Validación de k-anonimato fallida: {$n} combinación(es) con menos de K personas distintas tras la generalización permitida");
    }

    /** @return array<string> */
    public function getCombinaciones(): array
    {
        return $this->combinacionesProblematicas;
    }
}
