# Agenda del centro (gestor de agenda para recepción) — Diseño funcional

**Módulo Laravel:** `Modules\Agenda` (subdominio *Citas*). Es una pantalla de operación (Livewire) sobre lo que ya existe: slots, citas, eventos y excepciones. No hay entidades nuevas salvo lo marcado ⚑.
**Estado:** implementado (2 diciembre 2026; TF-AGC-01 a 32). AC-1 a AC-5 confirmadas; ajustes de la implementación en `DS-2026-12-02-08` a `11`. Pantalla: `Modules\Agenda\Livewire\Citas\AgendaCentroPage`, ruta `/citacion/agenda` (`agenda.centro`); lectura en `AgendaCentroQuery`. Correcciones del 3 diciembre en `DS-2026-12-03-01` a `03` (semana del centro resumida por celda, día del profesional en una ventana, día del centro sin columna de horas).
**Instrucciones de implementación y tests:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (TF-AGC-01 a TF-AGC-32).
**Usuarios:** `consulta_basica` (y `tramitacion` y `supervision`, con los mismos permisos de citas).
**Dependencias:** Agenda (slots, cuadrante, excepciones, eventos), Citas (`CitacionService`, `CitaPolicy`, solicitudes, historial), Ciudadanía (búsqueda, alta, ficha), Centro (`CentroDeUsuario`, horario), Intervención comunitaria (categoría `dinamizadora`, desplazamientos), Auditoría.

**Documentos relacionados:** `docs/modulo-citas.md` (RN-01 a RN-10, §3, §6, §6 bis y §7), `docs/roles-consulta-basica-tramitacion.md`, `docs/modulo-intervencion-comunitaria.md` §4, `docs/design-system/SKILL.md`.

---

## Nota de diseño

Hoy la recepción tiene la **bandeja de citación** (solicitudes que esperan cita) y el **historial de citas** en la ficha de cada persona. Le falta ver **el tiempo del centro**: quién está hoy, qué huecos quedan esta semana, cuándo tiene libre la trabajadora social de una persona. Sin eso, quien atiende en el mostrador da citas a ciegas, a través de la lista de huecos que propone el sistema.

El escenario de diseño es concreto: **una persona en la recepción del centro con un ciudadano delante** (o al teléfono) que quiere pedir, mover, anular o confirmar una cita. Eso fija cuatro criterios:

1. **Rapidez sobre exhaustividad.** De la pantalla a la acción en dos clics. Lo que no ayuda a responder al ciudadano no se pinta.
2. **Ver para decidir, no para supervisar.** La pantalla no evalúa a los profesionales ni sustituye al cuadrante del supervisor. No hay indicadores de ocupación por profesional.
3. **Mínimo dato personal.** Se pinta el nombre del ciudadano solo donde hace falta (vista de día y detalle) y nunca el motivo ni el nombre interno del tipo de cita (`modulo-citas.md` §2.1). Una ausencia es «No disponible», no una baja ni unas vacaciones.
4. **Las reglas son las de citas.** La pantalla no inventa permisos: dar, reprogramar y cancelar usan `CitacionService` y `CitaPolicy`, con RN-05 bis (las propias, no) y RN-05 ter (solo en centros de su UO).

---

## 1. Reglas de negocio

**RN-AC-01 — Ámbito.** La pantalla muestra **un centro cada vez**: por defecto el centro activo del usuario (`CentroDeUsuario`). Como hay un centro por UO, el selector ofrece los centros de las UO a las que el usuario está adscrito (`CentroDeUsuario::centros()`), y solo aparece si son varios. Un centro ajeno en la URL da 403. Solo centros donde puede gestionar citas (RN-05 ter de citas). Las citas de otros centros de un ciudadano se consultan desde su ficha o desde el buscador de citas (§3.5), en lectura.

**RN-AC-02 — Qué se ve.** Para cada profesional adscrito al centro con perfil horario en el periodo y con cita en el centro (uno de los roles con cita de su tipo, RN-05 quinquies de `modulo-citas.md`):
- su jornada en el centro (según el cuadrante publicado);
- sus slots: libres, reservados para urgencias y ocupados por citas;
- sus eventos de agenda (internos y dinamizadores, con desplazamiento);
- sus ausencias (excepciones que afectan a la disponibilidad).

