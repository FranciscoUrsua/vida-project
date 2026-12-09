# Propuestas de cambio en fuentes protegidas — VIDA 360

Claude CLI no edita `CLAUDE.md` ni nada bajo `docs/`. Cuando cree que uno de esos ficheros está desactualizado, es contradictorio o necesita un cambio, escribe aquí una propuesta. El desarrollador la revisa, la discute con Claude Web y, si procede, edita él el documento. Hasta entonces, el código sigue la versión vigente del documento.

Formato de identificador: `PD-AAAA-MM-DD-NN` (hora de Madrid; `NN` correlativo del día). Reglas: `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md` y `CLAUDE.md` §1.2.

Estados: `pendiente` · `aceptada` · `aceptada con cambios` · `rechazada`. El estado lo cambia el desarrollador, no Claude CLI. Una propuesta resuelta (aplicada o rechazada) se borra de este fichero: su rastro queda en git, en el commit que la aplicó. Aquí solo quedan las pendientes.

---

## Plantilla

## PD-AAAA-MM-DD-NN

- **Fecha y hora:** AAAA-MM-DD HH:MM (Europe/Madrid)
- **Tarea:**
- **Fichero y sección:**
- **Texto actual (literal):**
- **Texto propuesto:**
- **Motivo:**
- **Estado:** pendiente

---

<!-- Las propuestas nuevas se añaden debajo, de la más antigua a la más reciente. Las resueltas se borran (el historial está en git). -->

## PD-2026-12-09-01

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-tipo-centro.md`, §2 (tabla de propiedades del tipo), fila «Citas (B8)»
- **Texto actual (literal):** | Citas (B8) | Duración de la cita, reserva de urgencias, tipo de slot de las citas y del tiempo sobrante, y tipos de slot para ajustar el cuadrante (`duracion_cita_min`, `porcentaje_urgencias`, `tipo_slot_citas_id`, `tipo_slot_resto_id`, `tipo_centro_tipo_slot`). Ver §4 | Sí, con valor por defecto (30 min y 20 %); sin tipo de slot de citas no hay huecos |
- **Texto propuesto:** | Citas (B8) | Modo de agenda (`modo_agenda`: básico, estándar o avanzado; P1 del cierre de la 1.0, el tipo manda), duración de la cita, reserva de urgencias, tipo de slot de las citas y del tiempo sobrante, y tipos de slot para ajustar el cuadrante (`duracion_cita_min`, `porcentaje_urgencias`, `tipo_slot_citas_id`, `tipo_slot_resto_id`, `tipo_centro_tipo_slot`). Ver §4 | Sí, con valor por defecto (estándar, 30 min y 20 %); sin tipo de slot de citas no hay huecos |
- **Motivo:** P1 (`DS-2026-12-09-07` y `DS-2026-12-09-08`): el modo de agenda pasa al tipo de centro y lo gestiona `adm_sistema` en su formulario; `ConfiguracionEfectivaCentro::modoAgenda()`.
- **Estado:** pendiente

## PD-2026-12-09-02

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-tipo-centro.md`, §4, viñeta «El centro sigue teniendo su `HorarioCentro`»
- **Texto actual (literal):** - El centro sigue teniendo su `HorarioCentro` (`modulo-agenda.md` §2.1), porque ahí viven también los parámetros de agenda (modo de agenda, márgenes, umbral de ausencia prolongada, plazos de urgencia…). Lo que cambia es que su horario puede ser heredado del tipo o propio.
- **Texto propuesto:** - El centro sigue teniendo su `HorarioCentro` (`modulo-agenda.md` §2.1), porque ahí viven también los parámetros de agenda (márgenes, umbral de ausencia prolongada, plazos de urgencia…). Lo que cambia es que su horario puede ser heredado del tipo o propio. El modo de agenda es del tipo desde el 9 dic 2026 (P1): la columna `horarios_centro.modo_agenda` ya no se lee (su retirada, en el BACKLOG). El centro guarda además los umbrales del panel de supervisión (`umbral_ratio_carga`, `umbral_espera_dias`; null = el valor global), que edita la supervisión adscrita con la regla de D-1.
- **Motivo:** P1: modo de agenda en el tipo y umbrales del panel por centro.
- **Estado:** pendiente

