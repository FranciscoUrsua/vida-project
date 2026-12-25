<?php

namespace App\Services\Instantaneas;

/** Resuelve las rutas configuradas para los puntos de instantánea sin depender del destino. */
final class RutasInstantaneas
{
    public function ruta(): string
    {
        return rtrim((string) config('vida.instantaneas.ruta'), '/');
    }

    /**
     * Carpetas que entran en la instantánea, por el nombre de su fichero. Una carpeta dentro de
     * otra ya incluida no se guarda dos veces.
     *
     * @return array<string, string>
     */
    public function carpetasDeFicheros(): array
    {
        /** @var array<string, string>|null $configuradas */
        $configuradas = config('vida.instantaneas.carpetas');
        $carpetas = $configuradas ?? [
            'storage' => storage_path('app'),
            'documentos' => (string) config('filesystems.disks.documentos.root'),
        ];

        $resultado = [];
        foreach ($carpetas as $clave => $ruta) {
            $ruta = rtrim($ruta, '/');
            $ruta = realpath($ruta) ?: $ruta;
            foreach ($resultado as $incluida) {
                if ($ruta === $incluida || str_starts_with($ruta.'/', $incluida.'/')) {
                    continue 2;
                }
            }
            $resultado[$clave] = $ruta;
        }

        return $resultado;
    }
}
