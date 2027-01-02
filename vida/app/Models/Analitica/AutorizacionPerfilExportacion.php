<?php

namespace App\Models\Analitica;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Evidencia inmutable de autorización de una versión concreta del perfil. */
class AutorizacionPerfilExportacion extends Model
{
    protected $table = 'autorizaciones_perfiles_exportacion';

    const UPDATED_AT = null;

    protected $guarded = ['*'];

    /** @return BelongsTo<PerfilExportacionVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(PerfilExportacionVersion::class, 'perfil_version_id');
    }

    /** @return BelongsTo<User, $this> */
    public function autorizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizador_id');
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