## PD-2026-12-09-03

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-tipo-centro.md`, §5 (cierres), viñeta «Anular un cierre futuro»
- **Texto actual (literal):** … Las citas no cambian. Si el cuadrante de esas fechas ya está publicado, los huecos de esos días **no** se generan solos: volver a publicar un cuadrante publicado no hace nada y el materializador no repone huecos (pendiente en el BACKLOG).
- **Texto propuesto:** … Las citas no cambian. Si el cuadrante de esas fechas ya está publicado, se reponen los huecos de esos días (9 dic 2026, cierre de la 1.0): `CierreCalendarioService::anular()` llama a `ReposicionHuecosService` en el centro titular o en cada centro activo del tipo, que materializa solo esos días sin duplicar ni tocar lo existente, vuelve a bloquear los huecos de sus eventos y aplica los ajustes del cuadrante.
- **Motivo:** Fase 1, paso 3 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-09-04

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-agenda.md`, introducción (línea «El nivel de agenda de un centro se configura…») y §1 («Cada centro opera en uno de tres modos…»)
- **Texto actual (literal):** El nivel de agenda de un centro se configura en `HorarioCentro.modo_agenda` … / Cada centro opera en uno de tres modos, configurado en `HorarioCentro.modo_agenda`.
- **Texto propuesto:** El nivel de agenda de un centro lo fija su tipo de centro (`TipoCentro.modo_agenda`, que gestiona `adm_sistema`; `ConfiguracionEfectivaCentro::modoAgenda()`) … / Cada centro opera en uno de tres modos, el de su tipo de centro. (Y en el resto del documento: la tabla de `HorarioCentro` pierde `modo_agenda`; §UI, `HorarioCentroResource` ya no configura el modo; PF-10.3, el cambio de modo lo hace `adm_sistema` en el tipo).
- **Motivo:** P1: el modo de agenda pasa al tipo de centro.
- **Estado:** pendiente

