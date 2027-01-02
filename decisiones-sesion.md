# Decisiones de sesión — VIDA 360

Registro de las preguntas que el agente de implementación (Codex; anteriormente Claude CLI) hace durante el desarrollo y de las respuestas literales del responsable. Conserva la trazabilidad de las decisiones DS. Codex registra pregunta y respuesta antes de aplicar la decisión. Si el responsable corrige una respuesta, la corrección se añade, no sustituye al texto original. Si queda trabajo o una decisión pendiente, se referencia la DS desde `BACKLOG.md` sin duplicar su texto.

**No es** `docs/decisiones-tecnicas.md`. Ese fichero es una fuente protegida y Codex no lo edita.

Formato de identificador: `DS-AAAA-MM-DD-NN` (hora de Madrid; `NN` correlativo del día). Reglas vigentes: `AGENTS.md` §1.1. Origen histórico: `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md`.

Estados: `pendiente` (preguntado, sin respuesta o sin aplicar) · `aplicada` · `rechazada` · `en BACKLOG`.

---

## Plantilla

## DS-AAAA-MM-DD-NN

- **Fecha y hora:** AAAA-MM-DD HH:MM (Europe/Madrid)
- **Tarea:**
- **Pregunta (literal):**
- **Respuesta (literal):**
- **Estado:** pendiente
- **Dónde se aplicó:**

---

<!-- Las entradas nuevas se añaden debajo, de la más antigua a la más reciente. No se borran. -->

## DS-2027-01-02-01

- **Fecha y hora:** 2027-01-02 02:46 (Europe/Madrid)
- **Tarea:** exportación analítica EA-E2, autorización de cancelación de ejecuciones por una persona.
- **Pregunta (literal):** «RN-EA-14 prevé cancelar antes de publicar y EA-E2 pide completar la cancelación. RN-EA-11 no incluye una capacidad de cancelación explícita, y no debo ampliar permisos ni asignarlos a roles por mi cuenta. ¿Qué actores pueden cancelar una ejecución y con qué permiso/policy existente o nuevo? Hasta decidirlo, dejaré la cancelación automática por autorización no vigente y la reparación interna de ejecuciones interrumpidas; no expondré una acción de cancelación a usuarios.»
- **Respuesta (literal):** «D1. SOlo quien solictó la exportación. D2 - Pendiente, en preparación y preparada. D3 . Marcar cancelada, retirar cualquier resultado ...»
- **Estado:** respondida
- **Condiciones aprobadas:** solo puede cancelar la persona guardada como solicitante de esa ejecución. Se admite en `pendiente`, `preparacion` y `preparada`. La ejecución pasa a `cancelada`, se retira cualquier resultado cifrado y se conserva el historial con auditoría. No se incorpora permiso ni asignación a roles; la política comprueba propiedad y estado. La superficie de operación para listar ejecuciones y ofrecer la acción se aborda en E6; E2 implementa el servicio/policy de cancelación.
- **Dónde se aplicó:** `EjecucionExportacionAnaliticaPolicy::cancelar` y `SolicitudExportacionAnaliticaService::cancelar`, con cobertura de ejecución pendiente, preparación concurrente, resultado preparado y actor no solicitante. La interfaz operativa queda para E6.

## DS-2027-01-02-02

- **Fecha y hora:** 2027-01-02 12:31 (Europe/Madrid)
- **Tarea:** exportación analítica EA-E2, orden de implementación de proveedores reales.
- **Pregunta (literal):** «¿Implementamos el primer proveedor real de conjuntos analíticos (el más sencillo) antes de completar la reconciliación de ejecuciones interrumpidas y la evaluación multiconjunto de EA-E2, o mantenemos el orden aprobado y dejamos los proveedores reales para EA-E3, empezando por citas, mientras EA-E2 se prueba con proveedores ficticios? Opción A: adelantar el primer proveedor real dentro de E2. Opción B: mantener los proveedores ficticios en E2 y comenzar los reales en E3, después de aceptar E2.»
- **Respuesta (literal):** «Opción B.»
- **Estado:** respondida
- **Condiciones aprobadas:** mantener los proveedores ficticios durante EA-E2. Los proveedores reales comienzan en EA-E3, después de aceptar E2, empezando por citas. No adelantar proveedores reales a E2.
- **Dónde se aplicó:** BACKLOG §2 y `CHANGELOG-012027.md`; EA-E2 continúa abierto y sus pendientes de reconciliación y evaluación multiconjunto siguen en el orden de E2.

## DS-2027-01-02-03

- **Fecha y hora:** 2027-01-02 12:46 (Europe/Madrid)
- **Tarea:** exportación analítica EA-E2, reconciliación de ejecuciones de preparación interrumpidas y objetos huérfanos.
- **Pregunta (literal):** «`Preparacion` solo guarda `iniciada_en`, los jobs no tienen un timeout de ejecución declarado y la cola conserva su `retry_after` de 90 segundos por defecto. ¿Qué duración máxima de preparación y margen aprobamos para identificar una ejecución interrumpida y un objeto huérfano? Al superarse ese plazo, ¿la ejecución queda fallida o se reencola con un límite explícito? Necesito que el umbral supere el máximo de ejecución real del worker para no tratar como huérfano un resultado que todavía se está escribiendo.»
- **Respuesta (literal):** «D1. Podemos poner un valor por defecto de 30 minutos, y crear un apartado en Filament para que un adm_sistema pueda modificarlo.» Complemento: «Volver a pendiente y reencolar una vez».
- **Estado:** respondida
- **Condiciones aprobadas:** el límite inicial es 30 minutos y se puede modificar desde Filament por quien tenga la capacidad vigente `configuracion.acceder` (ya concedida a `adm_sistema`). Al superar el límite, se limpia la custodia incompleta, se devuelve la ejecución a pendiente y se reencola una vez; si vuelve a quedar interrumpida, termina como fallida. El umbral debe superar el timeout/retry del worker.
- **Dónde se aplicó:** `ConfiguracionReconciliacionAnalitica`, acción de Filament «Preparación analítica», `ReconciliadorPreparacionesAnaliticas` y pruebas de reconciliación.

## DS-2027-01-02-04

- **Fecha y hora:** 2027-01-02 12:46 (Europe/Madrid)
- **Tarea:** exportación analítica EA-E2, evaluación multiconjunto de conjuntos analíticos.
- **Pregunta (literal):** «La configuración actual rechaza más de un conjunto y exige `evaluacion.uniones` vacío. Para habilitar varios conjuntos, ¿aprobamos evaluar cada conjunto por separado y exigir que todos pasen K, o una evaluación conjunta mediante uniones declaradas? En el segundo caso, ¿qué relación y cardinalidad se deben declarar para enlazar hechos por persona, y cómo se evalúan personas con varias filas o sin filas en uno de los conjuntos? No implementaré una semántica de unión o población que no esté especificada.»
- **Respuesta (literal):** «D2. Evaluamos cada conjunto por separado.»
- **Estado:** respondida
- **Condiciones aprobadas:** cada conjunto se prepara y evalúa de forma independiente con K; todos deben pasar. No se combinan filas ni se habilitan uniones.
- **Dónde se aplicó:** `ValidadorConfiguracionPerfilExportacion`, `PreparadorConjuntosAnaliticos`, `EjecutorExportacionAnalitica` y pruebas de evaluación por conjunto.

## DS-2026-12-01-01

- **Fecha y hora:** 2026-12-01 09:15 (Europe/Madrid)
- **Tarea:** deuda de páginas grandes en el plan: quitar participante (`ParticipantesPlanService::retirar()`, TF-PG-61). Encargo directo en el chat, sin fichero de instrucciones.
- **Pregunta (literal):** «He tomado dos decisiones que no habías concretado; dime si quieres otra cosa: Quitar un participante no pide motivo, igual que el resto de cambios en participantes (el alcance que fijaste el 30 de noviembre). Un plan cerrado bloquea la retirada en el propio servicio, porque los permisos de edición del plan no miran si está cerrado.»
- **Respuesta (literal):** sin respuesta a esta pregunta. El siguiente mensaje del desarrollador fue «OK, resuelve también EncargosProfesionales», que no se toma como respuesta.
- **Corrección (2026-12-01, literal):** «OK a las 2»
- **Estado:** aplicada
- **Dónde se aplicó:** el código ya estaba subido cuando se hizo la pregunta (commit `136587c`), antes de que llegaran estas reglas (`35efa8b`): `vida/Modules/Intervencion/app/Services/Planes/ParticipantesPlanService.php` (`retirar()`), `vida/Modules/Intervencion/app/Http/Livewire/Plan/ParticipantesPlan.php` (`puedeQuitar`). Si la respuesta es otra, se cambia ahí.


## DS-2026-12-01-02

- **Fecha y hora:** 2026-12-01 12:08 (Europe/Madrid)
- **Tarea:** diagnóstico del fallo de CI/CD (despliegue de `bd3b4af`, run `46629752828`), dentro de `docs/instrucciones-cli/grok/2026-12-phpstan-ci-baseline.md`.
- **Pregunta (literal):** «¿Mato los `schedule:run` atascados (`pkill -f "artisan schedule:run"`; el cron los relanza cada minuto) y, cuando baje la carga, relanzo el despliegue fallido (`gh run rerun 46629752828 --failed`)?»
- **Respuesta (literal):** «ok a matar los procesos atascados»
- **Estado:** aplicada (solo matar los procesos; el relanzamiento del despliegue no está en la respuesta: ver DS-2026-12-01-03)
- **Dónde se aplicó:** `pkill -f "artisan schedule:run"` en el VPS de staging (esta máquina), 2026-12-01.

## DS-2026-12-01-03

- **Fecha y hora:** 2026-12-01 12:11 (Europe/Madrid)
- **Tarea:** recuperación de staging tras el despliegue fallido de `bd3b4af` (run `46629752828`); sigue a DS-2026-12-01-02.
- **Pregunta (literal):** «¿Relanzo ahora el despliegue fallido (`gh run rerun 46629752828 --failed`) para completar el build y regenerar las cachés de staging?»
- **Respuesta (literal):** «OK, relanza el despliegue»
- **Estado:** aplicada
- **Dónde se aplicó:** `gh run rerun 46629752828 --failed`, 2026-12-01.

## DS-2026-12-01-04

- **Fecha y hora:** 2026-12-01 12:27 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, «Cierre», punto 2 (documentación).
- **Pregunta (literal):** «El cierre pide editar `docs/modulo-agenda.md`, `modulo-tipo-centro.md`, `modulo-centros.md`, `modulo-citas.md`, el propio diseño y `CLAUDE.md` §6. Con las fuentes protegidas no puedo, y el hook lo bloquea. Lo haría como propuestas en `propuestas-docs.md`, para que tú edites los documentos. […] Si me das el visto bueno, abro las decisiones de sesión de los dos primeros choques y hago el paso 0.»
- **Respuesta (literal):** «adelante»
- **Estado:** aplicada
- **Dónde se aplicó:** al cierre de la implementación, una `PD-…` por documento en `propuestas-docs.md`; ningún fichero de `docs/` ni `CLAUDE.md` se edita.

## DS-2026-12-01-05

- **Fecha y hora:** 2026-12-01 12:27 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, paso 0.1 y «Cierre», punto 1 (suites).
- **Pregunta (literal):** «El paso 0 pide lanzar las suites de Agenda, Centro y Supervisión, y el cierre, la suite completa. Las reglas de tests (y el hook) no lo permiten durante el día. Usaría la suite nocturna, o la lanzaría a mano en GitHub. […] Si me das el visto bueno, abro las decisiones de sesión de los dos primeros choques y hago el paso 0.»
- **Respuesta (literal):** «adelante»
- **Estado:** aplicada
- **Dónde se aplicó:** paso 0.1: estado de los fallos previos tomado de la última suite nocturna; cierre: `gh workflow run nightly-tests.yml` en lugar de suites locales.

## DS-2026-12-01-06

- **Fecha y hora:** 2026-12-01 12:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, paso 0.4 y paso 2.3 (quién activa el módulo y dónde).
- **Pregunta (literal):** «En el código, la configuración del centro está en Filament (`CentroResource`) y la edita el administrador o el director (`CentroPolicy::update`: un registro `DirectorCentro` que apunta a un profesional, no un rol). La supervisión del centro es otra cosa: el rol `supervision`. En los tests de Tipo de Centro la directora tiene los dos, pero `$supNorte` es supervisión sin ser director, y TF-COM-02 espera que active el módulo. Propuesta: un permiso propio, `CentroPolicy::gestionarComunitaria` (administrador, o supervisión adscrita directamente a la UO del centro), y los tres campos (módulo y los dos desplazamientos) en la misma pantalla de Filament del centro, editables con ese permiso aunque no sea director. ¿Vale así?»
- **Respuesta (literal):** «Vamos a parar esto de momento, porque algunas de tus preguntas han "destapado" problemas fundamentales que tenemos que abordar antes.»
- **Corrección (2026-12-01):** retomada tras D-1 como `DS-2026-12-01-15` (respuesta «OK»).
- **Estado:** en BACKLOG (sin decisión: la implementación de intervención comunitaria queda parada tras el paso 0)
- **Actualización de estado (28 dic 2026):** `cerrada`; superada por `DS-2026-12-01-15` (aplicada).
- **Dónde se aplicó:** sin aplicar.

## DS-2026-12-01-07

- **Fecha y hora:** 2026-12-01 12:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, paso 0.5 y paso 5 (supervisión del centro frente a supervisión de UO superior).
- **Pregunta (literal):** «`AmbitoUsuario::uoIds()` incluye las UO descendientes, así que el código no distingue al supervisor del centro del de UO superior: los dos tienen el centro en su ámbito. Propuesta: supervisor del centro = rol `supervision` con adscripción directa vigente (`usuario_uo`) a la UO del centro, con permisos completos en el módulo; supervisión de UO superior = rol `supervision` que tiene el centro en su ámbito solo por descendencia, en lectura. ¿Vale así?»
- **Respuesta (literal):** «Vamos a parar esto de momento, porque algunas de tus preguntas han "destapado" problemas fundamentales que tenemos que abordar antes.»
- **Corrección (2026-12-01):** retomada tras D-1 como `DS-2026-12-01-15` (respuesta «OK»).
- **Estado:** en BACKLOG (sin decisión: la implementación de intervención comunitaria queda parada tras el paso 0)
- **Actualización de estado (28 dic 2026):** `cerrada`; superada por `DS-2026-12-01-15` (aplicada).
- **Dónde se aplicó:** sin aplicar.

## DS-2026-12-01-08

- **Fecha y hora:** 2026-12-01 12:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, paso 1.2 (franja de bloqueo), TF-COM-20 y TF-COM-47.
- **Pregunta (literal):** «Hoy `agregarProfesionales()` y `liberarSlots()` bloquean un slot si su hora de inicio cae dentro del evento. TF-COM-20 pide bloquear los slots que solapan con la franja (9:30–11:30 para una franja de 9:40 a 11:25), y con el criterio actual el de 9:30 no se bloquearía. Pasar a «solapa» en todos los eventos cambia los internos con horas no alineadas a los slots (un evento de 12:15 a 12:45 bloquearía también el slot de 12:00), y TF-COM-47 pide que los internos no cambien. Propuesta: criterio «solapa» solo en los eventos `dinamizadora`; los internos siguen como hoy. ¿Vale así?»
- **Respuesta (literal):** «Vamos a parar esto de momento, porque algunas de tus preguntas han "destapado" problemas fundamentales que tenemos que abordar antes.»
- **Corrección (2026-12-01):** retomada como `DS-2026-12-01-16` (respuesta «se solapa solo para comunitaria»).
- **Estado:** en BACKLOG (sin decisión: la implementación de intervención comunitaria queda parada tras el paso 0)
- **Actualización de estado (28 dic 2026):** `cerrada`; superada por `DS-2026-12-01-16` (aplicada).
- **Dónde se aplicó:** sin aplicar.

## DS-2026-12-01-09

- **Fecha y hora:** 2026-12-01 13:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`, decisión D-1 (Fase 2).
- **Pregunta (literal):** «**D-1 — El «Director» deja de ser la fuente de la autoridad del centro (cambia el acceso).** Hoy decide el nombramiento `DirectorCentro` (un registro que apunta a un profesional, no un rol). Las autoridades afectadas son tres: editar el centro, su horario, sus cierres propios y las exclusiones del catálogo (`CentroPolicy::update` L68–L71, `view` L41–L46; `HorarioCentroResource` L300–L305, L350–L358, L365–L373); resolver solicitudes de acceso a personas protegidas (`ResolucionAccesoProtegido::resolutores()` L119–L140, `puedeResolver()` L150–L155, `comprobar()` L252–L254); a quién se avisa (`ResolucionAccesoProtegido` L80; `AvisoDireccionSalida` L35–L48). Propuesta: la autoridad pasa a ser **el rol `supervision` con adscripción directa vigente a la UO del centro** (`CentroDeUsuario::adscritoA()`, el mismo criterio que TF-CIR-37 y que el respaldo actual de RN-18). Se expresaría con un permiso (D-0: `colectivo_protegido.aprobar_acceso` ya existe y lo tienen `supervision` y `adm_sistema`, así que sirve para RN-18; para editar el centro haría falta uno nuevo) y no mirando el nombramiento. Consecuencias: **ganan acceso** las supervisiones adscritas a la UO del centro que no son directoras (por ejemplo `$supNorte` en los tests de Tipo de Centro, DS-2026-12-01-06); **pierde acceso** una directora sin `supervision`, o con `supervision` pero adscrita a otra UO; con director nombrado, hoy resuelve solo él; con D-1 resuelven todas las supervisiones adscritas. En la interfaz, un director sin rol de backoffice ya no llega hoy a `CentroResource`/`HorarioCentroResource` (`User::accedeAlBackoffice()`), ni a Supervisión → Aprobaciones (`permission:supervision.panel`). Pero los servicios no miran eso. D-1 obliga a cambiar `docs/modulo-tipo-centro.md` RN-18 y §9 y `docs/modulo-usuarios-permisos.md` L84 y L348 (PD-B del apéndice A). Se solapa con DS-2026-12-01-06 y DS-2026-12-01-07 (si supervisa también la UO superior). ¿Se aplica D-1 así, «adscrita directamente», y no «el centro está en su ámbito»?»
- **Respuesta (literal, 2026-12-01):** «sí, adscrita directamente a la UO del centro»
- **Corrección (2026-12-01, literal), sobre el nombre del permiso:** Claude CLI avisó de que el ejemplo `centro.gestionar` ya existe (solo `adm_sistema`) y propuso `centro.configurar`, solo para `supervision`. Respuesta: «OK, adm_sistema debe tener historia.abrir para los seeders. Habría que asegurar que sólo funciona ahí, y que un adm_sistema no puede ir a una url de un ciudadano y acceder a su historia. Me parecen OK las propuestas de permisos nuevos para D-3 y D-1»
- **Estado:** aplicada
- **Dónde se aplicó:** `CentroPolicy` (`view` sin el nombramiento; `update` y por él `gestionarCalendario` y `excluirCatalogo` con `configura()` = `centro.configurar` + `CentroDeUsuario::adscritoA()`; `gestionarAlgunCalendario` y `centrosConCalendario` por adscripción directa), `AccesoProtegidoPolicy::resolutores` (`colectivo_protegido.aprobar_acceso` + adscripción directa a la UO del centro), `ResolucionAccesoProtegido` (textos y mensaje de `comprobar()`), `AvisoDireccionSalida::responsables` (`referencia.cambiar` + adscripción directa). Retirados `Centro::esDirigidoPor()` y `scopeDirigidosPor()`. Permiso nuevo `centro.configurar` (solo `supervision`), migración `2026_12_01_100001`. Paso 0.3 en la BD compartida (solo lectura, 1 dic): **ningún `DirectorCentro` vigente**; supervisiones adscritas sin nombramiento: `dir.css@vida.local` (CSS Entrevías) y `dir.ciam@vida.local` (CIAM Puente de Vallecas), que ganan editar su centro. Nadie pierde acceso. Tests: TF-AUT-10 a 13 (sustituyen a TF-AUT-07); adaptados TF-TCE-50, 51, 52 y 54. Propuesta `PD-2026-12-01-04`.

## DS-2026-12-01-10

- **Fecha y hora:** 2026-12-01 13:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`, decisión D-0 (Fase 2).
- **Pregunta (literal):** «**D-0 — Permisos nuevos que sustituyen a roles sin cambiar el acceso.** Cada permiso se asigna **exactamente** a los roles que hoy usa el código, así que nadie gana ni pierde nada. Aun así, asignar un permiso a un rol es una decisión de producto. Hay dos formas: **(a) granular**, la tabla de abajo; **(b) agrupada**: un permiso por superficie (`supervision.centro` para todas las acciones de supervisión de centro, `backoffice.supervision_ver` para los listados de backoffice que hoy ven `adm_sistema` y `supervision`).» Tabla de la instrucción (permiso propuesto → roles): `backoffice.acceder` (adm_sistema, supervision, adm_usuarios); `referencia.cambiar` (supervision + adscripción); `asignacion_centro.resolver` (supervision); `derivacion.supervisar` (supervision + adscripción); `mensajes.aviso_uo` (supervision + UO propia); `agenda.cuadrante_gestionar` (supervision, adm_sistema + ámbito); `usuario.desactivar_equipo` (supervision + ámbito); `rol.aprobar` (supervision + ámbito); `solicitud.anular_supervision` (supervision + `view`); `ciudadano.alta_sin_padron_protegida` (intervencion, supervision); `informes.plantillas_gestionar` (adm_sistema, supervision + UO); `backoffice.documentos_ver` (adm_sistema, supervision + UO); `red.ver` (adm_sistema, supervision); `alertas.log_ver` (adm_sistema, supervision); `agenda.tipos_slot_gestionar` (supervision, adm_sistema); `backoffice.estado_ver` (adm_sistema, adm_usuarios); `documento.resolver_destruccion` (adm_sistema); `informe.anular_backoffice` (adm_sistema); `ambito.global` (adm_sistema; alternativa: centralizadas en `AmbitoGestionUsuarios::esGlobal()`); `centro.supervisar` (supervision).
- **Respuesta (literal, 2026-12-01):** «a con ambito.global como permiso»
- **Estado:** aplicada
- **Dónde se aplicó:** Migración `2026_12_01_100001` y `PermisosSeeder`/`RolesSeeder` con los 20 permisos de la tabla, exactamente con sus roles; `ambito.global` como permiso (`AmbitoGestionUsuarios::esGlobal`). Las policies y puntos únicos cambian el rol por su permiso: `BackofficePolicy`, `UserPolicy`, `ProfesionalPolicy`, `UsuarioRolPolicy` (y `ResolucionRolesService::supervisoresCompetentes` con `User::permission('rol.aprobar')`), `DerivacionPolicy`, `AlertaPolicy`, `PropuestaEliminacionPolicy`, `InformePolicy::anularDesdeBackoffice`, `SolicitudPrestacionPolicy::anular`, `CiudadanoPolicy::altaSinPadronProtegida`, `CentroPolicy` (`cambiarReferencias`, `asignarManual`, `gestionarCuadrante`), `CentroDeUsuario` (`supervisa`, `centrosSupervisables`) y `User::accedeAlBackoffice`. Propuesta `PD-2026-12-01-05`.

## DS-2026-12-01-11

- **Fecha y hora:** 2026-12-01 13:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`, decisión D-2 (Fase 2).
- **Pregunta (literal):** «**D-2 — Abrir la ficha y la cabecera de la persona (cambia el acceso de `adm_sistema`).** Hoy `FichaCiudadanoPage` L138 y `CabeceraPersonaPage` L67 dejan pasar `hasAnyRole(['intervencion','tramitacion','consulta_basica','supervision']) || can('ciudadano.leer_por_encargo')`. El permiso natural, `ciudadano.leer` (`CiudadanoPolicy::viewAny`), lo tienen esos cuatro roles **y `adm_sistema`**. Pasarse a él abre la ficha a `adm_sistema` solo. ¿Se acepta, o se crea un permiso `ciudadano.abrir_ficha` sin `adm_sistema`?»
- **Respuesta (literal, 2026-12-01):** «b, ciudadano.abrir_ficha sin adm_sistema»
- **Estado:** aplicada
- **Dónde se aplicó:** `CiudadanoPolicy::abrirFicha` = `ciudadano.abrir_ficha` (intervencion, tramitacion, consulta_basica, supervision) o `ciudadano.leer_por_encargo`. TF-AUT-14; TF-AUT-02 sigue en verde.

## DS-2026-12-01-12

- **Fecha y hora:** 2026-12-01 13:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`, decisión D-3 (Fase 2).
- **Pregunta (literal):** «**D-3 — Pantallas de Historia Social, plan e informes (cambia el acceso de `adm_sistema`).** Hoy las rutas `Modules/Intervencion/routes/web.php` L69 y `Modules/Documentos/routes/web.php` L36 usan `role:intervencion`. También lo usan los enlaces que las imitan: `FichaCiudadanoPage::puedeVerHistoria()` L335, `CabeceraPersona` L247 y L265. El permiso natural, `historia.leer`, lo tienen `intervencion` **y `adm_sistema`**. Es el «barrido `role:` → permisos» del BACKLOG B (L75). ¿Se pasa a `permission:historia.leer`, abriendo esas pantallas a `adm_sistema`, o se crea un permiso solo de `intervencion`?»
- **Respuesta (literal, 2026-12-01):** «b, historia.abrir solo para intervencion»
- **Corrección (2026-12-01, literal), sobre el nombre del permiso:** Claude CLI avisó de que `historia.abrir` ya existe («Abrir una nueva Historia Social», alias de `historia.crear`, de `intervencion` y `adm_sistema`, sin uso en el código) y propuso `historia.acceder`, solo para `intervencion`; `historia.abrir` se queda como está. Respuesta: «OK, adm_sistema debe tener historia.abrir para los seeders. Habría que asegurar que sólo funciona ahí, y que un adm_sistema no puede ir a una url de un ciudadano y acceder a su historia. Me parecen OK las propuestas de permisos nuevos para D-3 y D-1»
- **Estado:** aplicada
- **Dónde se aplicó:** Rutas de Intervención (Historia Social, plan y actuaciones) y del asistente de informes de Documentos con `permission:historia.acceder`; `HistoriaSocialPolicy::abrirPantallas` = `historia.acceder`. Permiso nuevo `historia.acceder` (solo `intervencion`); `historia.abrir` sigue como estaba (también `adm_sistema`, para los seeders). TF-AUT-15: `adm_sistema` recibe 403 por URL en la Historia Social, el plan, la valoración y el asistente de informes.

