<?php

namespace Modules\Requisitos\Support;

use App\Models\Ciudadano;
use Illuminate\Support\Carbon;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Ciudadania\Services\RepresentacionLegal;
use Modules\Ciudadania\Support\ColectivosCalculados;
use Modules\Requisitos\Enums\TipoCondicion;

/**
 * Evalúa una condición para una persona en una fecha. Devuelve null cuando falta el dato para
 * saberlo (sin fecha de nacimiento, o con una que no se puede leer; medida de apoyo sin alcance):
 * quien llama lo trata como indeterminado, nunca como cumple (RN-10). La edad es la de la fecha
 * dada, no la de la firma. Ningún dato de discapacidad ni valoración interviene (RN-11).
 */
class EvaluadorCondicion
{
    public function __construct(private readonly RepresentacionLegal $representacion) {}

    /**
     * @param AmbitoRepresentacion|null $ambito Ámbito del tipo de consentimiento; sin él, la medida
     *                                          de apoyo cuenta en cualquier ámbito.
     */
    public function evaluar(Condicion $condicion, Ciudadano $persona, Carbon $fecha, ?AmbitoRepresentacion $ambito = null): ?bool
    {
        return match ($condicion->tipo) {
            TipoCondicion::Siempre => true,
            TipoCondicion::EdadMenorQue => ($edad = $this->edad($persona, $fecha)) === null ? null : $edad < $condicion->n,
            TipoCondicion::EdadEntre => ($edad = $this->edad($persona, $fecha)) === null ? null : $edad >= $condicion->desde && $edad < $condicion->hasta,
            TipoCondicion::MayorDeEdad => ($edad = $this->edad($persona, $fecha)) === null ? null : $edad >= 18,
            TipoCondicion::TutelaEntidadPublica => $this->representacion->tutelaEntidadPublica($persona, $fecha) !== null,
            TipoCondicion::MedidaApoyoRepresentativa => $this->medidaApoyo($persona, $fecha, $ambito),
        };
    }

    private function edad(Ciudadano $persona, Carbon $fecha): ?int
    {
        try {
            return ColectivosCalculados::edad($persona, $fecha);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Sin ámbito: cierta si representa en alguno; null si alguna no tiene alcance y ninguna representa. */
    private function medidaApoyo(Ciudadano $persona, Carbon $fecha, ?AmbitoRepresentacion $ambito): ?bool
    {
        if ($ambito !== null) {
            return $this->representacion->tieneMedidaRepresentativa($persona, $ambito, $fecha);
        }

        $resultados = array_map(fn (AmbitoRepresentacion $a) => $this->representacion->tieneMedidaRepresentativa($persona, $a, $fecha), AmbitoRepresentacion::cases());

        return in_array(true, $resultados, true) ? true : (in_array(null, $resultados, true) ? null : false);
    }
}
