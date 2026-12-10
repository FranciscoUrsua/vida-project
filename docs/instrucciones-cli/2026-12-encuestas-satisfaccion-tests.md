# Tests — Encuestas de satisfacción (TF-ENC-01 a TF-ENC-32)

**Diseño funcional:** `docs/modulo-encuestas-satisfaccion.md`.
**Instrucciones:** `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`.

**Convenciones:** PHPUnit con `#[Test]`, PostgreSQL (`vida_testing`). `Carbon::setTestNow('2026-12-15 10:42')` salvo que se indique otra fecha. **[negativo]** = debe fallar sin la protección; compruébalo quitándola. Las comprobaciones de permisos se hacen en el servicio **y** en la acción Livewire.

**Ubicación:**
- `Modules/Centro/tests/Feature/Encuestas/ActivacionTest`
- `Modules/Encuestas/tests/Feature/` — `VersionesTest`, `ImpresionTest`, `GrabacionTest`, `GestionRecogidaTest`, `AnonimatoTest`, `PermisosTest`
- `Modules/Analitica/tests/Feature/Encuestas/ExportacionTest`

## Datos

Parte de `CircuitoTestSetup` (verifica en el paso 0 qué existe y crea lo que falte):

- Tipo `ciam` con `usa_encuestas_satisfaccion = true`; tipo `css_general` con `false`.
- `$ciamVallecas` (tipo `ciam`) y `$ciamUsera` (tipo `ciam`); `$cssNorte` (tipo `css_general`).
- En `$ciamVallecas`: `$directoraVallecas` (supervisión del centro), `$psicologaVallecas` (`intervencion`), `$auxVallecas` (`consulta_basica`).
- En `$ciamUsera`: `$directoraUsera` (supervisión del centro).
- En `$cssNorte`: `$tsNorte` (`intervencion`).
- `$coordIgualdad`: supervisión de una UO superior de la que descienden `$ciamVallecas` y `$ciamUsera`, pero no `$cssNorte`.
- `$admin`: adm_sistema.
- `$prestacionAsesoria`: prestación del catálogo del tipo `ciam`. `$prestacionCss`: prestación solo del tipo `css_general`.
- `$tallerAutoestima`: actividad vigente de `$ciamVallecas`. `$tallerUsera`: actividad de `$ciamUsera`.
- Versión 1 publicada (seeder del paso 2.4).

---

## Grupo A — Activación

**TF-ENC-01 — Opción en el tipo:** `$admin` activa y desactiva `usa_encuestas_satisfaccion` en un tipo desde Filament. Por defecto, los tipos nuevos la tienen a `false`. En la configuración del centro aparece en solo lectura (no hay override en el centro) **[negativo]**.

**TF-ENC-02 — Sin opción, 403:** `$tsNorte` no ve el menú y las rutas de impresión y grabación responden 403 **[negativo]**.

**TF-ENC-03 — Desactivar no borra:** con folios y respuestas en `$ciamVallecas`, desactivar la opción en `ciam` → nada se borra; impresión y grabación responden 403; `$directoraVallecas` sigue viendo la gestión de la recogida con lo registrado.

## Grupo B — Versiones (Filament)

**TF-ENC-04 — Seeder:** la versión 1 está `publicada`, con las 8 preguntas de §3.2 en orden, códigos y tipos exactos; `recomienda` es `opcion_unica` con `si` / `no` / `no_lo_se`. Ejecutar el seeder dos veces no duplica nada.

**TF-ENC-05 — Borrador y publicación:** `$admin` copia la versión 1 como borrador, cambia el texto de `espera` y publica → versión 2 `publicada`, versión 1 `retirada`; nunca hay dos publicadas (comprobar también el índice en BD).

**TF-ENC-06 — Versión publicada inmutable** **[negativo]:** editar preguntas o borrar la versión 2 (publicada) o la 1 (retirada) → rechazado, en Filament y en el servicio. Un borrador sí se borra.

**TF-ENC-07 — Validaciones del borrador** **[negativo]:** código repetido en la versión, código que no es snake_case, `opcion_unica` sin opciones o publicar sin preguntas → rechazado.

