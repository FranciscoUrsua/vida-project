<?php

namespace Modules\Requisitos\Support;

use DomainException;
use Modules\Requisitos\Enums\TipoCondicion;

/**
 * Condición del catálogo cerrado con sus parámetros, serializable a json:
 * `{"tipo": "edad_menor_que", "n": 14}`, `{"tipo": "edad_entre", "desde": 14, "hasta": 18}`…
 * «Edad entre» incluye el desde y excluye el hasta (§4.1 del diseño).
 */
final readonly class Condicion
{
    private function __construct(
        public TipoCondicion $tipo,
        public ?int $n = null,
        public ?int $desde = null,
        public ?int $hasta = null,
    ) {}

    public static function edadMenorQue(int $n): self
    {
        return self::desdeArray(['tipo' => TipoCondicion::EdadMenorQue->value, 'n' => $n]);
    }

    public static function edadEntre(int $desde, int $hasta): self
    {
        return self::desdeArray(['tipo' => TipoCondicion::EdadEntre->value, 'desde' => $desde, 'hasta' => $hasta]);
    }

    public static function de(TipoCondicion $tipo): self
    {
        return self::desdeArray(['tipo' => $tipo->value]);
    }

    /**
     * @param array<string, mixed> $datos
     *
     * @throws DomainException Si el tipo no existe o faltan o sobran parámetros.
     */
    public static function desdeArray(array $datos): self
    {
        $tipo = TipoCondicion::tryFrom((string) ($datos['tipo'] ?? ''))
            ?? throw new DomainException('Condición desconocida.');

        $entero = fn (string $clave): int => is_numeric($datos[$clave] ?? null) && (int) $datos[$clave] >= 0 && (int) $datos[$clave] <= 120
            ? (int) $datos[$clave]
            : throw new DomainException("La condición «{$tipo->etiqueta()}» necesita un número de años válido.");

        return match ($tipo) {
            TipoCondicion::EdadMenorQue => new self($tipo, n: $entero('n')),
            TipoCondicion::EdadEntre => ($desde = $entero('desde')) < ($hasta = $entero('hasta'))
                ? new self($tipo, desde: $desde, hasta: $hasta)
                : throw new DomainException('En «Edad entre», el primer número tiene que ser menor que el segundo.'),
            default => new self($tipo),
        };
    }

    /** @return array<string, int|string> */
    public function aArray(): array
    {
        return array_filter([
            'tipo' => $this->tipo->value,
            'n' => $this->n,
            'desde' => $this->desde,
            'hasta' => $this->hasta,
        ], fn ($valor) => $valor !== null);
    }

    public function etiqueta(): string
    {
        return match ($this->tipo) {
            TipoCondicion::EdadMenorQue => "Menor de {$this->n} años",
            TipoCondicion::EdadEntre => "De {$this->desde} a {$this->hasta} años (sin cumplir {$this->hasta})",
            default => $this->tipo->etiqueta(),
        };
    }
}
