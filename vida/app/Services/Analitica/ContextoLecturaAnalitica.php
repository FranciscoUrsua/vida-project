<?php

namespace App\Services\Analitica;

use App\Models\Analitica\PerfilExportacionVersion;
use App\Models\User;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class ContextoLecturaAnalitica
{
    /**
     * @param array<array-key, mixed> $unidadesOrganizativas
     * @param array<array-key, mixed> $poblaciones
     * @param array<array-key, mixed> $camposSolicitados
     * @param array<array-key, mixed> $cuasiIdentificadores
     */
    public function __construct(
        public User $actor,
        public User $actorServicio,
        public PerfilExportacionVersion $versionPerfil,
        public string $tipoAmbito,
        public array $unidadesOrganizativas,
        public ?DateTimeImmutable $desde,
        public ?DateTimeImmutable $hasta,
        public DateTimeImmutable $corte,
        public int $limiteFilas,
        public array $poblaciones,
        public array $camposSolicitados,
        public array $cuasiIdentificadores,
    ) {
        if (! in_array($tipoAmbito, ['uo', 'global'], true)
            || ($tipoAmbito === 'uo' && $unidadesOrganizativas === [])
            || ! array_is_list($unidadesOrganizativas)
            || ! collect($unidadesOrganizativas)->every(fn (mixed $id): bool => is_int($id) && $id > 0)
            || count(array_unique($unidadesOrganizativas)) !== count($unidadesOrganizativas)
            || ($desde !== null && $hasta !== null && $desde >= $hasta)
            || $limiteFilas < 1
            || ! array_is_list($poblaciones)
            || $poblaciones === []
            || ! collect($poblaciones)->every(fn (mixed $poblacion): bool => is_string($poblacion) && trim($poblacion) !== '')
            || ! array_is_list($camposSolicitados)
            || $camposSolicitados === []
            || ! collect($camposSolicitados)->every(fn (mixed $campo): bool => is_string($campo) && trim($campo) !== '')
            || ! array_is_list($cuasiIdentificadores)
            || $cuasiIdentificadores === []
            || ! collect($cuasiIdentificadores)->every(fn (mixed $campo): bool => is_string($campo) && trim($campo) !== '')) {
            throw new InvalidArgumentException('El contexto de lectura requiere un ámbito explícito y un intervalo válido.');
        }
    }
}