Un profesional multicentro aparece con su jornada en **este** centro; el resto del tiempo se pinta como «En otro centro», sin decir cuál.

**RN-AC-03 — Código de colores.** Cada bloque se pinta según su categoría (§2). El color nunca va solo: cada categoría lleva además icono o trama, y la leyenda está visible en las vistas que pintan bloques. Los colores son tokens del design system, no colores sueltos.

**RN-AC-04 — Privacidad de lo que se pinta.**
- **Cita:** nombre del ciudadano, **etiqueta pública** del tipo, modalidad y estado. Nunca motivo de la solicitud, nombre interno del tipo ni intervención vinculada.
- **Persona protegida** que el usuario no puede ver (F4-1 de la fase 4, D4): el bloque dice «Cita» y, en el detalle, «Persona con protección especial», sin nombre, documento ni contacto. Fuera de la agenda del centro rige la misma regla de la ficha para el rol del usuario (B12, 3 dic 2026; `modulo-agenda.md` §4.5). Las acciones sobre la cita se mantienen (mover o anular una cita no exige ver la identidad), salvo que la policy diga otra cosa.
- **Evento interno:** tipo y horario («Reunión», «Formación»). Ni el título libre ni los ciudadanos referenciados (`modulo-citas.md` §2.6) (AC-2).
- **Evento dinamizador:** tipo, espacio o entidad y horario, porque el módulo comunitario lo hace visible a todo el centro (RN-11 de comunitaria). El desplazamiento se pinta como banda rayada.
- **Ausencia:** «No disponible» y, si dura más de un día, «hasta dd/mm». Nunca el tipo de excepción (una baja médica es dato de salud) (AC-1).

**RN-AC-05 — Acciones.** Desde la pantalla, quien tenga `citas.gestionar`:
- **da una cita** en un hueco libre (§3.2) o con propuesta de huecos (§3.3);
- **reprograma** una cita confirmada futura (§3.4);
- **cancela** una cita confirmada futura, con motivo y a petición de quién, decidiendo si abre solicitud nueva (`modulo-citas.md` §3.4);
- **abre la ficha** del ciudadano.

No puede: marcar incomparecencias, completar citas, registrar acompañantes, crear o mover eventos, ni tocar citas pasadas (cancelación retroactiva y reasignación por ausencia son de supervisión, en sus pantallas). Una cita confirmada cuya hora ya pasó (pendiente de cierre) no se reprograma ni se cancela desde aquí, tampoco por petición directa. Un hueco libre o de urgencias que ya empezó no se ofrece. Sobre **sus propias citas** (auxiliar con `intervencion` + `consulta_basica`), solo consulta (RN-05 bis).

**RN-AC-06 — Slots de urgencia.** Se ven como «Reserva urgencias». Solo se pueden ocupar con una cita de urgencia **urgente**, y al hacerlo se avisa al supervisor, como ya hace Agenda.

**RN-AC-07 — Una persona, una demanda.** Al dar una cita a un ciudadano que tiene una **solicitud pendiente o en gestión** en la bandeja del centro, el sistema lo avisa y propone citar esa solicitud en lugar de crear otra. Si la solicitud la está gestionando otra persona, solo se avisa, sin ofrecer citarla (`CitacionService::citar()` la rechazaría). Si el usuario sigue adelante, se crea la solicitud nueva como hasta ahora (canal presencial o teléfono).

**RN-AC-08 — Concurrencia.** La pantalla se refresca sola (cada 60 s y al volver a la pestaña) y tras cada acción. Si el hueco elegido se ha ocupado entretanto (otra persona de recepción, Cita Previa), la acción se rechaza con un mensaje claro y la rejilla se actualiza. Nunca hay dos citas en un slot.

**RN-AC-09 — Trazabilidad.** Las acciones dejan su evento en el historial de la cita (`cita_eventos`) con el canal que indica el usuario: **presencial** o **teléfono** al dar cita (por defecto, presencial; queda también en la solicitud, `DS-2026-12-02-09`), y presencial, teléfono o «sin la persona» (interno) al reprogramar y al cancelar (P7, 9 dic 2026). Abrir el detalle de una cita registra el acceso al ciudadano con `AccesoExpediente::ciudadano()` (contexto `agenda_centro`), solo si la persona es visible para el usuario; pintar la rejilla no registra accesos (AC-5, `DS-2026-12-02-08`). La bandeja de citación (al abrir una solicitud con «Buscar huecos») y el detalle de la cita (`CitaPage`) registran el acceso igual desde el 9 dic 2026 (P5 del cierre de la 1.0).

