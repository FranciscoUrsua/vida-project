<?php

namespace Modules\Usuarios\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Modules\Usuarios\Contracts\SolicitudAprobable;
use Modules\Usuarios\Observers\UsuarioRolObserver;
use Spatie\Permission\Models\Role;

/**
 * Historial de roles de un usuario.
 *
 * Es la FUENTE DE VERDAD para la asignación de roles.
 * model_has_roles de Spatie es el estado derivado activo, optimizado
 * para la evaluación rápida de can() en cada request.
 *
 * El campo `estado` gestiona el flujo de aprobación previa:
 * - pendiente_aprobacion: solicitada, aún no activa en Spatie. Sigue así tras una denegación, hasta
 *   que se reformula o se retira (DS-2026-12-27-01).
 * - denegado: solo en solicitudes anteriores al 28 de diciembre de 2026.
 * - activo: vigente, sincronizado en model_has_roles.
 * - inactivo: revocado, eliminado de model_has_roles.
 *
 * El Observer mantiene model_has_roles sincronizado con los cambios
 * en esta tabla.
 *
 * @property int $id
 * @property int $usuario_id
 * @property int $rol_id
 * @property Carbon $fecha_inicio
 * @property Carbon|null $fecha_fin
 * @property int|null $asignado_por
 * @property string $estado pendiente_aprobacion|activo|inactivo
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @see UsuarioRolObserver
 * @see docs/modulo-usuarios-permisos.md secciones 4.2 y 4.3
 */
class UsuarioRol extends Model implements SolicitudAprobable
{
    /** @var string */
    protected $table = 'usuario_rol';

    /** @var list<string> */
    protected $fillable = [
        'usuario_id',
        'rol_id',
        'fecha_inicio',
        'fecha_fin',
        'asignado_por',
        'estado',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    // -------------------------------------------------------------------------
    // Boot: registrar observer
    // -------------------------------------------------------------------------

    protected static function booted(): void
    {
        static::observe(UsuarioRolObserver::class);
    }

    // -------------------------------------------------------------------------
    // Relaciones
    // -------------------------------------------------------------------------

    public function modelo(): Model
    {
        return $this;
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** @return BelongsTo<Role, $this> */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'rol_id');
    }

    /** @return BelongsTo<User, $this> */
    public function asignadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asignado_por');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Registros de rol vigentes (activos con fecha válida).
     *
     * @param Builder<UsuarioRol> $consulta
     *
     * @return Builder<UsuarioRol>
     */
    public function scopeVigentes(Builder $consulta): Builder
    {
        return $consulta
            ->where('estado', 'activo')
            ->where(function (Builder $q) {
                $q->whereNull('fecha_fin')
                    ->orWhere('fecha_fin', '>=', Carbon::today());
            });
    }

    /**
     * @param Builder<UsuarioRol> $consulta
     *
     * @return Builder<UsuarioRol>
     */
    public function scopePendientes(Builder $consulta): Builder
    {
        return $consulta->where('estado', 'pendiente_aprobacion');
    }

    // -------------------------------------------------------------------------
    // Aprobación previa (§2.8)
    // -------------------------------------------------------------------------

    /** @return MorphMany<AprobacionRevision, $this> */
    public function revisiones(): MorphMany
    {
        return $this->morphMany(AprobacionRevision::class, 'solicitud')->orderBy('numero');
    }

    public function destinatario(): ?User
    {
        return $this->usuario;
    }

    public function estaPendiente(): bool
    {
        return $this->estado === 'pendiente_aprobacion';
    }

    public function solicitanteId(): ?int
    {
        return $this->asignado_por;
    }

    public function ambitoReal(): array
    {
        return $this->usuario?->adscripcionesVigentes()->pluck('unidad_organizativa_id')
            ->map(fn ($id) => (int) $id)->unique()->sort()->values()->all() ?? [];
    }

    public function uosPorAprobar(): array
    {
        return $this->ambitoReal();
    }

    public function ambitoVigente(AprobacionRevision $revision): bool
    {
        return $revision->ambito === $this->ambitoReal();
    }

    public function descripcion(): string
    {
        return "rol «{$this->rol?->name}»";
    }

    public function activar(): void
    {
        $this->update(['estado' => 'activo']);
    }

    public function clave(): string
    {
        return "rol-{$this->id}";
    }
}
