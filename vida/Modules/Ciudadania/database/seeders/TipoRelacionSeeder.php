<?php

namespace Modules\Ciudadania\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Ciudadania\Models\TipoRelacion;

/**
 * Carga el catálogo inicial de tipos de relación entre ciudadanos.
 *
 * Solo crea lo que falta (RB1, DS-2026-12-07-01): no sobrescribe lo cambiado en el backoffice. Clave: el slug.
 * Los tipos del seeder tienen `eliminable = false` y no pueden borrarse desde backoffice.
 */
class TipoRelacionSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            ['slug' => 'padre',             'etiqueta' => 'Padre/Madre',          'etiqueta_reciproca' => 'Hijo/a',               'slug_reciproco' => 'hijo',              'simetrica' => false, 'implicacion_funcional' => 'progenitor',                'eliminable' => false],
            ['slug' => 'hijo',              'etiqueta' => 'Hijo/a',               'etiqueta_reciproca' => 'Padre/Madre',           'slug_reciproco' => 'padre',             'simetrica' => false, 'implicacion_funcional' => null,                'eliminable' => false],
            ['slug' => 'conyuge',           'etiqueta' => 'Cónyuge',              'etiqueta_reciproca' => 'Cónyuge',               'slug_reciproco' => null,                'simetrica' => true,  'implicacion_funcional' => null,                'eliminable' => false],
            ['slug' => 'pareja_de_hecho',   'etiqueta' => 'Pareja de hecho',      'etiqueta_reciproca' => 'Pareja de hecho',       'slug_reciproco' => null,                'simetrica' => true,  'implicacion_funcional' => null,                'eliminable' => false],
            ['slug' => 'hermano',           'etiqueta' => 'Hermano/a',            'etiqueta_reciproca' => 'Hermano/a',             'slug_reciproco' => null,                'simetrica' => true,  'implicacion_funcional' => null,                'eliminable' => false],
            ['slug' => 'abuelo',            'etiqueta' => 'Abuelo/a',             'etiqueta_reciproca' => 'Nieto/a',               'slug_reciproco' => 'nieto',             'simetrica' => false, 'implicacion_funcional' => null,                'eliminable' => false],
            ['slug' => 'nieto',             'etiqueta' => 'Nieto/a',              'etiqueta_reciproca' => 'Abuelo/a',              'slug_reciproco' => 'abuelo',            'simetrica' => false, 'implicacion_funcional' => null,                'eliminable' => false],
            ['slug' => 'tutor_legal',       'etiqueta' => 'Tutor/a legal',        'etiqueta_reciproca' => 'Tutelado/a',            'slug_reciproco' => 'tutelado',          'simetrica' => false, 'implicacion_funcional' => 'tutor_legal',       'eliminable' => false],
            ['slug' => 'tutelado',          'etiqueta' => 'Tutelado/a',           'etiqueta_reciproca' => 'Tutor/a legal',         'slug_reciproco' => 'tutor_legal',       'simetrica' => false, 'implicacion_funcional' => null,                'eliminable' => false],
            ['slug' => 'representante',     'etiqueta' => 'Representante',        'etiqueta_reciproca' => 'Representado/a',        'slug_reciproco' => 'representado',      'simetrica' => false, 'implicacion_funcional' => 'representante',     'eliminable' => false],
            ['slug' => 'representado',      'etiqueta' => 'Representado/a',       'etiqueta_reciproca' => 'Representante',         'slug_reciproco' => 'representante',     'simetrica' => false, 'implicacion_funcional' => null,                'eliminable' => false],
            ['slug' => 'cuidador_principal', 'etiqueta' => 'Cuidador/a principal', 'etiqueta_reciproca' => 'Persona cuidada',       'slug_reciproco' => 'persona_cuidada',   'simetrica' => false, 'implicacion_funcional' => 'cuidador_principal', 'eliminable' => false],
            ['slug' => 'persona_cuidada',   'etiqueta' => 'Persona cuidada',      'etiqueta_reciproca' => 'Cuidador/a principal',  'slug_reciproco' => 'cuidador_principal', 'simetrica' => false, 'implicacion_funcional' => null,                'eliminable' => false],
            ['slug' => 'acogedor',          'etiqueta' => 'Acogedor/a',           'etiqueta_reciproca' => 'Acogido/a',             'slug_reciproco' => 'acogido',           'simetrica' => false, 'implicacion_funcional' => null,                'eliminable' => false],
            ['slug' => 'acogido',           'etiqueta' => 'Acogido/a',            'etiqueta_reciproca' => 'Acogedor/a',            'slug_reciproco' => 'acogedor',          'simetrica' => false, 'implicacion_funcional' => null,                'eliminable' => false],
            // Representación legal (docs/modulo-consentimientos.md §5); la implicación va en el tipo del representante
            ['slug' => 'curador_representativo',  'etiqueta' => 'Curador/a representativo/a', 'etiqueta_reciproca' => 'Persona con curatela representativa', 'slug_reciproco' => 'curatelado_representativo', 'simetrica' => false, 'implicacion_funcional' => 'curador_representativo', 'eliminable' => false],
            ['slug' => 'curatelado_representativo', 'etiqueta' => 'Persona con curatela representativa', 'etiqueta_reciproca' => 'Curador/a representativo/a', 'slug_reciproco' => 'curador_representativo', 'simetrica' => false, 'implicacion_funcional' => null, 'eliminable' => false],
            ['slug' => 'curador_asistencial',     'etiqueta' => 'Curador/a asistencial',      'etiqueta_reciproca' => 'Persona con curatela asistencial',     'slug_reciproco' => 'curatelado_asistencial',    'simetrica' => false, 'implicacion_funcional' => 'curador_asistencial',    'eliminable' => false],
            ['slug' => 'curatelado_asistencial',  'etiqueta' => 'Persona con curatela asistencial', 'etiqueta_reciproca' => 'Curador/a asistencial',          'slug_reciproco' => 'curador_asistencial',       'simetrica' => false, 'implicacion_funcional' => null,                     'eliminable' => false],
            ['slug' => 'defensor_judicial',       'etiqueta' => 'Defensor/a judicial',        'etiqueta_reciproca' => 'Persona con defensor/a judicial',      'slug_reciproco' => 'defendido',                 'simetrica' => false, 'implicacion_funcional' => 'defensor_judicial',      'eliminable' => false],
            ['slug' => 'defendido',               'etiqueta' => 'Persona con defensor/a judicial', 'etiqueta_reciproca' => 'Defensor/a judicial',            'slug_reciproco' => 'defensor_judicial',         'simetrica' => false, 'implicacion_funcional' => null,                     'eliminable' => false],
            ['slug' => 'guardador_hecho',         'etiqueta' => 'Guardador/a de hecho',       'etiqueta_reciproca' => 'Persona en guarda de hecho',           'slug_reciproco' => 'persona_guardada',          'simetrica' => false, 'implicacion_funcional' => 'guardador_hecho',        'eliminable' => false],
            ['slug' => 'persona_guardada',        'etiqueta' => 'Persona en guarda de hecho', 'etiqueta_reciproca' => 'Guardador/a de hecho',                 'slug_reciproco' => 'guardador_hecho',           'simetrica' => false, 'implicacion_funcional' => null,                     'eliminable' => false],
        ];

        foreach ($tipos as $datos) {
            TipoRelacion::firstOrCreate(['slug' => $datos['slug']], $datos);
        }
    }
}
