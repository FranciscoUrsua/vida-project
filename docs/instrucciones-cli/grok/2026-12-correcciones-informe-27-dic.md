# Instrucciones CLI — Correcciones del informe de calidad del 27 de diciembre: reglas de validación del documento repetidas en `AltaCiudadano` y `FichaCiudadanoPage`, dos listas de estados en la purga del control de mundos y `@return` duplicado en `PrescripcionesPlan`

**Origen:** informe de calidad del 2026-12-27 (periodo del 26 dic 08:16 al 27 dic 08:18, hora de Madrid; commits `a0d6573e..1edc4a9f`, 20 nuevos, 11 con código). Francisco pidió el 27 dic 2026 escribir «las instrucciones del informe de hoy».
**Fecha:** 2026-12-27. Escrito sobre `master` en `49facb23`. Las líneas y los nombres de abajo son de ese commit; si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**. Si ya has aplicado bloques de `docs/instrucciones-cli/grok/2026-12-aplicacion-ds-pendientes.md`, es normal que cambien líneas de la tarea 2 (bloque 4) y de la tarea 1 (el bloque 3 toca `BuscarCiudadanoPage`, no estos ficheros): comprueba el contenido, no solo el número de línea.
**Estado:** listo para aplicar.
**Destinatario:** Claude CLI. Si lo aplica Codex, rigen `AGENTS.md` y no `CLAUDE.md` (`AGENTS.md` §7).
**Quién aplica qué:** el CLI toca el código de aplicación (`vida/app`, `vida/Modules`), los tests y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `AGENTS.md`, `CLAUDE.md` ni `docs/`: el cambio de documentación va como `PD-…` en `propuestas-docs.md`, y las dudas como `DS-…` en `decisiones-sesion.md`.
**Orden:** las tres tareas son de gravedad baja (la 1, baja-media). **Termina antes** `docs/instrucciones-cli/grok/2026-12-aplicacion-ds-pendientes.md` (o, como mínimo, su bloque 4, DS-2026-12-26-03) y aplica después estas tareas en el orden 1, 2, 3. Un commit por tarea.

Lee primero:

- `AGENTS.md` §1.1 (fuentes protegidas), §1.2 (commit y push; auditoría de dependencias de terceros), §2 (idioma y comentarios), §5 (Pint, PHPStan nivel 6 y tests: PostgreSQL `vida_testing`, máximo 15 ficheros por ejecución local) y §6 (un commit por tarea, `git add` fichero a fichero).
- `docs/instrucciones-cli/grok/2026-12-aplicacion-ds-pendientes.md`, bloque 4 (DS-2026-12-26-03): programa la purga semanal y usa `fecha` + 90 días para los resultados antiguos sin `fin`, y dice expresamente que **no** se amplía la lista de estados purgables. La tarea 2 de aquí respeta eso.
- `decisiones-sesion.md`: DS-2026-12-25-01 (retención del control de mundos: 30 y 90 días) y DS-2026-12-26-03.
- `docs/decisiones-tecnicas.md` §3.2 (comentarios y PHPDoc útiles).

## Contexto: cómo está hoy (`49facb23`)

- **Documento:** `App\Rules\DocumentoFiscalEspanol` comprueba formato y letra de control del DNI/NIF y del NIE según el tipo elegido; su constante privada `TIPOS_COMPROBADOS = ['nif', 'nie']` (línea 17) decide qué tipos se comprueban. La lista de tipos admitidos `nif`, `nie`, `pasaporte` aparece como literal en `Modules/Ciudadania/app/Http/Livewire/AltaCiudadano.php` (líneas 205 y 574) y en `Modules/Ciudadania/app/Http/Livewire/FichaCiudadanoPage.php` (línea 580). No existe ningún enum `TipoDocumento`.
- **Purga:** `App\Services\Mundos\RegistroOperaciones::ESTADOS_FINALES = ['completada', 'fallida', 'recuperada', 'rechazada']` (línea 14) marca los estados en los que `guardar()` anota `fin`. `App\Services\Mundos\RetencionControlMundos::ESTADOS_PURGABLES = ['completada', 'fallida']` (línea 29, privada) decide qué se borra y qué solicitud protege su resultado. `App\Console\Commands\MundosPurgarControlCommand` repite «30» y «90» en `$description` (línea 17) y comprueba `app()->isProduction()` (líneas 21–25) antes de llamar a `purgar()`, que vuelve a comprobarlo con `FueraDeProduccion::exigir()` (línea 42).
- **PHPDoc:** `Modules/Intervencion/app/Http/Livewire/Plan/PrescripcionesPlan.php`, `prescripciones()` (líneas 37–40). Es el único `@return` repetido dentro de un mismo bloque PHPDoc en `vida/app`, `vida/Modules` y `vida/tests` en `49facb23`.

