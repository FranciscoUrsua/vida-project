# Instrucciones para Codex — Correcciones del informe de calidad del 26 de diciembre: clasificación de fallos por prefijos de texto en `SolicitudesMundos`, caché `$estadoOperaciones` sin invalidar en `DemoWorldsPage`, `mensajeSeguro()` duplicado y métodos pasamanos en `GestorInstantaneas`

**Origen:** informe de calidad del 2026-12-26 (periodo del 25 dic 08:20 al 26 dic 08:16, hora de Madrid; commits `fa95b5ab..29e37e72`: `73dd2be5`, `b4b095a0`, `0f80bba2`, `8f998f4b`, `e4f1b338` y `29e37e72`). Francisco pidió el 26 dic 2026 «instrucciones para que Codex arregle los problemas de hoy».
**Fecha:** 2026-12-26. Escrito sobre `master` en `29e37e72`. Las líneas y los nombres de abajo son de ese commit; si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**.
**Estado:** listo para aplicar.
**Destinatario:** Codex. Rigen `AGENTS.md` y no `CLAUDE.md` (`AGENTS.md` §7).
**Quién aplica qué:** Codex toca el código de aplicación (`vida/app`), los tests y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `AGENTS.md`, `CLAUDE.md` ni `docs/` (`AGENTS.md` §1.1): el cambio de documentación va como `PD-…` en `propuestas-docs.md`, y las dudas como `DS-…` en `decisiones-sesion.md`.
**Orden:** las tareas van de mayor a menor gravedad: 1 y 2 (media), 3 y 4 (baja). La tarea 3 puede hacerse dentro del commit de la tarea 1, porque las dos tocan `SolicitudesMundos` y `DemoWorldsPage`; si lo haces, dilo en el CHANGELOG.

Lee primero:

- `AGENTS.md` §1.1 (fuentes protegidas), §2 (idioma y comentarios), §5 (Pint, PHPStan nivel 6 y tests: PostgreSQL `vida_testing`, máximo 15 ficheros por ejecución local) y §6 (un commit por tarea, `git add` fichero a fichero).
- `decisiones-sesion.md`, `DS-2026-12-23-01` (servicio común de exclusión) y `DS-2026-12-23-07` (solicitudes y resultados en ficheros de control, procesados por el planificador, y barrera de escrituras). **Estas correcciones no cambian ese diseño.**
- `docs/decisiones-tecnicas.md` §3.2 (comentarios y PHPDoc útiles).
- `docs/instrucciones-cli/grok/2026-12-correcciones-informe-25-dic.md`, tarea 1: pidió registrar toda excepción que no fuera un rechazo previsto y no copiar al resultado mensajes con rutas. La tarea 1 de aquí corrige cómo se decidió qué es un rechazo previsto.

## Contexto: cómo está hoy (`29e37e72`)

- **Solicitudes:** `App\Services\Mundos\SolicitudesMundos::procesar()` (líneas 100–179) ejecuta una solicitud pendiente y, en el `catch (\Throwable $e)` (líneas 149–177), elige el mensaje del resultado con un `match` y decide si escribe `Log::error('Fallo inesperado al procesar una solicitud de mundos.', …)` con `esRechazoPrevisible()` (líneas 222–273).
- **Página:** `App\Filament\Pages\DemoWorldsPage` memoriza en la propiedad privada `$estadoOperaciones` (línea 31) la lista de solicitudes, si hay operación en curso y si el destino está habilitado (`estadoOperaciones()`, líneas 199–227). `solicitar()` (líneas 165–182) registra la solicitud.
- **Instantáneas:** `App\Services\Instantaneas\GestorInstantaneas` tiene 636 líneas y delega en `VolcadoPostgres`, `AlmacenCarpetasInstantanea` y `RutasInstantaneas`, inyectados por constructor (`8f998f4b`).
- **Tests:** `vida/tests/Feature/Municipios/MundosDelPaqueteTest.php` contiene `tf_mdo_10` a `tf_mdo_17`; `vida/tests/Feature/Sistema/InstantaneaTest.php`, `tf_inst_01` a `05`, `07` y `08` y `tf_mdo_05` a `07`.

