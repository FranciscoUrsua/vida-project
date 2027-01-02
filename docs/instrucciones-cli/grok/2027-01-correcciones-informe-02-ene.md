# Instrucciones CLI — Correcciones del informe de calidad del 2 de enero: reintentos de preparación sin tests, `SolicitudExportacionAnaliticaService` como clase dios, comprobación del perfil técnico triplicada, Security en rojo por `PKSA-ksz1-8djv-qfc9`, infraestructura de EA-E2 sin proveedor real y comando de purga sin test

**Origen:** informe de calidad del 2027-01-02 (del 1 ene, 08:20, al 2 ene, 08:18, hora de Madrid; commits `4d02be59..364ae965`, 12 commits). Francisco pidió el 2 ene 2027, 11:43 (hora de Madrid), «Escribe instrucciones para que codex arregle estos problemas». El encargo cubre los seis hallazgos del informe.
**Fecha:** 2027-01-02. Escrito sobre `master` en `364ae965`. Las líneas y los nombres de abajo son de ese commit. Si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**. Comprueba el contenido, no solo el número de línea.
**Estado:** listo para aplicar.
**Destinatario:** Codex CLI. Rigen `AGENTS.md` y no `CLAUDE.md` (`AGENTS.md` §7).
**Quién aplica qué:** Codex toca el código de aplicación (`vida/app`), `vida/composer.lock`, los tests y los ficheros de la raíz que le corresponden: `CHANGELOG-012027.md`, `SESSION.md`, `BACKLOG.md` y `decisiones-sesion.md`. **No** toca `AGENTS.md`, `CLAUDE.md` ni `docs/`, y **no** abre `PD-…` por este encargo (DS-2026-12-30-01). Este encargo no necesita ningún cambio de documentación. Si al aplicarlo ves que un documento de `docs/` queda desfasado, dilo en el cierre y lo actualiza Grok. Las dudas van como `DS-…` en `decisiones-sesion.md`.
**Orden:** tareas 1, 2, 3, 4, 5 y 6, en ese orden. Corresponden a los hallazgos 1 (alta), 4 (media), 3 (media), 2 (media), 6 (baja) y 5 (baja-media) del informe. Un commit por tarea; la tarea 2 solo tiene commit si actualiza el lock.

Ninguna tarea cambia reglas de negocio ni la especificación de la exportación analítica (`docs/exportacion-analitica.md`, DS-2027-01-01-01). EA-E2 sigue abierto: este encargo no lo acepta ni adelanta E3. DS-2027-01-02-01 (cancelación iniciada por una persona) sigue pendiente: no la adelantes.

Lee primero:

- `AGENTS.md` §1.1 (fuentes protegidas), §1.2 (commit y push), §2 (idioma y comentarios), §5 (Pint, PHPStan nivel 6, tests con `composer test-acotado` y auditoría de dependencias de terceros) y §6 (un commit por tarea, `git add` fichero a fichero).
- `decisiones-sesion.md`: DS-2026-12-30-01 (la documentación de los encargos de Grok la cambia Grok), DS-2027-01-01-01 (especificación de la exportación analítica) y DS-2027-01-02-01 (pendiente).
- `docs/instrucciones-cli/2027-01-01-exportacion-analitica.md`, §0 y E2; `BACKLOG.md` §2, «Exportación para analítica».
- `docs/decisiones-tecnicas.md` §3.2 (comentarios y PHPDoc útiles).

## Paso 0 — Comprobar antes de tocar nada

```
git status --short --branch
git pull --ff-only origin master
gh run list --workflow quality.yml --limit 1
gh run list --workflow security.yml --limit 1
gh run list --workflow nightly-tests.yml --limit 1
git grep -nE 'TF-EXP-[0-9]+'
```

