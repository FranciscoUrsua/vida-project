# Instrucciones CLI — Páginas grandes, fase 3: RelacionesPersona y UnidadConvivenciaPanel

**Origen:** `docs/instrucciones-cli/grok/2026-11-paginas-grandes.md` (fase 3) y el análisis (relaciones y unidad de convivencia).
**Estado:** ejecutable cuando la fase 2 esté cerrada en `master`.
**Tests:** TF-PG-15 a TF-PG-28. Regresión obligatoria: `tests/Feature/Ciudadania/RelacionesCiudadanoTest.php`, `PersonasRelacionadasProtegidasTest.php`, `FichaCiudadanoPageTest.php`, `CiudadanoPageTest.php`, `PlanPageTest.php`, `NavegacionTest.php`, `ConsultasExpedienteTest.php`.

Lee primero el índice, `docs/modulo-ciudadania.md` y las lecturas previas. Si el código contradice este encargo, **detente y pregunta**.

## Objetivo

Sacar de las tres páginas el bloque de relaciones entre personas y el de unidad de convivencia, que hoy se copian (lectura en plan y ficha, lectura + escritura en la HS; escritura de relaciones en la ficha y un modal de solo lectura en la HS). Cada bloque queda en un componente de Ciudadanía. Las escrituras van a un servicio. El padre no vuelve a pintar toda la pantalla por un `wire:model.live` del buscador de convivientes o de relacionadas.

## Dónde viven

- Componentes y vistas: `Modules\Ciudadania` (Livewire ya registrado como `ciudadania.*` en `CiudadaniaServiceProvider`). Nombres sugeridos: `RelacionesPersona` y `UnidadConvivenciaPanel`.
- Escrituras de relaciones: un `RelacionCiudadanoService` (o el nombre que ya exista en el módulo; no inventes un segundo servicio si hay uno).
- Escrituras de UC: el servicio de unidad de convivencia que ya use `CiudadanoPage` (`crearUc`, alta/baja/verificar miembro). Si no hay servicio y la página escribe en el modelo, créalo en esta fase y mueve ahí `abrirModalUc` / `confirmarAnadirMiembro` / `confirmarBajaMiembro` / `verificarMiembro` / `crearUc` (L760–L884 de `CiudadanoPage` en `8fce6268`).

## 1. `RelacionesPersona`

**Ficha (escritura):** mover desde `FichaCiudadanoPage` los computed `relacionesActivas()` (L712), `relacionesHistoricas()` (L730), `personasRelacionadas()` (L751), `relacionResultadosBusqueda()` (L774), el alta `guardarRelacion()` (L1037, ~69 líneas) y el cierre `cerrarRelacion()` (L1116), más el estado del modal/buscador. El hijo pinta el listado, el histórico y el formulario. El padre se queda con un tag `<livewire:ciudadania.relaciones-persona …>`.

**Historia Social (lectura + modal):** hoy `personasRelacionadas()` en `CiudadanoPage` (L659) alimenta un bloque de solo lectura y un modal. El mismo componente acepta un modo `soloLectura` (o una prop `editable={false}`): lista y, si aplica, el modal informativo, **sin** alta ni cierre. No mantengas un segundo Blade.

**Plan:** si el plan muestra relaciones, usa el mismo hijo en solo lectura. Si no las muestra, no las añadas.

Reglas (PG-4 y análisis):

- Toda carga de relacionadas bypassea `AmbitoUoScope` **y** pasa por `PresentacionPersona`. Cero `Ciudadano::` en las vistas del hijo.
- Un colectivo protegido que la policy no deja ver se muestra como «Persona con protección especial», sin enlace ni datos identificativos. Los tests de `PersonasRelacionadasProtegidasTest` no se relajan.
- Búsqueda para alta: no devolver (o devolver ya enmascaradas) personas que el usuario no puede ver. [negativo]
- Autorización en cada escritura (`authorize` / `Gate` del ability que ya use la ficha). RN-15 no aplica a un alta de relación si hoy no se exigía; no inventes una regla nueva. Si el código actual exige centro para actuar, respétalo.
- PG-3: el hijo no registra otra lectura de expediente. Carga con `registrar: false` o recibe el `Ciudadano` ya autorizado.
- Tras un alta o un cierre, emitir un evento (`relaciones-cambiadas`) para que el padre refresque lo que dependa (por ejemplo, miembros de UC si se derivan). El padre no vuelve a llamar a `AccesoExpediente` con `registrar: true`.

Helper de la ficha `relacionVisible()` (L1429): viaja con el hijo o se sustituye por `PresentacionPersona`. No dejes una copia muerta en el padre.

## 2. `UnidadConvivenciaPanel`

