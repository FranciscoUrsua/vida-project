# Instrucciones CLI — La autorización se decide en las policies: fuera las comprobaciones por rol, por puesto («Director») y por otros campos del usuario

**Origen:** informe de calidad del 2026-12-01, hallazgo 3 (la cabecera copia la lista de roles de la ficha). Sigue abierto el hallazgo 1 del 30-nov (`SalidaCentroService`, `CasosProfesional`). Francisco lo amplió el 2026-12-01: «autorización por puesto de trabajo (la etiqueta "Director" de la persona que en realidad tiene el rol de supervisor en la UO del centro)». Pidió unas instrucciones que «limpien todo el código de validación de permisos fuera de las policies, tanto por roles como por cualquier otro campo asociado al usuario». Inventario hecho sobre `origin/master` `5aea1d08`.
**Estado:** listo. Francisco revisó el fichero el 2026-12-01 y pidió subirlo. **No ha contestado las decisiones D-0 a D-5.** Claude CLI aplica solo la Fase 1. La Fase 2 no se aplica hasta que cada decisión tenga respuesta literal en una `DS-…`.
**Quién aplica qué:** Claude CLI toca código de aplicación (`vida/app`, `vida/Modules/*/app`, vistas y rutas de los módulos), tests y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `CLAUDE.md` ni `docs/`: el gancho lo impide. Lo que tenga que ir allí va como `PD-…` (apéndice A).

Lee primero:

- `docs/principios-vida360.md` §3.3 (L75–L81): el rol dice qué se puede hacer y la UO dice dónde. Los roles no se deducen del cargo: «una directora de centro tiene `supervision` y, si interviene con casos, también `intervencion`».
- `docs/decisiones-tecnicas.md` §3.6 (L155–L161): «binding encuentra, policy decide».
- `docs/modulo-usuarios-permisos.md` L373: «Las Policies … evalúan si el usuario tiene el permiso requerido Y si está operando dentro de su ámbito de UO». También L84, L161 y L348.
- `docs/modulo-tipo-centro.md` RN-18 (L73) y §9 (L236–L251). Hoy dan la autoridad al «director del centro» (`DirectorCentro`). Ver D-1.
- `vida/database/seeders/RolesSeeder.php` (`ROLES`): es el catálogo de permisos por rol en el que se basan las equivalencias de este documento.
- `decisiones-sesion.md` DS-2026-12-01-06 y DS-2026-12-01-07: las preguntas de comunitaria que destaparon el problema del director.
- `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md`: cómo se abre una `DS-…` y una `PD-…`.

Si lo que ves en el código no coincide con lo que dice aquí (líneas que se han movido, un rol que tiene otros permisos, una comprobación que no está), **para y pregunta** (`DS-…`).

## Regla

1. **Quién puede hacer qué** se decide con los permisos que tiene el rol del usuario (Spatie: `$user->can('permiso')`). La comprobación vive en un **método de policy**. Los sitios que la necesitan (Livewire, servicio, vista, recurso de Filament o ruta) llaman a la policy: `Gate::authorize(...)`, `$this->authorize(...)`, `$user->can('accion', $modelo)`, `@can`, el middleware `can:`, o `permission:` en la ruta cuando no hay modelo.
2. **Dónde puede hacerlo** (el ámbito) también se comprueba, y es legítimo: que este usuario pueda hacer esta acción en esta UO o en este centro (`AmbitoUsuario`, `CentroDeUsuario::adscritoA()`, `supervisa()`, `uoSubtreeIds()`, `AmbitoGestionUsuarios`). Lo correcto es combinar los dos: permiso **y** UO, a ser posible dentro del mismo método de policy. **Esas comprobaciones de UO no se quitan.**
3. **Fuera de una policy no se decide nada** con:
   - el nombre de un rol: `hasRole`, `hasAnyRole`, `hasAllRoles`, `hasExactRoles`, `@role`/`@hasrole`, `role:` en rutas, `User::role(...)` cuando el resultado autoriza, o comparar `->name` de un rol;
   - un permiso usado como disfraz de un rol (por ejemplo `can('supervision.panel')` para decir «es supervisión» en una acción que no es el panel);
   - cualquier otro dato del usuario o de su profesional: el puesto o cargo (`cargo`, `categoria_profesional`), el nombramiento de director (`DirectorCentro`, `Centro::esDirigidoPor()`, `scopeDirigidosPor()`, `directorActivo()`), indicadores en `User`, `Profesional` o `Persona`.
4. **No cambia quién puede hacer qué.** Mover una comprobación a una policy es un refactor. Si al moverla un rol gana o pierde acceso, o lo gana o pierde un usuario con varios roles, **para y pregunta** (`DS-…`). Dar un permiso a un rol es una decisión de producto, no de implementación.

Este documento separa dos fases:

- **Fase 1 (sin decisiones):** cada comprobación de la clase A pasa a un método de policy, con la misma lógica. Si ya existe un permiso que coincide exactamente con el conjunto de roles y que significa esa acción, se usa ya. Si no existe, la policy conserva provisionalmente la comprobación de rol, con un comentario `// Pendiente D-0: permiso` y la referencia a la DS. Así toda la lógica de rol queda en las policies, en un solo sitio por acción, y un test de arquitectura impide que vuelva a salir fuera.
- **Fase 2 (solo con decisión):** se sustituyen los roles que quedan en las policies por permisos (D-0) y se aplican las decisiones que cambian el acceso (D-1 a D-5). Cada decisión que no esté contestada se queda en Fase 1 y va al BACKLOG.

## Decisiones D-0 a D-5 (sin contestar al subir esta instrucción)

Si alguna llega sin contestar, Claude CLI **no** la aplica. Abre la `DS-…` con el texto de la pregunta, deja la Fase 1 de ese bloque y la apunta en el BACKLOG.

**D-1 — El «Director» deja de ser la fuente de la autoridad del centro (cambia el acceso).** Hoy decide el nombramiento `DirectorCentro` (un registro que apunta a un profesional, no un rol). Las autoridades afectadas son tres:

- editar el centro, su horario, sus cierres propios y las exclusiones del catálogo (`CentroPolicy::update` L68–L71, `view` L41–L46; `HorarioCentroResource` L300–L305, L350–L358, L365–L373);
- resolver solicitudes de acceso a personas protegidas (`ResolucionAccesoProtegido::resolutores()` L119–L140, `puedeResolver()` L150–L155, `comprobar()` L252–L254);
- a quién se avisa (`ResolucionAccesoProtegido` L80; `AvisoDireccionSalida` L35–L48).

Propuesta: la autoridad pasa a ser **el rol `supervision` con adscripción directa vigente a la UO del centro** (`CentroDeUsuario::adscritoA()`, el mismo criterio que TF-CIR-37 y que el respaldo actual de RN-18). Se expresaría con un permiso (D-0: `colectivo_protegido.aprobar_acceso` ya existe y lo tienen `supervision` y `adm_sistema`, así que sirve para RN-18; para editar el centro haría falta uno nuevo) y no mirando el nombramiento. Consecuencias:

