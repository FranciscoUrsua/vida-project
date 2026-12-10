<?php

/*
 * Parámetros de los conectores del Padrón. El conector activo se elige en la
 * configuración del sistema (`padron.conector`); aquí van solo sus parámetros y
 * credenciales, que nunca se guardan en la base de datos.
 */

$domicilio = fn (int $numero, string $piso, string $cp): string => "Calle de Ejemplo {$numero}, {$piso}, {$cp} Madrid";

return [

    'mock' => [
        // Porcentaje de documentos no fijos que salen «encontrado»
        'porcentaje_encontrado' => (int) env('PADRON_MOCK_PORCENTAJE_ENCONTRADO', 80),

        /*
         * Documentos fijos para los guiones de prueba: mandan sobre el cálculo por hash.
         * Patrones repetidos a propósito (ninguno es de una persona real); las letras de
         * control son válidas.
         */
        'documentos_fijos' => [
            '11111111H' => [
                'estado' => 'encontrado',
                'titular' => ['nombre' => 'Lucía', 'apellido1' => 'Romero', 'apellido2' => 'Gallego', 'fecha_nacimiento' => '1980-05-14', 'sexo' => 'F', 'direccion' => $domicilio(1, '3º B', '28001')],
                'convivientes' => [
                    ['nombre' => 'Andrés', 'apellido1' => 'Molina', 'apellido2' => 'Ortega', 'fecha_nacimiento' => '1978-11-02', 'sexo' => 'M', 'tipo_documento' => 'nif', 'documento' => '77777777B'],
                    ['nombre' => 'Pablo', 'apellido1' => 'Molina', 'apellido2' => 'Romero', 'fecha_nacimiento' => '2009-03-21', 'sexo' => 'M', 'tipo_documento' => 'nif', 'documento' => '88888888Y'],
                    ['nombre' => 'Sara', 'apellido1' => 'Molina', 'apellido2' => 'Romero', 'fecha_nacimiento' => '2018-07-09', 'sexo' => 'F'],
                ],
            ],
            '22222222J' => [
                'estado' => 'encontrado',
                'titular' => ['nombre' => 'Ernesto', 'apellido1' => 'Vidal', 'apellido2' => 'Campos', 'fecha_nacimiento' => '1955-01-30', 'sexo' => 'M', 'direccion' => $domicilio(2, '1º A', '28002')],
                'convivientes' => [],
            ],
            '33333333P' => [
                'estado' => 'encontrado',
                'titular' => ['nombre' => 'Marta', 'apellido1' => 'Ibáñez', 'apellido2' => 'Soler', 'fecha_nacimiento' => '1990-09-12', 'sexo' => 'F', 'direccion' => $domicilio(3, '2º C', '28003')],
                'convivientes' => [
                    ['nombre' => 'Irene', 'apellido1' => 'Soler', 'apellido2' => 'Navas', 'fecha_nacimiento' => '1962-04-18', 'sexo' => 'F', 'tipo_documento' => 'nif', 'documento' => '99999999R'],
                    ['nombre' => 'Tomás', 'apellido1' => 'Ibáñez', 'apellido2' => 'Pardo', 'fecha_nacimiento' => '1960-06-06', 'sexo' => 'M', 'tipo_documento' => 'nif', 'documento' => '12121212M', 'protegido' => true],
                ],
            ],
            '44444444A' => ['estado' => 'no_encontrado'],
            '55555555K' => ['estado' => 'varios_resultados'],
            '66666666Q' => ['estado' => 'no_disponible'],
            'X1111111G' => [
                'estado' => 'encontrado',
                'titular' => ['nombre' => 'Amina', 'apellido1' => 'Benali', 'apellido2' => null, 'fecha_nacimiento' => '1987-12-03', 'sexo' => 'F', 'direccion' => $domicilio(4, 'bajo A', '28004')],
                'convivientes' => [
                    ['nombre' => 'Youssef', 'apellido1' => 'Benali', 'apellido2' => null, 'fecha_nacimiento' => '1985-08-20', 'sexo' => 'M', 'tipo_documento' => 'nie', 'documento' => 'X3333333N'],
                ],
            ],
            'Y2222222E' => ['estado' => 'no_encontrado'],
        ],
    ],

    // Padrón de Madrid: ePob a través de Conecta (TAO 2.0), SOAP. Manual «ePob - Conecta WS v5.1».
    'epob_conecta' => [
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
