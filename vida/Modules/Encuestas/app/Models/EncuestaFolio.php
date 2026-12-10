<?php

namespace Modules\Encuestas\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Centro\Models\Centro;
use Modules\Encuestas\Enums\EstadoFolio;

/**
 * Folio de una hoja impresa. Sin auditoría ni versiones: el paso a «grabado» no deja rastro de
 * quién ni cuándo (RN-05); la anulación se registra a mano en FolioService. No guarda versión,
 * contexto ni marcas de tiempo, y la respuesta no apunta al folio (§5.1 del diseño).
 *
 * @property int $id
 * @property string $codigo Normalizado, sin guiones (FolioGenerator).
 * @property int $centro_id
 * @property Carbon $periodo_impresion Día 1 del mes.
 * @property EstadoFolio $estado
 * @property Carbon|null $periodo_grabacion Día 1 del mes.
 * @property string|null $motivo_anulacion
 * @property int|null $anulado_por_id
 * @property-read Centro $centro
 */
class EncuestaFolio extends Model
{
    public $timestamps = false;

    protected $table = 'encuesta_folios';

    /** @var list<string> */
    protected $fillable = ['codigo', 'centro_id', 'periodo_impresion', 'estado', 'periodo_grabacion', 'motivo_anulacion', 'anulado_por_id'];

    /** @var array<string, string> */
    protected $casts = [
        'periodo_impresion' => 'date',
        'periodo_grabacion' => 'date',
        'estado' => EstadoFolio::class,
    ];

    /** @return BelongsTo<Centro, $this> */
    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    /** @return BelongsTo<User, $this> */
    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por_id');
    }
}
