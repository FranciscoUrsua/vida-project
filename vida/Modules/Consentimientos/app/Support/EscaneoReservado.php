<?php

namespace Modules\Consentimientos\Support;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Documentos\Contracts\RestriccionDocumento;
use Modules\Documentos\Models\Documento;

/**
 * Los documentos de un consentimiento reservado (escaneo, soporte de la vía, revocación) solo los ve
 * quien ve la Historia Social de su titular (RN-13), por cualquier vía de la custodia (TF-CON-38).
 */
class EscaneoReservado implements RestriccionDocumento
{
    public function __construct(private readonly AccesoHistoriaPersona $historia) {}

    public function impide(User $usuario, Documento $documento): bool
    {
        $titulares = Consentimiento::where('reservado', true)
            ->whereHas('documentos', fn ($q) => $q->where('documento_id', $documento->id))
            ->pluck('titular_id')
            ->unique();

        if ($titulares->isEmpty()) {
            return false;
        }

        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->whereIn('id', $titulares)->get()
            ->contains(fn (Ciudadano $titular) => ! $this->historia->ve($usuario, $titular));
    }
}
