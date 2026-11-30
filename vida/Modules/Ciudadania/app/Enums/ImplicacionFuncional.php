<?php

namespace Modules\Ciudadania\Enums;

/**
 * Implicaciones funcionales de los tipos de relación entre ciudadanos.
 *
 * El código evalúa este campo para tomar decisiones de negocio (consentimientos,
 * notificaciones, representación). Nunca evalúa el slug ni la etiqueta de TipoRelacion.
 *
 * @see Modules\Ciudadania\Models\TipoRelacion
 */
enum ImplicacionFuncional: string
{
    case Representante = 'representante';
    case TutorLegal = 'tutor_legal';
    case CuidadorPrincipal = 'cuidador_principal';
    /** La persona relacionada es padre o madre del titular (cabecera de la persona: «Padre, madre o tutor» de un menor). */
    case Progenitor = 'progenitor';

    /**
     * Etiqueta legible para mostrar en backoffice.
     *
     * @return string
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Representante => 'Representante',
            self::TutorLegal => 'Tutor legal',
            self::CuidadorPrincipal => 'Cuidador principal',
            self::Progenitor => 'Progenitor (padre o madre)',
        };
    }
}
