# Instrucciones CLI — Agenda del centro (gestor de agenda para recepción)

**Diseño funcional:** `docs/modulo-agenda-centro.md` (RN-AC-01 a RN-AC-09, decisiones AC-1 a AC-5 confirmadas el 2 dic 2026).
**Requisito previo:** fase 4 (`consulta_basica`), correcciones de la ronda 1 de staging (R4, superficie única y `DestinoInicial`) e intervención comunitaria paso 1 (columnas `categoria`, `estado` y desplazamiento en `eventos_agenda`). Si comunitaria no está hecha, pinta todos los eventos como `interna` y deja el caso dinamizador anotado en `SESSION.md`.
**Tests:** TF-AGC-01 a TF-AGC-32 (al final).

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. Lo marcado como *fuera de alcance* no se toca. Sin funcionalidad nueva fuera de lo que se lista.

**Antes de empezar:** `CLAUDE.md`, `SESSION.md`, `docs/modulo-agenda-centro.md`, `docs/modulo-citas.md` (§2, §3, §6, §6 bis y §7), `docs/modulo-agenda.md` (§2.7 Slot, §2.10 Evento, excepciones), `docs/roles-consulta-basica-tramitacion.md`, `docs/instrucciones-cli/2026-11-fase4-consulta-basica.md` (F4-1), `docs/design-system/SKILL.md`.

---

## Decisión de auditoría (AC-5, confirmada el 2 dic 2026)

Pintar la rejilla **no** registra accesos. Abrir el detalle de una cita **sí** registra el acceso al ciudadano, **igual que hoy la bandeja de citación** (comprueba en el paso 0 qué hace la bandeja y replícalo). Anota AC-5 en `SESSION.md` al empezar.

---

## Fuera de alcance

- Justificante de cita (AC-3) y llegada del ciudadano (AC-4).
- Crear, mover o cancelar eventos; marcar incomparecencias; cierre de citas; reasignación por ausencia; cancelación retroactiva.
- Arrastrar y soltar.
- Cambios en `CitacionService`, `CitaPolicy` o en las reglas de citas. Si algo de esta pantalla no encaja con ellos, **pregunta**.
- Notificaciones al ciudadano.

---

## Paso 0 — Verificación

1. `git pull`; suites de Agenda (incluida `tests/Feature/Citas`), Ciudadanía y `tests/Feature/Acceso`. Anota los fallos previos.
2. Informa, con fichero y línea:
   - componentes de calendario que existen hoy (`AgendaPage` de Intervención, `CuadranteMesComponent`, la agenda del profesional de citas) y si alguno tiene una rejilla reutilizable;
   - cómo se calcula hoy la propuesta de huecos (`CitacionService`, `DisponibilidadService::obtenerSlots()`) y cómo se crea solicitud + cita en ventanilla (flujo §3.2);
   - cómo se reprograma y se cancela hoy desde el detalle de la cita y desde la ficha (§6 bis), y qué policy decide cada acción;
   - cómo se distingue en el modelo una **pausa** dentro de la jornada (franjas del perfil horario o de la línea de cuadrante sin slot) y si las excepciones guardan fecha de fin;
   - qué registra la bandeja de citación en auditoría al abrir una solicitud (AC-5);
   - si existe ya algún permiso o ruta tipo «agenda del centro».
3. Mide en staging cuántos profesionales, slots por semana y eventos tiene el centro más grande. Será la referencia de rendimiento del paso 2.

---

## Paso 1 — Permiso, ruta y menú

1. Permiso nuevo `agenda.ver_centro` (seeder idempotente) para `consulta_basica`, `tramitacion` y `supervision`.
2. Ruta `GET /citacion/agenda` → `AgendaCentroPage` (Livewire, `Modules\Agenda`), con `auth` y `permission:agenda.ver_centro`. Parámetros de query opcionales: `centro`, `vista` (`semana` | `dia` | `profesional`), `fecha`, `profesional`, `cita` (selecciona y abre el detalle).
3. Entrada de menú **Agenda del centro** junto a **Citación**, en la superficie única (R4), decidida por el permiso. Añádela a las superficies elegibles de «Página de inicio» (`DestinoInicial`), después de la bandeja de citación en la prioridad automática.
4. **Centros:** los del usuario en los que `CitaPolicy` le deja citar (RN-05 ter), por defecto su centro activo (`CentroDeUsuario`). Un centro fuera de esa lista en la URL → 403. El selector solo aparece si hay más de uno.

---

## Paso 2 — Servicio de lectura

