<?php

namespace Modules\Escalas\Models;

use App\Enums\AccionAuditEnum;
use App\Models\HistoriaSocial;
use App\Models\User;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Modules\Escalas\Database\Factories\PaseEscalaFactory;
use Modules\Escalas\Enums\EstadoPase;
use Modules\Intervencion\Models\Derivacion;

/**
 * Aplicación concreta de un instrumento de escala a un ciudadano.
 *
 * Cada pase es independiente e inmutable una vez en estado completado.
 * Los scores (total y por sección) y la interpretación se calculan al cerrar
 * y se persisten; no se recalculan en lectura. Esto garantiza fidelidad histórica
 * aunque el schema del TipoEscala se modifique posteriormente.
 *
 * @property int $id
 * @property int $tipo_escala_id
 * @property int $historia_id
 * @property int $profesional_id
 * @property Carbon $fecha
 * @property array<string, mixed> $respuestas
 * @property int|null $score_total
 * @property array<string, mixed>|null $scores_seccion
 * @property string|null $interpretacion_codigo
 * @property string|null $notas
 * @property array<string, array<string, mixed>|null>|null $interpretaciones_seccion Foto de la interpretación por sección al completar (D8).
 * @property string|null $valoracion_profesional Cifrada. Obligatoria para completar (D9 de las instrucciones).
 * @property EstadoPase $estado
 * @property int|null $ficha_id
 * @property int|null $entrevista_id
 * @property int|null $derivacion_id Encargo profesional desde el que se registra (EA-5).
 */
class PaseEscala extends Model
{
    use Auditable;

    /** @use HasFactory<PaseEscalaFactory> */
    use HasFactory;

    protected $table = 'pases_escala';

    protected $fillable = [
        'tipo_escala_id',
        'historia_id',
        'profesional_id',
        'fecha',
        'respuestas',
        'score_total',
        'scores_seccion',
        'interpretacion_codigo',
        'notas',
        'interpretaciones_seccion',
        'valoracion_profesional',
        'estado',
        'ficha_id',
        'entrevista_id',
        'derivacion_id',
    ];

    protected $casts = [
        'respuestas' => 'array',
        'scores_seccion' => 'array',
        'interpretaciones_seccion' => 'array',
        'valoracion_profesional' => 'encrypted',
        'fecha' => 'date',
        'estado' => EstadoPase::class,
    ];

    /** Longitud mínima de la valoración profesional para completar un pase. */
    public const MIN_VALORACION_PROFESIONAL = 20;

    protected static function booted(): void
    {
        // Ningún pase se completa sin valoración profesional, venga de donde venga
        static::saving(function (self $model) {
            $seCompleta = $model->estado === EstadoPase::Completado
                && (! $model->exists || $model->getOriginal('estado') !== EstadoPase::Completado);

            if ($seCompleta && ! self::valoracionSuficiente($model->valoracion_profesional)) {
                throw new \LogicException('Para completar un pase hace falta la valoración profesional (al menos '.self::MIN_VALORACION_PROFESIONAL.' caracteres).');
            }
        });

        static::updating(function (self $model) {
            if ($model->getOriginal('estado') === EstadoPase::Completado) {
                foreach (['score_total', 'scores_seccion', 'interpretacion_codigo', 'interpretaciones_seccion', 'valoracion_profesional'] as $campo) {
                    if ($model->isDirty($campo)) {
                        throw new \LogicException(
                            "El campo {$campo} es inmutable en un pase completado."
                        );
                    }
                }
            }
        });
    }

    /**
     * Suma los valores de todas las respuestas y calcula los scores por sección.
     * No persiste; llamar a save() después si se desea guardar.
     */
    public function calcularScores(): void
    {
        $total = 0;
        $porSeccion = [];

        foreach ($this->respuestas as $secId => $items) {
            $subtotal = array_sum($items);
            $porSeccion[$secId] = $subtotal;
            $total += $subtotal;
        }

        $this->score_total = $total;
        $this->scores_seccion = $porSeccion;
    }

