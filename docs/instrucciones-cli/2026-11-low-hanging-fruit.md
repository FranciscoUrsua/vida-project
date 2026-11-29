# Instrucciones CLI — Low hanging fruit del BACKLOG

**Origen:** bloque 1 del BACKLOG reorganizado el 27 nov 2026 («Low hanging fruit»): cambios de impacto relevante con poco desarrollo.
**Estado:** decisiones L1 a L12 **confirmadas** por el Delegado Digital el 28 nov 2026 (L3 con cambios). Listo para ejecutar.
**Requisito previo:** `BACKLOG.md` reorganizado (27 nov) en el repositorio.
**Tests:** TF-LHF-01 a TF-LHF-46 (al final).

**Organización:** siete fases (0 a 6). **Cada fase es un encargo cerrado:** termina con suite en verde, CHANGELOG, SESSION, BACKLOG actualizado, push y despliegue en verde. No empieces una fase con la anterior a medias. Orden recomendado: 0 → 1 → 2 → 3 → 4 → 5 → 6 (la fase 1 deja el CI en verde y así las siguientes tienen una señal fiable). Las fases 4, 5 y 6 se pueden hacer en cualquier orden entre sí.

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. Lo marcado como *fuera de alcance* no se toca. Sin funcionalidad nueva fuera de lo que se lista. **BD compartida con staging:** nada de `demo:reset`, `migrate:fresh` ni `db:seed` general; las migraciones de datos informan antes de cuántas filas tocan.

**Antes de empezar:** `CLAUDE.md`, `SESSION.md`, `BACKLOG.md`, `docs/design-system/SKILL.md`, `docs/modulo-usuarios-permisos.md`, `docs/roles-consulta-basica-tramitacion.md`, `docs/instrucciones-cli/2026-11-correcciones-staging-ronda1.md` (R1, R2, R4), `docs/instrucciones-cli/2026-11-encargo-actuaciones.md` (EA-7, EA-8), `docs/instrucciones-cli/2026-11-fase6-actividades.md` (F6-2), `docs/modulo-documentos.md`.

---

## Decisiones (confirmadas el 28 nov 2026)

