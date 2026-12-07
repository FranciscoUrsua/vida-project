# BACKLOG — VIDA 360

Registro de ideas, mejoras, decisiones pendientes y deuda técnica.
Actualizar con fecha y contexto breve al añadir cada entrada. Lo cerrado se retira (queda en el CHANGELOG y en git).
**Reorganizado el 2026-11-27** en cuatro bloques; las entradas que trataban lo mismo se han fundido. La fecha entre paréntesis es la de la entrada más antigua fundida.

1. **Low hanging fruit** — impacto relevante con poco desarrollo (o sin desarrollo).
2. **Bloqueantes de la 1.0** — decisiones aplazadas y preparación de producción.
3. **Versión 1.x / 2.0** — evolución y funcionalidades nuevas.
4. **Menores** — ni urgentes ni importantes.

---

# 1. 🍒 LOW HANGING FRUIT

## 1.1 Seguridad y privacidad: cambios pequeños

- **`cross-spawn` con aviso crítico de Dependabot** (2026-12-03) · Dependencias JS. Alerta #101 (abierta el 1 dic) en `vida/package-lock.json`: inyección de órdenes en Windows al lanzar ficheros por lotes; corregido en 7.1.0. Es dependencia de desarrollo (no sale en `npm audit --omit=dev`), pero conviene subirla en un commit de dependencias propio.
- **Symfony 8 (actualización mayor)** (2026-12-03) · Dependencias PHP. `composer update laravel/framework --with-dependencies` subía los componentes de Symfony de 7.4 a 8.2; se descartó al corregir los avisos de Laravel y solo se subió el framework (12.75.0). Hacerlo aparte, con la suite nocturna a mano.
- **Listado de documentos del backoffice con personas protegidas** (2026-12-03) · Documentos. B13 (fase 3 de los bloqueantes de la 1.0) cierra el documento compartido en `DocumentoPolicy::view()` y en los listados operativos (carpeta, encargo, solicitud de prestación), pero la tabla de `DocumentoResource` en `/admin` sigue listando títulos sin pasar por la regla de la persona más restrictiva (abrirlo sí la aplica). Decidir si la tabla filtra también (coste: una comprobación por fila) o si basta con que `adm_sistema` y la supervisión con intervención vean el título.
- **La bandeja de citación no registra accesos** (2026-12-02) · Agenda. Ni `BandejaCitacionPage` ni `CitaPage` llaman a `AccesoExpediente` al abrir una solicitud o una cita. La agenda del centro registra al abrir el detalle de una cita (`DS-2026-12-02-08`); decidir si la bandeja y el detalle hacen lo mismo.

## 1.2 Operación sin código (servidor y staging)

- **Ámbitos territoriales de staging** (2026-11-25): CSS Arganzuela y CSS Entrevías tienen adscripción por domicilio sin ámbito, y `ambitos_territoriales` está vacía. Configurarlos en `CentroResource` y reevaluar a las 74 personas con domicilio normalizado. Sin esto no se puede probar la asignación por domicilio.
- **Casos de `abogada.ciam`** (2026-11-25): la supervisión del CIAM Puente de Vallecas reparte HS 941–944 desde Supervisión → Asignaciones (si la abogada debe seguir, el TSR que los reciba le hace un encargo).
- **Prestación de derivación al PIA** (2026-11-18): `DER-PIA` no existe en staging (confirmado el 28 nov: no hay ninguna prestación de derivación, ni retirada); configurar una en Filament para probar la derivación.

## 1.3 Funcionalidad pequeña con mucho uso

- **«Ver origen» en las alertas de `AccesoProtegido`** (2026-09-26; 2026-11-29): la bandeja y los toasts ya enlazan al origen con `EnlaceOrigenAlerta` (fase 5 de low hanging fruit); las de `AccesoProtegido` siguen sin enlace hasta que haya pantalla para resolverlas.
- **Ajuste del cuadrante pendiente tras reprogramar la cita** (2026-12-03, Agenda): un ajuste de la supervisión no se aplica el día en que choca con una cita confirmada. Cuando esa cita se reprograma o se cancela, el ajuste no se aplica solo: hay que volver a guardar un ajuste o regenerar. Se podría aplicar en `CitacionService` al liberar el hueco.
- **Retirar `horario_centro_tipo_slot`** (2026-12-03, Agenda/Centro): desde la rejilla única (fase 5, paso 2) los tipos de slot están en el tipo de centro (`tipo_centro_tipo_slot`), y la tabla del horario ya no se lee. Hay que borrarla en una migración posterior, cuando staging lleve un tiempo sin ella.
- **Comprobar el DNI o NIE tecleado** (2026-12-03, Ciudadanía): hoy `NormalizadorCiudadano::documento()` solo normaliza el formato (mayúsculas, sin espacios ni guiones) y no comprueba nada. Validar la letra de control del DNI (número módulo 23) y del NIE (X/Y/Z → 0/1/2 y la misma letra) en el alta y la edición de la persona y en la búsqueda por documento, con un mensaje claro si no cuadra. Una sola regla de validación reutilizable para Livewire, Filament y los servicios; el pasaporte no se comprueba. **Ya existe la regla:** `Modules\Usuarios\Rules\DniNie` (fase 6, B18, para el DNI del profesional), que se puede reutilizar o mover a un sitio común.

## 1.4 Calidad de código, tests y rendimiento

**Intervención comunitaria parada tras el paso 0** (2026-12-01) · Comunitaria, Agenda, Centro. Instrucciones: `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`. El desarrollador la paró porque las preguntas del paso 0 destaparon problemas de fondo que hay que abordar antes. Sin decisión: `DS-2026-12-01-06` (quién personaliza el centro: director frente a supervisión del centro), `DS-2026-12-01-07` (supervisión del centro frente a supervisión de UO superior: el ámbito incluye descendientes) y `DS-2026-12-01-08` (criterio de bloqueo de slots: «inicio dentro» frente a «solapa»). Decididas y por aplicar al retomar: `DS-2026-12-01-04` (documentación como `PD-…`) y `DS-2026-12-01-05` (suites en GitHub). El informe del paso 0 está en SESSION.

**Editar un evento interno no recalcula sus slots** (2026-12-01) · Agenda. `EventosSupervisorPage::actualizar()` cambia fecha, hora y convocados (`sync`) sin liberar ni bloquear slots: al mover un evento o quitar un convocado, los slots antiguos siguen `bloqueado_evento` y los nuevos no se bloquean. Además, crear un evento no va en servicio ni en transacción. Encontrado en el paso 0 de intervención comunitaria (que añade `recalcularBloqueo()`); es previo.

