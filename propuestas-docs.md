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

## PD-2026-12-03-12

- **Fecha y hora:** 2026-12-03 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 5 (B8, B17 rediseñado, B16)
- **Fichero y sección:** `docs/modulo-agenda.md`, secciones de materialización de slots y del cuadrante
- **Texto actual (literal):** la materialización crea una rejilla por cada tipo de slot del horario del centro, con su duración y su porcentaje de urgencias
- **Texto propuesto:** «**Rejilla única (DS-2026-12-03-07 y 11).** Cada franja de la jornada se divide en huecos de la duración de cita del tipo de centro (`duracion_cita_min`), todos del tipo de slot de las citas (`tipo_slot_citas_id`). El último `porcentaje_urgencias` % de cada franja queda en reserva de urgencias. No se crea un hueco que se solape con otro del profesional. Sin tipo de slot de citas no se genera nada, y la publicación lo avisa. El horario del centro ya no tiene tipos de slot. `agenda:regenerar-rejilla [--simular]` pasa los cuadrantes publicados a la rejilla única: borra desde mañana los huecos libres sin cita, los vuelve a generar, vuelve a bloquear los eventos y aplica los ajustes. **Ajustes de la supervisión.** En el cuadrante, la supervisión del centro (`CuadranteMesPolicy::ajustar`) cambia una hora por otro de los tipos de slot del tipo de centro, para un profesional y unos días de la semana del mes (`ajustes_cuadrante`). Se aplica desde mañana. La parte de un hueco de cita que el ajuste no cubre pasa al tipo del tiempo sobrante (`tipo_slot_resto_id`). Una cita confirmada se queda: ese día el ajuste no se aplica y se lista para reprogramarla. Quitar el ajuste devuelve las citas desde mañana. Los ajustes pasan al cuadrante del mes siguiente. **Personal nuevo (B16, DS-2026-12-03-08).** Al verificar la supervisión el perfil horario, el profesional se añade al cuadrante publicado del mes (y del siguiente si está publicado) desde ese día, sin tocar lo existente, y la supervisión recibe un aviso. Con el perfil pendiente no se añade nada, y el aviso de adscripción lo dice. En el cuadrante, «Añadir al cuadrante publicado» hace lo mismo a mano, y repetirlo no duplica. **Tipo de cita genérico.** «cita» solo se da en huecos de Entrevista (DS-2026-12-03-12).»
- **Motivo:** fase 5 de `2026-12-bloqueantes-1-0.md` (paso 4: actualizar `modulo-agenda.md`).
- **Estado:** pendiente

## PD-2026-12-03-13

- **Fecha y hora:** 2026-12-03 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 5 (B8)
- **Fichero y sección:** `docs/modulo-tipo-centro.md`, configuración heredada del tipo
- **Texto actual (literal):** sin parámetros de citas ni tipos de slot en el tipo de centro
- **Texto propuesto:** «**Citas (B8).** El tipo de centro fija, para todos sus centros, la duración de la cita (`duracion_cita_min`, de 10 a 240, 30 por defecto), la reserva de urgencias (`porcentaje_urgencias`, de 0 a 100, 20 por defecto), el tipo de slot de las citas (`tipo_slot_citas_id`; sin él no hay huecos), el tipo de slot del tiempo sobrante (`tipo_slot_resto_id`) y los tipos de slot con que la supervisión puede ajustar el cuadrante (`tipo_centro_tipo_slot`). Solo los edita `adm_sistema`, en la sección «Citas» del formulario. Se leen por `ConfiguracionEfectivaCentro` (`duracionCita`, `porcentajeUrgencias`, `tipoSlotCitas`, `tipoSlotResto`, `tiposSlot`). Un tipo de slot de baja no se usa.»
- **Motivo:** fase 5 de `2026-12-bloqueantes-1-0.md` (paso 4: actualizar `modulo-tipo-centro.md`).
- **Estado:** pendiente

## PD-2026-12-03-14

