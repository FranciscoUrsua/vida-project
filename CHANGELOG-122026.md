# CHANGELOG — VIDA 360 — Diciembre 2026

> Entradas de diciembre 2026. Para meses anteriores, ver `CHANGELOG-112026.md`.

## 2026-12-01 — Autorización solo en policies, Fase 1 (transversal)

Área: permisos en todo el código. Instrucciones: `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`. Sin migraciones ni cambios de permisos (`permisos:comparar-seeder` sin diferencias antes de empezar). **No cambia quién puede hacer qué**: cada comprobación se ha movido con la misma lógica.

- **A1-a, a permisos que ya existían:** los recursos de configuración (`AutorizaGestion`, `RolResource`, `TipoRelacion`, `RelacionAcompanante`, `TipoCita`, `TipoDocumental`, `TipoPlan`, `ParametroInforme` en crear/editar/borrar, `DemoWorldsPage`) por `configuracion.acceder`; `HorarioCentroResource::esGestion` por `centro.gestionar`; los de gestión de usuarios (`AutorizaGestionUsuarios`, `UsuarioResource`, `ProfesionalResource`, perfiles, excepciones, cuadrantes, `RolesPendientesWidget`, `DesactivarAction`) por `usuario.editar`/`usuario.crear`/`usuario.dar_baja`, con el mismo ámbito; `AuditResource` por `trazabilidad.consultar`; `ControlAlertasPage` por `supervision.panel`; la ruta de la solicitud de prestación por `permission:solicitud.ver|solicitud.tramitar`; `AltaCiudadano::puedeAbrirHistoria` solo con `can('create', HistoriaSocial)` (la policy ya exigía `intervencion`). `AccesosExpedienteQuery` decide con `HistoriaSocialPolicy::verAccesos` (nuevo).
- **A1-b, policies y métodos nuevos** (con el rol dentro y el comentario `Pendiente D-0`, o la decisión que lo quitará): `UserPolicy` y `ProfesionalPolicy` (`desactivar`, `reactivar`; antes en `SalidaCentroService`, que pierde sus `puede*`), `UsuarioRolPolicy::resolver`, `DerivacionPolicy` (`anular`, `resolverEn`), `AlertaPolicy` (`crearAvisoEquipo`, `crearAvisoUo`), `PropuestaEliminacionPolicy::resolver`, `AccesoProtegidoPolicy` (`resolver` y `resolutores`), `BackofficePolicy` (habilidades de Gate por superficie, una por permiso propuesto en D-0: documentos, plantillas de informe, redes, registro de alertas, tipos de slot, estado del sistema); métodos nuevos en `CentroPolicy` (`cambiarReferencias`, `asignarManual`, `gestionarCuadrante`, `gestionarSemanaTipo`, `gestionarAlgunCalendario`, `centrosConCalendario`), `CiudadanoPolicy` (`abrirFicha`, `altaSinPadronProtegida`), `HistoriaSocialPolicy` (`abrirPantallas`, `abrirPantalla`, `verAccesos`), `PlanDeIntervencionPolicy::abrirPantalla`, `SolicitudPrestacionPolicy::anular`, `InformePolicy::anularDesdeBackoffice`, `RegistroAtencionPolicy::elegirTipo`. Livewire, servicios, vistas y recursos llaman a la policy; se conservan los mensajes de error y la auditoría de `denegarCiudadano`. Las vistas ya no llaman a `auth()->user()->has…` (computed `puedeElegirTipo` y `puedeAltaSinPadronProtegida`).
- **A2:** el ámbito global de `adm_sistema` pasa por `AmbitoGestionUsuarios::esGlobal()` en `AmbitoUoScope`, `Apunte`, `DocumentoResource`, `InformeResource`, `PlantillaInformeResource`, `UsuarioResource` y `ResolucionRolesService`.
- **A3 (director), solo concentrado:** la regla del nombramiento queda en `CentroPolicy` (`view`, `update`, `gestionarAlgunCalendario`, `centrosConCalendario`) y en `AccesoProtegidoPolicy::resolutores`; `HorarioCentroResource` y `ResolucionAccesoProtegido` delegan en ellas. Sin D-1 no cambia nada.
- **Excepciones que quedan en TF-AUT-01** (`vida/tests/Feature/Arquitectura/AutorizacionFueraDePoliciesTest.php`, la lista solo puede bajar): `User` (`layoutOperativo`, C; `accedeAlBackoffice`, D-0), `AmbitoGestionUsuarios::esGlobal`, `AmbitoUsuario` L109 y `CentroDeUsuario` L144/L208 (puntos únicos de ámbito, D-0), los soportes de director de `Centro.php` (D-1), las rutas `role:intervencion` de Intervención y Documentos (D-3) y las C que no autorizan (`AsignacionProfesional`, `AvisoDireccionSalida`, `ContextoMensajeService`, `SolicitudPrestacionPage::tramitadores`, `AsignacionRolesService`).
- **Filament:** las policies nuevas de modelos con recurso (`User`, `Profesional`, `UsuarioRol`, `Alerta`, `PropuestaEliminacion`) solo tienen sus métodos propios; en modo no estricto Filament no consulta la policy si el método no existe, así que los recursos siguen igual. Las acciones propias (`desactivar`, `reactivar`) no se autorizan por nombre.
- **Tests:** TF-AUT-01 (arquitectura; negativo comprobado con un `hasRole` de sonda), TF-AUT-02 (ficha y cabecera por rol), 03 (desactivar y reactivar), 04 (cambio de referencia y casos), 05 (matriz del backoffice), 06 (selector de tipo de atención) y 07 (caracterización del director). Adaptado `ReactivarUsuarioTest` (pregunta a la policy en lugar de a `SalidaCentroService::puedeReactivar`). Regresión en los tres bloques de la instrucción, en serie: A1-a (14 ficheros, 125 tests), A1-b 1/2 (14, 77) y A1-b 2/2 con el director (12, 91), en verde. El único fallo fue del propio TF-AUT-05, que miraba `AuditResource::canViewAny` en lugar de `canAccess` (el método cambiado); corregido y relanzado. Negativos comprobados también en TF-AUT-02 (sin la regla de `abrirFicha`, `adm_sistema` entra) y TF-AUT-04 (con «supervisa» en lugar de «adscrita», entra la UO superior). PHPStan de los ficheros tocados limpio y sin entradas del baseline que sobren (comprobado sin baseline: los 31 errores heredados de esos 16 ficheros siguen casando); Pint y `ui:auditar` limpios.
- **Decisiones de sesión:** D-0 a D-5 abiertas como `DS-2026-12-01-09` a `14`, `pendiente` (Fase 2 sin aplicar). **Propuestas:** `PD-2026-12-01-02` (`CLAUDE.md` §2 «Autorización») y `PD-2026-12-01-03` (principios §3.3, el nombramiento no autoriza). La PD-B solo si D-1 es «sí».
- **CI sobre `852c546`:** «Calidad de código» `46655162628`, CI/CD `46655162540` y suite completa `46655983433`, todo en verde.
- **Desviación:** la instrucción proponía tres commits; varios ficheros mezclan cambios de A1-a, A1-b y A2 y no se pueden separar sin `git add -p`, así que va en un solo commit (una tarea del CHANGELOG).

