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

## PD-2026-12-09-01

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-tipo-centro.md`, §2 (tabla de propiedades del tipo), fila «Citas (B8)»
- **Texto actual (literal):** | Citas (B8) | Duración de la cita, reserva de urgencias, tipo de slot de las citas y del tiempo sobrante, y tipos de slot para ajustar el cuadrante (`duracion_cita_min`, `porcentaje_urgencias`, `tipo_slot_citas_id`, `tipo_slot_resto_id`, `tipo_centro_tipo_slot`). Ver §4 | Sí, con valor por defecto (30 min y 20 %); sin tipo de slot de citas no hay huecos |
- **Texto propuesto:** | Citas (B8) | Modo de agenda (`modo_agenda`: básico, estándar o avanzado; P1 del cierre de la 1.0, el tipo manda), duración de la cita, reserva de urgencias, tipo de slot de las citas y del tiempo sobrante, y tipos de slot para ajustar el cuadrante (`duracion_cita_min`, `porcentaje_urgencias`, `tipo_slot_citas_id`, `tipo_slot_resto_id`, `tipo_centro_tipo_slot`). Ver §4 | Sí, con valor por defecto (estándar, 30 min y 20 %); sin tipo de slot de citas no hay huecos |
- **Motivo:** P1 (`DS-2026-12-09-07` y `DS-2026-12-09-08`): el modo de agenda pasa al tipo de centro y lo gestiona `adm_sistema` en su formulario; `ConfiguracionEfectivaCentro::modoAgenda()`.
- **Estado:** pendiente

## PD-2026-12-09-02

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-tipo-centro.md`, §4, viñeta «El centro sigue teniendo su `HorarioCentro`»
- **Texto actual (literal):** - El centro sigue teniendo su `HorarioCentro` (`modulo-agenda.md` §2.1), porque ahí viven también los parámetros de agenda (modo de agenda, márgenes, umbral de ausencia prolongada, plazos de urgencia…). Lo que cambia es que su horario puede ser heredado del tipo o propio.
- **Texto propuesto:** - El centro sigue teniendo su `HorarioCentro` (`modulo-agenda.md` §2.1), porque ahí viven también los parámetros de agenda (márgenes, umbral de ausencia prolongada, plazos de urgencia…). Lo que cambia es que su horario puede ser heredado del tipo o propio. El modo de agenda es del tipo desde el 9 dic 2026 (P1): la columna `horarios_centro.modo_agenda` ya no se lee (su retirada, en el BACKLOG). El centro guarda además los umbrales del panel de supervisión (`umbral_ratio_carga`, `umbral_espera_dias`; null = el valor global), que edita la supervisión adscrita con la regla de D-1.
- **Motivo:** P1: modo de agenda en el tipo y umbrales del panel por centro.
- **Estado:** pendiente

## PD-2026-12-09-03

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-tipo-centro.md`, §5 (cierres), viñeta «Anular un cierre futuro»
- **Texto actual (literal):** … Las citas no cambian. Si el cuadrante de esas fechas ya está publicado, los huecos de esos días **no** se generan solos: volver a publicar un cuadrante publicado no hace nada y el materializador no repone huecos (pendiente en el BACKLOG).
- **Texto propuesto:** … Las citas no cambian. Si el cuadrante de esas fechas ya está publicado, se reponen los huecos de esos días (9 dic 2026, cierre de la 1.0): `CierreCalendarioService::anular()` llama a `ReposicionHuecosService` en el centro titular o en cada centro activo del tipo, que materializa solo esos días sin duplicar ni tocar lo existente, vuelve a bloquear los huecos de sus eventos y aplica los ajustes del cuadrante.
- **Motivo:** Fase 1, paso 3 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-09-04

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-agenda.md`, introducción (línea «El nivel de agenda de un centro se configura…») y §1 («Cada centro opera en uno de tres modos…»)
- **Texto actual (literal):** El nivel de agenda de un centro se configura en `HorarioCentro.modo_agenda` … / Cada centro opera en uno de tres modos, configurado en `HorarioCentro.modo_agenda`.
- **Texto propuesto:** El nivel de agenda de un centro lo fija su tipo de centro (`TipoCentro.modo_agenda`, que gestiona `adm_sistema`; `ConfiguracionEfectivaCentro::modoAgenda()`) … / Cada centro opera en uno de tres modos, el de su tipo de centro. (Y en el resto del documento: la tabla de `HorarioCentro` pierde `modo_agenda`; §UI, `HorarioCentroResource` ya no configura el modo; PF-10.3, el cambio de modo lo hace `adm_sistema` en el tipo).
- **Motivo:** P1: el modo de agenda pasa al tipo de centro.
- **Estado:** pendiente

