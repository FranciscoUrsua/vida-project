<?php

namespace Modules\Centro\Models;

use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Colección de plazas de un centro.
 *
 * Agrupa plazas del mismo tipo y modo de acceso.
 * Una colección puede tener varios espacios, cada uno con varias plazas.
 *
 * tipo_plaza:  pernocta | dia
 * modo_acceso: libre | prescripcion_directa | prescripcion_lista_espera
 *
 * @property int $id
 * @property int $centro_id
 * @property string $nombre
 * @property string $tipo_plaza
 * @property string $modo_acceso
 * @property int $capacidad
 * @property bool $activa
 * @property bool $criterio_territorial
 * @property string|null $notas
 */
class ColeccionPlazas extends Model
{
    use SoftDeletes;
    use Versionable;

    protected $table = 'colecciones_plazas';

    protected $fillable = [
        'centro_id',
        'nombre',
        'tipo_plaza',
        'modo_acceso',
        'criterio_territorial',
        'capacidad',
        'activa',
        'fecha_alta',
        'fecha_baja',
        'notas',
    ];

    protected $casts = [
        'capacidad' => 'integer',
        'activa' => 'boolean',
        'criterio_territorial' => 'boolean',
        'fecha_alta' => 'date',
        'fecha_baja' => 'date',
    ];

    // -------------------------------------------------------------------------
    // Relaciones
    // -------------------------------------------------------------------------

    /** @return BelongsTo<Centro, $this> */
    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class, 'centro_id');
    }

    /** @return HasMany<Espacio, $this> */
    public function espacios(): HasMany
    {
        return $this->hasMany(Espacio::class, 'coleccion_plazas_id');
    }

    /** @return HasManyThrough<Plaza, Espacio, $this> */
    public function plazas(): HasManyThrough
    {
        return $this->hasManyThrough(Plaza::class, Espacio::class, 'coleccion_plazas_id', 'espacio_id');
    }

    /** @return HasMany<Prescripcion, $this> */
    public function prescripciones(): HasMany
    {
        return $this->hasMany(Prescripcion::class, 'destino_id')
            ->where('tipo_destino', 'coleccion_plazas');
    }

    /** @return HasOne<ListaEspera, $this> */
    public function listaEspera(): HasOne
    {
        return $this->hasOne(ListaEspera::class, 'coleccion_plazas_id');
    }

    // -------------------------------------------------------------------------
    // Accesores y métodos de disponibilidad
    // -------------------------------------------------------------------------

    /**
     * Número de plazas con estado 'libre' en esta colección.
     * Devuelve 0 si la colección está inactiva.
     */
    public function plazasDisponibles(): int
    {
        if (! $this->activa) {
            return 0;
        }

        return $this->plazas()->where('estado', 'libre')->count();
    }

    /**
     * @deprecated Usar plazasDisponibles(). Se mantiene como alias para compatibilidad.
     */
    public function getPlazasDisponiblesAttribute(): int
    {
        return $this->plazasDisponibles();
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * @param Builder<static> $query
     *
     * @return Builder<static>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }
}