## Tarea 1 — Reglas de validación del documento repetidas en `AltaCiudadano` y `FichaCiudadanoPage` (baja-media)

**Problema.** Hay cuatro sitios con reglas de documento casi iguales, pero **no idénticas**:

| Sitio | Tipo de documento | Valor del documento |
|---|---|---|
| `AltaCiudadano::buscar()` (líneas 205–206), solo si `busquedaValorDoc !== ''` | `'busquedaTipoDoc' => ['required', Rule::in(['nif', 'nie', 'pasaporte'])]` | `'busquedaValorDoc' => ['string', 'max:20', new DocumentoFiscalEspanol($this->busquedaTipoDoc)]` (sin `required` ni `nullable`) |
| `AltaCiudadano::consultarPadron()` (línea 282) | no se valida | `'valorDocumento' => ['nullable', 'string', 'max:20', new DocumentoFiscalEspanol($this->tipoDocumento)]` |
| `AltaCiudadano::rules()` (líneas 574–575) | `'tipoDocumento' => 'nullable\|string\|in:nif,nie,pasaporte'` | `'valorDocumento' => ['nullable', 'string', 'max:20', new DocumentoFiscalEspanol($this->tipoDocumento)]` |
| `FichaCiudadanoPage::guardarDocumento()` (líneas 580–581) | `'nuevoTipoDocumento' => 'required\|in:nif,nie,pasaporte'` | `'nuevoValorDocumento' => ['required', 'string', 'max:20', new DocumentoFiscalEspanol($this->nuevoTipoDocumento)]` |

Además, las propiedades siguen siendo `string` con valor por defecto `'nif'` (`AltaCiudadano` líneas 74 y 138, `FichaCiudadanoPage` línea 126), y las vistas repiten las opciones en `<option value="nif|nie|pasaporte">` (`alta-ciudadano.blade.php` líneas 42–44 y 294–296; `ficha-ciudadano-page.blade.php` líneas 501–503).

**Qué hacer.**

1. Crea `App\Enums\TipoDocumento` (enum `string`, en `vida/app/Enums/`, junto a `OrigenDireccion`) con los casos `Nif = 'nif'`, `Nie = 'nie'` y `Pasaporte = 'pasaporte'`, y un método `comprobable(): bool` verdadero solo para `Nif` y `Nie`. Añade un método para obtener los valores admitidos (por ejemplo `valores(): array`) si lo necesitas para las reglas.
2. En `DocumentoFiscalEspanol`, sustituye `TIPOS_COMPROBADOS` por el enum: el tipo recibido sigue siendo `?string`; si `TipoDocumento::tryFrom()` no lo reconoce o el caso no es `comprobable()`, no se comprueba, igual que hoy. El mensaje de error no cambia.
3. Añade a `DocumentoFiscalEspanol` dos helpers estáticos:
   - uno para el valor, por ejemplo `reglas(?string $tipo, ?string $presencia = null): array`, que devuelva `['string', 'max:20', new self($tipo)]` y anteponga `'required'` o `'nullable'` solo si se pide. **No** uses un `bool $requerido`: `buscar()` no lleva ni `required` ni `nullable`, y añadir `nullable` ahí cambiaría las reglas de ese sitio;
   - uno para el tipo, por ejemplo `reglasTipo(bool $requerido, bool $conString = false): array`, que devuelva `required`/`nullable`, `string` solo donde hoy está (`rules()`) y `Rule::in(...)` con los valores del enum. Mantén `Rule::in` en lugar de `Rule::enum` para no cambiar los mensajes de validación.
