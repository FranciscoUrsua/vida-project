<?php

namespace Modules\Centro\Services\TipoCentro;

use DomainException;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;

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

    /**
     * Tope de cada trayecto (ida y vuelta por separado) de un evento o de un vínculo, con el
     * máximo efectivo del centro (DS-2026-12-02-05). Null es «por defecto» y no se comprueba.
     *
     * @throws DomainException
     */
    public static function exigirDesplazamiento(Centro $centro, ?int $ida, ?int $vuelta): void
    {
        if (($ida ?? 0) === 0 && ($vuelta ?? 0) === 0) {
            return;
        }

        $maximo = app(ConfiguracionEfectivaCentro::class)->desplazamientoMaximo($centro);
        foreach ([$ida, $vuelta] as $minutos) {
            if ($minutos !== null && ($minutos < 0 || $minutos > $maximo)) {
                throw new DomainException("El desplazamiento tiene que estar entre 0 y {$maximo} minutos.");
            }
        }
    }

    /**
     * Tope de la duración de una reunión o sesión (fin menos inicio, sin el desplazamiento), con el
     * máximo efectivo del centro (DS-2026-12-02-02).
     *
     * @throws DomainException
     */
    public static function exigirDuracion(Centro $centro, string $horaInicio, string $horaFin): void
    {
        $maximo = app(ConfiguracionEfectivaCentro::class)->duracionMaximaEvento($centro);
        $duracion = self::minutosDelDia($horaFin) - self::minutosDelDia($horaInicio);
        if ($duracion > $maximo) {
            throw new DomainException("Una reunión o sesión no puede durar más de {$maximo} minutos (de ".substr($horaInicio, 0, 5).' a '.substr($horaFin, 0, 5)." son {$duracion}).");
        }
    }

    /** «HH:MM» o «HH:MM:SS», en minutos desde las 00:00. */
    public static function minutosDelDia(string $hora): int
    {
        [$h, $m] = array_map('intval', explode(':', $hora) + [0, 0]);

        return $h * 60 + $m;
    }
}
