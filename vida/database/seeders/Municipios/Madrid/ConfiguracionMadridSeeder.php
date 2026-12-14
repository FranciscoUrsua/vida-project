<?php

namespace Database\Seeders\Municipios\Madrid;

use Illuminate\Database\Seeder;
use Modules\Organizacion\Models\Configuracion;

/**
 * Valores de la configuración de la organización en Madrid. El seeder general crea las claves
 * vacías; aquí se rellenan las que siguen vacías y se crean las que faltan. Un valor que ya
 * tenga contenido es del administrador y no se toca.
 */
class ConfiguracionMadridSeeder extends Seeder
{
    /** @var array<string, array{valor: string, descripcion: string}> */
    private const VALORES = [
        'nombre_organizacion' => ['valor' => 'Ayuntamiento de Madrid', 'descripcion' => 'Nombre de la organización que despliega VIDA 360'],
        'municipio' => ['valor' => 'Madrid', 'descripcion' => 'Nombre del municipio'],
        'provincia' => ['valor' => 'Madrid', 'descripcion' => 'Nombre de la provincia'],
        'codigo_ine' => ['valor' => '28079', 'descripcion' => 'Código INE del municipio (5 cifras)'],
    ];

    public function run(): void
    {
        foreach (self::VALORES as $clave => $datos) {
            $configuracion = Configuracion::firstOrCreate(['clave' => $clave], [...$datos, 'tipo' => 'texto']);
            if (blank($configuracion->valor)) {
                $configuracion->update(['valor' => $datos['valor']]);
            }
        }
    }
}
