<?php

namespace Modules\Usuarios\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/** Una aprobación que falta: sobre qué UO, por qué regla y quién puede darla. */
final readonly class RequisitoAprobacion
{
    /**
     * @param list<int> $uoIds Vacío si el destinatario no tiene adscripciones.
     * @param Collection<int, User> $resolutores
     */
    public function __construct(
        public array $uoIds,
        public string $base,
        public Collection $resolutores,
    ) {}

    public function loResuelve(User $actor): bool
    {
        return $this->resolutores->contains(fn (User $resolutor) => $resolutor->is($actor));
    }
}
