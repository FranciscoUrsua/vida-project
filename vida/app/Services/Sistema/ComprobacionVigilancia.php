<?php

namespace App\Services\Sistema;

/**
 * Una comprobación de `sistema:vigilar`. Cada módulo registra las suyas con la etiqueta
 * `ETIQUETA` en su proveedor; `VigilanciaSistema` las recorre sin conocerlas, así que una nueva no
 * toca ni la vigilancia ni el núcleo.
 *
 * La `clave` del fallo es única por comprobación y, como la `huella`, no se cambia: los avisos ya
 * enviados se recuerdan por las dos.
 */
interface ComprobacionVigilancia
{
    public const ETIQUETA = 'sistema.vigilancia.comprobaciones';

    /** Null si todo está bien. */
    public function comprobar(): ?FalloVigilancia;
}
