<?php

namespace Modules\Prestaciones\Database\Seeders;

use App\Models\CatalogoSistema;
use Illuminate\Database\Seeder;

/**
 * Valores iniciales de todos los grupos de catalogos_sistema
 * necesarios para el módulo Prestaciones.
 *
 * Seeder idempotente: usa updateOrCreate, puede ejecutarse múltiples veces.
 */
class CatalogosSistemaSeeder extends Seeder
{
    /**
     * Crea o actualiza las entradas de catálogo del módulo.
     *
     * @return void
     */
    public function run(): void
    {
        $this->cargarGrupo('prestacion.objetivo_general', [
            ['clave' => '01', 'etiqueta' => 'Acceso, información y valoración',          'orden' => 1],
            ['clave' => '02', 'etiqueta' => 'Inclusión social y empleo',                  'orden' => 2],
            ['clave' => '03', 'etiqueta' => 'Familia, infancia y adolescencia',           'orden' => 3],
            ['clave' => '04', 'etiqueta' => 'Autonomía personal y vida independiente',    'orden' => 4],
            ['clave' => '05', 'etiqueta' => 'Atención a la dependencia',                  'orden' => 5],
            ['clave' => '06', 'etiqueta' => 'Urgencia social, emergencia y violencia de género', 'orden' => 6],
            ['clave' => '07', 'etiqueta' => 'Desarrollo comunitario',                     'orden' => 7],
            ['clave' => '08', 'etiqueta' => 'Participación social, cultura y ocio',       'orden' => 8],
        ]);

        // `prestacion.categoria` sale de la Guía 2026: lo carga PrestacionesSeeder (B23).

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

        $this->cargarGrupo('centro.tipo', [
            ['clave' => 'css_general',        'etiqueta' => 'Centro de Servicios Sociales General',        'orden' => 1],
            ['clave' => 'css_especializado',  'etiqueta' => 'Centro de Servicios Sociales Especializado',  'orden' => 2],
            ['clave' => 'centro_dia',         'etiqueta' => 'Centro de Día',                               'orden' => 3],
            ['clave' => 'residencia_mayores', 'etiqueta' => 'Residencia para personas mayores',            'orden' => 4],
            ['clave' => 'residencia_disc',    'etiqueta' => 'Residencia para personas con discapacidad',   'orden' => 5],
            ['clave' => 'albergue',           'etiqueta' => 'Albergue o centro de acogida',                'orden' => 6],
            ['clave' => 'piso_insercion',     'etiqueta' => 'Piso de inserción o vivienda tutelada',       'orden' => 7],
            ['clave' => 'centro_vg',          'etiqueta' => 'Centro de atención a víctimas de VG',         'orden' => 8],
            ['clave' => 'punto_encuentro',    'etiqueta' => 'Punto de encuentro familiar',                 'orden' => 9],
            ['clave' => 'servicio_especifico', 'etiqueta' => 'Servicio o recurso específico',               'orden' => 10],
            ['clave' => 'recurso_educativo',  'etiqueta' => 'Recurso educativo o de formación',            'orden' => 11],
            ['clave' => 'centro_dia_inf',     'etiqueta' => 'Centro de Día para infancia y adolescencia',  'orden' => 12],
            ['clave' => 'ciam',               'etiqueta' => 'Centro Integral de Atención a la Mujer (CIAM)', 'orden' => 13],
        ]);
    }

    /**
     * Carga un grupo de valores usando updateOrCreate (idempotente).
     *
     * @param array<int, array{clave: string, etiqueta: string, orden: int}> $valores
     */
    private function cargarGrupo(string $grupo, array $valores): void
    {
        foreach ($valores as $valor) {
            CatalogoSistema::updateOrCreate(
                ['grupo' => $grupo, 'clave' => $valor['clave']],
                ['etiqueta' => $valor['etiqueta'], 'orden' => $valor['orden'], 'activo' => true]
            );
        }
    }
}
