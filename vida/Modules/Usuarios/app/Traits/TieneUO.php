<?php

namespace Modules\Usuarios\Traits;

use App\Models\UnidadOrganizativa;
use App\Models\UsuarioUo;
use App\Services\AmbitoUsuario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Trait que añade al User la lógica de adscripción a Unidades Organizativas.
 */
trait TieneUO
{
    /**
     * @return HasMany<UsuarioUo, $this>
     */
    public function adscripciones(): HasMany
    {
        return $this->hasMany(UsuarioUo::class, 'usuario_id');
    }

    /**
     * @return HasMany<UsuarioUo, $this>
     */
    public function adscripcionesVigentes(): HasMany
    {
        return $this->adscripciones()->vigentes();
    }

    /**
     * @return BelongsToMany<UnidadOrganizativa, $this, Pivot, 'pivot'>
     */
    public function unidadesOrganizativas(): BelongsToMany
    {
        return $this->belongsToMany(
            UnidadOrganizativa::class,
            'usuario_uo',
            'usuario_id',
            'unidad_organizativa_id'
        );
    }

    /**
     * @return Collection<int, UnidadOrganizativa>
     */
    public function uosActivas(): Collection
    {
        return UnidadOrganizativa::whereIn(
            'id',
            $this->adscripcionesVigentes()->pluck('unidad_organizativa_id')
        )->activas()->get();
    }

    public function perteneceAUo(UnidadOrganizativa $uo): bool
    {
        return $this->adscripcionesVigentes()
            ->where('unidad_organizativa_id', $uo->id)
            ->exists();
    }

    public function tieneAccesoGestionA(UnidadOrganizativa $uo): bool
    {
        $idsUoUsuario = $this->adscripcionesVigentes()
            ->pluck('unidad_organizativa_id')
            ->toArray();

        if (in_array($uo->id, $idsUoUsuario, true)) {
            return true;
        }

        foreach ($idsUoUsuario as $idUoUsuario) {
            /** @var UnidadOrganizativa|null $uoUsuario */
            $uoUsuario = UnidadOrganizativa::find($idUoUsuario);
            // Una UO pendiente de aprobar por un cambio del organigrama aún no cuenta (§2.8)
            if ($uoUsuario && $uo->isDescendantOf($uoUsuario) && in_array($uo->id, $this->uoSubtreeIds(), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * UO del ámbito del usuario: jerarquía orgánica y funcional (RN-13).
     *
     * Delega en AmbitoUsuario, único punto de cálculo del ámbito.
     *
     * @return array<int>
     */
    public function uoSubtreeIds(): array
    {
        return app(AmbitoUsuario::class)->uoIds($this);
    }

    public function tieneAccesoConsultaA(UnidadOrganizativa $uo): bool
    {
        return true;
    }
}
