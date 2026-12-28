<?php

namespace Modules\Intervencion\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Database\Factories\TipoPlanFactory;
use Modules\Intervencion\Enums\ContenidoEscalasDocumento;
use Modules\Intervencion\Enums\ContenidoValoracionesDocumento;
use Modules\Intervencion\Enums\PeriodicidadSeguimiento;

/**
 * Tipo de plan configurable desde el backoffice.
 *
 * Define la estructura y catálogos disponibles para un Plan de Intervención.
 * Los tipos del seeder tienen eliminable=false y no pueden borrarse desde UI.
 *
 * admite_entrada_directa: si es true, los planes especializados de este tipo
 * pueden existir sin plan ASP previo (plan_asp_id = null): son una puerta
 * alternativa de entrada al sistema. Si es false,
 * el plan especializado debe nacer de una derivación desde un plan ASP.
 *
 * es_principal (fase 3, F3-1): uno de los tipos de ámbito ASP es el plan principal
 * (el PISO): como máximo un plan vigente por historia, lo gestiona el TSR y es el
 * origen de las derivaciones. Solo puede haber un tipo principal y debe ser de
 * ámbito ASP (validado aquí y por un índice único parcial). Nada decide «es el PISO»
 * por `planes_intervencion.tipo`: se decide por este campo.
 *
 * @property int $id
 * @property string $slug Identificador estable no editable
 * @property string $nombre
 * @property string|null $sigla Sigla o nombre corto
 * @property string $ambito 'asp' | 'especializado'
 * @property bool $es_principal Tipo del plan principal (el PISO)
 * @property bool $admite_entrada_directa Admite planes especializados sin plan ASP previo
 * @property bool $propone_proteccion Al abrir un plan se propone la protección especial de la persona
 * @property string|null $descripcion
 * @property bool $activo
 * @property bool $eliminable
 * @property string|null $titulo_documento
 * @property string|null $rotulo_diagnostico
 * @property ContenidoValoracionesDocumento $valoraciones_en_documento
 * @property ContenidoEscalasDocumento $escalas_en_documento
 * @property PeriodicidadSeguimiento $periodicidad_defecto
 */
class TipoPlan extends Model
{
    /** @use HasFactory<TipoPlanFactory> */
    use HasFactory;

    protected static function newFactory(): TipoPlanFactory
    {
        return TipoPlanFactory::new();
    }

    protected $table = 'tipos_plan';

    protected $fillable = [
        'slug', 'nombre', 'sigla', 'ambito', 'es_principal', 'admite_entrada_directa', 'propone_proteccion', 'descripcion', 'activo', 'eliminable',
        'titulo_documento', 'rotulo_diagnostico', 'valoraciones_en_documento', 'escalas_en_documento', 'periodicidad_defecto',
    ];

    /** Valores de la base de datos para que un tipo recién creado los tenga sin recargarlo. */
    protected $attributes = [
        'valoraciones_en_documento' => 'referencia',
        'escalas_en_documento' => 'no',
        'periodicidad_defecto' => 'trimestral',
    ];

    public const TITULO_DOCUMENTO_DEFECTO = 'Plan de intervención social';

    public const ROTULO_DIAGNOSTICO_DEFECTO = 'Diagnóstico social';

    protected $casts = [
        'activo' => 'boolean',
        'eliminable' => 'boolean',
        'admite_entrada_directa' => 'boolean',
        'es_principal' => 'boolean',
        'propone_proteccion' => 'boolean',
        'valoraciones_en_documento' => ContenidoValoracionesDocumento::class,
        'escalas_en_documento' => ContenidoEscalasDocumento::class,
        'periodicidad_defecto' => PeriodicidadSeguimiento::class,
    ];

    // -------------------------------------------------------------------------
    // Hooks
    // -------------------------------------------------------------------------

    /** Registra las reglas del tipo: no se borran los del sistema y el principal es único y de ASP. */
    protected static function booted(): void
    {
        static::saving(fn (self $tipo) => self::verificarPrincipal($tipo));

        static::deleting(function (self $tipo): void {
            if (! $tipo->eliminable) {
                throw new \LogicException(
                    "El tipo de plan '{$tipo->slug}' es del sistema y no puede eliminarse."
                );
            }
        });
    }

