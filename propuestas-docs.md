# Propuestas de cambio en fuentes protegidas — VIDA 360

Codex no edita `AGENTS.md`, `CLAUDE.md` ni nada bajo `docs/`. Cuando detecte que una fuente protegida está desactualizada, es contradictoria o necesita un cambio, escribe aquí una propuesta. El responsable la revisa con ChatGPT y, si la aprueba, puede editar el documento o encargar a ChatGPT la aplicación del cambio. Una PD pendiente no autoriza a apartarse de la versión vigente: si no es posible seguirla, Codex para y consulta al responsable.

Formato de identificador: `PD-AAAA-MM-DD-NN` (hora de Madrid; `NN` correlativo del día). Reglas vigentes: `AGENTS.md` §1.1. Origen histórico: `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md`.

Estados: `pendiente` · `aceptada` · `aceptada con cambios` · `rechazada`. El estado lo cambia el responsable, no Codex. Una propuesta resuelta (aplicada o rechazada) se borra de este fichero: su rastro queda en git, en el commit que la aplicó. Aquí solo quedan las pendientes.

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

## PD-2026-12-27-07

- **Fecha y hora:** 2026-12-27 23:55 (Europe/Madrid)
- **Tarea:** Bloqueantes 1.0, A (política de contraseñas).
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md` §2.10, primer párrafo.
- **Texto actual (literal):** «**Política (B2; decisión del 26–27 dic 2026, pendiente de implementación).**»
- **Texto propuesto:** «**Política (B2; decisión del 26–27 dic 2026, implementada el 27 dic 2026).**» y, al final del párrafo: «Se configura en Filament → Sistema → Configuración → «Política de contraseñas» (longitud mínima de 12 a 64 y requisitos de letras, números, mayúsculas y minúsculas, y símbolos). Se guarda en la clave `politica_contrasenas` de `organizacion_configuracion`; si no existe, rigen los valores iniciales. Único origen: `App\Services\Auth\PoliticaContrasenas`. El cambio queda en la auditoría (`cambio_politica_contrasenas`).»
- **Motivo:** reflejar lo implementado.
- **Estado:** pendiente

---

## PD-2026-12-27-08

- **Fecha y hora:** 2026-12-27 23:55 (Europe/Madrid)
- **Tarea:** Bloqueantes 1.0, A (política de contraseñas).
- **Fichero y sección:** `docs/manual-administracion/README.md` (apartado nuevo); `docs/manual-usuario/introduccion.md`, paso 3 del acceso; `docs/puesta-en-produccion.md`, lista de comprobación.
- **Texto actual (literal):** en la introducción, «Si es su primer acceso y se le pide cambiar la contraseña, hágalo antes de continuar.»; en la puesta en producción, «Política de contraseñas confirmada con el Ayuntamiento (B2).»
- **Texto propuesto:**
  - Manual de administración, «Política de contraseñas»: «La administración del sistema la configura en Sistema → Configuración → «Política de contraseñas». Puede fijar la longitud mínima (nunca menos de 12 caracteres) y exigir letras, números, mayúsculas y minúsculas, y símbolos. Se aplica a las contraseñas que se establezcan desde ese momento, también a las que asigna la administración de usuarios; nadie tiene que cambiar la que ya usa.»
  - Introducción, añadir: «La pantalla indica los requisitos que ha fijado su organización.»
  - Puesta en producción: «Política de contraseñas confirmada con el Ayuntamiento y configurada en Sistema → Configuración → «Política de contraseñas» (inicial: 12 caracteres, con letras y números).»
- **Motivo:** función nueva de administración, con efecto visible al cambiar la contraseña.
- **Estado:** pendiente

---

## PD-2026-12-27-09

- **Fecha y hora:** 2026-12-28 00:25 (Europe/Madrid)
- **Tarea:** Bloqueantes 1.0, B (aprobación independiente de roles).
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md` §§1.4, 2.8, 4.2, 4.3, índice de implementación y tabla de tests.
- **Texto actual (literal):** §1.4: «(§2.8; DS-2026-12-27-02, pendiente de implementación)»; §4.3: «La representación de las solicitudes, revisiones y resoluciones por ámbito, así como las ampliaciones de adscripción pendientes, se concretará en el modelo técnico del encargo de cierre de la 1.0; el esquema histórico de §4.2 no autoriza activaciones parciales.»; índice: «solicitudes que puede resolver un supervisor: scope `UsuarioRol::resolublesPor()`»; tabla: «Pendiente de adaptar a §2.8» (TF-USU-33 y 34).
- **Texto propuesto:**
  - §1.4: «(§2.8; DS-2026-12-27-02). Alargar la fecha de fin de una adscripción o cambiarle la UO también es ampliar: se rechaza y se añade una adscripción nueva.»
  - §2.8, al final: «Una solicitud pendiente se reformula si se deniega, si cambian las adscripciones del destinatario o si es anterior a este circuito. Una aprobación parcial solo cuenta mientras quien la dio siga siendo competente. En una ampliación de adscripción se aprueba solo la UO nueva.»
  - §§4.2 y 4.3: «`ampliaciones_adscripcion` guarda las adscripciones pendientes; al aprobarse crean la fila de `usuario_uo`. `aprobacion_revisiones` (número, autor, UO de origen, ámbito y motivo) y `aprobacion_resoluciones` (una por UO, con su base: `conjunto`, `centro` o `respaldo`) son inmutables y sirven a los roles y a las ampliaciones. Denegar no cambia el estado de `usuario_rol`, que sigue en `pendiente_aprobacion`; `denegado` solo queda en registros antiguos.»
  - Índice: «quién resuelve cada solicitud: `RequisitosAprobacion` y `SolicitudAprobablePolicy`; listados: `SolicitudesAprobacion::resolublesPor()`»
  - Tabla de tests: ✅ en TF-USU-33 y 34, y añadir TF-APR-01 a 11, 20 a 26 y 30 a 34.
