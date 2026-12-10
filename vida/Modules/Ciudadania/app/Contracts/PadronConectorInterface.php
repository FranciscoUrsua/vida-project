<?php

namespace Modules\Ciudadania\Contracts;

use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;

/**
 * Conector con el Padrón de un municipio. Solo lo llama `PadronService`, que antes ha
 * aplicado la regla VVG (PAD-2): un conector no decide a quién se consulta.
 *
 * No lanza excepciones hacia fuera: un fallo de red, de sesión o una respuesta ilegible
 * se devuelve como `no_disponible`.
 */
interface PadronConectorInterface
{
    /**
     * Titular y convivientes del documento, en una sola llamada (PAD-1).
     *
     * @param string $tipo nif | nie | pasaporte
     * @param string $valor Documento ya normalizado por `PadronService`.
     */
    public function consultarPorDocumento(string $tipo, string $valor): ResultadoPadron;

    /** Clave del conector en `padron.conector`. */
    public function identificador(): string;
}
