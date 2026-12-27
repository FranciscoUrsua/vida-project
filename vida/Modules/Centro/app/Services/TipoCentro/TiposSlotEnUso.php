<?php

namespace Modules\Centro\Services\TipoCentro;

use Illuminate\Support\Facades\DB;

/**
 * B8: da a cada tipo de centro los tipos de slot que usan hoy los horarios de sus centros, sin
 * quitar ninguno que ya tenga. Solo lo usa la migración que los lleva al tipo de centro: la tabla de
 * origen se retiró después (DS-2026-12-26-04).
 */
class TiposSlotEnUso
{
    /** @return int Filas nuevas de `tipo_centro_tipo_slot` */
    public function asignar(): int
    {
        $enUso = DB::table('horario_centro_tipo_slot as h')
            ->join('horarios_centro as hc', 'hc.id', '=', 'h.horario_centro_id')
            ->join('centros as c', 'c.id', '=', 'hc.centro_id')
            ->whereNotNull('c.tipo_centro_id')
            ->select('c.tipo_centro_id', 'h.tipo_slot_id')
            ->distinct()
            ->get();

        $ahora = now();
        $nuevas = 0;
        foreach ($enUso as $fila) {
            $nuevas += DB::table('tipo_centro_tipo_slot')->insertOrIgnore([
                'tipo_centro_id' => $fila->tipo_centro_id,
                'tipo_slot_id' => $fila->tipo_slot_id,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }

        return $nuevas;
    }
}