## DS-2026-12-01-13

- **Fecha y hora:** 2026-12-01 13:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`, decisión D-4 (Fase 2).
- **Pregunta (literal):** «**D-4 — «Tipo de atención» oculto a `consulta_basica` (cambia el acceso a usuarios con varios roles).** `atenciones-persona.blade.php` L120 oculta el selector a **cualquiera** que tenga `consulta_basica`, aunque además tenga `intervencion`. Y `User::booted()` L126–L133 da `consulta_basica` a todo usuario nuevo con profesional que se crea sin roles. El servidor no lo comprueba: `AtencionesPersona` valida `atencionTipo` en L199 con `Rule::in(['informacion','contacto'])` para todos. ¿El selector lo ve quien tiene `atencion.crear` y un permiso nuevo (por ejemplo `atencion.registrar_contacto`, que no tendría `consulta_basica`)? ¿Y se aplica también en el servidor?»
- **Respuesta (literal, 2026-12-01):** «No necesitamos ocultar el selector a consulta_basica. El permiso atencion.crear es el adecuado para todo el formulario, tanto para información como para contacto»
- **Estado:** aplicada
- **Dónde se aplicó:** Retirados `RegistroAtencionPolicy::elegirTipo` y el computed `AtencionesPersona::puedeElegirTipo`; el selector se muestra siempre en el formulario, que sigue exigiendo `create` (`atencion.crear`) en el servidor. TF-AUT-06 y 06 bis.

## DS-2026-12-01-14

- **Fecha y hora:** 2026-12-01 13:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`, decisión D-5 (Fase 2).
- **Pregunta (literal):** «**D-5 — `SemanaTypoComponent` no mira el centro.** El docblock (L192) dice «supervisor asignado al centro», pero `autorizarAcceso()` (L196–L202) solo mira el rol, y la ruta (`Modules/Agenda/routes/web.php` L38) solo exige `auth`. Cualquier supervisión puede abrir la semana tipo de cualquier centro. `CuadranteMesComponent` sí lo comprueba (L383–L385). ¿Se añade la misma comprobación de ámbito? (Restringe el acceso.)»
- **Respuesta (literal, 2026-12-01):** «sí, mismo criterio que el cuadrante»
- **Estado:** aplicada
- **Dónde se aplicó:** `CentroPolicy::gestionarSemanaTipo` delega en `gestionarCuadrante` (`agenda.cuadrante_gestionar` + administración o `supervisa()`). TF-AUT-16, con negativo comprobado.

## DS-2026-12-01-15

- **Fecha y hora:** 2026-12-01 17:23 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, pasos 0.4, 0.5, 2.3 y 5 (retomada tras D-1). Sustituye a las preguntas de `DS-2026-12-01-06` y `07`.
- **Pregunta (literal):** «**Pregunta 1 (sustituye a `DS-06` y `DS-07`): quién es «el supervisor del centro» en comunitaria y dónde activa el módulo.** Con D-1, en el código el supervisor del centro es quien tiene el rol `supervision` con **adscripción directa** a la UO del centro (permiso `centro.configurar`). La configuración del centro se edita en Filament (`CentroResource`). Propongo aplicar a comunitaria la misma regla: **Supervisor del centro:** esa supervisión adscrita directamente. Activa o desactiva el módulo («Heredado del tipo» / «Personalizado» / «Volver al valor del tipo») y edita los dos desplazamientos por defecto, todo en la misma pantalla de Filament del centro, igual que el resto de campos de §9. Crea vínculos y programa, cambia y cancela reuniones y actividades. Con esto, TF-COM-02 funciona tal cual: `$supNorte` está adscrita al CSS Norte sin estar nombrada directora. **Supervisión de UO superior:** la que tiene el centro en su ámbito solo por descendencia, como `$coordIgualdad`. Ve todo lo del centro en lectura y no programa, no cierra y no configura. ¿Lo aplico así?»
- **Respuesta (literal):** «OK»
- **Estado:** aplicada
- **Dónde se aplicó:** Trait `Modules/Comunitaria/app/Policies/Concerns/ReglasComunitaria.php` (`gestionaCentro`: `comunitaria.gestionar` + adscripción directa + módulo activo; `leeCentro`: adscripción o `supervisa()` en lectura); la activación, en Supervisión → Configuración por `CentroPolicy::update` (ver DS-18). TF-COM-02, 24 y 45 (el 44 llega con la interfaz).

## DS-2026-12-01-16

- **Fecha y hora:** 2026-12-01 17:26 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, paso 1.2 (franja de bloqueo), TF-COM-20 y TF-COM-47. Retoma la pregunta de `DS-2026-12-01-08`.
- **Pregunta (literal):** «**Pregunta 2 (`DS-08`): qué slots bloquea un evento.** Hoy un evento bloquea un slot de 30 minutos solo si **su hora de inicio cae dentro del evento**. Las pruebas de comunitaria piden otro criterio en dos sitios que chocan: **TF-COM-20** pide bloquear los slots que **se solapan** con la franja. Una reunión externa de 10:00 a 11:00 con 20 minutos de ida y 25 de vuelta ocupa de 9:40 a 11:25, y debe bloquear de 9:30 a 11:30. Con el criterio actual, el slot de 9:30 queda libre, aunque la profesional esté de camino. **TF-COM-47** pide que los eventos internos no cambien. Si el criterio «se solapa» se aplica a todos, un evento interno de 12:15 a 12:45 pasaría a bloquear también el slot de 12:00, que hoy no bloquea. **Propuesta:** el criterio «se solapa» solo para los eventos de comunitaria (`dinamizadora`), y los internos siguen como hoy. Al liberar se usa el mismo criterio que al bloquear, en cada caso. **Alternativa:** «se solapa» para todos, aceptando que los internos con horas que no caen en punto o y media bloqueen un slot más. Sería más coherente, pero cambia el comportamiento actual de la agenda. ¿Cuál prefieres?»
- **Respuesta (literal):** «se solapa solo para comunitaria»
- **Estado:** aplicada
- **Dónde se aplicó:** `EventoAgenda::filtrarFranja()` y `cubre()`: «se solapa» si `categoria = dinamizadora`; los internos, el criterio de siempre. TF-COM-20 y TF-COM-47.

## DS-2026-12-01-17

- **Fecha y hora:** 2026-12-01 17:31 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, paso 5 (permisos), con la regla de autorizar solo por permisos en las policies.
- **Pregunta (literal):** «**Pregunta 3: permisos nuevos de comunitaria.** Propongo cuatro permisos nuevos. Las condiciones de centro (estar adscrito, el módulo activo en tu centro, el ámbito de la UO superior) se comprueban aparte, en las policies. | `comunitaria.ver` | Ver el directorio y los contactos. Con adscripción al centro, ver también sus vínculos, reuniones (con notas y acuerdos) y actividades | intervencion, consulta_basica, tramitacion, consulta_profesional, supervision, adm_sistema | · | `comunitaria.directorio_editar` | Dar de alta y editar espacios, entidades y contactos, y dar de baja contactos | intervencion, consulta_basica, supervision, adm_sistema | · | `comunitaria.directorio_baja` | Dar de baja espacios y entidades | adm_sistema | · | `comunitaria.gestionar` | Con adscripción directa al centro: vínculos, y programar, cambiar y cancelar reuniones, actividades y sesiones | supervision |. Además: **Cerrar** una reunión o sesión (RN-12) no lleva permiso propio. Puede quien gestiona el centro o quien está convocado al evento, tenga el rol que tenga. **Activar el módulo** y los desplazamientos van con los permisos que ya existen para editar el centro: `centro.configurar` para la supervisión adscrita y `centro.gestionar` para `adm_sistema`. La **supervisión de UO superior** lee lo de sus centros con `centro.supervisar`, que ya tiene, más el ámbito. Dos dudas concretas dentro de la tabla: 1. **`tramitacion` y `consulta_profesional`:** según RN-11, «cualquier rol» del centro ve el módulo. Por eso les doy `comunitaria.ver`, pero no les dejo editar el directorio, porque el diseño solo nombra a `intervencion` y `consulta_basica`. ¿Te parece bien? 2. **`adm_sistema` y los vínculos:** la tabla de permisos del diseño (§6) le da crear, editar y dar de baja vínculos. Las instrucciones (paso 5) solo se los dan a la supervisión del centro. He seguido las instrucciones, así que no le doy `comunitaria.gestionar`. ¿Lo dejo así, o le doy un permiso de vínculos aparte?»
- **Respuesta (literal):** «1. ok a comunitaria.ver pero incluimos a supervision con intervención y consulta_basica 2. creamos un permiso apart para adm_sistema, para seeders y filament»
- **Interpretación de Claude CLI (a confirmar):** (1) `comunitaria.ver` como en la tabla (también `tramitacion` y `consulta_profesional`); `comunitaria.directorio_editar` para `intervencion`, `consulta_basica` y `supervision` (y `adm_sistema`, como en la tabla, que no se discutió). (2) Permiso aparte `comunitaria.vinculos_administrar`, solo `adm_sistema`, para crear, editar y dar de baja vínculos de cualquier centro (Filament y datos de prueba), sin programar reuniones ni actividades.
- **Corrección (2026-12-01, literal):** «OK a DS-17, puedes seguir» (confirma la interpretación).
- **Estado:** aplicada
- **Dónde se aplicó:** Migración `2026_12_01_300001`, `PermisosSeeder` y `RolesSeeder`, con la interpretación anotada arriba (pendiente de confirmar por el desarrollador); policies del módulo.

## DS-2026-12-01-18

- **Fecha y hora:** 2026-12-01 17:45 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, pasos 0.4 y 2.3. Corrige el dato de `DS-2026-12-01-15`, que decía que la configuración del centro solo estaba en Filament.
- **Pregunta (literal):** «**Pregunta 1 bis: ¿dónde activa el supervisor el módulo y los desplazamientos?** **(a) Supervisión → Configuración (Livewire)** (recomendada). Es la pantalla que ya usa la supervisión para su centro, y va con el principio 3.12: Livewire para el trabajo diario, Filament para el backoffice. Ahí añadiría el bloque «Intervención comunitaria» (Heredado del tipo / Personalizado / Volver al valor del tipo) y los dos desplazamientos. Se autorizaría con la regla de D-1: `centro.configurar` y adscripción directa. En la ficha del centro de Filament, `adm_sistema` vería y podría cambiar lo mismo, como el resto de propiedades heredables. **(b) Ficha del centro en Filament**, como dije en la pregunta 1. Al revisar esa pantalla he visto además un fallo que ya estaba: guarda el modo de agenda y los umbrales de alerta en la configuración **global**, con `ConfiguracionService::set`. Así, la supervisión de un centro cambia el modo de agenda de **todos** los centros, y la comprobación de permisos usa el ámbito, no la adscripción. No lo toco aquí: lo apunto en el BACKLOG, salvo que quieras que lo arregle a la vez. ¿(a) o (b)?»
- **Respuesta (literal):** «a»
- **Estado:** aplicada
- **Dónde se aplicó:** `ConfiguracionCentroPage` (bloque «Intervención comunitaria», `guardarComunitaria`, `volverComunitariaAlTipo`) y su vista; `CentroResource` (sección para `adm_sistema`) y `TipoCentroResource` (valor del tipo). El fallo de configuración global, al BACKLOG. TF-COM-01, 02 y 04.

---

## DS-2026-12-01-19

- **Fecha y hora:** 2026-12-01 22:35 (Europe/Madrid)
- **Tarea:** petición directa del desarrollador en la sesión, sin fichero de instrucciones: mejora de las reuniones de intervención comunitaria.
- **Pregunta (literal):** (ninguna: es una petición del desarrollador, no una pregunta de Claude CLI)
- **Respuesta (literal):** «OK, ahora una pequeña mejora en Comunitaria, en reuniones. Vamos a añadir 3 campos de texto libre: objetivos, orden del día y acta. En un futuro podemos añadir la funcionalidad de adjuntar documentos, pero de momento no lo hacemos. Al registrar de dónde ha venido la funcionalidad, haz una propuesta para modificar el documento del módulo»
- **Estado:** aplicada
- **Dónde se aplicó:** migración `Modules/Comunitaria/database/migrations/2026_12_02_100001_add_contenido_a_reuniones_comunitarias.php` (`objetivos`, `orden_del_dia`, `acta`); `PreparacionReunion`; `ReunionComunitariaService` (`programar` y `modificar` con preparación opcional, `cerrar` y `corregirCierre` con acta); `ReunionPage` y su vista; TF-COM-49 a 52. Interpretación (no estaba en la petición): objetivos y orden del día se preparan al programar y se cambian con el permiso de cambiar la reunión mientras está programada; el acta se escribe al cerrarla y se corrige con el permiso de cierre (RN-12); los tres textos llevan el aviso de RN-14. Adjuntar documentos, al BACKLOG. Propuesta del documento del módulo: `PD-2026-12-01-12`.

---

## DS-2026-12-01-20

- **Fecha y hora:** 2026-12-01 23:12 (Europe/Madrid)
- **Tarea:** petición directa del desarrollador en la sesión: interfaz de `consulta_basica` sin referencias a intervención.
- **Pregunta (literal):** «Si te parece, haría 1 por datos, 2 en código y te pediría elegir entre (a) y (b) para la agenda.» (1: quitar `intervencion` a `aux1.ciam` y `aux2.ciam`; 2: rótulo «Consulta» calculado por usuario en el layout operativo; 3: agenda del centro, rápida o completa).
- **Respuesta (literal):** «OK, haz el 1 por datos, corrigiendo también el world building para que esto no pase. Haz el 2 como propones. Dejamos el 3 para que lo vea yo primero con Claude Web y actualicemos el módulo de agenda.»
- **Estado:** aplicada (1 y 2); el 3, en BACKLOG.
- **Dónde se aplicó:** (1) BD compartida: `AsignacionRolesService::retirar()` de `intervencion` a `aux1.ciam` y `aux2.ciam` (sin casos de referencia; RN-03 bis comprobada por el servicio) y registro de su `usuario_rol` de `consulta_basica` en `TEST_CIAM`. `demo_ciam.yaml`: auxiliares con `[consulta_basica]`; sus prescripciones a actividades pasan a `ts3.ciam` (las claves `usuaria_NNN` conservan el orden). `DemoWorldLoader`: el escenario de atención informativa admite `consulta_basica`, los que asignan referencia, abren planes o prescriben exigen `intervencion`, y `consulta_basica` e `intervencion` no se declaran juntos. `DemoMundoAditivoBuilder`: recargar el mundo ya no devuelve un rol retirado (causa de que `aux1`, con `intervencion` inactivo desde el 16 nov en `usuario_rol`, lo tuviera en Spatie). TF-DEMO-CIAM-15 adaptado, 17 y 18 nuevos. (2) `User::areaOperativa()` (por permisos: «Intervención» con `agenda.ver_propia` o `supervision.panel`; si no, «Consulta») en `layouts/operativo.blade.php` (barra y título). TF-LHF-40 adaptado y TF-LHF-41. **No cambiado:** los roles sugeridos del cargo «Auxiliar de Servicios Sociales» siguen siendo `intervencion` y `consulta_basica` (`docs/modulo-usuarios-permisos.md` §2.9 y L100: la auxiliar puede intervenir; el rol es por persona). Propuesta: `PD-2026-12-01-13`.

---

## DS-2026-12-02-01

- **Fecha y hora:** 2026-12-02 09:48 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md` (informe de calidad del 2026-12-02). Pregunta hecha por Grok Bot al redactar la instrucción; se registra aquí como pide la instrucción.
- **Pregunta (literal):** Q-1 — ¿Dónde viven los valores?
- **Respuesta (literal):** «Deben ser parámetros editables, deberían ir en tipo de centro (el centro lo hereda pero puede modificarlo) y editarse en Filament.»
- **Estado:** aplicada (2026-12-02, tarea 4)
- **Dónde se aplicó:** `07214fc` (siete columnas en `tipos_centro` y en `centros`, `ConfiguracionEfectivaCentro`, `TipoCentroResource` y `CentroResource`), usados en `f292efa`, `e0c0dba` y el commit `feat(comunitaria)` de la tarea 4

---

## DS-2026-12-02-02

- **Fecha y hora:** 2026-12-02 09:48 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md` (informe de calidad del 2026-12-02). Pregunta hecha por Grok Bot al redactar la instrucción; se registra aquí como pide la instrucción.
- **Pregunta (literal):** Q-2 — ¿Son estos los valores?
- **Respuesta (literal):** «En realidad no deberían tener una hora de comienzo por defecto. Deben tener una duración por defecto (1 hora para reuniones, 2 horas para sesiones)»
- **Estado:** aplicada (2026-12-02, tarea 4)
- **Dónde se aplicó:** sin hora de comienzo por defecto y fin propuesto con la duración del centro (60 / 120) en `ReunionPage`, `ActividadPage` y `FormularioEventoComunitario::updatedHoraInicio()` (commit `feat(comunitaria)` de la tarea 4); parámetros en `07214fc`

---

## DS-2026-12-02-03

- **Fecha y hora:** 2026-12-02 09:48 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md` (informe de calidad del 2026-12-02). Pregunta hecha por Grok Bot al redactar la instrucción; se registra aquí como pide la instrucción.
- **Pregunta (literal):** Q-3 — ¿El tope vale para cada evento y para el valor por defecto del centro?
- **Respuesta (literal):** «Parametrizado por tipo de centro, y personalizable en cada centro. Se valida en cada evento y en general en cualquier punto en el que se determine la duración de una sesión.»
- **Estado:** aplicada (2026-12-02, tarea 4)
- **Dónde se aplicó:** parámetros del tipo personalizables por centro (`07214fc`); validación en cada evento (`EventoAgenda`, `e0c0dba`) y en `AgendaDinamizadoraService` (programar y modificar reuniones y sesiones), con la regla única de `f292efa`

---

## DS-2026-12-02-04

- **Fecha y hora:** 2026-12-02 10:16 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md` (informe de calidad del 2026-12-02). Pregunta hecha por Grok Bot al redactar la instrucción; se registra aquí como pide la instrucción.
- **Pregunta (literal):** Q-4 — ¿Relajar la regla de PHPDoc de `CLAUDE.md` §2?
- **Respuesta (literal):** (09:48) «Vamos a pensar un poco en esto. De momento crea las instrucciones para Claude CLI y súbelas al repo, que así puede ir haciendo el trabajo, y nos ponemos a ver pros y contras.» (10:16, sobre la regla propuesta) «Me parece perfecto»
- **Estado:** aplicada (2026-12-02, tarea 5)
- **Dónde se aplicó:** `Modules/Comunitaria/app`, commit `refactor(comunitaria): comentarios y PHPDoc solo donde dicen algo que el código no dice` (de 2 165 a 1 143 líneas de comentario; 0 `@return void`; TF-QC-18). El resto de módulos, en el BACKLOG.

---

## DS-2026-12-02-05

- **Fecha y hora:** 2026-12-02 09:58 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md` (informe de calidad del 2026-12-02). Pregunta hecha por Grok Bot al redactar la instrucción; se registra aquí como pide la instrucción.
- **Pregunta (literal):** Q-5 — «Duración de una sesión» en Q-3.
- **Respuesta (literal):** «Q5 había entendido que era el tope de la sesión, el tope de desplazamiento debería ser de 1 hora por desplazamiento»
- **Estado:** aplicada (2026-12-02, tarea 4)
- **Dónde se aplicó:** tope de 240 min para la duración de reuniones y sesiones y de 60 min por trayecto de desplazamiento, ida y vuelta por separado (`f292efa`, `e0c0dba` y el commit `feat(comunitaria)` de la tarea 4: `AgendaDinamizadoraService`, `VinculoService`, ficha y formularios)

---

## DS-2026-12-02-06

- **Fecha y hora:** 2026-12-02 09:58 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md` (informe de calidad del 2026-12-02). Pregunta hecha por Grok Bot al redactar la instrucción; se registra aquí como pide la instrucción.
- **Pregunta (literal):** Q-6 — Desplazamiento por defecto del centro (30 + 30).
- **Respuesta (literal):** «Q6 pasa al tipo de centro»
- **Estado:** aplicada (2026-12-02, tarea 4)
- **Dónde se aplicó:** `07214fc`: el 30 + 30 pasa a `tipos_centro`; los 5 centros quedaron heredando, ninguno personalizado

---

## DS-2026-12-02-07

