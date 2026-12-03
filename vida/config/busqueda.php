<?php

return [
    // Clave HMAC del índice de búsqueda ciego (B15 de los bloqueantes de la 1.0): «base64:» y 32
    // bytes; distinta de APP_KEY y de DOCUMENTOS_CLAVE_MAESTRA. Al cambiarla, `busqueda:reindexar`.
    'clave' => env('VIDA_INDICE_BUSQUEDA_CLAVE'),
];
