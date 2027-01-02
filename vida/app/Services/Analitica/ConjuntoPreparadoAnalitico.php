<?php

namespace App\Services\Analitica;

final readonly class ConjuntoPreparadoAnalitico
{
    /**
     * @param list<array{codigo: string, tipo: string, nulable: bool, clasificacion: string}> $esquema
     * @param list<array<string, scalar|null>> $filas
     */
    public function __construct(
        public string $codigo,
        public int $versionContrato,
        public array $esquema,
        public array $filas,
    ) {}
}
