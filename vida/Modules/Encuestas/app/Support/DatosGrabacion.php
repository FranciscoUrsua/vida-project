<?php

namespace Modules\Encuestas\Support;

use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\QuienResponde;

/**
 * Lo que se graba de una hoja o una entrevista (paso 4.3). Las respuestas van por código de
 * pregunta; NS/NC se marca aparte para poder rechazar un valor y NS/NC a la vez (TF-ESA-18). Cada
 * pregunta de la versión vigente lleva una de las dos cosas (DS-2026-12-11-01).
 */
final class DatosGrabacion
{
    /**
     * @param array<string, int|string|null> $respuestas Valor por código: 0 a 10, una opción, `si`/`no`.
     * @param list<string> $nsnc Códigos marcados como NS/NC.
     */
    public function __construct(
        public readonly CanalEncuesta $canal,
        public readonly QuienResponde $responde,
        public readonly ?string $folio = null,
        public readonly ?int $prestacionId = null,
        public readonly ?int $actividadId = null,
        public readonly array $respuestas = [],
        public readonly array $nsnc = [],
    ) {}
}
