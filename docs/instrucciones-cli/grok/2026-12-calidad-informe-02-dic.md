# Instrucciones CLI — Informe de calidad del 2026-12-02: `EventoAgenda` sin lógica de servicio, parámetros de Comunitaria en el tipo de centro, un criterio para layout y rótulo y reglas del directorio sin copias

**Origen:** informe de calidad del 2026-12-02 (periodo del 1 dic, `ff602873..2409b496`), hallazgos 1, 2, 4, 5 y 6. Francisco lo leyó el 2026-12-02 («son varias cosas pero no muy graves») y pidió unas instrucciones para Claude CLI con todo excepto la regla de `CLAUDE.md` sobre commits grandes. Esa regla ya está aplicada en `CLAUDE.md` §4, punto 5 (commit `0d354ce2`) y **no** forma parte de este encargo (hallazgo 3 del informe).
**Estado:** listo. Francisco revisó el fichero el 2026-12-02 y contestó Q-1 a Q-3 (09:48), Q-5 a Q-7 (09:58) y Q-4 (10:16). Están todas decididas; las cinco tareas se hacen. La regla de comentarios de `CLAUDE.md` §2 ya está cambiada (commit `5a7aeac9`).
**Revisión 3 (10:16):** Q-4 decidida: la regla de `CLAUDE.md` §2 ya está sustituida (commit `5a7aeac9`), la tarea 5 deja de estar bloqueada y el apéndice A se retira (no hay `PD-…` de PHPDoc). **Claude CLI no toca `CLAUDE.md`.** Claude CLI no había empezado a las 10:16 (sin commits tras `c45132cc`).
**Revisión 2 (09:58):** la primera versión se subió en `3bdc3f11`; la segunda (`c45132cc`) la sustituyó tras las respuestas Q-5 a Q-7. Claude CLI no había empezado (ningún commit entre `3bdc3f11` y esta revisión). Cambios respecto a la primera: el 240 pasa a ser el tope de **duración** del evento; el tope del **desplazamiento** es otro parámetro (60 min por trayecto); el desplazamiento por defecto 30 + 30 pasa al tipo; la supervisión del centro edita los parámetros desde `ConfiguracionCentroPage`.
**Quién aplica qué:** Claude CLI toca código de aplicación (`vida/app`, `vida/Modules/*/app`, vistas de los módulos), tests y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `CLAUDE.md` ni `docs/` (el gancho lo impide): lo que tenga que ir allí va como `PD-…`.

Lee primero:

- `CLAUDE.md` §1.2 (fuentes protegidas y decisiones de sesión), §2 «PHPDoc y comentarios», «Análisis estático (PHPStan)» y «Tests» (máximo de 15 ficheros de test por ejecución), y §4 punto 5 (un commit por paso; los cambios en modelos o servicios compartidos de otro módulo van en commit propio, antes que el módulo que los usa).
- `docs/principios-vida360.md` §3.1 y §4.2 (sin valores de negocio fijados en el código) y §3.3.
- `docs/decisiones-tecnicas.md` §3.6 (el binding encuentra, la policy decide).
- `docs/modulo-tipo-centro.md` RN-04 a RN-07 (herencia: «sobrescribible», valor efectivo, propagación) y §4 (L138-L154).
- `docs/modulo-intervencion-comunitaria.md` RN-07 (L45, desplazamiento por defecto 30 + 30 desde el vínculo o el centro), §8 «Configuración» (L286–L295) y §11 (L343).
- `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md`: cómo se abre una `DS-…` y una `PD-…`.
- `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md` L169–L177 (lo que allí queda como «C: no es autorización», incluido `User::layoutOperativo()`) y `2026-12-phpstan-ci-baseline.md`. **Esta instrucción no repite nada de ellas.**
- El informe de calidad del 2026-12-02 (hallazgos 1, 2, 4, 5 y 6), que tiene Francisco; lo esencial de cada hallazgo está en este fichero.

Si lo que ves en el código no coincide con lo que dice aquí (líneas que se han movido, un test con otro nombre, un rol con otros permisos), **para y pregunta** (`DS-…`).

## Regla

1. **Sin cambio de conducta.** Todo lo de este fichero es un refactor. Los mismos tests que pasaban antes pasan después. Lo único que cambia son los sitios donde vive el código, una diferencia cosmética en el hallazgo 5 y los cambios de conducta decididos por Francisco en el hallazgo 2 (tarea 4, §4.6); todos se declaran.
2. **Un commit por tarea** (CLAUDE.md §4). Lo que toca modelos o servicios compartidos de otro módulo (aquí, `EventoAgenda` de Agenda, que usa Comunitaria) va en commit propio y **antes** que el módulo que lo usa.
3. **Los valores de negocio no se fijan en el código.** Los de Comunitaria son propiedades del tipo de centro (Q-1 a Q-3, Q-5 a Q-7). Si hace falta otro valor que nadie ha dado, es una pregunta (`DS-…`), no una decisión de implementación.
4. **Comentarios y PHPDoc: se sigue la regla nueva de `CLAUDE.md` §2** (Q-4, 2026-12-02 10:16): solo se escribe lo que el código no dice. El código nuevo de las tareas 1 a 4 la cumple desde el primer commit; la tarea 5 limpia lo anterior.

## Decisiones de Francisco (2026-12-02)

Las siete preguntas están contestadas. Registra Q-1 a Q-7 en `decisiones-sesion.md` (una `DS-…` por pregunta, con la respuesta **literal** de abajo, la hora de la respuesta y el estado `aplicada` cuando la tarea correspondiente esté hecha: Q-1 a Q-3 y Q-5 a Q-7, con la tarea 4; Q-4, con la tarea 5). Son decisiones de Francisco, no tuyas: no las reinterpretes. Si algo de lo que sigue te parece contradictorio con el código, para y abre una `DS-…`.

Respuestas de las 09:48 (Europe/Madrid):

- **Q-1 — ¿Dónde viven los valores?** «Deben ser parámetros editables, deberían ir en tipo de centro (el centro lo hereda pero puede modificarlo) y editarse en Filament.»
- **Q-2 — ¿Son estos los valores?** «En realidad no deberían tener una hora de comienzo por defecto. Deben tener una duración por defecto (1 hora para reuniones, 2 horas para sesiones)». Las horas 10:00 / 11:00 / 12:00 desaparecen; las duraciones por defecto son **60** y **120** minutos.
- **Q-3 — ¿El tope vale para cada evento y para el valor por defecto del centro?** «Parametrizado por tipo de centro, y personalizable en cada centro. Se valida en cada evento y en general en cualquier punto en el que se determine la duración de una sesión.»
- **Q-4 — ¿Relajar la regla de PHPDoc de `CLAUDE.md` §2?** Primero (09:48): «Vamos a pensar un poco en esto. De momento crea las instrucciones para Claude CLI y súbelas al repo, que así puede ir haciendo el trabajo, y nos ponemos a ver pros y contras.» Después (10:16), sobre la regla propuesta: «Me parece perfecto». La regla aprobada, ya escrita en `CLAUDE.md` §2 por Grok Bot con autorización de Francisco (commit `5a7aeac9`): «Un comentario o PHPDoc solo se escribe si dice algo que el código no puede decir: el porqué, la regla de negocio o la decisión que lo exige (citándola), un efecto secundario o una restricción no evidente, o un tipo que PHPStan necesita. No se describe lo que el código ya dice ni se ponen etiquetas redundantes como `@return void`.» **No toques `CLAUDE.md`**: ya está hecho y el gancho te lo impide. Sustituye a la regla anterior (todo método público con descripción, `@param` y `@return`, incluido `@return void`), que ya no rige.

