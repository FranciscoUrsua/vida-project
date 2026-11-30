<?php

namespace Modules\Ciudadania\Services;

/**
 * Datos de la cabecera de una persona, ya decididos para el usuario que la consulta (C2–C6).
 *
 * Objeto inmutable sin modelos: la vista no puede cargar nada más. Para un menor (C5) los campos
 * de identificación y contacto llegan vacíos desde `CabeceraPersona`, no solo ocultos en la vista,
 * y el nombre son sus iniciales.
 *
 * Forma de las listas:
 * - `representantes`: `visible` (bool), `relacion`, y si es visible `nombre`, `documento`,
 *   `documentoVerificado`, `direccion`, `direccionVerificada`, `telefono`, `email`.
 * - `centrosAsignados`: `tipo` y `centro`. `inscripciones`: nombres de centro.
 * - `referencia`: `nombre` y `puesto`. `historia`: `estado` («Abierta» o «Cerrada») y `url`.
 * - `planes`: `tipo` y `url` (null si el usuario no puede abrirlo).
 * - `proximaCita`: `fecha`, `hora`, `centro`, `profesional`, `puesto`.
 */
final class CabeceraPersonaDatos
{
    /**
     * @param int $ciudadanoId
     * @param bool $esMenor
     * @param string $nombre Nombre completo, o iniciales si es menor.
     * @param string|null $fechaNacimiento d/m/Y; null en menores o sin dato.
     * @param int|null $edad
     * @param string|null $documento Tipo y número; null en menores o sin documento.
     * @param bool $documentoVerificado
     * @param string|null $direccion
     * @param bool $direccionVerificada
     * @param string|null $telefono
     * @param string|null $email
     * @param list<string> $colectivos
     * @param list<array<string, mixed>> $representantes
     * @param list<array{tipo: string, centro: string}> $centrosAsignados
     * @param list<string> $inscripciones
     * @param array{nombre: string, puesto: string|null}|null $referencia
     * @param array{estado: string, url: string|null}|null $historia
     * @param list<array{tipo: string, url: string|null}> $planes
     * @param array{fecha: string, hora: string, centro: string, profesional: string, puesto: string|null}|null $proximaCita
     * @param string|null $urlFicha
     * @param string|null $urlCita
     */
    public function __construct(
        public readonly int $ciudadanoId,
        public readonly bool $esMenor,
        public readonly string $nombre,
        public readonly ?string $fechaNacimiento,
        public readonly ?int $edad,
        public readonly ?string $documento,
        public readonly bool $documentoVerificado,
        public readonly ?string $direccion,
        public readonly bool $direccionVerificada,
        public readonly ?string $telefono,
        public readonly ?string $email,
        public readonly array $colectivos,
        public readonly array $representantes,
        public readonly array $centrosAsignados,
        public readonly array $inscripciones,
        public readonly ?array $referencia,
        public readonly ?array $historia,
        public readonly array $planes,
        public readonly ?array $proximaCita,
        public readonly ?string $urlFicha,
        public readonly ?string $urlCita,
    ) {}
}
