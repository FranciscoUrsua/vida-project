<?php

namespace App\Models\Analitica;

use App\Enums\Analitica\EstadoEjecucionExportacion;
use App\Models\User;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EjecucionExportacionAnalitica extends Model
{
    use Versionable;

    protected $table = 'ejecuciones_exportacion_analitica';

    protected $guarded = ['*'];

    protected $casts = [
        'estado' => EstadoEjecucionExportacion::class,
        'unidades_organizativas' => 'array',
        'desde' => 'immutable_datetime',
        'hasta' => 'immutable_datetime',
        'corte' => 'immutable_datetime',
        'iniciada_en' => 'immutable_datetime',
        'finalizada_en' => 'immutable_datetime',
        'resultado_expira_en' => 'immutable_datetime',
        'resultado_purgado_en' => 'immutable_datetime',
        'intentos' => 'integer',
        'recuperaciones_interrupcion' => 'integer',
        'resultado_bytes' => 'integer',
    ];

    /** @return BelongsTo<PerfilExportacionVersion, $this> */
    public function perfilVersion(): BelongsTo
    {
        return $this->belongsTo(PerfilExportacionVersion::class, 'perfil_version_id');
    }

    /** @return BelongsTo<User, $this> */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actorServicio(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_servicio_id');
    }

    public function delete(): ?bool
    {
        throw new \LogicException('El historial de ejecuciones analíticas no se puede borrar.');
    }
}
