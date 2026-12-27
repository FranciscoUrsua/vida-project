<?php

namespace Modules\Usuarios\Models;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Modules\Usuarios\Contracts\SolicitudAprobable;
use Modules\Usuarios\Services\AmpliacionAdscripcionService;

/**
 * Adscripción que espera aprobación porque llevaría a otra UO un rol sujeto a aprobación previa
 * (DS-2026-12-27-02). No da ámbito, perfil horario ni centro activo: la adscripción de verdad se
 * crea en `usuario_uo` cuando se aprueba.
 *
 * @property int $id
 * @property int $usuario_id
 * @property int $unidad_organizativa_id
 * @property string $tipo_vinculo
 * @property Carbon $fecha_inicio
 * @property Carbon|null $fecha_fin
 * @property int $solicitada_por
 * @property string $estado
 * @property int|null $usuario_uo_id
 * @property Carbon $created_at
 */
class AmpliacionAdscripcion extends Model implements SolicitudAprobable
{
    public const PENDIENTE = 'pendiente';

    public const ACTIVADA = 'activada';

    public const RETIRADA = 'retirada';

    protected $table = 'ampliaciones_adscripcion';

    /** @var list<string> */
    protected $fillable = [
        'usuario_id', 'unidad_organizativa_id', 'tipo_vinculo', 'fecha_inicio', 'fecha_fin', 'solicitada_por', 'estado', 'usuario_uo_id',
    ];

    /** @var array<string, string> */
    protected $casts = ['fecha_inicio' => 'date', 'fecha_fin' => 'date'];

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** @return BelongsTo<UnidadOrganizativa, $this> */
    public function unidadOrganizativa(): BelongsTo
    {
        return $this->belongsTo(UnidadOrganizativa::class, 'unidad_organizativa_id');
    }

    /** @return MorphMany<AprobacionRevision, $this> */
    public function revisiones(): MorphMany
    {
        return $this->morphMany(AprobacionRevision::class, 'solicitud')->orderBy('numero');
    }

    /**
     * @param Builder<AmpliacionAdscripcion> $consulta
     *
     * @return Builder<AmpliacionAdscripcion>
     */
    public function scopePendientes(Builder $consulta): Builder
    {
        return $consulta->where('estado', self::PENDIENTE);
    }

    public function modelo(): Model
    {
        return $this;
    }

    public function destinatario(): ?User
    {
        return $this->usuario;
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::PENDIENTE;
    }

    public function solicitanteId(): int
    {
        return $this->solicitada_por;
    }

    public function ambitoReal(): array
    {
        $actuales = $this->usuario?->adscripcionesVigentes()->pluck('unidad_organizativa_id')->all() ?? [];

        return collect([...$actuales, $this->unidad_organizativa_id])->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
    }

    public function uosPorAprobar(): array
    {
        return [$this->unidad_organizativa_id];
    }

    /** Una sola aprobación la activa, con el ámbito de ese momento; solo caduca si ya terminó. */
    public function ambitoVigente(AprobacionRevision $revision): bool
    {
        return $this->fecha_fin === null || $this->fecha_fin->gte(today());
    }

    public function descripcion(): string
    {
        return "la adscripción a {$this->unidadOrganizativa?->nombre}";
    }

    public function activar(): void
    {
        $adscripcion = app(AmpliacionAdscripcionService::class)->autorizada(fn (): UsuarioUo => UsuarioUo::create([
            'usuario_id' => $this->usuario_id,
            'unidad_organizativa_id' => $this->unidad_organizativa_id,
            'tipo_vinculo' => $this->tipo_vinculo,
            // Efectiva desde que se aprueba, no desde la fecha pedida si ya pasó
            'fecha_inicio' => $this->fecha_inicio->max(today()),
            'fecha_fin' => $this->fecha_fin,
        ]));

        $this->update(['estado' => self::ACTIVADA, 'usuario_uo_id' => $adscripcion->id]);
    }

    public function clave(): string
    {
        return "ampliacion-{$this->id}";
    }
}
