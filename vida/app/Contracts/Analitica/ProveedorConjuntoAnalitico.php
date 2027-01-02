<?php

namespace App\Contracts\Analitica;

use App\Services\Analitica\ContextoLecturaAnalitica;
use App\Services\Analitica\DefinicionConjuntoAnalitico;

interface ProveedorConjuntoAnalitico
{
    public function definicion(): DefinicionConjuntoAnalitico;

    /**
     * Lee solo la proyección mínima para el ámbito y periodo ya autorizados; no devuelve modelos Eloquent.
     *
     * @return iterable<array<string, mixed>>
     */
    public function leer(ContextoLecturaAnalitica $contexto): iterable;
}