- **ganan acceso** las supervisiones adscritas a la UO del centro que no son directoras (por ejemplo `$supNorte` en los tests de Tipo de Centro, DS-2026-12-01-06);
- **pierde acceso** una directora sin `supervision`, o con `supervision` pero adscrita a otra UO;
- con director nombrado, hoy resuelve solo él; con D-1 resuelven todas las supervisiones adscritas.

En la interfaz, un director sin rol de backoffice ya no llega hoy a `CentroResource`/`HorarioCentroResource` (`User::accedeAlBackoffice()`), ni a Supervisión → Aprobaciones (`permission:supervision.panel`). Pero los servicios no miran eso. D-1 obliga a cambiar `docs/modulo-tipo-centro.md` RN-18 y §9 y `docs/modulo-usuarios-permisos.md` L84 y L348 (PD-B del apéndice A). Se solapa con DS-2026-12-01-06 y DS-2026-12-01-07 (si supervisa también la UO superior). ¿Se aplica D-1 así, «adscrita directamente», y no «el centro está en su ámbito»?

**D-0 — Permisos nuevos que sustituyen a roles sin cambiar el acceso.** Cada permiso se asigna **exactamente** a los roles que hoy usa el código, así que nadie gana ni pierde nada. Aun así, asignar un permiso a un rol es una decisión de producto. Hay dos formas:

- **(a) granular**, la tabla de abajo;
- **(b) agrupada**: un permiso por superficie (`supervision.centro` para todas las acciones de supervisión de centro, `backoffice.supervision_ver` para los listados de backoffice que hoy ven `adm_sistema` y `supervision`).

| Permiso propuesto | Roles (igual que hoy) | Sustituye a |
|---|---|---|
| `backoffice.acceder` | adm_sistema, supervision, adm_usuarios | `User::accedeAlBackoffice()` L208 (panel, `CentroPolicy::viewAny`, `TipoCentroPolicy`) |
| `referencia.cambiar` | supervision (+ adscripción en la policy) | `CambioReferencia` L82, `AsignacionReferenciaService` L234, `CasosProfesional` L66 |
| `asignacion_centro.resolver` | supervision | `AsignacionCentroService::exigirSupervision()` L397 |
| `derivacion.supervisar` | supervision (+ adscripción) | `DerivacionService` L240, L262 |
| `mensajes.aviso_uo` | supervision (+ UO propia) | `NuevoAvisoSupervisor` L43, L70; `AlertaService::crearAvisoSupervisor()` L183 |
| `agenda.cuadrante_gestionar` | supervision, adm_sistema (+ ámbito) | `CuadranteMesComponent` L378/L383, `SemanaTypoComponent` L199 |
| `usuario.desactivar_equipo` | supervision (+ ámbito) | la parte `supervision` de `SalidaCentroService` L294, L390, L455 (la parte `adm_usuarios` ya es `usuario.dar_baja`) |
| `rol.aprobar` | supervision (+ ámbito) | `ResolucionRolesService` L49, L70 (el respaldo de `adm_sistema` sigue por `esGlobal`) |
| `solicitud.anular_supervision` | supervision (+ `view`) | `SolicitudPrestacionService` L646, `SolicitudPrestacionPage` L163 |
| `ciudadano.alta_sin_padron_protegida` | intervencion, supervision | `AltaCiudadano` L300, `alta-ciudadano.blade.php` L165 (PSH/VVG) |
| `informes.plantillas_gestionar` | adm_sistema, supervision (+ UO) | `PlantillaInformeResource` L286/L297/L313, `EstiloInformeResource` L193/L204/L220, `ParametroInformeResource` L146 |
| `backoffice.documentos_ver` | adm_sistema, supervision (+ UO) | `DocumentoResource` L130, `InformeResource` L155 |
| `red.ver` | adm_sistema, supervision | `RedResource` L94 |
| `alertas.log_ver` | adm_sistema, supervision | `LogAlertasResource` L139, `AlertasSistemaWidget` L41 |
| `agenda.tipos_slot_gestionar` | supervision, adm_sistema | `TipoSlotResource` L52/L62/L74/L86 (BACKLOG B pregunta si pasa a solo `adm_sistema`) |
| `backoffice.estado_ver` | adm_sistema, adm_usuarios | `EstadoSistemaWidget` L28, `ActividadCatalogosWidget` L30 |
| `documento.resolver_destruccion` | adm_sistema | `PropuestaEliminacionResource` L161, `DestruccionDocumentosService` L273 |
| `informe.anular_backoffice` | adm_sistema | `InformeResource` L279 (la acción «Anular» de Filament; `ServicioFirmaInforme::anular()` no comprueba nada) |
| `ambito.global` | adm_sistema | las 11 comprobaciones A2 (ámbito global por nombre de rol). Alternativa: se quedan centralizadas en `AmbitoGestionUsuarios::esGlobal()` |
| `centro.supervisar` | supervision | la mitad de rol de `CentroDeUsuario::supervisa()` L208 y `centrosSupervisables()` L144 |

**D-2 — Abrir la ficha y la cabecera de la persona (cambia el acceso de `adm_sistema`).** Hoy `FichaCiudadanoPage` L138 y `CabeceraPersonaPage` L67 dejan pasar `hasAnyRole(['intervencion','tramitacion','consulta_basica','supervision']) || can('ciudadano.leer_por_encargo')`. El permiso natural, `ciudadano.leer` (`CiudadanoPolicy::viewAny`), lo tienen esos cuatro roles **y `adm_sistema`**. Pasarse a él abre la ficha a `adm_sistema` solo. ¿Se acepta, o se crea un permiso `ciudadano.abrir_ficha` sin `adm_sistema`?

**D-3 — Pantallas de Historia Social, plan e informes (cambia el acceso de `adm_sistema`).** Hoy las rutas `Modules/Intervencion/routes/web.php` L69 y `Modules/Documentos/routes/web.php` L36 usan `role:intervencion`. También lo usan los enlaces que las imitan: `FichaCiudadanoPage::puedeVerHistoria()` L335, `CabeceraPersona` L247 y L265. El permiso natural, `historia.leer`, lo tienen `intervencion` **y `adm_sistema`**. Es el «barrido `role:` → permisos» del BACKLOG B (L75). ¿Se pasa a `permission:historia.leer`, abriendo esas pantallas a `adm_sistema`, o se crea un permiso solo de `intervencion`?

**D-4 — «Tipo de atención» oculto a `consulta_basica` (cambia el acceso a usuarios con varios roles).** `atenciones-persona.blade.php` L120 oculta el selector a **cualquiera** que tenga `consulta_basica`, aunque además tenga `intervencion`. Y `User::booted()` L126–L133 da `consulta_basica` a todo usuario nuevo con profesional que se crea sin roles. El servidor no lo comprueba: `AtencionesPersona` valida `atencionTipo` en L199 con `Rule::in(['informacion','contacto'])` para todos. ¿El selector lo ve quien tiene `atencion.crear` y un permiso nuevo (por ejemplo `atencion.registrar_contacto`, que no tendría `consulta_basica`)? ¿Y se aplica también en el servidor?