## Tarea 1 — Clasificación por prefijos de texto en `SolicitudesMundos` que silencia fallos operativos (media)

**Problema.** `esRechazoPrevisible()` compara `$excepcion->getMessage()` con 40 prefijos literales (líneas 226–265) y una expresión regular (línea 272). Tiene dos defectos:

1. **Silencia fallos operativos.** Varios prefijos no son rechazos de validación, sino fallos graves que dejan de llegar a `Log::error()`:
   - `'No se pudo verificar la confirmación de la base.'` (`CargaMundo`, línea 135);
   - `'No se pudo verificar la compensación de la carga.'` (`CargaMundo`, línea 145);
   - `'No se pudo compensar una escritura en custodia.'` (`AlmacenDocumentosMundo`, línea 60);
   - `'Se ha perdido la exclusión del destino real.'` (`ExclusionOperaciones`, línea 83);
   - `'No se ha podido abrir el bloqueo del almacenamiento.'` (`ExclusionOperaciones`, línea 155);
   - `'No se pudo guardar el estado de la operación.'`, `'No se pudo abrir el registro de solicitudes.'` y `'No se pudo verificar el registro de solicitudes.'` (`SolicitudesMundos`, líneas 289, 305 y 309).
2. **Excluye del log toda `InstantaneaException`** (líneas 158 y 160), aunque `VolcadoPostgres`, `AlmacenCarpetasInstantanea` y `GestorInstantaneas` usan esa clase tanto para rechazos previsibles como para fallos técnicos: `'pg_dump ha fallado: …'` (`VolcadoPostgres`, línea 54), `'No se pudo preparar íntegramente el volcado.'` (línea 67), `'La carga transaccional del volcado ha fallado.'` (línea 90), `'No se pudo cerrar una conexión inactiva del destino.'` (línea 110), los fallos de `tar` de `AlmacenCarpetasInstantanea` (líneas 18, 41 y 57), `'No se ha podido apartar …'` y `'No se ha podido poner en su sitio …'` (líneas 87 y 94), los fallos de credenciales (líneas 108 y 118), y en `GestorInstantaneas` `'No se pudieron custodiar las credenciales del punto.'` (línea 146), `'No se pudo guardar el manifiesto del punto.'` (línea 180), `'No se pudo apartar el punto anterior.'` (línea 185), `'No se pudo confirmar el punto nuevo.'` (línea 191), `'La recuperación no pudo verificarse. …'` (línea 360), `'No se pudieron invalidar las sesiones anteriores del destino.'` (línea 468) y `'Falló el comando de comprobación o preparación …'` (línea 477).

Además, `restaurar()` envuelve el fallo original en otra `InstantaneaException` (línea 363, con el original en `getPrevious()`), así que la clasificación tiene que mirar también la cadena de causas.

Y es frágil: cambiar una palabra de cualquiera de esos mensajes en otro servicio cambia en silencio la clasificación.

**Qué hacer.**

1. Crea una excepción de dominio para los rechazos previsibles de validación o de estado, por ejemplo `App\Services\Mundos\RechazoOperacionMundosException extends RuntimeException` (el nombre es orientativo; en español). Úsala **solo** en los puntos que rechazan una operación por una condición prevista. Como orientación, verificada en `29e37e72`:
   - **Rechazos previsibles:** `SolicitudesMundos` líneas 60, 70, 74, 79, 86, 144, 207 y 214; `CargaMundo` líneas 120, 177 y 183; `DestinoMundos::exigirHabilitado()` y sus comprobaciones de configuración del destino; `ExclusionOperaciones` líneas 79, 123, 146 y 159 («hay otra operación…», «pendiente de verificar»); `FueraDeProduccion`; y `AlmacenDocumentosMundo` líneas 24 y 43 (intentos de sobrescribir o borrar custodia ajena: son conflictos de datos detectados por la carga).
   - **Fallos operativos, que deben registrarse:** los ocho puntos de la lista 1 de arriba, y `ExclusionOperaciones` líneas 180 y 190 («No se pudo registrar…» / «No se pudo cerrar el registro de la operación pendiente.»), que hoy no están en la lista y ya se registran.
   - Si dudas de algún punto que no esté aquí, regístralo (ante la duda, dejar rastro) y anótalo en el CHANGELOG.
