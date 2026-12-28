<?php

namespace Modules\Usuarios\Models;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Services\AmbitoUsuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Modules\Usuarios\Contracts\SolicitudAprobable;

/**
 * UO que ha entrado en el ámbito de un usuario al moverla en el organigrama y espera aprobación
 * porque extendería un rol con aprobación previa (Usuarios y permisos §2.8, 28 dic 2026). Mientras
 * está pendiente, `AmbitoUsuario` no baja por esa UO; el movimiento no se deshace nunca.
 *
 * @property int $id
 * @property int $usuario_id
 * @property int $unidad_organizativa_id
 * @property list<int> $uo_conservadas UO que el usuario ya tenía y que después se han movido dentro de la pendiente
 * @property int|null $solicitada_por Quien movió la UO; null en consola
 * @property string $estado
 * @property Carbon $created_at
 */
class AmpliacionOrganigrama extends Model implements SolicitudAprobable
{
    public const PENDIENTE = 'pendiente';

    public const ACTIVADA = 'activada';

    /** La UO salió del ámbito antes de resolverse. */
    public const SIN_EFECTO = 'sin_efecto';

    protected $table = 'ampliaciones_organigrama';

    /** @var list<string> */
    protected $fillable = ['usuario_id', 'unidad_organizativa_id', 'uo_conservadas', 'solicitada_por', 'estado'];

    /** @var array<string, string> */
    protected $casts = ['uo_conservadas' => 'array'];

    /** @var array<string, mixed> */
    protected $attributes = ['uo_conservadas' => '[]'];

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
     * @param Builder<AmpliacionOrganigrama> $consulta
     *
     * @return Builder<AmpliacionOrganigrama>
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

    public function solicitanteId(): ?int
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

    /** Mientras el organigrama siga poniendo la UO en el ámbito del usuario. */
    public function ambitoVigente(AprobacionRevision $revision): bool
    {
        return $this->usuario !== null
            && in_array($this->unidad_organizativa_id, app(AmbitoUsuario::class)->uoIdsSegunOrganigrama($this->usuario), true);
    }

    public function descripcion(): string
    {
        return "la extensión de su ámbito a {$this->unidadOrganizativa?->nombre}, por un cambio del organigrama";
    }

    public function activar(): void
    {
        $this->update(['estado' => self::ACTIVADA]);
        app(AmbitoUsuario::class)->olvidar();
    }

    public function clave(): string
    {
        return "organigrama-{$this->id}";
    }
}
