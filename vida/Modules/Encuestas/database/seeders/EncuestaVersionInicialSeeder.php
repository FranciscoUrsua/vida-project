<?php

namespace Modules\Encuestas\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Encuestas\Enums\EstadoVersion;
use Modules\Encuestas\Enums\TipoPregunta;
use Modules\Encuestas\Models\EncuestaVersion;

/**
 * Versión 1 de la encuesta de satisfacción, publicada, con el cuestionario literal de §3.2 del
 * diseño. Si ya hay alguna versión no hace nada: las siguientes las crea adm_sistema en Filament.
 */
class EncuestaVersionInicialSeeder extends Seeder
{
    public const PREGUNTAS = [
        ['global', TipoPregunta::Escala010, 'En general, ¿cómo de satisfecho o satisfecha está con la atención que ha recibido en este centro?'],
        ['trato', TipoPregunta::Escala010, '¿Cómo valora el trato que le han dado los profesionales?'],
        ['claridad', TipoPregunta::Escala010, '¿Le han explicado las cosas de forma clara y fácil de entender?'],
        ['escucha', TipoPregunta::Escala010, '¿Siente que le han escuchado y han tenido en cuenta su opinión?'],
        ['utilidad', TipoPregunta::Escala010, '¿La atención recibida le ha ayudado a mejorar su situación?'],
        ['instalaciones', TipoPregunta::Escala010, '¿Cómo valora las instalaciones del centro (comodidad, limpieza, accesibilidad)?'],
        ['espera', TipoPregunta::Escala010, '¿Cómo valora el tiempo que ha tenido que esperar para ser atendido o atendida?'],
        ['recomienda', TipoPregunta::OpcionUnica, '¿Recomendaría este centro a otra persona que lo necesite?'],
    ];

    public const OPCIONES_RECOMIENDA = [
        ['valor' => 'si', 'etiqueta' => 'Sí'],
        ['valor' => 'no', 'etiqueta' => 'No'],
        ['valor' => 'no_lo_se', 'etiqueta' => 'No lo sé'],
    ];

    public function run(): void
    {
        if (EncuestaVersion::query()->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $version = EncuestaVersion::create([
                'numero' => 1,
                'estado' => EstadoVersion::Publicada,
                'publicada_en' => now(),
                'notas' => 'Cuestionario v1 del diseño funcional (10 dic 2026), provisional hasta revisarlo tras el despliegue.',
            ]);

            foreach (self::PREGUNTAS as $i => [$codigo, $tipo, $texto]) {
                $version->preguntas()->create([
                    'codigo' => $codigo,
                    'orden' => $i + 1,
                    'tipo' => $tipo,
                    'texto' => $texto,
                    'opciones' => $codigo === 'recomienda' ? self::OPCIONES_RECOMIENDA : null,
                ]);
            }
        });
    }
}