- **Motivo:** reflejar lo implementado.
- **Estado:** pendiente

---

## PD-2026-12-27-10

- **Fecha y hora:** 2026-12-28 00:25 (Europe/Madrid)
- **Tarea:** Bloqueantes 1.0, B (aprobación independiente de roles).
- **Fichero y sección:** `docs/manual-usuario/supervision.md`, «Resolver aprobaciones»; `docs/manual-administracion/README.md` (apartado nuevo).
- **Texto actual (literal):** «Revise su motivo y ámbito, y apruebe o rechace conforme al procedimiento autorizado.»
- **Texto propuesto:**
  - Supervisión, añadir: «Las solicitudes de rol y de adscripción a otro centro las resuelve quien tiene los roles de supervisión y de administración de usuarios en una unidad superior. Si la persona trabaja en varios centros sin unidad superior común, aprueba cada centro y el rol no se activa hasta que lo hacen todos. No puede resolver lo que ha asignado usted ni lo que le afecta. Rechazar exige un motivo.»
  - Manual de administración, «Roles que necesitan aprobación»: «Al asignar uno, la persona conserva lo que tenía hasta que se apruebe. Si usted está en varias unidades, elija desde cuál lo asigna. Añadir otro centro a quien ya tiene uno de estos roles también queda pendiente. Si se rechaza, use «Reformular o retirar» en la ficha del usuario: explique el motivo y se pedirán de nuevo todas las aprobaciones.»
- **Motivo:** cambia quién aprueba y qué ocurre al rechazar.
- **Estado:** pendiente

---

## PD-2026-12-27-11

- **Fecha y hora:** 2026-12-28 01:15 (Europe/Madrid)
- **Tarea:** Bloqueantes 1.0, C (art. 156 y protección especial).
- **Fichero y sección:** `docs/modulo-consentimientos.md`, «Última revisión» y §6.2, punto 4; `docs/modulo-ciudadania.md` §6.3, «Propuesta tras revisar un consentimiento por la vía del art. 156»; `docs/manual-usuario/documentos.md`, «Gestionar consentimientos».
- **Texto actual (literal):** «pendiente de implementación» en los tres primeros; el manual no lo menciona.
- **Texto propuesto:**
  - Consentimientos y Ciudadanía: «implementada el 28 dic 2026» en lugar de «pendiente de implementación». En §6.2, añadir: «La mujer involucrada es quien firmó por esta vía y consta como mujer en su ficha (`Modules\Consentimientos\Services\PropuestaProteccion`).»
  - Manual: «Al revisar un consentimiento firmado por la vía del art. 156, VIDA360 puede proponerle valorar la protección especial del menor y de su madre. Marque a cada persona por separado, con su motivo, o continúe sin marcar: el consentimiento ya está revisado.»
- **Motivo:** reflejar lo implementado.
- **Estado:** pendiente

---

