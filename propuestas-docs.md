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

<<<<<<< Updated upstream
<!-- Las propuestas nuevas se añaden debajo, de la más antigua a la más reciente. Las resueltas se borran (el historial está en git). -->
=======
<!-- Las propuestas nuevas se añaden debajo, de la más antigua a la más reciente. No se borran. -->

## PD-2026-12-01-01

- **Fecha y hora:** 2026-12-01 10:52 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-phpstan-ci-baseline.md` (CI «Calidad de código» en rojo desde `912c894c` por entradas del baseline sin casar)
- **Fichero y sección:** `CLAUDE.md` § «Análisis estático (PHPStan)»
- **Texto actual (literal):**
  - En local (1 CPU), analizar por módulo: `vendor/bin/phpstan analyse --memory-limit=750M --no-progress Modules/X`.
    Los `trait.unused` que salgan así son del análisis parcial (el trait se usa en otro módulo) y no aparecen en el CI.
- **Texto propuesto:**
  - En local (1 CPU), analizar por módulo: `vendor/bin/phpstan analyse --memory-limit=750M --no-progress Modules/X`.
    Los `trait.unused` que salgan así son del análisis parcial (el trait se usa en otro módulo) y no aparecen en el CI.
    El análisis por rutas **no** informa de las entradas del baseline que sobran.
  - Tras un refactor que borra o mueve métodos o código con entradas en el baseline, se pasa PHPStan sin rutas
    antes del push (`composer analyse-ci`, o en serie con `--debug` si el paralelo no termina) y se retiran las
    entradas que salgan como «was not matched in reported errors».
  - El estado de PHPStan que se escribe en SESSION y CHANGELOG es el de `gh run list --workflow quality.yml --limit 1`
    (SHA e id del run), no el de una ejecución local por rutas. Una tarea no se da por cerrada con ese run en rojo.
- **Motivo:** de `912c894c` a `3384d6a2` (13 pushes, 30 nov y 1 dic) «Calidad de código» estuvo en rojo por dos entradas de `vida/phpstan-baseline/intervencion.neon` que ya no casaban (`CiudadanoPage::relacionesAgrupadas()`, movido a `RelacionesPersona`, y un `nullsafe.neverNull` de `CiudadanoPage.php`). SESSION decía «PHPStan limpio» porque se analizaba por módulo, y con rutas PHPStan no informa de las entradas sin casar (`reportUnmatchedIgnoredErrors: true`, `vida/phpstan.neon` L30).
- **Estado:** aceptada (aplicada en `41be8ca0`, 2026-12-03: `CLAUDE.md` § «Análisis estático (PHPStan)»)

## PD-2026-12-01-02

- **Fecha y hora:** 2026-12-01 13:57 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md` (apéndice A, PD-A)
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
- **Motivo:** la lista de roles «que pueden leer a una persona» se copió de la ficha a la cabecera (`59bd48ab`) y el rol se coló en una vista (`bb86f8c8`); el 2026-12-01 apareció además autorización por puesto («Director»). El inventario del 2026-12-01 encontró 118 comprobaciones fuera de las policies. La Fase 1 de la instrucción (1 dic) ya las concentra en policies y deja el test de arquitectura en verde.
- **Estado:** aceptada (aplicada en `41be8ca0`, 2026-12-03: `CLAUDE.md` § 2, subsección «Autorización»)

## PD-2026-12-01-03

- **Fecha y hora:** 2026-12-01 13:57 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md` (apéndice A, PD-C)
- **Fichero y sección:** `docs/principios-vida360.md` § 3.3 «Separación de dimensiones en permisos», final del segundo párrafo
- **Texto actual (literal):** «**Los roles se asignan individualmente, por lo que la persona debe hacer en su servicio.** No se deducen de su cargo ni de su titulación: una abogada puede tener rol `intervencion` en un CIAM y `consulta_profesional` en el Servicio de Orientación Jurídica; una directora de centro tiene `supervision` y, si interviene con casos, también `intervencion`. El cargo puede servir para *sugerir* roles en el alta, nunca para asignarlos.»
- **Texto propuesto:** el mismo párrafo, con esta frase al final: «Tampoco el cargo ni el nombramiento (por ejemplo, director de centro) autorizan nada: autoriza el rol, con sus permisos, en la UO donde el usuario está adscrito».
- **Motivo:** `CentroPolicy::update`/`view`, `HorarioCentroResource` y `AccesoProtegidoPolicy` deciden hoy por el nombramiento `DirectorCentro` (TF-AUT-07 lo caracteriza). El principio dice que el rol no se deduce del cargo, pero no dice que el nombramiento no autorice. Ligada a D-1 (`DS-2026-12-01-09`).
- **Estado:** aceptada (aplicada en `3db86119`, 2026-12-03: `docs/principios-vida360.md` §3.3)

## PD-2026-12-01-04

- **Fecha y hora:** 2026-12-01 17:16 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`, Fase 2, D-1 (`DS-2026-12-01-09`, respuesta: «sí, adscrita directamente a la UO del centro»; apéndice A, PD-B)
- **Fichero y sección:** `docs/modulo-tipo-centro.md` RN-18 (L73), L190, §9 (L238–L249) y tabla de decisiones (L310); `docs/modulo-usuarios-permisos.md` L84 y L348
- **Texto actual (literal):**
  - `modulo-tipo-centro.md` L73: «**RN-18 — Concede el director del centro.** Las solicitudes de acceso a una persona protegida, con motivo obligatorio, las resuelve el **director vigente del centro** de su Historia Social (`DirectorCentro`). Si el centro no tiene director registrado, las resuelve quien tenga rol `supervision` adscrito directamente a la UO del centro. Nadie resuelve su propia solicitud. El acceso concedido tiene fecha de caducidad y queda auditado (`acceso_restringido`).»
  - `modulo-tipo-centro.md` L190: «Con el indicador de RN-08 activo, el director del centro puede excluir prestaciones, tipos de plan o fichas del catálogo de su tipo. […]»
  - `modulo-tipo-centro.md` §9, cabecera de la tabla: «| Acción | Administrador del sistema | Director del centro |», y L249: «El director solo ve y edita su centro. Las propiedades "solo tipo" no son editables desde el centro por nadie: se cambian en el tipo. Las restricciones se aplican en el servidor, no solo ocultando campos.»
  - `modulo-tipo-centro.md` L310: «… las UO superiores necesitan acceso concedido por el director del centro (RN-17 a RN-19). …»
  - `modulo-usuarios-permisos.md` L84: «… el resto necesita un acceso concedido por el director del centro (o, sin director, por la supervisión adscrita al centro). Ver §3.»
  - `modulo-usuarios-permisos.md` L348: «3. El sistema avisa al **resolutor del centro de la historia** (RN-18 de `docs/modulo-tipo-centro.md`, desde el 13 nov 2026): el director vigente del centro o, si no hay, la supervisión adscrita a la UO del centro. Nadie resuelve una solicitud propia.»
- **Texto propuesto:**
  - RN-18: «**RN-18 — Concede la supervisión del centro.** Las solicitudes de acceso a una persona protegida, con motivo obligatorio, las resuelve quien tiene el permiso `colectivo_protegido.aprobar_acceso` (rol `supervision`) con **adscripción directa vigente a la UO del centro** de su Historia Social; si hay varios, cualquiera de ellos, y el aviso llega a todos. La supervisión de una UO superior, que tiene el centro en su ámbito solo por descendencia, no resuelve. El nombramiento de director (`DirectorCentro`) no da permisos. Nadie resuelve su propia solicitud. El acceso concedido tiene fecha de caducidad y queda auditado (`acceso_restringido`).»
  - L190: «director del centro» → «la supervisión adscrita a la UO del centro (permiso `centro.configurar`)».
  - §9: la columna «Director del centro» pasa a «Supervisión del centro (adscrita a su UO, permiso `centro.configurar`)»; L249: «La supervisión del centro solo ve y edita su centro. […]», y se añade: «El nombramiento de director es un dato informativo del centro: no da permisos.»
  - L310: «… concedido por la supervisión adscrita al centro (RN-17 a RN-19; desde el 1 dic 2026, D-1, no por el nombramiento de director). …»
  - `modulo-usuarios-permisos.md` L84: «… el resto necesita un acceso concedido por la supervisión adscrita al centro (RN-18). Ver §3.»
  - `modulo-usuarios-permisos.md` L348: «… (RN-18 de `docs/modulo-tipo-centro.md`, desde el 1 dic 2026): la supervisión con adscripción directa a la UO del centro, toda ella. Nadie resuelve una solicitud propia.»
