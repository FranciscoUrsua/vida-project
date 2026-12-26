<?php

namespace App\Services\Mundos;

use Modules\Documentos\Contracts\AlmacenDocumentos;
use RuntimeException;

/** Registra exclusivamente las escrituras nuevas de custodia de la carga en curso. */
final class AlmacenDocumentosMundo implements AlmacenDocumentos
{
    /** @var array<string, string> Clave de objeto => disco */
    private array $nuevos = [];

    public function __construct(private readonly AlmacenDocumentos $almacen) {}

    public function disco(): string
    {
        return $this->almacen->disco();
    }

    public function guardar(string $clave, string $contenidoCifrado): void
    {
        if ($this->almacen->existe($clave)) {
            throw new RechazoOperacionMundosException('La carga del mundo intentó sobrescribir un objeto de custodia existente.');
        }
        $this->nuevos[$clave] = $this->disco();
        $this->almacen->guardar($clave, $contenidoCifrado);
    }

    public function leer(string $clave, ?string $disco = null): string
    {
        return $this->almacen->leer($clave, $disco);
    }

    public function existe(string $clave, ?string $disco = null): bool
    {
        return $this->almacen->existe($clave, $disco);
    }

    public function eliminar(string $clave, ?string $disco = null): void
    {
        if (($this->nuevos[$clave] ?? null) !== ($disco ?? $this->disco())) {
            throw new RechazoOperacionMundosException('La carga del mundo intentó eliminar un objeto de custodia ajeno.');
        }
        $this->almacen->eliminar($clave, $disco);
    }

    public function listar(): array
    {
        return $this->almacen->listar();
    }

    public function compensar(): void
    {
        foreach ($this->nuevos as $clave => $disco) {
            if ($this->almacen->existe($clave, $disco)) {
                $this->almacen->eliminar($clave, $disco);
            }
            if ($this->almacen->existe($clave, $disco)) {
                throw new RuntimeException('No se pudo compensar una escritura en custodia.');
            }
        }
    }
}
