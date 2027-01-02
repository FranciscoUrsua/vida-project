<?php

namespace App\Services\Analitica;

use InvalidArgumentException;

final readonly class RegistroOrigenAnalitico
{
    /** @param array<string, mixed> $valores */
    public function __construct(
        public array $valores,
        public int|string|null $identidadCanonica,
        public string $tipoIdentidad = 'ciudadano',
    ) {
        if (! in_array($tipoIdentidad, ['ciudadano', 'profesional'], true)
            || ($identidadCanonica !== null && trim((string) $identidadCanonica) === '')) {
            throw new InvalidArgumentException('La identidad del registro analítico no tiene un tipo o valor admitido.');
        }
    }
}
