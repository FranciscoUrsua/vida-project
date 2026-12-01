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