---

## 2026-12-01 — Suite nocturna: tres tests desfasados por `59bd48a` (Centro, Ciudadanía)

Área: tests. Sin código de aplicación. La suite lanzada a mano (run `46636611532`, sobre `0e43112`; la primera desde el 30 nov) dio 2 errores y 1 fallo, los dos por cambios intencionados de `59bd48a` cuyos tests no se adaptaron:

- **`DesactivarDesdeAdministracionTest`** (TF-STG-22 y 22 bis): Filament 5.12.2 guarda las notificaciones en un buzón en caché (`NotificationMailbox`), no en `session('filament.notifications')`. El test las lee del buzón (helper `ultimaNotificacion()`).
- **`RelacionesCiudadanoTest`** (TF-LW-REL-18): desde la cabecera de la persona (C7), `PresentacionPersona` enlaza a `ciudadania.ciudadano.cabecera`, no a la ficha. El test espera la cabecera.
- Los tres, en verde en local; PHPStan de los dos ficheros, limpio.

---

## 2026-12-01 — Intervención comunitaria: paso 0 (verificación) y parada

Área: Comunitaria (nuevo), Agenda, Centro. Instrucciones: `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`. Sin código, sin migraciones.

- Hecho el paso 0 (informe en SESSION). El desarrollador paró la implementación: las preguntas destaparon problemas de fondo que hay que abordar antes.
- **Decisiones de sesión:** `DS-2026-12-01-04` y `05` (aplicadas al retomar: documentación como `PD-…`; suites en GitHub); `DS-2026-12-01-06`, `07` y `08` sin decisión (`en BACKLOG`).
- **BACKLOG:** la parada, con las tres decisiones pendientes, y un fallo previo de Agenda: editar un evento interno no recalcula sus slots.
- Lanzada a mano la suite nocturna (run `46636611532`), que hoy no había corrido.

