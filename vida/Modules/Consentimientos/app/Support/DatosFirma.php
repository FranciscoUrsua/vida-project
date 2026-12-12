<?php

namespace Modules\Consentimientos\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/** Lo que figura en una hoja firmada (§6.2 del diseño). */
final readonly class DatosFirma
{
    /** Clave del resultado de una hoja sin apartados. */
    public const SIN_APARTADOS = '*';

    /**
     * @param array<string, bool> $resultados Código del apartado => «Sí, otorgo». Sin apartados, la clave `*`.
     * @param list<int> $firmantes Personas que firmaron.
     * @param bool $firmaEntidad Consta el documento de la entidad pública tutora.
     * @param UploadedFile|string|null $soporteVia Documento de soporte de la vía alternativa.
     * @param array{fecha: string, medio: string}|null $informado Art. 156: cuándo y cómo se informó al otro progenitor.
     */
    public function __construct(
        public Carbon $fechaFirma,
        public array $resultados,
        public array $firmantes,
        public bool $firmaEntidad = false,
        public UploadedFile|string|null $soporteVia = null,
        public ?array $informado = null,
    ) {}
}
