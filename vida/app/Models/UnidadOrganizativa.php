<?php

namespace App\Models;

use App\Traits\Versionable;
use Database\Factories\UnidadOrganizativaFactory;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\Centro\Models\Centro;
use Modules\Usuarios\Services\AmpliacionOrganigramaService;
use Staudenmeir\LaravelAdjacencyList\Eloquent\HasRecursiveRelationships;

/**
 * @use HasFactory<UnidadOrganizativaFactory>
 *
 * Modelo de Unidad Organizativa (UO).
 *
 * Representa un nodo en la jerarquía organizativa del ayuntamiento:
 * puede ser el propio ayuntamiento (raíz), un Área de Gobierno,
 * una Dirección General, un Departamento, un Centro, etc.
 *
 * La jerarquía es una Adjacency List (parent_id auto-referencial).
 * Las consultas de ancestros y descendientes se ejecutan mediante
 * CTEs recursivas nativas de PostgreSQL, gestionadas por el paquete
 * staudenmeir/laravel-adjacency-list.
 *
 * El tipo de UO es una referencia blanda al catálogo configurable
 * `tipos_unidad_organizativa`, evitando enums cerrados (principio 4.12).
 *
 * La UO de un centro es instrumental y no tiene UO hijas (RN-14 de
 * docs/modulo-tipo-centro.md): equipos o zonas dentro de un centro serían otra entidad.
 *
 * @property int $id
 * @property string $nombre
 * @property string|null $nombre_corto
 * @property string $tipo
 * @property int|null $parent_id
 * @property bool $activa
 * @property string|null $plan_nombre_completo
 * @property string|null $plan_nombre_corto
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 */
class UnidadOrganizativa extends Model
{
    /** @use HasFactory<UnidadOrganizativaFactory> */
    use HasFactory;

    use HasRecursiveRelationships;
    use SoftDeletes;
    use Versionable;

    protected $table = 'unidades_organizativas';

    protected $fillable = [
        'nombre',
        'nombre_corto',
        'tipo',
        'parent_id',
        'activa',
        'vigente_desde',
        'vigente_hasta',
        'plan_nombre_completo',
        'plan_nombre_corto',
    ];

    protected $casts = [
        'activa' => 'boolean',
        'vigente_desde' => 'date',
        'vigente_hasta' => 'date',
    ];

    /**
     * Impide colgar una UO de la UO de un centro (RN-14).
     *
     * @throws DomainException
     */
    protected static function booted(): void
    {
        static::saving(function (self $uo): void {
            if ($uo->vigente_desde !== null && $uo->vigente_hasta !== null && $uo->vigente_hasta->lte($uo->vigente_desde)) {
                throw new DomainException('La fecha hasta de la UO debe ser posterior a la fecha desde.');
            }

            if ($uo->isDirty('parent_id') && $uo->parent_id !== null
                && $uo->exists && $uo->descendantsAndSelf()->whereKey($uo->parent_id)->exists()) {
                throw new DomainException('La UO no puede depender de sí misma ni de una de sus descendientes.');
            }

            if ($uo->parent_id !== null && $uo->isDirty('parent_id')
                && Centro::where('unidad_organizativa_id', $uo->parent_id)->exists()) {
                throw new DomainException('La UO de un centro no puede tener UO hijas (RN-14).');
            }
        });
    }

    /**
     * Moverla puede ampliar el ámbito de usuarios con roles de aprobación previa: esa ampliación
     * queda pendiente en la misma transacción (Usuarios y permisos §2.8).
     *
     * @param array<string, mixed> $options
     */
    public function save(array $options = []): bool
    {
        $guardar = fn (): bool => parent::save($options);

        return $this->exists && $this->isDirty('parent_id')
            ? app(AmpliacionOrganigramaService::class)->mover($this, $guardar)
            : $guardar();
    }

    /**
     * @return BelongsTo<UnidadOrganizativa, $this>
     */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(UnidadOrganizativa::class, 'parent_id');
    }

    /**
     * @return HasMany<UnidadOrganizativa, $this>
     */
    public function hijas(): HasMany
    {
        return $this->hasMany(UnidadOrganizativa::class, 'parent_id');
    }

    /**
     * @return HasMany<UsuarioUo, $this>
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(UsuarioUo::class, 'unidad_organizativa_id');
    }

    /**
     * Centros activos que dependen de esta UO, por la jerarquía orgánica (su UO
     * desciende de esta), por la funcional (su tipo tiene la UO funcional en este
     * subárbol) o por ambas (RN-13). Para analítica y listados.
     *
     * @param string $jerarquia 'organica' | 'funcional' | 'ambas'.
     *
     * @return Collection<int, Centro>
     */
    public function centrosDependientes(string $jerarquia = 'ambas'): Collection
    {
        $subarbol = $this->descendantsAndSelf()->pluck('id');

        return Centro::query()
            ->where('activo', true)
            ->where(function (Builder $q) use ($jerarquia, $subarbol): void {
                if ($jerarquia !== 'funcional') {
                    $q->orWhereIn('unidad_organizativa_id', $subarbol);
                }
                if ($jerarquia !== 'organica') {
                    $q->orWhereHas('tipoCentro', fn (Builder $t) => $t->whereIn('unidad_organizativa_id', $subarbol));
                }
            })
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Si esta UO desciende orgánicamente de la indicada.
     *
     * @param UnidadOrganizativa $ancestor UO antecesora candidata.
     */
    public function isDescendantOf(UnidadOrganizativa $ancestor): bool
    {
        return $this->ancestors()->where('id', $ancestor->id)->exists();
    }

    public function getPlanNombreCompletoAttribute(): string
    {
        return $this->attributes['plan_nombre_completo'] ?? 'Plan de intervención';
    }

    public function getPlanNombreCortoAttribute(): string
    {
        return $this->attributes['plan_nombre_corto'] ?? 'Plan';
    }

    /**
     * @param Builder<UnidadOrganizativa> $consulta
     *
     * @return Builder<UnidadOrganizativa>
     */
    public function scopeActivas(Builder $consulta): Builder
    {
        return $consulta->where('activa', true);
    }

    /**
     * @param Builder<UnidadOrganizativa> $consulta
     *
     * @return Builder<UnidadOrganizativa>
     */
    public function scopeRaiz(Builder $consulta): Builder
    {
        return $consulta->whereNull('parent_id');
    }
}
