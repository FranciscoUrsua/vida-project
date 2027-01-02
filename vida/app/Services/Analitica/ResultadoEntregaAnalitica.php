<?php

namespace App\Services\Analitica;

final readonly class ResultadoEntregaAnalitica
{
    public function __construct(
        public string $identificador,
        public bool $confirmada,
        public ?string $referenciaExterna = null,
    ) {}
}