- **Fecha y hora:** 2026-12-02 09:58 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md` (informe de calidad del 2026-12-02). Pregunta hecha por Grok Bot al redactar la instrucción; se registra aquí como pide la instrucción.
- **Pregunta (literal):** Q-7 — ¿Quién personaliza los parámetros en un centro?
- **Respuesta (literal):** «Q7 sí, bien visto, se pueden editar desde la opción de configuración de livewire»
- **Estado:** aplicada (2026-12-02, tarea 4)
- **Dónde se aplicó:** `07214fc`: los siete en `CentroService::CAMPOS_DEL_DIRECTOR` y en la sección «Intervención comunitaria» de `ConfiguracionCentroPage`, con «Volver al valor del tipo» por parámetro

---

## DS-2026-12-02-08

- **Fecha y hora:** 2026-12-02 15:31 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (agenda del centro), paso 0.
- **Pregunta (literal):** AC-5, auditoría: la bandeja de citación no registra nada. Ni `BandejaCitacionPage` ni `CitaPage` ni nada de `Modules/Agenda` llaman a `AccesoExpediente` ni a `AuditService`. «Igual que la bandeja» significaría no registrar, y eso choca con «abrir el detalle sí registra». Recomiendo: registrar al abrir el detalle con `AccesoExpediente::ciudadano($user, $id, contexto: ['pantalla' => 'agenda_centro'])`, como hacen la ficha y la Historia Social. La bandeja quedaría como está y lo anotaría en el BACKLOG.
- **Respuesta (literal):** «D1. OK a  que la auditoría solo registra si se abre el detalle»
- **Estado:** aplicada (2026-12-02, agenda del centro)
- **Dónde se aplicó:** `83b0408` (paso 3): `AgendaCentroPage::abrirCita()` registra con `AccesoExpediente::ciudadano()` (contexto `agenda_centro`) solo si la persona es visible; la rejilla no registra (TF-AGC-32). La bandeja de citación, sin cambios (BACKLOG). Documentación: `PD-2026-12-02-04`

---

## DS-2026-12-02-09

- **Fecha y hora:** 2026-12-02 15:31 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (agenda del centro), paso 0.
- **Pregunta (literal):** RN-AC-09, canal en `cita_eventos`. `CitacionService` escribe siempre `CanalCitaEvento::Interno` al crear, reprogramar y cancelar. El canal presencial o teléfono solo llega a la solicitud (`citarDirecto` lo admite en `$datos['canal']`). Para guardarlo en los eventos habría que cambiar `CitacionService`, que está fuera de alcance. Recomiendo: guardar el canal en la solicitud al dar cita, como hoy en ventanilla, y dejar los eventos como están. Lo anoto en el BACKLOG.
- **Respuesta (literal):** «D2. OK a guardar el canal en la solicitud»
- **Estado:** aplicada (2026-12-02, agenda del centro)
- **Dónde se aplicó:** `83b0408` (paso 3): `DaCitasEnAgenda` pasa el canal (presencial por defecto, o teléfono) a la solicitud con `citarDirecto`; `cita_eventos` sigue con canal interno (BACKLOG). Documentación: `PD-2026-12-02-04`

---

## DS-2026-12-02-10

- **Fecha y hora:** 2026-12-02 15:31 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (agenda del centro), paso 0.
- **Pregunta (literal):** Reprogramar exige motivo. `CitacionService::reprogramar()` lo pide obligatorio (`exigirMotivo`). El diseño (§3.4) solo pide «a petición de quién». Recomiendo: añadir un campo «Motivo» obligatorio en la confirmación «antes → después».
- **Respuesta (literal):** «D3. OK al campo Motivo, preset como "A solicitud del ciudadano"»
- **Estado:** aplicada (2026-12-02, agenda del centro)
- **Dónde se aplicó:** `83b0408` (paso 3): `MueveCitasEnAgenda`, campo «Motivo» obligatorio en la confirmación antes → después, con «A solicitud del ciudadano» por defecto. Documentación: `PD-2026-12-02-04`

---

## DS-2026-12-02-11

- **Fecha y hora:** 2026-12-02 15:31 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (agenda del centro), paso 0.
- **Pregunta (literal):** Además, hay tres cosas que resuelvo así salvo que digas otra cosa: RN-AC-07: si la solicitud pendiente está en gestión por otra persona, `citar()` la rechaza («la está gestionando otra persona»). En ese caso solo avisaré, sin ofrecer «Citar esa solicitud». Ruta: las de citas cuelgan hoy de `/agenda/citas/…`. Sigo las instrucciones (`/citacion/agenda`, ruta con nombre propio) y la entrada de menú tendrá su propio patrón de «activa». Fallo de privacidad que ya existía: `CitaPage` (`cita-page.blade.php:143`) pinta el nombre de una persona protegida a cualquiera con `citas.gestionar` en la UO, sin el filtro F4-1. La agenda nueva lo hará bien, reutilizando `BuscadorPersonasCita::visible()`. Arreglar `CitaPage` queda fuera de esta tarea, así que lo llevo al BACKLOG salvo que prefieras incluirlo.
- **Respuesta (literal):** sin objeción (la respuesta de D1 a D3 no dice otra cosa).
- **Estado:** aplicada (2026-12-02, agenda del centro)
- **Dónde se aplicó:** `3a01f3c` y `83b0408` (pasos 1 y 3): con la solicitud en gestión por otra persona, solo aviso; ruta `/citacion/agenda` (`agenda.centro`) con su patrón de menú; la agenda usa la regla de F4-1 (`PresentacionPersona::visible()`). El fallo de `CitaPage` con protegidas, al BACKLOG. Documentación: `PD-2026-12-02-04`

---

## DS-2026-12-02-12

- **Fecha y hora:** 2026-12-02 23:17 (Europe/Madrid)
- **Tarea:** correcciones de la agenda del centro, 1: roles con cita por tipo de centro (petición del desarrollador: «solo los profesionales con rol intervención o consulta_profesional deberían tener cita. En lugar de hardcodearlo, vamos a poner una opción en Filament / "Tipo de Centro" que permita definir qué roles pueden tener cita en ese tipo de centro»).
- **Pregunta (literal):** (1) ¿Hasta dónde llega la regla «solo los roles configurados en el tipo de centro tienen cita»? Opciones: toda la citación (agenda del centro, búsqueda de huecos, Cita Previa y `CitacionService`) o solo la agenda del centro. (2) ¿Qué pasa con las citas que ya existen en la agenda de un profesional sin esos roles (p. ej. la cita de prueba de aux1.ciam)? Opciones: se conservan sin columna, o se conservan y el profesional sale en la agenda.
- **Respuesta (literal):** (1) «Toda la citación (Recomendado)». (2) «Las eliminamos, son datos de prueba y conservarlos lo único que puede hacer es causar confusión». Al borrar, el trigger de solo inserción de `cita_eventos` lo impidió (transacción deshecha); pregunta de seguimiento: ¿baja lógica, cancelar o desactivar el trigger? Respuesta: «Baja lógica (Recomendado)».
- **Estado:** aplicada (2026-12-02)
- **Dónde se aplicó:** columna `tipos_centro.roles_con_cita` (migración `2026_12_02_400001`, por defecto `intervencion` y `consulta_profesional`), `ConfiguracionEfectivaCentro::rolesConCita()`, validación en `TipoCentroService`, sección «Citas» de `TipoCentroResource`; regla en `ProfesionalesConCita`, usada por `AgendaCentroQuery`, `DisponibilidadService::obtenerSlotsDe()`, `CitacionService::crearCita()` y `GestionAusenciaService`. TF-RCC-01 a 09. En staging, la única cita afectada (#102, `aux1.ciam`, `TEST_CIAM`) y su solicitud, de baja lógica; hueco 5769 libre; registros del mundo 2026 y 2027 retirados; el seeder ya no la crea. Documentación: `PD-2026-12-02-09` a `11`.

---

## DS-2026-12-03-01

- **Fecha y hora:** 2026-12-03 00:17 (Europe/Madrid)
- **Tarea:** correcciones de la agenda del centro, 2: la vista «Semana del centro» no se lee (petición del desarrollador: «Al intentar representar todos los huecos de toda la semana en horizontal, acaban muy estrechos y no se ve nada. Como solución, se me ocurre representar sólo los slots ocupados. Otra posibilidad es utilizar sliders para ir mostrando y ocultando días o slots dentro de un día. Y la otra posibilidad es directamente prescindir de esta vista y dejar "Día del centro" y "Semana del profesional"»).
- **Pregunta (literal):** ¿Qué hacemos con la vista «Semana del centro», que hoy dibuja todos los huecos de cada profesional y día en una tira de ~100 px y no se lee? Opciones: resumen por celda (sin dibujar huecos: en cada celda, libres, citas y el primer hueco libre, con una barra de ocupación; ausencia y «En otro centro» como texto; un clic en la celda abre ese día del centro, en el nombre, su semana), quitar la vista, solo los ocupados, sliders.
- **Respuesta (literal):** «Resumen por celda (Recomendado)»
- **Estado:** aplicada (2026-12-03)
- **Dónde se aplicó:** `ProfesionalAgenda::resumen()` (nuevo `ResumenDiaAgenda`) y `propuestos()`; `semana.blade.php` pinta el resumen (título, barra de ocupación con `progress` de Bootstrap, citas, primer hueco, «hasta dd/mm», «N propuestos») y la celda abre el día; `op-agenda-tira` sustituida por `op-agenda-ocupacion` en el SCSS y el catálogo. TF-AGC-33, 34 y 34 bis. Documentación: `PD-2026-12-03-01`.


---

## DS-2026-12-03-02

- **Fecha y hora:** 2026-12-03 08:23 (Europe/Madrid)
- **Tarea:** correcciones de la agenda del centro, 3: semana del centro sin leyenda ni filtros que no usa, y la celda abre el día del profesional en una ventana.
- **Petición (literal):** «aparece el código de colores en la parte superior, cuando en realidad no lo estamos usando. Tampoco tienen función los switches "Agenda dinamizadora", "mostrar anuladas", "solo huecos libres" y el selector "Tipo de hueco". Podemos eliminar todo esto. Por otro lado, al hacer click en cualquier punto de la tabla, te lleva a la pantalla "Día del centro", con todos los profesionales. Debería mostrar un pop-up con la info del día para el profesional seleccionado, donde podamos elegir un slot ocupado para ver el detalle o uno libre para crear una nueva cita.»
- **Estado:** aplicada (2026-12-03)
- **Dónde se aplicó:** `agenda-centro-page.blade.php` (leyenda, tipo de hueco y los tres interruptores, fuera de la semana; siguen en el día del centro y en la semana de un profesional, donde sí filtran los bloques); `AgendaCentroPage::agenda()` (en la semana, solo el filtro de perfil); `abrirDiaProfesional()`, `diaProfesional` y la ventana `dia-profesional.blade.php`; `accionBloque()` y `bloqueResaltado()` compartidos con `bloque.blade.php`. TF-AGC-35 a 37; TF-AGC-31 adaptado. Documentación: `PD-2026-12-03-02`.
- **Interpretación:** «eliminar» se aplica a la semana del centro, la vista de la que habla la petición; en las vistas por horas los filtros y la leyenda sí tienen efecto y se conservan. La ventana muestra los nombres como el día del centro (con la misma privacidad: protegidas como «Cita»), porque hay que reconocer la cita para abrirla.


---

## DS-2026-12-03-03

- **Fecha y hora:** 2026-12-03 08:55 (Europe/Madrid)
- **Tarea:** correcciones de la agenda del centro, 4: presentación del «Día del centro» (petición del desarrollador: «1. la columna de horas a la izquierda no se ve, se solapa con la columna del primer profesional. En cualquiercaso, como los slots muestras su hora, no sería necesaria esa columna, se puede eliminar. 2. Los slots muestran el tipo de slot en un texto ("cita", "Libre") Hay que decidir si lo quitamos del slot o eliminamos las leyendas de la parte superior de la pantalla. Algo parecido pasa con el tooltip, al pasar por encima de un slot muestra algo como "11:00 - Cita - José Pérez - Cita", parece que usa dos veces el tipo de slot para construir la descripción. 3. esto es menor, pero el rayado en el background de "Reserva urgencias" hace que el texto sea poco legible. Mejor dejarlo en un rojo-rosa tenue sólido.»).
- **Pregunta (literal):** Vista «Día del centro»: cada slot repite en texto lo que ya dicen su color y su icono («Libre», «Cita»…), y además está la leyenda de colores arriba. ¿Qué quitamos? Opciones: texto del slot (se queda la leyenda; los estados de la cita solo se distinguen por color e icono), leyenda de arriba (cada slot se explica solo, con el estado de la cita en el texto).
- **Respuesta (literal):** «Texto del slot (Recomendado)»
- **Estado:** aplicada (2026-12-03)
- **Dónde se aplicó:** `BloqueAgenda::texto()`, `detalleVisible()` y `descripcion()`; `bloque.blade.php` (sin el texto de la categoría ni la rama de la semana antigua); `horas.blade.php` sin columna de horas (también en la semana de un profesional, que usa la misma rejilla); `CategoriaBloqueAgenda::Urgencias` sin `op-agenda-trama`; la ventana del día usa `detalleVisible()`. TF-AGC-38 y 39. Documentación: `PD-2026-12-03-03`.


---

## DS-2026-12-03-04

- **Fecha y hora:** 2026-12-03 11:15 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 0 (paso 0.9, parada de B18): los profesionales no tienen DNI en VIDA.
- **Pregunta:** ¿cómo se resuelve que ningún profesional tenga DNI (columna, quién la rellena, qué hace la comprobación si falta)?
- **Respuesta (literal):** «B18 - añadimos el DNI de profesional y lo ciframos. Lo rellena la misma persona que da el alta del profesional. La comprobación, en caso de detectar que falta un DNI, avisa y se para.»
- **Estado:** decidida (se aplica en la fase 6)

---

## DS-2026-12-03-05

- **Fecha y hora:** 2026-12-03 11:15 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 0 (paso 0.10, parada de B19): no existe el cierre de la Historia Social.
- **Pregunta:** ¿dónde y quién cierra una Historia Social?
- **Respuesta (literal):** «B19 la historia social la cierra un usuario con rol intervencion, de momento sin verificar nada aunque más adelante seguramente pondremos condiciones como no haber tenido actividad en x tiempo.»
- **Preguntas de seguimiento:** (1) ¿se mantiene la regla actual de `HistoriaSocial::cerrar()` (no cerrar con prescripciones en curso)? (2) ¿se puede reabrir una historia cerrada y quién la reabre?
- **Respuesta (literal):** «B19.1 Mantenemos esa verificación, quería decir que no introducimos verificacione nuevas. B19.2 Sí se puede, la reabre un profesional con rol intervencion (¿permiso historia.reabrir?)»
- **Estado:** decidida (se aplica en la fase 6): permisos nuevos `historia.cerrar` e `historia.reabrir`, asignados al rol `intervencion`; se mantiene la regla de prescripciones en curso; al cerrar se crea la retención `intervencion_cerrada` y al reabrir se levanta.


---

## DS-2026-12-03-06

- **Fecha y hora:** 2026-12-03 11:20 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 0 (paso 0.6): criterio de purga de las auditorías en claro (B14).
- **Pregunta:** criterio propuesto por contenido, no por fecha: se borra la fila de `audits` si, para algún campo cifrado de su modelo, `datos_antes` o `datos_despues` tiene un valor no vacío que no tiene el formato del cifrado de Laravel (empieza por `eyJpdiI6`). Hoy son 7 de 350 filas (1 de `Ciudadano`, 6 de `Ficha`).
- **Respuesta (literal):** «B14. OK.»
- **Estado:** decidida (se aplica en la fase 4)


---

## DS-2026-12-03-07

- **Fecha y hora:** 2026-12-03 11:35 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 0 (paso 0.8): modelo de slots (B17, con efecto en B8).
- **Contexto:** el materializador genera una rejilla completa por cada tipo de slot del horario (Descanso, Trabajo propio, Sesión interna y Mesa de trabajo encima de Entrevista): 1936 franjas con huecos superpuestos. Se descartó la propuesta inicial (pivote de tipos por slot con la duración más corta) tras la explicación del desarrollador.
- **Explicación del desarrollador (literal):** «Un día tipo tiene n slots disponibles para citas, que empiezan en la hora de apertura de atención y acaban en la hora de fin de atención. Hay slots todos los días de pausa/descanso. Esos slots tienen la duración definida en el tipo de centro para las citas (supongamos media hora). Además hay actividades (internas, colectivas, comunitarias) que se programan individualmente y ocupan varios slots de citas según su duración. Estas actividades anulan los slot en los que se superponen. Por ejemplo, si hay slots cada media hora a partir de las 10:00 y pongo una actividad interna de una hora a las 10:00, se anulan los slots de las 10:00 y las 10:30.»
- **Preguntas:** (1) ¿la duración de la cita y el porcentaje de reserva de urgencias pasan al tipo de centro? (2) ¿qué es la pausa o descanso diario? (3) ¿para qué quedan los tipos de slot?
- **Respuesta (literal):** «1. OK, la pasamos a tipo de centro. OK tambien a poner en tipo de centro el porcentaje de reserva de urgencias. 2. La pausa o descanso es un slot de media hora, que se define para cada profesional con agenda: uno puede tenerla a las 10:30, otro a las 11:00... Creo que falta el interfaz de supervisión para establecer esto: una vez definido el cuadrante mensual para un profesional, con sus slots de citas, el supervisor marca un slot de 30 minutos a la hora que él decida. Si anula un slot de citas porque las citas son de media hora, todo correcto. Si anula una cita de una hora, hay que reasignar la media hora restante como tiempo de trabajo personal. 3. Los necesitamos para afinar la agenda del profesional: además de citas, nos permite definir tiempo de descanso, tiempo de trabajo personal, slot para urgencias, atención telefónica o domiciliaria... Aquí la idea es que el sistema propone un esquema de slots ideal (todo citas de la duración prefijada) y el supervisor la ajusta a las necesidades reales del centro.»
- **Estado:** decidida (fase 5). Amplía la fase 5 con una interfaz de supervisión que no estaba en las instrucciones.
- **Pregunta de seguimiento:** ¿el supervisor ajusta con un patrón semanal por profesional que se aplica al generar cada cuadrante, más ajustes sueltos por día, o siempre día a día?
- **Respuesta (literal):** «Mejor por cuadrante, no uno a uno.»
- **Interpretación:** el ajuste se define una vez por profesional en el cuadrante mensual (p. ej. descanso a las 10:30 de lunes a viernes) y se aplica a todos sus días; no se marca hueco a hueco ni día a día.


---

## DS-2026-12-03-08

- **Fecha y hora:** 2026-12-03 11:44 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 0 (paso 0.8): huecos del personal nuevo con cuadrante publicado (B16).
- **Contexto:** al adscribir a un profesional, `UsuarioUoObserver::created()` ya crea un perfil horario por defecto marcado `pendiente_verificar` y avisa a la supervisión.
- **Pregunta:** ¿se generan los huecos con el perfil por defecto aunque esté pendiente de verificar, o solo cuando la supervisión lo verifica?
- **Respuesta (literal):** «B16 lo verifica la supervisión»
- **Estado:** decidida (fase 5): los huecos del cuadrante publicado se generan cuando la supervisión verifica el perfil horario (desde ese día hasta fin de mes, y el mes siguiente si ya está publicado), sin tocar lo existente; mientras el perfil esté pendiente, no se genera nada y el aviso a la supervisión lo dice.


---

## DS-2026-12-03-09

- **Fecha y hora:** 2026-12-03 11:47 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 0 (paso 0.4): B4, B6 y B10.
- **Preguntas:** (B4) quitar `backoffice.documentos_ver` al rol `supervision` cierra también `InformeResource` (misma comprobación) y deja fuera a la supervisión con `intervencion` (`dir.ciam`, `dir.css`), porque `intervencion` no tiene ese permiso: ¿vale? (B6) la excepción `supervisa` sigue haciendo falta para la supervisión adscrita que no es la referencia: ¿se limita a la supervisión adscrita en vez de quitarla? (B10) ¿se abren los avisos de equipo a las UO descendientes y la escalada sube a la UO padre cuando no hay supervisor en la propia?
- **Respuesta (literal):** «B4 se cierran informes a profesionales con solo supervision, si tienen también intervención pueden acceder. B6 limitamos a la supervisión adscrita. B10 OK»
- **Estado:** decidida (fase 2):
  - B4: Documentos e Informes del backoffice se cierran a la supervisión sola; con `intervencion` además, siguen abiertos. Se resuelve en `BackofficePolicy` (sin quitar el permiso al rol), con el mismo criterio de «otro rol concede» que `CiudadanoPolicy::update()`.
  - B6: `exigirAperturaDelPrincipal()` exige `supervisa()` y `adscritoA()`.
  - B10: avisos de equipo a la UO propia y a sus descendientes; la escalada sube a la UO padre si en la del destinatario no hay otro supervisor activo.


---

## DS-2026-12-03-10

- **Fecha y hora:** 2026-12-03 11:48 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 0: confirmaciones pendientes de las instrucciones (B1, B8, C1).
- **Preguntas:** (B1) ¿se confirma el diseño del módulo `Comunicaciones` de la tabla de decisiones? (B8) ¿cada tipo de centro elige los tipos de slot que pueden usar sus centros (con DS-2026-12-03-07: los tipos con que la supervisión ajusta el cuadrante)? (C1) ¿se queda la cancelación de las sesiones futuras al dar de baja una actividad?
- **Respuesta (literal):** «B1 lo dejamos para más adelante y hacemos todo lo que no nos bloquee. B8 OK. C1 se queda»
- **Estado:** decidida. B1 aplazado: de la fase 1 se hace lo que no depende del correo (B2: bloqueo por intentos y cambio obligatorio en el primer acceso); el aviso «contraseña cambiada», la recuperación por correo y el correo de la vigilancia (fase 7) esperan. B8 confirmado (fase 5). C1 confirmada: sin cambios de código, se documenta como regla (fase 6).


---

## DS-2026-12-03-11

- **Fecha y hora:** 2026-12-03 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 5 (B8, B17 rediseñado por DS-2026-12-03-07, B16): diseño antes de empezar.
- **Propuesta:** cuatro pasos con un commit cada uno.
  1. Duración de la cita, porcentaje de urgencias y tipos de slot permitidos en el tipo de centro (B8).
  2. Rejilla única por franja: duración del tipo de centro y tipo de slot de citas.
  3. Ajustes de la supervisión por cuadrante y profesional: tipo de slot, días, hora y duración. La parte de una cita que quede sin cubrir pasa a «Trabajo propio».
  4. B16: huecos al verificar el perfil, más la acción manual.
- **Preguntas y respuestas (opciones elegidas):**
  - **Lista de tipos de slot del horario de centro:** «Retirarla». Los tipos los elige el tipo de centro y son los que la supervisión usa en sus ajustes.
  - **Huecos ya generados:** «Regenerar desde hoy». Se borran los futuros libres y sin cita de los cuadrantes publicados y se regeneran con la rejilla nueva, sin tocar los que tienen cita ni los pasados. Antes se informa del recuento y se para a confirmar.
  - **Ajuste sobre una hora con cita:** «Cita intacta y aviso», como con los eventos (RN-08).
  - **Mes siguiente:** «Se copian». Al generar un cuadrante se copian los ajustes del mes anterior de cada profesional que siga.
- **Estado:** decidida.


---

## DS-2026-12-03-12

- **Fecha y hora:** 2026-12-03 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 5 (pasos 2 y 3).
- **Preguntas y respuestas (opciones elegidas):**
  - **Regenerar la rejilla en staging:** «Sí, ejecútala» después de desplegar el paso 2. La simulación daba 6.371 huecos borrados, 4.138 creados y 173 conservados.
  - **Tipo de cita genérico:** «Solo Entrevista». En staging admitía los seis tipos de slot, y con los ajustes del paso 3 un Descanso se podría citar. Una migración de datos lo deja enlazado solo a Entrevista (si la tiene) e informa de las filas que quita.
- **Estado:** decidida.


---

## DS-2026-12-03-13

- **Fecha y hora:** 2026-12-03 22:45 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 6 (`docs/instrucciones-cli/2026-12-bloqueantes-1-0.md`, pasos 1 y 2; TF-BLQ-54 y 56).
- **Preguntas (literal):**
  1. (B18, PISO) El PISO firmado es el escaneo de una firma manuscrita (`metodo_conformidad_ciudadano = manuscrita_escaneada`, canal `escaneo`, normalizado a PDF/A con Ghostscript): no lleva certificado y la normalización quitaría cualquier firma digital. ¿Qué hacemos con «se aplica también al PISO firmado»?
  2. (B19, plazo) ¿La retención `intervencion_cerrada` dura, desde el cierre, los `conservacion_anyos` del tipo documental de cada documento (indefinida si el tipo no lo tiene), y al reabrir se levanta (`hasta = ahora`)?
  3. (B19, historias ya cerradas) En la BD compartida hay 20 historias en estado `cerrada` sin retenciones. ¿Se retienen sus documentos con una migración de datos?
- **Respuesta (literal, opciones elegidas):**
  1. «No se aplica (Recomendado)»: la comprobación del DNI solo para informes firmados con certificado. El PISO sigue igual; se anota como PD y en el BACKLOG para cuando haya PISO con firma digital.
  2. «Sí, conservacion_anyos (Recomendado)»: hasta = fecha de cierre + conservacion_anyos del tipo; null si el tipo no tiene plazo. Al reabrir, hasta = ahora.
  3. «No»: solo los cierres a partir de ahora crean retención.
- **Estado:** decidida (fase 6).


---

## DS-2026-12-03-14

- **Fecha y hora:** 2026-12-03 11:48 (Europe/Madrid). Registrada el 2026-12-07 al empezar el paso 1.
- **Tarea:** limpieza de comentarios y PHPDoc por módulos (`docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`).
- **Pregunta:** no consta el texto literal; la respuesta aprueba la propuesta de instrucciones de la limpieza por módulos (13 pasos, uno por módulo, `vida/app` al final), tal como la cita la instrucción en «Origen».
- **Respuesta (literal):** «OK a las instrucciones de limpieza de comentarios por módulos»
- **Estado:** aplicada (2026-12-09).
- **Dónde se aplicó:** los 13 pasos de la instrucción, del 7 al 9 dic de 2026; el último, `vida/app` (paso 13, TF-QC-31). Detalle y commits en `CHANGELOG-122026.md`.


---

## DS-2026-12-07-01

- **Fecha y hora:** 2026-12-07 hacia las 19:45 (Europe/Madrid; la entrada se escribió al recibir la respuesta, hora aproximada)
- **Tarea:** runbook: datos iniciales y configuración mínima (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`, paso 1.4, antes del paso 2).
- **Preguntas (literal):**
  1. **Seeders que sobrescriben:** propongo que todos los de tipo (a) marcados con «sí» solo creen lo que falta, como `PrestacionesSeeder`. Eso incluye que `CatalogosSistemaSeeder` deje de reactivar valores y que `TiposDocumentalesSeeder` deje de cambiar nombres. Las dos cargas desde fuentes oficiales (catálogos oficiales y unidades territoriales) seguirían actualizando, porque su diseño es seguir a la fuente. ¿De acuerdo?
  2. **Seeders con datos mezclados:** Propongo sacar de `CentroSeeder` los tres catálogos (tipos de espacio, tipos de actividad y segmentos) a un seeder propio de tipo (a). Los centros y la red de ejemplo se quedarían como (c). `AgendaSeeder` quedaría entero como (b)/(c). Las fichas de `IntervencionSeeder` («Situación económica», «Situación de vivienda», «Valoración social libre») y la «Valoración ASP inicial»: ¿son institucionales (a) o configuración de cada organización (b)? Si son (b), `AreasEncargoSeeder`, que las enlaza, se queda sin fichas.
  3. **Tipos de centro:** RB1 los pone en (b), pero las prestaciones, que son (a), dependen de ellos. (i) Los 13 tipos base del catálogo pasan a (a): se crean en `DatosInicialesSeeder` antes de las prestaciones, sin UO funcional, y `adm_sistema` la asigna después. (ii) Se quedan en (b) y hace falta un paso posterior que enlace las prestaciones cuando existan los tipos. Recomiendo la (i).
  4. **`TipoPlanSeeder`:** propongo que sea (a). Los siete tipos entrarían en `DatosInicialesSeeder`, `asp_general` sería el principal y se ofrecerían en `css_general` si ese tipo existe. ¿Te parece bien?
- **Respuesta (literal):** «1. OK  2. (b) 3. (i) 4. ok (a)»
- **Estado:** aplicada (pasos 2 a 4 del encargo).
- **Dónde se aplicó:** paso 2, seeders (`DatosInicialesSeeder` y los que solo crean lo que falta); pasos 3 y 4, en sus commits.


---

## DS-2026-12-07-02

- **Fecha y hora:** 2026-12-07 19:56 (Europe/Madrid)
- **Tarea:** runbook: datos iniciales y configuración mínima (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`, paso 2), al aplicar DS-2026-12-07-01.
- **Preguntas (literal):**
  1. Tipos de centro sin UO funcional (DS-2026-12-07-01, punto 3): `tipos_centro.unidad_organizativa_id` es NOT NULL y `MigracionTipoCentro` no crea ningún tipo si no hay ninguna UO. En una instalación nueva, cuando se lanza `DatosInicialesSeeder` no existe ninguna UO. ¿Cómo lo resolvemos? Opciones: (A) `DatosInicialesSeeder` crea la UO raíz si no hay ninguna (nombre = `configuracion.nombre_organizacion`, tipo `ayuntamiento`) y los 13 tipos quedan con esa UO funcional; `adm_sistema` la cambia después en cada tipo. (B) Migración que hace nullable `unidad_organizativa_id`; los tipos nacen sin UO funcional y hay que revisar todo el código que da por hecha la UO funcional (ámbito por jerarquía funcional, RN-03). (C) El runbook pide crear antes la UO raíz en el backoffice y se lanza `DatosInicialesSeeder` después del primer usuario.
  2. Tipos de UO: el catálogo `tipos_unidad_organizativa` (ayuntamiento, área de gobierno, distrito, DG, SG, departamento, centro) solo lo crea `UoSeeder`, que no se ejecuta en producción. Sin él, el formulario de UO del backoffice no ofrece ningún tipo y no se puede crear la estructura. ¿Lo sacamos de `UoSeeder` a un seeder propio de tipo (a), solo lo que falta, dentro de `DatosInicialesSeeder`?
- **Respuesta (literal, opciones elegidas):**
  1. «(A) Crear UO raíz (Recomendado)»
  2. «Sí, tipo (a) (Recomendado)»
- **Estado:** aplicada (paso 2 del encargo).
- **Dónde se aplicó:** paso 2: `UnidadOrganizativaRaizSeeder`, `TiposCentroSeeder` y `TiposUnidadOrganizativaSeeder`, dentro de `DatosInicialesSeeder`.


---

## DS-2026-12-07-03

- **Fecha y hora:** 2026-12-07 20:32 (Europe/Madrid)
- **Tarea:** runbook: datos iniciales y configuración mínima (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`, paso 4.2).
- **Pregunta (literal):** El inventario encontró otras ausencias que fallan sin avisar. ¿Añado a `sistema:vigilar` alguna de estas comprobaciones? (1) No hay ningún colectivo protegido activo: no se puede marcar a nadie como protegido. (2) No hay ningún tipo de plan activo, o ninguno es principal: «+ Abrir plan» no aparece. (3) Hay prestaciones activas sin ningún tipo de centro: no se ofrecen en ningún centro.
- **Respuesta (literal):** pendiente; resuelta con P8 del cierre de la 1.0 (`DS-2026-12-09-07`): las tres.
- **Estado:** confirmada
- **Dónde se aplicó:** `VigilanciaSistema` (cierre de la 1.0, fase 3, P8).

## DS-2026-12-08-01