---

## 2. Código de colores

| Categoría | Aspecto | Qué es | Clic |
|---|---|---|---|
| Hueco libre | Fondo claro, borde verde, icono «+» | Slot `disponible` | Dar cita en ese hueco |
| Reserva urgencias | Rojo suave sólido (con su icono) | Slot `bloqueado_urgencia` | Dar cita urgente |
| Cita | Azul; icono de modalidad (presencial, teléfono, videollamada, domicilio) | Cita confirmada | Detalle |
| Cita atendida | Azul atenuado, check | Completada | Detalle (lectura) |
| Incomparecencia | Gris, icono de ausencia | `no_show_ciudadano` | Detalle (lectura) |
| Pendiente de cierre | Azul con borde ámbar | Hora pasada sin apunte | Detalle (lectura) |
| Reunión / evento interno | Índigo (`$vida-evento`) | `EventoAgenda` `interna` | Detalle mínimo |
| Agenda dinamizadora | Su token (comunitaria) + bandas rayadas de desplazamiento | `EventoAgenda` `dinamizadora` | Detalle mínimo |
| No disponible | Gris oscuro liso | Excepción con `afecta_disponibilidad` | — |
| Pausa | Gris muy claro, trama fina | Hueco dentro de la jornada sin slot (descanso entre franjas) | — |
| Fuera de jornada / en otro centro | Sin color (fondo de la rejilla) / gris claro con texto | Sin cuadrante en este centro | — |

Las citas canceladas y reprogramadas **no se pintan** por defecto (filtro «Mostrar anuladas»): dejan su slot libre, que es lo que importa en el mostrador.

---

## 3. Vistas y flujos

Una sola pantalla, **Agenda del centro**, con tres vistas en pestañas y una barra común:

- selector de centro (si hay más de uno, RN-AC-01);
- navegación de fechas: anterior / **Hoy** / siguiente y selector de fecha;
- filtros: perfil profesional (trabajo social, educación social, psicología…); en el día del centro y en la semana de un profesional, además, tipo de hueco (los tipos de slot que admite el tipo de centro, B8; si se elige uno, solo se ven sus huecos; si el tipo de centro no tiene tipos de slot, o el modo es básico, el filtro no aparece; P6), «Solo huecos libres», «Mostrar anuladas» y agenda dinamizadora (mostrar / ocultar);
- **buscador de citas por ciudadano** (§3.5);
- botón **Nueva cita** (§3.3);
- leyenda de colores en el día del centro y en la semana de un profesional.

El horario de la rejilla va de la primera apertura a la última hora de cierre del centro en el periodo. Sábados y domingos solo aparecen si el centro tiene horario esos días.

### 3.1 Las tres vistas

**A. Semana del centro.** Filas = profesionales; columnas = días. Cada celda **resume el día sin dibujar los huecos**: cuántos libres quedan («3 libres» o «Completo»), una barra de ocupación con el número de citas, y la hora del primer hueco libre. Si no hay jornada en el centro, «No disponible» (con «hasta dd/mm» en una ausencia de varios días) o «En otro centro». En «Nueva cita» y en el modo mover, la celda dice cuántos huecos propuestos tiene («3 propuestos»). Sin nombres de ciudadanos en la celda. Clic en la celda abre, en una ventana sobre la semana, el día de ese profesional: sus bloques en orden de hora, con los nombres como en el día del centro; una cita abre su detalle, un hueco libre, dar cita, y un evento, su detalle. Clic en la cabecera del día abre la vista de día; clic en el nombre del profesional abre su semana.

*Sirve para:* «¿Qué días tiene huecos la trabajadora social esta semana?», «¿Quién está el jueves?».

