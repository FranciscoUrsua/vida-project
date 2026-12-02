<?php

namespace Modules\Comunitaria\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Models\VinculoComunitario;

/**
 * Lo común a los espacios y las entidades del directorio comunitario: sus contactos, sus
 * vínculos con los centros y el filtro de activos.
 */
trait EsDelDirectorio
{
    /**
     * Personas de contacto (activas y de baja).
     *
     * @return MorphMany<ContactoComunitario, $this>
     */
    public function contactos(): MorphMany
    {
        return $this->morphMany(ContactoComunitario::class, 'contactable');
    }

    /**
     * Personas de contacto activas, la referencia primero.
     *
     * @return MorphMany<ContactoComunitario, $this>
     */
    public function contactosActivos(): MorphMany
    {
        return $this->contactos()->where('activo', true)->orderByDesc('es_referencia')->orderBy('nombre');
    }

    /** Contacto de referencia activo, si lo hay. */
    public function contactoReferencia(): ?ContactoComunitario
    {
        return $this->contactos()->where('activo', true)->where('es_referencia', true)->first();
    }

    /** @return MorphMany<VinculoComunitario, $this> */
    public function vinculos(): MorphMany
    {
        return $this->morphMany(VinculoComunitario::class, 'vinculable');
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
