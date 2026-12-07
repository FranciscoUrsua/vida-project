<?php

namespace App\Services\Sistema;

/**
 * Un fallo detectado por `sistema:vigilar`.
 *
 * `huella` distingue un fallo que sigue de uno nuevo de la misma comprobación: mientras la
 * huella no cambie no se repite el aviso (p. ej. los trabajos fallidos usan el último id, así
 * que un fallido nuevo avisa otra vez).
 */
final readonly class FalloVigilancia
{
    public function __construct(
        public string $clave,
        public string $titulo,
        public string $detalle,
        public string $huella = '',
    ) {}
}