- **Fecha y hora:** 2026-12-08 16:33 (Europe/Madrid)
- **Tarea:** limpieza de comentarios y PHPDoc por módulos (`docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 3, Documentos; regla 4: los comentarios dudosos se preguntan y no se tocan).
- **Pregunta (literal):** En `vida/Modules/Documentos/app/Services/ResolverFuentesInforme.php` (`construirMapaValores()`), cuatro comentarios dan como motivo de los merge tags a «—» algo que ya no es cierto: el módulo Intervención existe, y la relación usuario → centro también (centro de trabajo, `CentroDeUsuario`). Los valores siguen a «—» y la entrada del BACKLOG (§ fuentes automáticas sin resolver) sigue abierta, así que lo pendiente es verdad; el porqué no. Los he dejado como estaban. ¿Los reescribo para que solo remitan al BACKLOG («pendiente (BACKLOG)»), o prefieres resolver antes esos merge tags?
  - `:239` `// Expediente — pendiente hasta módulo Intervención (BACKLOG)` (`numero_expediente`, `motivo_demanda`)
  - `:257` `// Plan de intervención — pendiente hasta módulo Intervención (BACKLOG)` (`lista_prestaciones`, `fecha_inicio_plan`, `objetivos_plan`)
  - `:262` `// Profesional — campos extendidos pendientes de módulo Usuarios completo (BACKLOG)` (`numero_colegiado`)
  - `:267` `// Centro — pendiente de relación User→Centro en módulo Usuarios (BACKLOG)` (`nombre_centro`, `direccion_centro`, `telefono_centro`)
- **Respuesta (literal):** «OK a todas» (10 dic 2026)
- **Estado:** `aplicada` (14 dic 2026); decidida el 10 dic 2026: opción (a), reescribir los cuatro comentarios para que solo remitan a la entrada del BACKLOG («pendiente (BACKLOG)»); los merge tags no se rellenan ahora. Se aplica con la instrucción `docs/instrucciones-cli/grok/2026-12-comentarios-ds-08-09.md`.
- **Dónde se aplicó:** `2cd626e6` (`ResolverFuentesInforme::construirMapaValores()`, los cuatro comentarios).

## DS-2026-12-09-01

- **Fecha y hora:** 2026-12-09 10:58 (Europe/Madrid)
- **Tarea:** limpieza de comentarios y PHPDoc por módulos (`docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 5, Prestaciones; regla 4: los comentarios dudosos se preguntan y no se tocan).
- **Pregunta (literal):** En `vida/Modules/Prestaciones/app/Models/PrestacionPersona.php:97` (`origen()`), el resumen dice «Origen: línea de resolución o prescripción (null en las directas).», pero desde la fase 6 el origen también puede ser una `InscripcionSesion` (así lo dice el `@property $origen_type` del mismo modelo y lo hace `PrestacionPersonaService::desdeInscripcion()`). Lo he dejado como estaba. ¿Lo reescribo como «Origen: línea de resolución, prescripción o inscripción en una actividad (null en las directas).», o lo quito y dejo que lo diga el `@property`?
- **Respuesta (literal):** «OK a todas» (10 dic 2026)
- **Estado:** `aplicada` (14 dic 2026); decidida el 10 dic 2026: opción (a), reescribir el resumen como «Origen: línea de resolución, prescripción o inscripción en una actividad (null en las directas).». Se aplica con la instrucción `docs/instrucciones-cli/grok/2026-12-comentarios-ds-08-09.md`.
- **Dónde se aplicó:** `6b812662` (`PrestacionPersona::origen()`).

## DS-2026-12-09-02

- **Fecha y hora:** 2026-12-09 11:16 (Europe/Madrid)
- **Tarea:** limpieza de comentarios y PHPDoc por módulos (`docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 6, Ciudadanía; regla 4: los comentarios dudosos se preguntan y no se tocan).
- **Pregunta (literal):** En `vida/Modules/Ciudadania/app` hay comentarios que explican la decisión por un rol, pero el código ya decide por policy, y ninguna ruta usa ya el middleware `role:intervencion`. Los he dejado como estaban. ¿Los reescribo para que nombren la policy que decide, sin hablar de roles (por ejemplo, «Si se ofrece el enlace a la historia social: la condición de la ruta, `HistoriaSocialPolicy::abrirPantallas`»)?
  - `Http/Livewire/FichaCiudadanoPage.php:304-305` (`puedeVerHistoria()`): «Mira el rol porque reproduce el middleware `role:intervencion` de las rutas de Intervención: con otro rol el enlace llevaría a un 403.» El código llama a `can('abrirPantallas', HistoriaSocial::class)`, y el comentario en línea de debajo lo dice bien.
  - `Services/CabeceraPersona.php:214-215` (`estadoHistoria()`): «(la ruta exige además el rol `intervencion`, como la ficha)». El código solo llama a `can('abrirPantalla', $historia)`.
  - `Http/Livewire/AltaCiudadano.php:276` (`seleccionarExcepcionPadron()`): «PSH y VVG solo están disponibles para roles intervencion y supervision.», y `:286`: «PSH y VVG requieren rol profesional». El código llama a `can('altaSinPadronProtegida', Ciudadano::class)`.
- **Respuesta (literal):** «OK a todas» (10 dic 2026)
- **Estado:** `aplicada` (14 dic 2026); decidida el 10 dic 2026: opción (a), reescribir los comentarios para que nombren la policy que decide, sin hablar de roles. Se aplica con la instrucción `docs/instrucciones-cli/grok/2026-12-comentarios-ds-08-09.md`.
- **Dónde se aplicó:** `516c0c22` (`FichaCiudadanoPage::puedeVerHistoria()`, `CabeceraPersona::estadoHistoria()` con `abrirPantalla`, el método que llama el código, y `AltaCiudadano`).

## DS-2026-12-09-03

- **Fecha y hora:** 2026-12-09 11:33 (Europe/Madrid)
- **Tarea:** limpieza de comentarios y PHPDoc por módulos (`docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 7, Supervisión; regla 4: los comentarios dudosos se preguntan y no se tocan).
- **Pregunta (literal):** En `vida/Modules/Supervision/app/Http/Livewire/ActividadesPage.php:932` y `ConfiguracionCentroPage.php:450`, el resumen de `centroDelSupervisor()` dice «Resuelve el Centro asociado a la primera UO activa del supervisor autenticado.», pero el método llama a `CentroDeUsuario::centroSupervisado()`, que devuelve el centro activo o el elegido en el selector de Supervisión (paso 8 ter.2 de Tipo de Centro), no el de la primera UO. Los he dejado como estaban. ¿Los reescribo como «Centro supervisado: el activo o el elegido en el selector de Supervisión.» (como ya dice `EquipoPage::centroActivo()`), o los quito?
- **Respuesta (literal):** «OK a todas» (10 dic 2026)
- **Estado:** `aplicada` (14 dic 2026); decidida el 10 dic 2026: opción (a), reescribir los dos resúmenes como «Centro supervisado: el elegido en el selector de Supervisión o el activo; si no, el primero que puede supervisar.», en el orden real del código. Se aplica con la instrucción `docs/instrucciones-cli/grok/2026-12-comentarios-ds-08-09.md`.
- **Dónde se aplicó:** `043f0738` (`ActividadesPage` y `ConfiguracionCentroPage`, `centroDelSupervisor()`).

## DS-2026-12-09-04

- **Fecha y hora:** 2026-12-09 11:55 (Europe/Madrid)
- **Tarea:** limpieza de comentarios y PHPDoc por módulos (`docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 8, Mensajes; regla 4: los comentarios dudosos se preguntan y no se tocan).
- **Pregunta (literal):** En `vida/Modules/Mensajes/app` hay cuatro comentarios que hablan de «el rol de supervisión» o de «la UO del supervisor», mientras que el código ya decide por permiso y por policy con ámbito (B10: su UO o una descendiente). Los he dejado como estaban. ¿Los reescribo para que nombren el permiso o la policy y el ámbito?
  - `Http/Livewire/ControlAlertasPage.php:52` (`mount()`): «Exige el rol de supervisión.». El código comprueba el permiso `supervision.panel`.
  - `Livewire/NuevoAvisoSupervisor.php:35` (`mount()`): «Exige el rol de supervisión y preselecciona la UO del supervisor.». El código comprueba `AlertaPolicy::crearAvisoEquipo`.
  - `Services/AlertaService.php:161` (`crearAvisoSupervisor()`): «`@param` … `$uo` UO del equipo; debe ser la del supervisor.», y `:163`: «`@throws` … Si no tiene el rol de supervisión o la UO no es la suya.». El comentario en línea de `:167` y el código (`AlertaPolicy::crearAvisoUo`) admiten también una UO descendiente.
- **Respuesta (literal):** «OK a todas» (10 dic 2026)
- **Estado:** `aplicada` (14 dic 2026); decidida el 10 dic 2026: opción (a), reescribir los comentarios para que nombren el permiso o la policy y el ámbito, incluidos los dos casos añadidos: `NuevoAvisoSupervisor.php:17` y `UnauthorizedException.php:24`. El mensaje de la excepción `noEsSupervisor()` («El usuario #id no tiene el rol de supervisión.») se cambia por uno que no nombre un rol. Se aplica con la instrucción `docs/instrucciones-cli/grok/2026-12-comentarios-ds-08-09.md`.
- **Dónde se aplicó:** `8ed3e60e` (`ControlAlertasPage`, `NuevoAvisoSupervisor`, `AlertaService::crearAvisoSupervisor()` y `UnauthorizedException`, con los mensajes de `noEsSupervisor()` y `uoAjena()`).

## DS-2026-12-09-05

- **Fecha y hora:** 2026-12-09 12:50 (Europe/Madrid)
- **Tarea:** limpieza de comentarios y PHPDoc por módulos (`docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 11, Atención; regla 4: los comentarios dudosos se preguntan y no se tocan).
- **Pregunta (literal):** El docblock de `RegistroAtencion::crearDesdeOrigen()` (`vida/Modules/Atencion/app/Models/RegistroAtencion.php:208-209`) dice «Crea un RegistroAtencion desde la inscripción en una actividad. Llamado por el módulo Centro (fase 2) — no requiere profesional.». Fuera de su test (TF-AT-05) no lo llama nadie: ni Centro ni otro módulo crean registros de atención con origen (la inscripción en actividades de la fase 6 no lo usa). Lo he dejado como estaba. ¿Reescribo el comentario para quitar la referencia a Centro, o el método es código muerto que hay que retirar en otra tarea (eso sería un cambio de código, fuera de esta limpieza)?
- **Respuesta (literal):** «OK a todas» (10 dic 2026)
- **Estado:** `aplicada` (14 dic 2026); decidida el 10 dic 2026: opción (a), corregir ahora el comentario para quitar la referencia a Centro. Retirar `RegistroAtencion::crearDesdeOrigen()` y su test, si se confirma que es código muerto, queda como tarea aparte en el BACKLOG y fuera de la instrucción `docs/instrucciones-cli/grok/2026-12-comentarios-ds-08-09.md`.
- **Dónde se aplicó:** `af972e88` (`RegistroAtencion::crearDesdeOrigen()`; el método y TF-AT-05 siguen en el BACKLOG).
- **Nota (2026-12-26):** confirmado que no tiene consumidores (búsqueda de llamadas directas y dinámicas en código, rutas, seeders, migraciones y tests); el método y TF-AT-05 se retiran en LHF-08.

## DS-2026-12-09-06

- **Fecha y hora:** 2026-12-09 17:30 (Europe/Madrid)
- **Tarea:** limpieza de comentarios y PHPDoc por módulos (`docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 13, `vida/app`; regla 4: los comentarios dudosos se preguntan y no se tocan).
- **Pregunta (literal):** En `vida/app` hay comentarios que parecen describir algo que el código ya no hace. Los he dejado como estaban. ¿Los reescribo (o los quito) en una tarea aparte?
  1. `app/Filament/Resources/AuditResource.php:149` — «Solo accesible para roles supervision y adm_sistema.»: `canAccess()` decide por el permiso `trazabilidad.consultar`, no por roles.
  2. `app/Filament/Resources/PlantillaInformeResource.php:34` y `EstiloInformeResource.php:31` — «Accesible solo a usuarios con rol supervisor o admin_sistema.»: los roles se llaman `supervision` y `adm_sistema`, y el acceso lo deciden los métodos `can*()` (que ya llevan su propio comentario correcto).
  3. `app/Filament/Resources/InformeResource.php:29` — «Los informes se crean desde el expediente del ciudadano (flujo Livewire, pendiente).»: el asistente de informes existe desde la fase 5.
  4. `app/Filament/Resources/ConfiguracionHorarioLaboralResource.php:24` — «hasta que el módulo de Agenda esté disponible»: Agenda existe (la misma frase sale en la descripción del formulario, línea 48, que es texto de pantalla y no se toca aquí).
  5. `app/Filament/Widgets/ActividadCatalogosWidget.php:10` y `:32` — el TODO dice que falta un modelo de auditoría («no está instalado»; «cuando exista App\Models\Audit»): `App\Models\Audit` existe.
  6. `app/Queries/AccesosExpedienteQuery.php:29` — «Construye el Builder de auditoría filtrado según el rol del usuario.»: quién ve todos los accesos lo decide la policy (`HistoriaSocialPolicy::verAccesos`), como dice el comentario de la línea 43.
- **Respuesta (literal):** «OK a todas» (10 dic 2026)
- **Estado:** `aplicada` (14 dic 2026); decidida el 10 dic 2026: opción (a), reescribir los seis comentarios (quitar los que no añadan nada) y además `app/Services/CiudadanoService.php:24`. El texto de pantalla de `ConfiguracionHorarioLaboralResource.php:48` no es un comentario: no se toca y queda como arreglo pendiente en el BACKLOG. Se aplica con la instrucción `docs/instrucciones-cli/grok/2026-12-comentarios-ds-08-09.md`.
- **Dónde se aplicó:** `927943d1` (los seis y `CiudadanoService`) y `23126863` (la otra frase de la cabecera de `InformeResource`, DS-2026-12-14-04).

## DS-2026-12-09-07

- **Fecha y hora:** 2026-12-09 16:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), al empezar.
- **Pregunta (literal):** Registro de las decisiones P1 a P9f del encargo, confirmadas por el Delegado Digital el 9 dic 2026.
- **Respuesta (literal):** la de la instrucción:
  - **P1:** el modo de agenda pasa al tipo de centro (el tipo manda; lo gestiona `adm_sistema`). Los umbrales del panel de supervisión pasan a ser de cada centro, con el valor global actual como defecto; los edita la supervisión con la regla de D-1. `ConfiguracionCentroPage` deja de escribir valores globales.
  - **P2:** una cita confirmada cuya hora ya pasó solo la reprograma la supervisión, como la cancelación retroactiva; lo comprueban el servicio y la policy.
  - **P3:** `adm_sistema` sin `historia.leer`; en el backoffice ve metadatos, no contenido de documentos ni informes.
  - **P4:** la tabla de `DocumentoResource` aplica la regla de la persona más restrictiva (B13).
  - **P5:** `BandejaCitacionPage` (al abrir una solicitud) y `CitaPage` registran el acceso con `AccesoExpediente`; los listados, no.
  - **P6:** el filtro «Tipo de hueco» de la Agenda del centro sale de los tipos de slot del tipo de centro y filtra los huecos que admiten el elegido; deja de leer `HorarioCentro::tiposSlot()`.
  - **P7:** `cita_eventos` guarda el canal real de cada acción (presencial, teléfono o interno) al crear, reprogramar y cancelar; las automáticas, `Interno`.
  - **P8:** `sistema:vigilar` añade tres comprobaciones: ningún colectivo protegido activo; ningún tipo de plan activo o sin principal; prestaciones activas sin tipos de centro.
  - **P9a:** módulo `Comunicaciones` sobre las notificaciones de Laravel, con un único punto de entrada.
  - **P9b:** correo real configurable en `.env`; SMS y WhatsApp simulados con bandeja de pruebas; cada canal se activa por separado.
  - **P9c:** texto por canal y orden de canales configurable.
  - **P9d:** usos en la 1.0, solo profesionales: recuperación de contraseña, aviso de contraseña cambiada y correo de la vigilancia a `adm_sistema`.
  - **P9e:** sin preferencias ni consentimientos de ciudadanos todavía.
  - **P9f:** «aviso», nunca «notificación» (reservado a la Ley 39/2015).
- **Estado:** confirmada
- **Dónde se aplicó:** fases 1 a 5 del encargo (se anota en cada una).

## DS-2026-12-09-08

- **Fecha y hora:** 2026-12-09 16:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 0 (inventario). Tres casos en que el código no encaja con la instrucción.
- **Pregunta (literal):**
  1. P1: el modo de agenda que usa VIDA hoy está en cada horario de centro (`horarios_centro.modo_agenda`), no en el valor global, que no lee nadie. Al pasarlo al tipo de centro, ¿qué se hace con el modo del horario? Opciones: «Manda el tipo» (el modo efectivo sale del tipo; se quita el campo de `HorarioCentroResource` y el código deja de leer `horarios_centro.modo_agenda`; la columna se queda y su retirada va al BACKLOG) o «El horario puede sobrescribir».
  2. P3: con `historia.leer` retirado, `adm_sistema` sigue abriendo 11 de los 14 documentos de staging gracias a `documento.ver_carpeta` y `ciudadano.leer`. Para cumplir TF-CIE-16 (sin «Ver documento» y descarga con 403), ¿qué se hace? Opciones: «Quitar también `documento.ver_carpeta`», «Regla en `DocumentoPolicy`» o «Solo `historia.leer`».
  3. P7: al citar desde la bandeja de citación, la solicitud ya trae su canal. ¿Qué canal se guarda en `cita_eventos` para esa acción? Opciones: «Interno» o «El de la solicitud».
- **Respuesta (literal):** 1. «Manda el tipo (Recomendado)». 2. «Quitar también ver_carpeta (Recomendado)». 3. «Interno (Recomendado)».
- **Estado:** confirmada
- **Dónde se aplicó:** fase 1 (1 y 3) y fase 2 (2) del encargo.

## DS-2026-12-09-09

- **Fecha y hora:** 2026-12-09 23:30 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 2, P3. Caso que el código no encaja con la instrucción: retirado `documento.ver_carpeta` (`DS-2026-12-09-08`, respuesta 2), `adm_sistema` deja de ver también las listas de documentos e informes del backoffice, que P3 quiere conservar (metadatos).
- **Pregunta (literal):** «Cierre 1.0, P3: al retirar `documento.ver_carpeta` a `adm_sistema`, deja de ver incluso la lista de documentos e informes del backoffice, porque `BackofficePolicy::verDocumentos` exige `backoffice.documentos_ver` y además `ver_carpeta` (así B4 excluye a la supervisión sola). Ahora `adm_sistema` y `supervision` tienen los mismos permisos de backoffice. ¿Qué hacemos?» Opciones: «Quitar documentos_ver a supervisión» (la regla pasa a ser `backoffice.acceder` y además `documentos_ver` o `ver_carpeta`; nadie gana ni pierde acceso) o «adm_sistema sin listas».
- **Respuesta (literal):** «Quitar documentos_ver a supervisión (Recomendado)».
- **Estado:** confirmada
- **Dónde se aplicó:** fase 2, P3: migración `2026_12_09_200001`, `RolesSeeder` y `BackofficePolicy::verDocumentos`.

## DS-2026-12-10-01

- **Fecha y hora:** 2026-12-10 23:20 (Europe/Madrid)
- **Tarea:** encuestas de satisfacción (`docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`), paso 0.
- **Pregunta (literal):**
  0. Los identificadores TF-ENC-01 a 32 chocan con los del encargo profesional (TF-ENC-01 a 40). Propongo otro prefijo (p. ej. TF-ESA).
  1. Paso 7: no hay ni módulo `Analitica` ni exportación (solo `AnonimizadorService`, sin uso). Opciones: (a) sacar el paso 7 de esta tarea al BACKLOG, junto con la exportación de fichas; (b) una exportación mínima propia del módulo. Recomiendo (a).
  2. Permisos nuevos: `encuestas.grabar` (imprimir y grabar) para `intervencion`, `consulta_basica` y `supervision`; `encuestas.gestionar_recogida` (anular y gestión) para `supervision` y `adm_sistema`; la policy distingue centro propio y UO superior. ¿Vale? ¿Y `tramitacion`, imprime y graba?
  3. `adm_sistema` imprime y graba según el diseño (§8); la instrucción solo lo permite a los adscritos al centro. ¿Sigo la instrucción?
- **Respuesta (literal):** 0. «sí, usa TF-ESA». «D1. De momento no exportamos nada, efectivamente. Queda pendiente la exportación a un Datalake para analítica. D2. OK, añadimos tramitacion con impresion y grabación. D3. adm_sistema diseña la plantilla, ni graba ni imprime.»
- **Estado:** aplicada
- **Dónde se aplicó:** tests con el prefijo TF-ESA; paso 7 y grupo G al BACKLOG; permisos `encuestas.grabar` (intervencion, consulta_basica, tramitacion, supervision) y `encuestas.gestionar_recogida` (supervision, adm_sistema); adm_sistema no imprime ni graba. Propuestas PD-2026-12-10-09 a 11.

## DS-2026-12-11-01

- **Fecha y hora:** 2026-12-11 (Europe/Madrid)
- **Tarea:** encuestas de satisfacción, revisión tras el recorrido del desarrollador en staging.
- **Pregunta (literal):** no la hubo. El desarrollador pidió el cambio por iniciativa propia tras el recorrido.
- **Respuesta (literal):** no se transcribió en su día. Esta entrada se escribe el 11 dic a las 23:20 a partir de lo aplicado (CHANGELOG del 11 dic y PD-2026-12-11-02): al grabar, cada pregunta tiene que llevar un valor o NS/NC marcado; una pregunta sin marcar no se guarda sola como NS/NC.
- **Estado:** aplicada
- **Dónde se aplicó:** `GrabacionService`, `GrabarEncuestaPage`, TF-ESA-14, 18, 20 y 21 (`18cf38e7`).

## DS-2026-12-11-02

- **Fecha y hora:** 2026-12-11 23:20 (Europe/Madrid)
- **Tarea:** consentimientos y requisitos de acción (`docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`), paso 0.
- **Pregunta (literal):**
  1. Familia del tipo documental de los consentimientos: recomiendo `aportado_ciudadano` con origen `ciudadano`, como dice la instrucción; te lo pregunto porque `piso_firmado` (también un papel firmado por la persona) usa `informe_profesional`.
  2. Adscripción a un servicio: hoy no hay forma definida. Recomiendo que «su servicio» sea uno cuya UO está en el ámbito del usuario (`AmbitoUsuario::uoIds`), igual que los centros; la alternativa es `profesional_servicio`.
  3. «Puede ver la Historia Social» de una persona sin historia (RN-13): recomiendo `HistoriaSocialPolicy::view` si la historia existe; si no, `historia.leer` y además `CiudadanoPolicy::view`.
  4. Panel de representación con `CiudadanoPolicy::editarRelaciones` (lo que hoy protege el panel) en lugar de `ciudadano.editar`; en la práctica son los mismos roles.
  5. `exigir()` registra la verificación fallida con `ciudadano_id`, después de la transacción o por una conexión aparte, para que no la borre el rollback; supone un método nuevo en `AuditService`.
  6. Abrir HS cuando ya existe: no se verifica (no se crea nada).
  7. Plan de unidad de convivencia: recomiendo no verificar (no hay persona titular); la otra opción es verificar a cada miembro.
  8. La ingesta del escaneo va antes de la transacción del registro; si este falla, el fichero se borra.
- **Respuesta (literal):** «D1.OK; D2.OK UO en el ámbito del usuario; D3.OK; D4.OK; D5.OK; D6.OK; D7.OK a no verificar; D8.OK»
- **Estado:** aplicada
- **Dónde se aplicó:** pasos 1 a 6 de la instrucción, según avancen. La 4 se propone en PD-2026-12-11-04.

## DS-2026-12-12-01

- **Fecha y hora:** 2026-12-12 01:11 (Europe/Madrid)
- **Tarea:** consentimientos, paso 5 (servicios), permisos del §8 del diseño.
- **Pregunta (literal):**
  1. «Consentimientos, paso 5: el §8 del diseño reparte las acciones por rol, pero ningún permiso existente encaja. Propongo tres permisos nuevos. (1) `consentimientos.generar`: generar la hoja, subir el firmado y registrar uno existente; para adm_sistema, intervencion y consulta_basica. (2) `consentimientos.revisar`: marcar revisado y revocar; para adm_sistema e intervencion. (3) `consentimientos.anular`: anular por error en su centro o servicio; para adm_sistema y supervision. El autor puede anular el mismo día sin permiso aparte, y ver los consentimientos depende del acceso a la persona, sin permiso nuevo. ¿Los creo así?»
  2. «El §8 del diseño no menciona el rol `tramitacion`, que hoy tiene los mismos permisos de documentos y encuestas que `consulta_basica`. ¿Debe `tramitacion` también generar y subir consentimientos no reservados de sus centros o servicios?»
- **Respuesta (literal):** 1: «Sí, así (Recomendado)». 2: «No, como dice el §8 (Recomendado)».
- **Estado:** aplicada
- **Dónde se aplicó:** paso 5 (`ConsentimientoPolicy`, `PermisosSeeder`, `RolesSeeder` y migración que los añade).

## DS-2026-12-12-02

- **Fecha y hora:** 2026-12-12 18:20 (Europe/Madrid)
- **Tarea:** consentimientos, paso 9 (datos iniciales del CIAM Puente de Vallecas).
- **Pregunta (literal):** «Consentimientos, paso 9 (datos iniciales del CIAM Puente de Vallecas): propongo sembrar solo cuatro tipos (tratamiento_datos, autorizacion_actividades_menores, atencion_psicologica_menores y uso_imagen) y que los otros tres documentos del CIAM no sean tipos propios. (1) La «imposibilidad de comunicación con el otro progenitor» sería la vía alternativa de autorizacion_actividades_menores. (2) La «declaración responsable materna» sería el documento de soporte que se sube con esa vía. (3) El «consentimiento del mayor de 16» sería el «además firma la persona» de la regla de 16 a 18 años en atencion_psicologica_menores, con dos bloques de firma en la misma hoja. ¿Siembro así?»
- **Respuesta (literal):** «Sí, así (Recomendado)».
- **Estado:** aplicada
- **Dónde se aplicó:** paso 9 (`TiposConsentimientoCiamSeeder`, `ConsentimientosPruebaSeeder`).

## DS-2026-12-12-03

- **Fecha y hora:** 2026-12-12 23:50 (Europe/Madrid)
- **Tarea:** usabilidad, persona protegida que el usuario no puede ver (propuesta del desarrollador tras probar con ts1.css: «no da ninguna pista de qué persona es […] Propongo que además de la etiqueta "Persona con protección especial" se muestren las iniciales de esa persona»).
- **Pregunta (literal):**
  1. «Iniciales de una persona protegida que el usuario no puede ver: ¿en qué pantallas? Hoy «Persona con protección especial» sale en el buscador, en la cabecera enmascarada con «Solicitar acceso» y en su modal, y también en listados de otras personas: relaciones, convivientes, representante, agenda y citas, bandejas de supervisión y consentimientos.»
  2. «¿Qué se muestra con la etiqueta? Solo con iniciales habrá muchas coincidencias cuando haya miles de personas (p. ej. «M. G. L.»).»
- **Respuesta (literal):** 1: «Solo al pedir acceso (Recomendado)». 2: «Iniciales (Recomendado)».
- **Estado:** aplicada
- **Dónde se aplicó:** `PresentacionPersona::iniciales()`; buscador (`BuscarCiudadanoPage`: resultado y modal de solicitud) y cabecera enmascarada (`CabeceraPersonaPage`: título y modal). Relaja la restricción de dominio de colectivos protegidos (CLAUDE.md §3) solo en esas pantallas; ver PD-2026-12-12-04.

## DS-2026-12-13-01

- **Fecha y hora:** 2026-12-13 00:20 (Europe/Madrid)
- **Tarea:** rediseño de la portada (`docs/instrucciones-cli/2026-12-portada.md`), paso 0.
- **Pregunta (literal):**
  1. «Portada, fuente del titular y de «VIDA» en la marca (P11 pide Source Serif): Source Serif 4 no se sirve en local, y Source Sans 3 tampoco (está declarada en el CSS pero no hay ficheros, así que hoy se ve la fuente del sistema). ¿Qué hago?»
  2. «Dos colores del SVG de la ilustración no están en los tokens: #24507A (tejado de una casa) y #C9DDCC (copa de un árbol). ¿Qué hago?»
  3. «La etiqueta terracota «Próximamente» / «Pronto» no tiene utilidad en Bootstrap: el terracota ($vida-accent) no es un color de tema. ¿Cómo la hago?»
- **Respuesta (literal):** 1: «Fuente del cuerpo en negrita (Recomendado)». 2: «Sustituir por el más cercano (Recomendado)». 3: «Color de tema «accent» (Recomendado)».
- **Estado:** aplicada
- **Dónde se aplicó:** `auth/login.blade.php` (titular y «VIDA» en negrita), `public/images/portada/barrio.svg` (#24507A → #2A5B8A, #C9DDCC → #E2EEE4), `_bootstrap-vida.scss` (color de tema `accent`).


## DS-2026-12-13-02

- **Fecha y hora:** 2026-12-13 17:04 (Europe/Madrid)
- **Tarea:** planes, fichas y escalas configurables (`docs/instrucciones-cli/2026-12-planes-fichas-escalas-implementacion.md`), paso 0.
- **Pregunta (literal):**
  1. «D2 se contradice: el diseño (§3.1 y §9) dice que los tipos de plan existentes conservan `completo` y los nuevos nacen con `referencia`; las instrucciones (principios y paso 1.1) y TF-PFE-01 dicen que todos, también los existentes (PISO, PIA, Psicológico), pasan a `referencia`. ¿Cuál sigo?»
  2. «Las instrucciones citan D9 para la valoración profesional obligatoria del pase y remiten a "diseño §7.3" y a D10, pero el diseño solo llega a D9 (que es "total opcional") y su §7 no tiene 7.3. ¿Doy por aprobados la valoración profesional obligatoria (mínimo 20 caracteres, inmutable, nunca en el PDF) tal como la describe el paso 4.8?»
  3. «El registro real de un pase de escala no pasa por `PaseEscala::completar()`: `PaseEscalaService::registrar` crea el pase ya `completado`, calcula el total con valor × peso y no rellena ni `scores_seccion` ni `interpretacion_codigo` (solo lo hacen la factoría y los tests). Para que la interpretación por sección exista en la aplicación, ¿hago que `PaseEscalaService::registrar` calcule las puntuaciones por sección y las interpretaciones (total y por sección) y las guarde al crear el pase? Afecta también a Barthel, Pfeiffer y Lawton, que hoy se guardan sin interpretación: empezarían a tenerla.»
  4. «La pantalla donde se responde y se completa la escala no es `HerramientaEscala` (solo es un selector con un enlace) sino `RegistrarEscalaPage` (ruta `intervencion.escala.nueva`); en el flujo operativo no hay borrador. ¿Pongo la valoración profesional en `RegistrarEscalaPage` y en `PaseEscalaService`, y entiendo "el borrador puede guardarse sin ella" solo para el modelo, que sí tiene el estado `borrador`?»
- **Respuesta (literal):** 1: «Todos a referencia (Recomendado)». 2: «Sí, como el paso 4.8 (Recomendado)». 3: «Sí, en el servicio (Recomendado)». 4: «Sí, RegistrarEscalaPage (Recomendado)».
- **Estado:** aplicada (se aplica en los pasos 1 y 4)
- **Dónde se aplicó:** pendiente de los commits de los pasos 1 y 4.


## DS-2026-12-13-03

- **Fecha y hora:** 2026-12-13 21:36 (Europe/Madrid)
- **Tarea:** configuración del CIAM y datos de la demo del 21 dic (`docs/instrucciones-cli/2026-12-configuracion-ciam-demo.md`), paso 0.
- **Pregunta (literal):**
  1. «Tipo de plan `pia` (id 2): lo usan los 50 planes del mundo «Prueba CIAM» (todos en el CIAM Puente de Vallecas) y lo ofrecen el tipo de centro CIAM y el tipo «NUEVOPRUEBA». No lo usa ningún requisito. ¿Lo renombro a «PIA · Área social» conservando el registro y el slug `pia`, como propone el paso 0.2?»
  2. «El requisito de staging «crear plan» de consentimientos (atención psicológica a menores, bloqueante) apunta al tipo «Plan Psicológico» (id 3, `psicologico`), que no ofrece ningún tipo de centro y no admite entrada directa: no hay «PIA infantil». ¿Creo «PIA · Área psicológica infantil» como tipo nuevo y paso el requisito a apuntar a él (en el seeder de la demo y en la constante de `ConsentimientosPruebaSeeder`), dejando «Plan Psicológico» como está?»
  3. «Prestaciones: el catálogo ya tiene las de la Guía a nivel de servicio (SAVG 24 horas id 248, CIAM id 259, SOJ id 172, red de violencia sexual y de trata 252 a 258), pero ninguna de las 11 del paso 1 a nivel de actuación del CIAM. La vía `derivacion` es derivación a un plan especializado de VIDA, no a un recurso externo. ¿Creo las 11 como prestaciones nuevas, las dos «Derivación a…» con vía `directa` (se registra que se ha derivado) y ATEMPRO con vía `expediente_externo` (adaptador manual del gestor) y como unidad tramitadora la UO del CIAM?»
  4. «Faltan en el repositorio `docs/analisis-documentos-ciam-2026-12.md` y `docs/plan-demo-ciam-2026-12-21.md`, que la instrucción cita como contexto (minimización §6, guion §4.2). ¿Sigo solo con la instrucción (sus reglas de minimización bastan para los pasos 1 a 5) y dejo el guion del cierre para cuando estén, o espero a que los subas?»
- **Respuesta (literal):** 1: «Rename, keep slug (Recommended)». 2: «New type, repoint (Recommended)». 3: «11 new, as proposed (Recommended)». 4: «Go on without them (Recommended)».
- **Estado:** aplicada (pasos 1, 4 y 5)
- **Dónde se aplicó:** `vida/database/seeders/Ciam/` (pasos 1, 4 y 5 de la instrucción).


## DS-2026-12-14-01

- **Fecha y hora:** 2026-12-14 12:20 (Europe/Madrid)
- **Tarea:** correcciones de los informes de calidad del 11 al 14 dic (`docs/instrucciones-cli/grok/2026-12-correcciones-informes-11-14.md`), tarea 1, commit 1.4 (`vida:crear-admin`, TF-AUT-25).
- **Pregunta (literal):** «La instrucción dice que `vida:crear-admin` "pide el correo y el nombre", pero `User` no guarda un nombre propio: `name` no es asignable, `User::booted()` lo rellena siempre con el correo y `nombreVisible()` muestra el nombre del Profesional vinculado o, sin Profesional, el correo. ¿Qué hago con el nombre? (a) Solo pedir el correo: el administrador se ve por su correo, como cualquier perfil técnico sin Profesional. (b) Pedir el nombre y guardarlo en `name` a la fuerza, aunque nada lo muestre y contradiga `booted()`. (c) Pedir el nombre y crear también un Profesional vinculado, para que se vea con su nombre.»
- **Respuesta (literal):** «Solo el correo (Recomendado)».
- **Estado:** `aplicada`
- **Dónde se aplicó:** `vida/app/Console/Commands/CrearAdminCommand.php` y `vida/tests/Feature/Auth/CrearAdminCommandTest.php` (commit 1.4).


## DS-2026-12-14-02

- **Fecha y hora:** 2026-12-14 13:58 (Europe/Madrid)
- **Tarea:** informes de calidad del 9 y 10 dic (`docs/instrucciones-cli/grok/2026-12-calidad-informes-09-10-dic.md`), tarea 1, commit 1.1 (scope de «historia principal» en `HistoriaSocial`).
- **Pregunta (literal):** «La historia principal hoy está escrita dos veces en PHP con `latest()` (solo `created_at` descendente: `CiudadanoPolicy::obtenerHistoriaPrincipal()` y `AmbitoUsuario::historiaAbiertaDe()`) y una en SQL con `created_at` y después `id` descendentes (la lista de documentos). Con dos historias abiertas de la misma persona y el mismo `created_at`, `latest()` devuelve cualquiera de las dos (PostgreSQL no garantiza el orden de los empates) y la lista puede elegir otra. La instrucción dice que si el desempate por `id` cambia el resultado de `latest()` en algún caso, es un cambio de conducta y se pregunta. ¿Qué hago? (a) Un solo scope con `created_at` y `id` descendentes para los tres: el resultado deja de ser arbitrario en los empates y la policy y las listas coinciden siempre. (b) Un solo scope solo con `created_at` (como `latest()`) y la consulta SQL sin el desempate: nada cambia en PHP, pero en los empates la policy y la lista pueden seguir sin coincidir.»
- **Respuesta (literal):** «created_at e id (Recomendado)».
- **Estado:** `aplicada`
- **Dónde se aplicó:** `HistoriaSocial::scopePrincipalDe()` (commit 1.1 de la tarea 1).

## DS-2026-12-14-03

- **Fecha y hora:** 2026-12-14 15:16 (Europe/Madrid)
- **Tarea:** informes de calidad del 9 y 10 dic (`docs/instrucciones-cli/grok/2026-12-calidad-informes-09-10-dic.md`), tarea 3, commit 3.1: la vigilancia de centros reutiliza `MotivoCuadranteVacio`.
- **Pregunta (literal):** «¿Qué fecha manda en la vigilancia de la configuración de centros (`sistema:vigilar`)? (a) Hoy, como hasta ahora: un horario que entra en vigor a mitad del mes actual deja de dar aviso desde ese día, aunque el cuadrante de este mes, que se genera con el horario vigente el día 1, se haya quedado sin huecos. (b) El primer día del mes actual, como el cuadrante: la vigilancia sigue avisando de «sin horario vigente» hasta fin de mes aunque el centro ya tenga horario, y deja de avisar el día 1 del mes siguiente.»
- **Opción implementada:** (a), hoy.
  - La vigilancia mira si el centro está configurado ahora, para que `adm_sistema` lo corrija. Con (b), el aviso seguiría abierto después de corregirlo y no habría nada que hacer hasta el mes siguiente.
  - El cuadrante del mes en curso que se quedó sin huecos ya lo avisa la publicación (`MotivoCuadranteVacio::delMes()`, a la supervisión del centro y en pantalla).
  - Además, (a) es la conducta de antes: nada cambia al desplegar.
  - Lo fija TF-BLQ-64.
- **Respuesta (literal):** pendiente de que Francisco la confirme (la instrucción pide implementar una opción y anotarla).
- **Confirmación (27 dic 2026, literal):** «Sí, ambas decisiones» (DS-2026-12-27-03: fecha de hoy y criterio de títulos D-02).
- **Estado:** `aplicada` (confirmada el 27 dic 2026)
- **Dónde se aplicó:** `VigilanciaSistema::configuracionCentros()` → `MotivoCuadranteVacio::todosEn($centro, today())`; test `tf_blq_64` en `tests/Feature/Sistema/VigilanciaConfiguracionCentrosTest.php`.

## DS-2026-12-14-04

- **Fecha y hora:** 2026-12-14 17:01 (Europe/Madrid)
- **Tarea:** comentarios de las DS del 8 y 9 dic (`grok/2026-12-comentarios-ds-08-09.md`), tarea 7: la frase de la cabecera de `InformeResource` que la instrucción manda consultar si nombra roles de forma incorrecta.
- **Pregunta (literal):** «DS-2026-12-14-04. La cabecera de InformeResource (backoffice) dice: «Este recurso permite a supervisores y administradores consultar el estado de todos los informes y ejecutar la acción de anulación cuando proceda.» Nombra roles y dice «todos», pero el acceso lo decide BackofficePolicy::verDocumentos y la lista no enseña los informes de personas protegidas que el usuario no puede ver (TF-AUT-18). ¿Qué hago con la frase? Es solo un comentario, no cambia conducta.» Opciones: «Reescribirla (Recomendado)»: «Lista los informes que deja ver BackofficePolicy::verDocumentos, sin los de personas protegidas que el usuario no puede ver, y permite anularlos cuando proceda.»; «Quitarla»; «Dejarla como está».
- **Respuesta (literal):** «Reescribirla (Recomendado)»
- **Estado:** `aplicada`
- **Dónde se aplicó:** `23126863`, `app/Filament/Resources/InformeResource.php`.

## DS-2026-12-14-05

- **Fecha y hora:** 2026-12-14 17:20 (Europe/Madrid)
- **Tarea:** correcciones de los informes del 11 al 14 dic (`grok/2026-12-correcciones-informes-11-14.md`), tarea 2.2: la historia que eligen `ConsentimientoPolicy::enAmbito()` y `AccesoHistoriaPersona::ve()`.
- **Pregunta (literal):** «DS-2026-12-14-05 (tarea 2 de correcciones 11-14). La instrucción pide que ConsentimientoPolicy::enAmbito() y AccesoHistoriaPersona::ve() elijan la misma historia: «la vigente más reciente o, si no hay, la última». Hoy enAmbito() solo mira la historia vigente (abierta o en seguimiento; sin ella, la persona está fuera de ámbito), igual que CiudadanoPolicy. AccesoHistoriaPersona sí cae a la última cerrada, para decidir quién ve los consentimientos reservados. Unificarlas cambia el acceso: con una persona que solo tiene una historia cerrada en la UO del usuario, enAmbito pasaría de falso a verdadero y ese usuario vería sus consentimientos. ¿Qué hago?» Opciones: «Mantener las dos (Recomendado)»: es a propósito; el ámbito se decide por el caso abierto, como en CiudadanoPolicy, y ver la historia (aunque esté cerrada) decide los reservados; se documenta el porqué en cada una, sin cambio de acceso. «Unificar en la última»: enAmbito usa también la vigente o, si no hay, la última cerrada; cambia el acceso.
- **Respuesta (literal):** «Mantener las dos (Recomendado)»
- **Estado:** `aplicada`
- **Dónde se aplicó:** tarea 2.2 de las correcciones 11-14: comentario en `ConsentimientoPolicy::enAmbito()` y en `AccesoHistoriaPersona::ve()`; TF-CON-48 lo fija.


## DS-2026-12-14-06

- **Fecha y hora:** 2026-12-14 18:48 (Europe/Madrid)
- **Tarea:** correcciones de los informes del 11 al 14 dic (`grok/2026-12-correcciones-informes-11-14.md`), tarea 7: partir `ConsentimientosPersona`.
- **Pregunta (literal):** «Tarea 7 (partir ConsentimientosPersona): InterfazTest usa una sola instancia de la tarjeta para generar, subir y revisar, y llama a generar/abrirSubir/subir sobre ConsentimientosPersona. Al partir la tarjeta en GenerarConsentimiento y RegistrarFirmado, ese test no puede quedar «sin tocar salvo los use», como pide la instrucción. ¿Qué hago?» Opciones:
  - «Adaptar el test (Recomendado)»: cada flujo de InterfazTest pasa a su componente (generar en GenerarConsentimiento, subir en RegistrarFirmado, revisar en la tarjeta), con las mismas comprobaciones. Lo anoto como DS y en el CHANGELOG.
  - «Posponer la tarea 7»: no partir la tarjeta ahora; llevarla al BACKLOG con el conflicto y seguir con las tareas 8 a 14.
- **Respuesta (literal):** «Adaptar el test (Recomendado)»
- **Estado:** `aplicada`
- **Dónde se aplicó:** tarea 7 de las correcciones 11-14. En `InterfazTest::circuito_desde_la_tarjeta`, generar pasa a `GenerarConsentimiento` (`00ec4a61`) y subir a `RegistrarFirmado` (`39275fbc`), con las mismas comprobaciones y además `assertDispatched`. Revisar sigue en la tarjeta. El resto de `InterfazTest` y `PantallasTest`, sin tocar.

## DS-2026-12-14-07

- **Fecha y hora:** 2026-12-14 20:16 (Europe/Madrid)
- **Tarea:** correcciones de los informes 11-14 (`grok/2026-12-correcciones-informes-11-14.md`), tarea 11.1: la regla de gestión de la unidad de convivencia, en un solo método.
- **Pregunta (literal, de la instrucción):** «en la Historia Social, ¿el botón del Padrón exige además `gestionarConvivencia`?»
- **Contexto:**
  - En la Historia Social, el panel da la gestión con `update` del titular (30 nov 2026).
  - El botón «Consultar convivientes en el Padrón» exige, además, la regla de las altas del Padrón: `create` y `gestionarConvivencia` (padrón D1).
  - Hoy ningún rol sembrado tiene `ciudadano.editar` sin `ciudadano.editar_relaciones`, así que en la práctica no hay nadie con una regla y sin la otra. TF-PAD-33 lo prueba con un rol propio.
  - Unificarlas en una sola cambiaría ese caso, por lo que se dejan las dos, en el mismo método.
- **Opciones:**
  - (a) Sí, como hoy: el botón exige las dos reglas.
  - (b) No: en la Historia Social basta `update` también para el Padrón, que entonces daría altas con `update` y sin `ciudadano.crear` ni `editar_relaciones`.
- **Opción implementada:** (a), sin cambios de conducta. Las dos reglas viven en `CiudadanoPolicy::gestionarUnidadConvivencia`, con las superficies `historia` y `padron`.
- **Respuesta (literal):** «Opción (a) Sí, como hoy: el botón del Padrón en Historia Social exige las dos reglas (update + create y gestionarConvivencia).» (Francisco, 27 dic 2026, 18:14)
- **Estado:** `aplicada` (27 dic 2026): la opción (a) ya estaba implementada, sin cambios de código.
- **Dónde se aplicó:** ya aplicada antes de la respuesta, en la tarea 11.1 de las correcciones 11-14: `CiudadanoPolicy::gestionarUnidadConvivencia()` (superficie `padron`: `create` y `gestionarConvivencia`); `UnidadConvivenciaPanel::puedeConsultarPadron()` exige `puedeGestionar` (la regla de la superficie: en la Historia Social, `update`) y `ConvivientesPadronService::puedeGestionar()` (la regla `padron`), y `consultarConvivientesPadron()` lo vuelve a comprobar; TF-PAD-33.

## DS-2026-12-14-08

- **Fecha y hora:** 2026-12-14 20:25 (Europe/Madrid)
- **Tarea:** correcciones de los informes 11-14 (`grok/2026-12-correcciones-informes-11-14.md`), tarea 11.2: el `0.85` fijo de `ConvivientesPadronService::existente()`.
- **Pregunta (literal, de la instrucción):** «Qué umbral es decisión de Francisco: `matching.umbral_bloqueo` o una clave propia `matching.umbral_conviviente_padron` en la configuración del sistema.»
- **Contexto:**
  - Un conviviente del Padrón sin documento se toma por una persona que ya está en VIDA si el matching da al menos 0.85 y el nombre coincide.
  - `matching.umbral_bloqueo` vale 0.90 por defecto, así que usarlo exigiría más coincidencia que hoy.
- **Opciones:**
  - (a) `matching.umbral_bloqueo`.
  - (b) Una clave propia, `matching.umbral_conviviente_padron`, con 0.85 por defecto.
- **Opción implementada:** ninguna todavía, como pide la instrucción. El valor sigue en 0.85, como constante con nombre (`ConvivientesPadronService::UMBRAL_CONVIVIENTE_PADRON`), sin cambio de conducta.
- **Respuesta (literal):** «Opción (b) Crear clave propia matching.umbral_conviviente_padron en configuración del sistema con 0.85 por defecto.» (Francisco, 27 dic 2026, 18:14)
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `9c8497b1`: `matching.umbral_conviviente_padron` (0.85) en `ConvivientesPadronService`; TF-PAD-35.

## DS-2026-12-14-09

- **Fecha y hora:** 2026-12-14 21:55 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid (`grok/2026-12-separacion-municipio-madrid.md`), tarea 1.3.
- **Pregunta:** la instrucción dice que `2026_09_30_100010` no se toca («en una base nueva no encuentran el tipo `ciam` y no hacen nada»), pero esa migración **inserta** la clave `ciam` en `centro.tipo` en cada base migrada. Así `TF-MUN-01` («el grupo `centro.tipo` no existe») no puede pasar. ¿Se quita esa inserción de la migración o se acepta la clave en el general?
- **Contexto:**
  - En staging la migración ya está aplicada y quitar la inserción no cambia nada. Allí las 13 claves de `centro.tipo` están inactivas: es el catálogo antiguo, que `2026_11_12_100006` conservó inactivo.
  - En una base nueva, antes, `ciam` nacía inactiva (la insertaba `100010` y la desactivaba `100006`), y las otras 12 las creaba activas `CatalogosSistemaSeeder`. Ahora las 13 las crea activas el seeder de Madrid. El campo `activo` de ese grupo no lo lee nadie (`MigracionTipoCentro` no filtra por él).
  - Ningún test depende de la clave en el catálogo: los que usan `ciam` crean el tipo de centro a mano.
- **Opciones:**
  - (a) Quitar la inserción de `up()`, con el mismo criterio que la tarea 1.2 (no se borra la migración, `down()` igual).
  - (b) Dejar la migración y aceptar la clave `ciam` en una instalación general (`TF-MUN-01` con esa excepción).
- **Opción implementada:** (a). `TF-MUN-02` compara con la instantánea con `ciam` activa, con el motivo comentado en el test.
- **Respuesta (literal):** «(a) Vaciarla en up(), como ya está» (Francisco, 15 dic 2026, 16:18).
- **Estado:** `aplicada`
- **Dónde se aplicó:** tarea 1.3 de la separación: `2026_09_30_100010` sin la inserción en `up()`, `down()` igual; `TF-MUN-02` lo comenta.

## DS-2026-12-14-10

- **Fecha y hora:** 2026-12-14 22:22 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 1.4: `PrestacionesSeeder` al relanzarse.
- **Pregunta (de la instrucción):** completar los enlaces con tipos de centro que falten en las prestaciones ya existentes «salvo que no se pueda distinguir "quitado a mano" de "nunca creado": en ese caso, no completes nada, para y abre una DS» (la misma pregunta que la tarea 2.3 sobre actualizar lo cargado).
- **Contexto:**
  - `prestacion_tipo_centro` no tiene borrado lógico y `PrestacionTipoCentro` no lleva historial. Quitar un enlace en el backoffice lo borra, así que no se distingue de uno que nunca se creó.
  - Hoy el hueco solo se da en una instalación que cargó las prestaciones sin tipos de centro. Desde la tarea 1.4 eso ya no puede pasar: el seeder falla y no crea nada.
- **Opciones:**
  - (a) No completar nunca; quien lo necesite, a mano en el backoffice.
  - (b) Completar los que falten y aceptar que vuelvan los quitados a mano.
  - (c) Llevar registro de lo quitado (borrado lógico o una marca) y completar solo lo que nunca se creó. Encaja con la tarea 2.3.
- **Opción implementada:** (a), como pide la instrucción: no se completa nada.
- **Respuesta (literal):** «Opción (a) No completar nunca; quien lo necesite, a mano en el backoffice.» (Francisco, 27 dic 2026, 18:11)
- **Estado:** `aplicada` (27 dic 2026): la opción (a) ya estaba implementada, sin cambios de código.
- **Dónde se aplicó:** ya aplicada antes de la respuesta, en la tarea 1.4 de la separación del municipio: `PrestacionesSeeder::cargar()` y `CargaPrestaciones` saltan las prestaciones que ya existen y solo enlazan tipos de centro al crearlas.

## DS-2026-12-14-11

- **Fecha y hora:** 2026-12-14 22:22 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 1.4: `AreasEncargoSeeder`.
- **Pregunta (literal, de la instrucción):** «¿esas tres fichas son generales (y las crea el general) o municipales (y las trae el paquete)?»
- **Contexto:**
  - Las áreas jurídica y formativa enlazan por nombre «Situación de vivienda», «Situación económica» y «Valoración social libre».
  - Esas fichas solo las crean seeders de desarrollo o `FichasCiam`. En una instalación productiva las áreas nacen sin fichas.
  - Desde la tarea 1.4 el seeder avisa de cada ficha que falta (por consola o, sin consola, en el log), y la migración de las áreas también.
- **Opciones:**
  - (a) Generales: `DatosInicialesSeeder` las crea.
  - (b) Municipales: las trae el paquete del municipio, y las áreas las enlazan al cargarlo.
- **Opción implementada:** ninguna, como pide la instrucción. Solo el aviso, y las áreas enlazan a las mismas fichas.
- **Respuesta (literal):** «Opción (a) Generales: DatosInicialesSeeder crea las tres fichas.» (Francisco, 27 dic 2026, 18:11)
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `916e8eeb`: `FichasGeneralesSeeder` en `DatosInicialesSeeder`; TF-MUN-28.

## DS-2026-12-14-12

- **Fecha y hora:** 2026-12-14 22:22 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 1.4: `TiposConsentimientoCiamSeeder` sin su centro.
- **Pregunta:** la instrucción pide que los seeders de `MadridSeeder` fallen con una excepción que nombre lo que falta, «el centro» incluido, y que «en una instalación correcta no fallan». Pero `MadridSeeder` no crea centros (la instantánea del paso 0 tiene 0), así que con la excepción fallaría siempre en una instalación nueva. ¿Excepción ya, o aviso hasta que el paquete traiga los centros?
- **Contexto:** los centros de Madrid llegan con el paquete (fase 2, dataset de `docs/referencia/madrid/`). Hoy los tipos de consentimiento del CIAM solo se crean donde ya existe el «CIAM Puente de Vallecas» (staging).
- **Opciones:**
  - (a) Aviso por consola y `Log::warning`, sin excepción, hasta la fase 2; con el paquete trayendo el centro, excepción.
  - (b) Excepción ya, y sacar el seeder de `MadridSeeder` hasta la fase 2.
- **Opción implementada:** (a). Antes avisaba solo por consola; ahora también en el log.
- **Respuesta (literal):** «Cerrarla como superada» (Francisco, 15 dic 2026, 16:46).
- **Estado:** `cerrada` (sin objeto)
- **Por qué:** `TiposConsentimientoCiamSeeder` se retiró en la tarea 2.4 y los tipos de consentimiento del CIAM vienen en el paquete (`database/municipios/madrid/consentimientos/tipos.yaml`), que también trae el centro.

## DS-2026-12-14-13

- **Fecha y hora:** 2026-12-14 23:05 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 2.6 (identidad del municipio).
- **Pregunta (de la instrucción):** la clave `provincia` ya no se crea en una instalación nueva (la provincia sale de las dos primeras cifras del código INE). ¿Se borra la fila `provincia` de las instalaciones existentes (staging), o se deja?
- **Contexto:** nadie la lee en el código. En staging vale «Madrid». La instrucción prohíbe borrarla sin que Francisco lo diga, ni con migración ni con el cargador.
- **Opciones:**
  - (a) Dejarla: no estorba y se puede borrar a mano en «Configuración del sistema».
  - (b) Borrarla con una migración de datos.
- **Opción implementada:** (a); no se toca.
- **Respuesta (literal):** «(a) Dejarla; se va con la recarga limpia» (Francisco, 15 dic 2026, 16:46).
- **Estado:** `aplicada`
- **Dónde se aplicó:** no se toca. Una instalación nueva no crea `provincia`, y staging la perderá con la recarga limpia de datos que hará Francisco.

## DS-2026-12-14-14

- **Fecha y hora:** 2026-12-14 23:32 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 2.3 (carga de los centros del paquete).
- **Pregunta:** el paquete pone muchos centros bajo una misma UO (hasta 70 bajo `MAD-UO-10007601`), pero cada centro tiene su propia UO y una UO tiene como mucho un centro (RN-14, índice `centros_una_por_uo`). ¿Qué UO lleva cada centro?
- **Contexto:** la instrucción dice que la columna `uo` del centro se carga «por su código del paquete», lo que choca con RN-14 en cuanto dos centros comparten UO. `MigracionTipoCentro` ya resolvía un caso igual creando la UO instrumental del centro.
- **Opciones:**
  - (a) Una UO instrumental por centro, de tipo `centro`, con el nombre del centro, como hija de la UO del paquete. Se crean 290 UO más.
  - (b) Cargar los centros sin UO y que alguien les asigne una en el backoffice.
  - (c) Añadir al dataset la UO propia de cada centro (un cambio de los datos de referencia, que hace ZXBot).
- **Opción implementada:** (a). Si la UO del paquete no está cargada, el centro queda sin UO y el informe lo dice.
- **Respuesta (literal):** «(a) Una UO instrumental por centro, hija de la del paquete» (Francisco, 15 dic 2026, 16:18).
- **Estado:** `aplicada`
- **Dónde se aplicó:** tarea 2.3 de la separación: el cargador crea una UO de tipo `centro` por centro, con su nombre, hija de la UO del paquete.

## DS-2026-12-14-15

- **Fecha y hora:** 2026-12-14 23:32 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 2.3 (E.1 de la auditoría: actualizar lo ya cargado cuando cambia el paquete).
- **Pregunta (de la instrucción):** cuando el paquete cambie (versión 2), ¿cómo llega el cambio a una instalación que ya cargó la versión 1?
- **Contexto:** hoy el cargador crea lo que falta y lista lo existente que difiere como «distinto del paquete», sin tocarlo. No distingue entre «lo cambió el administrador» y «lo cambió el paquete».
- **Opciones:**
  - (A) Solo crear, como ahora. Los cambios del paquete en registros existentes se aplican a mano, a partir de la lista de «distintos».
  - (B) Guardar el hash de cada registro al cargarlo (en `municipio_paquete_codigos` o en una tabla parecida) y, en la carga siguiente, actualizar solo los registros cuyo hash sigue igual, es decir, los que el administrador no ha tocado. Los tocados siguen saliendo como «distintos».
- **Opción implementada:** (A), mientras no haya respuesta.
- **Respuesta (literal):** «(A) Solo crear, y el hash al BACKLOG» (Francisco, 15 dic 2026, 16:18).
- **Estado:** `aplicada`
- **Dónde se aplicó:** tarea 2.3 de la separación: el cargador solo crea y lista lo «distinto del paquete». La actualización por hash queda en `BACKLOG.md` §3.1.

## DS-2026-12-14-16

- **Fecha y hora:** 2026-12-15 00:00 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 2.4 (retirada de `MadridSeeder`).
- **Pregunta:** `DatabaseSeeder` (desarrollo) carga Madrid pieza a pieza (`ConfiguracionMadridSeeder`, `ServiciosEmergenciaSeeder`, `DistritosSeeder`, `UnidadesTerritorialesSeeder`, `CatalogoTiposCentroSeeder` y `PrestacionesSeeder`), y `CentroSeeder` crea los tipos con `MigracionTipoCentro`. Pero la instrucción dice que `DatabaseSeeder` no llama nunca al cargador. ¿Cómo tiene Madrid el entorno de desarrollo?
- **Contexto:** la instrucción manda retirar «los seeders que solo usaba `MadridSeeder`». Esos seis también los usa `DatabaseSeeder`, y la tarea 2.8 adapta `CentroSeeder` al paquete.
- **Opciones:**
  - (a) Mantener esas seis piezas en `DatabaseSeeder` hasta la tarea 2.8, que las retira junto con los datos de `MigracionTipoCentro`. El desarrollo sigue con `migrate:fresh --seed` como hoy.
  - (b) Que `DatabaseSeeder` deje de traer Madrid y que el desarrollo sea `db:seed`, después `vida:municipio:cargar madrid` y después un seeder de desarrollo con `CentroSeeder` y lo que dependa de él.
- **Opción implementada:** (a). Se retiran `MadridSeeder`, `UnidadOrganizativaRaizSeeder`, `TiposCentroSeeder`, `TipoPlanSeeder` y `TiposConsentimientoCiamSeeder`.
- **Respuesta (literal):** «(b) Retirar los cinco seeders; Madrid solo por el paquete» (Francisco, 15 dic 2026, 16:46).
- **Actualización (tarea 2.8):** `MigracionTipoCentro` desaparece de la aplicación. `CentroSeeder` ya no crea los tipos de centro: los exige y, si faltan, se niega diciendo que hay que cargar el paquete. Un entorno de desarrollo nuevo pasa a ser `migrate:fresh`, `db:seed --class=DatosInicialesSeeder`, `vida:municipio:cargar madrid` y, después, `db:seed` (`DatabaseSeeder` sigue sin llamar al cargador). `CatalogoTiposCentroSeeder` sale de `DatabaseSeeder`; las otras cinco piezas de Madrid se quedan, y como solo crean lo que falta, no estorban después de la carga. Si Francisco elige (b), se retiran.
- **Estado:** `respondida`, pendiente de aplicar por Claude CLI
- **Actualización de estado (28 dic 2026):** `aplicada`. `DatabaseSeeder` solo llama a `DatosInicialesSeeder`; Francisco confirmó el 28 dic 2026 que los seeders de Madrid de `database/seeders/Municipios/Madrid/` se quedan solo como fixtures de tests.
- **Qué hay que hacer:** sacar de `DatabaseSeeder` y retirar los seeders de Madrid que duplican el paquete (`ConfiguracionMadridSeeder`, `ServiciosEmergenciaSeeder`, `DistritosSeeder`, `UnidadesTerritorialesSeeder` y `ParametroInformeSeeder` de `database/seeders/Municipios/`, salvo lo que el paquete no traiga: si algo de ellos no está en el paquete, se para y se pregunta). Madrid llega a desarrollo solo por `vida:municipio:cargar madrid`. El orden de un entorno nuevo sigue siendo `migrate:fresh`, `db:seed --class=DatosInicialesSeeder`, `vida:municipio:cargar madrid` y `db:seed`; `docs/seeders.md` lo recoge con una PD.

## DS-2026-12-15-01

- **Fecha y hora:** 2026-12-15 16:10 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 4.4 (PRE-3: dos verdades en los objetivos de las prestaciones).
- **Pregunta (de la instrucción):** ¿qué lista de objetivos generales de las prestaciones manda?
- **Contexto:** `Modules/Prestaciones/database/Seeders/CatalogosSistemaSeeder.php` (camino general) crea `prestacion.objetivo_general` con 8 claves. La Guía 2026 de Madrid (`docs/referencia/prestaciones-guia-2026.json`, `objetivos`) usa las mismas claves con otras etiquetas. Las prestaciones del paquete (`prestaciones.csv`, columna `objetivo_general`) usan las claves, así que hoy se ven con las etiquetas del seeder. `PrestacionesSeeder` ignora las de la Guía. `PrestacionSeederTest` comprueba que hay 8.

  | Clave | Seeder (hoy, general) | Guía 2026 de Madrid |
  |---|---|---|
  | 01 | Acceso, información y valoración | Acceso, información y valoración |
  | 02 | Inclusión social y empleo | Inclusión. Atención de necesidades básicas |
  | 03 | Familia, infancia y adolescencia | Apoyo a la familia e infancia |
  | 04 | Autonomía personal y vida independiente | Apoyo a la autonomía y promoción de la vida independiente |
  | 05 | Atención a la dependencia | Promoción de la autonomía personal y atención a la dependencia |
  | 06 | Urgencia social, emergencia y violencia de género | Protección. Atención de situaciones de urgencia y emergencia social. Atención integral a la violencia de género y sexual |
  | 07 | Desarrollo comunitario | Participación y desarrollo comunitario |
  | 08 | Participación social, cultura y ocio | Promoción sociocultural y educativa |

- **Opciones:**
  - (A) Las de la Guía, al paquete de Madrid: el paquete carga sus etiquetas. El seeder general no crea el grupo, o lo deja vacío para que lo rellene cada municipio.
  - (B) Las del seeder, generales: se quedan como están y la Guía solo aporta las claves.
  - (C) Las dos: las del seeder como clasificación general y las de la Guía en otro grupo del paquete (p. ej. `prestacion.objetivo_guia`).
- **Opción implementada:** ninguna; no se cambia nada hasta la respuesta.
- **Respuesta (literal):** «Opción (A) Las de la Guía, al paquete de Madrid: el paquete carga sus etiquetas y el seeder general no crea el grupo (o lo deja para cada municipio).» (Francisco, 27 dic 2026, 18:11)
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `f8c3817f`: `prestaciones/objetivos_generales.csv` en el paquete de Madrid; TF-MUN-29.

## DS-2026-12-15-02

- **Fecha y hora:** 2026-12-15 16:10 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 4.7 (ORG-7 y ORG-9: terminología «Ayuntamiento» y «PISO»).
- **Pregunta (de la instrucción):** ¿las etiquetas visibles «Compromisos del Ayuntamiento» y «PISO» pasan a configuración o a un término neutro, o se quedan?
- **Contexto:** las tablas, modelos y códigos (`plan_actuaciones_ayuntamiento`, `PlanActuacionAyuntamiento`, `piso_firmados`, código documental `piso_firmado`) no se renombran en ningún caso. Lo visible:
  - «Compromisos del Ayuntamiento», «Nueva actuación del Ayuntamiento» y «Editar actuación del Ayuntamiento» en el editor del plan (`plan/actuaciones-ayuntamiento.blade.php`). En el PDF del plan, la columna «Del Ayuntamiento». Y el mensaje de validación «Las actuaciones del Ayuntamiento deben estar vinculadas a una prestación».
  - «PISO firmado» en la subida del plan firmado (`piso-firmado-upload.blade.php`, mensajes de `PisoFirmadoUpload`) y el título del documento «PISO firmado» (`PisoFirmadoService`). El PISO también da nombre al plan principal en comentarios y en el aviso de vigilancia de tipos de plan («Ningún tipo de plan activo es el principal (el PISO)»).
- **Opciones:**
  - (A) Término neutro fijo: «Compromisos de la entidad» / «De la entidad», y «plan principal firmado» en lugar de «PISO firmado».
  - (B) Desde la configuración: «Compromisos de {entidad}» con la clave `nombre_organizacion` (que da el paquete) y, para el plan principal, el nombre de su tipo de plan («{tipo de plan} firmado»), que en Madrid sigue siendo el PISO.
  - (C) Se quedan como están.
- **Opción implementada:** ninguna; no se cambia nada hasta la respuesta.
- **Respuesta (literal):** «Opción (B) Desde la configuración: «Compromisos de {entidad}» con nombre_organizacion y «{tipo de plan} firmado» con el nombre del plan principal (en Madrid sigue siendo PISO).» (Francisco, 27 dic 2026, 18:12)
- **Aclaración (literal):** «Aclaramos lo del "PISO": creamos un campo sigla o nombre corto para todos los tipos de plan.» (Francisco, 27 dic 2026, 18:40). El tipo principal de Madrid (`asp_general`) se llama «Plan de Intervención Social (ASP)»; con la sigla «PISO» en ese campo, «{sigla} firmado» sigue siendo «PISO firmado» en Madrid, y si la sigla está vacía se usa `nombre`.
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `4107bfc6`: etiquetas de la entidad y `tipos_plan.sigla`; TF-MUN-30 y 31.

## DS-2026-12-15-03

- **Fecha y hora:** 2026-12-15 16:10 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 4.9 (OTR-3: idioma y zona horaria).
- **Pregunta (de la instrucción):** ¿se mantienen `timezone = 'UTC'` y `locale = 'en'`? ¿La zona horaria va al manifiesto del municipio, por Canarias?
- **Contexto:**
  - **Zona horaria.** `config/app.php` L68 fija `'timezone' => 'UTC'` sin variable de entorno, y en el código no hay ninguna conversión a `Europe/Madrid`. Solo el listado de auditoría pasa `config('app.timezone')`, que es UTC. Así que `now()`, «hoy» y las horas que se guardan con `now()` (auditoría, citas cerradas por el planificador, plazos) van en UTC, una o dos horas por detrás de la hora peninsular. Las horas que teclea un profesional se guardan tal cual. Cambiar la zona horaria cambia la lectura de todas las fechas ya guardadas con `now()`. Por eso la instrucción dice que no se toque nada.
  - **Idioma.** L81 y L83: `locale` y `fallback_locale` por defecto `en`, con `APP_LOCALE=en` en `.env.example`. Existen `lang/es` y `lang/es.json`.
- **Opciones:**
  - (A) Se mantienen UTC y `en`.
  - (B) `es` como idioma por defecto (cambio sin riesgo para los datos) y la zona horaria sigue en UTC.
  - (C) Además, la zona horaria pasa a `Europe/Madrid` por configuración (`APP_TIMEZONE`) o al manifiesto del municipio (`Atlantic/Canary` en Canarias). Antes hay que migrar o reinterpretar las fechas guardadas en UTC.
- **Opción implementada:** ninguna; no se cambia nada hasta la respuesta.
- **Respuesta (literal):** «Opción (B) Cambiar idioma por defecto a es (sin riesgo para los datos) y mantener la zona horaria en UTC.» (Francisco, 27 dic 2026, 18:12)
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `d84f3c9f`: `config/app.php` y `.env.example` en `es`, con `lang/es/auth.php` y `passwords.php`; `timezone` sigue en UTC.

## DS-2026-12-16-01

- **Fecha y hora:** 2026-12-16 18:00 (Europe/Madrid)
- **Tarea:** demo del CIAM, escena 2, paso 7 (B11, quién marca la protección especial).
- **Pregunta:** ninguna profesional del CIAM puede marcar protegida a Carmen, cuya historia es del CSS (pueden `ts1.css` y la dirección del CSS). ¿Se cambia el guion o la regla?
- **Respuesta (literal):** «En realidad, el problema de la escena 2, paso 7 es que no están bien definidos los permisos. Una trabajadora social de CIAM puede marcar a cualquier persona de ese CIAM con la que esté trabajando como protegida. Tiene todo el sentido, sobre todo teniendo en cuenta que una mujer víctima de violencia de género puede pasar por un CIAM antes que por un CSS. Hay que cambiar esto»
- **Cómo se ha leído:** sin nombrar el CIAM en el núcleo. «Persona de ese CIAM con la que esté trabajando» es la persona con un plan no cerrado de su centro, la misma idea que da lectura (F3-3) y ver a una protegida (RN-17). Marca intervención (`historia.acceder`) adscrita a ese centro, aunque la historia sea de otro. No le da la edición de la ficha. Con el plan cerrado, no. Retirar la protección sigue siendo solo de la dirección del centro de la historia: la respuesta no lo cambia.
- **Estado:** aplicada
- **Dónde se aplicó:** `CiudadanoPolicy::marcarProtegida()`, TF-BLQ-26 bis en `ProteccionPersonaTest`; propuestas PD-2026-12-16-03 (`docs/modulo-ciudadania.md` §6.3) y PD-2026-12-16-02 (guion, escena 2).

## DS-2026-12-16-02

- **Fecha y hora:** 2026-12-16 18:40 (Europe/Madrid)
- **Tarea:** continuación de DS-2026-12-16-01 (quién retira la protección especial).
- **Pregunta:** con DS-2026-12-16-01, si `ts1.ciam` marca a Carmen, solo la dirección del CSS (centro de su historia) puede retirarla. ¿Puede también la dirección del centro del plan?
- **Respuesta (literal):** «Debe retirarla quien la ha marcado». A la repregunta (si quien la marcó se va, ¿quién más?): «Quien la marcó + dirección de su centro».
- **Cómo se ha aplicado:** la retira quien hizo la última marca o la dirección (supervisión adscrita) del centro desde el que se marcó. La dirección del centro de la historia ya no la retira si la marcó otro centro. El centro se guarda en la marca (`protecciones_ciudadano.centro_id`). Es el centro de la persona (historia o plan en curso) al que está adscrito quien marca, el activo si hay varios; si no está adscrito a ninguno, el de la historia; sin historia (alta VVG), su centro activo. Las marcas anteriores no tienen centro y no se rellenan (historial inmutable). Para ellas, y para protegidas sin registro, retira quien la marcó o la dirección del centro de la historia, como hasta ahora.
- **Estado:** aplicada
- **Dónde se aplicó:** `CiudadanoPolicy::desmarcarProtegida()`, `ProteccionCiudadanoService`, migración `2026_12_16_100001`, TF-BLQ-27 bis; PD-2026-12-16-03 ampliada.
- **Precisada el 17 dic 2026 por Francisco** (tras el hallazgo 1 del informe de calidad del 17 dic). Literal: «una vez que una persona está protegida sólo puede cambiar su estado quien tenga el rol supervision en su CSS. AL decirle a CLI que quien la marcó protegida debe poder retirarle la condición, no le pedí que verificase lo que tú has detectado: que sigue teniendo rol de intervención, que sigue trabajando en el centro donde está registrada la persona y sobre todo que sigue actuando con la persona. No necesariamente con un Plan abierto, porque precisamente se puede retirar la protección porque se han cumplido los objetivos del plan y se ha cerrado el episodio.» A qué plan cerrado cuenta, eligió: «Solo el plan más reciente de la persona en ese centro». Y a las 09:42: participante que salió del plan, «De acuerdo, no sigue contando como alguien que actúa con la persona»; versiones del plan, «Consideramos solo el plan más reciente». Quien hizo la última marca la retira solo si tiene `historia.acceder`, está adscrita al centro de la marca y es responsable o participante activa del plan más reciente de la persona en ese centro; la supervisión del centro de la marca, como antes. Aplicada en `6452a457` (policy) y `1d47e7fb` (TF-BLQ-65 a 72, TF-BLQ-27 bis ajustado); PD-2026-12-17-01. Casos dudosos: DS-2026-12-17-01.

## DS-2026-12-17-01

- **Fecha y hora:** 2026-12-17 09:55 (Europe/Madrid)
- **Tarea:** retirada de la protección especial por quien la marcó (precisión de DS-2026-12-16-02, 17 dic 2026).
- **Pregunta (literal):** hay dos casos sin centro o sin plan que comparar, que las instrucciones dejan abiertos. (a) Una marca sin centro (anterior al 16 dic o protegida sin registro) de una persona sin historia, o cuya historia no tiene centro: no hay plan que mirar, así que quien la marcó no la retira; y como la dirección es la del centro de la historia, **nadie** puede retirarla. (b) Un plan antiguo sin `centro_id`: no coincide con ningún centro, así que no cuenta como «el plan más reciente» del centro de la marca. ¿Cómo se resuelven? Opciones para (a): 1) dejarlo así (solo se desbloquea a mano, desde administración); 2) que la retire la supervisión adscrita al centro activo de quien la marcó; 3) que la retire quien la marcó si sigue con `historia.acceder`, sin condición de centro ni plan. Opciones para (b): 1) dejarlo así (cuenta solo la supervisión); 2) tomar como centro del plan antiguo el de la historia.
- **Respuesta (literal):** «Caso (a) opción 2 (supervisión adscrita al centro activo de quien la marcó); caso (b) opción 2 (tomar como centro del plan antiguo el de la historia).» (Francisco, 27 dic 2026, 18:10)
- **Aclaración (literal):** «Respecto a la DS-2026-12-17-01, si hay un profesional marcador con varios centros vamos a utilizar como criterio el último centro activo. Si el profesional marcador no está adscrito a ningún centro, no debería poder marcar como protegido a un ciudadano.» (Francisco, 27 dic 2026, 18:40)
- **Cómo se ha aplicado mientras tanto:** en los dos casos, quien la marcó no la retira por su vía; queda la de la supervisión (que en (a) no existe, porque no hay centro).
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `abec6a18`: `CiudadanoPolicy` y `CentroDeUsuario::ultimoCentro()`; TF-BLQ-73 a 75.