## PD-2026-12-09-05

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-agenda.md`, eventos de agenda, viñeta «Bloqueo, liberación y recálculo»
- **Texto actual (literal):** - **Bloqueo, liberación y recálculo:** los hace `BloqueoAgendaEventoService` (no el modelo): `agregarProfesionales()`, `citasAfectadas()`, `liberar()`, `liberarTodo()` (al cancelar o borrar) y `recalcular($evento, $franjaAnterior)` (al cambiar fecha, hora, modalidad o desplazamiento). Un slot sigue bloqueado si lo cubre otro evento no cancelado del mismo profesional. Un evento cancelado no bloquea ni cubre.
- **Texto propuesto:** (Añadir al final:) Los eventos internos de la supervisión se crean y se editan con `EventoInternoService` (9 dic 2026), en una transacción: al editar, quien sale de la convocatoria recupera su franja anterior y el resto se recalcula; con citas confirmadas en la franja nueva, lo mismo que al crear (el hueco reservado no se toca).
- **Motivo:** Fase 1, paso 2 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-09-06

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-citas.md`, §3 (ciclo de vida), viñeta «Reprogramar», y tabla de permisos (fila «Cancelación retroactiva»)
- **Texto actual (literal):** - Reprogramar: quien gestiona citas elige el nuevo hueco. La cita original queda como reprogramada y libera su slot; la nueva la referencia. / | Cancelación retroactiva | — | — | — | ✅ |
- **Texto propuesto:** - Reprogramar: quien gestiona citas elige el nuevo hueco. La cita original queda como reprogramada y libera su slot; la nueva la referencia. Una cita cuya hora ya pasó solo la reprograma la supervisión, como la cancelación retroactiva (P2, 9 dic 2026; lo comprueban `CitaPolicy::reprogramar` y `CitacionService`). / | Cancelación y reprogramación retroactivas | — | — | — | ✅ |
- **Motivo:** P2 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-09-07

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-citas.md`, §3 (historial, «Cada acción sobre una solicitud o una cita genera un evento…»)
- **Texto actual (literal):** Cada acción sobre una solicitud o una cita genera un evento con quién la hizo (usuario, canal externo o sistema), por qué canal, a petición de quién (ciudadano, centro, profesional, sistema), el estado antes y después, y el motivo.
- **Texto propuesto:** (Añadir:) El canal es el real de la acción (P7, 9 dic 2026): presencial o teléfono cuando se actúa en nombre de la persona (dar cita en ventanilla o por teléfono, reprogramar o cancelar desde la Agenda del centro o el detalle de la cita, que lo piden); interno si no hay canal conocido, al citar desde la bandeja (`DS-2026-12-09-08`) y en las acciones automáticas; `api` en las del canal externo.
- **Motivo:** P7 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-09-08

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-agenda-centro.md`, RN-AC-09 y §3 (filtros)
- **Texto actual (literal):** **RN-AC-09 — Trazabilidad.** Las acciones dejan los eventos de siempre en el historial de la cita (`cita_eventos`, canal interno, como hoy). El canal **presencial** o **teléfono** que indica el usuario al dar cita (por defecto, presencial) queda en la solicitud (`DS-2026-12-02-09`). … / - filtros: … además, tipo de slot (modos estándar y avanzado), …
- **Texto propuesto:** **RN-AC-09 — Trazabilidad.** Las acciones dejan su evento en el historial de la cita (`cita_eventos`) con el canal que indica el usuario: **presencial** o **teléfono** al dar cita (por defecto, presencial; queda también en la solicitud, `DS-2026-12-02-09`), y presencial, teléfono o «sin la persona» (interno) al reprogramar y al cancelar (P7, 9 dic 2026). … / - filtros: … además, tipo de hueco con los tipos de slot permitidos del tipo de centro (B8; P6, 9 dic 2026): elegir uno muestra solo los huecos de ese tipo; sin tipos de slot en el tipo, o en modo básico, no sale, …
- **Motivo:** P6 y P7 del cierre de la 1.0.
- **Estado:** pendiente

---

## PD-2026-12-09-09

- **Fecha y hora:** 2026-12-09 22:30 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 2
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md`, §3 (supervisión), viñeta «La supervisión **sola** no ve atenciones (B3)…»
- **Texto actual (literal):** - La supervisión **sola** no ve atenciones (B3), ni documentos ni informes del backoffice (B4: `BackofficePolicy::verDocumentos()` exige además `documento.ver_carpeta`); con `intervencion` o `adm_sistema` además, sí.
- **Texto propuesto:** - La supervisión **sola** no ve atenciones (B3), ni documentos ni informes del backoffice (B4). Desde el 9 dic 2026 (`DS-2026-12-09-09`) `BackofficePolicy::verDocumentos()` exige `backoffice.acceder` y además `backoffice.documentos_ver` (solo `adm_sistema`) o `documento.ver_carpeta` (lo da `intervencion`): con `intervencion` además, la supervisión sí los ve.
- **Motivo:** P3 del cierre de la 1.0: `adm_sistema` pierde `documento.ver_carpeta` y la supervisión, `backoffice.documentos_ver`.
- **Estado:** pendiente

## PD-2026-12-09-10

- **Fecha y hora:** 2026-12-09 22:30 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 2
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md`, §4 (catálogo de permisos): tabla de documentos (fila `adm_sistema`) y línea de `backoffice.documentos_ver`; y la descripción del rol `adm_sistema`
- **Texto actual (literal):** | `adm_sistema` | `documento.ver_carpeta`, `documento.subir` | / backoffice.documentos_ver            # listados de documentos e informes del backoffice: adm_sistema, supervision
- **Texto propuesto:** | `adm_sistema` | `documento.subir` (`documento.ver_carpeta` retirado el 9 dic 2026, P3) | / backoffice.documentos_ver            # listados de documentos e informes del backoffice (metadatos): adm_sistema (retirado a supervision el 9 dic 2026, DS-2026-12-09-09). Y en la descripción de `adm_sistema`: sin `historia.leer` ni `documento.ver_carpeta` (P3): no lee la Historia Social ni abre el contenido de documentos e informes; en el backoffice ve las listas con sus metadatos (tipo, estado, fechas, autor), no su detalle, «Ver PDF» ni la descarga.
- **Motivo:** P3 del cierre de la 1.0 (`DS-2026-12-09-08`, respuesta 2, y `DS-2026-12-09-09`).
- **Estado:** pendiente

