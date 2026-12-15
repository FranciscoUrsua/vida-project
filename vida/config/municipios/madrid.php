<?php

use App\Municipios\Madrid\Callejero\ImportadorCallejeroMadrid;
use App\Municipios\Madrid\Padron\EpobConectaPadronConector;

/**
 * Adaptadores del municipio de Madrid (separación del municipio, fase 3). El manifiesto del paquete
 * (`database/municipios/madrid/municipio.yaml`) los declara por el nombre `madrid`.
 */
return [

    'importador_callejero' => ImportadorCallejeroMadrid::class,

    // Conector del Padrón; `padron.conector` lo elige por su identificador, `epob_conecta` (tarea 4.2)
    'conector_padron' => EpobConectaPadronConector::class,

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

    // Padrón de Madrid: ePob a través de Conecta (TAO 2.0), SOAP. Manual «ePob - Conecta WS v5.1».
    'padron' => [
        // http://[host:port]/ConectaWeb/services/TAOWebService
        'endpoint' => env('PADRON_EPOB_ENDPOINT'),
        // Usuario de Buroweb
        'usuario' => env('PADRON_EPOB_USUARIO'),
        'password' => env('PADRON_EPOB_PASSWORD'),
        // Dboid de la institución (OIDPARINS)
        'oidparins' => env('PADRON_EPOB_OIDPARINS'),
        'timeout' => (int) env('PADRON_EPOB_TIMEOUT', 5),
        'ttl_token' => (int) env('PADRON_EPOB_TTL_TOKEN', 20),
        // Tipo de documento de VIDA → TIPODOC de ePob. NIE y pasaporte, pendientes de IAM (getTipoDocumento)
        'tipos_documento' => [
            'nif' => env('PADRON_EPOB_TIPODOC_NIF', '1'),
            'nie' => env('PADRON_EPOB_TIPODOC_NIE'),
            'pasaporte' => env('PADRON_EPOB_TIPODOC_PASAPORTE'),
        ],
    ],

];
