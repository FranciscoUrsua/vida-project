<?php

namespace Modules\Agenda\Services\Citas;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use LogicException;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;

/**
 * Quién tiene cita en un centro: los usuarios con alguno de los roles que configura su tipo
 * (DS-2026-12-02-12). La usan la agenda del centro, los huecos que se ofrecen, la citación,
 * la reprogramación y la reasignación, para que la regla esté en un solo sitio.
 */
class ProfesionalesConCita
{
    public function __construct(private readonly ConfiguracionEfectivaCentro $configuracion) {}

    /**
     * Subconsulta con los ids de los usuarios que tienen cita en el centro.
     *
     * @return Builder<User>
     */
    public function ids(Centro|int $centro): Builder
    {
        $roles = $this->configuracion->rolesConCita($centro instanceof Centro ? $centro : Centro::findOrFail($centro));

        return User::query()->select('users.id')->whereHas('roles', fn (Builder $q) => $q->whereIn('name', $roles));
    }

    /**
     * @throws LogicException Si el profesional no tiene cita en el centro.
     */
    public function exigir(int $usuarioId, Centro|int $centro): void
    {
        if (! $this->ids($centro)->whereKey($usuarioId)->exists()) {
            throw new LogicException('Ese profesional no da citas en este centro: su rol no está entre los que tienen cita en el tipo de centro.');
        }
    }
}
