<?php

namespace App\Contracts\Analitica;

use App\Exceptions\Analitica\FalloTransitorioPreparacionAnalitica;
use App\Services\Analitica\ContextoLecturaAnalitica;
use App\Services\Analitica\DefinicionConjuntoAnalitico;
use App\Services\Analitica\RegistroOrigenAnalitico;

interface ProveedorConjuntoAnalitico
{
    public function definicion(): DefinicionConjuntoAnalitico;

    /**
     * Lee solo la proyección mínima para el ámbito y periodo ya autorizados; no devuelve modelos Eloquent.
     *
     * @return iterable<RegistroOrigenAnalitico>
     *
     * @throws FalloTransitorioPreparacionAnalitica
     */
    public function leer(ContextoLecturaAnalitica $contexto): iterable;
}
