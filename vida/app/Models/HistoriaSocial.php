<?php

namespace App\Models;

use App\Contracts\AuditableModel;
use App\Models\Scopes\AmbitoUoScope;
use App\Traits\Auditable;
use Database\Factories\HistoriaSocialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Prescripcion;
use Modules\Escalas\Models\PaseEscala;
use Modules\Intervencion\Models\AsignacionProfesional;

/**
 * @use HasFactory<HistoriaSocialFactory>
 *
 * Modelo stub de Historia Social.
 *
 * Stub mínimo para que las Policies y los tests puedan referenciar
 * la entidad. La implementación completa corresponde al módulo
 * Intervencion (docs/glosario.md § Historia Social).
 *
 * La Historia Social es el instrumento central de intervención:
 * recoge la demanda del ciudadano, el diagnóstico, el plan y el
 * seguimiento. Se abre cuando existe una demanda que requiere
 * valoración, plan o seguimiento municipal (principio 3.2).
 *
 * Referencia definitiva: Modules\Intervencion\Models\Historia
 *
 * @property int $id
 * @property int $ciudadano_id
 * @property int $unidad_organizativa_id
 * @property bool $ciudadano_protegido
 * @property string $estado
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 *
 * @todo Mover a Modules\Intervencion\Models\Historia y completar
 *       con todos los atributos, relaciones y lógica de dominio.
 */
class HistoriaSocial extends Model implements AuditableModel
{
    use Auditable;

    /** @use HasFactory<HistoriaSocialFactory> */
    use HasFactory;

    use SoftDeletes;

    /** Estados en los que la historia cuenta como abierta (la de la persona, si hay varias, es la principal). */
    public const ESTADOS_ABIERTA = ['abierta', 'en_seguimiento'];

    /**
     * Columna de FK a unidades_organizativas usada por AmbitoUoScope.
     */
    public string $ambitoUoColumn = 'unidad_organizativa_id';

    /** @var string Tabla de base de datos (provisional) */
    protected $table = 'historias_sociales';

    /** @var list<string> Campos asignables en masa */
    protected $fillable = [
        'ciudadano_id',
        'unidad_organizativa_id',
        'ciudadano_protegido',
        'estado',
    ];

    /** @var array<string, string> Conversiones de tipo */
    protected $casts = [
        'ciudadano_protegido' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new AmbitoUoScope);

