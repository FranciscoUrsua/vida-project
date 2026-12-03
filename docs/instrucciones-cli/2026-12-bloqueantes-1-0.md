# Instrucciones CLI — Bloqueantes de la versión 1.0

**Origen:** bloque 2 del BACKLOG reorganizado el 27 nov 2026 («Bloqueantes de la 1.0»).
**Estado:** decisiones B1 a B23 tomadas por el Delegado Digital el 3 dic 2026. **Pendientes de confirmar:** el diseño de B1 y B8 (propuesto a partir de su respuesta) y la confirmación sobre la baja de actividades (C1). Fases 1, 5 y 6: no empezar sin esa confirmación.
**Requisito previo:** encargo «Low hanging fruit» cerrado (`docs/instrucciones-cli/2026-11-low-hanging-fruit.md`).
**Tests:** TF-BLQ-01 a TF-BLQ-62 (al final).

**Organización:** ocho fases (0 a 7). **Cada fase es un encargo cerrado:** termina con suite en verde, CI «Calidad de código» en verde, CHANGELOG, SESSION, BACKLOG actualizado, push y despliegue en verde. No empieces una fase con la anterior a medias.
Orden: 0 → 2 → 3 (las personas protegidas se apoyan en las policies de la fase 2). Las fases 1, 4, 5 y 6 son independientes entre sí y se pueden hacer en cualquier orden después de la 0. La fase 7 va la última (usa el correo de la fase 1 y la vigilancia mira lo construido en las demás).

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. Lo marcado como *fuera de alcance* no se toca. Sin funcionalidad nueva fuera de lo que se lista. **BD compartida con staging (B22):** nada de `demo:reset`, `migrate:fresh` ni `db:seed` general; las migraciones de datos informan antes de cuántas filas tocan.

**Antes de empezar:** `CLAUDE.md`, `SESSION.md`, `BACKLOG.md`, `docs/design-system/SKILL.md`, `docs/modulo-usuarios-permisos.md`, `docs/modulo-tipo-centro.md` y su addenda D1 (RN-15 a RN-19), `docs/instrucciones-cli/2026-11-correcciones-staging-ronda1.md` (R1–R4), `docs/instrucciones-cli/2026-11-low-hanging-fruit.md` (L1–L12), `docs/modulo-agenda.md`, `docs/modulo-agenda-centro.md`, `docs/modulo-citas.md`, `docs/modulo-documentos.md`, `docs/modulo-auditoria.md`, `docs/decisiones-tecnicas.md` §17 y §18.

---

## Decisiones (3 dic 2026)

### Autenticación

| Id | Decisión |
|---|---|
| **B1** | **Módulo de comunicaciones por correo, configurable por `.env`** (VIDA debe poder usarlo otra organización). *Diseño pendiente de confirmar:* módulo nuevo `Comunicaciones` sobre el sistema de correo de Laravel (no reimplementa transportes: SMTP o cualquier transporte que Laravel admita, con las variables `MAIL_*` estándar). Añade: interruptor `COMUNICACIONES_CORREO_ACTIVO` (por defecto `false`), remitente configurable, plantillas con el logotipo y el nombre de la aplicación de `Configuracion`, envío en cola, registro de envíos (tipo, usuario destinatario, estado, error, fecha; **nunca** el token ni el cuerpo) y el comando `comunicaciones:probar-correo {email}`. Primeros usos: recuperación de contraseña estándar y aviso «Tu contraseña se ha cambiado». Con el correo inactivo, o si el usuario no tiene correo, sigue el atajo actual (`AvisoContrasenaOlvidada`). Los avisos de alertas y las comunicaciones con el ciudadano lo usarán más adelante (fuera de alcance) |
| **B2** | **Contraseñas:** se mantiene la política provisional (12 caracteres con letras y números, distinta de la actual). Bloqueo temporal de 15 minutos tras 5 intentos fallidos en 15 minutos por identificador e IP, con un mensaje que no revele si el usuario existe. Sin caducidad periódica. **Cambio obligatorio en el primer acceso** de la contraseña asignada por `adm_usuarios` (pendiente del BACKLOG, independiente del correo). La confirmación formal con el Ayuntamiento la lleva el Delegado Digital |

### Permisos