| Id | Decisión |
|---|---|
| **L1** | **`ApuntePolicy::view`.** Un apunte privado: solo su autor (como hoy). Un apunte no privado: su autor, o quien pase `HistoriaSocialPolicy::view` de su historia, o quien lo vea por `ActuacionesEncargo::esVisible()`. La supervisión sin `intervencion` deja de ver apuntes por esta vía, coherente con R2 (supervisión sola no abre la Historia Social) |
| **L2** | **`tramitacion` sin permisos de apuntes.** Se retiran `apunte.leer`, `apunte.leer_propio`, `apunte.leer_ajeno`, `atencion.crear` y `atencion.leer_ajeno` de la BD con una migración idempotente, como la `2026_11_25_100001` (`roles-consulta-basica-tramitacion.md`: «sin acceso a apuntes») |
| **L3** | **Prescribir un recurso, con o sin plan.** Hay prescripciones que no necesitan Plan de Intervención (p. ej. el SAD de mayores no exige un PISO); de momento **decide el profesional** qué prestaciones asocia a un plan y cuáles prescribe libremente. Reglas: (a) **desde un plan**: exige poder editar ese plan (`PlanPolicy::update` o la policy equivalente que exista) y la prescripción guarda su `plan_intervencion_id`; (b) **sin plan** (desde la Historia Social): exige poder actuar en la Historia Social de la persona (la misma comprobación que el resto de actuaciones sobre ella) y `plan_intervencion_id` queda nulo, sin error ni aviso. En los dos casos, por R1, estar adscrito al centro de la operación. Se comprueba al abrir el modal y al confirmar. No se añade a las prestaciones ninguna marca de «requiere plan» |
| **L4** | **Forma canónica de los documentos de identidad:** mayúsculas, sin espacios, guiones, puntos ni barras (`X1234567L`, `12345678Z`). Se aplica al guardar (alta, ficha y cualquier otro punto de escritura), al calcular `valor_hash` y al buscar. Migración que reescribe el valor y recalcula el hash de los existentes. Se muestra tal como se guarda |
| **L5** | **Auditoría de autenticación:** se registran el inicio de sesión correcto, el fallido (con el identificador escrito y la IP; nunca la contraseña), el cierre de sesión, el cambio de la propia contraseña y la contraseña asignada por `adm_usuarios`. Dónde se guarda se decide en el paso 0.6 |
| **L6** | **Auditoría de roles:** cada cambio de permisos de un rol desde `RolResource` deja una entrada con los permisos añadidos y quitados y quién lo hizo. Comando `permisos:comparar-seeder` que lista las diferencias entre la BD y `RolesSeeder`, y aviso en `RolResource` cuando las haya |
| **L7** | **CI:** se acepta la propuesta del BACKLOG. `ignoreErrors` con `identifier: argument.templateType` limitado a `Modules/*/tests/*` y `tests/*`, y con `identifier: larastan.noEnvCallsOutsideOfConfig` limitado a `Modules/Documentos/config/documentos.php`. Se retiran del baseline las entradas equivalentes. Los `property.notFound` y `method.notFound` de tests siguen en el baseline. El CI deja de commitear el formato: `pint --test` |
| **L8** | **Bandeja de alertas para todos los roles operativos:** permiso nuevo para la bandeja (nombre según la convención que veas en el paso 0.4, p. ej. `alerta.ver_bandeja`), asignado en `RolesSeeder` a todo rol que recibe alertas, `consulta_basica` incluido. La ruta de la bandeja pasa a comprobar ese permiso |
| **L9** | **Reactivar un usuario** lo puede hacer quien puede desactivarlo, desde los mismos sitios (Filament y Mi equipo). Pone `desactivado_en` a `null`, queda auditado y **no** restaura adscripciones ni roles: el mensaje de confirmación recuerda que hay que adscribirlo de nuevo |
| **L10** | **Plantillas de encargo:** el asistente de informes de la Historia Social excluye las plantillas que usan alguna fuente `encargo.*`. Se deduce del contenido de la plantilla; sin campo nuevo |
| **L11** | **Código muerto:** se retiran `Modules\Usuarios\Policies\ApuntePolicy`, el sidebar `agenda.supervisor.sidebar` y el middleware `AuditarAccesoCiudadano`, si el paso 0 confirma que nada los usa. El grupo `documento.tipo` de `catalogos_sistema` se borra con una migración y el tipo documental `informe_generado` se desactiva (no se borra) |
| **L12** | **`APP_DEBUG=false` en staging**, lo cambia el CLI en la fase 1 |

Anota L1–L12 en `SESSION.md` al empezar, con la fecha de confirmación.

### Decisiones tras el informe de la fase 0 (confirmadas el 28 nov 2026)

| Id | Decisión |
|---|---|
| **L3 bis** | **Prescripción y plan activo.** Si la persona tiene un plan activo, toda prescripción se liga a un plan, también la hecha desde la Historia Social: con un solo plan activo, a ese; con varios, **el profesional elige** en el modal. Si no puede editar el plan elegido (`PlanDeIntervencionPolicy::update`), se rechaza con mensaje. Sin plan activo, el profesional decide si prescribe sin plan o abre antes uno; la prescripción sin plan exige **gestionar la historia**: `historia.editar` y `AmbitoUsuario::gestionaHistoria()` (ámbito y RN-17), sin la exclusión del rol `supervision` que tiene `HistoriaSocialPolicy::update` (que no se toca: bloque 2). Desde un plan (o un objetivo o seguimiento del plan), el modal recibe ese plan |
| **L5/L6 bis** | Se guardan en `audits`: `auditable_type`/`auditable_id` pasan a nullable (intento fallido sin usuario) y `AccionAuditEnum` suma `inicio_sesion`, `inicio_sesion_fallido`, `cierre_sesion`, `cambio_contrasena`, `contrasena_asignada` y `permisos_rol`; el detalle va en `contexto`. Sin `ciudadano_id`, no aparecen en la auditoría de Supervisión |
| **L8 bis** | El permiso de la bandeja se llama `mensajes.bandeja` |
| **L9 bis** | Reactiva quien tenía en su subárbol las adscripciones cerradas al desactivar (o `adm_sistema`). Mi equipo gana un filtro «Desactivados» donde aparece la acción |
| **L11 bis** | `AuditarAccesoCiudadano` se retira con su alias y sus referencias en las rutas (no registraba nada: rutas sin `{ciudadano}` o con redirección). Para borrar `documento.tipo`, `TiposDocumentalesSeeder` deja de leer ese catálogo y crea los tipos documentales directamente |
| **0.8 bis** | Anular un cierre de calendario: `CierreCalendario` gana `anulado_en` y `anulado_por` (no se borra); los slots se recuperan volviendo a publicar, que no duplica |
| **0.9 bis** | «Cambiar referencia»: acción «Casos» por profesional en Mi equipo y en la tabla «Actividad» de la bandeja de asignaciones, que despliega las historias de las que es referencia con `intervencion.cambio-referencia` en cada una (pieza compartida) |

