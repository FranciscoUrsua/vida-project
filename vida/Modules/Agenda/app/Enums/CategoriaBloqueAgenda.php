<?php

namespace Modules\Agenda\Enums;

use App\Support\Ui\FuenteClasesCss;

/**
 * Qué es un bloque de la agenda del centro (docs/modulo-agenda-centro.md §2). Es un enum porque
 * la pantalla decide con él el color, el icono, la leyenda y qué se puede hacer con el bloque.
 */
enum CategoriaBloqueAgenda: string implements FuenteClasesCss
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

    /**
     * Color y trama del bloque (docs/modulo-agenda-centro.md §2). El grosor y el lado del borde
     * los pone `op-agenda-bloque`.
     */
    public function clasesBloque(): string
    {
        return match ($this) {
            self::Libre => 'bg-body border-success text-body',
            self::Urgencias => 'bg-danger-subtle border-danger text-danger-emphasis op-agenda-trama',
            self::Cita => 'bg-primary-subtle border-primary text-primary-emphasis',
            self::CitaAtendida => 'bg-body-tertiary border-primary text-body-secondary',
            self::Incomparecencia => 'bg-secondary-subtle border-secondary text-secondary-emphasis',
            self::PendienteCierre => 'bg-primary-subtle border-warning text-primary-emphasis',
            self::CitaAnulada => 'bg-body border-secondary text-body-secondary text-decoration-line-through',
            self::EventoInterno => 'op-agenda-evento',
            self::EventoDinamizador => 'bg-info-subtle border-info text-info-emphasis',
            self::Desplazamiento => 'bg-info-subtle border-info text-info-emphasis op-agenda-trama',
            self::NoDisponible => 'text-bg-secondary border-secondary',
            self::Pausa => 'bg-body-tertiary border-light text-body-secondary op-agenda-trama',
            self::OtroCentro => 'bg-body-secondary border-light text-body-secondary',
        };
    }

    /**
     * @return list<string>
     */
    public static function clasesCss(): array
    {
        $clases = [];
        foreach (self::cases() as $categoria) {
            array_push($clases, ...explode(' ', $categoria->clasesBloque()));
        }

        return array_values(array_unique($clases));
    }

    /**
     * Las que van en la leyenda, en su orden (la cita anulada solo con su filtro).
     *
     * @return list<self>
     */
    public static function leyenda(): array
    {
        return array_values(array_filter(self::cases(), fn (self $c) => $c !== self::CitaAnulada));
    }

    public function esCita(): bool
    {
        return in_array($this, [self::Cita, self::CitaAtendida, self::Incomparecencia, self::PendienteCierre, self::CitaAnulada], true);
    }
}
