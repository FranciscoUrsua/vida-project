# Instrucciones CLI — Correcciones del informe de calidad del 25 de diciembre: excepciones sin registrar en las solicitudes de mundos, `GestorInstantaneas` como clase dios, coste de la barrera en cada petición, tests que faltan de la exclusión y la autorización, y duplicaciones menores

**Origen:** informe de calidad del 2026-12-25 (periodo del 24 dic 08:23 al 25 dic 08:20, hora de Madrid; commits `c8e0db23..fa95b5ab`: `132c2d79`, `7bcb0c2b` y `fa95b5ab`). Francisco pidió el 25 dic 2026 «unas instrucciones para que Claude corrija estos errores».
**Fecha:** 2026-12-25. Escrito sobre `master` en `fa95b5ab`. Las líneas y los nombres de abajo son de ese commit; si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**.
**Estado:** listo para aplicar.
**Quién aplica qué:** Claude CLI toca el código de aplicación (`vida/app`, vistas de `vida/resources/views`), los tests y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `CLAUDE.md`, `AGENTS.md` ni `docs/` (el gancho lo impide): el cambio de documentación va como `PD-…` en `propuestas-docs.md`, y las dudas como `DS-…` en `decisiones-sesion.md`.
**Orden:** las tareas van de mayor a menor gravedad: 1 (alta), 2 a 4 (media) y 5 (baja). La tarea 4 (tests) puede hacerse justo después de la 1 si prefieres fijar antes el comportamiento actual; en ese caso, ajusta sus tests al terminar las tareas 2, 3 y 5.

Lee primero:

- `AGENTS.md` §1.1 (fuentes protegidas), §2 (idioma y comentarios) y §5 (Pint, PHPStan nivel 6 y tests: PostgreSQL `vida_testing`, máximo 15 ficheros por ejecución local).
- `decisiones-sesion.md`, `DS-2026-12-23-01` (servicio común de exclusión con conexión dedicada y bloqueos de fichero) y `DS-2026-12-23-07` (solicitudes y resultados en ficheros de control fuera de lo restaurado, procesados por el planificador, y barrera de escrituras ordinarias). **Estas correcciones no cambian ese diseño.**
- `docs/decisiones-tecnicas.md` §3.2 (comentarios y PHPDoc útiles).

## Contexto: cómo está hoy (`fa95b5ab`)

- **Solicitudes:** `App\Services\Mundos\SolicitudesMundos` guarda cada solicitud en `<control>/solicitudes/<uuid>.json` (`DestinoMundos::control()`, por defecto `storage/framework/mundos-control`). `vida:mundos:procesar` (`MundosProcesarCommand`) corre cada minuto por el planificador (`routes/console.php`, fuera de producción, `evenInMaintenanceMode()`, nombre `mundos:procesar`) y devuelve siempre `self::SUCCESS` salvo en producción.
- **Página:** `App\Filament\Pages\DemoWorldsPage` registra las solicitudes con `solicitar()` y las muestra en `resources/views/filament/pages/demo-worlds-page.blade.php`, que hace `wire:poll.5s` mientras `$ocupada`.
- **Barrera:** `ExcluirOperacionesMundos` se antepone a todo el grupo global con `$middleware->prepend(...)` en `bootstrap/app.php`. Llama a `BarreraEscrituras::entrar()`, que solo hace algo si `BarreraEscrituras::activa()` (no producción y `vida.mundos.destructivos`) y no hay una exclusión propia en curso; entonces `ExclusionOperaciones::adquirirCompartido()` abre una conexión dedicada (`DB::build()`), compara el destino real por las dos conexiones, toma el bloqueo advisory compartido y hace `flock` compartido sobre `<bloqueo>.actividad` de cada recurso.
- **Instantáneas:** `App\Services\Instantaneas\GestorInstantaneas` tiene 828 líneas. Los resultados de las operaciones globales van a `<control>/resultados/` por `RegistroOperaciones`.

## Tarea 1 — Excepciones sin registrar en `SolicitudesMundos::procesar()` y `DemoWorldsPage::solicitar()` (alta)

