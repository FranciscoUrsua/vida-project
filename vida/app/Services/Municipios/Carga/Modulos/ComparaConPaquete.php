<?php

namespace App\Services\Municipios\Carga\Modulos;

use BackedEnum;

trait ComparaConPaquete
{
    /**
     * Campos en los que el registro existente difiere del paquete. Solo se miran los que el paquete
     * trae; vacío y null son lo mismo, y dos números se comparan como números.
     *
     * @param array<string, mixed> $paquete
     * @param array<string, mixed> $existente
     *
     * @return list<string>
     */
    protected function diferencias(array $paquete, array $existente): array
    {
        $campos = [];
        foreach ($paquete as $campo => $valor) {
            if (! $this->iguales($valor, $existente[$campo] ?? null)) {
                $campos[] = $campo;
            }
        }

        return $campos;
    }

    private function iguales(mixed $a, mixed $b): bool
    {
        $a = $this->normalizar($a);
        $b = $this->normalizar($b);
        if (is_numeric($a) && is_numeric($b)) {
            return (float) $a === (float) $b;
        }

        return $a === $b;
    }

    private function normalizar(mixed $valor): mixed
    {
        return match (true) {
            $valor instanceof BackedEnum => (string) $valor->value,
            $valor === null, $valor === '', $valor === [] => null,
            is_bool($valor) => $valor ? '1' : '0',
            is_array($valor) => json_encode(array_map(fn ($v) => $this->normalizar($v), $valor), JSON_UNESCAPED_UNICODE),
            is_scalar($valor) => (string) $valor,
            default => $valor,
        };
    }
}
