<?php

namespace Modules\Comunicaciones\Avisos;

final readonly class TextoCorreo
{
    /**
     * @param list<string> $lineas Párrafos del cuerpo, en texto plano.
     */
    public function __construct(
        public string $asunto,
        public array $lineas,
        public ?string $accionTexto = null,
        public ?string $accionUrl = null,
    ) {}
}
