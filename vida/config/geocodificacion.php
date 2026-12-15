<?php

/**
 * Configuración de la geocodificación local.
 *
 * El proveedor activo no está aquí: se elige en backoffice (`geocoder.proveedor` en
 * la configuración del sistema). La fuente del callejero es de cada municipio: va con su
 * importador (`config/municipios/<municipio>.php`, tarea 3.3).
 *
 * @see docs/geocodificacion.md
 * @see docs/instrucciones-cli/2026-11-callejero-madrid.md
 */
return [

    'callejero' => [
        // Proporción máxima de filas ilegibles; por encima se aborta (cambio de formato)
        'max_descartados' => 0.01,

        // Similitud por trigramas mínima para considerar una vía al buscar erratas. Solo
        // preselecciona: decide la distancia de edición (CallejeroMadridGeocodificador).
        'umbral_similitud' => 0.3,
    ],

];
