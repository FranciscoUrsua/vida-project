<?php

namespace App\Municipios\Madrid\Territorio;

use App\Services\Municipios\PaqueteMunicipal;
use RuntimeException;

/**
 * Traduce los ficheros del Ayuntamiento de Madrid de `territorio/fuentes/` a los CSV del paquete
 * con las columnas del proyecto (separación del municipio de Madrid, tarea 3.2). Se lanza una vez
 * y otra cada vez que el Ayuntamiento publique una versión nueva; el cargador solo lee el resultado.
 */
class TraductorTerritorioMadrid
{
    public const SEPARADOR = ';';

    public const BARRIOS = ['codigo', 'codigo_distrito', 'codigo_en_distrito', 'nombre'];

    public const SECCIONES = ['codigo_ine', 'codigo_distrito', 'codigo_barrio', 'codigo_en_distrito'];

    /**
     * Filas de `barrios.csv` a partir del fichero de barrios del Ayuntamiento.
     *
     * @return list<array{codigo: string, codigo_distrito: string, codigo_en_distrito: string, nombre: string}>
     */
    public function barrios(PaqueteMunicipal $paquete): array
    {
        $filas = [];
        foreach ($paquete->csv('territorio/fuentes/barrios.csv', ';') as $fila) {
            $codigo = str_pad($fila['COD_BAR'], 3, '0', STR_PAD_LEFT);
            $filas[] = [
                'codigo' => $codigo,
                'codigo_distrito' => str_pad($fila['CODDIS'], 2, '0', STR_PAD_LEFT),
                // El número de barrio es el último dígito del código municipal. No se usa la
                // columna NUM_BAR: en el fichero oficial Sol (016) figura con NUM_BAR = 8.
                'codigo_en_distrito' => substr($codigo, 2),
                'nombre' => $fila['NOMBRE'],
            ];
        }
        usort($filas, fn (array $a, array $b) => strcmp($a['codigo'], $b['codigo']));

        return $filas;
    }

    /**
     * Filas de `secciones_censales.csv` a partir del TopoJSON de secciones del Ayuntamiento, cuyo
     * `COD_SECCIO` es el distrito (2 cifras) seguido del número de sección (3 cifras).
     *
     * @return list<array{codigo_ine: string, codigo_distrito: string, codigo_barrio: string, codigo_en_distrito: string}>
     */
    public function secciones(PaqueteMunicipal $paquete): array
    {
        $prefijo = (string) $paquete->manifiesto()['codigo_ine'];
        $topojson = json_decode((string) file_get_contents($paquete->ruta('territorio/fuentes/secciones_censales.topojson')), true, flags: JSON_THROW_ON_ERROR);

        $filas = [];
        foreach ($topojson['objects'] as $objeto) {
            foreach ($objeto['geometries'] as $geometria) {
                $propiedades = $geometria['properties'];
                $distrito = str_pad((string) $propiedades['COD_DIS'], 2, '0', STR_PAD_LEFT);
                $codigoSeccion = (string) $propiedades['COD_SECCIO'];
                if (! str_starts_with($codigoSeccion, $distrito) || strlen($codigoSeccion) !== 5) {
                    throw new RuntimeException("Sección {$codigoSeccion}: no es el distrito {$distrito} seguido de tres cifras.");
                }
                $seccion = substr($codigoSeccion, 2);
                $filas[$prefijo.$codigoSeccion] = [
                    'codigo_ine' => $prefijo.$codigoSeccion,
                    'codigo_distrito' => $distrito,
                    'codigo_barrio' => str_pad((string) $propiedades['COD_BAR'], 3, '0', STR_PAD_LEFT),
                    'codigo_en_distrito' => ltrim($seccion, '0') ?: '0',
                ];
            }
        }
        ksort($filas, SORT_STRING);

        return array_values($filas);
    }

    /**
     * @param list<string> $columnas
     * @param list<array<string, string>> $filas
     */
    public function escribir(string $ruta, array $columnas, array $filas): void
    {
        $salida = fopen($ruta, 'w') ?: throw new RuntimeException("No se puede escribir {$ruta}.");
        fputcsv($salida, $columnas, self::SEPARADOR, '"', '');
        foreach ($filas as $fila) {
            fputcsv($salida, array_map(fn (string $columna) => $fila[$columna], $columnas), self::SEPARADOR, '"', '');
        }
        fclose($salida);
    }
}