---

## 2026-12-01 — «Calidad de código» en verde: dos entradas del baseline de Intervención que ya no casaban (transversal)

Área: CI de calidad. Instrucciones: `docs/instrucciones-cli/grok/2026-12-phpstan-ci-baseline.md`. Sin cambios de código ni migraciones.

- **Retiradas 2 entradas** de `vida/phpstan-baseline/intervencion.neon` (38 → 36): `CiudadanoPage::relacionesAgrupadas()` (`return.type`) y el `?->id ??` de `CiudadanoPage.php` (`nullsafe.neverNull`). Las dejó sin error `912c894c`, que movió `relacionesAgrupadas()` a `RelacionesPersona` y retiró el `?->id ??`. No se ha añadido ninguna entrada.
- **«Calidad de código» estuvo en rojo de `912c894c` a `3384d6a2`** (y en `3ce496c`, `e97b48b` y `7211d82`), aunque las entradas de SESSION de esos días, también las del 1 dic de esta sesión, decían «PHPStan limpio»: se había analizado por rutas, y con rutas PHPStan no informa de las entradas que sobran. Antes de tocar nada, el CI (run `46611573105` sobre `3384d6a`; igual en `46619286608` sobre `3ce496c`) daba exactamente esos dos «Ignored error pattern … was not matched» y ningún error real.
- **Análisis completo en local:** `composer analyse-ci` se corta a los 300 s por el timeout de Composer; en serie y sin rutas (`--memory-limit=2G --debug`) tampoco terminó en 50 min (1 CPU). Manda el CI.
- **Propuestas:** `PD-2026-12-01-01` (`CLAUDE.md` § «Análisis estático (PHPStan)»: el análisis por rutas no ve las entradas sobrantes; PHPStan sin rutas tras un refactor; el estado se toma de `gh run list --workflow quality.yml`). Sin `DS-…`.
- **Run en verde:** «Calidad de código» `46629753206` sobre `bd3b4af` (Pint y PHPStan en verde).
- **Incidente en staging durante la tarea** (el VPS es esta máquina: 1 CPU, 2 GB): el análisis completo de PHPStan en local (`--memory-limit=2G`, 50 min) llenó el swap; los `schedule:run` del cron dejaron de terminar y se amontonaron (89 procesos, carga ~110), y el despliegue de `bd3b4af` (CI/CD `46629752828`) cortó por tiempo en `vite build`. Se mataron los `schedule:run` atascados (`DS-2026-12-01-02`) y se relanzó el despliegue, ya en verde (`DS-2026-12-01-03`). Los fallos de CI/CD de `e97b48b` y `7211d82` son otros: dos despliegues simultáneos cuyos `npm ci` se pisaron (`ci.yml` sin `concurrency`).

---

## 2026-12-01 — Autorización de EncargosProfesionales en cada petición (Intervención)

