<?php

namespace Modules\Escalas\Tests\Concerns;

use Modules\Escalas\Models\TipoEscala;

/**
 * `$escalaSecciones` de los tests TF-PFE: `s1` (4 ítems 1–5, porcentaje), `s2` (3 ítems 0–4,
 * absoluto) y `s3` (2 ítems 0–3, sin interpretación); sin rangos del total.
 */
trait EscalaSeccionesSetup
{
    /**
     * @return array{secciones: list<array<string, mixed>>}
     */
    protected function schemaSecciones(): array
    {
        return ['secciones' => [
            $this->seccion('s1', 4, range(1, 5)),
            $this->seccion('s2', 3, range(0, 4)),
            $this->seccion('s3', 2, range(0, 3)),
        ]];
    }

    /**
     * @return array<string, mixed>
     */
    protected function rangosSecciones(): array
    {
        return [
            'rangos' => [],
            'nota_interpretacion' => null,
            'por_seccion' => [
                's1' => ['modo' => 'porcentaje', 'rangos' => [
                    ['desde' => 0, 'hasta' => 40, 'etiqueta' => 'Bajo', 'codigo' => 'bajo', 'tono' => 'alerta'],
                    ['desde' => 41, 'hasta' => 70, 'etiqueta' => 'Atención', 'codigo' => 'medio', 'tono' => 'atencion'],
                    ['desde' => 71, 'hasta' => 100, 'etiqueta' => 'Bueno', 'codigo' => 'bueno', 'tono' => 'favorable'],
                ]],
                's2' => ['modo' => 'absoluto', 'rangos' => [
                    ['desde' => 0, 'hasta' => 4, 'etiqueta' => 'Sin malestar', 'codigo' => 'sin', 'tono' => 'favorable'],
                    ['desde' => 5, 'hasta' => 8, 'etiqueta' => 'Malestar moderado', 'codigo' => 'moderado', 'tono' => 'atencion'],
                    ['desde' => 9, 'hasta' => 12, 'etiqueta' => 'Malestar alto', 'codigo' => 'alto', 'tono' => 'alerta'],
                ]],
            ],
        ];
    }

    protected function crearEscalaSecciones(): TipoEscala
    {
        return TipoEscala::factory()->create([
            'nombre' => 'Escala por secciones (test)',
            'codigo' => 'secciones_test',
            'schema' => $this->schemaSecciones(),
            'rangos_interpretacion' => $this->rangosSecciones(),
        ]);
    }

    /**
     * Respuestas por id de ítem que suman lo pedido en cada sección, repartido desde el primer ítem.
     *
     * @param array<string, int> $puntos Puntuación deseada por sección.
     *
     * @return array<string, int>
     */
    protected function respuestasQueSuman(array $puntos): array
    {
        $respuestas = [];
        foreach ($this->schemaSecciones()['secciones'] as $seccion) {
            $restante = $puntos[$seccion['id']] ?? null;
            foreach ($seccion['items'] as $item) {
                $valores = array_column($item['opciones'], 'valor');
                $minimo = min($valores);
                $maximo = max($valores);
                if ($restante === null) {
                    $respuestas[$item['id']] = $minimo;

                    continue;
                }
                $pendientes = count($seccion['items']) - count(array_filter(array_keys($respuestas), fn ($id) => str_starts_with($id, $seccion['id'].'_'))) - 1;
                $valor = max($minimo, min($maximo, $restante - $pendientes * $minimo));
                $respuestas[$item['id']] = $valor;
                $restante -= $valor;
            }
        }

        return $respuestas;
    }

    /**
     * @param list<int> $valores
     *
     * @return array<string, mixed>
     */
    private function seccion(string $id, int $numItems, array $valores): array
    {
        $items = [];
        for ($i = 1; $i <= $numItems; $i++) {
            $items[] = [
                'id' => "{$id}_i{$i}",
                'orden' => $i,
                'texto' => "Ítem {$i} de {$id}",
                'opciones' => array_map(fn (int $v) => ['valor' => $v, 'etiqueta' => "Opción {$v}"], $valores),
            ];
        }

        return ['id' => $id, 'titulo' => $id, 'orden' => (int) substr($id, 1), 'items' => $items];
    }
}