| Id | Decisión |
|---|---|
| **B3** | **Supervisión sola** ve en la ficha el **resumen de prestaciones activas** (nombre y estado) y **no** ve las atenciones |
| **B4** | `DocumentoResource` se cierra a la supervisión sola, igual que la ficha desde R2 |
| **B5** | `CiudadanoPolicy::create()` y `delete()` se igualan con `update()`: la supervisión solo bloquea si el usuario no tiene otro rol con el permiso. `dir.ciam` y `dir.css` vuelven a ver «Alta de ciudadano/a» |
| **B6** | Se retira la excepción `supervisa` de `PlanDeIntervencionService::exigirAperturaDelPrincipal` si el paso 0 confirma que R1 la hace innecesaria |
| **B7** | `cambiarManual()` sigue exigiendo supervisión **adscrita** al centro (las UO superiores no atienden; los casos son del centro). Sin excepción para la bandeja |
| **B8** | **Tipos de slot:** el catálogo global lo gestiona solo `adm_sistema`. *Diseño pendiente de confirmar:* cada **Tipo de Centro** elige qué tipos de slot pueden usar sus centros (lo gestiona `adm_sistema`, como el resto del tipo); los horarios de un centro solo ofrecen los de su tipo. Una migración asigna a cada tipo de centro los tipos de slot que usan hoy los horarios de sus centros. Sin selección, el tipo no ofrece ninguno (se evita la ambigüedad «todas / ninguna» de las fichas del tipo) |
| **B9** | **Aprobación de roles:** se admite la supervisión de la **misma UO** (la dirección aprueba al coordinador de su centro). Se corrige §2.8 de `modulo-usuarios-permisos.md`. Sin cambios en el resto de reglas |
| **B10** | El supervisor de una UO padre ve a los equipos de las UO descendientes en avisos y seguimiento (un usuario de UO superior actúa según su rol sobre todas las descendientes) |

### Personas protegidas

| Id | Decisión |
|---|---|
| **B11** | `colectivo_extra_protegido` lo marca automáticamente el alta VVG. Además, `intervencion` y la dirección del centro lo marcan desde la ficha con motivo obligatorio, auditado. **Desmarcar: solo la dirección del centro**, también con motivo |
| **B12** | La agenda (la del profesional, el cuadrante y la Agenda del centro) muestra el nombre de una persona protegida con la **misma regla que la ficha para cada rol**. Resuelve el caso del encargo cerrado |
| **B13** | Un documento compartido manda por la persona **más restrictiva**: si el usuario no puede ver a alguna de las personas vinculadas protegidas, no abre el documento |

### Datos cifrados

| Id | Decisión |
|---|---|
| **B14** | Las filas antiguas de `audits` con valores en claro **se borran**: son datos de prueba. Comando de un solo uso que se niega a ejecutarse en producción |
| **B15** | **Índice de búsqueda ciego con prefijos:** huellas HMAC (clave propia, distinta de la de cifrado) de cada palabra normalizada de nombre y apellidos y de sus prefijos de 3 o más letras, más la huella de la fecha de nacimiento. Sustituye el filtrado en PHP sobre 500 registros. Conviene informar a la DPD (lo hace el Delegado Digital; no bloquea) |

### Agenda

| Id | Decisión |
|---|---|
| **B16** | Al adscribir a un profesional a un centro con cuadrante publicado, se generan automáticamente sus líneas y huecos desde hoy hasta fin de mes según su perfil horario, sin tocar nada existente, y se avisa a la supervisión |
| **B17** | **Un hueco por franja que admite varios tipos de cita:** si una franja tiene varios tipos de slot, se crea un solo slot que admite la unión de sus tipos de cita; al ocuparlo se ocupa la hora |

### Documentos y firma

| Id | Decisión |
|---|---|
| **B18** | Validación criptográfica completa, número de colegiado y AutoFirma integrada: **después de la 1.0**. En la 1.0 solo se añade: el DNI del titular del certificado debe coincidir con el del autor del informe |
| **B19** | La retención `intervencion_cerrada` se crea al **cerrar la Historia Social** (no cada plan). El plazo lo fija cada tipo documental (`conservacion_anyos`), pendiente del archivo municipal |
| **B20** | Clave maestra: la 1.0 sale con la clave en el servidor, fuera del repositorio y del `.env`, en un fichero con permisos restringidos, copia de seguridad separada y procedimiento de rotación documentado. KMS o HSM en la 1.x |

### No se abordan

| Id | Decisión |
|---|---|
| **B21** | ENS: no se aborda mientras VIDA esté en desarrollo |
| **B22** | Local y staging siguen compartiendo la BD (más cómodo para el desarrollo). Siguen vigentes las precauciones |
| **B23** | `PrestacionesSeeder` carga las 113 prestaciones de `docs/referencia/prestaciones-guia-2026.json` y deja de tener datos de prueba; los tests usan factorías. **Solo crea las que falten**: no sobrescribe prestaciones existentes (en staging hay revisiones hechas a mano) |

### Por confirmar

| Id | Pregunta |
|---|---|
| **C1** | La baja de una actividad cancela sus sesiones programadas futuras con «Actividad dada de baja: <motivo>» y avisa (implementado sin estar en las instrucciones de la fase 6). ¿Se queda así? |

Anota las decisiones en `SESSION.md` al empezar y llévalas a `docs/decisiones-pendientes.md` como decididas el 3 dic.

---

## Fuera de alcance

- ENS (B21) y BD de desarrollo propia (B22).
- Federación con LDAP/AD; avisos de alertas por correo; comunicaciones con el ciudadano (B1: el módulo queda preparado para ellos).
- Validación criptográfica completa de la firma, número de colegiado y AutoFirma integrada (B18).
- KMS o HSM (B20).
- Las pruebas de la ronda 2 en staging las hacen personas del Área: el CLI solo prepara la lista de casos (cierre de la fase 7).
- Revisar a mano las vías de acceso de las 113 prestaciones y configurar unidades tramitadoras y centros reales: son tareas manuales (al final).
- Cambiar datos de usuarios, centros o casos de staging salvo lo que se lista.