**D-5 — `SemanaTypoComponent` no mira el centro.** El docblock (L192) dice «supervisor asignado al centro», pero `autorizarAcceso()` (L196–L202) solo mira el rol, y la ruta (`Modules/Agenda/routes/web.php` L38) solo exige `auth`. Cualquier supervisión puede abrir la semana tipo de cualquier centro. `CuadranteMesComponent` sí lo comprueba (L383–L385). ¿Se añade la misma comprobación de ámbito? (Restringe el acceso.)

## Alcance: inventario

Categorías:

- **A1**: rol que decide una acción fuera de una policy.
- **A2**: rol que decide la amplitud del ámbito (scopes y consultas).
- **A3**: puesto o nombramiento de director.
- **P**: rol dentro de una policy (fuera del alcance de la limpieza, salvo la A3 de `CentroPolicy`).
- **B**: legítimo (policy, permiso y UO).
- **C**: no es autorización.

Recuento sobre `5aea1d08` (`rg` de `hasRole|hasAnyRole|hasAllRoles|hasExactRoles|@role|@hasrole|@unlessrole|role:|->role(|User::role(|roles()|Role::` y de `director|Director|esDirigidoPor|dirigidosPor|directorActivo` en `vida/`, sin `vendor`): **A1 = 100, A2 = 11, A3 = 7, P = 9, C = 35** (más 9 en seeders y `config/permission.php`). No hay `@role`, `@hasrole`, `@unlessrole` ni `hasAllRoles`/`hasExactRoles`. Tampoco hay autorización por `cargo`, `categoria_profesional` ni indicadores de `User`/`Profesional`/`Persona`: el cargo solo se muestra, sugiere roles (`RolesSugeridosService`), elige el perfil de huecos (`BusquedaHuecosService` L125/L170) y decide quién puede ser referencia (`PoolReferenciaService` L87, ver C). El único «campo del usuario» que autoriza es el nombramiento de director.

### A3 — El «Director» (puesto), la fuente de verdad equivocada

| Fichero:línea | Qué hace hoy | Fuente de verdad correcta |
|---|---|---|
| `vida/Modules/Centro/app/Models/Centro.php` L326–L333 (`scopeDirigidosPor`), L343–L347 (`esDirigidoPor`) | «Es director» = su `profesional_id` es el del `DirectorCentro` sin `fecha_fin`. No mira rol ni adscripción | soporte; deja de usarse para autorizar con D-1 |
| `vida/Modules/Centro/app/Policies/CentroPolicy.php` L44 (`view`) | `|| $centro->esDirigidoPor($usuario)`: el director ve el centro | `supervisa()` (rol + ámbito), que ya está en la misma línea |
| `CentroPolicy.php` L70 (`update`, y por él `gestionarCalendario` L83 y `excluirCatalogo` L96) | `administra($u) || $centro->esDirigidoPor($u)`: el director edita contacto, protocolo, horario, cierres y exclusiones | supervisión adscrita a la UO del centro (D-1) |
| `vida/app/Filament/Resources/HorarioCentroResource.php` L304 (`canViewAny`), L357 (`getEloquentQuery`), L372 (`centrosGestionables`) | Ve y crea horarios si dirige algún centro, y solo los de los centros que dirige | la misma regla que `CentroPolicy::gestionarCalendario`, en la policy |
| `vida/app/Services/ResolucionAccesoProtegido.php` L128–L133 | Resolutor de RN-18 = el usuario del director vigente; si existe, **solo él** | `colectivo_protegido.aprobar_acceso` + adscripción directa a la UO del centro (D-1) |
| `ResolucionAccesoProtegido.php` L137–L139 | Sin director: `User::role('supervision')` adscrito a la UO | ídem, por permiso |

En C: `vida/Modules/Intervencion/app/Services/Asignacion/AvisoDireccionSalida.php` L35–L48 (destinatarios del aviso de salida, misma regla del director), y en B: `CentroService::actualizar()` L108–L113 (`CAMPOS_DEL_DIRECTOR`, que limita los campos a quien pasa `update` sin ser administrador). Los dos siguen a D-1.

Los tests esconden la diferencia: el helper `directora()` de `vida/Modules/Centro/tests/Concerns/TipoCentroTestSetup.php` L287–L307 crea una directora que **además** tiene `supervision` en la UO de su centro. Ningún test separa la etiqueta del rol.

### A1 — Rol que decide una acción fuera de una policy

**A1-a. Con permiso que ya existe, coincide con el conjunto de roles y significa la acción (Fase 1, sin DS).** Equivalencias según `RolesSeeder::ROLES`: `configuracion.acceder` y `centro.gestionar` = solo `adm_sistema`; `usuario.crear/editar/dar_baja` = `adm_sistema` + `adm_usuarios`; `trazabilidad.consultar` = `adm_sistema` + `supervision`; `supervision.panel` = solo `supervision`; `solicitud.ver` ∪ `solicitud.tramitar` = `intervencion` + `supervision` + `tramitacion`.

| Fichero:línea | Hoy | Pasa a |
|---|---|---|
| `app/Filament/Concerns/AutorizaGestion.php` L26, L36, L48, L60 | `hasRole('adm_sistema')` | `can('configuracion.acceder')` |
| `app/Filament/Resources/RolResource.php` L146, L154, L164, L174 | ídem | ídem |
| `TipoRelacionResource.php` L197, L205, L215, L225 · `RelacionAcompananteResource.php` L121, L132, L144 · `TipoCitaResource.php` L194 · `TipoDocumentalResource.php` L264 · `TipoPlanResource.php` L146 · `ParametroInformeResource.php` L156, L168 · `app/Filament/Pages/DemoWorldsPage.php` L58 | ídem | ídem (`DemoWorldsPage` conserva `! app()->isProduction()`) |
| `HorarioCentroResource.php` L384 (`esGestion`) | `hasRole('adm_sistema')` | `can('centro.gestionar')` (el mismo que `CentroPolicy::administra`) |
| `app/Filament/Concerns/AutorizaGestionUsuarios.php` L24, L34, L46, L58 | `hasAnyRole(['adm_sistema','adm_usuarios'])` | `usuario.editar` (ver/editar), `usuario.crear` (crear), `usuario.dar_baja` (borrar) |
| `UsuarioResource.php` L311, L319, L333 · `ProfesionalResource.php` L269, L284 · `PerfilHorarioProfesionalResource.php` L244 · `ExcepcionProfesionalResource.php` L288 · `CuadranteMesResource.php` L288 · `app/Filament/Widgets/RolesPendientesWidget.php` L41 | ídem (con `AmbitoGestionUsuarios` detrás, que se queda) | `usuario.crear`/`usuario.editar` + el mismo ámbito |
| `app/Filament/Acciones/DesactivarAction.php` L59 | ídem | `usuario.dar_baja` |
| `app/Filament/Resources/AuditResource.php` L172 | `hasRole('supervision') || hasRole('adm_sistema')` | `can('trazabilidad.consultar')` |
| `app/Queries/AccesosExpedienteQuery.php` L58, L107 | `hasRole('supervision') && UO de la historia en uoSubtreeIds()` | a una policy (`HistoriaSocialPolicy::verAccesos`, nueva) con `trazabilidad.consultar` + la misma UO; el TSR se queda; L43/L94 son A2 |
| `vida/Modules/Mensajes/app/Http/Livewire/ControlAlertasPage.php` L59 | `hasRole('supervision')` | `can('supervision.panel')`: la página es del panel y su ruta ya lo exige (`Modules/Supervision/routes/web.php` L29, L37) |
| `vida/Modules/Prestaciones/routes/web.php` L18 | `role:intervencion|supervision|tramitacion` | `permission:solicitud.ver|solicitud.tramitar` (la policy `view` sigue decidiendo cada solicitud) |
| `vida/Modules/Ciudadania/app/Http/Livewire/AltaCiudadano.php` L600 | `hasRole('intervencion') && can('create', HistoriaSocial::class)` | solo `can('create', HistoriaSocial::class)`: `HistoriaSocialPolicy::create` L112–L120 ya exige `intervencion` y deniega a `supervision` |

