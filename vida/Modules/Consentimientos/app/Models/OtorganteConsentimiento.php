<?php

namespace Modules\Consentimientos\Models;

use App\Models\Ciudadano;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Models\Concerns\DeConsentimientoPendiente;

/**
 * Hueco de firma de un consentimiento: previsto al generar y con `firmo` al registrar lo firmado.
 *
 * @property int $id
 * @property int $consentimiento_id
 * @property RolOtorgante $rol_otorgante
 * @property int|null $ciudadano_id
 * @property string|null $entidad Órgano de la entidad pública tutora.
 * @property int|null $relacion_id
 * @property bool|null $firmo Null mientras no se ha registrado la hoja firmada.
 * @property array{fecha?: string, medio?: string}|null $datos_informado Cifrado (art. 156).
 * @property-read Consentimiento $consentimiento
 * @property-read Ciudadano|null $ciudadano
 */
class OtorganteConsentimiento extends Model
{
    use Auditable, DeConsentimientoPendiente {
        DeConsentimientoPendiente::getCiudadanoId insteadof Auditable;
    }

    protected $table = 'consentimiento_otorgantes';

    protected $fillable = ['consentimiento_id', 'rol_otorgante', 'ciudadano_id', 'entidad', 'relacion_id', 'firmo', 'datos_informado'];

    protected $casts = [
        'rol_otorgante' => RolOtorgante::class,
        'firmo' => 'boolean',
        'datos_informado' => 'encrypted:array',
    ];

    /** @return BelongsTo<Consentimiento, $this> */
    public function consentimiento(): BelongsTo
    {
        return $this->belongsTo(Consentimiento::class);
    }

    /** @return BelongsTo<Ciudadano, $this> */
    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(Ciudadano::class);
    }

    /** @return BelongsTo<CiudadanoRelacion, $this> */
    public function relacion(): BelongsTo
    {
        return $this->belongsTo(CiudadanoRelacion::class, 'relacion_id');
    }
}