En `364ae965` no hay ningún `TF-EXP-…`: los tests de `vida/tests/Feature/Analitica/` no usan identificadores `TF-`. Aquí se reservan `TF-EXP-01` a `TF-EXP-09` para la exportación analítica. Si alguno está ocupado, toma el siguiente libre de esa serie y dilo en el CHANGELOG.

La suite nocturna del 2 ene (run `53273741418`, sobre `364ae965`) terminó en rojo con dos fallos ajenos a este encargo: `TF-QC-37` (`Modules/Centro/database/migrations`, creado en EA-E1, falta en `databaseMigrationsPath` de `phpstan.neon`) y `TF-MUN-11` (`unidades_organizativas` con `vigente_desde` y `vigente_hasta` sin declarar en la equivalencia del paquete). **No los corrijas en este encargo**; anótalos en el cierre.

## Tarea 1 — Tests de los reintentos de preparación (`164d8dff`) (alta)

**Problema.** `164d8dff` añade a `App\Services\Analitica\SolicitudExportacionAnaliticaService` la regla de reintentos y no toca ningún test:

- `private const INTENTOS_MAXIMOS = 3` (línea 25).
- `iniciar()` (líneas 83–143) solo arranca si el estado es `Pendiente` (línea 87); al pasar a `Preparacion` fija `corte` solo si es nulo (`'corte' => $ejecucion->corte ?? now()`, línea 125) y suma 1 a `intentos` (línea 125). Audita `exportacion_preparacion_iniciada` con `intento` (líneas 128–132).
- `prepararEjecucion()` (líneas 145–270), en el `catch` (líneas 224–269): `AuthorizationException` deja `Cancelada` / `autorizacion_no_vigente`; `ValidationException`, `Fallida` / `preparacion_rechazada`; se reintenta solo si no es ninguna de las dos, `intentos < INTENTOS_MAXIMOS` y `esFalloTransitorio()` (líneas 239–242). El reintento vuelve a `Pendiente` / `reintento_programado`, audita `exportacion_reintento_programado` y reencola `IniciarEjecucionExportacionAnalitica` con 30 s si `intentos === 1` y 120 s en otro caso (líneas 260–264). Si no se reintenta, queda `Fallida` / `fallo_tecnico` y audita `exportacion_preparacion_fallida`.
- `esFalloTransitorio()` (líneas 329–343) recorre la cadena de causas: `App\Exceptions\Analitica\FalloTransitorioPreparacionAnalitica`, o `PDOException` con SQLSTATE que empiece por `08`, `40` o `HYT`.
- Si la preparación falla después de custodiar, borra el objeto custodiado (líneas 225–231).

`vida/tests/Feature/Analitica/SolicitudExportacionAnaliticaServiceTest.php` tiene 7 tests y ninguno menciona `FalloTransitorioPreparacionAnalitica`, el límite de intentos ni los reintentos. `SESSION.md` dice: «Localmente no se lanzó la suite acotada para este cambio».

**Qué hacer.** Solo tests. No cambies el código de producción en esta tarea. Si un test nuevo revela un error en los reintentos, **no lo arregles en silencio**: deja el test escrito, márcalo como fallo conocido en el CHANGELOG, abre una `DS-…` con lo que falla y sigue con la tarea 2.

Ten en cuenta que `vida/phpunit.xml` fija `QUEUE_CONNECTION=sync` (línea 56), y con el driver `sync` un job con retraso se ejecuta en el acto. Usa `Queue::fake()` para que el reintento no se ejecute dentro de la misma llamada, y simula cada reintento llamando otra vez a `iniciar()` sobre la misma ejecución, como haría el job reencolado.

**Tests.** En `SolicitudExportacionAnaliticaServiceTest`, con un proveedor anónimo como los que ya usa el fichero (`preparar()` registra uno que funciona):