2. En instantáneas, separa los rechazos previsibles de los fallos técnicos de proceso, disco o verificación. Opción recomendada: una subclase de `InstantaneaException` para los fallos técnicos (por ejemplo `FalloTecnicoInstantaneaException`), lanzada en los puntos técnicos citados arriba, de modo que los `catch` existentes de `InstantaneaException` sigan funcionando. Los rechazos previsibles siguen siendo `InstantaneaException`: producción, nombre no válido, punto inexistente o ya existente, punto de otra base o de otro destino, migración incompatible, fichero que falta o no coincide con su suma, falta de confirmación, punto limpio sin certificar, cola no vacía, conexiones activas o ajenas.
3. En `procesar()`:
   - registra con `Log::error()` (mismo mensaje y contexto `solicitud_id`, `accion`, `exception` que hoy) toda excepción que no sea `AuthorizationException`, `\InvalidArgumentException`, `RechazoOperacionMundosException` ni una `InstantaneaException` de rechazo previsible. Registra también cuando la excepción, o alguna de sus causas (`getPrevious()`), sea un fallo técnico de instantáneas o un fallo operativo;
   - elimina `esRechazoPrevisible()` y sus 40 prefijos;
   - el mensaje que se guarda en `resultado.mensaje` sigue siendo seguro: los rechazos previsibles de `RuntimeException` pueden mostrar su mensaje pasado por el saneo de rutas; los fallos técnicos y los inesperados usan los textos genéricos actuales. Mantén los mensajes de `AuthorizationException` y `\InvalidArgumentException`, que usa `TF-MDO-08`.
4. `DemoWorldsPage::solicitar()` captura `\RuntimeException|\InvalidArgumentException` (línea 175) y muestra el motivo saneado. Como la nueva excepción extiende `RuntimeException`, sigue funcionando; compruébalo con `TF-MDO-11` y `TF-MDO-17`. Si un rechazo previsible de instantáneas pasa a otra clase, no debe dejar de mostrar su motivo seguro.
5. No cambies los estados (`pendiente`, `en_curso`, `completada`, `fallida`, `interrumpida`), el código de salida de `MundosProcesarCommand`, el formato de los JSON ni los textos de los mensajes.

**Tests.**

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-MDO-18 | Procesar una solicitud `cargar` cuya ejecución lanza cada uno de estos fallos operativos (sustituyendo el servicio en el contenedor por un doble, o provocando el fallo): «No se pudo verificar la compensación de la carga. …», «Se ha perdido la exclusión del destino real.» y «No se pudo guardar el estado de la operación.» | La solicitud queda `fallida` y `Log::error()` recibe la excepción con `solicitud_id` y `accion`. El `resultado.mensaje` no contiene rutas **[negativo]** |
| TF-MDO-19 | Procesar una solicitud `crear` o `restaurar` que falla con un fallo técnico de instantáneas (`pg_dump ha fallado`, o una `InstantaneaException` que envuelve un fallo técnico como en `GestorInstantaneas` línea 363), y otra que se rechaza por un motivo previsible de instantáneas (punto inexistente o nombre no válido) | El fallo técnico queda registrado en `Log::error()`; el rechazo previsible no se registra. En los dos casos el `resultado.mensaje` es el texto genérico de instantáneas o uno sin rutas **[negativo]** |
| TF-MDO-10 (existente) | Fallo inesperado al procesar | Sigue en verde sin cambiar sus aserciones |

Comprueba además que ningún rechazo previsible de `TF-MDO-11` o `TF-MDO-17` pasa a registrarse como fallo.

## Tarea 2 — Caché `$estadoOperaciones` sin invalidar tras `solicitar()` en `DemoWorldsPage` (media)

