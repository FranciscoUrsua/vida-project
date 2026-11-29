# Análisis de páginas Livewire grandes — PlanPage, CiudadanoPage y FichaCiudadanoPage

Fecha: 2026-11-29 (Europe/Madrid).  
Repositorio: `FranciscoUrsua/vida-project`, rama `master`.  
Medido sobre el commit `b92c5c2c`. Un commit posterior de calidad (`a4275cab`) añade unas pocas líneas de PHPDoc en las tres páginas; los tamaños y las conclusiones no cambian.

Responde a si el tamaño de `PlanPage`, `CiudadanoPage` y `FichaCiudadanoPage` se debe a lógica común extraíble, y propone un orden de extracción sin tocar código en este documento.

**Lectura honesta de partida.** Las tres clases son grandes porque son *pantallas de trabajo* que componen muchos bloques, no porque sean un único procedimiento incomprensible. `FichaCiudadanoPage` ya delega bastante en hijos Livewire. `PlanPage` es, en lo esencial, el editor de un solo documento (el plan) con secciones. `CiudadanoPage` es el banco de trabajo de la Historia Social. Extraer tiene sentido donde hay repetición, un recorte de render (`wire:model.live` que repinta todo, ya en el BACKLOG 3.1) o un bloque autocontenido con su propia policy. No conviene trocear solo para bajar de 400 líneas si eso dispersa la autorización o la auditoría de lecturas.

Tamaños actuales (PHP / métodos / props / vista Blade):

| Página | PHP | Métodos | Props | Blade |
|---|---:|---:|---:|---:|
| `Modules\Intervencion\Http\Livewire\PlanPage` | 1 866 | 75 | 86 | 1 384 (`plan-page.blade.php`) |
| `Modules\Intervencion\Http\Livewire\CiudadanoPage` | 1 666 | 77 | 95 | 1 276 (`ciudadano-page.blade.php`) |
| `Modules\Ciudadania\Http\Livewire\FichaCiudadanoPage` | 1 434 | 59 | 90 | 911 (`ficha-ciudadano-page.blade.php`) |

Ninguna usa un trait de dominio propio salvo `CiudadanoPage`, que ya incorpora `FormularioSolicitudCita`. Las tres usan `AccesoExpediente` (apertura auditada en `mount`, reautorización con `registrar: false` en computeds) y `PresentacionPersona` para no filtrar datos de colectivos protegidos.

---

## 1. Responsabilidades reales por página

### 1.1 PlanPage — editor del plan de intervención

Punto de entrada: un `PlanDeIntervencion` existente o el modo creación (`?historia=` / `?uc=`). Autoriza con `AccesoExpediente::historia()` y `authorize('view'|'update', $plan)`. Ya incrusta hijos: `prestaciones.solicitar-prestacion`, `intervencion.prescribir-recurso-modal`, `intervencion.derivaciones-plan`, `intervencion.encargos-profesionales`, `documentos.piso-firmado-upload`, `documentos.informes-historial`.

| Grupo | Qué hace | PHP aprox. | Métodos / props representativos | Blade aprox. |
|---|---|---:|---|---:|
| Arranque, autorización y ciclo de vida del plan | `mount`, crear borrador al elegir tipo, asignar tipo, guardar, activar, cerrar | 180 | `mount`, `updatedTipoPlanId`, `crearNuevoPlan`, `asignarTipoPlan`, `guardarPlan`, `activarPlan`, `abrirModalCierre`, `confirmarCierrePlan`, `exigirEdicion`, `puedeEditar`, `puedeActivarse` | 80 (selector de tipo, botón principal, cierre) |
| Cabecera de la persona y UC (solo lectura) | Nombre, nacimiento, documento, domicilio, contacto, badges de convivientes | 80 | `ciudadano`, `ucVigente`, `miembrosUc` | 60 (`#ps-datos`) |
| Diagnóstico y drawer de fichas | Síntesis, vincular/quitar fichas del historial, filtros del drawer | 160 | `fichasDiagnostico`, `fichasHistorial`, `abrirDrawer`, `aplicarSeleccionFichas`, `_aplicarFichas`, `eliminarFichaDiagnostico`, `guardarDiagnostico` | 110 + ~50 del modal drawer |
| Objetivos (altas, catálogo, edición, indicadores, derivaciones/prestaciones por objetivo) | El bloque más denso y con más modales | 280 | `objetivosGenerales`, `objetivosCatalogo`, `guardarObjetivosDesdeCatalogo`, `guardarObjetivo`, `abrirEditarObjetivo`, `eliminarObjetivo`, `guardarValoracionIndicador`, `derivacionesPorObjetivo`, `prestacionesPorObjetivo` | 180 de sección + ~150 de modales |
| Compromisos del Ayuntamiento y del ciudadano | Altas, edición y bajas de actuaciones/compromisos | 180 | `actuacionesAyuntamiento`, `guardarActuacionAyto`, `abrirEditarActuacionAyto`, `eliminarActuacionAyto`, análogos de compromiso ciudadano | 100 + ~120 de modales |
| Participantes | Añadir profesional al plan | 50 | `participantes`, `usuariosProfesionales`, `abrirModalParticipante`, `guardarParticipante` | 40 + modal |
| Seguimiento y firmas | Periodicidad, marcas de firma, fecha presencial, PDF | 120 | `guardarSeguimiento`, `marcarFirmaProfesional`, `marcarFirmaCiudadano`, `guardarFechaFirma`, `planFirmado`, `generarPdf` | 130 |
| Protocolo «plan firmado / activo ⇒ pedir motivo» | Cola una acción y la ejecuta tras el modal | 80 | `encolarAccion`, `confirmarCambioConMotivo`, `cancelarCambio`, `modalMotivo*` | 40 |
| Catálogos y computeds de apoyo | Tipos de plan, prestaciones, usuarios, nombre corto, origen de derivación | 120 | `tiposPlanes`, `prestacionesCatalogo`, `planNombreCorto`, `origenDerivacion`, `refrescarDerivaciones` | — |
| Composición de hijos ya extraídos | Prestaciones, prescripción, derivaciones, encargos, PISO, informes | poco PHP | solo `@livewire` / `<livewire>` | ~40 |

