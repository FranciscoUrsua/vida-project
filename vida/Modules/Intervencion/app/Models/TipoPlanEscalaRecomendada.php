<?php

namespace Modules\Intervencion\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Escalas\Models\TipoEscala;

/**
 * Escala que recomienda un tipo de plan (RN-PFE-06). Solo escalas activas al añadirlas; una
 * desactivada después sigue en la configuración y deja de ofrecerse en los planes.
 *
 * @property int $id
 * @property int $tipo_plan_id
 * @property int $tipo_escala_id
 * @property int $orden
 * @property-read TipoPlan $tipoPlan
 * @property-read TipoEscala $tipoEscala
 */
class TipoPlanEscalaRecomendada extends Model
{
    use Auditable;

    protected $table = 'tipo_plan_escalas_recomendadas';

    protected $fillable = ['tipo_plan_id', 'tipo_escala_id', 'orden'];

    protected $casts = ['orden' => 'integer'];

    protected static function booted(): void
    {
        static::saving(function (self $recomendacion): void {
            if (! $recomendacion->isDirty('tipo_escala_id')) {
                return;
            }

            if (! TipoEscala::whereKey($recomendacion->tipo_escala_id)->where('activa', true)->exists()) {
                throw new \DomainException('Un tipo de plan solo recomienda escalas activas.');
            }
        });
    }

    /** @return BelongsTo<TipoPlan, $this> */
    public function tipoPlan(): BelongsTo
    {
        return $this->belongsTo(TipoPlan::class);
    }

    /** @return BelongsTo<TipoEscala, $this> */
    public function tipoEscala(): BelongsTo
    {
        return $this->belongsTo(TipoEscala::class);
    }
}
