<?php

namespace Modules\Consentimientos\Support;

use Modules\Consentimientos\Enums\RolOtorgante;

/**
 * Un bloque de firma de la hoja. Lo cubre uno de sus candidatos; si es de una entidad pública, la
 * entidad; si es libre (resolución judicial), cualquier persona registrada en VIDA.
 */
final readonly class HuecoFirma
{
    /** @param list<CandidatoFirma> $candidatos */
    public function __construct(
        public RolOtorgante $rol,
        public array $candidatos = [],
        public ?string $entidad = null,
        public bool $libre = false,
    ) {}

    public function etiqueta(): string
    {
        return $this->libre ? 'Quien designa la resolución judicial' : $this->rol->etiqueta();
    }

    public function admite(int $ciudadanoId): bool
    {
        if ($this->libre) {
            return true;
        }

        foreach ($this->candidatos as $candidato) {
            if ($candidato->persona->id === $ciudadanoId) {
                return true;
            }
        }

        return false;
    }

    public function candidato(int $ciudadanoId): ?CandidatoFirma
    {
        foreach ($this->candidatos as $candidato) {
            if ($candidato->persona->id === $ciudadanoId) {
                return $candidato;
            }
        }

        return null;
    }

    public function esDeEntidad(): bool
    {
        return $this->entidad !== null;
    }

    /** Lo que hace iguales dos huecos de titulares distintos (hermanos en una hoja, RN-04). */
    public function firma(): string
    {
        $ids = array_map(fn (CandidatoFirma $c) => $c->persona->id, $this->candidatos);
        sort($ids);

        return $this->rol->value.'|'.implode(',', $ids).'|'.$this->entidad.'|'.($this->libre ? 'libre' : '');
    }
}