- **Motivo:** D-1 aplicada el 1 dic 2026 (`CentroPolicy::update`/`configura`, `AccesoProtegidoPolicy::resolutores`, `AvisoDireccionSalida`; TF-AUT-10 a 13). En la BD compartida no había ningún director vigente: nadie perdió acceso.
- **Estado:** aceptada (aplicada en `3db86119` para `modulo-usuarios-permisos.md` y en `994c7d80` para `modulo-tipo-centro.md`, 2026-12-03; D-1, `DS-2026-12-01-09`)

## PD-2026-12-01-05

- **Fecha y hora:** 2026-12-01 17:16 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`, Fase 2 (D-0 a D-3, `DS-2026-12-01-09` a `12`)
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md` §4.4 «Estrategia de permisos: mixta», después del bloque de las fichas de la persona (antes de «`RolesSeeder` es **aditivo**…»)
- **Texto actual (literal):** (no existe)
- **Texto propuesto:**
  Permisos de la autorización solo en policies (1 dic 2026, `DS-2026-12-01-09` a `14`). Sustituyen a las comprobaciones por nombre de rol, con los mismos roles que antes (D-0), salvo los tres últimos, que cambian el acceso. En una BD ya sembrada los añade la migración `2026_12_01_100001`:

  ```
  backoffice.acceder                   # panel de administración: adm_sistema, supervision, adm_usuarios
  backoffice.documentos_ver            # listados de documentos e informes del backoffice: adm_sistema, supervision
  backoffice.estado_ver                # widgets de estado y actividad de catálogos: adm_sistema, adm_usuarios
  informes.plantillas_gestionar        # plantillas, estilos y parámetros de informe: adm_sistema, supervision
  red.ver                              # redes de centros: adm_sistema, supervision
  alertas.log_ver                      # registro de alertas: adm_sistema, supervision
  agenda.tipos_slot_gestionar          # tipos de slot: adm_sistema, supervision
  agenda.cuadrante_gestionar           # semana tipo y cuadrante (con el ámbito del centro): adm_sistema, supervision
  referencia.cambiar                   # cambio de referencia y casos del profesional (adscripción directa): supervision
  asignacion_centro.resolver           # bandeja de asignación de centro: supervision
  derivacion.supervisar                # resolver y anular derivaciones (adscripción directa): supervision
  mensajes.aviso_uo                    # avisos de supervisor a su UO: supervision
  usuario.desactivar_equipo            # desactivar y reactivar a su equipo (ámbito): supervision
  rol.aprobar                          # resolver asignaciones de rol (ámbito): supervision
  solicitud.anular_supervision         # anular solicitudes de prestación que ve: supervision
  ciudadano.alta_sin_padron_protegida  # alta sin padrón de PSH y VVG: intervencion, supervision
  documento.resolver_destruccion       # propuestas de destrucción de documentos: adm_sistema
  informe.anular_backoffice            # anular informes firmados desde el backoffice: adm_sistema
  ambito.global                        # ámbito sin límite de UO en la gestión: adm_sistema
  centro.supervisar                    # supervisar los centros de su ámbito (D1.8): supervision
  centro.configurar                    # D-1: editar su centro (§9 de modulo-tipo-centro) con adscripción directa: supervision
  ciudadano.abrir_ficha                # D-2: abrir la ficha y la cabecera de la persona: intervencion, tramitacion, consulta_basica, supervision (no adm_sistema)
  historia.acceder                     # D-3: pantallas de Historia Social, plan, informes y documentos: intervencion (no adm_sistema)
  ```

  `adm_sistema` conserva `historia.abrir`, `historia.leer` y `ciudadano.leer` (los usan los seeders), pero sin `ciudadano.abrir_ficha` ni `historia.acceder` no abre la ficha de una persona ni entra en su Historia Social por URL (TF-AUT-14 y 15).
- **Motivo:** documentar los permisos nuevos y sus roles, como se hizo con los de la fase 4 y los de las fichas de la persona. Respuesta del desarrollador sobre `historia.abrir` (1 dic): «adm_sistema debe tener historia.abrir para los seeders. Habría que asegurar que sólo funciona ahí, y que un adm_sistema no puede ir a una url de un ciudadano y acceder a su historia.»
- **Estado:** aceptada (aplicada en `3db86119`, 2026-12-03: `docs/modulo-usuarios-permisos.md` §4.4; permisos comprobados contra la migración `2026_12_01_100001`)

## PD-2026-12-01-06

- **Fecha y hora:** 2026-12-01 20:04 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, «Cierre», punto 2 (DS-2026-12-01-04: la documentación del cierre va como propuestas).
- **Fichero y sección:** `docs/modulo-agenda.md` §2.10 «EventoAgenda», al final de la sección
- **Texto actual (literal):** (no existe; se añade al final de §2.10)
- **Texto propuesto:**
  **Agenda dinamizadora (intervención comunitaria, 1 dic 2026).** Columnas nuevas en `eventos_agenda`: `categoria` (`interna` / `dinamizadora`, enum `CategoriaEvento`), `estado` (`programado` / `celebrado` / `cancelado`, `EstadoEvento`), `modalidad` (`centro` / `externa` / `en_linea`, `ModalidadEvento`), `ubicacion_externa` (obligatoria en la externa) y `desplazamiento_ida_min` / `desplazamiento_vuelta_min` (0 salvo en la externa). Los eventos anteriores quedan `interna` / `programado` / 0.
  - **Franja de bloqueo** (`franjaBloqueo()`): la hora del evento más el desplazamiento de ida antes y el de vuelta después. Los internos bloquean, como siempre, los slots que **empiezan** dentro de su hora; los dinamizadores, los que **se solapan** con la franja (DS-2026-12-01-16). Las citas afectadas se calculan con el mismo criterio y no se mueven.
  - **Liberación y recálculo:** `liberarProfesionales()`, `liberarTodo()` (al cancelar o borrar) y `recalcularBloqueo($franjaAnterior)` (al cambiar fecha, hora, modalidad o desplazamiento). Un slot sigue bloqueado si lo cubre otro evento no cancelado del mismo profesional. Un evento cancelado no bloquea ni cubre.
  - Un evento dinamizador no admite ciudadanos referenciados (pivote `EventoCiudadano`, RN-14 de comunitaria).
  - **Calendario:** la agenda dinamizadora lleva color e icono propios, el desplazamiento se pinta delante y detrás con la etiqueta «Desplazamiento» (entradas aparte, sin rayado: el sistema de diseño no admite degradados), hay filtro mostrar / ocultar / solo y total de horas del periodo (reunión y desplazamiento por separado). Los cancelados no se pintan. Los dinamizadores enlazan a su reunión o actividad del módulo y no se editan desde el formulario general.
- **Motivo:** pasos 1 y 1.3 de las instrucciones implementados el 1 dic 2026.
- **Estado:** aceptada con cambios (aplicada en `798de6e4`, 2026-12-03). Cambios: el bloqueo y la liberación ya no están en `EventoAgenda` sino en `BloqueoAgendaEventoService` (informe de calidad del 2 dic, tarea 3); se añade el párrafo de los topes de desplazamiento y duración; se corrigen las dos referencias a `EventoAgenda::agregarProfesionales()` de §2.10 y de la tabla de pruebas

