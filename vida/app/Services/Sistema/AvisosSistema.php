<?php

namespace App\Services\Sistema;

use Modules\Comunicaciones\Avisos\Aviso;
use Modules\Comunicaciones\Avisos\TextoCorreo;

/** Textos de los avisos del sistema a `adm_sistema`, como `AvisosContrasena` (P9d del cierre de la 1.0). */
final class AvisosSistema
{
    public static function falloVigilancia(FalloVigilancia $fallo): Aviso
    {
        return new Aviso(
            tipo: 'vigilancia_sistema',
            correo: new TextoCorreo(VigilanciaSistema::TITULO_PREFIJO.$fallo->titulo, [$fallo->detalle]),
        );
    }
}
