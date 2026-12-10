<?php

namespace Modules\Ciudadania\Services\Padron\Conectores\EpobConecta;

use RuntimeException;

/**
 * Fallo de integración con Conecta (SOAP Fault, `resultCode` distinto de OK o respuesta
 * ilegible), no de negocio. No sale del conector: se reintenta una vez con sesión nueva y,
 * si persiste, se devuelve `no_disponible`. El mensaje va solo al log.
 */
final class FalloIntegracionEpob extends RuntimeException {}
