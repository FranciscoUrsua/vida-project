<?php

namespace Modules\Requisitos\Models;

use App\Models\Ciudadano;
use App\Models\User;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use LogicException;
use Modules\Requisitos\Enums\AccionRequisito;

/**
 * Justificación de un requisito salvable no cumplido, vinculada a lo que se creó con ella
 * (inscripción, cita…). De solo inserción: el modelo lo impide y un trigger de la BD también.
 *
 * @property int $id
 * @property int $requisito_accion_id
 * @property AccionRequisito $accion
 * @property int $ciudadano_id
 * @property string|null $sujeto_type
 * @property int|null $sujeto_id
 * @property string $texto Cifrado
 * @property int $usuario_id
 * @property int $centro_id
 * @property Carbon $created_at
 */
class RequisitoJustificacion extends Model
{
    use Auditable;

    public const UPDATED_AT = null;

    protected $table = 'requisito_justificaciones';

    protected $fillable = [
        'requisito_accion_id',
        'accion',
        'ciudadano_id',
        'sujeto_type',
        'sujeto_id',
        'texto',
        'usuario_id',
        'centro_id',
    ];

    protected $casts = [
        'accion' => AccionRequisito::class,
        'texto' => 'encrypted',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Una justificación no se modifica.'));
        static::deleting(fn () => throw new LogicException('Una justificación no se borra.'));
    }

    /** @return BelongsTo<RequisitoAccion, $this> */
    public function requisito(): BelongsTo
    {
        return $this->belongsTo(RequisitoAccion::class, 'requisito_accion_id');
    }

    /** @return BelongsTo<Ciudadano, $this> */
    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(Ciudadano::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function sujeto(): MorphTo
    {
        return $this->morphTo();
    }

    public function getCiudadanoId(): ?int
    {
        return $this->ciudadano_id;
    }
}
