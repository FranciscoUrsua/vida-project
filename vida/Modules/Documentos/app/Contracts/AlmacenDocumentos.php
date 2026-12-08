<?php

namespace Modules\Documentos\Contracts;

/**
 * Almacén de los objetos cifrados de documentos.
 *
 * Es el único punto del código que accede al disco de documentos. Solo conoce
 * claves opacas (UUID) y contenido ya cifrado: no sabe qué documento es ni de quién.
 */
interface AlmacenDocumentos
{
    /** Nombre del disco donde se escriben los objetos nuevos. */
    public function disco(): string;

    /** @param string $clave Clave de almacenamiento (UUID). */
    public function guardar(string $clave, string $contenidoCifrado): void;

    /** @param string|null $disco Disco donde se guardó; null = disco actual. */
    public function leer(string $clave, ?string $disco = null): string;

    /** @param string|null $disco Disco donde se guardó; null = disco actual. */
    public function existe(string $clave, ?string $disco = null): bool;

    /** @param string|null $disco Disco donde se guardó; null = disco actual. */
    public function eliminar(string $clave, ?string $disco = null): void;

    /**
     * Objetos del disco actual con su fecha de última modificación.
     *
     * @return array<string, int> Clave de almacenamiento => timestamp.
     */
    public function listar(): array;
}
