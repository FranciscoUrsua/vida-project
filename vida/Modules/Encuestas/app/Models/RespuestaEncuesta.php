<?php

namespace Modules\Encuestas\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\QuienResponde;
use Modules\Encuestas\Models\Concerns\SoloInsercion;

/**
 * Respuesta anónima (RN-05): sin usuario, persona, folio ni marcas de tiempo; solo año y mes. Fuera
 * de la auditoría y de `versiones`. Solo la escribe GrabacionService y nadie la ve en la interfaz.
 *
 * @property string $id UUID v4.
 * @property int $encuesta_version_id
 * @property int $centro_id
 * @property CanalEncuesta $canal
 * @property QuienResponde $responde
 * @property int|null $prestacion_id
 * @property int|null $actividad_id
 * @property Carbon $periodo Día 1 del mes.
 * @property-read Collection<int, RespuestaEncuestaItem> $items
 */
class RespuestaEncuesta extends Model
{
    use SoloInsercion;

    protected $table = 'encuesta_respuestas';

    /** @var list<string> */
    protected $fillable = ['encuesta_version_id', 'centro_id', 'canal', 'responde', 'prestacion_id', 'actividad_id', 'periodo'];

    /** @var array<string, string> */
    protected $casts = [
        'canal' => CanalEncuesta::class,
        'responde' => QuienResponde::class,
        'periodo' => 'date',
    ];

    /** @return HasMany<RespuestaEncuestaItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(RespuestaEncuestaItem::class, 'encuesta_respuesta_id');
    }
}
