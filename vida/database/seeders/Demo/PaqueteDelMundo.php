<?php

namespace Database\Seeders\Demo;

use App\Models\MunicipioPaquete;
use RuntimeException;

/**
 * Un mundo se construye sobre los datos de su municipio (UO, territorio, tipos de centro…), que
 * vienen del paquete municipal (separación del municipio de Madrid, tarea 2.7): sin él se niega
 * antes de crear o borrar nada, con un mensaje que dice cómo cargarlo, en vez de fallar a mitad
 * con un `ModelNotFoundException`. Lo llaman los comandos antes del truncado y los constructores,
 * que también se invocan desde Filament o un test; siempre después de `FueraDeProduccion`.
 */
final class PaqueteDelMundo
{
    /** @param array<string, mixed> $mundo Configuración validada por `DemoWorldLoader` */
    public static function exigir(array $mundo): void
    {
        $slug = (string) $mundo['municipio'];
        /** @var list<string> $requiere */
        $requiere = $mundo['requiere'];
        /** @var array{nombre: string} $meta */
        $meta = $mundo['meta'];
        $comando = "php artisan vida:municipio:cargar {$slug}";

        $cargas = MunicipioPaquete::where('slug', $slug)->get();
        if ($cargas->isEmpty()) {
            throw new RuntimeException("El mundo «{$meta['nombre']}» necesita el paquete del municipio «{$slug}», que no está cargado. Cárgalo con: {$comando}");
        }

        $cargados = $cargas->flatMap(fn (MunicipioPaquete $carga) => $carga->modulos)->unique()->all();
        $faltan = array_values(array_diff($requiere, $cargados));
        if ($faltan !== []) {
            throw new RuntimeException("El mundo «{$meta['nombre']}» necesita del paquete «{$slug}» los módulos ".implode(', ', $faltan).", que no están cargados. Cárgalos con: {$comando}");
        }
    }
}
