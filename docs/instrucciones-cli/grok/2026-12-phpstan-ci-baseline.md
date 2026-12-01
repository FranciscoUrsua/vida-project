# Instrucciones CLI — «Calidad de código» en verde: entradas del baseline de PHPStan que ya no casan

**Origen:** informe de calidad del 2026-12-01, hallazgo 1. El workflow «Calidad de código» (`.github/workflows/quality.yml`, paso «Análisis estático (PHPStan)») falla en todos los pushes desde `912c894c`. El último en verde es `3e203ff9`. Sigue en rojo en `3384d6a2` (run `46611573105`).
**Estado:** listo. Francisco revisó el fichero el 2026-12-01 y pidió subirlo.
**Quién aplica qué:** Claude CLI solo toca `vida/phpstan-baseline/*.neon` (retirar entradas, nunca añadirlas) y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y, si pregunta algo, `decisiones-sesion.md`. **Esta instrucción no autoriza a tocar código de aplicación**, ni `phpstan.neon`, ni `CLAUDE.md` ni `docs/`.

Lee primero `CLAUDE.md` § «Análisis estático (PHPStan)» (L99–L106), `docs/decisiones-tecnicas.md` § 2.4 (L105–L117, sobre todo el baseline por módulo con trinquete de L117), `vida/phpstan.neon` (L1–L30) y `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md`. Si lo que ves no coincide con este encargo, **detente y pregunta** (y abre una `DS-…`).

## Objetivo

Que «Calidad de código» vuelva a verde sin esconder nada. Para eso se retiran del baseline las entradas que ya no casan con ningún error. Además, que el estado de PHPStan que se escribe en SESSION y CHANGELOG sea el del CI y no el de un análisis local por rutas.

## Por qué está en rojo

- `vida/phpstan.neon` L30: `reportUnmatchedIgnoredErrors: true`. Si una entrada del baseline no casa con ningún error, el análisis falla. Es el trinquete del 29 de noviembre.
- `912c894c` (`refactor(ciudadania): extraer relaciones y unidad de convivencia…`) sacó `relacionesAgrupadas()` de `CiudadanoPage` a `Modules/Ciudadania/app/Http/Livewire/RelacionesPersona.php` (L186) y retiró el `?->id ??` de `CiudadanoPage`. Las dos entradas de `vida/phpstan-baseline/intervencion.neon` que los ignoraban siguen ahí.
- Un análisis por rutas (`… analyse Modules/X`, como dice `CLAUDE.md` L105) **no informa** de las entradas que sobran. Por eso SESSION y CHANGELOG dicen «PHPStan limpio» desde la fase 3 aunque el CI está en rojo.
- El CI de `3384d6a2` (run `46611573105`, mismo resultado en `136587cd` y `ff602873`) da **exactamente dos errores**, los dos del tipo «Ignored error pattern … was not matched in reported errors», y **ningún error real**. El paso de Pint (`vendor/bin/pint --test`) está en verde. El workflow no ejecuta Rector.

## 1. Comprobar el estado antes de tocar nada

```
gh run list --workflow quality.yml --limit 1
gh run view <id> --log-failed
```

Anota el SHA y el id del run. Si el log trae algo distinto de las dos entradas de abajo (otra entrada sin casar, un error real, Pint en rojo), **para**. No sigas con el paso 2 y pregunta (`DS-…`).

## 2. Retirar las dos entradas de `vida/phpstan-baseline/intervencion.neon`

Las dos tienen `path: '../Modules/Intervencion/app/Http/Livewire/CiudadanoPage.php'` y `count: 1`:

- L3–L7, `identifier: nullsafe.neverNull`, mensaje `'#^Using nullsafe property access "\?\-\>id" on left side of \?\? is unnecessary\. Use \-\> instead\.$#'`.
- L15–L19, `identifier: return.type`, mensaje que empieza por `'#^Method Modules\\Intervencion\\Http\\Livewire\\CiudadanoPage\:\:relacionesAgrupadas\(\) should return …'`.

Borra cada bloque `-` completo (con su línea en blanco). No toques la entrada de `CiudadanoPage::planesDeLaPersona()` (L9–L13) ni ninguna otra: esas siguen casando. El fichero pasa de 38 a 36 entradas.

Reglas:

- **Nunca** se añade una entrada ni se regenera el baseline (`--generate-baseline`), tampoco «para que pase». `CLAUDE.md` L101–L103 y `vida/phpstan.neon` L3–L4.
- No cambies `reportUnmatchedIgnoredErrors` ni `ignoreErrors` de `phpstan.neon`.
- No toques `CiudadanoPage.php`, `RelacionesPersona.php` ni ningún otro fichero de código para que PHPStan deje de quejarse.

## 3. Análisis completo, sin rutas

En local, el modo paralelo no termina en esta máquina (1 CPU; `SESSION.md` L248, `CHANGELOG-112026.md` L1574). Prueba primero el script del CI:

```
cd vida && composer analyse-ci
```

Si se queda parado, lánzalo en serie, **sin rutas** (mismas opciones que usa `SESSION.md` L248, sin `Modules/X`):

```
cd vida && vendor/bin/phpstan analyse --memory-limit=2G --debug --no-progress --error-format=raw
```

Si tampoco termina, dilo en SESSION y deja que mande el CI (paso 5). **No** des por bueno un análisis por módulo: con rutas, PHPStan no informa de las entradas sin casar.

