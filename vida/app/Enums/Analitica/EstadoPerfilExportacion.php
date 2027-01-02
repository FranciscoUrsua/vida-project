<?php

namespace App\Enums\Analitica;

enum EstadoPerfilExportacion: string
{
    case Borrador = 'borrador';
    case PendienteAutorizacion = 'pendiente_autorizacion';
    case Activo = 'activo';
    case Suspendido = 'suspendido';
    case Sustituido = 'sustituido';
}
