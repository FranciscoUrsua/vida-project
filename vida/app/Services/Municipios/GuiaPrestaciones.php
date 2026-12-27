<?php

namespace App\Services\Municipios;

/**
 * Las prestaciones de un paquete municipal (`prestaciones/categorias.csv`, `prestaciones.csv` y,
 * si lo trae, `objetivos_generales.csv`), en la misma forma que tenía la guía en JSON. Una celda vacía es `null` (o una lista vacía en
 * las columnas de lista); las listas separan sus valores con `|`.
 */
class GuiaPrestaciones
{
    public const OBJETIVOS = 'prestaciones/objetivos_generales.csv';

    /** Columnas que son listas. */
    public const LISTAS = ['poblacion_destinataria', 'modalidades', 'tipos_centro'];

    /** Columnas booleanas (`true` o `false`). */
    public const BOOLEANAS = ['activa'];

    public const SEPARADOR_LISTA = '|';

    /**
     * @return array{objetivos: array<string, string>, categorias: array<string, string>, prestaciones: list<array<string, mixed>>}
     */
    public static function leer(PaqueteMunicipal $paquete): array
    {
        $objetivos = $paquete->existe(self::OBJETIVOS) ? array_column($paquete->csv(self::OBJETIVOS), 'etiqueta', 'clave') : [];
        $categorias = [];
        foreach ($paquete->csv('prestaciones/categorias.csv') as $fila) {
            $categorias[$fila['clave']] = $fila['etiqueta'];
        }

        $prestaciones = array_map(fn (array $fila) => self::prestacion($fila), $paquete->csv('prestaciones/prestaciones.csv'));

        return ['objetivos' => $objetivos, 'categorias' => $categorias, 'prestaciones' => $prestaciones];
    }

    /**
     * @param array<string, string> $fila
     *
     * @return array<string, mixed>
     */
    private static function prestacion(array $fila): array
    {
        $datos = [];
        foreach ($fila as $columna => $valor) {
            $datos[$columna] = match (true) {
                in_array($columna, self::LISTAS, true) => $valor === '' ? [] : explode(self::SEPARADOR_LISTA, $valor),
                in_array($columna, self::BOOLEANAS, true) => $valor === 'true',
                default => $valor === '' ? null : $valor,
            };
        }

        return $datos;
    }
}
