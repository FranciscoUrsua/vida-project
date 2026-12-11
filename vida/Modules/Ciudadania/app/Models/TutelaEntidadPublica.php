<?php

namespace Modules\Ciudadania\Models;

use App\Models\Ciudadano;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Documentos\Models\Documento;

/**
 * Tutela de una persona por una entidad pública (docs/modulo-consentimientos.md §5). Mientras está
 * vigente sustituye a los titulares de la patria potestad. Una sola vigente por persona (índice
 * parcial); cerrarla la deja sin efecto desde su fecha de fin.
 *
 * @property int $id
 * @property int $ciudadano_id
 * @property string $organo
 * @property Carbon $fecha_inicio
 * @property Carbon|null $fecha_fin
 * @property int|null $documento_id
 * @property string|null $observaciones Cifrado
 */
class TutelaEntidadPublica extends Model
{
    use Auditable;

    protected $table = 'tutelas_entidad_publica';

    protected $fillable = [
        'ciudadano_id',
        'organo',
        'fecha_inicio',
        'fecha_fin',
        'documento_id',
        'observaciones',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'observaciones' => 'encrypted',
    ];

    /** @return BelongsTo<Ciudadano, $this> */
    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(Ciudadano::class, 'ciudadano_id');
    }

    /** @return BelongsTo<Documento, $this> */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class, 'documento_id');
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeVigentesEn(Builder $query, Carbon $fecha): Builder
    {
        $dia = $fecha->toDateString();

        return $query->whereDate('fecha_inicio', '<=', $dia)
            ->where(fn (Builder $q) => $q->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>', $dia));
    }

    public function getCiudadanoId(): ?int
    {
        return $this->ciudadano_id;
    }
}
