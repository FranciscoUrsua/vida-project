<?php

namespace Modules\Agenda\Services\Vigilancia;

use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;
use Modules\Agenda\Services\MotivoCuadranteVacio;
use Modules\Centro\Models\Centro;

/**
 * Centros activos cuyo cuadrante se publicaría sin huecos (runbook de datos iniciales, paso 4). La
 * huella es la lista, así que solo se vuelve a avisar cuando cambia.
 */
final class ComprobacionConfiguracionCentros implements ComprobacionVigilancia
{
    public function __construct(private readonly MotivoCuadranteVacio $motivos) {}

    public function comprobar(): ?FalloVigilancia
    {
        $incompletos = [];

        // Hoy, no el día 1 del mes como el cuadrante: un horario que entra en vigor a mitad de mes
        // deja de avisar desde ese día (DS-2026-12-14-03)
        foreach (Centro::where('activo', true)->orderBy('nombre')->get() as $centro) {
            $faltan = $this->motivos->todosEn($centro, today());
            if ($faltan !== []) {
                $incompletos[] = "{$centro->nombre} (#{$centro->id}): ".implode(', ', $faltan);
            }
        }

        if ($incompletos === []) {
            return null;
        }

        return new FalloVigilancia(
            'configuracion_centros',
            'hay centros sin la configuración mínima de agenda',
            'Centros activos que no generarían ningún hueco de agenda ('.count($incompletos).'): '.implode(' · ', $incompletos).'. '
                .'Completar la configuración en el backoffice (puesta en producción, «Configuración mínima para que un centro funcione»).',
            md5(implode("\n", $incompletos)),
        );
    }
}