## DS-2026-12-20-01

- **Fecha y hora:** 2026-12-20 18:32 (Europe/Madrid)
- **Tarea:** fase 2 de revisión documental con ChatGPT; principio API First.
- **Pregunta (literal):** «El principio API First exige actualmente una API REST completa para todas las entidades, incluso las internas. ¿Lo reformulamos para exigir contratos explícitos por capacidad y audiencia, sin obligar a exponer cada entidad ni cada operación CRUD?»
- **Respuesta (literal):** «Sí, reformularlo en esos términos (recomendado)».
- **Estado:** aplicada (documentación; no implementación).
- **Dónde se aplicó:** `docs/principios-vida360.md` §4.5 y `docs/api.md` §2. No aprueba el resto de `docs/marco-integraciones.md` ni cambios en el código.

## DS-2026-12-20-02

- **Fecha y hora:** 2026-12-20 19:39 (Europe/Madrid; registro documental)
- **Tarea:** fase 3 de revisión documental, discrepancia de PD-2026-12-12-02.
- **Pregunta (literal):** «La decisión de consentimientos decía que el autor puede anular el mismo día sin permiso adicional; la implementación propuesta exige además poder revisar. ¿Qué regla debe quedar en la especificación? Cualquier ajuste de código quedará para después de la demo.»
- **Respuesta (literal):** «Mantener la decisión original y registrar la discrepancia en BACKLOG».
- **Estado:** en BACKLOG (especificación actualizada; discrepancia de implementación pendiente).
- **Dónde se aplicó:** `docs/modulo-consentimientos.md` §8; BACKLOG. No se modificó la policy.
- **Actualización de estado (2026-12-29):** `aplicada`: `752fb43a` (TF-CON-60 y 61), regla de anulación por el autor el mismo día sin exigir permiso adicional de revisión, manteniendo el control de ámbito. La discrepancia de implementación se retira de BACKLOG.