`PlanDeIntervencionService` hoy solo cubre `crear` / `actualizar` / `eliminar`. Varias escrituras (pivote de fichas, objetivos, compromisos, firmas) viven en la propia página, a veces con métodos `_…Directo()`.

### 1.2 CiudadanoPage — banco de trabajo de la Historia Social

Pivota sobre `HistoriaSocial` (binding sin scope + `AccesoExpediente::historia()` en `mount`). Trait `FormularioSolicitudCita`. Hijos ya extraídos: `solicitar-prestacion` (dos instancias), `encargos-profesionales`, `documentos.informes-historial`, `intervencion.detalle-acceso-drawer`, `intervencion.prescribir-recurso-modal`. Valoración y escala *parcialmente* viven en `RegistrarValoracionPage` / `RegistrarEscalaPage` (con el trait `FormularioValoracion` que esta página **no** usa); la HS aún guarda el resultado (`guardarValoracion`, `guardarEscala`).

| Grupo | Qué hace | PHP aprox. | Métodos / props | Blade aprox. |
|---|---|---:|---|---:|
| Arranque, autorización, modo lectura, «puede actuar» | Auditoría de apertura, R1/RN-15, abrir plan | 80 | `mount`, `puedeActuar`, `modoLectura`, `puedeAbrirPlan`, `exigirActuacion` | cabecera / ocultación de herramientas |
| Cabecera de la persona | Documento, teléfono, email, UO, nombres del plan, representante | 80 | `ciudadano`, `ciudadanoDocumento`, `ciudadanoTelefono`, `ciudadanoEmail`, `uoNombre`, `planNombreCorto`, `planNombreCompleto`, `representante` | ~80 |
| Planes de la persona y PDF | Listado de planes en curso, descarga PDF | 70 | `planPrincipalActivo`, `planActivo`, `planesDeLaPersona`, `generarPdfPlan` | ~40 |
| Prescripciones | Banda, modal de resumen y cancelación motivada (U2) | 100 | `prescripcionesActivas`, `verPrescripcion`, `iniciarCancelacionPrescripcion`, `cancelarPrescripcion`, `abrirPrescribirRecurso` | ~120 |
| Unidad de convivencia (gestión completa) | Listado, alta de UC, buscar/añadir/verificar/dar de baja miembros | 200 | `ucVigente`, `ucMiembrosActivos`, `ucResultadosBusqueda`, `relacionesMiembrosUc`, `abrirModalUc`, `confirmarAnadirMiembro`, `confirmarBajaMiembro`, `crearUc`, `verificarMiembro`, `miembroVisible` | ~180 (acordeón + modal) |
| Relaciones (solo consulta) y representante | Agrupación, modal «todas», ficha de contacto del representante | 120 | `relacionesAgrupadas`, `personasRelacionadas`, `abrirModalRelaciones`, `abrirModalRepresentante` | ~150 |
| Timeline de apuntes | Filtro, expansión, detalle modal/offcanvas | 150 | `apuntesHS`, `setFiltroHS`, `toggleApunte`, `verApunte` (60 loc), `cerrarModalApunte` | ~120 + ~150 de detalle |
| Caja de herramientas | Selección, formularios inline, guardados | 280 | `seleccionarHerramienta`, `formEntrevista` / `guardarEntrevista` (71 loc), `guardarAnotacion`, `guardarGestion`, `guardarValoracion`, `guardarEscala`, evaluación de objetivos en seguimiento | ~250 |
| Cita vinculada y solicitar cita | Query `?cita=`, checkbox compartido, formulario del trait | 100 | `citaPedida`, `vincularCita`, `citaVinculable`, `solicitarCita`, `olvidarCita`, `tiposCitaSeguimiento` | partial `vincular-cita` + formulario agenda |
| Últimos accesos | Widget de 5 filas + drawer ya extraído | 40 | `accesosRecientes`, `puedeVerTodosLosAccesos` | ~50 + hijo drawer |