**B. Día del centro.** Columnas = profesionales; los bloques se colocan por su hora y la llevan escrita, sin columna de horas (líneas en las horas en punto). Cada bloque muestra la hora y lo que no dice su categoría: el nombre del ciudadano, la etiqueta pública si no es «Cita», el tipo de evento, «hasta dd/mm». La categoría (libre, cita, atendida…) la dicen el color, el icono y la leyenda, y va en el título y en lo que lee el lector de pantalla. Línea de «ahora» si es hoy.

*Sirve para:* «Vengo a mi cita de las 10», «¿Quién puede atenderme hoy?», ver el día de un vistazo.

**C. Semana de un profesional.** Selector de profesional (con buscador; recuerda el último elegido en la sesión). Columnas = días; filas = horas. Igual que la vista de día, pero de una sola persona: sus citas, eventos, ausencias y, **destacados**, sus huecos libres. Botón **Primer hueco libre** que salta a la semana del siguiente hueco disponible aunque no sea la actual.

*Sirve para:* «Quiero cita con mi trabajadora social», «¿Cuándo vuelve Ana?».

### 3.2 Dar cita en un hueco

1. Clic en un hueco libre (o en una reserva de urgencias).
2. Panel lateral con el hueco ya fijado (profesional, día, hora, tipo de slot) y:
   - **ciudadano:** buscador de ciudadanos existente, con alta (control de duplicados) si no está;
   - **tipo de cita:** solo los compatibles con el tipo de slot; etiqueta pública;
   - **urgencia:** ordinaria por defecto; en una reserva de urgencias, solo urgente;
   - **observaciones para quien cita** (sin contenido sensible);
   - **canal:** presencial (por defecto) o teléfono.
3. Avisos antes de confirmar: solicitud pendiente del mismo ciudadano (RN-AC-07); el profesional **no es su referencia** y tiene referencia en el centro («Su profesional de referencia es X. ¿Seguir?»); ya tiene otra cita ese día.
4. Al confirmar se crean solicitud y cita (flujo `modulo-citas.md` §3.2) con **modo de asignación** «referencia» si el profesional es su referencia y «profesional concreto» si no.
5. El panel muestra la cita creada (fecha, hora, profesional, etiqueta pública, modalidad y dirección del centro, para dictarla o anotarla al ciudadano) y **Abrir ficha**.

### 3.3 Nueva cita con propuesta de huecos

El botón **Nueva cita** abre el flujo de siempre (ciudadano, tipo, urgencia, destino, ventana) y la propuesta de huecos de `modulo-citas.md` §3.3. La diferencia: los huecos propuestos **se resaltan en la rejilla** y se puede elegir en la lista o en la propia rejilla. Si el destino es «referencia», la vista cambia a la semana del profesional de referencia.

### 3.4 Reprogramar y cancelar

**Detalle de la cita** (panel lateral): fecha y hora, profesional, ciudadano (nombre, teléfono, enlace a la ficha), etiqueta pública, modalidad, estado, canal de origen, observaciones para quien cita, número de reprogramaciones. Acciones según RN-AC-05.

- **Reprogramar:** la rejilla entra en *modo mover*: la cita queda marcada, se resaltan los huecos compatibles (mismo tipo de cita; por defecto del mismo profesional, con opción «Cualquier profesional del perfil») y una barra arriba dice «Elige el nuevo hueco · Cancelar». Al elegir, confirmación con **antes → después**, a petición de quién (ciudadano o centro) y **motivo** obligatorio, con «A solicitud del ciudadano» por defecto (`CitacionService::reprogramar()` lo exige; `DS-2026-12-02-10`). Crea la cita nueva enlazada (`modulo-citas.md` §2.3). Se puede navegar a otras semanas sin salir del modo.
- **Cancelar:** motivo obligatorio, a petición de quién y casilla «Abrir solicitud nueva en la bandeja» (desmarcada por defecto).

### 3.5 Buscar la cita de un ciudadano

Caso típico del mostrador: «Tengo cita y no sé cuándo». El buscador (nombre, documento o teléfono) devuelve las **próximas citas** de la persona en cualquier centro, con los datos de `modulo-citas.md` §6 bis. Las de este centro llevan **Ver en la agenda**, que salta a ese día con la cita seleccionada; las de otros centros indican el centro y su dirección, en lectura. Personas protegidas: F4-1.

---

## 4. Permisos