**TF-ENC-08 — Aviso de ruptura de serie:** un borrador sin el código `utilidad` y con `trato` cambiado a `si_no` → al publicar se muestran los dos avisos; se puede publicar igualmente. Sin cambios de código, no hay aviso.

## Grupo C — Impresión y folios

**TF-ENC-09 — Imprimir:** `$auxVallecas` imprime 10 hojas con `$tallerAutoestima` → PDF de 10 páginas; 10 folios `pendiente` de `$ciamVallecas` con `periodo_impresion = 2026-12-01`, todos distintos; un registro en `encuesta_impresiones` (`$auxVallecas`, 10, `$tallerAutoestima`). La hoja muestra el nombre del centro y del taller, las 8 preguntas, NS/NC, la casilla de quién responde y el folio, y no contiene QR ni URL.

**TF-ENC-10 — Límites** **[negativo]:** imprimir 0 o 51 hojas → rechazado.

**TF-ENC-11 — Contexto del centro** **[negativo]:** imprimir con `$prestacionCss` o con `$tallerUsera` desde `$ciamVallecas`, o con prestación y actividad a la vez → rechazado.

**TF-ENC-12 — Código de folio:** el código tiene 8 caracteres de base32 Crockford y un carácter de control; la normalización acepta minúsculas, guiones, espacios y las confusiones `O→0` e `I/L→1`; un código con el carácter de control mal → «folio no válido». El folio no guarda versión, contexto, usuario ni marcas de tiempo (inspección de columnas).

## Grupo D — Grabación

**TF-ENC-13 — Papel completo:** `$auxVallecas` graba en papel un folio pendiente, responde «persona atendida», `$tallerAutoestima`, `global = 8`, `trato = 10`, … y `recomienda = si` → una respuesta con `periodo = 2026-12-01`, `canal = papel`, 8 ítems; folio `grabado` con `periodo_grabacion = 2026-12-01`; `encuesta_grabaciones_diarias` (`2026-12-15`, `$ciamVallecas`, `$auxVallecas`, `papel`) = 1.

**TF-ENC-14 — Preguntas vacías:** grabar solo `global` → los otros 7 ítems se guardan con `nsnc = true`.

**TF-ENC-15 — Entrevista:** `$psicologaVallecas` graba por entrevista sin folio → respuesta `canal = entrevista`; ningún folio cambia; recuento de `entrevista` = 1. Entrevista con folio → rechazado **[negativo]**.

**TF-ENC-16 — Folio reutilizado** **[negativo]:** grabar dos veces el mismo folio → la segunda se rechaza. Dos grabaciones simultáneas del mismo folio (dos transacciones) → solo una prospera.

**TF-ENC-17 — Folio de otro centro o anulado** **[negativo]:** grabar en `$ciamVallecas` un folio de `$ciamUsera`, un folio anulado o un código inexistente → rechazado.

**TF-ENC-18 — Valores fuera de rango** **[negativo]:** `global = 11`, `global = -1`, `recomienda = quizas` o valor y NS/NC a la vez → rechazado (servicio y checks de BD).

**TF-ENC-19 — Autorrelleno** **[negativo]:** grabar con `canal = autorrelleno` → rechazado en la v1.

**TF-ENC-20 — Confirmación:** en el componente Livewire, rellenar y pulsar **Continuar** muestra el resumen sin guardar nada; **Corregir** vuelve al formulario con los valores; **Confirmar y guardar** guarda una sola respuesta y deja el formulario limpio con el mismo canal. El mensaje final no contiene ningún identificador.

**TF-ENC-21 — Cambio de versión:** imprimir con la versión 1, publicar una versión 2 sin `espera` y con un código nuevo `limpieza`, grabar la hoja → la respuesta es de la versión 2; `limpieza` queda NS/NC; no se guarda nada de `espera`.

## Grupo E — Gestión de la recogida

**TF-ENC-22 — Resumen:** con 20 folios impresos en noviembre (`setTestNow` en noviembre), 12 grabados en noviembre, 3 en diciembre, 2 anulados y 5 entrevistas en diciembre → la tabla muestra, por mes, impresos 20 / 0, grabados 12 / 3, pendientes 3, anulados 2 y encuestas por canal (papel 12 / 3, entrevista 0 / 5); el detalle por profesional de diciembre cuadra con `encuesta_grabaciones_diarias` y `encuesta_impresiones`. El servicio no lee `encuesta_respuestas` (comprobar con el registro de consultas).

