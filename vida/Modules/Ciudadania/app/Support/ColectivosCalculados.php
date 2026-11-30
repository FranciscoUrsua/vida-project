<?php

namespace Modules\Ciudadania\Support;

use App\Models\Ciudadano;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Colectivos de una persona calculados a partir de sus datos (cabecera de la persona, C3).
 *
 * Solo tres, sin catálogo: «Mujer» (sexo `F` del catálogo `ciudadano.sexo`), «Menor» (menos de
 * 18 años) y «Mayor de 65» (65 o más). Restricción de dominio: nunca se calcula ni se muestra
 * violencia de género (`es_vvg`) como colectivo; esta clase no la lee. La gestión completa de
 * colectivos queda para más adelante (BACKLOG).
 */
class ColectivosCalculados
{
    public const MUJER = 'Mujer';

    public const MENOR = 'Menor';

    public const MAYOR_65 = 'Mayor de 65';

    /** Valor de `ciudadanos.sexo` para «Femenino» en el catálogo `ciudadano.sexo`. */
    private const SEXO_FEMENINO = 'F';

    /**
     * Colectivos de la persona a la fecha dada (hoy por defecto).
     *
     * @param Ciudadano $ciudadano Persona.
     * @param CarbonInterface|null $hoy Fecha de referencia (para los tests).
     *
     * @return list<string>
     */
    public static function de(Ciudadano $ciudadano, ?CarbonInterface $hoy = null): array
    {
        $colectivos = [];
        $edad = self::edad($ciudadano, $hoy);

        if ($ciudadano->sexo === self::SEXO_FEMENINO) {
            $colectivos[] = self::MUJER;
        }
        if ($edad !== null && $edad < 18) {
            $colectivos[] = self::MENOR;
        }
        if ($edad !== null && $edad >= 65) {
            $colectivos[] = self::MAYOR_65;
        }

        return $colectivos;
    }

    /**
     * Si la persona es menor de edad a la fecha dada. Sin fecha de nacimiento, no se la trata
     * como menor.
     *
     * @param Ciudadano $ciudadano Persona.
     * @param CarbonInterface|null $hoy Fecha de referencia.
     *
     * @return bool
     */
    public static function esMenor(Ciudadano $ciudadano, ?CarbonInterface $hoy = null): bool
    {
        $edad = self::edad($ciudadano, $hoy);

        return $edad !== null && $edad < 18;
    }

    /**
     * Edad en años cumplidos a la fecha dada (la fecha de nacimiento está cifrada en la BD).
     *
     * @param Ciudadano $ciudadano Persona.
     * @param CarbonInterface|null $hoy Fecha de referencia.
     *
     * @return int|null
     */
    public static function edad(Ciudadano $ciudadano, ?CarbonInterface $hoy = null): ?int
    {
        if (blank($ciudadano->fecha_nacimiento)) {
            return null;
        }

        return (int) Carbon::parse($ciudadano->fecha_nacimiento)->startOfDay()
            ->diffInYears(($hoy ?? Carbon::today())->copy()->startOfDay());
    }
}
