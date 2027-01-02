<?php

namespace App\Models\Analitica;

use App\Enums\Analitica\EstadoPerfilExportacion;
use App\Exceptions\Anonimizacion\PerfilExportacionNoEliminableException;
use App\Models\User;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Perfil lógico de entrega analítica; no contiene filas ni resultados exportados. */
class PerfilExportacion extends Model
{
    use Versionable;

    protected $table = 'perfiles_exportacion';

    protected $guarded = ['*'];

    protected $casts = [
        'estado' => EstadoPerfilExportacion::class,
        'version_actual' => 'integer',
    ];

    /** @return HasMany<PerfilExportacionVersion, $this> */
    public function versionesExportacion(): HasMany
    {
        return $this->hasMany(PerfilExportacionVersion::class, 'perfil_id')->orderByDesc('numero_version');
    }

    /** @return BelongsTo<PerfilExportacion, $this> */
    public function sustituidoPor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sustituido_por_id');
    }

    public function versionActual(): ?PerfilExportacionVersion
    {
        return $this->versionesExportacion()->where('numero_version', $this->version_actual)->first();
    }

    public function delete(): ?bool
    {
        throw new PerfilExportacionNoEliminableException($this->codigo);
    }

    public function configuradorActual(): ?User
    {
        return $this->versionActual()?->configurador;
    }
}