**TF-ENC-23 — Anular folio:** `$directoraVallecas` anula un folio pendiente con motivo → `anulado`, con motivo y quién; queda registrado. Sin motivo, un folio `grabado` o por `$auxVallecas` → rechazado **[negativo]**.

## Grupo F — Anonimato

**TF-ENC-24 — Sin marcas de tiempo ni usuario:** las tablas `encuesta_respuestas` y `encuesta_respuesta_items` no tienen columnas de fecha y hora, de usuario, de persona, de cita ni de folio (inspección del esquema). `periodo` siempre es el día 1 del mes.

**TF-ENC-25 — Identificador aleatorio:** 50 respuestas grabadas en serie tienen UUID v4 y su orden por `id` no coincide con el orden de grabación (comprobar versión del UUID y que no son monótonos).

**TF-ENC-26 — Fuera de auditoría y versiones** **[negativo]:** grabar una respuesta no crea ninguna fila en las tablas de auditoría ni de `versiones` que referencie `encuesta_respuestas`, sus ítems o el cambio del folio a `grabado`. Quitar la exclusión hace fallar el test.

**TF-ENC-27 — Ni en logs ni en la respuesta HTTP:** grabar con el log de la aplicación en modo captura → ninguna línea contiene el id de la respuesta ni los valores grabados; la respuesta HTTP de la acción Livewire no contiene el id.

**TF-ENC-28 — Inmutable** **[negativo]:** `update()` o `delete()` sobre `RespuestaEncuesta` o un ítem lanza excepción. No hay rutas ni recurso Filament que listen o muestren respuestas (comprobar el registro de rutas y de recursos).

## Grupo G — Exportación

**TF-ENC-29 — Respuestas e ítems:** la exportación contiene las respuestas con versión, centro, canal, quién responde, contexto y periodo, y los ítems con `codigo`; ninguna columna de usuario, persona, folio ni fecha y hora; filas ordenadas por centro, periodo e id.

**TF-ENC-30 — Umbral:** en `$ciamVallecas`, diciembre, 6 respuestas con `$tallerAutoestima` y 2 con `$prestacionAsesoria` → las 6 se exportan con el taller; las 2 con contexto nulo. Con `encuestas.umbral_minimo = 2`, las 2 conservan la prestación.

**TF-ENC-31 — Folios y versiones:** `encuestas_folios_mensual` contiene los recuentos de TF-ENC-22 sin códigos de folio; se exportan versiones y preguntas; no se exportan `encuesta_grabaciones_diarias` ni `encuesta_impresiones` **[negativo]**.

## Grupo H — Permisos

**TF-ENC-32 — Matriz de permisos:**
- `$directoraVallecas`, `$psicologaVallecas` y `$auxVallecas` imprimen y graban en `$ciamVallecas`; ninguno puede hacerlo en `$ciamUsera` (no adscritos) **[negativo]**.
- `$coordIgualdad` ve la gestión de `$ciamVallecas` y `$ciamUsera` en lectura; no ve `$cssNorte`, no imprime, no graba y no anula folios **[negativo]**.
- `$directoraUsera` no ve la gestión de `$ciamVallecas` ni anula sus folios **[negativo]**.
- Solo `$admin` gestiona versiones y la opción del tipo de centro **[negativo]**.
- Las acciones Livewire de imprimir, grabar y anular rechazan en el servidor a quien no tiene permiso aunque se invoquen directamente.

---

## Tabla de estado

| Grupo | Tests | Estado |
|---|---|---|
| A — Activación | TF-ENC-01..03 | |
| B — Versiones | TF-ENC-04..08 | |
| C — Impresión y folios | TF-ENC-09..12 | |
| D — Grabación | TF-ENC-13..21 | |
| E — Gestión de la recogida | TF-ENC-22..23 | |
| F — Anonimato | TF-ENC-24..28 | |
| G — Exportación | TF-ENC-29..31 | |
| H — Permisos | TF-ENC-32 | |