Pendiente en la vista (comentario TODO): menú `⋯` del expediente.

### 1.3 FichaCiudadanoPage — ficha de la persona (Capa 1)

Pivota sobre `Ciudadano`, no sobre la Historia Social (puede no existir). Es la página que **más ha extraído ya**: `ciudadania.domicilio-callejero`, `intervencion.fichas-persona`, `documentos.documentos-ciudadano`, `agenda.historial-citas-ficha`, `ciudadania.actividades-persona`, `intervencion.cambio-referencia`, `prestaciones.prestaciones-persona`. El PHP que queda es sobre todo el formulario de identidad, un enjambre de `puedeVer*`, el CRUD de relaciones, el modal de atención y el de documento de identidad.

| Grupo | Qué hace | PHP aprox. | Métodos / props | Blade aprox. |
|---|---|---:|---|---:|
| Arranque y autorización | Roles, `AccesoExpediente::ciudadano()`, carga de campos, apertura de atención si `?cita=` | 50 | `mount` | — |
| Formulario Capa 1 (identidad y contacto) | Edición simultánea, domicilio (hijo), guardar con policy | 150 | campos públicos, `activarEdicion`, `cancelarEdicion`, `guardar` (47 loc), `cargarDomicilio`, `puedeEditar`, `opcionesSexo` | ~130 |
| Permisos de superficie (orquestación) | Qué bloques se enseñan según rol, encargo, historia | 150 | `puedeVerHistoria`, `puedeVerDetalleHistoria`, `puedeVerEstadoHistoria`, `estadoHistoria`, `soloPorEncargo`, `puedeVerDocumentos`, `puedeVerPrestaciones`, `puedeVerFichasPersona`, `puedeVerHistorialCitas`, `puedeVerAccesos`, etc. | composición de columnas |
| Centro y referencia | Asignaciones, «Asignar a este centro», hijo de cambio de referencia | 80 | `asignacionesCentro`, `centroParaAsignar`, `asignarAEsteCentro`, `asignacionesReferencia`, `refrescarReferencia` | ~80 |
| Relaciones (CRUD completo) | Altas, edición, cierre, buscador, historial, visibilidad de protegidos | 280 | `relacionesActivas`, `relacionesHistoricas`, `personasRelacionadas`, `relacionResultadosBusqueda`, `guardarRelacion` (69 loc), `cerrarRelacion`, `relacionVisible` | ~110 + modal |
| UC en solo lectura | Listado de convivientes | 40 | `ucVigente`, `ucMiembros` | ~35 |
| Documento de identidad (alta) | Modal NIF/NIE… | 50 | `abrirModalDocumento`, `guardarDocumento` | ~45 |
| Atención (alta + historial) | Modal, vínculo a cita, abrir HS | 160 | `historialAtenciones`, `puedeCrearAtencion`, `abrirHistoriaSocial`, `guardarAtencion` (42 loc), `citaVinculable`, `puedeDarCita` | ~90 + historial ~70 |
| Accesos al expediente | Query de hasta 10 filas | 50 | `actividadReciente`, `puedeVerAccesos`, `puedeVerTodosLosAccesos` | se asigna `$actividadRec` en la vista **y no se pinta** |

No hay servicio de dominio para relaciones ni para el alta de `RegistroAtencion`: ambas escrituras están en la página (`RegistroAtencion::create(...)` directo).

---

## 2. (a) Bloques repetidos o casi repetidos

### A1. Resumen de la persona (PlanPage y CiudadanoPage; la ficha es la fuente editable)

