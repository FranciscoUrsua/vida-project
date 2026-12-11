<?php

namespace Modules\Consentimientos\Models\Concerns;

use LogicException;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;

/**
 * Lo registrado de una hoja (otorgantes, resultados, documentos) se escribe mientras el
 * consentimiento está pendiente; revisado, queda como está (principio 4.2). Nada se borra.
 *
 * @property int $consentimiento_id
 */
trait DeConsentimientoPendiente
{
    protected static function bootDeConsentimientoPendiente(): void
    {
        static::saving(function (self $registro): void {
            if (! $registro->consentimientoAdmiteCambios()) {
                throw new LogicException('Un consentimiento revisado no se edita: se revoca o se anula.');
            }
        });

        static::deleting(fn () => throw new LogicException('Lo registrado de un consentimiento no se borra.'));
    }

    /** El documento de una revocación se añade a un consentimiento otorgado; lo demás, solo pendiente. */
    protected function consentimientoAdmiteCambios(): bool
    {
        $estado = Consentimiento::whereKey($this->consentimiento_id)->value('estado');

        return $estado instanceof EstadoConsentimiento && $estado->pendiente();
    }

    public function getCiudadanoId(): ?int
    {
        return Consentimiento::whereKey($this->consentimiento_id)->value('titular_id');
    }
}
