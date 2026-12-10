<?php

namespace Modules\Encuestas\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Encuestas\Models\Concerns\SoloInsercion;

/**
 * Valor de una pregunta en una respuesta: escala, opción o NS/NC, uno solo (check de la BD). Hay
 * uno por pregunta de la versión, también las no contestadas (RN-10).
 *
 * @property string $id UUID v4.
 * @property string $encuesta_respuesta_id
 * @property int $encuesta_pregunta_id
 * @property string $codigo Copia del código de la pregunta.
 * @property int|null $valor_escala
 * @property string|null $valor_opcion
 * @property bool $nsnc
 */
class RespuestaEncuestaItem extends Model
{
    use SoloInsercion;

    protected $table = 'encuesta_respuesta_items';

    /** @var list<string> */
    protected $fillable = ['encuesta_respuesta_id', 'encuesta_pregunta_id', 'codigo', 'valor_escala', 'valor_opcion', 'nsnc'];

    /** @var array<string, string> */
    protected $casts = [
        'valor_escala' => 'integer',
        'nsnc' => 'boolean',
    ];
}