## PD-2026-12-01-07

- **Fecha y hora:** 2026-12-01 20:04 (Europe/Madrid)
- **Tarea:** ídem (cierre de intervención comunitaria).
- **Fichero y sección:** `docs/modulo-tipo-centro.md` §2.1 (propiedades del tipo), §4 (herencia), §9 (gestión y permisos) y §10 (configuración)
- **Texto actual (literal):** (no existe; se añade una fila o párrafo en cada sección)
- **Texto propuesto:**
  - §2.1 y §4: «**Intervención comunitaria** — sobrescribible. Valor del tipo en `tipos_centro.intervencion_comunitaria` (`true` en `ciam`); personalización en `centros.intervencion_comunitaria` (null hereda). Valor efectivo: `ConfiguracionEfectivaCentro::intervencionComunitaria()` / `Centro::tieneComunitaria()`.»
  - §9: fila «Activar o desactivar la intervención comunitaria y sus desplazamientos por defecto | Sí | Sí, solo su centro (supervisión adscrita, `centro.configurar`)». La personaliza la supervisión del centro en **Supervisión → Configuración** (DS-2026-12-01-18); `adm_sistema`, en la ficha del centro de Filament.
  - §10: «Centro (solo centro): `desplazamiento_ida_defecto_min` y `desplazamiento_vuelta_defecto_min` (30 / 30).»
- **Motivo:** paso 2 de las instrucciones implementado el 1 dic 2026.
- **Estado:** aceptada con cambios (aplicada en `994c7d80`, 2026-12-03, junto con `PD-2026-12-02-01`). Cambio: los desplazamientos por defecto ya no son «solo centro» (§10) sino parámetros del tipo, heredables y personalizables (Q-6, `DS-2026-12-02-06`); la fila de §9 recoge activación y parámetros

## PD-2026-12-01-08

- **Fecha y hora:** 2026-12-01 20:04 (Europe/Madrid)
- **Tarea:** ídem.
- **Fichero y sección:** `docs/modulo-centros.md` §2 «Conceptos clave — Centros», al final
- **Texto actual (literal):** (no existe)
- **Texto propuesto:** «**Actividad e intervención comunitaria.** La `Actividad` del centro (con sesiones, aforo, inscripción, prescripción y prestación vinculada) y la **actividad comunitaria** (`Modules\Comunitaria`, `actividades_comunitarias`) son cosas distintas: la comunitaria no tiene participantes identificados, solo un recuento por sexo de cada sesión, y se organiza con espacios o entidades del territorio. El centro guarda además sus **desplazamientos por defecto** (ida y vuelta, 30 / 30) para las reuniones y sesiones comunitarias externas.»
- **Motivo:** cierre de intervención comunitaria.
- **Estado:** aceptada con cambios (aplicada en `798de6e4`, 2026-12-03). Cambio: el centro hereda del tipo los desplazamientos por defecto (ya no los «guarda» él)

## PD-2026-12-01-09

- **Fecha y hora:** 2026-12-01 20:04 (Europe/Madrid)
- **Tarea:** ídem.
- **Fichero y sección:** `docs/modulo-citas.md` §2.6 «Eventos de agenda que tratan sobre ciudadanos», al final
- **Texto actual (literal):** (no existe)
- **Texto propuesto:** «La **agenda dinamizadora** (intervención comunitaria) es un caso más de evento: sin compromiso con el ciudadano, con uno o varios profesionales convocados y **sin ciudadanos referenciados** (se rechaza en el modelo y en el servicio, RN-14 de `docs/modulo-intervencion-comunitaria.md`).»
- **Motivo:** cierre de intervención comunitaria.
- **Estado:** aceptada (aplicada en `798de6e4`, 2026-12-03: `docs/modulo-citas.md` §2.6)

## PD-2026-12-01-10

- **Fecha y hora:** 2026-12-01 20:04 (Europe/Madrid)
- **Tarea:** ídem.
- **Fichero y sección:** `docs/modulo-intervencion-comunitaria.md`, línea de estado (L4) y §6 «Permisos»
- **Texto actual (literal):** «**Estado:** diseño funcional v1 cerrado (1 diciembre 2026). Sin implementar.»
- **Texto propuesto:** «**Estado:** implementado el 1 dic 2026 (pasos 1 a 7; TF-COM-01 a 48). Desviaciones: el supervisor del centro es la supervisión adscrita directamente a su UO (DS-2026-12-01-15); los dinamizadores bloquean los slots que se solapan y los internos siguen como antes (DS-16); permisos `comunitaria.ver`, `directorio_editar`, `directorio_baja`, `gestionar` y `vinculos_administrar` (DS-17; `adm_sistema` gestiona vínculos de cualquier centro, no reuniones); la activación, en Supervisión → Configuración (DS-18); el desplazamiento se pinta como entradas «Desplazamiento» sin rayado; «Nueva reunión comunitaria» del calendario del centro lleva a la portada del módulo, desde donde se elige el espacio o la entidad.» En §6, añadir bajo la tabla los permisos de DS-17.
- **Motivo:** cierre de intervención comunitaria.
- **Estado:** aceptada con cambios (aplicada en `798de6e4`, 2026-12-03). Cambios: «TF-COM-01 a 52» (los 49 a 52 son los de `PD-2026-12-01-12`), «en el calendario del profesional» para el desplazamiento sin rayado (la agenda del centro lo pinta con trama), la mención de los parámetros del tipo de centro y «Última revisión» al 3 dic

## PD-2026-12-01-11

- **Fecha y hora:** 2026-12-01 20:04 (Europe/Madrid)
- **Tarea:** ídem.
- **Fichero y sección:** `CLAUDE.md` §6, tabla de ficheros de instrucciones, al final
- **Texto actual (literal):** (no existe la fila)
- **Texto propuesto:** «| `2026-12-intervencion-comunitaria-implementacion.md` / `-tests.md` | Intervención comunitaria: agenda dinamizadora en `EventoAgenda` (categoría, estado, modalidad, desplazamiento, franja con solape), activación heredable del tipo, módulo `Comunitaria` (directorio, vínculos, reuniones, actividades con recuento), permisos `comunitaria.*`, interfaz y datos «Prueba CIAM»; 48 tests (TF-COM-01 a 48). Hecha el 2026-12-01 |»
- **Motivo:** cierre de intervención comunitaria.
- **Estado:** aceptada (aplicada en `41be8ca0`, 2026-12-03: `CLAUDE.md` §6)

## PD-2026-12-01-12

- **Fecha y hora:** 2026-12-01 22:35 (Europe/Madrid)
- **Tarea:** contenido de las reuniones comunitarias (petición del desarrollador, `DS-2026-12-01-19`).
- **Fichero y sección:** `docs/modulo-intervencion-comunitaria.md` §2.5 «Reunión comunitaria» (tabla de atributos), §1 RN-12, §3.2, §3.3, §5 «Pantallas», §6 «Permisos», §9 «Modelo de datos» y §12 «Fuera de la v1»
- **Texto actual (literal):**
  - §2.5, última fila de la tabla: «| Notas y acuerdos | Al marcarla como celebrada (RN-12). Llevan el aviso de RN-14 |»
  - RN-12: «Quien la cierra registra las notas, los acuerdos y los contactos asistentes (reunión) o el recuento de asistentes (sesión).»
  - §3.2, paso 2: «Elige el espacio o la entidad, el tipo, la fecha y la hora, la modalidad y **uno o varios profesionales**.»
  - §3.3: «El supervisor o un profesional convocado la marca como **celebrada**, con notas, acuerdos y contactos asistentes (RN-12).»
  - §5, fila «Reunión»: «| Reunión | Alta y edición (supervisor); cierre con notas y acuerdos |»
  - §6, fila: «| Marcar celebrada / realizada; notas, acuerdos, contactos asistentes y recuento | Si está convocado (RN-12) | ✅ | — | — | — |»
  - §9, fila: «| `reuniones_comunitarias` | 1:1 con el evento: `vinculo_comunitario_id`, `notas`, `acuerdos`, cierre (quién y cuándo), cancelación |»
  - §12: (no existe la línea)
