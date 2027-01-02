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

## PD-2027-01-01-01

- **Fecha y hora:** 2027-01-01 20:53 (Europe/Madrid)
- **Tarea:** Exportación analítica, EA-E1; DS-2027-01-01-01.
- **Fichero y sección:** `docs/modulo-atencion.md` §3, tabla de `RegistroAtencion` y “Captura 1.0 (E1)”; `docs/modulo-intervencion.md` §4, entrevista y “Fichas de persona, captura 1.0 (E1)”; `docs/modulo-prestaciones.md` §4, “Captura 1.0 (E1)”; `docs/modulo-centros.md` §3, ciclo de vida de actividades; `docs/modulo-usuarios-permisos.md` §3.7, dimensiones históricas; manuales `docs/manual-usuario/intervencion.md`, `prestaciones.md` y `supervision.md`.
- **Texto actual (literal):** En `modulo-atencion.md`: «Centro real del acto, con atribución fiable (regla 1.0 aprobada; pendiente E1)». En `modulo-centros.md`: «En 1.0 se incorpora el registro mínimo de asistencia efectiva de los inscritos (F6-6), independiente del control de aforo». En `modulo-intervencion.md`, entrevista: «La entrevista conserva el centro real del acto, validado en el contexto de cita, encargo o centro seleccionado; no se atribuye al centro de Historia Social por defecto». Fichas: «Registrar el contexto real de cumplimentación (centro validado cuando proceda) y la fecha de referencia si difiere del registro». En `modulo-prestaciones.md`: «En la prestación asignada a persona, registrar centro prestador efectivo cuando proceda y se pueda acreditar; distinguir del centro de solicitud/tramitación y del plan». En `modulo-usuarios-permisos.md`: «Para el histórico mínimo E1, los cambios futuros de centro/UO, perfil profesional y catálogos conservan versiones y vigencia real cuando proceda, reutilizando Versionable y fuentes fiables». Los manuales de usuario citados aún no explican el nuevo campo de referencia ni el registro de asistencia efectiva desde Supervisión.
- **Texto propuesto:** actualizar los apartados de módulos para reflejar que E1 está implementado: retirar «pendiente E1» en el campo de atención y describir `centro_id`/atribución (registrada, reconstruida fiable o desconocida); especificar el estado de asistencia por inscripción, autor, fecha y corrección en sesión celebrada; describir fecha de referencia y centro de ficha y el centro prestador de la prestación; precisar que la vigencia/versionado de UO, cargos y catálogos registra cambios futuros sin inferir historia anterior. Añadir a los manuales de usuario, tras validar las pantallas, instrucciones para capturar la fecha de referencia cuando corresponda y registrar/corregir asistencia desde Supervisión.
- **Motivo:** el código E1 incorpora esos campos y flujos, y sus pruebas locales de aceptación ya pasan. Los módulos protegidos deben dejar de presentar como pendiente lo implementado y las guías de usuario deben documentar los controles visibles.
- **Estado:** pendiente de aprobación y aplicación por el responsable o ChatGPT; E1 aceptado localmente el 2027-01-01. Fuentes protegidas sin modificar.

## PD-2027-01-02-01

- **Fecha y hora:** 2027-01-02 13:11 (Europe/Madrid)
- **Tarea:** exportación analítica EA-E2; configuración del plazo de reconciliación aprobada en DS-2027-01-02-03.
- **Fichero y sección:** `docs/manual-administracion/`, apartado vigente de configuración general en Filament.
- **Texto actual (literal):** El manual no describe un ajuste para la duración máxima de una preparación analítica.
- **Texto propuesto:** Documentar que, en la configuración de organización de Filament, la acción «Preparación analítica» permite a quien tenga la capacidad `configuracion.acceder` establecer la duración máxima en minutos; el valor inicial es 30 minutos y la interfaz impide guardar un plazo que no supere la reserva activa de la cola. Al superar el límite, la preparación vuelve a pendiente y se reencola una vez; una segunda interrupción queda fallida.
- **Motivo:** la función administrativa se incorporó con DS-2027-01-02-03 y debe explicarse en el manual funcional tras comprobar su disponibilidad en el entorno de uso.
- **Estado:** pendiente
