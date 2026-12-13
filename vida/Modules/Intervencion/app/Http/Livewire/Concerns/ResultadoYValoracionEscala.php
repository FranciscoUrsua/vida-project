<?php

namespace Modules\Intervencion\Http\Livewire\Concerns;

use Modules\Escalas\Models\PaseEscala;
use Modules\Escalas\Models\TipoEscala;
use Modules\Escalas\Support\ResultadoEscala;

/**
 * Resultado calculado antes de completar el pase y valoración profesional, comunes a la
 * escala desde la Historia Social y desde un encargo (misma vista).
 *
 * La valoración se exige aquí y otra vez en `PaseEscalaService` (D9 de las instrucciones):
 * la escala sustenta la valoración, no la sustituye.
 *
 * @property-read TipoEscala|null $tipoEscala
 */
trait ResultadoYValoracionEscala
{
    public string $valoracionProfesional = '';

    /**
     * Resultado de las respuestas marcadas hasta ahora, o null sin escala elegida.
     *
     * @return array<string, mixed>|null
     */
    public function resultadoEnCurso(): ?array
    {
        return $this->tipoEscala === null ? null : ResultadoEscala::deRespuestas($this->tipoEscala, $this->respuestas);
    }

    /** Comprueba la valoración profesional en la pantalla; el servicio la vuelve a comprobar. */
    protected function validarValoracionProfesional(): bool
    {
        if (! PaseEscala::valoracionSuficiente($this->valoracionProfesional)) {
            $this->addError('valoracionProfesional', 'Escribe tu valoración del resultado (al menos '.PaseEscala::MIN_VALORACION_PROFESIONAL.' caracteres).');

            return false;
        }

        return true;
    }
}
