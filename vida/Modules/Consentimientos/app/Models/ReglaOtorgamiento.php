<?php

namespace Modules\Consentimientos\Models;

use App\Traits\Auditable;
use App\Traits\Versionable;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Requisitos\Support\Condicion;

/**
 * «Si la persona cumple esta condición, debe consentir este otorgante» (RN-03). Se aplica la primera
 * por orden cuya condición se cumple. La condición es la del catálogo común con los requisitos.
 *
 * @property int $id
 * @property int $tipo_consentimiento_id
 * @property int $orden
 * @property array<string, int|string> $condicion
 * @property RolOtorgante $otorgante
 * @property bool $firma_persona Además, firma la persona (menores maduros): dos bloques de firma.
 * @property-read TipoConsentimiento $tipo
 */
class ReglaOtorgamiento extends Model
{
    use Auditable;
    use Versionable;

    protected $table = 'consentimiento_reglas';

    protected $fillable = ['tipo_consentimiento_id', 'orden', 'condicion', 'otorgante', 'firma_persona'];

    protected $casts = [
        'orden' => 'integer',
        'condicion' => 'array',
        'otorgante' => RolOtorgante::class,
        'firma_persona' => 'boolean',
    ];

    protected $attributes = ['firma_persona' => false, 'orden' => 0];

    protected static function booted(): void
    {
        static::saving(function (self $regla): void {
            $regla->condicion = Condicion::desdeArray($regla->condicion ?? [])->aArray();

            if ($regla->otorgante->exigeAmbitoRepresentacion() && $regla->tipo->ambito_representacion === null) {
                throw new DomainException("«{$regla->otorgante->etiqueta()}» necesita que el tipo tenga un ámbito de representación.");
            }

            if ($regla->firma_persona && in_array($regla->otorgante, [RolOtorgante::Persona, RolOtorgante::PersonaConCurador], true)) {
                throw new DomainException('Esa regla ya incluye la firma de la persona.');
            }
        });
    }

    /** @return BelongsTo<TipoConsentimiento, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoConsentimiento::class, 'tipo_consentimiento_id');
    }

    public function condicionObjeto(): Condicion
    {
        return Condicion::desdeArray($this->condicion);
    }

    public function getCiudadanoId(): ?int
    {
        return null;
    }
}