**A1-b. Sin permiso equivalente: Fase 1 lo mueve a una policy con la misma lógica, y Fase 2 lo pasa al permiso de D-0.**

| Fichero:línea | Qué decide hoy | Método de policy (Fase 1) |
|---|---|---|
| `Modules/Ciudadania/app/Http/Livewire/CabeceraPersonaPage.php` L67 y `FichaCiudadanoPage.php` L138 | Abrir la persona: 4 roles o `ciudadano.leer_por_encargo`; si no, `denegarCiudadano` (auditado) | `CiudadanoPolicy::abrirFicha(User)`, una sola vez, llamado desde las dos páginas, manteniendo `denegarCiudadano`. Fase 2: D-2 |
| `FichaCiudadanoPage.php` L335 (`puedeVerHistoria`) · `Modules/Ciudadania/app/Services/CabeceraPersona.php` L247, L265 | Enlazar HS y planes solo a `intervencion` «porque la ruta lo exige» | `HistoriaSocialPolicy::abrirPantalla(User, HistoriaSocial)` = `view` + la condición de la ruta; `PlanDeIntervencionPolicy::abrirPantalla` igual con `view`. Fase 2: D-3 (cambian la ruta y la policy a la vez) |
| `Modules/Intervencion/routes/web.php` L69 · `Modules/Documentos/routes/web.php` L36 | `role:intervencion` | Fase 1: se quedan; son la excepción temporal del test de arquitectura. Fase 2: D-3 |
| `Modules/Atencion/resources/views/livewire/atenciones-persona.blade.php` L120 | Oculta «Tipo de atención» a quien tenga `consulta_basica` | `RegistroAtencionPolicy::elegirTipo(User)` (Fase 1, misma lógica) y un `#[Computed] puedeElegirTipo` en `AtencionesPersona`; la vista usa el computed. Fase 2: D-4 |
| `AltaCiudadano.php` L300 · `alta-ciudadano.blade.php` L165 | Excepciones de padrón PSH/VVG solo para `intervencion`/`supervision` | `CiudadanoPolicy::altaSinPadronProtegida(User)`; servidor y vista llaman a la policy |
| `Modules/Intervencion/app/Services/Asignacion/SalidaCentroService.php` L290, L294 (`puedeDesactivar`), L386, L390 (`puedeReactivar`), L424 (`puedeReactivarProfesional`), L451, L455 (`puedeDesactivarProfesionalSinCuenta`) | `adm_sistema` todo; `adm_usuarios`/`supervision` con ámbito; nunca uno mismo | `UserPolicy::desactivar`/`reactivar` y `ProfesionalPolicy::desactivar`/`reactivar` (nuevas, ver el aviso de Filament en el paso 3). `adm_sistema` va por `AmbitoGestionUsuarios::esGlobal()` y `adm_usuarios` por `usuario.dar_baja`. `EquipoPage`, `ReactivarAction`, `DesactivarAction` y el servicio llaman a `Gate::forUser($actor)->authorize(...)` |
| `Modules/Supervision/app/Http/Livewire/CasosProfesional.php` L66 · `Modules/Intervencion/app/Http/Livewire/CambioReferencia.php` L82 · `AsignacionReferenciaService.php` L234 | Supervisión adscrita al centro (TF-CIR-37) | `HistoriaSocialPolicy::cambiarReferencia(User, HistoriaSocial)` o `CentroPolicy::cambiarReferencias(User, Centro)`: una sola regla, rol + `adscritoA` |
| `Modules/Intervencion/app/Services/DerivacionService.php` L240, L262 | Anular o resolver: autor o supervisión adscrita al centro de origen/destino | `DerivacionPolicy::anular` / `resolverEn` (nueva) |
| `Modules/Centro/app/Services/Asignacion/AsignacionCentroService.php` L397 | Asignar o descartar a mano: solo `supervision` | `CentroPolicy::asignarManual(User, Centro)` (si el servicio ya mira el centro, se mantiene) |
| `Modules/Centro/app/Services/Asignacion/CentroDeUsuario.php` L208 (`supervisa`) | `hasRole('supervision') && incluyeCentro` (la usan `CentroPolicy::view` y Agenda) | Fase 1: se queda como único punto (excepción temporal); Fase 2: `centro.supervisar` |
| `Modules/Agenda/app/Livewire/CuadranteMesComponent.php` L378, L383 | `supervision`/`adm_sistema`; la supervisión solo en centros que supervisa | `CentroPolicy::gestionarCuadrante(User, Centro)` = `can('centro.gestionar') || supervisa()` (equivalente: `centro.gestionar` es solo de `adm_sistema`) |
| `Modules/Agenda/app/Livewire/SemanaTypoComponent.php` L199 | `supervision`/`adm_sistema`, **sin centro** | `CentroPolicy::gestionarSemanaTipo(User, Centro)` con la misma lógica (sin ámbito). Fase 2: D-5 |
| `Modules/Mensajes/app/Livewire/NuevoAvisoSupervisor.php` L43, L70 · `Modules/Mensajes/app/Services/AlertaService.php` L183 | Aviso a la UO: solo `supervision`, UO propia | `AlertaPolicy::crearAvisoUo(User, UnidadOrganizativa)` (nueva), con la UO dentro; `UnauthorizedException::noEsSupervisor` se mantiene como mensaje |
| `Modules/Prestaciones/app/Services/SolicitudPrestacionService.php` L646 · `SolicitudPrestacionPage.php` L163 | Anular: creador, tramitación con unidad, o `supervision` que pasa `view` | `SolicitudPrestacionPolicy::anular(User, SolicitudPrestacion)` (nuevo método), y los dos sitios la llaman |
| `Modules/Usuarios/app/Services/ResolucionRolesService.php` L49, L70, L74, L88 | Resolver una asignación de rol: supervisión con la UO en su ámbito; `adm_sistema` solo si no hay supervisores competentes y no la asignó él | `UsuarioRolPolicy::resolver(User, UsuarioRol)` (nueva). `puedeResolver()` delega en ella; `ResolverRolAction` y `RolesPendientesWidget` L85/L92 usan la policy |
| `Modules/Documentos/app/Services/DestruccionDocumentosService.php` L273 · `PropuestaEliminacionResource.php` L161 | Solo `adm_sistema` resuelve la destrucción | `PropuestaEliminacionPolicy::resolver` (nueva), con rol en Fase 1. Fase 2: D-0 |
| `InformeResource.php` L279 | «Anular» informe firmado desde Filament: solo `adm_sistema` | `InformePolicy::anularDesdeBackoffice` (nuevo; **no** reutilizar `anular`, L139–L142, que es «el autor»). Fase 2: D-0 |
| `DocumentoResource.php` L130 · `InformeResource.php` L155 · `PlantillaInformeResource.php` L286, L297, L313 · `EstiloInformeResource.php` L193, L204, L220 · `ParametroInformeResource.php` L146 · `RedResource.php` L94 · `LogAlertasResource.php` L139 · `TipoSlotResource.php` L52, L62, L74, L86 · Widgets `AlertasSistemaWidget.php` L41, `EstadoSistemaWidget.php` L28, `ActividadCatalogosWidget.php` L30 | listas de roles de backoffice | Fase 1: un único sitio por superficie (por ejemplo métodos estáticos en un trait `AutorizaBackofficeSupervision`, como `AutorizaGestion`) o policies de modelo donde las haya; Fase 2: D-0 |
| `vida/app/Models/User.php` L208 (`accedeAlBackoffice`) | Panel y `viewAny` de Centro/TipoCentro: 3 roles | Fase 1: se queda (ya es un único punto, excepción temporal). Fase 2: `backoffice.acceder` |

