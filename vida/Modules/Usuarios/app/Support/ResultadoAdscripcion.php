<?php

namespace Modules\Usuarios\Support;

use Modules\Usuarios\Models\AmpliacionAdscripcion;

/**
 * Qué pasa con una adscripción nueva (DS-2026-12-27-02): se crea ya, con estos datos, o amplía un
 * rol con aprobación previa y queda solicitada.
 */
final readonly class ResultadoAdscripcion
{
    /** @param array<string, mixed>|null $datos */
    private function __construct(public ?array $datos, public ?AmpliacionAdscripcion $solicitud) {}

    /** @param array<string, mixed> $datos Los de la adscripción, que crea quien llama */
    public static function creada(array $datos): self
    {
        return new self($datos, null);
    }

    public static function solicitada(AmpliacionAdscripcion $solicitud): self
    {
        return new self(null, $solicitud);
    }
}