- **Texto propuesto:**
  - §2.5, antes de la fila «Notas y acuerdos», una fila nueva: «| Objetivos y orden del día | Texto libre. Se preparan al programarla y se cambian mientras está programada, con el permiso de cambiar la reunión. Llevan el aviso de RN-14 |»; y la fila «Notas y acuerdos» pasa a: «| Notas, acuerdos y acta | Texto libre, al marcarla como celebrada (RN-12). El acta es el registro de lo tratado; las notas, observaciones de quien la cierra. Llevan el aviso de RN-14 |»
  - RN-12: «Quien la cierra registra las notas, los acuerdos, el acta y los contactos asistentes (reunión) o el recuento de asistentes (sesión).»
  - §3.2, paso 2: «Elige el espacio o la entidad, el tipo, la fecha y la hora, la modalidad y **uno o varios profesionales**, y, si quiere, los objetivos y el orden del día.»
  - §3.3: «El supervisor o un profesional convocado la marca como **celebrada**, con notas, acuerdos, acta y contactos asistentes (RN-12).»
  - §5, fila «Reunión»: «| Reunión | Alta y edición con objetivos y orden del día (supervisor); cierre con notas, acuerdos y acta |»
  - §6, fila: «| Marcar celebrada / realizada; notas, acuerdos, acta, contactos asistentes y recuento | Si está convocado (RN-12) | ✅ | — | — | — |»
  - §9, fila: «| `reuniones_comunitarias` | 1:1 con el evento: `vinculo_comunitario_id`, `objetivos`, `orden_del_dia`, `notas`, `acuerdos`, `acta`, cierre (quién y cuándo), cancelación |»
  - §12, línea nueva: «- Adjuntar documentos a las reuniones (orden del día, acta firmada, materiales): con la custodia de documentos (`Modules\Documentos`).»
- **Motivo:** petición del desarrollador del 1 dic 2026 (`DS-2026-12-01-19`), ya implementada (TF-COM-49 a 52). El documento del módulo no recoge los tres campos nuevos ni el aplazamiento de los adjuntos.
- **Estado:** aceptada con cambios (aplicada en `798de6e4`, 2026-12-03). Cambio: se quita la frase que define el acta como «el registro de lo tratado» y las notas como «observaciones de quien la cierra» (Francisco pidió tres campos de texto libre, `DS-2026-12-01-19`, sin esa distinción). El momento de edición (objetivos y orden del día al programar y mientras está programada; acta al cerrar) es interpretación de Claude CLI registrada en la `DS` y **Francisco la confirmó el 2026-12-03 11:48** («D1 OK»)

## PD-2026-12-01-13

- **Fecha y hora:** 2026-12-01 23:12 (Europe/Madrid)
- **Tarea:** auxiliares del mundo «Prueba CIAM» sin `intervencion` y validación de roles de los mundos (`DS-2026-12-01-20`).
- **Fichero y sección:** `docs/instrucciones-cli/2026-09-demo-ciam-aditivo.md` §5.2 (tabla de personal) y `docs/instrucciones-cli/demo-worlds-cli.md` (validaciones del cargador, regla de `escenarios`)
- **Texto actual (literal):**
  - `2026-09-demo-ciam-aditivo.md` §5.2: «| Auxiliar de SS 1 | Auxiliar de servicios sociales | `intervencion` | `aux1.ciam@vida.local` | `aux1987` |» y «| Auxiliar de SS 2 | Auxiliar de servicios sociales | `intervencion` | `aux2.ciam@vida.local` | `aux2987` |»
  - `demo-worlds-cli.md`: «Solo profesionales con `rol: intervencion` aparecen en `escenarios`.»
- **Texto propuesto:**
  - `2026-09-demo-ciam-aditivo.md` §5.2: el rol de las dos auxiliares pasa a `consulta_basica`, con la nota: «Atienden sin llevar casos ni agenda propia: registran los contactos informativos (`ciam_informacion`); las prescripciones a actividades de los participantes las hace `ts3`.»
  - `demo-worlds-cli.md`, tras la regla de `escenarios`: «En los mundos aditivos, el escenario de atención informativa (`ciam_informacion`) admite `consulta_basica`; los que asignan referencia, abren planes o prescriben exigen `intervencion`. `consulta_basica` e `intervencion` no se declaran juntos en un profesional. Recargar un mundo no devuelve un rol retirado después de la primera carga.»
- **Motivo:** petición del desarrollador del 1 dic 2026 (`DS-2026-12-01-20`), ya implementada (TF-DEMO-CIAM-17 y 18).
- **Estado:** aceptada (aplicada en `75f148f6`, 2026-12-03: `2026-09-demo-ciam-aditivo.md` §5.2 y `demo-worlds-cli.md`)

## PD-2026-12-02-01

- **Fecha y hora:** 2026-12-02 13:39 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md` (tarea 4; informe de calidad del 2026-12-02, hallazgo 2; decisiones Q-1 a Q-3 y Q-5 a Q-7 de Francisco)
- **Fichero y sección:** `docs/modulo-tipo-centro.md` §4 «Herencia y configuración efectiva» (tabla de propiedades, a continuación de la fila «Protocolo») y §9 «Gestión y permisos» (tabla)
- **Texto actual (literal):**
  - §4: | Protocolo | Sobrescribible |  |
  - §9: | Personalizar horario, cierres y protocolo del centro | Sí | Sí, solo su centro |
- **Texto propuesto:**
  - §4, filas nuevas después de «Protocolo»:
    | Intervención comunitaria (activa o no) | Sobrescribible | Heredado del tipo o Personalizado |
    | Parámetros de la intervención comunitaria: duración máxima de una reunión o sesión (min), desplazamiento máximo por trayecto (min), desplazamiento de ida y de vuelta por defecto (min), ventana de la portada (días) y duración por defecto de las reuniones y de las sesiones (min) | Sobrescribible | Cada uno es un número; en el centro, vacío hereda el del tipo. Valores iniciales: 240, 60, 30 y 30, 14, 60 y 120 |
  - §9, fila nueva después de la de horario, cierres y protocolo:
    | Personalizar los parámetros de la intervención comunitaria del centro | Sí | Sí, solo su centro |
- **Motivo:** la intervención comunitaria (1 dic) añadió `intervencion_comunitaria` como propiedad sobrescribible; la tarea 4 añade siete parámetros más (el 30 + 30, que era solo del centro, pasa a ser del tipo) y la tabla de §4 no recoge ninguno. Francisco decidió el 2026-12-02 que son parámetros del tipo, heredados y personalizables por centro (Q-1, Q-3, Q-6), editables en Filament y, en cada centro, por su supervisión desde la configuración de Livewire (Q-7). La cabecera «Director del centro» de §9 está pendiente de la propuesta D-1 de autorización; esta fila no la cambia. Texto actual comprobado contra el documento el 2026-12-02 (sin cambios respecto a la instrucción).
- **Estado:** aceptada con cambios (aplicada en `994c7d80`, 2026-12-03). Cambios: la fila de la intervención comunitaria de §4 incluye lo de `PD-2026-12-01-07`; la cabecera «Director del centro» de §9 ya es «Supervisión del centro» por `PD-2026-12-01-04`; fila de §2.1 y filas de §10

## PD-2026-12-02-02

- **Fecha y hora:** 2026-12-02 13:39 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md` (tarea 4; informe de calidad del 2026-12-02, hallazgo 2; decisiones Q-1 a Q-3 y Q-5 a Q-7 de Francisco)
- **Fichero y sección:** `docs/modulo-intervencion-comunitaria.md`: RN-07; §3.2 paso 2 (la hora de la sesión no tiene paso propio en §3.4); §8 «Configuración» (tabla); §11 (fila «Lugar»)
- **Texto actual (literal):**
  - RN-07, final: «El valor por defecto sale del vínculo; si el vínculo no lo tiene, de la configuración del centro (30 minutos de ida y 30 de vuelta, salvo que el centro lo cambie). El supervisor puede cambiarlo en cada reunión o sesión.»
  - §3.2, paso 2: «Elige el espacio o la entidad, el tipo, la fecha y la hora, la modalidad y **uno o varios profesionales**.»
  - §8: «Centro | Desplazamiento por defecto, ida y vuelta (min) | Supervisor del centro | 30 / 30».
  - §11, «Lugar»: «En el centro, externa o en línea; desplazamiento solo en las externas, 30 + 30 min por defecto, y bloquea agenda».
