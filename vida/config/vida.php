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

    // Puntos de restauración de entornos de prueba y demo, nunca de producción
    // (instrucciones CLI de los datos de la demo de diciembre de 2026, paso 2).
    'instantaneas' => [
        'ruta' => env('VIDA_INSTANTANEAS_RUTA', '/var/backups/vida/instantaneas'),

        // Carpetas que se guardan y se restauran, por nombre de fichero dentro de la
        // instantánea. Los documentos custodiados van aparte cuando viven fuera de
        // storage/app (en staging, DOCUMENTOS_RUTA=/srv/vida/documentos).
        'carpetas' => null,

        // La restauración pone la aplicación en mantenimiento y, al terminar, lanza estos
        // comandos (las migraciones desplegadas después de la instantánea se aplican solas).
        'mantenimiento' => true,
        'tras_restaurar' => [
            'migrate' => ['--force' => true],
            'optimize:clear' => [],
            'queue:restart' => [],
        ],

        // Comprobaciones de los datos de demo que se lanzan al terminar la restauración: todos los
        // comandos registrados cuyo nombre encaja; si alguno falla, la restauración termina con error.
        'comprobaciones' => '/^demo:[a-z0-9_-]+:comprobar$/',

        'binarios' => [
            'pg_dump' => env('VIDA_PG_DUMP', 'pg_dump'),
            'pg_restore' => env('VIDA_PG_RESTORE', 'pg_restore'),
            'tar' => 'tar',
        ],
    ],

];
