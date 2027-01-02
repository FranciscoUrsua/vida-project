<?php

namespace App\Services\Analitica;

use App\Contracts\Analitica\ProveedorConjuntoAnalitico;
use InvalidArgumentException;

class CatalogoConjuntosAnaliticos
{
    /** @var array<string, DefinicionConjuntoAnalitico> */
    private array $definiciones = [];

    /** @var array<string, ProveedorConjuntoAnalitico> */
    private array $proveedores = [];

    /** @param iterable<ProveedorConjuntoAnalitico> $proveedores */
    public function __construct(iterable $proveedores = [])
    {
        foreach ($proveedores as $proveedor) {
            $definicion = $proveedor->definicion();
            if (isset($this->definiciones[$definicion->codigo])) {
                throw new InvalidArgumentException("El conjunto analítico '{$definicion->codigo}' tiene más de un proveedor.");
            }
            $this->definiciones[$definicion->codigo] = $definicion;
            $this->proveedores[$definicion->codigo] = $proveedor;
        }
    }

    public function obtener(string $codigo): DefinicionConjuntoAnalitico
    {
        return $this->definiciones[$codigo]
            ?? throw new InvalidArgumentException("El conjunto analítico '{$codigo}' no está registrado.");
    }

    public function proveedor(string $codigo): ProveedorConjuntoAnalitico
    {
        return $this->proveedores[$codigo]
            ?? throw new InvalidArgumentException("El conjunto analítico '{$codigo}' no está registrado.");
    }

    /**
     * Resuelve dependencias solo si el perfil ya autorizó cada conjunto requerido.
     *
     * @param list<string> $solicitados
     * @param list<string> $autorizados
     *
     * @return list<string>
     */
    public function resolverDependencias(array $solicitados, array $autorizados): array
    {
        $resultado = [];
        $visitados = [];
        $visita = function (string $codigo) use (&$visita, &$resultado, &$visitados, $autorizados): void {
            if (! in_array($codigo, $autorizados, true)) {
                throw new InvalidArgumentException("La dependencia '{$codigo}' no está autorizada por el perfil.");
            }
            if (($visitados[$codigo] ?? false) === true) {
                return;
            }
            if (($visitados[$codigo] ?? false) === 'en_proceso') {
                throw new InvalidArgumentException("El catálogo contiene una dependencia circular en '{$codigo}'.");
            }
            $visitados[$codigo] = 'en_proceso';
            foreach ($this->obtener($codigo)->dependencias as $dependencia) {
                $visita($dependencia);
            }
            $visitados[$codigo] = true;
            $resultado[] = $codigo;
        };

        foreach ($solicitados as $codigo) {
            $visita($codigo);
        }

        return $resultado;
    }

    /** @return list<string> */
    public function codigos(): array
    {
        return array_keys($this->definiciones);
    }
}
