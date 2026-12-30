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

## PD-2026-12-30-01

- **Fecha y hora:** 2026-12-30 01:20 (Europe/Madrid)
- **Tarea:** MN-01 y MN-02, catálogos de idiomas y países.
- **Fichero y sección:** `docs/decisiones-tecnicas.md` §19.1, párrafo «Ampliación aprobada».
- **Texto actual (literal):** «**Ampliación aprobada (2026-12-29, DS-2026-12-29-02; pendiente de implementación):**»
- **Texto propuesto:** «**Ampliación (2026-12-29, DS-2026-12-29-02; implementada el 2026-12-30):**», y al final del párrafo: «La categoría la acreditan el registro de subetiquetas de IANA y el tipo de SIL; los nombres españoles, CLDR y el vocabulario de lenguas de la Oficina de Publicaciones de la UE. `comun.pais` lleva la equivalencia `ine` de la tabla de correspondencia del INE, e incluye Taiwán y Kosovo.»
- **Motivo:** el texto dice que falta por implementar y ya está hecho. Los manuales y el README no nombran estos catálogos, así que no cambian.
- **Estado:** pendiente

---

## PD-2026-12-31-01

- **Fecha y hora:** 2026-12-31 00:03 (Europe/Madrid)
- **Tarea:** Añadir el cargo profesional al detalle de auditoría de accesos.
- **Fichero y sección:** `docs/manual-usuario/`, apartado sobre la auditoría de accesos o «Ver detalle» (localizar el apartado vigente al aplicar).
- **Texto actual (literal):** El apartado explica el detalle del acceso sin indicar que incluye el cargo del profesional.
- **Texto propuesto:** Añadir que el detalle muestra, bajo el nombre de quien accedió, su cargo y el centro correspondiente cuando estén disponibles.
- **Motivo:** La vista ahora muestra el cargo entre el nombre y el centro para identificar mejor al profesional.
- **Estado:** pendiente
