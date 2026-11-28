<?php

namespace Modules\Ciudadania\Models;

use App\Models\Ciudadano;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Ciudadania\Services\NormalizadorCiudadano;

/**
 * Documento de identidad de un ciudadano.
 *
 * Un ciudadano puede tener múltiples documentos a lo largo del tiempo.
 * El campo `valor` está cifrado; `valor_hash` permite búsqueda sin descifrar.
 *
 * @property int $id
 * @property int $ciudadano_id
 * @property string $tipo
 * @property string $valor Cifrado
 * @property string $valor_hash SHA-256 de la forma canónica en minúsculas (hashDe())
 * @property string $fecha_inicio
 * @property string|null $fecha_fin
 * @property bool $verificado
 * @property string $fuente
 * @property string|null $observaciones
 */
class CiudadanoIdentificador extends Model
{
    use Auditable;

    /** @var string */
    protected $table = 'ciudadano_identificadores';

    /** @var list<string> */
    protected $fillable = [
        'ciudadano_id',
        'tipo',
        'valor',
        'valor_hash',
        'fecha_inicio',
        'fecha_fin',
        'verificado',
        'fuente',
        'observaciones',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'valor' => 'encrypted',
        'verificado' => 'boolean',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    /** Tipo del identificador NI-HSU-CM (número de historia de servicios sociales de la CM). */
    public const TIPO_NI_HSU_CM = 'ni_hsu_cm';

    /**
     * Hash con el que se guarda y se busca un identificador sin descifrarlo.
     *
     * Único cálculo de `valor_hash`: lo usan el modelo al guardar y todas las búsquedas.
     * Calcula sobre la forma canónica (L4: `NormalizadorCiudadano::documentoCanonico()`) en
     * minúsculas, así que `X-1234567-L`, `x1234567l` y `X1234567L` dan el mismo hash. Para un
     * valor ya canónico coincide con el cálculo anterior (solo minúsculas).
     *
     * @param string $valor Valor del identificador, tal como se escribe o se guarda.
     *
     * @return string
     */
    public static function hashDe(string $valor): string
    {
        return hash('sha256', strtolower(NormalizadorCiudadano::documentoCanonico($valor)));
    }

    /**
     * Guarda el valor en su forma canónica (L4) y calcula `valor_hash` al crear o al cambiar el valor.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (! empty($model->valor)) {
                $model->valor = NormalizadorCiudadano::documentoCanonico($model->valor);
                $model->valor_hash = self::hashDe($model->valor);
            }
        });

        static::updating(function (self $model): void {
            if ($model->isDirty('valor') && ! empty($model->valor)) {
                $model->valor = NormalizadorCiudadano::documentoCanonico($model->valor);
                $model->valor_hash = self::hashDe($model->valor);
            }
        });
    }

    /**
     * ID del ciudadano titular del documento.
     */
    public function getCiudadanoId(): ?int
    {
        return $this->ciudadano_id;
    }

    /**
     * Ciudadano titular del identificador.
     *
     * @return BelongsTo<Ciudadano, $this>
     */
    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(Ciudadano::class);
    }
}
