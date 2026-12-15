<?php

namespace App\Services\Geocodificacion\Callejero;

/**
 * Lo que un municipio aporta para importar su callejero (separación del municipio de Madrid,
 * tarea 3.3): dónde está el fichero vigente y cómo se lee. La escritura en `callejero_portales`,
 * el registro en `callejero_importaciones` y la vigilancia son del núcleo (`ImportadorCallejero`).
 *
 * Cada implementación traduce el fichero de su ayuntamiento a la forma de `callejero_portales`
 * (TER-10: el esquema no se cambia).
 */
interface ImportadorCallejeroInterface
{
    /**
     * URL y versión del fichero vigente en la fuente del municipio.
     *
     * @return array{url: string, version: string}
     *
     * @throws ImportacionCallejeroException Si la fuente no lo da.
     */
    public function recursoVigente(): array;

    /** @throws ImportacionCallejeroException Si la descarga falla. */
    public function descargar(string $url, string $destino): void;

    /** Versión que indica el nombre de un fichero, o «local» si no la lleva. */
    public function versionDe(string $nombre): string;

    /**
     * Las filas del fichero con las columnas de `callejero_portales` (sin `id` ni `importado_en`);
     * null por cada fila que no se puede interpretar, para que el núcleo cuente las descartadas.
     *
     * @return iterable<array<string, mixed>|null>
     *
     * @throws ImportacionCallejeroException Si el fichero no se puede leer o ha cambiado de formato.
     */
    public function filas(string $ruta): iterable;
}
