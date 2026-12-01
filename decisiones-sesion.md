# Decisiones de sesión — VIDA 360

Registro de las preguntas que Claude CLI hace durante el desarrollo y de las respuestas literales del desarrollador. Es el único sitio donde una decisión tomada sobre la marcha deja rastro. Lo escribe Claude CLI. El desarrollador puede corregir una respuesta; la corrección se añade, no sustituye al texto original.

**No es** `docs/decisiones-tecnicas.md`. Ese fichero es una fuente protegida y Claude CLI no lo edita.

Formato de identificador: `DS-AAAA-MM-DD-NN` (hora de Madrid; `NN` correlativo del día). Reglas: `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md` y `CLAUDE.md` §1.2.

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
- **Estado:** en BACKLOG (sin decisión: la implementación de intervención comunitaria queda parada tras el paso 0)
- **Dónde se aplicó:** sin aplicar.

## DS-2026-12-01-07

- **Fecha y hora:** 2026-12-01 12:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, paso 0.5 y paso 5 (supervisión del centro frente a supervisión de UO superior).
- **Pregunta (literal):** «`AmbitoUsuario::uoIds()` incluye las UO descendientes, así que el código no distingue al supervisor del centro del de UO superior: los dos tienen el centro en su ámbito. Propuesta: supervisor del centro = rol `supervision` con adscripción directa vigente (`usuario_uo`) a la UO del centro, con permisos completos en el módulo; supervisión de UO superior = rol `supervision` que tiene el centro en su ámbito solo por descendencia, en lectura. ¿Vale así?»
- **Respuesta (literal):** «Vamos a parar esto de momento, porque algunas de tus preguntas han "destapado" problemas fundamentales que tenemos que abordar antes.»
- **Estado:** en BACKLOG (sin decisión: la implementación de intervención comunitaria queda parada tras el paso 0)
- **Dónde se aplicó:** sin aplicar.

## DS-2026-12-01-08

- **Fecha y hora:** 2026-12-01 12:29 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, paso 1.2 (franja de bloqueo), TF-COM-20 y TF-COM-47.
- **Pregunta (literal):** «Hoy `agregarProfesionales()` y `liberarSlots()` bloquean un slot si su hora de inicio cae dentro del evento. TF-COM-20 pide bloquear los slots que solapan con la franja (9:30–11:30 para una franja de 9:40 a 11:25), y con el criterio actual el de 9:30 no se bloquearía. Pasar a «solapa» en todos los eventos cambia los internos con horas no alineadas a los slots (un evento de 12:15 a 12:45 bloquearía también el slot de 12:00), y TF-COM-47 pide que los internos no cambien. Propuesta: criterio «solapa» solo en los eventos `dinamizadora`; los internos siguen como hoy. ¿Vale así?»
- **Respuesta (literal):** «Vamos a parar esto de momento, porque algunas de tus preguntas han "destapado" problemas fundamentales que tenemos que abordar antes.»
- **Estado:** en BACKLOG (sin decisión: la implementación de intervención comunitaria queda parada tras el paso 0)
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
