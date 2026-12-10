<?php

namespace Modules\Encuestas\Models;

use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Encuestas\Enums\TipoPregunta;

/**
 * Pregunta de una versión. El código se mantiene entre versiones si mide lo mismo (RN-03).
 *
 * @property int $id
 * @property int $encuesta_version_id
 * @property string $codigo
 * @property int $orden
 * @property TipoPregunta $tipo
 * @property string $texto
 * @property string|null $ayuda
 * @property list<array{valor: string, etiqueta: string}>|null $opciones Solo en `opcion_unica`.
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read EncuestaVersion $version
 */
class EncuestaPregunta extends Model
{
    use Versionable;

    protected $table = 'encuesta_preguntas';

    /** @var list<string> */
    protected $fillable = ['encuesta_version_id', 'codigo', 'orden', 'tipo', 'texto', 'ayuda', 'opciones'];

    /** @var array<string, string> */
    protected $casts = [
        'orden' => 'integer',
        'tipo' => TipoPregunta::class,
        'opciones' => 'array',
    ];

    /** @return BelongsTo<EncuestaVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(EncuestaVersion::class, 'encuesta_version_id');
    }
}
