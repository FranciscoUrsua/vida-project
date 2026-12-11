<?php

namespace Modules\Ciudadania\Services;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Ciudadania\Enums\ImplicacionFuncional;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\TipoRelacion;
use Modules\Ciudadania\Models\TutelaEntidadPublica;
use Modules\Ciudadania\Support\ColectivosCalculados;

/**
 * Quién representa legalmente a una persona en una fecha (docs/modulo-consentimientos.md §5). Es la
 * única fuente que usa Consentimientos.
 *
 * Decide por la implicación funcional del tipo de relación, nunca por el slug. La capacidad no se
 * deduce (RN-11): ningún dato de discapacidad, dependencia ni valoración interviene, y una medida
 * sin alcance no representa en ningún ámbito. Devuelve las relaciones aunque el representante sea
 * una persona protegida: qué se muestra lo decide la presentación.
 */
class RepresentacionLegal
{
    /** Medidas que representan en los ámbitos de su alcance. */
    private const MEDIDAS_REPRESENTATIVAS = [
        ImplicacionFuncional::CuradorRepresentativo,
        ImplicacionFuncional::DefensorJudicial,
        ImplicacionFuncional::GuardadorHecho,
    ];

    /**
     * Progenitores vigentes sin patria potestad limitada, más el tutor legal.
     *
     * @return Collection<int, CiudadanoRelacion>
     */
    public function titularesPatriaPotestad(Ciudadano $persona, Carbon $fecha): Collection
    {
        return $this->relaciones($persona, $fecha, [ImplicacionFuncional::Progenitor, ImplicacionFuncional::TutorLegal])
            ->reject(fn (CiudadanoRelacion $r) => $r->patria_potestad_limitada)
            ->values();
    }

    /**
     * Curadores representativos, defensores judiciales y guardadores de hecho vigentes cuyo alcance
     * incluye el ámbito. El tutor legal de un adulto (tutela anterior a la Ley 8/2021) cuenta con
     * alcance total.
     *
     * @return Collection<int, CiudadanoRelacion>
     */
    public function representantesPara(Ciudadano $persona, AmbitoRepresentacion $ambito, Carbon $fecha): Collection
    {
        $medidas = $this->relaciones($persona, $fecha, self::MEDIDAS_REPRESENTATIVAS)
            ->filter(fn (CiudadanoRelacion $r) => $this->alcanceIncluye($r, $ambito));

        $tutores = $this->esAdulta($persona, $fecha)
            ? $this->relaciones($persona, $fecha, [ImplicacionFuncional::TutorLegal])
            : collect();

        return $medidas->concat($tutores)->values();
    }

    /**
     * Curadores asistenciales vigentes cuyo alcance incluye el ámbito.
     *
     * @return Collection<int, CiudadanoRelacion>
     */
    public function curadorAsistencialPara(Ciudadano $persona, AmbitoRepresentacion $ambito, Carbon $fecha): Collection
    {
        return $this->relaciones($persona, $fecha, [ImplicacionFuncional::CuradorAsistencial])
            ->filter(fn (CiudadanoRelacion $r) => $this->alcanceIncluye($r, $ambito))
            ->values();
    }

    /**
     * Si consta una medida de apoyo con facultades de representación para el ámbito. Null si hay una
     * curatela representativa o un defensor judicial vigente sin alcance registrado: no se sabe. Una
     * guarda de hecho sin alcance no representa (por defecto, ningún ámbito).
     */
    public function tieneMedidaRepresentativa(Ciudadano $persona, AmbitoRepresentacion $ambito, Carbon $fecha): ?bool
    {
        if ($this->representantesPara($persona, $ambito, $fecha)->isNotEmpty()) {
            return true;
        }

        $sinAlcance = $this->relaciones($persona, $fecha, [ImplicacionFuncional::CuradorRepresentativo, ImplicacionFuncional::DefensorJudicial])
            ->contains(fn (CiudadanoRelacion $r) => empty($r->alcance_representacion));

        return $sinAlcance ? null : false;
    }

    public function tutelaEntidadPublica(Ciudadano $persona, Carbon $fecha): ?TutelaEntidadPublica
    {
        return TutelaEntidadPublica::where('ciudadano_id', $persona->id)->vigentesEn($fecha)->first();
    }

    /**
     * Relaciones vigentes en la fecha cuyo tipo tiene alguna de las implicaciones, con la persona
     * relacionada cargada sin el scope de UO (puede ser de cualquier UO).
     *
     * @param list<ImplicacionFuncional> $implicaciones
     *
     * @return Collection<int, CiudadanoRelacion>
     */
    private function relaciones(Ciudadano $persona, Carbon $fecha, array $implicaciones): Collection
    {
        $slugs = TipoRelacion::whereIn('implicacion_funcional', array_map(fn (ImplicacionFuncional $i) => $i->value, $implicaciones))->pluck('slug');

        if ($slugs->isEmpty()) {
            return collect();
        }

        return CiudadanoRelacion::where('ciudadano_id', $persona->id)
            ->whereIn('tipo_relacion', $slugs)
            ->vigentesEn($fecha)
            ->with(['ciudadanoRelacionado' => fn ($q) => $q->withoutGlobalScope(AmbitoUoScope::class), 'tipoRelacion'])
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->get()
            ->filter(fn (CiudadanoRelacion $r) => $r->ciudadanoRelacionado !== null)
            ->values();
    }

    private function alcanceIncluye(CiudadanoRelacion $relacion, AmbitoRepresentacion $ambito): bool
    {
        return in_array($ambito->value, $relacion->alcance_representacion ?? [], true);
    }

    /** Solo si consta que es mayor de edad: sin fecha de nacimiento no se supone nada. */
    private function esAdulta(Ciudadano $persona, Carbon $fecha): bool
    {
        try {
            $edad = ColectivosCalculados::edad($persona, $fecha);
        } catch (\Throwable) {
            return false;
        }

        return $edad !== null && $edad >= 18;
    }
}
