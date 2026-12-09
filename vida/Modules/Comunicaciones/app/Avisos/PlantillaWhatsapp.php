<?php

namespace Modules\Comunicaciones\Avisos;

/** WhatsApp solo admite plantillas aprobadas: nombre y variables, no texto libre. */
final readonly class PlantillaWhatsapp
{
    /**
     * @param array<string, string> $variables
     */
    public function __construct(
        public string $nombre,
        public array $variables = [],
    ) {}
}
