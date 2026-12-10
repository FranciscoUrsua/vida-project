<?php

namespace Modules\Ciudadania\Services\Padron\Datos;

/**
 * Una persona tal como la devuelve el Padrón, ya traducida a los valores de VIDA
 * (sexo del catálogo `ciudadano.sexo`, fecha Y-m-d, documento con letra).
 */
final readonly class HabitantePadron
{
    /**
     * @param string|null $identificadorPadron NIA o el identificador que use el municipio.
     * @param string|null $tipoDocumento nif | nie | pasaporte; null si no tiene (menores).
     */
    public function __construct(
        public ?string $identificadorPadron,
        public ?string $tipoDocumento,
        public ?string $valorDocumento,
        public string $nombre,
        public string $apellido1,
        public ?string $apellido2,
        public ?string $fechaNacimiento,
        public ?string $sexo,
        public ?string $direccionTexto,
        public bool $protegido = false,
    ) {}
}
