# CHANGELOG — VIDA 360 — Noviembre 2026

> Entradas de noviembre 2026. Para meses anteriores, ver `CHANGELOG-102026.md`; para diciembre, `CHANGELOG-122026.md`.

## 2026-11-30 — Páginas grandes, fase 6: secciones del plan en componentes y servicios (Intervención)

Área: editor del plan. Instrucciones: `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase6-secciones-plan.md`. Sin migraciones. Cierra el encargo de páginas grandes (fases 1 a 6).

- **Secciones en componentes propios** (`Http/Livewire/Plan/`, trait `Concerns\SeccionDePlan`: plan autorizado sin otra lectura, `estadoPlan` reactivo y aviso `plan-actualizado`): `intervencion.plan.objetivos` (objetivos con indicador y evolución, derivaciones y prestaciones por objetivo, modal del catálogo o libre, edición y valoración de indicadores), `intervencion.plan.actuaciones-ayuntamiento`, `intervencion.plan.compromisos-persona` y `intervencion.plan.participantes`. La página les pasa el plan y si es editable para el primer pintado: el plan se queda en 75 consultas (techo 90).
- **Servicios** (`Services/Planes/`): `EdicionPlan` (policy `update` + RN-15 y la regla del motivo), `ObjetivosPlanService`, `CompromisosPlanService`, `ParticipantesPlanService`, `DiagnosticoPlanService` (fichas del diagnóstico, síntesis, «Guardar plan», seguimiento) y `FirmasPlanService` (único escritor de `FirmaPlan`). `PlanDeIntervencionService` gana `activar()`, `cerrar()` (con `MOTIVOS_CIERRE`) y `asignarTipo()`.
- **Motivo (decisión del desarrollador, 30 nov):** se mantiene el alcance que tenía la página (síntesis del diagnóstico, «Guardar plan» y quitar una ficha), pero ahora lo exige el servicio, que deja el cambio en el historial antes de aplicarlo; cuenta con el plan **activo o en revisión** (antes, solo activo). Objetivos, compromisos, participantes y firmas siguen sin pedir motivo. El drawer de motivo sigue en `PlanPage`.
- **`PlanPage`** (1 877 → 927 líneas; vista 1 344 → 631): circuito (creación, firmas, activación, cierre, PDF), diagnóstico, fichas y drawer de motivo, sin escrituras directas. Quedan en la página las fichas del diagnóstico y las firmas porque la creación del plan (sin plan aún) y la activación dependen de ellas.
- **Endurecimientos:** el alta desde el catálogo solo acepta objetivos del tipo de plan; las fichas del diagnóstico, solo de la Historia Social del plan; activar exige en el servidor las dos firmas registradas; cerrar valida el motivo y rechaza un plan ya cerrado; las secciones autorizan la persona y `view` del plan (antes, la sección de derivaciones no autoriza nada: sin cambios).
- **Fallo corregido:** el selector del modal «Añadir profesional participante» cargaba los usuarios sin profesional ni correo y la vista fallaba al pintar `nombre_completo`.
- **Cambio visible:** en la creación (antes de elegir tipo) no se pintan las secciones de objetivos, compromisos y participantes, que estaban vacías y sin acciones útiles.
- **Tests:** TF-PG-49 a 60 (`Modules/Intervencion/tests/Feature/Livewire/SeccionesPlanTest.php`), con negativos de motivo, autorización (403 en secciones y servicios), una sola apertura y techo. Adaptados: `AccesoPlanTest`, `DerivacionTest`, `EvaluacionObjetivosTest` y `SolicitudCicloTest` (Prestaciones).

---

## 2026-11-30 — Páginas grandes, fase 5: herramientas y timeline de la Historia Social (Intervención, Atención, Ciudadanía)

Área: Historia Social y ficha del ciudadano. Instrucciones: `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase5-herramientas-timeline.md`. Sin migraciones.

- **Timeline:** `intervencion.timeline-historia-social` (`TimelineHistoriaSocial`): apuntes visibles (anotaciones privadas solo para su autor, scope `visiblesParaUsuario`), filtro, detalle de solo lectura (modal y panel de escala y valoración) y `?apunte=` (EA-12), que la página le pasa como `apunteInicial`. Se refresca con `actuacion-registrada`. Recibe el nombre corto del plan (PG-2) y el filtro sugerido (`#[Reactive]`).
- **Herramientas en hijos:** `intervencion.herramienta-entrevista`, `-anotacion`, `-gestion`, `-valoracion` y `-escala` (`Http/Livewire/Herramientas/`), con el trait común `Concerns\HerramientaDeHistoria` (historia autorizada sin otra lectura, plan en curso, `VinculaCita`, `ContextoActuacion`; al guardar emite `actuacion-registrada` y `herramienta-cerrada`). La entrevista emite además `seguimiento-registrado` para que la página ofrezca solicitar prestaciones y muestre el aviso de la cita del seguimiento.
- **Servicios nuevos:** `Services/Actuaciones/EntrevistaService` (entrevista, apunte y seguimiento con evaluación de objetivos en una transacción; exige `update` del plan para el seguimiento) y `GestionService` (mismo texto del apunte que antes). La anotación sigue en `AnotacionService`.
- **Prescripciones:** `intervencion.prescripciones-historia` (banda, resumen y cancelación motivada U2; se refresca con `prescripcion-creada`).
- **Atención de la ficha:** `atencion.atenciones-persona` (`Modules\Atencion\Http\Livewire\AtencionesPersona`: historial, formulario, cita con `VinculaCita`, «Dar cita» tras registrar) y `Modules\Atencion\Services\RegistroAtencionService` (policy `create`; RN-15 en el modelo). El módulo Atención registra ahora vistas (`atencion::`) y su componente. La ficha abre el formulario con `abrir-atencion` desde su botón «Nueva atención».
- **`CiudadanoPage`** (1 195 → 487 líneas; vista 774 → 302): solo orquesta (cabecera, planes, caja de herramientas, «Solicitar cita», prescribir). Retirados `apuntesHS`, filtros, detalle de apunte, formularios, `guardar*`, prescripciones, `tiposFicha`/`tiposEscala`, `VinculaCita` y el código muerto `guardarValoracion` (escribía `Valoracion` a mano), `guardarEscala` y `generarPdfPlan` (nadie los llamaba: valoración y escala se registran en sus pantallas completas con sus servicios). **`FichaCiudadanoPage`** (910 → 732 líneas) pierde la atención y `VinculaCita`.
- **Decisiones de implementación:** un hijo por herramienta y no un único componente con todas (cada `wire:model.live` solo repinta su herramienta); la página pasa `:historia` ya autorizada para el primer pintado, como en la fase 3, y la HS se queda en 56 consultas. Cambios visibles mínimos: «Atención registrada correctamente.» aparece ahora siempre tras registrar (antes solo con «Dar cita», que pasa de la cabecera de la ficha a ese aviso en la tarjeta del historial). Validación nueva en servidor: visibilidad de la anotación (privada o profesionales), tipo y modalidad de la entrevista y tipo de atención.
- **Tests:** TF-PG-35 a 48 (`Modules/Intervencion/tests/Feature/Livewire/HerramientasHistoriaTest.php`), con negativos de anotación privada, modo lectura, 403 de los hijos y del seguimiento sin permiso, atención sin permiso y una sola apertura auditada. Adaptados a los hijos: `CiudadanoPageTest` (retirados TF-LW-CIU-07, `toggleApunte` sin uso, y 19-20, `guardarValoracion`), `FichaAtencionTest`, `VinculaCitaTest`, `InterfazCitasTest`, `PrescripcionesHistoriaTest`, `AuditoriaAccesosTest`, `NombreYEstadisticasTest`, `InterfazEncargoTest`, `SeguimientoCierreEncargoTest`, `VinculoAmbitoActuacionesTest`, `UsuarioSinCentroTest`, `EvaluacionObjetivosTest`, `DerivacionTest`, `PlazasRecursosTest`, `AccesoExpedienteTest` y `EstructuraAmbitoTest`.

---

## 2026-11-30 — Páginas grandes, fase 4: resumen de persona de solo lectura (Ciudadanía, Intervención)

Área: cabecera de la Historia Social y del plan. Instrucciones: `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase4-resumen-persona.md` (PG-2 confirmada el 30 nov). Sin migraciones.

- **`Modules\Ciudadania\Support\ResumenPersona::de()`**: nombre, fecha de nacimiento con edad (`ColectivosCalculados::edad`), domicilio y contacto (documento vigente, teléfono, correo), ya formateados. No autoriza ni audita: la página ya lo hizo (PG-3).
- **Parcial `ciudadania::partials.resumen-persona`** (Blade puro, sin consultas ni edición) que montan `CiudadanoPage` y `PlanPage`. La tarjeta «Datos de la persona» del plan deja la rejilla con etiquetas y pinta el mismo bloque que la Historia Social. El centro de la persona sigue solo en la Historia (TF-LHF-44); no se añade al plan.
- **Retiradas:** `CiudadanoPage::planNombreCompleto`, `ciudadanoDocumento`, `ciudadanoTelefono`, `ciudadanoEmail`; `PlanPage::documentoVigente` y `PlanPage::planNombreCorto` (usaba la UO del profesional y la vista no lo pintaba). PG-2: el único `planNombreCorto` que queda sale de la UO de la historia.
- **Decisión de implementación:** parcial Blade con un array en lugar de componente Livewire (no tiene estado ni acciones; evita un componente más por petición). Se conserva «Ciudadano #id» en la Historia si no se encuentra la persona.
- **Tests:** TF-PG-29 a 33 (`Modules/Intervencion/tests/Feature/Livewire/ResumenPersonaTest.php`; negativos: el parcial no edita, el resumen no anota lecturas) y TF-PG-34 (`ConsultasExpedienteTest`, bajo techo). Regresión de las instrucciones (`CabeceraExpedienteTest`, `PlanPageTest`, `CiudadanoPageTest`, `NavegacionTest`, `ConsultasExpedienteTest`, `VistasPaginasGrandesSinEloquentTest`): 74 tests en verde. Pint, PHPStan (Ciudadanía, Intervención) y `ui:auditar` limpios.

---

## 2026-11-30 — Detalle de acceso en la auditoría de Supervisión (Supervisión, Intervención)

Área: auditoría. Sin migraciones. Petición del desarrollador: el listado de accesos de la dirección o supervisión del centro no abría el detalle que ya tiene «Últimos accesos» de la Historia Social; reutilizar la misma función, sin duplicar código.

- **`DetalleAccesoDrawer` con dos contextos:** `historiaId` pasa a opcional. Con él, como hasta ahora (visibilidad del expediente). Sin él, el ámbito del supervisor: lo monta quien tiene `supervision.panel` y solo abre accesos de personas con Historia en sus UO. Muestra la persona; sin historial completo (`abrirLista` responde 404), y el registro se enlaza solo si el usuario puede abrir esa Historia (la supervisión sola no, R2). `historiaDe()` da la Historia de la persona de cada acceso para clasificarlo (otra UO) y enlazarlo; `ClasificacionAcceso::de()` admite que no la haya.
- **Una sola consulta del ámbito:** `AccesosExpedienteQuery::delAmbito($uoIds)`, que usan `AuditoriaPage` (sustituye su consulta privada) y el drawer.
- **`AuditoriaPage`:** «Ver detalle» en cada fila (evento `abrir-detalle-acceso`) y el drawer montado sin historia.
- **Tests:** TF-SUP-DET-01 a 06 (`Modules/Supervision/tests/Feature/Livewire/DetalleAccesoSupervisionTest.php`), con negativos: fuera del ámbito, 403 (falla sin el filtro de `delAmbito`); sin `supervision.panel`, 403; sin enlace a la Historia para la supervisión sola. Regresión de los 5 ficheros de accesos y auditoría (77 tests) en verde; Pint, PHPStan y `ui:auditar` limpios.

---

## 2026-11-30 — Filament 5.12.2 y Livewire 4.4.10 (seguridad)

Área: dependencias. El hook de seguridad bloqueaba los commits por avisos publicados el 28 nov sobre Filament 5.8.4 (entre ellos, «Mounted action authorization can be bypassed» y exposición de atributos de pivote). Decisión del desarrollador: actualizar.

- `composer update "filament/*" livewire/livewire --with-dependencies`: Filament 5.8.4 → 5.12.2 y Livewire 4.4.8 → 4.4.10, con dependencias menores y de parche (Symfony 7.4.x, league/*, openspout…). Laravel y las dependencias de desarrollo no cambian. Recursos de Filament republicados (`php artisan filament:upgrade`). `composer audit` sin avisos.
- Regresión de 15 ficheros (pantallas de Filament con más tests, cabecera y Historia Social; 174 tests) en verde; `ui:auditar` sin infracciones.

---

## 2026-11-30 — Cabecera de la persona (Ciudadanía, Intervención)

Área: navegación a la persona para todos los roles. Instrucciones: `docs/instrucciones-cli/2026-11-cabecera-persona.md` (C1–C8, confirmadas por el Delegado Digital el 30 nov). Migración `2026_11_30_200001` (solo catálogo). Commit: `59bd48ab` (junto con la actualización de Filament).

- **Pantalla `CabeceraPersonaPage`** (`/persona/{ciudadano}`, `ciudadania.ciudadano.cabecera`): encabezado con iniciales, nombre, fecha de nacimiento, edad y colectivos; «Identificación y contacto» (o «Padre, madre o tutor» en un menor); tarjetas «Centros», «Historia Social y planes» y «Próxima cita»; botones según permisos. Estados vacíos en gris. Persona protegida que no se puede ver: enmascarada con «Solicitar acceso» (RN-18). Apertura auditada como `ver` con `pantalla = cabecera` (`AccesoExpediente::ciudadano()` admite un contexto extra).
- **Servicio `CabeceraPersona`** (DTO inmutable `CabeceraPersonaDatos`, sin modelos) y **`ColectivosCalculados`** (Mujer, Menor, Mayor de 65; nunca violencia de género). En un menor, sus datos no entran en el DTO.
- **Navegación (C7):** el buscador ofrece «Ver persona» → cabecera para todos los roles; fuera `accionDe()` por Historia/ficha y `registrarAccesoNivel2()` (la Historia de otra UO la audita la propia Historia al abrirse). El alta lleva a la cabecera («Ir a la persona»), y también Mis casos (la fila), la bandeja de asignaciones, el encargo, Recursos, el modal de plazas y `PresentacionPersona` (nombres de personas relacionadas y convivientes). La ficha y la Historia Social tienen «Volver a la persona» (en la Historia sustituye al enlace «Mis casos», que sigue en el menú).
- **Implicación funcional `progenitor`** en `ImplicacionFuncional`, asignada a «Padre/Madre» (seeder y migración): el bloque del menor decide por implicación, nunca por slug.
- **Decisiones del desarrollador (paso 0):** representante legal de un adulto = relaciones vigentes de tipo Representante o Tutor/a legal; de un menor, además Padre/Madre; Mis casos y personas relacionadas van a la cabecera.
- **Decisiones de implementación:** (1) «Mujer» = sexo `F` del catálogo `ciudadano.sexo` (en la BD hay un valor `H` y la factory usa `hombre`/`mujer`: BACKLOG). (2) **El TS no ve «Dar cita»:** `intervencion` no tiene `citas.gestionar`, que exige la cita directa; C6 manda (botón = permiso de destino) y TF-CAB-15 se ajustó a esa regla. (3) Del profesional se muestra el **puesto (cargo)**, no `categoria_profesional`, que es el grupo funcionarial (A1, A2…). (4) La persona protegida no visible se enmascara en la propia cabecera (la ficha responde 403); otras denegaciones, 403. (5) Paso 0.1: no se pasó la suite completa (regla de `CLAUDE.md` del 30 nov); la nocturna de hoy, en verde. (6) Hook de tests: ignora las redirecciones de la shell (`> fichero`), que tomaba por directorios.
- **Tests:** TF-CAB-01 a 22 (`Modules/Ciudadania/tests/Feature/Cabecera/CabeceraPersonaTest.php`); negativos comprobados (sin el tratamiento del menor o sin el filtro del representante protegido fallan TF-CAB-09, 10 y 14). Adaptadas a C7: `BuscadorPorPolicyTest` (TF-STG-08 a 10), `BuscarCiudadanoPageTest` (BUS-06), `NavegacionTest` (NAV-07 y 18), `AccesoExpedienteTest` (TF-ACC-08), `MenuYSupervisionTest`, `SuperficieEncargoTest`, `AltaCiudadanoTest`, `FichaCiudadanoPageTest`, `PersonasRelacionadasProtegidasTest` y `RelacionesYUnidadConvivenciaTest`. Regresión de 15 ficheros (213 tests) en verde; PHPStan limpio en Ciudadanía, Intervención y `app/Services`; `ui:auditar` sin infracciones.

---

## 2026-11-30 — Alta de colecciones de plazas en Filament (Centro)

Área: backoffice. Sin migraciones. Informado por el desarrollador al probar en staging: crear una colección de plazas desde la pantalla del centro daba «Error al cargar la página».

- **Causa:** la pestaña «Colecciones de plazas» no se pintaba hasta el arreglo de `getRelations()` de hoy; al aparecer, su formulario no pedía `fecha_alta`, obligatoria y sin valor por defecto en `colecciones_plazas`, y el INSERT fallaba (`not-null violation`). **Arreglo:** campo «Fecha de alta» en el formulario, obligatorio, con hoy por defecto.
- Revisadas las otras dos pestañas que aparecieron con el mismo arreglo («Versiones» de Prestación y «Líneas» del cuadrante): son de solo lectura y sus relaciones, columnas y vista existen.
- **Tests:** `Modules/Centro/tests/Feature/ColeccionesPlazasFilamentTest.php` (TF-PLZ-F01: el alta se guarda con la fecha de hoy; falla sin el campo con el mismo error de staging; TF-PLZ-F02 [negativo]: sin nombre ni capacidad no se guarda).

---

## 2026-11-30 — Ámbito territorial de los centros en Filament (Centro) y pestañas que no se pintaban

Área: backoffice (Filament), asignación de centro por domicilio. Sin migraciones. Petición del desarrollador: asignar a los CSS un distrito, varios barrios o varias secciones censales, eligiendo el nivel de detalle, en la pantalla de configuración del centro.

- **Causa de que no hubiera interfaz:** el gestor `AmbitosTerritorialesRelationManager` existía, pero `CentroResource` lo declaraba en `getRelationManagers()`, que Filament no lee (lee `getRelations()`). Mismo fallo en `PrestacionResource` (pestaña «Versiones»), `CuadranteMesResource` («Líneas») y `HorarioCentroResource` (vacío): las cuatro pasan a `getRelations()` y las pestañas aparecen (decisión del desarrollador: arreglar las tres).
- **Un solo nivel de ámbito por centro (decisión del desarrollador):** `AmbitoTerritorial` rechaza unidades de otro nivel en el mismo centro. `docs/modulo-asignacion.md` §3.1 al día.
- **`Modules\Centro\Services\Asignacion\AmbitoTerritorialService`:** `definir(centro, nivel, unidades)` sustituye el ámbito entero en una transacción (con un solape, RN-02, no se guarda nada y queda el anterior); `nivel()` y `etiqueta()` de una unidad.
- **Pestaña «Ámbito territorial» rehecha:** acción «Definir ámbito territorial» con el nivel (radio) y selección múltiple de distritos, barrios o secciones censales (búsqueda por código INE, barrio o distrito y «Añadir todas las secciones de un barrio»), precargada con el ámbito actual; la tabla lista las unidades con «Quitar». En un centro de libre elección avisa de que el ámbito no se usa para asignar. Fuera el alta y la edición unidad a unidad y el tipo «polígono GIS» del formulario (no se usa para asignar en la v1).
- **Decisiones de implementación:** (1) El escenario de pruebas de asignación (`AsignacionTestSetup`) daba al CSS Sur el barrio 012 y el distrito 02; pasa a los barrios 012 y 021, que en el minicatálogo cubren lo mismo. `AmbitoCoberturaTest` y `AsignacionCentroTest`, que quitaban todos los barrios del Sur contando con el distrito, quitan solo el 012. (2) TC-04 de `AmbitoTerritorialTest` pasa a negativo (no se combinan niveles). (3) No había ámbitos guardados (tampoco en staging): nada que migrar. (4) Hook de tests: lee solo `<testsuites>` de una configuración (antes confundía el `<directory>` de `<source>`) y pide crear la configuración en un comando anterior.
- **Tests:** TF-AMB-01 a 09 (`Modules/Centro/tests/Feature/Asignacion/AmbitoTerritorialInterfazTest.php`): la pantalla muestra la pestaña y Prestación y Cuadrante recuperan las suyas; varios distritos; cambiar de nivel sustituye; secciones con «todas las de un barrio»; ciudad completa; formulario precargado; [negativo] un solape no guarda nada y conserva el ámbito anterior (falla sin la transacción); [negativo] sin unidades no se guarda; aviso en libre elección. Regresión de los 10 ficheros de ámbitos, asignación y pantallas de Centro y Prestación en verde; Pint y PHPStan limpios en `app/Filament` y Centro.

---

## 2026-11-30 — Páginas grandes, fase 3: `RelacionesPersona` y `UnidadConvivenciaPanel` (Ciudadanía e Intervención)

Área: ficha del ciudadano, Historia Social, plan de intervención. Sin migraciones. Instrucciones: `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase3-relaciones-uc.md` (PG-3, PG-4, PG-5).

- **Componente `Modules\Ciudadania\Http\Livewire\RelacionesPersona`** (`ciudadania.relaciones-persona`, vista `relaciones-persona.blade.php`): un solo componente y un solo Blade. En la ficha, la tarjeta con las vigentes, el historial, el alta, la edición de observaciones y el cierre; con `soloLectura`, la consulta compacta de la Historia Social (línea del representante, «Ver todas las relaciones», modal de contacto y modal agrupado por tipo). Las relaciones se leen en una sola consulta (vigentes, agrupadas y representante salen de ella). Fuera de `FichaCiudadanoPage` los computed de relaciones, `guardarRelacion()`, `cerrarRelacion()`, los modales y `relacionVisible()`; fuera de `CiudadanoPage` `representante()`, `relacionesAgrupadas()`, `personasRelacionadas()` y sus modales.
- **Componente `Modules\Ciudadania\Http\Livewire\UnidadConvivenciaPanel`** (`ciudadania.unidad-convivencia-panel`): superficies `historia` (acordeón y modal de gestión), `ficha` (tarjeta) y `plan` (insignias, con la UC del plan por `ucId`). El buscador con `wire:model.live` vive en el hijo. Fuera de `CiudadanoPage` toda la gestión de UC (`ucVigente()`, `ucMiembrosActivos()`, `ucResultadosBusqueda()`, `ciudadanoSeleccionadoUc()`, `relacionesMiembrosUc()`, `crearUc()`, alta, baja, verificación, `miembroVisible()` y el estado del modal); de `FichaCiudadanoPage` `ucVigente()` y `ucMiembros()`; de `PlanPage` `ucVigente()` y `miembrosUc()` (que hacía una consulta de relación por conviviente).
- **Servicios de escritura (PG-5):** `Modules\Ciudadania\Services\RelacionCiudadanoService` (alta, observaciones y cierre; tipo activo, sin duplicados vigentes y `AuthorizationException` con un protegido que no se puede ver) y `UnidadConvivenciaService` (constituir, añadir, dar de baja y verificar; una UC vigente por titular, el miembro de la UC sobre la que se actúa y el mismo rechazo con protegidos). Los componentes validan, autorizan y llaman al servicio.
- **Autorización de la gestión de UC (decisión del desarrollador, 30 nov):** antes no comprobaba nada (ni RN-15 ni policy) y «Gestionar UC» salía también en modo lectura; la supervisión sola podía cambiar la UC. Ahora se ofrece solo a quien puede actuar en su centro y tiene la policy `update` del titular; en el servidor, `Gate::authorize('update')` (403) y `CentroDeUsuario::exigirActuacion()` (el motivo de RN-15 sale en el modal, sin romperlo).
- **Hallazgo de la fase 1 resuelto:** la persona elegida en el modal de UC se carga sin `AmbitoUoScope` y pasa por `PresentacionPersona`: la de fuera del ámbito sale con su nombre en la confirmación; un protegido que no se puede ver no se resuelve y no se añade.
- **Eventos:** `relaciones-cambiadas` tras un alta, edición o cierre; `uc-cambiada` tras cada cambio de UC. El panel de UC escucha `relaciones-cambiadas` (la etiqueta del conviviente). Ningún hijo vuelve a llamar a `AccesoExpediente` con `registrar: true` (PG-3).
- **Decisiones de implementación:** (1) En la Historia, «Ver todas las relaciones» sale del acordeón de la UC y pasa a la línea del representante, siempre visible (decisión del desarrollador: mantener el aspecto de la Historia con el mismo componente). (2) La Historia Social y la ficha montan los hijos con `wire:key` por persona; el plan, solo si tiene persona (un plan sin historia no pinta UC, como no la pintaba sin ciudadano). (3) El buscador de relaciones pasa a `wire:model.live.debounce.300ms`, como el de la UC. (4) Un DomainException de RN-15 en el panel se muestra en `ucError` (alerta) en lugar de un error 500. (5) Los nombres públicos de los hijos conservan los de las páginas (`abrirModalUc`, `confirmarAnadirMiembro`, `guardarRelacion`, `puedeEditarRelaciones`…) para que las pruebas adaptadas solo cambien de componente. (6) Contra lo que decía la nota de la fase 2, en estas pruebas los hijos sí se pintan dentro del padre con `Livewire::test` (TF-PG-15, 20 y 25 lo comprueban). (7) Para no repetir la policy en el primer pintado, la página pasa a cada hijo la persona que ya autorizó (`:titular`, parámetro de `mount`, propiedad protegida que no se serializa); en las peticiones siguientes el hijo vuelve a autorizar con `registrar: false`. (8) `puedeGestionar` (centro activo y policy) solo se calcula con el acordeón o el modal de la UC abiertos. Con las dos cosas, `ConsultasExpedienteTest` mide 56 en la Historia (techo 60; 48 el 29 nov: ahora cuenta los dos hijos, que se pintan en la misma petición) y 75 en el plan; los techos no cambian. (9) `PanelAccesosRecentesTest::crearAcceso()` fija `created_at` con `forceFill` (no es asignable en masa): los 15 accesos empataban en la fecha y el test del listado corto fallaba de forma intermitente en la ejecución en lote (fallo previo, de la fase 2).
- **Tests:** TF-PG-15 a 26 y 28 (`Modules/Ciudadania/tests/Feature/Livewire/RelacionesYUnidadConvivenciaTest.php`), TF-PG-27 (`VistasPaginasGrandesSinEloquentTest`, con las dos vistas nuevas en el barrido). Adaptados al hijo, sin copias en paralelo: `RelacionesCiudadanoTest`, `PersonasRelacionadasProtegidasTest` (PR-04 a 06), `GestionUcTest` (el usuario trabaja en un centro; TF-PG-03 ya con una persona de fuera del ámbito), `RelacionesUiTest`, `CiudadanoPageTest` (TF-LW-CIU-02 y 08), `FichaPorRolTest`, `RelacionesAltaTest` y `MenuYSupervisionTest`. Negativos: sin el filtro de visibilidad de los servicios o sin RN-15 en el panel, TF-PG-18, 23 y 24 fallan. Dos entradas menos en `phpstan-baseline/tests.neon` (`GestionUcTest::montarComponente()` y `RelacionesUiTest::montar()`, ahora tipados). Regresión: los siete ficheros que fijan las instrucciones, los adaptados y el nuevo (14 ficheros) en verde; el resto de pantallas lo cubre la suite nocturna. Una primera pasada amplia (66 ficheros) cazó dos recortes erróneos de Blade en el plan y la ficha, ya corregidos.

---

## 2026-11-30 — Páginas grandes, fase 2: trait `VinculaCita` y widget `AccesosRecientes` (Agenda, Intervención y Ciudadanía)

Área: Historia Social, ficha del ciudadano, encargo profesional, auditoría. Sin migraciones. Instrucciones: `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase2-cita-accesos.md` (PG-1, PG-3, PG-7).

- **Trait `Modules\Agenda\Livewire\Citas\Concerns\VinculaCita`** (junto a `FormularioSolicitudCita`): `#[Url(as: 'cita')] $citaPedida`, `$vincularCita`, `citaVinculable()` (delega en `AtencionCitaService`), `citaParaVincular()` y `olvidarCita()`. Lo usan `CiudadanoPage`, `FichaCiudadanoPage` y `EncargoPage`, que borran su copia (unas 60 líneas). Cada una implementa `ciudadanoIdParaCita()`. El citar huecos del encargo (`citar()`, `CitasEncargo`) sigue en la página.
- **Widget `Modules\Intervencion\Http\Livewire\AccesosRecientes`** (`intervencion.accesos-recientes`, vista `accesos-recientes.blade.php`): el bloque «Últimos accesos» de la Historia Social, movido tal cual, con el drawer `DetalleAccesoDrawer` dentro. Autoriza en cada petición con `AccesoExpediente::historia(..., registrar: false)` (PG-3: no registra otra lectura). Fuera de `CiudadanoPage` `accesosRecientes()` y `puedeVerTodosLosAccesos()`. La ficha no lo monta (PG-1).
- **Decisiones de implementación:** (1) El hook es `ciudadanoIdParaCita(): ?int`; null significa «aquí no se propone cita», que es como el encargo conserva su regla de no proponerla a quien no puede actuar. (2) `olvidarCita()` es protegido (lo llaman los `guardar*` de la propia página) y se añade `citaParaVincular()`, que las tres repetían (`vincularCita ? citaVinculable?->id : null`); en la Historia sustituye a `citaParaApunte()`. (3) El widget se refrescaba antes con cada repintado de la Historia; como hijo, escucha `actuacion-registrada` (evento del índice), que la Historia emite tras guardar entrevista, anotación, gestión, valoración o escala y al cancelar una prescripción (sustituye al `unset($this->accesosRecientes)` de U2). Otros cambios del expediente (UC, relaciones) salen en el widget al volver a cargar la página. (4) No hacía falta precargar el usuario: `AccesosExpedienteQuery` ya carga `user.profesional`. (5) En los tests de Livewire los hijos no se pintan: los que miraban el HTML del widget a través de `CiudadanoPage` (TF-AUD-INT-01 a 09, TF-PG-05, TF-USA-11) abren la Historia y prueban el widget, como en la pantalla real; los recuentos no cambian. Por lo mismo, `ConsultasExpedienteTest` (48 en la Historia) ya no cuenta las consultas del widget: en la pantalla real son las mismas que antes, en la petición del hijo.
- **Tests:** TF-PG-07 y 09 (`Modules/Agenda/tests/Feature/Citas/VinculaCitaTest.php`: las tres pantallas usan el trait sin copia local, la Historia y la ficha exponen la cita de `?cita=` y la olvidan al guardar; la de otra persona, cancelada o de otro profesional no se expone), TF-PG-08 (`AnotacionesCitasEncargoTest`), TF-PG-10 a 14 (`tests/Feature/Auditoria/PanelAccesosRecentesTest.php`: la Historia monta el widget y este se refresca con el evento; ni el widget ni el drawer registran otra lectura; sin acceso a la Historia, 403; la ficha no lo monta; sin consulta de usuario por fila; TF-PG-11 es TF-PG-05 del profesional no asignado). Negativos: sin la precarga de `AccesosExpedienteQuery`, TF-PG-14 falla. Regresión de los 49 ficheros que ejercitan la Historia, la ficha, el encargo, los accesos y las consultas, en verde; `ui:auditar` sin infracciones; Pint y PHPStan limpios en Agenda, Ciudadanía e Intervención.

---

## 2026-11-30 — Páginas grandes, fase 1: consultas muertas y Eloquent en las vistas (Ciudadanía e Intervención)

Área: ficha del ciudadano, plan de intervención, auditoría. Sin migraciones. Instrucciones: `docs/instrucciones-cli/grok/2026-11-paginas-grandes.md` (índice) y `…-fase1-consultas-vistas.md` (PG-1 confirmada: retirar). Empezada el 29 nov a partir del análisis (`analisis-paginas-grandes.md`, §5, paso 1); las instrucciones llegaron mientras tanto y el código ya coincidía con ellas: solo cambiaron los tests (numeración TF-PG y el listado de accesos probado en la Historia Social en vez de retirado).

- **La ficha ya no lee los accesos al expediente (PG-1):** fuera `FichaCiudadanoPage::actividadReciente()`, `puedeVerAccesos()` y `puedeVerTodosLosAccesos()`, y la asignación `$actividadRec` de la vista. Leían hasta 10 filas de `audits` en cada apertura y no se pintaban. El panel «Últimos accesos» sigue en la Historia Social, sin cambios. La apertura de la ficha se sigue auditando.
- **Firmas del plan sin consulta en la vista:** `PlanPage::firmaVigente()` (computed, registro de firmas de la versión vigente), usada por el `mount` y por la fecha «Registrado:» de cada firma; se invalida al guardar una firma. La vista consultaba `FirmaPlan` dos veces por render. El protocolo del motivo no se toca.
- **Las tres vistas, sin Eloquent:** barrido de `plan-page`, `ciudadano-page` y `ficha-ciudadano-page`; solo quedaban las dos de `FirmaPlan` (el `Ciudadano::find` de la Historia lo quitó la fase 6 de low hanging fruit).
- **PHPStan:** dos entradas menos en `phpstan-baseline/intervencion.neon` (`derivacionesPorObjetivo` y `prestacionesPorObjetivo` de `PlanPage`: tipos de retorno con la clave `int|string` y la forma real; `derivacionesPorObjetivo` devuelve el mapa con `toBase()`).
- **Hallazgo (al BACKLOG, fase 3):** el buscador del modal de UC de la Historia encuentra personas fuera del ámbito del usuario (sin `AmbitoUoScope`), pero `ciudadanoSeleccionadoUc()` las busca con el scope: la confirmación sale como «¿Añadir a  como miembro…?», sin nombre (añadir funciona, va por id). No se corrige aquí: es la carga de convivientes que la fase 3 pasa por `PresentacionPersona` (PG-4).
- **Decisiones de implementación:** (1) TF-AUD-12 a 15 pasan a probarse sobre la Historia Social (TF-PG-05) y TF-AUD-INT-10 se retira (la misma regla está en TF-AUD-INT-03). `docs/modulo-auditoria.md` §5 y §10.3 al día. (2) TF-PG-03 en conducta va en `GestionUcTest` con una persona del ámbito del usuario, por el hallazgo anterior. (3) La entrada del baseline de `FichaCiudadanoPage` (`update()` con el domicilio de `SeleccionDomicilio::atributos()`) se queda: el tipo viene de esa clase, compartida con `AltaCiudadano`.
- **Tests:** TF-PG-01 y 03 (`tests/Feature/Ui/VistasPaginasGrandesSinEloquentTest.php`, con el barrido de las tres vistas), TF-PG-02 (`PlanPageTest`: las dos fechas; sin firma, ninguna; al marcar y desmarcar; la de otra versión no cuenta), TF-PG-03 en conducta (`GestionUcTest`), TF-PG-04 (`PanelAccesosRecentesTest`: abrir la ficha no lee `audits`; la apertura sí se registra), TF-PG-05 (mismo fichero, sobre la Historia: TSR y supervisión de la UO ven todos, el resto solo los suyos y el drawer le da 403 con los ajenos, como mucho 5) y TF-PG-06 (`ConsultasExpedienteTest`, bajo los techos). Negativos: con el código anterior, TF-PG-01 y 04 fallaban. Regresión de los 32 ficheros que ejercitan la ficha y el plan (293 tests) y de los seis de la fase en verde; `ui:auditar` sin infracciones; Pint y PHPStan limpios en Ciudadanía e Intervención.

---

## 2026-11-29 — Low hanging fruit, fase 6 (Ciudadanía, Intervención y Documentos)

Área: Intervención, Documentos, Organización, planificador. Sin migraciones. Instrucciones: `docs/instrucciones-cli/2026-11-low-hanging-fruit.md` (fase 6, L10). Con esta fase queda hecho el encargo de low hanging fruit (fases 0 a 6).

- **Centro en la cabecera del expediente:** `CiudadanoPage::centrosDeLaPersona()` (asignaciones de centro vigentes, la misma fuente que el bloque «Centro y referencia» de la ficha); «Sin centro asignado» si no tiene.
- **Plazas por centro activo:** `AsignarPlazaModal::coleccionesDelCentro()` usa `CentroDeUsuario::centroActivo()`; antes, con `Profesional::unidad_organizativa_id`, los profesionales con cuenta (que no lo tienen) no veían ninguna plaza ni podían asignarla.
- **Plantillas de encargo fuera del asistente de la Historia (L10):** `InformeEncargo::usaFuentesDeEncargo()` (alguna sección automática con fuente `encargo.*`); `NuevoInformeWizard::plantillas()` las quita fuera de un encargo, también para `elegirPlantilla()`. En el encargo se siguen ofreciendo.
- **Planificador:** `documentos:proponer-destruccion` los lunes a las 03:00, sin solaparse. Sin tipos con `conservacion_anyos` no propone nada ni genera alertas.
- **Rendimiento:** `ConfiguracionService` memoriza la configuración por petición (`Cache::memo()`, sobre la caché de 24 h) y `Configuracion` la invalida al guardar o borrar una clave; **corrige que las claves editadas desde el CRUD de Filament** (que no pasa por el servicio) **siguieran con el valor anterior hasta 24 h**. `CiudadanoPage::HERRAMIENTAS` (constante) y `ciudadanoSeleccionadoUc()` (computed, en lugar de `Ciudadano::find()` en la vista). En el plan, `camposConDatoPorFicha()` y `documentoVigente()` (computed) y `$yaEnPlan` como mapa por id.
- **Medición de consultas** (`Modules/Intervencion/tests/Feature/Rendimiento/ConsultasExpedienteTest.php`, `VIDA_INFORME_CONSULTAS=1` imprime el detalle): con el escenario del circuito, Historia Social 48 y plan 75, antes y después con la caché `array` de los tests (las fichas del escenario no tienen datos y no hay filas que repetir); con la caché en base de datos, como en staging, 51 → 48 y 78 → 75 (la configuración, 3 consultas por pantalla). Techo fijado en 60 y 90. Lo que más se repite viene de policies y ámbito (en el plan, 10× `colectivo_extra_protegido`, 7× centros del usuario, 6× la historia): al BACKLOG.
- **Decisiones de implementación:** (1) la cabecera nombra todos los centros vigentes de la persona (CSS y CIAM pueden coexistir), separados por «·». (2) `$yaEnPlan` ya estaba fuera del bucle; se convierte en mapa. (3) `$doc` se leía una vez; pasa a computed para no depender de la relación cargada en la vista. (4) El techo de consultas es un test de regresión, no un objetivo.
- **Tests:** TF-LHF-44 (`Modules/Intervencion/tests/Feature/Livewire/CabeceraExpedienteTest.php`), 45 (`PlazasRecursosTest`, también rechaza la plaza de otro centro), 46 (`InformesEncargoTest`, también al elegirla a mano), el planificador (`Modules/Documentos/tests/Feature/ProponerDestruccionProgramadaTest.php`), la invalidación de la caché (`ConfiguracionTest`) y la medición. Negativos: con el código anterior, 45 no ve la plaza; sin el filtro, 46 la ofrece; sin el hook, la caché devuelve el valor viejo. Regresión de 89 ficheros del código tocado (759 tests: expediente, plan, plazas y recursos, informes y encargo, configuración y branding, documentos) en verde. `ui:auditar` sin infracciones; Pint y PHPStan limpios en los módulos tocados.

---

## 2026-11-29 — Low hanging fruit, fase 5 (superficie operativa)

Área: Mensajes, Supervisión, Agenda, Prestaciones, Ciudadanía, menú operativo, permisos. Migración `2026_11_29_200001_permiso_bandeja_de_alertas` (crea `mensajes.bandeja` y lo asigna a `supervision`, `intervencion`, `tramitacion`, `consulta_profesional` y `consulta_basica`; aditiva e idempotente; se aplica con el despliegue). Instrucciones: `docs/instrucciones-cli/2026-11-low-hanging-fruit.md` (fase 5, L8 y L8 bis).

- **Ordenación por cabecera** (`OrdenaPorColumnas` + `<x-op.th-orden>`): Actividades (nombre, tipo, fecha de alta, estado), Excepciones (profesional, inicio, fin), Eventos (fecha, nombre), Control de alertas (fecha, atendidas, con `withCount`) y Mi equipo (nombre, en las dos tablas; no tiene columnas numéricas).
- **Paginación:** catálogo de Actividades (25), Control de alertas (100 por página, el antiguo tope; desaparece el corte de «Recientes») y la pestaña «Enviadas» de la bandeja de tramitación (25), que pasa a ordenarse en la BD (`ordenarPorNombreCifrado` para la persona, `ordenarPorNombreDeUsuario` para el responsable, joins para prestación y centro); las demás pestañas siguen en memoria y sin paginar. Cambiar el orden o un filtro vuelve a la página 1.
- **Layout de tramitación:** `FichaCiudadanoPage`, `BuscarCiudadanoPage` y `AltaCiudadano` pintan `User::layoutOperativo()` en vez de fijar `layouts.operativo`. Los layouts de tramitación y supervisión nombran ya esas pantallas (y la bandeja) en la barra superior.
- **Bandeja para todos (L8):** permiso `mensajes.bandeja` en `PermisosSeeder` y `RolesSeeder`; las dos rutas de la bandeja lo exigen; el menú muestra Alertas, Avisos y Mensajes por ese permiso; el «Ver todas» de los toasts y el layout de la bandeja salen de los permisos (`supervision.panel`, `agenda.ver_propia`) y de `layoutOperativo()`, no del rol.
- **Un aviso por usuario:** `AvisosCitas::solicitudCreada()` deja fuera del aviso a `tramitacion` a quien ya lo recibió como `consulta_basica` y no crea el segundo si no queda nadie. `AlertaService::crear()` acepta los usuarios a excluir.
- **«Ver origen» en la bandeja:** `Modules\Mensajes\Services\EnlaceOrigenAlerta`, extraído de `AlertaToast::enlaceOrigen()`, lo usan el toast y `BandejaAlertas`. Solo con pantalla de destino y permiso para abrirla; las solicitudes de rol llevan a Aprobaciones con `supervision.panel` (antes, con el rol `supervision`).
- **Decisiones de implementación:** (1) Control de alertas pagina de 100 en 100 (el tope de antes; TF-LHF-39 habla de «la página 2 con las que faltan»). (2) Solo «Enviadas» se pagina en la bandeja de tramitación: las demás son colas cortas y conservan la ordenación en memoria. (3) **Cambio visible para la supervisión:** quien tiene `supervision` (también con `intervencion`) ve ahora la ficha, el buscador y el alta dentro del layout de Supervisión («Supervisión › Ficha del ciudadano»), como ya pasaba con la citación, porque `layoutOperativo()` da prioridad a ese rol; el menú es el mismo. Los demás roles no cambian. (4) «Fin» de las excepciones es obligatorio en la BD, así que su orden no trata nulos. (5) Para no subir la cuenta del baseline al usar `SolicitudesTestSetup` en un test más, `prestacionDe()` crea la prestación con `new` + `save()` y desaparece su entrada de `phpstan-baseline/tests.neon` (8 ocurrencias).
- **Tests:** TF-LHF-38 (`Modules/Supervision/tests/Feature/Livewire/OrdenacionTablasTest.php`, data provider con las 12 columnas en los dos sentidos y una columna fuera de la lista blanca), 39, 41, 42 y 43 (`Modules/Mensajes/tests/Feature/BandejaTodosLosRolesTest.php`), 40 (`Modules/Ciudadania/tests/Feature/Livewire/LayoutTramitacionTest.php`) y la paginación de «Enviadas» (`Modules/Prestaciones/tests/Feature/Solicitudes/BandejaEnviadasPaginacionTest.php`). Negativos: sin `mensajes.bandeja`, 403 y sin entradas de menú (41); un segundo aviso vacío no se crea (42); sin `supervision.panel`, sin enlace (43); `consulta_basica` sigue con el layout operativo (40). Regresión de 67 ficheros del código tocado (609 tests: menú, bandeja y toasts, Control de alertas, Actividades, agenda del supervisor, Mi equipo, bandeja de tramitación, citas y avisos, ficha, buscador y alta, permisos y auditoría) en verde, con 1 omitido previo. `ui:auditar` sin infracciones; Pint y PHPStan limpios en los módulos tocados (una entrada menos en `phpstan-baseline/tests.neon`).

---

## 2026-11-29 — Low hanging fruit, fase 4 (supervisión y administración)

Área: Supervisión, Usuarios, Centro (Tipo de Centro), Agenda, backoffice. Migración `2026_11_29_100001_anulacion_cierres_calendario` (añade `anulado_en` y `anulado_por_id` a `cierres_calendario`; no toca filas; se aplica con el despliegue). Instrucciones: `docs/instrucciones-cli/2026-11-low-hanging-fruit.md` (fase 4, L9, L9 bis, 0.8 bis y 0.9 bis).

- **«Casos» con «Cambiar referencia» (0.9 bis):** componente compartido `supervision.casos-profesional` (`CasosProfesional`): historias de las que el profesional es referencia vigente en el centro, con `intervencion.cambio-referencia` incrustado tal cual en cada una. Acción «Casos» en Mi equipo y en la tabla «Actividad del equipo» de la bandeja de asignaciones (que recalcula los recuentos al cambiar una referencia). Solo lo ve la supervisión adscrita al centro.
- **Reactivar (L9, L9 bis):** `SalidaCentroService::reactivarUsuario()`, `reactivarProfesional()`, `puedeReactivar()` (las adscripciones cerradas el día de la desactivación en el ámbito del actor, o `adm_sistema`; nunca uno mismo). `AccionAuditEnum::Reactivacion`. `ReactivarAction` en la lista y la ficha de usuarios y de profesionales; Mi equipo gana el filtro «Desactivados» con «Reactivar». No restaura adscripciones ni horarios; la confirmación y el aviso lo recuerdan.
- **Contador de derivaciones pendientes** en el menú de Supervisión: `SupervisionSidebarDataService::derivacionesPendientes()` (las mismas que la bandeja: centro supervisado), clave `derivaciones` en `MenuOperativo` y `RegistroMenu`.
- **Resolver solicitudes de rol desde Filament:** `ResolverRolAction` (aprobar, o denegar con motivo) en la fila y la ficha del usuario, visible si hay alguna solicitud que el actor puede resolver según `ResolucionRolesService::puedeResolver`. Reglas sin cambios.
- **Anular cierres futuros (0.8 bis):** `CierreCalendario` con `anulado_en`/`anulado_por_id`, `vigentes()`, `esAnulable()` y `Auditable` (resumen «Anuló el cierre de calendario del…»); `CierreCalendarioService::anular()` (policy `gestionarCalendario`, solo los que empiezan después de hoy); `ConfiguracionEfectivaCentro::dia()` ignora los anulados; acción «Anular cierre» en la ficha del tipo y del centro, y los anulados se ven marcados en la lista de cierres.
- **Avisos al publicar cuadrantes:** `MotivoCuadranteVacio` (sin horario vigente, sin tipos de slot, sin perfiles). `PublicacionAutomaticaCuadrantes` lo usa para saltar y avisa a la supervisión de la UO del centro (una vez por centro y mes, solo centros activos). `CuadrantePublicadorService::publicar()` devuelve la advertencia cuando no se genera ningún hueco y la pintan la pantalla del supervisor, el cuadrante mensual y `CuadranteMesResource`.
- **Callejero en `CentroResource`:** `App\Filament\Forms\CampoDomicilioCallejero` (vía y número del callejero, o dirección a mano), sobre `SeleccionDomicilio`; `EditCentro::conDireccion()` lo convierte en atributos al crear y al editar. Sustituye a los campos `direccion` y `coordenadas` del formulario, **que no guardaban nada desde mayo** (las columnas se renombraron a `direccion_texto` y `coordenadas_lat/lng` y el formulario no se actualizó).
- **Decisiones de implementación:** (1) la aprobación de roles desde Filament no abre `UsuarioResource` a la supervisión: la usan quien tiene `supervision` y `adm_usuarios`, y `adm_sistema` sin supervisor competente (decisión del desarrollador del 29 nov). (2) Anular un cierre **no regenera huecos**: volver a publicar un cuadrante publicado no hace nada y el materializador duplicaría; la confirmación lo avisa y va al BACKLOG (bloque 2, E). (3) Columna `anulado_por_id` (no `anulado_por`), como `creado_por_id` y `desactivado_por_id`. (4) Solo se audita la reactivación, no la desactivación (BACKLOG, menores). (5) El aviso de publicación va a los centros activos y se deduplica por título (centro y mes). (6) Reactivar desde la lista de usuarios reactiva solo la cuenta; desde Mi equipo, profesional y cuenta (como al desactivar). (7) En el formulario de centros, el código postal del callejero manda sobre el escrito.
- **Tests:** TF-LHF-27 y 28 (`Modules/Supervision/tests/Feature/Livewire/CasosProfesionalTest.php`), 29 y 30 (`Modules/Usuarios/tests/Feature/ReactivarUsuarioTest.php`), 31 (`Modules/Supervision/tests/Feature/Livewire/ContadorDerivacionesTest.php`), 32 y 33 (`Modules/Usuarios/tests/Feature/ResolverRolFilamentTest.php`), 34 (`Modules/Centro/tests/Feature/TipoCentro/AnularCierreTest.php`, más el cierre del tipo), 35 (`Modules/Agenda/tests/Feature/PublicacionAutomaticaCuadrantesTest.php`), 36 (`Modules/Agenda/tests/Feature/Supervisor/CuadranteSupervisorTest.php`, con su control) y 37 (`Modules/Centro/tests/Feature/TipoCentro/CentroCallejeroTest.php`, más texto libre y directora). Negativos comprobados quitando la restricción: sin la adscripción en `CasosProfesional` falla 28; sin el ámbito en `puedeReactivar` falla 30; sin `puedeResolver` en la acción falla 33; con cierres de hoy anulables o sin `vigentes()` en el calendario falla 34. Regresión de 59 ficheros del código tocado (476 tests: menú, Mi equipo, bandeja de asignaciones, bajas y desactivación, roles, Tipo de Centro y calendario, cuadrantes y slots, auditoría, callejero, backoffice) en verde, con 1 omitido previo. `ui:auditar` sin infracciones; PHPStan limpio en los módulos tocados (una entrada menos en `phpstan-baseline/agenda.neon`: la consulta de tipos de slot que se movió a `MotivoCuadranteVacio`, ya sin el error).

---

## 2026-11-29 — «Calidad de código» en verde: triaje, baseline por módulo y trinquete

Área: transversal (CI, PHPStan). Sin migraciones. Decisión del desarrollador: alternativa E (triaje, corregir lo real, baseline por módulo, trinquete y regla en `CLAUDE.md`).

- **Triaje** de los 324 errores fuera del baseline (179 en código, 145 en tests, análisis local por módulo).
- **Corregido:** `AmbitosTerritorialesRelationManager::guardar()` sin `return` en la rama del error (ahora lanza `Halt`, como `halt()`, y deja de recibir la acción); `static::` sobre métodos privados en cuatro recursos Filament de agenda (`self::`); `mount()` de `VerFichaEncargoPage` y `RepartoCasosPage` autorizan con una llamada explícita en vez de una expresión suelta; comprobaciones de nulo muertas sobre columnas NOT NULL de registros ya guardados (`AmbitoUsuario::gestionaHistoria()` y protegidos, `AvisoPlazasService::avisarPlazaLibre()`); `method_exists(…, 'versiones')` siempre cierto en `SolicitudPrestacionService`; `is_string()` redundante en `OriginalSinDescifrar`. `SolicitudPrestacionPage` pasa al servicio una lista de verdad (`array_values`) al atender una incidencia; el servicio deja de reindexar.
- **Anotaciones:** `@property-read` de los `#[Computed]` que faltaban (`FichaCiudadanoPage`, `CiudadanoPage`, `PlanPage`, `HiloMensajes`, `SolicitudPrestacionPage`, `ActividadesPage`); `RegistroAtencion::$cita_id`; genéricos `$this` en relaciones de Mensajes, `SegmentoPoblacion`, `PrestacionTipoCentro` y el pivote propio en `AreaEncargo::plantillasInforme()`; el closure de `AreaEncargoResource` tipado como `Builder<TipoFicha>`.
- **Baseline:** el antiguo `phpstan-baseline.neon` (503 entradas, casi todas caducadas) se sustituye por `phpstan-baseline/{modulo}.neon` y `tests.neon`: **432 entradas** (236 de código, 196 de tests). `reportUnmatchedIgnoredErrors: true`. Regla en `CLAUDE.md` («Análisis estático») y decisión en `decisiones-tecnicas.md` §2.4.
- **Decisiones de implementación:** (1) los tests se quedan en el mismo análisis, a nivel 6, con su propio baseline, en lugar de una segunda configuración a nivel más bajo (al BACKLOG por si estorban). (2) Se mantienen las guardas de nulo sobre modelos aún sin guardar y en policies, aunque PHPStan las dé por imposibles. (3) Los `nullsafe.neverNull`/`nullCoalesce.*` siguen sin tocarse (BACKLOG). (4) Los `trait.unused` del análisis por módulo no van al baseline: en el análisis completo no salen.
- **Ajuste tras el primer run del CI** (el análisis completo difiere del local en los traits compartidos): `OrdenaPorColumnas::ordenarPorNombreCifrado()` lee `nombre_completo` con `getAttribute()` (el modelo relacionado es genérico; antes el trait no se analizaba por módulo); la entrada de `ActividadesTestSetup` pasa de 5 a 9 (el trait lo usan también tests de Intervención); fuera `tests/*` del `ignoreErrors` de `argument.templateType` (no está en `paths` y el trinquete lo rechaza). Tests de ordenación en verde (53).

---

## 2026-11-28 — Low hanging fruit, fase 3 (auditoría)

Área: Auditoría, autenticación, Usuarios (roles), Intervención (`TipoFicha`). Migración `2026_11_28_100004_audits_sin_modelo_auditado` (`auditable_type` y `auditable_id` nullable). Instrucciones: `docs/instrucciones-cli/2026-11-low-hanging-fruit.md` (L5, L6 y L5/L6 bis).

- **L5:** `AccionAuditEnum` suma `inicio_sesion`, `inicio_sesion_fallido`, `cierre_sesion`, `cambio_contrasena`, `contrasena_asignada` y `permisos_rol`; `AuditService::registrarEvento()` escribe entradas sin ciudadano y con modelo opcional. `App\Services\Auditoria\AuditarAutenticacion` escucha `Login`, `Failed` (con el identificador escrito), `Logout` y `PasswordReset`. `User` registra cada contraseña guardada con usuario autenticado: la propia como `cambio_contrasena` (`CambiarContrasena`, onboarding) y la de otro como `contrasena_asignada` (backoffice, alta incluida), con quién y a quién. Nunca la contraseña ni el hash.
- **L6:** `EditRol` audita los permisos añadidos y quitados con su autor; `CreateRol`, los iniciales. `permisos:comparar-seeder` (`ComparadorPermisosSeeder`, solo lectura) y aviso en la ficha del rol de `RolResource` cuando se aparta del seeder.
- **`TipoFicha`:** `Auditable` y `Versionable`. La versión guarda el schema anterior completo y restaurarla lo devuelve intacto (el `jsonb` de `versiones` reordena las claves de cada campo, sin perder contenido).
- **3.4:** la auditoría de Supervisión (`AuditoriaPage`) solo lista filas con `ciudadano_id`: los eventos nuevos no aparecen allí, solo en `AuditResource`. Sin cambios.
- **Decisiones de implementación:** (1) el listener no vive en `app/Listeners` sino en `app/Services/Auditoria` y se suscribe a mano, para no duplicarlo con el descubrimiento automático de Laravel; (2) las contraseñas se auditan en el modelo `User`, un solo punto para el cambio propio y la asignación, en lugar de en cada pantalla; sin usuario autenticado (seeders, consola) no se registra; (3) `inicio_sesion_fallido` guarda el usuario si el identificador existe; (4) el aviso del rol va en la ficha (subtítulo de `EditRol`), no en el listado.
- **Tests:** TF-LHF-18 a 25 (`tests/Feature/Auditoria/AutenticacionYRolesTest.php`) y TF-LHF-26 (`Modules/Intervencion/tests/Feature/TipoFichaTest.php`). Regresión en verde: auditoría (observer, servicio, recurso), autenticación, panel de Filament, prestaciones, unidades de convivencia, vínculos de documentos, profesionales, fichas y su versionado. PHPStan sin avisos nuevos en los ficheros tocados.

---

## 2026-11-28 — Low hanging fruit, fase 2 (seguridad y privacidad)

Área: Intervención (apuntes, prescripciones), Usuarios (permisos), Ciudadanía (documentos de identidad), backoffice (tests). Migraciones `2026_11_28_100002_quita_permisos_de_apuntes_a_tramitacion` y `2026_11_28_100003_documentos_identidad_forma_canonica` (se aplican con el despliegue; en staging la primera retira 5 permisos a `tramitacion`, con 3 usuarios, y la segunda no cambia ninguna de las 13 filas). Instrucciones: `docs/instrucciones-cli/2026-11-low-hanging-fruit.md` (L1 a L4 y L3 bis).

- **L1, `ApuntePolicy::view`:** privado, solo su autor; no privado, su autor, quien pasa `HistoriaSocialPolicy::view` sobre su historia o quien lo ve por su encargo (`ActuacionesEncargo::esVisible()`). Antes del cambio: ningún punto del código de producción llamaba a `view` sobre un apunte (las pantallas autorizan al abrir la Historia Social y filtran con `visiblesParaUsuario()`; los cuatro `withoutGlobalScopes()` de apuntes ya filtran por historia o visibilidad), así que nadie pierde acceso en los flujos actuales: la regla cierra los usos futuros. Retirada la policy heredada `Modules\Usuarios\Policies\ApuntePolicy` (y su test); los tests de apuntes de `tests/Feature/AutorizacionDatosTest.php` pasan al modelo real.
- **L2:** la migración retira a `tramitacion` `apunte.leer`, `apunte.leer_propio`, `apunte.leer_ajeno`, `atencion.crear` y `atencion.leer_ajeno` (idempotente, con recuento en el log); `RolesSeeder` no se los da. `RolesSeeder::ROLES` pasa a público (lo usa el test y lo usará el comparador de la fase 3).
- **L3 y L3 bis, `PrescribirRecursoModal`:** desde un plan (página del plan, `planContextoId`; o un objetivo o seguimiento, que reenvían su `planId` desde `SolicitarPrestacion`) exige poder editar el plan y guarda `plan_intervencion_id`, que pasa a la prestación de la persona. Desde la Historia Social, con un plan activo se liga a él; con varios, el paso 3 pide elegirlo; sin poder editar el plan, rechazo. Sin plan activo, prescripción sin plan si gestiona la historia (`historia.editar` y `AmbitoUsuario::gestionaHistoria()`). Comprobación al abrir y al confirmar (plazas y sesiones), además de R1; el compromiso tiene que ser del plan de la prescripción. Antes, toda prescripción se guardaba sin plan y sin comprobar permisos.
- **Agendas con ámbito (paso 2.4):** ya estaban filtradas desde el 24 nov (`99f9eb2`, `AmbitoGestionUsuarios::limitarPorCentro`); la entrada del BACKLOG estaba desfasada. Se añade la comprobación por URL directa.
- **L4, documentos de identidad:** `NormalizadorCiudadano::documentoCanonico()` (mayúsculas, sin espacios, guiones, puntos ni barras) es el único normalizador: `CiudadanoIdentificador` guarda así el valor al crear o cambiarlo y `hashDe()` calcula sobre esa forma, de modo que buscador, citas, matching y cita externa encuentran el documento se escriba como se escriba. `documento()` deja de dar el NIE con guiones. Migración de datos en una transacción, con el cast del modelo y recuento en el log.
- **Decisiones de implementación:** (1) «plan activo» es el estado `activo` (no borrador ni en revisión); un plan de contexto (desde la página del plan) vale en cualquier estado si se puede editar. (2) Al abrir desde la Historia Social con varios planes, basta con poder editar alguno; al confirmar, el elegido. (3) El plan que trae el evento de apertura vale solo para esa apertura (`planEventoId`), para que una apertura posterior desde la herramienta de la Historia no lo herede. (4) La comprobación sin plan no admite historias sin UO (la de `HistoriaSocialPolicy::update` sí); no hay historias sin UO en uso. (5) `L4` sin vuelta atrás en la migración: la forma original no se conserva.
- **Tests:** TF-LHF-04 a 08 (`Modules/Intervencion/tests/Feature/Seguridad/ApunteVisibilidadTest.php`; con la policy anterior fallan 05, 06 y 07), TF-LHF-09 (`tests/Feature/Permisos/TramitacionSinApuntesTest.php`), TF-LHF-10 a 12 y varios planes (`Modules/Intervencion/tests/Feature/Seguridad/PrescripcionPlanTest.php`), TF-LHF-13 y 14 (`tests/Feature/BackofficeAmbitoTest.php`), TF-LHF-15 a 17 (`tests/Feature/Acceso/DocumentoCanonicoTest.php`; con el modelo anterior fallan 15 y 16). Regresión en verde: prescripciones (4 ficheros), apuntes y encargo, acceso al expediente, búsqueda por documento, canal externo de citas, alta y ficha del ciudadano, personas protegidas, backoffice. `ui:auditar` sin infracciones; PHPStan sin avisos nuevos en los ficheros tocados.

---

## 2026-11-28 — Low hanging fruit, fases 0 y 1 (calidad, tests y código muerto)

Área: transversal (CI, PHPStan, tests), Agenda, Ciudadanía (rutas), Documentos (seeders), staging. Migración `2026_11_28_100001_retira_catalogo_documento_tipo` (aplicada en staging con el despliegue: 7 filas → 0). Instrucciones: `docs/instrucciones-cli/2026-11-low-hanging-fruit.md` (L1 a L12 confirmadas el 28 nov).

- **Fase 0 (informe, sin código):** suite nocturna con solo los 2 fallos de fecha conocidos; el planificador corre (en el crontab de `jupiter`, no de `www-data`; `publicar-cuadrantes` el 20 nov, `CitaCierreJob` de lunes a viernes); `APP_DEBUG=true`; ninguna prestación de derivación; plantillas #1 y #2 en la UO 2, que llega a los 3 centros; 13 documentos de identidad, ninguno cambia con la forma canónica y sin colisiones; un cierre de calendario no cancela citas ni retira slots; recuento de PHPStan por identificador (732). Decisiones nuevas del Delegado Digital tras el informe, en la tabla «Decisiones tras el informe de la fase 0» de las instrucciones.
- **PHPStan (L7):** `ignoreErrors` acotados en `phpstan.neon` (`argument.templateType` en `Modules/*/tests/*` y `tests/*`; `larastan.noEnvCallsOutsideOfConfig` en `Modules/Documentos/config/documentos.php`) y 20 entradas equivalentes retiradas del baseline (504 quedan). Corregido lo mecánico: 24 `?->` a la izquierda de `??` (equivalentes: `??` también absorbe el null intermedio), los PHPDoc iterables de los cuatro componentes de Agenda y `HistorialCitasFicha::grupos()`. Larastan 3.10 → 3.14.0 y PHPStan 2.2.1 → 2.3.7, medido antes y después.
- **Recuento:** 733 avisos en el CI antes; 316 tras los cambios con las versiones anteriores; **328 con las nuevas** (+12: desaparecen falsos positivos de `vigentes()`/`role()` y aparecen `assertSame` «siempre cierto» en tests, un `catch` muerto y varios `return.type`). Desglose local (327): `argument.type` 82, `property.notFound` 57, `return.type` 27, `nullsafe.neverNull` 23, `method.notFound` 23, `method.alreadyNarrowedType` 12, `property.nonObject` 12, `missingType.iterableValue` 10, `staticClassAccess.privateMethod` 10, `notIdentical.alwaysTrue` 8, `staticMethod.notFound` 7, `argument.templateType` 6 (fuera de tests), `nullCoalesce.expr` 6, `missingType.generics` 6, otros 38. **«Calidad de código» sigue en rojo**; no se amplía el baseline (BACKLOG).
- **Pint:** `quality.yml` ejecuta `pint --test` y ya no commitea formato (permiso `contents: read`). Formateados 4 ficheros que venían sin formato.
- **Tests:** `CuadranteSupervisorTest` con reloj fijo en un lunes (`Carbon::setTestNow()` en `setUp`, antes de crear las fixtures) y vuelta a la hora real en `tearDown`; pasa en sábado real (TF-LHF-02). TF-LW-NAV-03 crea su plan activo y deja de ser incompleto (TF-LHF-03). TF-AUTH-17 ya estaba corregido (27 nov, TF-LHF-01).
- **Código muerto (L11):** retirados el sidebar `agenda.supervisor.sidebar` (con TF-AGS-11 y TF-AGS-14, que solo lo probaban a él) y el middleware `AuditarAccesoCiudadano` con su alias y sus referencias en las rutas de Ciudadanía (no registraba nada). `TiposDocumentalesSeeder` lleva la lista de tipos (`APORTADOS`) y no lee el catálogo; `DocumentosSeeder` ya no lo siembra; la migración borra el grupo `documento.tipo` y desactiva `informe_generado` (sin documentos). TF-DOC-31 adaptado. Documentación de auditoría y roles al día.
- **Staging (L12):** `APP_DEBUG=false` en el `.env` y `config:cache`; un 500 muestra «Se ha producido un error — VIDA360» sin traza. Se mantiene tras el despliegue.
- **Decisiones de implementación:** (1) `Modules\Usuarios\Policies\ApuntePolicy` no se retira en esta fase: `tests/Feature/AutorizacionDatosTest.php` la usa con el modelo heredado `App\Models\Apunte`, y al pasarlos al modelo real el test de tramitación fallaría hasta L1; se retira en la fase 2. (2) Los `nullsafe.neverNull` sin `??` no se tocan (pueden ser nulos en ejecución). (3) El reloj de `CuadranteSupervisorTest` se fija para toda la clase, no solo en los dos tests: las fixtures se crean en `setUp`. (4) Larastan fijado a 3.14 como pedían las instrucciones (existe la 3.15).
- **Verificación:** tests tocados en verde (Cuadrante, Ausencias, TiposDocumentales, Ciudadanía Livewire, buscador, navegación); suite completa en GitHub en verde (run 46197884850); despliegue en verde.

---

## 2026-11-27 — «Mis casos» como listado único

Área: Intervención (`/intervencion/casos`). Sin migraciones. Petición del desarrollador: en el CIAM, la TS veía arriba sus casos de referencia y abajo «Otros planes de los que soy responsable» (los PIA), con las mismas personas en las dos tablas.

- **Listado único:** una fila por Historia Social, sea el profesional su referencia (asignación vigente) o responsable de un plan en curso (no cerrado). La definición sale a `Modules\Intervencion\Queries\MisCasosQuery` (`referencias()`, `historias()`), que usan el listado y el contador del menú (`IntervencionSidebarDataService::misCasosCount()`, que antes solo contaba referencias). Fuera la tabla inferior (`otrosPlanes`, `ordenarOtros`).
- **Columna «Planes»:** sustituye a «PISO» y a «Especializados». Muestra todos los planes en curso de la persona, de cualquier centro y responsable, por el nombre de su tipo de plan (el principal primero), coloreados por su estado (`EstadoPlan::tono()`), con centro y estado en el `title` y enlace al plan si la policy lo permite; «—» sin planes en curso.
- **Filtro «Planes»:** sustituye a los de PISO y de especializados: «Todos los planes», «Con {tipo}» por cada tipo de plan activo y «Sin plan en curso» (`filtroPlanes`).
- **Nombres:** la persona se pinta con `PresentacionPersona::paraListado()` (`personasDelPage`, antes `ciudadanosDelPage`), y la búsqueda y el orden por nombre usan ese mismo nombre visible.
- **Decisiones de implementación:** (1) el próximo seguimiento de la fila es el más cercano de los planes que lleva el profesional (los que tiene como responsable y el principal si es la referencia): el de un plan de otro profesional sale en «Planes» pero no marca su urgencia; (2) «Inicio» es la fecha más antigua de las dos vías; (3) «en curso» es todo lo no cerrado (incluye en revisión, que la tabla inferior perdía por usar `vigentes()`); (4) se retiran la columna y el filtro de especializados porque los cubren «Planes» y su filtro; (5) la cabecera ya no lee `configuracion.nombre_plan_asp` (al BACKLOG como código muerto).
- **Tests:** TF-LW-CAS-11 a 17 en `MisCasosListadoUnicoTest` (nuevo), con negativos comprobados (sin la vía del plan fallan 12, 15, 16 y 17). Adaptados TF-LW-CAS-03, 05 y 10 de `MisCasosPageTest` (filtro y columna nuevos), los que identificaban la fila por `plan_id`, TF-CIR-02 de `PlanTipoTest` (retirado TF-LW-CAS-ORD-03, la tabla ya no existe) y TF-LW-NAV-04/05. Regresión en verde (91 tests); `ui:auditar` sin infracciones; PHPStan sin avisos en los ficheros tocados.

---

## 2026-11-27 — Test inestable TF-AUTH-17

Área: autenticación (tests). Sin migraciones.

- Suite completa tras el push de la usabilidad (run 46017543318): 1 fallo de 1934, TF-AUTH-17, el test inestable anotado en el BACKLOG (`assertDontSee('JU')` encontraba «JU» en el token CSRF aleatorio). Ahora compara solo el contenido de los avatares (`op-avatar`). Retirado del BACKLOG.

---

## 2026-11-27 — Usabilidad de la Historia Social, ronda 1 (U1 a U5)

Área: Intervención, Centro (prescripciones), Auditoría, transversal (nombres). Sin migraciones. Instrucciones: `docs/instrucciones-cli/2026-11-usabilidad-historia-social.md` (revisión del Delegado Digital del 27 nov sobre la HS 906 con `ts1.ciam`).

- **Paso 0:** suite completa en verde antes de empezar (run 46003466363). HS 906 (persona 956): PIA vigente, `tiposAbribles()` vacío para `ts1.ciam` en el CIAM Puente de Vallecas; la cancelación de la prescripción 209 (12:11) no estaba en `audits`. Inventario de 12 modelos del expediente sin auditar; el Delegado Digital confirmó auditar los cuatro grupos.
- **U1 «+ Abrir plan»:** regla de A1.5 extraída a `Modules\Intervencion\Services\Planes\TiposPlanAbribles::para()`; la usan `PlanPage::tiposPlanes()` (mismo comportamiento) y el nuevo computed `CiudadanoPage::puedeAbrirPlan`. Sin tipos abribles, la creación enseña además «Volver a la Historia Social».
- **U2 prescripciones:** la banda muestra «recurso · estado» y abre una modal de resumen (prestación, destino y centro, plaza, estado, lista de espera, fechas, plan con enlace si se ve, compromiso, autor, notas). `Prescripcion` gana las relaciones `prestacion()`, `planIntervencion()`, `sesionActividad()` y `coleccionPlazas()` (para cargar el destino con eager loading; `destino()` elige la que toca), `nombreRecurso()`, `centroDestino()` y `etiquetaEstado()`.
- **U2.1 y U2.2 cancelación:** en la modal, con motivo obligatorio (≥ 10 caracteres) que sustituye al texto fijo. Nueva `Modules\Centro\Policies\PrescripcionPolicy::cancel` (en curso, ve la Historia Social y puede actuar en su centro activo, RN-15), comprobada al mostrar el botón y al ejecutar, más `exigirActuacion()`. La lógica sale del componente a `PrescripcionService::cancelar()` (ya existía, transaccional y con la baja de la inscripción), que ahora también cancela la entrada activa de la lista de espera.
- **U3 auditoría:** contrato `AuditableModel::resumenAuditoria()` con implementación genérica en `Auditable`; `AuditObserver` guarda el resumen en `contexto['resumen']` al escribir (U3.1). Resúmenes propios en prescripción, apunte (por `TipoApunte::conArticulo()`), plan, ficha, escala y documento. Nuevos auditables: `Prescripcion`, `InscripcionSesion`, `PlanObjetivo`, `PlanActuacionAyuntamiento`, `PlanActuacionCiudadano`, `PlanParticipante`, `PlanFichaDiagnostico`, `SeguimientoPlan`, `PisoFirmado` (estos por el plan, trait `CiudadanoDelPlan`), `UnidadConvivencia` (sin `ciudadano_id`), `UnidadConvivenciaMiembro` y `CiudadanoRelacion`. `lang/es/auditoria.php` con `modelos`, `campos`, `campos_protegidos`, `campos_ocultos` y `valores`. Widget con resumen y entradas que abren el drawer `DetalleAccesoDrawer` (detalle con cambios campo a campo, «Otra UO», «Ver todo» paginado con «Solo modificaciones»); `App\Support\Auditoria\ClasificacionAcceso` y `CambiosAuditoria`.
- **U4 nombres:** `nombreVisible()` en lugar de `name` en el timeline y la modal de apunte de la Historia Social, el widget de accesos, la ficha de valoración, las fichas de la persona, las actuaciones del encargo, el historial de informes, el PISO firmado, las excepciones de agenda, las atenciones de la ficha y la fuente `nombre_profesional` de los informes; eager loading de `profesional` donde hacía falta.
- **U5:** fuera la barra «Apuntes / Prestaciones activas / Último contacto» y sus computed `statApuntes`, `statPrestaciones` y `statUltimoContacto`. TF-SOL-32 y 37 comprueban ahora la misma regla sobre el modelo.
- **Decisiones de implementación:** (1) relaciones `BelongsTo` por tipo de destino en lugar de `morphTo`, porque un `morphMap` global cambiaría el `auditable_type` de la auditoría; (2) se reutiliza `PrescripcionService::cancelar()` en lugar de crear `CancelarPrescripcion`, porque ya era transaccional y además daba de baja la inscripción (el componente no lo hacía); (3) en el drawer, el contenido de `campos_protegidos` y de los atributos cifrados se indica sin valor (también el de apuntes no privados), porque la visibilidad de la auditoría no coincide con la de los apuntes (p. ej. la supervisión ve los accesos y no los apuntes); (4) la lista de espera solo se cancela si su entrada está activa; (5) la unidad de convivencia se audita sin persona y sus miembros con la suya.
- **Tests:** TF-USA-01 a 16 en `Modules/Intervencion/tests/Feature/Usabilidad/` (`AbrirPlanTest`, `PrescripcionesHistoriaTest`, `AuditoriaAccesosTest`, `NombreYEstadisticasTest`), en verde; negativos comprobados (TF-USA-01, 07, 09, 13 y 15 fallan sin su protección). TF-REC-E02 pasa al flujo nuevo. Regresión de los 79 ficheros de test que ejercitan el código tocado (773 tests): 6 fallos por tests que fijaban el comportamiento anterior, corregidos (TF-EAC-31 y TF-SDE-29 esperaban el correo del autor, el error de U4; tres de `AccesosExpedienteTest` buscaban `<div data-acceso>` y la entrada es ahora un botón; TF-STG-12 esperaba «+ Abrir plan» con el PIA vigente, el caso de la HS 906). `npm run build` y `ui:auditar` sin infracciones.
- Al BACKLOG: pantalla «Resumen de la persona» y restos de la ronda (filas múltiples por escritura, identificadores sin traducir, unidad de convivencia sin persona).

---

## 2026-11-27 — Revisión completa del BACKLOG

Área: documentación. Sin código.

- Retiradas las 25 entradas ya marcadas como cerradas (su historia está en los CHANGELOG y en git) y las sub-viñetas tachadas de las entradas abiertas. Nueva norma en la cabecera: lo cerrado se retira.
- Retiradas por obsoletas, comprobado contra el código y la BD compartida: slugs nulos en `tipos_actividad` (no queda ninguno), filtro por segmento de `SelectorPrestacionesCentro` (el componente ya no existe), aplicación de escalas (existe `RegistrarEscalaPage`), resolver del TSR de `PrescripcionService` (conectado en `IntervencionServiceProvider`), migración a `larastan/larastan` (hecha), paleta antigua del tema de Filament, clases sin definir de las vistas públicas y tests con fallo previo de la migración a Bootstrap (resueltos), relaciones de la ficha fuera de la UO (`CiudadanoPolicy::editarRelaciones`) y autor de `VerFichaPage` (`Ficha::profesional()`, 27 nov).
- «Cuatro ojos» y «Destinatario de la alerta supervisada de roles» fundidas en «Aprobación de roles: pendientes»; la viñeta de CI de la fase 5, en la entrada de «Calidad de código».
- Puestas al día: encargo profesional (bloque F hecho, descarte de borradores hecho, pre-relleno en las fichas de la persona), callejero (implementado; ámbitos de staging aún vacíos), Madurez personal (#4 ya no existe), planes sin tipo (0 de 50), bandeja de mensajes de `consulta_basica` (ahora por permiso), BDC frente al adaptador `callejero`, `CiudadanoPage` (1.592 líneas), baseline de PHPStan (523 entradas), dependencias de «Requisitos de acción» (todas resueltas), tipo `actividad` del registro de atención y casos de `abogada.ciam` (siguen pendientes).
- De 975 a 703 líneas.

---

## 2026-11-27 — «Asignar a este centro» en la ficha del ciudadano

Área: Ciudadanía / asignación de centro. Sin migraciones.

- Con «Sin centro asignado», la tarjeta «Centro y referencia» de la ficha ofrece «Asignar a este centro» (con confirmación). Asigna la persona al centro activo del usuario por libre elección (`AsignacionCentroService::asignarPorEleccion`, modo `eleccion`, con quién la registró).
- **Decisión del desarrollador:** solo en centros de libre elección (CIAM). En los centros por domicilio no se ofrece: siguen RN-04 y RN-09 (bandeja del supervisor).
- **Decisiones de implementación:** exige además poder editar a la persona (`update` de `CiudadanoPolicy`) y poder actuar en el centro (RN-15); no se ofrece al profesional de encargo ni si la persona tiene algún centro vigente; el servidor recalcula la condición en la acción (403 si no se cumple). Documentado en `modulo-asignacion.md`, RN-01.
- **Tests:** `Modules/Centro/tests/Feature/Asignacion/AsignarDesdeFichaTest.php` (3), en verde; el negativo falla si se quita la condición de libre elección. Regresión de la ficha (`FichaCiudadanoPageTest`, `FichaPorRolTest`, `FichaAtencionTest`) en verde; `ui:auditar` sin infracciones.

---

## 2026-11-27 — Test inestable de versiones de Prestaciones

Área: Prestaciones (tests). Sin migraciones.

- Suite nocturna 45981771939 (sobre `038bec5`): 1 fallo de 1905, `PrestacionesTest::multiples_ediciones_generan_multiples_versiones`. `Versionable::versiones()` ordena por `created_at` desc y el `orderBy('id')` del test solo desempataba; si las ediciones caían en segundos distintos, el orden salía invertido. Corregido con `reorder('id')` en el test. En verde.

---

## 2026-11-27 — «¿Olvidaste tu contraseña?»: aviso a la supervisión del centro

Área: autenticación / Mensajes. Sin migraciones.

- **Atajo sin correo** (VIDA no envía correos; BACKLOG): el enlace del login lleva a `/contrasena-olvidada` (`ContrasenaOlvidadaController`, rutas `contrasena.olvidada` y `.enviar`, solo invitados). Con el correo de la cuenta, `App\Services\Auth\AvisoContrasenaOlvidada` crea un **aviso** «Usuario bloqueado: no recuerda su contraseña» para la supervisión de las UO del usuario y para `adm_usuarios` cuyo ámbito incluye alguna (si no hay nadie, `adm_sistema`). El texto pide comprobar la identidad en persona, asignar la contraseña nueva en el backoffice y no enviar contraseñas por mensaje.
- **Decisión del desarrollador:** solo se avisa; la supervisión no restablece contraseñas.
- **Decisiones de implementación:** misma respuesta exista o no la cuenta (no revela qué correos tienen acceso); cuentas desactivadas sin aviso; no se repite el aviso de una cuenta en una hora; máximo 5 intentos por IP y hora; correo sin distinguir mayúsculas.
- **Tests:** `tests/Feature/Auth/ContrasenaOlvidadaTest.php` (5), en verde; negativo de los destinatarios comprobado.
- Al BACKLOG: envío de correos (recuperación estándar, avisos) y política de contraseñas actualizada.

---

## 2026-11-27 — Desplegable del usuario: puesto y cambio de contraseña

Área: interfaz operativa (barra superior) y autenticación. Sin migraciones.

- **Desplegable del usuario** (`components/layouts/operativo-shell.blade.php`): bajo el nombre muestra el **puesto** (cargo del profesional: «Trabajador/a social», «Director/a»…) en lugar del nombre técnico del rol (`intervencion`, `consulta_basica`). Los perfiles técnicos sin profesional no muestran nada debajo del nombre.
- **Cambiar contraseña:** entrada nueva en el desplegable y página `App\Livewire\CambiarContrasena` (ruta `cuenta.contrasena`, `/mi-cuenta/contrasena`, con `auth`). Pide la contraseña actual y la nueva dos veces; la guarda el cast `hashed`; cierra las demás sesiones del usuario (tabla `sessions`) y renueva la actual.
- **Decisión de implementación (no había política definida):** mínimo 12 caracteres con letras y números, distinta de la actual. Sin consulta a servicios externos de contraseñas filtradas (ningún dato sale a terceros).
- Rótulo de sección «Mi cuenta» y «Ficha del ciudadano» para las fichas de la persona en `layouts/operativo`.
- **Tests:** `tests/Feature/Auth/MenuUsuarioYContrasenaTest.php` (6), en verde; negativo del puesto comprobado. Regresión de `tests/Feature/Auth`, `Inicio` y `Ui`. `ui:auditar` sin infracciones.
- **Suite completa tras el push de los bloques D y E** (run 45977478107): un fallo, `ConfiguracionEfectivaTest` TF-TCE-25, que comparaba con todos los tipos de ficha activos (ahora incluye la ficha inicial de la persona). Corregido: compara con los de valoración.
- Al BACKLOG: auditar los cambios de contraseña y el login, recuperación de contraseña y política definitiva (pendiente de la integración con el directorio corporativo).

---

## 2026-11-27 — Ficha sociodemográfica: ficha inicial (bloque E) y cierre de las instrucciones

Instrucciones: `docs/instrucciones-cli/2026-11-ficha-sociodemografica.md`, bloque E y cierre (instrucciones cerradas: paso 0 y bloques A a E).

- **`FichaSociodemograficaSeeder`** (Intervención, también en `DatabaseSeeder`): tipo «Datos sociodemográficos», `codigo = sociodemografica`, uso persona, diez campos voluntarios (país de nacimiento, nacionalidad y segunda nacionalidad sobre `comun.pais`, año de llegada, idioma principal, estudios, situación laboral, ingresos netos mensuales en €, número de pagas y fecha de referencia de los ingresos). Idempotente por `codigo`: no toca un tipo ya existente.
- **Migración de datos** `2026_11_27_200001`, que la siembra al desplegar (después de los catálogos oficiales).
- **Tests:** `FichaInicialTest` (TF-SDE-32 a 34), en verde; negativo de 33 comprobado. Adaptados `TipoFichaTest` H01 y `ConfiguracionTest` G02 y G03 (contaban todos los tipos de ficha; ahora existe la inicial en toda BD) y `FichaPersonaInterfazTest` (desactiva la inicial).
- **Documentación de cierre:** `modulo-intervencion.md` §4.2 y §4.5 (tipo `catalogo`, `codigo`, uso persona, `ciudadano_id`, `no_contesta`, cifrado), `modulo-ciudadania.md` §3.5 (tarjeta y permisos), `modulo-usuarios-permisos.md` §4.4, `roles-consulta-basica-tramitacion.md` §3.1 y §5, `documentacion-proyecto.md` (catálogos), `decisiones-tecnicas.md` §19.1 (hecho y aplazado), `CLAUDE.md` §6.
- **Decisiones:** sin lógica condicional (el schema no la admite) y sin límites en los números (año de llegada): BACKLOG.

---

## 2026-11-27 — Ficha sociodemográfica: interfaz de las fichas de la persona (bloque D)

Instrucciones: `docs/instrucciones-cli/2026-11-ficha-sociodemografica.md`, bloque D. Sin migraciones.

- **Tarjeta en la ficha del ciudadano:** componente `Modules\Intervencion\Http\Livewire\FichasPersona` (`<livewire:intervencion.fichas-persona>`), una tarjeta por tipo de uso persona (activos, y los inactivos con fichas de la persona, en lectura). Situación vigente con etiquetas, fecha y autor, o «Sin datos registrados»; «No desea contestar»; aviso de borrador; botón «Registrar», «Actualizar» o «Continuar borrador» (con `crearDePersona` y centro en el que actuar, R1); historial desplegable. `FichaCiudadanoPage::puedeVerFichasPersona` (`FichaPolicy::verDePersona`). Mostrar la situación vigente queda auditado como lectura.
- **Página de registro** `RegistrarFichaPersonaPage` (ruta `intervencion.fichas-persona.registrar`, permiso `ciudadano.registrar_fichas_persona`): aviso de que todo es voluntario, pre-relleno desde la vigente con aviso de valores de catálogo que ya no se pueden elegir, retoma del borrador pendiente, «No desea contestar» por campo (vacía y deshabilita el campo), notas, «Completar» y «Guardar borrador».
- **Página de lectura** `VerFichaPersonaPage` (ruta `intervencion.fichas-persona.ver`, permiso `ciudadano.leer_fichas_persona`), sobre `ver-ficha-page`: cabecera «Datos de la persona» (`MuestraFicha::rotuloFicha()`), marca «Borrador» y «No desea contestar». Ficha de otra persona → 404; lectura auditada.
- **`<x-ficha.campos>`:** prop opcional `noContesta` (casilla por campo con `fieldset` deshabilitado). **`Ficha::camposConValor()`** (con `no_contesta`), usado por `MuestraFicha` y la tarjeta.
- **Corregido:** `Ficha` no tenía relación `profesional()`; la ficha en lectura mostraba siempre «—» como autor.
- **Tests:** `FichaPersonaInterfazTest` (TF-SDE-26 a 30, 29 bis y 29 ter), en verde; negativos de 27, 28 y «No desea contestar» comprobados. Regresión de fichas, valoración, ficha en lectura, solicitudes, encargo y ficha del ciudadano. `ui:auditar` sin infracciones.
- **Decisiones de implementación:** ver «Hecho el 27 nov 2026» del bloque D en las instrucciones (tipos inactivos con fichas, un solo borrador por tipo, se mantienen los «No desea contestar» al actualizar, las notas no se copian).

---

## 2026-11-27 — Ficha sociodemográfica: fichas de la persona y cifrado de fichas (bloque C)

Instrucciones: `docs/instrucciones-cli/2026-11-ficha-sociodemografica.md`, bloque C.

- **Cifrado de todas las fichas** (decisión del desarrollador): `datos` (`encrypted:array`, columna de jsonb a texto) y `notas` (`encrypted`). Migración `2026_11_27_100001`, que cifra las fichas existentes y sus versiones.
- **`Versionable` y `AuditObserver`** copian el estado anterior con los atributos cifrados sin descifrar (`App\Support\Cifrado\OriginalSinDescifrar`); antes `getOriginal()` los dejaba en claro en `versiones` y en `audits.datos_antes`.
- **Fichas de la persona:** migración `2026_11_27_100002` (`fichas.ciudadano_id`, `no_contesta`, CHECK `fichas_persona_sin_historia`); `Ficha::ciudadano()`, `dePersona()`, `vigentePara()`, `esDePersona()`, guarda `exigirCoherenciaDePersona()`; `TipoFicha::dePersona()`.
- **`FichaPersonaService`** (`registrar`, `corregir`, `registrarLectura`), con RN-15, validación de tipos (`ValidadorDatosFicha::validarTipos()`) y de claves, «No desea contestar» y sin apunte. `ValoracionService` y `SolicitudPrestacionService::crear()` rechazan los tipos de uso persona.
- **Permisos:** `ciudadano.leer_fichas_persona` (intervención, supervisión, consulta básica) y `ciudadano.registrar_fichas_persona` (intervención, consulta básica); migración `2026_11_27_100003`, `PermisosSeeder` y `RolesSeeder`. **`FichaPolicy`:** vía persona; protegidas por permisos (`historia.leer` o `colectivo_protegido.aprobar_acceso` para leer, `historia.leer` para registrar).
- **Tests:** `FichaPersonaTest` (TF-SDE-18 a 25, 24 bis, 26 y 28 en la policy, cifrado), en verde; negativos comprobados. `FichaVersionadoTest` I03 adaptado (la versión guarda los datos cifrados). Regresión de 57 ficheros (fichas, versiones, auditoría, permisos): 562 en verde.
- Al BACKLOG: auditorías antiguas con `datos_antes` en claro y analítica que tendrá que descifrar.

---

## 2026-11-27 — Ficha sociodemográfica: tipo de campo «catálogo» (bloque B)

Instrucciones: `docs/instrucciones-cli/2026-11-ficha-sociodemografica.md`, bloque B.

- **Migración** `2026_11_26_200003`: `tipo_fichas.codigo` (único, nullable). Se aplica con el despliegue.
- **`TipoFicha`:** tipo de campo `catalogo` (grupo con al menos dos valores vigentes; con fichas no se cambia el grupo), uso `persona` (ningún campo obligatorio), `codigo` validado (formato, único, inmutable con fichas). Corregido el docblock que hablaba de visibilidad condicional.
- **`TipoFichaResource`:** columna y campo `codigo`, uso «Ficha de la persona», bloque «Catálogo» con los grupos disponibles, «obligatorio» oculto para uso persona.
- **Selector con búsqueda:** `App\Livewire\Fichas\SelectorCatalogo` en `<x-ficha.campos>`; guarda la clave.
- **Validación en el servidor:** `App\Support\Fichas\ValidadorDatosFicha` en `ValoracionService` y `SolicitudPrestacionService::guardarDatos()`; `SolicitudPrestacionPage` deja pasar la `ValidationException` al campo.
- **Visualización única:** `App\Support\Fichas\ValorCampo::mostrar()` en `MuestraFicha`/`ver-ficha-page`, el modal de apunte de `CiudadanoPage`, la tarjeta de diagnóstico de `plan-page` (ahora con etiquetas) y `pdf/plan`.
- **Pre-relleno:** `Ficha::prerellenarConAvisos()`; `prerellenarDesde()` vacía las claves no vigentes.
- **Tests:** `Modules/Intervencion/tests/Feature/FichaPersona/CampoCatalogoTest.php`, TF-SDE-09 a 17, 09 bis y 31, en verde; negativos 10, 11, 13, 16 y 17 comprobados. Regresión de fichas, valoración, ficha en lectura, plan, modal de apunte, solicitudes, encargo y citas, en verde. `ui:auditar` sin infracciones.
- **Decisiones de implementación:** ver «Hecho el 27 nov 2026» del bloque B en las instrucciones (formato de fecha como parámetro, unidad fuera de `ValorCampo`, umbral de 30 valores para listar entero, `prerellenarConAvisos()` como método nuevo).

---

## 2026-11-26 — Ficha sociodemográfica: catálogos versionados y carga oficial (bloque A)

Instrucciones: `docs/instrucciones-cli/2026-11-ficha-sociodemografica.md`, bloque A.

- **Migraciones:** `2026_11_26_200001` (columnas `vigente_desde`, `vigente_hasta`, `atributos`, `equivalencias`, `fuente` en `catalogos_sistema`) y `2026_11_26_200002` (carga de los catálogos comunes). Se aplican con el despliegue (la BD local es la de staging).
- **`CatalogoSistema`:** casts, `@property` nuevas, scope `vigentes(?Carbon)`, `deGrupo()`/`opcionesParaSelect()` sobre vigentes y `etiquetaDe()` (etiqueta aunque no esté vigente).
- **Fuentes** en `vida/database/data/catalogos/fuentes/` (originales tal cual, `README.md` y `fuentes.json`): M49 en español, glosario de Eurostat (UE-27), CNED-A 2014 y correspondencia CINE-2011, diseño de registro de la EPA 2026, ISO 639-3 de SIL y CLDR 49 `es`.
- **`php artisan catalogos:normalizar`** (`NormalizadorCatalogos`, `LectorXlsx`): genera `comun.pais.csv` (248), `comun.nivel_estudios.csv` (24), `comun.situacion_laboral.csv` (9) y `comun.idioma.csv` (368).
- **`CargaCatalogosOficiales`** (`paises()`, `nivelesEstudios()`, `situacionesLaborales()`, `idiomas()`, `todos()`, `cargar()`), con `ResultadoCargaCatalogo`; **`CatalogosOficialesSeeder`** en `DatabaseSeeder`.
- **Tests:** `tests/Feature/Catalogos/CargaCatalogosOficialesTest.php`, TF-SDE-01 a 08 y 07 bis, en verde; negativos 04, 05 y 06 comprobados rompiendo cada protección. Regresión de los 11 ficheros de test que usan el catálogo, en verde.
- **Decisiones de implementación:** `vigente_hasta` inclusivo (ayer al desaparecer); un valor que vuelve a la fuente recupera la vigencia; comparación de jsonb sin orden; lector OOXML propio en lugar de PhpSpreadsheet; idiomas vivos con 639-1 o 639-2 (368), tres con el nombre de SIL en inglés por falta de nombre en CLDR.

---

## 2026-11-26 — Ficha sociodemográfica: paso 0 (verificación)

Instrucciones: `docs/instrucciones-cli/2026-11-ficha-sociodemografica.md` (revisadas por el desarrollador). Sin código.

- **Requisitos:** suite nocturna en verde; bloque B del encargo cerrado.
- **Inventario:** las fichas se crean en `ValoracionService` y `SolicitudPrestacionService` (las de solicitud tienen `historia_id`); se muestran en `MuestraFicha`/`ver-ficha-page`, el modal de apunte de `CiudadanoPage`, la tarjeta de diagnóstico de `plan-page` (hoy con el `campo_id` crudo) y `pdf/plan`.
- **«Hechos» corregidos:** `datosPrerrellenados()` no existe y `prerellenarDesde()` solo lo usan los tests; la visibilidad condicional del schema no está implementada; el `CHECK` de SD-7 se valida en el servicio.
- **Selector con búsqueda:** componente Livewire `selector-catalogo` con el patrón de `DomicilioCallejero` (`#[Modelable]`, `list-group` + `op-lista-scroll`), sin dependencias.
- **Fuentes descargadas:** M49 en español, CNED-2014 y su correspondencia CINE-2011, diseño de registro de la EPA 2026, tabla ISO 639-3 de SIL y nombres `es` de CLDR, glosario de Eurostat (UE-27).
- **Decisiones del desarrollador:** situación laboral con la situación **autopercibida** de la EPA (`SIDAC` + `SIDI`, claves con prefijo), no `AOI`; idiomas desde la tabla de **SIL** (loc.gov bloqueada); `equivalencias.ine` **vacía por ahora** (IDA-Padrón no se puede descargar de forma automática). Pendiente el PDF de la OACI para las claves especiales de país (BACKLOG).

---

## 2026-11-26 — Herramientas de prueba del área jurídica (staging)

- **`HerramientasPruebaAreaJuridicaSeeder`** (Intervención, idempotente, fuera de `DatabaseSeeder` y sin migración, para que no llegue a producción): ficha de valoración «Valoración jurídica inicial (prueba)» (materia, urgencia, procedimiento abierto, órgano judicial, próxima actuación, descripción), escala `prueba_riesgo_vivienda` «Riesgo de pérdida de la vivienda (prueba)» (5 ítems de 0 a 2, rangos bajo, moderado y alto; la descripción dice que no está validada) y plantilla «Informe jurídico del encargo (prueba)» (datos de la persona, `encargo.datos`, valoración jurídica obligatoria, recomendaciones, profesional; UO raíz), asociadas al área `juridica`.
- **Ejecutado en la BD compartida** (staging) a petición del desarrollador. El área jurídica ya tenía las fichas «Situación económica» y «Situación de vivienda» (las asocia `AreasEncargoSeeder`); corregido en SESSION lo que se dijo antes de que las áreas no tenían herramientas.
- **Tests:** `HerramientasPruebaAreaJuridicaTest` (idempotencia, plantilla sin infracciones de EA-9, el encargo jurídico las ofrece y la escala puntúa de 0 a 10).
- Al BACKLOG: retirarlas antes de la 1.0 y decidir si el asistente de la Historia excluye las plantillas con `encargo.datos`.

---

## 2026-11-26 — Actuaciones del profesional de encargo: seguimiento y cierre (bloque F); cierre de las instrucciones

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-actuaciones.md`, bloque F y cierre (hechos los bloques A a F).

- **Seguimiento del TSR (EA-12):** `EncargosProfesionales::actuaciones()` muestra bajo cada encargo los apuntes con `derivacion_id` que el usuario puede ver (nunca las anotaciones privadas ajenas: `visiblesParaUsuario`), con tipo, fecha, autor y resumen, y enlace a `intervencion.ciudadano.show?apunte=`. `CiudadanoPage::mount()` abre el detalle del apunte con `?apunte=`; `verApunte()` solo busca en el timeline visible.
- **Cierre con borradores (EA-11):** `ActuacionesEncargo::borradoresAbiertos()` (informes en borrador, fichas sin completar, pases de escala en borrador del encargo). `EncargoService::cerrar()` rechaza el cierre con el motivo; `EncargoPage` lo explica en «Antes de cerrar» y permite descartar un borrador de informe propio (`eliminarBorrador()`, con `InformePolicy::delete`).
- **Encargo cerrado:** sin herramientas ni anotación (ya desde los bloques C a E); TF-EAC-34 lo comprueba también con las acciones forjadas.
- **Sin alerta por actuación** (EA-12): no se había añadido ninguna; TF-EAC-35 lo fija.
- **Documentación de cierre:** `rol-consulta-profesional.md` (§4), `modulo-usuarios-permisos.md` (rol 6), `modulo-intervencion.md` (§5.7.1 y §7.1: `derivacion_id`), `modulo-escala.md` (§3.1), `modulo-documentos.md` (informes del encargo, policy, contexto de encargo del resolver), `modulo-citas.md` (§3.5) y `CLAUDE.md` §6.
- **Sin migraciones.** `ui:auditar` sin infracciones.
- **Tests:** `SeguimientoCierreEncargoTest` (TF-EAC-31 a 36). Negativos comprobados: sin `visiblesParaUsuario` en la lista del TSR falla 32; sin rechazar el cierre con borradores, 33. Regresión de los bloques E y F en verde: carpeta `Encargo` (86), `Documentos/tests/Feature/Informes` (34), `DocumentosTest` (24), `RetencionDestruccionTest` (8), `VariablesAuxiliaresTest` (4), `CiudadanoPageTest` (25) y `AccesosExpedienteTest` (11). Una primera pasada de la carpeta `Encargo` dio 24 errores porque corría mientras se editaban sus ficheros; repetida con el código estable, todo en verde.

---

## 2026-11-26 — Actuaciones del profesional de encargo: informes (bloque E)

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-actuaciones.md`, bloque E.

- **Asistente en modo encargo:** rutas `intervencion.encargos.informe.nuevo` y `intervencion.encargos.informe.editar` (Documentos, grupo `derivacion.ver_asignadas`) sobre `NuevoInformeWizard`. Autoriza por el encargo (`ActuacionesEncargo::encargoAutorizado()`, nuevo, y `puedeActuar()`), ofrece las plantillas del área y vuelve y firma hacia el encargo. Un borrador de otro encargo o ajeno, 403.
- **`NuevoInformeWizard`:** la historia pasa de modelo a `historiaId` con computed `historia()` y `persona()`: como modelo, Livewire la recargaba con los scopes, que el profesional de encargo no pasa. Vuelta por `volverUrl()`/`volverTexto()` en la vista.
- **`InformeService::crearDesdeEncargo()`:** EA-4 y RN-15 en el centro del encargo, plantilla activa del área y sin infracciones (`InformeEncargo::infracciones()`, segunda comprobación); `derivacion_id` en el informe. El texto inicial se extrae a `contenidoInicial()`, compartido con `crear()`.
- **`InformePolicy::update`:** si el informe es de un encargo, además poder actuar en él (EA-11: cerrado, solo lectura).
- **`ResolverFuentesInforme`:** parámetro `?Derivacion $encargo` en `resolver()` y `resolverMergeTags()`; con encargo, rechaza las fuentes no permitidas (`DomainException`), resuelve `encargo.datos` (área, centro, motivo, quién encarga, fechas del encargo y de asignación) y deja en «—» los merge tags prohibidos. `ServicioGeneracionPDF` le pasa el encargo del informe.
- **Firma:** el documento se vincula a la persona y al encargo; el apunte `Documento` lleva `derivacion_id`.
- **`EncargoPage`:** botón «Informe» en las herramientas del área y tarjeta «Tus informes del encargo» (estado, seguir redactando, ver PDF).
- **Corrección no prevista:** `ResolverFuentesInforme` (mapa de valores y correo) y la custodia del PDF firmado cargaban a la persona con el scope de ámbito, que el profesional de encargo no pasa; ahora sin él, porque el informe ya está autorizado. La custodia falla si falta la persona, en vez de omitir el vínculo.
- **Sin migraciones.**
- **Tests:** `InformesEncargoTest` (TF-EAC-25 a 30). Negativos comprobados: sin rechazar las fuentes prohibidas en el resolver falla 27; sin exigir que la persona siga visible en `ActuacionesEncargo::esVisible()`, 30.

---

## 2026-11-26 — Actuaciones del profesional de encargo: fichas y escalas (bloque D)

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-actuaciones.md`, bloque D.

- **Rutas nuevas** (grupo `derivacion.ver_asignadas`): `intervencion.encargos.valoracion`, `intervencion.encargos.escala` e `intervencion.encargos.ficha`. Componentes `ValoracionEncargoPage`, `EscalaEncargoPage` y `VerFichaEncargoPage`: autorizan por el encargo (suyo y con EA-4 para registrar; suyo y persona visible para leer), no por la Historia, y reutilizan las vistas de la valoración, la escala y la ficha de la Historia.
- **Traits extraídos** (`Http/Livewire/Concerns`): `ConEncargoAutorizado` (encargo, persona y `puedeActuar`; `EncargoPage` lo usa en lugar de sus métodos), `FormularioValoracion` (formulario de la ficha; también `RegistrarValoracionPage`) y `MuestraFicha` (lectura de la ficha; también `VerFichaPage`). Las vistas toman la vuelta de `volverUrl()`/`volverTexto()`; la de la escala gana un selector cuando la página da `escalasDisponibles()` (solo el encargo); la de la ficha muestra el botón de mensaje solo si `conMensaje()`.
- **Área (EA-2):** solo se ofrecen y admiten las fichas y escalas del área; una forjada da error en el campo sin guardar nada (y el servicio la rechaza igualmente). Una ficha que no es del encargo responde 404 por su ruta.
- **`EncargoPage`:** botones «Ficha de valoración» y «Escala» en la tarjeta de actuación, solo si el área tiene alguna, que abren la herramienta con la cita propuesta si la casilla está marcada (`abrirHerramienta()`); «Ver ficha» en la lista de actuaciones, también con el encargo cerrado.
- **EA-8 (decisión del desarrollador):** no hay pre-relleno ni serie temporal en ninguna pantalla y no se crean; al BACKLOG la condición para cuando se creen.
- **Sin migraciones.** `ui:auditar` sin infracciones.
- **Tests:** `FichasEscalasEncargoTest` (TF-EAC-17 a 24). Negativos comprobados: si el selector ofrece todas las fichas, falla 18; sin exigir que la ficha sea del encargo en `VerFichaEncargoPage`, 19. Regresión en verde: carpeta `Encargo` (74), `RegistrarValoracionPageTest` (10), `UsuarioSinCentroTest` (21), `VerFichaHistoriaTest` (3), `EstadoHistoriaTest` (3), `MenuYSupervisionTest` (4) y `FichaVersionadoTest` (12).

---

## 2026-11-26 — Actuaciones del profesional de encargo: anotaciones y citas (bloque C)

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-actuaciones.md`, bloque C.

- **`EncargoPage`:** herramienta «Anotación» (texto, visibilidad `profesionales` por defecto o `privada`, casilla «Vincular a la cita de las HH:MM» con el partial `vincular-cita` de la Historia), solo con `ActuacionesEncargo::puedeActuar()` (EA-4). Guarda por `ContextoActuacion::desdeEncargo()` y `AnotacionService`; los rechazos (EA-4, RN-15, cita no vinculable) se muestran en el campo sin perder el texto. Tarjeta «Tus actuaciones en el encargo» con `ActuacionesEncargo::visibles()` (EA-7), privadas marcadas; sigue visible con el encargo cerrado.
- **Citas del encargo (EA-10):** `?cita=` en `EncargoPage` (`#[Url]`) y propuesta con `AtencionCitaService::citaVinculable()` (la pedida, la de hoy o la pendiente de cierre). «Atender» (`EnlaceAtencionCita`) lleva al encargo con `?cita=`. El apunte completa la cita por el observer de siempre. Retirada del BACKLOG la decisión pendiente; `docs/rol-consulta-profesional.md` al día.
- **Timeline del TSR (EA-6):** `Apunte::marcaEncargo()`, «Encargo · {área} · {centro}», como insignia en la tarjeta del apunte; `CiudadanoPage::apuntesHS()` carga `derivacion.area` y `derivacion.centroDestino`.
- **Sin migraciones.** `ui:auditar` sin infracciones.
- **Tests:** `AnotacionesCitasEncargoTest` (TF-EAC-11 a 16). TF-ENC-37 cambia la URL esperada (ahora con `?cita=`). Negativos comprobados: sin la validación de la cita pedida en `ContextoActuacion` falla 15; sin la regla de autoría de las privadas en `Apunte::scopeVisiblesParaUsuario`, 12. Regresión: carpeta `Encargo` (66), `CiudadanoPageTest` (25), `InterfazCitasTest` (14) y `AccesosExpedienteTest` (11), en verde.
- **Decisión no prevista:** la etiqueta de la cita del partial sale en dos líneas en el HTML; los tests comprueban hora y fecha en orden (`assertSeeInOrder`).
- **Suite nocturna lanzada a mano tras el bloque B** (run 45826759022): 1830 tests, 1 fallo, `AlertaToastTest::resume_las_que_no_caben_y_minimiza_todas`, que no tiene que ver con el bloque B. Era un test inestable: `AlertaToast::alertas()` solo ordenaba por `expira_en`, y las cinco alertas del test tienen el mismo plazo. Se añade `orderBy('id')` como desempate estable (con el mismo plazo, la más antigua primero). `AlertaToastTest`: 20 passed.

---

## 2026-11-26 — Dependencias: parches de seguridad de Symfony 7.4.24

- El hook de pre-commit bloqueaba el commit del bloque B por `composer audit`: 6 avisos en 4 paquetes, publicados el 25 nov (`symfony/html-sanitizer`, CVE-2026-133756, meta refresh; `symfony/http-kernel`, CVE-2026-133743, cabeceras reenviadas en fragmentos inline; `symfony/mailer`, CVE-2026-133751 y 133755, `require_tls` y STARTTLS; `symfony/routing`, CVE-2026-133746, URL a otro host). Todos corregidos en 7.4.24.
- `composer update symfony/html-sanitizer symfony/http-kernel symfony/mailer symfony/routing --with-dependencies`: suben a 7.4.24 esos cuatro, `http-foundation`, `mime` y `var-dumper`, y `polyfill-php85` pasa a 1.44.0. Ningún componente pasa a 8.x (ver la entrada del 11 nov). Solo cambia `composer.lock`. `composer audit`: sin avisos.
- Tests tras la actualización: `VinculoAmbitoActuacionesTest`, `Documentos/tests/Feature/Informes` e `IngestaDocumentoTest` (59 passed).

---

## 2026-11-26 — Actuaciones del profesional de encargo: vínculo, servicios y ámbito (bloque B)

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-actuaciones.md`, bloque B.

- **Migración `2026_11_26_100001`:** `derivacion_id` (nullable, FK a `derivaciones`) en `plan_apuntes`, `fichas`, `pases_escala` e `informes`. Se aplica con el despliegue (BD compartida). Relación `derivacion()` en los cuatro modelos.
- **Servicios extraídos** (`Modules\Intervencion\Services\Actuaciones`): `AnotacionService`, `ValoracionService` (ficha con `schema_snapshot` y apunte `Valoracion`, en una transacción) y `PaseEscalaService` (puntuación y apunte `Escala`). Reciben un `ContextoActuacion`: `desdeHistoria()` (plan y cita los resuelve la pantalla, como antes) o `desdeEncargo()` (exige EA-4, `plan_id = null`, solo una cita vinculable del propio profesional con la persona). Desde un encargo, la ficha o la escala tienen que ser del área (`CajaHerramientasEncargo`).
- **Puntos de escritura migrados:** `CiudadanoPage::guardarAnotacion()` y `guardarEscala()`, `RegistrarValoracionPage::guardarDefinitivo()`, `RegistrarEscalaPage::guardar()` (ya no instancia un `CiudadanoPage`) y la nota de cierre de `PlanPage`. La regla del plan de los apuntes pasa a `PlanDeIntervencion::enCursoParaApuntes()`. Sale `CiudadanoPage::calcularScoreEscala()` (ahora `PaseEscalaService::puntuacion()`). `CiudadanoPage::guardarValoracion()` (la `Valoracion` antigua, solo usada en tests) no se toca.
- **RN-15 en el apunte:** sin cita, el centro de la operación es el del encargo (D1.6), no el activo del usuario.
- **`ActuacionesEncargo`:** `puedeActuar()`/`exigirActuacion()` (profesional asignado, encargo aceptado, `derivacion.registrar_resultado`, adscripción al centro del encargo), `visibles()` (apuntes suyos del encargo) y `esVisible()` (autor y encargo suyo cuya persona sigue viendo, EA-11).
- **Policies:** nuevas `FichaPolicy` y `PaseEscalaPolicy` (no existían: vía historia y vía encargo); vía encargo en `InformePolicy::view` (y con ella `update` y `firmar` del borrador propio). `ApuntePolicy` sin cambios de código: su `view` ya deja pasar todo lo no privado y filtra el scope (BACKLOG).
- **Decisiones no previstas en las instrucciones:** la validación de la cita del encargo (EA-10) y el rechazo de herramientas fuera del área (EA-2) se adelantan al servicio, porque el bloque B ya es el punto de escritura; las policies de ficha y pase se crean en Intervención (la vía de encargo es de este módulo).
- **Tests:** `VinculoAmbitoActuacionesTest` (TF-EAC-06 a 10). Negativos comprobados: sin exigir el encargo en curso falla 07; sin la autoría ni el encargo propio en `ActuacionesEncargo`, 09 (cada una de las dos basta por sí sola).

---

## 2026-11-25 — Actuaciones del profesional de encargo: área del encargo (paso 0 y bloque A)

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-actuaciones.md`, aprobadas por el desarrollador; paso 0 y bloque A.

- **Paso 0:** ningún encargo en la BD compartida; las dos plantillas existentes leen la Historia Social y no se pueden asociar a un área. Los puntos de escritura reales (valoración en `RegistrarValoracionPage`, anotaciones también en `PlanPage`) quedan anotados en las instrucciones para el bloque B.
- **Migración `2026_11_25_300001`:** `areas_encargo` (soft deletes), pivotes `area_encargo_tipo_ficha`, `area_encargo_tipo_escala` y `area_encargo_plantilla_informe`, `derivaciones.area_encargo_id` (nullable). Siembra las áreas Jurídica, Psicológica y Formativa con `AreasEncargoSeeder` (idempotente, también en `DatabaseSeeder`). Se aplica con el despliegue.
- **Modelo:** `AreaEncargo` (`Versionable`, `Auditable`; código inmutable; no se borra con encargos), pivote `AreaEncargoPlantillaInforme`, que rechaza las plantillas que leen la Historia (EA-9), `Derivacion::area()`.
- **`InformeEncargo`** (Documentos): fuentes permitidas por lista blanca (`ciudadano.datos_basicos`, `ciudadano.datos_contacto`, `profesional.datos`, `encargo.datos`) y merge tags prohibidos (expediente, valoración, plan).
- **`CajaHerramientasEncargo`** (nuevo, no previsto en las instrucciones): fichas, escalas y plantillas activas del área; vacío sin área.
- **`EncargoService::encargar()`** recibe el área, obligatoria y activa (EA-3). Apunte y alerta nombran el área.
- **Interfaz:** selector de área en el modal «Encargo profesional»; área en la lista de encargos del TSR, en la bandeja de derivaciones («Encargo profesional · Jurídica»), en «Mis derivaciones» y en la página del encargo. `AreaEncargoResource` en Filament (Catálogos, solo `adm_sistema`) con la caja de herramientas y la validación de plantillas.
- **Tests:** `AreaEncargoTest` (TF-EAC-01 a 05, más 05 bis: código estable y sin baja con encargos). Negativos comprobados: sin exigir el área falla 02; sin la comprobación del pivote, 04; sin filtrar lo activo, 05; sin impedir la baja, 05 bis. Ajustados `EncargoTestSetup`, `EncargoServiceTest` e `InterfazEncargoTest` (el área en las llamadas y en la bandeja). Encargo (55 tests), `BandejaDerivacionesTest` y `DerivacionTest` en verde. `npm run build` y `ui:auditar` sin infracciones.

---

## 2026-11-25 — Instrucciones: actuaciones del profesional de encargo

Área: Intervención (encargo profesional), Escalas, Documentos (informes), Citas. Solo documentación, sin código.

- Nuevas instrucciones `docs/instrucciones-cli/2026-11-encargo-actuaciones.md` (bloques A a F, decisiones EA-1 a EA-12, TF-EAC-01 a 36): anotaciones, fichas de valoración, escalas e informes desde `EncargoPage`, vinculados al encargo (`derivacion_id`), con un ámbito de lectura limitado a lo propio en sus encargos y una caja de herramientas por área del encargo.
- **Decisiones del desarrollador (25 nov):** el área del encargo, elegida por el TSR, decide las fichas, escalas y plantillas disponibles. Lo que registra el profesional lo ve quien tiene acceso a la Historia Social, como cualquier apunte `profesionales`. Las instrucciones se revisan antes de implementarlas.
- **Decisiones propuestas en las instrucciones, pendientes de revisión:** sin permisos nuevos (EA-4); `plan_id = null` en las actuaciones del encargo (EA-5); fuentes de informe `historia_social.*` y `escalas.*` prohibidas en el contexto de encargo (EA-9); las citas del encargo se cierran con la actuación vinculada (EA-10, resuelve la decisión pendiente del BACKLOG); no se cierra un encargo con borradores abiertos (EA-11).
- `CLAUDE.md` §6 y `BACKLOG.md` actualizados.

---

## 2026-11-25 — Encargo profesional: mensajes y centro activo por la hora (bloque F) y cierre de las instrucciones

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-profesional.md`, bloque F y «Cierre».

- **F1, mensajes:** Alertas, Avisos y Mensajes en el menú también por `derivacion.ver_asignadas` (aunque el rol se configure sin agenda); la ruta de la bandeja admite `agenda.ver_propia|derivacion.ver_asignadas`. Nuevo contexto `TipoContextoMensaje::Encargo`. `ContextoMensajeService::deEncargo()` lo resuelve: el profesional asignado, mientras siga viendo a la persona (EP-7), recibe al TSR que encargó como destinatario sugerido y el enlace al encargo; quien abre la Historia Social recibe al profesional asignado y la herramienta «Encargo profesional». Botón «Escribir al TSR» en `EncargoPage` (el parcial `boton-escribir-mensaje` admite un texto propio).
- **F2, centro activo:** `CentroDeUsuario::centroActivo()`, con varios perfiles con franjas hoy, elige el de la franja que contiene la hora actual; sin franja a esa hora, el primero con franjas hoy. La consulta se ordena por id, porque antes «el primero» dependía del orden de la base de datos.
- **Tests:** `MensajesCentroEncargoTest` (TF-ENC-38 a 40, más 38 bis: protegida con el encargo cerrado, sin contexto). Negativos comprobados: sin `derivacion.ver_asignadas` en el menú falla 38; sin comprobar que el encargo es suyo, 38; sin EP-7 en el contexto, 38 bis; sin la hora, 39. Regresión de centro activo, agenda, mensajes, menú, página de inicio y encargo (306 tests) en verde: 79 errores de infraestructura del PostgreSQL local (`max_locks_per_transaction` con 4 procesos) se repitieron con 2 procesos y pasan (BACKLOG). `npm run build` y `ui:auditar` sin infracciones.
- **Cierre de las instrucciones:** TF-ENC-01 a 40 hechos. Documentación: `rol-consulta-profesional.md` (implementado, §11 resuelto), `modulo-usuarios-permisos.md` (rol 6), `modulo-intervencion.md` (§5.7.1, modalidad encargo), `modulo-documentos.md` (`AccesoDocumentosEncargo`), addenda RN-17 (encargo aceptado), `modulo-citas.md` (RN-05 quater) y `CLAUDE.md` §6.

---

## 2026-11-25 — Encargo profesional: agenda y citas de `consulta_profesional` (bloque E)

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-profesional.md`, bloque E.

- **E1, permisos:** `consulta_profesional` recibe `agenda.ver_propia`, `citas.solicitar` y `citas.atender` (migración `2026_11_25_200003`, aditiva; `RolesSeeder`). «Mis casos» y «Recursos» exigen además `plan.leer`, en el menú (`RegistroMenu`) y en la ruta. Con la agenda, el rol ve también Alertas, Avisos y Mensajes en el menú.
- **Página de inicio (decisión del desarrollador, 25 nov):** sigue siendo «Mis derivaciones». La agenda solo es inicio por defecto para quien además tiene `plan.leer` (`Superficie::inicioPorDefectoPara()`, usada por `DestinoInicial`). Como preferencia sí puede elegir la agenda.
- **E2, cita desde el encargo:** tarjeta «Citar a la persona» en `EncargoPage` (tipo de cita, huecos propuestos, citar), con `CitasEncargo` (Intervención): solo el profesional asignado, con el encargo en curso, RN-15 y huecos suyos del centro del encargo. La cita la crea el nuevo `CitacionService::citarEnAgendaPropia()` (solicitud con destino «profesional concreto» él mismo, canal interno y el encargo como contexto), autorizado por `CitaPolicy::citarEnAgendaPropia` (slot propio, centro de su UO, `citas.solicitar`, `citas.atender` y `derivacion.registrar_resultado`). El cuerpo de `citar()` pasa a un `darCita()` privado común. La ventanilla le cita con la bandeja y la cita directa de siempre, porque ya aparece como «profesional concreto» gracias a `citas.atender`.
- **E3, «Atender» lleva al encargo:** `EnlaceAtencionCita` manda al encargo cuando el profesional de la cita no abre la Historia Social: al encargo desde el que se dio la cita o, si la dio la ventanilla, al suyo sobre esa historia (el que está en curso antes que uno cerrado).
- **Tests:** `AgendaEncargoTest` (TF-ENC-34 a 37, más 35 bis: encargo cerrado, hueco ajeno, encargo ajeno y hueco de otro centro). Negativos comprobados: sin `plan.leer` en el menú o en la ruta falla 34; con la prioridad anterior, 34, 20 y 20 bis; sin «slot propio» en la policy, 35 bis; sin la rama del encargo en `EnlaceAtencionCita`, 37. Regresión de citas, menú, página de inicio, supervisión y encargo (340 tests) en verde salvo TF-AUTH-17, inestable y anterior a este cambio (pasa al repetirlo; BACKLOG). `npm run build` y `ui:auditar` sin infracciones.
- **Decisiones no previstas en las instrucciones:** cita con urgencia ordinaria y motivo «Encargo profesional»; RN-05 quater en `docs/modulo-citas.md`. Queda en el BACKLOG que las citas del encargo no se cierran solas (no hay apunte ni registro de atención que las complete).

---

## 2026-11-25 — Encargo profesional: documentos del encargo y personas protegidas (bloque D)

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-profesional.md`, bloque D.

- **D1, `AccesoDocumentosEncargo`** (Intervención, vía adicional de `DocumentoPolicy` etiquetada en `IntervencionServiceProvider`): con `derivacion.registrar_resultado`, el profesional abre los documentos vinculados a un encargo suyo (aceptado o cerrado) y los que subió él vinculados a una persona de sus encargos, sin límite de día. En los dos casos tiene que seguir viendo a la persona (`EncargosDeUsuario`): de una protegida con el encargo cerrado no abre nada (EP-7), salvo acceso aprobado.
- **D2, subida desde `EncargoPage`:** formulario «Subir un documento» (tipo, fichero, descripción, fecha de emisión y órgano emisor) con el encargo en curso, `documento.subir` y RN-15 en el centro del encargo (también al guardar). Pasa por la tubería de entrada (`CicloVidaDocumentoService::altaDocumento`) y queda vinculado a la persona y al encargo, en su carpeta; lo ve quien tiene acceso a ella. Tipos ofrecidos: los activos vinculables a persona.
- **D3, «Solicitar acceso» en el histórico de «Mis derivaciones»:** la persona protegida de un encargo cerrado sale enmascarada, sin enlace, con el botón; la justificación se escribe en línea y, enviada, la fila muestra «Acceso solicitado». La solicitud se pide por el id del encargo, no de la persona, para no mandar al navegador el id de alguien que ya no puede ver; solo de sus encargos cerrados con la persona enmascarada.
- **`ResolucionAccesoProtegido::solicitar()` y `tienePendiente()`:** la creación de la solicitud (justificación mínima de 20 caracteres, `AccesoProtegido`, alertas a quien resuelve por RN-18) sale de `BuscarCiudadanoPage` al servicio; el buscador y «Mis derivaciones» la comparten.
- **Tests:** `DocumentosEncargoTest` (TF-ENC-30 a 33, más 31 bis, «sin encargo en curso no sube», y 33 bis, «solo de sus encargos enmascarados»). En verde con `EncargoServiceTest`, `InterfazEncargoTest`, `SuperficieEncargoTest`, `PersonasProtegidasTest` y `BuscarCiudadanoPageTest` (60 tests). Negativos comprobados: sin la vía registrada fallan 30, 31 y 32; sin la comprobación de persona visible en la vía, 32 (se reforzó el test con otro encargo en curso, porque con el ámbito vacío lo tapaba la salida anticipada). `npm run build` y `ui:auditar` sin infracciones.
- **Decisiones no previstas en las instrucciones:** canal de captura `presencial` para la subida desde el encargo; la solicitud de acceso va en una fila desplegable de la tabla, no en un modal.

---

## 2026-11-25 — Encargo profesional: interfaz del TSR y bandeja (bloque B) y tests del bloque A

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-profesional.md`, bloques A (tests) y B.

- **B1, `EncargosProfesionales`** (Livewire, Intervención): lista de encargos (estado, centro, quien encarga, objetivo, profesional asignado, motivo de rechazo, resultado si está cerrado, historial y anulación del pendiente propio) y modal «Encargo profesional» (centro de destino de `EncargoService::centrosDestino()`, objetivo opcional en el plan, motivo y contexto, documentos de la carpeta de la persona que el usuario puede ver). Encarga quien gestiona la historia abierta (`update`) o edita el plan principal activo, con RN-15 en su centro; `abrir()` rechaza sin centro (R1).
- **Historia Social:** herramienta «Encargo profesional» en la caja (todos los encargos de la historia). Se consulta también en modo lectura, como «Informes», y admite `?herramienta=encargo`.
- **Plan principal:** sección «Encargos profesionales» tras «Derivaciones» (solo los encargos hechos desde el plan) y botón «Encargo» en cada objetivo (evento `abrir-encargo`); el objetivo muestra «Encargo profesional a …».
- **B2, `DerivacionesPage`:** columna «Tipo» («Encargo profesional» o el tipo de plan); centro de origen el de la historia si el encargo no sale de un plan; al aceptar un encargo se ofrecen los profesionales de `EncargoService::profesionalesDe()` y se asigna con `EncargoService::aceptar()` («Asignar el encargo»), sin abrir plan.
- **Corrección:** `DerivacionesPlan` listaba todo lo que tenía `plan_origen_id` del plan; con un encargo hecho desde el plan, la vista fallaba al pintar `tipoPlan->nombre`. Ahora solo lista las derivaciones de plan especializado.
- **Tests:** `EncargoServiceTest` (TF-ENC-01 a 13) e `InterfazEncargoTest` (TF-ENC-14 a 18, más 14 bis, «sin gestión no encarga», y 15 bis, «plan no principal»). En verde, con negativos comprobados: sin RN-15 fallan 03 y 10; sin el filtro de centros, 16; sin la rama de encargo de la bandeja, 17; con `puedeEncargar` siempre cierto, 14 bis y 15 bis; sin el filtro de modalidad de `DerivacionesPlan`, 15. En verde también `DerivacionTest`, `BandejaDerivacionesTest`, `UsuarioSinCentroTest` y `SuperficieEncargoTest` (70 tests). `npm run build` y `ui:auditar` sin infracciones.
- **Decisiones no previstas en las instrucciones:** en el plan, el componente va como sección propia junto a «Derivaciones», no dentro de ella; la herramienta de la Historia Social es de consulta (no está entre las de actuación) y el botón de encargar lo decide el componente.

---

## 2026-11-25 — ESLint de seguridad: configuración plana y en funcionamiento

- **Problema:** el análisis de seguridad del JS no se hacía en ningún sitio. El hook de pre-commit (`vida/security-check.sh`) solo avisaba («configura eslint-plugin-security en eslint.config.js») y el job «JS Security» de `.github/workflows/security.yml` usaba flags de ESLint 8 (`--ext`, `--plugin`, `--rule` en línea) que ESLint 9 eliminó; el paso salía en verde sin analizar nada.
- **Cambio:** `vida/eslint.config.js` (flat config) con `eslint-plugin-security` y `@eslint/js` recomendado, para `resources/js` y `Modules/*/resources/js`. Errores (bloquean): eval con expresión, regex inseguras, CSRF antes de method-override, Buffer sin aserción o `new Buffer`, escape de mustache desactivado, `pseudoRandomBytes`, caracteres bidi e invisibles. Avisos: regex, `require` y rutas no literales, posibles ataques de tiempo, inyección por objeto y `child_process`. El hook y el CI ejecutan `eslint .` con esa configuración. Nuevas devDependencies `@eslint/js` y `globals`. Actualizado el hook instalado (`.git/hooks/pre-commit`, copia del script).
- **Comprobado:** el JS actual pasa sin avisos; con un fichero temporal con `eval(x)` y `/(a+)+$/` falla con 2 errores (borrado después). Las plantillas Blade con `<script>` en línea no las analiza ESLint.

---

## 2026-11-25 — Dependencias: 27 avisos de Dependabot y `league/csv`

- **Dependabot (27 avisos abiertos, 1 crítico, 14 altos, 11 moderados y 1 bajo):** todos de npm, en `package-lock.json`. Paquetes: `shell-quote` (de `concurrently`), `axios` y `follow-redirects`, `brace-expansion` y `minimatch` (de `eslint`), `immutable` y `source-map-js` (de `sass`), `postcss` y `vite`. Todos son herramientas de compilación salvo `axios`, que sí va en el bundle del navegador (`resources/js/bootstrap.js`); sus avisos afectan sobre todo a los adaptadores de Node y fetch, no al XHR del navegador.
- **Cambio:** `npm update` dentro de los rangos de `package.json` (sin cambiar `package.json`): axios 1.21.1, follow-redirects 1.16.3, shell-quote 1.12.0, brace-expansion 5.1.0, minimatch 11.0.9, immutable 5.2.1, postcss 8.5.33, source-map-js 1.2.4, vite 7.3.8 (y el resto de dependencias a su última versión compatible). `npm audit`: 0 vulnerabilidades. `npm run build` y `ui:auditar` en verde.
- **`league/csv` 9.29.1** (commit aparte, antes): aviso GHSA-m9j4-54gj-jvf8; llega por `filament/actions`. `composer audit` sin avisos.
- **ESLint** (resuelto a continuación, ver la entrada siguiente).

---

## 2026-11-25 — Encargo profesional: superficie, ámbito y permisos de `consulta_profesional` (bloque C)

Instrucciones: `docs/instrucciones-cli/2026-11-encargo-profesional.md`, bloque C (y el código del bloque A, que estaba hecho sin commitear).

- **Bloque A (sin tests aún):** migración `2026_11_25_200001` (`derivaciones.modalidad`, plan/prestación/tipo nullable con `CHECK` para las de plan especializado, estado `cerrada`, `resultado` cifrado, `cerrada_en`, `cerrada_por_id`), `ModalidadDerivacion`, `EstadoDerivacion::Cerrada`, `TipoApunte::Encargo`, `Derivacion::esEncargo()` y scopes `encargos()`/`deProfesional()`, `EncargoService` (encargar, aceptar, cerrar, profesionales y centros de destino); `DerivacionService::aceptar()` rechaza un encargo; `TipoDocumental` admite vincular a un encargo.
- **C1, permisos:** `derivacion.ver_asignadas`, `derivacion.registrar_resultado`, `ciudadano.leer_por_encargo` (`PermisosSeeder`). `consulta_profesional` queda con `ciudadano.ver_ficha`, `ciudadano.leer_por_encargo`, `derivacion.ver_asignadas`, `derivacion.registrar_resultado` y `documento.subir`, y pierde `ciudadano.leer`, `historia.leer`, `apunte.*`, `plan.leer` y `documento.ver_carpeta` (`RolesSeeder` y migración de datos `2026_11_25_200002`). **Migraciones no aplicadas en local** (BD compartida): se aplican con el despliegue.
- **C2, `EncargosDeUsuario`:** personas de los encargos aceptados o cerrados del profesional; protegidas solo con el encargo aceptado o con acceso protegido vigente (EP-7).
- **C3, `CiudadanoPolicy::view`:** con `ciudadano.leer_por_encargo`, las personas de `EncargosDeUsuario`. No da `update`.
- **C4, ficha:** la abre también quien tiene `ciudadano.leer_por_encargo` (antes, solo cuatro roles). Con solo ese permiso (`soloPorEncargo`) no se pintan centro y referencia, prestaciones, actividades, historial de atenciones, primera demanda ni documentos.
- **C5, buscador:** `ciudadania.buscar` admite `ciudadano.buscar|derivacion.ver_asignadas`; sin `ciudadano.buscar`, la consulta se limita a las personas de sus encargos (antes del tope de 500 de la búsqueda por nombre). El pie «Dar de alta» solo se muestra a quien puede crear ciudadanos.
- **C6, superficie:** `Superficie::Encargos` («Mis derivaciones», `derivacion.ver_asignadas`), prioridad Supervisión → Agenda → Encargos → Tramitación → Citación; entrada «Mis derivaciones» en «Mi trabajo»; el buscador del menú también para `derivacion.ver_asignadas`.
- **C7, páginas:** `MisEncargosPage` (`/intervencion/encargos`, en curso e histórico) y `EncargoPage` (`/intervencion/encargos/{id}`: motivo, TSR, documentos adjuntos y registro del resultado con `EncargoService::cerrar`).
- **Defensivo:** `DerivacionesPage` (bandeja de Supervisión) ya no falla con un encargo pendiente (sin tipo de plan); la bandeja completa del encargo es el bloque B.
- **Tests:** `Modules/Intervencion/tests/Feature/Encargo/SuperficieEncargoTest.php`, TF-ENC-19 a 29 más 19 bis (migración = seeder), 20 bis (`/` no lleva a `/sin-rol`) y un avance de TF-ENC-33 (protegida: aceptado sí, cerrado enmascarada y 403). En verde; negativos comprobados (sin el límite del buscador fallan 26 y 27; sin la regla de protegidas, la de protegidas). Actualizado `PaginaInicioTest` (TF-STG-01, 04 y 25 usaban `consulta_profesional` como rol sin superficie: ahora entra en «Mis derivaciones»; TF-STG-01 usa un rol sin permisos creado en el test). En verde los 252 tests de los ficheros que ejercitan lo tocado (ficha, consulta básica, buscador, navegación, derivaciones, protegidas, Acceso, Inicio, Auth). `npm run build` y `ui:auditar` sin infracciones.
- **Decisiones de implementación:**
  - `EncargoPage` de una persona protegida con el encargo cerrado responde 403 (el motivo y el resultado la identifican); en «Mis derivaciones» aparece enmascarada, sin enlace y sin motivo. «Solicitar acceso» desde ahí queda para el bloque D.
  - La ficha del profesional de encargo no muestra documentos hasta el bloque D (la vía `AccesoDocumentosEncargo` aún no existe); los adjuntos del encargo se listan en `EncargoPage`, con enlace solo si `DocumentoPolicy` lo permite.
  - El permiso de la ruta de la ficha se mira por permiso (`ciudadano.leer_por_encargo`), no añadiendo `consulta_profesional` a la lista de roles.
- **Documentación:** `rol-consulta-profesional.md` (estado), `modulo-usuarios-permisos.md` (ROL 6), tabla de estado de las instrucciones y `CLAUDE.md` §6.

---

## 2026-11-25 — El enlace directo tras el login no se hereda de otro usuario

- **Síntoma (staging):** `edu.css` (multicentro, solo `consulta_profesional`) entraba directamente en la ficha de la persona 449, con «No tienes permiso» y sin menú. No la tiene asignada: su referencia es `ts3.ciam`.
- **Causa:** la auditoría muestra que `dir.ciam` abrió esa ficha el 24 nov a las 13:19 en el mismo navegador. Su sesión caducó con la página abierta, la página quedó como enlace directo (`url.intended`) y `redirect()->intended()` del login se lo dio al siguiente usuario.
- **Cambio:** `LoginController` guarda en una cookie cifrada (`vida_ultimo_usuario`, un año) quién entró por última vez en el navegador y descarta el enlace directo si es de otro usuario. Sin cookie (primer login en ese navegador) el enlace se respeta, como los de alertas y correos (R4.8).
- **Tests:** TF-STG-29 bis y ter en `PaginaInicioTest`, en verde; negativo comprobado. En verde `tests/Feature/Auth` y `PaginaInicioTest`.
- **Pendiente, sin cambio:** `edu.css` entra ahora en la página informativa «sin perfil de trabajo», porque `consulta_profesional` no tiene superficie hasta que se implemente el encargo profesional (`docs/rol-consulta-profesional.md`). Las páginas de error no llevan menú lateral, como el resto de páginas de error propias; «Volver al inicio» lleva a la página de inicio.
- **Documentación:** `modulo-usuarios-permisos.md` §2.7 bis, punto 8.

---

## 2026-11-25 — Sin rol intervención no se es referencia: retirada bloqueada y HS 962 retirada

- **Decisión del desarrollador:** quitar el rol `intervencion` a quien es referencia de algún caso se bloquea hasta repartir sus casos, como la salida del centro (RN-21). Los casos de `abogada.ciam` (HS 941 a 944) los reparte la supervisión del CIAM con el flujo existente. La HS 962 era una prueba y se retira.
- **Cambios:** `SalidaCentroService::exigirRetiradaIntervencion()` (casos de referencia vigentes por centro, sin historias retiradas); lo llaman `AsignacionRolesService::retirar()` (también para roles sin historial), `UsuarioRolObserver::updating()` (revocación o caducidad del último registro vigente de intervención) y `EditUsuario::beforeSave()` (aviso con «Repartir casos» sin guardar nada). `SalidaCentroBloqueada` solo indica lo que queda pendiente (casos, citas o ambos).
- **Datos:** migración `2026_11_25_100007`, baja lógica de la HS 962 y de su referencia (solo si siguen siendo las de la prueba de `adm1.ciam`); la persona 1073 no se toca. Ensayada con rollback sobre la BD compartida.
- **Tests:** TF-REF-08 a 11, en verde; negativos comprobados (sin la comprobación central fallan 08, 09 y 11; sin la del formulario, 11). En verde los ficheros que ejercitan roles, bajas y salida (Bajas, Desactivar, Supervisión, roles, usuario_rol, demo aditivo).
- **Documentación:** `modulo-asignacion.md` (RN-03 bis) y `modulo-tipo-centro.md` (RN-22).

---

## 2026-11-25 — Tramitación tampoco cierra Historias Sociales

- **Decisión del desarrollador:** `tramitacion` no cierra ni reactiva Historias Sociales; sí consulta su estado (`historia.ver_estado`). Ser profesional de referencia (único por persona, siempre `intervencion`) se distingue de tener ciudadanos asignados para un cometido (solicitudes de prestación que toma un tramitador, encargos de `consulta_profesional`).
- **Cambios:** `RolesSeeder` sin `historia.cerrar` para `tramitacion`; migración `2026_11_25_100006` que se lo retira en la BD. El permiso no se comprueba hoy en ningún punto del código (no hay acción de cierre en la interfaz), así que el cambio deja los permisos coherentes con la regla antes de que exista.
- **Tests:** TF-REF-07 en `ReferenciaSoloIntervencionTest`, en verde; negativo comprobado (con el permiso de vuelta en el seeder, falla).
- **Documentación:** `modulo-usuarios-permisos.md` (rol 5), `roles-consulta-basica-tramitacion.md` §4.2 y `modulo-asignacion.md` (RN-03 bis, distinción referencia / ciudadanos asignados).

## 2026-11-25 — Solo intervención abre Historias Sociales y es profesional de referencia

Origen: prueba en staging del desarrollador. `adm1.ciam@vida.local` (`tramitacion`) dio de alta a una persona, le asignó el centro y le abrió la Historia Social desde la ficha (HS 962), quedando como profesional de referencia (centro «quien abre»).

- **Causa:** `HistoriaSocialPolicy::create` solo comprobaba el permiso `historia.crear`, que `RolesSeeder` daba a `tramitacion` (con `historia.abrir`) por un error de diseño, también escrito en la documentación del rol («Apertura, cierre y reactivación de Historias Sociales»). El alta ya exigía el rol intervención, pero el botón de la ficha usaba el permiso. El reparto filtraba por cargo, no por rol.
- **Regla (decisión del desarrollador):** solo un profesional con rol `intervencion` (el trabajador social) abre Historias Sociales y puede ser profesional de referencia.
- **Cambios:** la policy exige el rol; la ficha usa la policy; `AsignacionProfesional` rechaza al crearse cualquier referencia sin rol intervención (todas las vías: apertura, sorteo, elección, cambio manual, reparto por salida); `PoolReferenciaService` filtra por rol; `tramitacion` pierde `historia.abrir` e `historia.crear` (`RolesSeeder` y migración `2026_11_25_100005`).
- **Tests:** `Modules/Intervencion/tests/Feature/Asignacion/ReferenciaSoloIntervencionTest.php`, TF-REF-01 a 06, en verde; negativos comprobados (policy, invariante del modelo, filtro del reparto). Suite completa en GitHub sobre la rama: 1 error de 1761, en `MisCasosPageTest` (un «Otro TSR» sin rol como referencia), corregido dándole el rol.
- **Documentación corregida:** `modulo-usuarios-permisos.md` (roles 4 y 5), `roles-consulta-basica-tramitacion.md` §4.1, `seeders.md`, `modulo-ciudadania.md`, `modulo-asignacion.md` (RN-03 bis) y `modulo-intervencion.md`.
- **Datos de staging sin tocar** (pendiente de decisión, BACKLOG): 5 referencias vigentes de usuarios sin intervención.

---

## 2026-11-25 — Callejero oficial de Madrid: direcciones existentes (paso 4) y cierre

- **`vida:normalizar-direcciones` corregido** antes de usarlo: no guardaba los códigos territoriales, no fijaba el origen ni disparaba `DireccionCiudadanoNormalizada` (no habría asignado centro) y procesaba también las direcciones del padrón. Ahora usa `ResultadoGeocodificacion::atributosDireccion()`, origen `geocodificacion`, avisa a la asignación, solo toma origen `profesional` o sin origen, sin la pausa entre lotes con el callejero local y con resumen de motivos de fallo. Retirado el método `getTotalRegistros()`, que solo servía a la pausa.
- **Tests:** `Modules/Centro/tests/Feature/Asignacion/NormalizarPendientesCallejeroTest.php`, TF-CAL-13 a 15 (nuevos, añadidos a las instrucciones), en verde; 13 y 15 fallaban con el comando anterior y 13 falla sin el aviso a la asignación.
- **Ejecutado en la BD compartida** tras simularlo en solo lectura: 171 direcciones pendientes (7 de origen profesional, 162 sin origen, de cargas antiguas), 73 normalizadas con sección, 96 sin normalizar (58 sin número, 38 no encontradas). Ninguna asignación ni propuesta: los centros con adscripción por domicilio de staging no tienen ámbitos territoriales.
- **Cierre de las instrucciones** del callejero (pasos 0 a 5): `geocodificacion.md` §4.3 y decisiones técnicas §9 al día. Comprobado a mano por el desarrollador el autocompletado y la normalización al guardar.

---

## 2026-11-25 — Callejero oficial de Madrid: autocompletado del domicilio (paso 3)

- **Componente** `ciudadania.domicilio-callejero` en el alta (`AltaCiudadano`) y en la edición de la ficha (`FichaCiudadanoPage`): vía desde 3 letras, número, y portal, escalera, piso y puerta aparte; «Escribir la dirección a mano» para el texto libre. Sustituye al campo de texto libre `direccionTexto` (las dos pantallas guardan ahora el estado `domicilio`).
- **Servicio** `SeleccionDomicilio`: búsqueda de vías (con distritos) y números, estado desde el modelo y paso a atributos. Elegido en el callejero: normalizado, origen `callejero` (nuevo en `OrigenDireccion`), texto compuesto («Avenida de la Albufera 120, 3º izq») y sin geocodificador de texto. Texto libre: origen `profesional`, lo intenta el adaptador. Vacío: sin códigos.
- `ResultadoGeocodificacion::atributosDireccion()` y `CallejeroMadridGeocodificador::resultadoDePortal()` / `claseParaMostrar()`, compartidos.
- **Ficha:** el domicilio solo se reescribe si cambia.
- **Tests:** `Modules/Ciudadania/tests/Feature/Livewire/DomicilioCallejeroTest.php`, TF-CAL-10 (con bis y ter) y TF-CAL-11 (con bis, ter y cuater), en verde; 3 negativos comprobados (el observer no geocodifica lo elegido, la ficha no reescribe sin cambios, no se elige un número de otra vía). Siguen en verde los tests Livewire de Ciudadanía, los del callejero, `RelacionesAltaTest` y `DireccionObserverTest` (116). `ui:auditar` sin infracciones; PHPStan limpio en lo tocado.
- Con el callejero real de staging la búsqueda de vías responde en unos 20 ms.

---

## 2026-11-24 — Callejero oficial de Madrid: asignación de centro y activación (paso 5)

- **Comprobado sin cambiar código:** con el adaptador del callejero, una persona sin centro queda asignada por la sección oficial; con asignación geográfica vigente, un domicilio de otro centro no la reasigna y deja la propuesta en la bandeja del supervisor (RN-10); una dirección que no casa no asigna nada. Las asignaciones por elección o manuales no generan propuesta (diseño de `modulo-asignacion.md` §3.5).
- **Tests:** `Modules/Centro/tests/Feature/Asignacion/AsignacionPorCallejeroTest.php`, TF-CAL-12 (con bis y ter), en verde; el bis falla si el listener reasigna directamente.
- **Activación:** migración `2026_11_25_100004`: `geocoder.proveedor = callejero` si `callejero_portales` tiene datos y no hay proveedor configurado. En staging se activa con este despliegue; en los tests y en un entorno nuevo no cambia nada hasta importar.
- Las direcciones existentes siguen sin normalizar hasta el paso 4 (`vida:normalizar-direcciones --pendientes`).

---

## 2026-11-24 — Callejero oficial de Madrid: adaptador `callejero` (paso 2)

- **Primera carga en staging** (a petición del desarrollador): 215.605 números, versión 202611, 0 descartados.
- `App\Services\Geocodificacion\ParserDireccion` y `DireccionAnalizada`: análisis del texto extraído del simulador (que ahora lo usa), con el tipo de vía a null si no se escribe, calificador pegado al número («15B»), puerta tras el piso («2º B»), «bajo», «ático» y localidad.
- `CallejeroMadridGeocodificador` (identificador `callejero`, registrado en `GeocodificadorService`): normaliza solo con un único número del callejero; ambigua, inexistente, sin número o de otro municipio queda sin normalizar. Erratas por distancia de edición con transposiciones tras preseleccionar por trigramas (en el callejero real «Mayro» está más cerca de «Mayo» que de «Mayor» por trigramas); solo si no existe una vía con el nombre exacto. Config `geocodificacion.callejero.umbral_similitud`.
- `ResultadoGeocodificacion::$reintentable`: `NormalizarDireccionJob` solo marca como fallido un error transitorio; una respuesta definitiva («no existe», «ambigua») no deja trabajo fallido.
- **Tests:** `tests/Feature/Callejero/GeocodificadorCallejeroTest.php`, TF-CAL-04 a 09 (con 05 bis, 06 bis, 08 bis y 08 ter) y parte de TF-CAL-11, en verde; negativos comprobados quitando cada protección. Siguen en verde `MockGeocodificadorParserTest`, `DireccionObserverTest`, `GeocodificacionCodigosTest` y `AsignacionCentroTest`. Prueba con direcciones reales contra el callejero de staging: casan en pocos ms; «Mayor 15» sin clase sale ambigua (calle y plaza).
- **No activado en staging** (`geocoder.proveedor` sigue sin configurar): normalizar dispara la asignación de centro y el paso 5 está sin comprobar.

---

## 2026-11-24 — Callejero oficial de Madrid: verificación de la fuente e importación (pasos 0 y 1)

Instrucciones: `docs/instrucciones-cli/2026-11-callejero-madrid.md`.

- **Paso 0, verificación.** La sección censal no está en el conjunto 213605 («Callejero oficial»), que citaban las instrucciones, sino en el **200075** («Información adicional asociada», fichero de numeraciones, mensual). Al 213605 le faltan 1.336 números: unos 900 de la Cañada Real (sectores 2 a 6) y unos 430 más, sobre todo recintos militares. **Decisiones del desarrollador:** el 200075 es la única fuente y se importan todos los tipos de número (portal, fachada, parcela, garaje, jardín). Los códigos casan con el catálogo de Organización (21 distritos, 131 barrios, 2.462 secciones, y el barrio de cada número coincide con el de su sección); la sección `000` se trata como «sin sección». `pg_trgm` y `unaccent` se crean sin superusuario. Instrucciones corregidas con el formato real del fichero.
- **Paso 1, importación.** Migración `2026_11_25_100003` (extensiones `pg_trgm` y `unaccent`, tablas `callejero_portales` con índice trigram y `callejero_importaciones`). Modelos `App\Models\Callejero\CallejeroPortal` y `CallejeroImportacion`; enum `TipoNumeroCallejero`; `FuenteCallejero` (resuelve con la API CKAN del portal la URL del fichero vigente, cuyo nombre cambia cada mes, y lo descarga), `ImportadorCallejero` y `TextoBusqueda`; comando `callejero:importar [--fichero=]`, planificado los domingos a las 04:30; `config/geocodificacion.php`.
- **Decisiones de implementación:** sustitución en una sola transacción en vez de tabla temporal (misma garantía); se aborta con más del 1 % de filas ilegibles; coordenadas WGS84 del propio fichero (grados, minutos y segundos), sin convertir desde UTM; nombre con tildes deducido de «Direccion completa»; la Ñ como calificador.
- **Tests:** `tests/Feature/Callejero/ImportacionCallejeroTest.php`, TF-CAL-01 (con bis y ter), 02, 03 y 03 bis, en verde; 4 negativos comprobados quitando cada protección. Generador de ficheros con el formato real en `tests/Support/FicheroCallejeroDePrueba.php`. Prueba real contra la BD de test: 215.605 números, 0 descartados, unos 2,5 minutos; la búsqueda por similitud responde en unos 50 ms.
- La migración se aplica en staging con el despliegue; la primera carga se hace con `php artisan callejero:importar` (o espera al domingo).

---

## 2026-11-25 — Geocodificación: el simulador ya no inventa direcciones fuera de los tests

- **Diagnóstico** (a petición del desarrollador): no existía normalización real del domicilio. El único adaptador era el simulador, que daba por buena cualquier dirección, marcaba `direccion_normalizada` e inventaba coordenadas, distrito, barrio y sección censal (aleatoria y fija por dirección, tomada del catálogo real). La asignación de centro por domicilio decide con esa sección. En la BD compartida: 7 personas normalizadas por el simulador; la única asignación de centro vigente era por elección.
- **Cambios:** adaptador `ninguno` (`SinGeocodificador`), por defecto fuera de los tests; `GeocodificadorService::proveedorActivo()` usa el simulador solo con `APP_ENV=testing`, aunque esté configurado. Sin geocodificador real no se encolan reintentos (observer, `NormalizarDireccionJob` y `direcciones:normalizar` no hacen nada). Migración `2026_11_25_100002`: deja sin normalizar las direcciones del simulador y conserva el texto y el código postal.
- **Tests:** dos nuevos en `DireccionObserverTest` (fuera de los tests no se inventan datos ni se encolan reintentos, comprobado en negativo; la migración limpia y conserva el texto).
- **Propuesta del proveedor real** (aceptada): geocodificador local sobre el callejero oficial de Madrid con autocompletado, sin enviar direcciones a terceros. Instrucciones en `docs/instrucciones-cli/2026-11-callejero-madrid.md` (TF-CAL-01 a 12). Google y Nominatim público descartados (`geocodificacion.md` §2.2).
- Decisiones técnicas §9 y §10 al día (geocodificación; auditoría de la supervisión en el backoffice).

---

## 2026-11-25 — Backoffice: ámbito de la supervisión y de `adm_usuarios`

Origen: pruebas en staging con una dirección de centro (`supervision` + `adm_usuarios` + `intervencion`).

- **Auditoría de accesos** (`AuditResource`): daba un error SQL (errata `unidad_organizativas` en el filtro por UO). Se retira el filtro: la supervisión ve la auditoría de todo el sistema (decisión del desarrollador). El filtro de fechas abre con los últimos 30 días (sin fechas, la tabla salía vacía).
- **Entornos demo** (`DemoWorldsPage`): solo `adm_sistema`, fuera de producción. Antes, cualquiera con acceso al panel. Las acciones de cargar y reiniciar comprueban lo mismo.
- **Ámbito de `adm_usuarios`:** nuevo servicio `App\Support\Ambito\AmbitoGestionUsuarios` (su UO y las que dependen de ella, `uoSubtreeIds()`; `adm_sistema` sin límite).
  - Profesionales: edita solo los de su ámbito, por la adscripción vigente de su usuario o, sin cuenta, por su UO directa.
  - Perfiles horarios, excepciones y cuadrantes: listado, edición, borrado y desplegables del formulario (usuarios y centros) limitados a los centros de su ámbito.
- **Informes** (decisión del desarrollador): la supervisión crea y edita plantillas y estilos de informe de su ámbito y abre los demás en solo lectura (páginas `View*` nuevas; antes cualquier registro daba error de permisos, porque solo había página de edición). Los parámetros (globales), en solo lectura. El formulario de estilos solo ofrece UO del ámbito.
- **Tests:** `BackofficeAmbitoTest` (8 tests, comprobados en negativo con el código anterior). `FilamentPanelAccessTest` admite las altas de plantillas y estilos de la supervisión.
- Documentación: `modulo-auditoria.md` §6 y `modulo-usuarios-permisos.md` (roles 2 y 3).

---

## 2026-11-25 — Seguridad: contraseña de la BD fuera del repositorio y cambiada

- `vida/phpunit.xml` (repositorio público) llevaba la contraseña de `vida_user`, la misma de la BD compartida local/staging. PostgreSQL solo escucha en `127.0.0.1`, pero la contraseña estaba publicada.
- **Cambiada** la contraseña de `vida_user` (generada, sin mostrarla) en PostgreSQL y en los `.env` local y de staging. En staging, `config:cache` y `queue:restart`. Comprobado: la nueva entra, la vieja se rechaza, local y staging se conectan y el login de staging responde. La vieja sigue en el historial de git, pero ya no sirve.
- **Usuario solo para tests** `vida_test` (`CREATEDB`, sin más privilegios), dueño de `vida_testing`. Lo crea con `sudo` el script de la sesión, porque `vida_user` no puede crear roles. Credenciales en `vida/.env.testing` (sin versionar, en los dos `.gitignore`), con plantilla `.env.testing.example`. Se borraron las BD de test antiguas de `vida_user`.
- `phpunit.xml` sin usuario ni contraseña. La suite nocturna usa sus propias credenciales (sin cambios).
- Retiradas de `.claude/settings.local.json` dos reglas de permisos que llevaban la contraseña vieja escrita.

---

## 2026-11-25 — Suite nocturna en verde: AppArmor en CI y tests al día con R2 y R4

- **Primeras ejecuciones del workflow** (1711 tests en unos 4 minutos con 4 procesos): 118 problemas, de tres orígenes.
  - Entorno: AppArmor del runner impedía a `qpdf` y `gs` leer la zona temporal de ingesta (como en staging, decisiones técnicas §14): reglas locales en el workflow con la ruta del runner. Además, `APP_LOCALE=es` (el `.env.example` trae `en`), directorio del disco de documentos de test y logs en el artefacto.
  - R4 (sin actualizar el 24 nov): `AutenticacionTest`, `SinRolTest` y `DestinoTrasLoginTest` esperaban el inicio anterior. Ahora la bandeja de citación para `consulta_basica` (con el usuario adscrito a un centro, RN-15), el primer acceso termina en el destino de `DestinoInicial` y `adm_sistema` con `supervision` entra en Supervisión (solo `adm_sistema`, en el backoffice; TF-STG-25).
  - R2: TF-CBA-29 (el seeder no da `documento.ver_carpeta` a `supervision`, con negativo), `DocumentosCiudadanoTest` (la supervisión sola no ve documentos, invertido), TF-TCE-49 (la directora interviene) y 50 (la coordinación aprobada lee la ficha, no la Historia Social), TF-CIR-14 (la supervisión sola recibe 403 en la Historia Social), TF-AUD-INT-02 y 04 y TF-AUD-13 (supervisores que intervienen) y `AutorizacionDatosTest` (invertido, con el caso con `intervencion`).
- **Tipos de cita:** `TipoCita::nombreParaUsuario()` da el nombre interno también con `citas.supervisar`: la supervisión sin `intervencion` ve el tipo de cita (decisión del desarrollador, 25 nov 2026). TF-CIT-03 comprobado en negativo.

---

## 2026-11-25 — Tests: suite nocturna en paralelo y nuevas reglas en CLAUDE.md

- **`CLAUDE.md`:** paso 1 bis (revisar la suite nocturna con `gh` antes de empezar y corregir lo roto del día anterior); en «Tests», de día solo los ficheros de test de lo tocado (no módulos enteros), la suite completa de noche y nunca dos ejecuciones de tests a la vez contra la BD local.
- **Workflow `nightly-tests.yml`:** cada día a las 02:00 UTC y a mano (`gh workflow run nightly-tests.yml`). PostgreSQL 18 desechable con credenciales propias (no las de `phpunit.xml`), qpdf, Ghostscript y poppler, build de assets y `php artisan test --parallel --processes=4`. Resumen de fallos en la página de la ejecución; JUnit y salida completa como artefacto (14 días). No bloquea el despliegue.
- **Paralelo:** `brianium/paratest` ^7.8 en `require-dev`. `Tests\TestCase::carpetaTemporalDeTest()` da a cada proceso su carpeta temporal; la usan los setups de Documentos, Informes y Prestaciones, que compartían `storage/framework/testing/ingesta` y la vaciaban al empezar cada test. Comprobado en local con dos procesos (57 tests de Filament, ingesta y solicitudes, en verde).
- **Decisión técnica 1.5** en `docs/decisiones-tecnicas.md`.
- La batería de módulos de la tarde (Intervención, Prestaciones, Supervisión) se paró a los 206 tests: la sustituye la ejecución completa del workflow. Hasta ahí, 3 fallos, todos de una supervisión sola que abre la Historia Social (R2; ver BACKLOG).

---

## 2026-11-25 — Paginación y ordenación por cabecera en las tablas operativas

- **Base común:** trait `App\Livewire\Concerns\OrdenaPorColumnas` (columna y dirección, lista blanca por componente con la dirección inicial de cada columna, orden inicial, vuelta a la primera página, y dos ayudas: `ordenarPorNombreCifrado()`, que descifra en PHP los nombres de la relación y ordena con `array_position`, y `ordenarPorNombreDeUsuario()`) y componente `<x-op.th-orden>` (cabecera con `aria-sort`; `accion=` para una segunda tabla del mismo componente). Accesos pasa a usarlos y se retira su parcial.
- **Paginación:**
  - Recursos: las pestañas paginaban con el mismo parámetro `page` (pasar de página en una movía la otra). Ahora `pendientes` y `activas`, y el cambio de pestaña reinicia las dos.
  - Mis casos: el pie hecho a mano (un botón por página sin recortar, clase `active` interpolada con un ternario, sin `aria-current`, «Paginacion») se sustituye por `links()` de Livewire (Bootstrap, en español, con recorte). Con una sola página, «N casos».
- **Ordenación por cabecera:**
  - Bandeja de tramitación: persona, prestación, centro, estado (en el orden del circuito), responsable y último movimiento (por defecto, el más antiguo primero). En memoria: la bandeja no se pagina.
  - Supervisión → Derivaciones: persona (el texto que se pinta, también el enmascarado), centro de origen, quién deriva, plan y antigüedad (por defecto, las más antiguas primero).
  - Supervisión → Asignaciones (actividad): profesional (por defecto, por apellido, como antes), asignados, con actividad y dormidos (empiezan de mayor a menor).
  - Mis casos: la tabla principal pasa al trait (antes `sortBy()` propio; mismas columnas y mismo orden por urgencia), y «Otros planes» se ordena por persona, estado y próximo seguimiento.
  - Recursos → Activas: persona, plaza, fecha de asignación (por defecto, la más reciente), fecha fin y estado. «Pendientes» no se ordena: su orden es la posición en la lista de espera.
- **Tests:** TF-REC-ORD-01 y 02, TF-LW-CAS-ORD-01 a 03, TF-CIR-ORD-01, TF-ASG-ORD-01 y TF-SOL-ORD-01. Comprobados en negativo: fallan con `ordenar()` anulado en el trait.
- **Corrección del cambio anterior (backoffice):** `TipoSlotResource` vuelve a admitir altas y edición de la supervisión, que cubre T-AGS-02 (`UIAgendaSupervisorTest`); solo se le quita `adm_usuarios`.
- `ui:auditar` sin infracciones.

---

## 2026-11-25 — Backoffice: la supervisión y `adm_usuarios` ya no administran el sistema; enlace de vuelta a la operativa

Origen: tras el enlace «Administración» del menú de usuario (R4.3), en staging una dirección de centro entraba en casi todo Filament, incluida la edición de usuarios.

- **Diagnóstico** (inventario de `canViewAny`/`canCreate`/`canEdit` de los 43 Resources con `coo.ciam`, `dir.css` y `dir.ciam`):
  1. El trait `AutorizaGestion` (31 Resources: catálogos, UO, prestaciones, colectivos protegidos, configuración…) admitía `adm_sistema` **y `adm_usuarios`**. `dir.ciam` tiene `adm_usuarios` (activo desde el 24 sep), así que veía y editaba casi todo el backoffice. Contradice `modulo-usuarios-permisos.md` §2, rol 3: `adm_usuarios` gestiona usuarios, adscripciones y agendas y «no tiene acceso a la configuración».
  2. En la BD compartida el rol `supervision` tenía `centro.gestionar` y `configuracion.acceder`, que `RolesSeeder` nunca le ha dado (añadidos a mano; la edición de roles no deja rastro en la auditoría). Con `centro.gestionar` cualquier dirección administraba todos los centros y tipos de centro (`CentroPolicy`/`TipoCentroPolicy::administra()`).
  3. `adm_usuarios` veía sin filtro todos los documentos e informes de ciudadanos en Filament y podía anular informes firmados; editaba plantillas y estilos de informe, horarios de centro y el catálogo de tipos de slot.
  4. `RelacionAcompananteResource` no tenía policy ni `canCreate`/`canEdit`: Filament abría el alta y la edición a cualquier usuario del panel.
- **Cambios:**
  - `AutorizaGestion` → solo `adm_sistema`. Nuevo trait `AutorizaGestionUsuarios` (`adm_sistema` y `adm_usuarios`) para `UsuarioRolResource`, `PerfilHorarioProfesionalResource`, `ExcepcionProfesionalResource` y `CuadranteMesResource`. `UsuarioResource` y `ProfesionalResource` no cambian.
  - Fuera `adm_usuarios` de `DocumentoResource`, `InformeResource` (lectura, listado sin filtro y anulación), `EstiloInformeResource`, `PlantillaInformeResource`, `HorarioCentroResource` y `RedResource`. `TipoSlotResource`: fuera `adm_usuarios`; la supervisión lo sigue gestionando (T-AGS-02).
  - `RelacionAcompananteResource`: `canCreate`/`canEdit` solo `adm_sistema`.
  - Migración `2026_11_25_100001`: quita `centro.gestionar` y `configuracion.acceder` a `supervision`. La dirección sigue editando su centro por `Centro::esDirigidoPor()`.
  - «Volver a VIDA» en el menú de usuario de Filament (`AdminPanelProvider::userMenuItems`), a `DestinoInicial::para()`, solo para quien tiene superficie operativa.
- **Tests** en `FilamentPanelAccessTest` (grupos F y G, 9 nuevos): configuración solo para `adm_sistema` (recorre los Resources del trait), `adm_usuarios` conserva usuarios y agendas, sin documentos ni plantillas, la migración, el enlace de vuelta y uno que recorre **todos** los Resources y falla si alguno admite altas de `supervision` o de `adm_usuarios` fuera de la gestión de usuarios. Comprobados en negativo (fallan devolviendo `adm_usuarios` al trait y sin el enlace).
- **Decisiones de implementación:**
  1. Se mantienen las comprobaciones por nombre de rol, como el resto del backoffice; su paso a permisos va en el barrido `role:` → permisos (BACKLOG).
  2. Las agendas de profesionales (perfiles horarios, excepciones y cuadrantes) siguen siendo de `adm_usuarios` porque su rol las incluye; los Resources no filtran por UO (BACKLOG).
  3. Lecturas que se mantienen para la supervisión: auditoría, alertas, centros y tipos (consulta), plantillas y estilos de informe, parámetros, redes, profesionales y tipos de slot.

---

## 2026-11-24 — Supervisión → Accesos: paginación, ordenación y filtros

- **Paginación con iconos enormes (causa raíz):** sin `config/livewire.php`, Livewire usaba su plantilla de paginación de Tailwind (`w-5 h-5`), que en la superficie operativa (sin Tailwind) pinta los SVG de anterior/siguiente a todo el ancho. Nuevo `config/livewire.php` con solo `pagination_theme => 'bootstrap'`: arregla todas las paginaciones Livewire de la superficie operativa (Accesos y Recursos de Intervención). Filament no usa esa plantilla. Textos en español: `lang/es.json` («Mostrando… a… de… resultados») y `lang/es/pagination.php`.
- **Ordenación por cabecera** en `AuditoriaPage` (`ordenar()`, lista blanca): profesional (nombre del profesional o, sin ficha, el email, igual que se pinta), ciudadano, fecha y hora (por defecto, descendente), acción (por la etiqueta visible) y motivo declarado. Un segundo clic invierte; desempate por fecha descendente. Parcial `supervision::livewire.partials.auditoria-th-ordenable`, mismo patrón que Mis casos.
- **Filtros:** profesional (desplegable con quienes han accedido a ciudadanos del ámbito) y ciudadano (texto, sin mayúsculas ni tildes, con debounce).
- **Tests** TF-SUP-F07 a F12 en `SupervisionTest` (paginación Bootstrap, filtro por profesional y ámbito, filtro por ciudadano sin tildes, orden por ciudadano, por profesional y por fecha, columna desconocida ignorada). F07 a F11 comprobados en negativo (fallan sin la configuración, sin los filtros y sin el orden). `crearHistoriaSocial()` del test admite el apellido.
- **Decisiones de implementación:**
  1. El nombre del ciudadano está cifrado: el filtro y el orden descifran en PHP los nombres de los ciudadanos con historia en el ámbito y pasan a SQL solo la lista de ids (`whereIn` y `array_position(?::bigint[], ciudadano_id)`), de modo que la paginación sigue en la BD. Se cargan con `AmbitoUoScope`, las mismas reglas que la relación `ciudadano` de cada fila.
  2. El desplegable de profesionales se calcula sobre todo el histórico del ámbito, no solo sobre el rango de fechas, para que el elegido no desaparezca al cambiar las fechas.
  3. Ningún cambio en qué accesos ve la supervisión: solo filtros y orden sobre la consulta existente.
- `ui:auditar` sin infracciones. Supervisión y Recursos: 124 passed; 1 fallo ajeno (`DocumentosCiudadanoTest`, ver BACKLOG).

---

## 2026-11-24 — Correcciones de la ronda 1 de staging: pasos 1 y 6 (superficie operativa única, R2 y R4)

Instrucciones: `docs/instrucciones-cli/2026-11-correcciones-staging-ronda1.md`, versión con R4 (superficie operativa única, decidida por el Delegado Digital el 23 nov).

- **Paso 0.5 (diagnóstico):** un solo panel de Filament (`/admin`); los tres menús operativos eran componentes Livewire (`intervencion.sidebar`, `supervision.sidebar`, `prestaciones.tramitacion-sidebar`) que fijaba cada layout Blade (`layouts.operativo`, `layouts.supervision`, `layouts.tramitacion`, `agenda::layouts.agenda-supervisor`). R4.2 no obligaba a fusionar paneles, así que no hacía falta esperar confirmación. `role:` en las rutas de Supervisión, Agenda (supervisor), Intervención, Ciudadanía, Prestaciones y Documentos (informes).
- **Paso 0.8 (inventario):** solo existían `citas.gestionar`/`citas.supervisar` (citación) y la policy `create` de `Ciudadano` (alta); no había permisos para Supervisión, Agenda, Tramitación ni el buscador.
- **Paso 1 (inicio, R4.5 a R4.8):**
  - `App\Support\Superficie\Superficie` (enum: prioridad, acceso por permiso, URL) y `DestinoInicial::para()`, el único resolutor, que sustituye a `User::destinoInicial()`. Lo usan el login (con `redirect()->intended()`), el primer acceso, la ruta `/` (logo) y «Volver al inicio».
  - Causa del bucle de EST-02: `/` pintaba «Redirigiendo…» (`inicio.blade.php`, retirada) cuando ningún rol daba destino. Ahora siempre hay destino: sin superficie ni administración, `/sin-rol` con el texto de R4.5.6.
  - El onboarding tenía su propia prioridad (administración primero): ahora usa `DestinoInicial` y descarta el destino solicitado antes del login.
  - Preferencia de página de inicio: `users.pagina_inicio` (migración `2026_11_24_100001`), «Página de inicio» en el menú de usuario y `PaginaInicioController` con validación en el servidor. Avisos de sesión (`with('toast')`) en `<x-avisos-toast>`.
  - Multicentro sin perfil horario: ya entraba con «Elige centro» en la barra superior; fijado con tests.
- **Paso 6 (menú único, R2, R4.1 a R4.4):**
  - `App\Support\Menu\RegistroMenu` (secciones fijas y entradas con su permiso o policy) y `EntradaMenu`; componente `menu-operativo` (`App\Livewire\MenuOperativo`, con los contadores de los tres menús anteriores) en todos los layouts. Eliminados los tres sidebars y `mensajes::partials.nav-bandeja`. Logo enlazado al inicio y «Administración» en el menú de usuario.
  - Permisos de superficie (migración `2026_11_24_100002`, `PermisosSeeder`, `RolesSeeder`): `supervision.panel` (supervision), `agenda.ver_propia` (intervencion), `tramitacion.bandeja` (tramitacion) y `ciudadano.buscar` (los cuatro roles que entraban en `ciudadania.*`). Se dan a los roles que ya entraban por `role:`, así que nadie gana ni pierde acceso.
  - Rutas a permisos: `supervision.*` y `agenda.supervisor.*` → `supervision.panel`; agenda, casos, mensajes y recursos de Intervención → `agenda.ver_propia` (Historia Social y plan siguen con `role:`, en un grupo aparte); `ciudadania.*` → `ciudadano.buscar`; bandeja de tramitación → `tramitacion.bandeja|supervision.panel`.
  - R2: se retiran a `supervision` `historia.leer`, `apunte.leer`, `apunte.leer_ajeno` y `documento.ver_carpeta` (decisión del desarrollador del 24 nov, paso 6.3; misma migración). La ficha no pinta el bloque de documentos sin permiso de documentos (`FichaCiudadanoPage::puedeVerDocumentos()`). En staging afecta a `coo.ciam`; `dir.ciam` y `dir.css` los conservan por `intervencion`.
- **Decisiones de implementación:**
  1. R4.6 dice «si solo tiene una superficie operativa, la opción no se muestra», pero `consulta_basica` sola accede a la citación y al buscador, y TF-STG-28 dice que no ve la opción. Solo cuentan las superficies de la prioridad (R4.5); el buscador es elegible pero no cuenta como una más.
  2. La bandeja de alertas, avisos y mensajes tiene dos rutas (supervisión e intervención). En el menú sale una sola vez, en «Mi trabajo», con la ruta de Supervisión a quien tiene `supervision.panel`.
  3. La bandeja de tramitación sigue abierta a la supervisión por la ruta (`|supervision.panel`), como antes, pero solo sale en el menú con `tramitacion.bandeja`.
  4. El buscador del menú es siempre `ciudadania.buscar` (`intervencion.buscar.index` se mantiene para los enlaces que lo usen).
  5. «Citación» pasa a llamarse «Bandeja de citación» en el menú, bajo la sección «Citación».
  6. `/sin-rol` sirve también para quien tiene roles sin superficie: título «Sin perfil de trabajo» y el texto de R4.5.6.
- **Tests:** `tests/Feature/Inicio/PaginaInicioTest.php` (TF-STG-01 a 04, 25 a 29 y 31) y `tests/Feature/Inicio/MenuYSupervisionTest.php` (TF-STG-19 a 21 y 30): 35 en verde. Negativos comprobados (TF-STG-01, 20, 21, 27 y 30). Adaptados al menú único TF-SUP-B01/B02, TF-MSG-BAN-09/10 y el de control de alertas. `npm run build` y `ui:auditar` sin infracciones.
- **Documentación:** `modulo-usuarios-permisos.md` (ROL 2 según R2, ROL 6 remite a `rol-consulta-profesional.md`, ROL 7 y nueva §2.7 bis «Superficie operativa y página de inicio»), `modulo-ciudadania.md` (ficha para supervisión), `decisiones-pendientes.md` (R2 implementada, R4), `decisiones-tecnicas.md` §1.4 y BACKLOG (barrido `role:`, `consulta_profesional`, ronda 2).

---

## 2026-11-23 — Correcciones de la ronda 1 de staging (pasos 0, 2, 3, 4, 5, 7 y 8)

Instrucciones: `docs/instrucciones-cli/2026-11-correcciones-staging-ronda1.md`. Decisiones R1–R3 del Delegado Digital (23 nov). **Pasos 1 y 6 en espera** del diseño de superficies con varios roles (decisión del desarrollador).

- **Paso 0 (diagnóstico):** sin la suite completa (decisión del desarrollador). EST-02: `consulta_profesional` no tiene superficie y `/` se queda en «Redirigiendo…». VEN-02: el buscador enlazaba a la Historia Social (`role:intervencion`) a `consulta_basica`. EST-04 (19 nov): la valoración guardaba la ficha antes del apunte sin transacción (ficha 14 huérfana, no borrada). EST-09: era de datos, `tec.ciam` sin adscripción; el desarrollador la puso en la UO 16. `APP_DEBUG=true` en staging, sin cambiar.
- **Paso 2 (ventanilla, R-02):** el buscador decide la acción de cada resultado por las policies (`BuscarCiudadanoPage::accionDe()`): Historia Social si `HistoriaSocialPolicy::view`, si no la ficha (`CiudadanoPolicy::view`), y «Solicitar acceso» para protegidas. Nuevo `App\Services\EnlacePersona` para los demás enlaces: el alta con persona existente (que además pasaba el id del ciudadano como id de historia) y la apertura de historia desde la ficha (tramitación se queda en la ficha). No se han tocado rutas.
- **Paso 3 (errores, R-03):** vistas propias 403, 404, 419, 429, 500 y 503 (`errors/pantalla.blade.php`): en la superficie del usuario para los 4xx con sesión y en un marco mínimo para los 5xx, sin sesión o en peticiones Livewire; nunca muestran el mensaje de la excepción (el 403 de Spatie salía en inglés). Identificador por petición (`IdentificadorError`, `ERR-XXXXXXXX`) en la pantalla y en el log (contexto de las excepciones y una línea por pantalla 4xx). Las `DomainException` de acciones Livewire o Filament se avisan con su mensaje sin perder el formulario (`AvisoExcepcionDominio`, enganchado a `Livewire\on('exception')`). Contenedor de toasts en el layout operativo (`<x-avisos-toast>`): los cinco `dispatch('toast')` que ya había no tenían quien los pintara.
- **Paso 4 (R1, RN-15 en toda actuación):** `CentroDeUsuario::puedeActuar()`, `exigirActuacion()`, `exigirActuacionAlAbrir()` (403 `ActuacionNoPermitida`, que sí muestra su mensaje), `sinCentro()` y `motivoSinActuacion()`. Comprobado al abrir y al guardar en entrevista, anotación, gestión, valoración, escala, solicitud de cita, prescripción, solicitud de prestación (también en el servicio), derivación (también en el servicio), informes (asistente, historial y servicio), subida de documentos, nueva atención y planes (crear, editar, seguimiento, activar y cerrar, por `PlanPage::exigirEdicion()`). Valoración y escala, en transacción. Modo lectura sin centro en la Historia Social y la ficha; el plan se ve en lectura a quien no puede editarlo. Las pantallas de citación pasan a `ActuacionNoPermitida`.
- **Paso 5 (R-05):** sin cambios de código: el buscador ya usa la policy (RN-17 con su salvedad). Tests.
- **Paso 7 (R3):** `SalidaCentroBloqueada::enlaces(User)` solo ofrece reparto y ausencias a quien supervisa un centro afectado. A los demás, la notificación nombra la dirección de cada centro y ofrece «Avisar a la dirección del centro» (`AvisoDireccionSalida`, trait `AvisaDireccionDelCentro` en las páginas de usuarios y profesionales de Filament). Vale también para el cierre de adscripción.
- **Paso 8 (R-08):** no reproducido: `ts1.css` tiene `documento.ver_carpeta`. La regla ya era la de varios roles (los permisos se suman); fijada con tests.
- **Decisiones de implementación:** (1) con varios centros y ninguno activo, el mensaje de RN-15 pide elegir el centro en la barra superior; (2) los 5xx no usan el shell operativo, para que un fallo de BD no impida pintar el error; (3) la solicitud de cita cuenta como actuación (se oculta en modo lectura); (4) `RegistrarEscalaPage` no autorizaba la historia al abrirse: ahora pasa por `AccesoExpediente`, como la valoración; (5) en la subida de documentos, primero el permiso (403) y después RN-15 (aviso).
- **Tests:** TF-STG-05 a 18 y 22 a 24 (los 19 a 21 son del paso 6), en `tests/Feature/Errores/PantallasErrorTest.php`, `Modules/Intervencion/tests/Feature/Circuito/UsuarioSinCentroTest.php`, `Modules/Intervencion/tests/Feature/Livewire/BuscadorPorPolicyTest.php`, `Modules/Centro/tests/Feature/TipoCentro/DesactivarDesdeAdministracionTest.php` y `Modules/Documentos/tests/Feature/CarpetaVariosRolesTest.php`. Adaptados a R1: `PlanPageTest`, `CierrePlanTest` y `DocumentosTestSetup` (usuarios con centro), TF-TCE-39 (rechazo al abrir) y TF-TCE-56/58 (enlaces por usuario).

---

## 2026-11-18 — Personas de prueba PRUEBA y agenda del CSS Entrevías (datos de staging)

- **Petición del desarrollador** para la batería de pruebas. Creadas en la BD compartida por los modelos y servicios de la aplicación (alta como `AltaCiudadano`, `AperturaHistoriaService`, `CitacionService::citarDirecto`, `AtencionCitaService`), todas con primer apellido PRUEBA:
  - **Ana PRUEBA García** (1066): historia 959 en el CSS Entrevías (UO 14), referencia `ts1.css`. Citas con `ts1.css`: 5 nov (completada por un apunte), 12 nov (incomparecencia), 25 nov y 10 dic (confirmadas).
  - **Marta PRUEBA López** (1067): `es_vvg` y `colectivo_extra_protegido` (RN-17), alta por la excepción VVG (sin padrón), historia 960 en el CIAM (UO 13), referencia `ts1.ciam`.
  - **Familia en el CSS**: Laura PRUEBA Martín (1068, historia 961, referencia `ts1.css`), Carlos PRUEBA Ruiz (1069) y Hugo PRUEBA Martín (1070, nacido en 2017); Hugo hijo de los dos, Laura y Carlos cónyuges (recíprocas por el modelo); unidad de convivencia 3 con los tres. Solo Laura tiene historia (decisión de implementación).
  - **Jorge PRUEBA Sánchez** (1071): sin historia.
- **Agenda del CSS Entrevías (incidencia):** los cuadrantes de noviembre y diciembre (3 y 4) se publicaron el 16 nov sin líneas ni huecos, porque el personal del centro tiene perfil horario desde el 17 nov (alta tras la limpieza de usuarios). Los cuatro perfiles por defecto (pendientes de verificar) pasan a vigentes desde el 2 nov; los dos cuadrantes vuelven a borrador y se regeneran y publican con `CuadranteGeneratorService` y `CuadrantePublicadorService` (como supervisor, `dir.css`): 84 y 92 líneas, 3.360 y 3.680 huecos. Copia previa de perfiles y cuadrantes en `~/backups/vida-20261118-antes-personas-prueba.dump`.
- Las citas pasadas se crearon hoy sobre huecos pasados: su historial (`cita_eventos`) lleva la fecha de hoy.

---

## 2026-11-18 — Informes: las plantillas no se ofrecían en el CIAM (datos de staging)

- **Causa:** las dos plantillas («Certificado vulnerabilidad» e «Informe psicológico») estaban en la UO 3 (Dirección General de Servicios Sociales). El asistente ofrece las de la UO del profesional y sus ancestros, como dice `modulo-documentos.md`; el CIAM Puente de Vallecas (UO 13) cuelga de Igualdad (13 → 16 → 15 → 2), no de la UO 3. El código es correcto.
- **Cambio (solo datos, BD compartida):** las dos pasan a la UO 2 (Área de Gobierno de Políticas Sociales, Familia e Igualdad), el ancestro común del CSS y del CIAM, por el modelo (queda versión). Antes estaban en la UO 3. Comprobado con la regla del asistente para `dir.ciam` (UO 13) y `dir.css` (UO 14): ambos ven las dos. La edición de plantillas va por rol (`adm_sistema`, `adm_usuarios`), así que el cambio de UO no la afecta.

---

## 2026-11-18 — Prestaciones: catálogo de staging sustituido por las 113 fichas de la Guía 2026

- **Petición del desarrollador**, para la batería de pruebas en staging: completar el catálogo con `docs/referencia/Guiaprestaciones2026.pdf` sin duplicar. Al comprobarlo, las 49 prestaciones de la BD (las del `PrestacionesSeeder`) no eran las de la guía: nombres genéricos, códigos propios (25 coincidían con códigos de la guía, casi todos de otra prestación: 020301 era AES y en la guía es la red de centros de acogida) y algunas no municipales. **Decisión del desarrollador:** borrarlas y cargar la guía completa.
- **BD compartida (staging):** copia previa en `~/backups/vida-20261118-antes-guia-prestaciones.dump` (prestaciones, vínculos, actividades, catálogos, versiones). Borradas físicamente las 49 y sus 4 versiones (los tipos de centro y documentos exigidos caen en cascada; no había solicitudes, prestaciones de persona, prescripciones ni registros que las usaran). Creadas las 113 por el modelo, con sus 160 vínculos de tipo de centro. La actividad 14 «Grupo de apoyo familiares VVG» pasa a 060312 (CIAM). Catálogo `prestacion.objetivo_general` con las etiquetas de la guía y `prestacion.categoria` sustituido por sus 22 categorías (0800 para el objetivo 08, que no tiene).
- **Extracción:** `pdftotext` por secciones de la ficha y enlaces de «Información complementaria» sacados de las anotaciones del PDF (una URL por ficha; 060312 no tiene). Resultado completo en `docs/referencia/prestaciones-guia-2026.json` (base para el futuro seeder).
- **Correspondencia con las columnas:** las secciones sin columna van etiquetadas en `condiciones_acceso` (población, perfil, criterios de prioridad y, en las económicas, cuantía, periodicidad, causas de extinción y reintegro), `obligaciones` (derechos y obligaciones específicos) y al final de `descripcion` (tipo y subtipo de centro, dispositivos técnicos).
- **Vías de acceso (decisión de implementación):** las 6 económicas y el SAD y la teleasistencia (040302, 040303, 040402, 050201, 050202) → expediente externo, tramitado en el centro de solicitud, como en el catálogo anterior; 29 de alojamiento, residencia, centro de día o escuela infantil → plaza; las 73 restantes → directa. Ninguna de tramitación interna ni de derivación: se configuran en Filament para las pruebas.
- **Tipos de centro (decisión de implementación):** el tipo donde se presta (según la ficha) y, además, `css_general` si se pide en el CSS (atención primaria, económicas o procedimiento por servicios sociales o trabajador social): 59; `ciam` para la categoría 0603 y 010306/010307: 14.
- **Migración `2026_11_18_100001`:** `nombre` a 255 y `aportacion_usuario`, `plazo_concesion`, `duracion_maxima`, `proveedor` y `financiacion_detalle` a `text` (la guía trae textos de hasta ~830 caracteres y un nombre de 202); en `PrestacionResource`, esos cinco pasan a `Textarea`. Aplicada en la BD compartida. Tests en `PrestacionesTest` (2; el de textos largos falla sin la migración). `Modules/Prestaciones/tests`: 94 passed.
- **Sin tocar** `PrestacionesSeeder` (decisión del desarrollador): ver BACKLOG.

---

## 2026-11-17 — Actividades: las sesiones nuevas llevan por defecto los profesionales de la actividad

- Petición del desarrollador. `ActividadesPage::nuevaSesion()` preselecciona los profesionales responsables de la actividad; se pueden quitar o añadir otros. Editar una sesión ya guardada mantiene los suyos.
- Test en `CicloVidaActividadTest` (comprobado en negativo); el fichero, 9 passed.

---

## 2026-11-17 — Filament: el widget «Alertas del sistema» no mostraba texto ni dejaba abrirlas (incidencia)

- **Causa:** la columna «Descripción» leía `mensaje`, que no existe en `Alerta` (los campos son `titulo` y `cuerpo`); el tipo salía como valor crudo; no había ninguna acción. Además listaba todas las alertas pendientes de origen sistema o asignación de roles, de cualquier destinatario: `admin@vida.local` veía las de la supervisión del CSS Entrevías y hasta el aviso personal «Tu solicitud de rol… ha sido aprobada» de `dir.css`, que no podía reconocer porque no era suyo.
- **Cambio:** `AlertasSistemaWidget` lista solo las pendientes del usuario (`Alerta::pendientesPara()`, la regla del buzón y la bandeja), con tipo («Alerta»/«Aviso»), título y texto; «Ver» (también al pulsar la fila) abre la alerta y la reconoce o descarta por `AlertaService::reconocer()`; las de asignación de rol enlazan con la ficha del usuario («Ver usuario»).
- Tests: `Modules/Usuarios/tests/Feature/AlertasSistemaWidgetTest.php` (2; fallan con el widget anterior). Usuarios y `FilamentPanelAccessTest`: 96 passed, 1 incomplete (de antes).

---

## 2026-11-17 — Usuarios: solicitudes de rol sin nadie que pudiera aprobarlas (incidencia)

### Causa
- `supervision` y `adm_sistema` tienen aprobación previa (§2.8): la resuelve la supervisión con la UO del usuario en su ámbito (misma UO o superior, por las dos jerarquías). En staging solo hay un supervisor, `dir.ciam@vida.local`, en la rama de Igualdad, así que la solicitud de `dir.css@vida.local` (CSS Entrevías, Atención Primaria) no la podía resolver nadie. Y el primer supervisor de una rama no se podía aprobar nunca. `dir.ciam` tiene el rol por un seeder.
- Además, `RolesPendientesWidget` (escritorio de Filament) permitía a cualquier `adm_sistema` o `adm_usuarios` aprobar cualquier solicitud sin comprobación alguna, también la que acababa de asignar, incluso a sí mismo: un camino para saltarse §2.8.

### Cambios
- **Decisión del desarrollador:** sin supervisor competente, la solicitud la resuelve `adm_sistema`; nunca la suya ni una asignada por él.
- `Modules\Usuarios\Services\ResolucionRolesService` (`supervisoresCompetentes()`, `puedeResolver()`, `aprobar()`, `denegar()`): único punto de resolución. `AprobacionesPage` delega en él (antes tenía la regla dentro) y conserva el 403.
- `RolesPendientesWidget`: columna «La resuelve» (supervisores competentes o adm_sistema) y «Aprobar»/«Denegar» con motivo solo cuando `puedeResolver()` lo permite. `adm_usuarios` ya no aprueba.
- Tests: `Modules/Usuarios/tests/Feature/ResolucionRolesTest.php` (7, negativos comprobados). Usuarios y Supervisión: 116 passed, 1 incomplete (de antes).

### Aprobación manual en staging
- Solicitud #41 (`coo.ciam@vida.local`, `supervision`, UO 16) aprobada a mano a petición del desarrollador, para pruebas: la asignó `admin@vida.local` y no hay supervisor competente, así que la regla nueva no deja resolverla a nadie (es lo esperado). Se cambió el estado por el modelo (el observer activó el rol en Spatie), sin tocar la lógica.

### Para el desarrollador
- Tras el despliegue, `admin@vida.local` ve la solicitud #35 de `dir.css@vida.local` en el escritorio de Filament y la puede aprobar. Con `dir.css` ya supervisor, las siguientes de su centro las resuelve él.

---

## 2026-11-17 — Staging: limpieza de los usuarios @demo.es y sus casos

A petición del desarrollador: todos los usuarios deben ser @vida.local; los @demo.es eran pruebas de una fase anterior.

- **Decisiones del desarrollador:** borrar solo los casos exclusivos de @demo.es (las 58 historias en que también son referencia ts1/ts2/ts3.ciam@vida.local se quedan; en ellas solo se quita lo hecho por los @demo.es) y **borrado físico con copia previa**. Es una excepción puntual a RN-20 (no borrar usuarios ni profesionales) y a las bajas lógicas, solo en staging.
- **Copia previa:** `~/backups/vida-20261117-1111-antes-limpieza-demo-es.dump` (`pg_dump -Fc` de la BD `vida`). Script y salida: `~/backups/limpieza_demo_es-20261117.{php,log}`.
- **Cómo:** una sola transacción. Desde las semillas (14 usuarios, sus 14 profesionales, 365 historias y sus 365 personas) recorre las claves foráneas y las parejas polimórficas: una referencia NOT NULL, o nullable a un caso, persona, plan o cita, borra la fila; una nullable a usuarios, profesionales o repartos se pone a NULL. `versiones.usuario_id`, sin FK, también se anula. Los triggers de inmutabilidad se desactivaron solo dentro de esa transacción. Simulado antes con rollback.
- **Borrado:** 14 usuarios y profesionales, 365 historias y personas, 401 planes (con objetivos, indicadores, actuaciones, firmas y cambios), 1.642 entrevistas, 1.216 seguimientos, 423 asignaciones de referencia, 400 contactos SIA, 1.288 slots, 132 líneas de cuadrante, 18 apuntes, 6 fichas, 1 cita, 1 solicitud de cita y sus 2 eventos, 64 auditorías, alertas, adscripciones y roles. Ningún documento, prescripción ni inscripción en actividades.
- **Queda:** 15 usuarios (todos @vida.local), 12 profesionales (2 sin usuario, de antes), 109 historias (89 abiertas, todas con referencia vigente) y 162 personas. Sin huérfanos; triggers activos.

---

## 2026-11-17 — Filament: guardar una ficha de valoración la dejaba sin campos (incidencia)

### Causa
- El Builder de campos de `TipoFichaResource` tenía un `dehydrateStateUsing` que devolvía `['campos' => [...]]`. Filament 5 sí aplica ese valor, pero lo reindexa como lista: a `mutateFormDataBeforeSave()` llegaba `[[...campos...]]`. `convertirSchemaBlocks()` descartaba en silencio todo bloque sin `type` y guardaba `['campos' => []]`, con el aviso «Guardado». Pasaba en cada guardado, hubiera cambios o no, también al crear. El comentario de las páginas suponía lo contrario (que Filament no aplicaba el valor).

### Cambios
- Fuera el `dehydrateStateUsing` del Builder: la única conversión es `TipoFichaResource::convertirSchemaBlocks()`, desde `mutateFormDataBeforeSave()`/`mutateFormDataBeforeCreate()`. Un bloque sin `type` y `data` lanza `LogicException` en lugar de descartarse.
- Test nuevo `Modules/Intervencion/tests/Feature/Filament/EdicionTipoFichaTest.php` (6 tests: añadir un campo, guardar sin cambios, selección con opciones y orden, añadir a una ficha con datos, crear con campos y bloque inesperado). Los 6 fallan con el código anterior. Tests de fichas de Intervención: 33 passed.

### Datos dañados en la BD compartida (staging)
- Tres tipos de ficha con `{"campos": []}`: #1 «Situación económica» (4 fichas; vacía desde junio: las fichas desde el 30 sep tienen la copia vacía), #2 «Situación de vivienda» (7 fichas; vacía desde antes del 25 sep y guardada de nuevo hoy a las 10:09) y #4 «Madurez personal» (sin fichas, guardada el 14 nov).
- Se pueden recuperar de `fichas.schema_snapshot`: #1 con 5 campos (ficha 9, 30 jun) y #2 con 6 campos (ficha 8, 29 jun). Lo añadido después y #4 no tienen copia. Restaurados #1 y #2 con la conformidad del desarrollador (por el modelo, con la validación del schema).

---

## 2026-11-17 — Fase 6: actividades grupales con inscripción (`2026-11-fase6-actividades.md`)

### Migración
- `2026_11_16_110001_create_inscripciones_sesion_table`: tabla `inscripciones_sesion` (vías `libre`/`prescripcion`, estado `inscrita`/`baja`, CHECK de vía, estado, prescripción obligatoria y motivo de baja; índice único parcial de una inscripción vigente por persona y sesión; trigger que rechaza el DELETE). `actividades.prestacion_id` y `motivo_baja`; `sesiones_actividad.motivo_cancelacion`, `fecha_cancelacion` y `cancelada_por_id`. F6-9: una inscripción por vía `prescripcion` por cada prescripción `activa` en una sesión `programada` (81 en la BD compartida, de mundos demo), inscrita por el usuario del profesional que prescribió. Se aplica con el despliegue.

### Modelo y servicios (módulo Centro)
- `InscripcionSesion` (con `Versionable`), enums `ViaInscripcion` y `EstadoInscripcionSesion`.
- `SesionActividad`: `aforoEfectivo()`, `aforoPrescripcionEfectivo()`, `capacidad()`, `aforoCompartido()` (F6-8), `ocupadas()`, `ocupadasContra()`, `plazasLibres()`, `admiteInscripciones()`, `inicio()` y `tieneParticipantes()`. Retirado el accesor `aforo_disponible`, que nadie usaba. `Actividad`: `prestacion()`, `admiteInscripciones()` y `ciudadanoInscritoEnCentro()`.
- `InscripcionActividadService`: `inscribir()` (acceso libre), `inscribirPorPrescripcion()`, `darDeBaja()` y `registrarBaja()`. Comprueba plazas y escribe con un bloqueo consultivo de PostgreSQL por sesión (`pg_advisory_xact_lock`), para que dos inscripciones simultáneas no superen el aforo. `InscripcionCentroRequerida` para F6-4.
- `CicloVidaActividadService`: `darDeBajaActividad()`, `cancelarSesion()`, `eliminarSesion()` (solo sin inscripciones ni prescripciones) y `marcarCelebrada()`.
- `PrescripcionService::crear()` admite `sesion_actividad` (F6-7): la prescripción nace `activa` con su inscripción, en la misma transacción, o no nace si no queda plaza. `cancelar()` da de baja la inscripción de la prescripción.
- `InscripcionSesionPolicy`: `inscribir`/`inscribirEnCentro` (adscritos al centro, RN-15, con `intervencion`, `consulta_basica` o `supervision`), `darDeBaja` (además, quien hizo la inscripción), `verInscritos` (personal del centro y su supervisión) y `gestionarActividad` (supervisión con el centro en su ámbito).
- Enganches como en las plazas: `PrestacionPersonaService::desdeInscripcion()` (F6-10, desde `PrestacionesServiceProvider`) y `AvisoActividadesService::avisarCancelacion()` (Intervención, por `AlertaService`; un aviso por profesional, sin nombres de personas).

### Interfaz
- Supervisión → Actividades: prestación vinculada, filtro «Ver también las dadas de baja», «Dar de baja» con motivo, sesiones con «Inscritos», «Cancelar» con motivo, «Marcar como celebrada» y «Eliminar» solo si está vacía. El estado de una sesión ya no se edita en el formulario (antes se podía poner «cancelada» a mano sin dar de baja a nadie) y el aforo no baja de lo ya ocupado. Vista de inscritos con vía, quién y cuándo, y aforo ocupado por vía, con `PresentacionPersona` (RN-17).
- Ficha de la persona: bloque «Actividades» (`ciudadania.actividades-persona`) con las inscripciones próximas y anteriores, «Dar de baja» e «Inscribir en actividad» (actividades activas del centro activo con acceso libre o mixto y sesiones con plaza; inscripción en el centro con consentimiento).
- `PrescribirRecursoModal`: tipo de recurso «Actividad grupal (sesión)», con la actividad (de cualquier centro), la sesión con las plazas de prescripción libres y la casilla de inscripción en el centro.

### Tests
- `Modules/Centro/tests/Feature/Actividades` (`AforoTest`, `InscripcionLibreTest`, `InscripcionPrescripcionTest`, `CicloVidaActividadTest`, `PermisosInscripcionTest`) y `Modules/Intervencion/tests/Feature/Actividades/InscripcionFichaTest`: TF-ACT-01 a 26 y 11 casos más (bolsa común, índice único, actividad de baja, protegida no visible, libre sin prescripción, formulario sin estado, aforo por debajo de lo ocupado, gestión solo por la supervisión, inscritos solo del centro, F6-4 en la ficha y TF-ACT-13 por el modal): 37 passed. Escenario en `Modules/Centro/tests/Concerns/ActividadesTestSetup.php`.
- Negativos comprobados (el test falla sin la protección): TF-ACT-03, 04, 08, 14, 18, 22 y 24.
- TF-ACT-04: con `RefreshDatabase`, los datos del test no se ven desde otra conexión, por eso el bloqueo es consultivo y no de fila; el test lo coge desde una segunda conexión y comprueba que la inscripción espera (`lock_timeout`).
- Suites de Centro, Supervisión, Intervención, Ciudadanía y Prestaciones y `tests/Feature/Demo`: 781 passed y 6 incomplete (de antes), sin fallos (unos 38 min). No se ha pasado la suite completa.
- `npm run build` y `ui:auditar`: sin infracciones.

### Decisiones tomadas en la sesión
- **F6-10 (desarrollador):** la prestación de la persona es una por persona y actividad, no una por inscripción; las bajas no la tocan.
- «Supervisión del centro», al inscribir, es la adscrita al centro: la que llega desde una UO superior (p. ej. `$coordIgualdad` por la jerarquía funcional) no inscribe (TF-ACT-22). Sí gestiona la actividad, como el resto de la pantalla de Actividades.
- La baja de una actividad cancela sus sesiones programadas futuras con «Actividad dada de baja: <motivo>» y avisa. Las instrucciones no lo decían: queda en el BACKLOG para confirmarlo.
- La prestación de la persona empieza en la fecha de la sesión de la primera inscripción.
- La inscripción por prescripción también pide la inscripción en el centro si la actividad la exige (F6-4 en el modal).
- No se inscribe a una persona protegida que el usuario no puede ver (RN-17), aunque esté adscrito al centro.
- El bloque «Actividades» va en la ficha de la persona (Ciudadanía) y no en la caja de herramientas de la Historia Social, para que lo usen `consulta_basica` y quien no lee la historia.

---

## 2026-11-16 — Infraestructura: planificador y cola en staging; citas de prueba en el CIAM

### Infraestructura
- El servidor no tenía cron para `schedule:run`: ninguna tarea programada se ejecutaba. El desarrollador añadió la entrada al crontab de `jupiter` (el mismo usuario que el worker de PM2). Queda documentado en la sección 18 de `docs/decisiones-tecnicas.md`.
- `ci.yml`: el despliegue termina con `php artisan queue:restart`. Hasta ahora el worker seguía con el código cargado al arrancar (13 nov).
- BACKLOG: cron y worker en la configuración del servidor para producción.

### Datos de prueba en la BD compartida (CIAM Puente de Vallecas, centro 13)
- 85 citas confirmadas del 17 nov al 7 dic de 2026: una por cada caso de referencia vigente en el centro de cada profesional con rol `intervencion` activo (dir.ciam 4, ts1 25, ts2 25, ts3 27, psicologa 4; aux2 no tiene casos). Tipo «Cita», presencial, urgencia ordinaria, destino y modo `referencia`, en huecos `disponible` (no de urgencia) elegidos al azar, con motivos variados.
- Se crearon con `CitacionService::citarDirecto()` actuando como `adm1.ciam` (tramitación): cada cita tiene su solicitud citada y sus eventos (`cita_eventos`), y el slot queda reservado. Script desechable, no versionado. No están etiquetadas en `demo_world_registros`: `demo:reset` no las identifica como demo.

---

## 2026-11-16 — Agenda: la creación de citas nunca proponía huecos (incidencia)

### Diagnóstico
- La búsqueda de huecos (`BusquedaHuecosService`) funcionaba; en la BD compartida (staging) no había **ningún slot**: 0 cuadrantes, 0 líneas, 0 slots y 0 citas. Los slots solo nacen al publicar un cuadrante y nunca se había publicado ninguno.
- Además, aunque se publicara: `horario_centro_tipo_slot` estaba vacía (el materializador devuelve 0 sin avisar) y los dos horarios tenían la vigencia mal (CIAM Puente de Vallecas, centro 13: `0006-01-01`; CSS Entrevías, centro 14: `2029-06-01`).
- Publicar desde Filament (`CuadranteMesResource`) solo cambiaba el estado, sin materializar los slots (el texto de la acción lo decía).
- El tipo genérico «cita» admitía cualquier tipo de slot activo, también los internos (Descanso, Trabajo propio, Mesa de trabajo).

### Datos corregidos en la BD compartida (decisión del desarrollador: los dos centros; el genérico, solo Entrevista)
- Vigencia de los horarios de los centros 13 y 14 desde el 2026-01-01; tipo de slot Entrevista enlazado a los dos horarios.
- Cuadrantes de noviembre y diciembre de 2026 generados y publicados desde los perfiles horarios (`CuadranteGeneratorService::generarYPublicarAutomaticamente`): CIAM 3.318 + 3.824 slots, Entrevías 616 + 672. La búsqueda propone huecos en los dos centros.

### Cambios de código
- `CuadranteMesResource`: «Publicar» usa `CuadrantePublicadorService` (materializa los slots).
- `TipoCita`: el genérico se limita a sus tipos de slot enlazados si tiene alguno (sin enlaces, cualquiera, como antes). Migración `2026_11_16_120001` que enlaza el genérico con Entrevista.
- `BusquedaHuecosService::hayAgendaPublicada()`; la cita directa y la bandeja de citación dicen «el centro no tiene agenda publicada para estas fechas» en lugar de «no hay huecos» cuando no hay slots en la ventana.
- **Publicación automática del cuadrante (decisión del desarrollador):** servicio `PublicacionAutomaticaCuadrantes`, comando `agenda:publicar-cuadrantes [--mes=AAAA-MM] [--centro=ID]` y tarea programada el día 20 de cada mes a las 02:30 para el mes siguiente (`routes/console.php`). No toca centros que ya tienen cuadrante ese mes (en cualquier estado) ni publica cuadrantes que nacerían vacíos (sin horario vigente, sin tipos de slot o sin perfiles activos). Tests: `PublicacionAutomaticaCuadrantesTest` (5), negativos comprobados (no pisar el cuadrante existente, no publicar vacío).
- **Entrevías:** vigencia del horario corregida a `2019-06-01` (el `2029` era una errata, confirmado por el desarrollador).
- Tests: `Modules/Agenda/tests/Feature/Citas/AgendaPublicadaTest.php` (3), con negativos comprobados (publicar sin materializar, genérico sin restricción). `ui:auditar` sin infracciones. Suite de Agenda: 197 passed.

---

## 2026-11-16 — Fase 5: informes desde la interfaz operativa (`2026-11-fase5-informes.md`)

### Decisiones del desarrollador (16 nov)
- **F5-1 confirmada:** dos formas de firmar; la subida del PDF firmado fuera de VIDA es la activa y AutoFirma integrada queda preparada e inactiva por configuración.
- **F5-2 confirmada:** validación mínima (firma íntegra con `pdfsig`, mismas páginas, identificador en el pie) y se guarda el titular del certificado.
- **`ResolverFuentesInforme::resolver()` se implementa en esta fase:** era un stub que devolvía `[]` (todas las secciones automáticas salían vacías y TF-INF-06 no podía pasar).

### Paso 0 — Verificación
- Suites de partida: Documentos 107 passed; Intervención 337 passed y 1 incomplete (previo).
- `pdfsig` 26.01 instalado; staging está en la misma máquina y ningún perfil de AppArmor confina `pdfsig`.
- Plantillas en la BD compartida: #1 «Certificado vulnerabilidad» (`informe_social`, 4 secciones automáticas) y #2 «Informe psicológico» (`informe_psicologico`). 0 informes. `generarBorrador()` funcionaba con las dos, pero con las secciones automáticas vacías, los merge tags sin sustituir y sin identificador en el pie.

### Cambios
- **Migraciones:** `2026_11_16_100001` (`informes.firmante_certificado` y `deleted_at`; `piso_firmados.sustituido_en`, índice único parcial por plan activo en lugar del `unique`, FK a `planes_intervencion`, documento sin borrado en cascada; tipo documental `piso_firmado` vinculable a persona y plan) y `2026_11_16_100002` (`parametros_informe`).
- **Generación del PDF:** `generarBorrador()` (con la marca «BORRADOR · sin validez») y `generarParaFirmar()`; «Ref. INF-000123» en el pie de cada página (`Informe::identificador()`); secciones automáticas como tabla etiqueta → valor; texto libre saneado (`SaneadorHtmlInforme`, `symfony/html-sanitizer`) y con merge tags; estilo de la primera adscripción vigente del autor (antes se leía `users.unidad_organizativa_id`, que no existe, y se aplicaba siempre el de la UO 1).
- **Firma (paso 3):** `MetodoFirma::PdfFirmadoExternamente`; contrato `FirmadorInforme` con `FirmaExternaSubida` (activa) y `FirmaAutoFirma` (`documentos.firma.autofirma_activa`, por defecto `false`); `ValidadorFirmaPdf` (`pdfinfo`, `pdfsig`, `pdftotext`, con `LC_ALL=C`) y `FirmaRechazadaException`; `ServicioFirmaInforme::firmar(Informe, MetodoFirma, pdf, actor)` valida, custodia sin reescribir, guarda método y titular y deja un apunte `documento` en la historia; `anular()` exige motivo. `FirmadorSimulado` para tests (PAdES en PHP con `openssl_cms_sign`).
- **Interfaz (pasos 1, 2 y 4):** `InformesHistorial` en la caja de herramientas «Informes» de `CiudadanoPage` (sustituye a «Módulo de informes en construcción») y en `PlanPage`; `NuevoInformeWizard` (rutas `intervencion.informes.nuevo` y `editar`) con plantilla, redacción con guardado automático, vista previa e iframe, y firma; `InformePdfController` (vista previa y PDF para firmar, solo el autor, auditado); `PisoFirmadoUpload` en «Seguimiento y firmas» de `PlanPage` con `PisoFirmadoService` (sustitución = versión nueva del mismo documento).
- **Permisos (paso 5):** `InformePolicy` (ver por `HistoriaSocialPolicy::view`; crear por escritura en la historia o responsable/equipo de un plan activo; editar, firmar y eliminar el autor sobre su borrador; anular el autor sobre su firmado) y `PisoFirmadoPolicy`. `DocumentoPolicy`: el PDF de un informe solo con `InformePolicy::view`.
- **Variables auxiliares (paso 6):** `ParametroInforme` (caché), `ParametroInformeSeeder` (desde `DocumentosSeeder`), `VariablesDinamicas`, `MergeTagsCatalogo` con las tres categorías, `ParametroInformeResource` (edita solo `adm_sistema`; la supervisión consulta).
- **Tests:** TF-INF-01 a 28 en `Modules/Documentos/tests/Feature/Informes/` (6 ficheros, trait `InformesTestSetup`; 36 tests con 8 casos base del validador) y TF-DOC-22 a 25 en `VariablesAuxiliaresTest`. 21 negativos comprobados (lista en el fichero de instrucciones). Tests antiguos adaptados: `DocumentosTest` (TF-DOC-13 a 16 y 20 firman con `FirmadorSimulado`; TF-DOC-17 y 18 con planes reales por la FK nueva) y `RetencionDestruccionTest`.
- `npm run build` y `ui:auditar` sin infracciones. PHPStan limpio en los ficheros nuevos y reescritos.
- **Suite completa** (unos 80 min): 1540 passed, 12 incomplete, 1 skipped, 0 failed. Sin fallos nuevos (tampoco aparecen ya los 2 previos de `CuadranteSupervisorTest`).

### Decisiones de implementación no previstas en las instrucciones
- **Identificador** `INF-{id con 6 dígitos}` dibujado en el lienzo de cada página, con o sin estilo de UO. La vista previa lleva la marca de borrador y el validador rechaza un PDF que la contenga (`es_borrador`), para que no se firme la vista previa por error.
- **Borradores con baja lógica** (`SoftDeletes`) en vez de borrado físico (CLAUDE.md: no hay hard deletes).
- **PISO firmado:** tipo documental propio `piso_firmado` creado por migración; sustituir crea versión nueva del mismo documento y un `PisoFirmado` nuevo, y el anterior queda con `sustituido_en` (el pasado no se sobrescribe).
- **`DocumentoPolicy`:** el PDF de un informe solo lo ve quien puede ver el informe, aunque otra vía (p. ej. la de tramitación por sus solicitudes) diera acceso al documento.
- **`InformePolicy` registrada:** la página «Ver» de `InformeResource` (Filament) pasa por ella; `adm_sistema` necesita también poder leer la historia (coherente con «adm_sistema no tiene acceso privilegiado a datos de ciudadanos»).
- **Plantillas del asistente:** las activas de las UO de las adscripciones del profesional y sus ancestros (`visiblesParaUo`).
- **Editor de texto libre:** el `contenteditable` de la síntesis del plan (clase `plan-editor-area`, descripción del catálogo ampliada), con guardado a los 1,5 s sin escribir y al salir del campo.
- **Organigrama de los tests:** `InformesTestSetup` cuelga las juntas y el Área de una UO «Ayuntamiento» (como en producción) para que una plantilla sea visible para el CSS y el CIAM.
- **Prioridad de las variables auxiliares:** contextuales > dinámicas > parámetros, como el `array_merge` de las instrucciones y `modulo-documentos.md` (el texto de las instrucciones decía que los parámetros ganaban a las dinámicas).
- **TF-DOC-22 a 25** van en `VariablesAuxiliaresTest` (con `DocumentosTestSetup`, que siembra roles y `adm_sistema`) y no en `DocumentosTest`.

---

## 2026-11-15 — Fase 4: atención administrativa (`consulta_basica`) y delta de citas (`2026-11-fase4-consulta-basica.md`)

### Decisiones del desarrollador (15 nov)
- **F4-1 confirmada:** `consulta_basica` ve los datos objetivos de una persona protegida solo si está adscrita al centro de su historia o de un plan en curso (D4 y RN-17 sobre §3.2 del documento de roles). Ya lo cumplía `CiudadanoPolicy` por RN-17; queda probado (TF-CBA-09 y 10).
- **Documentos de `tramitacion`:** en la ficha, solo sus documentos del día; además abre los documentos de las personas cuyas solicitudes tramita, y en la página de la solicitud sigue viendo la carpeta de la persona para vincular (RN-10 de la fase 3 bis, que chocaba con «no ven la carpeta completa»).
- **Permiso nuevo `documento.ver_carpeta`** para decidir quién ve la carpeta completa (no estaba en las instrucciones): se da a `adm_sistema`, `supervision`, `intervencion` y `consulta_profesional`, los que la veían.

### Paso 0 — Verificación
- **Suites de partida:** la ejecución quedó contaminada (se editó código mientras corría y se lanzó un test en paralelo sobre `vida_testing`): 17 fallos al final, en Acceso y Documentos, que desaparecen al relanzar esas suites con el código terminado (Acceso 36 passed, Documentos 100 passed). Según SESSION no había fallos previos en estos módulos.
- **Bloques de `FichaCiudadanoPage` antes del cambio:** edición de Capa 1 por `CiudadanoPolicy::update`; relaciones por rol (`intervencion`, `tramitacion`); «Ir a HS» por rol `intervencion`; referencia con fechas e historial y «Otras prestaciones» sin condición; prestaciones de la persona por `solicitud.ver`; accesos recientes por rol (y sin pintar). No había banner de protegido en la ficha ni bloques de citas o de estado de la historia.
- **Subida de documentos:** `CicloVidaDocumentoService::altaDocumento()` → `IngestaDocumentoService`; `documentos.created_by` guarda quién lo subió y cada versión su autor. Sin retirada lógica.

### Cambios
- **Permisos (paso 1):** migración `2026_11_15_130001_permisos_consulta_basica_fase4` (solo añade) y `PermisosSeeder`/`RolesSeeder`. Nuevos: `ciudadano.editar_relaciones`, `historia.ver_estado`, `cita.ver_historial`, `documento.ver_carpeta`, `documento.subir`, `documento.gestionar_propios`. `consulta_basica` gana además `ciudadano.crear`; `tramitacion`, `citas.solicitar` y `citas.gestionar`. Reparto por rol en `modulo-usuarios-permisos.md` §4.4. **`RolesSeeder` pasa a ser aditivo** (antes `syncPermissions`).
- **Ficha por permiso (paso 2):** bloque «Historia Social» (`historia.ver_estado`: estado y referencia vigente, nada más; `HistoriaSocial::etiquetaEstado()`); la referencia con origen, fechas e historial y el cambio de referencia, solo con `historia.leer`; «Otras prestaciones», con `solicitud.ver`; accesos recientes, con `historia.leer`; relaciones con `CiudadanoPolicy::editarRelaciones()` (permiso y regla de operación de la UO, que antes no se aplicaba a las relaciones). `AltaCiudadano` autoriza con `CiudadanoPolicy::create` al montar y al guardar.
- **Historial de citas (paso 3):** componente `Modules\Agenda\Livewire\Citas\HistorialCitasFicha` (`agenda.historial-citas-ficha`), reprogramadas agrupadas con su sustituta, todas las futuras y las 10 pasadas más recientes con «Ver más»; «Reprogramar o cancelar» lleva a `CitaPage`.
- **Documentos propios del día (paso 4):** estado `retirado` y columnas `retirado_en`, `retirado_por_id`, `motivo_retirada` (migración `2026_11_15_130002`, rehace el CHECK de `documentos.estado`); `Documento::disponibles()`, `estaDisponible()`, `esPropioDelDia()`; `CicloVidaDocumentoService::retirar()` y `actualizarDatos()`; `DocumentoPolicy` con `gestionarPropio()` y vías de otros módulos (`AccesoDocumentoAdicional`, `AccesoDocumentosTramitacion` en Prestaciones); `DocumentoController` autoriza con la policy; `DocumentosCiudadano` con las dos vistas y «Sustituir fichero», «Cambiar datos» y «Retirar». Las solicitudes de prestación excluyen los retirados (listas, envío, aportación y vinculación).
- **Citas para `tramitacion` (paso 5):** avisos de solicitud creada a `consulta_basica` y `tramitacion` del centro; la citación usa el layout de cada rol (`User::layoutOperativo()`); «Citación» y «Buscar ciudadano/a» en el menú de tramitación.
- **Superficie (paso 6):** quien da citas sin otra superficie entra por la búsqueda de ciudadanos (`User::destinoInicial()`, por `citas.gestionar`). El menú operativo oculta agenda, casos, mensajes y recursos a quien no tiene `intervencion` (reproduce el middleware de esas rutas), lleva la búsqueda a `ciudadania.buscar` y el alta a quien puede crear ciudadanos.
- **Tests:** TF-CBA-01 a 30 en verde, más TF-CBA-21 ter (documentos de tramitación por la solicitud) y 29 bis (migración de permisos): `Modules/Ciudadania/tests/Feature/ConsultaBasica/` (5 ficheros y el trait `ConsultaBasicaTestSetup`), `Modules/Agenda/tests/Feature/Citas/HistorialFichaTest.php` y `TramitacionCitasTest.php`, `Modules/Documentos/tests/Feature/DocumentosPropiosTest.php`, `Modules/Prestaciones/tests/Feature/Solicitudes/DocumentosTramitacionTest.php`.
- **Negativos comprobados** (se quitó la protección y el test falló): TF-CBA-02 (detalle de la referencia), 04 (regla de UO en relaciones), 10 (consulta externa de protegidos), 14 (nombre interno y motivo), 16 y 17 (acciones del historial por policy), 21 (`DocumentoPolicy` por propios), 22 (día natural) y 25 (motivo obligatorio). TF-CBA-08 y 30 descansan en protecciones que ya existían (la ficha no tiene banner; middleware `role:intervencion`) y no se han mutado.
- **Tests antiguos adaptados al diseño nuevo:** `AutenticacionTest` (TF-AUTH-03, 11, 15, 16, 16b, 17 y 19) y `SinRolTest`: `consulta_basica`, rol mínimo de los tests de autenticación, entra ahora por la búsqueda de ciudadanos; `NavegacionTest` TF-LW-NAV-22: tramitación ya no ve «Ir a HS» ni deshabilitado; `RelacionesCiudadanoTest` TF-LW-REL-06 y 17: `consulta_basica` edita relaciones y el caso sin permiso pasa a supervisión. Nota en `decisiones-tecnicas.md` §1.4.
- **Suite completa:** 1485 passed, 16 failed, 12 incomplete, 2 skipped (unos 51 min). De los 16: los 2 previos de `CuadranteSupervisorTest`; los 11 tests antiguos de la línea anterior (corregidos: Auth, la navegación y las relaciones de Ciudadanía dan 85 passed, 2 incomplete y 1 skipped previos); y TF-CBA-02, 13 y 14, que fallaban por una vista Blade compilada obsoleta: al comprobar el negativo de TF-CBA-14 se restauró la vista con `mv` desde la copia (conserva la fecha antigua) y Laravel siguió sirviendo la mutada. Con `php artisan view:clear` pasan los diez de `HistorialFichaTest` y `EstadoHistoriaTest`. No se ha relanzado la suite completa.
- `npm run build` y `ui:auditar` sin infracciones.
- Documentación: `roles-consulta-basica-tramitacion.md`, `modulo-citas.md`, `modulo-ciudadania.md`, `modulo-documentos.md`, `modulo-usuarios-permisos.md`, `decisiones-tecnicas.md` (sección 16), tabla de estado de las instrucciones y `CLAUDE.md` §6.

### Decisiones de implementación
- **Retirada como estado** (no solo columnas): «no se lista ni se sirve» ya se decidía por el estado, como `destruido`.
- **El historial de citas es un componente de Agenda** incrustado en la ficha, sin acciones propias: reprogramar y cancelar siguen en `CitaPage` y `CitacionService`.
- **«Cambiar datos»** edita también descripción, emisión y metadatos del tipo (no solo el tipo y las personas), porque un tipo nuevo puede exigir metadatos que no tenía. Asociar a alguien que no es de la unidad de convivencia se rechaza con error (en el alta se sigue filtrando en silencio).
- **Relaciones con la regla de UO:** también para `intervencion`, que antes editaba relaciones de cualquier persona.
- **Avisos de cita a dos roles:** las alertas van dirigidas a rol y UO, así que se crea una por rol.
- **Quedan decisiones de interfaz por rol** documentadas: «Ir a HS» y el menú operativo (reproducen `role:intervencion`), el tipo de atención del modal de atención y las excepciones PSH/VVG del alta (BACKLOG).

---

## 2026-11-15 — FK a `ciudadanos` en `accesos_protegidos` y `revelaciones_identidad`

### Cambios
- **Migración** `2026_11_15_120001_add_ciudadano_foreign_to_accesos_y_revelaciones`: FK con `restrictOnDelete` en las dos tablas. Antes comprueba las dos y, si alguna tiene filas cuyo ciudadano no existe, aborta sin tocar ninguna. En la BD compartida ambas están vacías (0 filas, consulta de solo lectura del 15 nov). Con esto **ninguna columna `ciudadano_id` del esquema queda sin FK**.
- `AccesoProtegidoFactory`: `ciudadano_id` pasa de `fake()->numberBetween(1, 99999)` a `Ciudadano::factory()`. Ningún test usa la factory ahora mismo; los que crean accesos lo hacen con `AccesoProtegido::create()` y un ciudadano real.
- Comentarios de las migraciones originales (`2026_03_11_153334` y `2026_05_22_100004`) actualizados para remitir a la nueva.
- **Tests:** `tests/Feature/Acceso`, `tests/Feature/Anonimizacion`, `PersonasProtegidasTest` (Centro), `AccesoDocumentoTest`, `Modules/Usuarios/tests`, `Modules/Supervision/tests` y `Modules/Intervencion/tests`: 539 passed, 6 incomplete (previos). Las tres FK comprobadas en `vida_testing` (`pg_get_constraintdef`).

### Decisiones de implementación
- `revelaciones_identidad` se creó sin FK a propósito («para no crear dependencia de integridad»). Se añade igualmente: los ciudadanos solo tienen baja lógica y `audits`, que también es un registro legal, ya tenía esta FK, así que la restricción no impide nada legítimo. `RevelacionIdentidadService` siempre registra a un ciudadano que existe.

---

## 2026-11-15 — FK `historias_sociales.ciudadano_id → ciudadanos` y tests con ciudadanos inventados

### Cambios
- **Migración** `2026_11_15_110001_add_ciudadano_foreign_to_historias_sociales`: FK con `restrictOnDelete` (los ciudadanos solo tienen baja lógica). Antes de crearla cuenta las historias huérfanas y, si hay alguna, aborta con un mensaje claro. La BD compartida tenía 0 de 474 (comprobado el 15 nov, en solo lectura). Cierra el TODO de la migración de marzo.
- **Tests y factory corregidos**, que creaban historias con un `ciudadano_id` inventado (literal o `fake()->numberBetween`) y ahora usan `Ciudadano::factory()->create()->id`: `AutorizacionDatosTest` (los 4 tests del scope y el helper), `EscalaTest`, `VisibilidadApuntesTest`, `ValoracionFichasTest`, `EntrevistaTest`, `SeguimientoTest`, `VersionadoPlanTest`, `HistoriaSocialPolicyTest`, `ApuntePolicyTest` y `EntrevistaFactory`.
- **Negativo comprobado:** con la FK y sin corregir los fixtures fallaban 60 tests de esos ficheros, todos por la FK.
- **Tests:** `AutorizacionDatosTest`, `Modules/Escalas/tests`, `Modules/Intervencion/tests` y `Modules/Usuarios/tests`: 444 passed, 2 incomplete (previos). `AusenciasSupervisorTest`, que crea historias con un id recibido por parámetro, 9 passed; `DemoAditivoTest` y `MigracionCircuitoTest` (insertan en `historias_sociales` directamente), en verde.

### Decisiones de implementación
- Las otras dos columnas `ciudadano_id` sin FK (`accesos_protegidos` y `revelaciones_identidad`) no se tocan: van al BACKLOG.

---

## 2026-11-15 — Tests: fallo previo de `AutorizacionDatosTest` (FK de `audits`)

### Cambios
- **Causa:** `crearHistoriaSinScope()` creaba la historia con un `ciudadano_id` aleatorio que no existe en `ciudadanos`. `historias_sociales.ciudadano_id` no tiene FK (TODO de la migración de marzo), pero `audits.ciudadano_id` sí, y `HistoriaSocialService::actualizar()` audita la edición con el titular de la historia. Por eso fallaba solo `servicio_historia_social_permite_actualizacion_con_permiso`, el único test del fichero que edita una historia.
- **Corrección (solo en el test):** el helper crea antes un `Ciudadano` real (`Ciudadano::factory()->raw()` sin el scope de UO). No se toca la aplicación.
- **Tests:** `tests/Feature/AutorizacionDatosTest.php`, 18 passed.

### Decisiones de implementación
- La FK `historias_sociales.ciudadano_id → ciudadanos` no se añade en esta sesión. La BD compartida no tiene historias huérfanas (0 de 474, consulta de solo lectura), pero unos 20 tests de 7 ficheros crean historias con ids inventados y fallarían. Va al BACKLOG.

---

## 2026-11-15 — Fase 3 bis: solicitudes de prestación y expedientes (`2026-11-fase3bis-solicitudes-expedientes.md`)

### Decisiones del desarrollador (15 nov)
- **Vía inicial de las prestaciones existentes:** económicas, SAD, SAD intensivo, teleasistencia y ayuda a domicilio para familias → expediente externo (tramitadas por el centro de solicitud hasta configurar otra unidad); alojamientos, residencias, centros de día y acogidas → plaza; el resto → directa.

### Cambios
- **Migraciones:** `2026_11_15_100001` (unidad tramitadora, formulario de solicitud y código del gestor en `prestaciones`; `tipo_fichas.uso`; `prestacion_documentos_exigidos`; vía inicial de las prestaciones existentes), `100002` (`solicitudes_prestacion`, `solicitud_prestacion_personas`, `solicitud_prestacion_eventos` y `prestacion_persona_eventos` con trigger de solo inserción, `resoluciones_solicitud`, `resolucion_lineas`, `prestaciones_persona`; `prescripciones.prestacion_id` y `plan_apuntes.fuente`), `100003` (retira `solicitudes_servicio`, sin registros fuera de tests) y `100004` (permisos `solicitud.*` y `prestacion_persona.gestionar` en una BD ya sembrada).
- **Modelos y servicios** (módulo Prestaciones): `SolicitudPrestacion`, `SolicitudPrestacionEvento`, `ResolucionSolicitud`, `ResolucionLinea`, `PrestacionPersona`, `PrestacionPersonaEvento`, `PrestacionDocumentoExigido`; enums `EstadoSolicitudPrestacion`, `AccionEventoSolicitud`, `OrigenActualizacion`, `SentidoResolucion`, `EstadoPrestacionPersona`. `SolicitudPrestacionService` (único punto de escritura; `registrarActualizacion()` idempotente para las cuatro vías de RN-07; `procesarAviso()`), `ResolucionService`, `PrestacionPersonaService`. Adaptador `Gestor\AdaptadorGestorExpedientes` con `GestorManual` (por defecto) y `GestorSimulado`; `config/prestaciones.php`; comando `expedientes:consultar` en el scheduler. Policies de la solicitud y de la prestación de la persona.
- **Interfaz:** «Solicitar prestación» en la caja de herramientas de la Historia Social, en cada objetivo del plan y tras registrar un seguimiento; pantalla de la solicitud; bandeja de tramitación (`prestaciones.bandeja`) con layout y menú propios del rol `tramitacion`, que entra por ella (`User::destinoInicial()` y onboarding); bloque «Prestaciones» en la ficha; resumen en la cabecera de la Historia Social (`statPrestaciones()`, P-03 resuelta). `PrestacionResource` con vía, unidad tramitadora, formulario, código del gestor y documentos exigidos.
- **Retirada de `SolicitudServicio`** (modelo, test y tabla).
- **Tests:** `Modules/Prestaciones/tests/Feature/Solicitudes/` (7 ficheros): TF-SOL-01 a 44 en verde. `PrestacionFilamentResourceTest` adaptado: la vía de acceso es obligatoria en una prestación activa. Autoload de `Modules\Prestaciones\Tests` en `composer.json`.
- **Negativos:** la sesión de implementación se cortó sin dejar constancia de qué tests se comprobaron en negativo; no se afirma ninguno.
- Docblocks añadidos a métodos anteriores sin documentar en ficheros tocados (`PlanPage::guardarDiagnostico()`, `Apunte::newFactory()`, `TipoFicha::newFactory()` y `booted()`).
- `npm run build` y `ui:auditar` sin infracciones.
- Documentación: `modulo-solicitudes-expedientes.md` (estado y §9, implementación), `modulo-prestaciones.md`, `modulo-intervencion.md`, `modulo-centros.md`, `modulo-documentos.md`, `modulo-integraciones.md`, `roles-consulta-basica-tramitacion.md` §4, `decisiones-pendientes.md` (P-01 y P-03 resueltas), tabla de estado de las instrucciones y `CLAUDE.md` §6.

### Decisiones de implementación no previstas
- **Snapshot de configuración** en la solicitud (vía, unidad, formulario, código del gestor, documentos exigidos y número de versiones de la prestación) en lugar de un `prestacion_version_id`.
- **Documentos:** un documento de la persona puede vincularse también a su solicitud; los subidos desde la solicitud entran por `CicloVidaDocumentoService::altaDocumento()` con los dos vínculos.
- **Seguimiento → solicitud:** `solicitudes_prestacion.seguimiento_id` como campo de contexto, sin pivote.
- **Apunte automático** de resolución con tipo `gestion_coordinacion` y `plan_apuntes.fuente` (`gestor_expedientes` o `registro_manual`).
- **Plazas:** `prescripciones.prestacion_id` solo se rellena si la prescripción nace de «Solicitar prestación»; al asignarse la plaza se crea la prestación de la persona activa. Las prescripciones abiertas desde Recursos no crean ninguna (BACKLOG).
- **Supervisión** recibe todos los permisos de solicitud (crear, ver, tramitar, registrar a mano, gestionar prestaciones de la persona).
- Accesos a solicitudes de personas protegidas auditados como `acceso_restringido`; tramitación no ve la Historia Social.

### Tests de cierre
- `Modules/Prestaciones/tests`: 91 passed.
- Centro 137, Ciudadanía 105, Documentos 100, Usuarios 71 (1 incomplete), `tests/Feature/Auth` 40 (1 incomplete, 1 skipped), `tests/Feature/Acceso` 36, `FilamentPanelAccessTest` 16, Intervención 337 (1 incomplete): sin fallos; los incomplete y skipped son previos.
- **Suite completa** (unos 49 min): 1466 passed, 3 failed, 12 incomplete, 2 skipped. Los 3 fallos son previos: `AutorizacionDatosTest` (FK de `audits`) y los 2 de `CuadranteSupervisorTest` anotados en el BACKLOG el 14 nov. Sin fallos nuevos.

---

## 2026-11-14 — Dependencias: Laravel 12.72.0 (CVE-2026-128083)

### Cambios
- El hook de pre-commit bloqueaba por `composer audit`: `laravel/framework` 12.69.3 afectado por CVE-2026-128083 (baja, «Task Output Injection - Concurrency Process», publicado el 13 nov; corregido en 12.71.0). `composer update laravel/framework --with-dependencies` con `--with` para mantener `symfony/clock`, `css-selector` y `translation` en 7.4 (la primera resolución los subía a 8.1; ver la entrada del 11 nov). Laravel 12.72.0; parches de Symfony 7.4, Carbon 3.15.1, Guzzle 7.16.1, `phpdotenv` 5.8.0 y otros menores. Solo cambia `composer.lock`. `composer audit`: sin avisos.
- Tests tras la actualización: circuito de la fase 3, Acceso, Supervisión y Auth: 156 passed, 1 incomplete y 1 skipped (previos).

---

## 2026-11-14 — Fase 3: circuito de intervención completo (`2026-11-fase3-circuito-intervencion.md`)

### Paso 0 — Verificación
- Suites de referencia (Intervención, Centro, Ciudadanía, Mensajes, `tests/Feature/Acceso`): 710 passed, 1 incomplete, sin fallos previos. Piezas de la fase 2 presentes (`tiposPlan()`, `centroActivo()`, `gestionaProtegido()`, `TipoCentro`).
- BD compartida: 0 planes con `tipo` incoherente; 396 sin `tipo_plan_id` (371 activos y 25 cerrados, todos `general_asp`, creados el 26 jun 2026); de los activos, 239 con historia en el CSS Entrevías y 132 en el CIAM Puente de Vallecas. 0 apuntes `derivacion` creados con la herramienta de la caja. **Ningún tipo de centro tenía tipos de plan** (`tipo_centro_tipo_plan` vacío): no se podía abrir ningún plan en staging.
- Lectores que decidían «es el PISO» por `tipo`: `CiudadanoPage::pisoActivo()`, `MisCasosPage` (subconsulta del plan) y `RegistrarValoracionPage::registrarApunte()`; además `PlanPage::crearNuevoPlan()` fijaba `general_asp`. Nivel 1 por la UO de la historia en `PlanDeIntervencionPolicy`, `CiudadanoPolicy`, `HistoriaSocialPolicy` y `AmbitoUoScope` (todos por `AmbitoUsuario`). Alertas con enlace: `origen_type`/`origen_id` de `Alerta`.

### Decisiones del desarrollador (14 nov)
- Los planes **activos** sin tipo pasan a PISO, salvo los 132 cuya historia es del CIAM, que pasan a **PIA** (entrada directa, centro CIAM). Los cerrados sin tipo no se tocan.
- PIA en el tipo de centro `ciam` y PISO en `css_general` (migración de datos).
- **`supervision` por sí solo no lee ni edita planes**: la dirección o un responsable superior que los necesite tiene además `intervencion`. Se quita `plan.leer` al rol (RolesSeeder y migración `2026_11_14_100004`). Donde las instrucciones dicen «la supervisión del centro edita el plan», se entiende supervisión **con** `intervencion`.
- La retirada de la herramienta «Derivación» de la caja, comentada con Claude Web, ya estaba en estas instrucciones (F3-6, B4.4).

### Cambios
- **Migraciones:** `2026_11_14_100001` (`tipos_plan.es_principal` + índice único parcial; marca `piso`), `100002` (corrección de datos y tipos de plan por tipo de centro), `100003` (`planes_intervencion.centro_id`, relleno por la UO de la historia, índice único parcial «un plan vigente por tipo»), `100004` (`plan.leer` fuera de `supervision`), `100005` (`prestaciones.via_acceso` y `tipo_plan_derivacion_id`), `100006` (`derivaciones` y `derivacion_eventos` con trigger de solo inserción), `100007` (`plan_indicador_valoraciones` con trigger).
- **A — Tipos de plan:** `TipoPlan::es_principal` (uno, de ASP; modelo e índice) y `TipoPlan::principal()`; `PlanDeIntervencion` deriva `tipo` del ámbito, rechaza uno incoherente y exige tipo de plan en los planes nuevos; `esPrincipal()`, scopes `principal()` y `vigentes()`, relación `centro()`. `PlanDeIntervencionService::crear()` con todas las reglas de apertura (A2.2). `PlanPage` crea por el servicio, ofrece solo los tipos abribles y preselecciona si hay uno (botón «Crear plan»). `pisoActivo()` → `planPrincipalActivo()`; `MisCasos` y `RegistrarValoracionPage` por el tipo principal. `HistoriaSocial::centro()`. Seeder: tipos de ASP de ejemplo en `css_general`.
- **A3 — Acceso del equipo del plan:** `AmbitoUsuario::leePorPlan()`, `centrosDeLaPersona()`, `uoIdsPlanesEnCurso()`; `gestionaProtegido()` y `restringirHistoriasGestionables()` incluyen los centros de los planes en curso. `CiudadanoPolicy::view` y `HistoriaSocialPolicy::view` leen por plan (sin `update`). `PlanDeIntervencionPolicy` reescrita: editan responsable, supervisión del centro (con `intervencion`) y, en el principal, la referencia vigente. **Todas las acciones de escritura de `PlanPage` comprueban la policy** (antes solo activar y cerrar). Ficha: bloque «Planes de la persona». `MisCasos`: «Otros planes de los que soy responsable».
- **B — Derivación:** enum `ViaAcceso`, validación en `Prestacion`, campos en `PrestacionResource`, prestación de prueba `DER-PIA` en `PrestacionesSeeder`. Modelos `Derivacion`, `DerivacionEvento` (inmutable), enum `EstadoDerivacion`. `DerivacionService` (derivar, aceptar, rechazar, anular, con apuntes y alertas). Componente `DerivacionesPlan` en el plan principal (modal, historial, anulación), «Derivar» en cada objetivo y sus derivaciones, cabecera «Nace de la derivación…» en el especializado. Bandeja `supervision.derivaciones` (`DerivacionesPage`) con entrada en el menú. Retirada la herramienta «Derivación» y `CiudadanoPage::crearDerivacion()`.
- **C — Evaluación de objetivos:** `PlanIndicadorValoracion` (inmutable); `PlanObjetivoIndicador::registrarValoracion()` deja historial; `EvaluacionObjetivosService` (propuesta de estado y seguimiento en transacción); evaluación en la herramienta Entrevista al programar el seguimiento (todo en una transacción con la entrevista); evolución de cada indicador en el plan.
- **D — Plazas:** `AvisoPlazasService`; `PrescripcionService` con resolver del TSR vigente y aviso de plaza libre (configurados en `IntervencionServiceProvider`); `AsignarPlazaModal` avisa por `AlertaService` (antes solo `Log::info`).
- **E — Referencia:** enum `MotivoCambioReferencia`, componente `CambioReferencia` en «Centro y referencia» de la ficha; `cambiarManual()` exige supervisión adscrita, profesional elegible y avisa al saliente y al entrante; `AsignacionCentroService::asignarManual()`/`descartar()` comprueban el centro.
- **Tests:** `Modules/Intervencion/tests/Feature/Circuito/` (9 ficheros, trait `CircuitoTestSetup`): TF-CIR-01 a 43 en verde (03 y 07 en un solo test de migración). Ajustados tests antiguos que creaban planes sin tipo de plan (ahora obligatorio), `TipoCentroTestSetup` (PISO principal), la factoría de planes (tipo de plan por defecto), `PlanContenidoTest` (7 tipos del seeder), `CierrePlanTest` y `ObjetivosIndicadoresTest` (sin `TipoPlan::first()`, que tras la marca de principal devolvía otro tipo), `MigracionTipoCentroTest` (cuenta las migraciones por nombre) y retirado TF-LW-CIU-15 (`crearDerivacion`, sustituido por TF-CIR-43).
- **Negativos comprobados** (quitando la protección, el test falla): TF-CIR-01, 02, 04, 08 (subconsulta del equipo en el scope), 10, 13, 17, 21, 24, 30, 34, 37, 40 y 43.
- `npm run build` y `ui:auditar` sin infracciones.
- Documentación: `modulo-intervencion.md` (§5.1, §5.2, §5.2.1, §5.7 «Derivación», §6.2 bis), `modulo-prestaciones.md`, `modulo-solicitudes-expedientes.md` RN-01, `modulo-asignacion.md` §4.5, addenda de Tipo de Centro (RN-17 ampliada), `modulo-usuarios-permisos.md` (rol `supervision`), `CLAUDE.md` §6 y tabla de estado de las instrucciones.

### Decisiones de implementación no previstas
- **Centro obligatorio en planes nuevos:** lo exige `PlanDeIntervencionService::crear()`, no el modelo, porque las factorías y los escenarios de demo crean planes sin centro (BACKLOG).
- **Plan principal sin referencia vigente:** lo puede abrir cualquier profesional adscrito al centro de la historia (las instrucciones solo hablan del TSR o la supervisión).
- **«Vigente» para «un plan por tipo»:** `borrador` o `activo`; `en_revision` es la versión sustituida de `crearNuevaVersion()` y no cuenta.
- **Propuesta de estado para `si`:** conseguido (las instrucciones no lo decían).
- **Resolver derivaciones y cambiar la referencia** exige supervisión **adscrita** al centro, no la de UO superiores: lo piden TF-CIR-21 y 37, aunque E1 citaba `supervisa()` (que incluye el ámbito). Puede afectar a la bandeja «sin referencia» resuelta por una coordinación superior (BACKLOG).
- **Identidad en la bandeja de derivaciones:** la supervisión adscrita al destino ve siempre la identidad (RN-19) aunque todavía no tenga acceso a la historia.
- **Lectura por plan para no protegidos:** también la da el rol `intervencion` con el centro del plan en su ámbito, igual que la salvedad de protegidos, para que la regla sea la misma.
- **`planActivo()` de la ficha** (apuntes y cita de seguimiento) pasa a ser el plan principal en curso o, si no hay, el último del que el usuario es responsable.
- **`Derivacion` sin `Versionable`:** el historial de `derivacion_eventos` cumple esa función, como en las citas. Motivos cifrados.
- Las alertas de derivaciones, plazas y referencia **no nombran a la persona**.

### Suite completa
- Antes de los ajustes finales: 1417 passed, 14 failed, 12 incomplete, 2 skipped. De los 14: el previo de `AutorizacionDatosTest`; 2 de `CuadranteSupervisorTest` (Agenda) que **también fallan sin los cambios de esta fase** (comprobado con `git stash`, probablemente por la fecha; al BACKLOG); y 11 de tests antiguos afectados por la fase, ya corregidos (ver arriba).
- **Tests de cierre** (tras los ajustes y Pint): Intervención, Ciudadanía, Supervisión, Prestaciones, `tests/Feature/Auditoria` y `tests/Feature/Acceso`: 592 passed, 1 incomplete (previo); unos 19 min.

---

## 2026-11-13 — Tipo de Centro: cierre de la fase (fase 2, paso 10)

### Cambios
- **TF-TCE-34** (`Modules/Centro/tests/Feature/TipoCentro/MigracionTipoCentroTest.php`): deshace las 11 migraciones desde `2026_11_12_100001`, carga datos con el esquema anterior (catálogo `centro.tipo`, centros con clave, `prestacion_tipo_centro` por clave, un `HorarioCentro`), vuelve a migrar y comprueba el estado (un tipo por clave con denominación, todo con tipo, catálogo antiguo inactivo, horarios intactos sin herencia, columnas de la addenda §6.2 fuera y `centros.horario` como accesor). Todo dentro de la transacción del test (DDL transaccional de PostgreSQL); el esquema de `vida_testing` queda intacto (comprobado). **En negativo:** sin desactivar el catálogo antiguo en la migración 100006, falla.
- Corregida la `down()` de `2026_11_12_100006`: no volvía a crear el índice único `(prestacion_id, tipo_centro)` que su `up()` borra, y no se podía volver a migrar. Solo afecta a la vuelta atrás; nada aplicado cambia.
- Tabla de estado de `2026-10-tipo-centro-tests.md` completa: TF-TCE-01 a 60 implementados y en verde.
- Documentación (§11 del diseño): `modulo-centros.md` (§2.1, §2.2 con la UO instrumental, §4.1), `modulo-asignacion.md` §8 (configuración del tipo, RN-21 y 23), `modulo-agenda.md` §2.1 (herencia y cierres), `modulo-prestaciones.md` (`tipo_centro_id`, `centro.tipo` retirado), `modulo-intervencion.md` (tipos de plan y fichas por tipo de centro), `modulo-usuarios-permisos.md` (ámbito por UO, RN-13 a 23, y resolutor de accesos a protegidos), `propuesta-requisitos-y-tareas-guiadas.md` §3 (selector y centro por defecto, decididos) y `documentacion-proyecto.md` (User, Prestaciones, Centro y Agenda). `CLAUDE.md`: los dos ficheros de Tipo de Centro, hechos.
- BACKLOG: cerrados «Tipo de Centro: en ejecución», «Bandeja de asignaciones con protegidos» (RN-19), lo de varias UO con varios centros de «Perfil horario por defecto: pendientes» (D1) y la extracción del centro del usuario (`CentroDeUsuario`); nuevo «Tipo de Centro: decisiones pendientes del diseño» con §13. «Borrar un usuario con casos vigentes» (D5) ya se cerró en el paso 8 quinquies.
- **Suite completa** (unos 54 min): 1388 passed, 12 incomplete, 1 skipped y 1 failed: el previo de `AutorizacionDatosTest` (FK de `audits`). Sin fallos nuevos.

### Criterios de finalización
- **Rama:** A (la asignación estaba implementada). **Mapeo de tipos:** el del paso 0 (decisiones del 12 nov, entrada de ese día).
- **Lectores fuera de `ConfiguracionEfectivaCentro`:** grep de `inscripcion_libre`, `centro_prestacion`, `centro_segmento_poblacion`, `centros.horario` y los campos de horario de `horarios_centro` en `app`, `Modules` y seeders, sin migraciones ni tests: solo quedan escrituras y definiciones (formularios de Filament, modelos, factories, `TipoCentroService` sobre los campos del propio tipo, `MigracionTipoCentro`) y lecturas a través del servicio (accesor `Centro::horario`, `CentroResource`, `PerfilHorarioPorDefectoService`). `HorarioLaboralService` de Mensajes usa su propio horario de catálogo, no el del centro.
- **Datos en la BD compartida:** 0 centros sin tipo (de 3), 0 filas de `prestacion_tipo_centro` sin tipo, 0 asignaciones de referencia sin centro; las migraciones `2026_11_13_100002` y `100003` aplicadas en staging.
- Ningún camino cambia `centros.tipo_centro_id` (inmutable en el modelo; el formulario no lo envía en edición) ni `tipos_centro.codigo` (el modelo lo rechaza; el formulario no lo envía).

## 2026-11-13 — Tipo de Centro: interfaz en Filament (fase 2, paso 9)

### Cambios
- `TipoCentroResource` (grupo «Centros y Servicios», solo administrador por `TipoCentroPolicy::create`/`update`): identificación (código en lectura tras el alta, denominación vigente e historial), UO funcional y público, catálogo (prestaciones en lectura con enlace a `PrestacionResource`, tipos de plan, fichas, restricción en centro), horarios con vigencia y cierres comunes, asignación, protocolo y centros del tipo en lectura. Alta con denominación y horario inicial por `TipoCentroService::crear()`; edición por `actualizar()` (solo lo que cambia). Acciones: «Programar nueva denominación», «Programar horario», «Añadir cierre» y «Dar de baja» (RN-11: con centros activos se rechaza y se notifica). Sin borrado.
- `CentroResource`: nombre y nombre corto en lectura tras el alta (historial de denominaciones y «Programar nueva denominación»); tipo de gestión, UO, dirección, código postal y coordenadas deshabilitados para quien no administra (la dirección del centro edita contacto, notas y protocolo); fuera el interruptor «Activo» y la fecha de cierre del formulario (baja por la acción «Dar de baja»); UO funcional entre lo «solo tipo»; protocolo y horario con insignia «Heredado del tipo»/«Personalizado» (hint de Filament) y «Volver al protocolo del tipo»/«Volver al horario del tipo»; cierres del tipo (lectura) y propios con «Añadir cierre» (avisa de las citas afectadas, que no se cancelan); exclusiones de catálogo solo si el tipo lo permite («Exclusiones de catálogo», por `ExclusionCatalogoService`).
- `App\Filament\Acciones\CentroTipoAcciones`: acciones y listados comunes a tipos y centros (renombrar, añadir cierre, dar de baja, historiales), todas por los servicios con su policy.
- `HorarioCentroResource` ya tenía el interruptor «Heredar horario del tipo» con el horario del tipo en lectura: sin cambios.
- Tests: `Modules/Centro/tests/Feature/TipoCentro/InterfazTipoCentroTest.php` (5): TF-TCE-31 por Filament, denominación y horario del tipo programados, la directora en el formulario del centro, exclusiones y renombrado y baja de un centro. **En negativo:** abriendo `TipoCentroResource` al backoffice falla TF-TCE-31; sin el deshabilitado de los campos, falla el de la directora.

### Decisiones
- No hay ficha pública del centro en Livewire: esa parte del paso 9 no aplica.
- La insignia de herencia es el *hint* nativo de Filament (sin clases propias).
- `ConfiguracionCentroPage` (Supervisión) cambia el nombre corto de la UO, no del centro: no afecta a las denominaciones y no se toca.
- No se pueden quitar cierres desde la interfaz (no estaba pedido; los cierres pasados no se tocan). Anotado en el BACKLOG.

## 2026-11-13 — Tipo de Centro: bajas de profesionales (fase 2, paso 8 quinquies; RN-20 a 23)

### Cambios
- **Sin borrado (RN-20):** `User::delete()`/`forceDelete()` y `Profesional::delete()`/`forceDelete()` lanzan `LogicException`. `UsuarioResource` y `ProfesionalResource` sin borrado (`canDelete()` y `canDeleteAny()` falsos, `getDeleteAuthorizationResponse()` deniega); la acción «Desactivar» (`App\Filament\Acciones\DesactivarAction`) sustituye a `DeleteAction` en las tablas y en las páginas de edición. Mi equipo (`EquipoPage`): «Dar de baja» pasa a «Desactivar» (sin fecha ni casilla «confirmo que se reasignarán»), con lo pendiente por centro y enlaces; el equipo ya no lista profesionales inactivos.
- Migración `2026_11_13_100003_add_desactivacion_to_users_table`: `users.desactivado_en` y `desactivado_por_id`. `User::estaDesactivado()`, scope `noDesactivados()`; `canAccessPanel()` falso para desactivados.
- Proveedor de autenticación `eloquent_activos` (`AppServiceProvider`, `config/auth.php`): excluye a los desactivados del login, la sesión, «recordarme» y Filament.
- `UsuarioUo`: no se borra (`LogicException`); al adelantar `fecha_fin` exige RN-21 (`SalidaCentroService::exigirSalidaLibre()`) y, guardada, cierra los perfiles horarios del usuario en ese centro. Repeater de adscripciones con `deletable(false)`; `EditUsuario::beforeSave()` comprueba RN-21 antes de guardar nada y notifica con enlaces.
- `Modules\Intervencion\Services\Asignacion\SalidaCentroService`: `pendientes()` (casos de referencia vigentes con `ActividadCasosService::historiasDe()` y citas confirmadas desde hoy en el centro), `exigirSalidaLibre()`, `cerrarAdscripcion()`, `cerrarPerfilesHorarios()`, `pendientesDeUsuario()`, `desactivarUsuario()` (RN-22: todos sus centros; cierra sus adscripciones), `desactivarProfesional()` y `puedeDesactivar()` (nunca a uno mismo; `adm_sistema`; `adm_usuarios` y `supervision` en su ámbito). `PendientesSalida` y `SalidaCentroBloqueada` (mensaje con el recuento y `enlaces()`: «Repartir casos» → Asignaciones, pestaña actividad; «Reasignar citas» → ausencias).
- **RN-23:** migración `2026_11_13_100002_centro_obligatorio_en_asignaciones_profesional` (rellena `centro_id` con el centro de la UO de la historia, 474 filas en la BD compartida, 371 vigentes, y lo hace `NOT NULL`; se detiene si alguna no tiene centro deducible). `AsignacionProfesional` toma el centro de la UO de la historia si no se indica. Fuera el respaldo por UO de `ActividadCasosService::casosVigentes()`; `AperturaHistoriaService` y `AsignacionReferenciaService::crear()` reciben el centro no nulo. Nada en el cambio de adscripción toca las asignaciones (comprobado: el único observer de `UsuarioUo` crea perfiles horarios).
- `PoolReferenciaService`: los usuarios desactivados no entran en el sorteo ni en el reparto. Actividad del equipo: «Dado de baja» también para desactivados.
- Tests: `Modules/Centro/tests/Feature/TipoCentro/BajasProfesionalesTest.php`, TF-TCE-55 a 59 con 56 bis (formulario de Filament) y 58 bis (RN-22). **En negativo:** sin la comprobación del modelo `UsuarioUo` fallan 56 y 58; sin el `delete()` de `User`, falla 55.
- Adaptados: `UsuarioSoftDeleteTest` → `UsuarioSinBorradoTest` (el borrado se rechaza; las cuentas borradas antes siguen ocultas), `UsuarioAutogestionTest` (acción `desactivar`), `SupervisionTest` D04 a D06 (desactivar en Mi equipo), y datos de prueba sin centro por RN-23 (`MisCasosPageTest`, `NavegacionTest`, `PanelRedaccionTest`); `ActividadCasosTest` y `RepartoCasosTest` simulan el «dado de baja» como borrado anterior a RN-20.
- Ejecutados: Usuarios, Supervisión, Centro, Agenda, Auth, Demo, Acceso y `FilamentPanelAccessTest` en verde (previos: 1+1+5 incomplete, 1 skipped); Intervención y Mensajes, 31 fallos de datos de prueba (RN-23 y borrado), corregidos y en verde (ficheros afectados: 35 + los de Asignación y Navegación). `npm run build` + `ui:auditar` sin infracciones.

### Decisiones
- **Decisiones del desarrollador (13 nov):** rellenar `centro_id` y hacerlo obligatorio; conservar el trait `SoftDeletes` solo para las 13 cuentas y 6 profesionales borrados antes (todos de prueba), que siguen ocultos, en lugar de convertirlos en desactivados.
- No había servicio que cerrase adscripciones (solo el repeater de Filament): RN-21 se exige en el modelo `UsuarioUo` para cubrir cualquier camino.
- Cerrar la salida de un centro cierra los perfiles horarios del profesional en él (`activo = false`, `vigente_hasta`): el sorteo y el reparto se basan en el perfil, no en la adscripción.
- Desactivar cierra las adscripciones vigentes con fecha de hoy. La desactivación es inmediata (sin fecha futura).
- Las citas que bloquean son las confirmadas con fecha desde hoy, en el centro y del profesional.
- Pendientes en el BACKLOG («Bajas de profesionales: lo que queda tras RN-20 a 23»): reactivar, vigencia hasta fin del día, hora de las citas, centro del enlace al reparto.

## 2026-11-13 — Tipo de Centro: personas protegidas (fase 2, paso 8 quater; RN-17 a 19)

### Cambios
- `AmbitoUsuario`: `uoIdsProtegidos()` (adscripciones directas vigentes; con rol `intervencion`, todo el ámbito: salvedad de RN-17), `gestionaHistoria()` (nivel 1: ámbito y, si la persona está protegida, RN-17), `gestionaProtegido()`, `historiaProtegida()` y `restringirHistoriasGestionables()` (subconsulta de historias que el usuario gestiona).
- `CiudadanoPolicy`, `HistoriaSocialPolicy` y `PlanDeIntervencionPolicy` (`view`, `update` y `delete`): el nivel 1 pasa por `gestionaHistoria()`; una persona protegida de un centro donde el usuario no la gestiona va al camino de la consulta con acceso aprobado.
- `AmbitoUoScope` (historias, personas, planes) y el scope de `Apunte`: la condición de ámbito es la subconsulta de historias gestionables.
- `BuscarCiudadanoPage`: el nivel de cada resultado sale de `gestionaHistoria()` (antes, solo de las adscripciones directas, distinto de las policies); el aviso de una solicitud de acceso va a cada resolutor de RN-18 y no al rol `supervision` de la UO.
- `App\Services\ResolucionAccesoProtegido`: `resolutores()` (director vigente del centro con cuenta; sin él, `supervision` adscrita directamente a la UO del centro), `puedeResolver()` (nadie resuelve la suya), `pendientesPara()`, `aprobar()` (caducidad futura; por defecto `dias_acceso_protegido`, 30 días) y `denegar()` (motivo obligatorio). Cada resolución se audita (`editar` con antes y después) y se avisa al solicitante.
- Migración `2026_11_13_100001_add_motivo_resolucion_to_accesos_protegidos` (columna nullable) y `AccesoProtegido::motivo_resolucion`.
- `AprobacionesPage`, pestaña «Accesos a expedientes»: lista las solicitudes que el usuario resuelve, con aprobar (fecha de caducidad) y denegar (motivo); la pestaña aparece también sin `tiene_colectivos_protegidos` si hay solicitudes que resolver.
- `AsignacionesPage::aplicar()`: una entrada de persona protegida solo la resuelve la supervisión adscrita al centro (RN-19); la identidad ya seguía a la policy.
- Tests: `Modules/Centro/tests/Feature/TipoCentro/PersonasProtegidasTest.php`, TF-TCE-48 a 54 (50 con aprobar y denegar) y 60, por scope, policy, listados y buscador. **En negativo** (sin la restricción de RN-17) fallan 48, 53 y 60.
- Adaptados: `BuscarCiudadanoPageTest` BUS-08 y 08b (el aviso va a la supervisión adscrita, sin director) y `AuditObserverTest` (el profesional crea apuntes: necesita centro por RN-15 del bloque anterior; no estaba en las suites de impacto).
- **Suite completa** (unos 46 min): 1373 passed, 12 incomplete, 1 skipped y 4 failed: el previo de `AutorizacionDatosTest` y los tres citados, corregidos (16 passed). `npm run build` + `ui:auditar` sin infracciones.

### Decisiones
- **Caducidad por defecto:** no había ninguna configurada; clave `dias_acceso_protegido` de `ConfiguracionService`, 30 días si no está.
- **Motivo de denegación** en una columna de la solicitud (antes no se guardaba en ningún sitio).
- **Nivel del buscador** alineado con las policies (RN-13): quien gestiona por la jerarquía superior ve nivel 1, no 2.
- RN-19 se comprueba con la adscripción al centro (`CentroDeUsuario::adscritoA()`), no con `gestionaProtegido()`: la salvedad de `intervencion` no alcanza a resolver la bandeja de supervisión.

## 2026-11-13 — Tipo de Centro: permisos de tipos y centros (fase 2, paso 8)

### Cambios
- `Modules\Centro\Policies\TipoCentroPolicy` y `CentroPolicy`, registradas en `CentroServiceProvider`. Tipos: lectura para el backoffice; crear, modificar, renombrar, horario, cierres comunes y baja, solo administrador; borrar, nunca. Centros: alta, renombrado y baja, solo administrador; editar, cierres, horario y exclusiones, el administrador o el director vigente del centro; ver, administrador, director o quien lo supervisa (D1.8); borrar, nunca.
- `Centro::esDirigidoPor()` y `scopeDirigidosPor()` (director vigente de `DirectorCentro` cuyo profesional es el del usuario). `User::accedeAlBackoffice()`, que ahora usa también `canAccessPanel()`.
- Servicios con la policy cuando hay actor: `CentroService` (`darDeAlta`, `actualizar`, `darDeBaja` y el nuevo `renombrar`), `TipoCentroService` (`crear`, `programarHorario`, `darDeBaja` y los nuevos `actualizar` y `renombrar`), `CierreCalendarioService::crear()` y `ExclusionCatalogoService` (`excluir` y `quitar`, que recibe un actor opcional). `CentroService::actualizar()` limita al director a `CAMPOS_DEL_DIRECTOR` (teléfono, email, web, notas y protocolo) y rechaza el resto sin cambiar nada.
- Filament: `CentroResource` crea y edita según la policy (antes, el permiso directo) y no borra; `EditCentro` guarda por `CentroService::actualizar()` solo los campos que cambian. `HorarioCentroResource` se abre al director, limitado a sus centros (listado, selector de centro y comprobación al guardar en `CreateHorarioCentro` y `EditHorarioCentro`).
- Tests: `Modules/Centro/tests/Feature/TipoCentro/PermisosTest.php`, TF-TCE-31, 32 y 33. **En negativo** (sin la autorización de los servicios ni el registro de las policies) fallan los tres.
- Suites: Centro, Prestaciones, Supervisión, Usuarios, Auth, acceso al panel y los tests de Filament de horarios, tipos de cita y retención: 354 passed, 2 incomplete y 1 skipped (previos).

### Decisiones
- **Administrador = permiso `centro.gestionar`** (solo lo tiene `adm_sistema`), el que ya usaba `CentroResource`, en lugar de comprobar el nombre del rol.
- **Sin actor, sin comprobación:** los servicios aceptan `actor = null` para migraciones, seeders y comandos; las pantallas pasan siempre el usuario.
- **Campos del director:** contacto (teléfono, email, web), descripción (`notas`) y protocolo. La dirección queda fuera: la usan la geocodificación y la asignación por domicilio.
- El horario de otro centro devuelve 404 al director (el listado ya lo excluye), no 403.
- La parte de Filament de TF-TCE-31 espera a `TipoCentroResource` (paso 9), igual que deshabilitar en el formulario de centro lo que el director no puede editar.

## 2026-11-13 — Tipo de Centro: centro de trabajo en la barra superior y centro supervisado (fase 2, paso 8 ter cerrado)

### Cambios
- `App\Livewire\CentroTrabajo` (`<livewire:centro-trabajo />` en `operativo-shell`, junto al menú del usuario): «Siglas del tipo · Nombre corto del centro» del centro activo; desplegable para cambiar si el usuario tiene más de un centro (`CentroDeUsuario::elegir()`, y recarga la pantalla); con un solo centro, el texto sin selector; sin centro, el nombre de su UO. Solo clases de Bootstrap.
- `CentroDeUsuario`: `centrosSupervisables()` (los del ámbito con rol `supervision`; si no, los propios), `centroSupervisado()` (elegido en el selector de supervisión → activo si es supervisable → el primero por nombre) y `elegirSupervisado()` (rechaza un centro fuera del ámbito). `elegir()` borra la elección de supervisión.
- `Modules\Supervision\Http\Livewire\SelectorCentro` (`supervision.selector-centro`), arriba del menú de Supervisión, compartido por las pantallas de Supervisión y de Agenda del supervisor: solo aparece si hay más de un centro supervisable.
- Pantallas de supervisión con `centroSupervisado()`: Inicio (también el ratio de carga), Mi equipo (también el alta de profesional), Configuración, Asignaciones, Cuadrante, Actividades, menú de Supervisión y, en Agenda, cuadrante, ausencias, excepciones, eventos, reasignación y menú del supervisor (estas cuatro aún buscaban el centro por la primera UO).
- `EquipoPage::profesionales()`: el equipo del centro supervisado (sin centro, todo el ámbito, como antes). Quien trabaja en dos centros aparece en los dos.
- `CuadranteMesComponent::autorizarAcceso()`: supervisión entra en los centros que `supervisa()` (ámbito por las dos jerarquías); antes, solo en los de sus UO activas, y la coordinación funcional recibía 403.
- Tests: `Modules/Centro/tests/Feature/TipoCentro/CentroTrabajoInterfazTest.php`, TF-TCE-43 (barra y elección) y 44 (Mi equipo con el centro activo; selector de supervisión y cuadrante dentro y fuera del ámbito). **En negativo**, sin los cambios de `EquipoPage` y del cuadrante fallan los dos de TF-TCE-44.
- `SupervisionTest`: la UO del supervisor (`uoHija`, tipo `centro`) tiene ya su centro; seis tests leían «la primera UO» del supervisor y ahora leen el centro supervisado.
- Suites: Supervisión, Agenda, Centro, Livewire de Intervención, Ciudadanía, Acceso y Auth: 693 passed, 2 incomplete y 1 skipped (previos) y los 6 de `SupervisionTest`, corregidos (`Modules/Supervision/tests` 38 passed). `npm run build` + `ui:auditar` sin infracciones.

### Decisiones
- **Centro supervisado por defecto:** si el supervisor no tiene centro activo en su ámbito (p. ej. una coordinación funcional sin centros propios), el primero por nombre, para que las pantallas no queden vacías; el selector permite cambiarlo.
- **Selector de supervisión en el menú lateral** y no encima de cada pantalla: está en todas las de supervisión sin cambiar su alto (las `op-page--fill` tienen alto fijo). Es un componente aparte porque el menú se refresca cada 60 s.
- Al cambiar de centro de trabajo en la barra, las pantallas de supervisión vuelven a seguirlo.

## 2026-11-13 — Tipo de Centro: RN-15 en las pantallas y medición del ámbito (fase 2, paso 8 ter y 8 bis.4)

### Cambios
- `FichaCiudadanoPage::abrirHistoriaSocial()` y `guardarAtencion()`, y `AltaCiudadano::confirmarAlta()`: recogen el rechazo de RN-15 (`DomainException`) y lo muestran (`alert-danger` junto a los botones de la ficha, en el pie del modal de atención y bajo el interruptor de apertura del alta); antes acababan en un error 500. En el alta, la persona ya está dada de alta: no se redirige y se indica que se desmarque la apertura para terminar.
- `CitaDirectaPage` y `BandejaCitacionPage`: el 403 sin centro lleva el mensaje de RN-15 en lugar de «Tu unidad no tiene centro asociado». `citar()` ya recogía la `DomainException` del servicio (hereda de `LogicException`).
- Test: `EstructuraAmbitoTest::tf_tce_39_sin_centro_no_se_atiende_desde_las_pantallas` (ficha, alta y pantallas de citación con `$tecnicaArea`; no se crea historia ni atención). **En negativo** (sin los cambios de las pantallas) falla con la `DomainException`.
- `npm run build` + `ui:auditar` sin infracciones. `Modules/Ciudadania/tests`, `Modules/Agenda/tests/Feature/Citas` y `EstructuraAmbitoTest`: 183 passed.

### Medición del ámbito (8 bis.4)
En `vida_testing`, escenario de `TipoCentroTestSetup` con 60 historias; mediana de 5 rondas; «antes» es el cálculo previo de `uoSubtreeIds()` (adscripciones + `descendantsAndSelf()` por UO, sin cache).
- `MisCasosPage` (psicóloga con 60 casos): 69 ms y 4 consultas antes y después. **Esa pantalla no calcula el ámbito:** lista los casos propios sin `AmbitoUoScope`, así que no sirve para medirlo.
- `uoSubtreeIds()` + `HistoriaSocial::count()` con el scope: jefa de junta, 97 → 45 ms y 9 → 4 consultas; coordinación de igualdad, 109 → 44 ms y 9 → 4 consultas (ahora ve 60 historias por la funcional; antes, 0).

## 2026-11-13 — CI: Pint ya no borra los `@param`/`@return`

- El workflow «Calidad de código» hizo su auto-commit de Pint tras el push de `c563617` (`db260c7`, 382 ficheros) y, por la regla `no_superfluous_phpdoc_tags` del preset `laravel`, quitó los `@param`/`@return` que exige `CLAUDE.md` §2.
- Decisión del desarrollador: desactivar la regla y restaurar. `vida/pint.json` con `"no_superfluous_phpdoc_tags": false`; revertido `db260c7` y pasado `vendor/bin/pint` en local con la nueva configuración: se queda el formato del resto de reglas y vuelven 1164 líneas `@return` (ninguna se pierde). `pint --test` pasa, así que el próximo auto-commit del CI no debería cambiar nada.
- Comprobación: `php -l` en todos los PHP reformateados sin errores; `tests/Feature/Acceso`, `tests/Feature/Ui` y `Modules/Centro/tests`: 174 passed.
- Despliegue de `c563617` en verde: las ocho migraciones de la fase 2 (`2026_11_12_100001` a `100008`) aplicadas en la BD compartida (lote 31).

## 2026-11-13 — Tipo de Centro: ámbito por las dos jerarquías, centro de trabajo y RN-15 en el servidor (fase 2, pasos 8 bis y 8 ter, parcial)

### Cambios
- `App\Services\AmbitoUsuario` (servicio `scoped`, cache por petición), único punto de cálculo del ámbito (RN-13): `uoIds()` (adscripciones vigentes con sus descendientes orgánicas, más las UO de los centros activos cuyo tipo tiene la UO funcional en ese subárbol), `incluyeCentro()`, `centrosEnAmbito()` y `olvidar()`. `AppServiceProvider` lo invalida al guardar o borrar `UsuarioUo`, `UnidadOrganizativa`, `Centro` y `TipoCentro`.
- `TieneUO::uoSubtreeIds()` delega en `AmbitoUsuario::uoIds()`: así todos sus consumidores (scopes, policies, buscadores) pasan por el mismo cálculo sin tocarlos uno a uno.
- `UnidadOrganizativa::centrosDependientes('organica'|'funcional'|'ambas')` para analítica. Docblock que faltaba en `isDescendantOf()`.
- `CentroDeUsuario` reescrito (paso 8 ter): `centros()` (adscripciones directas vigentes), `centroActivo()` (sesión → perfil horario de hoy → único centro → `null`), `elegir()` (rechaza un centro ajeno), `supervisa()` (rol `supervision` y centro en el ámbito, D1.8), `adscritoA()` y `exigirAtencion()` (RN-15, con los dos mensajes de la instrucción).
- Pantallas que calculaban el centro por la primera UO activa pasan a `centroActivo()`: Supervisión (`InicioPage`, `EquipoPage`, `CuadrantePage`, `ActividadesPage`, `ConfiguracionCentroPage`, `Sidebar`) y Agenda (`CuadranteSupervisorPage`, `Sidebar` del supervisor).
- **RN-15 en el servidor:** `AperturaHistoriaService::abrir()` (la historia toma la UO del centro activo), `CitacionService::citar()`, `citarDirecto()`, `reprogramar()` y `cancelar()` (centro del slot o de la cita), y `creating` de `Apunte` y `RegistroAtencion` con usuario autenticado (centro de la cita si la hay; si no, el activo: TF-TCE-42).
- `CentroService`: `PROPIEDADES_DEL_TIPO`; el alta y el nuevo `actualizar()` rechazan las propiedades «solo tipo» (TF-TCE-47).
- Tests: `Modules/Centro/tests/Feature/TipoCentro/EstructuraAmbitoTest.php`, grupo I (TF-TCE-35 a 42 y 45 a 47). `tests/TestCase.php`: `centroParaUo()` (centro de la UO, lo crea si falta).
- Tests adaptados a RN-15 (el profesional estaba en una UO sin centro o sin UO): `CiudadanoPageTest`, `RegistrarValoracionPageTest`, `AltaCiudadanoTest`, `FichaAtencionTest` y `FichaCiudadanoPageTest`. En `AltaCiudadanoTest` el tipo del centro asigna la referencia a quien abre: sin centro el modo era `null` (= quien abre) y el test comprueba ese caso.
- Suites: Intervención, Agenda, Ciudadanía, Atención, Supervisión y `tests/Feature/Acceso` (unos 33 min): 645 passed, 1 incomplete (previo) y 23 fallos, todos la `DomainException` de RN-15 en los cinco ficheros citados. Tras adaptarlos, esos cinco ficheros y el grupo I: 99 passed (con `AltaCiudadanoTest` repetido aparte, 23 passed). `Modules/Centro/tests` y `Modules/Usuarios/tests`: 183 passed, 1 incomplete (previo).

### Decisiones
- `uoSubtreeIds()` delega en lugar de sustituirse en sus consumidores: es lo que menos toca (paso 8 bis, punto 2) y deja un solo cálculo.
- RN-15 en `Apunte` y `RegistroAtencion` va en el modelo (`creating`) y solo con usuario autenticado: los procesos del sistema (seeders, comandos, mundos demo) no atienden y no se bloquean.

### Pendiente del paso 8 ter (en SESSION y BACKLOG)
- Barra superior «Tipo · Centro» con selector (TF-TCE-43); selector de centro en las pantallas de supervisión para quien supervisa más de uno (TF-TCE-44); TF-TCE-39 llamando a las acciones Livewire; medición de rendimiento del ámbito en `MisCasos` (8 bis, punto 4).

## 2026-11-12 — Cierre de `2026_11_estabilizacion_y_privacidad.md`

- **Suite completa** (unos 61 min): 1318 passed, 12 incomplete, 1 skipped y 1 failed, el previo `AutorizacionDatosTest::servicio_historia_social_permite_actualizacion_con_permiso` (FK de `audits.ciudadano_id`, en el BACKLOG). **Sin fallos nuevos.**
- Despliegue (`deploy` de `CI/CD`) en verde para B2, B3 y B4 (`ac75415`, `e4b49a6`, `3d85806`). El job «Calidad de código» sigue en rojo por los errores de PHPStan medidos en A3, sin errores nuevos de este bloque.
- Criterios de finalización: TF-DOC-ING-01 a 08 y los de B (TF-ACC-PR-01 a 08, TF-ACC-17 a 22 con sus variantes) en verde con negativos; Supervisión en `phpunit.xml`; PHPStan termina y está medido; los ocho documentos en Markdown; **A4 aplazado a la 1.0 por el desarrollador**; CHANGELOG, BACKLOG, SESSION y `CLAUDE.md` §6 al día.

## 2026-11-12 — Documentación: addenda de Tipo de Centro incorporada

- `docs/instrucciones-cli/2026-11-tipo-centro-addenda-d1.md` (subida por el desarrollador) incorporada a `modulo-tipo-centro.md`, `2026-10-tipo-centro-implementacion.md` y `2026-10-tipo-centro-tests.md`, con la nota «Incluye la addenda D1». Se han aplicado §2–§4 (como pide §5) y también §6–§8 (D2, D4, D5), que están escritas como cambios a esos mismos documentos. RN-13 a RN-23 en el diseño; pasos 8 bis a 8 quinquies en las instrucciones; tests hasta TF-TCE-60.
- **Salvedad de RN-17** (decisión del desarrollador, 12 nov, para que la fase 3 pueda dar por hecha la fase 2): un usuario de una UO superior con rol `intervencion` y el centro de la historia en su ámbito accede a una persona protegida; solo `supervision` sigue necesitando acceso concedido. `gestionaProtegido()` y TF-TCE-60 lo recogen. `$tecnicaIgualdad` en los datos de prueba.
- Paso 0 de la fase 2 iniciado (rama A). Decisiones del desarrollador: centro 14 (CSS Entrevías) → `css_general`, centro 15 (centro de día Entrevías) → `centro_dia` y se le crea su UO instrumental, hija de la UO 4; UO funcionales: `css_general` → UO 4, `ciam` → UO 16, `centro_vg` → UO 15, los otros diez tipos → UO 3; `ciam` y `centro_vg` son tipos distintos.

## 2026-11-12 — Privacidad: búsqueda por documento en el buscador principal (B4 de estabilización)

### Cambios
- `CiudadanoIdentificador::hashDe(string $valor): string` (`sha256(strtolower(valor))`, sin cambios en la normalización) y `TIPO_NI_HSU_CM`. Lo usan el propio modelo al guardar, `MotorMatching`, `BuscadorPersonasCita`, `CitacionService::identificar()` (cita externa, quinto sitio que calculaba el hash) y el buscador. En las consultas, `trim()` antes del hash.
- `BuscarCiudadanoPage::buscarPorIdentificador()`: coincidencia exacta por hash, sin filtrar por UO, solo personas activas, máximo 50; cada resultado por `resolverResultado()` (nivel 3 sin datos para el protegido sin acceso). `doc` admite cualquier tipo; `hsu`, solo `ni_hsu_cm` (valor ya previsto en la migración de `ciudadano_identificadores`). Quitados el TODO y el aviso «no disponible todavía» de la vista, que ahora indica que solo hay coincidencias exactas.
- `BuscarCiudadanoPageTest`, TF-LW-BUS-09: docblock y nombre al día (sin identificador no hay resultados).
- Tests: `tests/Feature/Acceso/BusquedaPorDocumentoTest.php`, TF-ACC-21 (con espacios y minúsculas), 21 bis (otra UO en nivel 2; un número parcial no encuentra), 21 ter (`hsu` por tipo), 21 quater (documento anterior), 22 (protegido sin acceso: nivel 3, sin nombre, alias ni historia) y el hash de la consulta igual al guardado. **En negativo** (sin el cambio) fallan los seis, también 22.
- Suites: `tests/Feature/Acceso`, `BuscarCiudadanoPageTest`, `Modules/Ciudadania/tests` y `Modules/Agenda/tests/Feature/Citas`: 218 passed. `npm run build` + `ui:auditar` sin infracciones. PHPStan sin errores nuevos (los dos de `CitacionService` son previos y en otras líneas).

### Decisiones
- **Documentos anteriores incluidos:** a diferencia de `BuscadorPersonasCita` (solo vigentes), el buscador principal encuentra también por un documento con `fecha_fin`: un NIE antiguo sigue identificando a la persona, y la coincidencia es exacta.
- **Normalización:** no se ha cambiado (instrucción B4). Se ha visto que el alta guarda el NIE con guiones y la ficha guarda lo que se escribe, así que la búsqueda exacta depende de por dónde se guardó: al BACKLOG con la propuesta.

## 2026-11-12 — Privacidad: edición de la ficha por policy (B3 de estabilización)

### Cambios
- `FichaCiudadanoPage::guardar()` autoriza con `Gate::authorize('update', $ciudadano)` (403 si no puede); antes volvía en silencio si el rol no editaba. `puedeEditar()` (botón «Editar datos», `activarEdicion()`, alta de documentos de identidad) delega en la misma policy.
- **Corregido en `CiudadanoPolicy`:** `obtenerHistoriaPrincipal()` buscaba la historia **con** `AmbitoUoScope`. Con sesión iniciada, la historia de otra UO no aparecía y `update()`/`delete()` la tomaban por «sin historia», que permiten: cualquier usuario con `ciudadano.editar` podía editar (también por `DocumentosCiudadano` y `CiudadanoService`) o dar de baja a una persona de otra UO. Ahora se busca sin el scope. `view()` no cambia de resultado (la historia ajena ya caía en la consulta externa).
- `CiudadanoPolicy::update()`: `supervision` solo bloquea si el usuario no tiene otro rol con `ciudadano.editar` (nuevo `otroRolConcede()`).
- `docs/modulo-usuarios-permisos.md` §4.5: la regla de edición.
- Tests: `tests/Feature/Acceso/GuardarFichaPolicyTest.php`, TF-ACC-19, 20 (por `intervencion`, `tramitacion` y `consulta_basica`, con historia en su UO y sin historia), 20 bis (otra UO, no protegida: solo lectura; `update` y `delete` denegados), 20 ter (solo supervisión) y 20 quater (supervisión + intervención edita). **En negativo** (sin los cambios) fallan 19, 20 bis, 20 ter y 20 quater; el 20 pasa antes y después (sin cambio para los roles que editan en su UO). 20 bis falló también con solo el cambio de la ficha: así apareció el fallo del scope.
- Suites: `tests/Feature/Acceso`, `AutorizacionDatosTest`, `tests/Feature/Auth`, `Modules/Ciudadania/tests`, `Modules/Documentos/tests` y `Modules/Intervencion/tests`: 588 passed, 2 incomplete, 1 skipped, 1 failed (el previo `AutorizacionDatosTest::servicio_historia_social_permite_actualizacion_con_permiso`, FK de `audits.ciudadano_id`, ya en el BACKLOG). PHPStan sin errores nuevos en la policy y la ficha (quedan los dos de `$citaVinculable`, falso positivo de `#[Computed]`).

### Decisiones (del desarrollador, 2026-11-12, al detectar diferencias entre la policy y `puedeEditar()`)
- **Fuera de la UO manda la policy:** una persona no protegida de otra UO (consulta libre, nivel 2) se ve pero no se edita, igual que un protegido con acceso aprobado. Hasta ahora `intervencion`, `tramitacion` y `consulta_basica` podían editarla desde la ficha.
- **Supervisión con otro rol que edita, edita.** Solo en `update()`; `create()` y `delete()` quedan como estaban (al BACKLOG).
- Visto y llevado al BACKLOG: las relaciones de la ficha siguen decidiéndose por rol (`puedeEditarRelaciones()`).

## 2026-11-12 — Privacidad: `VerFichaPage` y la historia de la ruta (B2 de estabilización)

### Cambios
- `Ficha::perteneceAHistoria(int $historiaId): bool`: la ficha es de la historia de su `historia_id`; solo si es nulo, de la historia de su valoración (`valoracion_id`); sin ninguno de los dos, de ninguna.
- `VerFichaPage::mount()`: tras autorizar la historia por `AccesoExpediente`, `abort_unless($ficha->perteneceAHistoria(...), 404)`. La respuesta 404 no lleva nada de la ficha. Orden: primero la historia (403 y auditoría como siempre), después la ficha.
- Docblocks de `VerFichaPage` completados (`@return` de `mount()`, `nombreFicha()` y `render()`; forma del array de `camposConValor()` con `obligatorio`).
- Tests: `tests/Feature/Acceso/VerFichaHistoriaTest.php`, TF-ACC-17, 18 y 18 bis (vínculo por valoración y ficha sin vínculo). **En negativo** (sin el `abort_unless`) fallan 17 y 18 bis; 18 comprueba lo que ya funcionaba.
- Suites: `tests/Feature/Acceso` y los tests de Intervención y Mensajes que usan `Ficha` (12 ficheros): 177 passed, 1 incomplete (previo). PHPStan sin errores en los dos ficheros. Pint solo pide quitar el `@return bool` nuevo (regla `no_superfluous_phpdoc_tags`, pendiente de decisión desde A3); se mantiene por `CLAUDE.md`.

### Decisiones
- **Relación ficha → historia:** el modelo tiene dos vínculos (`historia_id`, que usan `RegistrarValoracionPage`, `PlanPage::fichasHistorial()` y `ContextoMensajeService`, y `valoracion_id`, nulo en las 11 fichas de la BD compartida y sin código que lo rellene salvo la factoría). Se ha tomado `historia_id` como vínculo principal y la valoración como respaldo solo cuando `historia_id` es nulo, en lugar de preguntar: no hay ninguna ficha con ambos ni con historias distintas, y la regla no admite una ficha ajena por ninguno de los dos caminos. Anotado en el BACKLOG para cuando se cierre el TODO del modelo.
- Numeración: se usan los ids de la instrucción (TF-ACC-17 y 18); el caso de la valoración, como 18 bis.
- Visto de paso y llevado al BACKLOG: la vista nunca muestra el autor de la ficha (`Ficha` no tiene relación `profesional`).

## 2026-11-11 — Privacidad: personas relacionadas protegidas (B1 de estabilización)

### Cambios
- Nuevo `App\Services\PresentacionPersona` (`visible()`, `paraListado()`): un único presentador para «persona en un listado». Un colectivo protegido que la policy no deja ver sale como «Persona con protección especial», sin id, enlace, contacto ni modelo; el resto, como siempre. Criterio: `CiudadanoPolicy::view()` (no se crea otro). Sin usuario (proceso sin sesión), un protegido nunca se muestra.
- **Ficha** (`FichaCiudadanoPage`): nueva propiedad calculada `personasRelacionadas` para relaciones (vigentes e historial) y convivientes. Una relación con una persona que no se puede ver no es clicable ni enlaza; `abrirModalEditarRelacion()` no la abre y `guardarRelacion()` (edición y alta) y `cerrarRelacion()` responden 403. El buscador y la selección de relación usan el presentador.
- **Expediente** (`CiudadanoPage`): `personasRelacionadas` para representante, convivientes y relaciones. El representante protegido sale sin nombre ni botón de contacto y `abrirModalRepresentante()` no abre el modal; en la UC (cabecera y modal) no hay nombre, enlace, baja ni verificación, y `iniciarBajaMiembro()`, `confirmarBajaMiembro()` y `verificarMiembro()` lo rechazan; el modal «Personas relacionadas» no muestra nombre, teléfono ni enlace (y su `wire:key` ya no lleva el id).
- **Corrección de paso:** `relacionesAgrupadas` y `ucMiembrosActivos` del expediente cargaban a la persona **con** el scope de UO: una persona de otra UO llegaba `null` (en el modal de relaciones daba error al leer `$persona->id`) y un conviviente de otra UO salía vacío. Ahora se cargan sin scope y decide el presentador, como en la ficha.
- Buscadores y bandeja que filtraban por su cuenta, pasados al presentador (cambio de una línea): `CiudadanoPage::ucResultadosBusqueda()`, `BuscadorPersonasCita::visible()`, `BuscarCiudadanoPage::resolverResultado()`, `AsignacionesPage` (aviso tras decidir) y el parcial `persona-pendiente` de la bandeja.
- `docs/modulo-ciudadania.md` §6.2: la regla. `BACKLOG.md`: cerrada la viñeta «Personas relacionadas sin filtro de protegido».
- Suites: Acceso, Ciudadanía, Supervisión, Agenda, Intervención y `DocumentosCiudadanoTest`: 657 passed, 1 incomplete (previo); el único fallo (`RelacionesUiTest`, modal del representante sin representante) se corrigió y, tras los retoques, Acceso + Livewire de Intervención: 198 passed, 1 incomplete. `ui:auditar` sin infracciones. PHPStan sin errores nuevos en el código modificado (los del test nuevo son los falsos positivos de `Livewire::test()` y `create()` ya medidos en el BACKLOG).
- Tests: `tests/Feature/Acceso/PersonasRelacionadasProtegidasTest.php`, TF-ACC-PR-01 a 08. **En negativo** (sin los cambios de la aplicación) fallan 01, 04, 05, 06 y 08; 02, 03 y 07 comprueban lo que ya funcionaba (la persona visible sigue viéndose y el presentador).

### Otros sitios que pintan personas relacionadas (punto 3)
| Sitio | Qué mostraba | Qué se ha hecho |
|---|---|---|
| PDF del plan (`PlanPdfService`, `pdf/plan.blade.php`) | Nombres de los convivientes; cargados con scope (un conviviente de otra UO daba error) | Presentador, sin scope |
| Pantalla del plan (`PlanPage::miembrosUc()`) | Nombres de los convivientes, cargados con scope | Presentador, sin scope |
| Alta de documentos (`DocumentosCiudadano::otrosMiembros()`) | Nombre del conviviente para vincularle el documento | No se ofrece el conviviente que no se puede ver; `datosAlta()` solo acepta los ofrecidos, así que tampoco se puede forzar |
| Bandeja de asignaciones | Ya ocultaba al protegido | Pasa al presentador |
| Participantes del plan y de mensajes | Profesionales, no ciudadanos | Nada |

No queda ninguno para el BACKLOG.

### Decisiones
- **Baja y verificación de convivientes** se tratan como acciones sobre la relación: con un conviviente protegido que no se puede ver no se ofrecen ni se ejecutan. La instrucción habla de «editar, cerrar, abrir su ficha»; extenderlo a la UC es lo coherente con la regla (quien no puede saber quién es no debería actuar sobre esa persona). Si la UO del titular necesita dar de baja a ese conviviente, tendrá que pedir acceso.
- `abrirModalRepresentante()` sin representante sigue abriendo el modal vacío, como antes (lo exige `RelacionesUiTest`); solo se bloquea con un representante que no se puede ver.
- El presentador es estático (lo llaman componentes, servicios y un parcial Blade) y devuelve un array, como proponía la instrucción.
- `PlanPage::miembrosUc()` se reescribe con un bucle para que PHPStan acepte el tipo (la clave del elemento `persona` cambió de `ciudadano`, que daba el modelo entero a la vista).

## 2026-11-11 — Documentación: formato Markdown de los documentos del 10 nov (A5 de estabilización)

### Cambios
- Formato Markdown, sin cambiar el texto, en `docs/modulo-citas.md`, `docs/modulo-tipo-centro.md`, `docs/roles-consulta-basica-tramitacion.md`, `docs/propuesta-requisitos-y-tareas-guiadas.md`, `docs/estado-proyecto-2026-11-10.md`, `docs/instrucciones-cli/2026-10-tipo-centro-implementacion.md`, `docs/instrucciones-cli/2026-10-tipo-centro-tests.md` y `docs/instrucciones-cli/2026-11-puesta-al-dia-documental.md`: `#` según la jerarquía, tablas Markdown en lugar de tabuladores, listas (con sublistas donde el texto las marca), código, rutas, clases, métodos, comandos y claves entre comillas invertidas, y negrita en «RN-xx — título.».
- `docs/modulo-citas.md`, RN-03 (duda 2 del 10 nov, decidida): «para el profesional de referencia del ciudadano (la asignación vigente de su historia: `AsignacionReferenciaService::vigente()`, ver `docs/modulo-asignacion.md`);».
- `docs/modulo-citas.md`: **retirado el bloque duplicado** del final (§9, §10 y §11 de la versión antigua, ya en Markdown, líneas 293–332), que llegó así en la subida del 10 nov (`e6c2a4b`). Le faltaban la línea de `modulo-ciudadania.md` y las filas de `tramitacion`, ámbito e historial de citas. Decisión del desarrollador (2026-11-11).

### Comprobación de palabras (obligatoria)
Secuencia de palabras antes y después con `tr -c '[:alnum:]áéíóúüñÁÉÍÓÚÜÑ' '\n' < f | grep .`, comparada con `diff` contra la versión de `HEAD`:

| Fichero | Palabras | Resultado |
|---|---|---|
| `modulo-citas.md` | 3.664 (sin el bloque retirado) | Idéntica salvo las 13 palabras de la precisión de RN-03 |
| `modulo-tipo-centro.md` | 2.939 | Idéntica |
| `roles-consulta-basica-tramitacion.md` | 1.507 | Idéntica |
| `propuesta-requisitos-y-tareas-guiadas.md` | 954 | Idéntica |
| `estado-proyecto-2026-11-10.md` | 2.255 | Idéntica |
| `instrucciones-cli/2026-10-tipo-centro-implementacion.md` | 2.993 | Idéntica |
| `instrucciones-cli/2026-10-tipo-centro-tests.md` | 2.143 | Idéntica |
| `instrucciones-cli/2026-11-puesta-al-dia-documental.md` | 2.397 | Idéntica |

En `modulo-citas.md` la comparación es contra las líneas 1–292 de `HEAD` (sin el bloque duplicado).

### Decisiones de formato (casos ambiguos: lo más simple)
- **Listas sin numerar** aunque el orden importe (pasos de una tarea guiada, orden de trabajo, puntos del paso 0 citados como «paso 0.3»): numerarlas añadiría palabras (los números cuentan en la comprobación).
- **Sublistas** solo donde una línea acaba en «:» y las siguientes la desarrollan (destinos de §3.3 y sección Cita de §5 en citas; plazo de documentos en roles; niveles, contextos y ejemplo en la propuesta; paso 0, `CentroPolicy` y `CentroResource` en las instrucciones de Tipo de Centro; pasos 1, 3 y 8 de la puesta al día). En `CentroPolicy` y en el último punto del paso 8 de la puesta al día, las líneas finales podrían ser hermanas y no hijas; se han dejado todas como hijas.
- **Títulos de nivel 3** para los nombres de tabla que preceden a su esquema (`tipos_centro`, `denominaciones`, `centros`…), los subapartados «Decidido», «Ideas planteadas», «Por decidir» de la propuesta y los «A.», «B.»… del estado del proyecto. «Nota de diseño», «Contexto», «Convenciones», «Seguimiento», «Antes de empezar» y «Criterios de finalización», de nivel 2.
- **Textos literales a insertar** (la línea Estado y la regla de `SKILL.md` de la puesta al día) como cita (`>`).
- **Código:** se marcan identificadores con guion bajo, rutas, ficheros, clases en CamelCase, métodos, variables, comandos y claves con punto. Las palabras sueltas que solo son código por contexto (p. ej. `activo` en un texto) se dejan como texto salvo en las tablas de campos y métodos, donde la primera columna va entera como código, y los nombres de rol (`intervencion`, `tramitacion`, `supervision`) y `basico`/`ciam`, que se marcan siempre. «PostgreSQL» no se marca.
- La conversión se ha hecho con un script de apoyo (fuera del repositorio) y revisión fichero a fichero.

## 2026-11-11 — Supervisión: tests en la suite y tres fallos corregidos (A2 de estabilización)

### Cambios
- `vida/phpunit.xml`: `Modules/Supervision/tests/Feature` en la suite `Feature` (único fichero, `tests/Feature/Livewire/SupervisionTest.php`).
- `SupervisionTest`, sin cambios en la aplicación:
  - TF-SUP-B01 `sidebar_sin_plazas_no_muestra_item_plazas`: exige que «Aprobaciones» **no** esté en el menú.
  - TF-SUP-B03/B04: pasaban en vacío (`assertSee('3')` y la ausencia de un badge que ya no existe). Ahora `contador_aprobaciones_cuenta_las_solicitudes_del_ambito` (3 en el ámbito y 1 fuera, cuenta 3) y `contador_aprobaciones_es_cero_sin_pendientes`, sobre `SupervisionSidebarDataService::aprobacionesPendientes()`.
  - TF-SUP-D07 `ficha_profesional_muestra_tres_pestanas` → `el_perfil_horario_se_abre_desde_la_fila_del_profesional_con_cuenta`: botón por fila solo con cuenta de usuario, el modal no se abre para quien no la tiene, sin «Suplencias».
  - TF-SUP-F03: registra antes, con `AuditService::registrarAcceso()`, un acceso a un ciudadano protegido de la UO; TF-SUP-F02 usa el mismo acceso para que su negativo no pase con la tabla vacía.
- `BACKLOG.md`: cerradas «Suite de tests: Supervisión no se ejecuta» y «TF-SUP-F03 falla»; la viñeta «Tipo de slot genérico en modo básico» pasa a «Citas: pendientes de la fase»; nueva «Supervisión: "Aprobaciones" fuera del menú».
- Tests: `Modules/Supervision/tests` **38 passed** (75 assertions).

### Evidencia de cada fallo
- **«Aprobaciones»:** retirada del menú a propósito el 2026-06-29 (`3eb4458`, «pantalla sin contenido operativo, gestionable desde Filament»), sin entrada en ningún CHANGELOG. Desde el 2026-09-25 la pantalla resuelve solicitudes de rol y de acceso, y se llega a ella desde Inicio y desde las alertas. **Decisión del desarrollador (2026-11-11): test desfasado, el menú se queda sin el ítem.**
- **Tres pestañas:** retiradas el 2026-06-29 (`a81f340`, «eran stubs») y sustituidas por el botón «Perfil horario» de cada fila con su modal. Test desfasado.
- **TF-SUP-F03:** la marca «Colectivo protegido» solo se pinta en las filas (`aria-label` del icono) y el test no creaba ningún acceso: la página mostraba «No hay accesos registrados». Test incompleto, como decía el BACKLOG.

### Decisiones
- En D07 se comprueba el estado del modal (`modalHorarioAbierto`, `horarioUserId`) y no su título: el modal exige un centro activo de la UO, que este test no prepara.

## 2026-11-11 — Documentos: rechazos que faltaban y causa técnica (A1 de estabilización)

### Cambios
- `IngestaDocumentoService::ingerir()`: rechaza con `fichero_vacio` un fichero de 0 bytes justo después de copiarlo a la zona temporal (antes del antivirus), y con `pdf_sin_contenido` un PDF sin tinta visible después de `normalizar()` (nuevo `rechazarSiSinContenido()`, también para los firmados).
- `SaneadorPdf::tintaTotal()`: `gs -q -dSAFER -o - -sDEVICE=inkcov`, suma C+M+Y+K de todas las páginas. Si Ghostscript falla o no devuelve ninguna página, `pdf_no_normalizable` con la causa adjunta.
- `config/documentos.php`: `ingesta.umbral_tinta_minimo` = 0,00001 (`DOCUMENTOS_UMBRAL_TINTA_MINIMO`).
- `ProcesoExternoFallidoException` (de `584d5ad`) **renombrada a `FalloHerramientaExterna`**, el nombre que fijan las instrucciones. Ahora guarda solo el nombre del binario (no su ruta) y recorta la salida de error a 2.000 caracteres (`MAX_SALIDA_ERROR`).
- `ConversorPdfLocal::desdeOfimatica()`: el fallo y el timeout de LibreOffice llevan `FalloHerramientaExterna` como previa de `conversion_fallida`.
- `DocumentosCiudadano::guardar()`: regla propia «El fichero está vacío.» sobre `fichero`, y `report($e->getPrevious())` en lugar de `report($e)` (al log va la causa técnica).
- `IngestaRechazadaException::MENSAJES`: `fichero_vacio` y `pdf_sin_contenido`.
- Fixtures nuevos (y su generación en `generar-fixtures.sh`): `en-blanco.pdf`, `tres-paginas-segunda-en-blanco.pdf`, `truncado.pdf` y `contenido-danado.pdf`.
- Tests TF-DOC-ING-01 y 08 en `DocumentosCiudadanoTest`; TF-DOC-ING-02 a 07 y el recorte de la salida de error en `IngestaDocumentoTest`. El test de qpdf de `584d5ad` se adapta (al log va la causa, no el rechazo). 03, 04 y 07 comprobados en negativo: fallan sin la medición de tinta y sin la condición de qpdf.
- `docs/modulo-documentos.md` §3: los dos motivos nuevos, la medición de tinta y el registro de la causa. `docs/decisiones-tecnicas.md` §14 «Dependencias del sistema de la custodia».
- Tests: `Modules/Documentos/tests` **100 passed** (477 assertions). PHPStan sin errores nuevos en lo modificado.

### Por dónde pasaba el fichero de 0 bytes
- **No se reproduce.** En local, `finfo` devuelve `application/x-empty` y `DetectorFormato` lo rechaza como `formato_no_admitido` (TF-DOC-ING-01 escrito antes del cambio: mostraba «Este tipo de fichero no se admite»). En la BD compartida no hay ninguna versión de 0 bytes: las cinco subidas del 11 nov son `09_informe…` (24.780 B), `02_documento_identidad…jpg`, `14_informe_derivacion….docx`, `E07_pdf_con_javascript.pdf` y `E04_pdf_corrupto_truncado.pdf` (2.669 B, el que se guardó en blanco). `E10_fichero_vacio.pdf` no llegó a guardarse; lo más probable es que se viera el error y se tomara por otro caso. El rechazo explícito se añade igualmente, con su mensaje propio.

### Umbral de tinta: mediciones
Tinta total (C+M+Y+K, todas las páginas) tras sanear con los parámetros de la tubería:

| Fichero | Páginas | Tinta |
|---|---|---|
| Documentos reales del juego (01 a 22, PDF de ReportLab) | 1–4 | 0,305 a 1,611 |
| `E05_documento_51_paginas.pdf` | 51 | 10,54 |
| `E06_escaneo_alta_resolucion.pdf` | 6 | 18,28 |
| `E07_pdf_con_javascript.pdf` | 1 | 0,054 |
| `valido.pdf` (fixture: una línea de 18 pt por página) | 2 | 0,0045 |
| Página con una sola «x» de 10 pt | 1 | 0,00002 |
| Página con un solo «.» de 10 pt | 1 | 0 |
| Página en blanco | 1 | 0 |
| `E04_pdf_corrupto_truncado.pdf` tras el saneado de entonces | 1 | 0 |

**Propuesta: 0,00001**, la resolución de inkcov (cinco decimales por canal). Rechaza lo que mide 0 (en blanco o «reparado» en blanco) y admite cualquier página con un carácter legible. Un umbral mayor no separa mejor: los casos reales están cuatro órdenes de magnitud por encima, y el riesgo de subirlo es rechazar documentos válidos con muy poco texto.

### Decisiones
- **TF-DOC-ING-03 con un PDF dañado, no truncado.** Con la regla del punto 3 (qpdf con código 2 y salida de error → `pdf_no_normalizable`), un PDF truncado sin trailer, como `E04`, ya no llega a Ghostscript: qpdf escribe «unable to find trailer dictionary» y se rechaza antes. El caso «Ghostscript lo repara y queda en blanco» solo se da con un PDF cuyas referencias están intactas y el contenido dañado (`qpdf --requires-password` no lee los flujos): `contenido-danado.pdf`. El test comprueba los dos: el dañado da `pdf_sin_contenido` y el truncado `pdf_no_normalizable`.
- **Sin `min:1` en la regla de `fichero`:** Laravel mide los ficheros en KB con decimales, así que `min:1` rechazaría todo fichero de menos de 1.024 bytes (una imagen pequeña válida) con «El fichero está vacío.». Se usa una regla propia que mira si son 0 bytes, con el mismo mensaje.
- **Comando sin la ruta del binario, con las rutas de trabajo:** los argumentos son rutas de la zona temporal con nombres neutros (`original`, `saneado.pdf`) y sirven para diagnosticar AppArmor; no llevan datos personales.
- **Coste de la medición:** `inkcov` rasteriza todas las páginas. En esta máquina (1 CPU) añade 6,5 s al PDF de 51 páginas y unos 14 s al escaneo de alta resolución de 6 páginas. Se deja la resolución por defecto (72 ppp); a 36 ppp el escaneo baja a 6,7 s y la «x» se sigue detectando. Anotado en el BACKLOG.
- Pint no se aplica: sus reglas pendientes de decisión (A3) borrarían docblocks.

## 2026-11-11 — CI «Calidad de código»: PHPStan medido (A3 de estabilización)

### Cambios
- `vida/composer.json`: `analyse-ci` con `--memory-limit=2G` (antes 512M).
- `ResolucionCentroService::seccionesSinCobertura()` declara y devuelve siempre `Illuminate\Database\Eloquent\Collection` (antes `Support\Collection` y `collect()` en el caso «ciudad completa»). Sus dos llamadores (`ComprobarCoberturaCommand` y `ListCentros`) llaman a `->load()`, que solo existe en la colección de Eloquent; hoy no fallaba porque salen antes si está vacía. Sin cambio de comportamiento, sin test nuevo: `AmbitoCoberturaTest` 5 passed.
- `BACKLOG.md`: entrada de CI reescrita con el recuento por identificador (281 errores en local; 287 en CI sobre `584d5ad`), la propuesta para el falso positivo de `Livewire::test()` y el conflicto de Pint con los docblocks.

### Decisiones
- **En CI PHPStan ya terminaba** con 512M (1 min 36 s, 287 errores): la falta de memoria que citaba el BACKLOG no se reproduce. Se sube igualmente a 2G, como piden las instrucciones. En la máquina de desarrollo (1 CPU, 1 GB) el modo paralelo se queda parado; se ha medido por módulo con `--debug`.
- **Solo un fallo real con corrección local evidente** (el de `seccionesSinCobertura()`). El resto son falsos positivos de Livewire y de Larastan, anotaciones de tipos o `?->` innecesarios, que se quedan medidos en el BACKLOG. No se toca el baseline.
- **`argument.templateType` sin solución estándar:** Livewire 4.4.8 es la última versión y su docblock de `test()` impide inferir el componente; no hay extensión oficial de Larastan para Livewire. Propuesta en el BACKLOG.
- **Pint solo sobre el fichero modificado.** Su única corrección aplicable era `new EloquentCollection` sin paréntesis; `no_superfluous_phpdoc_tags` se deja sin aplicar porque borraría los `@param`/`@return` exigidos por `CLAUDE.md`. El auto-commit de Pint del workflow no commitea nada por la expansión del patrón `vida/**/*.php`; se documenta en el BACKLOG en lugar de arreglarlo, porque arreglarlo borraría docblocks en todo el proyecto.

## 2026-11-11 — Documentos: fallos de qpdf y Ghostscript con causa y registro

### Cambios
- `SaneadorPdf::rechazarSiProtegido()`: el código 2 de `qpdf --requires-password` solo cuenta como «sin cifrar» si la salida de error está vacía. Con salida de error, el PDF se rechaza con `pdf_no_normalizable`.
- Nueva `Modules/Documentos/app/Exceptions/ProcesoExternoFallidoException` (comando, código de salida y salida de error; código `null` si el proceso no terminó). Todos los rechazos por fallo de proceso de `SaneadorPdf` (protección, conteo de páginas, saneado, recompresión, expansión con qpdf y timeout) la llevan como excepción previa de `IngestaRechazadaException`.
- `DocumentosCiudadano::guardar()`: registra con `report()` los rechazos de la ingesta que tienen excepción previa (causa técnica). Los que no la tienen (formato, virus, páginas…) siguen sin ir al log.
- Tests en `DocumentosCiudadanoTest`: «un fallo de qpdf con salida de error se rechaza y queda en el log» (binario falso que devuelve 2 y escribe en la salida de error; falla con la condición anterior) y «un rechazo sin causa técnica no se registra en el log».
- `docs/modulo-documentos.md` §3 y `BACKLOG.md`: reglas locales de AppArmor para qpdf y gs sobre `storage/app/tmp` en el servidor, que hay que revisar tras cada actualización del sistema.
- Máquina de desarrollo: reglas locales de AppArmor ampliadas (sudo, por el desarrollador) con `/home/jupiter/code/vida-project/vida/storage/framework/testing/** rwk,` y `/home/jupiter/code/vida-project/vida/storage/app/tmp/** rwk,` en `/etc/apparmor.d/local/qpdf` y `/etc/apparmor.d/local/gs`, y perfiles recargados con `apparmor_parser -r`.
- Tests: `Modules/Documentos/tests` **91 passed** (445 assertions). Antes de ampliar las reglas: 64 fallos, todos por `Permission denied` de qpdf/gs; sin el cambio de código, `IngestaDocumentoTest` ya fallaba (7) por la misma causa.

### Decisiones
- **Los rechazos sin causa técnica no se registran,** para no llenar el log con errores del usuario. El criterio es si la `IngestaRechazadaException` tiene excepción previa (el antivirus no disponible también la tiene y también se registra).
- **El test llama a `guardar()` sobre la instancia del componente**, no con `->call()`: `Livewire::test()` sustituye el manejador de excepciones por uno que no registra nada mientras atiende cada llamada, así que `report()` no llegaría al log.
- **Se descubre un fallo oculto en la máquina de desarrollo:** el perfil AppArmor de qpdf le impide leer `storage/framework/testing/ingesta/{uuid}/original`, la zona temporal de los tests, que no tiene extensión y que las reglas locales no cubren. Antes se aceptaba como «sin cifrar» sin que se notara. El desarrollador ha añadido a mano (sudo) las rutas de tests y de la zona temporal local a las reglas; `DocumentosTest` usa `storage/app/tmp`, no la zona de tests, así que hacen falta las dos.

## 2026-11-11 — Usuarios / UI: nombre visible del usuario y tests previos reparados

### Cambios
- `User::nombreVisible()`: nombre completo del Profesional vinculado; si no hay Profesional (perfiles técnicos), el email.
- Vistas que mostraban `User::name` (que siempre es el email) o montaban el nombre a mano pasan a `nombreVisible()`: topbar y menú de usuario de `operativo-shell`, componente `x-avatar` (las iniciales salen de `nombreVisible()` si no se pasa `nombre`), portada `inicio`, onboarding y `Modules/Agenda/.../cuadrante-mes.blade.php`.
- `tests/Feature/Auth/AutenticacionTest.php`: el usuario de prueba se vincula a un Profesional «Juana López García» en lugar de fijar `name`. Nuevo TF-AUTH-16b: sin Profesional la UI muestra el email.
- `FichaAtencionTest` (TF-LW-AT-04) y `FichaCiudadanoPageTest`: el texto esperado pasa de «Ver historia social» a «Ir a HS», que es lo que muestra la ficha.
- Tests: `AutenticacionTest`, `FichaAtencionTest` y `FichaCiudadanoPageTest`: 51 passed, 1 incomplete (TF-AUTH-20) y 1 skipped (TF-AUTH-04), los dos previos. `CuadranteMesTest`: 5 passed. `ui:auditar` sin infracciones tras `npm run build`.

### Decisiones
- **No se toca `User::booted()`.** La corrección propuesta en el BACKLOG (rellenar `name` solo si viene vacío) se descarta: `name` no se expone en formularios y la identidad del usuario es la del Profesional. Los tests TF-AUTH-16/17 se adaptan a ese modelo.
- Los dos fallos de «Ver historia social» eran de los tests, no de la vista: el enlace se renombró a «Ir a HS» y los tests no se actualizaron.

---

## 2026-11-11 — Dependencias y CI: Symfony fijado a 7.4, PHP 8.5 y despliegue reparado

### Cambios
- `composer.json`: `symfony/event-dispatcher`, `symfony/html-sanitizer` y `symfony/string` fijados a `^7.4`, seguido de `composer update --lock`. Las versiones instaladas no cambian (7.4.17, 7.4.23 y 7.4.22). En `composer.lock` solo cambian el `content-hash` y la URL del repositorio de `vlucas/phpdotenv`, que ahora es `phpdotenv/phpdotenv` con la misma referencia. `composer audit`: sin avisos. Motivo y revisión pendiente en el BACKLOG.
- `.github/workflows/` (`ci.yml`, `quality.yml`, `security.yml`, `phpdoc.yml`): `php-version: '8.5'`.
- `ci.yml`, despliegue: `sudo systemctl restart php8.5-fpm`. Además, el script carga nvm (`NVM_DIR` y `nvm.sh`) antes de `npm`.
- Sudoers del servidor, cambiado por el desarrollador: las reglas NOPASSWD de `systemctl restart|reload php8.3-fpm` pasan a `php8.5-fpm`.
- Tests (`tests/Feature/Ui`, `tests/Feature/Auth`, `tests/Feature/Acceso`, `Modules/Ciudadania/tests`, `Modules/Agenda/tests/Feature/Citas`): 244 passed, 1 incomplete, 1 skipped y los mismos 4 fallos previos (TF-AUTH-16/17 y los dos de «Ver historia social»).

### Decisiones
- **PHP 8.5, no 8.4.** El encargo pedía 8.4, pero `systemctl list-units 'php*-fpm*'` en el servidor mostró `php8.5-fpm` activo, `php8.3-fpm` como `not-found` y ningún `php8.4-fpm`. En el servidor solo está instalado `/usr/bin/php8.5`. El desarrollador eligió 8.5 en todo, para que CI pruebe con la misma versión que ejecuta el servidor.
- **Los despliegues fallaban desde el 2026-11-10** (9 ejecuciones seguidas) con `npm: command not found` (exit 127). npm está instalado con nvm, que solo se carga desde `.bashrc` en sesiones interactivas. Por eso esas ejecuciones no llegaron a `migrate`, a los `*:cache` ni al reinicio del FPM. Sí se aplicaron `git reset` y `composer install`. El reinicio a `php8.3-fpm` también habría fallado, porque el servicio ya no existe.

### Verificación del despliegue
Commit `1e74c8d`, ejecución de CI/CD `42988736089`: `test` y `deploy` en verde. El job `deploy` terminó a las 08:43:53 UTC.
- Log del job: `npm ci` y `npm run build` sin errores (`✓ built in 1m 59s`), con nvm cargado. `migrate --force` da «Nothing to migrate». El script termina en `sudo systemctl restart php8.5-fpm` sin errores.
- Servidor: `systemctl show php8.5-fpm` muestra `ActiveState=active`, `SubState=running` y `ActiveEnterTimestamp=2026-11-11 08:43:51 UTC`, dos segundos antes del fin del job. Eso confirma que el reinicio fue del servicio correcto.
- `/var/www/vida-project/vida` está en `1e74c8d`.

---

## 2026-11-10 — Dependencias: parches de seguridad de Livewire y Symfony

El hook de pre-commit bloqueaba todo commit: `composer audit` y `local-php-security-checker` daban 13 avisos en 7 paquetes, publicados entre el 23 de octubre y principios de noviembre (Livewire: bypass de `#[Authorize]`; Symfony `html-sanitizer`, `http-foundation`, `http-kernel`, `mime`, `routing` y `yaml`, uno de severidad alta). Autorizado por el desarrollador.

### Cambios
- `composer update livewire/livewire symfony/html-sanitizer symfony/http-foundation symfony/http-kernel symfony/mime symfony/routing symfony/yaml --with-dependencies`: Livewire 4.4.6 → 4.4.8; Symfony 7.4.x a sus últimos parches (`http-foundation`, `http-kernel`, `routing`, `yaml` y `console` 7.4.23; `mime`, `error-handler`, `var-dumper` y `string` 7.4.22; `html-sanitizer` 7.4.13 → 7.4.23); contratos de Symfony 3.8.1, polyfills 1.43.3, `league/uri` 7.10.0, `laravel/prompts` 0.3.27, `masterminds/html5` 2.12.0. Solo cambia `composer.lock`.
- `composer audit`: sin avisos.
- Tests (`tests/Feature/Ui`, `tests/Feature/Auth`, `tests/Feature/Acceso`, `Modules/Ciudadania/tests`, `Modules/Agenda/tests/Feature/Citas`): 244 passed, 1 incomplete, 1 skipped y 4 fallos, todos previos y conocidos (TF-AUTH-16/17 y los dos de Ciudadanía que buscan «Ver historia social»).

### Decisiones
- La primera resolución subía `symfony/event-dispatcher`, `html-sanitizer` y `string` a la 8.1 (las restricciones de Laravel lo permiten). Se mantienen en 7.4, como el resto de Symfony, con `--with` (restricción temporal; `composer.json` no cambia): un salto de versión mayor no hacía falta para los parches. Ver BACKLOG.

---

## 2026-11-10 — Documentación: puesta al día (noviembre 2026)

Encargo `docs/instrucciones-cli/2026-11-puesta-al-dia-documental.md`. Solo documentación: ningún cambio de código, migraciones, seeders, tests ni configuración. No se han lanzado tests, migraciones ni `demo:*`. Commit de partida: `0b97bf4` (2026-10-02).

### Ficheros incorporados (paso 0)
Subidos por el desarrollador desde el proyecto de Claude «VIDA 360»:
- `docs/modulo-citas.md` (sustituye al anterior), `docs/roles-consulta-basica-tramitacion.md`, `docs/modulo-tipo-centro.md`, `docs/propuesta-requisitos-y-tareas-guiadas.md`, `docs/estado-proyecto-2026-11-10.md`.
- `docs/instrucciones-cli/2026-10-tipo-centro-implementacion.md`, `docs/instrucciones-cli/2026-10-tipo-centro-tests.md` (llegó como `2026-10-centro-tests.md` y se renombró a petición del desarrollador) y `docs/instrucciones-cli/2026-11-puesta-al-dia-documental.md`.

### Paso 1 — `modulo-citas.md`: revisión del 30 sep por la tarde
**Novedades respecto a la versión implementada** (comparación con `0b97bf4`, sin contar el formato):
- Cabecera: los permisos de `tramitacion` están definidos y su implantación es diferida; nuevo documento relacionado, `docs/roles-consulta-basica-tramitacion.md`.
- `tramitacion` se añade junto a `consulta_basica` en el canal interno (§1), la etiqueta pública (§2.1), la tabla cita/evento (§2.6), los avisos de solicitud creada (§3.1) y la bandeja de citación (§6).
- **RN-05 ter** (nueva): la gestión de citas se ejerce en la UO del usuario; `consulta_basica` y `tramitacion` dan, reprograman y cancelan solo en slots de centros de su UO; el historial de citas se consulta de cualquier ciudadano.
- §2.1: la etiqueta pública protege el contenido de la intervención, no el tipo de centro («Que una cita sea de un CIAM no es por sí mismo un dato sensible: el centro se muestra siempre»).
- §3.2: búsqueda y ficha disponibles aunque la persona no tenga Historia Social en la UO de quien atiende; la cita solo en un centro de esa UO.
- **§6 bis** (nueva): historial de citas en la ficha del ciudadano para `consulta_basica` y `tramitacion`.
- §7: columna `tramitacion` (⏸), «en su UO» en dar, reprogramar y cancelar, y fila «Ver historial de citas del ciudadano».
- §9: impacto en `modulo-ciudadania.md` (bloque de historial de citas).
- §10: tres decisiones nuevas («tramitacion y citas», «Ámbito de la gestión de citas», «Historial de citas en la ficha»).
- Se pierde la precisión de RN sobre la referencia («la asignación vigente de su historia (`AsignacionReferenciaService::vigente()`)»), que la versión del repo había añadido al implementar: ver dudas.

**Verificación en el código:**
- **RN-05 ter: implementada.** `vida/Modules/Agenda/app/Policies/AlcanceCentro.php:21-26` (`incluye()`: el centro es de una UO activa del usuario); `CitaPolicy.php:55-58` (`citar`), `:152-160` (`gestionaAjena`, que usan `reprogramar` y `cancelar`), `:179-181`; `SolicitudCitaPolicy.php:37-39` (`verBandeja`) y `:49-51` (`gestionar`). `Services/Citas/CitacionService.php` autoriza con ellas en las líneas 71-72, 133, 160-161 y 216.
- **§6 bis: no implementado.** `vida/Modules/Ciudadania/app/Http/Livewire/FichaCiudadanoPage.php` solo usa citas para vincular el registro de atención (`citaVinculable()`, línea 1069) y para el botón «Dar cita» (`puedeDarCita()`, línea 1081); la vista (`ficha-ciudadano-page.blade.php`) no tiene bloque de historial. No existe el permiso `cita.ver_historial`.
- **`tramitacion` en citas:** `Modules/Agenda/database/migrations/2026_09_30_120006_add_permisos_citas.php:25-29` no le da permisos `citas.*` (coherente con la implantación diferida).
- Línea Estado reescrita; entrada «Citas: delta de la revisión del 30 sep» en BACKLOG.

### Documentos modificados
- `docs/modulo-citas.md`: línea Estado (implementado sobre la revisión anterior; pendiente §6 bis y `cita.ver_historial`; RN-05 ter ya cumplida).
- `docs/modulo-agenda.md`: línea Estado con las pantallas que existen (recursos de Filament, supervisión, agenda del profesional en Intervención, citación) y lo que falta. §8 no lista tests bloqueados (45 de 45).
- `docs/modulo-asignacion.md`: nota al principio de §8 (la configuración pasa al tipo con Tipo de Centro).
- `docs/modulo-tipo-centro.md` §11: la asignación está implementada; rama A.
- `docs/modulo-auditoria.md`: «Pendiente de implementación» → implementado el 2026-06-14 (`CHANGELOG-062026.md`, «Módulo Auditoría — implementación completa») y lectura de expedientes el 2026-10-02.
- `docs/modulo-escala.md`: «Pendiente de implementación» → fase 1 implementada el 2026-05-26 (`CHANGELOG-052026.md`, «Módulo Escalas fase 1»); pendiente la fase 2.
- `docs/modulo-usuarios-permisos.md`: ROL 5 marcado como implantación diferida, con citas según `modulo-citas.md` §7; ROL 7 con capacidades resumidas de §3.4 del documento de roles y ámbito «limita la operación, no la consulta»; §4.4 con `historia.ver_estado`, `cita.ver_historial` y `documento.gestionar_propios` (no implementados).
- `docs/modulo-ciudadania.md`: Capa 1 accesible sin ámbito de UO para `consulta_basica` y `tramitacion`; relaciones editables también por `consulta_basica`; `consulta_basica` puede dar altas (hoy no tiene `ciudadano.crear`); banner de protegido solo para `intervencion` ante datos sensibles (en §6.2); bloques de `FichaCiudadanoPage` por rol (en §7.4). Todo marcado como diseño cerrado sin implementar.
- `docs/modulo-documentos.md`: §1, excepción de `consulta_basica` (solo sus documentos del día); §2.1, lo que falta en la custodia v2 (retirada lógica con quién/cuándo/motivo y vínculo con una solicitud; versiones y vínculos ya existen).
- `docs/design-system/SKILL.md` y `README.md`: el banner de protegido solo se muestra a `intervencion` cuando intenta abrir datos sensibles.
- `docs/decisiones-pendientes.md`: decisiones resueltas retiradas, sección «Decisiones pendientes registradas en otros documentos», totales (34) y fecha.
- `docs/estado-proyecto-2026-11-10.md`: sección «Seguimiento» al final (sin tocar el resto).
- `CLAUDE.md`: §6 con los dos ficheros de Tipo de Centro y este encargo; §5 con el documento de roles y el informe de estado.
- `BACKLOG.md`: ver abajo.

### Decisiones pendientes dadas por resueltas
- Resuelto el 2026-06-29 / 2026-09-30: **A-06** (interfaz Livewire/Filament de Agenda) — `CHANGELOG-062026.md` «2026-06-29 — Agenda: UI de supervisión» y `CHANGELOG-092026.md` «2026-09-30 — Citas (Agenda): implementación completa» (la agenda del profesional sustituye la fixture por citas reales).
- Resuelto el 2026-06-09: **CIU-01** (tabla y modelo `CiudadanoIdentificador`) — `CHANGELOG-062026.md` «Alta de ciudadano — Módulo Ciudadanía»; migración `2026_06_09_100002_create_ciudadano_identificadores_table.php`.
- Resuelto el 2026-06-16/17: **CIU-02** (tablas y modelo de la unidad de convivencia) — migración `2026_06_16_000001_create_unidades_convivencia_tables.php`; `CHANGELOG-062026.md` «Relaciones entre ciudadanos + UC solo lectura en FichaCiudadanoPage».
- Resuelto el 2026-05-21: **C-01** (entidad Servicio) — ya marcado como resuelto en el propio fichero («Módulo Centro — Entidad Servicio Fase 2»); se retira.

### BACKLOG
**Cerradas, con evidencia en cada entrada:** «Suite de `Modules/Agenda` rota» (paso 0 de citas; Agenda 173 passed), «Implementar servicios pendientes del módulo Agenda» (todos los servicios existen; ningún `markTestIncomplete`), «Integración real de auditoría en BuscarCiudadanoPage (nivel 2)» (`registrarAccesoNivel2()` con `AccesoExpediente`), «Tabla `ciudadano_identificadores`» (existe; la búsqueda por documento sigue en «Acceso a expedientes: pendientes»), «UC en UI de intervención» (gestión de la UC en `CiudadanoPage`; la ficha enlaza a cada miembro), «Instalar dompdf» (`composer.json:10`), «Añadir TipoRelacionSeeder al DatabaseSeeder» (`DatabaseSeeder.php:47`) y «[Demo] Citas en escenarios de demo» (duplicada de «Citas: pendientes de la fase»).

**Actualizadas sin cerrar:** «TODOs activos en CiudadanoPage» (DNI resuelto; `centroActivo()`, menú ⋯ y `statPrestaciones()` siguen), «Suite completa con 75 fallos» (solo quedan TF-AUTH-16/17, `AutorizacionDatosTest` y Ciudadanía «Ver historia social»), «Seguimiento del plan — UI» (falta la evaluación de objetivos por estado), «No existe asociación tipo de plan ↔ centro» (resuelto en diseño por Tipo de Centro), «La interfaz no permite crear planes especializados» (Tipo de Centro no lo resuelve; prioritario), «Asignación de centro y referencia: pendientes» (aviso del paso 3 de Tipo de Centro).

**Fundidas:** las dos «CI «Calidad de código» en rojo» (2026-09-29 y 2026-10-01).

**Nuevas:** «Citas: delta de la revisión del 30 sep», «`consulta_basica`: diseño cerrado sin instrucciones de implementación», «Tipo de Centro: listo para ejecutar», «Requisitos de acción y tareas guiadas — en análisis».

### Decisiones de implementación
- La línea de estado de `modulo-auditoria.md` y `modulo-escala.md` se corrige por evidencia inequívoca en el CHANGELOG (paso 2, «resto de documentos»).
- En `modulo-ciudadania.md` no hay un apartado que describa `FichaCiudadanoPage`: los bloques por rol van como elemento de §7.4 (referencias de código), y el banner de protegido al final de §6.2, aclarando que vale para todos los colectivos protegidos.

### Dudas (contradicciones no previstas en las instrucciones, sin resolver)
1. *(Resuelta el 2026-11-11, A5.)* **Los ficheros incorporados han llegado sin formato Markdown** (`modulo-citas.md`, `modulo-tipo-centro.md`, `roles-consulta-basica-tramitacion.md`, `propuesta-requisitos-y-tareas-guiadas.md`, `estado-proyecto-2026-11-10.md` y las tres instrucciones nuevas): sin `#` en los títulos, tablas separadas por tabuladores, sin código entre comillas invertidas. Parecen copiados como texto plano. No se han reformateado (las instrucciones prohíben mejorar la redacción). Conviene volver a subirlos en Markdown o autorizar la conversión.
2. *(Resuelta el 2026-11-11, A5.)* **`modulo-citas.md` pierde una precisión de la versión del repo:** la regla del profesional de referencia decía «la asignación vigente de su historia (`AsignacionReferenciaService::vigente()`, ver `docs/modulo-asignacion.md`)», añadido al implementar; la versión nueva dice solo «para el profesional de referencia del ciudadano». ¿Se repone?
3. **`modulo-documentos.md` §1 no contiene literalmente** la frase «para cualquier profesional con acceso al expediente» que citan las instrucciones; se ha añadido una frase con la disponibilidad general y la excepción de `consulta_basica`.
4. **`docs/decisiones-pendientes.md`, indicios sin constancia:** A-02 (la agenda del profesional ya existe, con «Pedir cambio», pero no consta qué ve del cuadrante de sus compañeros), CIU-03 (el centro se ve en el bloque «Centro y referencia» de la ficha, pero no en la cabecera del expediente) y T-01 (existe `MotorMatching`, pero no consta la estrategia para cambios de documento, nombre o sexo). Se dejan.
5. **`modulo-intervencion.md:793`** dice «Implementado (fase 1 — modelos, policies, factories, tests funcionales)» y no menciona la interfaz, que existe desde junio. No contradice el CHANGELOG, pero se queda corto; no se ha tocado.

---
