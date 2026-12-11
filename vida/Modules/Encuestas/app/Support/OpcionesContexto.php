<?php

namespace Modules\Encuestas\Support;

use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Prestaciones\Models\Prestacion;

/**
 * Selector de contexto de las pantallas de imprimir y grabar: un solo campo con las prestaciones
 * del catálogo del centro y sus actividades vigentes (`prestacion:ID` o `actividad:ID`). La
 * validación de verdad la hace ContextoEncuesta en el servicio.
 */
final class OpcionesContexto
{
    /** @return array{prestaciones: array<string, string>, actividades: array<string, string>} Valor => nombre. */
    public static function de(Centro $centro): array
    {
        return [
            'prestaciones' => app(ConfiguracionEfectivaCentro::class)->prestaciones($centro)
                ->mapWithKeys(fn (Prestacion $p) => ['prestacion:'.$p->id => $p->nombre])->all(),
            'actividades' => $centro->actividades()->activas()->orderBy('nombre')->get()
                ->mapWithKeys(fn (Actividad $a) => ['actividad:'.$a->id => $a->nombre])->all(),
        ];
    }

    /** @return array{0: int|null, 1: int|null} Ids de prestación y actividad; vacío o desconocido, ninguno. */
    public static function ids(string $valor): array
    {
        if (preg_match('/^(prestacion|actividad):(\d+)$/', $valor, $m) !== 1) {
            return [null, null];
        }

        return $m[1] === 'prestacion' ? [(int) $m[2], null] : [null, (int) $m[2]];
    }
}