- **Fecha y hora:** 2026-12-03 23:20 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 6, paso 1 (B18)
- **Fichero y sección:** `docs/modulo-documentos.md` § 2.4 Informe (fila `firmante_certificado` y párrafo «Transiciones»), y `docs/modulo-usuarios-permisos.md` § Profesional
- **Texto actual (literal):** «Titular (nombre común) del certificado de la firma, según `pdfsig` (fase 5, F5-2)» · «`borrador → firmado` (PDF firmado que supera `ValidadorFirmaPdf`, solo el autor)»
- **Texto propuesto:** añadir tras «Transiciones»: «**Titular del certificado (B18).** `ValidadorFirmaPdf` lee el DNI o NIE del titular del `serialNumber` del sujeto (`IDCES-12345678Z` en los certificados de la FNMT) o, si no está, del final del nombre común (`APELLIDOS NOMBRE - 12345678Z`), y lo compara en forma canónica (L4) con `profesionales.dni` del autor. Si no coinciden: «El certificado con el que se ha firmado no es el del autor del informe.» Si el certificado no trae DNI, se rechaza (`titular_sin_dni`). Si el autor no tiene DNI en su ficha, se para antes de abrir el PDF y le pide completarlo (`autor_sin_dni`, DS-2026-12-03-04). El PISO firmado (2.5) es un escaneo con firma manuscrita y no se comprueba (DS-2026-12-03-13).» En Profesional: «`dni` (texto, cifrado con el cast `encrypted`, forma canónica de L4, regla `DniNie` con letra de control). Lo rellena quien da el alta: `ProfesionalResource` en el backoffice y «Añadir profesional» en «Mi equipo». Opcional; sin él no se firman informes.»
- **Motivo:** fase 6 de `2026-12-bloqueantes-1-0.md` (cierre: actualizar `modulo-documentos.md`); `ValidadorFirmaPdf::validar()` y `dniDelTitular()`, `Profesional::setDniAttribute()`.
- **Estado:** pendiente

## PD-2026-12-03-15

- **Fecha y hora:** 2026-12-03 23:50 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 6, paso 2 (B19)
- **Fichero y sección:** `docs/modulo-documentos.md` § retenciones (`documento_retenciones`, motivo `intervencion_cerrada`); `docs/modulo-usuarios-permisos.md` § catálogo de permisos (Historia Social); `docs/modulo-intervencion.md` § Historia Social (estados)
- **Texto actual (literal):** `historia.cerrar` — «Cerrar o reactivar una Historia Social»; en documentos, la retención `intervencion_cerrada` sin hito que la cree.
- **Texto propuesto:** «**Cierre y reapertura de la Historia Social (B19, DS-2026-12-03-05).** La cierra un profesional con `historia.cerrar` y la reabre uno con `historia.reabrir` (los dos, del rol `intervencion`), desde un centro (R1) y con la historia en su ámbito (`HistoriaSocialPolicy::cerrar()` y `reabrir()`). No se cierra con prescripciones en curso (`HistoriaSocial::cerrar()`); no hay más condiciones. Al reabrir, vuelve a `abierta`. Lo hace `CierreHistoriaService`, desde la cabecera de la Historia Social («Cerrar historia» / «Reabrir historia»).» En documentos: «Al cerrar, `RetencionService::retenerPorCierreDeHistoria()` crea una retención `intervencion_cerrada` (retenedor: la historia) para cada documento no destruido con un vínculo activo con la persona de la historia o con sus planes y valoraciones. Dura, desde el cierre, los `conservacion_anyos` de su tipo documental, o es indefinida si el tipo no tiene plazo (DS-2026-12-03-13). Al reabrir, `levantarPorReaperturaDeHistoria()` pone `hasta` en ese momento; la retención no se borra. Las historias que ya estaban cerradas antes del 3 dic 2026 no tienen retención (DS-2026-12-03-13).» En permisos: `historia.cerrar` — «Cerrar una Historia Social»; `historia.reabrir` — «Reabrir una Historia Social cerrada» (`intervencion`).
- **Motivo:** fase 6 de `2026-12-bloqueantes-1-0.md` (cierre: actualizar `modulo-documentos.md`); DS-2026-12-03-05 y 13.
- **Estado:** pendiente

## PD-2026-12-03-16