## PD-2026-12-09-11

- **Fecha y hora:** 2026-12-09 22:30 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 2
- **Fichero y sección:** `docs/modulo-documentos.md`, §Filament (backoffice), viñeta `DocumentoResource`, y párrafo «Acceso a documentos compartidos (B13…)»
- **Texto actual (literal):** - **`DocumentoResource`** — listado de documentos custodiados. / … no lo abre, no lo descarga y no le aparece en la carpeta, el encargo ni la solicitud de prestación (`DocumentoPolicy::vePe…
- **Texto propuesto:** - **`DocumentoResource`** — listado de documentos custodiados, sin los vinculados a una persona protegida que el usuario no puede ver (P4, 9 dic 2026: `getEloquentQuery()` con `CiudadanoPolicy::protegidasNoVisibles()`, la regla de `CiudadanoPolicy::view()` en SQL; unos 25 ms con 5.000 documentos). / (Añadir a la lista de sitios donde no aparece:) … ni en la lista de documentos del backoffice (P4).
- **Motivo:** P4 del cierre de la 1.0. La lista de informes del backoffice queda en el BACKLOG.
- **Estado:** pendiente

## PD-2026-12-09-12

- **Fecha y hora:** 2026-12-09 22:30 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 2
- **Fichero y sección:** `docs/modulo-auditoria.md`, §3.5 `AccesoExpediente`, primer párrafo
- **Texto actual (literal):** `App\Services\AccesoExpediente` es el punto único por el que las pantallas abren a una persona (cabecera de la persona, ficha, expediente, plan, valoración y ficha de valoración). …
- **Texto propuesto:** (Añadir:) Desde el 9 dic 2026 (P5 del cierre de la 1.0) también la anotan, con `contexto['pantalla']`, la Agenda del centro al abrir el detalle de una cita (`agenda_centro`, AC-5), la bandeja de citación al abrir una solicitud con «Buscar huecos» (`bandeja_citacion`, con `solicitud_id`) y el detalle de la cita (`cita`, con `cita_id`), solo si el usuario puede ver a la persona. Ver las listas no anota nada.
- **Motivo:** P5 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-09-13

- **Fecha y hora:** 2026-12-09 22:30 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 2
- **Fichero y sección:** `docs/modulo-agenda-centro.md`, RN-AC-09, última frase
- **Texto actual (literal):** La bandeja de citación hoy no registra ningún acceso.
- **Texto propuesto:** La bandeja de citación (al abrir una solicitud con «Buscar huecos») y el detalle de la cita (`CitaPage`) registran el acceso igual desde el 9 dic 2026 (P5 del cierre de la 1.0).
- **Motivo:** P5 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-09-14

- **Fecha y hora:** 2026-12-09 23:25 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 3
- **Fichero y sección:** `docs/puesta-en-produccion.md`, §7 (datos iniciales), párrafo «**No se ejecuta `php artisan db:seed` sin `--class`.**…» y criterio RB1 (c)
- **Texto actual (literal):** **No se ejecuta `php artisan db:seed` sin `--class`.** `DatabaseSeeder` mezcla catálogos con datos de ejemplo y crea usuarios de desarrollo con contraseñas conocidas. / … **(c)** datos de prueba o demo → nunca en producción.
- **Texto propuesto:** (Añadir tras el primer párrafo:) Desde el 9 dic 2026 (cierre de la 1.0, fase 3) los seeders de desarrollo o de prueba se niegan con `APP_ENV=production` antes de crear nada, con un mensaje que remite a `DatosInicialesSeeder` (trait `Database\Seeders\Concerns\SoloFueraDeProduccion`): `DatabaseSeeder`, `UsuariosSeeder`, `UoSeeder`, `CentroSeeder`, `AgendaSeeder`, `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder`, `HerramientasPruebaAreaJuridicaSeeder` y `Demo\AgendaCentroPruebaSeeder`. Un seeder nuevo de tipo (c) usa el trait.
- **Motivo:** Fase 3, paso 1 del cierre de la 1.0 (TF-CIE-22 y 23).
- **Estado:** pendiente

## PD-2026-12-09-15

- **Fecha y hora:** 2026-12-09 23:25 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 3
- **Fichero y sección:** `docs/puesta-en-produccion.md`, §6 (planificador, vigilancia y cola), viñeta «`sistema:vigilar` cada hora…»
- **Texto actual (literal):** - `sistema:vigilar` cada hora, **fuera del planificador**: comprueba el latido, los trabajos fallidos, la antigüedad del callejero (más de 40 días), clamd, qpdf/gs en la zona temporal y el disco (menos del 10 % libre). …
- **Texto propuesto:** - `sistema:vigilar` cada hora, **fuera del planificador**: comprueba el latido, los trabajos fallidos, la antigüedad del callejero (más de 40 días), clamd, qpdf/gs en la zona temporal, el disco (menos del 10 % libre), los centros activos sin la configuración mínima de agenda y, desde el 9 dic 2026 (P8), que haya algún colectivo protegido activo, algún tipo de plan principal activo y ninguna prestación activa sin tipo de centro. …
- **Motivo:** P8 del cierre de la 1.0 (`DS-2026-12-07-03`). La viñeta tampoco nombraba la configuración de centros (runbook, paso 4).
- **Estado:** pendiente

## PD-2026-12-10-01

- **Fecha y hora:** 2026-12-10 00:20 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 4
- **Fichero y sección:** `docs/modulo-comunicaciones.md` (documento nuevo)
- **Texto actual (literal):** (no existe)
- **Texto propuesto:**

  > # Módulo Comunicaciones
  >
  > **Qué hace.** Es el único sitio de VIDA que envía algo fuera de la aplicación. Punto de entrada: `Comunicaciones::avisar(Destinatario, Aviso)`.
  > - Un `Aviso` es un mensaje lógico con su texto por canal: correo (asunto, líneas y un botón opcional), SMS (160 caracteres como máximo, validado) y WhatsApp (plantilla con nombre y variables).
  > - El `Destinatario` lleva sus datos (correo, teléfono) y un canal preferido opcional (P9e: hoy nadie lo rellena). `Destinatario::deUsuario()` toma el correo del usuario y el teléfono profesional.
  > - **Canales:** el correo es real (sistema de correo de Laravel, en cola, con 3 intentos). El SMS y el WhatsApp son simulados: no salen de VIDA y se ven en la bandeja de pruebas.
  > - **Elección del canal:** el preferido si está activo y hay datos; si no, el siguiente de `COMUNICACIONES_ORDEN_CANALES`. Sin ninguno, el aviso no se envía, queda como `sin_canal` y quien llama aplica su alternativa (p. ej. `AvisoContrasenaOlvidada`).
  > - **Registro** (`envios_aviso`): aviso, canal, destinatario (`user_id` o referencia), estado (`encolado`, `enviado`, `simulado`, `fallido`, `sin_canal`), error y fechas. Del correo real nunca se guardan el cuerpo ni los tokens. De los simulados se guarda el texto, que se purga a los 30 días (tarea diaria a las 03:40, `comunicaciones:purgar-simulados`).
  > - **Bandeja de pruebas** (backoffice, Sistema → «Bandeja de pruebas de avisos», solo `adm_sistema`): los avisos simulados, con los enlaces con token enmascarados.
  > - **Usos en la 1.0:** el enlace de recuperación de contraseña (solo por correo); «Tu contraseña se ha cambiado» (tras el cambio propio, el enlace y la asignación por `adm_usuarios`); y los fallos nuevos de `sistema:vigilar` a cada `adm_sistema`.
  >
  > **Avisos, no notificaciones (P9f).** Lo que envía VIDA es un aviso: una comunicación sin efectos jurídicos. «Notificación» queda reservado a las notificaciones formales de la Ley 39/2015 (arts. 40 a 46), que VIDA no hace (BACKLOG 3.2). En la interfaz y en los textos se dice «aviso»; los nombres internos de Laravel (`Notification`) no cambian. Lo comprueba TF-CIE-40.
  >
  > **Variables** (`config/comunicaciones.php`, `.env.example`): `COMUNICACIONES_CORREO_ACTIVO`, `COMUNICACIONES_SMS_ACTIVO` y `COMUNICACIONES_WHATSAPP_ACTIVO` (todas `false` por defecto), `COMUNICACIONES_ORDEN_CANALES` (`correo,sms,whatsapp`), `COMUNICACIONES_REMITENTE_DIRECCION` y `COMUNICACIONES_REMITENTE_NOMBRE`, y las `MAIL_*` estándar de Laravel.
  >
  > **Cómo probarlo.** `php artisan comunicaciones:probar correo persona@madrid.es` envía un aviso de prueba y muestra el estado (`encolado`, `sin_canal`…). Con la cola en marcha, el estado pasa a `enviado` o a `fallido` (con el error). `php artisan comunicaciones:probar sms 600000000` deja el texto en la bandeja de pruebas.
  >
  > **Qué no hace todavía.** No envía nada a ciudadanos. No guarda preferencias de canal ni consentimientos (P9e). No tiene adaptadores reales de SMS ni de WhatsApp. No hace notificaciones formales. Todo ello está en el BACKLOG, 3.2.
- **Motivo:** Fase 4, paso 10 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-10-02

- **Fecha y hora:** 2026-12-10 00:20 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 4
- **Fichero y sección:** `docs/puesta-en-produccion.md`, §2 (variables de entorno), fila `MAIL_*`
- **Texto actual (literal):** | `MAIL_*` | sin configurar | El correo está aplazado (B1, `DS-2026-12-03-10`). Cuando se active, las credenciales SMTP de IAM y la prueba van en este apartado |
- **Texto propuesto:** | `MAIL_*` | SMTP de IAM | Credenciales SMTP de IAM (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`). Ejemplo comentado en `.env.example` |
  | `COMUNICACIONES_CORREO_ACTIVO` | `true` cuando haya SMTP | Activa el correo del módulo Comunicaciones (recuperación de contraseña, «contraseña cambiada», vigilancia). Con `false`, la recuperación avisa a la supervisión como antes. Comprobar con `php artisan comunicaciones:probar correo <dirección>` y ver el envío como `enviado` (cola en marcha) |
  | `COMUNICACIONES_SMS_ACTIVO`, `COMUNICACIONES_WHATSAPP_ACTIVO` | `false` | Simulados en la 1.0: si se activan, los textos solo van a la bandeja de pruebas |
  | `COMUNICACIONES_REMITENTE_DIRECCION`, `COMUNICACIONES_REMITENTE_NOMBRE` | dirección institucional sin respuesta | Remitente de los avisos por correo |
- **Motivo:** Fase 4, paso 10 del cierre de la 1.0 (sustituye el aplazamiento de B1).
- **Estado:** pendiente

## PD-2026-12-10-03

- **Fecha y hora:** 2026-12-10 00:20 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 4
- **Fichero y sección:** `docs/puesta-en-produccion.md`, §11 (checklist de salida)
- **Texto actual (literal):** - [ ] Credenciales SMTP de IAM y prueba del correo (cuando se active B1).
- **Texto propuesto:** - [ ] Credenciales SMTP de IAM en `MAIL_*`, `COMUNICACIONES_CORREO_ACTIVO=true` y `php artisan comunicaciones:probar correo <dirección>` con el envío en `enviado`.
- **Motivo:** Fase 4, paso 10 del cierre de la 1.0.
- **Estado:** pendiente
