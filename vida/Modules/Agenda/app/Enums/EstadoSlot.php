<?php

namespace Modules\Agenda\Enums;

/**
 * Estados disponibles para un slot de disponibilidad en agenda.
 */
enum EstadoSlot: string
{
    case Disponible = 'disponible';
    case Reservado = 'reservado';
    case BloqueadoUrgencia = 'bloqueado_urgencia';
    case BloqueadoEvento = 'bloqueado_evento';
    case Anulado = 'anulado';
    case Expirado = 'expirado';
    case NoOcupado = 'no_ocupado';

    /**
     * Hueco con una cita anulada cuyo tiempo ocupa ahora un ajuste del cuadrante. Se conserva para
     * que la cita guarde su hueco; no se ofrece ni cuenta como ocupado (DS-2026-12-26-05).
     */
    case SustituidoAjuste = 'sustituido_ajuste';

    /**
     * Etiqueta legible para mostrar el estado del slot.
     */
    public function label(): string
    {
        return match ($this) {
            self::Disponible => 'Disponible',
            self::Reservado => 'Reservado',
            self::BloqueadoUrgencia => 'Bloqueado (urgencia)',
            self::BloqueadoEvento => 'Bloqueado (evento)',
            self::Anulado => 'Anulado',
            self::Expirado => 'Expirado',
            self::NoOcupado => 'No ocupado',
            self::SustituidoAjuste => 'Sustituido por un ajuste',
        };
    }
}