`AgendaCentroQuery` (en `Modules/Agenda/app/Services/Citas/` o donde el paso 0 indique), **solo lectura**. Devuelve, para un centro y un rango de fechas, una estructura de bloques por profesional y día, ya filtrada por privacidad:

```
profesional → día → [ bloque { inicio, fin, categoria, slot_id?, cita_id?, evento_id?, etiqueta, icono, acciones[] } ]
```

1. **Profesionales:** adscritos al centro con perfil horario vigente en algún día del rango, ordenados por perfil y nombre. Filtro opcional por perfil.
2. **Categorías** (`CategoriaBloqueAgenda`, enum): `libre`, `urgencias`, `cita`, `cita_atendida`, `incomparecencia`, `pendiente_cierre`, `cita_anulada`, `evento_interno`, `evento_dinamizador`, `desplazamiento`, `no_disponible`, `pausa`, `otro_centro`. Correspondencia con el modelo:
   - `libre` = slot `disponible`; `urgencias` = `bloqueado_urgencia`;
   - citas por estado (`confirmada`; `completada`; `no_show_ciudadano`; pendiente de cierre; `cancelada` / `reprogramada` solo con el filtro «Mostrar anuladas», sin slot);
   - `bloqueado_evento` se pinta con su evento (no como slot); eventos `cancelado` no se pintan;
   - `no_disponible` = excepción con `afecta_disponibilidad` (o slots `anulado`), con fecha de fin;
   - `pausa` = hueco dentro de la jornada sin slot ni evento (según el paso 0.2);
   - `otro_centro` = jornada del profesional en otro centro ese día, **sin el nombre del centro**.
3. **Privacidad (RN-AC-04), aplicada aquí y no en la vista:**
   - cita: nombre del ciudadano solo si `CiudadanoPolicy::view` lo permite al usuario; si no, «Cita» y en el detalle «Persona con protección especial». **Nunca** se cargan en la estructura el motivo de la solicitud, el nombre interno del tipo ni la intervención vinculada (solo `etiqueta_publica`);
   - evento interno: el **tipo** (catálogo `tipo_evento_agenda`) y la franja; ni título libre ni ciudadanos referenciados (AC-2);
   - evento dinamizador: tipo, nombre del espacio o entidad y franja; desplazamiento como bloques aparte;
   - ausencia: «No disponible» y, si dura más de un día, «hasta dd/mm» (último día de la excepción). **Nunca** el tipo de excepción (AC-1).
4. **Acciones por bloque**, calculadas con las policies existentes, no por rol: `dar_cita` (libre; urgencias solo con urgencia urgente), `reprogramar` y `cancelar` (cita confirmada futura, `CitaPolicy`, que ya excluye las propias por RN-05 bis), `abrir_ficha`.
5. **Rendimiento:** número fijo de consultas por rango (slots, citas con su solicitud y tipo, eventos con convocados, excepciones, perfiles), con eager loading. Semana del centro más grande de staging (paso 0.3) en < 1 s en local. Test de número de consultas (TF-AGC-30).
6. **Huecos para reprogramar o proponer:** reutiliza `CitacionService` / `DisponibilidadService`. No dupliques la lógica de compatibilidad de tipos, urgencias, destino ni ventana.

---

## Paso 3 — Interfaz

Livewire con el design system. Barra común (diseño §3): selector de centro, anterior / **Hoy** / siguiente y selector de fecha, filtros (perfil, tipo de slot en modos estándar y avanzado, «Solo huecos libres», «Mostrar anuladas», agenda dinamizadora mostrar / ocultar), buscador de citas por ciudadano, botón **Nueva cita** y **leyenda siempre visible**.

