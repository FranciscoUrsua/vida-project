<?php

namespace Modules\Agenda\Services\Citas\AgendaCentro;

final readonly class FiltrosAgendaCentro
{
    public function __construct(
        public ?int $perfilId = null,
        public ?int $tipoSlotId = null,
        public bool $soloLibres = false,
        public bool $mostrarAnuladas = false,
        public bool $mostrarDinamizadora = true,
    ) {}
}
