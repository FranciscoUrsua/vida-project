<?php

namespace Modules\Agenda\Services\Citas\AgendaCentro;

use Modules\Agenda\Enums\CategoriaBloqueAgenda;

final readonly class ProfesionalAgenda
{
    /**
     * @param array<string, list<BloqueAgenda>> $dias Por fecha (Y-m-d), en orden de hora.
     */
    public function __construct(
        public int $id,
        public string $nombre,
        public ?int $perfilId,
        public string $perfil,
        public array $dias,
    ) {}

    /**
     * @return list<BloqueAgenda>
     */
    public function bloques(string $fecha): array
    {
        return $this->dias[$fecha] ?? [];
    }

    public function libres(string $fecha): int
    {
        return count(array_filter($this->bloques($fecha), fn (BloqueAgenda $b) => $b->categoria === CategoriaBloqueAgenda::Libre));
    }
}