---

## Fase 0 — Verificación e inventario (sin cambios de código)

1. `git pull` y **suite completa**. Anota los fallos previos.
2. **Estado del bloque 2 del BACKLOG:** para cada entrada, si sigue pendiente tras los encargos posteriores al 27 nov (low hanging fruit, cabecera de la persona, intervención comunitaria, Agenda del centro). Informa de lo que ya esté resuelto.
3. **Autenticación (B1, B2):** cómo se hace hoy el login (¿Fortify, Breeze, propio?), si ya hay limitación de intentos y con qué valores, cómo asigna `adm_usuarios` una contraseña, si existe algún mailer configurado y cuántos usuarios de staging no tienen correo. ¿Tiene ya el proyecto una estructura de módulos donde encaje `Comunicaciones`?
4. **Permisos (fase 2):** para cada decisión B3 a B10, dónde se decide hoy (fichero y línea) y qué cambiaría. Lista de rutas que aún usan `role:` y de comprobaciones `hasRole()` en código. Para B6, si R1 deja la excepción `supervisa` sin casos de uso (con qué usuario o combinación seguiría haciendo falta).
5. **Personas protegidas (B11–B13):** dónde se lee `colectivo_extra_protegido`; qué pantallas de agenda muestran nombres (agenda del profesional, cuadrante, Agenda del centro, detalle de cita) y con qué regla; cómo decide hoy el controlador de documentos compartidos.
6. **Auditorías en claro (B14):** qué modelos tienen atributos cifrados, desde qué fecha `AuditObserver` copia los valores cifrados, y cuántas filas de `audits` tienen valores en claro (por modelo). Si no hay forma fiable de distinguirlas por fecha, propón el criterio y **espera confirmación**.
7. **Búsqueda (B15):** todos los sitios que filtran ciudadanos por nombre en PHP (buscador, panel de redacción de Mensajes, buscador de Intervención, filtro de la auditoría de accesos, `MotorMatching`, citación, Agenda del centro…) y cuántos ciudadanos hay en staging. Cómo se guardan nombre, apellidos y fecha de nacimiento (casts).
8. **Agenda (B8, B16, B17):** modelo actual de `tipos_slot`, slots, horarios y su enlace con tipos de cita; cómo genera el materializador una franja con varios tipos; qué evento hay al crear una adscripción. **Propón el cambio de modelo para B17** (p. ej. tabla pivote de tipos de slot por slot) y **espera confirmación antes de la fase 5**.
9. **Firma (B18):** qué datos del certificado extrae hoy `ValidadorFirmaPdf` (¿el número de serie del titular, `serialNumber`, con el DNI?) y cuántos profesionales de staging no tienen DNI en su ficha. Si son muchos, **para y avisa**: la comprobación les impediría subir informes.
10. **Documentos (B19, B20):** si existe un evento de cierre de la Historia Social; cómo carga hoy `ProveedorClavesLocal` la clave (`DOCUMENTOS_CLAVE_MAESTRA`) y si el cifrado es por sobre (clave de datos por documento envuelta con la maestra), lo que decide cómo de cara es la rotación.
11. **Producción (fase 7):** qué hay ya en `docs/decisiones-tecnicas.md` §18 y en el repositorio sobre despliegue (scripts, PM2, crontab); qué comprobaciones de salud existen.

**Entrega de la fase 0:** un informe con los puntos 2 a 11 y las dos propuestas que esperan confirmación (puntos 6 y 8). Sin commits.

---

## Fase 1 — Correo y autenticación (B1, B2)

**Depende de:** confirmación del diseño de B1.

1. **Módulo `Comunicaciones`** según B1:
   - `config/comunicaciones.php` con `COMUNICACIONES_CORREO_ACTIVO`, remitente y nombre del remitente (con valores por defecto de `MAIL_FROM_*`). Documenta en `.env.example` todas las variables, también las `MAIL_*` estándar, con un ejemplo de SMTP comentado.
   - Un único punto de entrada (p. ej. `CorreoService::enviar(Mailable|Notification, destinatario)`) que comprueba el interruptor, encola el envío y lo registra. Ninguna otra parte de la aplicación envía correo directamente.
   - Plantilla base con el logotipo y el nombre de `Configuracion`, en español, accesible.
   - Tabla de registro de envíos (tipo, `user_id`, estado `encolado|enviado|fallido`, error, fechas). Sin cuerpo ni token.
   - Comando `comunicaciones:probar-correo {email}` que envía un correo de prueba y muestra el resultado o el error del transporte.
