<?php

namespace Modules\Consentimientos\Support;

use Illuminate\Support\Collection;
use Modules\Consentimientos\Models\Consentimiento;

/** La hoja generada y los registros pendientes de firma que ha creado (uno por titular). */
final readonly class PdfGenerado
{
    /** @param Collection<int, Consentimiento> $consentimientos */
    public function __construct(
        public string $codigoHoja,
        public string $contenido,
        public string $nombreFichero,
        public Collection $consentimientos,
    ) {}
}