1. **Tokens de color:** uno por categoría en el design system si no existen (reutiliza el de agenda dinamizadora). Cada categoría con icono o trama además del color (RN-AC-03). Contraste AA en claro y oscuro. Sin colores sueltos.
2. **Semana del centro:** filas = profesionales (columna fija al hacer scroll horizontal), columnas = días. Cada celda, una tira horizontal de la jornada con los bloques proporcionales a su duración y el contador «N libres» / «Completo». **Sin nombres de ciudadanos.** Tooltip con hora y categoría. Clic en bloque → detalle; en cabecera de día → vista de día; en profesional → su semana.
3. **Día del centro:** columnas = profesionales, filas = horas con la granularidad del slot más corto del día. Bloques con hora, nombre (según privacidad), etiqueta pública e icono de modalidad. Línea de «ahora» si es hoy. «+» en los huecos libres.
4. **Semana de un profesional:** selector con buscador (recuerda el último en sesión). Huecos libres destacados. **Primer hueco libre** salta a la semana del siguiente slot `disponible` del profesional (en el horizonte de cuadrantes publicados; si no hay, mensaje).
5. **Rango horario:** de la primera apertura a la última hora de cierre del centro en el periodo; sábado y domingo solo si el centro tiene horario.
6. **Detalle (panel lateral):** fecha y hora, profesional, ciudadano (nombre, teléfono, enlace a la ficha), etiqueta pública, modalidad, estado, canal de origen, observaciones para quien cita, número de reprogramaciones. Botones según `acciones[]`. Para eventos y ausencias, lo de RN-AC-04 y nada más.
7. **Dar cita en un hueco** (diseño §3.2): panel con el hueco fijado; buscador de ciudadanos existente con alta; tipo de cita filtrado por el tipo de slot; urgencia (solo urgente en reserva de urgencias); observaciones; canal presencial / teléfono. Avisos previos: solicitud pendiente o en gestión del ciudadano en la bandeja del centro (ofrece **Citar esa solicitud**, RN-AC-07); el profesional no es su referencia y tiene referencia en el centro; otra cita ese día. Modo de asignación: `referencia` si el profesional es su referencia, `profesional_concreto` si no. Tras confirmar: resumen de la cita y **Abrir ficha**.
8. **Nueva cita** (diseño §3.3): el flujo de siempre; los huecos propuestos se resaltan también en la rejilla y se pueden elegir allí. Destino «referencia» → cambia a la semana de esa persona.
9. **Reprogramar** (diseño §3.4): *modo mover*. La cita queda marcada; se resaltan los huecos compatibles que devuelve `CitacionService` (por defecto, mismo profesional; conmutador «Cualquier profesional del perfil»); barra superior «Elige el nuevo hueco · Cancelar»; se puede cambiar de semana sin salir. Al elegir: confirmación **antes → después** y a petición de quién. `Esc` sale.
10. **Cancelar:** motivo obligatorio, a petición de quién, casilla «Abrir solicitud nueva en la bandeja» desmarcada.
11. **Buscador de citas por ciudadano** (diseño §3.5): nombre, documento o teléfono → próximas citas de la persona en cualquier centro (datos de §6 bis). Las de este centro, **Ver en la agenda** (vista de día, cita seleccionada); las de otros centros, centro y dirección, en lectura. Protegidas: F4-1.
12. **Refresco:** `wire:poll.60s` sin perder el panel abierto ni el modo mover, más refresco al volver a la pestaña y tras cada acción. Si una acción falla porque el slot se ha ocupado: «Este hueco acaba de ocuparse. La agenda se ha actualizado.» y refresco (RN-AC-08).
13. **Teclado:** flechas (día o semana anterior / siguiente), `H` (hoy), `Esc` (cerrar panel o salir del modo mover).
14. Mensajes de error en castellano, sin trazas (R-03).

`npm run build` y `ui:auditar` en verde.

---

## Paso 4 — Datos de prueba

En staging, sin borrar nada: comprueba que el CSS de pruebas y el CIAM Puente de Vallecas tienen, en las dos semanas siguientes, al menos un profesional con ausencia de varios días, un evento interno con título y un ciudadano referenciado, una reserva de urgencias, una cita de una persona protegida y una cita del usuario `aux1.ciam` en su propia agenda. Si falta algo, complétalo con un seeder idempotente (datos etiquetados `TEST_CIAM` en el mundo «Prueba CIAM»). Informa de lo creado.

---

## Cierre

1. Suites de Agenda, Ciudadanía y Acceso; después la suite completa. Sin fallos nuevos.
2. Documentación: `docs/modulo-agenda-centro.md` (estado «implementado» y lo que haya cambiado), `docs/modulo-agenda.md` §5 (pantalla nueva en Livewire), `docs/modulo-citas.md` §6 (enlace a la agenda del centro), `docs/roles-consulta-basica-tramitacion.md` §3.4, `docs/modulo-usuarios-permisos.md` §4.4 (`agenda.ver_centro`), design system (tokens nuevos).
3. CHANGELOG, BACKLOG (con «Probar en staging: agenda del centro, perfil ventanilla») y SESSION. Push y despliegue en verde.

## Criterios de finalización

1. TF-AGC-01 a 32 en verde, con los negativos comprobados.
2. Ninguna decisión de interfaz por nombre de rol; la privacidad, en `AgendaCentroQuery`.
3. Documentación al día y despliegue en verde.

---

# Tests — TF-AGC-01 a TF-AGC-32

