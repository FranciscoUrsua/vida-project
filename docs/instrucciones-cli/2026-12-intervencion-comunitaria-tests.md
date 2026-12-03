# Tests — Intervención comunitaria (TF-COM-01 a TF-COM-52)

**Diseño funcional:** `docs/modulo-intervencion-comunitaria.md`.
**Instrucciones:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`.

**Convenciones:** PHPUnit con `#[Test]`, PostgreSQL (`vida_testing`). `Carbon::setTestNow('2026-12-14 09:00')` (lunes). **[negativo]** = debe fallar sin la protección; compruébalo quitándola. Las comprobaciones de permisos se hacen en el servicio **y** en la acción Livewire.

**Ubicación:**
- `Modules/Agenda/tests/Feature/Dinamizadora/` — `FranjaBloqueoTest`, `RegresionEventosTest`
- `Modules/Centro/tests/Feature/Comunitaria/ActivacionTest`
- `Modules/Comunitaria/tests/Feature/` — `DirectorioTest`, `ContactosTest`, `VinculosTest`, `ReunionesTest`, `ActividadesTest`, `VisibilidadTest`, `PermisosTest`

## Datos

Parte de `CircuitoTestSetup` (verifica en el paso 0 qué existe y crea lo que falte):

- Tipo `ciam` con `intervencion_comunitaria = true`; tipo `css_general` con `false`.
- `$ciamVallecas` (tipo `ciam`, desplazamiento por defecto 30 / 30) y `$cssNorte` (tipo `css_general`).
- En `$ciamVallecas`: `$directoraVallecas` (supervisión del centro), `$psicologaVallecas` y `$abogadaVallecas` (`intervencion`), `$auxVallecas` (`consulta_basica`). Todos con perfil horario y slots `disponible` el 15 y el 16 de diciembre de 9:00 a 14:00 (slots de 30 min).
- En `$cssNorte`: `$tsNorte` (`intervencion`) y `$supNorte` (supervisión del centro).
- `$coordIgualdad`: supervisión de una UO superior de la que desciende `$ciamVallecas`, pero no `$cssNorte`.
- `$cita1030`: cita confirmada de `$psicologaVallecas` el 15 de diciembre a las 10:30.
- Directorio: `$mesaIgualdad` (espacio, contacto de referencia `$contactoMesa`), `$centroSalud` (entidad, NIF `Q2800000A`, contactos `$contactoSalud1` (referencia) y `$contactoSalud2`), con dirección «C/ Ejemplo 1».
- `$vinculoMesa` y `$vinculoSalud`: vínculos activos de `$ciamVallecas`; `$vinculoSalud` con desplazamiento propio 20 / 25.

---

## Grupo A — Activación del módulo

**TF-COM-01 — Valor heredado del tipo:** `$ciamVallecas` tiene el módulo activo (heredado) y `$cssNorte` inactivo; la configuración del centro muestra «Heredado del tipo».

**TF-COM-02 — El supervisor lo cambia:** `$supNorte` activa el módulo en `$cssNorte` → «Personalizado», activo. «Volver al valor del tipo» lo deja heredado e inactivo. `$tsNorte` no puede cambiarlo **[negativo]**.

**TF-COM-03 — Sin módulo, 403:** con el módulo inactivo en `$cssNorte`, `$tsNorte` no ve el menú y las rutas del módulo responden 403 **[negativo]**. El calendario no ofrece el filtro ni «Nueva reunión comunitaria».

**TF-COM-04 — Desactivar no borra:** `$directoraVallecas` desactiva el módulo con reuniones futuras → siguen existiendo y bloqueando agenda; se ven en el calendario sin poder editarse. Al reactivarlo, todo vuelve a estar accesible.

## Grupo B — Directorio y contactos

**TF-COM-05 — Alta con contacto:** `$psicologaVallecas` da de alta una entidad con un contacto → entidad activa; el contacto es la referencia.

**TF-COM-06 — Alta sin contacto** **[negativo]:** dar de alta un espacio o una entidad sin contacto → rechazado.

