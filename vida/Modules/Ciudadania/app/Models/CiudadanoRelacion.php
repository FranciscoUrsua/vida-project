<?php

namespace Modules\Ciudadania\Models;

use App\Models\Ciudadano;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Relación entre dos ciudadanos.
 *
 * El campo tipo_relacion almacena el slug del catálogo tipos_relacion.
 * La reciprocidad se gestiona automáticamente en los hooks de booted():
 * al crear un registro se crea el inverso, y al cerrar/eliminar se sincroniza.
 *
 * @property int $id
 * @property int $ciudadano_id
 * @property int $ciudadano_relacionado_id
 * @property string $tipo_relacion Slug del catálogo tipos_relacion
 * @property Carbon $fecha_inicio
 * @property Carbon|null $fecha_fin
 * @property string|null $observaciones
 * @property list<string>|null $alcance_representacion Valores de AmbitoRepresentacion; solo en la fila del representado
 * @property bool $patria_potestad_limitada Solo en la fila del representado de un progenitor
 * @property string|null $motivo_limitacion Cifrado
 * @property int|null $documento_soporte_id
 */
class CiudadanoRelacion extends Model
{
    use Auditable;

    protected $table = 'ciudadano_relaciones';

    /** Previene recursión infinita al crear/modificar la relación recíproca. */
    private static bool $sincronizandoReciproca = false;

    protected $fillable = [
        'ciudadano_id',
        'ciudadano_relacionado_id',
        'tipo_relacion',
        'fecha_inicio',
        'fecha_fin',
        'observaciones',
        'alcance_representacion',
        'patria_potestad_limitada',
        'motivo_limitacion',
        'documento_soporte_id',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'alcance_representacion' => 'array',
        'patria_potestad_limitada' => 'boolean',
        'motivo_limitacion' => 'encrypted',
    ];

    protected static function booted(): void
    {
        static::created(function (self $relacion): void {
            if (self::$sincronizandoReciproca) {
                return;
            }
            $relacion->crearReciprocaSiProcede();
        });

        static::updated(function (self $relacion): void {
            if (self::$sincronizandoReciproca || ! $relacion->wasChanged('fecha_fin')) {
                return;
            }
            $relacion->sincronizarFechaFinReciproca();
        });

        static::deleted(function (self $relacion): void {
            if (self::$sincronizandoReciproca) {
                return;
            }
            $relacion->eliminarReciproca();
        });
    }

    // -------------------------------------------------------------------------
    // Relaciones Eloquent
    // -------------------------------------------------------------------------

    /**
     * Ciudadano origen de la relación.
     *
     * @return BelongsTo<Ciudadano, $this>
     */
    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(Ciudadano::class, 'ciudadano_id');
    }

    /**
     * Ciudadano relacionado al otro lado del vínculo.
     *
     * @return BelongsTo<Ciudadano, $this>
     */
    public function ciudadanoRelacionado(): BelongsTo
    {
        return $this->belongsTo(Ciudadano::class, 'ciudadano_relacionado_id');
    }

    /** @return BelongsTo<TipoRelacion, $this> */
    public function tipoRelacion(): BelongsTo
    {
        return $this->belongsTo(TipoRelacion::class, 'tipo_relacion', 'slug');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Filtra relaciones sin fecha de fin.
     *
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereNull('fecha_fin');
    }

    /**
     * Relaciones en vigor en la fecha: empezadas y sin cerrar, o cerradas después (la fecha de fin
     * ya no cuenta).
     *
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeVigentesEn(Builder $query, Carbon $fecha): Builder
    {
        $dia = $fecha->toDateString();

        return $query->whereDate('fecha_inicio', '<=', $dia)
            ->where(fn (Builder $q) => $q->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>', $dia));
    }

    // -------------------------------------------------------------------------
    // Lógica de reciprocidad
    // -------------------------------------------------------------------------

    /**
     * Al crear una relación, crea automáticamente el registro inverso
     * usando el tipo recíproco del catálogo. Para tipos simétricos
     * (tipoRecíproco() devuelve $this) evita el duplicado si ya existe.
     */
    private function crearReciprocaSiProcede(): void
    {
        $tipo = TipoRelacion::where('slug', $this->tipo_relacion)->first();
        if (! $tipo) {
            return;
        }

        $reciproco = $tipo->tipoRecíproco();
        if (! $reciproco) {
            return;
        }

        $yaExiste = self::where('ciudadano_id', $this->ciudadano_relacionado_id)
            ->where('ciudadano_relacionado_id', $this->ciudadano_id)
            ->where('tipo_relacion', $reciproco->slug)
            ->whereNull('fecha_fin')
            ->exists();

        if ($yaExiste) {
            return;
        }

        self::$sincronizandoReciproca = true;
        try {
            self::create([
                'ciudadano_id' => $this->ciudadano_relacionado_id,
                'ciudadano_relacionado_id' => $this->ciudadano_id,
                'tipo_relacion' => $reciproco->slug,
                'fecha_inicio' => $this->fecha_inicio,
                'fecha_fin' => $this->fecha_fin,
                'observaciones' => $this->observaciones,
            ]);
        } finally {
            self::$sincronizandoReciproca = false;
        }
    }

    /**
     * Cuando se cierra una relación (fecha_fin), sincroniza la fecha en el
     * registro recíproco para mantener la coherencia bidireccional.
     */
    private function sincronizarFechaFinReciproca(): void
    {
        $tipo = TipoRelacion::where('slug', $this->tipo_relacion)->first();
        if (! $tipo) {
            return;
        }

        $reciproco = $tipo->tipoRecíproco();
        if (! $reciproco) {
            return;
        }

        $reciproca = self::where('ciudadano_id', $this->ciudadano_relacionado_id)
            ->where('ciudadano_relacionado_id', $this->ciudadano_id)
            ->where('tipo_relacion', $reciproco->slug)
            ->first();

        if (! $reciproca) {
            return;
        }

        self::$sincronizandoReciproca = true;
        try {
            $reciproca->update(['fecha_fin' => $this->fecha_fin]);
        } finally {
            self::$sincronizandoReciproca = false;
        }
    }

    /**
     * Al eliminar una relación, elimina también el registro inverso.
     */
    private function eliminarReciproca(): void
    {
        $tipo = TipoRelacion::where('slug', $this->tipo_relacion)->first();
        if (! $tipo) {
            return;
        }

        $reciproco = $tipo->tipoRecíproco();
        if (! $reciproco) {
            return;
        }

        self::$sincronizandoReciproca = true;
        try {
            self::where('ciudadano_id', $this->ciudadano_relacionado_id)
                ->where('ciudadano_relacionado_id', $this->ciudadano_id)
                ->where('tipo_relacion', $reciproco->slug)
                ->delete();
        } finally {
            self::$sincronizandoReciproca = false;
        }
    }

    /** Ciudadano al que pertenece el registro (auditoría). */
    public function getCiudadanoId(): ?int
    {
        return $this->ciudadano_id;
    }
}
