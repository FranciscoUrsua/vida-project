<?php

namespace App\Models\Analitica;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Versión inmutable de toda la configuración que podría afectar una entrega. */
class PerfilExportacionVersion extends Model
{
    protected $table = 'perfil_exportacion_versiones';

    const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected $casts = [
        'configuracion' => 'array',
        'numero_version' => 'integer',
    ];

    /** @return BelongsTo<PerfilExportacion, $this> */
    public function perfil(): BelongsTo
    {
        return $this->belongsTo(PerfilExportacion::class, 'perfil_id');
    }

    /** @return BelongsTo<User, $this> */
    public function configurador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'configurador_id');
    }

    /** @return HasOne<AutorizacionPerfilExportacion, $this> */
    public function autorizacion(): HasOne
    {
        return $this->hasOne(AutorizacionPerfilExportacion::class, 'perfil_version_id');
    }

    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new \LogicException('El registro de autorización o versión es inmutable.');
        }

        return parent::save($options);
    }

    public function delete(): ?bool
    {
        throw new \LogicException('El registro de autorización o versión no se puede eliminar.');
    }
}