- **Fecha y hora:** 2026-12-04 00:20 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 6, paso 3 (B20)
- **Fichero y sección:** `docs/modulo-documentos.md` § almacenamiento cifrado (clave maestra, `ProveedorClavesLocal`)
- **Texto actual (literal):** la clave maestra se lee de `DOCUMENTOS_CLAVE_MAESTRA`.
- **Texto propuesto:** «**Clave maestra (B20).** En servidor, la clave (`base64:` y 32 bytes) está en un fichero fuera del repositorio y del `.env`, propiedad de `www-data` y con permisos `0400` (`DOCUMENTOS_CLAVE_MAESTRA_FICHERO`, p. ej. `/etc/vida/clave-documentos`), con copia de seguridad separada de la BD y de los ficheros. Si está configurado, manda sobre `DOCUMENTOS_CLAVE_MAESTRA`, que queda para local y tests: fuera de ellos funciona, pero deja un aviso en el log. Un fichero ilegible para la custodia con un error que no muestra la ruta (la ruta va al log); un fichero legible por otros deja un aviso. **Rotación:** el cifrado es por sobre, así que rotar solo vuelve a envolver las claves de datos. (1) Se crea el fichero de la clave nueva; (2) `DOCUMENTOS_CLAVE_MAESTRA_FICHERO` apunta a la nueva y `DOCUMENTOS_CLAVES_ANTERIORES_FICHEROS` a la anterior (separadas por comas si hay varias), y `php artisan config:cache`; (3) `php artisan documentos:rotar-clave`, que informa de las versiones rotadas y de las que fallan; (4) con cero fallos, se quita la anterior de la configuración y `config:cache`; la copia de la clave anterior se conserva hasta comprobar las copias de seguridad. KMS o HSM, en la 1.x.»
- **Motivo:** fase 6 de `2026-12-bloqueantes-1-0.md` (paso 3 y cierre); `ProveedorClavesLocal`, `RotarClaveMaestraCommand`. El runbook de la fase 7 (`puesta-en-produccion.md`) recogerá la creación del fichero.
- **Estado:** pendiente

## PD-2026-12-03-17

- **Fecha y hora:** 2026-12-04 00:45 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 6, paso 4 (B23)
- **Fichero y sección:** `docs/modulo-prestaciones.md` § «Vía de acceso» (último párrafo) y § importación masiva del catálogo (línea «la carga inicial de las 112 prestaciones…»)
- **Texto actual (literal):** «`PrestacionesSeeder` añade la prestación de prueba `DER-PIA` (derivación al PIA, ofrecida en `css_general`) si existe el tipo de plan `pia`.» · «**Importación masiva del catálogo:** la carga inicial de las 112 prestaciones de Madrid se puede hacer mediante seeder o mediante una funcionalidad de importación desde Excel/CSV en Filament. Se difiere la decisión sobre la herramienta concreta, pero el seeder de datos iniciales es obligatorio para el despliegue base.»
- **Texto propuesto:** quitar la frase de `DER-PIA` y sustituir el segundo párrafo por: «**Catálogo inicial (B23).** `PrestacionesSeeder` carga las 113 fichas de la Guía de Prestaciones 2026 (`docs/referencia/prestaciones-guia-2026.json`, con vía de acceso, unidad tramitadora y tipos de centro) y las 22 categorías de la guía (`prestacion.categoria`; ya no las carga `CatalogosSistemaSeeder`). **Solo crea lo que falta**, por código, contando las prestaciones dadas de baja: no sobrescribe prestaciones ni categorías existentes, que pueden tener revisiones hechas a mano. No tiene datos de prueba ni la derivación `DER-PIA`: los tests crean sus prestaciones con la factoría. En staging se ejecutó el 4 dic 2026 con `--class` sin cambiar nada (113 prestaciones, 160 tipos de centro y 22 categorías, con la misma suma de comprobación antes y después).»
- **Motivo:** fase 6 de `2026-12-bloqueantes-1-0.md` (paso 4 y cierre: actualizar `modulo-prestaciones.md`).
- **Estado:** pendiente

## PD-2026-12-03-18