---

## Fuera de alcance

- Todo lo del bloque 2 del BACKLOG (bloqueantes), en particular: el cierre del modelo de permisos (supervisión y prestaciones, `CiudadanoPolicy::create()`, barrido `role:` → permisos), el índice de búsqueda sobre campos cifrados y las auditorías antiguas en claro.
- Las alertas de `AccesoProtegido` sin pantalla que las resuelva: no se les añade «Ver origen».
- Cambiar datos de usuarios, centros o casos de staging. Las tareas manuales están al final («Tareas manuales, fuera del CLI»).
- Corregir los 281 errores de PHPStan uno a uno: solo lo que dice la fase 1.
- Marcar qué prestaciones exigen Plan de Intervención (L3: de momento lo decide el profesional).

---

## Fase 0 — Verificación e inventario (sin cambios de código)

1. `git pull` y **suite completa**. Anota los fallos previos.
2. **Servidor de staging** (solo lectura): ¿está en el crontab de `www-data` la línea `* * * * * cd /var/www/vida-project/vida && php artisan schedule:run`? ¿Cuándo se ejecutó por última vez `agenda:publicar-cuadrantes` y el cierre de citas (log o tabla)? Valor actual de `APP_DEBUG`. Si falta el cron, **para y avisa**: no lo añadas.
3. **Datos de staging** (solo lectura): ¿existe alguna prestación de derivación al PIA configurada? ¿En qué UO están las plantillas de informe #1 y #2 y qué centros las ven por la regla de ancestros?
4. **Permisos:** convención de nombres en `RolesSeeder` para proponer el permiso de L8; qué middleware y permisos protegen hoy la ruta de la bandeja de alertas; quién puede desactivar un usuario (Filament y Mi equipo) y con qué policy.
5. **Código muerto (L11):** busca usos de `Modules\Usuarios\Policies\ApuntePolicy` (y dónde se registra), de `agenda.supervisor.sidebar`, de `AuditarAccesoCiudadano` y de claves del grupo `documento.tipo`. Si alguno se usa, informa y no lo retires.
6. **Auditoría (L5, L6):** cómo es la tabla `audits` y si admite entradas sin modelo auditado (eventos de autenticación). ¿Hay otra tabla de accesos (la de la auditoría de accesos a ciudadanos)? **Propón dónde guardar L5 y L6 y espera confirmación antes de la fase 3.**
7. **Documentos de identidad (L4):** todos los puntos que escriben `documentos_identidad` (o la tabla equivalente) y cómo calculan `valor_hash`; cuántas filas cambiarían con la forma canónica; si alguna colisionaría con otra tras normalizar (mismo documento dado de alta dos veces). Si hay colisiones, **para y avisa**.
8. **Cierres de calendario:** al registrar un cierre futuro (tipo o centro), ¿se cancelan citas o se retiran slots? Si es así, anularlo no los restaura: informa de qué pasaría.
9. **Cambiar referencia:** en Mi equipo y en la bandeja de asignaciones, ¿en qué fila o acción encaja el componente `intervencion.cambio-referencia`? Propón la ubicación.
10. **Prescripciones (L3):** desde qué pantallas se abre `PrescribirRecursoModal` (plan, Historia Social, Recursos…), si en cada una hay plan de contexto, y qué policy existe para «puede actuar en la Historia Social de esta persona». Si en algún punto de entrada no está claro si hay plan o no, informa.
11. Recuento actual de PHPStan en CI (último run) por identificador, para comparar al final de la fase 1.

**Entrega de la fase 0:** un informe con los puntos 2 a 11. Sin commits.

---