| Id | Caso | Esperado |
|---|---|---|
| TF-EXP-01 | El proveedor lanza `FalloTransitorioPreparacionAnalitica` en todos los intentos; se llama a `iniciar()` tres veces | Tras el 1.º y el 2.º intento: `Pendiente`, `reintento_programado`, un `IniciarEjecucionExportacionAnalitica` reencolado con 30 s y 120 s respectivamente. Tras el 3.º: `Fallida`, `fallo_tecnico`, `intentos = 3`, ningún job nuevo. Una 4.ª llamada a `iniciar()` no cambia nada. [negativo: cambia `INTENTOS_MAXIMOS` a 4 y el test tiene que fallar] |
| TF-EXP-02 | El proveedor lanza `FalloTransitorioPreparacionAnalitica` en el 1.º intento y funciona en el 2.º; se registra el `corte` que recibe cada llamada a `leer()` | Termina `Preparada`, `intentos = 2`, y el `corte` es el mismo en los dos intentos y en la ejecución. [negativo: quita `?? now()` de la línea 125 o fuerza un corte nuevo y el test tiene que fallar] |
| TF-EXP-03 | Igual que TF-EXP-02 | Hay un solo objeto en `Storage::disk('documentos')`, y es el que guarda `resultado_objeto`. |
| TF-EXP-04 | El proveedor lanza, en casos separados, una `ValidationException`, una `AuthorizationException` y una `RuntimeException` | Ninguno se reintenta ni reencola nada: `Fallida` / `preparacion_rechazada`, `Cancelada` / `autorizacion_no_vigente` y `Fallida` / `fallo_tecnico`. [negativo: quita `! $falloValidacion` de la línea 240 y el test tiene que fallar] |
| TF-EXP-05 | Una `RuntimeException` cuya causa anterior (`getPrevious()`) es `FalloTransitorioPreparacionAnalitica` | Se trata como transitoria: `Pendiente`, `reintento_programado`. |
| TF-EXP-06 | Auditoría en el escenario de TF-EXP-01 y en el de TF-EXP-02 (tabla `audits`, `contexto->evento`) | Hay un `exportacion_preparacion_iniciada` por intento, con su `intento`; un `exportacion_reintento_programado` por reintento; y `exportacion_preparacion_fallida` o `exportacion_preparada` al final. |

Anota en el CHANGELOG el resultado de `composer test-acotado` con el número de tests y aserciones.

## Tarea 2 — Security en rojo por `PKSA-ksz1-8djv-qfc9` (media)

**Problema.** `6fef198e` cambió `.githooks/pre-commit` y `vida/security-check.sh` para que las vulnerabilidades de dependencias de terceros solo avisen en el hook (`AGENTS.md` §1.2 y §5). El workflow «Security» sigue ejecutando `composer audit --abandoned=ignore --no-interaction` (`.github/workflows/security.yml`, línea 47) y falla en todos los commits desde entonces (último: run `53232470829`, sobre `364ae965`), solo por `PKSA-ksz1-8djv-qfc9`.

Comprobado por Grok el 2 ene: el aviso es de `openspout/openspout`, instalado en `v4.33.2` (`vida/composer.lock`, línea 4785), dependencia de `filament/actions` `v5.12.2` con `^4.23`. El aviso GHSA-2fvc-2hc6-3v92 (severidad media) marca como vulnerables las versiones `>= 3.4.0, <= 4.33.2` y da como parche `4.33.3`, publicado el 31 dic 2026. `BACKLOG.md` §4 ya tiene la entrada «Aviso de dependencia de terceros» (2027-01-01).

**Qué hacer.**

