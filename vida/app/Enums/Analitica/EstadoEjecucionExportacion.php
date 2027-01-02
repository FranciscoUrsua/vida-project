<?php

namespace App\Enums\Analitica;

enum EstadoEjecucionExportacion: string
{
    case Pendiente = 'pendiente';
    case Preparacion = 'preparacion';
    case Fallida = 'fallida';
    case Cancelada = 'cancelada';
}
