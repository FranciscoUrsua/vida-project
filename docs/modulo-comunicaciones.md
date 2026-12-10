# Módulo Comunicaciones

**Qué hace.** Es el único sitio de VIDA que envía algo fuera de la aplicación. Punto de entrada: `Comunicaciones::avisar(Destinatario, Aviso)`.
- Un `Aviso` es un mensaje lógico con su texto por canal: correo (asunto, líneas y un botón opcional), SMS (160 caracteres como máximo, validado) y WhatsApp (plantilla con nombre y variables).
- El `Destinatario` lleva sus datos (correo, teléfono) y un canal preferido opcional (P9e: hoy nadie lo rellena). `Destinatario::deUsuario()` toma el correo del usuario y el teléfono profesional.
- **Canales:** el correo es real (sistema de correo de Laravel, en cola, con 3 intentos). El SMS y el WhatsApp son simulados: no salen de VIDA y se ven en la bandeja de pruebas.
- **Elección del canal:** el preferido si está activo y hay datos; si no, el siguiente de `COMUNICACIONES_ORDEN_CANALES`. Sin ninguno, el aviso no se envía, queda como `sin_canal` y quien llama aplica su alternativa (p. ej. `AvisoContrasenaOlvidada`).
- **Registro** (`envios_aviso`): aviso, canal, destinatario (`user_id` o referencia), estado (`encolado`, `enviado`, `simulado`, `fallido`, `sin_canal`), error y fechas. Del correo real nunca se guardan el cuerpo ni los tokens. De los simulados se guarda el texto, que se purga a los 30 días (tarea diaria a las 03:40, `comunicaciones:purgar-simulados`).
- **Bandeja de pruebas** (backoffice, Sistema → «Bandeja de pruebas de avisos», solo `adm_sistema`): los avisos simulados, con los enlaces con token enmascarados.
- **Usos en la 1.0:** el enlace de recuperación de contraseña (solo por correo); «Tu contraseña se ha cambiado» (tras el cambio propio, el enlace y la asignación por `adm_usuarios`); y los fallos nuevos de `sistema:vigilar` a cada `adm_sistema`.

**Avisos, no notificaciones (P9f).** Lo que envía VIDA es un aviso: una comunicación sin efectos jurídicos. «Notificación» queda reservado a las notificaciones formales de la Ley 39/2015 (arts. 40 a 46), que VIDA no hace (BACKLOG 3.2). En la interfaz y en los textos se dice «aviso»; los nombres internos de Laravel (`Notification`) no cambian. Lo comprueba TF-CIE-40.

**Variables** (`config/comunicaciones.php`, `.env.example`): `COMUNICACIONES_CORREO_ACTIVO`, `COMUNICACIONES_SMS_ACTIVO` y `COMUNICACIONES_WHATSAPP_ACTIVO` (todas `false` por defecto), `COMUNICACIONES_ORDEN_CANALES` (`correo,sms,whatsapp`), `COMUNICACIONES_REMITENTE_DIRECCION` y `COMUNICACIONES_REMITENTE_NOMBRE`, y las `MAIL_*` estándar de Laravel.

**Cómo probarlo.** `php artisan comunicaciones:probar correo persona@madrid.es` envía un aviso de prueba y muestra el estado (`encolado`, `sin_canal`…). Con la cola en marcha, el estado pasa a `enviado` o a `fallido` (con el error). `php artisan comunicaciones:probar sms 600000000` deja el texto en la bandeja de pruebas.

**Qué no hace todavía.** No envía nada a ciudadanos. No guarda preferencias de canal ni consentimientos (P9e). No tiene adaptadores reales de SMS ni de WhatsApp. No hace notificaciones formales. Todo ello está en el BACKLOG, 3.2.
