<?php

namespace App\Services\Analitica;

use App\Models\Analitica\PerfilExportacionVersion;
use App\Models\User;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class ContextoLecturaAnalitica
{
    /** @param list<int> $unidadesOrganizativas */
    public function __construct(
        public User $actor,
        public PerfilExportacionVersion $versionPerfil,
        public string $tipoAmbito,
        public array $unidadesOrganizativas,
        public ?DateTimeImmutable $desde,
        public ?DateTimeImmutable $hasta,
        public DateTimeImmutable $corte,
    ) {
        if (! in_array($tipoAmbito, ['uo', 'global'], true)
            || ($tipoAmbito === 'uo' && $unidadesOrganizativas === [])
            || ($desde !== null && $hasta !== null && $desde >= $hasta)) {
            throw new InvalidArgumentException('El contexto de lectura requiere un ámbito explícito y un intervalo válido.');
        }
    }
}
