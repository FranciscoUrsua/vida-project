# Instrucciones CLI — Correcciones del informe de calidad del 30 de diciembre: «apátridas y refugiados» escrito a mano en `CatalogoSistema`, migración `2026_12_30_100002` que depende de código vivo y lista manual de migraciones de módulos en `phpstan.neon`

**Origen:** informe de calidad del 2026-12-30 (del 29 dic, 23:43, al 30 dic, 01:51, hora de Madrid; commits `d63aede5..d21e1b08`, PR 4, 5 y 6). Francisco pidió el 30 dic 2026 «Prepara las instrucciones para Claude» y dejó fuera el hallazgo 1 del informe (`PlanPage`): **no toques `PlanPage`** en este encargo.
**Fecha:** 2026-12-30. Escrito sobre `master` en `d21e1b08`. Las líneas y los nombres de abajo son de ese commit. Si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**. Comprueba el contenido, no solo el número de línea.
**Estado:** listo para aplicar. Actualizado el 30 dic, 20:22, antes de aplicarse: la documentación la cambia Grok (DS-2026-12-30-01).
**Destinatario:** Claude CLI. Si lo aplica Codex, rigen `AGENTS.md` y no `CLAUDE.md` (`AGENTS.md` §7).
**Quién aplica qué:** el CLI toca el código de aplicación (`vida/app`, `vida/Modules`), las migraciones, `vida/phpstan.neon`, los tests y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `AGENTS.md`, `CLAUDE.md` ni `docs/`. La documentación que pide este encargo ya la ha cambiado Grok (DS-2026-12-30-01): `docs/decisiones-tecnicas.md` §4.4. Si al aplicarlo ves que otro documento de `docs/` queda desfasado, no abras una `PD-…`: dilo en el cierre y lo actualiza Grok. Las dudas van como `DS-…` en `decisiones-sesion.md`.
**Orden:** tareas 1 a 3, en ese orden (1 baja-media; 2 y 3 baja). Un commit por tarea.

Ninguna tarea cambia reglas de negocio. DS-2026-12-29-03 sigue igual: `XXA`, `XXB` y `XXC` solo se ofrecen en los campos de nacionalidad, y `XXX` no se carga.

Lee primero:

- `AGENTS.md` §1.1 (fuentes protegidas), §1.2 (commit y push; auditoría de dependencias de terceros), §2 (idioma y comentarios), §5 (Pint, PHPStan nivel 6 y tests con `composer test-acotado`) y §6 (un commit por tarea, `git add` fichero a fichero).
- `decisiones-sesion.md`: DS-2026-12-29-03 (claves de la OACI en `comun.pais`).
- `docs/decisiones-tecnicas.md` §3.2 (comentarios y PHPDoc útiles).

## Paso 0 — Comprobar antes de tocar nada

```
git status --short --branch
git pull --ff-only origin master
gh run list --workflow quality.yml --limit 1
gh run list --workflow nightly-tests.yml --limit 1
git grep -nE 'TF-SDE-3[5-8]|TF-QC-37'
```

En `d21e1b08` los últimos usados son `TF-SDE-34` y `TF-QC-36`. Aquí se reservan `TF-SDE-35` a `TF-SDE-38` y `TF-QC-37`. Si alguno está ocupado, toma el siguiente libre de esa serie y dilo en el CHANGELOG.

## Tarea 1 — Sacar «apátridas y refugiados» del modelo genérico de catálogos y excluirlos por defecto (baja-media)

**Problema.** `App\Models\CatalogoSistema` es el modelo de todos los catálogos, pero conoce un caso concreto de `comun.pais`:

- `scopeElegiblesEnCampo()` (líneas 108–115) lleva escritos el atributo `sin_nacionalidad` y la opción de campo `admite_sin_nacionalidad`. Su PHPDoc (líneas 98–107) habla de apátridas y refugiados.
- `App\Filament\Resources\TipoFichaResource` (líneas 219–222) repite la consulta en el `visible()` del toggle `admite_sin_nacionalidad` (`CatalogoSistema::where('grupo', …)->whereNotNull('atributos->sin_nacionalidad')->exists()`), y la lanza en cada repintado del formulario.
- La exclusión solo vale para quien usa `elegiblesEnCampo()`. `scopeDeGrupo()` (línea 71) y `opcionesParaSelect()` (línea 125) siguen devolviendo `XXA`, `XXB` y `XXC`: el primer filtro o informe por país que use esa vía los mostrará como países.
- La misma clave aparece en `App\Livewire\Fichas\SelectorCatalogo` (línea 67), `resources/views/components/ficha/campos.blade.php`, `NormalizadorCatalogos` (líneas 364–388), `FichaSociodemograficaSeeder` (líneas 56–57) y la migración `2026_12_30_100002`.

