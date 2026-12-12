<?php

/*
|--------------------------------------------------------------------------
| VIDA 360: configuración propia de la aplicación
|--------------------------------------------------------------------------
|
| portada: enlaces de la pantalla de acceso (docs/instrucciones-cli/2026-12-portada.md, P5 y P6).
| Una entrada de documentación sin URL se muestra como texto, con la etiqueta «Próximamente»;
| cuando exista la documentación basta con rellenar su URL aquí.
|
*/

return [

    'portada' => [
        // Repositorio público del proyecto (licencia Apache 2.0)
        'repositorio_url' => 'https://github.com/FranciscoUrsua/vida-project',

        // Documentación técnica, en este orden
        'documentacion' => [
            ['titulo' => 'Manuales de uso', 'url' => null],
            ['titulo' => 'Referencia de la API', 'url' => null],
            ['titulo' => 'Sistema de diseño', 'url' => null],
            ['titulo' => 'Arquitectura y despliegue', 'url' => null],
        ],
    ],

];