**Problema.** En `SolicitudesMundos::procesar()` (líneas 146–156), el `catch (\Throwable $e)` marca la solicitud como `fallida` y elige el mensaje con un `match`: `AuthorizationException` → «La autorización de la solicitud ya no es válida.»; `\InvalidArgumentException` → «La definición del mundo no es válida.»; cualquier otra → «No se completó la operación. Comprueba los requisitos del destino y el estado de recuperación.». No llama a `report()` ni escribe en el log, así que la causa y la traza de un fallo real (una carga, un punto, una restauración) se pierden, y el comando siempre termina con éxito. En `DemoWorldsPage::solicitar()` (líneas 169–174), `catch (\Throwable)` muestra siempre «Comprueba la selección, la confirmación y si hay otra operación en curso.», tanto si es un rechazo previsto como si es un fallo inesperado, y tampoco registra nada.

**Qué hacer.**

1. En `procesar()`, registra toda excepción que no sea un rechazo previsto. Son rechazos previstos: `AuthorizationException`; `\InvalidArgumentException` (definición del mundo no válida); `InstantaneaException` (`App\Services\Instantaneas\InstantaneaException`, que extiende `RuntimeException`); y los `RuntimeException` que lanza el propio flujo con un mensaje para el administrador («El destino ha cambiado.», «Falta la confirmación de la restauración.», «Operación no admitida.» y los de `DestinoMundos::exigirHabilitado()`, `ExclusionOperaciones` y `FueraDeProduccion`). Todo lo demás (`QueryException`, `Error`, `JsonException`, fallos de E/S…) se registra con `report($e)` o con `Log::error()` y un contexto con `solicitud_id` y `accion`. **No** guardes en el registro de la solicitud la traza ni el mensaje de la excepción.
2. Da al administrador un motivo útil sin exponer rutas ni secretos. Hoy muchos mensajes de `InstantaneaException` nombran rutas o ficheros (por ejemplo, «No existe la instantánea «…» en <ruta>.» o el error de `tar`), así que **no** copies `InstantaneaException::getMessage()` tal cual al resultado. Opciones admitidas: un mensaje por tipo de fallo elegido en el `match`, o el mensaje de la excepción solo si se garantiza que no lleva rutas (por ejemplo, una excepción de dominio propia con mensaje seguro). Elige una y explícala en el CHANGELOG. Mantén los mensajes actuales de autorización y de definición del mundo, que usa `TF-MDO-08`.
3. En `DemoWorldsPage::solicitar()`, separa los rechazos previstos de los fallos inesperados:
   - `AuthorizationException`: mantén el aviso de error; no hace falta registrarla.
   - `RuntimeException` e `\InvalidArgumentException` lanzadas por `SolicitudesMundos::solicitar()` o por lo que llama (`DemoWorldLoader::load()`, `DestinoMundos::exigirHabilitado()`, `GestorInstantaneas::carpeta()` y `manifiesto()`): muestra al administrador el motivo, salvo que el mensaje contenga una ruta; en ese caso, el texto genérico actual.
   - Cualquier otra `\Throwable`: `report($e)` y el aviso genérico actual.
   - La autorización de la página no cambia: `Gate::authorize('gestionarMundos')` sigue antes del `try`.
4. No cambies los estados (`pendiente`, `en_curso`, `completada`, `fallida`, `interrumpida`), ni el código de salida de `MundosProcesarCommand`, ni el formato de los JSON.

**Tests (commit de la tarea 1 o de la tarea 4).**

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-MDO-10 | Una solicitud `cargar` cuyo procesamiento lanza una excepción inesperada (por ejemplo, sustituyendo `CargaMundo` en el contenedor por un doble que lanza `\RuntimeException` con un texto reconocible, o provocando un fallo real) | Queda `fallida`; el log (usa `Log::spy()` o el canal de prueba) recibe la excepción; el `resultado.mensaje` guardado no contiene el texto de la excepción ni rutas |
| TF-MDO-11 | Desde `DemoWorldsPage`, una acción rechazada por un motivo previsto (confirmación distinta del nombre del punto en `restaurar_punto`, o punto limpio sin certificar en `crear_punto`) y, aparte, un fallo inesperado en `SolicitudesMundos::solicitar()` | En el rechazo previsto se notifica el motivo y no se registra nada; en el inesperado se registra la excepción y se notifica el aviso genérico **[negativo]** |

