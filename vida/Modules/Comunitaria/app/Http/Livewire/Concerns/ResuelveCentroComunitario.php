<?php

namespace Modules\Comunitaria\Http\Livewire\Concerns;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Comunitaria\Models\VinculoComunitario;

/**
 * Centro sobre el que trabaja una pantalla del módulo: el centro activo del usuario si lee lo
 * comunitario de él; si no (supervisión de UO superior), el elegido en el selector entre sus
 * centros con el módulo, o el primero. Siempre pasa por la policy (`viewAny` de vínculos).
 */
trait ResuelveCentroComunitario
{
    /** @var int|null Centro elegido en el selector (supervisión de UO superior). */
    public ?int $centroId = null;

    /**
     * Centros cuyo comunitario puede ver el usuario (para el selector).
     *
     * @return Collection<int, Centro>
     */
    public function centrosLegibles(): Collection
    {
        /** @var User $usuario */
        $usuario = Auth::user();
        $centros = app(CentroDeUsuario::class);

        return $centros->centros($usuario)
            ->concat($centros->centrosSupervisables($usuario))
            ->unique('id')
            ->filter(fn (Centro $c) => Gate::allows('viewAny', [VinculoComunitario::class, $c]))
            ->sortBy('nombre')
            ->values();
    }

    /**
     * Centro de trabajo de la pantalla, o null si no hay ninguno legible.
     *
     * @return Centro|null
     */
    public function centroTrabajo(): ?Centro
    {
        $legibles = $this->centrosLegibles();

        if ($this->centroId !== null && ($elegido = $legibles->firstWhere('id', $this->centroId)) !== null) {
            return $elegido;
        }

        $activo = app(CentroDeUsuario::class)->centroActivo(Auth::user());

        return $legibles->firstWhere('id', $activo?->id) ?? $legibles->first();
    }
}