- **Texto propuesto:**
  - RN-07, final (sustituye a ese texto): «El valor por defecto sale del vínculo; si el vínculo no lo tiene, del centro (30 minutos de ida y 30 de vuelta, que el tipo de centro propone y cada centro puede cambiar). El supervisor puede cambiarlo en cada reunión o sesión. Cada trayecto, el de ida y el de vuelta, no puede pasar de 60 minutos (valor del tipo de centro, que cada centro puede cambiar). Se valida al guardar una reunión, una sesión, un vínculo o el valor por defecto del centro.»
  - RN nueva, «RN-15 — Duración de reuniones y sesiones» (detrás de RN-14): «Una reunión o sesión no puede durar más de 240 minutos (valor del tipo de centro, que cada centro puede cambiar). Al programarla, la hora de fin se propone con la duración por defecto (60 minutos en una reunión y 120 en una sesión) cuando se elige la de inicio; no hay hora de inicio por defecto.»
  - §3.2, paso 2: «Elige el espacio o la entidad, el tipo, la fecha, la hora de inicio (la de fin se propone con la duración por defecto de la reunión y se puede cambiar), la modalidad y **uno o varios profesionales**.»
  - §8, filas: sustituir «Centro | Desplazamiento por defecto…| 30 / 30» por «Tipo de centro | Desplazamiento por defecto, ida y vuelta (min) | Adm. sistema | 30 / 30»; añadir «Tipo de centro | Desplazamiento máximo por trayecto (min) | Adm. sistema | 60», «Tipo de centro | Duración máxima de una reunión o sesión (min) | Adm. sistema | 240», «Tipo de centro | Duración por defecto de una reunión y de una sesión (min) | Adm. sistema | 60 / 120», «Tipo de centro | Ventana de la portada (días) | Adm. sistema | 14» y «Centro | Los parámetros anteriores, personalizables (vacío: los del tipo) | Supervisor del centro | Heredados». Se editan en Filament (administración) y en la configuración del centro (supervisión).
  - §11, «Lugar»: «… desplazamiento solo en las externas, 30 + 30 min por defecto (y 60 como máximo por trayecto), y bloquea agenda».
- **Motivo:** el informe del 2026-12-02 (hallazgo 2) encontró estos valores fijados en el código (`VinculoService`, `FichaPage`, `PortadaPage`, `ReunionPage`, `ActividadPage`) sin ninguna regla en el documento. Francisco decidió el 2026-12-02 que son parámetros del tipo de centro, que reuniones y sesiones no tienen hora de comienzo por defecto sino duración por defecto (1 h y 2 h), que el tope de duración es 240 y el de desplazamiento 60 por trayecto (Q-5), que el 30 + 30 pasa al tipo (Q-6) y que la supervisión los edita en su centro (Q-7). El desplazamiento máximo baja de 240 a 60: la RN-07 actual no daba ningún máximo. Texto actual comprobado contra el documento el 2026-12-02 (sin cambios). **Ojo:** `PD-2026-12-01-12`, también pendiente, propone otro texto para el mismo §3.2 paso 2 (objetivos y orden del día); si se aplican las dos, el paso queda: «Elige el espacio o la entidad, el tipo, la fecha, la hora de inicio (la de fin se propone con la duración por defecto de la reunión y se puede cambiar), la modalidad y **uno o varios profesionales**, y, si quiere, los objetivos y el orden del día.»
- **Estado:** aceptada con cambios (aplicada en `798de6e4`, 2026-12-03). Cambios: §3.2 paso 2 con la redacción conjunta con `PD-2026-12-01-12`; §8 con la frase de dónde se editan; «Última revisión» al 3 dic

## PD-2026-12-02-03

- **Fecha y hora:** 2026-12-02 16:49 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (agenda del centro), paso 3: interfaz
- **Fichero y sección:** `docs/design-system/SKILL.md`, la lista de «no» (línea 39) y el punto 2 de tokens (línea 13)
- **Texto actual (literal):**
  - Línea 39: «- No gradients, no glassmorphism, no bounce animation, no decorative SVGs, no emoji in product chrome.»
  - Línea 13: «2. Tokens: in the application they live in `vida/resources/scss/_bootstrap-overrides.scss` (everything Bootstrap models) and `_vida-sass-tokens.scss` (the rest). […]»
- **Texto propuesto:**
  - Línea 39: «- No gradients, no glassmorphism, no bounce animation, no decorative SVGs, no emoji in product chrome. Exception: the agenda hatch (`.op-agenda-trama`, a `repeating-linear-gradient` of thin diagonal lines) marks the urgent-care reserve, travel time and pauses in the centre agenda, so that colour never carries the meaning alone (RN-AC-03).»
  - Punto 2, al final: «Agenda tokens: `$vida-evento`, `$vida-evento-soft` and `$vida-evento-ink` (indigo `#4E4A9E` / `#E7E6F5` / `#2F2C6B`) colour internal events in the centre agenda. They are deliberately distinct from the purple used for protected people.»
- **Motivo:** el diseño de la agenda del centro (`docs/modulo-agenda-centro.md`, RN-AC-03 y tabla de §2: «Pausa | Gris muy claro, trama fina») pide trama además de color, y el design system prohíbe los degradados; la trama es un patrón de líneas, no un degradado decorativo, pero en CSS se escribe con `repeating-linear-gradient`. Los eventos internos necesitaban un color propio que no se confundiera con el morado de las personas protegidas ni con los tonos de Bootstrap ya usados para citas, libres, urgencias y ausencias. Tokens y clases añadidos en el paso 3 (`_vida-sass-tokens.scss`, `_op-agenda-centro.scss` y `config/ui-catalogo.php`). Texto actual comprobado contra el documento el 2026-12-02.
- **Estado:** aceptada con cambios (aplicada en `d9ba9543`, 2026-12-03). Cambio: la trama marca solo el desplazamiento y las pausas; la reserva de urgencias es de color sólido desde `DS-2026-12-03-03`. Excepción a «no gradients» del design system: la pide RN-AC-03 de `modulo-agenda-centro.md`; **Francisco la confirmó el 2026-12-03 11:48** («D2 OK»), solo para el desplazamiento y las pausas

## PD-2026-12-02-04

- **Fecha y hora:** 2026-12-02 22:15 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (agenda del centro), cierre, punto 2
- **Fichero y sección:** `docs/modulo-agenda-centro.md`: cabecera («Estado»), RN-AC-01, RN-AC-05, RN-AC-07, RN-AC-09, §3.4 «Reprogramar», §4 (párrafo bajo la tabla) y §7.1 (fila AC-5 y filas nuevas)
- **Texto actual (literal):**
  - Cabecera: «**Estado:** diseño funcional v1 (2 diciembre 2026). AC-1 a AC-5 confirmadas. Sin implementar.»
  - RN-AC-01: «Si está adscrito a varios centros de su UO, un selector permite cambiar.»
  - RN-AC-05, primer párrafo tras la lista: «No puede: marcar incomparecencias, completar citas, registrar acompañantes, crear o mover eventos, ni tocar citas pasadas (cancelación retroactiva y reasignación por ausencia son de supervisión, en sus pantallas).»
  - RN-AC-07, final: «Si el usuario sigue adelante, se crea la solicitud nueva como hasta ahora (canal presencial o teléfono).»
  - RN-AC-09: «Las acciones dejan los eventos de siempre en el historial de la cita (`cita_eventos`), con canal **presencial** o **teléfono** según indique el usuario al confirmar (por defecto, presencial). Abrir el detalle de una cita registra el acceso al ciudadano como lo hace hoy la bandeja de citación; pintar la rejilla no registra accesos (AC-5).»
  - §3.4, Reprogramar: «Al elegir, confirmación con **antes → después** y a petición de quién (ciudadano o centro).»
  - §4: «Permiso nuevo: **`agenda.ver_centro`** (`consulta_basica`, `tramitacion`, `supervision`). Las acciones siguen pidiendo `citas.gestionar` y `CitaPolicy`.»
  - §7.1: «| AC-5 Auditoría (2 dic) | Ver la rejilla no registra accesos; abrir el detalle de una cita sí, como la bandeja de citación |»
