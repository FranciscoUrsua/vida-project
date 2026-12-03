<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * DS-2026-12-03-12: el tipo de cita genérico «cita» solo se da en slots de Entrevista, como se
 * decidió el 16 nov (migración 2026_11_16_120001, que no actuó porque ya tenía enlaces hechos a
 * mano). Con los ajustes de la supervisión, si no, un Descanso o un Trabajo propio se podrían
 * citar. Solo si el genérico tiene Entrevista entre sus tipos; quita los demás enlaces (en staging,
 * el 3 dic 2026, 5 filas). Las citas ya dadas no cambian.
 */
return new class extends Migration
{
    public function up(): void
    {
        $generico = DB::table('tipos_cita')->where('codigo', 'cita')->whereNull('deleted_at')->value('id');
        $entrevista = DB::table('tipos_slot')->where('nombre', 'Entrevista')->value('id');

        if ($generico === null || $entrevista === null) {
            return;
        }

        $enlaces = DB::table('tipo_cita_tipo_slot')->where('tipo_cita_id', $generico);
        if (! (clone $enlaces)->where('tipo_slot_id', $entrevista)->exists()) {
            return;
        }

        $quitadas = (clone $enlaces)->where('tipo_slot_id', '!=', $entrevista)->delete();
        logger()->info('Tipo de cita genérico limitado a Entrevista', ['enlaces_quitados' => $quitadas]);
    }

    /** Sin vuelta atrás automática: los enlaces pueden haberse editado en el panel. */
    public function down(): void {}
};
