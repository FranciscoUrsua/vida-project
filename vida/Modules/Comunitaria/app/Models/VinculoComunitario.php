<?php

namespace Modules\Comunitaria\Models;

use App\Contracts\AuditableModel;
use App\Models\User;
use App\Traits\Auditable;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Modules\Centro\Models\Centro;

/**
 * Relación de un centro con un espacio o una entidad del directorio (§2.4 del diseño). Las
 * reuniones y actividades del centro solo enlazan espacios o entidades con vínculo activo
 * (RN-03); hay como mucho uno activo por centro y vinculable (índice parcial). No se borra: se
 * da de baja, y no mientras tenga reuniones o sesiones futuras programadas.
 *
 * @property int $id
 * @property int $centro_id
 * @property string $vinculable_type
 * @property int $vinculable_id
 * @property string|null $rol_centro Catálogo comunitaria.rol_centro; solo en espacios
 * @property int|null $referente_usuario_id
 * @property int|null $desplazamiento_ida_min Propio del vínculo; null usa el del centro
 * @property int|null $desplazamiento_vuelta_min
 * @property Carbon $desde
 * @property Carbon|null $hasta
 * @property bool $activo
 * @property string|null $motivo_baja
 * @property string|null $observaciones
 * @property-read Centro $centro
 * @property-read EspacioComunitario|EntidadComunitaria $vinculable
 */
class VinculoComunitario extends Model implements AuditableModel
{
    use Auditable;
    use Versionable;

    protected $table = 'vinculos_comunitarios';

    protected $guarded = ['id'];

    protected $casts = [
        'activo' => 'boolean',
        'desde' => 'date',
        'hasta' => 'date',
        'desplazamiento_ida_min' => 'integer',
        'desplazamiento_vuelta_min' => 'integer',
    ];

    /**
     * Centro del vínculo.
     *
     * @return BelongsTo<Centro, $this>
     */
    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    /**
     * Espacio o entidad vinculado.
     *
     * @return MorphTo<Model, $this>
     */
    public function vinculable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Profesional referente del centro.
     *
     * @return BelongsTo<User, $this>
     */
    public function referente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referente_usuario_id');
    }

    /**
     * Reuniones comunitarias hechas por este vínculo.
     *
     * @return HasMany<ReunionComunitaria, $this>
     */
    public function reuniones(): HasMany
    {
        return $this->hasMany(ReunionComunitaria::class, 'vinculo_comunitario_id');
    }

    /**
     * Actividades comunitarias organizadas con este vínculo.
     *
     * @return BelongsToMany<ActividadComunitaria, $this>
     */
    public function actividades(): BelongsToMany
    {
        return $this->belongsToMany(ActividadComunitaria::class, 'actividad_comunitaria_vinculo', 'vinculo_comunitario_id', 'actividad_comunitaria_id');
    }

    /**
     * Si el vinculable es un espacio comunitario (solo entonces admite rol del centro).
     *
     * @return bool
     */
    public function esDeEspacio(): bool
    {
        return $this->vinculable_type === (new EspacioComunitario)->getMorphClass();
    }

    /**
     * Solo los activos.
     *
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * Los de un centro.
     *
     * @param Builder<self> $query
     * @param int $centroId
     *
     * @return Builder<self>
     */
    public function scopeDelCentro(Builder $query, int $centroId): Builder
    {
        return $query->where('centro_id', $centroId);
    }
}