Las tres necesitan nombre, documento, domicilio, teléfono y email. En el plan es una tarjeta de solo lectura (`#ps-datos`, ~60 líneas de Blade, con consulta a `documentoVigente` en la vista). En la HS es la cabecera izquierda, más rica (UO, estado, representante, acciones). En la ficha son campos editables: no debe compartirse el *formulario*, sí un componente de **presentación** de solo lectura para plan y HS (y, si se quiere, un bloque compacto reutilizable en encargos u otras fichas).

`planNombreCorto()` está duplicado y además **no usa la misma fuente**: en la HS sale de la UO de la historia; en el plan, de la UO del profesional autenticado. Unificar mal sería un cambio de comportamiento. La fuente canónica debería ser la UO de la historia del plan.

### A2. Unidad de convivencia

- PlanPage: `ucVigente` + `miembrosUc` (PresentacionPersona, relación, verificado) en solo lectura.
- Ficha: `ucVigente` + `ucMiembros` en solo lectura.
- CiudadanoPage: lo mismo **más** el modal de gestión (buscar persona, añadir, verificar, baja, crear UC). También aquí hay un `Ciudadano::find($ucCiudadanoSeleccionado)` **dentro del Blade** (línea 1046), hallazgo ya citado en octubre y aún abierto.

El bypass de `AmbitoUoScope` y el paso por `PresentacionPersona` se repiten. Otras pantallas (Supervisión, Mis casos) usan `PresentacionPersona`, pero no este bloque de UC.

**Mecanismo:** componente Livewire hijo `UnidadConvivenciaPanel` (módulo Ciudadanía) con un modo `lectura` | `gestion`. La gestión solo en la HS (o donde la policy lo permita). No es un trait: hay estado de modal y búsquedas.

### A3. Relaciones entre personas

- Ficha: CRUD completo (buscador, tipo, fechas, observaciones, historial, cierre).
- HS: solo consulta (agrupadas, modal «todas», modal del representante). No crea ni edita; el alta real está en la ficha.
- PlanPage: no gestiona relaciones, pero sí pinta la etiqueta de relación de cada conviviente.

`personasRelacionadas()` es casi el mismo computed en ficha y HS (mapa id → `PresentacionPersona::paraListado`). Tests ya existentes: `RelacionesCiudadanoTest`, `PersonasRelacionadasProtegidasTest`.

**Mecanismo:** componente Livewire `RelacionesPersona` (Ciudadanía) con `edicion: bool`. La escritura debería salir de la página a un servicio (`RelacionCiudadanoService` o similar): hoy `guardarRelacion` son 69 líneas en el componente. La HS dejaría de reimplementar el listado.

### A4. Vínculo con una cita (`?cita=` + checkbox)

`FichaCiudadanoPage` y `CiudadanoPage` duplican `citaPedida` (`#[Url]`), `vincularCita`, `citaVinculable()` vía `AtencionCitaService`, y usan el mismo partial `intervencion::partials.vincular-cita`. EncargoPage sigue un patrón parecido al abrir herramientas.

**Mecanismo:** trait `VinculaCita` (o concern en Intervención/Agenda) con las props, el computed y un `olvidarCita()`. El partial Blade ya existe. No hace falta un hijo Livewire.

### A5. Widget de últimos accesos

HS: `accesosRecientes` (límite 5) + `puedeVerTodosLosAccesos` + hijo `DetalleAccesoDrawer`.  
Ficha: `actividadReciente` (límite 10) + `puedeVerAccesos` + `puedeVerTodosLosAccesos`, con la misma `AccesosExpedienteQuery`. La vista de la ficha **asigna** `$actividadRec` y **no lo renderiza**: en cada request se lanza una consulta de auditoría que nadie ve. Los tests (`PanelAccesosRecentesTest`) comprueban la computed de la ficha, no un markup.

**Mecanismo:** un único hijo Livewire `AccesosRecientes` (o ampliar el drawer para que también pinte el listado corto) usado por la HS y, si se decide mostrarlo, por la ficha. Si en la ficha no debe verse (metadatos de acceso = fuga, el comentario de `puedeVerAccesos` lo dice), entonces hay que **dejar de calcularlo** en el render de la ficha.

### A6. Descarga del PDF del plan

`PlanPage::generarPdf` y `CiudadanoPage::generarPdfPlan` son el mismo envoltorio sobre `PlanPdfService` + `authorize('view', $plan)`.

**Mecanismo:** un método en `PlanPdfService` que ya autorice y devuelva el `StreamedResponse` (o una Action invokable). Ahorro pequeño (~15 líneas × 2) pero evita divergencias.

### A7. Lo que ya está bien extraído (no repetir el trabajo)

