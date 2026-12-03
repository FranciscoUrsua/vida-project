<?php

return [
    // Disco de Laravel donde se guardan los objetos cifrados (ver config/filesystems.php).
    'disco' => env('DOCUMENTOS_DISCO', 'documentos'),

    // Clave maestra que cifra las claves de datos de cada versión. Distinta de APP_KEY.
    // Formato: base64:<32 bytes en base64>. Sin ella el servicio de documentos no funciona:
    // no existe modo de almacenamiento en claro.
    // B20: en servidor, la clave va en un fichero fuera del repositorio y del .env, propiedad
    // de www-data y con permisos 0400 (p. ej. /etc/vida/clave-documentos), con el mismo formato.
    // Si está configurado, manda sobre DOCUMENTOS_CLAVE_MAESTRA, que queda para local y tests.
    'clave_maestra' => env('DOCUMENTOS_CLAVE_MAESTRA'),
    'clave_maestra_fichero' => env('DOCUMENTOS_CLAVE_MAESTRA_FICHERO'),

    // Ficheros de claves maestras anteriores, separados por comas, solo durante una rotación:
    // descifran lo que cifraron hasta que documentos:rotar-clave lo envuelve con la vigente.
    'claves_anteriores_ficheros' => env('DOCUMENTOS_CLAVES_ANTERIORES_FICHEROS'),

    // Tamaño máximo de un fichero subido desde la UI, en KB, antes de la ingesta (que
    // aplica después el límite del tipo, tras convertir y recomprimir). Debe ser menor
    // o igual que client_max_body_size de nginx (50M en el servidor de pruebas).
    'max_subida_kb' => (int) env('DOCUMENTOS_MAX_SUBIDA_KB', 50 * 1024),

    // Límites por defecto de un tipo documental nuevo.
    'max_bytes_defecto' => (int) env('DOCUMENTOS_MAX_BYTES', 20 * 1024 * 1024),
    'max_paginas_defecto' => (int) env('DOCUMENTOS_MAX_PAGINAS', 50),

    // Tubería de entrada. El temporal nunca es el disco de documentos.
    'ingesta' => [
        'directorio_temporal' => storage_path('app/tmp/ingesta'),
        'timeout_conversion_segundos' => (int) env('DOCUMENTOS_TIMEOUT_CONVERSION', 120),
        'timeout_saneado_segundos' => (int) env('DOCUMENTOS_TIMEOUT_SANEADO', 120),
        'timeout_antivirus_segundos' => (int) env('DOCUMENTOS_TIMEOUT_ANTIVIRUS', 60),
        // Tinta mínima del documento entero (suma de C+M+Y+K de todas las páginas según
        // «gs -sDEVICE=inkcov», en fracción de la superficie de una página). Por debajo,
        // el PDF se rechaza como sin contenido visible: típicamente uno dañado que
        // Ghostscript «repara» en blanco. 0,00001 es la resolución de inkcov: una sola
        // letra de 10 pt mide 0,00002 y los documentos reales del juego de pruebas, 0,30
        // o más. Mediciones en CHANGELOG-112026.md (2026-11-11).
        'umbral_tinta_minimo' => (float) env('DOCUMENTOS_UMBRAL_TINTA_MINIMO', 0.00001),
    ],

    // Escáner antivirus: «clamav» (clamd por socket). «fake» solo se admite en tests
    // (APP_ENV=testing); en cualquier otro entorno la aplicación se niega a arrancarlo.
    'antivirus' => env('DOCUMENTOS_ANTIVIRUS', 'clamav'),

    // Binarios externos.
    'binarios' => [
        'pdfinfo' => env('DOCUMENTOS_BIN_PDFINFO', 'pdfinfo'),
        'gs' => env('DOCUMENTOS_BIN_GS', 'gs'),
        'qpdf' => env('DOCUMENTOS_BIN_QPDF', 'qpdf'),
        // Firma de informes (fase 5): comprobar firmas y leer el texto del pie.
        'pdfsig' => env('DOCUMENTOS_BIN_PDFSIG', 'pdfsig'),
        'pdftotext' => env('DOCUMENTOS_BIN_PDFTOTEXT', 'pdftotext'),
        'soffice' => env('DOCUMENTOS_BIN_SOFFICE', 'soffice'),
        'clamd_socket' => env('DOCUMENTOS_CLAMD_SOCKET', '/var/run/clamav/clamd.ctl'),
    ],

    // Firma de informes (fase 5, F5-1). AutoFirma integrada queda preparada e inactiva
    // hasta probarla en puestos reales con certificado (docs/decisiones-tecnicas.md).
    'firma' => [
        'autofirma_activa' => (bool) env('DOCUMENTOS_AUTOFIRMA_ACTIVA', false),
        'timeout_segundos' => (int) env('DOCUMENTOS_FIRMA_TIMEOUT', 30),
    ],

    'cache_ttl_segundos' => env('DOCUMENTOS_CACHE_TTL', 3600),
    'tipografia' => [
        'familia' => env('DOCUMENTOS_TIPOGRAFIA_FAMILIA', 'DejaVu Sans'),
        'tamano_base_pt' => env('DOCUMENTOS_TIPOGRAFIA_TAMANO', 10),
    ],
    'estilo_defecto' => [
        'logo_cabecera' => null,
        'nombre_unidad_cabecera' => env('APP_NAME', 'Servicios Sociales'),
        'direccion_cabecera' => null,
        'telefono_cabecera' => null,
        'html_pie' => null,
    ],
];
