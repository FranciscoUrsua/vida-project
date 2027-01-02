<?php

namespace App\Services\Api;

use App\Exceptions\Anonimizacion\KAnonimatoValidacionException;
use Illuminate\Support\Collection;

class ValidadorKAnonimato
{
    /**
     * Evalúa el conjunto por personas canónicas y generaliza de forma uniforme cuando una combinación no alcanza K.
     *
     * Las identidades se reciben por separado para que la clave interna no forme parte de la salida transformada.
     *
     * @template TRegistro of array<string, mixed>
     *
     * @param Collection<int, TRegistro> $registros
     * @param array<array-key, mixed> $identidadesCanonicas
     *
     * @return Collection<int, array<string, mixed>>
     *
     * @throws KAnonimatoValidacionException
     */
    public function aplicar(iterable $registros, int $k, array $identidadesCanonicas): Collection
    {
        $datos = collect($registros)->map(fn ($registro) => (array) $registro)->values();
        $identidadesCanonicas = array_values($identidadesCanonicas);
        if ($k < 2 || count($identidadesCanonicas) !== $datos->count()) {
            throw new KAnonimatoValidacionException(['evaluacion_incompleta']);
        }
        foreach ($identidadesCanonicas as $identidad) {
            if ((! is_int($identidad) && ! is_string($identidad)) || trim((string) $identidad) === '') {
                throw new KAnonimatoValidacionException(['identidad_canonica_ausente']);
            }
        }

        $cohorteConProteccion = $datos->contains(fn (array $registro): bool => ! empty($registro['es_vvg'])
            || ! empty($registro['es_psh'])
            || ! empty($registro['colectivo_extra_protegido'])
        );
        $datos = $datos->map(function (array $registro) use ($cohorteConProteccion): array {
            unset(
                $registro['id'], $registro['ciudadano_id'], $registro['usuario_id'], $registro['user_id'],
                $registro['es_vvg'], $registro['es_psh'], $registro['colectivo_extra_protegido'],
                $registro['distrito_proxy']
            );
            if ($cohorteConProteccion) {
                unset(
                    $registro['nombre_via'], $registro['tipo_via'], $registro['numero'], $registro['portal'],
                    $registro['escalera'], $registro['piso'], $registro['puerta'], $registro['codigo_postal'],
                    $registro['distrito_codigo'], $registro['barrio_codigo'], $registro['seccion_censal_codigo'],
                    $registro['zona_intervencion'], $registro['pernocta_lat'], $registro['pernocta_lng'],
                    $registro['colectivo_principal']
                );
            }

            return $registro;
        });

        $datos = $this->aplicarPasoEnCascada($datos, $identidadesCanonicas, $k, fn (array $registro) => $this->generalizarAnio($registro));
        $datos = $this->aplicarPasoEnCascada($datos, $identidadesCanonicas, $k, fn (array $registro) => $this->generalizarVia($registro));
        $datos = $this->aplicarPasoEnCascada($datos, $identidadesCanonicas, $k, function (array $registro): array {
            unset($registro['colectivo_principal']);

            return $registro;
        });

        $combinaciones = $this->obtenerCombinacionesProblematicas($datos, $identidadesCanonicas, $k);
        if ($combinaciones !== []) {
            throw new KAnonimatoValidacionException(array_map(
                fn (int $indice): string => 'combinacion_'.$indice,
                range(1, count($combinaciones)),
            ));
        }

        return $datos;
    }

    /**
     * @template TRegistro of array<string, mixed>
     *
     * @param Collection<int, TRegistro> $registros
     * @param array<array-key, mixed> $identidadesCanonicas
     * @param callable(array<string, mixed>): array<string, mixed> $transformacion
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function aplicarPasoEnCascada(Collection $registros, array $identidadesCanonicas, int $k, callable $transformacion): Collection
    {
        if ($this->obtenerCombinacionesProblematicas($registros, $identidadesCanonicas, $k) === []) {
            return $registros;
        }

        return $registros->map($transformacion);
    }

    /** @param array<string, mixed> $registro
     * @return array<string, mixed>
     */
    private function generalizarAnio(array $registro): array
    {
        $anio = $registro['anio_nacimiento'] ?? null;
        if ((! is_int($anio) && (! is_string($anio) || preg_match('/^\d{4}$/', $anio) !== 1))) {
            return $registro;
        }

        $inicio = (int) floor(((int) $anio) / 10) * 10;
        $registro['rango_edad'] = "{$inicio}-".($inicio + 9);
        unset($registro['anio_nacimiento']);

        return $registro;
    }

    /** @param array<string, mixed> $registro
     * @return array<string, mixed>
     */
    private function generalizarVia(array $registro): array
    {
        unset($registro['nombre_via'], $registro['tipo_via']);

        return $registro;
    }

    /**
     * @template TRegistro of array<string, mixed>
     *
     * @param Collection<int, TRegistro> $registros
     * @param array<array-key, mixed> $identidadesCanonicas
     *
     * @return array<string, int>
     */
    private function obtenerCombinacionesProblematicas(Collection $registros, array $identidadesCanonicas, int $k): array
    {
        $personasPorCombinacion = [];
        foreach ($registros->values() as $indice => $registro) {
            $llave = $this->obtenerLlaveCombinacion($registro);
            $personasPorCombinacion[$llave][(string) $identidadesCanonicas[$indice]] = true;
        }

        $problematicas = [];
        foreach ($personasPorCombinacion as $llave => $personas) {
            if (count($personas) < $k) {
                $problematicas[$llave] = count($personas);
            }
        }

        return $problematicas;
    }

    /** @param array<string, mixed> $registro */
    private function obtenerLlaveCombinacion(array $registro): string
    {
        $zona = $registro['zona_intervencion'] ?? $registro['nombre_via'] ?? $registro['distrito_codigo'] ?? null;

        return serialize([
            'sexo' => $registro['sexo'] ?? null,
            'rango_edad' => $registro['anio_nacimiento'] ?? $registro['rango_edad'] ?? null,
            'zona' => $zona,
            'colectivo_principal' => $registro['colectivo_principal'] ?? null,
        ]);
    }
}
