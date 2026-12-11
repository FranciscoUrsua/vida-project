<?php

namespace Modules\Requisitos\Enums;

enum AmbitoRequisito: string
{
    case Global = 'global';
    case TipoCentro = 'tipo_centro';
    case Centro = 'centro';
    case TipoPlan = 'tipo_plan';
    case Actividad = 'actividad';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Global => 'Global',
            self::TipoCentro => 'Tipo de centro',
            self::Centro => 'Centro',
            self::TipoPlan => 'Tipo de plan',
            self::Actividad => 'Actividad',
        };
    }

    /** Todos menos el global señalan una entidad concreta (`ambito_id`). */
    public function exigeId(): bool
    {
        return $this !== self::Global;
    }
}