Hijos compartidos de verdad: `solicitar-prestacion`, `prescribir-recurso-modal`, `encargos-profesionales`, `informes-historial`. Trait de cita. `DomicilioCallejero`. `AccesoExpediente` / `PresentacionPersona` / `CentroDeUsuario` / `ContextoActuacion` / `AnotacionService` / `PaseEscalaService`. El patrón de EncargoPage (redirigir valoración/escala/informe a páginas propias) es el que la HS debería seguir del todo, en lugar de conservar `guardarValoracion` inline con `Valoracion::create` + `Apunte::create`.

---

## 3. (b) Bloques específicos, autocontenidos, que deberían salir de su página

### En PlanPage (no se comparten, pero hinchan el editor y el render)

1. **Sección de objetivos + sus cuatro modales** — el trozo más grande y el que más crece (derivaciones, prestaciones, indicadores). Hijo Livewire `PlanObjetivos`. Las escrituras deben pasar por servicio, no copiar el `firstOrCreate` de la página.
2. **Compromisos Ayuntamiento / ciudadano** — uno o dos hijos, mismo patrón modal de alta/edición/baja. Candidatos claros a Form objects de Livewire o a un solo `PlanCompromisos`.
3. **Participantes** — hijo pequeño.
4. **Seguimiento y firmas** — hijo `PlanFirmas` (incluye PISO e informes, que ya son hijos anidados). Cuidado: firmar es un acto de dominio con invariantes.
5. **Drawer de fichas de diagnóstico** — hijo; hoy escribe el pivote en la página.
6. **Protocolo del motivo** (`encolarAccion` / `confirmarCambioConMotivo`) — puede ser un trait del plan o vivir en el servicio («toda mutación de plan activo/firmado exige motivo»). No es un componente visual aislado sin esa regla.

Tras esas salidas, `PlanPage` se queda como *shell*: mount, crear/activar/cerrar, índice lateral, composición de secciones.

### En CiudadanoPage

1. **Cada herramienta de actuación como hijo** (entrevista, anotación, gestión, valoración, escala, cita). La cita ya tiene trait + partial; anotación y escala ya tienen servicio; valoración debería reutilizar `FormularioValoracion` / `RegistrarValoracionPage` y no crear `Valoracion`+`Apunte` a mano. `guardarEntrevista` (71 líneas, con evaluación de objetivos y cita de seguimiento) es el primero por tamaño.
2. **Timeline + detalle de apunte** (`verApunte` es 60 líneas y construye un DTO array para el modal). Hijo `TimelineHistoria` / `DetalleApunte`. Debe seguir filtrando anotaciones privadas con `visiblesParaUsuario`.
3. **Banda y modal de prescripciones** — hijo, al lado del `PrescribirRecursoModal` que ya existe.
4. **Bloque «Planes de la persona»** — hijo de presentación + PDF. Opcional, es más estable que los anteriores.

La página se queda como orquestador: autorización de la HS, modo lectura, qué herramientas se ofrecen, `herramientaActiva` (o un evento hacia el hijo).

### En FichaCiudadanoPage

1. **CRUD de relaciones** — ver A3. Es el mayor bloque que aún es de la ficha y no de un hijo.
2. **Modal e historial de atención** — pertenecen al módulo Atención. Hijo `NuevaAtencion` / `HistorialAtenciones`. La escritura no debería ser `RegistroAtencion::create` en la página.
3. **Modal de documento de identidad** — hijo pequeño, reutilizable si el alta de ciudadano termina convergiendo.
4. Los `puedeVer*` pueden compactarse en un *presenter* o en métodos de policy/view-model (`SuperficieFicha`), no hace falta un Livewire.

El núcleo que sí es «la ficha» es el formulario de Capa 1 más la composición de hijos y la apertura de la Historia Social.

---

## 4. (c) Qué debe quedarse en cada página

- **Las tres:** `mount` que autoriza y **audita la apertura una sola vez**; decisión de qué hijos se montan; layout operativo; mensajes de error de RN-15 / modo lectura. Los hijos no deben volver a registrar una lectura de la misma persona en el mismo request (`registrar: false` o recibir el modelo ya autorizado).
- **PlanPage:** creación del borrador, cambio de tipo, activación, cierre, índice de secciones, coordinación del motivo cuando el plan está firmado. Es coherente como editor de un documento; no hace falta disolverla.
- **CiudadanoPage:** contexto de la Historia Social, filtros de actuación (R1), selección de herramienta, enlace con la agenda. Es coherente como banco de trabajo.
- **FichaCiudadanoPage:** edición de Capa 1, «abrir Historia Social», «asignar a este centro», orquestación de permisos de superficie. Es la más coherente de las tres y la que más se parece ya a una página-composito.

---

