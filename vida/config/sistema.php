<?php

/**
 * Vigilancia del sistema (`sistema:vigilar`, bloqueantes de la 1.0, fase 7).
 *
 * El comando lo lanza cron.d cada hora, fuera del planificador (`deploy/cron.d/vida`): si lo
 * lanzara el planificador, no podría avisar de que el planificador está parado.
 */
return [
    'vigilancia' => [
        // Sin latido del planificador en este tiempo, aviso.
        'latido_minutos' => (int) env('VIGILANCIA_LATIDO_MINUTOS', 60),

        // La importación del callejero es semanal y el fichero, mensual: más de 40 días es que falla.
        'callejero_dias' => (int) env('VIGILANCIA_CALLEJERO_DIAS', 40),

        // Espacio libre mínimo, en porcentaje del disco donde está storage/.
        'disco_minimo_porcentaje' => (int) env('VIGILANCIA_DISCO_MINIMO_PORCENTAJE', 10),
    ],
];