2. **Recuperación de contraseña:** con el correo activo y el usuario con correo, flujo estándar de Laravel (`Password::sendResetLink`, enlace con caducidad, mensaje neutro «Si el usuario existe, recibirá un correo»). Si no, `AvisoContrasenaOlvidada` como hoy. La pantalla no revela cuál de los dos caminos se siguió.
3. **Aviso de contraseña cambiada** por correo (si está activo) tras el cambio propio, la recuperación y la asignación por `adm_usuarios`.
4. **Cambio obligatorio en el primer acceso (B2):** al asignar `adm_usuarios` una contraseña, o tras recuperarla por el atajo, el usuario queda marcado y en su siguiente acceso solo puede ir a `CambiarContrasena` hasta cambiarla. Un usuario recién creado también.
5. **Bloqueo por intentos (B2):** 5 fallos en 15 minutos por identificador e IP → 15 minutos bloqueado, con mensaje neutro. Los fallos ya se auditan (L5); el bloqueo deja también su entrada.
6. Documenta el módulo en `docs/modulo-comunicaciones.md` (qué hace, variables, cómo probarlo, qué no hace todavía).

---

## Fase 2 — Cierre del modelo de permisos (B3–B10)

1. Aplica B3 a B7, B9 y B10 donde indicó el paso 0.4. Para B6, solo si el paso 0 lo confirmó.
2. **B8, parte de permisos:** `TipoSlotResource` solo para `adm_sistema` (la parte de Tipo de Centro va en la fase 5).
3. **Barrido `role:` → permisos** en las rutas que queden: Historia Social, plan, valoración, escala, ficha de valoración, `intervencion.buscar.index`, informes (`Modules/Documentos/routes/web.php`), solicitud de prestación y cualquier otra del paso 0.4. Lo que depende de una persona va por policy; lo demás, por permiso (R4.4). Si hace falta un permiso nuevo, en `RolesSeeder` (idempotente) y explicado en el informe.
4. **Test de arquitectura** que falle si una ruta operativa usa el middleware `role:`.
5. **Comprobaciones de rol en código** → permisos o policies: `FichaCiudadanoPage::puedeVerHistoria()`, `User::layoutOperativo()`, `User::accedeAlBackoffice()`, «Ir a HS», el tipo de atención oculto a `consulta_basica` y las excepciones de padrón PSH/VVG de `AltaCiudadano`. Si alguna no tiene equivalente claro en permisos, pregunta.
6. Para cada cambio de comportamiento visible, informa de qué usuarios de staging lo notan (p. ej. `coo.ciam` ve prestaciones; `dir.ciam` ve el alta).

---

## Fase 3 — Personas protegidas (B11–B13)

**Depende de:** fase 2.

1. **Marcar y desmarcar (B11):**
   - El alta VVG pone `colectivo_extra_protegido`.
   - Acción en la ficha para marcar (intervención con acceso a la persona y dirección del centro) y para desmarcar (solo la dirección del centro), con motivo obligatorio, por policy y auditada.
   - Al marcar, la persona queda protegida al instante en buscador, ficha y agenda para quien no la gestione (RN-17). Comprueba que no rompe el trabajo en curso de su profesional de referencia.
2. **Agenda (B12):** un único punto que decide cómo se muestra el nombre de una persona en la agenda, usando la regla de la ficha para el rol del usuario. Lo usan todas las pantallas del paso 0.5. La persona enmascarada se muestra como en el buscador.
3. **Documentos compartidos (B13):** el acceso exige poder ver a todas las personas vinculadas protegidas, no solo a una. Revisa también los listados (carpeta, panel de documentos) para que el documento no aparezca a quien no puede abrirlo.
4. Actualiza la regla en `modulo-documentos.md` y la de agenda en `modulo-agenda.md` y `modulo-agenda-centro.md`.

---

## Fase 4 — Datos cifrados: auditorías y búsqueda (B14, B15)

**Depende de:** criterio del paso 0.6 confirmado.

1. **Purga (B14):** comando `auditoria:purgar-en-claro` que borra las filas de `audits` del paso 0.6, con recuento antes y después y modo `--simular`. Se niega a ejecutarse con `APP_ENV=production`. Ejecútalo en staging tras mostrar el recuento simulado. Test que compruebe que las ediciones nuevas de un modelo con atributos cifrados no dejan valores en claro en `audits`.
2. **Índice ciego (B15):**
   - **Normalización única:** minúsculas, sin tildes ni diéresis, `ñ` → `n`, sin signos; separa por espacios y guiones (nombres compuestos y apellidos con guion).
   - **Huellas:** HMAC-SHA256 con `VIDA_INDICE_BUSQUEDA_CLAVE` (variable nueva, distinta de `APP_KEY` y de la clave de documentos) de cada palabra completa y de sus prefijos de 3 o más letras, por campo (nombre, primer apellido, segundo apellido). Huella de la fecha de nacimiento.
   - **Tabla** de tokens por ciudadano (`ciudadano_id`, campo, token), con índice por token. Se mantiene al crear, editar y dar de baja un ciudadano (observer), en la misma transacción.
   - **Búsqueda:** cada palabra escrita (mínimo 3 letras) se normaliza y se convierte en huella; resultados = ciudadanos que tienen todas las huellas (AND), con la fecha de nacimiento como filtro opcional. Orden: coincidencias de palabra completa antes que de prefijo; después, por apellidos descifrados solo sobre la página de resultados.
   - **Sustituye** el filtrado en PHP en todos los sitios del paso 0.7, también `MotorMatching` (`fecha_nacimiento_hash`) y el filtro y orden por ciudadano de la auditoría de accesos. Se mantienen las reglas de enmascaramiento de protegidos.
   - Comando `busqueda:reindexar` (todos o un ciudadano), idempotente, que sirve también para la rotación de la clave. Ejecútalo en staging.
   - Prueba de volumen: con 50 000 ciudadanos de factoría, la búsqueda por dos palabras responde en menos de 300 ms en local; informa de la medida.