**Robustez del despliegue y de staging** (2026-12-01) · transversal. **(1) hecho el 2026-12-02** (decisión del desarrollador): `concurrency` (`deploy-staging`, sin cancelar el que corre) y `command_timeout: 30m` en el job `deploy` de `ci.yml` (`2dd0caf`). **(2) hecho el 2026-12-02**: `flock -n /tmp/vida-schedule.lock` en el cron de `schedule:run` (copia del crontab anterior en `/home/jupiter/crontab-antes-flock-2026-12-02.bak`). **(3) pendiente**. El VPS de staging es la máquina de desarrollo (1 CPU, 2 GB RAM). (1) `ci.yml`: el job de deploy no tiene `concurrency`, y dos pushes seguidos despliegan a la vez y sus `npm ci` se pisan (fallos de `e97b48b` y `7211d82`); además `appleboy/ssh-action` corta a los 10 min por defecto (`command_timeout`), y con la máquina cargada `vite build` no llega. (2) Crontab: `schedule:run` sin `flock -n`; si la máquina se atasca, se amontonan (89 procesos el 1 dic). (3) PHPStan completo en local (`--memory-limit=2G`) llena el swap y tumba staging: proponer en `CLAUDE.md` (otra `PD-…`) que en esta máquina manda el CI; `PD-2026-12-01-01` y la instrucción del baseline piden lo contrario.

**Informe de calidad del 2 dic: lo que queda de Comunitaria y de la agenda** (2026-12-02) · Agenda, Centro, Comunitaria, Supervisión, Usuarios. `EventoAgenda` (517 líneas) pasa su lógica de bloqueo de slots a un servicio de Agenda; `User::layoutOperativo()` y `areaOperativa()` salen de los mismos permisos (`Superficie`); las reglas del directorio se escriben una vez. Siete valores de Comunitaria pasan a propiedades del tipo de centro, heredadas y personalizables por centro y editables en Filament y por la supervisión en su configuración: duración máxima de reunión o sesión (240), desplazamiento máximo por trayecto (60, hoy 240), desplazamiento por defecto ida y vuelta (30 + 30, hoy solo del centro), ventana de la portada (14 días) y duración por defecto de reunión (60) y sesión (120); desaparecen las horas de comienzo por defecto. Antes de activar los topes nuevos se comprueban en staging los datos que los superan; si hay alguno, DS y se para. Al final, los comentarios y PHPDoc de `Modules/Comunitaria/app` se limpian según la regla nueva de `CLAUDE.md` §2 (solo lo que el código no dice), sin tocar código. Decididas el 2026-12-02: Q-1 a Q-3 y Q-5 a Q-7 (09:48 y 09:58) y Q-4 (10:16: la regla ya está en `CLAUDE.md`). Instrucciones: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`. **Hecho** el 2026-12-02: tarea 1 `06a5ff2`, tarea 2 `2fa0870`, tarea 3 `2003e6e`, `c6e1429` y `c90a3b7`, tarea 4 `07214fc`, `f292efa`, `e0c0dba` y `1c67603`, tarea 5 en el commit `refactor(comunitaria): comentarios y PHPDoc solo donde dicen algo que el código no dice`.

**Comentarios y PHPDoc de relleno en el resto de módulos** (2026-12-02) · transversal. La tarea 5 del informe de calidad del 2 dic limpió solo `Modules/Comunitaria/app` (regla de `CLAUDE.md` §2). Quedan `@return void`, contados con `grep -rE "@return\s+void"` en cada `app/`: Intervención 240, Agenda 110, Supervisión 75, Ciudadanía 71, Prestaciones 70, Documentos 66, Centro 48, Mensajes 36, Usuarios 8, Atención 6, Organización 1 y `vida/app` 64; con ellos, los `@param`/`@return` que repiten la firma y los resúmenes que repiten el nombre. Francisco aprobó la limpieza el 2026-12-03 («OK a las instrucciones de limpieza de comentarios por módulos»): 13 pasos, uno por módulo, por orden de rotación del código (Intervención, Agenda, Documentos, Centro, Prestaciones, Ciudadanía, Supervisión, Mensajes, Usuarios, Organización, Atención, Escalas y `vida/app` al final), con `CI-08` por tokens y un test `TF-QC-19` a `31` por módulo. Instrucciones: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`. El método de la tarea 5 (limpieza mecánica de lo que repite el tipo nativo, revisión a mano de los resúmenes y comprobación CI-08 por tokens) está descrito en su entrada del CHANGELOG; los scripts no se versionaron.

**Reducir el baseline de PHPStan** (2026-11-29) · transversal
- 29 nov: «Calidad de código» con baseline por módulo y trinquete (`reportUnmatchedIgnoredErrors: true`), regla en `CLAUDE.md`. Quedan **432 entradas**: 236 en código (Centro 57, Intervención 41, Mensajes 31, Agenda 22, `app` 22, Usuarios 17, Prestaciones 16, Documentos 14, Supervisión 11, el resto por debajo de 3) y 196 en tests. Se retiran según se corrigen; nunca se añaden.
- Lo que más pesa: tipos de colecciones en `return.type`/`argument.type` (shapes de `map()`), firmas de Filament con `Model` genérico (`getEloquentQuery()`, `$record->centro`), relaciones sin genéricos y las factories (`method.childReturnType`).
- `nullsafe.neverNull` y `nullCoalesce.*` (unos 25): no se tocan sin revisar cada relación; varias pueden venir nulas en ejecución (clave ajena nullable o registros con baja lógica) aunque PHPStan las tipe como no nulas.
- Guardas de nulo que PHPStan da por imposibles sobre columnas NOT NULL pero con el modelo todavía sin guardar (`HorarioCentro::esLaborable()`, `Centro::exigirTipoActivo()`, `AsignacionProfesional` en `creating`, `ConfiguracionEfectivaCentro::tipo()`) y guardas en policies (`InscripcionSesionPolicy`): se mantienen a propósito; en el baseline.
- Tests: valorar un `phpstan-tests.neon` a nivel más bajo si las 196 entradas estorban (la mayoría, tipos de factories y propiedades dinámicas).

**Tests locales** (2026-06-01)
- Subir `max_locks_per_transaction` (p. ej. 256) o usar 2 procesos de paratest.

**Rendimiento: consultas repetidas en la Historia Social y el plan** (2026-11-29) · Intervención
- Los arreglos rápidos están hechos (fase 6 de low hanging fruit); con el escenario de los tests, la Historia Social hace 48 consultas y un plan 75 (`ConsultasExpedienteTest` fija el techo en 60 y 90). Las que más se repiten vienen de las policies y del ámbito, no de las vistas: en el plan, 10× `ciudadanos.colectivo_extra_protegido`, 7× los centros del usuario, 6× la historia por id y 4× el tipo de plan; en la Historia, 5× los centros del usuario y 4× `colectivo_extra_protegido`. Memorizar por petición en `AmbitoUsuario`/`CentroDeUsuario` y pasar los modelos ya cargados a las policies bajaría bastante. Se mide con `VIDA_INFORME_CONSULTAS=1`.