## PD-2026-12-09-05

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-agenda.md`, eventos de agenda, viñeta «Bloqueo, liberación y recálculo»
- **Texto actual (literal):** - **Bloqueo, liberación y recálculo:** los hace `BloqueoAgendaEventoService` (no el modelo): `agregarProfesionales()`, `citasAfectadas()`, `liberar()`, `liberarTodo()` (al cancelar o borrar) y `recalcular($evento, $franjaAnterior)` (al cambiar fecha, hora, modalidad o desplazamiento). Un slot sigue bloqueado si lo cubre otro evento no cancelado del mismo profesional. Un evento cancelado no bloquea ni cubre.
- **Texto propuesto:** (Añadir al final:) Los eventos internos de la supervisión se crean y se editan con `EventoInternoService` (9 dic 2026), en una transacción: al editar, quien sale de la convocatoria recupera su franja anterior y el resto se recalcula; con citas confirmadas en la franja nueva, lo mismo que al crear (el hueco reservado no se toca).
- **Motivo:** Fase 1, paso 2 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-09-06

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-citas.md`, §3 (ciclo de vida), viñeta «Reprogramar», y tabla de permisos (fila «Cancelación retroactiva»)
- **Texto actual (literal):** - Reprogramar: quien gestiona citas elige el nuevo hueco. La cita original queda como reprogramada y libera su slot; la nueva la referencia. / | Cancelación retroactiva | — | — | — | ✅ |
- **Texto propuesto:** - Reprogramar: quien gestiona citas elige el nuevo hueco. La cita original queda como reprogramada y libera su slot; la nueva la referencia. Una cita cuya hora ya pasó solo la reprograma la supervisión, como la cancelación retroactiva (P2, 9 dic 2026; lo comprueban `CitaPolicy::reprogramar` y `CitacionService`). / | Cancelación y reprogramación retroactivas | — | — | — | ✅ |
- **Motivo:** P2 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-09-07

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-citas.md`, §3 (historial, «Cada acción sobre una solicitud o una cita genera un evento…»)
- **Texto actual (literal):** Cada acción sobre una solicitud o una cita genera un evento con quién la hizo (usuario, canal externo o sistema), por qué canal, a petición de quién (ciudadano, centro, profesional, sistema), el estado antes y después, y el motivo.
- **Texto propuesto:** (Añadir:) El canal es el real de la acción (P7, 9 dic 2026): presencial o teléfono cuando se actúa en nombre de la persona (dar cita en ventanilla o por teléfono, reprogramar o cancelar desde la Agenda del centro o el detalle de la cita, que lo piden); interno si no hay canal conocido, al citar desde la bandeja (`DS-2026-12-09-08`) y en las acciones automáticas; `api` en las del canal externo.
- **Motivo:** P7 del cierre de la 1.0.
- **Estado:** pendiente

## PD-2026-12-09-08

- **Fecha y hora:** 2026-12-09 19:00 (Europe/Madrid)
- **Tarea:** cierre de la 1.0 (`docs/instrucciones-cli/2026-12-cierre-1-0.md`), fase 1
- **Fichero y sección:** `docs/modulo-agenda-centro.md`, RN-AC-09 y §3 (filtros)
- **Texto actual (literal):** **RN-AC-09 — Trazabilidad.** Las acciones dejan los eventos de siempre en el historial de la cita (`cita_eventos`, canal interno, como hoy). El canal **presencial** o **teléfono** que indica el usuario al dar cita (por defecto, presencial) queda en la solicitud (`DS-2026-12-02-09`). … / - filtros: … además, tipo de slot (modos estándar y avanzado), …
- **Texto propuesto:** **RN-AC-09 — Trazabilidad.** Las acciones dejan su evento en el historial de la cita (`cita_eventos`) con el canal que indica el usuario: **presencial** o **teléfono** al dar cita (por defecto, presencial; queda también en la solicitud, `DS-2026-12-02-09`), y presencial, teléfono o «sin la persona» (interno) al reprogramar y al cancelar (P7, 9 dic 2026). … / - filtros: … además, tipo de hueco con los tipos de slot permitidos del tipo de centro (B8; P6, 9 dic 2026): elegir uno muestra solo los huecos de ese tipo; sin tipos de slot en el tipo, o en modo básico, no sale, …
- **Motivo:** P6 y P7 del cierre de la 1.0.
- **Estado:** pendiente

---