## Tarea 2 — `GestorInstantaneas`: separar responsabilidades e inyectar dependencias (media)

**Problema.** `GestorInstantaneas` mezcla cuatro cosas: (1) manifiestos y almacenamiento (`ruta`, `carpeta`, `existe`, `carpetasDeFicheros`, `crear`, `crearBloqueado`, `manifiesto`, `comprobarRestaurable`, `listar`); (2) PostgreSQL de bajo nivel (`volcarBase`, `prepararSql`, `restaurarBase`, `cortarConexiones`, la constante `VACIAR_PUBLIC`, `conexion`, `entornoPostgres`, `nombreBase`); (3) carpetas y credenciales (`empaquetar`, `prepararCarpetas`, `descartar`, `intercambiarCarpetas`, `restaurarCredenciales`); y (4) la orquestación de la restauración (`restaurar()`, unas 100 líneas con seis variables de estado: `$preparadas`, `$sql`, `$alterada`, `$anterior`, `$marcada`, `$activadoAqui`; `recuperar()`, modo mantenimiento, `invalidarSesiones()`, `trasRestaurar()`). Además resuelve con `app(...)` `DestinoMundos`, `RegistroOperaciones`, `ExclusionOperaciones`, `CredencialesDemo`, `CargaMundo` y `DemoWorldLoader`, mientras los servicios de `App\Services\Mundos\*` inyectan por constructor.

**Qué hacer.**

1. Extrae en `vida/app/Services/Instantaneas/` al menos dos colaboradores, con nombres en español como el resto del código:
   - uno para PostgreSQL (por ejemplo, `VolcadoPostgres`): `volcarBase`, `prepararSql`, `restaurarBase`, `cortarConexiones`, `VACIAR_PUBLIC`, `conexion`, `entornoPostgres`, `nombreBase` y `binario` si solo lo usan estos;
   - otro para ficheros (por ejemplo, `AlmacenCarpetasInstantanea`): `empaquetar`, `prepararCarpetas`, `descartar`, `intercambiarCarpetas` y `restaurarCredenciales`.
2. `GestorInstantaneas` conserva su API pública tal cual (`ruta`, `carpeta`, `existe`, `carpetasDeFicheros`, `crear`, `manifiesto`, `comprobarRestaurable`, `restaurar`, `resultado`, `listar`, `nombreBase` y las constantes `MANIFIESTO`, `VOLCADO` y `CREDENCIALES`), porque la usan `SolicitudesMundos`, `DemoWorldsPage`, `DestinoMundos`, `CargadorPaquete` y los comandos `vida:instantanea:*`, `demo:reset`. Si mueves `nombreBase()`, deja un método que delegue.
3. Inyecta por constructor las dependencias. **Cuidado con los ciclos:** `DestinoMundos::identidad()`, `recursos()` y `exigirHabilitado()` llaman a `app(GestorInstantaneas::class)` (`ruta()` y `carpetasDeFicheros()`). Si inyectar `DestinoMundos` en `GestorInstantaneas` crea un ciclo en el contenedor, saca `ruta()` y `carpetasDeFicheros()` a un colaborador pequeño que no dependa de `DestinoMundos` y haz que `DestinoMundos` y `GestorInstantaneas` lo usen. `app('migrator')` en `comprobarRestaurable()` puede quedarse o pasar a inyección; dilo en el CHANGELOG.
4. **Refactor sin cambio de conducta:** mismo orden de pasos, mismos puntos de recuperación, mismas marcas `.pendiente`, mismo mantenimiento y mismos mensajes. No cambies `VACIAR_PUBLIC` ni la carga con `psql --single-transaction`.
5. `recuperar()` (línea 498 y siguientes) no pone `$preparadas = []` después de `intercambiarCarpetas($preparadas)`, al contrario que `restaurar()` (línea 327). Hoy no hace daño, porque `intercambiarCarpetas()` ya borra cada carpeta temporal y `descartar()` sobre una carpeta que no existe no falla; aun así, alinea las dos para que el `finally` no intente borrar lo ya intercambiado.
6. Hazlo en commits pequeños: primero los colaboradores de PostgreSQL y ficheros, después la inyección.

