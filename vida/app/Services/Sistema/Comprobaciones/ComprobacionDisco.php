<?php

namespace App\Services\Sistema\Comprobaciones;

use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;

final class ComprobacionDisco implements ComprobacionVigilancia
{
    public function comprobar(): ?FalloVigilancia
    {
        $minimo = (int) config('sistema.vigilancia.disco_minimo_porcentaje');
        $libre = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());

        if ($libre === false || $total === false || $total <= 0) {
            return new FalloVigilancia('disco', 'queda poco espacio en disco', 'No se ha podido medir el espacio libre de '.storage_path().'.');
        }

        $porcentaje = $libre / $total * 100;
        if ($porcentaje >= $minimo) {
            return null;
        }

        return new FalloVigilancia(
            'disco',
            'queda poco espacio en disco',
            sprintf('Queda un %.1f %% libre (%.1f GB) en el disco de storage/; el mínimo es un %d %%.', $porcentaje, $libre / 1024 ** 3, $minimo),
        );
    }
}