**Qué hacer.**

1. Generaliza la marca para que el modelo no nombre motivos concretos:
   - En el catálogo: atributo `restringido` con el motivo como valor (`'restringido' => 'sin_nacionalidad'`) en lugar de `'sin_nacionalidad' => true`. Lo escribe `NormalizadorCatalogos`.
   - En el campo de ficha: opción `admite_restringidos` con la lista de motivos admitidos (`['sin_nacionalidad']`) en lugar de `admite_sin_nacionalidad: true`. Ajusta `FichaSociodemograficaSeeder`, `SelectorCatalogo`, la vista de campos, `ValidadorDatosFicha` y `TipoFichaResource`.
2. `scopeDeGrupo()` excluye por defecto los valores con `restringido`. Un scope explícito, por ejemplo `incluyendoRestringidos(array $motivos = [])`, los vuelve a incluir: todos si no se pasan motivos, o solo los indicados. `scopeElegiblesEnCampo()` lo usa con los motivos de `admite_restringidos` del campo. **La etiqueta de una clave guardada no se filtra:** el método que pinta fichas antiguas (justo después de `opcionesParaSelect()`) tiene que seguir encontrando `XXA`, `XXB` y `XXC`.
3. Revisa uno a uno los consumidores de `deGrupo()` fuera de los tests (7 en `d21e1b08`) y de `opcionesParaSelect()`. Usa `incluyendoRestringidos()` donde haga falta el catálogo entero, por ejemplo la administración de catálogos, cargas, equivalencias o exportaciones. Anota en el CHANGELOG qué decidiste en cada uno. Si en alguno no está claro si debe ver los restringidos, **para y abre una `DS-…`**.
4. Migración nueva y aditiva en el módulo que corresponda (no modifiques `2026_12_30_100002` en esta tarea). Debe convertir en la base de datos los valores de `comun.pais` con `atributos->sin_nacionalidad` en `atributos->restringido = 'sin_nacionalidad'`, y en los `schema` de `tipos_ficha` cada `admite_sin_nacionalidad: true` en `admite_restringidos: ['sin_nacionalidad']`. Hazlo con `DB::table()` y literales (ver tarea 2), sin tocar lo demás del schema. Pon un `down()` que deshaga el cambio. Lo que una instalación haya cambiado en su ficha se respeta: solo se renombra la clave.
5. El `visible()` del toggle en `TipoFichaResource` pasa a un método estático del modelo con caché por grupo durante la petición, por ejemplo `CatalogoSistema::tieneRestringidos(string $grupo): bool`. El formulario no lanza una consulta en cada repintado.
6. Corrige los PHPDoc afectados para que describan el mecanismo genérico. El ejemplo de DS-2026-12-29-03 puede seguir citado como ejemplo.

**Tests.** Siguen en verde, cambiando solo los nombres de clave y no el comportamiento comprobado: `Modules/Intervencion/tests/Feature/FichaPersona/CampoCatalogoTest.php` (`TF-SDE-09` a `TF-SDE-17` y `TF-SDE-31`, también `las_claves_sin_nacionalidad_solo_se_ofrecen_en_los_campos_que_las_admiten` y `el_servicio_rechaza_una_clave_sin_nacionalidad_en_un_campo_que_no_la_admite`), `FichaInicialTest.php` (`TF-SDE-32` a `TF-SDE-34`) y `tests/Feature/Catalogos/CargaCatalogosOficialesTest.php`. Añade:

| Id | Caso | Esperado |
|---|---|---|
| TF-SDE-35 | `CatalogoSistema::opcionesParaSelect('comun.pais')` y `deGrupo('comun.pais')` tras cargar los países | No contienen `XXA`, `XXB` ni `XXC`. [negativo: quita la exclusión por defecto y el test tiene que fallar] |
| TF-SDE-36 | Una ficha que guarda `XXB` en «Nacionalidad» se pinta | Muestra la etiqueta de `XXB` aunque el valor ya no se pueda elegir en otros campos. |
| TF-SDE-37 | La migración nueva sobre un `tipos_ficha` con `admite_sin_nacionalidad: true` y otra clave cambiada por la instalación; después su `down()` | Queda `admite_restringidos: ['sin_nacionalidad']` con el resto del schema igual; `down()` lo devuelve a como estaba. |

Comprueba con `git grep -n "sin_nacionalidad" -- vida/app/Models/CatalogoSistema.php vida/app/Filament` que el modelo y Filament ya no nombran el motivo. Solo puede seguir apareciendo como valor de datos: el normalizador, el seeder y las migraciones.

## Tarea 2 — Congelar la migración `2026_12_30_100002_admite_claves_sin_nacionalidad` (baja)

**Problema.** `vida/Modules/Intervencion/database/migrations/2026_12_30_100002_admite_claves_sin_nacionalidad.php` depende de código que seguirá cambiando:

- `(new CargaCatalogosOficiales)->paises()` (línea 19).
- `TipoFicha::withoutGlobalScopes()->where('codigo', FichaSociodemograficaSeeder::CODIGO)` (línea 21): modelo vivo (scopes, casts, observers) y constante de un seeder.
- `$tipo->update(...)` (línea 35), que dispara los eventos del modelo.
- `in_array($campo['id'], …)` (línea 29) sin `?? null`: un campo sin `id` en el schema de una instalación rompe el despliegue con un índice indefinido.

Una instalación nueva que ejecute todas las migraciones desde cero puede fallar o hacer algo distinto si mañana cambia cualquiera de esas piezas. Tras la tarea 1, el seeder y el modelo ya no usan `admite_sin_nacionalidad`, así que la migración tiene que seguir escribiendo esa clave literal (la convierte la migración nueva de la tarea 1).

**Qué hacer.**

1. Sustituye el modelo y la constante por `DB::table('tipos_ficha')` y el código literal de la ficha (el valor de `FichaSociodemograficaSeeder::CODIGO` en `d21e1b08`). Decodifica y codifica el `schema` como JSON a mano. Escribe con `DB::table()->where('id', …)->update()`, sin eventos de modelo.
2. Protege el acceso: `($campo['id'] ?? null)`.
3. Mantén exactamente lo que hace hoy: mismas condiciones, respeto de lo que la instalación haya cambiado, sin vuelta atrás.
4. La carga del catálogo puede seguir llamando a `CargaCatalogosOficiales::paises()` si copiarla dentro de la migración no es razonable: es la excepción que admite `docs/decisiones-tecnicas.md` §4.4. En ese caso, deja en el PHPDoc de la migración una línea con el motivo. Aplica §4.4 también a la migración nueva de la tarea 1.
5. Esta migración ya se ha ejecutado en staging. El cambio solo afecta a instalaciones nuevas: **no** cambies su nombre ni su fecha, y no añadas pasos.

**Tests.** `FichaInicialTest` (que hace `require` de esta migración, línea 73) sigue en verde sin cambiar aserciones. Añade:

| Id | Caso | Esperado |
|---|---|---|
| TF-SDE-38 | La migración sobre un schema con un campo sin `id` | No falla y marca solo los campos de nacionalidad. [negativo: quita el `?? null` y el test tiene que fallar] |

## Tarea 3 — Comprobar la lista de migraciones de módulos de `phpstan.neon` (baja)

**Problema.** `vida/phpstan.neon` (líneas 21–38) enumera a mano en `databaseMigrationsPath` los directorios `Modules/*/database/migrations`, con el comentario «Un módulo nuevo con migraciones se añade aquí». Nada lo comprueba. Si un módulo nuevo se queda fuera, Larastan da por inexistentes sus columnas, y la reacción natural es volver a engordar el baseline (bajó de 316 a 35 en `bbca3c9a`). En `d21e1b08` la lista coincide con los 15 módulos que tienen ese directorio (`Centro` y `Prestaciones` no lo tienen).