| Acción | `consulta_basica` | `tramitacion` ⏸ | `supervision` | `intervencion` sola |
|---|---|---|---|---|
| Abrir la agenda del centro | ✅ (centros de su UO) | ✅ | ✅ | — |
| Ver nombres de ciudadanos en citas | ✅ (salvo protegidos fuera de F4-1) | ✅ | ✅ | — |
| Dar cita, reprogramar, cancelar | ✅ (no las propias) | ✅ (no las propias) | ✅ | — |
| Ocupar reserva de urgencias | ✅ (solo urgente) | ✅ | ✅ | — |
| Incomparecencia, cierre, acompañantes, eventos | — | — | En sus pantallas | — |

Permiso nuevo: **`agenda.ver_centro`** (`consulta_basica`, `tramitacion`, `supervision`; migración `2026_12_02_300001`). Abrir la pantalla solo exige este permiso; las acciones siguen pidiendo `citas.gestionar` y `CitaPolicy`. La entrada de menú **Agenda del centro** va junto a **Citación** y aparece en la superficie única (R4) a quien tenga el permiso. Puede elegirse como página de inicio.

`intervencion` sola no ve la agenda de sus compañeros: lo impide RN-04/RN-05 de citas y no hay necesidad que lo justifique.

---

## 5. Requisitos no funcionales

- **Rendimiento:** una vista de semana de un centro de 20 profesionales (unos 1.500 slots) se carga en menos de 1 s, con consultas agregadas por rango (slots, citas, eventos, excepciones) y sin N+1.
- **Pantalla:** pensada para escritorio de 1280 px o más. En tablet, la vista de semana del centro hace scroll horizontal con la columna de profesionales fija.
- **Teclado:** flechas para cambiar de día o semana, `H` para hoy, `Esc` para cerrar el panel o salir del modo mover.
- **Accesibilidad:** contraste AA en todos los colores; categoría anunciada por lector de pantalla; nunca solo color (RN-AC-03).
- **Modo de agenda `basico`:** sin tipos de slot ni urgencias; la pantalla funciona igual con el tipo genérico «Cita».

---

## 6. Fuera de la v1

- Registrar la **llegada** del ciudadano y avisar al profesional (sala de espera) (AC-4).
- **Justificante de cita** imprimible para el ciudadano (AC-3): con el módulo de comunicaciones ciudadanas.
- Enviar la cita al ciudadano por SMS o correo (módulo de comunicaciones ciudadanas, `modulo-citas.md` §11).
- Imprimir la agenda del día.
- Crear o mover eventos desde esta pantalla (es del supervisor, en el cuadrante).
- Arrastrar y soltar para reprogramar (el *modo mover* cubre la necesidad con menos riesgo de error).

---

## 7. Decisiones

### 7.1 Tomadas

| Tema | Decisión |
|---|---|
| AC-1 Ausencias (2 dic) | «No disponible» y «hasta dd/mm», sin el tipo de excepción |
| AC-2 Eventos internos (2 dic) | Solo el tipo y el horario; ni título libre ni ciudadanos referenciados |
| AC-3 Justificante (2 dic) | Fuera de la v1; con el módulo de comunicaciones ciudadanas |
| AC-4 Llegada del ciudadano (2 dic) | Fuera de la v1 |
| AC-5 Auditoría (2 dic) | Ver la rejilla no registra accesos; abrir el detalle de una cita sí, con `AccesoExpediente` (la bandeja de citación no registra nada; `DS-2026-12-02-08`) |
| Canal (2 dic) | Presencial o teléfono, en la solicitud; `cita_eventos` sigue con canal interno (`DS-2026-12-02-09`) |
| Motivo al reprogramar (2 dic) | Obligatorio, «A solicitud del ciudadano» por defecto (`DS-2026-12-02-10`) |
| Solicitud en gestión por otra persona (2 dic) | Solo aviso (`DS-2026-12-02-11`) |
| Usuarios | `consulta_basica`, con `tramitacion` y `supervision` por los mismos permisos de citas |
| Vistas | Semana del centro, día del centro y semana de un profesional |
| Acciones | Dar, reprogramar y cancelar citas; abrir la ficha. Nada de eventos ni cierre de citas |
| Reglas | Las de citas: RN-05 bis y RN-05 ter, `CitacionService` y `CitaPolicy` |
