<?php

namespace Modules\Agenda\Services;

use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Models\CuadranteMes;

/**
 * Publica un CuadranteMes borrador y materializa los slots resultantes.
 *
 * Hay un único cuadrante por centro y mes (índice único en cuadrantes_mes), así
 * que publicar es idempotente: uno ya publicado no se vuelve a materializar.
 * La IA nunca puede invocar este servicio directamente; siempre pasa por el supervisor.
 */
class CuadrantePublicadorService
{
    /**
     * Publica el cuadrante y materializa sus slots. Si no se genera ningún hueco porque el
     * centro no tiene horario vigente, tipos de slot o perfiles, devuelve la advertencia que
     * tiene que ver quien publica (fase 4 de low hanging fruit).
     *
     * @param CuadranteMes $cuadrante Cuadrante en estado 'borrador' o 'revision'
     * @param int $supervisorId ID del usuario que autoriza la publicación
     *
     * @return string|null Advertencia de cuadrante sin huecos, o null.
     */
    public function publicar(CuadranteMes $cuadrante, int $supervisorId): ?string
    {
        // Solo hay un cuadrante por centro y mes (índice único): publicar el ya publicado no hace nada
        if ($cuadrante->estado === EstadoCuadrante::Publicado) {
            return null;
        }

        $cuadrante->update([
            'estado' => EstadoCuadrante::Publicado->value,
            'publicado_en' => now(),
            'publicado_por_id' => $supervisorId,
        ]);

        $slots = (new SlotMaterializadorService)->materializar($cuadrante);
        // Los ajustes de la supervisión sobre la rejilla ideal (DS-2026-12-03-07)
        app(AjusteCuadranteService::class)->aplicarCuadrante($cuadrante);

        if ($slots > 0) {
            return null;
        }

        $motivo = app(MotivoCuadranteVacio::class)->delCuadrante($cuadrante);

        return $motivo !== null ? MotivoCuadranteVacio::advertencia($motivo) : null;
    }
}
