<?php

namespace Modules\Ciudadania\Support;

use App\Models\Ciudadano;
use Illuminate\Support\Carbon;

/**
 * Resumen de solo lectura de una persona para la cabecera de la Historia Social y del plan
 * (páginas grandes, fase 4): nombre, fecha de nacimiento y edad, domicilio, documento, teléfono
 * y correo, ya formateados (la fecha de nacimiento, con la edad).
 *
 * Un solo sitio para lo que antes calculaba cada página por su cuenta; lo pinta el parcial
 * `ciudadania::partials.resumen-persona`, que no consulta nada. No edita ni autoriza: la página
 * que lo usa ya autorizó a la persona y auditó la apertura (PG-3).
 */
final class ResumenPersona
{
    /**
     * Datos del resumen.
     *
     * @param Ciudadano $ciudadano Persona ya autorizada.
     *
     * @return array{nombre: string, nacimiento: string|null, domicilio: string|null, contacto: list<string>}
     */
    public static function de(Ciudadano $ciudadano): array
    {
        $documento = $ciudadano->documentoVigente;
        $edad = ColectivosCalculados::edad($ciudadano);

        return [
            'nombre' => $ciudadano->nombre_completo ?: '—',
            // «10/05/1980 · 46 años»
            'nacimiento' => filled($ciudadano->fecha_nacimiento)
                ? Carbon::parse($ciudadano->fecha_nacimiento)->format('d/m/Y').($edad !== null ? " · {$edad} años" : '')
                : null,
            'domicilio' => $ciudadano->direccion_texto ?: null,
            'contacto' => array_values(array_filter([
                $documento ? mb_strtoupper($documento->tipo).' '.$documento->valor : null,
                $ciudadano->telefono ?: null,
                $ciudadano->email ?: null,
            ])),
        ];
    }
}