**Historia Social (escritura):** mover `ucVigente()` (L530), `ucMiembrosActivos()` (L548), `ucResultadosBusqueda()` (L566), `ciudadanoSeleccionadoUc()` (L436), el estado del modal y los métodos de alta/baja/verificar/crear (L760–L884). El buscador con `wire:model.live` vive **dentro** del hijo, no en `CiudadanoPage`.

**Plan (solo lectura):** `PlanPage::ucVigente()` (L316) y `miembrosUc()` (L330) salen al mismo componente en modo `soloLectura`. El plan no gestiona alta/baja.

**Ficha (solo lectura):** `FichaCiudadanoPage::ucVigente()` (L568) y `ucMiembros()` (L580) igual. No añadas gestión de UC en la ficha si hoy no la tiene.

Mismos principios que relaciones: `PresentacionPersona`, sin Eloquent en la vista, PG-3, evento `uc-cambiada` tras una mutación, `wire:key` estable. El computed `ciudadanoSeleccionadoUc()` **no** vuelve a ser un `Ciudadano::find` en Blade (regresión de la fase 6 de LHF / TF-PG-03).

Modo lectura de la página (profesional sin centro de actuación): el panel de la HS no ofrece crear UC ni alta/baja. Respeta `exigirActuacion` / RN-15 como ahora (`CiudadanoPage::exigirActuacion`, L1126).

## Fuera de alcance de esta fase

- Resumen de persona (fase 4), herramientas y timeline de la HS (fase 5), secciones del plan (fase 6).
- Atención de la ficha (`abrirModalAtencion` / `guardarAtencion`, L1307–L1337): sale en la fase 5 o en un seguimiento si el análisis la agrupa con herramientas; **en esta fase no se toca**, aunque esté en `FichaCiudadanoPage`.
- Rediseñar el modelo de `Relacion` o de `UnidadConvivencia`.
- Memorizar `AmbitoUsuario` / `CentroDeUsuario`.

## Al terminar

Cierre común del índice. La ficha, la HS y el plan deben haber perdido las propiedades y métodos movidos (no dejes delegadores vacíos ni computed huérfanos). Commits sugeridos:

- `refactor(ciudadania): componente RelacionesPersona y servicio de altas y cierres`
- `refactor(ciudadania): UnidadConvivenciaPanel compartido por HS, ficha y plan`

Si es más claro un solo commit que cubra ambos (comparten PresentacionPersona y los tests de la ficha), es aceptable: `refactor(ciudadania): extraer relaciones y unidad de convivencia de las páginas grandes`.

---

## Tests de esta fase

Reutiliza y **adapta** `RelacionesCiudadanoTest` y `PersonasRelacionadasProtegidasTest` al hijo; no los abandones ni los copies en paralelo para siempre. Los negativos de colectivos protegidos son bloqueantes.

| Id | Qué comprueba | Tipo |
|---|---|---|
| TF-PG-15 | En la ficha, alta de una relación visible: queda en activas, autorizada, sin Eloquent en la vista. | [positivo] |
| TF-PG-16 | Cierre de esa relación: pasa a históricas, deja de estar activa. | [positivo] |
| TF-PG-17 | Una persona de colectivo protegido que la policy no deja ver aparece como «Persona con protección especial», sin enlace ni identificadores. | [negativo] |
| TF-PG-18 | La búsqueda para alta no devuelve (o devuelve enmascarada) a esa persona. | [negativo] |
| TF-PG-19 | Un usuario sin permiso no crea ni cierra relaciones (403 / AuthorizationException). | [negativo] |
| TF-PG-20 | La HS muestra el mismo listado en solo lectura (mismo componente). No ofrece alta ni cierre. | [positivo] |
| TF-PG-21 | Crear UC y añadir un miembro desde la HS, vía servicio. El buscador no está en el padre. | [positivo] |
| TF-PG-22 | Baja y verificación de miembro se comportan como ahora. | [positivo] |
| TF-PG-23 | Un conviviente protegido se muestra enmascarado. La búsqueda de miembros respeta la policy. | [negativo] |
| TF-PG-24 | En modo lectura (sin centro de actuación) la HS no ofrece crear UC ni alta/baja. | [negativo] |
| TF-PG-25 | Plan y ficha muestran la UC vigente y los miembros en solo lectura, con el mismo componente. | [positivo] |
| TF-PG-26 | Tras un cambio (relación o UC), el evento refresca al padre **y** no se registra una segunda lectura de expediente (PG-3). | [negativo de auditoría] |
| TF-PG-27 | Las vistas de los tres padres y de los dos hijos no contienen `Ciudadano::`. | [positivo] |
| TF-PG-28 | `ConsultasExpedienteTest` sigue bajo techo. Un `wire:model.live` del buscador del hijo no dispara las consultas del resto de la página al nivel que hoy dispara el padre (el techo no sube; si puedes, afirma que el padre no re-ejecuta `apuntesHS` / `documentoVigente` en esa petición — solo si es medible sin fragilidad). | [positivo, techo] |