**Si aparece cualquier error además de los ya retirados** (un error real, otra entrada sin casar en otro módulo, un `count` que no cuadra): **para**. No añadas entradas ni cambies código. Abre una `DS-…` en `decisiones-sesion.md` con la salida literal y pregunta qué hacer. Si no hay respuesta, queda `pendiente` y va a `BACKLOG.md`. Única excepción: una entrada que salga como «was not matched in reported errors» se retira igual que las del paso 2, y se apunta en el CHANGELOG.

## 4. Propuesta para `CLAUDE.md` (no la apliques)

Añade a `propuestas-docs.md` la propuesta del final de este fichero (`PD-…`, con el `NN` correlativo del día y la hora de Madrid del momento en que la escribes). **No** edites `CLAUDE.md`: el gancho lo impide y la aplica Francisco. Mientras no la aplique, compórtate ya según ella en esta sesión y en las siguientes.

## 5. Commit, push y CI

`git add` fichero a fichero (nunca `-A`, `.`, `-u` ni `commit -a`; nunca `CLAUDE.md` ni `docs/`). No añadas `.claude/hooks/__pycache__/`:

```
git add vida/phpstan-baseline/intervencion.neon CHANGELOG-122026.md SESSION.md propuestas-docs.md
```

(Añade `decisiones-sesion.md` solo si has abierto una `DS-…`, y `BACKLOG.md` solo si has escrito en él.)

Después del push:

```
gh run list --workflow quality.yml --limit 1
gh run watch <id>
```

La tarea solo está cerrada con ese run en **verde** sobre tu commit. Si sale en rojo, no lo arregles a ciegas: copia los errores, para y pregunta (`DS-…`).

## Fuera de alcance

- Código de aplicación de cualquier módulo, aunque PHPStan proponga un arreglo «mecánico».
- Reducir el resto del baseline (BACKLOG § 1.4 «Reducir el baseline de PHPStan»).
- Rector (el workflow no lo ejecuta) y Pint (en verde).
- Reescribir las entradas antiguas de SESSION/CHANGELOG que dicen «PHPStan limpio». Basta con la nota del CHANGELOG de abajo.
- Corregir `docs/decisiones-tecnicas.md` L110 (`phpstan-baseline.neon` con 772 errores, anterior al baseline por módulo). Si quieres, abre otra `PD-…`; no lo edites.
- Hallazgos 2 a 10 del informe del 2026-12-01.

## Al terminar

Commit sugerido (conventional commits, como pide `CLAUDE.md` L179, y el mismo ámbito que el arreglo anterior del baseline, `fe316c08`):

- `fix(calidad): retirar del baseline de Intervención dos entradas que ya no casan`

**CHANGELOG-122026.md**, entrada del día:

- Cuántas entradas se retiraron y de qué fichero (2, `intervencion.neon`, 38 → 36), cuáles (`CiudadanoPage::relacionesAgrupadas()`, `return.type`; `?->id ??`, `nullsafe.neverNull`) y por qué (las dejó sin error `912c894c`).
- «Calidad de código» estuvo en rojo de `912c894c` a `3384d6a2`, aunque las entradas de SESSION de esos días decían «PHPStan limpio»: se había analizado por rutas.
- La `PD-…` abierta y, si la hay, la `DS-…`.
- El id del run en verde.

**SESSION.md**: el estado de PHPStan que escribes es el de `gh run list --workflow quality.yml --limit 1` (SHA, id del run, verde/rojo), no el de una ejecución local. Si el análisis completo en local no terminó, dilo.

**BACKLOG.md**: si queda alguna `DS-…` pendiente, apúntala. Si no, no hace falta entrada nueva.

## Comprobaciones (no son tests PHPUnit)

- `CI-01`: `git diff --stat` del commit solo toca `vida/phpstan-baseline/intervencion.neon` (2 bloques borrados, ninguna línea añadida) y ficheros de la raíz. Ningún fichero bajo `vida/app`, `vida/Modules`, `CLAUDE.md` ni `docs/`.
- `CI-02`: el análisis completo, sin rutas, termina sin errores. Si no se pudo terminar en local, se dice en SESSION.
- `CI-03`: `gh run list --workflow quality.yml --limit 1` está en `success` sobre el commit de esta tarea. Los pasos «Formato (Pint, solo comprobación)» y «Análisis estático (PHPStan)» están en verde.
- `CI-04`: ninguna entrada nueva en `vida/phpstan-baseline/` (`git diff` sin líneas `+` en esos ficheros).
- `CI-05`: la `PD-…` está en `propuestas-docs.md` con estado `pendiente`, y `CLAUDE.md` no ha cambiado.

## Texto exacto de la propuesta para `propuestas-docs.md`

```markdown
## PD-AAAA-MM-DD-NN

- **Fecha y hora:** AAAA-MM-DD HH:MM (Europe/Madrid)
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
- **Estado:** pendiente
```

## Entrada de `BACKLOG.md` (se añade al subir esta instrucción)

En § 1.4 «Calidad de código, tests y rendimiento»:

```markdown
**«Calidad de código» en rojo desde `912c894c`** (2026-12-01) · transversal. Dos entradas de `phpstan-baseline/intervencion.neon` ya no casan (`CiudadanoPage::relacionesAgrupadas()` y un `nullsafe.neverNull` de `CiudadanoPage.php`) y el trinquete hace fallar el CI. Retirarlas y pasar PHPStan sin rutas; nunca añadir entradas. Instrucciones: `docs/instrucciones-cli/grok/2026-12-phpstan-ci-baseline.md`.
```
