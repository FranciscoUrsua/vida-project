<?php

namespace Modules\Comunitaria\Models;

use App\Contracts\AuditableModel;
use App\Traits\Auditable;
use App\Traits\Versionable;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Persona de contacto profesional de un espacio o una entidad del directorio (§2.3 del diseño).
 * Son datos mínimos de personas de otras organizaciones: nombre, cargo y contacto profesional,
 * con los cambios auditados. Cada espacio o entidad tiene al menos uno activo y una referencia
 * (RN-04; el índice parcial de la BD impide dos referencias activas). No se borra: se da de baja.
 *
 * @property int $id
 * @property string $contactable_type
 * @property int $contactable_id
 * @property string $nombre
 * @property string|null $apellidos
 * @property string|null $cargo
 * @property string|null $telefono
 * @property string|null $email
 * @property bool $es_referencia
 * @property string|null $observaciones
 * @property bool $activo
 * @property Carbon|null $fecha_baja
 * @property string|null $motivo_baja
 * @property-read EspacioComunitario|EntidadComunitaria $contactable
 */
class ContactoComunitario extends Model implements AuditableModel
{
    use Auditable;
    use Versionable;

    protected $table = 'contactos_comunitarios';

    protected $guarded = ['id'];

    protected $casts = [
        'es_referencia' => 'boolean',
        'activo' => 'boolean',
        'fecha_baja' => 'date',
    ];

    /**
     * Exige teléfono o correo al guardar (RN-04, §2.3).
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::saving(function (self $contacto): void {
            if (trim((string) $contacto->telefono) === '' && trim((string) $contacto->email) === '') {
                throw new DomainException('La persona de contacto necesita al menos un teléfono o un correo.');
            }
        });
    }

    /**
     * Espacio o entidad al que pertenece.
     *
     * @return MorphTo<Model, $this>
     */
    public function contactable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Nombre y apellidos.
     *
     * @return string
     */
    public function nombreCompleto(): string
    {
        return trim($this->nombre.' '.($this->apellidos ?? ''));
    }
}
