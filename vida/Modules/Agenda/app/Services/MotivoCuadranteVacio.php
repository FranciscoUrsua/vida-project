<?php

namespace Modules\Agenda\Services;

use Carbon\CarbonInterface;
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
 * Lo usan la publicación automática, para saltar el centro y avisar a su supervisión, la
 * publicación manual, para advertir en pantalla en lugar de terminar en silencio, y la vigilancia
 * del sistema. Son las mismas condiciones con las que SlotMaterializadorService no genera nada.
 */
class MotivoCuadranteVacio
{
    public const SIN_HORARIO = 'sin horario vigente';

    public const SIN_TIPOS_SLOT = 'el tipo de centro no tiene tipo de slot de citas';

    public const SIN_PERFILES = 'sin perfiles horarios activos';

    /**
     * Motivo por el que el centro no tendría huecos ese mes, o null si los tendría.
     *
     * @param int $mes Mes (1-12).
     *
     * @return string|null Una de las constantes de la clase.
     */
    public function delMes(int $centroId, int $anyo, int $mes): ?string
    {
        $primerDia = Carbon::create($anyo, $mes, 1);
        $motivos = $this->motivos($centroId, $primerDia, $primerDia->copy()->endOfMonth());

        // El horario explica los otros dos: se nombra primero
        foreach ([self::SIN_HORARIO, self::SIN_TIPOS_SLOT, self::SIN_PERFILES] as $motivo) {
            if (in_array($motivo, $motivos, true)) {
                return $motivo;
            }
        }

        return null;
    }

    /**
     * Todos los motivos por los que el centro no tendría huecos en esa fecha: horario y perfiles
     * vigentes ese día. Vacío si los tendría.
     *
     * @return list<string> Constantes de la clase, en el orden de la vigilancia del sistema.
     */
    public function todosEn(Centro $centro, CarbonInterface $fecha): array
    {
        return $this->motivos($centro->id, $fecha, $fecha, $centro);
    }

    /**
     * Motivo por el que un cuadrante concreto no tiene huecos: el horario, o que no tiene
     * líneas activas (sus perfiles horarios); null si los tendría.
     *
     * @return string|null Una de las constantes de la clase.
     */
    public function delCuadrante(CuadranteMes $cuadrante): ?string
    {
        $primerDia = Carbon::create($cuadrante->anyo, $cuadrante->mes, 1);

        if (! $this->hayHorarioEn($cuadrante->centro_id, $primerDia)) {
            return self::SIN_HORARIO;
        }
        if (! $this->tieneTipoSlotActivo(Centro::findOrFail($cuadrante->centro_id))) {
            return self::SIN_TIPOS_SLOT;
        }

        return $cuadrante->lineas()->activas()->exists() ? null : self::SIN_PERFILES;
    }

    /**
     * Texto de la advertencia para la pantalla de publicación.
     *
     * @param string $motivo Una de las constantes de la clase.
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
     * El horario cuenta el día `$desde` (el primero del mes, como el materializador); los perfiles,
     * si su vigencia se solapa con el periodo.
     *
     * @return list<string>
     */
    private function motivos(int $centroId, CarbonInterface $desde, CarbonInterface $hasta, ?Centro $centro = null): array
    {
        $motivos = [];
        if (! $this->tieneTipoSlotActivo($centro ?? Centro::findOrFail($centroId))) {
            $motivos[] = self::SIN_TIPOS_SLOT;
        }
        if (! $this->hayHorarioEn($centroId, $desde)) {
            $motivos[] = self::SIN_HORARIO;
        }
        if (! PerfilHorarioProfesional::where('centro_id', $centroId)->activos()->vigentesEn($desde, $hasta)->exists()) {
            $motivos[] = self::SIN_PERFILES;
        }

        return $motivos;
    }

    private function hayHorarioEn(int $centroId, CarbonInterface $fecha): bool
    {
        $dia = $fecha->toDateString();

        return HorarioCentro::where('centro_id', $centroId)
            ->where('activo', true)
            ->where('vigente_desde', '<=', $dia)
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $dia))
            ->exists();
    }

    /** Como el materializador: la rejilla usa el tipo de slot de citas del tipo de centro. */
    private function tieneTipoSlotActivo(Centro $centro): bool
    {
        $tipoSlot = app(ConfiguracionEfectivaCentro::class)->tipoSlotCitas($centro);

        return $tipoSlot !== null && $tipoSlot->activo;
    }
}
