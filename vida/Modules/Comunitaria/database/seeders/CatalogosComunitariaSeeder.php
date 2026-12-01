<?php

namespace Modules\Comunitaria\Database\Seeders;

use App\Models\CatalogoSistema;
use Illuminate\Database\Seeder;

/**
 * Catálogos de la intervención comunitaria (§2.7 del diseño) y los tipos de evento de la agenda
 * dinamizadora. Idempotente por (grupo, clave): no cambia etiquetas editadas en Filament ni
 * reactiva valores desactivados. Lo usan el seeder y la migración de datos del módulo.
 *
 * Los valores son clasificatorios (principio 3.10): el código no decide nada por ellos, salvo
 * la categoría de los tipos de evento, que va en `atributos['categoria']`.
 */
class CatalogosComunitariaSeeder extends Seeder
{
    /**
     * Valores por grupo: clave => etiqueta.
     *
     * @var array<string, array<string, string>>
     */
    public const CATALOGOS = [
        'comunitaria.tipo_espacio' => [
            'mesa' => 'Mesa', 'red' => 'Red', 'consejo' => 'Consejo', 'plataforma' => 'Plataforma',
            'comision' => 'Comisión', 'otro' => 'Otro',
        ],
        'comunitaria.tipo_entidad' => [
            'publica' => 'Pública', 'tercer_sector' => 'Tercer sector', 'privada' => 'Privada', 'otra' => 'Otra',
        ],
        'comunitaria.sector' => [
            'salud' => 'Salud', 'educacion' => 'Educación', 'empleo' => 'Empleo', 'vivienda' => 'Vivienda',
            'igualdad' => 'Igualdad', 'seguridad' => 'Seguridad', 'cultura' => 'Cultura', 'otros' => 'Otros',
        ],
        'comunitaria.rol_centro' => [
            'miembro' => 'Miembro', 'coordina' => 'Coordina', 'dinamiza' => 'Dinamiza',
            'secretaria' => 'Secretaría', 'observador' => 'Observador',
        ],
        'comunitaria.tematica' => [
            'igualdad' => 'Igualdad', 'violencia_genero' => 'Violencia de género', 'salud' => 'Salud',
            'empleo' => 'Empleo', 'convivencia' => 'Convivencia', 'mayores' => 'Mayores', 'infancia' => 'Infancia',
            'juventud' => 'Juventud', 'diversidad' => 'Diversidad', 'otras' => 'Otras',
        ],
        'comunitaria.publico' => [
            'poblacion_general' => 'Población general', 'mujeres' => 'Mujeres', 'jovenes' => 'Jóvenes',
            'mayores' => 'Mayores', 'familias' => 'Familias', 'profesionales_salud' => 'Profesionales de salud',
            'profesionales_educacion' => 'Profesionales de educación',
            'profesionales_tercer_sector' => 'Profesionales del tercer sector', 'otros' => 'Otros',
        ],
        'comunitaria.tipo_actividad' => [
            'sensibilizacion_ciudadania' => 'Sensibilización a la ciudadanía',
            'formacion_profesionales' => 'Formación a profesionales',
        ],
    ];

    /**
     * Tipos de evento de la agenda dinamizadora (grupo `tipo_evento_agenda`, categoría en
     * `atributos`). `sesion_actividad` es el de las sesiones de actividad comunitaria.
     *
     * @var array<string, string>
     */
    public const TIPOS_EVENTO = [
        'reunion_espacio' => 'Reunión de espacio comunitario',
        'coordinacion_entidad' => 'Reunión de coordinación con entidad',
        'preparacion_actividad' => 'Preparación de actividad comunitaria',
        'otro_comunitario' => 'Otra reunión comunitaria',
        'sesion_actividad' => 'Sesión de actividad comunitaria',
    ];

    /**
     * Carga los catálogos.
     *
     * @return void
     */
    public function run(): void
    {
        self::cargar();
    }

    /**
     * Crea los valores que falten, sin tocar los existentes.
     *
     * @return void
     */
    public static function cargar(): void
    {
        foreach (self::CATALOGOS as $grupo => $valores) {
            $orden = 0;
            foreach ($valores as $clave => $etiqueta) {
                CatalogoSistema::firstOrCreate(
                    ['grupo' => $grupo, 'clave' => $clave],
                    ['etiqueta' => $etiqueta, 'orden' => ++$orden, 'activo' => true],
                );
            }
        }

        $orden = 100;
        foreach (self::TIPOS_EVENTO as $clave => $etiqueta) {
            CatalogoSistema::firstOrCreate(
                ['grupo' => 'tipo_evento_agenda', 'clave' => $clave],
                ['etiqueta' => $etiqueta, 'orden' => ++$orden, 'activo' => true, 'atributos' => ['categoria' => 'dinamizadora']],
            );
        }
    }
}
