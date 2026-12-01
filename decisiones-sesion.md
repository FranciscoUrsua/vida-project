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