Respuestas de las 09:58:

- **Q-5 — «Duración de una sesión» en Q-3.** «Q5 había entendido que era el tope de la sesión, el tope de desplazamiento debería ser de 1 hora por desplazamiento». Son **dos parámetros distintos**: el 240 pasa a ser el tope de la **duración de la reunión o sesión** (hora de fin menos hora de inicio), y el tope del **desplazamiento** pasa a ser **60 minutos por trayecto** (la ida y la vuelta, cada una por separado). Hoy el 240 del código es de desplazamiento: bajarlo a 60 es un cambio de conducta decidido por Francisco.
- **Q-6 — Desplazamiento por defecto del centro (30 + 30).** «Q6 pasa al tipo de centro». Hereda del tipo y se personaliza por centro, con el mismo mecanismo.
- **Q-7 — ¿Quién personaliza los parámetros en un centro?** «Q7 sí, bien visto, se pueden editar desde la opción de configuración de livewire». La supervisión del centro los edita también desde `ConfiguracionCentroPage`. Filament sigue siendo la edición de la administración.

## Paso 0 — Comprobar antes de tocar nada

```
git pull origin master
gh run list --workflow quality.yml --limit 1
```

El último run de «Calidad de código» tiene que estar en verde (en `0d354ce2` lo está, run `46842900720`). Si no, para: no empieces con el CI en rojo.

Comprueba que las líneas de abajo siguen siendo las de este fichero (se midieron sobre `master` en `2409b496`; `0d354ce2` y `5a7aeac9` solo cambiaron `CLAUDE.md`, y `3bdc3f11` y los commits `docs:` posteriores, solo `docs/` y `BACKLOG.md`). Si algo no coincide, para y abre una `DS-…`.

## Orden de trabajo y commits

Una tarea por commit, en este orden (de lo más simple a lo que toca código compartido):

1. Reglas del directorio sin copias (hallazgo 6).
2. Un solo criterio para layout y rótulo (hallazgo 5).
3. `EventoAgenda` sin lógica de servicio (hallazgo 1), en **tres** commits.
4. Parámetros del tipo de centro para Comunitaria (hallazgo 2), en commits aparte: primero Centro (columnas, valor efectivo, Filament, configuración de la supervisión), después Comunitaria y los demás sitios que los usan.
5. Comentarios y PHPDoc sin relleno en Comunitaria (hallazgo 4): **al final**, cuando las tareas 1 a 4 estén hechas y verdes, para no limpiar código que esas tareas van a mover o reescribir.

Después de cada tarea: sus tests, CHANGELOG, SESSION y push. No se acumulan tareas en un commit.

## Tarea 1 — Reglas de validación del directorio, en un solo sitio (hallazgo 6)

**Qué hay (verificado):**

- `FichaPage.php:236` (`guardarDatos()`, reglas del espacio o entidad) y `FichaPage.php:247` (`guardarContacto()`): `['form.nombre' => 'required|string|max:255', 'form.email' => 'nullable|email']`, con el atributo `['form.nombre' => 'nombre']`.
- `DirectorioPage.php:183` (`guardarAlta()`): lo mismo para `contacto.*`, con el atributo `'nombre del contacto'`.
- `DirectorioPage.php:158-160` (`siguiente()`): variante para el alta de espacio o de entidad (`datos.nombre`, `datos.tipo_espacio` / `datos.tipo_entidad` y `datos.sector`, `datos.email`), con los atributos `tipo de espacio`, `tipo de entidad` y `sector`.
- No hay Form objects de Livewire en el proyecto (solo `AltaCiudadano::rules()`), y `Data/` solo tiene DTO de agenda. Por eso la solución es una clase pequeña, no un patrón nuevo.

**Qué hacer:**

1. Crea `Modules/Comunitaria/app/Data/ReglasDirectorio.php` (`final`, métodos estáticos): las reglas del contacto, las del espacio y las de la entidad, cada una con su prefijo de campo como argumento (`form.`, `datos.`, `contacto.`) y sus nombres de atributo.
2. `FichaPage` y `DirectorioPage` llaman a esa clase en los cuatro sitios. Las reglas y los mensajes salen **idénticos**.
3. No añadas validación al servidor ni cambies `DirectorioService::exigir()`: el servicio sigue exigiendo solo lo que exige hoy.

**Tests** (nuevo `Modules/Comunitaria/tests/Feature/ReglasDirectorioTest.php`): `TF-QC-01` nombre vacío, nombre de más de 255 caracteres y correo inválido se rechazan igual en `FichaPage::guardarContacto()`, `DirectorioPage::guardarAlta()` y en el alta de espacio y de entidad; un contacto válido pasa. `[negativo]` Sin la clase, un cambio de regla en un sitio dejaría pasar en el otro: el test recorre los cuatro. Regresión: `ContactosTest`, `DirectorioTest`.

**Commit:** `refactor(comunitaria): reglas de validación del directorio en una sola clase`

## Tarea 2 — Un solo criterio para layout y rótulo del usuario (hallazgo 5)

**Qué hay (verificado en `vida/app/Models/User.php`):**

- `areaOperativa()` (L176-179): «Intervención» si `can('agenda.ver_propia')` o `can('supervision.panel')`; si no, «Consulta». Lo usa `resources/views/layouts/operativo.blade.php` L24.
- `layoutOperativo()` (L188-199): `hasRole('supervision')` → `layouts.supervision`; `! hasRole('intervencion') && hasRole('tramitacion')` → `layouts.tramitacion`; si no, `layouts.operativo`. Son las **3** excepciones de `app/Models/User.php` en `AutorizacionFueraDePoliciesTest::EXCEPCIONES` (L33-34).
- Ya existe la fuente de verdad de estos permisos: `App\Support\Superficie\Superficie::accesiblePara($usuario)` (`Supervision` → `supervision.panel`, `Agenda` → `agenda.ver_propia`, `Tramitacion` → `tramitacion.bandeja`). **Reutilízala; no inventes otra.**

**Qué hacer:**

1. `layoutOperativo()` pasa a decidir con `Superficie`: si `Superficie::Supervision->accesiblePara($this)` → `layouts.supervision`; si no tiene `Superficie::Agenda` y sí `Superficie::Tramitacion` → `layouts.tramitacion`; si no, `layouts.operativo`.
2. `areaOperativa()` usa las mismas dos superficies (`Supervision` o `Agenda` → «Intervención»). Que los dos métodos salgan de una única comprobación privada (por ejemplo, un método que devuelve qué superficies de trabajo tiene el usuario) y no de dos copias del `||`.
3. Quita la entrada `'app/Models/User.php' => 3` de `EXCEPCIONES` en `tests/Feature/Arquitectura/AutorizacionFueraDePoliciesTest.php` (el test falla si sobra). **No** toques el resto de excepciones ni la regex.