- **Texto propuesto:**
  - Cabecera: «**Estado:** implementado (2 diciembre 2026; TF-AGC-01 a 32). AC-1 a AC-5 confirmadas; ajustes de la implementación en `DS-2026-12-02-08` a `11`. Pantalla: `Modules\Agenda\Livewire\Citas\AgendaCentroPage`, ruta `/citacion/agenda` (`agenda.centro`); lectura en `AgendaCentroQuery`.»
  - RN-AC-01: «Como hay un centro por UO, el selector ofrece los centros de las UO a las que el usuario está adscrito (`CentroDeUsuario::centros()`), y solo aparece si son varios. Un centro ajeno en la URL da 403.»
  - RN-AC-05, al final del párrafo: «… en sus pantallas). Una cita confirmada cuya hora ya pasó (pendiente de cierre) no se reprograma ni se cancela desde aquí, tampoco por petición directa. Un hueco libre o de urgencias que ya empezó no se ofrece.»
  - RN-AC-07, final: «Si la solicitud la está gestionando otra persona, solo se avisa, sin ofrecer citarla (`CitacionService::citar()` la rechazaría). Si el usuario sigue adelante, se crea la solicitud nueva como hasta ahora (canal presencial o teléfono).»
  - RN-AC-09: «Las acciones dejan los eventos de siempre en el historial de la cita (`cita_eventos`, canal interno, como hoy). El canal **presencial** o **teléfono** que indica el usuario al dar cita (por defecto, presencial) queda en la solicitud (`DS-2026-12-02-09`). Abrir el detalle de una cita registra el acceso al ciudadano con `AccesoExpediente::ciudadano()` (contexto `agenda_centro`), solo si la persona es visible para el usuario; pintar la rejilla no registra accesos (AC-5, `DS-2026-12-02-08`). La bandeja de citación hoy no registra ningún acceso.»
  - §3.4, Reprogramar: «Al elegir, confirmación con **antes → después**, a petición de quién (ciudadano o centro) y **motivo** obligatorio, con «A solicitud del ciudadano» por defecto (`CitacionService::reprogramar()` lo exige; `DS-2026-12-02-10`).»
  - §4: «Permiso nuevo: **`agenda.ver_centro`** (`consulta_basica`, `tramitacion`, `supervision`; migración `2026_12_02_300001`). Abrir la pantalla solo exige este permiso; las acciones siguen pidiendo `citas.gestionar` y `CitaPolicy`.»
  - §7.1, fila AC-5: «| AC-5 Auditoría (2 dic) | Ver la rejilla no registra accesos; abrir el detalle de una cita sí, con `AccesoExpediente` (la bandeja de citación no registra nada; `DS-2026-12-02-08`) |»
  - §7.1, filas nuevas: «| Canal (2 dic) | Presencial o teléfono, en la solicitud; `cita_eventos` sigue con canal interno (`DS-2026-12-02-09`) |», «| Motivo al reprogramar (2 dic) | Obligatorio, «A solicitud del ciudadano» por defecto (`DS-2026-12-02-10`) |», «| Solicitud en gestión por otra persona (2 dic) | Solo aviso (`DS-2026-12-02-11`) |».
- **Motivo:** la implementación (pasos 1 a 4, 2 dic) siguió el diseño con los ajustes que el desarrollador confirmó en el paso 0 (`DS-2026-12-02-08` a `11`) y dos restricciones del código: un centro por UO (índice `centros_una_por_uo`) y `CitacionService::reprogramar()` acepta citas pasadas, así que la pantalla filtra (BACKLOG). Texto actual comprobado contra el documento el 2026-12-02.
- **Estado:** aceptada (aplicada en `d9ba9543`, 2026-12-03: `docs/modulo-agenda-centro.md`; la cabecera añade además las correcciones del 3 dic)

## PD-2026-12-02-05

- **Fecha y hora:** 2026-12-02 22:15 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (agenda del centro), cierre, punto 2
- **Fichero y sección:** `docs/modulo-agenda.md` §5 «Interfaz: separación Filament / Livewire», lista «Livewire (operación)»
- **Texto actual (literal):** «- Vista de cuadrante del centro — visión agregada del equipo para el supervisor *(modos estandar y avanzado)*»
- **Texto propuesto:** tras esa línea, una nueva: «- Agenda del centro (`AgendaCentroPage`, `/citacion/agenda`) — gestor de agenda para recepción: semana y día del centro y semana de un profesional, con huecos, citas, eventos y ausencias de todos los profesionales del centro; dar, reprogramar y cancelar citas (todos los modos; en básico, sin tipos de hueco ni urgencias). Permiso `agenda.ver_centro`. Ver `docs/modulo-agenda-centro.md`.»
- **Motivo:** pantalla nueva de operación del módulo Agenda (2 dic 2026), que §5 no recoge.
- **Estado:** aceptada (aplicada en `d9ba9543`, 2026-12-03: `docs/modulo-agenda.md` §5)

## PD-2026-12-02-06

- **Fecha y hora:** 2026-12-02 22:15 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (agenda del centro), cierre, punto 2
- **Fichero y sección:** `docs/modulo-citas.md` §6 «Bandeja de citación», al final de la lista
- **Texto actual (literal):** «- Desde aquí se toman, se sueltan, se citan, se dan por desistidas o se anulan las solicitudes.»
- **Texto propuesto:** tras esa línea, un párrafo nuevo: «Junto a la bandeja, en el mismo menú, está la **agenda del centro** (`/citacion/agenda`, permiso `agenda.ver_centro`): la rejilla de todos los profesionales del centro para dar cita en un hueco, reprogramar, cancelar y buscar la cita de una persona. Usa las mismas reglas (`CitacionService`, `CitaPolicy`, RN-05 bis y ter) y, si la persona tiene una solicitud pendiente en esta bandeja, propone citarla. Ver `docs/modulo-agenda-centro.md`.»
- **Motivo:** el cierre de la instrucción pide enlazar la agenda del centro desde §6; las dos pantallas comparten flujo y menú.
- **Estado:** aceptada (aplicada en `d9ba9543`, 2026-12-03: `docs/modulo-citas.md` §6)

## PD-2026-12-02-07

- **Fecha y hora:** 2026-12-02 22:15 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (agenda del centro), cierre, punto 2
- **Fichero y sección:** `docs/roles-consulta-basica-tramitacion.md` §3.4 «Qué hace»
- **Texto actual (literal):** «- Gestionar citas según `modulo-citas.md` §7: bandeja de citación, dar citas, reprogramar y cancelar (no las propias), identificar citas externas pendientes.»
- **Texto propuesto:** «- Gestionar citas según `modulo-citas.md` §7: bandeja de citación, dar citas, reprogramar y cancelar (no las propias), identificar citas externas pendientes. Desde la **agenda del centro** (`agenda.ver_centro`, `docs/modulo-agenda-centro.md`) ve la agenda de todos los profesionales de los centros de sus UO y da, reprograma y cancela citas sobre la rejilla; sin el motivo de la solicitud, el título de los eventos internos ni el tipo de las ausencias, y sin el nombre de las personas protegidas fuera de su centro (F4-1).»
- **Motivo:** nueva capacidad de `consulta_basica` (2 dic 2026).
- **Estado:** aceptada (aplicada en `3db86119`, 2026-12-03: `docs/roles-consulta-basica-tramitacion.md` §3.4)