**Código muerto** — clave `configuracion.nombre_plan_asp` de `catalogos_sistema` (desde el 27 nov «Mis casos» nombra los planes por su tipo de plan y ya nadie la lee). El modelo heredado `App\Models\Apunte` (columnas que no existen; su policy se retiró el 28 nov) sigue referenciado en `AmbitoUoScope`.
- **Contador de citas por reasignar tras una ausencia** (2026-11-28) · Agenda: lo calculaba el sidebar `agenda.supervisor.sidebar`, retirado porque ninguna vista lo pintaba. Si se quiere en el menú de Supervisión, va a `SupervisionSidebarDataService`.

---

# 2. 🚧 BLOQUEANTES DE LA 1.0

## 2.1 Decisiones aplazadas

- **Reprogramar una cita cuya hora ya pasó** (2026-12-02) · Agenda. `CitacionService::reprogramar()` y `CitaPolicy::reprogramar` no miran la hora: una cita confirmada de ayer sin cerrar (pendiente de cierre) se puede reprogramar. Cancelarla sí exige `cancelarRetroactiva` (supervisión). La agenda del centro solo ofrece y acepta citas confirmadas futuras, también si la petición llega directa (TF-AGC-27), pero otras pantallas o llamadas al servicio no tienen ese freno. Decidir si el servicio rechaza las pasadas, o las deja solo a supervisión como la cancelación; cambiarlo está fuera del alcance de la agenda del centro.
- **Canal de la acción en el historial de la cita** (2026-12-02) · Agenda. `CitacionService` registra siempre `CanalCitaEvento::Interno` en `cita_eventos` al crear, reprogramar y cancelar; RN-AC-09 pedía presencial o teléfono. Por ahora el canal queda en la solicitud (`DS-2026-12-02-09`); llevarlo a los eventos exige cambiar `CitacionService`.

**A. Correo electrónico y contraseñas** (2026-11-27) · Autenticación / notificaciones
- VIDA no envía correo (ni SMTP ni proveedor). Atajo actual: «¿Olvidaste tu contraseña?» avisa a la supervisión y a `adm_usuarios` (`App\Services\Auth\AvisoContrasenaOlvidada`), que comprueban la identidad y asignan una nueva.
- Decidir: servidor (¿SMTP del Ayuntamiento?), remitente, plantillas, y si la identidad se federa con el directorio corporativo (LDAP/AD, `modulo-usuarios-permisos.md`). Con correo: flujo estándar de Laravel (`Password::sendResetLink`). Es B1 de los bloqueantes, aplazado el 3 dic (`DS-2026-12-03-10`); también esperan el aviso «Tu contraseña se ha cambiado» y el correo de la vigilancia (fase 7).
- **Hecho el 2026-12-03 (B2, sin correo):** cambio obligatorio de la contraseña asignada en el primer acceso, y bloqueo de 15 minutos tras 5 fallos en 15 minutos por identificador e IP, también en `/admin`. Detalle en el CHANGELOG.
- Confirmar la política de contraseñas con el Ayuntamiento (hoy provisional: 12 caracteres con letras y números, `App\Livewire\CambiarContrasena`). Es tarea manual del Delegado Digital.
- Desbloquea las notificaciones por correo (alertas, citas) y, más adelante, las comunicaciones con el ciudadano (§3.2).

**B. Cierre del modelo de permisos** (2026-10-02) · Usuarios / Supervisión / transversal
**Hecho el 2026-12-03** (fase 2 de los bloqueantes de la 1.0, B3–B10; detalle en el CHANGELOG):
- la supervisión sola, sin atenciones, documentos ni informes del backoffice, y con el resumen de las prestaciones activas;
- alta y baja con otro rol;
- el plan principal y la referencia, solo para la supervisión adscrita;
- tipos de slot solo para `adm_sistema`;
- aprobación de roles en la misma UO;
- avisos, escalada y seguimiento para la UO padre.

