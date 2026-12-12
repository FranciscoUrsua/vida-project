<?php

namespace Modules\Consentimientos\Support;

/** No se puede saber quién debe consentir: falta un dato (RN-10). Nunca equivale a «cumple». */
final readonly class Indeterminado
{
    public function __construct(public string $motivo) {}
}
