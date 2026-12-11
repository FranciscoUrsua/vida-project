<?php

namespace Modules\Consentimientos\Models;

use App\Traits\Auditable;
use App\Traits\Versionable;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Servicio;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Consentimientos\Enums\EfectoCambioOtorgante;
use Modules\Consentimientos\Enums\EstadoVersion;
use Modules\Consentimientos\Enums\NaturalezaConsentimiento;
use Modules\Documentos\Models\TipoDocumental;

/**
 * Tipo de consentimiento del catálogo, propio de un centro o de un servicio (RN-01, RN-16). Las
 * reglas que no dependen de quién lo escriba se comprueban aquí: propietario centro o servicio,
 * códigos en `snake_case`, escaneo solo opcional en información recibida, una sola forma de
 * vigencia, ámbito de representación si alguna regla lo necesita; y, con registros, propietario y
 * código inmutables y sin borrado (se desactiva).
 *
 * @property int $id
 * @property string $propietario_type
 * @property int $propietario_id
 * @property string $codigo
 * @property string|null $clave_comun
 * @property string $nombre
 * @property NaturalezaConsentimiento $naturaleza
 * @property AmbitoRepresentacion|null $ambito_representacion
 * @property int $tipo_documental_id
 * @property int|null $vigencia_meses
 * @property bool $vigencia_hasta_cierre_hs
 * @property EfectoCambioOtorgante $efecto_cambio_otorgante
 * @property int $dias_gracia
 * @property bool $exige_escaneo
 * @property bool $reservado
 * @property bool $activo
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Centro|Servicio $propietario
 * @property-read VersionConsentimiento|null $versionPublicada
 * @property-read Collection<int, ReglaOtorgamiento> $reglas
 * @property-read Collection<int, ViaOtorgamiento> $vias
 */
class TipoConsentimiento extends Model
{
    use Auditable;
    use Versionable;

    /** Clases que pueden ser propietarias (RN-16; los generales del Área quedan fuera de la v1). */
    public const PROPIETARIOS = [Centro::class, Servicio::class];

    private const CAMPOS_INMUTABLES_CON_REGISTROS = ['propietario_type', 'propietario_id', 'codigo'];

    protected $table = 'tipos_consentimiento';

    protected $fillable = [
        'propietario_type',
        'propietario_id',
        'codigo',
        'clave_comun',
        'nombre',
        'naturaleza',
        'ambito_representacion',
        'tipo_documental_id',
        'vigencia_meses',
        'vigencia_hasta_cierre_hs',
        'efecto_cambio_otorgante',
        'dias_gracia',
        'exige_escaneo',
        'reservado',
        'activo',
    ];

    protected $casts = [
        'propietario_id' => 'integer',
        'naturaleza' => NaturalezaConsentimiento::class,
        'ambito_representacion' => AmbitoRepresentacion::class,
        'vigencia_meses' => 'integer',
        'vigencia_hasta_cierre_hs' => 'boolean',
        'efecto_cambio_otorgante' => EfectoCambioOtorgante::class,
        'dias_gracia' => 'integer',
        'exige_escaneo' => 'boolean',
        'reservado' => 'boolean',
        'activo' => 'boolean',
    ];

    protected $attributes = [
        'vigencia_hasta_cierre_hs' => false,
        'efecto_cambio_otorgante' => 'requiere_renovacion',
        'dias_gracia' => 30,
        'exige_escaneo' => true,
        'reservado' => false,
        'activo' => true,
    ];

    protected static function booted(): void
    {
        static::saving(fn (self $tipo) => $tipo->validar());

        static::updating(function (self $tipo): void {
            $cambiados = array_filter(self::CAMPOS_INMUTABLES_CON_REGISTROS, fn (string $campo) => $tipo->isDirty($campo));

            if ($cambiados !== [] && $tipo->tieneRegistros()) {
                throw new DomainException("El tipo «{$tipo->getOriginal('nombre')}» tiene consentimientos registrados: no se puede cambiar su propietario ni su código.");
            }
        });

        static::deleting(function (self $tipo): void {
            if ($tipo->tieneRegistros()) {
                throw new DomainException("El tipo «{$tipo->nombre}» tiene consentimientos registrados: no se borra, se desactiva.");
            }
        });
    }