## Fase 1 — Calidad: CI, tests y código muerto

**Depende de:** L7, L11, L12.

1. **PHPStan (L7):** `ignoreErrors` acotados en `phpstan.neon` y retirada de las entradas equivalentes del baseline. No amplíes el baseline.
2. Corrige lo mecánico: `nullsafe.neverNull` (`?->` innecesario a la izquierda de `??`), `missingType.iterableValue` de los componentes de Agenda (`SemanaTypoComponent`, `PerfilHorarioComponent`, `ExcepcionesComponent`, `CuadranteMesComponent`), `return.type` de `HistorialCitasFicha::grupos()` y `nullsafe.neverNull` de `CitaCierreJob`. Cualquier otro error que parezca real: informa, no lo corrijas aquí.
3. Actualiza `larastan/larastan` a 3.14 y `phpstan/phpstan` a 2.3.x **después** de medir con las versiones actuales. Si aparecen errores nuevos por la actualización, informa con el recuento.
4. `quality.yml`: Pint en modo `--test`; retira el paso «Commit cambios de formato».
5. **Tests inestables:**
   - TF-AUTH-17 (`tests/Feature/Auth/AutenticacionTest.php`): la aserción de las iniciales se limita al avatar.
   - `CuadranteSupervisorTest`: fija la fecha con `Carbon::setTestNow()` en «franjas atención muestran horas correctas» y «publicar dos veces no duplica slots».
   - TF-LW-NAV-03 (`Modules/Intervencion/tests/Feature/Livewire/NavegacionTest.php`): crea el plan activo en el propio test y quita el `markTestIncomplete`.
6. **Código muerto (L11)**, solo lo confirmado en el paso 0.5.
7. **`APP_DEBUG=false` en staging (L12)**; comprueba después que un 500 muestra la pantalla propia.

**Criterio de la fase:** workflow «Calidad de código» en verde en GitHub. Si no se consigue con lo anterior, informa del recuento restante por identificador y no amplíes el baseline.

---

## Fase 2 — Seguridad y privacidad

**Depende de:** L1, L2, L3, L4.

1. **`ApuntePolicy::view` según L1.** Antes de cambiarla, lista los sitios que cargan apuntes con `withoutGlobalScopes()` o autorizan con esta policy, e informa de quién pierde acceso con la regla nueva.
2. **`tramitacion` (L2):** migración idempotente que retira los cinco permisos. Comprueba que `RolesSeeder` no se los da.
3. **`PrescribirRecursoModal` (L3):** comprobación al abrir y al confirmar (plazas y sesiones), según haya plan de contexto o no, con el mensaje en español de la excepción de negocio habitual. Con plan, se guarda `plan_intervencion_id` y la prestación de la persona nacida de la prescripción queda ligada al plan. Sin plan, la prescripción se crea igual, con `plan_intervencion_id` nulo.
4. **Agendas con ámbito:** `PerfilHorarioProfesionalResource`, `ExcepcionProfesionalResource` y `CuadranteMesResource` filtran para `adm_usuarios` con el mismo criterio de UO que `UserResource` (léelo y reutilízalo; no inventes otro). `adm_sistema` sigue viendo todo. Aplica el filtro también a la edición y al borrado por URL directa, no solo al listado.
5. **Documentos de identidad (L4):**
   - Un único normalizador (`NormalizadorCiudadano::documento()` o el que ya haya) usado por todos los puntos de escritura del paso 0.7 y por `hashDe()`.
   - El buscador y las búsquedas exactas (citas, matching, cita externa) normalizan lo escrito antes de calcular el hash.
   - Migración de datos: reescribe el valor y recalcula `valor_hash` de los existentes, en una transacción, con recuento antes y después en el log. Los valores cifrados se descifran y vuelven a cifrar con el cast del modelo.

---

## Fase 3 — Auditoría

**Depende de:** L5, L6 y la propuesta del paso 0.6 confirmada.