## 5. Extracciones propuestas (mecanismo, alcance, ahorro, riesgos, orden)

Ahorros en líneas = lo que sale de *estas* clases/vistas. El código no desaparece: cambia de sitio. El beneficio real es el árbol de render más pequeño, tests más localizados y una sola implementación de UC/relaciones/accesos.

| # | Extracción | Mecanismo | Qué se mueve | Lo usarían | Ahorro aprox. en las páginas | Riesgos |
|---|---|---|---|---|---|---|
| 1 | Quitar query muerta de accesos en la ficha (o pintar el widget de verdad) | Corrección, no una abstracción nueva | `actividadReciente` / `$actividadRec` | Ficha | ~50 PHP + una consulta por request | Decidir con Francisco si la ficha debe mostrar accesos; adaptar `PanelAccesosRecentesTest` |
| 2 | Eloquent fuera de las vistas | Computed / pasar datos al Blade | `Ciudadano::find` en el modal UC; `FirmaPlan::where` en firmas del plan | HS, Plan | ~10, calidad alta | Ninguno relevante |
| 3 | `VinculaCita` | Trait Livewire + partial ya existente | `citaPedida`, `vincularCita`, `citaVinculable`, `olvidarCita` | HS, Ficha (y a medio plazo Encargo) | ~40–60 PHP compartidos | No auditar de más; el `?cita=` es parte de la URL pública de la página padre (el trait en el padre está bien) |
| 4 | `AccesosRecientes` | Hijo Livewire (listado + el drawer que ya existe) | `accesosRecientes`, `puedeVerTodosLosAccesos`, markup HS | HS; ficha solo si se quiere mostrar | ~80 PHP + ~50 Blade en HS | Metadatos de acceso: la policy de visibilidad (`puedeVerTodos`, `historia.leer`) tiene que ir **en el hijo**. No registrar lecturas nuevas al abrir el widget |
| 5 | `RelacionesPersona` | Hijo Livewire + servicio de escritura | CRUD y listados, `personasRelacionadas`, buscador, historial | Ficha (edición), HS (lectura) | ~280 PHP + 110 Blade en ficha; ~120 PHP + 150 Blade en HS | Protegidos + `withoutGlobalScope` + `PresentacionPersona` tienen que viajar juntos. Tests de relaciones y de personas protegidas. Eventos para refrescar la cabecera de la HS (representante) |
| 6 | `UnidadConvivenciaPanel` | Hijo Livewire, modos lectura/gestión | Computeds y modal de gestión; lectura en plan y ficha | HS, Ficha, Plan | ~200 PHP + 180 Blade en HS; ~40–80 en las otras | Misma regla de protegidos. El `find` del Blade desaparece aquí. Estado del acordeón (`ucExpandida`) puede quedar en el hijo |
| 7 | `ResumenPersona` | Componente Blade (o Livewire de solo lectura) | Tarjeta `#ps-datos` y parte de la cabecera de la HS | Plan, HS | ~60–100 Blade + algunos computeds de contacto | No mezclar con el formulario editable de la ficha. Unificar `planNombreCorto` con criterio explícito (UO de la historia) |
| 8 | Herramientas de la HS | Hijos Livewire (uno por herramienta) o reutilizar las páginas ya existentes | Formularios y `guardar*` | Solo HS (anotación también en Encargo, ya salió en parte) | ~280 PHP + ~250 Blade | Entrevista dispara seguimiento, prestaciones y cita: definir eventos (`actuacion-registrada`) para refrescar el timeline sin remount agresivo. `guardarValoracion` no debe seguir creando modelos a mano |
| 9 | `TimelineHistoria` + detalle de apunte | Hijo Livewire | `apuntesHS`, filtros, `verApunte` | Solo HS | ~150 PHP + ~270 Blade | Anotaciones privadas; `?apunte=` de la URL (el padre puede dispatchar al hijo). Evitar N+1 al extraer |
| 10 | Banda de prescripciones | Hijo Livewire | Modal U2, cancelación, dispatch al prescribir | Solo HS | ~100 PHP + ~120 Blade | Policy `cancel` ya está; mantenerla en el hijo |
| 11 | Secciones del plan (objetivos, compromisos, participantes, firmas, drawer) | Hijos Livewire + escribir vía servicio | Ver §3 | Solo PlanPage (objetivos ya incrustan otros hijos) | PlanPage puede bajar hacia ~600–800 PHP y ~400 Blade de *shell* | El protocolo del motivo debe aplicarse en el servicio, no solo en el modal del padre. `wire:key` estable. Tests de `PlanPageTest`, circuito de objetivos, cierre y firmas. No romper la creación «en caliente» (`updatedTipoPlanId`) |

