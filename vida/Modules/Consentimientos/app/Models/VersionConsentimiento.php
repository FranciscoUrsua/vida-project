<?php

namespace Modules\Consentimientos\Models;

use App\Models\User;
use App\Traits\Auditable;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;
use Modules\Consentimientos\Enums\EstadoVersion;

/**
 * Versión del texto de un tipo (RN-02). Nace en borrador y se publica una vez; publicada, solo puede
 * retirarse; retirada, no cambia. `validada` se fija al publicar y no se cambia después (RN-18): para
 * validar un texto se publica una versión nueva. Una publicada por tipo (índice único parcial).
 *
 * @property int $id
 * @property int $tipo_consentimiento_id
 * @property int $numero
 * @property string $texto
 * @property EstadoVersion $estado
 * @property bool $validada
 * @property bool $exige_renovar
 * @property Carbon|null $publicada_at
 * @property int|null $publicada_por_id
 * @property Carbon|null $retirada_at
 * @property int|null $creada_por_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read TipoConsentimiento $tipo
 * @property-read Collection<int, ApartadoConsentimiento> $apartados
 */
class VersionConsentimiento extends Model
{
    use Auditable;
    use Versionable;

    /** Lo único que cambia al retirar una versión publicada. */
    private const CAMPOS_RETIRADA = ['estado', 'retirada_at', 'updated_at'];

    protected $table = 'consentimiento_versiones';

    protected $fillable = [
        'tipo_consentimiento_id',
        'texto',
        'estado',
        'validada',
        'exige_renovar',
        'publicada_at',
        'publicada_por_id',
        'retirada_at',
        'creada_por_id',
    ];

    protected $casts = [
        'numero' => 'integer',
        'estado' => EstadoVersion::class,
        'validada' => 'boolean',
        'exige_renovar' => 'boolean',
        'publicada_at' => 'datetime',
        'retirada_at' => 'datetime',
    ];

    protected $attributes = [
        'estado' => 'borrador',
        'validada' => false,
        'exige_renovar' => false,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $version): void {
            if ($version->estado !== EstadoVersion::Borrador) {
                throw new LogicException('Una versión nace en borrador.');
            }
            $version->numero = (int) static::where('tipo_consentimiento_id', $version->tipo_consentimiento_id)->max('numero') + 1;
        });

        static::updating(function (self $version): void {
            $antes = EstadoVersion::from($version->getRawOriginal('estado'));

            $permitido = match ($antes) {
                EstadoVersion::Borrador => $version->estado !== EstadoVersion::Retirada,
                EstadoVersion::Publicada => $version->estado === EstadoVersion::Retirada
                    && array_diff(array_keys($version->getDirty()), self::CAMPOS_RETIRADA) === [],
                EstadoVersion::Retirada => false,
            };

            if (! $permitido) {
                throw new LogicException("La versión {$version->numero} está {$antes->etiqueta()}: no se modifica.");
            }
        });

        static::deleting(function (self $version): void {
            if ($version->getRawOriginal('estado') !== EstadoVersion::Borrador->value) {
                throw new LogicException('Solo se borra una versión en borrador.');
            }
        });
    }

    /** @return BelongsTo<TipoConsentimiento, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoConsentimiento::class, 'tipo_consentimiento_id');
    }

    /** @return HasMany<ApartadoConsentimiento, $this> */
    public function apartados(): HasMany
    {
        return $this->hasMany(ApartadoConsentimiento::class, 'version_id')->orderBy('orden')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function publicadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publicada_por_id');
    }

    public function esBorrador(): bool
    {
        return $this->estado === EstadoVersion::Borrador;
    }

    /** Publicada sin validar: se usa, con la marca BORRADOR en el PDF y en pantalla (RN-18). */
    public function esBorradorVisible(): bool
    {
        return $this->estado === EstadoVersion::Publicada && ! $this->validada;
    }

    public function getCiudadanoId(): ?int
    {
        return null;
    }
}