**Tests.** `InstantaneaTest` (TF-INST-01 a 08, TF-MDO-05, 06 y 07) tiene que seguir en verde sin cambios en sus aserciones. No hace falta un test nuevo si no cambia la conducta; si extraes algo con lógica propia comprobable, puedes añadir un test unitario.

## Tarea 3 — Coste de la barrera en cada petición y lecturas repetidas en `DemoWorldsPage` (media)

**Problema.**

- Con `vida.mundos.destructivos` activo, cada petición HTTP (también `/up`) pasa por `ExcluirOperacionesMundos` y, si la barrera está activa, abre una conexión dedicada a PostgreSQL, hace dos consultas de identidad del destino y toma los bloqueos compartidos. Lo mismo ocurre en cada `Looping` de `queue:work`.
- En `DemoWorldsPage::getViewData()`, `$this->ocupada()` llama a `SolicitudesMundos::ocupada()`, que hace `listar()` (lee todos los JSON de `solicitudes/`) y `DestinoMundos::recursos()`; después `getViewData()` vuelve a llamar a `listar()`. `habilitada()` llama a `exigirHabilitado()`, que calcula `huella()` y otra vez `identidad()`, y `getViewData()` ya había llamado a `identidad()`. `getHeaderActions()` vuelve a llamar a `habilitada()`, y cada acción deshabilitada llama a `ocupada()`.
- `control/solicitudes/` y `control/resultados/` crecen sin límite.

**Qué hacer.**

1. `ExcluirOperacionesMundos`: deja pasar sin entrar en la barrera la ruta de salud `/up` (`health: '/up'` en `bootstrap/app.php`). Hazlo solo para esa ruta exacta. No excluyas otras rutas sin justificarlo.
2. **No** cambies el diseño de la barrera aprobado en `DS-2026-12-23-01` y `DS-2026-12-23-07`: la conexión dedicada y los bloqueos compartidos por petición se quedan. Si ves una forma segura de abaratarla (por ejemplo, reutilizar la conexión dedicada dentro del mismo proceso mientras dure), descríbela en una `DS-…` antes de hacerla. Deja en el PHPDoc de `BarreraEscrituras` o de `ExclusionOperaciones::adquirirCompartido()` una nota breve del coste cuando el destino está habilitado, si no la hay.
3. `DemoWorldsPage`: calcula una sola vez por renderizado la lista de solicitudes, si hay operación en curso y si el destino está habilitado, y reutilízalo en `getViewData()` y `getHeaderActions()`. Puedes memorizarlo en propiedades privadas de la instancia, que Livewire no persiste, invalidándolas cuando haga falta. `ocupada()` y `habilitada()` siguen devolviendo lo mismo ante un error (ocupada `true`, habilitada `false`).
4. Retención: limita lo que muestra la página a las solicitudes más recientes (constante con nombre; propón 50) **sin** dejar de mirar todas para saber si hay alguna `pendiente` o `en_curso`: `SolicitudesMundos::ocupada()` y `procesar()` dependen de `listar()`. La purga de ficheros antiguos de `solicitudes/` y `resultados/` **no** se hace en esta tarea: propón el criterio (cuántas conservar, cuáles nunca borrar: pendientes, en curso y puntos de recuperación) en una `DS-…` y sigue.

**Tests.**

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-MDO-12 | Destino de test habilitado (`vida.mundos.destructivos` y `vida.mundos.destino` como en `InstantaneaTest::setUp()`) y un bloqueo exclusivo tomado desde otra conexión con `ExclusionOperaciones::ejecutar()` | Una petición normal recibe 503; `/up` responde con normalidad. Sin bloqueo exclusivo, la petición normal pasa |
| TF-MDO-13 | `DemoWorldsPage` con más solicitudes terminadas que el límite de la vista, y una `pendiente` antigua | La vista muestra solo las más recientes; la página sigue marcándose ocupada por la pendiente |

## Tarea 4 — Tests que faltan de la barrera, la policy y las acciones destructivas (media)

