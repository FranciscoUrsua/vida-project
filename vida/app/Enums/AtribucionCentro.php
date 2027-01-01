<?php

namespace App\Enums;

enum AtribucionCentro: string
{
    case Registrada = 'registrada';
    case ReconstruidaFiable = 'reconstruida_fiable';
    case Desconocida = 'desconocida';
}
