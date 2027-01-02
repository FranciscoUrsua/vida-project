<?php

namespace App\Contracts\Analitica;

use App\Services\Analitica\ContextoDestinoAnalitico;
use App\Services\Analitica\ResultadoEntregaAnalitica;

interface ConectorExportacionAnalitica
{
    /**
     * Recibe exclusivamente filas validadas y transformadas, nunca modelos ni claves de origen.
     *
     * @param  iterable<array<string, mixed>>  $conjuntosPreparados
     * @param  array<string, scalar|null>  $manifiesto
     */
    public function entregar(iterable $conjuntosPreparados, array $manifiesto, ContextoDestinoAnalitico $destino): ResultadoEntregaAnalitica;
}
