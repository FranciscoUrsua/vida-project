<?php

namespace Tests\Fixtures;

use Modules\Agenda\Enums\OrigenPermitidoSlot;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Models\Centro;

/**
 * Agenda de ejemplo del antiguo `AgendaSeeder`. No son valores aprobados para ningún municipio: en una
 * instalación, horario, rejilla y tipos de slot se configuran en el backoffice.
 */
class EjemploAgenda
{
    public const TIPOS_SLOT = [
        ['nombre' => 'Entrevista TSR', 'descripcion' => 'Entrevista con el Trabajador Social de Referencia.', 'duracion_minutos' => 45, 'requiere_espacio' => false, 'porcentaje_urgencias' => 20, 'origen_permitido' => OrigenPermitidoSlot::Ambos],
        ['nombre' => 'Primera atención SIA', 'descripcion' => 'Primera atención en el Servicio de Información y Asesoramiento.', 'duracion_minutos' => 30, 'requiere_espacio' => false, 'porcentaje_urgencias' => 30, 'origen_permitido' => OrigenPermitidoSlot::Ambos],
        ['nombre' => 'Reunión de coordinación', 'descripcion' => 'Reunión interna de coordinación de equipo o con entidades externas.', 'duracion_minutos' => 60, 'requiere_espacio' => true, 'porcentaje_urgencias' => 0, 'origen_permitido' => OrigenPermitidoSlot::Interno],
    ];

    /** Horario L-V de 9:00 a 19:00 en el centro, y los tres tipos de slot en su tipo; las citas, en «Entrevista TSR». */
    public static function crear(Centro $centro): HorarioCentro
    {
        $tipos = collect(self::TIPOS_SLOT)->map(fn (array $tipo) => TipoSlot::create($tipo + ['activo' => true]));
        $entrevista = $tipos->firstOrFail();

        $centro->tipoCentro->tiposSlot()->attach($tipos->pluck('id')->all());
        $centro->tipoCentro->update([
            'tipo_slot_citas_id' => $entrevista->id,
            'duracion_cita_min' => $entrevista->duracion_minutos,
            'porcentaje_urgencias' => $entrevista->porcentaje_urgencias,
        ]);

        return HorarioCentro::create([
            'centro_id' => $centro->id,
            'nombre' => 'Horario general',
            'dias_laborables' => [1, 2, 3, 4, 5],
            'hora_apertura' => '09:00',
            'hora_cierre' => '19:00',
            'hora_inicio_atencion' => '09:00',
            'hora_fin_atencion' => '19:00',
            'buffer_inicio_minutos' => 0,
            'buffer_fin_minutos' => 0,
            'vigente_desde' => today()->toDateString(),
            'activo' => true,
        ]);
    }
}
