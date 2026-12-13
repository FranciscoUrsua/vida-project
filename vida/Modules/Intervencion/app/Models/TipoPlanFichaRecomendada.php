<?php

namespace Modules\Intervencion\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tipo de ficha de valoración que recomienda un tipo de plan (RN-PFE-06). Solo tipos de uso
 * valoración y, al añadirlos, activos; uno desactivado después sigue en la configuración y
 * deja de ofrecerse en los planes.
 *
 * @property int $id
 * @property int $tipo_plan_id
 * @property int $tipo_ficha_id
 * @property int $orden
 * @property-read TipoPlan $tipoPlan
 * @property-read TipoFicha $tipoFicha
 */
class TipoPlanFichaRecomendada extends Model
{
    use Auditable;

    protected $table = 'tipo_plan_fichas_recomendadas';

    protected $fillable = ['tipo_plan_id', 'tipo_ficha_id', 'orden'];

    protected $casts = ['orden' => 'integer'];

    protected static function booted(): void
    {
        static::saving(function (self $recomendacion): void {
            if (! $recomendacion->isDirty('tipo_ficha_id')) {
                return;
            }

            $tipo = TipoFicha::find($recomendacion->tipo_ficha_id);
            if ($tipo === null || $tipo->uso !== 'valoracion' || ! $tipo->activo) {
                throw new \DomainException('Un tipo de plan solo recomienda tipos de ficha de valoración activos.');
            }
        });
    }

    /** @return BelongsTo<TipoPlan, $this> */
    public function tipoPlan(): BelongsTo
    {
        return $this->belongsTo(TipoPlan::class);
    }

    /** @return BelongsTo<TipoFicha, $this> */
    public function tipoFicha(): BelongsTo
    {
        return $this->belongsTo(TipoFicha::class);
    }
}
