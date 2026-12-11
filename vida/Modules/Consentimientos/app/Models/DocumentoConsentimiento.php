<?php

namespace Modules\Consentimientos\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolDocumentoConsentimiento;
use Modules\Consentimientos\Models\Concerns\DeConsentimientoPendiente;
use Modules\Documentos\Models\Documento;

/**
 * Documento de la custodia unido a un consentimiento: el firmado, el soporte de la vía o la
 * revocación (este, sobre un otorgado).
 *
 * @property int $id
 * @property int $consentimiento_id
 * @property int $documento_id
 * @property RolDocumentoConsentimiento $rol
 * @property-read Documento $documento
 */
class DocumentoConsentimiento extends Model
{
    use Auditable, DeConsentimientoPendiente {
        DeConsentimientoPendiente::getCiudadanoId insteadof Auditable;
    }

    protected $table = 'consentimiento_documentos';

    protected $fillable = ['consentimiento_id', 'documento_id', 'rol'];

    protected $casts = ['rol' => RolDocumentoConsentimiento::class];

    /** @return BelongsTo<Documento, $this> */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    protected function consentimientoAdmiteCambios(): bool
    {
        $estado = Consentimiento::whereKey($this->consentimiento_id)->value('estado');

        return $this->rol === RolDocumentoConsentimiento::Revocacion
            ? in_array($estado, [EstadoConsentimiento::Otorgado, EstadoConsentimiento::Revocado], true)
            : $estado instanceof EstadoConsentimiento && $estado->pendiente();
    }
}
