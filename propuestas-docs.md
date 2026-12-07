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

## PD-2026-12-07-01

- **Fecha y hora:** 2026-12-07 17:25 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 7, puntos 1 y 4 (runbook y checklist de salida)
- **Fichero y sección:** `docs/puesta-en-produccion.md` (nuevo)
- **Texto actual (literal):** no existe.
- **Texto propuesto:** el contenido de `deploy/puesta-en-produccion.md`, sin el bloque de cita inicial («Borrador…»). Al moverlo, borrar `deploy/puesta-en-produccion.md` y cambiar en `deploy/README.md` «El procedimiento completo de puesta en producción va en el runbook» por «… va en `docs/puesta-en-produccion.md`». Añadir la fila al mapa de documentación de `CLAUDE.md` §5 («Antes de montar o actualizar un servidor de producción»).
- **Motivo:** la fase 7 pide el runbook en `docs/`, que Claude CLI no puede escribir. El borrador cubre lo que piden los puntos 1 y 4: requisitos, variables (B15, B20 y la de B1 aplazada), fichero de clave, AppArmor y su revisión tras `apt upgrade`, `StreamMaxLength`, `APP_DEBUG=false`, callejero, seeders que sí y que no, comprobaciones y checklist. Hay que revisarlo con el Delegado Digital (criterio de finalización 4).
- **Estado:** pendiente