        // La historia nace con la protección de la persona (B11): las dos se mantienen iguales
        static::creating(function (HistoriaSocial $historia): void {
            if (! $historia->ciudadano_protegido) {
                $historia->ciudadano_protegido = (bool) Ciudadano::withoutGlobalScope(AmbitoUoScope::class)
                    ->whereKey($historia->ciudadano_id)
                    ->value('colectivo_extra_protegido');
            }
        });
    }

    public function getCiudadanoId(): ?int
    {
        return $this->ciudadano_id;
    }

    /**
     * Ciudadano titular de la Historia Social.
     * Sin FK en la migración (TODO: módulo Ciudadanía), por eso sin withoutGlobalScope.
     *
     * @return BelongsTo<Ciudadano, $this>
     */
    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(Ciudadano::class, 'ciudadano_id');
    }

    /** @return BelongsTo<UnidadOrganizativa, $this> */
    public function unidadOrganizativa(): BelongsTo
    {
        return $this->belongsTo(UnidadOrganizativa::class, 'unidad_organizativa_id');
    }

    /**
     * Centro de la historia: el de su UO (centro y UO 1:1, addenda D1 de Tipo de Centro).
     *
     * @return HasOne<Centro, $this>
     */
    public function centro(): HasOne
    {
        return $this->hasOne(Centro::class, 'unidad_organizativa_id', 'unidad_organizativa_id');
    }

    /**
     * Pases de escala registrados en esta historia social.
     * Filtrar por tipo_escala_id para obtener la serie temporal de un instrumento concreto.
     *
     * @return HasMany<PaseEscala, $this>
     */
    public function pasesEscala(): HasMany
    {
        return $this->hasMany(PaseEscala::class, 'historia_id');
    }

    /** @return HasMany<AsignacionProfesional, $this> */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(AsignacionProfesional::class, 'historia_id');
    }

    /**
     * Asignación de profesional de referencia actualmente vigente (fecha_fin null).
     *
     * @return HasOne<AsignacionProfesional, $this>
     */
    public function asignacionVigente(): HasOne
    {
        return $this->hasOne(AsignacionProfesional::class, 'historia_id')->whereNull('fecha_fin');
    }

    /** @return HasMany<Prescripcion, $this> */
    public function prescripciones(): HasMany
    {
        return $this->hasMany(Prescripcion::class, 'ciudadano_id', 'ciudadano_id');
    }

    /**
     * Cierra la Historia Social estableciendo estado = 'cerrada'.
     *
     * Restricción de dominio: no se puede cerrar si existen prescripciones
     * en estado pendiente, en_lista_espera, asignada o activa.
     *
     * @throws \DomainException Si hay prescripciones activas pendientes de resolver.
     */
    public function cerrar(): void
    {
        if ($this->prescripciones()->enCurso()->exists()) {
            throw new \DomainException(
                'No se puede cerrar la historia social con prescripciones activas.'
            );
        }

        $this->update(['estado' => 'cerrada']);
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeVigente(Builder $query): Builder
    {
        return $query->whereIn($query->qualifyColumn('estado'), self::ESTADOS_ABIERTA);
    }

    /**
     * Las historias de la persona sin `AmbitoUoScope` (solo ese: las borradas siguen fuera). Es
     * seguro porque quien lo usa autoriza después con la policy de la historia o de la persona.
     *
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeDeCiudadanoSinAmbito(Builder $query, int $ciudadanoId): Builder
    {
        return $query->withoutGlobalScope(AmbitoUoScope::class)->where($query->qualifyColumn('ciudadano_id'), $ciudadanoId);
    }

    /** `abiertaPrimero()` de la persona, sin ámbito: la vigente más reciente o, si no hay, la última. */
    public static function masSignificativaDe(int $ciudadanoId): ?self
    {
        return self::query()->deCiudadanoSinAmbito($ciudadanoId)->abiertaPrimero()->first();
    }

    /**
     * La historia principal de cada persona, la que da su UO: la abierta más reciente. El
     * desempate por id hace que la policy y los listados elijan la misma (DS-2026-12-14-02).
     * Se combina con `where('ciudadano_id', …)` o con `whereColumn` en una subconsulta.
     *
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopePrincipal(Builder $query): Builder
    {
        return $query->vigente()
            ->orderByDesc($query->qualifyColumn('created_at'))
            ->orderByDesc($query->qualifyColumn('id'));
    }

    /**
     * La historia más significativa de la persona aunque esté cerrada: la principal si la hay y, si
     * no, la más reciente. Desempate por id, como `principal()` (DS-2026-12-14-02).
     *
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeAbiertaPrimero(Builder $query): Builder
    {
        $marcadores = implode(', ', array_fill(0, count(self::ESTADOS_ABIERTA), '?'));

        return $query->orderByRaw('CASE WHEN '.$query->qualifyColumn('estado')." IN ({$marcadores}) THEN 0 ELSE 1 END", self::ESTADOS_ABIERTA)
            ->orderByDesc($query->qualifyColumn('created_at'))
            ->orderByDesc($query->qualifyColumn('id'));
    }

    /**
     * Etiqueta del estado para mostrarlo a quien solo ve la existencia de la historia
     * (fase 4, `historia.ver_estado`).
     */
    public function etiquetaEstado(): string
    {
        return match ($this->estado) {
            'abierta' => 'Abierta',
            'en_seguimiento' => 'En seguimiento',
            'cerrada' => 'Cerrada',
            default => ucfirst(str_replace('_', ' ', $this->estado)),
        };
    }
}
