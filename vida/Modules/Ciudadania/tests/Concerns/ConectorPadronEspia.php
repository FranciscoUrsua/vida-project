<?php

namespace Modules\Ciudadania\Tests\Concerns;

use Modules\Ciudadania\Contracts\PadronConectorInterface;
use Modules\Ciudadania\Services\Padron\Conectores\MockPadronConector;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;

/** Conector que apunta las llamadas y devuelve siempre la misma respuesta. */
final class ConectorPadronEspia implements PadronConectorInterface
{
    /** @var list<array{tipo: string, valor: string}> */
    public array $llamadas = [];

    public function __construct(private readonly ResultadoPadron $respuesta) {}

    public function consultarPorDocumento(string $tipo, string $valor): ResultadoPadron
    {
        $this->llamadas[] = ['tipo' => $tipo, 'valor' => $valor];

        return $this->respuesta;
    }

    public function identificador(): string
    {
        return MockPadronConector::IDENTIFICADOR;
    }
}
