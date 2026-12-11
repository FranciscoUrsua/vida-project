<?php

namespace Modules\Consentimientos\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Sub-consentimiento con su casilla dentro del documento. Fijo por versión: solo se toca mientras su
 * versión está en borrador.
 *
 * @property int $id
 * @property int $version_id
 * @property string $codigo
 * @property string $texto
 * @property int $orden
 * @property-read VersionConsentimiento $version
 */
class ApartadoConsentimiento extends Model
{
    use Auditable;

    protected $table = 'consentimiento_apartados';

    protected $fillable = ['version_id', 'codigo', 'texto', 'orden'];

    protected $casts = ['orden' => 'integer'];

    protected static function booted(): void
    {
        static::saving(function (self $apartado): void {
            if (! preg_match('/^[a-z][a-z0-9_]*$/', (string) $apartado->codigo)) {
                throw new \DomainException('El código del apartado va en minúsculas, sin espacios ni tildes (p. ej. uso_interno).');
            }
            $apartado->exigirVersionEnBorrador();
        });
        static::deleting(fn (self $apartado) => $apartado->exigirVersionEnBorrador());
    }

    /** @return BelongsTo<VersionConsentimiento, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(VersionConsentimiento::class, 'version_id');
    }

    public function getCiudadanoId(): ?int
    {
        return null;
    }

    private function exigirVersionEnBorrador(): void
    {
        $version = VersionConsentimiento::find($this->version_id ?? $this->getOriginal('version_id'));

        if ($version === null || ! $version->esBorrador()) {
            throw new LogicException('Los apartados de una versión publicada o retirada no se modifican.');
        }
    }
}