**Diferencia que existe y que no hay que ocultar:** con los permisos de `RolesSeeder` y las migraciones, el resultado es el mismo para los roles de siempre. Solo cambia un usuario con `consulta_profesional` (tiene `agenda.ver_propia`) **y** `tramitacion`: hoy ve el layout de tramitación (no tiene el rol `intervencion`); con permisos verá el operativo. Es solo el título de la barra superior (R4.2), no autoriza nada. Antes de aplicar, comprueba en `RolesSeeder` que sigue siendo así. Si hay más diferencias, para y abre una `DS-…`. Si es solo esa, aplica y apúntala en el CHANGELOG, para que Francisco la vea.

**Tests** (`Modules/Ciudadania/tests/Feature/Livewire/LayoutTramitacionTest.php`, con los usuarios de `ConsultaBasicaTestSetup`, o un fichero nuevo si no caben): `TF-QC-02` un usuario de cada rol (`supervision`, `intervencion`, `tramitacion`, `consulta_profesional`, `consulta_basica`, `adm_usuarios`, `adm_sistema`) y la tabla esperada de layout y rótulo, de modo que layout y rótulo nunca se contradigan (`layouts.supervision` e `layouts.tramitacion` no pintan «Consulta»; «Consulta» solo sale con `layouts.operativo`). `TF-QC-03` `[negativo]` un rol creado en el test con **otro nombre** pero con `agenda.ver_propia` sale «Intervención» y `layouts.operativo`: lo decide el permiso, no el nombre. Regresión: `LayoutTramitacionTest` (TF-LHF-40 y 41), `AutorizacionFueraDePoliciesTest`, `Modules/Agenda/tests/Feature/Citas/TramitacionCitasTest.php`.

**Commit:** `refactor(usuarios): layout y rótulo operativo salen de los mismos permisos`

## Tarea 3 — `EventoAgenda` sin lógica de servicio (hallazgo 1)

**Qué hay (verificado en `vida/Modules/Agenda/app/Models/EventoAgenda.php`, 517 líneas; antes de `9142ce06` eran unas 190):**

- Métodos que escriben en `slots` y consultan `citas`/otros eventos: `agregarProfesionales()` L292 (ya existía antes), `citasAfectadas()` L326, `liberarTodo()` L342, `liberarSlots()` L352 (alias de `liberarTodo()`; solo lo usa el hook `static::deleted` de L86), `liberarProfesionales()` L366, `recalcularBloqueo()` L387, y los privados `liberarEnFranja()` L432 (una consulta de «otros eventos» y otra de slots **por profesional**; hace `Slot::whereIn(...)->update(...)`) y `filtrarFranja()` L468.
- Se quedan en el modelo (no escriben fuera de él): relaciones, scopes, `franjaBloqueo()` L248, `cubre()` L408, `esDinamizadora()`, `estaCancelado()`, `validarLugarYCategoria()`, `detectarConflictoEspacio()`, `categoriaEnum()`.
- Llamadas desde fuera del modelo: `AgendaDinamizadoraService.php` L101 (`agregarProfesionales`), L80 (`citasAfectadas`), L136 (`liberarProfesionales`), L144 (`recalcularBloqueo`), L171 (`liberarTodo`); `Modules/Agenda/app/Livewire/Supervisor/EventosSupervisorPage.php` L226 (`agregarProfesionales`); y los tests `FranjaBloqueoTest` (L44, 53, 57, 67, 71, 72), `RegresionEventosTest` L49, `CalendarioTest` L46, `EventoAgendaTest` L136, 201, 285, `SlotsDisponibilidadTest` L299 y `ReunionesTest` L188.

**Decisión de diseño que ya toma esta instrucción:** el servicio se queda con **todo** lo que escribe en slots, incluidos `agregarProfesionales()` y `citasAfectadas()`, aunque el informe nombraba solo los métodos nuevos: si no, `filtrarFranja()` tendría que ser pública en el modelo. Los nombres de los métodos que ya existían no cambian.

**Qué hacer, en tres commits (CLAUDE.md §4: lo compartido, antes que quien lo usa):**

**Commit 3.1 — el servicio, con el modelo delegando.** Crea `Modules/Agenda/app/Services/BloqueoAgendaEventoService.php` (`*Service`, como `DisponibilidadService` o `SlotMaterializadorService`; si prefieres otro nombre, que sea uno solo y el mismo en los tres commits) con:

- `agregarProfesionales(EventoAgenda $evento, array $usuarioIds): array`, `citasAfectadas(EventoAgenda $evento, int $usuarioId): Collection`;
- `liberar(EventoAgenda $evento, array $usuarioIds): int`, `liberarTodo(EventoAgenda $evento): int`, `recalcular(EventoAgenda $evento, array $franjaAnterior): array`.

Mueve ahí la lógica tal cual, con estos cambios y ninguno más:

- `liberar()` carga **una sola vez** los otros eventos vigentes del día y del centro de los profesionales a liberar (con sus convocados) y decide en memoria, por profesional, si otro evento cubre el slot (`cubre()`), en lugar de una consulta por profesional. Los slots a liberar se leen en una sola consulta para todos y se actualizan en una sola sentencia. El resultado (slots liberados) es el mismo que antes. `TF-COM-27` y `FranjaBloqueoTest` son la red de seguridad.
- El comentario del porqué de `liberarEnFranja()` («un slot que cubre otro evento vigente del profesional sigue bloqueado (TF-COM-27)») se conserva.
- En el modelo, los métodos antiguos quedan como **delegaciones de una línea** al servicio (`app(BloqueoAgendaEventoService::class)->…`), y el hook `deleted` llama ya a `liberarTodo()` del servicio. `liberarSlots()` desaparece (el hook ya no lo usa).

**Commit 3.2 — Comunitaria usa el servicio.** `AgendaDinamizadoraService` (L80, 101, 136, 144, 171) llama al servicio, no al modelo. Inyéctalo en el constructor.

**Commit 3.3 — se retiran las delegaciones del modelo.** Borra `agregarProfesionales()`, `citasAfectadas()`, `liberarTodo()`, `liberarProfesionales()`, `recalcularBloqueo()`, `liberarEnFranja()` y `filtrarFranja()` del modelo y pasa a llamar al servicio a `EventosSupervisorPage` (L226) y a los tests de arriba. Quita del docblock de clase y de `use` lo que ya no se use (`Slot`, `Cita`, `EstadoSlot`, `EstadoCita`, `Collection` si procede). El modelo debe quedar en torno a la mitad de líneas.

**Tests:**

- Nuevo `Modules/Agenda/tests/Feature/Dinamizadora/BloqueoAgendaEventoServiceTest.php`: `TF-QC-04` con **dos** convocados y un solape de otro evento solo en uno de ellos, `liberar()` libera todo al que no tiene solape y deja bloqueado lo que cubre el otro evento (`TF-COM-27` ampliado a varios profesionales). `TF-QC-05` `[negativo]` con `DB::listen`, liberar tres profesionales hace el **mismo** número de consultas sobre `eventos_agenda` que liberar uno. `TF-QC-06` borrar (soft delete) un evento libera sus slots (el hook `deleted`). `TF-QC-07` el modelo ya no define los métodos movidos ni `liberarSlots()` (reflexión; falla si vuelven).
- Regresión (9 ficheros, bajo el máximo de 15): `FranjaBloqueoTest`, `CalendarioTest`, `RegresionEventosTest`, `EventoAgendaTest`, `SlotsDisponibilidadTest`, `Modules/Agenda/tests/Feature/Supervisor/UIAgendaSupervisorTest.php`, `Modules/Comunitaria/tests/Feature/ReunionesTest.php`, `ActividadesTest.php` y el test nuevo. En los commits 3.1 y 3.2 pasan sin tocar los tests existentes; en el 3.3 solo cambian las llamadas.
- PHPStan sin rutas (`composer analyse-ci`): sin entradas nuevas. No hay entradas de baseline sobre `EventoAgenda` ni sobre Comunitaria; si el refactor deja alguna sin casar, se retira.

