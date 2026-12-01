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
use Modules\Comunitaria\Models\Concerns\EsDelDirectorio;

/**
 * Organización del directorio comunitario con la que se coordinan los centros: asociaciones,
 * ONG, centros de salud o educativos, otros servicios públicos, empresas (§2.2 del diseño).
 * Es del directorio común; cada centro se relaciona con ella por su vínculo. No se borra: se
 * da de baja (RN-13). El NIF se guarda normalizado para detectar duplicados (RN-02).
 *
 * @property int $id
 * @property string $nombre
 * @property string $tipo_entidad Catálogo comunitaria.tipo_entidad
 * @property string $sector Catálogo comunitaria.sector
 * @property string|null $nif Normalizado: mayúsculas, sin espacios ni guiones
 * @property string|null $direccion
 * @property string|null $telefono
 * @property string|null $email
 * @property string|null $web
 * @property string|null $ambito_tipo distrito / barrio; null = ciudad
 * @property int|null $ambito_id
 * @property string|null $descripcion
 * @property bool $activo
 * @property Carbon|null $fecha_baja
 * @property string|null $motivo_baja
 * @property int|null $creado_por_id
 */
class EntidadComunitaria extends Model implements AuditableModel
{
    use Auditable;
    use EsDelDirectorio;
    use Versionable;

    protected $table = 'entidades_comunitarias';

    protected $guarded = ['id'];

    protected $casts = [
        'activo' => 'boolean',
        'fecha_baja' => 'date',
    ];

    /**
     * Normaliza el NIF al guardar.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::saving(function (self $entidad): void {
            $entidad->nif = self::normalizarNif($entidad->nif);
        });
    }

    /**
     * NIF en mayúsculas, sin espacios, puntos ni guiones; null si queda vacío.
     *
     * @param string|null $nif
     *
     * @return string|null
     */
    public static function normalizarNif(?string $nif): ?string
    {
        $limpio = strtoupper((string) preg_replace('/[\s.\-]/', '', (string) $nif));

        return $limpio === '' ? null : $limpio;
    }

    /**
     * Espacios comunitarios en los que participa (informativo).
     *
     * @return BelongsToMany<EspacioComunitario, $this>
     */
    public function espacios(): BelongsToMany
    {
        return $this->belongsToMany(EspacioComunitario::class, 'espacio_entidad', 'entidad_comunitaria_id', 'espacio_comunitario_id')->withTimestamps();
    }

    /**
     * Usuario que la dio de alta.
     *
     * @return BelongsTo<User, $this>
     */
    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_id');
    }
}
