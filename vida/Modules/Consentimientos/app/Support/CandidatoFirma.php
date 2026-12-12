<?php

namespace Modules\Consentimientos\Support;

use App\Models\Ciudadano;
use Modules\Ciudadania\Models\CiudadanoRelacion;

/** Una persona que puede cubrir un hueco de firma, con la relación por la que firma (si no es la propia persona). */
final readonly class CandidatoFirma
{
    public function __construct(
        public Ciudadano $persona,
        public ?CiudadanoRelacion $relacion = null,
    ) {}

    public function relacionEtiqueta(): ?string
    {
        return $this->relacion?->tipoRelacion?->etiqueta;
    }
}