**Commits:**

- `refactor(agenda): servicio BloqueoAgendaEventoService con la liberación en una sola consulta por franja`
- `refactor(comunitaria): AgendaDinamizadoraService usa el servicio de bloqueo de agenda`
- `refactor(agenda): EventoAgenda sin los métodos que escriben slots`

**Fuera de alcance de esta tarea:** `BACKLOG` 1.4 «Editar un evento interno no recalcula sus slots» (`EventosSupervisorPage::actualizar()`): es un cambio de conducta; el servicio nuevo facilitará arreglarlo, pero **no** se arregla aquí. Tampoco la dependencia de `EventoAgenda` hacia `Modules\Comunitaria\Models\*` (L28-29, relaciones `reunionComunitaria()` y `sesionActividadComunitaria()`), que va en sentido contrario al resto.

## Tarea 4 — Parámetros del tipo de centro para Comunitaria (hallazgo 2; decisiones Q-1 a Q-3 y Q-5 a Q-7)

**Resultado:** siete valores dejan de ser literales o propiedades «solo centro» y pasan a ser **propiedades sobrescribibles del tipo de centro**: el tipo da el valor, el centro lo hereda o lo personaliza, y se editan en Filament (administración) y en la pantalla de configuración de la supervisión (`ConfiguracionCentroPage`). Se quitan las horas de comienzo por defecto de los formularios. No hay una clase de constantes: el valor efectivo sale de `ConfiguracionEfectivaCentro`, como el resto (RN-05 de `modulo-tipo-centro.md`: la aplicación nunca lee el tipo y el centro por separado).

| Parámetro (nombre de columna a tu elección) | Valor inicial | Hoy |
|---|---|---|
| Duración máxima de una reunión o sesión (min) | 240 | No existe (el 240 del código es de desplazamiento) |
| Desplazamiento máximo por trayecto (min), ida y vuelta por separado | **60** | 240, repetido en 10 sitios (4.3) |
| Desplazamiento de ida por defecto (min) | 30 | `centros.desplazamiento_ida_defecto_min`, solo centro |
| Desplazamiento de vuelta por defecto (min) | 30 | `centros.desplazamiento_vuelta_defecto_min`, solo centro |
| Ventana de la portada (días) | 14 | Literal en `PortadaPage.php:95` |
| Duración por defecto de una reunión (min) | 60 | No existe (hay hora de inicio y fin fijas, 10:00–11:00) |
| Duración por defecto de una sesión (min) | 120 | No existe (10:00–12:00 fijas) |

### 4.1 Qué hay (verificado en `master`, `3bdc3f11`)

| Valor | Dónde | Notas |
|---|---|---|
| Desplazamiento máximo, 240 min | `VinculoService.php:176-180`; `FichaPage.php:295-296` y `ficha-page.blade.php:286,291`; `CentroService.php:116-120`; `CentroResource.php:203,206` (`maxValue(240)`); `ConfiguracionCentroPage.php:260-261` y `configuracion-centro-page.blade.php:91,96`; `form-evento.blade.php:52,56` (solo `max` del navegador) | Los de `CentroService`, `CentroResource` y Supervisión no los citaba el informe |
| Desplazamiento del propio evento | `EventoAgenda.php:107-109` (solo rechaza negativos); `AgendaDinamizadoraService.php:256-260` (solo negativos) | Sin tope en el servidor |
| Desplazamiento por defecto del centro (30 + 30) | `centros.desplazamiento_*_defecto_min` (migración `2026_12_01_200002`, `NOT NULL default 30`); `Centro.php:57-58,108-109,118-119`; `VinculoService.php:145-146` (`desplazamientoPorDefecto()`); `CentroResource.php:201-206` (`default(30)`); `ConfiguracionCentroPage.php:79,82,472-473`; `CentroService::CAMPOS_DEL_DIRECTOR` L84 | |
| Duración del evento | `AgendaDinamizadoraService.php:231` (solo exige fin posterior a inicio) y `:266-267` (guarda `hora_inicio`/`hora_fin`); `DatosEventoComunitario.php:31-32,65-66`; `FormularioEventoComunitario.php:65-66,87-88`; `form-evento.blade.php:20,24` | Sin tope |
| Ventana de la portada, 14 días | `PortadaPage.php:95` (`addDays(14)`); textos fijos en `PortadaPage.php:24` y `:87` y `portada-page.blade.php:33` («(14 días)») | |
| Hora por defecto de la reunión (10:00–11:00) | `ReunionPage.php:97-98` | El informe decía 10:00–12:00 |
| Hora por defecto de la sesión (10:00–12:00) | `ActividadPage.php:204-205` | |

### 4.2 El mecanismo que hay que reutilizar (no inventes otro)

El precedente exacto es `intervencion_comunitaria` (sobrescribible: valor en el tipo, `null` en el centro hereda) y, para la parte de edición, `protocolo`. `docs/modulo-tipo-centro.md` RN-04 («Sobrescribible: el tipo da el valor por defecto; el centro puede sustituirlo»), RN-05 y RN-07 y §4 son las reglas. Cada pieza, con su modelo en el código:

