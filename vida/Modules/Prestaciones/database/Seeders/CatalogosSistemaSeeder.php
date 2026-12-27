<?php

namespace Modules\Prestaciones\Database\Seeders;

use App\Models\CatalogoSistema;
use Illuminate\Database\Seeder;

/**
 * Valores iniciales de los grupos generales de catalogos_sistema
 * necesarios para el módulo Prestaciones.
 *
 * Solo crea lo que falta (RB1, DS-2026-12-07-01): no sobrescribe lo cambiado en el backoffice.
 * Tampoco reactiva los valores desactivados a mano.
 */
class CatalogosSistemaSeeder extends Seeder
{
    public function run(): void
    {
        // `prestacion.objetivo_general` y `prestacion.categoria` son de la guía de cada municipio: los
        // carga su paquete (B23, DS-2026-12-15-01).

        $this->cargarGrupo('prestacion.nivel_atencion', [
            ['clave' => 'asp',          'etiqueta' => 'Atención Social Primaria',      'orden' => 1],
            ['clave' => 'especializada', 'etiqueta' => 'Atención Social Especializada', 'orden' => 2],
            ['clave' => 'no_aplica',    'etiqueta' => 'No aplica',                     'orden' => 3],
        ]);

        $this->cargarGrupo('prestacion.competencia', [
            ['clave' => 'municipal',   'etiqueta' => 'Municipal',             'orden' => 1],
            ['clave' => 'autonomica',  'etiqueta' => 'Autonómica',            'orden' => 2],
            ['clave' => 'estatal',     'etiqueta' => 'Estatal',               'orden' => 3],
            ['clave' => 'compartida',  'etiqueta' => 'Compartida',            'orden' => 4],
        ]);

        $this->cargarGrupo('prestacion.forma_gestion', [
            ['clave' => 'directa',   'etiqueta' => 'Gestión directa',   'orden' => 1],
            ['clave' => 'indirecta', 'etiqueta' => 'Gestión indirecta', 'orden' => 2],
            ['clave' => 'mixta',     'etiqueta' => 'Gestión mixta',     'orden' => 3],
        ]);

        $this->cargarGrupo('prestacion.financiacion', [
            ['clave' => 'local',        'etiqueta' => 'Local',                'orden' => 1],
            ['clave' => 'autonomica',   'etiqueta' => 'Autonómica',           'orden' => 2],
            ['clave' => 'cofinanciada', 'etiqueta' => 'Cofinanciada',         'orden' => 3],
            ['clave' => 'estatal',      'etiqueta' => 'Estatal',              'orden' => 4],
        ]);

        $this->cargarGrupo('prestacion.poblacion', [
            ['clave' => 'poblacion_general', 'etiqueta' => 'Población general',                    'orden' => 1],
            ['clave' => 'infancia',          'etiqueta' => 'Infancia (0-12 años)',                  'orden' => 2],
            ['clave' => 'juventud',          'etiqueta' => 'Juventud (13-29 años)',                 'orden' => 3],
            ['clave' => 'familia',           'etiqueta' => 'Familias',                              'orden' => 4],
            ['clave' => 'exclusion',         'etiqueta' => 'Personas en riesgo de exclusión social', 'orden' => 5],
            ['clave' => 'discapacidad',      'etiqueta' => 'Personas con discapacidad',             'orden' => 6],
            ['clave' => 'vg',                'etiqueta' => 'Víctimas de violencia de género',       'orden' => 7],
            ['clave' => 'lgtbi',             'etiqueta' => 'Personas LGTBI+',                       'orden' => 8],
            ['clave' => 'mayores',           'etiqueta' => 'Personas mayores',                      'orden' => 9],
            ['clave' => 'dependencia',       'etiqueta' => 'Personas en situación de dependencia',  'orden' => 10],
            ['clave' => 'migrantes',         'etiqueta' => 'Personas migrantes y refugiadas',       'orden' => 11],
            ['clave' => 'sin_hogar',         'etiqueta' => 'Personas sin hogar',                    'orden' => 12],
        ]);
    }

    /**
     * @param array<int, array{clave: string, etiqueta: string, orden: int}> $valores
     */
    private function cargarGrupo(string $grupo, array $valores): void
    {
        foreach ($valores as $valor) {
            CatalogoSistema::firstOrCreate(
                ['grupo' => $grupo, 'clave' => $valor['clave']],
                ['etiqueta' => $valor['etiqueta'], 'orden' => $valor['orden'], 'activo' => true]
            );
        }
    }
}
