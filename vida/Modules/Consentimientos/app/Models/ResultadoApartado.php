<?php

namespace Modules\Consentimientos\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Consentimientos\Models\Concerns\DeConsentimientoPendiente;

/**
 * «Sí, otorgo» / «No otorgo» de un apartado (o del documento entero, sin apartado).
 *
 * @property int $id
 * @property int $consentimiento_id
 * @property int|null $apartado_id
 * @property bool $otorgado
 * @property-read ApartadoConsentimiento|null $apartado
 */
class ResultadoApartado extends Model
{
    use Auditable, DeConsentimientoPendiente {
        DeConsentimientoPendiente::getCiudadanoId insteadof Auditable;
    }

    protected $table = 'consentimiento_resultados';

    protected $fillable = ['consentimiento_id', 'apartado_id', 'otorgado'];

    protected $casts = ['otorgado' => 'boolean'];

    /** @return BelongsTo<ApartadoConsentimiento, $this> */
    public function apartado(): BelongsTo
    {
        return $this->belongsTo(ApartadoConsentimiento::class, 'apartado_id');
    }
}