3. Documenta en `modulo-ciudadania.md` cómo funciona el índice, qué revela (que dos personas comparten una palabra o un prefijo, no el texto) y cómo se rota la clave.

---

## Fase 5 — Agenda (B8, B16, B17)

**Depende de:** confirmación del diseño de B8 y del modelo de B17 (paso 0.8).

1. **Tipos de slot por tipo de centro (B8):** selección en el formulario del Tipo de Centro (solo `adm_sistema`), migración que asigna los tipos en uso, y horarios de centro que solo ofrecen los de su tipo. Si un horario existente usa un tipo que su tipo de centro no tendría, la migración lo asigna igualmente e informa.
2. **Slot multitipo (B17):** según el modelo confirmado. El materializador crea un solo slot por franja con la unión de los tipos de cita de sus tipos de slot. La citación (bandeja, Agenda del centro, cita directa) ofrece el hueco para cualquiera de esos tipos de cita, y al ocuparlo queda ocupado para todos. Migración: comprueba que no hay slots superpuestos del mismo profesional; si los hay, **para y avisa** antes de fusionarlos.
3. **Personal nuevo (B16):** al crear una adscripción a un centro con cuadrante publicado del mes en curso (y del siguiente, si ya está publicado), se generan sus líneas y huecos desde hoy según su perfil horario, sin tocar lo existente; aviso a la supervisión del centro con el resultado. Sin perfil horario: no se genera nada y el aviso lo dice. Lo mismo en `CuadranteSupervisorPage` con una acción manual «Añadir al cuadrante publicado» para los casos en que se cree el perfil después.
4. Actualiza `modulo-agenda.md` y `modulo-tipo-centro.md`.

---

## Fase 6 — Documentos, firma y catálogos (B18, B19, B20, B23, C1)

**Depende de:** C1 confirmada; paso 0.9 sin bloqueo.

1. **Titular del certificado (B18):** `ValidadorFirmaPdf` extrae el DNI o NIE del titular (normalizado con la forma canónica de L4) y lo compara con el documento del autor. Si no coincide: rechazo con mensaje claro («El certificado con el que se ha firmado no es el del autor del informe»). Si el autor no tiene DNI en su ficha: rechazo que pide completarlo. Se aplica también al PISO firmado.
2. **Retención (B19):** al cerrar una Historia Social, `RetencionService::retener()` con motivo `intervencion_cerrada` sobre los documentos vinculados a sus personas en esa historia. Al reabrirla, la retención se levanta. Comprueba con `documentos:proponer-destruccion` que un documento retenido no se propone.
3. **Clave maestra (B20):**
   - `ProveedorClavesLocal` lee la clave de un fichero (`DOCUMENTOS_CLAVE_MAESTRA_FICHERO`, p. ej. `/etc/vida/clave-documentos`, propietario `www-data`, permisos `0400`). Se mantiene `DOCUMENTOS_CLAVE_MAESTRA` solo como alternativa para local y tests, con un aviso en el log si se usa fuera de ellos.
   - Si el cifrado es por sobre (paso 0.10), comando `documentos:rotar-clave` que vuelve a envolver las claves de datos con la clave nueva; si no, documenta el procedimiento y deja el comando en el BACKLOG.
   - Pasa staging al fichero (sin cambiar la clave) y comprueba que se abren documentos antiguos y nuevos.
4. **`PrestacionesSeeder` (B23):** carga las 113 desde el JSON creando solo las que falten (por código), sin tocar las existentes, con el catálogo `prestacion.categoria` de la guía. Retira los datos de prueba y la prestación `DER-PIA` del seeder; los tests que dependían de ellos pasan a factorías. Ejecútalo en staging con `--class` y comprueba que no cambia ninguna prestación existente (recuento y suma de comprobación antes y después).
5. **C1:** según la respuesta. Si se confirma, sin cambios de código: anótalo en `modulo-centros.md` (o donde se documenten las actividades) como regla.

---

## Fase 7 — Preparación de producción

