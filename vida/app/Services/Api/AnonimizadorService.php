<?php

namespace App\Services\Api;

use App\Exceptions\Anonimizacion\PerfilAnonimizacionInactivoException;
use App\Exceptions\Anonimizacion\PerfilAnonimizacionInvalidoException;
use App\Exceptions\Anonimizacion\PerfilAnonimizacionNotFoundException;
use App\Models\Api\PerfilAnonimizacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class AnonimizadorService
{
    public function __construct(private readonly GeneradorSeudonimos $seudonimos) {}

    /**
     * Aplica una lista positiva de transformaciones. Los campos ausentes del perfil nunca pasan al resultado.
     *
     * @param iterable<Model|array<string, mixed>> $registros
     *
     * @return Collection<int, array<string, mixed>>
     *
     * @throws PerfilAnonimizacionNotFoundException
     * @throws PerfilAnonimizacionInactivoException
     * @throws PerfilAnonimizacionInvalidoException
     */
    public function anonimizar(iterable $registros, string $perfilId): Collection
    {
        return $this->aplicar($registros, $perfilId, 'anonimizacion:'.$perfilId, 1, 'ciudadano', null);
    }

    /**
     * Aplica el perfil técnico conservando el dominio de vinculación autorizado por un perfil analítico.
     *
     * @param iterable<Model|array<string, mixed>> $registros
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function anonimizarParaExportacion(
        iterable $registros,
        string $perfilId,
        string $dominioVinculacion,
        int $versionClave,
        string $tipoIdentidad,
        int $versionPerfilTecnico,
    ): Collection {
        return $this->aplicar($registros, $perfilId, $dominioVinculacion, $versionClave, $tipoIdentidad, $versionPerfilTecnico);
    }

    /**
     * @param iterable<Model|array<string, mixed>> $registros
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function aplicar(
        iterable $registros,
        string $perfilId,
        string $dominioVinculacion,
        int $versionClave,
        string $tipoIdentidad,
        ?int $versionPerfilTecnico,
    ): Collection {
        $perfil = PerfilAnonimizacion::where('nombre', $perfilId)->first();
        if ($perfil === null) {
            throw new PerfilAnonimizacionNotFoundException($perfilId);
        }
        if ($perfil->estado !== 'activo') {
            throw new PerfilAnonimizacionInactivoException($perfilId);
        }
        if ($versionPerfilTecnico !== null && $perfil->version !== $versionPerfilTecnico) {
            throw new PerfilAnonimizacionInvalidoException($perfilId, 'la versión técnica cambió antes de transformar');
        }

        $definiciones = $this->validarDefiniciones($perfil);
        $identidadesPorAlias = [];
        $registros = collect($registros);

        return $registros->map(function (Model|array $registro) use (
            $perfil,
            $definiciones,
            $dominioVinculacion,
            $versionClave,
            $tipoIdentidad,
            &$identidadesPorAlias,
        ): array {
            $origen = $registro instanceof Model ? $registro->toArray() : $registro;
            $resultado = [];

            foreach ($definiciones as $definicion) {
                $campo = $definicion['campo'];
                if (! array_key_exists($campo, $origen)) {
                    continue;
                }

                $valor = $origen[$campo];
                switch ($definicion['tecnica']) {
                    case 'mantener':
                        $resultado[$campo] = $valor;
                        break;
                    case 'seudonimizar':
                        $identidad = array_key_exists('ciudadano_id', $origen)
                            ? $origen['ciudadano_id']
                            : ($campo === 'id' ? $valor : null);
                        if ($identidad !== null && $identidad !== '') {
                            $alias = $this->seudonimos->generar(
                                $tipoIdentidad,
                                (string) $identidad,
                                $dominioVinculacion,
                                $versionClave,
                            );
                            $identidadCanonica = (string) $identidad;
                            if (isset($identidadesPorAlias[$alias]) && $identidadesPorAlias[$alias] !== $identidadCanonica) {
                                throw new \RuntimeException('Se ha detectado una colisión de seudónimos.');
                            }
                            $identidadesPorAlias[$alias] = $identidadCanonica;
                            $resultado[$campo === 'id' ? 'alias_'.$tipoIdentidad : $campo] = $alias;
                        }
                        break;
                    case 'generalizar':
                        $resultado = array_merge($resultado, $this->generalizar($perfil->nombre, $campo, $valor, $definicion));
                        break;
                }
            }

            return $resultado;
        });
    }

    /**
     * @return list<array{campo: string, tecnica: string, precision?: string}>
     */
    private function validarDefiniciones(PerfilAnonimizacion $perfil): array
    {
        $definiciones = $perfil->campos;
        if (! array_is_list($definiciones)) {
            throw new PerfilAnonimizacionInvalidoException($perfil->nombre, 'la lista de campos no tiene el formato esperado');
        }

        $vistos = [];
        $validadas = [];
        foreach ($definiciones as $definicion) {
            if (! is_array($definicion) || ! is_string($definicion['campo'] ?? null) || trim($definicion['campo']) === '') {
                throw new PerfilAnonimizacionInvalidoException($perfil->nombre, 'hay una definición de campo inválida');
            }
            $campo = $definicion['campo'];
            if (isset($vistos[$campo])) {
                throw new PerfilAnonimizacionInvalidoException($perfil->nombre, "el campo '{$campo}' está repetido");
            }
            $vistos[$campo] = true;

            $tecnica = $definicion['tecnica'] ?? null;
            if (! is_string($tecnica) || ! in_array($tecnica, ['suprimir', 'seudonimizar', 'generalizar', 'mantener'], true)) {
                throw new PerfilAnonimizacionInvalidoException($perfil->nombre, "la técnica de '{$campo}' no está permitida");
            }
            $definicionValidada = ['campo' => $campo, 'tecnica' => $tecnica];
            if ($tecnica === 'generalizar') {
                $precision = $definicion['precision'] ?? null;
                if (! is_string($precision) || ! in_array($precision, ['anio', 'decada'], true)) {
                    throw new PerfilAnonimizacionInvalidoException($perfil->nombre, "la precisión de '{$campo}' no está permitida");
                }
                $definicionValidada['precision'] = $precision;
            }
            $validadas[] = $definicionValidada;
        }

        if (collect($validadas)->contains(fn (array $definicion) => $definicion['tecnica'] === 'seudonimizar')) {
            $this->seudonimos->validarClave();
        }

        return $validadas;
    }

    /**
     * @param array{campo: string, tecnica: string, precision?: string} $definicion
     *
     * @return array<string, int|string>
     */
    private function generalizar(string $perfilId, string $campo, mixed $valor, array $definicion): array
    {
        if ($valor === null || $valor === '') {
            return [$campo => $valor];
        }

        $fecha = substr((string) $valor, 0, 4);
        if (preg_match('/^\d{4}$/', $fecha) !== 1) {
            throw new PerfilAnonimizacionInvalidoException($perfilId, "el valor de '{$campo}' no admite la generalización declarada");
        }
        $anio = (int) $fecha;
        if ($definicion['precision'] === 'anio') {
            return ['anio_nacimiento' => $anio];
        }
        $inicio = (int) floor($anio / 10) * 10;

        return ['rango_edad' => "{$inicio}-".($inicio + 9)];
    }
}
