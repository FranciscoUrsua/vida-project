<?php

namespace Modules\Comunitaria\Models;

use App\Contracts\AuditableModel;
use App\Models\User;
use App\Traits\Auditable;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Comunitaria\Models\Concerns\EsDelDirectorio;

/**
 * Foro estable del territorio en el que participan varios agentes: mesas, redes, consejos,
 * plataformas o comisiones (§2.1 del diseño). No es una sala del centro (eso es `Espacio`/`Sala`
 * en Agenda). Es del directorio común; cada centro participa por su vínculo. No se borra: se da
 * de baja (RN-13).
 *
 * @property int $id
 * @property string $nombre
 * @property string $tipo_espacio Catálogo comunitaria.tipo_espacio
 * @property string|null $ambito_tipo distrito / barrio; null = ciudad
 * @property int|null $ambito_id
 * @property string|null $convoca_texto
 * @property int|null $convoca_entidad_id
 * @property string|null $periodicidad_texto Informativa: no genera reuniones
 * @property string|null $direccion Dirección habitual de reunión
 * @property string|null $descripcion
 * @property bool $activo
 * @property Carbon|null $fecha_baja
 * @property string|null $motivo_baja
 * @property int|null $creado_por_id
 */
class EspacioComunitario extends Model implements AuditableModel
{
    use Auditable;
    use EsDelDirectorio;
    use Versionable;

    protected $table = 'espacios_comunitarios';

    protected $guarded = ['id'];

    protected $casts = [
        'activo' => 'boolean',
        'fecha_baja' => 'date',
    ];

    /**
     * Entidades del directorio que participan en el espacio (informativo).
     *
     * @return BelongsToMany<EntidadComunitaria, $this>
     */
    public function entidades(): BelongsToMany
    {
        return $this->belongsToMany(EntidadComunitaria::class, 'espacio_entidad', 'espacio_comunitario_id', 'entidad_comunitaria_id')->withTimestamps();
    }

    /**
     * Entidad que lo convoca o dinamiza, si es del directorio.
     *
     * @return BelongsTo<EntidadComunitaria, $this>
     */
    public function convocaEntidad(): BelongsTo
    {
        return $this->belongsTo(EntidadComunitaria::class, 'convoca_entidad_id');
    }

    /**
     * Usuario que lo dio de alta.
     *
     * @return BelongsTo<User, $this>
     */
    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_id');
    }

    /**
     * Claves de temática (catálogo comunitaria.tematica) del espacio.
     *
     * @return list<string>
     */
    public function tematicas(): array
    {
        return DB::table('espacio_comunitario_tematica')->where('espacio_comunitario_id', $this->id)->orderBy('tematica')->pluck('tematica')->all();
    }

    /**
     * Sustituye las temáticas del espacio.
     *
     * @param list<string> $tematicas Claves del catálogo.
     *
     * @return void
     */
    public function sincronizarTematicas(array $tematicas): void
    {
        DB::table('espacio_comunitario_tematica')->where('espacio_comunitario_id', $this->id)->delete();
        DB::table('espacio_comunitario_tematica')->insert(array_map(
            fn (string $t) => ['espacio_comunitario_id' => $this->id, 'tematica' => $t],
            array_values(array_unique($tematicas)),
        ));
    }
}
