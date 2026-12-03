<?php

namespace Modules\Agenda\Services;

use Illuminate\Support\Carbon;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;

/**
 * Por qué un cuadrante mensual se quedaría (o se ha quedado) sin huecos de agenda: el
 * centro no tiene horario vigente ese mes, el horario no tiene tipos de slot activos o no
 * hay perfiles horarios (líneas) de los que sacar huecos (fase 4 de low hanging fruit).
 *
 * Lo usan la publicación automática, para saltar el centro y avisar a su supervisión, y la
 * publicación manual, para advertir en pantalla en lugar de terminar en silencio. Son las
 * mismas condiciones con las que SlotMaterializadorService no genera nada.
 */
class MotivoCuadranteVacio
{
    public const SIN_HORARIO = 'sin horario vigente';

    public const SIN_TIPOS_SLOT = 'el tipo de centro no tiene tipo de slot de citas';

    public const SIN_PERFILES = 'sin perfiles horarios activos';

    /**
     * Motivo por el que el centro no tendría huecos ese mes, o null si los tendría.
     *
     * @param int $centroId
     * @param int $anyo
     * @param int $mes Mes (1-12).
     *
     * @return string|null Una de las constantes de la clase.
     */
    public function delMes(int $centroId, int $anyo, int $mes): ?string
    {
        $motivo = $this->delHorario($centroId, $anyo, $mes);

        if ($motivo !== null) {
            return $motivo;
        }

        $primerDia = Carbon::create($anyo, $mes, 1)->toDateString();
        $ultimoDia = Carbon::create($anyo, $mes, 1)->endOfMonth()->toDateString();

        $hayPerfiles = PerfilHorarioProfesional::where('centro_id', $centroId)
            ->where('activo', true)
            ->where('vigente_desde', '<=', $ultimoDia)
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $primerDia))
            ->exists();

        return $hayPerfiles ? null : self::SIN_PERFILES;
    }

    /**
     * Motivo por el que un cuadrante concreto no tiene huecos: el horario, o que no tiene
     * líneas activas (sus perfiles horarios); null si los tendría.
     *
     * @param CuadranteMes $cuadrante
     *
     * @return string|null Una de las constantes de la clase.
     */
    public function delCuadrante(CuadranteMes $cuadrante): ?string
    {
        return $this->delHorario($cuadrante->centro_id, $cuadrante->anyo, $cuadrante->mes)
            ?? ($cuadrante->lineas()->activas()->exists() ? null : self::SIN_PERFILES);
    }

    /**
     * Texto de la advertencia para la pantalla de publicación.
     *
     * @param string $motivo Una de las constantes de la clase.
     *
     * @return string
     */
    public static function advertencia(string $motivo): string
    {
        $causa = match ($motivo) {
            self::SIN_HORARIO => 'el centro no tiene un horario vigente ese mes',
            self::SIN_TIPOS_SLOT => 'el tipo de centro no tiene tipo de slot de citas',
            default => 'no hay perfiles horarios activos en el centro ese mes',
        };

        return "El cuadrante se ha publicado, pero no se ha generado ningún hueco de agenda: {$causa}. "
            .'Hasta que se corrija no se pueden dar citas en esas fechas.';
    }

    /**
     * Motivo que depende del horario del centro (vigente el primer día del mes, como en el materializador).
     *
     * @param int $centroId
     * @param int $anyo
     * @param int $mes
     *
     * @return string|null
     */
    private function delHorario(int $centroId, int $anyo, int $mes): ?string
    {
        $primerDia = Carbon::create($anyo, $mes, 1)->toDateString();

        $horario = HorarioCentro::where('centro_id', $centroId)
            ->where('activo', true)
            ->where('vigente_desde', '<=', $primerDia)
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $primerDia))
            ->first();

        if ($horario === null) {
            return self::SIN_HORARIO;
        }

        // Como el materializador: la rejilla usa el tipo de slot de citas del tipo de centro
        $tipoSlot = app(ConfiguracionEfectivaCentro::class)->tipoSlotCitas(Centro::findOrFail($centroId));

        return $tipoSlot !== null && $tipoSlot->activo ? null : self::SIN_TIPOS_SLOT;
    }
}
