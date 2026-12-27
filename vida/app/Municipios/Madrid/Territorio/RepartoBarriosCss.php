<?php

namespace App\Municipios\Madrid\Territorio;

use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Ámbitos de los centros de servicios sociales (CSS) de Madrid con el criterio provisional por
 * barrios de DS-2026-12-26-06: no son las zonas de influencia oficiales, que van por secciones
 * censales.
 *
 * Distrito a distrito: con un solo CSS, todos los barrios son suyos; con varios, los barrios por
 * orden alfabético se reparten en tramos seguidos entre los CSS, también por orden alfabético, y los
 * primeros tramos llevan un barrio más si no salen iguales.
 */
class RepartoBarriosCss
{
    public const TIPO_CSS = 'css_general';

    /**
     * @return list<array{centro: string, nombre: string, distrito: string, barrios: list<string>}> por distrito y nombre del CSS
     *
     * @throws RuntimeException si un CSS no tiene distrito o un distrito con barrios no tiene CSS
     */
    public function delPaquete(PaqueteMunicipal $paquete): array
    {
        $css = [];
        foreach ($paquete->yaml('centros/centros.yaml')['centros'] as $centro) {
            if ($centro['tipo_centro'] !== self::TIPO_CSS) {
                continue;
            }
            $distrito = (string) ($centro['distrito_codigo'] ?? '');
            if ($distrito === '') {
                throw new RuntimeException("El CSS {$centro['codigo']} «{$centro['nombre']}» no tiene distrito: el criterio no dice qué barrios le tocan.");
            }
            $css[$distrito][] = ['codigo' => (string) $centro['codigo'], 'nombre' => (string) $centro['nombre']];
        }

        $barrios = [];
        foreach ($paquete->csv('territorio/barrios.csv', ';') as $barrio) {
            $barrios[$barrio['codigo_distrito']][] = ['codigo' => $barrio['codigo'], 'nombre' => $barrio['nombre']];
        }
        ksort($barrios, SORT_STRING);

        $ambitos = [];
        foreach ($barrios as $distrito => $delDistrito) {
            // PHP convierte en entero las claves como «10»
            $distrito = str_pad((string) $distrito, 2, '0', STR_PAD_LEFT);
            if (! isset($css[$distrito])) {
                throw new RuntimeException("El distrito {$distrito} tiene barrios y ningún CSS: el criterio no dice quién los atiende.");
            }
            foreach ($this->repartir($css[$distrito], $delDistrito) as $reparto) {
                $ambitos[] = ['centro' => $reparto['centro']['codigo'], 'nombre' => $reparto['centro']['nombre'], 'distrito' => $distrito, 'barrios' => array_column($reparto['barrios'], 'codigo')];
            }
        }

        return $ambitos;
    }

    /**
     * @param non-empty-list<array{codigo: string, nombre: string}> $css CSS de un distrito
     * @param list<array{codigo: string, nombre: string}> $barrios Barrios de ese distrito
     *
     * @return list<array{centro: array{codigo: string, nombre: string}, barrios: list<array{codigo: string, nombre: string}>}>
     */
    public function repartir(array $css, array $barrios): array
    {
        $css = $this->ordenar($css);
        $barrios = $this->ordenar($barrios);
        $porTramo = intdiv(count($barrios), count($css));
        $conUnoMas = count($barrios) % count($css);

        $reparto = [];
        $desde = 0;
        foreach ($css as $i => $centro) {
            $cuantos = $porTramo + ($i < $conUnoMas ? 1 : 0);
            $reparto[] = ['centro' => $centro, 'barrios' => array_slice($barrios, $desde, $cuantos)];
            $desde += $cuantos;
        }

        return $reparto;
    }

    /**
     * Por nombre, sin distinguir mayúsculas ni acentos; a igual nombre, por código.
     *
     * @param list<array{codigo: string, nombre: string}> $filas
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    private function ordenar(array $filas): array
    {
        usort($filas, fn (array $a, array $b) => [Str::lower(Str::ascii($a['nombre'])), $a['codigo']] <=> [Str::lower(Str::ascii($b['nombre'])), $b['codigo']]);

        return $filas;
    }
}