1. **Documento `docs/puesta-en-produccion.md`** (runbook), con: requisitos del servidor; variables de entorno obligatorias (incluidas las de B1, B15 y B20); creación del fichero de clave; reglas AppArmor de qpdf y gs y cómo comprobarlas tras cada `apt upgrade`; `StreamMaxLength` de clamd mayor que el tamaño máximo de subida; `APP_DEBUG=false`; primera importación del callejero y activación de `geocoder.proveedor = callejero`; seeders que se ejecutan y los que **no** (herramientas de prueba del área jurídica, mundos demo); comprobaciones después del despliegue.
2. **Planificador y cola:** ficheros de ejemplo en el repositorio (`deploy/`) para cron.d (`schedule:run` como `www-data`) y para el worker con systemd (o supervisor), con reinicio automático y `queue:restart` en el despliegue. Sustituyen al crontab y PM2 de un usuario personal (`decisiones-tecnicas.md` §18).
3. **Vigilancia del sistema:** comando `sistema:vigilar`, programado cada hora, que comprueba: que el planificador se ha ejecutado en la última hora (latido), trabajos fallidos en la cola, antigüedad de la última importación del callejero (más de 40 días), que clamd responde, que qpdf y gs pueden leer la zona temporal (prueba con un PDF mínimo) y espacio en disco. Si algo falla: alerta de VIDA a `adm_sistema` y, si el correo está activo, correo. Sin repetir la misma alerta mientras siga el mismo fallo.
4. **Checklist de salida** al final del runbook, con todo lo anterior y las tareas manuales de abajo.

---

## Cierre de cada fase

1. Suites tocadas y suite completa sin fallos nuevos; CI «Calidad de código» en verde. `npm run build` y `ui:auditar` en verde si se tocaron vistas.
2. **BACKLOG:** retira lo hecho del bloque 2 (queda en el CHANGELOG). Lo que quede a medias o salga nuevo, anotado con fecha en su entrada.
3. Documentación, solo donde cambie el comportamiento:
   - Fase 1: `modulo-comunicaciones.md` (nuevo) y `modulo-usuarios-permisos.md` (contraseñas, bloqueo, primer acceso).
   - Fase 2: `modulo-usuarios-permisos.md` (B3–B10, §2.8, barrido) y `modulo-ciudadania.md` (ficha para supervisión).
   - Fase 3: `modulo-ciudadania.md`, `modulo-documentos.md`, `modulo-agenda.md`, `modulo-agenda-centro.md`.
   - Fase 4: `modulo-auditoria.md` y `modulo-ciudadania.md`.
   - Fase 5: `modulo-agenda.md`, `modulo-tipo-centro.md`.
   - Fase 6: `modulo-documentos.md`, `modulo-prestaciones.md`.
   - Fase 7: `puesta-en-produccion.md` (nuevo) y `decisiones-tecnicas.md` §18.
4. CHANGELOG y SESSION. Push y despliegue en verde.
5. **Al cerrar la fase 7:** lista de casos del guion de pruebas (`docs/guion-pruebas-staging-2026-11.md`) que hay que repetir en la ronda 2, y casos nuevos propuestos para lo hecho en este encargo (permisos, protegidas, búsqueda, agenda, correo). No se añaden al guion sin confirmación.

## Criterios de finalización (del encargo completo)

1. TF-BLQ-01 a 62 en verde, con los negativos comprobados.
2. Ninguna ruta operativa con `role:` (test de arquitectura en verde).
3. Bloque 2 del BACKLOG vacío salvo B21, B22, las tareas manuales y lo aplazado a la 1.x por decisión.
4. Runbook de producción completo y revisado por el Delegado Digital.

---

## Tareas manuales, fuera del CLI

- Pedir a IAM las credenciales SMTP (o el transporte que ofrezca) y probarlas con `comunicaciones:probar-correo`.
- Confirmar la política de contraseñas con el Ayuntamiento (B2).
- Informar a la DPD del índice de búsqueda (B15).
- Revisar a mano las vías de acceso y los tipos de centro de las 113 prestaciones; configurar las unidades tramitadoras reales y los centros reales (tipo, ámbito y modo; igual para todos los del mismo tipo).
- Ronda 2 de pruebas en staging, con la lista que prepara el CLI al cerrar la fase 7.

---

# Tests — TF-BLQ-01 a TF-BLQ-62

**Convenciones:** PHPUnit con `#[Test]`, PostgreSQL (`vida_testing`), Dado / Cuando / Entonces. Datos: `CircuitoTestSetup` y `TipoCentroTestSetup`. Ubicación junto a los tests del módulo afectado. **[negativo]** = debe fallar sin la protección. `Mail::fake()` y `Queue::fake()` donde corresponda.

## Fase 1 — Correo y autenticación

