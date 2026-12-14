<?php

namespace Modules\Consentimientos\Models;

use App\Models\Ciudadano;
use App\Models\User;
use App\Services\VisibilidadProtegidas;
use App\Traits\Auditable;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use LogicException;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\ViaAlternativa;

/**
 * Consentimiento registrado de un titular (RN-04). Solo los servicios lo escriben; el modelo impide
 * lo que nadie puede hacer:
 * - nace pendiente (de firma, si se genera; de revisión, si se registra uno existente);
 * - las transiciones siguen EstadoConsentimiento::puedePasarA();
 * - revisado (otorgado o denegado) ya no se edita: solo se revoca, caduca o anula (principio 4.2);
 * - no se borra nunca;
 * - es reservado si lo es su tipo o si va por la vía del art. 156 (RN-13), lo diga o no quien lo crea.
 *
 * El propietario es el del tipo: no se duplica.
 *
 * @property int $id
 * @property string $uuid
 * @property string|null $codigo_hoja Normalizado, sin guiones (App\Support\FolioGenerator).
 * @property int $tipo_consentimiento_id
 * @property int|null $version_id Null: firmado con un modelo externo (§6.3).
 * @property int $titular_id
 * @property EstadoConsentimiento $estado
 * @property ViaAlternativa|null $via
 * @property bool $reservado
 * @property Carbon|null $fecha_firma
 * @property Carbon|null $vigente_desde
 * @property Carbon|null $vigente_hasta Primer día en que ya no vale.
 * @property Carbon|null $pendiente_hasta
 * @property int|null $revisado_por
 * @property Carbon|null $revisado_at
 * @property Carbon|null $revocado_at
 * @property int|null $revocado_por
 * @property string|null $motivo_revocacion Cifrado
 * @property Carbon|null $anulado_at
 * @property int|null $anulado_por
 * @property string|null $motivo_anulacion Cifrado
 * @property int $creado_por
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read TipoConsentimiento $tipo
 * @property-read VersionConsentimiento|null $version
 * @property-read Ciudadano $titular
 * @property-read Collection<int, OtorganteConsentimiento> $otorgantes
 * @property-read Collection<int, ResultadoApartado> $resultados
 * @property-read Collection<int, DocumentoConsentimiento> $documentos
 */
class Consentimiento extends Model
{
    use Auditable;
    use Versionable;

    /** Lo único que cambia en un consentimiento ya revisado: su final (revocación, caducidad, anulación). */
    private const CAMPOS_TRAS_REVISION = [
        'estado', 'vigente_hasta', 'revocado_at', 'revocado_por', 'motivo_revocacion',
        'anulado_at', 'anulado_por', 'motivo_anulacion', 'updated_at',
    ];

    protected $table = 'consentimientos';

    protected $fillable = [
        'codigo_hoja',
        'tipo_consentimiento_id',
        'version_id',
        'titular_id',
        'estado',
        'via',
        'reservado',
        'fecha_firma',
        'vigente_desde',
        'vigente_hasta',
        'pendiente_hasta',
        'revisado_por',
        'revisado_at',
        'revocado_at',
        'revocado_por',
        'motivo_revocacion',
        'anulado_at',
        'anulado_por',
        'motivo_anulacion',
        'creado_por',
    ];

