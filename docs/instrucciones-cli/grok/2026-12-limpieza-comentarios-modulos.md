# Instrucciones CLI — Limpieza de comentarios y PHPDoc en el resto de módulos (regla de `CLAUDE.md` §2)

**Origen:** `DS-2026-12-02-04` (Q-4, regla de comentarios aprobada el 2026-12-02 10:16: «Me parece perfecto»), tarea 5 de `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md` (hecha en `fdfe52ca`, solo `Modules/Comunitaria/app`) y la entrada del BACKLOG «Comentarios y PHPDoc de relleno en el resto de módulos». El 2026-12-03 11:48 Francisco contestó: «OK a las instrucciones de limpieza de comentarios por módulos».
**Estado:** listo para aplicar. **No** tiene dependencias con otras instrucciones: se puede empezar cuando el CI esté en verde y no haya otra tarea abierta en el módulo que toca el paso (ver Paso 0).
**Quién aplica qué:** Claude CLI toca solo comentarios y docblocks de `vida/Modules/<X>/app` y de `vida/app`, un test nuevo por módulo y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `CLAUDE.md` ni `docs/` (el gancho lo impide).

Lee primero:

- `CLAUDE.md` §2 «PHPDoc y comentarios» (la regla: *un comentario o PHPDoc solo se escribe si dice algo que el código no puede decir: el porqué, la regla de negocio o la decisión que lo exige —citándola—, un efecto secundario o una restricción no evidente, o un tipo que PHPStan necesita; no se describe lo que el código ya dice ni se ponen etiquetas redundantes como `@return void`*), «Análisis estático (PHPStan)» y «Tests» (máximo de 15 ficheros de test por ejecución), y §4 punto 5 (un commit por paso).
- `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, **tarea 5** y `CI-08`: es el método que se repite aquí. Esta instrucción no lo vuelve a explicar entero; lo hace obligatorio y añade el orden, las salvaguardas y los pasos.
- La entrada del CHANGELOG del 2026-12-02 «Comentarios y PHPDoc solo donde dicen algo que el código no dice (Comunitaria)»: la medición, la limpieza mecánica por tokens, la revisión a mano de los resúmenes y el resultado (2 165 → 1 143 líneas de comentario; 69 → 0 `@return void`; 288 → 69 `@param`).
- `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md`: cómo se abre una `DS-…`.

Si lo que ves en el código no coincide con lo que dice aquí, **para y abre una `DS-…`**.

## Regla

1. **Sin cambio de conducta y sin cambio de código.** Solo se borran o se reescriben comentarios y docblocks. Ni una línea de código, ni un `use`, ni un espacio fuera de los comentarios. La prueba es `CI-08` (tokens idénticos).
2. **Alcance:** `vida/Modules/<X>/app` de cada módulo de la lista de abajo, y `vida/app` al final. **No** se tocan tests, migraciones, vistas (Blade), seeders ni configuración. **Comunitaria queda fuera: ya está hecha** (`fdfe52ca`).
3. **Un módulo por paso, un paso cerrado antes del siguiente** (tests, CI en verde, push, CHANGELOG, SESSION). Un commit por módulo; si el módulo es grande (columna «Commits» de la tabla), uno por subcarpeta, cada uno cerrado con sus comprobaciones.
4. **Los comentarios que dicen algo, se quedan; los dudosos, se preguntan.** Si al quitar un comentario ves que contiene un «porqué» que no se entiende, que cita una `RN-…`, `DS-…` o `PD-…` que no encuentras, o que describe algo que el código ya no hace, **no lo borres ni lo reescribas**: déjalo, y abre una `DS-…` por módulo con la lista (`fichero:línea`, texto del comentario, qué duda tienes). El paso no se bloquea: se cierra con lo seguro y la `DS` queda abierta.
5. **Regla de duda:** *si quitar una línea hace aparecer un error de PHPStan, la línea se queda* (con lo mínimo).

## Decisiones de Francisco

- **Q-4 (2026-12-02 10:16):** la regla de `CLAUDE.md` §2, aprobada con «Me parece perfecto» y ya escrita (commit `5a7aeac9`).
- **2026-12-03 11:48:** «OK a las instrucciones de limpieza de comentarios por módulos». Registra esta respuesta como `DS-…` (literal, hora, estado `aplicada` cuando termine el último paso, `app/`).

## Orden: por rotación de código

Se empieza por donde más cambia el código, porque ahí el comentario de relleno más se desfasa y más se lee. Medido sobre `git log --since=2026-09-03 --numstat -- vida/Modules/<X>/app` (últimos tres meses; el repositorio empieza el 2026-03-11): **commits** que tocan la carpeta y **líneas cambiadas** (añadidas + borradas). Las cifras de comentarios son aproximadas (`grep`/regex sobre `master` en `22397465`); tú mides las exactas con `token_get_all()` al empezar cada paso.

| Paso | Módulo (`app/`) | Commits (3 meses) | Líneas cambiadas | Ficheros | Líneas | Líneas de comentario | `@return void` | `@param` | Test | Commits del paso |
|---|---|---|---|---|---|---|---|---|---|---|
| 1 | Intervención | 68 | 23 005 | 134 | 22 520 | ≈ 8 700 | 240 | 762 | `TF-QC-19` | 3: `Http/Livewire` (40 ficheros), `Services`, el resto |
| 2 | Agenda | 43 | 12 171 | 102 | 14 345 | ≈ 4 800 | 110 | 482 | `TF-QC-20` | 3: `Services`, `Livewire`, el resto |
| 3 | Documentos | 27 | 9 812 | 79 | 9 606 | ≈ 3 800 | 66 | 380 | `TF-QC-21` | 2: `Services`, el resto |
| 4 | Centro | 27 | 7 619 | 64 | 8 919 | ≈ 3 700 | 48 | 359 | `TF-QC-22` | 2: `Services`, el resto |
| 5 | Prestaciones | 20 | 4 983 | 36 | 5 041 | ≈ 1 950 | 70 | 256 | `TF-QC-23` | 1 |
| 6 | Ciudadanía | 34 | 4 788 | 27 | 5 633 | ≈ 2 070 | 71 | 139 | `TF-QC-24` | 1 |
| 7 | Supervisión | 36 | 3 939 | 17 | 4 676 | ≈ 1 650 | 75 | 74 | `TF-QC-25` | 1 |
| 8 | Mensajes | 18 | 3 587 | 33 | 3 868 | ≈ 1 420 | 36 | 86 | `TF-QC-26` | 1 |
| 9 | Usuarios | 18 | 1 321 | 18 | 2 159 | ≈ 940 | 8 | 70 | `TF-QC-27` | 1 |
| 10 | Organización | 6 | 475 | 9 | 812 | ≈ 370 | 1 | 14 | `TF-QC-28` | 1 |
| 11 | Atención | 8 | 424 | 5 | 664 | ≈ 260 | 6 | 14 | `TF-QC-29` | 1 |
| 12 | Escalas | 2 | 35 | 4 | 528 | ≈ 140 | 0 | 5 | `TF-QC-30` | 1 |
| 13 | `vida/app` (núcleo) | 91 | 19 141 | 303 | 30 789 | ≈ 8 800 | 64 | 754 | `TF-QC-31` | 4 o más: `Filament/Resources` (172 ficheros) en tandas de 60 como máximo, y el resto por carpeta (`Services`, `Console`, `Http`, `Models`…) |

(Comunitaria, excluida: 8 commits, 6 835 líneas cambiadas, ya limpia.) **13 pasos**, en este orden. `vida/app` va el último a propósito: es lo que más módulos usan, y se limpia cuando ya está claro el criterio de las doce limpiezas anteriores. Si al empezar un paso el módulo tiene otra tarea abierta de Francisco o de otra instrucción (commits sin subir, tarea a medias en `SESSION.md`), termina esa antes o pasa al siguiente de la lista y vuelve después.

## Paso 0 — Antes de empezar (una sola vez)

```
git pull origin master
gh run list --workflow quality.yml --limit 1
```

El último run de «Calidad de código» tiene que estar en verde. Si no, para: no empieces con el CI en rojo.

**Scripts (commit propio, antes del paso 1):** los de la tarea 5 no se versionaron. Escríbelos otra vez y súbelos, para que todos los pasos midan igual:

- `vida/scripts/calidad/medir-comentarios.php <carpeta>`: con `token_get_all()`, imprime ficheros, líneas, líneas de `T_COMMENT`/`T_DOC_COMMENT`, docblocks, y con `preg_match_all` los `@return void` y los `@param`. Es la medición de la entrada del CHANGELOG de Comunitaria.
- `vida/scripts/calidad/ci08.php HEAD <ficheros…>`: `CI-08`, más abajo.

Mensaje: `chore(calidad): scripts de medición de comentarios y comprobación por tokens (CI-08)`. Son código nuevo: pasan Pint y PHPStan.

## Cada paso (módulo)

1. **Mide antes** (`medir-comentarios.php Modules/<X>/app`) y apunta las cifras.
2. **Limpieza mecánica por tokens** (como en Comunitaria): fuera los `@return void`; los `@param`/`@return` sin descripción cuyo tipo es exactamente el nativo de la firma; los `@var T` sin descripción sobre una propiedad tipada igual (con descripción, queda solo la descripción); `@inheritDoc` solo; y los docblocks que se quedan vacíos (se borran; los de una línea se compactan a `/** … */`; nunca un `/** */` vacío).
3. **A mano, los resúmenes que repiten el nombre** del método o de la clase («Cambia una sesión programada»), el inline que cuenta lo que dice la línea siguiente, `register()` vacío con docblock, habilidades de policy («Ver una actividad.»), relaciones («Quién la cerró.») y scopes («Solo los activos.»).
4. **Se quedan, aunque parezcan relleno:** el porqué, la regla de negocio con su cita, los efectos secundarios y restricciones no evidentes, los `@throws` (con motivo o sin él: la tarea 5 los mantuvo), los genéricos y formas de array (`list<int>`, `Builder<self>`, `HasMany<Modelo>`, `array{…}`, `@template`, `@extends`, `@implements`, `@use`), `@property`/`@method`/`@mixin` de modelos y Livewire, `@phpstan-*`, `@var` sobre variables que guían al análisis, `phpcs:ignore` y `@deprecated`.
5. **Después de editar:** `vendor/bin/pint` sobre los ficheros cambiados y `vendor/bin/phpstan analyse` del módulo. Si falta un tipo, la línea vuelve (la de la regla de duda). Si **desaparece** un error por quitar una etiqueta que tenía entrada en `vida/phpstan-baseline/<módulo>.neon`, se retira la entrada (el trinquete lo exige): el baseline solo baja (`CI-05`).
6. **`CI-08`** sobre todos los ficheros cambiados del commit.
7. **Test del módulo** (`TF-QC-NN` de la tabla), nuevo: `Modules/<X>/tests/Feature/ComentariosSinRellenoTest.php` (crea `tests/Feature/` si el módulo no la tiene; en `vida/app`, `vida/tests/Feature/Arquitectura/ComentariosSinRellenoTest.php`). Como `TF-QC-18`: ningún fichero de `app/` contiene `@return void` (exacto) y ninguno de los patrones de resumen de relleno que **había en ese módulo** antes de limpiar (una lista corta; no una heurística general). `[negativo]`: compruébalo con los ficheros anteriores. Para no copiar el recorrido de ficheros trece veces, puedes extraerlo a un ayudante nuevo en `vida/tests/Support/` (no refactorices `TF-QC-18`). Comprueba el módulo de **Escalas** igual aunque no tenga `@return void`: sus patrones de relleno sí cuentan.
8. **Tests del módulo en verde**, en tandas de 15 ficheros como máximo. En `vida/app` (que usan todos los módulos), la suite completa en tandas de 15; no hace falta repetirla entera en los otros pasos si `CI-08` es limpio, pero sí los tests del módulo y los de los módulos que lo usan más (los que `rg` encuentre importando sus clases en `tests/`).
9. **Commit(s) y push**, un commit por módulo (o por subcarpeta en los grandes). Mensaje: `refactor(<módulo>): comentarios y PHPDoc solo donde dicen algo que el código no dice` (con `(<subcarpeta>)` si se divide).
10. **`quality.yml` en `success`** sobre el último commit del paso (`CI-06`) antes de seguir al paso siguiente. Si sale rojo: no lo arregles a ciegas, copia los errores, para y abre una `DS-…`.
11. **CHANGELOG** (una entrada por paso, con la misma tabla que la de Comunitaria: líneas del módulo, líneas de comentario, `@return void`, `@param` y docblocks, antes y después; las líneas de comentario por carpeta; el comando de `CI-08` y su resultado; los tests y sus tandas; el run de `quality.yml` con SHA e id; las `DS-…` abiertas), y **SESSION** (paso hecho, run en verde).

## Qué NO hacer

- **No cambiar código**: ni un identificador, ni un `use`, ni una firma, ni un orden de métodos. Un `use` que se queda huérfano es señal de que el tipo estaba en una etiqueta que PHPStan necesitaba: la etiqueta vuelve.
- **No añadir entradas a `vida/phpstan-baseline/`** ni regenerarlo.
- **No tocar tests existentes, migraciones, vistas ni seeders**, y no editar otros módulos en el commit de un módulo.
- **No borrar un comentario que dude** (regla 4): se pregunta.
- **No añadir comentarios nuevos** salvo el que falte para decir un porqué que descubras; y entonces, con lo mínimo y citando la regla.
- **No tocar `CLAUDE.md` ni `docs/`** y no abrir `PD-…` de PHPDoc.
- **No juntar pasos en un commit**, ni dos módulos en un commit.
- **No** `git add -A`, `.`, `-u` ni `commit -a`; `git add` fichero a fichero; no añadir `.claude/hooks/__pycache__/`.

## Comprobaciones (no son tests PHPUnit)

- `CI-01`: cada commit solo toca ficheros de `vida/Modules/<X>/app` (o `vida/app`) y, en el paso, su test nuevo, el ayudante de tests, y los ficheros de la raíz que le corresponden; ninguno toca `CLAUDE.md` ni `docs/`.
- `CI-05`: `git diff` sin líneas `+` nuevas en `vida/phpstan-baseline/` (solo se quitan).
- `CI-06`: `gh run list --workflow quality.yml --limit 1` en `success` sobre el último commit de cada paso, y el mismo SHA e id en SESSION y CHANGELOG.
- `CI-07`: cada `DS-…` abierta está en su fichero; la de la respuesta de Francisco del 2026-12-03 11:48 pasa a `aplicada` con el paso 13.
- `CI-08`: para cada fichero PHP cambiado en el commit, los tokens de `token_get_all()` sin `T_COMMENT`, `T_DOC_COMMENT` y `T_WHITESPACE` son idénticos entre `HEAD` y el fichero nuevo. Si alguno difiere, hay código tocado: reviértelo. Pega el comando y el resultado («CI-08: OK (N ficheros, tokens idénticos)») en el CHANGELOG. Debe correrse antes de hacer commit, sobre los ficheros cambiados (`git diff --name-only -- vida/Modules/<X>/app`).
- `CI-09`: `rg -n "@return\s+void" vida/Modules/<X>/app` (o `vida/app`) no encuentra nada al cerrar el paso.

## Al terminar

Commits sugeridos (conventional commits; 13 pasos y el de los scripts):

- `chore(calidad): scripts de medición de comentarios y comprobación por tokens (CI-08)`
- `refactor(intervencion): comentarios y PHPDoc solo donde dicen algo que el código no dice` (por subcarpeta; igual en los demás módulos grandes)
- … y los pasos 2 a 12 igual, cada uno con su módulo.
- `refactor(app): comentarios y PHPDoc solo donde dicen algo que el código no dice` (por carpeta)

**CHANGELOG-122026.md:** una entrada por paso, con el antes y el después. Al final, una línea con el total: líneas de comentario y `@return void` antes y después en los doce módulos y en `vida/app`.
**SESSION.md:** paso hecho o la `DS-…` que lo frena, y el run de «Calidad de código».
**BACKLOG.md:** la entrada «Comentarios y PHPDoc de relleno en el resto de módulos» pasa a «hecho» con la fecha y los commits cuando termine el paso 13, con las cifras finales.

## Apéndice — Entrada de `BACKLOG.md`

Ya está subida (la entrada del §1.4 «Comentarios y PHPDoc de relleno en el resto de módulos» apunta a esta instrucción). No hay que añadir otra.