**Convenciones:** PHPUnit con `#[Test]`, PostgreSQL (`vida_testing`), Dado / Cuando / Entonces. Ubicación: `Modules/Agenda/tests/Feature/AgendaCentro/` (`AccesoTest`, `QueryTest`, `PrivacidadTest`, `AccionesTest`, `InterfazTest`). Reutiliza `CitasTestSetup` y `CircuitoTestSetup`. **[negativo]** = debe fallar sin la protección.

**Datos:**
- `$cssNorte` (centro de `$uoCssNorte`) y `$cssNorte2` (otro centro de la misma UO); `$ciamVallecas` (otra UO).
- `$ventanillaNorte` (`consulta_basica`, adscrita a `$cssNorte` y `$cssNorte2`); `$ventanillaSur` (`consulta_basica`, otro CSS); `$auxNorte` (`intervencion` + `consulta_basica`, `$cssNorte`, con agenda propia); `$tsNorte`, `$tsNorte2` (`intervencion`, `$cssNorte`); `$psiMulti` (`intervencion`, en `$cssNorte` lunes y miércoles y en `$ciamVallecas` martes); `$dirNorte` (`supervision`).
- Semana de prueba (lunes a viernes) en `$cssNorte`: `$tsNorte` con slots libres, una reserva de urgencias, una cita confirmada futura de `$ana`, una completada, una incomparecencia, una pendiente de cierre, una cancelada y una cita de `$marta` (protegida, historia en `$ciamVallecas`); `$tsNorte2` con excepción «baja médica» de miércoles a viernes de la semana siguiente; un evento interno «Coordinación caso Ana» con `$ana` referenciada que convoca a `$tsNorte`; una reunión dinamizadora externa con 30 + 30 min de desplazamiento; `$auxNorte` con una cita propia de `$pedro`.

## Grupo A — Acceso y ámbito

**TF-AGC-01 — Acceso por permiso**: `$ventanillaNorte`, un usuario `tramitacion` de `$cssNorte` y `$dirNorte` abren la agenda; `$tsNorte` (solo `intervencion`) recibe 403 **[negativo]**.

**TF-AGC-02 — Decisión por permiso**: dar `agenda.ver_centro` a un rol sin él abre la pantalla; quitárselo a `$ventanillaNorte` la cierra y oculta la entrada de menú.

**TF-AGC-03 — Centro por defecto y selector**: `$ventanillaNorte` entra en su centro activo y el selector ofrece `$cssNorte` y `$cssNorte2`, nada más.

**TF-AGC-04 — Centro fuera de su UO** **[negativo]**: `$ventanillaNorte` con `?centro=` de `$ciamVallecas` → 403.

**TF-AGC-05 — Menú y página de inicio**: la entrada «Agenda del centro» aparece junto a «Citación» en la superficie única; es elegible como página de inicio.

## Grupo B — Lo que se pinta

**TF-AGC-06 — Profesionales del centro**: aparecen `$tsNorte`, `$tsNorte2`, `$auxNorte` y `$psiMulti`; no aparecen profesionales sin perfil horario en el centro en ese rango.

**TF-AGC-07 — Categorías de slots y citas**: cada slot y cita de la semana de prueba sale con su categoría (`libre`, `urgencias`, `cita`, `cita_atendida`, `incomparecencia`, `pendiente_cierre`).

**TF-AGC-08 — Anuladas solo con filtro**: la cancelada no aparece por defecto; con «Mostrar anuladas» aparece como `cita_anulada` y su slot sigue como `libre`.

**TF-AGC-09 — Eventos**: el evento interno se pinta una vez en la franja de `$tsNorte` (no como slots `bloqueado_evento` sueltos); la reunión dinamizadora con su franja real y dos bloques `desplazamiento`; un evento cancelado no aparece.

**TF-AGC-10 — Pausa**: el hueco entre las dos franjas de la jornada de un profesional sale como `pausa`.

**TF-AGC-11 — Profesional multicentro**: `$psiMulti` aparece el martes como `otro_centro` y la respuesta no contiene el nombre de `$ciamVallecas` **[negativo]**.

**TF-AGC-12 — Rango horario y fin de semana**: la rejilla va de la apertura a la hora de cierre del centro; sin horario de sábado, el sábado no aparece.

**TF-AGC-13 — Contador de libres**: en la vista de semana, la celda de `$tsNorte` el lunes muestra el número correcto de libres; una celda sin libres dice «Completo».

## Grupo C — Privacidad