1. **Columnas** (migración nueva; modelo: `database/migrations/2026_12_01_200002_intervencion_comunitaria_en_tipo_y_centro.php`): en `tipos_centro`, un `smallInteger` no nulo con el valor inicial como defecto; en `centros`, el mismo campo `nullable` (null = hereda). Los nombres de las columnas los eliges tú; `down()` las quita.
2. **El 30 + 30 por defecto (Q-6) ya está en `centros` como `NOT NULL default 30`.** La migración crea las dos columnas en `tipos_centro` (defecto 30), hace las de `centros` nulables y quita su defecto, y convierte los datos así: en cada centro, **un valor igual al del tipo (30) pasa a `null` (hereda); uno distinto se queda como está (personalizado)**. Es la opción que no cambia nada visible hoy: el valor efectivo de cada centro es el mismo antes y después, y a partir de ahí lo que no se personalizó sigue al tipo. Escribe el `down()` de modo que devuelva a cada centro su valor efectivo (el del tipo si era `null`). Declara en el CHANGELOG cuántos centros quedaron heredando y cuántos personalizados.
3. **Modelos:** `TipoCentro` (`@property` L42, `$fillable` L55, `$attributes` L73, `$casts` L83) y `Centro` (`@property` L56-58, `$fillable` L107-109, `$casts` L117-119). **No** se añaden a `CentroService::PROPIEDADES_DEL_TIPO` (L78-81): esa lista es la de las «solo tipo» y estas son sobrescribibles.
4. **Valor efectivo:** un método por parámetro en `ConfiguracionEfectivaCentro`, con la forma de `intervencionComunitaria()` (L278-281): `$centro->x ?? $this->tipo($centro)->x`; y los siete en el `match` de `origen()` (L336-343) para que la interfaz sepa si es «tipo» o «centro».
5. **Filament, tipo:** `TipoCentroResource`, en la sección donde está el toggle `intervencion_comunitaria` (L158), siete `TextInput` numéricos, como `ventana_reparto_meses` (L197-202): `numeric()`, valor mínimo, `default(...)`, `required()`.
6. **Filament, centro:** `CentroResource`, sección «Intervención comunitaria» (L185-207): siete `TextInput` numéricos, **vacíos = hereda**, con la insignia de origen y el texto «Valor del tipo: N» como el de `intervencion_comunitaria` (L198-200) y `protocolo` (L168-175). Los dos de desplazamiento por defecto (L201-206, hoy `required()` con `default(30)`) pasan a ser opcionales como el resto. Añade «Volver al valor del tipo» como `EditCentro::volverAlProtocoloDelTipo()` (L122), que pone el campo a `null` por `CentroService::actualizar()`. `EditCentro::handleRecordUpdate()` (L100-111, comparación en L108) compara «laxo» (`!=`), y con la comparación laxa `null` y `0` no se distinguen: pon estas siete propiedades en la comparación estricta, como `intervencion_comunitaria`.
7. **Servicios:** `CentroService::actualizar()` valida los rangos de los siete (en lugar del bucle de L116-120) y acepta `null` para volver al tipo; `TipoCentroService::actualizar()` (L144) valida los mismos (hoy hace solo `$tipo->update($datos)`). Rangos: enteros; desplazamiento máximo y desplazamientos por defecto ≥ 0; el resto ≥ 1. Coherencia, que se valida al guardar el tipo o el centro (con los valores efectivos): cada desplazamiento por defecto ≤ el desplazamiento máximo, y las duraciones por defecto de reunión y sesión ≤ la duración máxima. No inventes otros topes: si crees que hace falta uno, abre una `DS-…`.
8. **Supervisión del centro (Q-7):** añade los siete a `CentroService::CAMPOS_DEL_DIRECTOR` (L84; hoy tiene `intervencion_comunitaria` y los dos desplazamientos por defecto). La autorización de esa pantalla **ya es una policy**: `ConfiguracionCentroPage::centroAConfigurar()` hace `Gate::authorize('update', $centro)` (L449-453) y `puedeConfigurarCentro()` usa `Gate::allows('update', …)` (L146-152); `CentroPolicy::update()` (L74) deja pasar a la administración o a quien `configura()` (permiso `centro.configurar` + adscripción directa a la UO del centro, L253). **No añadas comprobaciones de rol ni de cargo** fuera de la policy (`2026-12-autorizacion-policies.md`): basta ampliar los campos permitidos. En la página, la sección «Intervención comunitaria» (`guardarComunitaria()` L255, `volverComunitariaAlTipo()` L279, `cargarComunitaria()` L463, `origenComunitaria()` L161 y la vista `configuracion-centro-page.blade.php:80-99`) pasa a mostrar los siete, cada uno como «Heredado del tipo» o «Personalizado», con «Volver al valor del tipo» (por parámetro, o uno que los vacíe todos: elige y dilo en el CHANGELOG). Los valores iniciales de las propiedades de la página (L79, L82) salen del valor efectivo, no de un 30 fijo.
9. **Propagación (RN-07 del tipo):** cambiar el valor del tipo se aplica a los centros que heredan y no a los personalizados. **Bajar un máximo no reescribe datos ya guardados**: la regla se comprueba al guardar.

### 4.3 Los puntos donde se valida

Todos leen el valor **efectivo del centro** del vínculo, evento o centro de que se trate, no un literal. Mismos mensajes de dominio que hoy («entre 0 y N minutos»), con el N efectivo.

**A. Tope del desplazamiento por trayecto (60), en la ida y en la vuelta por separado:**

| # | Sitio | Hoy | Después |
|---|---|---|---|
| A1 | `EventoAgenda.php:107-109` (`validarLugarYCategoria()`, hook `saving`) | Solo rechaza negativos | Rechaza ida o vuelta por encima del máximo efectivo de su `centro_id`. Es el punto único de «cada evento»: cubre cualquier camino que guarde un evento |
| A2 | `AgendaDinamizadoraService.php:256-260` (`aplicar()`) | Solo negativos | Lo mismo, con un único método para la regla (no la copies en el modelo y aquí) |
| A3 | `form-evento.blade.php:52,56` | `max="240"` | `max` efectivo del centro del formulario (reunión o actividad) |
| A4 | `VinculoService.php:176-180` (`rellenar()`) | 240 | Efectivo del centro del vínculo |
| A5 | `FichaPage.php:295-296` y `ficha-page.blade.php:286,291` | `max:240` y `max="240"` | Efectivo; la misma regla que el servicio (no la repitas) |
| A6 | `CentroService.php:116-120` | 240 | Efectivo del propio centro; ahora valida los desplazamientos por defecto contra él |
| A7 | `CentroResource.php:203,206` y `ConfiguracionCentroPage.php:260-261` con `configuracion-centro-page.blade.php:91,96` | `maxValue(240)`, `max:240`, `max="240"` | Efectivo del centro |
| A8 | `TipoCentroResource` y `TipoCentroService::actualizar()` (nuevos) | — | El máximo del tipo es el parámetro; los desplazamientos por defecto del tipo no lo superan |

**B. Tope de la duración de la reunión o sesión (240), hora de fin menos hora de inicio, sin contar el desplazamiento:**

| # | Sitio | Hoy | Después |
|---|---|---|---|
| B1 | `AgendaDinamizadoraService.php:231` (`aplicar()`); es el camino único de `construir()` (L54, L63) y de `modificar()` (L124, L139), que usan `ReunionComunitariaService::programar()` y `modificar()` y `ActividadComunitariaService::anadirSesion()` y `modificarSesion()` | Solo exige fin posterior a inicio | Rechaza una duración superior al máximo efectivo del centro, con un mensaje claro. Es la regla de servicio de «cualquier punto en el que se determine la duración» |
| B2 | `EventoAgenda.php` (`validarLugarYCategoria()`) | Sin tope | El mismo tope para los eventos de categoría `dinamizadora`, junto a A1 y con el mismo método. **Los eventos internos no entran** (ver más abajo) |
| B3 | `form-evento.blade.php:20,24` y `FormularioEventoComunitario.php:65-66` | Sin tope | Aviso en pantalla si la hora de fin pasa del tope (la regla vive en el servidor; la pantalla solo anticipa) |
| B4 | `TipoCentroResource` y `CentroService` (nuevos) | — | El máximo del tipo y su personalización en el centro, con la coherencia de 4.2.7 |

`DatosEventoComunitario.php:65-66` y `:72-73` solo convierten: no validan. `SesionActividadComunitaria::duracionMinutos()` (L99) y `ListadoPeriodoPage.php:75` **leen** la duración, no la fijan. **Eventos internos de Agenda:** `EventosSupervisorPage.php:199` y `:298` limitan su duración a `max:480` y no tienen desplazamiento; no son reuniones ni sesiones comunitarias y Francisco no ha dicho nada de ellos: **no los toques**.

**Comprobación previa de datos (solo lectura, en staging; antes de activar ninguna validación nueva):**

```sql
SELECT count(*) FROM eventos_agenda WHERE desplazamiento_ida_min > 60 OR desplazamiento_vuelta_min > 60;
SELECT count(*) FROM eventos_agenda WHERE categoria = 'dinamizadora' AND (hora_fin::time - hora_inicio::time) > interval '240 minutes';
SELECT count(*) FROM vinculos_comunitarios WHERE desplazamiento_ida_min > 60 OR desplazamiento_vuelta_min > 60;
SELECT count(*) FROM centros WHERE desplazamiento_ida_defecto_min > 60 OR desplazamiento_vuelta_defecto_min > 60;
```