    /** @return MorphTo<Model, $this> */
    public function propietario(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<TipoDocumental, $this> */
    public function tipoDocumental(): BelongsTo
    {
        return $this->belongsTo(TipoDocumental::class);
    }

    /** @return HasMany<VersionConsentimiento, $this> */
    public function versiones(): HasMany
    {
        return $this->hasMany(VersionConsentimiento::class)->orderBy('numero');
    }

    /** @return HasOne<VersionConsentimiento, $this> */
    public function versionPublicada(): HasOne
    {
        return $this->hasOne(VersionConsentimiento::class)->where('estado', EstadoVersion::Publicada->value);
    }

    /** @return HasMany<ReglaOtorgamiento, $this> */
    public function reglas(): HasMany
    {
        return $this->hasMany(ReglaOtorgamiento::class)->orderBy('orden')->orderBy('id');
    }

    /** @return HasMany<ViaOtorgamiento, $this> */
    public function vias(): HasMany
    {
        return $this->hasMany(ViaOtorgamiento::class);
    }

    /** @return HasMany<Consentimiento, $this> */
    public function consentimientos(): HasMany
    {
        return $this->hasMany(Consentimiento::class);
    }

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
     * Tipos cuyo propietario es alguno de los centros o servicios dados.
     *
     * @param Builder<self> $query
     * @param \Illuminate\Support\Collection<int, Centro|Servicio> $propietarios
     *
     * @return Builder<self>
     */
    public function scopeDePropietarios(Builder $query, \Illuminate\Support\Collection $propietarios): Builder
    {
        if ($propietarios->isEmpty()) {
            return $query->whereRaw('false');
        }

        return $query->where(function (Builder $q) use ($propietarios): void {
            foreach ($propietarios->groupBy(fn (Model $p) => $p->getMorphClass()) as $clase => $grupo) {
                $q->orWhere(fn (Builder $sub) => $sub->where('propietario_type', $clase)->whereIn('propietario_id', $grupo->map(fn (Model $p) => $p->getKey())->all()));
            }
        });
    }

    public function nombrePropietario(): string
    {
        return $this->propietario->nombre;
    }

    public function tieneRegistros(): bool
    {
        return $this->exists && $this->consentimientos()->exists();
    }

    public function getCiudadanoId(): ?int
    {
        return null;
    }

    /** @throws DomainException */
    private function validar(): void
    {
        $clases = array_map(fn (string $c) => (new $c)->getMorphClass(), self::PROPIETARIOS);
        if (! in_array($this->propietario_type, $clases, true) || ! $this->propietario_id) {
            throw new DomainException('Un tipo de consentimiento pertenece a un centro o a un servicio.');
        }

        foreach (['codigo' => $this->codigo, 'clave común' => $this->clave_comun] as $campo => $valor) {
            if ($valor !== null && ! preg_match('/^[a-z][a-z0-9_]*$/', $valor)) {
                throw new DomainException("El {$campo} va en minúsculas, sin espacios ni tildes (p. ej. uso_imagen).");
            }
        }

        if (! $this->exige_escaneo && ! $this->naturaleza->admiteSinEscaneo()) {
            throw new DomainException('Solo la información recibida puede registrarse sin escaneo.');
        }

        if ($this->vigencia_hasta_cierre_hs && $this->vigencia_meses !== null) {
            throw new DomainException('La vigencia es de N meses o hasta el cierre de la Historia Social, no las dos.');
        }

        if ($this->ambito_representacion === null && $this->exists
            && $this->reglas()->get()->contains(fn (ReglaOtorgamiento $r) => $r->otorgante->exigeAmbitoRepresentacion())) {
            throw new DomainException('Hay reglas con curador o representante: el tipo necesita un ámbito de representación.');
        }
    }
}