## PD-2026-12-28-01

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Cierre de capas y mundos — seeders históricos retirados.
- **Fichero y sección:** `docs/seeders.md` («`DatabaseSeeder` (desarrollo)», `AgendaSeeder`, Módulo Documentos, `DocumentosSeeder`, `IntervencionSeeder`); `docs/puesta-en-produccion.md` §7, tabla de datos; `docs/modulo-intervencion.md`, TF-INT-G02.
- **Texto actual (literal):** «Los seeders municipales, `CentroSeeder`, `AgendaSeeder`, `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder` y `PrestacionesSeeder` son piezas históricas conservadas para fixtures de tests o revisión de su migración a las capas correspondientes.»; en la puesta en producción, las filas «Estructura de UO, centros, red, horario y tipos de slot de ejemplo» y «Plantilla, parámetros, fichas y valoración de ejemplo»; en Intervención, «Acción: ejecutar `IntervencionSeeder`».
- **Texto propuesto:**
  - `seeders.md`: quitar `AgendaSeeder`, `DocumentosSeeder`, `ParametroInformeSeeder` e `IntervencionSeeder` de esa frase, borrar sus apartados y añadir: «Los ejemplos de agenda, plantilla y parámetros de informe y valoración ASP están en `vida/tests/Fixtures/Ejemplo*.php`, solo para tests. `FichasGeneralesSeeder` contiene las tres fichas generales y solo crea las que faltan.»
  - `puesta-en-produccion.md`: en la primera fila, dejar `UoSeeder` y `CentroSeeder` y quitar «horario y tipos de slot»; borrar la segunda. En «Plantillas de informe, fichas y tipos de valoración, parámetros de informe», quitar «y tipos de valoración»: no hay pantalla para ellos (DS-2026-12-28-01).
  - `modulo-intervencion.md`, TF-INT-G02: «La valoración de ejemplo usa las fichas generales. Acción: `FichasGeneralesSeeder` y `EjemploValoracionAsp`. Resultado: 3 fichas de valoración, sin cambiar las existentes, enlazadas en orden, con la primera obligatoria.»
- **Motivo:** reflejar lo implementado.
- **Estado:** pendiente

---

## PD-2026-12-28-02

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Cierre de capas y mundos — ejemplos de configuración.
- **Fichero y sección:** `docs/manual-administracion/README.md` (apartado nuevo, «Ejemplos de configuración inicial»); plan de implantación de Madrid.
- **Texto actual (literal):** no existe.
- **Texto propuesto:**
  - Manual: «Estos valores son ejemplos: sustitúyalos por los que apruebe su organización.
    - **Horario de centro:** lunes a viernes, apertura y atención de 9:00 a 19:00.
    - **Tipos de slot:** Entrevista TSR (45 min, 20 % para urgencias, cualquier origen); Primera atención SIA (30 min, 30 %, cualquier origen); Reunión de coordinación (60 min, 0 %, solo interno, requiere espacio). Elija en el tipo de centro cuál se usa para las citas.
    - **Plantilla de informe social:** una sección automática con los datos básicos del ciudadano y otra de texto libre obligatoria, «Valoración». Créela inactiva y actívela cuando el texto esté aprobado.
    - **Parámetros de informe:** `ciudad`, `nombre_sistema`, `web_municipal` y `telefono_atencion`, para usarlos como variables en las plantillas.»
  - Plan de implantación: «Confirmar con el Ayuntamiento si se usan los parámetros de informe `ciudad` (Madrid), `nombre_sistema` (Servicios Sociales Municipales), `web_municipal` (www.madrid.es) y `telefono_atencion` (010), y con qué valor. Se introducen en el backoffice, «Parámetros de informe»; el paquete no los incluye.»
- **Motivo:** conservar la información útil de los seeders retirados donde la usará quien configure una instalación.
- **Estado:** pendiente

---

