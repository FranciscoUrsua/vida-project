<?php

namespace Modules\Centro\Services\TipoCentro;

use DomainException;

/**
 * Rangos y coherencia de los parámetros de la intervención comunitaria, los mismos al guardar el
 * tipo y al guardar el centro (DS-2026-12-02-03). La coherencia se comprueba con los valores
 * efectivos; bajar un máximo no reescribe nada guardado: la regla se comprueba al guardar.
 */
final class ReglasParametrosComunitarios
{
    /** Rótulos de los campos en Filament y en la configuración del centro. */
    public const ROTULOS = [
        'duracion_maxima_evento_min' => 'Duración máxima de una reunión o sesión (min)',
        'desplazamiento_maximo_min' => 'Desplazamiento máximo por trayecto (min)',
        'desplazamiento_ida_defecto_min' => 'Desplazamiento de ida por defecto (min)',
        'desplazamiento_vuelta_defecto_min' => 'Desplazamiento de vuelta por defecto (min)',
        'ventana_portada_dias' => 'Ventana de la portada (días)',
        'duracion_reunion_defecto_min' => 'Duración por defecto de una reunión (min)',
        'duracion_sesion_defecto_min' => 'Duración por defecto de una sesión (min)',
    ];

    private const ETIQUETAS = [
        'duracion_maxima_evento_min' => 'La duración máxima de una reunión o sesión',
        'desplazamiento_maximo_min' => 'El desplazamiento máximo por trayecto',
        'desplazamiento_ida_defecto_min' => 'El desplazamiento de ida por defecto',
        'desplazamiento_vuelta_defecto_min' => 'El desplazamiento de vuelta por defecto',
        'ventana_portada_dias' => 'La ventana de la portada',
        'duracion_reunion_defecto_min' => 'La duración por defecto de una reunión',
        'duracion_sesion_defecto_min' => 'La duración por defecto de una sesión',
    ];

    /** Un desplazamiento puede ser 0; una duración o una ventana, no. */
    public const ADMITEN_CERO = ['desplazamiento_maximo_min', 'desplazamiento_ida_defecto_min', 'desplazamiento_vuelta_defecto_min'];

    /**
     * Comprueba los parámetros que llegan (los demás campos se ignoran). En el centro, null vuelve
     * al valor del tipo; en el tipo no hay a quién heredar.
     *
     * @param array<string, mixed> $datos
     *
     * @throws DomainException
     */
    public static function exigirRangos(array $datos, bool $admiteNulo): void
    {
        foreach (array_intersect_key($datos, self::ETIQUETAS) as $campo => $valor) {
            if ($valor === null && $admiteNulo) {
                continue;
            }

            $minimo = self::minimo($campo);
            if (filter_var($valor, FILTER_VALIDATE_INT) === false || (int) $valor < $minimo) {
                throw new DomainException(self::ETIQUETAS[$campo]." tiene que ser un número entero igual o mayor que {$minimo}.");
            }
        }
    }

    /**
     * Los desplazamientos por defecto no pasan del máximo por trayecto, y las duraciones por
     * defecto, de la duración máxima.
     *
     * @param array<string, int> $efectivos Los siete valores efectivos, por columna.
     *
     * @throws DomainException
     */
    public static function exigirCoherencia(array $efectivos): void
    {
        $topes = [
            'desplazamiento_maximo_min' => ['desplazamiento_ida_defecto_min', 'desplazamiento_vuelta_defecto_min'],
            'duracion_maxima_evento_min' => ['duracion_reunion_defecto_min', 'duracion_sesion_defecto_min'],
        ];

        foreach ($topes as $tope => $campos) {
            foreach ($campos as $campo) {
                if ($efectivos[$campo] > $efectivos[$tope]) {
                    throw new DomainException(self::ETIQUETAS[$campo]." ({$efectivos[$campo]} min) no puede pasar de ".lcfirst(self::ETIQUETAS[$tope])." ({$efectivos[$tope]} min).");
                }
            }
        }
    }

    public static function minimo(string $campo): int
    {
        return in_array($campo, self::ADMITEN_CERO, true) ? 0 : 1;
    }
}