### A2 — Ámbito global decidido por el nombre del rol (Fase 1: centralizar; Fase 2: D-0 `ambito.global`)

`vida/app/Models/Scopes/AmbitoUoScope.php` L83 · `vida/Modules/Intervencion/app/Models/Apunte.php` L105 (scope `ambito_uo`) · `vida/app/Support/Ambito/AmbitoGestionUsuarios.php` L33 (`esGlobal`) · `vida/app/Queries/AccesosExpedienteQuery.php` L43, L94 · `DocumentoResource.php` L145 · `InformeResource.php` L168 · `PlantillaInformeResource.php` L85 · `UsuarioResource.php` L339 · `vida/app/Services/AmbitoUsuario.php` L109 (`uoIdsProtegidos`: RN-17 da el ámbito ampliado a `intervencion`) · `CentroDeUsuario.php` L144 (`centrosSupervisables`).

En Fase 1, todas las de `adm_sistema` llaman a **un** método (`AmbitoGestionUsuarios::esGlobal()` o uno nuevo en `AmbitoUsuario`) en lugar de `hasRole('adm_sistema')`. `AmbitoUsuario` L109 y `CentroDeUsuario` L144 se quedan como están (son el punto único de su regla) y entran en la lista de excepciones del test. Ninguna se elimina.

### P — Rol dentro de una policy (no se toca aquí, salvo la A3)

`vida/app/Policies/CiudadanoPolicy.php` L122, L146, L201, L266 (`supervision` solo lectura, `otroRolConcede`) · `vida/Modules/Usuarios/app/Policies/HistoriaSocialPolicy.php` L115, L119, L134, L162 · `vida/Modules/Centro/app/Policies/InscripcionSesionPolicy.php` L58. Ya están en una policy. Pasarlas a permisos es parte de BACKLOG B (por ejemplo «`CiudadanoPolicy::create()` y `delete()` bloquean a todo usuario con `supervision`…»). Quedan fuera de esta tarea.

### C — No es autorización (no se toca)

- **Destinatarios de avisos:** `AvisosCitas` L134; `AlertaService` L265, L356; `AvisoContrasenaOlvidada` L93, L96, L101; `AvisoDireccionSalida` L35–L48 (sigue a D-1).
- **Elegibilidad del destinatario, no del actor:** `AsignacionProfesional::exigirIntervencion()` L120 y `PoolReferenciaService` L87–L89 (solo puede ser referencia quien tiene `intervencion` y un cargo con `puede_ser_referencia`); `SolicitudPrestacionPage::tramitadores()` L253.
- **Gestión de roles:** `AsignacionRolesService` L50, L78, L82, L149; `ReconciliarRoles` L57; `TieneRoles` L40; `CargoRolSugerido` L75; `ConfiguracionRol` L79; `UsuarioRol` L92; `CargoResource` L94, L96; `UsuarioResource` L116, L150; `EditUsuario` L107 (RN-03 bis); `RolResource` L34; `ComparadorPermisosSeeder` L29; `User::booted()` L127–L131.
- **Presentación:** `User::layoutOperativo()` L177, L181 (solo cambia el título de la barra, R4.2); `ContextoMensajeService` L170 (qué URL enlaza; si se toca, que use `can('supervision.panel')` como `RegistroMenu` L137).
- **Mensajes de error:** `ResolucionRolesService` L168, L169.
- **Infraestructura:** `EnsureTieneRol` L31 (redirige a «sin rol» a quien no tiene ninguno).
- **Seeders y `config/permission.php`.**

### B — Legítimo (referencia, para no tocarlo)

Rutas con `permission:`/`can:` (`Modules/Prestaciones/routes/web.php` L23, `Supervision` L29/L35, `Ciudadania` L21/L24, `Documentos` L43, `Intervencion` L33/L37/L38/L42/L50/L63/L65, `Agenda` L24/L62); `CentroResource` L471, L484 (`can('create'|'update')`); `HorarioCentroResource` L328 (`can('gestionarCalendario')`); `CierreCalendarioService` L41, L87 y `ExclusionCatalogoService` L98 (`Gate::authorize`); `CentroService` L108; `RegistroMenu`/`Superficie` (permisos). Además, todas las mitades de UO de las filas A1: `adscritoA`, `supervisa`, `uoSubtreeIds`, `AmbitoGestionUsuarios::*EnAmbito`.

### Tests que hoy reflejan el patrón

- **Director:** `Modules/Centro/tests/Feature/TipoCentro/PermisosTest.php` (TF-TCE-32) y `PersonasProtegidasTest.php` (TF-TCE-49 a 54), sobre el helper `directora()`. Con D-1 cambian TF-TCE-50 («solo la directora concede»), TF-TCE-51 y TF-TCE-54 («el aviso va a la directora»).
- **Asignación de rol como preparación** (C, se quedan): la mayoría de los 107 usos de `assignRole`/`hasRole` en tests.
- `Modules/Intervencion/tests/Feature/Asignacion/ReferenciaSoloIntervencionTest.php` comprueba `hasRole` como resultado de RN-03 bis (C, se queda).

## Qué NO hacer

