<?php

namespace Modules\Encuestas\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Encuestas\Enums\CanalEncuesta;

/**
 * Recuento de encuestas grabadas por profesional, centro, día y canal (§6 del diseño). Es el único
 * registro de la grabación y no se enlaza con las respuestas. Clave compuesta: se escribe con upsert
 * desde GrabacionService y solo se lee con consultas.
 *
 * @property Carbon $fecha
 * @property int $centro_id
 * @property int $usuario_id
 * @property CanalEncuesta $canal
 * @property int $total
 */
class GrabacionDiaria extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'encuesta_grabaciones_diarias';

    /** @var list<string> */
    protected $fillable = ['fecha', 'centro_id', 'usuario_id', 'canal', 'total'];

    /** @var array<string, string> */
    protected $casts = [
        'fecha' => 'date',
        'canal' => CanalEncuesta::class,
        'total' => 'integer',
    ];

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