**TF-COM-07 — Contacto sin teléfono ni correo** **[negativo]:** → rechazado.

**TF-COM-08 — Duplicados:** dar de alta «Centro de Salud» con NIF `q-2800000a` → el sistema muestra `$centroSalud` como posible duplicado (NIF normalizado); se puede guardar igualmente. Con un nombre parecido («centro de salud») también aparece.

**TF-COM-09 — `consulta_basica` edita el directorio:** `$auxVallecas` da de alta una entidad, edita `$centroSalud` y añade un contacto.

**TF-COM-10 — Otro centro sin módulo no edita** **[negativo]:** `$tsNorte` (módulo inactivo en su centro) intenta editar `$centroSalud` → rechazado.

**TF-COM-11 — Cambio de referencia:** marcar `$contactoSalud2` como referencia desmarca `$contactoSalud1`; nunca hay dos referencias activas (comprobar también el índice en BD).

**TF-COM-12 — Último contacto** **[negativo]:** dar de baja `$contactoMesa` (único activo) → rechazado. Dar de baja `$contactoSalud1` (referencia) sin elegir nueva referencia → rechazado; eligiendo `$contactoSalud2` → aceptado, con motivo, sin borrarse.

**TF-COM-13 — Baja de espacio o entidad:** solo el adm. sistema da de baja `$centroSalud`; `$directoraVallecas` no **[negativo]**. La entidad de baja no admite vínculos nuevos.

## Grupo C — Vínculos

**TF-COM-14 — Crear vínculo:** `$directoraVallecas` vincula `$ciamVallecas` con una entidad nueva → vínculo activo. `$psicologaVallecas` no puede **[negativo]**.

**TF-COM-15 — Vínculo duplicado** **[negativo]:** un segundo vínculo activo de `$ciamVallecas` con `$centroSalud` → rechazado. Tras dar de baja el primero, se puede crear otro.

**TF-COM-16 — Rol solo en espacios:** `rol_centro` se acepta en `$vinculoMesa` y se rechaza en un vínculo con entidad.

**TF-COM-17 — Baja con reuniones futuras** **[negativo]:** dar de baja `$vinculoSalud` con una reunión programada el 16 → rechazado, con la reunión listada. Cancelada la reunión, la baja se acepta.

## Grupo D — Reuniones y agenda

**TF-COM-18 — Reunión en el centro con dos profesionales:** `$directoraVallecas` programa con `$vinculoMesa` el 15 de 12:00 a 13:00, en el centro, con `$psicologaVallecas` y `$abogadaVallecas` → `EventoAgenda` `dinamizadora`, `programado`; los slots de 12:00 a 13:00 de **las dos** pasan a `bloqueado_evento`; desplazamiento 0; ambas reciben aviso.

**TF-COM-19 — Externa con desplazamiento del centro:** con `$vinculoMesa` (sin desplazamiento propio), externa, 15 de 11:00 a 12:00 → desplazamiento 30 / 30; bloqueados de 10:30 a 12:30. La ubicación por defecto es la dirección del espacio.

**TF-COM-20 — Desplazamiento del vínculo:** con `$vinculoSalud`, externa, 16 de 10:00 a 11:00 → desplazamiento 20 / 25; bloqueo de 9:40 a 11:25 (los slots que solapan: 9:30–11:30).

**TF-COM-21 — Desplazamiento editado:** el supervisor pone 0 / 45 en una externa → se usa 0 / 45.

**TF-COM-22 — En línea sin desplazamiento** **[negativo]:** una reunión en línea con desplazamiento 30 → se guarda con 0 / 0 o se rechaza (validación de modelo); nunca bloquea fuera de la hora de la reunión.

**TF-COM-23 — Citas afectadas:** la reunión externa de TF-COM-19 con `$psicologaVallecas` → la previsualización y el resultado listan `$cita1030` para ella; la cita sigue `confirmada` y su slot `reservado`; los demás slots de la franja se bloquean.