## PD-2026-12-28-03

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Encargo 3, LF-01 — decisiones D-01, D-02 y D-05.
- **Fichero y sección:** `docs/design-system/README.md` («Títulos principales de la superficie operativa»); `docs/modulo-agenda.md` §2.9 («Indicador de pendientes»); `docs/modulo-intervencion.md` (tipos de plan); `docs/manual-usuario/` (planes y agenda); `docs/manual-administracion/README.md` (tipos de plan).
- **Texto actual (literal):** en el design system, «(DS-2026-12-27-03; pendiente de aplicar)»; en Agenda, «(DS-2026-12-27-07; pendiente de implementación)»; en el resto no existe.
- **Texto propuesto:**
  - Design system: quitar «pendiente de aplicar» y añadir: «El tamaño es `$vida-titulo-pagina`. El `h1` lo pone la pantalla, sin clases de tamaño; si no lo pone, lo es el título de la barra superior.»
  - Agenda: quitar «pendiente de implementación» y añadir: «Es el número de la entrada «Ausencias» del menú: citas de hoy canceladas por una ausencia, sin reasignar ni descartar, del centro supervisado.»
  - Intervención: «`propone_proteccion` (desactivado por defecto): mientras el plan es un borrador, propone a quien puede marcar a la persona que valore la protección especial, con motivo. No marca sola ni condiciona el plan (DS-2026-12-27-06).»
  - Manual de usuario: «Al abrir algunos planes, VIDA360 pregunta si la persona necesita protección especial. Escriba el motivo y pulse «Marcar protección especial», o «Continuar sin marcar». Puede marcarla después desde su ficha.»
  - Manual de administración: «Tipos de plan → «Proponer la protección especial al abrir un plan»: actívelo en los planes en los que conviene valorarla siempre, por ejemplo los de violencia de género.»
- **Motivo:** reflejar lo implementado.
- **Estado:** pendiente

---

## PD-2026-12-28-04

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Encargo 3, menores.
- **Fichero y sección:** `docs/design-system/README.md` (fechas y badges); `docs/modulo-tipo-centro.md` §3 (fichas de valoración) y RN-21; `docs/modulo-auditoria.md` §2; `docs/geocodificacion.md` §5.1; `docs/seeders.md` (roles sugeridos); `docs/manual-usuario/` y `docs/manual-administracion/README.md`.
- **Texto actual (literal):** en Tipo de Centro, «No (vacío = todas)» y «ni citas confirmadas futuras en sus slots de ese centro»; en el resto no existe lo que se propone.
- **Texto propuesto:**
  - Design system: «Las fechas abreviadas salen de `App\Support\FechaCorta` («14 abr 2026»). El color de un badge que depende de un valor sale de `Tono`; `ui:auditar` rechaza elegirlo en la vista.»
  - Tipo de Centro, fichas: «Vacío = todas. Si las elegidas se desactivan, el tipo se queda sin fichas; no pasa a tenerlas todas.» RN-21: añadir «Una cita de hoy cuya hora ya pasó no cuenta.»
  - Auditoría: «Desactivar y reactivar un usuario o profesional se registran (`desactivacion`, `reactivacion`), con quien lo hace.»
  - Geocodificación: «La cifra tras «sector» y la que abre el nombre seguida de «de» («26 de Abril») son del nombre de la vía. Un código postal nunca es el número.»
  - Seeders: «`RolesSugeridosCargoSeeder` busca los cargos por slug; un cargo sin slug no recibe sugerencia.»
  - Manual de usuario (supervisión): «Si no puede dar de baja a alguien porque tiene casos o citas en varios centros, verá un enlace por centro. Cada uno abre el centro correspondiente.»
  - Manual de administración: «En las fichas de valoración de un tipo de centro, no marcar ninguna equivale a ofrecerlas todas.»
- **Motivo:** reflejar lo implementado.
- **Estado:** pendiente

---

## PD-2026-12-28-05

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Encargo 3, MN-04 — cumplimiento de `AGENTS.md` por Codex.
- **Fichero y sección:** `AGENTS.md` (controles), `.claude/hooks/` y `.github/workflows/quality.yml`.
- **Texto actual (literal):** no hay controles para Codex: `limitar-tests.py` y `proteger-fuentes.py` son hooks de Claude.
- **Texto propuesto (cambio de configuración, a decidir):**
  1. Llevar la protección de fuentes a donde valga para cualquier agente: un hook `pre-commit` del repositorio y un paso de CI que rechacen cambios en `AGENTS.md`, `CLAUDE.md` y `docs/` salvo que el mensaje del commit cite la PD o DS que los autoriza.
  2. Límite de tests: un script `composer test-acotado` que aplique las mismas reglas (ficheros explícitos, 15 como máximo, sin dos ejecuciones a la vez) y que `AGENTS.md` lo señale como única forma de lanzar tests en local.
  3. Corregir `proteger-fuentes.py`: toma `git add ../fichero` por `git add .`, y salta cuando el texto de un registro permitido cita una ruta de `docs/`.
- **Motivo:** las reglas valen para todos los agentes, pero solo se comprueban en uno.
- **Estado:** pendiente
