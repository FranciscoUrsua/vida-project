<?php

namespace Modules\Requisitos\Enums;

/**
 * Catálogo cerrado de condiciones (docs/modulo-consentimientos.md §4.1). Lo comparten los
 * requisitos de acción y las reglas de otorgamiento de los consentimientos.
 */
enum TipoCondicion: string
{
    case EdadMenorQue = 'edad_menor_que';
    case EdadEntre = 'edad_entre';
    case MayorDeEdad = 'mayor_de_edad';
    case MedidaApoyoRepresentativa = 'medida_apoyo_representativa';
    case TutelaEntidadPublica = 'tutela_entidad_publica';
    case Siempre = 'siempre';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EdadMenorQue => 'Edad menor que',
            self::EdadEntre => 'Edad entre',
            self::MayorDeEdad => 'Mayor de edad',
            self::MedidaApoyoRepresentativa => 'Tiene medida de apoyo representativa',
            self::TutelaEntidadPublica => 'Tutelada por entidad pública',
            self::Siempre => 'Siempre',
        };
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->etiqueta()])->all();
    }
}
