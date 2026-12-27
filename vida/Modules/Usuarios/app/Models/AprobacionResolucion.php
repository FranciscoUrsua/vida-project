<?php

namespace Modules\Usuarios\Models;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Lo que decidió un resolutor sobre una UO de una revisión.
 *
 * @property int $id
 * @property int $revision_id
 * @property int|null $unidad_organizativa_id
 * @property int $resolutor_id
 * @property string $base
 * @property bool $aprobada
 * @property string|null $motivo
 * @property Carbon $created_at
 */
class AprobacionResolucion extends Model
{
    public const UPDATED_AT = null;

    /** Aprobador de una UO superior común: resuelve todo el ámbito de una vez. */
    public const CONJUNTO = 'conjunto';

    /** Supervisor competente de cada centro, cuando no hay superior común. */
    public const CENTRO = 'centro';

    /** `adm_sistema`, solo donde no hay aprobador ordinario. */
    public const RESPALDO = 'respaldo';

    protected $table = 'aprobacion_resoluciones';

    /** @var list<string> */
    protected $fillable = ['unidad_organizativa_id', 'resolutor_id', 'base', 'aprobada', 'motivo'];

    /** @var array<string, string> */
    protected $casts = ['aprobada' => 'boolean'];

    protected static function booted(): void
    {
        $inmutable = fn () => throw new LogicException('Las resoluciones no se modifican ni se borran.');
        static::updating($inmutable);
        static::deleting($inmutable);
    }

    /** @return BelongsTo<User, $this> */
    public function resolutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolutor_id');
    }

    /** @return BelongsTo<UnidadOrganizativa, $this> */
    public function unidadOrganizativa(): BelongsTo
    {
        return $this->belongsTo(UnidadOrganizativa::class, 'unidad_organizativa_id');
    }
}