4. Sustituye con ellos los cuatro sitios de la tabla, conservando en cada uno exactamente sus reglas actuales (presencia, `string`, `max:20` y el tipo que se pasa a `DocumentoFiscalEspanol`). `consultarPadron()` sigue sin validar el tipo.
5. Las propiedades Livewire siguen siendo `string`; no las conviertas en enum. Las vistas no cambian. Tampoco cambies otros literales `'nif'`/`'nie'` que no son reglas de validación de estos formularios: `UnidadConvivenciaPanel::documentoParaPadron()` (línea 222, `whereIn('tipo', ['nif', 'nie'])`), `IdentificadorFiscalEspanol` (línea 25) y los conectores del Padrón de Madrid (`LectorRespuestaEpob`, `PeticionEpob`).
6. Sin cambio de conducta: mismos valores aceptados y rechazados, mismos mensajes.

**Tests.** Siguen en verde sin cambiar aserciones: `TF-LH1-04` y `TF-LH1-05` (`Modules/Ciudadania/tests/Feature/Livewire/AltaCiudadanoTest.php`), `TF-LH1-06` (`Modules/Ciudadania/tests/Feature/Livewire/FichaCiudadanoPageTest.php`), `AltaCiudadanoTest`, `FichaCiudadanoPageTest` y `tests/Feature/Acceso/DocumentoCanonicoTest.php`. Añade:

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-LH1-24 | Un tipo de documento no admitido (por ejemplo `otro`) en la búsqueda del alta, en `rules()` del alta y en `guardarDocumento()` de la ficha | Se rechaza en los tres sitios, igual que antes del cambio. [negativo] |
| TF-LH1-25 | Los helpers: reglas del valor sin presencia, con `nullable` y con `required`; reglas del tipo con y sin `string`; `comprobable()` de los tres casos | Cada combinación devuelve exactamente las reglas de la tabla de arriba; solo `Nif` y `Nie` son comprobables. Puede ir en un test unitario nuevo o en `AltaCiudadanoTest` |

## Tarea 2 — Dos listas de estados y retención repetida en la purga del control de mundos (baja)

**Coordinación con DS-2026-12-26-03.** Haz esta tarea **después** del bloque 4 de `docs/instrucciones-cli/grok/2026-12-aplicacion-ds-pendientes.md`. Ese bloque programa `vida:mundos:purgar-control --aplicar` cada semana fuera de producción, hace que `vencido()` use `fecha` + 90 días para los **resultados** sin `fin`, ajusta TF-LH1-10 y TF-LH1-15 y actualiza los comentarios de cabecera del comando y del servicio. Su aviso dice que DS-2026-12-26-03 no cambia la lista de estados purgables y que no se amplíe. Esta tarea **no** cambia qué se borra: solo enlaza las dos listas y quita repeticiones.

**Problema.**

- `RegistroOperaciones::ESTADOS_FINALES` (línea 14) y `RetencionControlMundos::ESTADOS_PURGABLES` (línea 29) son dos listas de la misma máquina de estados, en clases distintas y sin vínculo. **No son la misma lista a propósito:** `recuperada` y `rechazada` son finales (reciben `fin`), pero TF-LH1-10 exige que se conserven. Unificarlas en una sola lista cambiaría lo que se purga, y eso no está autorizado.
- `ESTADOS_PURGABLES` se usa en dos sitios con sentidos distintos: en `purgarBloqueado()` (línea 59), una solicitud cuyo estado **no** está en la lista protege su resultado; en `vencido()` (línea 107), solo se borra un registro cuyo estado **sí** está en la lista.
- `$description` del comando (línea 17) repite «30» y «90», que ya están en `RetencionControlMundos::DIAS_SOLICITUDES` (línea 25) y `DIAS_RESULTADOS` (línea 27).
- Doble guarda de producción: el comando (líneas 21–25) responde «El control de mundos no existe en producción.» y `FAILURE`; el servicio (línea 42) lanzaría `RechazoOperacionMundosException` con «… crea datos de demo o de prueba y no se ejecuta en producción.», que el comando ya captura (líneas 29–32).