Si **alguna** devuelve filas, **para antes de activar la validación**, no cambies ningún dato y abre una `DS-…` con las cuentas y los ids: guardar de nuevo uno de esos registros pasaría a fallar, y bajar el 240 a 60 los dejaría fuera de la regla. Las cifras de arriba y de los datos reales se anotan en el CHANGELOG.

### 4.4 La ventana de la portada

`PortadaPage` usa la ventana efectiva de **su centro** (`$this->centro`, el mismo que usa `proximos()`). El texto «(14 días)» de `PortadaPage.php:24`, `:87` y `portada-page.blade.php:33` sale del valor (en la vista, de un valor calculado), no de un literal.

### 4.5 Sin hora de comienzo por defecto; duración por defecto (Q-2)

- `ReunionPage.php:97-98` y `ActividadPage.php:204-205` ya **no** ponen `horaInicio` ni `horaFin`: quedan vacías. La fecha por defecto (`today()->addDay()`) no cambia.
- La duración por defecto se usa así: cuando se elige la hora de inicio, si la de fin está vacía (o es la que se propuso antes), se propone `fin = inicio + duración por defecto del centro` (60 minutos en una reunión y 120 en una sesión, salvo que el centro los cambie). La persona puede cambiar la hora de fin; lo que ya cambió no se pisa. Al **editar** un evento no se propone nada.
- Cómo: un método `updatedHoraInicio()` en `Concerns/FormularioEventoComunitario` (hay muchos `updated…` de Livewire en el proyecto, por ejemplo `PrescribirRecursoModal.php:155`); `ReunionPage` y `ActividadPage` indican qué duración les toca. En `form-evento.blade.php:20` el campo `ev-inicio` hoy usa `wire:model` diferido, y el hook solo se dispara con `wire:model.live` o `.blur`: si cambiarlo repinta mal o complica la pantalla (el BACKLOG avisa de los `wire:model.live` caros), **para** y abre una `DS-…`; no inventes otro patrón de pantalla.
- El servidor no propone nada: la hora de fin sigue siendo obligatoria y posterior a la de inicio (`AgendaDinamizadoraService.php:231`), y ahora con el tope B1.

### 4.6 Cambios de conducta que esta tarea sí hace (y solo estos)

1. El formulario de reunión y el de sesión nacen sin hora de comienzo y proponen la de fin al elegir el comienzo.
2. El servidor rechaza un desplazamiento de evento por encima del máximo efectivo del centro (antes no tenía tope).
3. **El tope de desplazamiento baja de 240 a 60 minutos por trayecto** en todos los puntos de A (Q-5). Es una decisión de Francisco, y se aplica solo después de la comprobación previa de 4.3.
4. **Aparece un tope de 240 minutos para la duración de una reunión o sesión** (B1, B2).
5. El 30 + 30 por defecto pasa a heredarse del tipo (4.2.2) y la supervisión del centro puede personalizar los siete parámetros (4.2.8).

Para los centros existentes, los valores efectivos de la ventana (14), las duraciones por defecto (60 y 120) y el 30 + 30 son los mismos que ahora; no cambia nada más.

### 4.7 Documentación (no la edites): dos `PD-…`

`docs/modulo-tipo-centro.md` no menciona hoy la intervención comunitaria, y `docs/modulo-intervencion-comunitaria.md` no tiene ninguno de los siete valores. Abre las `PD-…` del apéndice B (una por documento) cuando termines la tarea.

### 4.8 Tests

- Centro (nuevo `Modules/Centro/tests/Feature/Comunitaria/ParametrosComunitariosTest.php`): `TF-QC-08` el centro hereda los siete valores del tipo; al personalizar uno rige el suyo; «volver al valor del tipo» (`null`) vuelve a heredar; `[negativo]` cambiar el valor del tipo no cambia el de un centro personalizado (RN-07) y sí el de uno que hereda. `TF-QC-09` los rangos y la coherencia: el desplazamiento máximo acepta 0 y no acepta -1; la ventana y las duraciones no aceptan 0; un desplazamiento por defecto mayor que el máximo se rechaza, y una duración por defecto mayor que la máxima también; el tipo y el centro validan igual. `TF-QC-10` la migración de datos del 30 + 30: un centro con 30 pasa a heredar, uno con 45 queda personalizado, y el valor efectivo de los dos es el mismo antes y después.
- Supervisión (`Modules/Supervision/tests/Feature/Livewire/SupervisionTest.php` o fichero nuevo): `TF-QC-11` la supervisión adscrita al centro personaliza los siete parámetros y vuelve al valor del tipo desde `ConfiguracionCentroPage`; `[negativo]` una supervisión de otra UO no puede (`Gate`), y el servidor rechaza un campo fuera de `CAMPOS_DEL_DIRECTOR`. Adapta `ActivacionTest.php:50` y `:101-109`, que suponen el 30 en la columna del centro.
- Validación, desplazamiento (`Modules/Comunitaria/tests/Feature/LimitesDeAgendaTest.php`): `TF-QC-12` con el máximo del centro en 45, 45 pasa y 46 falla en la ida y en la vuelta, en cada punto de A que tiene servidor (`EventoAgenda` al guardar, `AgendaDinamizadoraService`, `VinculoService`, la ficha, `CentroService`); `[negativo]` otro centro con 60 acepta 46. Con las pantallas: el `max` de los formularios es el efectivo.
- Validación, duración: `TF-QC-13` con el máximo en 120, una reunión y una sesión de 120 minutos pasan y de 121 fallan, al programar y al modificar (`ReunionComunitariaService`, `ActividadComunitariaService`); `[negativo]` un evento interno de Agenda de 480 minutos sigue guardándose.
- Portada y formularios: `TF-QC-14` la portada muestra el evento del día 14 y no el del 15; con 7 días en el centro, no muestra el del día 8; el título refleja el valor. `TF-QC-15` «Nueva reunión» y «Nueva sesión» nacen con hora de inicio y de fin vacías; al elegir 10:00 se propone 11:00 (reunión) y 12:00 (sesión); con duración 90 en el centro, 11:30; una hora de fin cambiada a mano no se pisa; al editar no se propone nada.
- Filament: `TF-QC-16` el tipo y el centro editan los siete valores; el centro muestra «Heredado del tipo» o «Personalizado» y «Volver al valor del tipo»; se sigue el patrón de `ActivacionTest.php` e `InterfazTipoCentroTest.php`.
- `TF-QC-17` `[negativo]` no queda ningún literal `max:240`, `max="240"`, `maxValue(240)`, `addDays(14)`, `'10:00'`, `'11:00'` ni `'12:00'` en `Modules/Comunitaria/app` ni en sus vistas, en `Modules/Supervision/app` y sus vistas ni en `CentroService`, ni un `default(30)` en `CentroResource`; los defectos viven solo en las migraciones, en `TipoCentro::$attributes` y en `TipoCentroResource`. El test recorre los ficheros, como `TF-AUT-01`.
- Regresión (bajo el máximo de 15 ficheros): `VinculosTest`, `ReunionesTest`, `ActividadesTest`, `PermisosTest` (Comunitaria), `ActivacionTest`, `ConfiguracionEfectivaTest`, `InterfazTipoCentroTest`, `PermisosTest` (Centro) y `SupervisionTest`, más los tests nuevos. Si no caben, divide la ejecución.

