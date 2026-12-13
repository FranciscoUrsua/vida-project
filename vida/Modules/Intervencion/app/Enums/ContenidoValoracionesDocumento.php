<?php

namespace Modules\Intervencion\Enums;

/**
 * Qué se imprime de las fichas del diagnóstico en el documento del plan (RN-PFE-02: solo
 * decide la impresión; la ficha sigue en el diagnóstico y sigue proponiendo objetivos).
 */
enum ContenidoValoracionesDocumento: string
{
    case Completo = 'completo';
    case Referencia = 'referencia';
    case Ninguno = 'ninguno';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Completo => 'Completo (todos los campos con valor)',
            self::Referencia => 'Referencia (nombre de la ficha y fecha)',
            self::Ninguno => 'Ninguno',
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