Área: Historia Social y editor del plan. Sin instrucciones propias (deuda anotada en el BACKLOG). Sin migraciones.

- **`EncargosProfesionales`** cargaba la historia y el plan sin scopes ni comprobaciones. Ahora autoriza la historia con `AccesoExpediente` sin anotar otra lectura (PG-3) y, en el plan, la policy `view` del plan; sin acceso, 403. Lo hace al montar y al empezar cada petición (`hydrate()`), antes de cualquier acción (`anular()`, `verHistorial()`). Un plan de otra historia responde 404. No usa `SeccionDePlan` porque se monta también en la Historia Social, sin plan.
- **Páginas:** `CiudadanoPage` le pasa la historia ya autorizada y `PlanPage` el plan, para el primer pintado (sin una segunda autorización en esa petición).
- **Cambio visible posible:** quien no puede ver la historia (p. ej. la supervisión sin `intervencion`) recibe 403 en el componente. No llegaba a él por la interfaz, porque tampoco abre la Historia Social.
- **Tests:** TF-PG-63 en `SeccionesPlanTest` (403 al montar en historia y plan, 403 en una petición posterior, 404 con un plan de otra historia); negativo comprobado: con el componente anterior, falla. **Adaptado** TF-ENC-14 bis: montaba el componente como supervisión sola, que no lee la historia; ahora usa a una profesional de otro centro del equipo de un plan en curso (lee sin gestionar, F3-3), que es el caso que el test quería cubrir. `SeccionesPlanTest`, `InterfazEncargoTest`, `AreaEncargoTest` y `SeguimientoCierreEncargoTest` en verde (34 tests). PHPStan del módulo, Pint y `ui:auditar` limpios.

---

## 2026-12-01 — Deuda de páginas grandes en el plan: quitar participante y autorización de derivaciones (Intervención)

Área: editor del plan. Sin instrucciones propias (deuda anotada en el BACKLOG tras la fase 6). Sin migraciones.

- **Quitar participante:** el botón «×» de la sección de participantes no hacía nada. Ahora llama a `ParticipantesPlan::quitarParticipante()`, con confirmación, y este a `ParticipantesPlanService::retirar()`, que exige poder editar el plan y **cierra la participación con `fecha_fin` = hoy** sin borrar la fila (el pasado es inmutable; queda en la auditoría por `Auditable`). Rechaza al responsable del plan (se cambia con el cambio de responsable), una participación ya cerrada, una de otro plan (404) y cualquier cambio con el plan cerrado. La sección pinta solo las participaciones vigentes (`participantesActivos`, como el PDF) y ofrece «Quitar» solo si el plan es editable y no está cerrado (`puedeQuitar`).
- **`DerivacionesPlan` autoriza el plan:** usa el trait `SeccionDePlan` como las demás secciones (persona con `AccesoExpediente` sin otra lectura y policy `view`; 403 sin acceso). Antes cargaba el plan sin scopes ni comprobaciones, en cualquier petición. `PlanPage` le pasa el plan autorizado, si es editable y el estado.
- **`SeccionDePlan::hydrateSeccionDePlan()`:** autoriza el plan al empezar cada petición posterior al montaje, antes de cualquier acción que no pase por `$this->plan` (en derivaciones, `anular()` y `verHistorial()` se ejecutaban antes del render).
- **Decisiones de sesión:** `DS-2026-12-01-01` (`aplicada`, respuesta del 1 dic): quitar un participante sin motivo y bloquear la retirada en un plan cerrado.
- **Tests:** TF-PG-61 y 62 en `SeccionesPlanTest`, con negativos (403 de quien no edita, responsable, plan cerrado, participación ya cerrada; 403 de derivaciones al montar y en una petición posterior). Negativo comprobado: con el `DerivacionesPlan` anterior, TF-PG-62 falla. `SeccionesPlanTest`, `InterfazEncargoTest`, `UsuarioSinCentroTest` y `PlanContenidoTest` en verde (59 tests). PHPStan del módulo, Pint y `ui:auditar` limpios.
