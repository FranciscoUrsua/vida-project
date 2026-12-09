<?php

namespace Modules\Agenda\Database\Seeders;

use Database\Seeders\Concerns\SoloFueraDeProduccion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Agenda\Enums\ModoAgenda;
use Modules\Agenda\Enums\OrigenPermitidoSlot;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Models\TipoCentro;

/**
 * Seeder del módulo Agenda.
 *
 * Crea un HorarioCentro de ejemplo y tres TipoSlot básicos para el primer
 * centro disponible en la base de datos. No crea cuadrantes, slots ni citas,
 * ya que esos datos requieren usuarios y ciudadanos reales.
 *
 * Ejecución directa:
 *   php artisan db:seed --class=Modules\\Agenda\\Database\\Seeders\\AgendaSeeder
 */
class AgendaSeeder extends Seeder
{
    use SoloFueraDeProduccion;

    public function run(): void
    {
        $centro = DB::table('centros')->first();

        if (! $centro) {
            $this->command->warn('AgendaSeeder: no hay centros en la BD. Omitiendo seeder.');

            return;
        }

        HorarioCentro::firstOrCreate(
            ['centro_id' => $centro->id, 'nombre' => 'Horario general'],
            [
                'dias_laborables' => [1, 2, 3, 4, 5],
                'hora_apertura' => '09:00',
                'hora_cierre' => '19:00',
                'hora_inicio_atencion' => '09:00',
                'hora_fin_atencion' => '19:00',
                'buffer_inicio_minutos' => 0,
                'buffer_fin_minutos' => 0,
                'vigente_desde' => now()->toDateString(),
                'vigente_hasta' => null,
                'modo_agenda' => ModoAgenda::Estandar->value,
                'activo' => true,
                'notas' => null,
            ]
        );

        $tipos = [
            [
                'nombre' => 'Entrevista TSR',
                'descripcion' => 'Entrevista con el Trabajador Social de Referencia.',
                'duracion_minutos' => 45,
                'requiere_espacio' => false,
                'porcentaje_urgencias' => 20,
                'origen_permitido' => OrigenPermitidoSlot::Ambos->value,
                'activo' => true,
            ],
            [
                'nombre' => 'Primera atención SIA',
                'descripcion' => 'Primera atención en el Servicio de Información y Asesoramiento.',
                'duracion_minutos' => 30,
                'requiere_espacio' => false,
                'porcentaje_urgencias' => 30,
                'origen_permitido' => OrigenPermitidoSlot::Ambos->value,
                'activo' => true,
            ],
            [
                'nombre' => 'Reunión de coordinación',
                'descripcion' => 'Reunión interna de coordinación de equipo o con entidades externas.',
                'duracion_minutos' => 60,
                'requiere_espacio' => true,
                'porcentaje_urgencias' => 0,
                'origen_permitido' => OrigenPermitidoSlot::Interno->value,
                'activo' => true,
            ],
        ];

        // El tipo de slot es un catálogo global. El tipo de centro elige el de su rejilla de citas
        // (el primero, si aún no tiene) y los que puede usar la supervisión (DS-2026-12-03-07, B8)
        $tipoCentro = $centro->tipo_centro_id !== null ? TipoCentro::find($centro->tipo_centro_id) : null;
        foreach ($tipos as $tipo) {
            $tipoSlot = TipoSlot::firstOrCreate(['nombre' => $tipo['nombre']], $tipo);
            if ($tipoCentro === null) {
                continue;
            }
            $tipoCentro->tiposSlot()->syncWithoutDetaching([$tipoSlot->id]);
            if ($tipoCentro->tipo_slot_citas_id === null) {
                $tipoCentro->update([
                    'tipo_slot_citas_id' => $tipoSlot->id,
                    'duracion_cita_min' => $tipoSlot->duracion_minutos,
                    'porcentaje_urgencias' => $tipoSlot->porcentaje_urgencias,
                ]);
            }
        }

        // Crear valor en catalogos_sistema para tipo_evento_agenda si la tabla existe
        if (Schema::hasTable('catalogos_sistema')) {
            $existe = DB::table('catalogos_sistema')
                ->where('grupo', 'tipo_evento_agenda')
                ->exists();

            if (! $existe) {
                DB::table('catalogos_sistema')->insert([
                    'grupo' => 'tipo_evento_agenda',
                    'clave' => 'reunion_equipo',
                    'etiqueta' => 'Reunión de equipo',
                    'orden' => 1,
                    'activo' => true,
                ]);
            }
        }

        $this->command->info("AgendaSeeder: horario y tipos de slot creados para el centro #{$centro->id}.");
    }
}