**Orden recomendado** (de menos riesgo y más reutilización a más estructural):

1. Correcciones 1 y 2 (query muerta, Eloquent en vistas). **Hecho el 2026-11-30** (fase 1 de `2026-11-paginas-grandes.md`, TF-PG-01 a 06).  
2. Trait `VinculaCita` (mecánico).  
3. Widget de accesos (reutiliza el drawer).  
4. `RelacionesPersona` (hay tests sólidos; la ficha es la dueña de la escritura).  
5. `UnidadConvivenciaPanel` (beneficio de render en la HS, reuso en plan y ficha).  
6. `ResumenPersona` de solo lectura.  
7. Herramientas de la HS, empezando por entrevista y alineando valoración/escala con las páginas que ya existen.  
8. Timeline y prescripciones.  
9. Secciones de `PlanPage`, empezando por objetivos, empujando escrituras a servicio en el mismo paso.  
10. Atención y documento de identidad fuera de la ficha.

No hacer el 7–9 en un solo encargo: cada fase termina con los tests tocados en verde (PHPUnit), CHANGELOG, SESSION y sin ampliar el baseline de PHPStan. Está prohibido `migrate:fresh` en la BD compartida con staging.

**Estimación conjunta.** Si se sigue el orden hasta el punto 9, es realista dejar:

- `FichaCiudadanoPage` en torno a **600–800** líneas PHP (hoy 1 434);
- `CiudadanoPage` en torno a **700–900** (hoy 1 666);
- `PlanPage` en torno a **600–800** (hoy 1 866).

Son del orden de **1 800–2 500 líneas menos en las tres clases**, no una reducción neta del repositorio. El efecto más útil para el día a día de Claude CLI es que un cambio de relaciones, de UC o de una herramienta no obligue a recargar (ni a retestear) la página entera.

---

## 6. Hallazgos (formato de informe)

### Problema 1 — Las tres páginas concentran bloques que ya son (o deberían ser) piezas autónomas, y eso encarece cada cambio y cada render

**Gravedad y cómo afecta al proyecto.** Media-alta, de mantenibilidad y rendimiento. No es un fallo funcional por sí solo. `CiudadanoPage` y `plan-page` están nombrados en el BACKLOG 3.1 precisamente porque un `wire:model.live` repinta la pantalla completa (~1 200–1 400 líneas de Blade más los hijos). Seguir añadiendo objetivos, herramientas o relaciones *dentro* de la clase dios alarga el ciclo de Claude CLI y hace frágiles los tests grandes (`CiudadanoPageTest` 641 líneas, `RelacionesCiudadanoTest` 604, `NavegacionTest` 660, `PlanPageTest` 247).

**Propuesta para Claude CLI.** No «partir por partir». Seguir el orden del §5: primero lo compartido (citas, accesos, relaciones, UC, resumen de persona) como hijos Livewire o traits; después las herramientas de la HS y las secciones del plan, con escrituras en servicios. Cada fase, un encargo cerrado, tests del bloque (incluidos negativos de colectivos protegidos y RN-15) en verde. La página padre solo orquesta y audita la apertura en `mount`.

### Problema 2 — Lógica de relaciones y de unidad de convivencia duplicada, con la regla de colectivos protegidos copiada a mano

**Gravedad y cómo afecta al proyecto.** Alta para consistencia de privacidad. La regla «un conviviente o relacionado protegido se muestra como “Persona con protección especial”, sin enlace ni datos» está bien resuelta con `PresentacionPersona`, pero reimplementada en `personasRelacionadas`, `miembrosUc`, `miembroVisible`, `relacionVisible` y el buscador. Un cambio en una página (o un `withoutGlobalScope` nuevo sin el `visible()`) reabre el hueco que ya se corrigió. En la HS, además, el modal de UC hace `Ciudadano::find` en el Blade, fuera de esa protección.

**Propuesta para Claude CLI.** Extraer `RelacionesPersona` y `UnidadConvivenciaPanel` en el módulo Ciudadanía. Toda carga de personas relacionadas o convivientes pasa por `PresentacionPersona` (o un método de servicio que la envuelva). Cero Eloquent de `Ciudadano` en las vistas. Reutilizar y, si hace falta, mover `PersonasRelacionadasProtegidasTest` y `RelacionesCiudadanoTest` para apuntar al nuevo componente, con un test en negativo por cada superficie (ficha, HS, plan en lectura).

### Problema 3 — La ficha dispara en cada render una consulta de accesos que no se muestra