- **No cambiar quién puede hacer qué.** Ni para un rol ni para un usuario con varios roles. Si una sustitución no es exactamente equivalente, para y abre una `DS-…`.
- **No quitar comprobaciones de UO ni de ámbito** (`adscritoA`, `supervisa`, `uoSubtreeIds`, `AmbitoGestionUsuarios`, `AmbitoUsuario`, scopes). Se mueven con la regla, dentro de la policy.
- **No disfrazar roles de permisos:** nada de `can('supervision.panel')` para decir «es supervisión» fuera del panel, ni `can('configuracion.acceder')` para algo que no es configuración (por eso la destrucción de documentos y la anulación de informes esperan a D-0).
- **No reutilizar un método de policy con otra regla** (`InformePolicy::anular` es «el autor»). Si el método existe y la regla es la misma, se reutiliza; si no, uno nuevo con nombre propio.
- **No crear permisos ni asignarlos a roles en Fase 1.** Ni migración, ni `RolesSeeder`, ni Filament.
- **No aplicar D-1 a D-5 sin respuesta.**
- **No tocar** `CLAUDE.md` ni `docs/` (el gancho lo impide). Lo que tenga que ir allí va a `propuestas-docs.md`.
- **No añadir entradas a `vida/phpstan-baseline/`** ni regenerarlo. Pint y PHPStan del CI tienen que quedar en verde.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. No añadir `.claude/hooks/__pycache__/`.

## Paso 0 — Comprobar antes de tocar nada

1. `git pull origin master` y los pasos de `CLAUDE.md` §1. Comprueba que las líneas del inventario siguen donde dice. Si alguna se ha movido, sigue por el contenido; si ha cambiado la lógica, para.
2. **Las equivalencias dependen de que la BD tenga los permisos del seeder.** Los permisos de un rol se pueden editar en Filament (`RolResource`). Ejecuta `cd vida && php artisan permisos:comparar-seeder` (local y staging). Si sale alguna diferencia en un permiso de la tabla A1-a (`configuracion.acceder`, `centro.gestionar`, `usuario.*`, `trazabilidad.consultar`, `supervision.panel`, `solicitud.ver`, `solicitud.tramitar`), **para** y abre una `DS-…` con la salida literal.
3. Solo si D-1 está contestada que sí: consulta de **solo lectura** en staging (`php artisan tinker`), sin escribir nada:
   - cada `DirectorCentro` vigente con su usuario, sus roles y si está adscrito ahora a la UO del centro;
   - por cada centro, los usuarios con `supervision` adscritos ahora a su UO que no son el director.

   Copia el resultado en la `DS-…` de D-1 (quién gana y quién pierde con nombre de usuario, sin datos de ciudadanos). Si alguien pierde acceso, para hasta que Francisco lo confirme.

## Fase 1 — Todo a las policies sin cambiar el acceso

1. **Test de arquitectura primero** (`vida/tests/Feature/Arquitectura/AutorizacionFueraDePoliciesTest.php`, TF-AUT-01). Recorre `app/`, `Modules/*/app/`, `Modules/*/resources/views/`, `resources/views/` y `Modules/*/routes/`, **excepto** `*/Policies/*`, buscando `hasRole(`, `hasAnyRole(`, `hasAllRoles(`, `hasExactRoles(`, `@role`, `@hasrole`, `@unlessrole`, `'role:`, `esDirigidoPor(`, `dirigidosPor(` y `directorActivo(`. Lleva una lista de excepciones `fichero => número de apariciones` que **solo puede bajar**: falla si aparece una nueva o si sube un número, y avisa si sobra una excepción. Al empezar, la lista es el inventario A + C de arriba. Al terminar la Fase 1, solo quedan las C, las A2 que se quedan como punto único (`AmbitoUsuario` L109, `CentroDeUsuario` L144 y L208, `AmbitoGestionUsuarios` L33), `User::accedeAlBackoffice()`, las dos rutas `role:intervencion` y los soportes de director de `Centro.php`. Al lado de cada excepción, un comentario con la decisión que la quitará (D-0…D-5) o «C: no es autorización».
2. **A1-a** (tabla de arriba): sustituye cada línea por su permiso. En los recursos de Filament, mantén la forma `auth()->user()?->can('…') ?? false`.
3. **Policies nuevas y métodos nuevos** (A1-b): crea los métodos en la policy natural del modelo. Si no hay (`UserPolicy`, `ProfesionalPolicy`, `UsuarioRolPolicy`, `DerivacionPolicy`, `AlertaPolicy`, `PropuestaEliminacionPolicy`, `AccesoProtegidoPolicy`), créala en el módulo del modelo y regístrala con `Gate::policy` en su ServiceProvider, como las demás.
   **Aviso Filament:** si un modelo con recurso de Filament estrena policy, Filament empieza a preguntarle por `viewAny`, `view`, `create`, `update`, `delete`, `deleteAny`, `restore`, `forceDelete`… donde el recurso no sobrescribe el `can*`. Sin policy, todo eso se permitía. Para `User` y `Profesional`, sobrescribe en el recurso los `can*` que falten o implementa esos métodos con la regla actual. Si cualquier test de Filament cambia de resultado, para.
   Cada método conserva **exactamente** la lógica de hoy, con la UO incluida. Donde siga un rol, `// Pendiente D-0 (DS-…): sustituir por permiso`. Los sitios llaman a la policy (`Gate::forUser($actor)->authorize('…', $modelo)` en servicios, `$this->authorize` o `Gate::authorize` en Livewire, `@can` o un `#[Computed]` en las vistas). En las páginas que hoy auditan el intento (`denegarCiudadano`), se mantiene la auditoría: se pregunta a la policy y, si deniega, se llama igual que ahora.
4. **El Director (A3)**: sin D-1, solo se concentra. `ResolucionAccesoProtegido::puedeResolver()` delega en `AccesoProtegidoPolicy::resolver(User, AccesoProtegido)` (misma regla: no la suya, y está en `resolutores()`). `HorarioCentroResource::canViewAny()`, `getEloquentQuery()` y `centrosGestionables()` usan métodos de `CentroPolicy` (`gestionarAlgunCalendario(User)` y un `scope` o consulta expuesta por la policy) en lugar de `Centro::dirigidosPor()`. Así, toda la regla del director queda en `CentroPolicy` y `AccesoProtegidoPolicy`.
5. **A2**: todas las `hasRole('adm_sistema')` de ámbito pasan a `app(AmbitoGestionUsuarios::class)->esGlobal($usuario)` (o un único método nuevo en `AmbitoUsuario`, sin duplicar).
6. **CabeceraPersona y la vista de atención:** que la cabecera y la ficha usen el mismo método (`CiudadanoPolicy::abrirFicha`) y los mismos `abrirPantalla` para HS y plan. Que `atenciones-persona.blade.php` no tenga ninguna llamada a `auth()->user()->has…`.

## Fase 2 — Solo con las decisiones contestadas