**Qué hacer.**

1. **Estados.** No crees un enum ni fusiones las listas. Deja `ESTADOS_PURGABLES` con `['completada', 'fallida']` y documéntala como subconjunto intencionado de `RegistroOperaciones::ESTADOS_FINALES`: finales que se pueden purgar; `recuperada` y `rechazada` son finales pero se conservan (TF-LH1-10, DS-2026-12-26-03). Para que el test pueda comprobarlo, hazla `public` (o expón los valores con un método público); no cambies su uso en las líneas 59 y 107.
2. **Descripción del comando.** Constrúyela a partir de las constantes, por ejemplo en el constructor con `$this->setDescription(sprintf(...))` usando `RetencionControlMundos::DIAS_SOLICITUDES` y `DIAS_RESULTADOS`, con el mismo texto visible que hoy. Si el bloque 4 ya cambió el texto, conserva el texto que haya dejado.
3. **Guarda de producción.** Deja una sola guarda, la del servicio, que protege cualquier llamada. Quita el `if (app()->isProduction())` del comando y deja que la excepción del servicio llegue al `catch (RechazoOperacionMundosException $e)`, que muestra el mensaje y devuelve `FAILURE`. En producción cambia el texto del error (pasa a ser el de `FueraDeProduccion::exigir()`); el código de salida sigue siendo `FAILURE` y no se borra nada. TF-LH1-14 solo comprueba que falla y que el fichero sigue: no cambies sus aserciones. Anota el cambio de texto en el CHANGELOG. No modifiques el mensaje de `FueraDeProduccion`, que usan otros servicios.
4. No cambies la programación semanal, el criterio de `fecha` + 90 días, la exclusión, el candado, la protección del resultado de una solicitud sin terminar ni el trato de ilegibles y enlaces.

**Tests** (`tests/Feature/Sistema/RetencionControlMundosTest.php`). TF-LH1-09 a TF-LH1-15, con los ajustes que haya hecho el bloque 4, siguen en verde. Añade:

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-LH1-26 | Los estados purgables frente a los finales | Todo estado purgable está en `RegistroOperaciones::ESTADOS_FINALES`; `recuperada` y `rechazada` están en los finales y no en los purgables. [negativo] |
| TF-LH1-27 | `php artisan help vida:mundos:purgar-control` (o la descripción del comando) | La descripción contiene los días de `DIAS_SOLICITUDES` y `DIAS_RESULTADOS`. En producción, el comando con `--aplicar` falla, no borra nada y muestra el mensaje de la guarda del servicio |

## Tarea 3 — `@return` duplicado en `PrescripcionesPlan` (baja)

**Problema.** En `Modules/Intervencion/app/Http/Livewire/Plan/PrescripcionesPlan.php`, el docblock de `prescripciones()` tiene dos veces `@return Collection<int, Prescripcion>` (líneas 38 y 39), y el mismo tipo ya está en `@property-read` de la clase (línea 20).

**Qué hacer.**

1. Deja una sola línea `@return Collection<int, Prescripcion>`. No toques el comentario de la clase (líneas 13–19) ni `@property-read`.
2. Antes de cada commit de estas tareas, revisa los bloques PHPDoc de los ficheros tocados para detectar etiquetas repetidas.

**Tests.** `TF-LH1-01` a `TF-LH1-03` y `TF-LHF-10` a `TF-LHF-12` (`Modules/Intervencion/tests/Feature/Seguridad/PrescripcionPlanTest.php`) siguen en verde. No hace falta test nuevo.

## Paso 0 — Comprobar antes de tocar nada

```
git status --short --branch
git pull --ff-only origin master
gh run list --workflow quality.yml --limit 1
gh run list --workflow nightly-tests.yml --limit 1
```

