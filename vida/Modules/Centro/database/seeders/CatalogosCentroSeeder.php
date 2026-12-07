<?php

namespace Modules\Centro\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Centro\Models\SegmentoPoblacion;
use Modules\Centro\Models\TipoActividad;
use Modules\Centro\Models\TipoEspacio;

/**
 * Catálogos base del módulo Centro: tipos de espacio, tipos de actividad y segmentos de población.
 *
 * Dato institucional de tipo (a): entra en `DatosInicialesSeeder`. Salió de `CentroSeeder`,
 * que mezclaba estos catálogos con centros de ejemplo (DS-2026-12-07-01). Solo crea lo que
 * falta, por slug: no sobrescribe lo cambiado en el backoffice.
 */
class CatalogosCentroSeeder extends Seeder
{
    /**
     * Segmentos por clave interna de los seeders de ejemplo.
     *
     * @var array<string, array{slug: string, nombre: string, descripcion: string}>
     */
    public const SEGMENTOS = [
        'personas_sin_hogar' => ['slug' => 'personas-sin-hogar', 'nombre' => 'Personas sin hogar',         'descripcion' => 'Personas en situación de sinhogarismo o exclusión residencial grave.'],
        'personas_mayores' => ['slug' => 'personas-mayores',   'nombre' => 'Personas mayores',            'descripcion' => 'Personas de 65 años o más con necesidades de atención o apoyo social.'],
        'menores_familia' => ['slug' => 'menores-familia',     'nombre' => 'Menores y familia',           'descripcion' => 'Menores en situación de riesgo y sus unidades familiares.'],
        'discapacidad' => ['slug' => 'discapacidad',        'nombre' => 'Personas con discapacidad',   'descripcion' => 'Personas con discapacidad física, intelectual o del desarrollo.'],
        'vvg' => ['slug' => 'segmento-vvg',        'nombre' => 'Víctimas de violencia de género', 'descripcion' => 'Mujeres y menores víctimas de violencia de género.'],
        'atencion_primaria' => ['slug' => 'atencion-primaria',   'nombre' => 'Atención primaria general',   'descripcion' => 'Población general derivada a los servicios sociales de base.'],
    ];

    public function run(): void
    {
        $this->sembrarTiposEspacio();
        $this->sembrarTiposActividad();
        $this->sembrarSegmentosPoblacion();
    }

    /**
     * Tipos de espacio físico gestionable dentro de un centro.
     */
    private function sembrarTiposEspacio(): void
    {
        $tipos = [
            ['slug' => 'dormitorio-individual',  'nombre' => 'Dormitorio individual',   'descripcion' => 'Habitación de uso exclusivo para una persona.'],
            ['slug' => 'dormitorio-compartido',  'nombre' => 'Dormitorio compartido',   'descripcion' => 'Habitación con varias camas de uso compartido.'],
            ['slug' => 'habitacion-adaptada',    'nombre' => 'Habitación adaptada',     'descripcion' => 'Dormitorio adaptado para personas con movilidad reducida.'],
            ['slug' => 'sala-comun',             'nombre' => 'Sala común',              'descripcion' => 'Espacio de uso colectivo: comedor, salón, sala de estar.'],
            ['slug' => 'despacho-profesional',   'nombre' => 'Despacho profesional',    'descripcion' => 'Espacio de atención individualizada o trabajo técnico.'],
            ['slug' => 'sala-actividades',       'nombre' => 'Sala de actividades',     'descripcion' => 'Sala polivalente para talleres, grupos o formación.'],
            ['slug' => 'modulo-familiar',        'nombre' => 'Módulo familiar',         'descripcion' => 'Unidad de alojamiento para una unidad familiar.'],
        ];

        foreach ($tipos as $tipo) {
            TipoEspacio::firstOrCreate(
                ['slug' => $tipo['slug']],
                ['nombre' => $tipo['nombre'], 'descripcion' => $tipo['descripcion'], 'activo' => true]
            );
        }

        $this->command?->info('✓ Tipos de espacio creados.');
    }

    /**
     * Tipos de actividad que pueden ofrecerse en un centro.
     */
    private function sembrarTiposActividad(): void
    {
        $tipos = [
            ['slug' => 'taller-empleo',      'nombre' => 'Taller de empleo',           'descripcion' => 'Actividades de orientación e inserción laboral.'],
            ['slug' => 'grupo-terapeutico',  'nombre' => 'Grupo terapéutico',          'descripcion' => 'Sesiones grupales de apoyo psicosocial.'],
            ['slug' => 'actividad-deportiva', 'nombre' => 'Actividad deportiva',        'descripcion' => 'Deporte adaptado, fisioterapia y hábitos saludables.'],
            ['slug' => 'formacion',          'nombre' => 'Formación y alfabetización', 'descripcion' => 'Alfabetización básica, idiomas y competencias digitales.'],
            ['slug' => 'cultural-ocio',      'nombre' => 'Actividad cultural y ocio',  'descripcion' => 'Talleres artísticos, salidas culturales y tiempo libre.'],
            ['slug' => 'acompanamiento',     'nombre' => 'Acompañamiento social',      'descripcion' => 'Acompañamiento individualizado en gestiones y citas.'],
        ];

        foreach ($tipos as $tipo) {
            TipoActividad::firstOrCreate(
                ['slug' => $tipo['slug']],
                ['nombre' => $tipo['nombre'], 'descripcion' => $tipo['descripcion'], 'activo' => true]
            );
        }

        $this->command?->info('✓ Tipos de actividad creados.');
    }

    /**
     * Segmentos de población a los que puede dirigirse un centro.
     */
    private function sembrarSegmentosPoblacion(): void
    {
        foreach (self::SEGMENTOS as $def) {
            SegmentoPoblacion::firstOrCreate(
                ['slug' => $def['slug']],
                ['nombre' => $def['nombre'], 'descripcion' => $def['descripcion'], 'activo' => true]
            );
        }

        $this->command?->info('✓ Segmentos de población creados.');
    }
}