Hoy no hay tests que ejerciten `ExcluirOperacionesMundos`, los listeners de `BarreraEscrituras`, la detección de solicitudes interrumpidas, `BackofficePolicy::gestionarMundos()` fuera de lo que cubre `DemoEnProduccionTest`, ni los rechazos de `crear_punto`, `restaurar_punto` y `reemplazar_mundo` en `DemoWorldsPage` (`TF-MDO-08` solo usa `simular_prueba_atencion`; `TF-MDO-07` de `DemoEnProduccionTest` comprueba que `reemplazar_mundo` no existe cuando el destino no está habilitado).

Añade, en ficheros nuevos o en los existentes (`MundosDelPaqueteTest`, `InstantaneaTest`, `DemoEnProduccionTest`):

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-MDO-12 | (de la tarea 3) middleware: 503 con bloqueo exclusivo, paso sin él, `/up` siempre | Como arriba |
| TF-MDO-14 | `BarreraEscrituras` con el destino habilitado: un comando Artisan cualquiera que escribe, y una tarea programada que no sea `mundos:procesar`, mientras otra conexión mantiene el bloqueo exclusivo global | El comando y la tarea no escriben mientras dura la exclusiva (fallan con el mensaje de operación incompatible o esperan, según el código actual: compruébalo y fija lo que hace hoy). Los comandos de la lista excluida (`vida:mundos:procesar`, `vida:instantanea:*`…) y la tarea `mundos:procesar` no toman el bloqueo compartido |
| TF-MDO-15 | Una solicitud `en_curso` cuyo `ejecutor` es el hash del nombre de esta máquina y cuyo `pid` es de un proceso que ya terminó; y otra `en_curso` con `ejecutor` de otra máquina | La primera pasa a `interrumpida` con `fin` y el mensaje de ejecutor terminado; la segunda sigue `en_curso`. En los dos casos `procesar()` no ejecuta otra pendiente mientras haya una `en_curso` |
| TF-MDO-16 | `Gate::forUser($u)->allows('gestionarMundos')` con `adm_sistema`, con `consulta_basica` (no tiene `configuracion.acceder`), con `adm_sistema` y `desactivado_en` no nulo, y con `adm_sistema` en entorno `production` | `true` solo el primero **[negativo]** |
| TF-MDO-17 | `DemoWorldsPage` con el destino habilitado: `crear_punto` con `limpia` sin `certificada`; `restaurar_punto` con confirmación distinta del nombre; `reemplazar_mundo` con un punto que no es limpio certificado; y las tres acciones visibles | Cada rechazo notifica el error y no crea ninguna solicitud; las acciones existen cuando el destino está habilitado **[negativo]** |

Los números `TF-MDO-10` a `TF-MDO-17` están libres en `fa95b5ab` (el último usado es `TF-MDO-09`). Si al empezar alguno está ocupado, toma el siguiente libre y dilo en el CHANGELOG. Para los tests con bloqueos, usa carpetas temporales aisladas como `InstantaneaTest::setUp()` y comprueba que la base efectiva es `vida_testing`.

## Tarea 5 — Duplicaciones menores, PHPDoc y cabecera de `SESSION.md` (baja)

1. **Identidad de la base duplicada.** La consulta `SELECT current_database() AS base, host(inet_server_addr()) AS servidor, inet_server_port() AS puerto, current_user AS usuario, oid FROM pg_database WHERE datname=current_database()` está igual en `DestinoMundos::identidad()` (línea 20) y en `ExclusionOperaciones::destino()` (línea 196). Déjala en un solo sitio (por ejemplo, un método público de `DestinoMundos` que reciba la `Connection`, o una clase pequeña) y úsala desde los dos. `GestorInstantaneas::conexion()` usa una consulta parecida pero **sin** `oid`: no la unifiques si eso cambia lo que compara.
2. **Escritura atómica de JSON duplicada.** `.tmp` + `chmod(..., 0600)` + `rename()` está en `SolicitudesMundos::escribir()` (líneas 210–214) y en `RegistroOperaciones::guardar()` (líneas 21–25). Extrae un helper común (por ejemplo, `EscrituraAtomicaJson`) que reciba la ruta y los datos; cada llamador conserva su mensaje de error actual.
3. **PHPDoc.** El informe echa en falta PHPDoc en `BackofficePolicy::gestionarMundos()` (el único método de la clase sin él), `CargaMundo`, `ExcluirOperacionesMundos`, `MundosDestinoCommand` y `MundosProcesarCommand`. Aplica `docs/decisiones-tecnicas.md` §3.2: añade PHPDoc solo donde diga algo que el código no dice. En `gestionarMundos()` sí aporta: quién puede (permiso `configuracion.acceder`), nunca en producción y nunca un usuario desactivado. En `ExcluirOperacionesMundos`, la barrera y el 503. En `CargaMundo` y los dos comandos, solo si hay una regla o restricción no evidente; no pongas PHPDoc que repita la firma.
4. **`SESSION.md`.** La línea 3 dice «fase 2 publicada; fases 3–5 verificadas y listas para publicar», pero `fa95b5ab` ya publicó las fases 3–5. Actualiza la cabecera al estado real y al de esta tarea.

