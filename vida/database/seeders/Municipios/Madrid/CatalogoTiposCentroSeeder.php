<?php

namespace Database\Seeders\Municipios\Madrid;

use App\Models\CatalogoSistema;
use Illuminate\Database\Seeder;

/**
 * Catálogo `centro.tipo` de Madrid de antes del paquete municipal, del que la migración de la fase
 * Tipo de Centro (`database/migrations/legacy/`) creó los tipos de staging. Ningún seeder lo llama
 * desde la tarea 2.8: lo usa TF-MUN-12 para reproducir staging. Solo crea lo que falta y no reactiva
 * lo desactivado (RB1).
 */
class CatalogoTiposCentroSeeder extends Seeder
{
    /** @var list<array{clave: string, etiqueta: string, orden: int}> */
    private const TIPOS = [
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
    ];

    public function run(): void
    {
        foreach (self::TIPOS as $tipo) {
            CatalogoSistema::firstOrCreate(
                ['grupo' => 'centro.tipo', 'clave' => $tipo['clave']],
                ['etiqueta' => $tipo['etiqueta'], 'orden' => $tipo['orden'], 'activo' => true],
            );
        }
    }
}
