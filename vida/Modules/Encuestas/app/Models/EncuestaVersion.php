<?php

namespace Modules\Encuestas\Models;

use App\Models\User;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Encuestas\Enums\EstadoVersion;

/**
 * Versión de la encuesta única y global (RN-01 y RN-02). Solo se escribe desde VersionService: una
 * versión publicada o retirada no cambia.
 *
 * @property int $id
 * @property int $numero
 * @property EstadoVersion $estado
 * @property string|null $notas
 * @property Carbon|null $publicada_en
 * @property int|null $publicada_por_id
 * @property Carbon|null $retirada_en
 * @property int|null $creada_por_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, EncuestaPregunta> $preguntas
 */
class EncuestaVersion extends Model
{
    use Versionable;

    protected $table = 'encuesta_versiones';

    /** @var list<string> */
    protected $fillable = ['numero', 'estado', 'notas', 'publicada_en', 'publicada_por_id', 'retirada_en', 'creada_por_id'];

    /** @var array<string, string> */
    protected $casts = [
        'numero' => 'integer',
        'estado' => EstadoVersion::class,
        'publicada_en' => 'datetime',
        'retirada_en' => 'datetime',
    ];

    /** @return HasMany<EncuestaPregunta, $this> */
    public function preguntas(): HasMany
    {
        return $this->hasMany(EncuestaPregunta::class, 'encuesta_version_id')->orderBy('orden');
    }

    /** @return BelongsTo<User, $this> */
    public function creadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creada_por_id');
    }

    /** @return BelongsTo<User, $this> */
    public function publicadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publicada_por_id');
    }

    /**
     * @param Builder<static> $query
     *
     * @return Builder<static>
     */
    public function scopeVigente(Builder $query): Builder
    {
        return $query->where('estado', EstadoVersion::Publicada->value);
    }
}
