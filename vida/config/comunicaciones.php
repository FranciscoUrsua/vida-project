<?php

/*
 * Avisos de VIDA (módulo Comunicaciones, P9 del cierre de la 1.0). Un aviso es una comunicación sin
 * efectos jurídicos: VIDA no hace notificaciones formales (Ley 39/2015).
 *
 * El correo es real (sistema de correo de Laravel, variables MAIL_*). El SMS y el WhatsApp son
 * simulados: no envían nada, quedan en el registro y se ven en la bandeja de pruebas del backoffice.
 * Cada canal se activa por separado; sin ninguno activo, el aviso vuelve «sin canal».
 */
return [
    'canales' => [
        'correo' => (bool) env('COMUNICACIONES_CORREO_ACTIVO', false),
        'sms' => (bool) env('COMUNICACIONES_SMS_ACTIVO', false),
        'whatsapp' => (bool) env('COMUNICACIONES_WHATSAPP_ACTIVO', false),
    ],

    // Orden en que se prueban los canales cuando el destinatario no tiene preferido o no está disponible
    'orden' => array_values(array_filter(array_map('trim', explode(',', (string) env('COMUNICACIONES_ORDEN_CANALES', 'correo,sms,whatsapp'))))),

    'remitente' => [
        'direccion' => env('COMUNICACIONES_REMITENTE_DIRECCION', env('MAIL_FROM_ADDRESS', 'avisos@vida.local')),
        'nombre' => env('COMUNICACIONES_REMITENTE_NOMBRE', env('MAIL_FROM_NAME', 'VIDA')),
    ],

    // El texto de los avisos simulados se guarda para la bandeja de pruebas y se purga pasados estos días
    'dias_simulados' => 30,

    // Intentos del envío de un correo en cola antes de darlo por fallido
    'intentos_correo' => 3,
];
