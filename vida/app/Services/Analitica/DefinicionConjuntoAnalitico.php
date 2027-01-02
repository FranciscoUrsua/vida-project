<?php

namespace App\Services\Analitica;

use InvalidArgumentException;

/** Esquema declarativo permitido de un conjunto, independiente de tablas y modelos Eloquent. */
final readonly class DefinicionConjuntoAnalitico
{
    /**
     * @param  list<array<string, mixed>>  $campos
     * @param  list<string>  $dependencias
     * @param  list<string>  $clavesLogicas
     */
    public function __construct(
        public string $codigo,
        public int $versionContrato,
        public string $grano,
        public string $fechaHecho,
        public array $clavesLogicas,
        public array $dependencias,
        public array $campos,
    ) {
        if (trim($codigo) === '' || $versionContrato < 1 || trim($grano) === '' || trim($fechaHecho) === '' || $clavesLogicas === []) {
            throw new InvalidArgumentException('La definición del conjunto analítico está incompleta.');
        }
        foreach ($campos as $campo) {
            if (! is_string($campo['codigo'] ?? null)
                || trim($campo['codigo']) === ''
                || ! is_string($campo['tipo'] ?? null)
                || ! is_bool($campo['nulable'] ?? null)
                || ! is_string($campo['clasificacion'] ?? null)
                || ! is_bool($campo['exportable'] ?? null)
                || ! is_array($campo['variantes'] ?? null)
                || ! array_is_list($campo['variantes'])
                || ! collect($campo['variantes'])->every(fn (mixed $variante): bool => is_string($variante) && trim($variante) !== '')) {
                throw new InvalidArgumentException("El conjunto '{$codigo}' contiene una definición de campo inválida.");
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $solicitados
     * @return list<array<string, mixed>>
     */
    public function camposPermitidos(array $solicitados): array
    {
        $porCodigo = [];
        foreach ($this->campos as $campo) {
            $porCodigo[$campo['codigo']] = $campo;
        }
        $resultado = [];
        foreach ($solicitados as $solicitado) {
            $codigo = $solicitado['codigo'] ?? null;
            $variante = $solicitado['variante'] ?? null;
            if (! is_string($codigo)
                || trim($codigo) === ''
                || ! is_string($variante)
                || trim($variante) === ''
                || ! isset($porCodigo[$codigo])
                || ! $porCodigo[$codigo]['exportable']
                || ! in_array($variante, $porCodigo[$codigo]['variantes'], true)) {
                throw new InvalidArgumentException("El campo o variante no está en la lista positiva de '{$this->codigo}'.");
            }
            $resultado[] = $porCodigo[$codigo];
        }

        return $resultado;
    }
}
