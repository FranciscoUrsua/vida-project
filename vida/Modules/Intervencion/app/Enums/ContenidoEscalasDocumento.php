<?php

namespace Modules\Intervencion\Enums;

/** Qué se imprime de las escalas recomendadas en el documento del plan (D4: nunca las respuestas). */
enum ContenidoEscalasDocumento: string
{
    case No = 'no';
    case Resultado = 'resultado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::No => 'No',
            self::Resultado => 'Resultado (puntuación e interpretación, sin respuestas)',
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
