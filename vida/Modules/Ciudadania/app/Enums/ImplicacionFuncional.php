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
    /** Medidas de apoyo de la Ley 8/2021 y guarda de hecho: representan solo en los ámbitos de su alcance (RN-11). */
    case CuradorRepresentativo = 'curador_representativo';
    case CuradorAsistencial = 'curador_asistencial';
    case DefensorJudicial = 'defensor_judicial';
    case GuardadorHecho = 'guardador_hecho';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Representante => 'Representante',
            self::TutorLegal => 'Tutor legal',
            self::CuidadorPrincipal => 'Cuidador principal',
            self::Progenitor => 'Progenitor (padre o madre)',
            self::CuradorRepresentativo => 'Curador/a representativo/a',
            self::CuradorAsistencial => 'Curador/a asistencial',
            self::DefensorJudicial => 'Defensor/a judicial',
            self::GuardadorHecho => 'Guardador/a de hecho',
        };
    }

    /** Implicaciones cuya relación lleva alcance de representación (docs/modulo-consentimientos.md §5). */
    public function llevaAlcance(): bool
    {
        return in_array($this, [self::CuradorRepresentativo, self::CuradorAsistencial, self::DefensorJudicial, self::GuardadorHecho], true);
    }
}