    /** Si un texto vale como valoración profesional: no vacío y de al menos la longitud mínima. */
    public static function valoracionSuficiente(?string $texto): bool
    {
        return mb_strlen(trim((string) $texto)) >= self::MIN_VALORACION_PROFESIONAL;
    }

    /**
     * Código del rango del total que corresponde a score_total. Sin rango aplicable queda en
     * null con un log; si la escala no tiene rangos del total (solo por sección), null sin log.
     * No persiste.
     */
    public function asignarInterpretacion(): void
    {
        $tipo = $this->tipoEscala;
        $rango = $tipo->rangoTotal((int) $this->score_total);
        $this->interpretacion_codigo = $rango === null ? null : (string) $rango['codigo'];

        if ($rango === null && $tipo->tieneRangosTotal()) {
            Log::warning('PaseEscala: score_total fuera de rango de interpretación', [
                'pase_id' => $this->id,
                'score_total' => $this->score_total,
            ]);
        }
    }

    /** Foto de la interpretación de cada sección con su puntuación (RN-PFE-17). No persiste. */
    public function asignarInterpretacionesSeccion(): void
    {
        $interpretaciones = $this->tipoEscala->interpretarSecciones(array_map('intval', $this->scores_seccion ?? []));
        $this->interpretaciones_seccion = $interpretaciones === [] ? null : $interpretaciones;
    }

    /**
     * @throws \LogicException Si falta respuesta para algún ítem del schema.
     */
    public function completar(): void
    {
        $schema = $this->tipoEscala->schema;
        $faltantes = [];

        foreach ($schema['secciones'] as $seccion) {
            foreach ($seccion['items'] as $item) {
                $secId = $seccion['id'];
                $itemId = $item['id'];

                if (! isset($this->respuestas[$secId][$itemId])) {
                    $faltantes[] = "{$secId}.{$itemId}";
                }
            }
        }

        if (! empty($faltantes)) {
            throw new \LogicException(
                'Faltan respuestas para los siguientes ítems: '.implode(', ', $faltantes)
            );
        }

        $this->calcularScores();
        $this->asignarInterpretacion();
        $this->asignarInterpretacionesSeccion();
        $this->estado = EstadoPase::Completado;
        $this->save();
    }

    /**
     * @return BelongsTo<TipoEscala, $this>
     */
    public function tipoEscala(): BelongsTo
    {
        return $this->belongsTo(TipoEscala::class, 'tipo_escala_id');
    }

    /**
     * Encargo profesional desde el que se registró el pase (EA-5).
     *
     * @return BelongsTo<Derivacion, $this>
     */
    public function derivacion(): BelongsTo
    {
        return $this->belongsTo(Derivacion::class, 'derivacion_id');
    }

    public function getCiudadanoId(): ?int
    {
        return $this->historia?->ciudadano_id;
    }

    /**
     * @return BelongsTo<HistoriaSocial, $this>
     */
    public function historia(): BelongsTo
    {
        return $this->belongsTo(HistoriaSocial::class, 'historia_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function profesional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'profesional_id');
    }

    protected static function newFactory(): PaseEscalaFactory
    {
        return PaseEscalaFactory::new();
    }

    /**
     * Resumen de auditoría (U3): «Aplicó la escala X».
     *
     * @param array<string, mixed> $antes
     * @param array<string, mixed> $despues
     */
    public function resumenAuditoria(AccionAuditEnum $accion, array $antes, array $despues): ?string
    {
        $nombre = $this->tipoEscala()->value('nombre') ?? 'sin nombre';

        return match ($accion) {
            AccionAuditEnum::Crear => "Aplicó la escala {$nombre}",
            AccionAuditEnum::Editar => "Modificó el pase de la escala {$nombre}",
            AccionAuditEnum::Eliminar => "Eliminó el pase de la escala {$nombre}",
            default => null,
        };
    }
}