1. **Autenticación (L5):** listeners de `Login`, `Failed`, `Logout` y `PasswordReset` (o los eventos que use la aplicación), más el cambio de contraseña de `App\Livewire\CambiarContrasena` y la asignación desde el backoffice. Cada entrada con usuario (si lo hay), identificador escrito en el fallido, IP, agente de usuario y fecha. Nunca la contraseña ni su hash.
2. **Roles (L6):**
   - Entrada de auditoría en cada guardado de `RolResource` que cambie permisos, con añadidos y quitados.
   - Comando `permisos:comparar-seeder` (solo lectura) que lista, por rol, los permisos de más y de menos en la BD respecto a `RolesSeeder`. Sin efectos sobre la BD.
   - Aviso en `RolResource` (cabecera del listado o de la ficha del rol) cuando el comparador encuentra diferencias para ese rol.
3. **`TipoFicha` versionado:** añade `Versionable` y la auditoría, como en los modelos que ya la tienen. Comprueba que el schema JSON se versiona completo y que restaurar una versión no vacía el schema (incidencia del 17 nov).
4. Si el supervisor puede consultar la auditoría desde la interfaz operativa, los eventos de autenticación **no** se muestran allí (solo backoffice). Si hoy se mostrarían, informa.

---

## Fase 4 — Supervisión y administración

**Depende de:** L9 y la ubicación del paso 0.9 confirmada.

1. **«Cambiar referencia»** en Mi equipo y en la bandeja de asignaciones, incrustando `intervencion.cambio-referencia` tal cual, en la ubicación confirmada. Mismas reglas que en la ficha (`cambiarManual()`, supervisión adscrita, TF-CIR-37).
2. **Reactivar usuario (L9)** en Filament y en Mi equipo.
3. **Contador de derivaciones pendientes** en el menú de Supervisión, con el mismo mecanismo que el de asignaciones (`SupervisionSidebarDataService`).
4. **Aprobar y denegar roles desde Filament:** acción en la fila del usuario y en su ficha cuando tiene una solicitud pendiente, con `ResolucionRolesService`. Visible solo para quien puede resolverla según las reglas actuales (incluida la de `adm_sistema`: no lo que asignó él). No cambies las reglas.
5. **Anular un cierre de calendario futuro** (tipo y centro): acción solo para cierres con fecha posterior a hoy, con confirmación y auditada. Si el paso 0.8 mostró que el cierre cancela citas o retira slots, la confirmación lo dice («Las citas canceladas por este cierre no se recuperan») y los slots se vuelven a generar solo si el materializador lo hace sin tocar lo existente; si no, informa.
6. **Avisos al publicar cuadrantes:** cuando `agenda:publicar-cuadrantes` salta un centro (sin horario vigente, sin tipos de slot o sin perfiles), alerta a la supervisión del centro con el motivo. Cuando la publicación manual o el materializador no generan ningún slot por esas causas, la pantalla lo advierte en vez de terminar en silencio.
7. **Autocompletado del callejero en `CentroResource`**, reutilizando el de la persona. Si en Filament hace falta un campo propio, créalo como componente reutilizable. Con el proveedor `callejero` activo, mismo comportamiento que en la ficha de la persona.

---

## Fase 5 — Superficie operativa: tablas, bandejas y tramitación

**Depende de:** L8.

1. **Ordenación por cabecera** con `OrdenaPorColumnas` y `<x-op.th-orden>`:
   - Actividades: nombre, tipo, fecha de alta, estado.
   - Excepciones y Eventos del supervisor: las columnas de fecha y nombre.
   - Control de alertas: fecha, atendidas.
   - Mi equipo: nombre y las columnas numéricas que tenga.
2. **Paginación:** pestaña «Enviadas» de la bandeja de tramitación, catálogo de Actividades y Control de alertas. En «Recientes» de Control de alertas desaparece el corte a 100.
3. **Layout de tramitación:** `FichaCiudadanoPage`, `BuscarCiudadanoPage` y `AltaCiudadano` usan `User::layoutOperativo()` en vez de fijar `layouts.operativo`. Comprueba que con el menú único de R4 no cambia nada visible para los demás roles.
4. **Bandeja de alertas (L8)** para todos los roles operativos.
5. **Avisos duplicados:** `AvisosCitas::solicitudCreada()` envía un solo aviso por usuario aunque tenga varios roles destinatarios.
6. **Enlace al origen en la bandeja:** reutiliza `AlertaToast::enlaceOrigen()`. Solo se muestra si el usuario puede abrir el destino (policy). Sin enlace si no hay pantalla de destino.

---

## Fase 6 — Ciudadanía, Intervención y Documentos