**TF-COM-24 — Solo supervisión programa** **[negativo]:** `$psicologaVallecas` y `$auxVallecas` intentan programar una reunión → rechazado.

**TF-COM-25 — Convocados del centro** **[negativo]:** convocar a `$tsNorte` en una reunión de `$ciamVallecas` → rechazado. Sin profesionales → rechazado.

**TF-COM-26 — Modificar:** mover la reunión de TF-COM-18 a las 13:00–14:00 y quitar a `$abogadaVallecas` → los slots de 12:00–13:00 vuelven a `disponible`; los de 13:00–14:00 de `$psicologaVallecas` se bloquean; los de `$abogadaVallecas` quedan libres; avisos a quien sale y a quien sigue.

**TF-COM-27 — Liberación con solape** **[negativo]:** `$psicologaVallecas` tiene un evento interno de 12:00 a 12:30 y la reunión de 12:00 a 13:00. Cancelar la reunión libera 12:30–13:00 pero **no** 12:00–12:30.

**TF-COM-28 — Cancelar:** sin motivo → rechazado; con motivo → evento `cancelado`, slots liberados (también los del desplazamiento), aviso a los convocados; el evento no se pinta en el calendario.

**TF-COM-29 — Cierre por un convocado:** el 15 a las 13:30 (`setTestNow`), `$abogadaVallecas` (convocada) cierra la reunión con notas, acuerdos y `$contactoMesa` como asistente → `celebrado`, con quién y cuándo. Puede corregir los acuerdos después (queda auditado). `$auxVallecas` (no convocada) no puede **[negativo]**. Una reunión futura no se puede cerrar **[negativo]**.

**TF-COM-30 — Sin ciudadanos** **[negativo]:** referenciar un ciudadano en un evento `dinamizadora` (servicio y modelo) → rechazado.

**TF-COM-49 — Objetivos y orden del día al programar** (1 dic, `DS-2026-12-01-19`): `$directoraVallecas` programa con `$vinculoMesa` una reunión con objetivos y orden del día → quedan guardados y el acta vacía; sin ellos, ambos campos quedan vacíos.

**TF-COM-50 — Cambiar objetivos y orden del día** **[negativo]:** mientras la reunión está programada, la supervisión los cambia (y vaciar el orden del día lo deja vacío); modificar solo la hora, sin preparación, no los toca. Una convocada que no es supervisión intenta cambiarlos → rechazado; con la reunión ya celebrada → rechazado y el contenido no cambia.

**TF-COM-51 — Acta al cerrar y corregir** **[negativo]:** quien no está convocado (`$auxVallecas`) intenta cerrar con acta → rechazado y el acta sigue vacía. Una convocada cierra con acta → guardada; corrige el cierre → el acta cambia, los acuerdos se conservan y la corrección queda versionada.

**TF-COM-52 — Pantalla de la reunión:** la supervisión escribe objetivos y orden del día en `ReunionPage` y se guardan; la convocada los ve y escribe el acta al cerrar; la auxiliar ve los tres textos sin formulario de cierre (`id="cierre-acta"` ausente).

## Grupo E — Actividades comunitarias

**TF-COM-31 — Crear acordada:** `$directoraVallecas` crea desde la reunión celebrada una actividad de sensibilización, temática igualdad, público «población general», organizada con `$vinculoMesa` y `$vinculoSalud` → `acordada`, `reunion_origen_id` enlazado, sin eventos de agenda.

**TF-COM-32 — Validaciones** **[negativo]:** sin público objetivo, sin vínculo o con un vínculo de otro centro → rechazado.

**TF-COM-33 — Primera sesión:** añadir una sesión el 16 de 10:00 a 12:00, externa, con `$psicologaVallecas` y `$abogadaVallecas` → actividad `programada`; evento `dinamizadora` de tipo `sesion_actividad`; slots de ambas bloqueados con desplazamiento.

**TF-COM-34 — Sesión propone profesionales:** la segunda sesión propone por defecto los de la primera.

