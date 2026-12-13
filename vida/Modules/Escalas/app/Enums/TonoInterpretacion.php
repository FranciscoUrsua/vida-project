<?php

namespace Modules\Escalas\Enums;

use App\Support\Ui\Tono;

/**
 * Tono de un rango de interpretación (D7). Lo decide quien configura la escala, porque el
 * sentido cambia de una a otra: en autonomía, alto es favorable; en malestar, alto es alerta.
 */
enum TonoInterpretacion: string
{
    case Favorable = 'favorable';
    case Neutro = 'neutro';
    case Atencion = 'atencion';
    case Alerta = 'alerta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Favorable => 'Favorable',
            self::Neutro => 'Neutro',
            self::Atencion => 'Atención',
            self::Alerta => 'Alerta',
        };
    }

    /** Tono semántico del design system con el que se pinta (sin colores nuevos). */
    public function tono(): Tono
    {
        return match ($this) {
            self::Favorable => Tono::Exito,
            self::Neutro => Tono::Neutro,
            self::Atencion => Tono::Aviso,
            self::Alerta => Tono::Peligro,
        };
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        $opciones = [];
        foreach (self::cases() as $caso) {
            $opciones[$caso->value] = $caso->etiqueta();
        }

        return $opciones;
    }
}
