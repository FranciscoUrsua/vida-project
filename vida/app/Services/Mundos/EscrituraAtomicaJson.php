<?php

namespace App\Services\Mundos;

use Illuminate\Support\Facades\File;

/** Escribe registros JSON sin dejar visibles ficheros parcialmente serializados. */
final class EscrituraAtomicaJson
{
    /** @param array<string, mixed> $datos */
    public function escribir(string $ruta, array $datos): bool
    {
        $temporal = $ruta.'.tmp';
        $json = json_encode($datos, JSON_THROW_ON_ERROR);

        return File::put($temporal, $json) === strlen($json)
            && chmod($temporal, 0600)
            && rename($temporal, $ruta);
    }
}
