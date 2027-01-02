<?php

namespace App\Services\Analitica;

use InvalidArgumentException;

final readonly class ContextoDestinoAnalitico
{
    /** @param array<string, scalar|null> $parametrosNoSecretos */
    public function __construct(
        public string $codigoConfigurado,
        public string $entorno,
        public array $parametrosNoSecretos,
    ) {
        if (trim($codigoConfigurado) === '' || ! in_array($entorno, ['pruebas', 'preproduccion', 'produccion'], true)) {
            throw new InvalidArgumentException('El destino debe estar configurado y declarar un entorno conocido.');
        }
    }
}