## DS-2026-12-20-03

- **Fecha y hora:** 2026-12-20 19:39 (Europe/Madrid; registro documental)
- **Tarea:** fase 3 de revisión documental, PD-2026-12-14-01.
- **Pregunta (literal):** «La PD del 14 de diciembre propone retirar una columna con antiguas contraseñas de demo de una instrucción histórica pública. ¿Autorizas esa excepción a la regla de no reescribir instrucciones históricas? Quitarlas del fichero actual no las elimina del historial de Git ni revoca posibles credenciales activas.»
- **Respuesta (literal):** «Sí, retirar la columna del fichero actual; no tocar historial ni cuentas».
- **Estado:** aplicada (documentación).
- **Dónde se aplicó:** `docs/instrucciones-cli/2026-09-demo-ciam-aditivo.md` §5.2; no se reescribe el historial ni se tocan las cuentas.

## DS-2026-12-20-04

- **Fecha y hora:** 2026-12-20 20:10 (Europe/Madrid; registro documental).
- **Tarea:** fase 4 de revisión documental con ChatGPT, PD-2026-12-14-04.
- **Propuesta:** conservar el PDF de la Guía de Prestaciones 2026 y el JSON original como referencias, sin sincronizarlos con los CSV operativos ni utilizarlos como fuente de carga; documentar la distinción y cerrar la PD.
- **Respuesta (literal):** «OK, haz los cambios en el repo» (autorización al conjunto de cambios de la fase 4, tras la recomendación de conservar las fuentes).
- **Estado:** aplicada (documentación).
- **Dónde se aplicó:** `docs/documentacion-proyecto.md` §5, `docs/modulo-prestaciones.md` y BACKLOG. El JSON y ambos PDF permanecen intactos; el paquete municipal no cambia.

