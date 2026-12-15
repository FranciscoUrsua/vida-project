<?php

namespace App\Services\Geocodificacion\Callejero;

use App\Models\MunicipioPaquete;
use App\Services\Municipios\PaqueteMunicipal;
use RuntimeException;

/**
 * El importador del callejero es el que declara el paquete municipal cargado
 * (`adaptadores.importador_callejero` de su manifiesto); su clase, la de la configuración de ese
 * adaptador (`config/municipios/<adaptador>.php`, clave `importador_callejero`).
 */
class ImportadoresCallejero
{
    public function delPaqueteCargado(): ?ImportadorCallejeroInterface
    {
        $cargado = MunicipioPaquete::ultimo();
        if ($cargado === null) {
            return null;
        }

        try {
            $adaptador = PaqueteMunicipal::porSlug($cargado->slug)->manifiesto()['adaptadores']['importador_callejero'] ?? null;
        } catch (RuntimeException) {
            // Un paquete que ya no está en el repositorio no declara nada
            return null;
        }

        return is_string($adaptador) && $adaptador !== '' ? $this->porNombre($adaptador) : null;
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
