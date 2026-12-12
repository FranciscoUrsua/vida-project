<?php

namespace Modules\Documentos\Contracts;

use App\Models\User;
use Modules\Documentos\Models\Documento;

/**
 * Restricción de lectura que otro módulo pone a un documento sin que Documentos lo conozca: manda
 * sobre todas las vías de acceso (carpeta, propios del día, accesos adicionales). P. ej. el escaneo
 * de un consentimiento reservado solo lo ve quien ve la Historia Social de su titular (RN-13 de
 * docs/modulo-consentimientos.md).
 *
 * Las implementaciones se registran con la etiqueta DocumentoPolicy::ETIQUETA_RESTRICCIONES.
 */
interface RestriccionDocumento
{
    public function impide(User $usuario, Documento $documento): bool;
}