**Depende de:** L10.

1. **Centro de la persona en la cabecera del expediente** (`CiudadanoPage`), con la misma fuente que el bloque «Centro y referencia» de la ficha. Sin centro: «Sin centro asignado».
2. **`AsignarPlazaModal::coleccionesDelCentro()`** decide el centro con `CentroDeUsuario` (centro activo), no con `Profesional::unidad_organizativa_id`.
3. **Plantillas de encargo fuera del asistente de la Historia (L10).** En el encargo se siguen ofreciendo.
4. **`documentos:proponer-destruccion` en el scheduler**, semanal (lunes, 03:00). Comprueba que sin tipos con `conservacion_anyos` no hace nada ni genera alertas.
5. **Rendimiento, arreglos rápidos:**
   - `ciudadano-page.blade.php`: saca `Ciudadano::find($ucCiudadanoSeleccionado)` a un computed del componente.
   - `plan-page`: saca `$datos`, `$doc` y `$yaEnPlan` de los bucles (precarga con `with()` o mapas por id).
   - `Configuracion::logoUrl()` y `nombreAplicacion()` cacheados, con la caché invalidada al guardar la configuración.
   - `$herramientas` del expediente como constante o propiedad estática.
   - Mide el número de consultas de la Historia Social y de un plan antes y después (Debugbar o `DB::listen` en un test) e informa.

---

## Cierre de cada fase

1. Suites tocadas y suite completa sin fallos nuevos. `npm run build` y `ui:auditar` en verde si se tocaron vistas.
2. **BACKLOG:** retira las entradas hechas del bloque 1 (quedan en el CHANGELOG). Si algo se quedó a medias o salió un caso nuevo, déjalo anotado con fecha en su entrada.
3. Documentación, solo donde cambie el comportamiento:
   - Fase 2: `modulo-usuarios-permisos.md` (L1, L2, L3) y `modulo-ciudadania.md` (L4).
   - Fase 3: `modulo-auditoria.md` (L5, L6, `TipoFicha`).
   - Fase 4: `modulo-usuarios-permisos.md` (L9, aprobación desde Filament), `modulo-tipo-centro.md` (anular cierres), `modulo-agenda.md` (avisos de publicación).
   - Fase 5: `modulo-usuarios-permisos.md` (L8).
   - Fase 6: `modulo-documentos.md` (scheduler, L10).
4. CHANGELOG y SESSION. Push y despliegue en verde.

## Criterios de finalización (del encargo completo)

1. TF-LHF-01 a 46 en verde, con los negativos comprobados.
2. Workflow «Calidad de código» en verde.
3. Bloque 1 del BACKLOG vacío salvo las tareas manuales.

---

## Tareas manuales, fuera del CLI

Para el Delegado Digital o la supervisión, en la interfaz:

- **Ámbitos territoriales de staging:** configurar en `CentroResource` los barrios, secciones o distritos de CSS Arganzuela y CSS Entrevías; después, reevaluar a las 74 personas con domicilio normalizado (el CLI puede lanzar la reevaluación cuando estén configurados).
- **Casos de `abogada.ciam`** (HS 941–944): los reparte la supervisión del CIAM Puente de Vallecas desde Supervisión → Asignaciones → actividad.
- **Prestación de derivación al PIA** en Filament, si el paso 0.3 confirma que no existe.
- **Plantillas de informe #1 y #2:** moverlas de UO si el paso 0.3 muestra que no llegan a los centros donde se usan.
- **Cron del planificador**, si el paso 0.2 muestra que falta.

---

# Tests — TF-LHF-01 a TF-LHF-46

**Convenciones:** PHPUnit con `#[Test]`, PostgreSQL (`vida_testing`), Dado / Cuando / Entonces. Datos: `CircuitoTestSetup` y `TipoCentroTestSetup`. Ubicación junto a los tests del módulo afectado. **[negativo]** = debe fallar sin la protección.

## Fase 1 — Calidad

**TF-LHF-01 — Avatar sin falsos positivos:** TF-AUTH-17 comprueba las iniciales solo dentro del avatar; pasa 20 veces seguidas.

**TF-LHF-02 — Cuadrante con fecha fija:** los dos tests de `CuadranteSupervisorTest` pasan con `setTestNow()` en un sábado y en un lunes.

