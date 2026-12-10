<?php

namespace Modules\Ciudadania\Enums;

/** Resultado de una consulta al Padrón: el alta y el panel de convivencia deciden por él. */
enum EstadoConsultaPadron: string
{
    case Encontrado = 'encontrado';
    case NoEncontrado = 'no_encontrado';
    case VariosResultados = 'varios_resultados';
    case NoDisponible = 'no_disponible';
    case NoConfigurado = 'no_configurado';
}
