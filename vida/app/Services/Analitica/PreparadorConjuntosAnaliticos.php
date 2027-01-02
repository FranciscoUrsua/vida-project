<?php

namespace App\Services\Analitica;

use App\Models\Analitica\PerfilExportacionVersion;
use App\Models\Api\PerfilAnonimizacion;
use App\Services\Api\AnonimizadorService;
use App\Services\Api\ValidadorKAnonimato;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PreparadorConjuntosAnaliticos
{
    public function __construct(
        private readonly CatalogoConjuntosAnaliticos $catalogo,
        private readonly AnonimizadorService $anonimizador,
        private readonly ValidadorKAnonimato $validadorK,
    ) {}

    /** @return list<ConjuntoPreparadoAnalitico> */
    public function preparar(PerfilExportacionVersion $version, ContextoLecturaAnalitica $contexto): array
    {
        $perfil = $version->perfil;
        $configuracion = $version->configuracion;
        if ($perfil === null || ! VerificadorVigenciaExportacionAnalitica::perfilYActoresVigentes(
            $perfil,
            $contexto->actor,
            $contexto->actorServicio,
            $version,
            true,
            false,
        )
            || $contexto->versionPerfil->isNot($version)
            || ! Gate::forUser($contexto->actor)->allows('solicitarEnAmbito', [
                $perfil,
                $contexto->tipoAmbito,
                $contexto->unidadesOrganizativas,
            ])
            || ! Gate::forUser($contexto->actorServicio)->allows('ejecutar', $perfil)) {
            throw ValidationException::withMessages(['perfil' => 'El perfil dejó de estar vigente antes de preparar el resultado.']);
        }

        $conjuntos = $configuracion['conjuntos'] ?? null;
        $camposPorConjunto = $configuracion['campos'] ?? null;
        $evaluacion = $configuracion['evaluacion'] ?? null;
        $limiteFilas = $configuracion['limites']['filas_maximas'] ?? null;
        $idTecnico = $configuracion['perfil_anonimizacion_id'] ?? null;
        $versionPerfilTecnico = $configuracion['perfil_anonimizacion_version'] ?? null;
        if (! is_array($conjuntos) || ! array_is_list($conjuntos)
            || ! is_array($camposPorConjunto) || ! is_array($evaluacion)
            || ! is_int($limiteFilas) || $limiteFilas < 1
            || ! is_int($idTecnico) || ! is_int($versionPerfilTecnico)) {
            throw ValidationException::withMessages(['perfil' => 'La configuración no define límites y contratos preparados válidos.']);
        }

        try {
            $orden = $this->catalogo->resolverDependencias($conjuntos, $conjuntos);
        } catch (\InvalidArgumentException $excepcion) {
            throw ValidationException::withMessages(['conjuntos' => 'El perfil contiene una dependencia no autorizada o inválida.']);
        }
        $ambitoInvalido = ! VerificadorVigenciaExportacionAnalitica::ambitoDentroDeVersion(
            $configuracion,
            $contexto->tipoAmbito,
            $contexto->unidadesOrganizativas,
        ) || ($contexto->tipoAmbito === 'uo' && $contexto->unidadesOrganizativas === []);
        if ($ambitoInvalido) {
            throw ValidationException::withMessages(['ambito' => 'El contexto de lectura excede el ámbito del perfil.']);
        }

        $perfilTecnico = PerfilAnonimizacion::buscarVigente($idTecnico, $versionPerfilTecnico);
        if ($perfilTecnico === null) {
            throw ValidationException::withMessages(['perfil' => 'El perfil técnico de anonimización ya no está activo.']);
        }
        $dominio = $configuracion['vinculacion']['dominio'] ?? null;
        $versionClave = $configuracion['vinculacion']['version_clave'] ?? null;
        if (! is_string($dominio) || ! is_int($versionClave)) {
            throw ValidationException::withMessages(['vinculacion' => 'El dominio o la versión de clave no son válidos.']);
        }

        $preparados = [];
        $filasTotales = 0;
        foreach ($orden as $codigoConjunto) {
            $definicion = $this->catalogo->obtener($codigoConjunto);
            $camposSolicitados = $camposPorConjunto[$codigoConjunto] ?? null;
            if (! is_array($camposSolicitados) || ! array_is_list($camposSolicitados)) {
                throw ValidationException::withMessages(['campos' => 'El perfil no contiene una proyección válida para el conjunto.']);
            }
            $camposEfectivos = $definicion->camposPermitidos($camposSolicitados);
            $codigosEfectivos = [];
            foreach ($camposSolicitados as $campo) {
                $codigo = $campo['codigo'] ?? null;
                $variante = $campo['variante'] ?? null;
                if (! is_string($codigo) || ! is_string($variante) || isset($codigosEfectivos[$codigo])) {
                    throw ValidationException::withMessages(['campos' => 'El perfil repite o invalida campos de su esquema efectivo.']);
                }
                $codigosEfectivos[$codigo] = $variante;
            }

            $cuasiIdentificadores = $evaluacion['cuasi_identificadores'] ?? [];
            foreach ($cuasiIdentificadores as $cuasiIdentificador) {
                if (! is_string($cuasiIdentificador)
                    || ! isset($codigosEfectivos[$cuasiIdentificador])
                    || ! collect($definicion->campos)->contains(fn (array $campo): bool => $campo['codigo'] === $cuasiIdentificador)) {
                    throw ValidationException::withMessages(['evaluacion' => 'Un cuasi-identificador no pertenece al esquema efectivo del conjunto.']);
                }
            }

            $limiteRestante = max(1, $limiteFilas - $filasTotales);
            $contextoLectura = new ContextoLecturaAnalitica(
                $contexto->actor,
                $contexto->actorServicio,
                $version,
                $contexto->tipoAmbito,
                $contexto->unidadesOrganizativas,
                $contexto->desde,
                $contexto->hasta,
                $contexto->corte,
                $limiteRestante,
                $evaluacion['poblacion'] ?? [],
                array_keys($codigosEfectivos),
                $cuasiIdentificadores,
            );
            $registros = [];
            $identidadesCanonicas = [];
            $marcasProteccion = [];
            $tipoIdentidad = null;
            foreach ($this->catalogo->proveedor($codigoConjunto)->leer($contextoLectura) as $registro) {
                if ($filasTotales + count($registros) >= $limiteFilas) {
                    throw ValidationException::withMessages(['limites' => 'El proveedor excedió el límite o devolvió un registro inválido.']);
                }
                if ($registro->identidadCanonica === null) {
                    throw ValidationException::withMessages(['identidad' => 'No se puede evaluar una fila sin identidad canónica.']);
                }
                if ($tipoIdentidad !== null && $tipoIdentidad !== $registro->tipoIdentidad) {
                    throw ValidationException::withMessages(['identidad' => 'El conjunto mezcla tipos de identidad no admitidos.']);
                }
                $tipoIdentidad = $registro->tipoIdentidad;
                $identidadesCanonicas[] = $registro->tipoIdentidad.':'.(string) $registro->identidadCanonica;
                $marcasProteccion[] = array_intersect_key($registro->valores, array_flip([
                    'es_vvg', 'es_psh', 'colectivo_extra_protegido',
                ]));
                $valores = $registro->valores;
                $valores['id'] = $registro->identidadCanonica;
                $valores['ciudadano_id'] = $registro->identidadCanonica;
                $registros[] = $valores;
            }

            $anonimizados = $this->anonimizador->anonimizarParaExportacion(
                $registros,
                $perfilTecnico->nombre,
                $dominio,
                $versionClave,
                $tipoIdentidad ?? 'ciudadano',
                $versionPerfilTecnico,
            )->all();
            foreach ($anonimizados as $indice => &$registro) {
                $registro = array_merge($registro, $marcasProteccion[$indice]);
                foreach ($cuasiIdentificadores as $cuasiIdentificador) {
                    if (! array_key_exists($cuasiIdentificador, $registro)) {
                        throw ValidationException::withMessages(['evaluacion' => 'Falta un cuasi-identificador tras la transformación técnica.']);
                    }
                }
            }
            unset($registro);

            $evaluados = $this->validadorK->aplicar(
                $anonimizados,
                $evaluacion['k'] ?? 0,
                $identidadesCanonicas,
                $cuasiIdentificadores,
                $evaluacion['escalones'] ?? [],
            );
            $filas = [];
            foreach ($evaluados as $registro) {
                $fila = [];
                foreach ($camposEfectivos as $campo) {
                    $codigo = $campo['codigo'];
                    if (! array_key_exists($codigo, $registro)) {
                        throw ValidationException::withMessages(['resultado' => "El campo autorizado '{$codigo}' no está disponible tras la transformación."]);
                    }
                    $valor = $registro[$codigo];
                    if ($valor === null && ! $campo['nulable']) {
                        throw ValidationException::withMessages(['resultado' => "El campo requerido '{$codigo}' no está disponible tras la transformación."]);
                    }
                    if ($valor !== null && ! $this->tipoValido($campo['tipo'], $valor)) {
                        throw ValidationException::withMessages(['resultado' => "El campo '{$codigo}' incumple el tipo declarado."]);
                    }
                    $fila[$codigo] = $valor;
                }
                $filas[] = $fila;
            }
            $filasTotales += count($filas);
            $preparados[] = new ConjuntoPreparadoAnalitico(
                $codigoConjunto,
                $definicion->versionContrato,
                array_map(
                    fn (array $campo): array => array_intersect_key($campo, array_flip([
                        'codigo', 'tipo', 'nulable', 'clasificacion',
                    ])),
                    $camposEfectivos,
                ),
                $filas,
            );
        }

        return $preparados;
    }

    private function tipoValido(string $tipo, mixed $valor): bool
    {
        return match ($tipo) {
            'ID', 'C', 'S' => is_string($valor),
            'M' => is_string($valor) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $valor) === 1,
            'I' => is_int($valor),
            'N' => is_int($valor) || (is_string($valor) && preg_match('/^-?\d+(?:\.\d+)?$/', $valor) === 1),
            'B' => is_bool($valor),
            'D' => is_string($valor) && $this->fechaValida($valor),
            'TS' => is_string($valor) && $this->instanteValido($valor),
            default => false,
        };
    }

    private function fechaValida(string $valor): bool
    {
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }

    private function instanteValido(string $valor): bool
    {
        try {
            new \DateTimeImmutable($valor);
            $analisis = date_parse($valor);

            return preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $valor) === 1
                && $analisis['error_count'] === 0
                && $analisis['warning_count'] === 0;
        } catch (\Exception) {
            return false;
        }
    }
}
