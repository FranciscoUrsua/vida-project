<?php

namespace Modules\Ciudadania\Models;

use App\Contracts\AuditableModel;
use App\Enums\AccionAuditEnum;
use App\Models\Ciudadano;
use App\Models\User;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Modules\Centro\Models\Centro;

/**
 * Una marca o desmarca de la protección especial de una persona (B11). Inmutable: el pasado no
 * se reescribe (principio 4.2); el estado vigente está en `ciudadanos.colectivo_extra_protegido`.
 *
 * @property int $id
 * @property int $ciudadano_id
 * @property string $accion marcar | desmarcar
 * @property string $motivo
 * @property int|null $usuario_id
 * @property int|null $centro_id Centro desde el que se hizo; null en las anteriores al 16 dic 2026
 */
class ProteccionCiudadano extends Model implements AuditableModel
{
    use Auditable;

    public const MARCAR = 'marcar';

    public const DESMARCAR = 'desmarcar';

    protected $table = 'protecciones_ciudadano';

    protected $fillable = ['ciudadano_id', 'accion', 'motivo', 'usuario_id', 'centro_id'];

    /** @var array<string, string> */
    protected $casts = ['motivo' => 'encrypted'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El historial de protección no se modifica.'));
        static::deleting(fn () => throw new LogicException('El historial de protección no se borra.'));
    }

    /** @return BelongsTo<Ciudadano, $this> */
    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(Ciudadano::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** @return BelongsTo<Centro, $this> */
    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    /** Sin el motivo: en la auditoría queda cifrado igualmente, pero no aporta al resumen. */
    public function camposAuditables(): array
    {
        return ['ciudadano_id', 'accion', 'usuario_id', 'centro_id'];
    }

    public function getCiudadanoId(): ?int
    {
        return $this->ciudadano_id;
    }

    public function resumenAuditoria(AccionAuditEnum $accion, array $antes, array $despues): ?string
    {
        return $accion === AccionAuditEnum::Crear
            ? ($this->accion === self::MARCAR ? 'Marcó la protección especial' : 'Retiró la protección especial')
            : null;
    }
}
