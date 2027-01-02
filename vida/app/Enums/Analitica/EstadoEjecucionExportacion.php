<?php

namespace App\Enums\Analitica;

enum EstadoEjecucionExportacion: string
{
    case Pendiente = 'pendiente';
    case Preparacion = 'preparacion';
    case Preparada = 'preparada';
    case Caducada = 'caducada';
    case Fallida = 'fallida';
    case Cancelada = 'cancelada';
}
