<?php

namespace App\Services\Geocodificacion\Callejero;

use App\Services\Municipios\PaqueteCargado;

/**
 * El importador del callejero es el que declara el paquete municipal cargado
 * (`adaptadores.importador_callejero` de su manifiesto); su clase, la de la configuración de ese
 * adaptador (`config/municipios/<adaptador>.php`, clave `importador_callejero`).
 */
class ImportadoresCallejero
{
    public function __construct(private readonly PaqueteCargado $paquete) {}

    public function delPaqueteCargado(): ?ImportadorCallejeroInterface
    {
        $adaptador = $this->paquete->adaptador('importador_callejero');

        return $adaptador === null ? null : $this->porNombre($adaptador);
    }

    /** Null si no hay ningún importador con ese nombre. */
    public function porNombre(string $adaptador): ?ImportadorCallejeroInterface
    {
        $clase = config("municipios.{$adaptador}.importador_callejero");
        if (! is_string($clase) || ! is_a($clase, ImportadorCallejeroInterface::class, true)) {
            return null;
        }

        /** @var ImportadorCallejeroInterface */
        return app($clase);
    }
}