**Qué hacer.** Añade un test de arquitectura en `vida/tests/Feature/Arquitectura/` que recorra `Modules/*/database/migrations`, lea `databaseMigrationsPath` de `phpstan.neon` y falle si falta algún directorio que existe o si sobra alguno que ya no existe. Nombra en el mensaje del fallo cuál es. Cambia el comentario de `phpstan.neon` para que diga que el test lo vigila. No generes el fichero ni cambies cómo carga PHPStan su configuración.

**Tests.**

| Id | Caso | Esperado |
|---|---|---|
| TF-QC-37 | La lista de `databaseMigrationsPath` contra los directorios reales | Pasa con la lista actual. [negativo: quita un módulo de la lista y el test tiene que fallar nombrándolo] |

## Reglas

1. **Un commit por tarea** (`AGENTS.md` §6). Conventional Commits.
2. **Sin cambio de conducta**, salvo la exclusión por defecto de los valores restringidos en `deGrupo()` de la tarea 1, que es lo que pide DS-2026-12-29-03.
3. **Tests:** Dado/Cuando/Entonces, con el negativo comprobado donde se indica (rompe a propósito la condición y el test tiene que fallar; escribe en el CHANGELOG qué rompiste).
4. **Tests locales:** solo con `composer test-acotado` (PostgreSQL `vida_testing`, máximo 15 ficheros por ejecución). Pint `--test` y PHPStan nivel 6 en verde. No se añaden entradas a `vida/phpstan-baseline/`.
5. **Nada se ejecuta contra staging.** El despliegue automático aplicará la migración aditiva de la tarea 1: dilo en `SESSION.md`.
6. Una vulnerabilidad preexistente en una dependencia de terceros ajena a este encargo no bloquea el commit ni el push (`AGENTS.md` §1.2 y §5); infórmala en el cierre.

## Documentación y registro (último commit)

- **`CHANGELOG-122026.md`:** una entrada por tarea, con los commits, los tests, qué se rompió para cada negativo y la decisión tomada en cada consumidor de `deGrupo()`.
- **`SESSION.md`:** estado de estas tareas.
- **`BACKLOG.md`:** la entrada de §4 «Correcciones del informe de calidad del 30 de diciembre» (subida con esta instrucción): retírala al terminar, como se hace con lo cerrado, y deja el detalle en el CHANGELOG.
- **`decisiones-sesion.md`:** las `DS-…` que abras. Actualiza «Dónde se aplicó» de DS-2026-12-29-03 con los nombres nuevos (`restringido`, `admite_restringidos`).
- **`propuestas-docs.md`:** nada de este encargo. En `d83356cf` ningún documento de `docs/` describe `admite_sin_nacionalidad` ni el atributo `sin_nacionalidad`; si al terminar alguno queda desfasado, dilo en el cierre.

## Qué NO hacer

- **No** tocar `PlanPage` ni nada del hallazgo 1 del informe del 30 dic.
- **No** cambiar qué claves se ofrecen en cada campo de ficha, ni cargar `XXX`, ni cambiar la fuente o las etiquetas de `comun.pais`.
- **No** filtrar los restringidos al pintar una clave ya guardada.
- **No** modificar el nombre, la fecha ni el efecto de `2026_12_30_100002`.
- **No** generar `phpstan.neon` ni añadir entradas al baseline.
- **No tocar** `AGENTS.md`, `CLAUDE.md` ni `docs/`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Criterios de cierre

- Pint `--test` y PHPStan nivel 6 en verde, sin entradas nuevas en el baseline.
- `CampoCatalogoTest`, `FichaInicialTest`, `CargaCatalogosOficialesTest`, `TF-SDE-35` a `TF-SDE-38` y `TF-QC-37` en verde. El run de «Calidad de código» del último commit, en verde.
- `CatalogoSistema` y `TipoFichaResource` no nombran `sin_nacionalidad`; `opcionesParaSelect('comun.pais')` no devuelve `XXA`, `XXB` ni `XXC`; los campos de nacionalidad los siguen ofreciendo.
- `2026_12_30_100002` y la migración nueva cumplen `docs/decisiones-tecnicas.md` §4.4 (salvo la excepción documentada del servicio de carga).
- `phpstan.neon` vigilado por `TF-QC-37`.
- `CHANGELOG-122026.md` y `SESSION.md` al día; la entrada de `BACKLOG.md` §4 retirada.
- Las `DS-…` abiertas y los documentos de `docs/` que hayan quedado desfasados, si los hay, listados en el cierre.
