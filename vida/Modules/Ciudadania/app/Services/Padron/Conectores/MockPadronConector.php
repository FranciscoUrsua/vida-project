<?php

namespace Modules\Ciudadania\Services\Padron\Conectores;

use Modules\Ciudadania\Contracts\PadronConectorInterface;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;

/** Padrón simulado para local, tests y staging; `PadronService` no lo usa en producción (PAD-4). */
class MockPadronConector implements PadronConectorInterface
{
    public const IDENTIFICADOR = 'mock';

    public function consultarPorDocumento(string $tipo, string $valor): ResultadoPadron
    {
        return ResultadoPadron::noEncontrado();
    }

    public function identificador(): string
    {
        return self::IDENTIFICADOR;
    }
}
