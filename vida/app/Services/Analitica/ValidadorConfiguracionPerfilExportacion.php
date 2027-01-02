<?php

namespace App\Services\Analitica;

use App\Exceptions\Anonimizacion\PerfilExportacionConfiguracionInvalidaException;
use App\Models\Api\PerfilAnonimizacion;

class ValidadorConfiguracionPerfilExportacion
{
    private const CLAVES = [
        'finalidad', 'destinatario', 'conjuntos', 'campos', 'ambito', 'temporalidad', 'territorios',
        'proteccion_reforzada', 'vinculacion', 'evaluacion', 'destinos', 'limites',
        'perfil_anonimizacion_id', 'caducidad_segundos',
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
        if (! is_int($configuracion['perfil_anonimizacion_id']) || $configuracion['perfil_anonimizacion_id'] < 1
            || ! PerfilAnonimizacion::query()->activos()->whereKey($configuracion['perfil_anonimizacion_id'])->exists()) {
            throw new PerfilExportacionConfiguracionInvalidaException("'perfil_anonimizacion_id' debe referenciar un perfil técnico activo.");
        }
        foreach ($configuracion['destinos'] as $destino) {
            if (! in_array($destino, $this->destinosConfigurados, true)) {
                throw new PerfilExportacionConfiguracionInvalidaException("El destino '{$destino}' no está preconfigurado para este entorno.");
            }
        }
        if (! is_int($configuracion['caducidad_segundos']) || $configuracion['caducidad_segundos'] < 1) {
            throw new PerfilExportacionConfiguracionInvalidaException("'caducidad_segundos' debe ser positiva y explícita.");
        }

        $vinculacion = $configuracion['vinculacion'];
        if (! is_string($vinculacion['dominio'] ?? null)
            || preg_match('/^[a-z0-9._:-]+$/', $vinculacion['dominio']) !== 1
            || ! is_int($vinculacion['version_clave'] ?? null)
            || $vinculacion['version_clave'] < 1) {
            throw new PerfilExportacionConfiguracionInvalidaException("'vinculacion' requiere un dominio y una versión de clave explícitos.");
        }

        $evaluacion = $configuracion['evaluacion'];
        if (! is_array($evaluacion['poblacion'] ?? null)
            || $evaluacion['poblacion'] === []
            || ! $this->listaDeTextos($evaluacion['cuasi_identificadores'] ?? null)
            || $evaluacion['cuasi_identificadores'] === []
            || ! is_array($evaluacion['escalones'] ?? null)
            || ! is_array($evaluacion['uniones'] ?? null)) {
            throw new PerfilExportacionConfiguracionInvalidaException("'evaluacion' debe declarar población, cuasi-identificadores, escalones y uniones.");
        }
        if (isset($evaluacion['k']) && (! is_int($evaluacion['k']) || $evaluacion['k'] < 2)) {
            throw new PerfilExportacionConfiguracionInvalidaException('El umbral K debe ser un entero de al menos 2 cuando se utilice.');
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
