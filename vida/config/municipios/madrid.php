<?php

use App\Municipios\Madrid\Callejero\ImportadorCallejeroMadrid;

/**
 * Adaptadores del municipio de Madrid (separación del municipio, fase 3). El manifiesto del paquete
 * (`database/municipios/madrid/municipio.yaml`) los declara por el nombre `madrid`.
 */
return [

    'importador_callejero' => ImportadorCallejeroMadrid::class,

    'callejero' => [
        // Fichero de numeraciones del conjunto 200075 («Callejero. Información adicional
        // asociada»), CC BY 4.0, mensual. Su nombre cambia cada mes, así que la URL se
        // resuelve con la API CKAN del portal.
        'api_ckan' => 'https://datos.madrid.es/api/3/action/package_show',
        'conjunto' => '200075-0-callejero',
        'recurso' => '200075-1-callejero-csv',

        // Segundos para descargar el fichero (unos 95 MB)
        'timeout_descarga' => 600,
    ],

];
