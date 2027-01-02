<?php

namespace App\Services\Analitica;

use App\Exceptions\Anonimizacion\PerfilExportacionConfiguracionInvalidaException;
use App\Models\Api\PerfilAnonimizacion;

class ValidadorConfiguracionPerfilExportacion
{
    private const CLAVES = [
        'finalidad', 'destinatario', 'conjuntos', 'campos', 'ambito', 'temporalidad', 'territorios',
        'proteccion_reforzada', 'vinculacion', 'evaluacion', 'destinos', 'limites',
        'perfil_anonimizacion_id', 'perfil_anonimizacion_version', 'caducidad_segundos',
    ];

    /** @param list<string> $destinosConfigurados */
    public function __construct(
        private readonly CatalogoConjuntosAnaliticos $catalogo,
        private readonly array $destinosConfigurados = [],
    ) {}

    /** @param array<string, mixed> $configuracion */
    public function validar(array $configuracion): void
    {
        $desconocidas = array_diff(array_keys($configuracion), self::CLAVES);
        $faltantes = array_diff(self::CLAVES, array_keys($configuracion));
        if ($desconocidas !== [] || $faltantes !== []) {
            throw new PerfilExportacionConfiguracionInvalidaException('La configuración debe incluir el contrato completo y no admite claves desconocidas.');
        }

        foreach (['finalidad', 'destinatario'] as $campo) {
            if (! is_string($configuracion[$campo]) || trim($configuracion[$campo]) === '') {
                throw new PerfilExportacionConfiguracionInvalidaException("'{$campo}' debe tener un valor explícito.");
            }
        }
        foreach (['conjuntos', 'destinos'] as $campo) {
            if (! $this->listaDeTextos($configuracion[$campo]) || $configuracion[$campo] === []) {
                throw new PerfilExportacionConfiguracionInvalidaException("'{$campo}' debe ser una lista no vacía de códigos.");
            }
        }
        if (count($configuracion['conjuntos']) !== 1) {
            throw new PerfilExportacionConfiguracionInvalidaException('La evaluación conjunta de varios conjuntos aún no está implementada.');
        }
        if (! is_array($configuracion['campos']) || $configuracion['campos'] === []) {
            throw new PerfilExportacionConfiguracionInvalidaException("'campos' debe enumerar variantes permitidas por conjunto.");
        }

        foreach ($configuracion['conjuntos'] as $conjunto) {
            if (! isset($configuracion['campos'][$conjunto]) || ! $this->listaDeVariantes($configuracion['campos'][$conjunto])) {
                throw new PerfilExportacionConfiguracionInvalidaException("El conjunto '{$conjunto}' no tiene campos y variantes explícitos.");
            }
            try {
                $definicion = $this->catalogo->obtener($conjunto);
                $definicion->camposPermitidos($configuracion['campos'][$conjunto]);
            } catch (\InvalidArgumentException $excepcion) {
                throw new PerfilExportacionConfiguracionInvalidaException($excepcion->getMessage(), previous: $excepcion);
            }
            foreach ($definicion->dependencias as $dependencia) {
                if (! in_array($dependencia, $configuracion['conjuntos'], true)) {
                    throw new PerfilExportacionConfiguracionInvalidaException("La dependencia '{$dependencia}' no está autorizada en el perfil.");
                }
            }
        }
        foreach (array_keys($configuracion['campos']) as $conjunto) {
            if (! in_array($conjunto, $configuracion['conjuntos'], true)) {
                throw new PerfilExportacionConfiguracionInvalidaException("Hay campos definidos para el conjunto no autorizado '{$conjunto}'.");
            }
        }

        foreach (['ambito', 'temporalidad', 'territorios', 'proteccion_reforzada', 'vinculacion', 'evaluacion', 'limites'] as $campo) {
            if (! is_array($configuracion[$campo])) {
                throw new PerfilExportacionConfiguracionInvalidaException("'{$campo}' debe declararse con su estructura explícita.");
            }
        }
        $perfilTecnico = is_int($configuracion['perfil_anonimizacion_id']) && $configuracion['perfil_anonimizacion_id'] > 0
            && is_int($configuracion['perfil_anonimizacion_version'] ?? null) && $configuracion['perfil_anonimizacion_version'] > 0
            ? PerfilAnonimizacion::query()->activos()
                ->whereKey($configuracion['perfil_anonimizacion_id'])
                ->where('version', $configuracion['perfil_anonimizacion_version'])
                ->first()
            : null;
        if ($perfilTecnico === null) {
            throw new PerfilExportacionConfiguracionInvalidaException("'perfil_anonimizacion_id' debe referenciar un perfil técnico activo.");
        }
        if (! array_is_list($perfilTecnico->campos)) {
            throw new PerfilExportacionConfiguracionInvalidaException('El perfil técnico no tiene una lista de transformaciones válida.');
        }
        $camposTecnicos = [];
        foreach ($perfilTecnico->campos as $campoTecnico) {
            if (is_array($campoTecnico) && is_string($campoTecnico['campo'] ?? null)) {
                $camposTecnicos[$campoTecnico['campo']] = $campoTecnico;
            }
        }
        foreach ($configuracion['campos'] as $campos) {
            foreach ($campos as $campo) {
                $codigo = $campo['codigo'];
                $codigoTecnico = in_array($codigo, ['alias_ciudadano', 'alias_profesional'], true)
                    ? 'id'
                    : ($codigo === 'rango_edad' ? 'anio_nacimiento' : $codigo);
                $tecnica = $camposTecnicos[$codigoTecnico]['tecnica'] ?? null;
                $permitido = in_array($codigo, ['alias_ciudadano', 'alias_profesional'], true)
                    ? $tecnica === 'seudonimizar'
                    : in_array($tecnica, ['mantener', 'generalizar'], true);
                if (! $permitido) {
                    throw new PerfilExportacionConfiguracionInvalidaException("El perfil técnico no transforma de forma admitida '{$codigo}'.");
                }
            }
        }
        foreach ($configuracion['destinos'] as $destino) {
            if (! in_array($destino, $this->destinosConfigurados, true)) {
                throw new PerfilExportacionConfiguracionInvalidaException("El destino '{$destino}' no está preconfigurado para este entorno.");
            }
        }
        if (! is_int($configuracion['caducidad_segundos']) || $configuracion['caducidad_segundos'] < 1) {
            throw new PerfilExportacionConfiguracionInvalidaException("'caducidad_segundos' debe ser positiva y explícita.");
        }
        if (! is_int($configuracion['limites']['filas_maximas'] ?? null) || $configuracion['limites']['filas_maximas'] < 1) {
            throw new PerfilExportacionConfiguracionInvalidaException("'limites.filas_maximas' debe fijar un máximo explícito de lectura.");
        }

        $vinculacion = $configuracion['vinculacion'];
        if (! is_string($vinculacion['dominio'] ?? null)
            || preg_match('/^[a-z0-9._:-]+$/', $vinculacion['dominio']) !== 1
            || ! is_int($vinculacion['version_clave'] ?? null)
            || $vinculacion['version_clave'] < 1) {
            throw new PerfilExportacionConfiguracionInvalidaException("'vinculacion' requiere un dominio y una versión de clave explícitos.");
        }

        $evaluacion = $configuracion['evaluacion'];
        if (! $this->listaDeTextos($evaluacion['poblacion'] ?? null)
            || $evaluacion['poblacion'] === []
            || ! $this->listaDeTextos($evaluacion['cuasi_identificadores'] ?? null)
            || $evaluacion['cuasi_identificadores'] === []
            || ! $this->listaDeTextos($evaluacion['escalones'] ?? null)
            || ! is_array($evaluacion['uniones'] ?? null)
            || $evaluacion['uniones'] !== []) {
            throw new PerfilExportacionConfiguracionInvalidaException("'evaluacion' requiere población, cuasi-identificadores, escalones admitidos y ninguna unión no implementada.");
        }
        if (! is_int($evaluacion['k'] ?? null) || $evaluacion['k'] < 2) {
            throw new PerfilExportacionConfiguracionInvalidaException('La evaluación debe declarar un umbral K entero de al menos 2.');
        }
        foreach ($evaluacion['cuasi_identificadores'] as $cuasiIdentificador) {
            if (in_array($cuasiIdentificador, [
                'id', 'ciudadano_id', 'usuario_id', 'user_id', 'dni', 'nie', 'alias_operativo',
                'numero_historia', 'expediente_id', 'nombre', 'apellido1', 'apellido2', 'telefono',
                'email', 'texto', 'observaciones', 'direccion', 'coordenadas', 'es_vvg', 'es_psh',
                'colectivo_extra_protegido', 'distrito_proxy',
            ], true)) {
                throw new PerfilExportacionConfiguracionInvalidaException("El cuasi-identificador '{$cuasiIdentificador}' no está permitido.");
            }
        }
        foreach ($evaluacion['escalones'] as $escalon) {
            if (! in_array($escalon, ['anio_a_decada', 'via_suprimir', 'colectivo_suprimir'], true)) {
                throw new PerfilExportacionConfiguracionInvalidaException("El escalón '{$escalon}' no está implementado.");
            }
        }
        foreach ($configuracion['conjuntos'] as $conjunto) {
            $definicion = $this->catalogo->obtener($conjunto);
            $codigosEfectivos = array_column($configuracion['campos'][$conjunto], 'codigo');
            foreach ($evaluacion['cuasi_identificadores'] as $cuasiIdentificador) {
                if (! collect($definicion->campos)->contains(fn (array $campo): bool => $campo['codigo'] === $cuasiIdentificador)
                    || ! in_array($cuasiIdentificador, $codigosEfectivos, true)) {
                    throw new PerfilExportacionConfiguracionInvalidaException("El cuasi-identificador '{$cuasiIdentificador}' no está incluido en el contrato efectivo de '{$conjunto}'.");
                }
            }
        }
    }

    private function listaDeTextos(mixed $valor): bool
    {
        return is_array($valor)
            && array_is_list($valor)
            && collect($valor)->every(fn (mixed $elemento): bool => is_string($elemento) && trim($elemento) !== '');
    }

    private function listaDeVariantes(mixed $valor): bool
    {
        return is_array($valor)
            && array_is_list($valor)
            && collect($valor)->every(fn (mixed $elemento): bool => is_array($elemento)
                && is_string($elemento['codigo'] ?? null)
                && trim($elemento['codigo']) !== ''
                && is_string($elemento['variante'] ?? null)
                && trim($elemento['variante']) !== ''
            );
    }
}