**Problema.** En cada petición Livewire que ejecuta una acción, Filament 5.12.2 prepara las acciones de cabecera al arrancar el componente (`bootedInteractsWithActions()` → `cacheTraitActions()` → `cacheInteractsWithHeaderActions()` → `getHeaderActions()`), y `DemoWorldsPage::getHeaderActions()` llama a `$this->estadoOperaciones()` (línea 110), que guarda el estado en `$estadoOperaciones`. Después se ejecuta el `->action(...)` que llama a `solicitar()`. `solicitar()` registra la solicitud (línea 171) pero no pone `$this->estadoOperaciones = null`. Al renderizar la respuesta, `getViewData()` (línea 86) y los cierres `->disabled(fn (): bool => $this->ocupada())` (líneas 123, 137 y 158) reutilizan el estado anterior: la página no muestra la solicitud recién registrada ni se marca ocupada hasta la siguiente petición (la recarga o el `wire:poll.5s`, que solo se activa si `$ocupada` ya era verdadero). `tf_mdo_11` y `tf_mdo_17` no lo detectan porque llaman al método privado `solicitar()` con `ReflectionMethod`, sin pasar por la acción de Filament.

**Qué hacer.**

1. En `DemoWorldsPage::solicitar()`, invalida la caché con `$this->estadoOperaciones = null;` en un bloque `finally`, para que también se recalcule cuando el registro falla después de haber escrito algo o cuando otra petición cambió el estado.
2. No quites la memorización: sigue evitando releer las solicitudes varias veces por renderizado (tarea 3 del informe del 25 dic).
3. No cambies la vista, el límite `LIMITE_SOLICITUDES` ni el comportamiento ante errores (`ocupada` verdadero, `habilitada` falso).

**Tests.**

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-MDO-20 | `Livewire::test(DemoWorldsPage::class)` con un `adm_sistema`, ejecutando una acción real con `callAction()` (por ejemplo `validar_<mundo>` con `prueba_atencion`, o `cargar_<mundo>` confirmando el modal) | Tras la acción, en la misma respuesta, `getViewData()` de la instancia devuelve `ocupada === true` y `solicitudes` contiene la solicitud nueva en estado `pendiente`; la página muestra el aviso «Solicitud registrada» **[negativo]** |

Si `callAction()` no encuentra la acción porque se registra en `getHeaderActions()` con `cacheAction()`, usa la forma que admita la versión instalada de Filament (por ejemplo `mountAction()` y `callMountedAction()`) y dilo en el CHANGELOG. No vuelvas a `ReflectionMethod` para este test.

## Tarea 3 — `mensajeSeguro()` duplicado (baja)

**Problema.** `DemoWorldsPage::mensajeSeguro()` (líneas 184–191) y `SolicitudesMundos::mensajeSeguro()` (líneas 275–281) aplican las mismas dos expresiones regulares para detectar rutas UNIX y Windows. **Matiz:** el texto de sustitución no es el mismo: la página devuelve «Comprueba la selección, la confirmación y si hay otra operación en curso.» y el servicio «No se pudo completar la operación. Comprueba los requisitos del destino y el estado de recuperación.».

**Qué hacer.**