    protected $casts = [
        'estado' => EstadoConsentimiento::class,
        'via' => ViaAlternativa::class,
        'reservado' => 'boolean',
        'fecha_firma' => 'date',
        'vigente_desde' => 'date',
        'vigente_hasta' => 'date',
        'pendiente_hasta' => 'date',
        'revisado_at' => 'datetime',
        'revocado_at' => 'datetime',
        'motivo_revocacion' => 'encrypted',
        'anulado_at' => 'datetime',
        'motivo_anulacion' => 'encrypted',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $consentimiento): void {
            if (! $consentimiento->estado->pendiente()) {
                throw new LogicException('Un consentimiento nace pendiente de firma o de revisión.');
            }

            $consentimiento->uuid = (string) Str::uuid();
            $consentimiento->reservado = (bool) $consentimiento->reservado
                || $consentimiento->tipo->reservado
                || ($consentimiento->via?->reserva() ?? false);
        });

        static::updating(function (self $consentimiento): void {
            $antes = EstadoConsentimiento::from($consentimiento->getRawOriginal('estado'));

            if ($consentimiento->isDirty('estado') && ! $antes->puedePasarA($consentimiento->estado)) {
                throw new LogicException("El consentimiento no puede pasar de «{$antes->etiqueta()}» a «{$consentimiento->estado->etiqueta()}».");
            }

            if (! $antes->pendiente() && array_diff(array_keys($consentimiento->getDirty()), self::CAMPOS_TRAS_REVISION) !== []) {
                throw new LogicException('Un consentimiento revisado no se edita: se revoca o se anula.');
            }

            if ($consentimiento->isDirty('reservado') && ! $consentimiento->reservado) {
                throw new LogicException('Un consentimiento reservado no deja de serlo.');
            }
        });

        static::deleting(fn () => throw new LogicException('Un consentimiento no se borra: se anula.'));
    }

    /** @return BelongsTo<TipoConsentimiento, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoConsentimiento::class, 'tipo_consentimiento_id');
    }

    /** @return BelongsTo<VersionConsentimiento, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(VersionConsentimiento::class, 'version_id');
    }

    /** @return BelongsTo<Ciudadano, $this> */
    public function titular(): BelongsTo
    {
        return $this->belongsTo(Ciudadano::class, 'titular_id');
    }

    /** El titular aunque esté fuera del ámbito del usuario: quien lo pide autoriza después. */
    public function titularSinAmbito(): Ciudadano
    {
        return Ciudadano::sinAmbito()->findOrFail($this->titular_id);
    }

    /** @return BelongsTo<User, $this> */
    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /** @return HasMany<OtorganteConsentimiento, $this> */
    public function otorgantes(): HasMany
    {
        return $this->hasMany(OtorganteConsentimiento::class)->orderBy('id');
    }

    /** @return HasMany<ResultadoApartado, $this> */
    public function resultados(): HasMany
    {
        return $this->hasMany(ResultadoApartado::class);
    }

    /** @return HasMany<DocumentoConsentimiento, $this> */
    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoConsentimiento::class);
    }

    /**
     * Otorgados y en vigor en la fecha. La revocación vale desde su día y nunca hacia atrás (RN-08):
     * uno revocado o caducado después de la fecha contaba en ella. Uno anulado no cuenta nunca.
     *
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeVigentesEn(Builder $query, Carbon $fecha): Builder
    {
        $dia = $fecha->toDateString();

        return $query
            ->whereIn('estado', [EstadoConsentimiento::Otorgado->value, EstadoConsentimiento::Revocado->value, EstadoConsentimiento::Caducado->value])
            ->whereDate('vigente_desde', '<=', $dia)
            ->where(fn (Builder $q) => $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>', $dia))
            ->where(fn (Builder $q) => $q->whereNull('revocado_at')->orWhereDate('revocado_at', '>', $dia))
            // Un caducado sin fecha de fin (p. ej. por cierre de la HS mal registrado) no cuenta
            ->where(fn (Builder $q) => $q->where('estado', '!=', EstadoConsentimiento::Caducado->value)->orWhereNotNull('vigente_hasta'));
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeDeTipo(Builder $query, TipoConsentimiento|int $tipo): Builder
    {
        return $query->where('tipo_consentimiento_id', $tipo instanceof TipoConsentimiento ? $tipo->id : $tipo);
    }

    /**
     * Sin los de personas protegidas que el usuario no ve: la parte de `ConsentimientoPolicy::view`
     * que cabe en SQL, para filtrar antes de cortar una lista. Lo demás lo decide la policy.
     *
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeVisiblesPara(Builder $query, User $usuario): Builder
    {
        return $query->whereNotIn($query->qualifyColumn('titular_id'), app(VisibilidadProtegidas::class)->ocultasPara($usuario));
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeNoReservados(Builder $query): Builder
    {
        return $query->where('reservado', false);
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeDeHoja(Builder $query, string $codigoHoja): Builder
    {
        return $query->where('codigo_hoja', $codigoHoja);
    }

    /** Firmado con un modelo que no salió de VIDA (§6.3). */
    public function esModeloExterno(): bool
    {
        return $this->version_id === null;
    }

    public function getCiudadanoId(): ?int
    {
        return $this->titular_id;
    }
}