**TF-BLQ-01 — Correo inactivo no envía** **[negativo]:** con `COMUNICACIONES_CORREO_ACTIVO=false`, `CorreoService::enviar()` no encola nada y no lanza error.
**TF-BLQ-02 — Correo activo encola y registra:** se encola el mensaje y queda una fila `encolado` sin cuerpo ni token.
**TF-BLQ-03 — Fallo del transporte:** un error del transporte deja la fila `fallido` con el error.
**TF-BLQ-04 — Recuperación con correo:** usuario con correo y correo activo → se envía el enlace; `AvisoContrasenaOlvidada` no se dispara.
**TF-BLQ-05 — Recuperación sin correo:** correo inactivo, o usuario sin correo → se dispara `AvisoContrasenaOlvidada`; la respuesta en pantalla es la misma que en TF-BLQ-04.
**TF-BLQ-06 — Usuario inexistente** **[negativo]:** misma respuesta en pantalla; no se envía nada.
**TF-BLQ-07 — Enlace caducado o usado** **[negativo]:** no permite cambiar la contraseña.
**TF-BLQ-08 — Aviso de contraseña cambiada:** tras el cambio propio y tras la asignación por `adm_usuarios`, se envía el aviso (correo activo).
**TF-BLQ-09 — Primer acceso obligatorio:** tras una contraseña asignada por `adm_usuarios`, el usuario solo puede abrir `CambiarContrasena`; cualquier otra ruta redirige allí. Tras cambiarla, navega con normalidad.
**TF-BLQ-10 — Bloqueo por intentos:** el sexto intento fallido en 15 minutos se rechaza aunque la contraseña sea correcta; a los 15 minutos vuelve a entrar. Mensaje igual para usuario existente e inexistente.
**TF-BLQ-11 — Comando de prueba:** `comunicaciones:probar-correo` informa del éxito o del error del transporte.

## Fase 2 — Permisos

**TF-BLQ-12 — Supervisión sola ve prestaciones activas:** `$coordIgualdad` ve el resumen de prestaciones activas en la ficha.
**TF-BLQ-13 — Supervisión sola sin atenciones** **[negativo]:** no ve atenciones ni por la ficha ni por URL.
**TF-BLQ-14 — `DocumentoResource` cerrado** **[negativo]:** la supervisión sola no lista ni abre documentos en el backoffice.
**TF-BLQ-15 — Alta para supervisión con intervención:** la directora (intervención + supervisión) ve «Alta de ciudadano/a» y da de alta; supervisión sola **[negativo]** no.
**TF-BLQ-16 — Baja con otro rol:** igual que TF-BLQ-15 para `delete()`.
**TF-BLQ-17 — Excepción `supervisa` retirada** (si aplica B6): la supervisión no adscrita no abre el plan principal.
**TF-BLQ-18 — Referencia desde UO superior** **[negativo]:** una coordinación de UO superior no cambia la referencia, tampoco desde la bandeja.
**TF-BLQ-19 — Tipos de slot solo para `adm_sistema`** **[negativo]:** la supervisión de un centro no abre `TipoSlotResource`.
**TF-BLQ-20 — Aprobación en la misma UO:** la dirección de un centro aprueba el rol del coordinador de su centro.
**TF-BLQ-21 — Supervisor de UO padre:** recibe y ve el seguimiento de los equipos de una UO descendiente.
**TF-BLQ-22 — Sin `role:` en rutas operativas:** test de arquitectura.
**TF-BLQ-23 — Rutas migradas a policy** (data provider con cada ruta del paso 2.3): el usuario con permiso entra; sin permiso **[negativo]**, 403 propio.
**TF-BLQ-24 — Comprobaciones en código:** «Ir a HS» y `puedeVerHistoria()` responden por policy: un usuario con el permiso y sin el rol `intervencion` (rol de prueba) ve el enlace.

## Fase 3 — Personas protegidas

**TF-BLQ-25 — Alta VVG protege:** el alta VVG deja `colectivo_extra_protegido` marcado.
**TF-BLQ-26 — Marcar con motivo:** intervención con acceso marca a una persona con motivo; queda auditado. Sin motivo **[negativo]**, se rechaza.
**TF-BLQ-27 — Desmarcar solo la dirección:** la dirección desmarca con motivo; un TS **[negativo]** no ve la acción ni puede llamarla.
**TF-BLQ-28 — Efecto inmediato:** tras marcar, `$coordIgualdad` ve a la persona enmascarada en el buscador.
**TF-BLQ-29 — Agenda enmascara:** en el cuadrante y en la Agenda del centro, un usuario que no gestiona a la persona protegida ve el nombre enmascarado; su profesional y la dirección, con identidad.
**TF-BLQ-30 — Encargo cerrado** **[negativo]:** el profesional de encargo con el encargo cerrado ve la cita enmascarada.
**TF-BLQ-31 — Documento compartido restrictivo** **[negativo]:** un documento vinculado a una persona protegida y a otra que no lo es no se abre ni aparece en la carpeta para quien no puede ver a la protegida.
**TF-BLQ-32 — Documento compartido con acceso:** quien puede ver a las dos lo abre.

## Fase 4 — Datos cifrados

