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

## PD-2026-12-03-05

- **Fecha y hora:** 2026-12-03 13:30 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 2 (B3–B10)
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md`: §2.8 (aprobación de roles) y matriz de permisos de `supervision`
- **Texto actual (literal):** §2.8: «UO superior» como única UO cuya supervisión aprueba roles
- **Texto propuesto:**
  - §2.8: «Aprueba la supervisión de la misma UO o de una UO superior (la dirección aprueba al coordinador de su centro, B9)».
  - Matriz de `supervision`: sin `atencion.leer`, `atencion.leer_ajeno` ni `agenda.tipos_slot_gestionar`.
  - Reglas nuevas:
    - la supervisión sola no ve atenciones, documentos ni informes del backoffice (este último, por `documento.ver_carpeta`);
    - de las prestaciones solo ve el resumen de las activas;
    - con otro rol que lo conceda, da de alta y de baja (B5);
    - el plan principal y la referencia los toca solo la supervisión adscrita (B6, B7);
    - el supervisor de una UO superior avisa a las UO descendientes, recibe sus escaladas si no tienen supervisor propio y ve su seguimiento (B10);
    - ninguna ruta usa `role:` (TF-BLQ-22).
- **Motivo:** fase 2 de `2026-12-bloqueantes-1-0.md` (punto 3 del cierre de fase).
- **Estado:** pendiente

## PD-2026-12-03-06

- **Fecha y hora:** 2026-12-03 13:30 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 2 (B3, B5)
- **Fichero y sección:** `docs/modulo-ciudadania.md`, ficha de la persona para la supervisión
- **Texto actual (literal):** la supervisión ve la ficha en lectura con prestaciones y atenciones (R2)
- **Texto propuesto:** «La supervisión sola ve la ficha en lectura: el bloque "Prestaciones activas" (nombre y estado), sin "Otras prestaciones", solicitudes ni atenciones. Con `intervencion` además, ve la ficha completa y "Alta de ciudadano/a".»
- **Motivo:** B3 y B5 de `2026-12-bloqueantes-1-0.md`.
- **Estado:** pendiente

## PD-2026-12-03-07

- **Fecha y hora:** 2026-12-03 16:30 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 3 (B11)
- **Fichero y sección:** `docs/modulo-ciudadania.md`, colectivo especialmente protegido
- **Texto actual (literal):** el indicador `colectivo_extra_protegido` sin regla de quién lo escribe
- **Texto propuesto:** «Lo marca el alta VVG y, desde la ficha, intervención que gestiona a la persona o la dirección del centro (supervisión adscrita al centro de su historia), con motivo obligatorio. Lo retira solo la dirección del centro, con motivo. Cada cambio queda en `protecciones_ciudadano` (inmutable, motivo cifrado) y en la auditoría; la historia social hereda y sigue la protección de la persona.»
- **Motivo:** B11 de `2026-12-bloqueantes-1-0.md`.
- **Estado:** pendiente

## PD-2026-12-03-08

- **Fecha y hora:** 2026-12-03 16:30 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 3 (B13)
- **Fichero y sección:** `docs/modulo-documentos.md`, acceso a un documento vinculado a varias personas
- **Texto actual (literal):** regla provisional «basta con poder ver a una persona vinculada»
- **Texto propuesto:** «Un documento compartido manda por la persona más restrictiva: si el usuario no puede ver a alguna persona protegida vinculada, no lo abre, no lo descarga y no le aparece en la carpeta, el encargo ni la solicitud de prestación (`DocumentoPolicy::vePersonasProtegidas`).»
- **Motivo:** B13 de `2026-12-bloqueantes-1-0.md`.
- **Estado:** pendiente

## PD-2026-12-03-09

- **Fecha y hora:** 2026-12-03 16:30 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 3 (B12)
- **Fichero y sección:** `docs/modulo-agenda.md` (agenda del profesional, detalle de la cita, bandeja, ausencias y reasignación) y `docs/modulo-agenda-centro.md` (privacidad)
- **Texto actual (literal):** sin regla para el nombre de la persona citada fuera de la agenda del centro
- **Texto propuesto:** «El nombre de la persona citada sigue la regla de la ficha para el rol del usuario (`PresentacionPersona::nombreEnAgenda`): la protegida que no puede ver sale como "Persona con protección especial", sin documento ni teléfono; en la agenda del centro, como "Cita" (RN-AC-04). Vale también para el profesional de encargo con el encargo cerrado.»
- **Motivo:** B12 de `2026-12-bloqueantes-1-0.md`.
- **Estado:** pendiente


## PD-2026-12-03-10

- **Fecha y hora:** 2026-12-03 19:30 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 4 (B15, paso 3)
- **Fichero y sección:** `docs/modulo-ciudadania.md`, nueva sección «Búsqueda de personas: índice ciego»
- **Texto actual (literal):** sin sección; la búsqueda por nombre se describía como filtrado en PHP sobre 500 registros descifrados
- **Texto propuesto:** «**Cómo funciona.** Nombre, apellidos y fecha de nacimiento están cifrados. Para buscarlos, `ciudadano_tokens_busqueda` guarda por persona huellas HMAC-SHA256 (clave `VIDA_INDICE_BUSQUEDA_CLAVE`, distinta de `APP_KEY` y de `DOCUMENTOS_CLAVE_MAESTRA`) de cada palabra normalizada del nombre, el primer y el segundo apellido (minúsculas, sin tildes ni diéresis, ñ → n, sin signos, separadas por espacios y guiones), de sus prefijos de 3 o más letras y de la fecha de nacimiento. El observer de `Ciudadano` rehace las filas al crear, editar, dar de baja o recuperar. La búsqueda convierte cada palabra escrita de 3 letras o más en su huella y devuelve las personas que tienen todas (AND), con la fecha de nacimiento como filtro opcional; ordena primero por palabras completas y después por apellidos descifrados, solo sobre los resultados. Lo usan el buscador, la citación y la agenda del centro, mensajes, unidad de convivencia, relaciones, Mis casos, el detector de duplicados (`MotorMatching`, por la huella de la fecha) y el filtro por ciudadano de la auditoría de Supervisión. El enmascaramiento de protegidas no cambia. **Qué revela.** Quien lea la tabla sabe que dos personas comparten una palabra o un prefijo, o la fecha de nacimiento (misma huella), y cuántas palabras y de qué longitud tiene cada nombre; no el texto sin la clave. **Rotar la clave.** Cambiar `VIDA_INDICE_BUSQUEDA_CLAVE` (la misma en todos los entornos que comparten BD) y lanzar `php artisan busqueda:reindexar`, idempotente; hasta que termina, la búsqueda por nombre no encuentra a quien no se ha reindexado. Una persona: `busqueda:reindexar {id}`. **Límite.** La ordenación por ciudadano de la auditoría de Supervisión sigue descifrando los nombres del ámbito: una huella no se puede ordenar.»
- **Motivo:** B15 de `2026-12-bloqueantes-1-0.md` (paso 3 de la fase 4). Conviene informar a la DPD (lo hace el Delegado Digital).
- **Estado:** pendiente

## PD-2026-12-03-11

- **Fecha y hora:** 2026-12-03 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 1 parcial (B2)
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md`, nueva sección «Contraseñas y acceso»
- **Texto actual (literal):** sin sección sobre la política de contraseñas, el bloqueo ni el primer acceso
- **Texto propuesto:** «**Política (provisional, B2).** Al menos 12 caracteres, con letras y números, y distinta de la actual. Sin caducidad periódica. La confirmación con el Ayuntamiento la lleva el Delegado Digital. **Cambio obligatorio.** La contraseña que pone `adm_usuarios` en el backoffice, al dar de alta un usuario o al cambiársela, marca `users.debe_cambiar_contrasena`. Mientras esté marcada, el usuario solo puede abrir «Cambiar contraseña» y cerrar la sesión, tanto en la aplicación como en `/admin` (middleware `ExigirCambioContrasena`). Al cambiarla sigue el acceso normal: la bienvenida si es su primer acceso, o su página de inicio. Los usuarios creados por seeders o por consola no quedan marcados. Recuperar la contraseña por el atajo sin correo (`AvisoContrasenaOlvidada`) termina en una contraseña asignada, así que también obliga a cambiarla. **Bloqueo por intentos.** Cinco fallos en 15 minutos con el mismo identificador desde la misma IP bloquean ese identificador en esa IP durante 15 minutos, aunque después se escriba la contraseña correcta. El mensaje es el mismo exista o no la cuenta: «Demasiados intentos fallidos. Vuelve a intentarlo dentro de 15 minutos.» El login operativo y el del backoffice comparten la cuenta de fallos (`LimiteIntentosAcceso`). Un acceso correcto antes del bloqueo pone la cuenta a cero. El inicio del bloqueo queda en la auditoría (`acceso_bloqueado`), una sola vez.»
- **Motivo:** B2 de `2026-12-bloqueantes-1-0.md` (fase 1, cierre: `modulo-usuarios-permisos.md`).
- **Estado:** pendiente