## DS-2026-12-21-01

- **Fecha y hora:** 2026-12-21 09:40 (Europe/Madrid)
- **Tarea:** citas de la semana en las agendas de la demo del CIAM (la Agenda del centro salía vacía).
- **Pregunta (literal):** «¿Quieres que escriba ahora un seeder que cree citas para esta semana en la base compartida de staging, saltándonos la congelación de la demo, y que luego recree la instantánea `demo-ciam`? ¿O lo dejamos para después de la demo?»
- **Respuesta (literal):** «Sí, escribe ese seeder y crea unas pocas citas para cada profesional (3 cada día de la semana), de manera que su agenda no aparezca vacía pero en la escena 4 se pueda dar una cita nueva sin problemas. Así después de regenerar demo-ciam puede correrse el seeder y ofrecemos una visión más realista.»
- **Estado:** aplicada.
- **Dónde se aplicó:** `vida/database/seeders/Demo/Ciam/DemoCiamAgendaSemanaSeeder.php`, lanzado el 21 dic en la base compartida (local = staging); TF-AUT-23 lo incluye. La instantánea `demo-ciam` no se ha recreado: la restauración borra estas citas hasta que se relance el seeder.


## DS-2026-12-23-01

- **Fecha y hora:** 2026-12-23 00:06 (Europe/Madrid)
- **Tarea:** fases 2 y 4 de unificación de mundos; exclusión de operaciones RN-MDO-15.
- **Pregunta (literal):** ¿Autorizas un servicio común de exclusión que combine un bloqueo advisory de sesión PostgreSQL en una conexión dedicada al destino real (conservada durante la restauración) y bloqueos de ficheros sobre un directorio de control estable, externo a las carpetas restauradas y compartido si se comparte almacenamiento? Así se coordinan CLI, Filament, cargas municipales y operaciones de mundos e instantáneas; la operación se niega si no puede garantizar los bloqueos y su recuperación. No se habilitaría ningún entorno existente ni se instalaría infraestructura.
- **Contexto:** los `pg_advisory_xact_lock` existentes en `InscripcionActividadService` se liberan al finalizar la transacción; `GestorInstantaneas::cortarConexiones()` termina las demás conexiones de la BD y `restaurarBase()` purga/reconecta la ordinaria. La caché y la cola por defecto son de BD, afectadas al restaurar. No hay un mecanismo existente de exclusión de BD + custodia/credenciales entre instalaciones. La fase 2 punto 6 exige presentar solución antes de implementarla.
- **Respuesta (literal):** «OK a las DS--01.»
- **Estado:** aplicada en fase 2 para cargas municipales y de mundos; pendiente integrar instantáneas y reemplazo en fase 4.
- **Actualización de estado (28 dic 2026):** `aplicada`; `GestorInstantaneas` ya usa `ExclusionOperaciones`.

## DS-2026-12-23-02

- **Fecha y hora:** 2026-12-23 00:06 (Europe/Madrid)
- **Tarea:** fase 2; adaptación de los mundos históricos a los tipos de plan actuales y RN-MDO-01/02/14.
- **Pregunta (literal):** ¿Autorizas corregir el paquete de Madrid para que el PISO (`asp_general`) se ofrezca en `css_general`, y los planes `esp_mayores` y `esp_familia_infancia` en `css_especializado`, y adaptar las trayectorias históricas especializadas a generar el PISO en el centro ASP del mundo con su profesional responsable y el plan derivado en el centro especializado (Hortaleza: mayores; Moncloa y CI mínimo: familia e infancia)? Conservar los centros ficticios, cantidades y finalidad de los mundos, vinculando sus UO a la UO funcional del tipo de centro, sin modificar datos municipales ya cargados.
- **Contexto:** `TrayectoriaActiva`, `Cerrada`, `Urgente` y `Compleja` crean planes sin `tipo_plan_id`, que hoy el modelo rechaza; la compleja y otros escenarios de centros especializados crean el PISO bajo el mismo profesional/UO especializada. `PlanDeIntervencionService` exige que el centro ofrezca el tipo y que el principal se abra en su centro; el especializado nace por derivación. En `database/municipios/madrid/intervencion/tipos_plan.yaml` los tres tipos citados existen pero carecen de `ofrecido_en`. Los mundos históricos no declaran todavía un tipo de plan especializado. La modificación propuesta es municipal y requiere autorización, sin relajar las reglas ni alterar instalaciones existentes por una carga de mundo.
- **Respuesta (literal):** «Pero DS--02 no la entiendo bien. ?Por qué haces referencia a Hortaleza: mayores; Moncloa y CI mínimo: familia e infancia? En el paquete de Madrid todos los centros del mismo tipo deben funcionar igual.»
- **Aclaración:** los nombres corresponden a centros ficticios históricos de `demo_comercial.yaml` y `ci_minimo.yaml`. No se propone distinguir la configuración de los centros por su nombre. Todos los `css_especializado` ofrecerían los mismos tipos de plan; cada caso ficticio declararía el tipo de su plan como dato explícito del YAML y el motor sería genérico.
- **Pregunta reformulada (literal):** ¿Confirmas que el paquete ofrezca `asp_general` en todos los centros de tipo `css_general`, y `esp_mayores` y `esp_familia_infancia` en todos los de tipo `css_especializado`, y que cada trayectoria especializada de los mundos declare el tipo de plan elegido en el YAML, con PISO previo en ASP y un plan derivado en el centro especializado? La lógica no distinguirá nombres de centros.
- **Confirmación (literal):** «OK, Sí, confirmo la reformulación. Pero en general, debemos olvidarnos de los mundos históricos y de datos históricos que no sean parte del paquete base y del paquete Madrid. Son datos de prueba, sin calidad, y que en muchos casos no corresponden al estado de desarrollo actual de VIDA.»
- **Estado:** aplicada en fase 2 la configuración uniforme; el alcance de migración histórica se revisó en DS-2026-12-23-04.

## DS-2026-12-23-03

- **Fecha y hora:** 2026-12-23 00:06 (Europe/Madrid)
- **Tarea:** fase 3; requisitos de acción de CIAM y separación de capas.
- **Pregunta (literal):** ¿Autorizas incorporar al paquete de Madrid, mediante una configuración declarativa acotada y su cargador idempotente, el requisito salvable de autorización de actividades para menores de 18 años en CIAM Puente de Vallecas y el requisito bloqueante de consentimiento psicológico para `pia_psicologica_infantil`, con referencias estables y sin sobrescribir requisitos existentes? Así la demo los referenciará como configuración municipal, y sus seeders dejarán de crearlos o modificarlos.
- **Contexto:** `ConsentimientosPruebaSeeder::cargar()` crea ambos requisitos para centros/tipos de plan ajenos al mundo. `DemoCiamSeeder::repuntarRequisitoPlanInfantil()` corrige el destinatario. El paquete contiene los tipos de consentimiento y el PIA infantil, pero no el mecanismo de carga de estos requisitos (`CargadorPaquete::ORDEN`). DS-2026-12-13-03 aprobó el tipo PIA infantil y su requisito bloqueante; falta decidir su traslado expreso a la configuración municipal. Los objetivos del paquete ya están sin numeración; retirar su retoque global en fase 3.
- **Respuesta (literal):** «OK a DS--03.»
- **Estado:** aplicada y verificada en fase 3, módulo municipal `requisitos`.


## DS-2026-12-23-04

- **Fecha y hora:** 2026-12-23 00:13 (Europe/Madrid)
- **Tarea:** fase 2; alcance actualizado de los mundos históricos.
- **Indicación del responsable (literal):** «Pero en general, debemos olvidarnos de los mundos históricos y de datos históricos que no sean parte del paquete base y del paquete Madrid. Son datos de prueba, sin calidad, y que en muchos casos no corresponden al estado de desarrollo actual de VIDA.»
- **Pregunta (literal):** ¿Confirmas que retiremos los cinco YAML históricos y sus generadores obsoletos, conservando el CIAM del guion validado como mundo vigente y creando un mundo pequeño nuevo, conforme al dominio actual, para comprobar coexistencia y recarga incremental? Los fixtures de tests que sigan siendo útiles se actualizarán al comportamiento actual. No se modificarán registros existentes en staging ni se migrarán datos históricos.
- **Respuesta (literal):** «Sí, retirar los históricos y mantener CIAM más un mundo moderno pequeño».
- **Estado:** aplicada en fase 2; prevalece sobre la migración de seis mundos de `mundos.md` §4.1 e instrucciones CLI fase 2.

## DS-2026-12-23-05

- **Fecha y hora:** 2026-12-23 17:40 (Europe/Madrid)
- **Tarea:** fase 3; configuración de agenda necesaria para el guion CIAM.
- **Pregunta (literal):** ¿Autorizas añadir al paquete Madrid una configuración de agenda común por tipo de centro para CIAM y CSS general (lunes a viernes de 09:00 a 19:00, cita ordinaria de 30 minutos, 20 % de huecos de urgencia, modo estándar), con tipos de cita y slot compatibles, sin sobrescribir configuración existente? El mundo crearía los perfiles y cuadrantes de sus profesionales ficticios y las citas del guion. Si prefieres otros horarios o reservar la configuración de agenda al administrador, indica cuáles deben ser las condiciones.
- **Contexto:** las capas base y Madrid actuales carecen de horarios de tipo, tipos de slot y tipos de cita. La escena de recepción exige huecos libres, y DS-2026-12-21-01 exige citas ficticias. Los valores propuestos de duración, urgencia y modo son los valores por defecto de `TipoCentro`; el horario requiere decisión del responsable. La fase 3 exige una carga única desde base y paquete compatible y prohíbe subsanar la configuración municipal desde el mundo.
- **Respuesta (literal):** «La configuración de agenda la prepara el administrador antes de cargar el mundo».
- **Estado:** aplicada y verificada en fase 3; preparación administrativa previa de la agenda, comprobación del requisito y perfiles, cuadrantes y citas ficticias del mundo.
- **Precisión posterior (verificación en `vida_testing`):** la instalación migrada sí dispone del tipo de cita genérico `cita`. Sigue faltando la configuración efectiva de horarios y rejillas de los centros; la decisión aprobada se mantiene.

## DS-2026-12-23-06

- **Fecha y hora:** 2026-12-23 17:50 (Europe/Madrid)
- **Tarea:** fase 3; encuesta del taller de Inés del guion CIAM.
- **Pregunta (literal):** El guion CIAM requiere grabar una encuesta de satisfacción anónima del taller de Inés. El paquete Madrid aún no activa las encuestas para el tipo de centro CIAM. ¿Autorizas declararlo para todos los centros de tipo CIAM en el paquete Madrid, respetando la configuración existente, o prefieres que el administrador lo habilite antes de cargar el mundo, igual que la agenda?
- **Contexto:** `TipoCentro.usa_encuestas_satisfaccion` tiene valor por defecto falso; la prueba antigua `DemoCiamTest` lo activaba directamente en el tipo. El guion vigente incluye la encuesta en la escena 7; la carga de mundo no puede modificar la configuración de los centros municipales.
- **Respuesta (literal):** «El administrador las habilita antes de cargar el mundo».
- **Estado:** aplicada y verificada en fase 3; habilitación administrativa previa, sin modificarla al cargar el mundo.

## DS-2026-12-23-07

- **Fecha y hora:** 2026-12-23 18:02 (Europe/Madrid)
- **Tarea:** fases 4 y 5; ejecución duradera de operaciones y exclusión de escrituras ordinarias.
- **Pregunta (literal):** ¿Autorizas un registro de solicitudes y resultados en ficheros de control fuera de las carpetas restauradas, procesado por un comando específico de mundos mediante el planificador existente de VIDA? Las operaciones permitidas estarían cerradas a la lista de mundos e instantáneas y se comprobaría la autorización al solicitarlas y ejecutarlas. Para restaurar o reemplazar, propongo exigir un destino desechable habilitado expresamente, modo mantenimiento compartido por los procesos y exclusión de las peticiones y trabajos activos de VIDA; si no se puede garantizar esa exclusión, se rechaza la operación. El administrador debe garantizar que no hay otros escritores ajenos a VIDA en ese destino. No se instalaría infraestructura ni se habilitaría ningún entorno ahora.
- **Contexto:** la cola por defecto y su caché pueden vivir en la BD restaurada. El planificador existente ejecuta cada minuto, pero no hay registro de operaciones que sobreviva a restauraciones ni una barrera que espere a las peticiones o jobs ya iniciados. RN-MDO-15 exige ejecución autónoma que sobreviva a desconexión del navegador. La fase 4 exige mantener la exclusión incluso durante la restauración y no reabrir un estado parcial.
- **Respuesta (literal):** «Sí, autorizo la solución propuesta».
- **Estado:** aprobada la ejecución duradera por el planificador y la barrera de operaciones ordinarias, con las condiciones anteriores.
- **Actualización de estado (28 dic 2026):** `aplicada`; `vida:mundos:procesar` corre cada minuto fuera de producción.

## DS-2026-12-25-01

- **Fecha y hora:** 2026-12-25 22:22 (Europe/Madrid)
- **Tarea:** correcciones del informe de calidad del 25 de diciembre, retención de solicitudes y resultados de mundos.
- **Pregunta (literal):** ¿Qué criterio de retención autorizas para los ficheros de `control/solicitudes/` y `control/resultados/`? Propongo conservar los resultados completados o fallidos durante 90 días y las solicitudes completadas o fallidas durante 30 días; no purgar nunca solicitudes `pendiente` o `en_curso`, ni ningún punto de recuperación. La purga sería una tarea separada y explícita, no se implementará hasta tu respuesta.
- **Contexto:** la instrucción de correcciones limita la vista a 50 solicitudes recientes, pero prohíbe purgar estos ficheros sin decisión del responsable. La interfaz seguirá examinando todas las solicitudes para detectar operaciones pendientes o en curso. No se modificarán instantáneas ni puntos de recuperación.
- **Respuesta (literal):** «Aprobar la propuesta: resultados 90 días, solicitudes 30 días».
- **Estado:** aprobada como criterio para una tarea posterior de retención; la instrucción vigente excluye la purga de esta tarea.
- **Actualización de estado (28 dic 2026):** `aplicada`; purga de solicitudes a los 30 días y resultados a los 90, los martes a las 4:00 (DS-2026-12-26-03).

## DS-2026-12-26-01

- **Fecha y hora:** 2026-12-26 12:48 (Europe/Madrid)
- **Tarea:** correcciones del informe de calidad del 26 de diciembre; desbloqueo del commit y push ordinarios.
- **Pregunta (literal):** ¿Autorizas una tarea acotada de actualización de dependencias para resolver los dos advisories que bloquean el hook local, incluyendo actualizar `eloquent-power-joins` dentro de su rango compatible y buscar una versión de Filament que permita usar un OpenSpout corregido? `filament/actions` requiere actualmente `openspout/openspout ^4.23`, cuyo máximo disponible compatible es 4.33.0 y está afectado; `filament/support` requiere `eloquent-power-joins ^4.0`, instalado en 4.3.6 y afectado. La actualización de Filament podría ampliar el alcance y requerir regresión completa. Sin esa autorización, los cambios de esta tarea quedan probados pero sin commit ni push; no se omitirán el hook ni sus controles.
- **Contexto:** la instrucción de mundos no incluye actualizar dependencias. El commit local ejecutó el hook completo; composer audit dio error por PKSA-tkkk-wfhx-zrgy y PKSA-fzw3-cjhk-3239. La configuración temporal existente ignora ambos advisories, por lo que usarla no sería una resolución del hallazgo. La consulta local de Composer confirmó las restricciones de los paquetes y versiones instalados.
- **Respuesta (literal):** «Sí, autoriza investigar y acutalizar las dependencias necesarias».
- **Estado:** aprobada la investigación y actualización acotada para resolver los dos advisories y habilitar el hook; sin omitir controles ni ignorar advisories.
- **Actualización de estado (28 dic 2026):** `aplicada`; ya consta en el campo «Aplicación».
- **Aplicación:** `composer.lock` actualiza OpenSpout a 4.33.1 y `eloquent-power-joins` a 4.4.1, compatibles con los rangos instalados. En la ejecución del hook aparecieron además dos advisories nuevos de Carbon; se actualizó a 3.17.0. Se conservaron `symfony/clock` y `symfony/translation` en 7.4. `composer audit` queda limpio y los commits `92068c8e`, `ea328812`, `74a3f272` están publicados con CI en verde. El mensaje de push mostró dos alertas agregadas de GitHub (moderada y baja), cuya lista no estuvo disponible por la conexión usada.

## DS-2026-12-26-02

- **Fecha y hora:** 2026-12-26 19:15 (Europe/Madrid)
- **Tarea:** LHF-04; búsquedas genéricas de documentos sin tipo seleccionado.
- **Pregunta (literal):** ¿Confirmas mantener la búsqueda genérica exacta sin bloquearla y mostrar un aviso no bloqueante cuando la entrada tenga aspecto de DNI/NIE español pero su formato o letra de control no sea válido? El aviso no revelaría ni alteraría resultados protegidos. No se añadiría selector de tipo.
- **Contexto:** `BuscarCiudadanoPage` permite buscar por cualquier identificador almacenado mediante hash y no elige tipo; también deduce búsquedas documentales a partir de cifras. La validación nueva puede aplicarse de forma independiente en altas y formularios que sí eligen explícitamente `nif` o `nie`. No se debe imponer el formato español a pasaportes, documentos históricos u otros identificadores.
- **Respuesta (literal):** «Sí, confirmo mantener la búsqueda genérica exacta sin bloquearla y mostrar el aviso no bloqueante si parece DNI/NIE inválido, sin selector de tipo ni revelar protegidas.» (Francisco, 27 dic 2026, 18:08)
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `38fd9644`: búsqueda exacta y aviso no bloqueante en `BuscarCiudadanoPage`; TF-LH1-16 y 17.

## DS-2026-12-26-03

- **Fecha y hora:** 2026-12-26 20:52 (Europe/Madrid)
- **Tarea:** LHF-10; retención del control de mundos.
- **Pregunta (literal):** La purga `vida:mundos:purgar-control` está hecha según DS-2026-12-25-01, explícita y fuera del planificador. Quedan dos puntos: (1) ¿quieres que se programe (por ejemplo, semanal con `--aplicar` fuera de producción) o que siga siendo manual? (2) Los resultados guardados antes de hoy no tienen fecha de fin y la purga los conserva siempre; ¿los dejo así, o autorizas tomar su fecha de inicio (`fecha`) más 90 días como criterio para esos registros antiguos?
- **Contexto:** desde hoy `RegistroOperaciones` anota `fin` en los estados finales. La fecha de inicio no acredita cuándo terminó la operación, por eso hoy no se usa. Mientras no respondas, la purga es manual y los resultados antiguos se conservan.
- **Respuesta (literal):** «(1) Programada semanal con --aplicar fuera de producción; (2) usar fecha + 90 días para los resultados antiguos sin fin.» (Francisco, 27 dic 2026, 18:08)
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `3d0a2ac2`: purga los martes a las 4:00 fuera de producción y `fecha` + 90 días para los resultados sin `fin`; TF-LH1-18 y 19.

## DS-2026-12-26-04

- **Fecha y hora:** 2026-12-26 21:15 (Europe/Madrid)
- **Tarea:** LHF-05 y LHF-06; retirada de `horario_centro_tipo_slot` y de `horarios_centro.modo_agenda`.
- **Pregunta (literal):** El código ya no lee ni escribe ninguna de las dos (inventario en BACKLOG §1.3). Para publicar las dos migraciones nuevas que las borran (con `down()` que recrea la estructura, sin recuperar los datos), ¿confirmas que (1) staging lleva tiempo desplegado sin usarlas, (2) la copia de los tipos de slot al tipo de centro (`2026_12_03_500001`, 3 dic) y del modo de agenda al tipo (`2026_12_09_100001`) están consolidadas allí, y (3) hay un punto recuperable antes del despliegue, según el runbook?
- **Contexto:** borran datos en el despliegue automático a staging. Sin la confirmación no se publica nada; el análisis local no la acredita. Con ella, cada retirada va en su commit: migración, relaciones o cast, factory, seeder y fixtures.
- **Respuesta (literal):** «Sí, confirmo los tres puntos (staging sin usarlas, copias del 3 y 9 dic consolidadas y punto recuperable) y autorizo publicar las dos migraciones de retirada.» (Francisco, 27 dic 2026, 18:08)
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `b36f1411` y `f3658e0f`: migraciones `2026_12_27_200001` y `2026_12_27_200002`; TF-LH1-20.

## DS-2026-12-26-05

- **Fecha y hora:** 2026-12-26 21:15 (Europe/Madrid)
- **Tarea:** LHF-07; reaplicar el ajuste del cuadrante al liberar la última cita que lo impedía.
- **Pregunta (literal):** No hay arreglo pequeño. `citas.slot_id` es único y con `cascadeOnDelete`; al cancelar o reprogramar, la cita conserva el vínculo con su hueco, y `AjusteCuadranteService::aplicarDia()` no toca un hueco con cita, porque borrarlo borraría la cita histórica. ¿Cuál de estas vías autorizas? (a) **Hueco sustituido** (recomendada): el hueco con cita histórica no se borra; se marca con un estado nuevo de «sustituido por ajuste» que la disponibilidad, la citación y los solapes ignoran, y se insertan los huecos del ajuste en su intervalo; se reaplica desde `Cita::cancelar()` y `CitacionService::reprogramar()` en la misma transacción, solo para ese profesional y día y solo si es futuro. (b) **Cita sin hueco**: `citas.slot_id` nullable con `nullOnDelete`, guardando en la cita la fecha, hora y profesional, y entonces sí se borra el hueco; cambia el esquema y las consultas que leen la hora por el hueco. (c) **Dejarlo como está**: el ajuste no se aplica ese día y la supervisión lo resuelve a mano; documentarlo en el manual.
- **Contexto:** con (a) o (b) hay que fijar además si «futuro» incluye el mismo día. Cualquiera de las dos necesita su propio encargo con tests de concurrencia, idempotencia y preservación de citas y eventos.
- **Respuesta (literal):** «Opción (a) Hueco sustituido, solo para días posteriores a hoy (excluyendo el día en curso).» (Francisco, 27 dic 2026, 18:10)
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `6d17cdf3`: estado `sustituido_ajuste` y `AjusteCuadranteService::reaplicarTrasLiberar()`; TF-LH1-21 a 23.

## DS-2026-12-26-06

- **Fecha y hora:** 2026-12-26 21:15 (Europe/Madrid)
- **Tarea:** LHF-09; asignación de centro por domicilio en el mundo de demo.
- **Pregunta (literal):** Para que el mundo asigne a Lucía y al resto por domicilio, en vez de a mano, hacen falta ámbitos territoriales de los centros. Propongo: (1) la capa municipal declara, en el paquete Madrid, los ámbitos de los CSS (barrios o secciones censales) desde una fuente oficial del Ayuntamiento que tú indiques; no se deducen del barrio de la dirección del centro ni se inventan; (2) `vida:municipio:validar` exige que no se solapen y `vida:municipio:cargar` los carga de forma idempotente; (3) el mundo geocodifica sus domicilios con el callejero del paquete y deja actuar a `AsignacionCentroService`; sin cobertura o con ambigüedad, la persona queda en la bandeja de asignaciones pendientes, como en la aplicación, y el mundo no falla; (4) una recarga no reasigna a nadie que ya tenga centro, tampoco si lo cambió un profesional; (5) mientras tanto, se mantiene `DemoCiamGuionSeeder::luciaAsignadaAlCss()`. ¿Cuál es la fuente de datos válida de los ámbitos de los CSS, y apruebas el comportamiento de (3) y (4)?
- **Contexto:** el paquete trae territorio (distritos, barrios, secciones) y centros con el barrio y distrito de su dirección, pero ningún `AmbitoTerritorial`; sin ellos `ResolucionCentroService` devuelve «sin cobertura». Es más que una configuración: sería un encargo aparte (datos, validador, cargador y mundo).
- **Respuesta (literal):** «Apruebo los criterios (1)-(5), incluidos (3) y (4); buscar la fuente oficial de zonas de influencia de los CSS en datos.madrid.es / Ayuntamiento de Madrid.» (Francisco, 27 dic 2026, 18:10)
- **Aclaración (literal):** «Respecto a los ámbitos, aunque no es correcto porque se trabaja con secciones censales, vamos a adoptar este criterio:
  - Si el CSS está en un distrito con un solos CSS, se le asigna toda la población de ese distrito (todos sus barrios).
  - Si el CSS está en un distrito con dos o más CSS, se reparten los barrios entre los N CSS del distrito, simplemente repasando los barrios por orden alfabético.
  Esto nos vale para la asignación automática de un CSS según la dirección postal del ciudadano, y aunque en la vida real el criterio es más granular para que el reparto de la carga de trabajo sea más equitativa, de momento nos sirve.» (Francisco, 27 dic 2026, 18:40). Criterio provisional por barrios, en lugar de una fuente oficial de zonas de influencia.
- **Estado:** `aplicada`
- **Dónde se aplicó:** commit `d505535f`: `centros/ambitos.yaml`, módulo `ambitos` del paquete y asignación por domicilio en los mundos; TF-ASG-35 a 40.

---

## DS-2026-12-27-01

- **Fecha y hora:** 2026-12-27 23:33 (Europe/Madrid; hora de registro)
- **Tarea:** Encargos de cierre 1.0, B — aprobación multicentro.
- **Pregunta (literal):** «Aprobación de roles (B): cuando se necesiten varios aprobadores, ¿qué hacemos si solo algunos centros han aprobado o uno deniega? Con roles globales no podemos activar una parte del rol sin ampliar permisos.»
- **Respuesta (literal):** «Mantener la solicitud abierta tras una denegación, para que se reformule su alcance»
- **Estado:** aplicada
- **Dónde se aplicó:** §2.8 Usuarios y permisos; encargo de bloqueantes B. Implementada el 27 dic 2026: `RequisitosAprobacion`, `SolicitudesAprobacion`.