**TF-COM-35 — Recuento:** `$psicologaVallecas` cierra la sesión con 4 hombres, 11 mujeres y 1 otro / no consta → `realizada`, total 16; evento `celebrado`. Sin alguna de las tres cifras o con negativos → rechazado **[negativo]**. Las tres a 0 → aceptado.

**TF-COM-36 — Totales de la actividad:** con dos sesiones realizadas (16 y 9 asistentes) y una cancelada → `asistentes()` suma solo las realizadas por casilla; `duracionTotalMinutos()` excluye la cancelada.

**TF-COM-37 — Marcar realizada:** con una sesión aún programada → rechazado **[negativo]**; sin pendientes y con al menos una realizada → `realizada`, con valoración opcional.

**TF-COM-38 — Cancelar actividad:** cancela las sesiones programadas, libera su agenda y avisa a sus profesionales; las realizadas no cambian.

**TF-COM-39 — Borrar:** una actividad `acordada` sin sesiones se borra; una con sesiones no **[negativo]**. Cancelar la única sesión no cancelada devuelve la actividad a `acordada`.

## Grupo F — Visibilidad y permisos

**TF-COM-40 — Todo el centro lo ve:** `$auxVallecas` ve la portada, los vínculos, las reuniones con notas y acuerdos, las actividades y el contacto de referencia de `$centroSalud`.

**TF-COM-41 — Otros centros, solo el directorio:** con el módulo activo en `$cssNorte`, `$tsNorte` ve `$centroSalud` y sus contactos, pero no la sección *Mi centro* de `$ciamVallecas`, ni sus reuniones ni actividades (vista, listado y acceso directo por id) **[negativo]**.

**TF-COM-42 — UO superior:** `$coordIgualdad` ve los vínculos, reuniones (con notas), actividades y la agenda dinamizadora de `$ciamVallecas`, y el listado por periodo; no ve nada de `$cssNorte` **[negativo]**; no puede programar, cerrar ni cancelar **[negativo]**.

**TF-COM-43 — Listado de UO superior:** el listado del periodo 14–20 de diciembre muestra las reuniones y sesiones de `$ciamVallecas` con profesionales, horas (reunión y desplazamiento aparte) y asistentes; no incluye las canceladas.

**TF-COM-44 — Vínculos solo del supervisor** **[negativo]:** `$psicologaVallecas` y `$auxVallecas` intentan crear, editar o dar de baja un vínculo → rechazado.

**TF-COM-45 — Configuración solo del propio centro** **[negativo]:** `$supNorte` intenta cambiar el módulo o los desplazamientos de `$ciamVallecas` → rechazado.

**TF-COM-46 — Acciones Livewire:** las acciones de programar, cancelar, cerrar y crear vínculo rechazan en el servidor a quien no tiene permiso aunque se invoquen directamente (sin botón visible).

## Grupo G — Agenda: regresión y calendario

**TF-COM-47 — Eventos internos sin cambios:** tras la migración, todos los eventos existentes son `interna` y `programado`, con desplazamiento 0; crear, convocar y bloquear un evento interno da el mismo resultado que antes (PF-08.1 a PF-08.4 de `modulo-agenda.md` siguen en verde).

**TF-COM-48 — Calendario:** en la semana del 14, el calendario de `$psicologaVallecas` muestra la reunión externa con la etiqueta «Desplazamiento» delante y detrás, el filtro «Agenda dinamizadora» la oculta y la muestra, y el total de horas separa reunión y desplazamiento (p. ej. 1 h + 1 h en TF-COM-19). El evento interno no entra en el total.

---

## Tabla de estado

| Grupo | Tests | Estado |
|---|---|---|
| A — Activación | TF-COM-01..04 | |
| B — Directorio y contactos | TF-COM-05..13 | |
| C — Vínculos | TF-COM-14..17 | |
| D — Reuniones y agenda | TF-COM-18..30 y 49..52 | |
| E — Actividades | TF-COM-31..39 | |
| F — Visibilidad y permisos | TF-COM-40..46 | |
| G — Regresión y calendario | TF-COM-47..48 | |