## PD-2026-12-02-08

- **Fecha y hora:** 2026-12-02 22:15 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/2026-12-agenda-centro.md` (agenda del centro), cierre, punto 2
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md` §4.4 «Estrategia de permisos: mixta», tras el bloque de permisos de las fichas de la persona
- **Texto actual (literal):** «Con una persona protegida, `FichaPolicy` exige además `historia.leer` (o `colectivo_protegido.aprobar_acceso` para leer): la consulta básica no ve ni registra sus fichas.»
- **Texto propuesto:** tras ese párrafo, uno nuevo: «Permiso de la agenda del centro (2 dic 2026; `docs/modulo-agenda-centro.md` §4). En una BD ya sembrada lo añade la migración `2026_12_02_300001`:» seguido del bloque «`agenda.ver_centro  # abrir la agenda del centro (/citacion/agenda): consulta_basica, tramitacion, supervision`». Y la nota: «Solo abre la pantalla; dar, reprogramar y cancelar siguen pidiendo `citas.gestionar` y `CitaPolicy`.»
- **Motivo:** permiso nuevo del 2 dic 2026, que el catálogo de §4.4 no recoge.
- **Estado:** aceptada (aplicada en `3db86119`, 2026-12-03: `docs/modulo-usuarios-permisos.md` §4.4)

## PD-2026-12-02-09

- **Fecha y hora:** 2026-12-02 23:58 (Europe/Madrid)
- **Tarea:** correcciones de la agenda del centro, 1: roles con cita por tipo de centro (`DS-2026-12-02-12`)
- **Fichero y sección:** `docs/modulo-tipo-centro.md` §2.1 «Qué contiene» (tabla de atributos) y §4 «Herencia y configuración efectiva» (tabla de propiedades)
- **Texto actual (literal):**
  - §2.1: «| Protocolo base | Texto con quién hace qué en los centros del tipo | No |»
  - §4: «| Regla de asignación de referencia y parámetros del reparto | Solo tipo |  |»
- **Texto propuesto:**
  - §2.1, fila nueva después de «Protocolo base»: «| Roles con cita | Roles cuyos profesionales tienen huecos y citas en los centros del tipo (`roles_con_cita`). Por defecto, `intervencion` y `consulta_profesional`. Se edita en Filament, sección «Citas» | No (vacío = nadie tiene cita) |»
  - §4, fila nueva después de «Regla de asignación de referencia…»: «| Roles con cita | Solo tipo | Lo aplica Agenda (`ProfesionalesConCita`): agenda del centro, huecos ofrecidos, citación, reprogramación, Cita Previa y reasignación |»
- **Motivo:** petición del desarrollador del 2 dic 2026 (`DS-2026-12-02-12`): solo tienen cita los profesionales con `intervencion` o `consulta_profesional`, configurable por tipo de centro y no fijado en el código. Implementado con la columna `tipos_centro.roles_con_cita` (migración `2026_12_02_400001`); sin personalización por centro, porque la petición la sitúa en el tipo. Texto actual comprobado contra el documento el 2026-12-02.
- **Estado:** aceptada (aplicada en `994c7d80`, 2026-12-03: `docs/modulo-tipo-centro.md` §2.1 y §4)

## PD-2026-12-02-10

- **Fecha y hora:** 2026-12-02 23:58 (Europe/Madrid)
- **Tarea:** correcciones de la agenda del centro, 1: roles con cita por tipo de centro (`DS-2026-12-02-12`)
- **Fichero y sección:** `docs/modulo-citas.md` §1, detrás de RN-05 ter
- **Texto actual (literal):** «**RN-05 ter — La gestión de citas se ejerce en la UO del usuario.** `consulta_basica` y `tramitacion` solo dan, reprograman y cancelan citas en slots de centros de su UO. Pueden consultar el historial de citas de cualquier ciudadano (§6 bis), aunque sus citas sean de otro centro, para informarle y orientarle.»
- **Texto propuesto:** a continuación, una regla nueva: «**RN-05 quinquies — Quién tiene cita (2 dic 2026).** Solo tienen huecos y citas en un centro los profesionales con alguno de los roles que configura su tipo de centro (`modulo-tipo-centro.md`, «Roles con cita»; por defecto `intervencion` y `consulta_profesional`). Los huecos de los demás no se ofrecen (bandeja, nueva cita, Cita Previa) ni se pintan en la agenda del centro, y citar, reprogramar o reasignar a uno de ellos se rechaza en el servidor (`CitacionService`, `GestionAusenciaService`). Una auxiliar con `intervencion` y `consulta_basica` (RN-05 bis) tiene cita por `intervencion`.»
- **Motivo:** `DS-2026-12-02-12` (alcance: toda la citación). Texto actual comprobado contra el documento el 2026-12-02.
- **Estado:** aceptada (aplicada en `d9ba9543`, 2026-12-03: `docs/modulo-citas.md` §1, RN-05 quinquies)

## PD-2026-12-02-11

- **Fecha y hora:** 2026-12-02 23:58 (Europe/Madrid)
- **Tarea:** correcciones de la agenda del centro, 1: roles con cita por tipo de centro (`DS-2026-12-02-12`)
- **Fichero y sección:** `docs/modulo-agenda-centro.md` RN-AC-02
- **Texto actual (literal):** «**RN-AC-02 — Qué se ve.** Para cada profesional adscrito al centro con perfil horario en el periodo:»
- **Texto propuesto:** «**RN-AC-02 — Qué se ve.** Para cada profesional adscrito al centro con perfil horario en el periodo y con cita en el centro (uno de los roles con cita de su tipo, RN-05 quinquies de `modulo-citas.md`):»
- **Motivo:** `DS-2026-12-02-12`. Complementa `PD-2026-12-02-04`, que propone otros cambios en el mismo documento. Texto actual comprobado contra el documento el 2026-12-02.
- **Estado:** aceptada (aplicada en `d9ba9543`, 2026-12-03: `docs/modulo-agenda-centro.md` RN-AC-02)

## PD-2026-12-03-01

- **Fecha y hora:** 2026-12-03 00:34 (Europe/Madrid)
- **Tarea:** correcciones de la agenda del centro, 2: la semana del centro no se lee (`DS-2026-12-03-01`)
- **Fichero y sección:** `docs/modulo-agenda-centro.md` §3.1 «Las tres vistas», punto A
- **Texto actual (literal):** «**A. Semana del centro.** Filas = profesionales; columnas = días. Cada celda es una **tira horizontal** de la jornada de ese día con los bloques coloreados en proporción a su duración, y debajo un contador: «3 libres». Sin nombres de ciudadanos (no caben y no hacen falta para ver la semana). Pasar el ratón muestra la hora y la categoría; clic en un bloque abre el detalle; clic en la cabecera del día abre la vista de día; clic en el nombre del profesional abre su semana.»
- **Texto propuesto:** «**A. Semana del centro.** Filas = profesionales; columnas = días. Cada celda **resume el día sin dibujar los huecos**: cuántos libres quedan («3 libres» o «Completo»), una barra de ocupación con el número de citas, y la hora del primer hueco libre. Si no hay jornada en el centro, «No disponible» (con «hasta dd/mm» en una ausencia de varios días) o «En otro centro». En «Nueva cita» y en el modo mover, la celda dice cuántos huecos propuestos tiene («3 propuestos»). Sin nombres de ciudadanos. Clic en la celda o en la cabecera del día abre la vista de día; clic en el nombre del profesional abre su semana.»
- **Motivo:** con 10 o 12 huecos por profesional y día, la tira dejaba cada bloque en unos pocos píxeles y no se leía nada. El desarrollador eligió el resumen por celda (`DS-2026-12-03-01`) frente a pintar solo los ocupados, usar sliders o quitar la vista. El detalle de cada hueco queda en el día del centro y en la semana de un profesional. La clase `op-agenda-tira` sale del catálogo y entra `op-agenda-ocupacion`. Texto actual comprobado contra el documento el 2026-12-03.
- **Estado:** aceptada (aplicada en `d9ba9543`, 2026-12-03: `docs/modulo-agenda-centro.md` §3.1 A; `DS-2026-12-03-01`)