### 4.9 Commits

- `feat(centro): parámetros de la intervención comunitaria en el tipo de centro, sobrescribibles por centro` (migración con los siete y el traslado del 30 + 30, modelos, `ConfiguracionEfectivaCentro`, servicios de Centro, los dos recursos de Filament y la pantalla de configuración de la supervisión).
- `feat(comunitaria): topes de duración y de desplazamiento, ventana de portada y duraciones por defecto desde la configuración del centro` (los sitios de las tablas A y B, la portada y los formularios sin hora de comienzo). La comprobación previa de datos va antes de este commit.

Van en este orden: Centro es un módulo compartido y va **antes** que el módulo que lo usa (CLAUDE.md §4).

## Tarea 5 — Comentarios y PHPDoc sin relleno en `Modules/Comunitaria/app` (hallazgo 4; decisión Q-4)

**Resultado:** `Modules/Comunitaria/app` cumple la regla nueva de `CLAUDE.md` §2 (la de arriba, en Q-4): cada comentario o PHPDoc que queda dice algo que el código no puede decir. **Sin cambios de conducta.** Se hace al final, después de las tareas 1 a 4.

**Alcance:** solo `Modules/Comunitaria/app` (es lo que midió el informe: 2 125 de las 5 250 líneas son comentario, el 40 %, con 69 `@return void` y 288 `@param` que repiten la firma; `ActividadComunitariaService::modificarSesion()` lleva «Cambia una sesión programada.» y tres `@param` que repiten la firma, pero su `@return ResultadoAgenda<SesionActividadComunitaria>` sí aporta el genérico). No tocar los tests, las migraciones, las vistas ni otros módulos. Si ves el mismo problema en otro módulo, anótalo en el BACKLOG; una limpieza igual allí necesita una instrucción nueva de Francisco.

**Qué se quita**
- Los `@return void`, y los `@param` y `@return` que solo repiten el tipo nativo de la firma.
- Los resúmenes que repiten el nombre del método o de la clase («Cambia una sesión programada»).
- El comentario inline que cuenta lo que dice la línea siguiente.
- Un docblock que se queda vacío: se borra entero (no dejes `/** */`).

**Qué se conserva (y se escribe, si falta, en el código que tocas)**
- El **porqué** de una decisión no evidente, una restricción o un workaround.
- La **regla de negocio**, citándola (`RN-07`, `docs/modulo-intervencion-comunitaria.md` §…) o la decisión de `DS-…`/`PD-…`, como hacen los comentarios que ya la citan.
- Un **efecto secundario** (por ejemplo, que `aplicar()` bloquea la agenda de los profesionales) o una **restricción no evidente**.
- Los **tipos que PHPStan necesita**: genéricos y formas de array (`list<int>`, `ResultadoAgenda<T>`, `Builder<self>`, `HasMany<Modelo>`, `array{...}`), `@property` de los campos de modelo y de Livewire que PHPStan o Larastan usan, y `@throws` con su motivo. Es la regla que decide: **si quitar la línea hace aparecer un error de PHPStan, la línea se queda** (y vuelve a su sitio con lo mínimo).
- Las líneas de `phpcs`, `phpstan-ignore` o `@var` que silencian o guían al análisis.

**Cómo (que sea comprobable):**
1. Mide antes de tocar y después de terminar, y apunta en el CHANGELOG los comandos y las cifras (líneas de comentario, `@return void` y `@param` de `Modules/Comunitaria/app`), no «bastante menos».
2. Cambia solo comentarios y docblocks. **Ni una línea de código** (ni un `use` que quede huérfano: si lo deja, es que el tipo estaba en un `@param` que PHPStan necesitaba; revísalo).
3. Un commit por módulo (aquí solo Comunitaria, que es el de la tarea). Si el cambio es tan grande que no se revisa de una vez, divídelo por subcarpeta (`Services`, `Models`, Livewire, `Data`, el resto), cada commit cerrado con sus tests y su push (`CLAUDE.md` §4, punto 5: un commit por paso). Mensaje: `refactor(comunitaria): comentarios y PHPDoc solo donde dicen algo que el código no dice`.
4. **Comprobación objetiva de que no cambia nada:** `CI-08` (más abajo): los tokens PHP sin comentarios ni espacios son idénticos antes y después, fichero a fichero.
5. Tests de Comunitaria en verde (en tandas de 15 ficheros como máximo), PHPStan sin entradas nuevas en `vida/phpstan-baseline/` (`CI-05`) y `quality.yml` en `success` sobre el último commit.

**Test:** `TF-QC-18` `[negativo]`: ningún fichero de `Modules/Comunitaria/app` contiene `@return void`, y ningún docblock es solo un resumen de una línea que repita el nombre del método (comprueba el primer caso de forma exacta y el segundo con una lista corta de patrones; no intentes una heurística general). Recorre los ficheros como `TF-AUT-01`.

Registra Q-4 como `aplicada` en su `DS-…` al terminar. No hay `PD-…`: la regla ya está en `CLAUDE.md`.

## Qué NO hacer

- **No cambiar conducta**, salvo lo declarado: la diferencia de la tarea 2 y los cambios de la tarea 4 (§4.6).
- **No añadir entradas a `vida/phpstan-baseline/`** ni regenerarlo. Pint y PHPStan del CI tienen que quedar en verde. Si una entrada deja de casar, se retira.
- **No inventar valores ni topes:** los iniciales son 240 (duración), 60 (desplazamiento por trayecto), 30 y 30, 14, 60 y 120. No pongas tope a la duración de los eventos internos de Agenda ni toques `EventosSupervisorPage`.
- **No crear otro mecanismo de parámetros** (ni una clase de constantes, ni `organizacion_configuracion`): se usa el tipo de centro con herencia, como `intervencion_comunitaria`.
- **No abrir una `PD-…` de PHPDoc ni tocar `CLAUDE.md`:** la regla de §2 ya está cambiada (Q-4, `5a7aeac9`).
- **En la tarea 5, no cambiar código:** solo comentarios y docblocks, y solo en `Modules/Comunitaria/app`.
- **No tocar** `CLAUDE.md` ni `docs/`: lo de `docs/` va como `PD-…` (apéndice B).
- **No juntar tareas en un commit** y no tocar a la vez Agenda y Comunitaria en el mismo commit (tarea 3).
- **No activar la validación nueva sin la comprobación previa de datos** (tarea 4, §4.3), ni cambiar datos para que pase.
- **No añadir comprobaciones de rol** al abrir la edición a la supervisión: se amplía `CAMPOS_DEL_DIRECTOR` y manda `CentroPolicy::update`.
- **No arreglar de paso** `EventosSupervisorPage::actualizar()`, el acoplamiento Agenda → Comunitaria ni el resto del baseline.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Comprobaciones (no son tests PHPUnit)