    /**
     * Impide un tipo principal que no sea de ASP o un segundo tipo principal (F3-1).
     *
     * @param TipoPlan $tipo Tipo que se va a guardar.
     *
     * @throws \DomainException
     */
    private static function verificarPrincipal(self $tipo): void
    {
        if (! $tipo->es_principal) {
            return;
        }

        if ($tipo->ambito !== 'asp') {
            throw new \DomainException('Solo un tipo de plan de ámbito ASP puede ser el plan principal.');
        }

        $otro = static::query()->where('es_principal', true)->whereKeyNot($tipo->getKey())->value('nombre');

        if ($otro !== null) {
            throw new \DomainException("El plan principal ya es «{$otro}»: solo puede haber un tipo principal.");
        }
    }

    /**
     * Tipo de plan principal (el PISO), si está configurado.
     *
     * @return TipoPlan|null
     */
    public static function principal(): ?self
    {
        return static::query()->where('es_principal', true)->first();
    }

    /**
     * Tipos de ficha de valoración recomendados, en orden (RN-PFE-06); también los desactivados.
     *
     * @return BelongsToMany<TipoFicha, $this>
     */
    public function fichasRecomendadas(): BelongsToMany
    {
        return $this->belongsToMany(TipoFicha::class, 'tipo_plan_fichas_recomendadas')
            ->withPivot('orden')
            ->orderByPivot('orden');
    }

    /**
     * Escalas recomendadas, en orden (RN-PFE-06); también las desactivadas.
     *
     * @return BelongsToMany<TipoEscala, $this>
     */
    public function escalasRecomendadas(): BelongsToMany
    {
        return $this->belongsToMany(TipoEscala::class, 'tipo_plan_escalas_recomendadas')
            ->withPivot('orden')
            ->orderByPivot('orden');
    }

    /**
     * Filas de configuración de las fichas recomendadas (Filament las edita una a una, auditadas).
     *
     * @return HasMany<TipoPlanFichaRecomendada, $this>
     */
    public function recomendacionesFicha(): HasMany
    {
        return $this->hasMany(TipoPlanFichaRecomendada::class)->orderBy('orden');
    }

    /**
     * Filas de configuración de las escalas recomendadas.
     *
     * @return HasMany<TipoPlanEscalaRecomendada, $this>
     */
    public function recomendacionesEscala(): HasMany
    {
        return $this->hasMany(TipoPlanEscalaRecomendada::class)->orderBy('orden');
    }

    /** Con el que lo nombran las pantallas («PISO firmado»): la sigla o, sin ella, el nombre. */
    public function nombreCorto(): string
    {
        return filled($this->sigla) ? $this->sigla : $this->nombre;
    }

    public function tituloDocumento(): string
    {
        return filled($this->titulo_documento) ? $this->titulo_documento : self::TITULO_DOCUMENTO_DEFECTO;
    }

    public function rotuloDiagnostico(): string
    {
        return filled($this->rotulo_diagnostico) ? $this->rotulo_diagnostico : self::ROTULO_DIAGNOSTICO_DEFECTO;
    }

    // -------------------------------------------------------------------------
    // Relaciones
    // -------------------------------------------------------------------------

    /** @return HasMany<PlanDeIntervencion, $this> */
    public function planes(): HasMany
    {
        return $this->hasMany(PlanDeIntervencion::class, 'tipo_plan_id');
    }

    /**
     * Objetivos del catálogo disponibles para este tipo de plan.
     *
     * @return HasMany<ObjetivoCatalogo, $this>
     */
    public function objetivosCatalogo(): HasMany
    {
        return $this->hasMany(ObjetivoCatalogo::class, 'tipo_plan_id');
    }

    /**
     * Solo los objetivos generales activos, ordenados.
     *
     * @return HasMany<ObjetivoCatalogo, $this>
     */
    public function objetivosGenerales(): HasMany
    {
        return $this->objetivosCatalogo()
            ->where('nivel', 'general')
            ->where('activo', true)
            ->orderBy('orden');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeAsp(Builder $query): Builder
    {
        return $query->where('ambito', 'asp');
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeEspecializados(Builder $query): Builder
    {
        return $query->where('ambito', 'especializado');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Devuelve las opciones activas indexadas por id para selectores de formulario.
     *
     * @return array<int, string>
     */
    public static function opcionesParaSelect(): array
    {
        return static::activos()->orderBy('nombre')->pluck('nombre', 'id')->toArray();
    }
}