Comprueba que el código sigue como se describe arriba y que `TF-LH1-24` a `TF-LH1-27` siguen libres (`git grep -nE 'TF-LH1-2[4-7]'`; en `49facb23` el último usado es `TF-LH1-15`, y `2026-12-aplicacion-ds-pendientes.md` reserva `TF-LH1-16` a `TF-LH1-23`). Si alguno está ocupado, toma el siguiente libre y dilo en el CHANGELOG. Si el código no coincide con lo descrito, para y abre una `DS-…`.

## Reglas

1. **Un commit por tarea** (`AGENTS.md` §6). Conventional Commits.
2. **Sin cambio de conducta** salvo el texto del error del comando de purga en producción (tarea 2, punto 3).
3. **Tests:** Dado/Cuando/Entonces, con el negativo comprobado donde se indica (rompe a propósito la condición y el test tiene que fallar; escribe en el CHANGELOG qué rompiste).
4. **Tests locales:** solo PostgreSQL `vida_testing`; máximo 15 ficheros por ejecución. Pint `--test` y PHPStan nivel 6 en verde. No se añaden entradas a `vida/phpstan-baseline/`.
5. **Nada se ejecuta contra staging.**
6. Una vulnerabilidad preexistente en una dependencia de terceros ajena a este encargo no bloquea el commit ni el push (`AGENTS.md` §1.2 y §5); infórmala en el cierre.

## Documentación y registro (último commit)

- **`CHANGELOG-122026.md`:** una entrada por tarea, con los commits, los tests y qué se rompió para cada negativo.
- **`SESSION.md`:** estado de estas tareas.
- **`BACKLOG.md`:** la entrada de §1.4 «Correcciones del informe de calidad del 27 de diciembre» (subida con esta instrucción): déjala en «hecho» con la fecha y los commits.
- **`decisiones-sesion.md`:** las `DS-…` que abras.
- **`propuestas-docs.md`:** una `PD-…` solo si alguna corrección cambia algo descrito en `docs/`.

## Qué NO hacer

- **No** unificar `ESTADOS_PURGABLES` con `ESTADOS_FINALES` ni añadir `recuperada` o `rechazada` a los estados purgables.
- **No** cambiar la programación semanal ni el criterio de `fecha` + 90 días de DS-2026-12-26-03.
- **No** añadir `nullable` a `busquedaValorDoc` en `AltaCiudadano::buscar()`, ni validar el tipo en `consultarPadron()`.
- **No** convertir en enum las propiedades Livewire del tipo de documento ni cambiar las vistas.
- **No** cambiar el mensaje de `FueraDeProduccion::exigir()`.
- **No tocar** `AGENTS.md`, `CLAUDE.md` ni `docs/`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Criterios de cierre

- Pint `--test` y PHPStan nivel 6 en verde, sin entradas nuevas en el baseline.
- `TF-LH1-01` a `TF-LH1-06`, `TF-LH1-09` a `TF-LH1-15` (con los ajustes del bloque 4), los nuevos `TF-LH1-24` a `TF-LH1-27`, `AltaCiudadanoTest`, `FichaCiudadanoPageTest`, `DocumentoCanonicoTest` y `PrescripcionPlanTest` en verde. El run de «Calidad de código» del último commit, en verde.
- Las reglas de documento salen de un solo sitio y el enum `TipoDocumento` decide qué tipos se comprueban, con las mismas reglas en cada formulario.
- `ESTADOS_PURGABLES` sigue siendo `['completada', 'fallida']`, documentada como subconjunto de `ESTADOS_FINALES` y comprobada por test.
- La descripción del comando de purga toma los días de las constantes, y solo queda la guarda de producción del servicio.
- `PrescripcionesPlan::prescripciones()` tiene un solo `@return`.
- `CHANGELOG-122026.md` y `SESSION.md` al día.
- `BACKLOG.md` §1.4: la entrada en «hecho».
- Las `DS-…` abiertas, si las hay, listadas en el cierre.