**TF-AGC-14 — Nunca lo interno de la cita** **[negativo]**: la estructura del servicio y el HTML de las tres vistas y del detalle no contienen el motivo de ninguna solicitud, el nombre interno de ningún tipo ni datos de la intervención vinculada.

**TF-AGC-15 — Semana sin nombres**: la vista de semana del centro no contiene nombres de ciudadanos; la de día sí.

**TF-AGC-16 — Persona protegida** **[negativo]**: la cita de `$marta` se pinta como «Cita» y su detalle dice «Persona con protección especial», sin nombre, documento ni teléfono; reprogramar y cancelar siguen disponibles si `CitaPolicy` lo permite.

**TF-AGC-17 — Evento interno sin título ni ciudadanos (AC-2)** **[negativo]**: la respuesta contiene el tipo del evento y no «Coordinación caso Ana» ni el nombre de `$ana` ligado al evento.

**TF-AGC-18 — Ausencia sin motivo (AC-1)** **[negativo]**: `$tsNorte2` sale como «No disponible hasta» el viernes; la respuesta no contiene «baja» ni el tipo de excepción.

## Grupo D — Acciones

**TF-AGC-19 — Dar cita en un hueco**: `$ventanillaNorte` da cita a `$pedro` en un libre de `$tsNorte` → se crean solicitud (canal presencial) y cita confirmada; el slot pasa a `reservado`; queda el evento en `cita_eventos`.

**TF-AGC-20 — Tipo de cita compatible** **[negativo]**: en el panel solo se ofrecen tipos compatibles con el tipo de slot; forzar uno incompatible se rechaza en el servidor.

**TF-AGC-21 — Reserva de urgencias**: con urgencia ordinaria se rechaza **[negativo]**; con urgente se crea y se avisa al supervisor.

**TF-AGC-22 — Solicitud pendiente (RN-AC-07)**: `$ana` tiene una solicitud pendiente en la bandeja de `$cssNorte`; al darle cita se ofrece citar esa solicitud; al aceptarlo, la solicitud pasa a citada y no se crea otra.

**TF-AGC-23 — Modo de asignación**: cita para `$ana` con `$tsNorte` (su referencia) → `referencia`; con `$tsNorte2` → aviso de referencia y `profesional_concreto`.

**TF-AGC-24 — Reprogramar**: `$ventanillaNorte` mueve la cita futura de `$ana` a otro hueco → cita nueva enlazada (`cita_anterior_id`), la original `reprogramada`, su slot libre, a petición de quién registrado.

**TF-AGC-25 — Cancelar**: sin motivo → rechazado; con motivo → cancelada, slot libre; con la casilla marcada se abre una solicitud nueva enlazada.

**TF-AGC-26 — Las propias no (RN-05 bis)** **[negativo]**: `$auxNorte` ve su cita de `$pedro` sin reprogramar ni cancelar, y las peticiones directas al componente se rechazan; sí puede gestionar las de `$tsNorte`.

**TF-AGC-27 — Citas pasadas** **[negativo]**: la completada, la incomparecencia y la pendiente de cierre no ofrecen acciones y las peticiones directas se rechazan.

**TF-AGC-28 — Concurrencia (RN-AC-08)**: con el panel abierto sobre un libre, otra sesión lo ocupa; al confirmar → mensaje «Este hueco acaba de ocuparse…», sin segunda cita en el slot.

**TF-AGC-29 — Buscador de citas por ciudadano**: buscar a `$ana` devuelve sus próximas citas; la de `$cssNorte` con «Ver en la agenda» (abre el día con la cita seleccionada); una de `$ciamVallecas`, en lectura con centro y dirección.

## Grupo E — No funcionales

**TF-AGC-30 — Consultas acotadas**: cargar la semana del centro con 5 y con 20 profesionales hace el mismo número de consultas (sin N+1).

**TF-AGC-31 — Modo básico**: en un centro en modo `basico` (tipo genérico «Cita», sin urgencias) la pantalla carga, no muestra el filtro de tipo de slot y se puede dar cita.

**TF-AGC-32 — Auditoría (AC-5)**: pintar la rejilla no crea registros de acceso; abrir el detalle de una cita registra el acceso igual que la bandeja de citación.

## Tabla de estado

| Grupo | Tests | Estado |
|---|---|---|
| A — Acceso y ámbito | TF-AGC-01..05 | |
| B — Lo que se pinta | TF-AGC-06..13 | |
| C — Privacidad | TF-AGC-14..18 | |
| D — Acciones | TF-AGC-19..29 | |
| E — No funcionales | TF-AGC-30..32 | |