**TF-BLQ-33 — Purga simulada:** `--simular` informa del recuento y no borra nada.
**TF-BLQ-34 — Purga en producción** **[negativo]:** con `APP_ENV=production` el comando se niega.
**TF-BLQ-35 — Auditorías nuevas cifradas:** editar un `Ciudadano` y una ficha deja en `audits` valores cifrados, no en claro.
**TF-BLQ-36 — Normalización:** «José María», «JOSE MARIA» y «jose-maria» producen las mismas huellas; «Muñoz» y «munoz», también.
**TF-BLQ-37 — Búsqueda por prefijo:** «garc lop» encuentra a «García López» y no a «García Martín» **[negativo]**.
**TF-BLQ-38 — Menos de 3 letras:** una palabra de 2 letras no se busca y la pantalla lo indica.
**TF-BLQ-39 — Fecha de nacimiento:** el filtro por fecha de nacimiento reduce los resultados a la persona correcta.
**TF-BLQ-40 — Sin texto en claro** **[negativo]:** la tabla de tokens no contiene ningún nombre ni prefijo en claro (comprobación sobre una persona de prueba).
**TF-BLQ-41 — Mantenimiento:** al cambiar el apellido, la búsqueda por el antiguo ya no la encuentra y por el nuevo sí.
**TF-BLQ-42 — Más de 500:** con 600 ciudadanos, el buscador encuentra al número 600.
**TF-BLQ-43 — Protegidas en la búsqueda:** una persona protegida encontrada por el índice sigue enmascarada para quien no la gestiona.
**TF-BLQ-44 — Reindexar:** `busqueda:reindexar` con una clave nueva deja la búsqueda funcionando; dos ejecuciones dejan el mismo resultado.
**TF-BLQ-45 — Auditoría de accesos:** el filtro por ciudadano usa el índice y devuelve los accesos de esa persona.

## Fase 5 — Agenda

**TF-BLQ-46 — Tipos de slot del tipo de centro:** el horario de un centro solo ofrece los tipos de slot de su tipo; uno no asignado **[negativo]** no se puede elegir.
**TF-BLQ-47 — Migración de tipos en uso:** cada tipo de centro queda con los tipos de slot que usaban sus centros.
**TF-BLQ-48 — Un slot por franja:** con dos tipos de slot en la misma franja, el materializador crea un solo slot que admite los tipos de cita de ambos.
**TF-BLQ-49 — Ocupar ocupa la hora** **[negativo]:** tras dar una cita de un tipo, el hueco no se ofrece para el otro tipo.
**TF-BLQ-50 — Personal nuevo:** al adscribir a un profesional con perfil horario a un centro con cuadrante publicado, tiene huecos desde hoy hasta fin de mes y la supervisión recibe el aviso; las citas existentes de otros no cambian.
**TF-BLQ-51 — Sin perfil horario:** no se genera nada y el aviso lo dice.
**TF-BLQ-52 — Añadir al cuadrante publicado:** la acción manual genera los huecos de un profesional cuyo perfil se creó después; repetirla no duplica.

## Fase 6 — Documentos, firma y catálogos

**TF-BLQ-53 — Firma del autor:** un informe firmado con el certificado del autor se acepta.
**TF-BLQ-54 — Firma de otra persona** **[negativo]:** con un certificado de otro titular se rechaza con el mensaje de B18. También en el PISO firmado.
**TF-BLQ-55 — Autor sin DNI** **[negativo]:** se rechaza pidiendo completar el DNI.
**TF-BLQ-56 — Retención al cerrar la historia:** al cerrar la Historia Social, sus documentos quedan retenidos y `documentos:proponer-destruccion` no los propone; al reabrirla, la retención se levanta.
**TF-BLQ-57 — Clave desde fichero:** con `DOCUMENTOS_CLAVE_MAESTRA_FICHERO` se cifra y descifra un documento; un fichero ilegible da un error claro, sin exponer la ruta al usuario.
**TF-BLQ-58 — Rotación** (si se implementa): tras `documentos:rotar-clave`, los documentos anteriores se abren con la clave nueva.
**TF-BLQ-59 — Seeder sin sobrescribir** **[negativo]:** con una prestación existente modificada, `PrestacionesSeeder` no la cambia; crea las que faltan; dos ejecuciones dejan lo mismo.

## Fase 7 — Producción

**TF-BLQ-60 — Vigilancia, planificador parado:** sin latido en la última hora, `sistema:vigilar` crea una alerta a `adm_sistema`; una segunda ejecución con el mismo fallo **[negativo]** no la repite.
**TF-BLQ-61 — Vigilancia, callejero antiguo:** con la última importación de hace 41 días, alerta.
**TF-BLQ-62 — Vigilancia con todo bien:** sin alertas.

## Tabla de estado

| Fase | Tests | Estado |
|---|---|---|
| 0 — Verificación | — (informe) | |
| 1 — Correo y autenticación | TF-BLQ-01..11 | |
| 2 — Permisos | TF-BLQ-12..24 | |
| 3 — Personas protegidas | TF-BLQ-25..32 | |
| 4 — Datos cifrados | TF-BLQ-33..45 | |
| 5 — Agenda | TF-BLQ-46..52 | |
| 6 — Documentos, firma y catálogos | TF-BLQ-53..59 | |
| 7 — Producción | TF-BLQ-60..62 | |