- `CI-01`: cada commit solo toca los ficheros de su tarea y los de la raíz que le corresponden; ninguno toca `CLAUDE.md` ni `docs/`; los de la tarea 5, solo ficheros de `Modules/Comunitaria/app`.
- `CI-02`: `rg -n "liberarSlots|recalcularBloqueo|liberarEnFranja|filtrarFranja" vida` solo encuentra el servicio nuevo y su test (al terminar el commit 3.3).
- `CI-03`: `rg -n "\b240\b|addDays\(14\)" vida/app vida/Modules --glob '!**/tests/**' --glob '!**/migrations/**'` solo encuentra los defectos de `TipoCentro::$attributes` y `TipoCentroResource` (y los eventos internos de Agenda con su `max:480`).
- `CI-04`: `AutorizacionFueraDePoliciesTest` en verde, sin la entrada de `app/Models/User.php`.
- `CI-05`: `git diff` sin líneas `+` nuevas en `vida/phpstan-baseline/`.
- `CI-06`: `gh run list --workflow quality.yml --limit 1` en `success` sobre el último commit de cada tarea, y el mismo SHA e id del run en SESSION y CHANGELOG (no el de un análisis local por rutas). Si sale en rojo, no lo arregles a ciegas: copia los errores, para y abre una `DS-…`.
- `CI-07`: cada `DS-…` y `PD-…` abierta está en su fichero (Q-1 a Q-7 como `aplicada`, Q-4 con la tarea 5); las dos `PD-…` del apéndice B con estado `pendiente`; **ninguna** `PD-…` de PHPDoc.
- `CI-08` (tarea 5): para cada fichero PHP cambiado en sus commits, los tokens sin comentarios ni espacios son los mismos antes y después, p. ej. con un script de una línea que haga `token_get_all()` y descarte `T_COMMENT`, `T_DOC_COMMENT` y `T_WHITESPACE` y compare las dos secuencias. Si alguno difiere, hay código tocado: reviértelo. Pega el comando y el resultado en el CHANGELOG.

## Al terminar

Commits sugeridos (conventional commits, uno por tarea; los de la tarea 3 en este orden):

- `refactor(comunitaria): reglas de validación del directorio en una sola clase`
- `refactor(usuarios): layout y rótulo operativo salen de los mismos permisos`
- `refactor(agenda): servicio BloqueoAgendaEventoService con la liberación en una sola consulta por franja`
- `refactor(comunitaria): AgendaDinamizadoraService usa el servicio de bloqueo de agenda`
- `refactor(agenda): EventoAgenda sin los métodos que escriben slots`
- `feat(centro): parámetros de la intervención comunitaria en el tipo de centro, sobrescribibles por centro`
- `feat(comunitaria): topes de duración y de desplazamiento, ventana de portada y duraciones por defecto desde la configuración del centro`
- `refactor(comunitaria): comentarios y PHPDoc solo donde dicen algo que el código no dice` (tarea 5; uno o varios commits, ver su tarea)

**CHANGELOG-122026.md**, una entrada por tarea: qué se movió y adónde; la diferencia de layout de la tarea 2 si se aplicó; el número de consultas de `liberar()` antes y después; las propiedades nuevas del tipo y del centro, cuántos centros quedaron heredando el 30 + 30 y cuántos personalizados, los cambios de conducta de la tarea 4 (§4.6) y el resultado de la comprobación de datos de §4.3; las `DS-…` y `PD-…` abiertas; el id del run en verde.
**SESSION.md:** estado de cada tarea (hecha, o la `DS-…` que la bloquea), y el run de «Calidad de código» (SHA e id).
**BACKLOG.md:** la línea del apéndice C. Al terminar, déjala en «hecho» con la fecha y los commits, y anota cualquier limpieza de comentarios que veas en otros módulos.

## Apéndice A — (retirado)

Aquí había una propuesta de cambio de la regla de PHPDoc de `CLAUDE.md` §2, marcada «NO abrir» mientras Q-4 estaba abierta. Francisco la resolvió el 2026-12-02 a las 10:16 y la regla ya está en `CLAUDE.md` (commit `5a7aeac9`). **No hay `PD-…` que abrir** y no hay nada que pegar aquí.

## Apéndice B — Dos `PD-…` para `propuestas-docs.md` (no las apliques; se abren al terminar la tarea 4)

Abre cada una con el `NN` correlativo del día y la hora de Madrid del momento. Comprueba «Texto actual» contra el documento antes de pegarlo; si ha cambiado, adapta el texto y dilo en el motivo. **No edites** ningún documento.

```markdown
## PD-AAAA-MM-DD-NN

- **Fecha y hora:** AAAA-MM-DD HH:MM (Europe/Madrid)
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
- **Motivo:** la intervención comunitaria (1 dic) añadió `intervencion_comunitaria` como propiedad sobrescribible; la tarea 4 añade siete parámetros más (el 30 + 30, que era solo del centro, pasa a ser del tipo) y la tabla de §4 no recoge ninguno. Francisco decidió el 2026-12-02 que son parámetros del tipo, heredados y personalizables por centro (Q-1, Q-3, Q-6), editables en Filament y, en cada centro, por su supervisión desde la configuración de Livewire (Q-7). La cabecera «Director del centro» de §9 está pendiente de la propuesta D-1 de autorización; esta fila no la cambia.
- **Estado:** pendiente

## PD-AAAA-MM-DD-NN

- **Fecha y hora:** AAAA-MM-DD HH:MM (Europe/Madrid)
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
- **Motivo:** el informe del 2026-12-02 (hallazgo 2) encontró estos valores fijados en el código (`VinculoService`, `FichaPage`, `PortadaPage`, `ReunionPage`, `ActividadPage`) sin ninguna regla en el documento. Francisco decidió el 2026-12-02 que son parámetros del tipo de centro, que reuniones y sesiones no tienen hora de comienzo por defecto sino duración por defecto (1 h y 2 h), que el tope de duración es 240 y el de desplazamiento 60 por trayecto (Q-5), que el 30 + 30 pasa al tipo (Q-6) y que la supervisión los edita en su centro (Q-7). El desplazamiento máximo baja de 240 a 60: la RN-07 actual no daba ningún máximo.
- **Estado:** pendiente
```

## Apéndice C — Entrada de `BACKLOG.md` (se añade al subir esta instrucción)

Sustituye la línea «Informe de calidad del 2 dic…» de § 1.4 (antes de «Reducir el baseline de PHPStan») por esta, también una sola línea:

```markdown
**Informe de calidad del 2 dic: lo que queda de Comunitaria y de la agenda** (2026-12-02) · Agenda, Centro, Comunitaria, Supervisión, Usuarios. `EventoAgenda` (517 líneas) pasa su lógica de bloqueo de slots a un servicio de Agenda; `User::layoutOperativo()` y `areaOperativa()` salen de los mismos permisos (`Superficie`); las reglas del directorio se escriben una vez. Siete valores de Comunitaria pasan a propiedades del tipo de centro, heredadas y personalizables por centro y editables en Filament y por la supervisión en su configuración: duración máxima de reunión o sesión (240), desplazamiento máximo por trayecto (60, hoy 240), desplazamiento por defecto ida y vuelta (30 + 30, hoy solo del centro), ventana de la portada (14 días) y duración por defecto de reunión (60) y sesión (120); desaparecen las horas de comienzo por defecto. Antes de activar los topes nuevos se comprueban en staging los datos que los superan; si hay alguno, DS y se para. Al final, los comentarios y PHPDoc de `Modules/Comunitaria/app` se limpian según la regla nueva de `CLAUDE.md` §2 (solo lo que el código no dice), sin tocar código. Decididas el 2026-12-02: Q-1 a Q-3 y Q-5 a Q-7 (09:48 y 09:58) y Q-4 (10:16: la regla ya está en `CLAUDE.md`). Instrucciones: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`.
```
