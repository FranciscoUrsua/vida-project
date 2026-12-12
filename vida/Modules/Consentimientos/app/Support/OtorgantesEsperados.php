<?php

namespace Modules\Consentimientos\Support;

use Modules\Consentimientos\Models\ReglaOtorgamiento;

/** Los huecos de firma que exige la regla aplicable (o la vía alternativa) en una fecha. */
final readonly class OtorgantesEsperados
{
    /** @param list<HuecoFirma> $huecos */
    public function __construct(
        public array $huecos,
        public ?ReglaOtorgamiento $regla = null,
    ) {}

    /**
     * Si las firmas cubren todos los huecos, cada firma en un solo hueco.
     *
     * @param list<int> $firmantes Personas que firmaron.
     */
    public function cubiertosPor(array $firmantes, bool $firmaEntidad = false): bool
    {
        return $this->primerHuecoSinCubrir($firmantes, $firmaEntidad) === null;
    }

    /** @param list<int> $firmantes */
    public function primerHuecoSinCubrir(array $firmantes, bool $firmaEntidad = false): ?HuecoFirma
    {
        $libres = array_values(array_unique($firmantes));

        // Primero los huecos con candidatos concretos, para que un hueco libre no se quede a la persona de otro
        $orden = $this->huecos;
        usort($orden, fn (HuecoFirma $a, HuecoFirma $b) => (int) $a->libre <=> (int) $b->libre);

        foreach ($orden as $hueco) {
            if ($hueco->esDeEntidad()) {
                if (! $firmaEntidad) {
                    return $hueco;
                }

                continue;
            }

            $usado = null;
            foreach ($libres as $indice => $id) {
                if ($hueco->admite($id)) {
                    $usado = $indice;
                    break;
                }
            }

            if ($usado === null) {
                return $hueco;
            }

            unset($libres[$usado]);
        }

        return null;
    }

    /** Huecos iguales: los mismos roles y las mismas personas (hermanos en una hoja). */
    public function equivaleA(self $otros): bool
    {
        return array_map(fn (HuecoFirma $h) => $h->firma(), $this->huecos) === array_map(fn (HuecoFirma $h) => $h->firma(), $otros->huecos);
    }
}