---

## DS-2026-12-27-02

- **Fecha y hora:** 2026-12-27 23:33 (Europe/Madrid; hora de registro)
- **Tarea:** Encargos de cierre 1.0, B — ampliación de adscripciones.
- **Pregunta (literal):** «Si alguien ya tiene un rol sujeto a aprobación previa y se le asigna a un centro nuevo, ¿cómo impedimos que ese rol se extienda automáticamente sin supervisión?»
- **Respuesta (literal):** «Dejar pendiente la nueva adscripción hasta aprobar esa ampliación; conservar sus roles y adscripciones anteriores (recomendado)»
- **Estado:** aplicada
- **Dónde se aplicó:** §§1.4 y 2.8 Usuarios y permisos; encargo de bloqueantes B. Implementada el 27 dic 2026: `RequisitosAprobacion`, `SolicitudesAprobacion`, `AmpliacionAdscripcionService`.

---

## DS-2026-12-27-03

- **Fecha y hora:** 2026-12-27 23:33 (Europe/Madrid; hora de registro)
- **Tarea:** Encargos de cierre 1.0, LF — vigilancia y títulos.
- **Pregunta (literal):** «Low Hanging Fruit: ¿confirmamos que vigilancia de configuración de centros se mide a fecha de hoy (DS-2026-12-14-03, ya implementado), y que los títulos de página operativa se homogeneizan a 1,5 rem con un h1 semántico (D-02)?»
- **Respuesta (literal):** «Sí, ambas decisiones»
- **Estado:** aplicada el 2026-12-28 (título único por pantalla, encargo LF-01)
- **Dónde se aplicó:** Confirma DS-2026-12-14-03 y TF-BLQ-64; regla de tamaño en design system; encargo LF-01.

---

## DS-2026-12-27-04

- **Fecha y hora:** 2026-12-27 23:35 (Europe/Madrid; hora de registro)
- **Tarea:** Encargos de cierre 1.0, B — reformulación tras denegación.
- **Pregunta (literal):** «B: cuando se reformula una solicitud denegada, propongo conservar su historial, emitir una nueva revisión y volver a obtener las aprobaciones necesarias sobre el conjunto real de centros. Un centro rechazado NO se elimina de una adscripción vigente automáticamente; si sigue vigente, debe quedar incluido. ¿De acuerdo?»
- **Respuesta (literal):** «Sí, nueva revisión y nuevas aprobaciones, sin cerrar adscripciones automáticamente»
- **Estado:** aplicada
- **Dónde se aplicó:** §2.8 Usuarios y permisos; encargo de bloqueantes B. Implementada el 27 dic 2026: `RequisitosAprobacion`, `SolicitudesAprobacion`.

---

## DS-2026-12-27-05

- **Fecha y hora:** 2026-12-27 23:35 (Europe/Madrid; hora de registro)
- **Tarea:** Encargos de cierre 1.0, A — suelo de seguridad de longitud.
- **Pregunta (literal):** «A: para la política de contraseñas, ¿la longitud mínima de 12 es solo el valor inicial o también el mínimo de seguridad permitido al configurarla?»
- **Respuesta (literal):** «Valor inicial 12 y suelo de seguridad 12 (recomendado)»
- **Estado:** `aplicada`
- **Dónde se aplicó:** §2.10 Usuarios y permisos; encargo de bloqueantes A; `App\Services\Auth\PoliticaContrasenas` (TF-PCO-01 a 06).

---

## DS-2026-12-27-06

- **Fecha y hora:** 2026-12-27 23:35 (Europe/Madrid; hora de registro)
- **Tarea:** Encargos de cierre 1.0, D-01 — protección al abrir un plan.
- **Pregunta (literal):** «D-01 de Low Hanging Fruit: ¿aprobamos que un tipo de plan pueda ofrecer marcar protección al abrirlo, desactivado por defecto y con confirmación profesional explícita, motivo obligatorio y permisos de Ciudadanía? No marcar ni desmarcar automáticamente.»
- **Respuesta (literal):** «Sí, capacidad configurable y confirmación explícita»
- **Estado:** aplicada el 2026-12-28 (`PropuestaProteccionPlan`, encargo LF-01)
- **Dónde se aplicó:** §5.1 Intervención y §6.3 Ciudadanía; encargo LF-01.

---

## DS-2026-12-27-07

- **Fecha y hora:** 2026-12-27 23:35 (Europe/Madrid; hora de registro)
- **Tarea:** Encargos de cierre 1.0, D-05 — contador de citas por reasignar.
- **Pregunta (literal):** «D-05: ¿quieres recuperar un contador visible de citas pendientes de reasignar por ausencia en Supervisión?»
- **Respuesta (literal):** «Sí, contador de las citas pendientes en el ámbito supervisado, con enlace a su bandeja existente si la hay»
- **Estado:** aplicada el 2026-12-28 (`SupervisionSidebarDataService::citasPorReasignar`, encargo LF-01)
- **Dónde se aplicó:** §2.9 Agenda; encargo LF-01.


---

## DS-2026-12-28-01

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Encargo de cierre de capas y mundos — tipos de valoración.
- **Pregunta (literal):** «Los tipos de valoración (por ejemplo, «Valoración ASP inicial», que agrupa tres fichas en orden) existen en la base de datos, pero ninguna pantalla los usa ni permite crearlos, aunque el runbook dice que se configuran en el backoffice. ¿Se dejan fuera de la 1.0, o hay que añadir su configuración y su uso en la valoración?»
- **Respuesta (literal):** «deja fuera los tipos de valoración»
- **Estado:** aplicada (sin cambios de código)
- **Dónde se aplicó:** BACKLOG §3.1; PD-2026-12-28-01 corrige el runbook.

---

## DS-2026-12-28-02

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Encargo 3, LF-02 — retirar una ausencia.
- **Pregunta (literal):** «Cuando se borra una ausencia ya registrada, ¿debe volver la agenda de esos días (línea del cuadrante, huecos y ajustes) o se deja como está y se rehace a mano?»
- **Por qué se pregunta:** al registrarla, la línea se anula y las citas se cancelan; al borrarla no se deshace nada. Propuesta: devolver la línea, los huecos libres y los ajustes solo de hoy en adelante, sin recuperar las citas canceladas, que pueden estar ya reasignadas.
- **Respuesta (literal):** pendiente
- **Respuesta (2026-12-28 17:35 CET):** «Opción (a) — devolver línea del cuadrante, huecos libres y ajustes de hoy en adelante, sin recuperar citas canceladas.»
- **Estado:** `respondida` (encargo en `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`)
- **Dónde se aplicó:** BACKLOG §1.4; encargo en `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`
- **Actualización de estado (2026-12-29):** `aplicada`: `551188b2`, restauración de línea, huecos libres y ajustes de hoy en adelante al retirar la ausencia, sin recuperar citas canceladas. Se retira el pendiente de BACKLOG.

---

## DS-2026-12-28-03

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Encargo 3, MN-03 — aviso de plaza sin Historia Social.
- **Pregunta (literal):** «Si se asigna plaza a una persona sin Historia Social ni profesional de referencia, ¿a quién se avisa?»
- **Por qué se pregunta:** hoy el aviso va a la supervisión del centro de la historia; sin historia no hay centro y no llega a nadie. Propuesta: a quien hizo la prescripción.
- **Respuesta (literal):** pendiente
- **Respuesta (2026-12-28 17:35 CET):** «Opción (a) — avisar a quien hizo la prescripción.»
- **Estado:** `respondida` (encargo en `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`)
- **Dónde se aplicó:** BACKLOG §4; encargo en `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`
- **Actualización de estado (2026-12-29):** `aplicada`: `9e946172`, aviso a quien realizó la prescripción cuando no hay Historia Social ni profesional de referencia. Se retira el pendiente de BACKLOG.

---

## DS-2026-12-28-04

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Encargo 3, MN-02 — auditoría de la unidad de convivencia.
- **Pregunta (literal):** «¿Los cambios de la unidad de convivencia deben salir en «Últimos accesos» de cada miembro?»
- **Por qué se pregunta:** la fila de auditoría es de la unidad, sin persona. Mostrarla en cada miembro enseña a quien ve a uno que hubo cambios que afectan a otros, quizá protegidos. Propuesta: dejarlo solo en el visor de supervisión en la 1.0.
- **Respuesta (literal):** pendiente
- **Respuesta (2026-12-28 17:35 CET):** «Opción (a) — dejarlo solo en el visor de supervisión en la 1.0.»
- **Estado:** `cerrada`
- **Dónde se aplicó:** sin cambios de código; entrada retirada de BACKLOG §4.

---

## DS-2026-12-28-05

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Encargo 3, MN-01 — color de la barra superior.
- **Pregunta (literal):** «¿Quieres que la barra superior cambie de color según el tipo de centro? Si es así, ¿quién fija el color de cada tipo?»
- **Por qué se pregunta:** ni el modelo ni el design system tienen un color por tipo de centro. Propuesta: no hacerlo en la 1.0; el tipo y el nombre del centro ya se leen en la barra.
- **Respuesta (literal):** pendiente
- **Respuesta (2026-12-28 17:35 CET):** «Opción (a) — no hacerlo en la 1.0.»
- **Estado:** `cerrada`
- **Dónde se aplicó:** sin cambios de código; entrada retirada de BACKLOG §4.

---

## DS-2026-12-28-06

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Encargo 3, MN-04 — numeración de los centros de Madrid.
- **Pregunta (literal):** «En los datos de centros del Ayuntamiento, ¿qué significan los valores «V» y «T» del tipo de numeración, y a cuál de los nuestros corresponden (número, sin número o kilómetro)?»
- **Por qué se pregunta:** 274 centros llevan «V» y 3 «T»; el repositorio no tiene el diccionario del dataset. Hasta saberlo se cargan sin tipo de numeración.
- **Respuesta (literal):** pendiente
- **Respuesta (2026-12-28 17:35 CET):** «Opción (b) — encargar a Claude que busque la fuente oficial en datos.madrid.es y, mientras tanto, dejarlo así para la 1.0.»
- **Estado:** `respondida` (encargo en `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`)
- **Dónde se aplicó:** BACKLOG §4; encargo en `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`
- **Actualización de estado (2026-12-29):** `cerrada` por la decisión posterior DS-2026-12-28-07 y su aplicación en `b80a7828`: no se mantiene una investigación de numeración como pendiente de desarrollo de la 1.0.

---

## DS-2026-12-28-07

- **Fecha y hora:** 2026-12-28 22:15 (Europe/Madrid)
- **Tarea:** Decisiones del BACKLOG del 28 dic, bloque 6 — numeración de los centros de Madrid (sigue a DS-2026-12-28-06).
- **Pregunta (literal):** «La documentación oficial no define «V» ni «T». ¿Preguntamos al Ayuntamiento por el formulario del conjunto de datos y lo dejamos como está, o cargamos «V» como número cuando el centro lo trae?»
- **Por qué se pregunta:** el PDF oficial «Estructura para conjuntos de datos provenientes de www.madrid.es» (mayo de 2019, https://patrimonioypaisaje.madrid.es/FWProjects/egob/Catalogo/XComun/Ficheros/Estructura_DS_ConjuntoDatos.pdf) solo dice «TIPO-NUM: V, S/N, KM» y «NUM: número del equipamiento en el vial». No explica «V» ni menciona «T» ni «NUM». La documentación del callejero oficial usa otros campos (CLASE_APP, TIPO_NDP).
- **Indicio en nuestros datos, que no es una definición:** de los 274 centros con «V», 272 traen número y los otros 2 lo llevan dentro del nombre de la vía. Los 3 con «T» no traen número; uno lo lleva en el nombre de la vía («SANTA ENGRACIA, 118»), así que «T» no equivale a «sin número».
- **Opciones:** (a) consultar al Ayuntamiento y no cambiar nada mientras tanto (recomendada); (b) «V» con número → número, y «T» sin tipo; (c) dejarlo así de forma definitiva.
- **Respuesta (literal):** pendiente
- **Respuesta (2026-12-28 22:46):** «OK, "V" corresponde a número de Vía. Es el número normal. "S/N" es sin número y "KM" el kilómetro (se usa cuando se trata de una carretera y no una calle). "T", por el caso de Santa Engracia, parece indicar que no hay número. Mi conclusión: vamos con la opción (b). Asumimos además la tabla tal como viene, porque cabe la posibilidad de revisar todo por si aparecen errores como el de Santa Engracia, pero creo que no corresponde a VIDA360 hacer esta verificación»
- **Aplicación:** `V` → número (los 274: «la tabla tal como viene»), `S/N` → sin número, `KM` → kilómetro; `T`, sin tipo, como dice la opción (b). Se añade `NUM` → número (10 centros), que la pregunta no recogía: es el código de número del callejero oficial y VIDA ya lo importa así.
- **Estado:** `aplicada`
- **Dónde se aplicó:** `tipos_numeracion` en `vida/database/municipios/madrid/centros/centros.yaml`, `CargaCentros` y `ValidadorPaquete`

---

## DS-2026-12-28-08

- **Fecha y hora:** 2026-12-28 22:15 (Europe/Madrid)
- **Tarea:** Revisión del flujo Security en rojo.
- **Pregunta (literal):** «¿Añadimos un `.gitleaksignore` con las huellas de estos seis avisos, que son falsos positivos?»
- **Por qué se pregunta:** Gitleaks falla en la ejecución semanal del flujo Security, al menos desde el 30 nov, porque ahí revisa todo el historial; cambiar los ficheros no lo arregla. En cada push solo revisa los commits nuevos y pasa. Silenciar avisos de un control de seguridad no estaba en el encargo.
- **Avisos:** contraseñas de prueba en `PoliticaContrasenasTest` (1) y `CrearAdminCommandTest` (2); token de `EpobConectaPadronConectorTest`, que el test atribuye al manual de ePob; token ficticio de `BandejaPruebasTest`; clave de idempotencia de ejemplo en `docs/api.md`.
- **Opciones:** (a) ignorar solo esas seis huellas (recomendada; cualquier otro aviso sigue fallando); (b) dejar en rojo la ejecución semanal.
- **Respuesta (literal):** pendiente
- **Respuesta (2026-12-28 22:30):** «Sí, añade el .gitleaksignore y súbelo» (opción a)
- **Estado:** `aplicada`
- **Dónde se aplicó:** `.gitleaksignore`

---

## DS-2026-12-29-01

- **Fecha y hora:** 2026-12-29 (Europe/Madrid; registro documental de la conversación).
- **Tarea:** LHF-03, retirar la tabla heredada `apuntes`.
- **Pregunta (literal):** «Tabla `apuntes`: ¿autorizas preparar y publicar una migración destructiva exclusivamente para esa tabla obsoleta, previa comprobación de que está vacía (incluidos registros con baja lógica) y sin dependencias, con guardas transaccionales que impidan borrarla si hay datos? La integración en master activa la migración automática en staging.»
- **Respuesta (literal):** «Sí, autorizar únicamente si se cumplen todas las comprobaciones; si no, dejar PR sin integrar».
- **Estado:** `aplicada`
- **Dónde se aplicó:** encargo `docs/instrucciones-cli/2026-12-29-cierre-low-hanging-fruit-y-menores.md` §3; migración `2026_12_30_100001_retira_tabla_heredada_apuntes` y CHANGELOG del 2026-12-30. La autorización se limita a esa tabla y no permite ejecutar migraciones directamente en staging.

## DS-2026-12-29-02

- **Fecha y hora:** 2026-12-29 (Europe/Madrid; registro documental de la conversación).
- **Tarea:** MN-01, catálogo de idiomas.
- **Pregunta (literal):** «Catálogo de idiomas: el fichero oficial ISO 639-3 sí existe. ¿Ampliamos el catálogo para incluir lenguas de signos vivas de ese nivel, conservando las claves actuales y sin añadir miles de lenguas orales nuevas?»
- **Respuesta (literal):** «Sí, lenguas de signos vivas con fuente oficial verificable (recomendado)».
- **Estado:** `aplicada`
- **Dónde se aplicó:** `docs/decisiones-tecnicas.md` §19.1, encargo `docs/instrucciones-cli/2026-12-29-cierre-low-hanging-fruit-y-menores.md` §4; `57501191`: `NormalizadorCatalogos`, `idiomas.csv` y la migración `2026_12_29_100001`.

## DS-2026-12-29-03

- **Fecha y hora:** 2026-12-29 (Europe/Madrid)
- **Tarea:** MN-02, claves especiales de la OACI en `comun.pais`.
- **Pregunta (literal):** «¿Cómo tratamos en el catálogo de países las claves de la OACI para personas sin nacionalidad definida (`XXA`, `XXB`, `XXC`, `XXX`)?»
- **Por qué se pregunta:** ya se ha podido consultar el Doc 9303, parte 3 (8.ª ed., 2021, parte E), y hay tres diferencias con lo aprobado en noviembre (ficha sociodemográfica, bloque A). (1) `XXX` no es «no consta»: es «persona de nacionalidad no especificada», cuando el Estado expedidor no ve necesario indicar otro código. (2) El Doc distingue `XXB` (refugiado según la Convención de 1951) de `XXC` (otro refugiado), que la tabla aprobada no recogía. (3) `comun.pais` se usa en «País de nacimiento», «Nacionalidad» y «Segunda nacionalidad»: al cargarlas, «Apátrida» o «Refugiado» se ofrecerían también como país de nacimiento.
- **Opciones:** (a) cargarlas con el significado literal de la OACI y ofrecerlas solo en los campos de nacionalidad, lo que pide una opción nueva en el campo de catálogo (recomendada); (b) cargarlas en `comun.pais` y ofrecerlas en todos los campos de país; (c) no cargarlas y recoger la apatridia o el refugio en otro campo de la ficha.
- **Además:** el Doc 9303 reserva todos los derechos de reproducción. No se versiona el PDF; con (a) o (b) habría que citar la fuente y transcribir solo los códigos y su denominación, o pedir autorización a la OACI.
- **Respuesta (literal):** «DS-2026-12-29-03: solo en los campos de nacionalidad, sin XXX»
- **Estado:** `aplicada`
- **Dónde se aplicó:** `CatalogoSistema::scopeElegiblesEnCampo()`, `comun.pais.csv` y migración `2026_12_30_100002`; CHANGELOG del 2026-12-30. Desde la migración `2026_12_30_100003`, el valor del catálogo lleva `restringido = 'sin_nacionalidad'` y el campo, `admite_restringidos: ['sin_nacionalidad']` (antes `sin_nacionalidad` y `admite_sin_nacionalidad`)

---

## DS-2026-12-29-04

- **Fecha y hora:** 2026-12-29 (Europe/Madrid)
- **Tarea:** cierre de LHF y menores; desbloqueo del hook de seguridad.
- **Pregunta (literal):** «El hook de seguridad bloquea todos los commits por avisos publicados el 28 y 29 de diciembre: Livewire 4.4.10 (crítico: ejecución remota de código en componentes con paginación), nette/php-generator 4.2.6 (alto) y OpenSpout 4.33.1 (medio). Hay versión de parche para los tres. ¿Autorizas actualizarlos a Livewire 4.4.14, php-generator 4.2.7 y OpenSpout 4.33.2, en un commit aparte que solo cambia composer.lock?»
- **Respuesta (literal):** «Sí, actualizar los tres (Recommended)»
- **Estado:** `aplicada`
- **Dónde se aplicó:** `vida/composer.lock`

---

## DS-2026-12-29-05

- **Fecha y hora:** 2026-12-30 (Europe/Madrid)
- **Tarea:** LHF-02, consultas de la Historia Social y del plan.
- **Pregunta (literal):** «¿Se puede recordar durante una misma petición si una persona está protegida, para no consultarlo en cada comprobación de acceso?»
- **Por qué se pregunta:** hecho lo que no afecta a la seguridad, la repetición que queda es de comprobaciones de acceso: `AmbitoUsuario::historiaProtegida()` lee `colectivo_extra_protegido` 7 veces en la Historia Social y 11 en el plan, siempre de la misma persona, una por cada policy y componente que autoriza. El encargo prohíbe memorizar esa lectura sin decisión.
- **Opciones:** (a) dejarlo como está: son lecturas por clave primaria, y cada comprobación ve el dato del momento (recomendada mientras no haya un problema de rendimiento medido). (b) Recordar la bandera por persona dentro de `AmbitoUsuario`, que ya vive lo que dura una petición o un trabajo de cola: ahorra unas 6 consultas en la Historia Social y 10 en el plan.
- **Diseño si se elige (b):** clave por persona; nunca en caché compartida ni entre peticiones; se vacía al cambiar la protección (`ProteccionCiudadanoService` ya invalida el ámbito), al empezar cada trabajo de cola y al abrir una transacción que escriba. Las acciones que escriben la leen siempre de la base de datos. Riesgo: si otra petición protege a la persona a mitad de esta, el resto de esta petición no lo vería. Pruebas: proteger y desproteger en la misma petición, dos personas con distinto estado, dos trabajos seguidos en el mismo proceso, y rechazo al confirmar una acción tras protegerla.
- **Respuesta (literal):** «déjalo como está»
- **Estado:** `aplicada` (opción a, sin cambios en el código)
- **Dónde se aplicó:** BACKLOG §3.1 (retirado el pendiente) y CHANGELOG

---

## DS-2026-12-30-01

- **Fecha y hora:** 2026-12-30 20:20 (Europe/Madrid)
- **Tarea:** encargo `docs/instrucciones-cli/grok/2026-12-correcciones-informe-30-dic.md` (cambios de documentación de los encargos al CLI).
- **Pregunta (literal):** sin pregunta previa: indicación directa de Francisco a Grok.
- **Respuesta (literal):** «Claude CLI tiene prohibido tocad documentación, porque puede tener la tentación de cambiar algún requisito para que su código cumpla. Por eso le pido que no toque nada y que todo lo maneje con propuestas explícitas. Pero tú sí tienes acceso a modificar docs/, de manera que si hay algún encargo a Claude CLI que incluya cambio en la documentación, eso deberías hacerlo tú directamente»
- **Estado:** `aplicada`
- **Dónde se aplicó:** Grok cambia directamente `docs/` cuando un encargo suyo al CLI lo requiere, y lo cita en el commit; el CLI sigue sin tocar `docs/`, `AGENTS.md` ni `CLAUDE.md` y usa `PD-…` para lo que encuentre fuera del encargo. Primer caso: `docs/decisiones-tecnicas.md` §4.4 y el encargo del 30 dic.

---

## DS-2026-12-30-02

- **Fecha y hora:** 2026-12-30 20:25 (Europe/Madrid)
- **Tarea:** correcciones del informe del 30 dic, tareas 1 y 2 (migraciones de los tipos de ficha).
- **Pregunta (literal):** «El encargo pide escribir en la tabla `tipos_ficha`, pero esa tabla no existe: el modelo TipoFicha usa `tipo_fichas`. ¿Uso `tipo_fichas` en las dos migraciones?»
- **Por qué se pregunta:** el encargo manda parar si el código no dice lo que afirma. No hay otra tabla a la que pueda referirse.
- **Respuesta (literal):** «Aplica las dos respuestas recomendadas a las dos cuestiones»
- **Estado:** `aplicada` (sí, `tipo_fichas`)
- **Dónde se aplicó:** migraciones `2026_12_30_100002` y `2026_12_30_100003`

---

## DS-2026-12-30-03

- **Fecha y hora:** 2026-12-30 20:25 (Europe/Madrid)
- **Tarea:** correcciones del informe del 30 dic, tarea 1 (cambio de `admite_sin_nacionalidad` a `admite_restringidos`).
- **Pregunta (literal):** «Cada ficha guarda una copia del schema (`schema_snapshot`) y, al corregirla o retomar un borrador, se valida contra esa copia. El encargo solo renombra la opción en los tipos de ficha. Las fichas ya guardadas con la opción antigua dejarían de admitir «Apátrida» o «Refugiado» en Nacionalidad, y no se podrían corregir sin quitar ese valor. ¿Renombro también la clave en la copia de esas fichas?»
- **Por qué se pregunta:** el encargo no menciona `fichas.schema_snapshot`, que es la copia histórica del schema. Lo usan `FichaPersonaService::corregir()`, `RegistrarFichaPersonaPage::campos()` y `SolicitudPrestacionService::guardarDatos()`.
- **Opciones:** (a) la migración renombra la clave también en `fichas.schema_snapshot`, sin tocar datos ni el resto de la copia, y `down()` lo deshace (recomendada); (b) solo en los tipos de ficha: las fichas con la copia antigua pierden la opción.
- **Respuesta (literal):** «Aplica las dos respuestas recomendadas a las dos cuestiones»
- **Estado:** `aplicada` (opción a)
- **Dónde se aplicó:** migración `2026_12_30_100003`

---

---

## DS-2027-01-01-01

- **Fecha:** 2027-01-01 (Europe/Madrid; registro documental del hilo «04 - Exportación y analítica»).
- **Tarea:** especificación funcional de Exportación para Analítica 1.0, decisiones D1–D32 aprobadas en las fases 0–6, incluidas las reformulaciones D7, D12, D13 y D15 y concreciones de §10 del borrador.
- **Respuesta (literal) al cierre de decisiones:** «OK a todas las decisiones, podemos redactar la especificación funcional».
- **Respuesta (literal) al borrador y próximos pasos:** «OK, visto. Puedes subirlo y hacer los próximos pasos hasta las instrucciones de Codex».
- **Alcance:** publicar especificación y diccionarios, armonizar fuentes vigentes, trasladar pendientes a BACKLOG y preparar instrucciones. No supone ejecución del desarrollo ni autorización de perfiles reales, umbrales concretos, credenciales o uso de datos personales en destino.
- **Estado:** `aplicada` (decisión y documentación); implementación pendiente.
- **Dónde se aplicó:** [especificación](docs/exportacion-analitica.md) y [catálogo](docs/datos-analiticos/README.md); principios 3.14/4.17, decisiones técnicas §§7/19.2, API, anonimización, reglas de captura y permisos de módulos, registro operativo y [encargos E1–E7](docs/instrucciones-cli/2027-01-01-exportacion-analitica.md).
