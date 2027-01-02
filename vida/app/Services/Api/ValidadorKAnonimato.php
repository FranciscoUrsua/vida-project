<?php

namespace App\Services\Api;

use App\Exceptions\Anonimizacion\KAnonimatoValidacionException;
use Illuminate\Support\Collection;

class ValidadorKAnonimato
{
    private const ESCALONES_ADMITIDOS = ['anio_a_decada', 'via_suprimir', 'colectivo_suprimir'];

    private const CUASI_NO_ADMITIDOS = [
        'id', 'ciudadano_id', 'usuario_id', 'user_id', 'dni', 'nie', 'alias_operativo',
        'numero_historia', 'expediente_id', 'nombre', 'apellido1', 'apellido2', 'telefono', 'email',
        'texto', 'observaciones', 'direccion', 'coordenadas', 'es_vvg', 'es_psh',
        'colectivo_extra_protegido', 'distrito_proxy',
    ];

    /**
     * Evalúa una cohorte completa con las combinaciones y los escalones declarados por su perfil.
     * Las identidades canónicas solo se usan para contar personas distintas y nunca se devuelven.
     *
     * @param iterable<array<string, mixed>> $registros
     * @param array<array-key, mixed> $identidadesCanonicas
     * @param array<array-key, mixed> $cuasiIdentificadores
     * @param array<array-key, mixed> $escalones
     *
     * @return Collection<int, array<string, mixed>>
     *
     * @throws KAnonimatoValidacionException
     */
    public function aplicar(
        iterable $registros,
        int $k,
        array $identidadesCanonicas,
        array $cuasiIdentificadores,
        array $escalones,
    ): Collection {
        $datos = collect($registros)->map(fn ($registro) => (array) $registro)->values();
        $identidadesCanonicas = array_values($identidadesCanonicas);
        if ($k < 2
            || count($identidadesCanonicas) !== $datos->count()
            || $cuasiIdentificadores === []
            || ! array_is_list($cuasiIdentificadores)
            || ! array_is_list($escalones)) {
            throw new KAnonimatoValidacionException(['evaluacion_incompleta']);
        }
        foreach ($identidadesCanonicas as $identidad) {
            if ((! is_int($identidad) && ! is_string($identidad)) || trim((string) $identidad) === '') {
                throw new KAnonimatoValidacionException(['identidad_canonica_ausente']);
            }
        }
        foreach ($cuasiIdentificadores as $campo) {
            if (! is_string($campo) || trim($campo) === '') {
                throw new KAnonimatoValidacionException(['cuasi_identificador_invalido']);
            }
            if (in_array($campo, self::CUASI_NO_ADMITIDOS, true)) {
                throw new KAnonimatoValidacionException(['cuasi_identificador_no_admitido']);
            }
        }
        foreach ($escalones as $escalon) {
            if (! is_string($escalon) || ! in_array($escalon, self::ESCALONES_ADMITIDOS, true)) {
                throw new KAnonimatoValidacionException(['escalon_no_admitido']);
            }
        }
        if (count(array_unique($cuasiIdentificadores)) !== count($cuasiIdentificadores)
            || count(array_unique($escalones)) !== count($escalones)) {
            throw new KAnonimatoValidacionException(['evaluacion_incompleta']);
        }

        $cohorteConProteccion = $datos->contains(fn (array $registro): bool => ! empty($registro['es_vvg'])
            || ! empty($registro['es_psh'])
            || ! empty($registro['colectivo_extra_protegido'])
        );
        $datos = $datos->map(function (array $registro) use ($cohorteConProteccion): array {
            unset(
                $registro['id'], $registro['ciudadano_id'], $registro['usuario_id'], $registro['user_id'],
                $registro['dni'], $registro['nie'], $registro['alias_operativo'], $registro['numero_historia'],
                $registro['expediente_id'], $registro['nombre'], $registro['apellido1'], $registro['apellido2'],
                $registro['telefono'], $registro['email'], $registro['texto'], $registro['observaciones'],
                $registro['direccion'], $registro['coordenadas'], $registro['es_vvg'], $registro['es_psh'],
                $registro['colectivo_extra_protegido'], $registro['distrito_proxy']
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
        if ($cohorteConProteccion) {
            $cuasiIdentificadores = array_values(array_diff($cuasiIdentificadores, [
                'nombre_via', 'tipo_via', 'codigo_postal', 'distrito_codigo', 'barrio_codigo',
                'seccion_censal_codigo', 'zona_intervencion', 'pernocta_lat', 'pernocta_lng', 'colectivo_principal',
            ]));
            if ($cuasiIdentificadores === []) {
                throw new KAnonimatoValidacionException(['evaluacion_incompleta']);
            }
        }

        foreach ($escalones as $escalon) {
            if ($this->obtenerCombinacionesProblematicas($datos, $identidadesCanonicas, $k, $cuasiIdentificadores) === []) {
                break;
            }
            if ($escalon === 'anio_a_decada') {
                $datos = $datos->map(fn (array $registro): array => $this->generalizarAnio($registro));
                $cuasiIdentificadores = array_map(
                    fn (string $campo): string => $campo === 'anio_nacimiento' ? 'rango_edad' : $campo,
                    $cuasiIdentificadores,
                );
            } elseif ($escalon === 'via_suprimir') {
                $datos = $datos->map(fn (array $registro): array => $this->generalizarVia($registro));
                $cuasiIdentificadores = array_values(array_diff($cuasiIdentificadores, ['nombre_via', 'tipo_via']));
            } else {
                $datos = $datos->map(function (array $registro): array {
                    unset($registro['colectivo_principal']);

                    return $registro;
                });
                $cuasiIdentificadores = array_values(array_diff($cuasiIdentificadores, ['colectivo_principal']));
            }
            if ($cuasiIdentificadores === []) {
                throw new KAnonimatoValidacionException(['evaluacion_incompleta']);
            }
        }

        $combinaciones = $this->obtenerCombinacionesProblematicas($datos, $identidadesCanonicas, $k, $cuasiIdentificadores);
        if ($combinaciones !== []) {
            throw new KAnonimatoValidacionException(array_map(
                fn (int $indice): string => 'combinacion_'.$indice,
                range(1, count($combinaciones)),
            ));
        }

        return $datos;
    }

    /** @param array<string, mixed> $registro
     * @return array<string, mixed>
     */
    private function generalizarAnio(array $registro): array
    {
        $anio = $registro['anio_nacimiento'] ?? null;
        if (! is_int($anio) && (! is_string($anio) || preg_match('/^\d{4}$/', $anio) !== 1)) {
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
     * @param Collection<int, array<string, mixed>> $registros
     * @param array<int, int|string> $identidadesCanonicas
     * @param list<string> $cuasiIdentificadores
     *
     * @return array<string, int>
     */
    private function obtenerCombinacionesProblematicas(Collection $registros, array $identidadesCanonicas, int $k, array $cuasiIdentificadores): array
    {
        $personasPorCombinacion = [];
        foreach ($registros->values() as $indice => $registro) {
            $valores = [];
            foreach ($cuasiIdentificadores as $campo) {
                $valores[$campo] = $registro[$campo] ?? null;
            }
            $llave = serialize($valores);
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
}