**Gravedad y cómo afecta al proyecto.** Media. `actividadReciente()` carga hasta 10 filas de `audits` (datos sensibles de quién miró el expediente) y la vista solo hace `$actividadRec = $this->actividadReciente` sin pintarlo. Coste en cada apertura de ficha y riesgo de reintroducir el widget sin la policy. Los tests cubren la computed, no la UI.

**Propuesta para Claude CLI.** Decisión explícita: o se pinta el mismo widget que en la HS (`AccesosRecientes` + drawer, solo con `historia.leer` y la regla de «ver todos / ver los propios»), o se elimina la computed y la asignación en la vista y se adapta `PanelAccesosRecentesTest` para usar el componente de la HS (o un test de no-consulta en la ficha). Hasta entonces, no calcular accesos en el `render` de la ficha.

### Problema 4 — Escrituras de dominio hechas en la página, no en un servicio

**Gravedad y cómo afecta al proyecto.** Media-alta, de auditoría e invariantes. Ejemplos: `FichaCiudadanoPage::guardarAtencion` hace `RegistroAtencion::create`; `guardarRelacion` concentra 69 líneas de reglas; `PlanPage::_aplicarFichas` escribe el pivote; `CiudadanoPage::guardarValoracion` crea `Valoracion` y `Apunte` a mano, cuando el encargo ya usa páginas y traits específicos y la escala ya pasa por `PaseEscalaService`. `PlanDeIntervencionService` solo cubre alta/edición/borrado del plan. Si la policy o la auditoría se corrigen en el servicio, la pantalla antigua se queda atrás (el mismo patrón que los stubs de `Apunte`).

**Propuesta para Claude CLI.** En el mismo encargo en que se extraiga un bloque, mover la escritura a un servicio del módulo (`RelacionCiudadanoService`, servicio de Atención, ampliar `PlanDeIntervencionService` o servicios de objetivos/firmas). El componente Livewire valida, autoriza (`authorize` / `Gate`) y llama al servicio. Reutilizar `ContextoActuacion` y `AnotacionService`. Tests de policy en negativo sobre el servicio o el hijo, no solo sobre la página antigua. Prohibido ampliar `phpstan-baseline.neon`.

### Problema 5 — `planNombreCorto()` está duplicado con significado distinto

**Gravedad y cómo afecta al proyecto.** Baja, de consistencia de producto. En la HS el nombre corto del plan sale de la UO de la historia; en `PlanPage`, de la UO del profesional autenticado. Un profesional que actúa en un centro/historia de otra UO puede ver etiquetas distintas para el mismo plan.

**Propuesta para Claude CLI.** Unificar la fuente en la UO de la historia del plan (la misma que ya usa `CiudadanoPage`). Extraer a un helper del modelo o de `PlanDeIntervencion` (`nombreCorto(?HistoriaSocial)`). Añadir un test que fije este criterio. No hacer una pasada cosmética de nombres: solo tocar este computed al extraer `ResumenPersona` o al pasar por `PlanPage`.

### Problema 6 — Consultas Eloquent en Blade (plan firmado y modal UC)

**Gravedad y cómo afecta al proyecto.** Media-baja, de disciplina ya acordada (informe de octubre, BACKLOG 1.4). `plan-page.blade.php` consulta `FirmaPlan::where(...)` dos veces para pintar la fecha de firma. `ciudadano-page.blade.php` hace `Ciudadano::find` al confirmar un miembro de UC, potencialmente sin el filtro de `PresentacionPersona`.

**Propuesta para Claude CLI.** Sustituir por computeds o por datos que el componente ya tiene (`planFirmado`, presentación del ciudadano seleccionado). Incluir un test que falle si la vista vuelve a instanciar esos modelos. Es un encargo corto, idóneo como primer paso.

---

## 7. Notas para cuando se pidan instrucciones CLI

- Estilo: el de `docs/instrucciones-cli/2026-11-low-hanging-fruit.md` (origen, decisiones con ID, fases cerradas, «detente y pregunta», tests Dado/Cuando/Entonces, incluyendo negativos de protegidos y de RN-15).
- PHPUnit, no Pest. Suite del día solo de lo tocado; la completa, de noche.
- Livewire = operación. Hijos con `wire:key` estable. Eventos explícitos (`relaciones-cambiadas`, `actuacion-registrada`, `plan-actualizado`) para refrescar al padre sin volver a auditar la apertura.
- Binding encuentra, policy decide: si un hijo carga la persona o la historia, autoriza él. No copiar `withoutGlobalScopes()` «por si acaso».
- Auditoría: un solo registro de apertura por visita, en el padre, vía `AccesoExpediente` / `AuditService`.
- No `demo:reset` ni `migrate:fresh` en la BD compartida con staging.
