<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Fechas con el mes abreviado en la interfaz operativa: «14 abr 2026», sin los puntos que añade
 * Carbon en español («14 abr. 2026»), como fija el sistema de diseño.
 */
final class FechaCorta
{
    /** @param string $formato Formato ISO de Carbon; con `ddd` antepone el día de la semana («mar 14 abr 2026»). */
    public static function de(CarbonInterface $fecha, string $formato = 'D MMM YYYY'): string
    {
        return str_replace('.', '', $fecha->locale('es')->isoFormat($formato));
    }
}
