<?php

namespace Modules\Consentimientos\Support;

use App\Models\Ciudadano;
use App\Models\User;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Documentos\Contracts\RestriccionDocumento;
use Modules\Documentos\Models\Documento;

/**
 * Los documentos de un consentimiento reservado (escaneo, soporte de la vía, revocación) solo los ve
 * quien ve la Historia Social de su titular (RN-13), por cualquier vía de la custodia (TF-CON-38).
 *
 * Está en cada `DocumentoPolicy::view` de cualquier listado de la custodia: los documentos reservados
 * y sus titulares se cargan una vez por petición (es `scoped`; correcciones 11-14, tarea 9.1) y un
 * documento que no es de ninguno sale sin consultar. El proveedor lo olvida al guardar un
 * consentimiento o un documento de consentimiento.
 */
class EscaneoReservado implements RestriccionDocumento
{
    /** @var array<int, list<int>>|null Documento => titulares de sus consentimientos reservados. */
    private ?array $reservados = null;

    public function __construct(private readonly AccesoHistoriaPersona $historia) {}

    public function impide(User $usuario, Documento $documento): bool
    {
        $titulares = $this->reservados()[$documento->id] ?? [];

        if ($titulares === []) {
            return false;
        }

        return Ciudadano::sinAmbito()->whereIn('id', $titulares)->get()
            ->contains(fn (Ciudadano $titular) => ! $this->historia->ve($usuario, $titular));
    }

    public function olvidar(): void
    {
        $this->reservados = null;
    }

    /** @return array<int, list<int>> */
    private function reservados(): array
    {
        if ($this->reservados !== null) {
            return $this->reservados;
        }

        $this->reservados = [];
        foreach (Consentimiento::where('reservado', true)->with('documentos:id,consentimiento_id,documento_id')->get(['id', 'titular_id']) as $consentimiento) {
            foreach ($consentimiento->documentos as $vinculo) {
                $this->reservados[$vinculo->documento_id][] = $consentimiento->titular_id;
            }
        }

        return $this->reservados;
    }
}
