<?php

namespace Modules\Encuestas\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Registro de una impresión: quién, cuántas hojas y cuándo (§6 del diseño). No guarda los códigos
 * de folio impresos. Es en sí un registro de actividad: sin auditoría ni versiones.
 *
 * @property int $id
 * @property int $centro_id
 * @property int $usuario_id
 * @property int $cantidad
 * @property int|null $prestacion_id
 * @property int|null $actividad_id
 * @property Carbon $created_at
 */
class ImpresionEncuesta extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'encuesta_impresiones';

    /** @var list<string> */
    protected $fillable = ['centro_id', 'usuario_id', 'cantidad', 'prestacion_id', 'actividad_id'];

    /** @var array<string, string> */
    protected $casts = [
        'cantidad' => 'integer',
    ];

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
