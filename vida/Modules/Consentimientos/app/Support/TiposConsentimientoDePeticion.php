<?php

namespace Modules\Consentimientos\Support;

use Modules\Consentimientos\Models\TipoConsentimiento;

/**
 * Los tipos de consentimiento que consulta la verificación de requisitos, una vez por petición
 * (correcciones 11-14, tareas 6 y 9): se verifica cada requisito en cada render y, en la ficha, en
 * cada centro de la persona. Es `scoped`, así que Laravel lo vacía entre peticiones y trabajos de la
 * cola; el proveedor lo olvida además al guardar un tipo, una versión o sus reglas y vías.
 */
class TiposConsentimientoDePeticion
{
    /** @var array<int, TipoConsentimiento|null> */
    private array $tipos = [];

    public function porId(int $id): ?TipoConsentimiento
    {
        if (! array_key_exists($id, $this->tipos)) {
            $this->tipos[$id] = TipoConsentimiento::with('versionPublicada.apartados')->find($id);
        }

        return $this->tipos[$id];
    }

    public function olvidar(): void
    {
        $this->tipos = [];
    }
}