**TF-LHF-03 — Navegación con plan activo:** TF-LW-NAV-03 sin `markTestIncomplete`, en verde.

## Fase 2 — Seguridad y privacidad

**TF-LHF-04 — Apunte de la propia historia:** un TS con acceso a la historia ve un apunte no privado de otro profesional.

**TF-LHF-05 — Apunte sin scope** **[negativo]:** un apunte cargado con `withoutGlobalScopes()` de una historia ajena → `ApuntePolicy::view` niega a un TS sin acceso a esa historia.

**TF-LHF-06 — Profesional de encargo:** ve los apuntes que `ActuacionesEncargo::esVisible()` permite y no otros de la misma historia **[negativo]**.

**TF-LHF-07 — Supervisión sola** **[negativo]:** `$coordIgualdad` no ve apuntes por la policy.

**TF-LHF-08 — Apunte privado:** solo su autor, también con acceso a la historia **[negativo]**.

**TF-LHF-09 — Tramitación sin apuntes** **[negativo]:** tras la migración, un usuario `tramitacion` no tiene ninguno de los cinco permisos; la migración es idempotente (dos veces, mismo resultado).

**TF-LHF-10 — Prescribir sin poder editar el plan** **[negativo]:** desde un plan, un profesional sin permiso sobre ese plan no confirma una prescripción (plaza ni sesión), también llamando a la acción directamente.

**TF-LHF-11 — Prescribir sin centro** **[negativo]:** un usuario sin adscripción al centro → rechazo con el mensaje de RN-15, con plan y sin plan.

**TF-LHF-12 — Prescripción con y sin plan:** desde un plan, la prescripción guarda `plan_intervencion_id` y la prestación de la persona nacida de ella queda ligada al plan. Desde la Historia Social sin plan, un TS con acceso a la historia prescribe (p. ej. SAD de mayores) y la prescripción queda con `plan_intervencion_id` nulo, sin error. Un usuario sin acceso a la Historia Social de la persona **[negativo]** no puede prescribir sin plan.

**TF-LHF-13 — Agendas de otra UO** **[negativo]:** `adm_usuarios` de la UO A no lista ni abre por URL perfiles horarios, excepciones ni cuadrantes de profesionales de la UO B.

**TF-LHF-14 — `adm_sistema` ve todas las agendas.**

**TF-LHF-15 — NIE con y sin guiones:** dado de alta como `X-1234567-L` desde el alta, se encuentra buscando `X1234567L`, `x1234567l` y `X-1234567-L`.

**TF-LHF-16 — NIF desde la ficha:** guardado como `12345678-Z` desde la ficha, se guarda `12345678Z` y se encuentra buscando `12345678Z`.

**TF-LHF-17 — Migración de documentos:** filas con guiones y espacios quedan en forma canónica con `valor_hash` recalculado; segunda ejecución sin cambios.

## Fase 3 — Auditoría

**TF-LHF-18 — Inicio de sesión:** un login correcto deja una entrada con usuario, IP y fecha.

**TF-LHF-19 — Inicio fallido:** deja una entrada con el identificador escrito y sin contraseña **[negativo]**: la contraseña escrita no aparece en ninguna columna.

**TF-LHF-20 — Cierre de sesión:** deja una entrada.

**TF-LHF-21 — Cambio de contraseña propia:** deja una entrada sin la contraseña ni su hash.

**TF-LHF-22 — Contraseña asignada por `adm_usuarios`:** deja una entrada con quién la asignó y a quién.

**TF-LHF-23 — Permisos de un rol:** quitar y añadir permisos desde `RolResource` deja una entrada con añadidos, quitados y autor.

**TF-LHF-24 — Comparador:** con un permiso de más en la BD, `permisos:comparar-seeder` lo lista para ese rol; sin diferencias, termina sin salida de diferencias. No escribe en la BD.

**TF-LHF-25 — Aviso en `RolResource`:** el rol con diferencias muestra el aviso; uno sin diferencias, no.

**TF-LHF-26 — `TipoFicha` versionado:** cambiar el schema crea una versión con el schema anterior completo; restaurarla devuelve el schema intacto.

## Fase 4 — Supervisión y administración

