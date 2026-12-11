<?php

namespace Modules\Consentimientos\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;

/**
 * Vía alternativa admitida por un tipo (§4.3). El otorgante lo fija la vía, no quien la configura.
 *
 * @property int $id
 * @property int $tipo_consentimiento_id
 * @property ViaAlternativa $via
 * @property RolOtorgante|null $otorgante
 * @property-read TipoConsentimiento $tipo
 */
class ViaOtorgamiento extends Model
{
    use Auditable;

    protected $table = 'consentimiento_vias';

    protected $fillable = ['tipo_consentimiento_id', 'via'];

    protected $casts = [
        'via' => ViaAlternativa::class,
        'otorgante' => RolOtorgante::class,
    ];

    protected static function booted(): void
    {
        static::saving(function (self $via): void {
            $via->otorgante = $via->via->otorgante();
        });
    }

    /** @return BelongsTo<TipoConsentimiento, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoConsentimiento::class, 'tipo_consentimiento_id');
    }

    public function getCiudadanoId(): ?int
    {
        return null;
    }
}