1. Comprueba de nuevo que `4.33.3` existe y es compatible. Actualiza solo ese paquete: `composer update openspout/openspout --with-dependencies` no debe cambiar ningún otro paquete; si cambia otros, usa la opción que limite la actualización a `openspout/openspout`.
2. El commit cambia solo `vida/composer.lock` (y `vida/composer.json` solo si fuera imprescindible, explicándolo). `composer audit` tiene que salir limpio.
3. Retira la entrada «Aviso de dependencia de terceros» de `BACKLOG.md` §4, como se hace con lo cerrado.
4. **Si no hay parche compatible**, o la actualización obliga a cambiar otros paquetes o rompe algo: **no añadas ninguna excepción, ignore ni exclusión por tu cuenta**. Abre una `DS-…` en `decisiones-sesion.md` con la propuesta (una excepción fechada y con motivo en la configuración del audit, o esperar al parche) y deja esta tarea sin commit. Silenciar un aviso de seguridad lo decide Francisco.
5. **No** cambies `.githooks/pre-commit`, `vida/security-check.sh` ni `.github/workflows/security.yml`.

**Tests.** No hay tests nuevos. Lanza `composer test-acotado` sobre los tests que exportan o leen hojas de cálculo si los hay (`git grep -l -i 'openspout\|xlsx' -- vida/tests vida/Modules/*/tests`), además de `SolicitudExportacionAnaliticaServiceTest`. Comprueba que el run de «Security» del commit queda en verde.

## Tarea 3 — Una sola comprobación de «perfil técnico vigente» y revalidación de actores y ámbito sin copias (media)

**Problema.** La misma consulta del perfil técnico de anonimización aparece tres veces:

- `SolicitudExportacionAnaliticaService::perfilTecnicoVigente()` (líneas 320–327; la consulta, línea 326): `PerfilAnonimizacion::query()->activos()->whereKey($id)->where('version', $versionTecnica)->exists()`.
- `PreparadorConjuntosAnaliticos::preparar()` (línea 100): la misma consulta con `first()`; usa `$perfilTecnico->nombre` en la línea 151.
- `ValidadorConfiguracionPerfilExportacion::validar()` (líneas 75–81): la misma consulta con `first()`, precedida de `> 0`; usa `$perfilTecnico->campos` (líneas 85–89).

Además, la vigencia de perfil y actores se comprueba en cuatro sitios con condiciones parecidas pero no iguales:

- `validarActoresYPerfil()` (líneas 302–318), llamada dos veces desde `solicitar()` (líneas 48 y 56): mira `$perfil->versionActual()` y lanza `ValidationException` con «El perfil o sus actores no están vigentes.».
- `iniciar()` (líneas 90–108): mira la versión de la ejecución, exige `$perfil->version_actual !== $version->numero_version` y actores no nulos, y cancela con `autorizacion_no_vigente`.
- `prepararEjecucion()` (líneas 193–197): perfil y actores no nulos, y después llama a `validarActoresYPerfil()`.
- `PreparadorConjuntosAnaliticos::preparar()` (líneas 26–38): añade `$contexto->versionPerfil->isNot($version)` y lanza «El perfil dejó de estar vigente antes de preparar el resultado.».

El ámbito se valida en `validarSolicitud()` (líneas 273–300, con el intervalo de fechas) y en `PreparadorConjuntosAnaliticos` (líneas 86–98), con mensajes distintos.

Revalidar en cada etapa es correcto. El problema es la regla copiada: si cambia el criterio de vigencia, una copia puede quedarse desfasada.

**Qué hacer.** Sin cambio de conducta: mismos estados, códigos, excepciones y mensajes.

1. Crea un único punto para el perfil técnico vigente, por ejemplo un método en `PerfilAnonimizacion` que devuelva el perfil activo con ese id y esa versión, o `null` (`scopeActivos()` está en la línea 102 del modelo). Sustituye las tres consultas. El validador y el preparador siguen necesitando el modelo (líneas 85–89 y 151). Conserva las comprobaciones previas de tipo de cada sitio (el `> 0` del validador, los `is_int` del servicio y del preparador).
2. Para actores, perfil y ámbito, junta en un solo sitio la parte común, por ejemplo en el verificador que propone la tarea 4, devolviendo un motivo. Cada etapa decide qué hace con el motivo (lanzar o cancelar) y conserva su mensaje. Las diferencias entre etapas (qué versión se mira, actores nulos, `versionPerfil->isNot()`) se mantienen explícitas. Si alguna diferencia no está clara, no la unifiques: anótala en el CHANGELOG.
3. Haz esta tarea antes de la tarea 4, para que la extracción de la tarea 4 parta de una sola regla.

