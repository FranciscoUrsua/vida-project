<?php

namespace Modules\Usuarios\Models;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Cada formulación de una solicitud con aprobación previa. Solo vale la última; las anteriores se
 * conservan con sus resoluciones, que no se reutilizan (DS-2026-12-27-04).
 *
 * @property int $id
 * @property int $numero
 * @property int|null $autor_id
 * @property int|null $uo_origen_id
 * @property list<int> $ambito
 * @property string|null $motivo
 * @property Carbon $created_at
 */
class AprobacionRevision extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'aprobacion_revisiones';

    /** @var list<string> */
    protected $fillable = ['numero', 'autor_id', 'uo_origen_id', 'ambito', 'motivo'];

    /** @var array<string, string> */
    protected $casts = ['ambito' => 'array'];

    protected static function booted(): void
    {
        $inmutable = fn () => throw new LogicException('Las revisiones de una solicitud no se modifican ni se borran.');
        static::updating($inmutable);
        static::deleting($inmutable);
    }

    /** @return MorphTo<Model, $this> */
    public function solicitud(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return HasMany<AprobacionResolucion, $this> */
    public function resoluciones(): HasMany
    {
        return $this->hasMany(AprobacionResolucion::class, 'revision_id')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }

    /** @return BelongsTo<UnidadOrganizativa, $this> */
    public function uoOrigen(): BelongsTo
    {
        return $this->belongsTo(UnidadOrganizativa::class, 'uo_origen_id');
    }

    public function denegacion(): ?AprobacionResolucion
    {
        return $this->resoluciones->firstWhere('aprobada', false);
    }
}