- **Fecha y hora:** 2026-12-04 00:45 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 6, paso 5 (C1)
- **Fichero y sección:** `docs/modulo-centros.md` § «Ciclo de vida (F6-5)»
- **Texto actual (literal):** «Una actividad se da de baja con motivo (`activa = false`, `fecha_baja`, `motivo_baja`), deja de admitir inscripciones y sus sesiones programadas futuras se cancelan.»
- **Texto propuesto:** «Una actividad se da de baja con motivo (`activa = false`, `fecha_baja`, `motivo_baja`), deja de admitir inscripciones y sus sesiones programadas futuras se cancelan con el motivo «Actividad dada de baja: <motivo>», con los mismos efectos que cancelar una sesión (inscripciones a baja y aviso a quien inscribió o prescribió). Es regla confirmada (C1, DS-2026-12-03-10); la implementa `CicloVidaActividadService`.»
- **Motivo:** fase 6 de `2026-12-bloqueantes-1-0.md`, paso 5: «C1 confirmada: sin cambios de código, se documenta como regla».
- **Estado:** pendiente

## PD-2026-12-07-01

- **Fecha y hora:** 2026-12-07 17:25 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 7, puntos 1 y 4 (runbook y checklist de salida)
- **Fichero y sección:** `docs/puesta-en-produccion.md` (nuevo)
- **Texto actual (literal):** no existe.
- **Texto propuesto:** el contenido de `deploy/puesta-en-produccion.md`, sin el bloque de cita inicial («Borrador…»). Al moverlo, borrar `deploy/puesta-en-produccion.md` y cambiar en `deploy/README.md` «El procedimiento completo de puesta en producción va en el runbook» por «… va en `docs/puesta-en-produccion.md`». Añadir la fila al mapa de documentación de `CLAUDE.md` §5 («Antes de montar o actualizar un servidor de producción»).
- **Motivo:** la fase 7 pide el runbook en `docs/`, que Claude CLI no puede escribir. El borrador cubre lo que piden los puntos 1 y 4: requisitos, variables (B15, B20 y la de B1 aplazada), fichero de clave, AppArmor y su revisión tras `apt upgrade`, `StreamMaxLength`, `APP_DEBUG=false`, callejero, seeders que sí y que no, comprobaciones y checklist. Hay que revisarlo con el Delegado Digital (criterio de finalización 4).
- **Estado:** pendiente

## PD-2026-12-07-02

- **Fecha y hora:** 2026-12-07 17:25 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 7, puntos 2 y 3 (planificador, cola y vigilancia)
- **Fichero y sección:** `docs/decisiones-tecnicas.md` § «Sección 18 — Procesos en segundo plano en el servidor: planificador por cron y cola con PM2», último párrafo
- **Texto actual (literal):** «**Pendiente (BACKLOG):** en producción, el cron y el worker irán en la configuración del servidor (cron.d y supervisor o systemd), no en el crontab y PM2 de un usuario personal.»
- **Texto propuesto:** sustituirlo por:
  «**Producción (bloqueantes de la 1.0, fase 7, 7 dic 2026).** El cron y el worker van en la configuración del servidor, con los ficheros de ejemplo de `deploy/`: `/etc/cron.d/vida` lanza `schedule:run` cada minuto como `www-data`, y `vida-queue.service` (systemd) el worker como `www-data`, con `Restart=always` y `--max-time=3600`. El despliegue sigue terminando con `queue:restart`. En producción todo corre como `www-data`, también los comandos de artisan que se lanzan a mano (`sudo -u www-data`). Staging sigue con el crontab y PM2 de `jupiter` hasta que se decida migrarlo.
  **Vigilancia.** `sistema:vigilar` comprueba cada hora el latido del planificador (tarea `sistema:latido` de cada minuto, en la caché), los trabajos fallidos, la antigüedad del callejero (más de 40 días), clamd (`PING`), que qpdf y gs leen un PDF mínimo en la zona temporal de ingesta y el espacio en disco (menos del 10 %). Lo lanza cron.d **fuera del planificador**, porque desde dentro no podría avisar de que el planificador está parado. Avisa a cada `adm_sistema` en VIDA, una vez por fallo mientras siga igual (los trabajos fallidos, otra vez si aparece uno nuevo), y deja el fallo en el log. El correo de la vigilancia espera a B1. Procedimiento en `docs/puesta-en-produccion.md`.»
- **Motivo:** la fase 7 pide actualizar §18 (cierre de la fase, punto 3). Código: `deploy/cron.d/vida`, `deploy/systemd/vida-queue.service`, `vida/app/Services/Sistema/VigilanciaSistema.php`, `vida/routes/console.php` (tarea `sistema:latido`).
- **Estado:** pendiente