**Tests.** Los tests actuales de `SolicitudExportacionAnaliticaServiceTest`, `PerfilExportacionServiceTest` y los de la tarea 1 siguen en verde sin tocarlos. Añade:

| Id | Caso | Esperado |
|---|---|---|
| TF-EXP-07 | Se desactiva el perfil técnico (`estado` distinto de `activo`) después de autorizar el perfil de exportación | Falla en las tres etapas: la solicitud lanza `ValidationException` y no crea ejecución; el inicio deja la ejecución `Cancelada` / `autorizacion_no_vigente`; la preparación directa con `PreparadorConjuntosAnaliticos::preparar()` lanza `ValidationException`. Repite con el perfil técnico activo pero con otra `version`. [negativo: quita `activos()` del punto único y el test tiene que fallar] |

## Tarea 4 — `SolicitudExportacionAnaliticaService` crece como clase dios (media)

**Problema.** `SolicitudExportacionAnaliticaService` pasa de 185 líneas en `60eb58ce` a 345 en `164d8dff`. Mezcla la solicitud (`solicitar()`, líneas 34–81), la máquina de estados del worker (`iniciar()`, líneas 83–143), la preparación y la custodia (`prepararEjecucion()`, líneas 145–270), la revalidación de actores y perfiles, la cancelación por revocación y los reintentos. `IniciarEjecucionExportacionAnalitica::handle()` (líneas 21–24) llama a `$servicio->iniciar()`. Quedan en EA-E2 la cancelación manual (DS-2027-01-02-01), la reconciliación de huérfanos y la evaluación multiconjunto.

**Qué hacer.** Refactorización sin cambio de conducta, en un commit aparte:

1. Deja en `SolicitudExportacionAnaliticaService` la solicitud: `solicitar()` y lo que solo usa ella.
2. Extrae a `EjecutorExportacionAnalitica` (o nombre parecido) `iniciar()`, `prepararEjecucion()`, los reintentos y la cancelación por autorización. `IniciarEjecucionExportacionAnalitica::handle()` llama al ejecutor.
3. Saca la revalidación de vigencia al verificador de la tarea 3 si no quedó ya hecho, con un motivo tipificado.
4. **Los tests actuales llaman a `app(SolicitudExportacionAnaliticaService::class)->iniciar(...)`** (por ejemplo, líneas 57, 80 y 92 de `SolicitudExportacionAnaliticaServiceTest`). Como no se pueden tocar, el servicio conserva un `iniciar()` público que solo delega en el ejecutor. No cambies firmas públicas que usen los tests.
5. Mueve el código tal cual: mismas transacciones, bloqueos, orden de comprobaciones, auditoría, esperas y borrado del objeto custodiado.

**Tests.** `SolicitudExportacionAnaliticaServiceTest` y `PerfilExportacionServiceTest` pasan **sin modificarlos**, incluidos `TF-EXP-01` a `TF-EXP-07`. No hacen falta tests nuevos. En el CHANGELOG, indica las líneas de cada clase antes y después.

## Tarea 5 — Test del comando de purga y de su programación (baja)

**Problema.** `App\Console\Commands\PurgarResultadosAnaliticosCommand` (`analitica:purgar-resultados`, 29 líneas) llama a `CustodiaResultadoExportacionAnalitica::purgarVencidos()` y escribe «Resultados analíticos purgados: N.» (línea 25); si falla, escribe un error y devuelve `FAILURE` (líneas 19–23). Está programado en `vida/routes/console.php` (línea 29): `Schedule::command(PurgarResultadosAnaliticosCommand::class)->everyMinute()->withoutOverlapping()`. `git grep` no encuentra ningún test que nombre el comando. Solo se prueba el servicio, en `test_purga_el_resultado_cifrado_al_vencer_el_ttl_y_conserva_el_historial` (líneas 168–185 del test).

