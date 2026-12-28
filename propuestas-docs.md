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

## PD-2026-12-28-06

- **Fecha y hora:** 2026-12-28 22:15 (Europe/Madrid)
- **Tarea:** Decisiones del BACKLOG del 28 dic, bloque 5.
- **Fichero y sección:** `AGENTS.md` §1.1 (última viñeta) y §5, «Tests».
- **Texto actual (literal), §1.1:** «La protección vale para cualquier agente, no solo para Claude. Está aprobado (PD-2026-12-28-05) llevarla a un hook `pre-commit` del repositorio y a un paso de CI que rechacen cambios en `AGENTS.md`, `CLAUDE.md` y `docs/` salvo que el mensaje del commit cite la PD o DS que los autoriza, y corregir `.claude/hooks/proteger-fuentes.py`. Hasta que ese encargo esté hecho (`docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`), siguen vigentes los hooks de Claude y esta regla para todos.»
- **Texto propuesto, §1.1:** «La protección vale para cualquier agente, no solo para Claude. El hook `commit-msg` de `.githooks/` y el flujo «Calidad de código» rechazan los commits que cambian `AGENTS.md`, `CLAUDE.md` o `docs/` sin citar en el mensaje la PD o DS que los autoriza. Los hooks se activan una vez por copia con `git config core.hooksPath .githooks` (README, «Hooks de git»).»
- **Texto actual (literal), §5:** «Está aprobado (PD-2026-12-28-05) un script `composer test-acotado` que aplique estas mismas reglas (ficheros explícitos, 15 como máximo, sin dos ejecuciones a la vez). Cuando exista, será la única forma de lanzar tests en local; hasta entonces (encargo en `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`), se aplican las reglas de arriba directamente.»
- **Texto propuesto, §5:** «En local, los tests se lanzan solo con `composer test-acotado -- <ficheros> [--filter=…]`, que aplica estas reglas: ficheros explícitos, 15 como máximo, PostgreSQL `vida_testing` y sin dos ejecuciones a la vez.»
- **Motivo:** ya está implementado. El control va en `commit-msg` y no en `pre-commit` porque git aún no tiene el mensaje en este último.
- **Estado:** pendiente

---

## PD-2026-12-28-07

- **Fecha y hora:** 2026-12-28 22:15 (Europe/Madrid)
- **Tarea:** Decisiones del BACKLOG del 28 dic, bloque 3.
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md` §2.8, «Cambios del organigrama».
- **Texto actual (literal):** «Pendiente de implementar: encargo en `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`.»
- **Texto propuesto:** «Implementado el 28 dic 2026 (`ampliaciones_organigrama`). La solicitud aparece en Aprobaciones y en la edición del usuario. Si la UO sale del ámbito antes de resolverse, queda sin efecto. Lo que la persona ya tenía y se mueve dentro de una UO pendiente sigue siendo suyo. Los movimientos anteriores no se revisan.»
- **Motivo:** ya está implementado y hubo que concretar esos casos.
- **Estado:** pendiente

---

## PD-2026-12-28-08

- **Fecha y hora:** 2026-12-28 22:46 (Europe/Madrid)
- **Tarea:** DS-2026-12-28-07, tipo de numeración de los centros de Madrid.
- **Fichero y sección:** `docs/referencia/madrid/build.py`, escritura de `centros/centros.yaml`.
- **Texto actual (literal):** el script no escribe la clave `tipos_numeracion`.
- **Texto propuesto:** que escriba, antes de `centros`, `tipos_numeracion: {V: numero, NUM: numero, 'S/N': sin_numero, KM: km}`.
- **Motivo:** la clave se ha añadido a mano al fichero generado; si se regenera el paquete, se perdería.
- **Estado:** pendiente
