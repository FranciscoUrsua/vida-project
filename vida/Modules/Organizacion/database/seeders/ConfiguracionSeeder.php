<?php

namespace Modules\Organizacion\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Organizacion\Models\Configuracion;

/**
 * Claves de la configuración de la organización, vacías: los valores son de cada municipio
 * (los trae su paquete, o se rellenan en el backoffice). Solo crea las que faltan.
 * `provincia` ya no se crea en instalaciones nuevas (separación del municipio, tarea 2.6).
 */
class ConfiguracionSeeder extends Seeder
{
    /**
     * Configuraciones iniciales del sistema.
     *
     * @var array<int, array{clave: string, valor: string, descripcion: string, tipo: string}>
     */
    private const CONFIGURACIONES = [
        [
            'clave' => 'nombre_organizacion',
            'valor' => '',
            'descripcion' => 'Nombre de la organización que despliega VIDA 360',
            'tipo' => 'texto',
        ],
        [
            'clave' => 'municipio',
            'valor' => '',
            'descripcion' => 'Nombre del municipio',
            'tipo' => 'texto',
        ],
        [
            'clave' => 'codigo_ine',
            'valor' => '',
            'descripcion' => 'Código INE del municipio (5 cifras)',
            'tipo' => 'texto',
        ],
    ];

    /**
     * Crea las configuraciones iniciales si no existen.
     */
    public function run(): void
    {
        foreach (self::CONFIGURACIONES as $datos) {
            Configuracion::firstOrCreate(
                ['clave' => $datos['clave']],
                $datos
            );
        }

        $this->command->info('✓ Claves de configuración creadas.');
    }
}