## PD-2026-12-03-02

- **Fecha y hora:** 2026-12-03 08:23 (Europe/Madrid)
- **Tarea:** correcciones de la agenda del centro, 3 (`DS-2026-12-03-02`)
- **Fichero y sección:** `docs/modulo-agenda-centro.md` §3.1 (barra común y punto A) y RN-AC-03
- **Texto actual (literal):** barra común: «- filtros: perfil profesional (trabajo social, educación social, psicología…), tipo de slot (modos estándar y avanzado), «Solo huecos libres», «Mostrar anuladas», agenda dinamizadora (mostrar / ocultar);» y «- leyenda de colores, siempre visible.»; RN-AC-03: «…cada categoría lleva además icono o trama, y la leyenda está siempre visible.»; punto A, según `PD-2026-12-03-01`: «Clic en la celda o en la cabecera del día abre la vista de día; clic en el nombre del profesional abre su semana.»
- **Texto propuesto:** barra común: «- filtros: perfil profesional (trabajo social, educación social, psicología…); en el día del centro y en la semana de un profesional, además, tipo de slot (modos estándar y avanzado), «Solo huecos libres», «Mostrar anuladas» y agenda dinamizadora (mostrar / ocultar);» y «- leyenda de colores en el día del centro y en la semana de un profesional.»; RN-AC-03: «…cada categoría lleva además icono o trama, y la leyenda está visible en las vistas que pintan bloques.»; punto A: «Clic en la celda abre, en una ventana sobre la semana, el día de ese profesional: sus bloques en orden de hora, con los nombres como en el día del centro; una cita abre su detalle, un hueco libre, dar cita, y un evento, su detalle. Clic en la cabecera del día abre la vista de día; clic en el nombre del profesional abre su semana.»
- **Motivo:** petición del desarrollador (`DS-2026-12-03-02`): la semana resumida no pinta colores ni le afectan esos filtros, y llevar al día de todo el centro obligaba a buscar al profesional. Texto actual comprobado contra el documento el 2026-12-03.
- **Estado:** aceptada (aplicada en `d9ba9543`, 2026-12-03: `docs/modulo-agenda-centro.md` §3 y RN-AC-03; `DS-2026-12-03-02`)


## PD-2026-12-03-03

- **Fecha y hora:** 2026-12-03 08:55 (Europe/Madrid)
- **Tarea:** correcciones de la agenda del centro, 4 (`DS-2026-12-03-03`)
- **Fichero y sección:** `docs/modulo-agenda-centro.md` §2 (tabla de categorías, fila «Reserva urgencias») y §3.1 B
- **Texto actual (literal):** §2: «| Reserva urgencias | Trama rayada roja suave | Slot `bloqueado_urgencia` | Dar cita urgente |»; §3.1 B: «**B. Día del centro.** Columnas = profesionales; filas = horas, con la granularidad del slot más corto del día. Bloques con detalle: hora, nombre del ciudadano, etiqueta pública y modalidad. Línea de «ahora» si es hoy. Los huecos libres llevan «+».»
- **Texto propuesto:** §2: «| Reserva urgencias | Rojo suave sólido (con su icono) | Slot `bloqueado_urgencia` | Dar cita urgente |»; §3.1 B: «**B. Día del centro.** Columnas = profesionales; los bloques se colocan por su hora y la llevan escrita, sin columna de horas (líneas en las horas en punto). Cada bloque muestra la hora y lo que no dice su categoría: el nombre del ciudadano, la etiqueta pública si no es «Cita», el tipo de evento, «hasta dd/mm». La categoría (libre, cita, atendida…) la dicen el color, el icono y la leyenda, y va en el título y en lo que lee el lector de pantalla. Línea de «ahora» si es hoy.»
- **Motivo:** petición del desarrollador (`DS-2026-12-03-03`): la columna de horas se solapaba con la del primer profesional y sobra porque cada bloque lleva su hora; el texto «Libre» o «Cita» repetía la leyenda; la trama hacía ilegible el texto de la reserva de urgencias (el icono sigue cumpliendo RN-AC-03). Texto actual comprobado contra el documento el 2026-12-03.
- **Estado:** aceptada (aplicada en `d9ba9543`, 2026-12-03: `docs/modulo-agenda-centro.md` §2 y §3.1 B; `DS-2026-12-03-03`)


## PD-2026-12-03-04

- **Fecha y hora:** 2026-12-03 11:40 (Europe/Madrid)
- **Tarea:** renombrado de `SemanaTypoComponent` a `SemanaTipoComponent` (petición del desarrollador)
- **Fichero y sección:** `docs/front/ui-supervisor-agenda.md` (L30) y `docs/front/tests-ui-supervisor-agenda.md` (L68, L75, L327)
- **Texto actual (literal):** «`SemanaTypoComponent`»
- **Texto propuesto:** «`SemanaTipoComponent`»
- **Motivo:** el componente y su vista se llaman ahora `SemanaTipoComponent` y `semana-tipo.blade.php` (alias Livewire `agenda.semana-tipo`). Las instrucciones ya ejecutadas (`claude-cli-agenda-supervisor.md`, `grok/2026-12-autorizacion-policies.md`) son históricas y no se tocan.
- **Estado:** pendiente

## PD-2026-12-03-05

- **Fecha y hora:** 2026-12-03 13:30 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 2 (B3–B10)
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md`: §2.8 (aprobación de roles) y matriz de permisos de `supervision`
- **Texto actual (literal):** §2.8: «UO superior» como única UO cuya supervisión aprueba roles
- **Texto propuesto:**
  - §2.8: «Aprueba la supervisión de la misma UO o de una UO superior (la dirección aprueba al coordinador de su centro, B9)».
  - Matriz de `supervision`: sin `atencion.leer`, `atencion.leer_ajeno` ni `agenda.tipos_slot_gestionar`.
  - Reglas nuevas:
    - la supervisión sola no ve atenciones, documentos ni informes del backoffice (este último, por `documento.ver_carpeta`);
    - de las prestaciones solo ve el resumen de las activas;
    - con otro rol que lo conceda, da de alta y de baja (B5);
    - el plan principal y la referencia los toca solo la supervisión adscrita (B6, B7);
    - el supervisor de una UO superior avisa a las UO descendientes, recibe sus escaladas si no tienen supervisor propio y ve su seguimiento (B10);
    - ninguna ruta usa `role:` (TF-BLQ-22).
- **Motivo:** fase 2 de `2026-12-bloqueantes-1-0.md` (punto 3 del cierre de fase).
- **Estado:** pendiente

## PD-2026-12-03-06

- **Fecha y hora:** 2026-12-03 13:30 (Europe/Madrid)
- **Tarea:** bloqueantes de la 1.0, fase 2 (B3, B5)
- **Fichero y sección:** `docs/modulo-ciudadania.md`, ficha de la persona para la supervisión
- **Texto actual (literal):** la supervisión ve la ficha en lectura con prestaciones y atenciones (R2)
- **Texto propuesto:** «La supervisión sola ve la ficha en lectura: el bloque "Prestaciones activas" (nombre y estado), sin "Otras prestaciones", solicitudes ni atenciones. Con `intervencion` además, ve la ficha completa y "Alta de ciudadano/a".»
- **Motivo:** B3 y B5 de `2026-12-bloqueantes-1-0.md`.
- **Estado:** pendiente

>>>>>>> Stashed changes