Las preparaciones interrumpidas que se quedan en `Preparacion` ya están anotadas como pendientes de reconciliación en `BACKLOG.md` §2. No las trates aquí.

**Qué hacer.** Solo tests. No cambies el comando ni su programación.

**Tests.** Puedes crear `vida/tests/Feature/Analitica/PurgarResultadosAnaliticosCommandTest.php`. Para el planificador, sigue el patrón de `planificador()` en `vida/tests/Feature/Sistema/RetencionControlMundosTest.php` (líneas 266–272).

| Id | Caso | Esperado |
|---|---|---|
| TF-EXP-08 | Una ejecución `Preparada` con `resultado_expira_en` vencido y otra sin vencer; `$this->artisan('analitica:purgar-resultados')` | Termina con éxito, la salida contiene «Resultados analíticos purgados: 1.», la vencida queda `Caducada` / `resultado_caducado` sin objeto, y la otra sigue `Preparada` con su objeto. |
| TF-EXP-09 | El planificador leído de `routes/console.php` | Hay una tarea de `analitica:purgar-resultados`, cada minuto y sin solapamiento. [negativo: comenta la línea 29 y el test tiene que fallar] |

## Tarea 6 — Infraestructura de EA-E2 sin proveedor real (baja-media): decisión de Francisco

**Problema.** Ninguna clase de `vida/app` ni de `vida/Modules` implementa `ProveedorConjuntoAnalitico` ni `ConectorExportacionAnalitica`, y `CatalogoConjuntosAnaliticos` no se registra en ningún proveedor: el catálogo real está vacío. Solo los tests crean proveedores anónimos. `BACKLOG.md` §2 lo dice: «Sin proveedores de datos reales; el catálogo vacío falla cerrado».

**Lo que dice la especificación.** EA-E2 pide «catálogo, controles y pipeline probados con proveedores/fuentes ficticios en CI» y definir «solo interfaces necesarias para el corte vertical» (`docs/instrucciones-cli/2027-01-01-exportacion-analitica.md`, E2). Los proveedores reales empiezan en EA-E3: «Implementar los proveedores necesarios para estos conjuntos» (organización y citas), y E4 dice «validar ambos conectores antes de multiplicar proveedores» (`docs/exportacion-analitica.md` §9). La especificación no prevé adelantar un proveedor real dentro de E2, y el orden aprobado lo pone en E3.

**Qué hacer.** No implementes ningún proveedor. Abre una `DS-…` en `decisiones-sesion.md` para que Francisco decida el orden, con esta pregunta: si antes de la reconciliación y de la evaluación multiconjunto de EA-E2 se implementa el primer proveedor real (el más sencillo), o si se mantiene el orden aprobado, con los proveedores reales en EA-E3 empezando por citas, y E2 se sigue probando con proveedores ficticios. Incluye las dos opciones y deja la respuesta como pendiente. No sigas con la reconciliación ni con la evaluación multiconjunto hasta que Francisco responda, salvo que él lo indique.

**Tests.** Ninguno.

## Reglas

