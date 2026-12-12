<?php

namespace Modules\Consentimientos\Support;

/** Quién va a firmar cada hueco de la hoja, en el orden de la propuesta. Null en el de una entidad. */
final readonly class OtorgantesElegidos
{
    /** @param array<int, int|null> $porHueco Índice del hueco => id de la persona. */
    public function __construct(public array $porHueco) {}

    public function de(int $hueco): ?int
    {
        return $this->porHueco[$hueco] ?? null;
    }
}
