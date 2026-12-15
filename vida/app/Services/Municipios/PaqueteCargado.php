<?php

namespace App\Services\Municipios;

use App\Models\MunicipioPaquete;
use RuntimeException;

/** El paquete municipal que tiene la instalación: el de la última carga (`MunicipioPaquete::ultimo()`). */
class PaqueteCargado
{
    /**
     * Manifiesto del paquete cargado, o null si no hay ninguno o ya no está en el repositorio.
     *
     * @return array<string, mixed>|null
     */
    public function manifiesto(): ?array
    {
        $cargado = MunicipioPaquete::ultimo();
        if ($cargado === null) {
            return null;
        }

        try {
            return PaqueteMunicipal::porSlug($cargado->slug)->manifiesto();
        } catch (RuntimeException) {
            return null;
        }
    }

    /** Nombre del adaptador que declara el manifiesto (`adaptadores.<tipo>`), o null. */
    public function adaptador(string $tipo): ?string
    {
        $adaptador = $this->manifiesto()['adaptadores'][$tipo] ?? null;

        return is_string($adaptador) && $adaptador !== '' ? $adaptador : null;
    }

    /**
     * Formas del nombre del municipio que declara el manifiesto (`localidades`), tal cual.
     *
     * @return list<string>
     */
    public function localidades(): array
    {
        $localidades = $this->manifiesto()['localidades'] ?? [];

        return array_values(array_filter(is_array($localidades) ? $localidades : [], 'is_string'));
    }
}
