<?php

namespace Tests\Fixtures;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use Modules\Documentos\Enums\TipoInforme;
use Modules\Documentos\Models\ParametroInforme;
use Modules\Documentos\Models\PlantillaInforme;

/**
 * Plantilla y parámetros de informe de ejemplo de los antiguos `DocumentosSeeder` y
 * `ParametroInformeSeeder`. Textos y valores sin aprobar: en una instalación se crean en el backoffice.
 */
class EjemplosInforme
{
    public const PARAMETROS = [
        ['clave' => 'ciudad', 'etiqueta' => 'Nombre del municipio', 'valor' => 'Madrid', 'descripcion' => 'Nombre del municipio que aparece en los informes.'],
        ['clave' => 'nombre_sistema', 'etiqueta' => 'Nombre del sistema de servicios sociales', 'valor' => 'Servicios Sociales Municipales', 'descripcion' => 'Denominación institucional del sistema.'],
        ['clave' => 'web_municipal', 'etiqueta' => 'Web del ayuntamiento', 'valor' => 'www.madrid.es', 'descripcion' => 'URL de la web municipal para el pie de los informes.'],
        ['clave' => 'telefono_atencion', 'etiqueta' => 'Teléfono de atención ciudadana', 'valor' => '010', 'descripcion' => 'Teléfono general de información y atención al ciudadano.'],
    ];

    /** Nace inactiva: hay que adaptarla antes de usarla. */
    public static function plantillaInformeSocial(UnidadOrganizativa $uo, User $autor): PlantillaInforme
    {
        return PlantillaInforme::create([
            'nombre' => 'Plantilla de ejemplo — Informe Social',
            'descripcion' => 'Plantilla básica de informe social con datos del ciudadano y sección de valoración libre.',
            'tipo_informe' => TipoInforme::InformeSocial->value,
            'unidad_organizativa_id' => $uo->id,
            'secciones' => [
                ['id' => 'datos_ciudadano', 'titulo' => 'Datos del ciudadano', 'tipo' => 'automatico', 'fuente' => 'ciudadano.datos_basicos', 'obligatorio' => false],
                ['id' => 'valoracion', 'titulo' => 'Valoración', 'tipo' => 'texto_libre', 'instrucciones' => 'Describa la situación social del ciudadano y el resultado de la valoración profesional.', 'obligatorio' => true],
            ],
            'activa' => false,
            'creada_por' => $autor->id,
        ]);
    }

    public static function parametros(): void
    {
        foreach (self::PARAMETROS as $parametro) {
            ParametroInforme::create($parametro);
        }
    }
}