## Paso 0 — Comprobar antes de tocar nada

```
git pull --rebase origin master
gh run list --workflow quality.yml --limit 1
```

El último run de «Calidad de código» tiene que estar en verde (en `fa95b5ab` lo estaba: run 51589556248). Si no, para.

Comprueba que el código sigue como se describe arriba y que `TF-MDO-10` a `TF-MDO-17` siguen libres (`git grep -n 'TF-MDO-1[0-7]'`).

## Reglas

1. **Un commit por tarea** (`AGENTS.md` §6); la tarea 2 puede llevar dos.
2. **Sin cambio de conducta** salvo lo que pide cada tarea: registrar excepciones, mostrar motivos seguros, dejar pasar `/up`, calcular una vez por renderizado y limitar la lista mostrada.
3. **Tests:** Dado/Cuando/Entonces, con el **negativo comprobado** donde se indica (rompe a propósito la condición y el test tiene que fallar; escribe en el CHANGELOG qué rompiste).
4. **Tests locales:** solo PostgreSQL `vida_testing`; máximo 15 ficheros por ejecución. Regresión: `InstantaneaTest`, `MundosDelPaqueteTest`, `DemoEnProduccionTest`, `DemoCiamTest`, `DemoAditivoTest` y los ficheros nuevos.
5. **No se añaden entradas a `vida/phpstan-baseline/`.**
6. **Nada se ejecuta contra staging** ni se habilita `vida.mundos.destructivos` fuera de los tests.

## Documentación y registro (último commit)

- **`CHANGELOG-122026.md`:** una entrada por tarea, con los commits, los tests y qué se rompió para cada negativo.
- **`SESSION.md`:** cabecera corregida y estado de estas tareas.
- **`BACKLOG.md`:** la entrada de §1.4 «Correcciones del informe de calidad del 25 de diciembre» (subida con esta instrucción): déjala en «hecho» con la fecha y los commits.
- **`decisiones-sesion.md`:** las `DS-…` que abras (retención de `solicitudes/` y `resultados/`, y cualquier abaratamiento de la barrera).
- **`propuestas-docs.md`:** una `PD-…` solo si alguna corrección cambia algo descrito en `docs/`.

## Qué NO hacer

- **No** guardar trazas ni mensajes de excepción con rutas en los JSON de solicitudes que ve la página.
- **No** cambiar el diseño de exclusión y barrera de `DS-2026-12-23-01` y `DS-2026-12-23-07`.
- **No** borrar ficheros de `control/solicitudes/` ni de `control/resultados/` sin decisión de Francisco.
- **No** cambiar la API pública de `GestorInstantaneas` ni el SQL de restauración.
- **No** cambiar quién puede gestionar mundos.
- **No tocar** `CLAUDE.md`, `AGENTS.md` ni `docs/`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Criterios de cierre

- Pint `--test` y PHPStan nivel 6 en verde, sin entradas nuevas en el baseline.
- Los tests de regresión y los nuevos `TF-MDO-10` a `TF-MDO-17` en verde. El run de «Calidad de código» del último commit, en verde.
- `CHANGELOG-122026.md` y `SESSION.md` al día, con la cabecera de `SESSION.md` corregida.
- `BACKLOG.md` §1.4: la entrada en «hecho».
- Las `DS-…` abiertas, si las hay, listadas en el cierre.
