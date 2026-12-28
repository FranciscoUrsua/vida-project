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

## PD-2026-12-28-09

- **Fecha y hora:** 2026-12-28 23:40 (Europe/Madrid)
- **Tarea:** correcciones del informe de calidad del 28 dic, tarea 1.
- **Fichero y sección:** `docs/puesta-en-produccion.md`, párrafo «El paquete puede traer los ámbitos de sus CSS por barrios», y `docs/modulo-asignacion.md`, párrafo «El paquete municipal puede traer los ámbitos de sus CSS por barrios».
- **Texto actual (literal), en los dos:** «(`centros/ambitos.yaml`, módulo `ambitos`).»
- **Texto propuesto, en los dos:** «(`centros/ambitos.yaml`, módulo `ambitos`). Solo se admiten en los tipos de centro que declaran `admite_ambito: true` en `centros/tipos_centro.yaml`.»
- **Motivo:** el validador ya no lleva escrito qué tipo de centro admite ámbitos: lo dice cada paquete, y quien prepare uno tiene que saberlo.
- **Estado:** pendiente