1. Deja el saneo en un solo sitio de `App\Services\Mundos\`: un método público, por ejemplo `SolicitudesMundos::mensajeSeguro(string $mensaje, string $sustituto): string`, o una clase pequeña compartida. El texto de sustitución lo pasa quien llama.
2. `DemoWorldsPage` y `SolicitudesMundos` lo usan con su texto de sustitución actual. Las expresiones regulares y los textos no cambian.
3. Si en la tarea 1 cambiaste la clasificación, haz esta tarea en el mismo commit o justo después.

**Tests.** `TF-MDO-10`, `TF-MDO-11` y `TF-MDO-17` siguen en verde. Añade:

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-MDO-21 | El saneo común con un mensaje sin rutas, uno con ruta UNIX (`/var/www/…`) y uno con ruta Windows (`C:\\…`), con cada uno de los dos textos de sustitución | Sin ruta devuelve el mensaje; con ruta devuelve el texto de sustitución recibido |

## Tarea 4 — Métodos privados pasamanos en `GestorInstantaneas` (baja)

**Problema.** Tras `8f998f4b`, `GestorInstantaneas` conserva 9 métodos privados que solo reenvían la llamada a un colaborador:

| Método | Líneas | Reenvía a | Lo llaman |
|---|---|---|---|
| `restaurarCredenciales()` | 504–513 | `$this->almacen->restaurarCredenciales(...)` | `restaurar()` (322), `recuperar()` (492) |
| `prepararCarpetas()` | 515–526 | `$this->almacen->prepararCarpetas(...)` | `restaurar()` (304), `recuperar()` (484) |
| `descartar()` | 528–534 | `$this->almacen->descartar(...)` | `restaurar()` (363), `recuperar()` (497) |
| `cortarConexiones()` | 536–540 | `$this->volcado->cortarConexiones(...)` | `restaurar()` (317), `recuperar()` (488) |
| `prepararSql()` | 542–562 | `$this->volcado->prepararSql(...)` | `restaurar()` (305), `recuperar()` (487) |
| `restaurarBase()` | 564–567 | `$this->volcado->restaurarBase(...)` | `restaurar()` (319), `recuperar()` (489) |
| `intercambiarCarpetas()` | 569–578 | `$this->almacen->intercambiarCarpetas(...)` | `restaurar()` (320), `recuperar()` (490) |
| `volcarBase()` | 612–615 | `$this->volcado->volcarBase(...)` | `crearBloqueado()` (127) |
| `empaquetar()` | 616–620 | `$this->almacen->empaquetar(...)` | `crearBloqueado()` (133) |

Los nueve son privados y solo se usan dentro de `GestorInstantaneas`; ningún test los invoca por reflexión. **No** hay que quitar los métodos públicos `ruta()` (48–51), `carpetasDeFicheros()` (71–74) y `nombreBase()` (607–610), aunque también delegan: forman parte de la API pública que usan `DestinoMundos`, `SolicitudesMundos`, `DemoWorldsPage` y los comandos.

**Qué hacer.**

1. Elimina los 9 métodos privados y llama directamente al colaborador en cada punto de uso, pasando los mismos argumentos que hoy prepara cada pasamanos: `$this->carpeta($nombre)`, `$this->destino->control()`, `self::VOLCADO`, `self::CREDENCIALES` y `$this->credenciales->ruta()`.
2. **Conserva los comentarios útiles que hoy cuelgan de esos métodos**, moviéndolos al método del colaborador que tiene la lógica, solo si allí no están ya (`docs/decisiones-tecnicas.md` §3.2):
   - `prepararCarpetas()` (líneas 515–522): «Desempaqueta las carpetas al lado de las actuales…» → `AlmacenCarpetasInstantanea::prepararCarpetas()`;
   - `cortarConexiones()` (línea 536): «Corta las demás conexiones a la base…» → `VolcadoPostgres::cortarConexiones()`;
   - `intercambiarCarpetas()` (líneas 569–574): «Cambia cada carpeta por la desempaquetada…» → `AlmacenCarpetasInstantanea::intercambiarCarpetas()`;
   - encima de `prepararSql()` hay dos docblocks seguidos: las líneas 542–546 describen `VACIAR_PUBLIC`, que ahora es una constante privada de `VolcadoPostgres` (línea 14), y las líneas 547–554 describen la restauración transaccional (`restaurarBase()`). Muévelos a `VolcadoPostgres::VACIAR_PUBLIC` y a `VolcadoPostgres::restaurarBase()` respectivamente. No los borres.
3. **Refactor sin cambio de conducta:** mismo orden de pasos, mismos argumentos, mismos puntos de recuperación y mismos mensajes. No cambies `VACIAR_PUBLIC`, la carga con `psql --single-transaction` ni la API pública.

**Tests.** `InstantaneaTest` y `MundosDelPaqueteTest` siguen en verde sin cambiar sus aserciones. No hace falta un test nuevo.

## Paso 0 — Comprobar antes de tocar nada

```
git status --short --branch
git pull --ff-only origin master
gh run list --workflow quality.yml --limit 1
gh run list --workflow nightly-tests.yml --limit 1
```

Comprueba que el código sigue como se describe arriba y que `TF-MDO-18` a `TF-MDO-21` siguen libres (`git grep -nE 'TF-MDO-(18|19|20|21)'`; en `29e37e72` el último usado es `TF-MDO-17`). Si alguno está ocupado, toma el siguiente libre y dilo en el CHANGELOG. Si el código no coincide con lo descrito, para y abre una `DS-…`.

## Reglas

1. **Un commit por tarea** (`AGENTS.md` §6), salvo la tarea 3 si va con la 1.
2. **Sin cambio de conducta** salvo lo que pide cada tarea: registrar los fallos operativos y técnicos, mostrar el estado nuevo tras solicitar, unificar el saneo y quitar los pasamanos.
3. **Tests:** Dado/Cuando/Entonces, con el **negativo comprobado** donde se indica (rompe a propósito la condición y el test tiene que fallar; escribe en el CHANGELOG qué rompiste).
4. **Tests locales:** solo PostgreSQL `vida_testing`; máximo 15 ficheros por ejecución. Regresión: `MundosDelPaqueteTest`, `InstantaneaTest`, `DemoEnProduccionTest`, `DemoCiamTest`, `DemoAditivoTest` y los ficheros nuevos.
5. **No se añaden entradas a `vida/phpstan-baseline/`.**
6. **Nada se ejecuta contra staging** ni se habilita `vida.mundos.destructivos` fuera de los tests.
7. Una vulnerabilidad preexistente en una dependencia de terceros (`composer audit`, `npm audit`) ajena a este encargo no bloquea el commit ni el push (`AGENTS.md` §1.2 y §5); infórmala en el cierre.

## Documentación y registro (último commit)

- **`CHANGELOG-122026.md`:** una entrada por tarea, con los commits, los tests y qué se rompió para cada negativo.
- **`SESSION.md`:** estado de estas tareas.
- **`BACKLOG.md`:** la entrada de §1.4 «Correcciones del informe de calidad del 26 de diciembre» (subida con esta instrucción): déjala en «hecho» con la fecha y los commits.
- **`decisiones-sesion.md`:** las `DS-…` que abras.
- **`propuestas-docs.md`:** una `PD-…` solo si alguna corrección cambia algo descrito en `docs/`.

## Qué NO hacer

- **No** volver a clasificar excepciones por el texto de su mensaje.
- **No** guardar trazas ni mensajes de excepción con rutas en los JSON de solicitudes que ve la página.
- **No** quitar la memorización de `$estadoOperaciones`.
- **No** cambiar los textos de sustitución de `mensajeSeguro()`.
- **No** eliminar los métodos públicos `ruta()`, `carpetasDeFicheros()` y `nombreBase()` de `GestorInstantaneas`, ni cambiar su API pública o el SQL de restauración.
- **No** borrar los comentarios útiles de los pasamanos: muévelos al colaborador.
- **No** cambiar el diseño de exclusión y barrera de `DS-2026-12-23-01` y `DS-2026-12-23-07`, ni quién puede gestionar mundos.
- **No tocar** `AGENTS.md`, `CLAUDE.md` ni `docs/`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Criterios de cierre

- Pint `--test` y PHPStan nivel 6 en verde, sin entradas nuevas en el baseline.
- `TF-MDO-10` a `TF-MDO-21`, `InstantaneaTest` y el resto de la regresión en verde. El run de «Calidad de código» del último commit, en verde.
- `esRechazoPrevisible()` y la lista de prefijos ya no existen; los fallos operativos y técnicos citados quedan registrados.
- Tras una acción real de `DemoWorldsPage`, la respuesta muestra la solicitud nueva y la página ocupada.
- `mensajeSeguro()` está en un solo sitio, con los dos textos de sustitución conservados.
- `GestorInstantaneas` no tiene los 9 pasamanos privados y los comentarios útiles están en los colaboradores.
- `CHANGELOG-122026.md` y `SESSION.md` al día.
- `BACKLOG.md` §1.4: la entrada en «hecho».
- Las `DS-…` abiertas, si las hay, listadas en el cierre.