Queda de este bloque:
- Aprobación de roles: un supervisor que es `adm_usuarios` puede aprobar lo que asignó él (solo `adm_sistema` tiene esa restricción); con un solo `adm_sistema`, nadie resuelve sus asignaciones (caso #41). Nombrar un segundo `adm_sistema` o cambiar el reparto.
- Tipos de slot por tipo de centro (B8, segunda parte): fase 5 de los bloqueantes.

Trabajo asociado (conviene hacerlo de una vez, después de decidir):
- **Autorización solo en policies** (2026-12-01) · transversal. 118 comprobaciones fuera de las policies (100 por rol, 11 de ámbito por rol, 7 por el nombramiento de director). Fase 1 (sin cambio de acceso): todo a policies y test de arquitectura con excepciones que solo bajan. Fase 2: permisos nuevos (D-0) y decisiones que cambian el acceso (D-1 director → supervisión adscrita, D-2 ficha y `adm_sistema`, D-3 rutas `role:intervencion`, D-4 tipo de atención y `consulta_basica`, D-5 semana tipo sin ámbito). Instrucciones: `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`.
  - **Fases 1 y 2 hechas** (2026-12-01): D-0 a D-5 aplicadas (`DS-2026-12-01-09` a `14`), TF-AUT-01 a 16 en verde. Propuestas abiertas: `PD-2026-12-01-02` a `05`.
  - Queda: `AmbitoUsuario::uoIdsProtegidos()` (L109) decide el ámbito ampliado de RN-17 por el rol `intervencion`, sin permiso propio; es punto único y excepción de TF-AUT-01. Decidir si pasa a un permiso.
  - Queda (decisión): `HistoriaSocialPolicy::view` sigue dejando pasar a `adm_sistema` por la consulta libre (tiene `historia.leer`); lo que le cierra la Historia Social son las rutas (`historia.acceder`, TF-AUT-15). Cerrarlo también en la policy (exigir `historia.acceder` en `view`, o quitar `historia.leer` a `adm_sistema`) puede cambiar lo que ve en el backoffice («Ver documento», informes). Revisar con el desarrollador.
  - Quedan fuera de esta tarea los roles dentro de policies de la categoría P (`CiudadanoPolicy` L122/L146/L201, `HistoriaSocialPolicy` L117/L121/L136/L164, `InscripcionSesionPolicy` L58).

- **Configuración de supervisión global** (2026-12-01) · Supervisión. `ConfiguracionCentroPage::guardar()` escribe el modo de agenda y los umbrales del panel con `ConfiguracionService::set()`, que es global: la supervisión de un centro cambia el modo de agenda de todos. Además autoriza por ámbito (`uoSubtreeIds`), no por la regla de D-1. Visto al añadir el bloque de intervención comunitaria (DS-2026-12-01-18). Decidir si pasan a ser del centro.

- **Intervención comunitaria: pendientes de la v1** (2026-12-01) · Comunitaria. (1) Prueba en staging con el CIAM Puente de Vallecas (datos `TEST_CIAM` cargados): circuito completo con `dir.ciam`, `psicologa.ciam`, `abogada.ciam` y `aux1.ciam`. (2) Reuniones periódicas (series o «repetir»): fuera de la v1. (3) Avisos por reuniones o sesiones sin cerrar: hoy solo se listan como pendientes de cerrar. (4) Los tests de mundos demo no ejercitan la sección `comunitaria` (en la BD de test el CIAM no tiene el módulo y se omite); se probó con la carga real. (5) Editar las entidades participantes de un espacio (hoy solo se muestran). (6) «Nueva reunión comunitaria» del cuadrante lleva a la portada: valorar un selector de vínculo en la propia pantalla de reunión. (7) Adjuntar documentos a las reuniones (orden del día, acta firmada, materiales), con la custodia de `Documentos`: aplazado por el desarrollador al añadir objetivos, orden del día y acta en texto libre (DS-2026-12-01-19). (8) Los datos «Prueba CIAM» no rellenan objetivos, orden del día ni acta.

**Filtro «Tipo de hueco» de la agenda del centro, muerto desde B17** (2026-12-04) · Agenda. `AgendaCentroPage::opcionesTipoSlot()` lee `horario->tiposSlot()`, pero desde la rejilla única (fase 5, B17) ninguna pantalla ni seeder enlaza tipos de slot al horario. El filtro no sale nunca, tampoco en modo estándar. Decidir si se retira (`tipoSlotId`, `FiltrosAgendaCentro::tipoSlotId`, el bloque de la vista y la relación `HorarioCentro::tiposSlot`) o si se alimenta de los tipos de slot permitidos del tipo de centro (B8). Cambia §5 de la agenda del centro. TF-AGC-31 ya no lo comprueba.

**Agenda del centro para `consulta_basica`** (2026-12-01) · Agenda. En lugar de la agenda propia (que `consulta_basica` no tiene), ver la agenda del centro con todas las citas y sus propios eventos internos. Hoy solo existe la lista del día de la bandeja de citación; el cuadrante es de supervisión y de turnos. Opciones analizadas: (a) entrada de menú a esa lista; (b) pantalla semanal del centro por profesional con permiso propio (p. ej. `agenda.ver_centro`), policy, solo la etiqueta pública del tipo de cita y protegidas solo desde su centro. **Pendiente de que el desarrollador lo vea con Claude Web y actualice el módulo de agenda** (DS-2026-12-01-20).

**Prescripciones históricas de `aux1.ciam` en «Prueba CIAM»** (2026-12-01) · Demo. Las 10 ciudadanas de participantes en actividades conservan en la BD compartida las prescripciones que hizo `aux1.ciam` cuando tenía `intervencion`; el YAML ya las asigna a `ts3.ciam`, pero la carga es idempotente y no las rehace. Para igualarlas habría que retirar esas prescripciones y volver a cargar el mundo; no se ha hecho (DS-2026-12-01-20).

**C. Personas protegidas** (2026-11-18) · Ciudadanía / Agenda / Documentos
- Ninguna pantalla marca `colectivo_extra_protegido` (el indicador que manda en RN-17); el alta VVG pone `es_vvg` pero no la protección. Decidir quién lo marca y dónde.
- La agenda no enmascara: la cita de una persona protegida con encargo cerrado sigue mostrando su nombre.
- Documentos compartidos: con la regla provisional («quien pueda ver al menos una persona vinculada»), un documento compartido entre una persona protegida y otra que no lo es se abre por la no protegida.

**D. Datos cifrados: auditorías antiguas y búsqueda** (2026-06-01) · Ciudadanía / Auditoría / seguridad
- Las filas antiguas de `audits` tienen en `datos_antes` valores descifrados (fichas, `Ciudadano`…). Decidir si se cifran o se purgan (la tabla se trata como inmutable).
- Índice de búsqueda sobre campos cifrados (blind index o tokens con hash). Hoy `BuscarCiudadanoPage`, el panel de redacción de Mensajes y el buscador de Intervención cargan ≤ 500 registros y filtran en PHP: **con el volumen de producción no encontrarán a todas las personas.** Lo necesitan también `MotorMatching` (`fecha_nacimiento_hash`) y el filtro por ciudadano de la auditoría de accesos.

**E. Agenda: cuadrantes y slots** (2026-11-16) · Agenda
- Un cuadrante publicado no incorpora al personal nuevo (`regenerar()` solo en borrador; `agenda:publicar-cuadrantes` no toca centros con cuadrante). Quien llega a mitad de mes no tiene huecos hasta el siguiente. Decidir cómo añadir líneas y huecos sin tocar las citas.
- Con varios tipos de slot enlazados a un horario, el materializador crea huecos superpuestos y un profesional podría recibir dos citas a la vez. Decidir cómo reparte el cuadrante las franjas entre tipos.
- **Anular un cierre no repone los huecos** (2026-11-29, fase 4 de low hanging fruit): la decisión 0.8 bis suponía que «volver a publicar» los recupera sin duplicar, pero publicar un cuadrante ya publicado no hace nada y `SlotMaterializadorService` inserta sin mirar lo que hay (llamarlo otra vez duplicaría). Si el cuadrante de las fechas del cierre ya está publicado, esos días se quedan sin huecos. Mismo problema de fondo que el personal nuevo: materializar los huecos que falten de un día o de una línea sin tocar los existentes. La confirmación de «Anular cierre» lo avisa.

**F. Firma de informes** (2026-11-16) · Documentos
- **Hecho el 2026-12-03 (B18, fase 6):** el DNI o NIE del titular del certificado tiene que ser el de la ficha del autor (`profesionales.dni`, cifrado). Detalle en el CHANGELOG.
- **Tarea manual antes de probar en staging:** rellenar el DNI de los 18 profesionales (Profesionales en el backoffice, o «Mi equipo»). Sin él, nadie puede subir un informe firmado (`DS-2026-12-03-04`).
- Después de la 1.0 (B18): cadena de confianza (FNMT/@firma, CRL/OCSP; valorar el servicio @firma de la AGE), número de colegiado (`informes.numero_colegiado_firmante`) y AutoFirma integrada (preparada, `DOCUMENTOS_AUTOFIRMA_ACTIVA=false`, `decisiones-tecnicas.md` §17).
- **PISO con firma digital** (2026-12-03): hoy el PISO firmado es un escaneo manuscrito y no se le comprueba el titular (`DS-2026-12-03-13`). Si llega a firmarse con certificado, aplicarle la comprobación de B18 sin normalizarlo a PDF/A (rompería la firma).

**G. Custodia de documentos** (2026-09-25) · Documentos
- **Hecho el 2026-12-03 (B19 y B20, fase 6):** la retención `intervencion_cerrada` se crea al cerrar la Historia Social y se levanta al reabrirla. La clave maestra se lee de un fichero (`DOCUMENTOS_CLAVE_MAESTRA_FICHERO`) y existe `documentos:rotar-clave`. Detalle en el CHANGELOG.
- **Historias cerradas antes del 3 dic sin retención** (2026-12-03): son 20 en la BD compartida, y por decisión (`DS-2026-12-03-13`) no se retienen. Si alguna se reabre y se vuelve a cerrar, entonces sí.
- **Staging con la clave en el fichero:** pendiente de crear `/etc/vida/clave-documentos`, que necesita `sudo` (ver SESSION).
- Proveedor de la clave maestra en producción (KMS o HSM): en la 1.x (B20).
- Condiciones para cerrar una historia (p. ej. sin actividad en X tiempo): «más adelante seguramente» (`DS-2026-12-03-05`). Hoy solo se exige no tener prescripciones en curso.

**H. ENS** (2025-05-13) · transversal
- La entrada original lo ligaba a la adopción por otros ayuntamientos, pero el ENS (RD 311/2022) se aplica a todo el sector público, el Ayuntamiento de Madrid incluido. Determinar con IAM la categoría del sistema y revisar las medidas. Varias entradas de este bloque le sirven de base: auditoría de autenticación, clave maestra, auditorías en claro. La ENI sí puede esperar a que haya adopción.

**I. Entornos y seeders** (2026-09-24) · Infraestructura
- **Local y staging comparten la BD `vida`.** Aplazado el 11 nov «hasta cerrar la 1.0»: decidir ahora (p. ej. `vida_dev`). Mientras tanto: nada de `demo:reset`, `migrate:fresh` ni `db:seed` desde local.
- **Hecho el 2026-12-04 (B23):** `PrestacionesSeeder` carga la Guía 2026 creando solo lo que falta, también las categorías.
- **Objetivos generales del seeder distintos de la guía** (2026-12-04) · Prestaciones. `CatalogosSistemaSeeder` carga `prestacion.objetivo_general` con etiquetas propias. Por ejemplo, «02 Inclusión social y empleo», donde la guía dice «Inclusión. Atención de necesidades básicas». Valorar cargarlos de la guía, como las categorías. *(El 7 dic `CatalogosSistemaSeeder` pasó a crear solo lo que falta, `DS-2026-12-07-01`: ya no pisa las de staging.)*

**Baja de actividades:** confirmada el 2026-12-03 (C1, `DS-2026-12-03-10`). Documentada en `modulo-centros.md` (`PD-2026-12-03-18` aplicada).

## 2.2 Preparación de producción

Hecho el 2026-12-07 (fase 7 de los bloqueantes): cron.d y systemd en `deploy/`, `sistema:vigilar` y el runbook en `docs/puesta-en-produccion.md` (`PD-2026-12-07-01` y `02` aplicadas). Lo que queda son tareas del montaje del servidor, recogidas en la checklist del runbook:

- **Revisar el runbook con el Delegado Digital** (criterio de finalización 4).
- **Staging:** añadir `sistema:vigilar` al crontab de `jupiter` (`17 * * * * cd /var/www/vida-project/vida && php artisan sistema:vigilar >> /dev/null 2>&1`). Decidir si staging pasa también a cron.d y systemd, o sigue con crontab y PM2 hasta producción.
- **Correo de la vigilancia** (2026-12-07) · Sistema: `sistema:vigilar` solo avisa en VIDA y en el log. Cuando se active el correo (B1), enviar también un correo a `adm_sistema` con los fallos nuevos.
- **Hecho el 2026-12-07 (runbook de datos iniciales):** `DatosInicialesSeeder`, catálogos de centro separados (`CatalogosCentroSeeder`) y seeders de tipo (a) que solo crean lo que falta. Queda: que `UsuariosSeeder` y `DatabaseSeeder` se nieguen a correr con `APP_ENV=production`, como `demo:*`.
- **Aplicar `PD-2026-12-07-03` y `04`** (2026-12-07) · Despliegue: inventario de datos iniciales, «Configuración mínima para que un centro funcione» y checklist en `docs/puesta-en-produccion.md`; la vigilancia de configuración en §8 bis y en `decisiones-tecnicas.md` §18.
- **Otras comprobaciones de configuración para `sistema:vigilar`** (2026-12-07, `DS-2026-12-07-03`, pendiente) · Sistema: ningún colectivo protegido activo; ningún tipo de plan activo o sin principal; prestaciones activas sin tipos de centro. Fallan sin avisar. No se añaden sin confirmación.
- **UO funcional de los tipos de centro en producción** (2026-12-07) · Centro: `TiposCentroSeeder` cuelga de la UO raíz los tipos cuya UO funcional prevista no existe. `MigracionTipoCentro::UO_FUNCIONAL` busca nombres de UO de Madrid en el código. Tras crear la estructura real, `adm_sistema` tiene que asignar la UO funcional a cada tipo (checklist del runbook, `PD-2026-12-07-03`).
- **Callejero:** primera importación en producción y luego `geocoder.proveedor = callejero` (la migración `2026_11_25_100004` solo lo activa si ya está cargado).
- **Servidor:** `StreamMaxLength` de clamd mayor que el tamaño máximo de subida; reglas AppArmor de qpdf y gs en `/etc/apparmor.d/local/` (comprobarlas tras cada `apt upgrade` o cambio de versión; detalle en `modulo-documentos.md` §3); `APP_DEBUG=false`.
- **Catálogos y configuración real:** revisar a mano las vías de acceso y los tipos de centro de las 113 prestaciones; unidades tramitadoras reales de las prestaciones de expediente externo (hoy «centro de solicitud»), con formularios y documentos exigidos; centros reales con tipo, ámbito y modo (todos los del mismo tipo con igual modo, ventana y segmentos, o el paso 3 de tipo-centro aborta).
- **Retirar las herramientas de prueba del área jurídica** (`HerramientasPruebaAreaJuridicaSeeder`: ficha, escala `prueba_riesgo_vivienda` y plantilla) o sustituirlas por las reales.

## 2.3 Pruebas en staging, ronda 2

**Propuesta de la fase 7 de los bloqueantes (2026-12-07), pendiente de confirmación.** No se ha añadido nada al guion: el guion de 90 casos (`docs/guion-pruebas-staging-2026-11.md`) y los resultados de la ronda 1 no están en el repositorio, así que la lista de casos que se repiten sale de lo que consta aquí y en `2026-11-correcciones-staging-ronda1.md`. Hay que completarla con el guion a mano.
- **Repetir:** INF-01, INF-08, EST-02 a EST-09, EST-12, VEN-01 a VEN-05, CBA-01 y CBA-21, y los de abajo de la ronda 1 (preferencia de inicio, fases 4 a 6).
- **Casos nuevos propuestos, por fase de los bloqueantes:**
  - *Contraseñas (fase 1, B2):* contraseña asignada por `adm.usuarios` → al entrar solo se abre «Cambiar contraseña»; 5 contraseñas erróneas seguidas → «Demasiados intentos fallidos…», también en `/admin`. Sin correo (B1 aplazado): ningún caso de recuperación por correo.
  - *Permisos (fase 2):* `coo.ciam` solo ve «Prestaciones activas», sin «Historial de atenciones», y en `/admin` no tiene Documentos, Informes ni Tipos de slot; `dir.ciam` tiene «Alta de ciudadano/a» y la ficha completa.
  - *Protegidas (fase 3):* `ts1.ciam` marca la protección especial con motivo; `dir.ciam` la retira; `aux1.ciam` ve en la bandeja de citación a una protegida de otro centro sin nombre, documento ni teléfono; el nombre en la agenda sigue `nombreEnAgenda()`; un documento compartido por dos personas sigue a la más restrictiva.
  - *Búsqueda (fase 4):* «garc» y «garc lop» encuentran por el principio de las palabras; con menos de 3 letras, aviso; la fecha de nacimiento filtra.
  - *Agenda (fase 5):* la duración de la cita sale del tipo de centro; un ajuste del cuadrante («Descanso», martes 10:15, 15 min) cambia la agenda desde el día siguiente y, con una cita en esa hora, el aviso la lista; al verificar el perfil horario, el profesional entra en el cuadrante publicado.
  - *Documentos y firma (fase 6):* «DNI o NIE» en Profesionales; firmar sin DNI → «Para firmar informes hace falta tu DNI o NIE…»; un PDF firmado con el certificado de otra persona se rechaza; «Cerrar historia» con prescripciones en curso avisa, retiene los documentos y «Reabrir historia» levanta la retención.
  - *Vigilancia (fase 7):* tras añadir la línea al crontab de staging, `php artisan sistema:vigilar` da «Todo en orden.»; con el planificador parado más de una hora, `adm_sistema` recibe un solo aviso «Vigilancia del sistema: el planificador no se ejecuta».

Repetir INF-01, INF-08, EST-02 a EST-09 y VEN-01 a VEN-05 tras la ronda 1. Añadir:
- Preferencia de página de inicio con `dir.ciam` y `dir.css`; `coo.ciam` ve la ficha en lectura sin documentos ni enlace a la HS.
- Fase 4: `consulta_basica` y `tramitacion` adscritos a un centro (buscador, ficha, alta, relaciones, citación, retirada de documento).
- Fase 5: informe desde la HS (vista previa, PDF, firma con AutoFirma de escritorio, subida, anulación); PISO firmado desde el plan principal.
- Fase 6: vincular prestación a actividad, inscritos, cancelar sesión, baja de actividad; «Inscribir en actividad»; «Prescribir recurso» → sesión.
- **Probar en staging: agenda del centro, perfil ventanilla** (2026-12-02) · Agenda. Con `aux1.ciam` (`consulta_basica`), menú Citación → «Agenda del centro» (`/citacion/agenda`), semana del 7 y del 14 de diciembre en el CIAM Puente de Vallecas (datos `TEST_CIAM` del paso 4): el evento del 10 sale como «Reunión de equipo», sin título; la cita de «Lucía Prueba Protegida» del 11 con nombre (su centro, F4-1); «No disponible hasta 16/12» para `ts2.ciam` del 14 al 16; `aux1.ciam` (solo `consulta_basica`) no sale en la rejilla ni tiene huecos, porque no tiene cita (`DS-2026-12-02-12`). Dar cita en un hueco libre (canal teléfono), reprogramar en modo mover con motivo, cancelar con «Abrir solicitud nueva», buscar la cita de una persona y «Ver en la agenda»; reserva de urgencias solo con «Urgente». Con la supervisión del CSS Entrevías (`dir.css`), la cita de «Elena Prueba Protegida» del 15 con nombre, y el CIAM por URL (`?centro=13`) da 403. Con `dir.ciam` (supervisión), lo mismo y elegir la agenda como página de inicio. Con `ts1.ciam` solo (`intervencion`), la entrada no aparece. **Semana resumida** (2026-12-03): en la semana del centro, cada celda con «N libres», la barra de ocupación, «N citas» y «Primer hueco»; en el modo mover, «N propuestos»; sin leyenda ni interruptores. **Ventana del día** (2026-12-03): clic en una celda → ventana con el día de ese profesional; una cita abre su detalle y un hueco libre, dar cita; Esc o la X la cierran. **Día del centro** (2026-12-03): sin columna de horas; el hueco libre solo con hora e icono, la cita con hora y nombre; el título de un bloque sin partes repetidas; la reserva de urgencias en rojo suave sin rayas. Cabeceras de columna en azul con texto blanco. **Roles con cita** (2026-12-02): en Filament, Tipos de centro → CIAM → «Citas», quitar `intervencion` y comprobar que la agenda del CIAM se queda sin profesionales y que la bandeja no ofrece huecos; volver a marcarlo.

---

# 3. 🚀 VERSIÓN 1.x / 2.0

## 3.1 Versión 1.x — evolución de lo que ya existe

**Historia Social**
- **Gestión de colectivos** (2026-11-30, Ciudadanía): catálogo de colectivos más allá de los calculados de la cabecera de la persona (C3: «Mujer», «Menor», «Mayor de 65»), con reglas de asignación y su uso en filtros, estadísticas y la cabecera. Cuidado con los que sean datos de salud (discapacidad, dependencia) o especialmente protegidos. Origen: cabecera de la persona, 30 nov 2026.
- **Valores de `ciudadanos.sexo` fuera del catálogo** (2026-11-30, Ciudadanía): el catálogo `ciudadano.sexo` es `M` (Masculino), `F` (Femenino) y `D` (No especificado), pero en la BD compartida hay una fila con `H` y `CiudadanoFactory` genera `hombre`/`mujer`/`otro`. La cabecera solo trata `F` como «Mujer». Normalizar los datos y la factory.

**Supervisión**
- Pantalla «Ciudadanos del centro» (EST-08): listado filtrable con cita pendiente, última atención, plan activo y colectivo; sin acceso a la HS salvo con `intervencion`.

**Encargo profesional**
- Anular un informe firmado desde el encargo (misma regla que `InformesHistorial`).
- Reasignar un encargo aceptado (hoy se anula y se encarga de nuevo).
- Pre-relleno de fichas y serie temporal de escalas en la valoración y el encargo; desde un encargo, solo lo del propio profesional (EA-8).

**Fichas**
- Mínimo y máximo en campos `numero` (`anio_llegada_espana`, `numero_pagas`): schema de `TipoFicha`, `TipoFichaResource`, `<x-ficha.campos>` y `ValidadorDatosFicha::validarTipos()`.
- Visibilidad condicional de campos (citada en el docblock de `TipoFicha`, sin implementar).

**Solicitudes, prestaciones y recursos**
- Listas de espera: por sesión en actividades (F6-3) y de prestaciones con plaza (`modulo-solicitudes-expedientes.md` §8), diseñadas juntas.
- Reasignar una solicitud tomada (TF-SOL-12).
- Prescripciones de plaza abiertas desde Recursos: sin prestación, no crean prestación de la persona.
- Aviso cuando la persona se queda sin inscripciones en una actividad (F6-10).
- Auto-asignar la primera plaza libre al prescribir (hoy `plaza_id` queda nulo).
- Retirar documentos subidos por error fuera del día (`CicloVidaDocumentoService::retirar()` ya existe).

**Informes**
- Fuentes automáticas sin resolver (`ciudadano.unidad_convivencia`, `historia_social.prestaciones_historico`, `historia_social.plan_activo`, `escalas.historico_barthel`) y merge tags a «—» (expediente, plan, centro, colegiado) en `construirMapaValores()`.
- Parámetros por UO con resolución jerárquica, como `EstiloInforme`.
- Modelos de informe por tipo de centro.

**Agenda y citas**
- Onboarding de un centro nuevo: configuración mínima, comportamiento sin `HorarioCentro`, tipo de slot «Cita» automático en `modo_agenda = basico` (`tipos_slot` no tiene código).
- Enlazar las citas del cuadrante del supervisor con su detalle.
- Perfil horario por defecto con pausa (hoy, de apertura a cierre: 45 h/semana en el CIAM).

**Mensajes**
- Alertas «a cualquiera del colectivo» (el primer reconocimiento cierra las demás) y avisos por cargo (nuevo `destinatario_type`).
- Destinatarios que dejan la UO: ¿se traspasan o cierran sus alertas pendientes?

**Atención y Ciudadanía**
- `RegistroAtencion`: tipo actividad (¿genera registro la asistencia a una sesión?), tipo contacto (llamadas de seguimiento) y código visible de Primera Atención («PA-2026-001234»).
- Alta rápida desde el modal UC con contexto prerrelleno y vuelta al modal.
- Menú ⋯ contextual del expediente.
- Al restaurar un ciudadano dado de baja, ¿se reactivan sus vínculos a documentos?

**Documentos**
- Abrir versiones anteriores sustituidas; panel de documentos en planes y valoraciones.
- Accesos a documentos compartidos en la traza de cada TSR.
- PDF/A validado con veraPDF y OutputIntent explícito.

**Tipo de centro**
- Traslado en bloque de personas y casos al crear un tipo o mover prestaciones.
- Vista pública del centro (denominación vigente, tipo, UO funcional).
- Cargos habituales por tipo como ayuda al alta de profesionales.

**Frontend**
- **Deuda menor tras las páginas grandes** (2026-11-30; encargo cerrado: fases 1 a 6 en `master`, ver `CHANGELOG-112026.md`). `PlanPage` (927 líneas) conserva las fichas del diagnóstico y las firmas porque la creación del plan y la activación dependen de ellas; `FichaCiudadanoPage` sigue en 732. Hechos el 2026-12-01: quitar participante (cierra la participación con `fecha_fin`) y la autorización de `DerivacionesPlan` (trait `SeccionDePlan`). También el 2026-12-01, `EncargosProfesionales` autoriza historia y plan en cada petición. Con el plan activo, objetivos, compromisos, participantes y firmas no piden motivo (alcance decidido el 30 nov; revisar con el Delegado Digital si se quiere ampliar).
- Polling más ligero para los toasts (solo el contador; no volver a Alpine con `wire:ignore`).
- Tests de navegador (Dusk o Playwright): morph de Livewire con Alpine, panel de redacción, pantallas estrechas.
- Customizador de marca: color primario, secundario y tipografía en Filament y Livewire (el logotipo ya existe).

**Deuda técnica**
- Fusionar `App\Services\HistoriaSocialService` en `Modules\Intervencion\Services`.
- `Ficha` con doble vínculo (`historia_id` y `valoracion_id`): dejar una sola fuente.
- Centro obligatorio en el modelo de plan cuando factorías y demo lo den; `PlanPage::asignarTipoPlan()` al servicio.
- Symfony fijado a `^7.4`: quitar las restricciones al migrar a Laravel 13.

**Demo**
- Agenda mínima y citas en los mundos demo (`TrayectoriaNueva`, `TrayectoriaActiva`).
- `demo:load` crea prescripciones sin inscripción ni aforo: pasar por `PrescripcionService::crear()`.
- Purga por etiqueta (`TEST_CIAM`): orden de borrado, soft/hard delete, pivotes no registrados, `inscripciones_sesion`.
- TF-DEMO-08 a 12 en una suite separada sin `RefreshDatabase`.

**Otros**
- Requisitos de acción y tareas guiadas (`propuesta-requisitos-y-tareas-guiadas.md`, con apartados «Por decidir»; dependencias resueltas).
- Licencias de las escalas Zarit ZBI y GDS de Yesavage (`modulo-escala.md` §7.2).
- Adaptador real de la BDC: decidir si hace falta ahora que el callejero da los códigos en Madrid.

## 3.2 Versión 2.0 — funcionalidades nuevas

- **Integraciones:** Cita Previa (contrato, mapeo de servicios, reconciliación, canales de cita por tipo de centro; `modulo-citas.md` §11); gestor de expedientes (endpoint de avisos sobre `SolicitudPrestacionService::procesarAviso()`); proveedores para el inicio efectivo; directorio corporativo si no entra en la 1.0.
- **Comunicaciones con el ciudadano:** canal oficial bidireccional (carpeta ciudadana, SMS, correo), notificaciones y recordatorios de cita con la etiqueta pública del tipo; portal del ciudadano (CSV, representantes); remisión a otras administraciones. Depende de §2.1 A.
- **Analítica y cuadro de mandos:** carga por UO, demanda, prestaciones, indicadores de citas (`cita_eventos`) y de prestaciones, cofinanciación e HSU. BigQuery tendrá que descifrar en la aplicación (`fichas.datos` va cifrado).
- **Datos abiertos y extracciones anonimizadas:** valor K por perfil, exclusión de colectivos protegidos (VVG, PSH), generalización de la ubicación de las PSH y validación formal del k-anonimato por el DPD (bloqueante solo para activar `datos_abiertos`). Sandbox de API cuando haya un integrador real.
- **Asignación avanzada** (`modulo-asignacion.md` §11): PSH por coordenadas de pernocta y equipos de calle, zonas por profesional, cambio a petición y cupos, fórmulas mixtas, revisión de secciones censales y reasignación por NDP.
- **Seguridad avanzada:** alertas por patrones anómalos de acceso; exportación a SIEM.
- **IA** (principio 3.9: consulta, nunca modifica): asistente conversacional con los permisos del profesional y log de consultas; propuesta de cuadrantes a partir de la demanda histórica.
- **Espacios:** conflictos de sala con bloqueo real y aforo de sala frente a inscritos.
- **Genograma** (bloqueado por `tipo_dinamica`, `fecha_fallecimiento` y nodos ligeros; `modulo-ciudadania.md` §8).
- **Protocolos estructurados** por tipo de centro.
- **Editor de texto enriquecido** empaquetado con Vite (tablas, variables), sustituyendo el `contenteditable` con `execCommand`.

---

# 4. 🧹 MENORES

**Interfaz y textos**
- Fecha abreviada «14 mar. 2026» frente a «14 abr 2026» del design system: helper común o actualizar el design system.
- `ui:auditar` no detecta ternarios en `class="{{ }}"`; queda uno en `recursos-page.blade.php` (pasarlo a `Tono`).
- `abort(403, 'mensaje')` en informes, documentos, configuración de UO y equipo: pasar a `ActuacionNoPermitida` si alguno debe enseñar su motivo.
- Fichas de valoración del tipo: el formulario no distingue «todas» de «ninguna elegida».
- Colores por tipo de centro en la barra superior.
- Toasts en el backoffice Filament.
- «Aprobaciones» fuera del menú de Supervisión (decidido el 11 nov; reconsiderar si no la encuentran).

**Auditoría («Últimos accesos», usabilidad del 27 nov)**
- Una escritura puede dar varias filas (una valoración crea `Valoracion` y `Ficha`; cancelar una prescripción de sesión da de baja también la inscripción): el widget no las agrupa, igual que las consultas repetidas.
- En el detalle, los identificadores (plaza, plan, prestación…) no se traducen a nombres (`campos_ocultos`); resolverlos en `CambiosAuditoria` si hace falta.
- La unidad de convivencia se audita sin `ciudadano_id` (es de varias personas): sus cambios no salen en «Últimos accesos» de ningún miembro, solo en el visor de supervisión. Las citas y las asignaciones de referencia no pasan por `audits` (tienen historial propio); las cancelaciones anteriores al 27 nov no se reconstruyen.

**Lógica de borde**
- Bajas: la adscripción cerrada hoy sigue vigente hasta el final del día; las citas que bloquean la salida se cuentan desde hoy sin mirar la hora; «Repartir casos» puede llevar a otro centro si el supervisor tiene varios.
- Desactivar no deja entrada en `audits` (solo `desactivado_en`/`desactivado_por_id`); reactivar sí (`reactivacion`, 29 nov). Igualarlo si la auditoría de usuarios lo pide.
- Aprobar roles desde Filament (29 nov): `UsuarioResource` solo se abre a `adm_sistema` y `adm_usuarios`, así que la supervisión sola sigue en Supervisión → Aprobaciones. Abrirle la ficha en lectura si lo piden.
- Alerta a «supervisión de la UO» sin destinatarios si la persona con plaza no tiene historia.
- Vías con cifras («Cañada Real Sector 6») mal analizadas en texto libre (con el autocompletado van bien).
- Haversine en PHP en `PrescribirRecursoModal::opcionesDestino()`: PostGIS si hay más de 100 colecciones.
- R5 de bootstrap da por usada una clase que coincide con un nombre de vista o ruta.

**Catálogos a la espera de ficheros**
- `comun.pais` sin `equivalencias.ine` (con el fichero de IDA-Padrón entra Taiwán) y sin claves especiales OACI (`XXA`, `XXB`, `XXC`, `XXX`, `XKX`; falta el PDF del Doc 9303).
- `comun.idioma` sin lenguas de signos (`ssp` solo tiene código ISO 639-3).

**Documentos: vigilar**
- Coste de `inkcov` (6–14 s por PDF grande en 1 CPU): medir con uso real; opciones `-r36` o parar en la primera página con tinta.
- TF-DOC-ING-01 (fichero de 0 bytes): no se reproduce; anotar navegador si vuelve.

**Limpieza de datos de staging**
- Ficha 14 huérfana (valoración de `tec.ciam` sin apunte); `adm1.css` con `consulta_basica` en Spatie pero no en `usuario_rol`; ciudadano con `sexo = 'H'` (corregirlo desde la ficha, no con `UPDATE`).
- Campos añadidos después a la ficha #2 «Situación de vivienda», a mano en Filament.
- 96 direcciones de texto libre sin normalizar (58 sin número, 38 fuera del callejero).
- Tras la limpieza de @demo.es: borrar `~/backups/vida-20261117-1111-antes-limpieza-demo-es.dump` cuando se confirme; 2 profesionales sin usuario; 58 historias sin los planes de los @demo.es.
- `[Demo]` `historias_sociales` sin `fecha_apertura`, `fecha_cierre` ni `sia_contacto_id`: actualizar los escenarios si se añaden.

**Documentación**
- **Fuentes protegidas y decisiones de sesión** (2026-12-01) · transversal. Claude CLI no edita `CLAUDE.md` ni `docs/`; los cambios de esos ficheros se proponen en `propuestas-docs.md` y los aplica Francisco. Cada pregunta de CLI durante el desarrollo se registra antes de aplicarla en `decisiones-sesion.md` (`DS-…`, fecha y hora de Madrid, tarea, pregunta y respuesta literales). Gancho `.claude/hooks/proteger-fuentes.py`. Falta pegar en `CLAUDE.md` el bloque §1.2 y sustituir `git add -A` del cierre de sesión. Instrucciones: `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md`.
- `instrucciones-cli-mensajes.md`: «17:30 → 09:00 del día siguiente» es incorrecto; con 4 horas laborales son las 12:00 (T-HLS-04).