**TF-LHF-27 — Cambiar referencia desde Mi equipo:** la dirección adscrita cambia la referencia de una persona y queda registrado como desde la ficha.

**TF-LHF-28 — Cambiar referencia desde la bandeja:** igual desde la bandeja de asignaciones; supervisión no adscrita **[negativo]** no puede.

**TF-LHF-29 — Reactivar:** quien puede desactivar reactiva a un usuario; `desactivado_en` queda nulo, hay entrada de auditoría y el usuario sigue sin adscripciones.

**TF-LHF-30 — Reactivar sin permiso** **[negativo]:** quien no puede desactivar no ve la acción ni puede llamarla.

**TF-LHF-31 — Contador de derivaciones:** con dos derivaciones pendientes en su centro, el menú de Supervisión muestra 2; con ninguna, no muestra contador.

**TF-LHF-32 — Aprobar desde Filament:** la supervisión competente aprueba una solicitud desde la ficha del usuario; el resultado es el mismo que desde el escritorio.

**TF-LHF-33 — Aprobar lo propio** **[negativo]:** `adm_sistema` no ve la acción sobre una asignación hecha por él.

**TF-LHF-34 — Anular cierre futuro:** se anula un cierre de mañana y queda auditado; un cierre de hoy o pasado **[negativo]** no ofrece la acción.

**TF-LHF-35 — Centro saltado avisa:** `agenda:publicar-cuadrantes` con un centro sin tipos de slot crea una alerta a la supervisión del centro con el motivo.

**TF-LHF-36 — Materializador sin slots:** la publicación manual sin horario vigente muestra la advertencia.

**TF-LHF-37 — Autocompletado en centros:** el formulario de `CentroResource` normaliza una dirección elegida en el autocompletado con los códigos del callejero.

## Fase 5 — Superficie operativa

**TF-LHF-38 — Ordenación:** cada tabla del paso 5.1 ordena por cada columna nueva en los dos sentidos (data provider).

**TF-LHF-39 — Sin corte a 100:** con 120 alertas recientes, Control de alertas pagina y la página 2 contiene las que faltan.

**TF-LHF-40 — Layout de tramitación:** un usuario `tramitacion` abre ficha, buscador y alta con su layout.

**TF-LHF-41 — Bandeja para `consulta_basica`:** responde 200 y lista sus avisos de solicitud de cita; un usuario sin el permiso **[negativo]** recibe 403.

**TF-LHF-42 — Un aviso por usuario:** un usuario con `consulta_basica` y `tramitacion` recibe un solo aviso por solicitud de cita.

**TF-LHF-43 — Enlace al origen:** una alerta de solicitud de rol enlaza a su origen para quien puede abrirlo; sin permiso **[negativo]**, sin enlace.

## Fase 6 — Ciudadanía, Intervención y Documentos

**TF-LHF-44 — Centro en la cabecera:** la cabecera del expediente muestra el centro de la persona y «Sin centro asignado» si no tiene.

**TF-LHF-45 — Plazas por centro activo:** un profesional sin `unidad_organizativa_id` y adscrito a un centro ve las plazas de su centro activo.

**TF-LHF-46 — Plantillas de encargo** **[negativo]:** una plantilla con fuente `encargo.datos` no aparece en el asistente de la Historia Social y sí en el del encargo.

## Tabla de estado

| Fase | Tests | Estado |
|---|---|---|
| 0 — Verificación | — (informe) | Hecha el 28 nov |
| 1 — Calidad | TF-LHF-01..03 | Hecha el 28 nov; «Calidad de código» sigue en rojo (328), pendiente de decisión |
| 2 — Seguridad y privacidad | TF-LHF-04..17 | Hecha el 28 nov |
| 3 — Auditoría | TF-LHF-18..26 | Hecha el 28 nov |
| 4 — Supervisión y administración | TF-LHF-27..37 | Hecha el 29 nov (anular un cierre no repone huecos de un cuadrante ya publicado: BACKLOG) |
| 5 — Superficie operativa | TF-LHF-38..43 | Hecha el 29 nov (supervisión: ficha, buscador y alta en su layout, como la citación) |
| 6 — Ciudadanía, Intervención y Documentos | TF-LHF-44..46 | Hecha el 29 nov (consultas: 48 en la HS y 75 en un plan; las repetidas, de policies: BACKLOG) |
