<?php

namespace Modules\Agenda\Enums;

/**
 * Qué es un bloque de la agenda del centro (docs/modulo-agenda-centro.md §2). Es un enum porque
 * la pantalla decide con él el color, el icono, la leyenda y qué se puede hacer con el bloque.
 */
enum CategoriaBloqueAgenda: string
{
    case Libre = 'libre';
    case Urgencias = 'urgencias';
    case Cita = 'cita';
    case CitaAtendida = 'cita_atendida';
    case Incomparecencia = 'incomparecencia';
    case PendienteCierre = 'pendiente_cierre';
    case CitaAnulada = 'cita_anulada';
    case EventoInterno = 'evento_interno';
    case EventoDinamizador = 'evento_dinamizador';
    case Desplazamiento = 'desplazamiento';
    case NoDisponible = 'no_disponible';
    case Pausa = 'pausa';
    case OtroCentro = 'otro_centro';

    public function label(): string
    {
        return match ($this) {
            self::Libre => 'Hueco libre',
            self::Urgencias => 'Reserva urgencias',
            self::Cita => 'Cita',
            self::CitaAtendida => 'Cita atendida',
            self::Incomparecencia => 'Incomparecencia',
            self::PendienteCierre => 'Pendiente de cierre',
            self::CitaAnulada => 'Cita anulada',
            self::EventoInterno => 'Reunión o evento interno',
            self::EventoDinamizador => 'Agenda dinamizadora',
            self::Desplazamiento => 'Desplazamiento',
            self::NoDisponible => 'No disponible',
            self::Pausa => 'Pausa',
            self::OtroCentro => 'En otro centro',
        };
    }

    /** Heroicon (outline) que acompaña al color: el color nunca va solo (RN-AC-03). */
    public function icono(): string
    {
        return match ($this) {
            self::Libre => 'plus',
            self::Urgencias => 'exclamation-triangle',
            self::Cita => 'user',
            self::CitaAtendida => 'check',
            self::Incomparecencia => 'user-minus',
            self::PendienteCierre => 'clock',
            self::CitaAnulada => 'x-mark',
            self::EventoInterno => 'user-group',
            self::EventoDinamizador => 'map-pin',
            self::Desplazamiento => 'arrows-right-left',
            self::NoDisponible => 'no-symbol',
            self::Pausa => 'pause',
            self::OtroCentro => 'building-office',
        };
    }

    public function esCita(): bool
    {
        return in_array($this, [self::Cita, self::CitaAtendida, self::Incomparecencia, self::PendienteCierre, self::CitaAnulada], true);
    }
}