1. **Un commit por tarea** (`AGENTS.md` §6). Conventional Commits. La tarea 6 solo añade la `DS-…`.
2. **Sin cambio de conducta**, salvo la actualización de `openspout/openspout` de la tarea 2.
3. **Sin tests ejecutados, no hay commit a `master`.** Si los tests acotados de una tarea no se pueden ejecutar (por ejemplo, PostgreSQL `vida_testing` no disponible), no subas esa tarea a `master`: deja el trabajo en una rama, anótalo en `SESSION.md` y dilo en el cierre. Ya pasó dos veces: `4d02be59` (31 dic) y `164d8dff` (2 ene).
4. **Tests:** Dado/Cuando/Entonces, con el negativo comprobado donde se indica (rompe a propósito la condición y el test tiene que fallar; escribe en el CHANGELOG qué rompiste).
5. **Tests locales:** solo con `composer test-acotado` (PostgreSQL `vida_testing`, máximo 15 ficheros por ejecución). Pint `--test` y PHPStan nivel 6 en verde. No se añaden entradas a `vida/phpstan-baseline/`.
6. Nada se ejecuta contra staging.
7. Una vulnerabilidad preexistente en una dependencia de terceros ajena a este encargo no bloquea el commit ni el push (`AGENTS.md` §1.2 y §5), salvo la de la tarea 2, que es objeto del encargo.

## Documentación y registro (último commit)

- **`CHANGELOG-012027.md`:** una entrada por tarea, con los commits, los tests, qué se rompió para cada negativo y, en la tarea 4, las líneas de cada clase antes y después.
- **`SESSION.md`:** estado de estas tareas y, si alguna quedó en una rama por falta de tests, cuál y por qué.
- **`BACKLOG.md`:** la entrada de §2 «Correcciones del informe de calidad del 2 de enero» (subida con esta instrucción): retírala al terminar, como se hace con lo cerrado, y deja el detalle en el CHANGELOG. La tarea 2 retira además «Aviso de dependencia de terceros» de §4. No marques EA-E2 como aceptado.
- **`decisiones-sesion.md`:** las `DS-…` que abras, incluida la de la tarea 6.
- **`propuestas-docs.md`:** nada de este encargo. No abras `PD-…`.

## Qué NO hacer

- **No** cambiar reglas de negocio ni la especificación de la exportación analítica.
- **No** modificar los tests actuales de `SolicitudExportacionAnaliticaServiceTest` ni de `PerfilExportacionServiceTest` en la tarea 4; en la tarea 1 solo se añaden tests.
- **No** cambiar `.githooks/pre-commit`, `vida/security-check.sh` ni los workflows, ni silenciar `PKSA-ksz1-8djv-qfc9` con una excepción.
- **No** implementar proveedores reales, conectores, cancelación manual, reconciliación ni evaluación multiconjunto.
- **No** corregir los dos fallos de la nocturna del 2 ene (`TF-QC-37`, `TF-MUN-11`) dentro de este encargo.
- **No tocar** `AGENTS.md`, `CLAUDE.md` ni `docs/`, ni abrir `PD-…`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Criterios de cierre

- Pint `--test` y PHPStan nivel 6 en verde, sin entradas nuevas en el baseline.
- `SolicitudExportacionAnaliticaServiceTest`, `PerfilExportacionServiceTest` y `TF-EXP-01` a `TF-EXP-09` en verde, cada tarea con sus tests ejecutados antes de subirla a `master`. El run de «Calidad de código» del último commit, en verde.
- `164d8dff` cubierto por tests de reintentos, corte, custodia única, fallos no reintentables y auditoría.
- El run de «Security» en verde por la actualización a `openspout/openspout` `4.33.3`, o una `DS-…` abierta si no había parche compatible.
- La consulta del perfil técnico vigente está en un solo sitio.
- `SolicitudExportacionAnaliticaService` solo contiene la solicitud y la delegación de `iniciar()`; los tests actuales pasan sin cambios.
- El comando de purga y su programación tienen test.
- La `DS-…` de la tarea 6 abierta y pendiente de Francisco.
- `CHANGELOG-012027.md` y `SESSION.md` al día; la entrada de `BACKLOG.md` §2 retirada.
- Las `DS-…` abiertas, las tareas dejadas en una rama y los documentos de `docs/` que hayan quedado desfasados, si los hay, listados en el cierre, junto con los dos fallos de la nocturna.