- **D-0 aprobada:** una migración (como `2026_11_24_100002_permisos_de_superficie_y_supervision_r2.php`: crea los permisos, los asigna a los roles de la tabla y se puede revertir) y la misma asignación en `RolesSeeder::ROLES`. Después, en cada policy, el rol se cambia por su permiso y desaparece el comentario `Pendiente D-0`. `php artisan permisos:comparar-seeder` sin diferencias. Las excepciones del test de arquitectura bajan.
- **D-1 aprobada:**
  - `CentroPolicy::view` quita `esDirigidoPor`.
  - `CentroPolicy::update` (y con él `gestionarCalendario` y `excluirCatalogo`) pasa a `administra($u) || (permiso de D-0 && CentroDeUsuario::adscritoA($u, $centro))`.
  - `AccesoProtegidoPolicy::resolver` y `ResolucionAccesoProtegido::resolutores()` pasan a «usuarios con `colectivo_protegido.aprobar_acceso` adscritos ahora a la UO del centro de la historia, menos el solicitante y el afectado»; el mismo conjunto recibe el aviso (L80).
  - `AvisoDireccionSalida` sigue la misma regla.
  - `HorarioCentroResource` filtra por los centros en los que el usuario es supervisión adscrita.
  - `Centro::esDirigidoPor()`/`scopeDirigidosPor()` dejan de usarse para autorizar (el nombramiento se sigue mostrando y guardando).
  - Cambia el mensaje de `comprobar()` L253.
  - `CAMPOS_DEL_DIRECTOR` puede quedarse con su nombre: limita lo que edita quien no es administrador. Si se renombra, en commit aparte.
- **D-2 / D-3 / D-4 / D-5 aprobadas:** se cambia la policy correspondiente y, en D-3, las dos rutas `role:intervencion` pasan al permiso decidido. La excepción del test baja a la vez.

## Tests

En un fichero nuevo por bloque, con nombres TF-AUT-NN. Cada uno con su caso negativo: el test tiene que fallar si se quita la restricción.

**Fase 1**

- TF-AUT-01: el test de arquitectura del paso 1.
- TF-AUT-02 — Ficha y cabecera dan lo mismo: un usuario de cada rol (`intervencion`, `tramitacion`, `consulta_basica`, `supervision`, `consulta_profesional` con encargo y sin él, `adm_usuarios` solo, `adm_sistema` solo) abre `/persona/{id}` y la ficha, y el resultado (200/403) es el mismo en las dos pantallas e igual al de hoy. El 403 deja la auditoría de `denegarCiudadano`.
- TF-AUT-03 — Reactivar y desactivar: lo hace la supervisión con ámbito sobre una adscripción cerrada al desactivar; no lo hace la de otra UO; sí `adm_usuarios` de la UO y `adm_sistema`; nunca uno mismo. Mismo resultado desde `EquipoPage`, `ReactivarAction` y el servicio (un 403 en los tres, no en uno solo).
- TF-AUT-04 — Cambio de referencia y casos del profesional: la supervisión adscrita al centro, sí; la supervisión de la UO superior (el centro solo en su ámbito), no; `intervencion` del centro, no.
- TF-AUT-05 — Backoffice A1-a: para cada recurso cambiado, `adm_sistema`/`adm_usuarios`/`supervision`/`intervencion` ven, crean y editan lo mismo que hoy (200/403 en las páginas de Filament), y `adm_usuarios` solo dentro de su ámbito.
- TF-AUT-06 — Atención: el selector de tipo se muestra o se oculta igual que hoy, también a un usuario con `intervencion` + `consulta_basica` (hoy oculto).
- TF-AUT-07 — Director en Fase 1: TF-TCE-32 y TF-TCE-49 a 54 pasan **sin tocarlos**. Un test de caracterización fija el comportamiento actual: un usuario nombrado `DirectorCentro` del CSS Norte, con `supervision` pero adscrito a **otra** UO, hoy edita el CSS Norte y resuelve sus accesos. Así queda documentado lo que cambia con D-1.

**Fase 2, D-1** (sustituye la caracterización de TF-AUT-07)

- TF-AUT-10: un usuario **nombrado** director del CSS Norte cuya supervisión está adscrita a **otra** UO **no** edita el CSS Norte, no gestiona su horario ni sus cierres y no resuelve los accesos protegidos de sus personas: sigue el rol + UO, no la etiqueta.
- TF-AUT-11: un usuario **sin** nombramiento, con `supervision` adscrita a la UO del CSS Norte, **sí** edita los campos de §9 y resuelve. Con director nombrado, resuelven los dos supervisores adscritos y el aviso llega a ambos.
- TF-AUT-12: la directora del helper (`supervision` en su UO) sigue pudiendo. Pero si se le quita `supervision`, pierde el acceso aunque siga nombrada. Es el negativo: falla si se vuelve a mirar `DirectorCentro`.
- TF-AUT-13: la supervisión de una UO superior (el centro está en su ámbito solo por descendencia) **no** edita ni resuelve, aunque vea el centro (`CentroPolicy::view`).
- Se adaptan TF-TCE-50, 51 y 54 a la regla nueva. El helper `directora()` deja de ser la única forma de dar autoridad: se añade un helper `supervisionDelCentro()`.

**Regresión** (máximo 15 ficheros por ejecución, en el orden indicado; no se amplía con `grep`):

- Bloque A1-a: `tests/Feature/FilamentPanelAccessTest.php`, `tests/Feature/BackofficeAmbitoTest.php`, `Modules/Usuarios/tests/Feature/RolesBackofficeTest.php`, `Modules/Usuarios/tests/Feature/BackofficeRolesSupervisionTest.php`, `tests/Feature/Auditoria/AuditResourceTest.php`, `Modules/Agenda/tests/Feature/HorarioCentroTest.php`, `Modules/Centro/tests/Feature/TipoCentro/HorarioCalendarioTest.php`, `Modules/Centro/tests/Feature/TipoCentro/DesactivarDesdeAdministracionTest.php`, `Modules/Prestaciones/tests/Feature/Solicitudes/PermisosSolicitudTest.php`, `Modules/Mensajes/tests/Feature/ControlAlertasSupervisorTest.php`, `Modules/Ciudadania/tests/Feature/Livewire/AltaCiudadanoTest.php`, `Modules/Intervencion/tests/Feature/Usabilidad/AuditoriaAccesosTest.php`, `Modules/Supervision/tests/Feature/Livewire/DetalleAccesoSupervisionTest.php` y los ficheros TF-AUT nuevos.
- Bloque A1-b (1/2): `Modules/Ciudadania/tests/Feature/Cabecera/CabeceraPersonaTest.php`, `Modules/Ciudadania/tests/Feature/ConsultaBasica/FichaPorRolTest.php`, `Modules/Ciudadania/tests/Feature/ConsultaBasica/PermisosConsultaBasicaTest.php`, `Modules/Usuarios/tests/Feature/ReactivarUsuarioTest.php`, `Modules/Centro/tests/Feature/TipoCentro/BajasProfesionalesTest.php`, `Modules/Supervision/tests/Feature/Livewire/CasosProfesionalTest.php`, `Modules/Intervencion/tests/Feature/Circuito/CambioReferenciaTest.php`, `Modules/Intervencion/tests/Feature/Asignacion/AsignacionReferenciaTest.php`, `Modules/Intervencion/tests/Feature/Circuito/DerivacionTest.php`, `Modules/Atencion/tests/Feature/RegistroAtencionTest.php`.
- Bloque A1-b (2/2) y director: `Modules/Mensajes/tests/Feature/AlertaServiceTest.php`, `Modules/Usuarios/tests/Feature/ResolucionRolesTest.php`, `Modules/Usuarios/tests/Feature/ResolverRolFilamentTest.php`, `Modules/Centro/tests/Feature/TipoCentro/PermisosTest.php`, `Modules/Centro/tests/Feature/TipoCentro/PersonasProtegidasTest.php`, `Modules/Centro/tests/Feature/Asignacion/AsignacionCentroTest.php`, `Modules/Agenda/tests/Feature/Supervisor/UIAgendaSupervisorTest.php`, `Modules/Agenda/tests/Feature/CuadranteMesTest.php`, `Modules/Documentos/tests/Feature/RetencionDestruccionTest.php`, `Modules/Documentos/tests/Feature/Informes/PermisosInformeTest.php`.

