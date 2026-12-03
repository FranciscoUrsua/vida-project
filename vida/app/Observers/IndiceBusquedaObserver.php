<?php

namespace App\Observers;

use App\Models\Ciudadano;
use App\Services\Busqueda\IndiceBusquedaCiudadanos;

/**
 * Mantiene el índice de búsqueda ciego al crear, editar, dar de baja y recuperar a una persona
 * (B15 de los bloqueantes de la 1.0). Corre dentro del guardado, en su misma transacción si la hay.
 */
class IndiceBusquedaObserver
{
    private const CAMPOS = ['nombre', 'apellido1', 'apellido2', 'fecha_nacimiento'];

    public function __construct(private readonly IndiceBusquedaCiudadanos $indice) {}

    public function saved(Ciudadano $ciudadano): void
    {
        if ($ciudadano->wasRecentlyCreated || $ciudadano->wasChanged(self::CAMPOS)) {
            $this->indice->indexar($ciudadano);
        }
    }

    public function deleted(Ciudadano $ciudadano): void
    {
        $this->indice->quitar($ciudadano->id);
    }

    public function restored(Ciudadano $ciudadano): void
    {
        $this->indice->indexar($ciudadano);
    }
}
