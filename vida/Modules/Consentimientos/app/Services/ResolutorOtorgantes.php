<?php

namespace Modules\Consentimientos\Services;

use App\Models\Ciudadano;
use Illuminate\Support\Carbon;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Services\RepresentacionLegal;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\ReglaOtorgamiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Support\CandidatoFirma;
use Modules\Consentimientos\Support\HuecoFirma;
use Modules\Consentimientos\Support\Indeterminado;
use Modules\Consentimientos\Support\OtorgantesEsperados;
use Modules\Requisitos\Enums\TipoCondicion;
use Modules\Requisitos\Support\EvaluadorCondicion;

/**
 * Quién debe consentir por una persona en una fecha (§4 del diseño). Las personas salen solo de
 * RepresentacionLegal: la capacidad no se deduce de ningún otro dato (RN-11).
 */
class ResolutorOtorgantes
{
    public const SIN_TITULARES = 'Sin padre, madre o tutor registrado';

    public function __construct(
        private readonly EvaluadorCondicion $condiciones,
        private readonly RepresentacionLegal $representacion,
    ) {}

    /** La primera regla cuya condición se cumple; indeterminado si antes falta un dato; null si ninguna aplica. */
    public function reglaAplicable(TipoConsentimiento $tipo, Ciudadano $persona, Carbon $fecha): ReglaOtorgamiento|Indeterminado|null
    {
        foreach ($tipo->reglas as $regla) {
            $condicion = $regla->condicionObjeto();
            $cumple = $this->condiciones->evaluar($condicion, $persona, $fecha, $tipo->ambito_representacion);

            if ($cumple === null) {
                return new Indeterminado(match ($condicion->tipo) {
                    TipoCondicion::EdadMenorQue, TipoCondicion::EdadEntre, TipoCondicion::MayorDeEdad => 'Falta la fecha de nacimiento',
                    TipoCondicion::MedidaApoyoRepresentativa => 'Medida de apoyo sin alcance registrado',
                    default => 'Falta un dato para saber quién debe consentir',
                });
            }

            if ($cumple) {
                return $regla;
            }
        }

        return null;
    }

    public function otorgantesEsperados(TipoConsentimiento $tipo, Ciudadano $persona, Carbon $fecha, ?ViaAlternativa $via = null): OtorgantesEsperados|Indeterminado
    {
        $regla = $this->reglaAplicable($tipo, $persona, $fecha);

        if ($regla instanceof Indeterminado) {
            return $regla;
        }

        if ($regla === null) {
            return new Indeterminado('Ninguna regla del tipo se aplica a esta persona');
        }

        $huecos = $via === null
            ? $this->huecosDeRegla($regla, $tipo, $persona, $fecha)
            : $this->huecosDeVia($via, $regla, $tipo, $persona, $fecha);

        if ($huecos instanceof Indeterminado) {
            return $huecos;
        }

        if ($regla->firma_persona) {
            $huecos[] = $this->huecoPersona($persona);
        }

        return new OtorgantesEsperados($huecos, $regla);
    }

    /** @return list<HuecoFirma>|Indeterminado */
    private function huecosDeRegla(ReglaOtorgamiento $regla, TipoConsentimiento $tipo, Ciudadano $persona, Carbon $fecha): array|Indeterminado
    {
        $ambito = $tipo->ambito_representacion;

        switch ($regla->otorgante) {
            case RolOtorgante::Persona:
                return [$this->huecoPersona($persona)];

            case RolOtorgante::TitularPatriaPotestad:
            case RolOtorgante::TodosTitularesPatriaPotestad:
            case RolOtorgante::EntidadPublica:
                if (($tutela = $this->representacion->tutelaEntidadPublica($persona, $fecha)) !== null) {
                    return [new HuecoFirma(RolOtorgante::EntidadPublica, entidad: $tutela->organo)];
                }

                if ($regla->otorgante === RolOtorgante::EntidadPublica) {
                    return new Indeterminado('Sin tutela de entidad pública registrada');
                }

                $titulares = $this->candidatos($this->representacion->titularesPatriaPotestad($persona, $fecha));
                if ($titulares === []) {
                    return new Indeterminado(self::SIN_TITULARES);
                }

                return $regla->otorgante === RolOtorgante::TitularPatriaPotestad
                    ? [new HuecoFirma(RolOtorgante::TitularPatriaPotestad, $titulares)]
                    : array_map(fn (CandidatoFirma $c) => new HuecoFirma(RolOtorgante::TodosTitularesPatriaPotestad, [$c]), $titulares);

            case RolOtorgante::RepresentanteAmbito:
                $representantes = $ambito === null ? [] : $this->candidatos($this->representacion->representantesPara($persona, $ambito, $fecha));

                return $representantes === []
                    ? new Indeterminado('Sin representante legal registrado para este ámbito')
                    : [new HuecoFirma(RolOtorgante::RepresentanteAmbito, $representantes)];

            case RolOtorgante::PersonaConCurador:
                $curadores = $ambito === null ? [] : $this->candidatos($this->representacion->curadorAsistencialPara($persona, $ambito, $fecha));

                return $curadores === []
                    ? new Indeterminado('Sin curador registrado para este ámbito')
                    : [$this->huecoPersona($persona), new HuecoFirma(RolOtorgante::PersonaConCurador, $curadores)];
        }
    }

    /**
     * Una vía sustituye a los titulares de la patria potestad: art. 156 e imposibilidad de comunicar,
     * por uno de ellos; la resolución judicial, por quien designe (hueco libre).
     *
     * @return list<HuecoFirma>|Indeterminado
     */
    private function huecosDeVia(ViaAlternativa $via, ReglaOtorgamiento $regla, TipoConsentimiento $tipo, Ciudadano $persona, Carbon $fecha): array|Indeterminado
    {
        if (! $tipo->vias->contains(fn ($v) => $v->via === $via)) {
            return new Indeterminado("El tipo no admite la vía «{$via->etiqueta()}»");
        }

        if (! in_array($regla->otorgante, [RolOtorgante::TitularPatriaPotestad, RolOtorgante::TodosTitularesPatriaPotestad], true)) {
            return new Indeterminado("La vía «{$via->etiqueta()}» no se aplica a esta persona");
        }

        if ($via === ViaAlternativa::ResolucionJudicial) {
            return [new HuecoFirma(RolOtorgante::TitularPatriaPotestad, libre: true)];
        }

        $titulares = $this->candidatos($this->representacion->titularesPatriaPotestad($persona, $fecha));

        return $titulares === []
            ? new Indeterminado(self::SIN_TITULARES)
            : [new HuecoFirma(RolOtorgante::TitularPatriaPotestad, $titulares)];
    }

    private function huecoPersona(Ciudadano $persona): HuecoFirma
    {
        return new HuecoFirma(RolOtorgante::Persona, [new CandidatoFirma($persona)]);
    }

    /**
     * @param iterable<CiudadanoRelacion> $relaciones
     *
     * @return list<CandidatoFirma>
     */
    private function candidatos(iterable $relaciones): array
    {
        $candidatos = [];
        foreach ($relaciones as $relacion) {
            $candidatos[$relacion->ciudadano_relacionado_id] ??= new CandidatoFirma($relacion->ciudadanoRelacionado, $relacion);
        }

        return array_values($candidatos);
    }
}