Después del push, si se ha tocado código transversal (las policies nuevas lo son), `gh workflow run nightly-tests.yml`.

## Comprobaciones (no son tests PHPUnit)

- `CI-01`: `rg -n "hasRole\(|hasAnyRole\(|'role:|esDirigidoPor\(|dirigidosPor\(" vida/app vida/Modules --glob '!**/Policies/**' --glob '!**/tests/**' --glob '!**/database/**'` solo devuelve lo que está en la lista de excepciones de TF-AUT-01.
- `CI-02`: ninguna vista Blade llama a `auth()->user()->has…`.
- `CI-03`: `php artisan permisos:comparar-seeder` sin diferencias, antes y después.
- `CI-04`: el diff no toca migraciones de permisos ni `RolesSeeder` en Fase 1, ni `CLAUDE.md`, ni `docs/`, ni `vida/phpstan-baseline/` (salvo entradas retiradas).
- `CI-05`: «Calidad de código» (Pint + PHPStan) en verde sobre el commit (`gh run list --workflow quality.yml --limit 1`).
- `CI-06`: cada `DS-…` abierta está en `decisiones-sesion.md` con la pregunta literal, y las no contestadas están en el BACKLOG.

## Al terminar

Commits (uno por tarea del CHANGELOG, conventional commits):

- `refactor(permisos): backoffice y rutas por permisos existentes en lugar de roles`
- `refactor(permisos): comprobaciones de rol de servicios, Livewire y vistas a las policies`
- `test(permisos): test de arquitectura sin roles ni puesto fuera de las policies`
- Fase 2, cada decisión aparte. Por ejemplo `feat(centro): la supervisión adscrita sustituye al director como autoridad del centro (D-1)` o `feat(permisos): permisos de supervisión y backoffice en lugar de roles (D-0)`.

**CHANGELOG-122026.md:** qué sitios pasaron a permiso existente, qué policies y métodos se crearon, qué excepciones quedan en TF-AUT-01 y por qué, las `DS-…` y `PD-…` abiertas.
**SESSION.md:** estado de Fase 1 y Fase 2, las decisiones pendientes y el run de «Calidad de código».
**BACKLOG.md:** sustituir las líneas de BACKLOG B L75–L76 por la entrada del apéndice B (sin borrar las preguntas de B que siguen abiertas) y apuntar cada decisión no contestada.

## Apéndice A — Propuestas para `propuestas-docs.md` (no las apliques)

**PD-A — `CLAUDE.md` §2, nueva subsección «Autorización»:**

```markdown
- **Fichero y sección:** `CLAUDE.md` § 2 «Convenciones de código», subsección nueva «Autorización» (después de «Tests»)
- **Texto actual (literal):** (no existe)
- **Texto propuesto:**
  ### Autorización
  - Quién puede hacer qué se decide en un método de policy, con los permisos del rol (`$user->can('permiso')`) y,
    cuando la acción es sobre una UO o un centro, con el ámbito (`AmbitoUsuario`, `CentroDeUsuario::adscritoA()`,
    `supervisa()`, `AmbitoGestionUsuarios`). Livewire, servicios, vistas, recursos de Filament y rutas llaman a la
    policy (`Gate::authorize`, `$this->authorize`, `@can`, `can:`) o usan `permission:` si no hay modelo.
  - Prohibido fuera de `*/Policies/*`: `hasRole`, `hasAnyRole`, `hasAllRoles`, `hasExactRoles`, `@role`, `role:` en
    rutas, comparar nombres de rol, y decidir por cargo, nombramiento (`DirectorCentro`) u otros datos del usuario.
    Tampoco un permiso como disfraz de un rol. Lo vigila `tests/Feature/Arquitectura/AutorizacionFueraDePoliciesTest.php`,
    cuya lista de excepciones solo puede bajar.
  - Un permiso nuevo o un cambio de los permisos de un rol es una decisión de producto: se pregunta (`DS-…`).
- **Motivo:** la lista de roles «que pueden leer a una persona» se copió de la ficha a la cabecera (`59bd48ab`) y el
  rol se coló en una vista (`bb86f8c8`); el 2026-12-01 apareció además autorización por puesto («Director»). El
  inventario del 2026-12-01 encontró 118 comprobaciones fuera de las policies.
```

**PD-B — Solo si D-1 es «sí»: `docs/modulo-tipo-centro.md` RN-18 (L73) y §9 (L236–L251), `docs/modulo-usuarios-permisos.md` L84 y L348.** Copia el texto actual literal de cada párrafo. Como texto propuesto:

- donde dice «director vigente del centro (`DirectorCentro`)», «el rol `supervision` con adscripción directa vigente a la UO del centro (con el permiso `colectivo_protegido.aprobar_acceso` para RN-18)»;
- en §9, la columna «Director del centro» pasa a «Supervisión del centro (adscrita a su UO)»;
- se añade: «El nombramiento de director es un dato informativo del centro: no da permisos».

**PD-C — `docs/principios-vida360.md` §3.3, una frase al final del segundo párrafo:** «Tampoco el cargo ni el nombramiento (por ejemplo, director de centro) autorizan nada: autoriza el rol, con sus permisos, en la UO donde el usuario está adscrito».

## Apéndice B — Entrada de `BACKLOG.md` (se añade al subir esta instrucción)

En § B «Cierre del modelo de permisos», sustituyendo las dos líneas de «Trabajo asociado» (L75–L76):

```markdown
- **Autorización solo en policies** (2026-12-01) · transversal. 118 comprobaciones fuera de las policies (100 por rol, 11 de ámbito por rol, 7 por el nombramiento de director). Fase 1 (sin cambio de acceso): todo a policies y test de arquitectura con excepciones que solo bajan. Fase 2: permisos nuevos (D-0) y decisiones que cambian el acceso (D-1 director → supervisión adscrita, D-2 ficha y `adm_sistema`, D-3 rutas `role:intervencion`, D-4 tipo de atención y `consulta_basica`, D-5 semana tipo sin ámbito). Instrucciones: `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`.
```
