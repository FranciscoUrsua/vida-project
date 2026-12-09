<?php

namespace Modules\Comunicaciones\Avisos;

use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;

final readonly class ResultadoAviso
{
    public function __construct(
        public EstadoEnvio $estado,
        public ?CanalAviso $canal,
        public EnvioAviso $envio,
    ) {}

    /** Sin canal, quien llama aplica su alternativa (p. ej. `AvisoContrasenaOlvidada`). */
    public function sinCanal(): bool
    {
        return $this->estado === EstadoEnvio::SinCanal;
    }
}
