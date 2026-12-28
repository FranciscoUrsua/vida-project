# Instrucciones CLI — Decisiones del BACKLOG del 28 de diciembre: retirar una ausencia, aviso de plaza sin Historia Social, cambios del organigrama y aprobación de roles, anulación de consentimientos por el autor, protección de fuentes y tests acotados, y `tipo_numeracion` de los centros de Madrid

**Origen:** revisión de `BACKLOG.md` del 28 dic 2026. Francisco aprobó ese día (17:35 CET) las recomendaciones sobre las DS abiertas, las PD pendientes y las entradas del BACKLOG con decisión pendiente.
**Fecha:** 2026-12-28. Escrito sobre `master` en `3ad4a601`, antes del commit que aplica la documentación de ese día. Las líneas y los nombres de abajo son de ese estado; si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**.
**Estado:** listo para aplicar.
**Destinatario:** Claude CLI. Si lo aplica Codex, rigen `AGENTS.md` y no `CLAUDE.md` (`AGENTS.md` §7).
**Quién aplica qué:** el CLI toca el código de aplicación (`vida/app`, `vida/Modules`, vistas, seeders, migraciones), los tests, `vida/composer.json`, los hooks de `.claude/hooks/` y los flujos de `.github/workflows/` que pide el bloque 5, y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `AGENTS.md`, `CLAUDE.md` ni `docs/`: el cambio de documentación va como `PD-…` en `propuestas-docs.md`, y las dudas como `DS-…` en `decisiones-sesion.md`.
**Orden:** bloques 1 a 6. Un commit por bloque. El bloque 6 es solo investigación: no cambia código ni datos.

Lee primero:

- `AGENTS.md` §1.1 (fuentes protegidas), §1.2 (commit y push; auditoría de dependencias de terceros), §2 (idioma y comentarios), §5 (Pint, PHPStan nivel 6 y tests: PostgreSQL `vida_testing`, máximo 15 ficheros por ejecución local) y §6 (un commit por tarea, `git add` fichero a fichero).
- `decisiones-sesion.md`: DS-2026-12-28-02, 03 y 06 (respondidas el 28 dic 2026), DS-2026-12-12-01 y DS-2026-12-20-02 (anulación por el autor). Las respuestas anotadas allí mandan sobre cualquier resumen de este documento.
- `docs/modulo-usuarios-permisos.md` §2.8 (aprobación de roles y la regla de cambios del organigrama aprobada el 28 dic 2026) y `docs/modulo-consentimientos.md` §8 (anulación por error).
- `docs/decisiones-tecnicas.md` §3.2 (comentarios y PHPDoc útiles).

## Decisiones ya cerradas, sin cambios de código

- **DS-2026-12-28-04** — los cambios de la unidad de convivencia siguen solo en el visor de supervisión en la 1.0. No se muestran en «Últimos accesos» de cada miembro.
- **DS-2026-12-28-05** — la barra superior no cambia de color por tipo de centro en la 1.0.
- **D-03** (escalas automáticas en informes) queda en BACKLOG §3.1 para la 1.x. **D-04** (Symfony 8) queda aplazado a Laravel 13. No se tocan versiones.

## Paso 0 — Comprobar antes de tocar nada

```
git status --short --branch
git pull --ff-only origin master
gh run list --workflow quality.yml --limit 1
gh run list --workflow nightly-tests.yml --limit 1
```

Comprueba que el código sigue como se describe en cada bloque. Elige para los tests nuevos el siguiente número libre de la serie de cada módulo y dilo en el CHANGELOG.

## Bloque 1 — Retirar una ausencia registrada (DS-2026-12-28-02)

**Respuesta (28 dic 2026):** «Opción (a) — devolver línea del cuadrante, huecos libres y ajustes de hoy en adelante, sin recuperar citas canceladas.»

**Hoy.** Al registrar una ausencia (`ExcepcionProfesional` con `afecta_disponibilidad`), `ExcepcionProfesionalObserver::created()` anula las líneas del cuadrante publicado y sus slots, y cancela las citas confirmadas. Al borrarla no se deshace nada: `ExcepcionesSupervisorPage::eliminar()` (`Modules/Agenda/app/Livewire/Supervisor/ExcepcionesSupervisorPage.php`, línea 203) hace `$excepcion->delete()`, y el observer no tiene `deleted`. También borra ausencias `ExcepcionesComponent::eliminar()` (`Modules/Agenda/app/Livewire/ExcepcionesComponent.php`, línea 157), la vista del profesional: trátala igual.

**Qué hacer.**

1. Al borrar una ausencia que afecta a la disponibilidad, devuelve, **solo para los días de hoy en adelante**, la línea del cuadrante anulada por esa ausencia, sus huecos libres y los ajustes del cuadrante que esa ausencia dejó sin efecto.
2. Los días ya pasados se quedan como están.
3. **No** recuperes las citas canceladas por la ausencia: pueden estar ya reasignadas. Siguen canceladas y, si procede, en la bandeja de reasignación.
4. Si otra ausencia vigente cubre el mismo día, no devuelvas nada de ese día.
5. No cambies lo que ocurre al registrar la ausencia.

**Tests.** Positivos: borrar una ausencia que incluye hoy y días futuros devuelve línea, huecos libres y ajustes de hoy y de los futuros. Negativos: los días pasados no cambian; las citas canceladas siguen canceladas aunque se haya reasignado alguna; un día cubierto por otra ausencia vigente no se devuelve.

## Bloque 2 — Aviso de plaza a una persona sin Historia Social (DS-2026-12-28-03)

**Respuesta (28 dic 2026):** «Opción (a) — avisar a quien hizo la prescripción.»

**Hoy.** `Modules/Intervencion/app/Services/AvisoPlazasService.php`, `avisarAsignacion()`: avisa al profesional de referencia vigente o, sin él, a la supervisión del centro de la historia (`RolUo`, `supervision`, `destinatario_uo_id` = UO de la historia). Si la persona no tiene Historia Social, no hay centro y el aviso no llega a nadie (queda en el log). Lo llama `AsignarPlazaModal`.

**Qué hacer.**

1. Cuando no haya profesional de referencia y tampoco Historia Social con centro, envía el aviso a quien hizo la prescripción, como destinatario usuario.
2. Si hay Historia Social con centro, se mantiene el aviso a su supervisión. Si hay profesional de referencia, se mantiene el aviso a él.
3. Si no se puede saber quién hizo la prescripción, deja constancia en el log como hoy y dilo en el cierre.
4. Las alertas siguen sin nombrar a la persona.

**Tests.** Persona sin Historia Social: el aviso llega a quien hizo la prescripción. Persona con Historia Social y sin referencia: sigue llegando a la supervisión del centro. Persona con referencia: sigue llegando a ella.

## Bloque 3 — Cambios del organigrama y aprobación de roles (BACKLOG §2.1)

**Decisión (Francisco, 28 dic 2026):** mover una UO bajo otra (`parent_id`) de forma que amplíe el ámbito de usuarios con un rol que requiere aprobación previa se trata como ampliación pendiente de aprobar para los afectados, por el mismo circuito de aprobación independiente. Está recogida en `docs/modulo-usuarios-permisos.md` §2.8.

**Hoy.** La aprobación independiente (DS-2026-12-27-01, 02 y 04) trata las adscripciones: una adscripción nueva que amplía el alcance de un rol activo sujeto a aprobación previa queda en `ampliaciones_adscripcion` hasta aprobarse (`AmpliacionAdscripcionService`, `RequisitosAprobacion`, `SolicitudesAprobacion`). `RequisitosAprobacion` lee `parent_id` de las UO para saber qué unidad es superior. Cambiar el `parent_id` de una UO, desde `UnidadOrganizativaResource` (Filament, `Select::make('parent_id')`) o por otra vía (modelo, carga del paquete municipal), puede meter en el ámbito de un usuario centros nuevos sin pasar por esa aprobación.

**Qué hacer.**

1. Detecta cuándo un cambio de `parent_id` amplía el ámbito efectivo de algún usuario con un rol activo sujeto a aprobación previa.
2. Para cada usuario afectado, registra una ampliación pendiente por el mismo circuito (revisiones y resoluciones, mismas exclusiones: nadie aprueba lo que le afecta). Hasta que se apruebe, el ámbito ampliado **no** da acceso efectivo; se conservan el ámbito, las adscripciones y los roles ya autorizados.
3. Si se deniega, el ámbito ampliado sigue sin efecto; no se deshace el movimiento del organigrama automáticamente.
4. Aplica la misma regla en Filament y fuera de Filament (cualquier guardado del modelo que cambie `parent_id`). Si la carga del paquete municipal puede cambiar `parent_id` de una UO existente, compruébalo y, si ocurre, para y abre una `DS-…` antes de decidir cómo tratarla.
5. Un movimiento que no amplía el ámbito de nadie con esos roles no crea ninguna ampliación.
6. Si hace falta una migración, que sea aditiva.

**Tests.** Positivos: mover una UO de modo que un usuario con rol de aprobación previa gane centros crea la ampliación pendiente y no le da acceso al ámbito nuevo; al aprobarla, sí. Negativos: mover una UO sin ampliar el ámbito de nadie no crea ampliación; un usuario sin roles de aprobación previa no queda afectado; quien está afectado no puede aprobar su propia ampliación; el mismo resultado desde Filament y desde fuera de Filament; denegar no da acceso.

## Bloque 4 — Anulación de consentimientos por el autor el mismo día (DS-2026-12-12-01, DS-2026-12-20-02)

**Decisión:** DS-2026-12-20-02 mantuvo la regla original: el autor puede anular el mismo día sin permiso adicional de revisión, y dejó la corrección para después de la demo. Francisco autorizó la corrección el 28 dic 2026.

**Hoy.** `Modules/Consentimientos/app/Policies/ConsentimientoPolicy.php`, `anular()` (línea 87): la vía del autor exige `$this->revisar($usuario, $consentimiento)`, que pide el permiso `consentimientos.revisar`. Por eso `consulta_basica`, que puede generar, no puede anular lo suyo. El comentario de las líneas 83–85 lo dice.

**Qué hacer.**

1. En la vía del autor, exige que sea el autor y que sea el mismo día, y que alcance el consentimiento (ámbito, acceso y restricciones de reservados), pero **no** `revisar()`.
2. Mantén la otra vía: permiso `consentimientos.anular`, tipo de su centro o servicio y alcance.
3. Otros usuarios que no sean el autor, y el autor en días posteriores, siguen sin poder anular por esta vía.
4. Actualiza el comentario de la policy para que diga la regla.

**Tests.** Positivos: el autor con `consulta_basica` anula el mismo día un consentimiento suyo dentro de su ámbito. Negativos: otro usuario sin permiso de anulación no puede; el autor no puede al día siguiente; persona fuera de ámbito o protegida sin acceso, y consentimiento reservado sin acceso a la Historia Social, siguen denegados.

## Bloque 5 — Protección de fuentes y tests acotados (PD-2026-12-28-05)

**Decisión (Francisco, 28 dic 2026):** aceptada. La parte documental ya está en `AGENTS.md` §1.1 y §5, que remiten a este encargo.

**Hoy.** `limitar-tests.py` y `proteger-fuentes.py` son hooks `PreToolUse` de Claude (`.claude/settings.json`). No hay hook `pre-commit` del repositorio ni control en CI. `vida/composer.json` no tiene `test-acotado`. La cabecera de `proteger-fuentes.py` dice «Protegidos: CLAUDE.md y todo bajo docs/.» y no nombra `AGENTS.md`, aunque `AGENTS.md` §1.1 lo protege. Según la PD, el hook toma `git add ../fichero` por `git add .`, y salta cuando el texto de un registro permitido cita una ruta de `docs/`.

**Qué hacer.**

1. **Hook `pre-commit` del repositorio** y **paso de CI** en `.github/workflows/` (la PD nombra `quality.yml`; usa el flujo de calidad que corresponda) que rechacen cambios en `AGENTS.md`, `CLAUDE.md` y `docs/` salvo que el mensaje del commit cite la `PD-…` o `DS-…` que los autoriza. Deben valer para cualquier agente. Documenta cómo se instala el hook (por ejemplo `core.hooksPath`) sin desactivar los hooks existentes.
2. **`composer test-acotado`** en `vida/composer.json`: aplica las reglas de `AGENTS.md` §5 (ficheros de test explícitos, 15 como máximo, sin dos ejecuciones a la vez, solo PostgreSQL `vida_testing`).
3. **`proteger-fuentes.py`:** corrige los dos fallos de la PD y añade `AGENTS.md` a los protegidos, también en la cabecera y en el mensaje. No le añadas excepciones nuevas.
4. El hook `pre-commit` no debe impedir los commits documentales autorizados que citen su PD o DS.

**Comprobaciones.** Un commit de prueba local que toque `docs/` sin citar PD ni DS se rechaza; con la cita, pasa. `git add ../fichero` ya no se confunde con `git add .`. Un registro permitido que cite `docs/` en su texto no dispara el bloqueo si no lo modifica. `composer test-acotado` rechaza más de 15 ficheros, directorios y una segunda ejecución simultánea. No publiques commits de prueba.

## Bloque 6 — `tipo_numeracion` «V» y «T» en los centros de Madrid (DS-2026-12-28-06)

**Respuesta (28 dic 2026):** «Opción (b) — encargar a Claude que busque la fuente oficial en datos.madrid.es y, mientras tanto, dejarlo así para la 1.0.»

**Hoy.** `vida/database/municipios/madrid/centros/centros.yaml` trae `V` (274 centros), `NUM` (10), `T` (3) y dos vacíos. `V` y `T` se dejan fuera y se listan, porque el repositorio no documenta qué significan. Los cargan `CargaCentros` y `ValidadorPaquete`.

**Qué hacer.**

1. Busca en la documentación oficial de datos.madrid.es o del callejero del Ayuntamiento de Madrid el significado exacto de `V` y `T` en el dataset de centros.
2. Si encuentras una fuente oficial verificable, regístrala en una `DS-…` nueva (o en una `PD-…` si solo afecta a `docs/`) con el enlace a la fuente y el mapeo propuesto a nuestros valores (número, sin número o kilómetro), para que Francisco decida.
3. Si no la encuentras, dilo en el cierre y en una `DS-…`, con lo que hayas consultado.
4. **No** inventes significados, **no** cambies el dataset ni el comportamiento actual de la carga.

## Reglas

1. **Un commit por bloque** (`AGENTS.md` §6). Conventional Commits.
2. **Sin cambio de conducta** salvo lo que pide cada decisión.
3. **Tests:** Dado/Cuando/Entonces, con el negativo comprobado donde se indica.
4. **Tests locales:** solo PostgreSQL `vida_testing`; máximo 15 ficheros por ejecución. Pint `--test` y PHPStan nivel 6 en verde. No se añaden entradas a `vida/phpstan-baseline/`.
5. **Nada se ejecuta contra staging.**
6. **Datos de Madrid:** nunca inventar significados, centros, códigos ni direcciones; cada dato con su fuente oficial.
7. Una vulnerabilidad preexistente en una dependencia de terceros ajena a este encargo no bloquea el commit ni el push (`AGENTS.md` §1.2 y §5); infórmala en el cierre.

## Documentación y registro (último commit)

- **`CHANGELOG-122026.md`:** una entrada por bloque, con los commits y los tests.
- **`SESSION.md`:** estado de estos bloques.
- **`BACKLOG.md`:** las entradas que remiten a este encargo (§1.4 ausencia registrada, §2.1 organigrama, §3.2 anulación por el autor, §4 aviso de plaza, documentación y `tipo_numeracion`), actualizadas al cerrar cada bloque.
- **`decisiones-sesion.md`:** pasa DS-2026-12-28-02, 03 y 06 a `aplicada` cuando corresponda, con el commit en «Dónde se aplicó». Las `DS-…` que abras.
- **`propuestas-docs.md`:** una `PD-…` por cada cambio que afecte a `docs/` o `AGENTS.md` (por ejemplo, `AGENTS.md` §5 cuando exista `composer test-acotado`, o `docs/modulo-consentimientos.md` §8 cuando se corrija la policy).

## Qué NO hacer

- **No** recuperar citas canceladas al borrar una ausencia, ni devolver días pasados.
- **No** cambiar el aviso de plaza cuando hay profesional de referencia o Historia Social con centro.
- **No** dar acceso efectivo al ámbito ampliado por un cambio del organigrama antes de aprobarlo, ni deshacer el movimiento al denegar.
- **No** exigir `revisar()` al autor que anula el mismo día, ni permitir anular a otros usuarios o en días posteriores.
- **No** añadir excepciones a la protección de fuentes ni desactivar hooks.
- **No** cambiar `tipo_numeracion` de los centros ni inventar el significado de `V` y `T`.
- **No** cambiar nada por DS-2026-12-28-04, DS-2026-12-28-05, D-03 ni D-04.
- **No tocar** `AGENTS.md`, `CLAUDE.md` ni `docs/`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Criterios de cierre

- Pint `--test` y PHPStan nivel 6 en verde, sin entradas nuevas en el baseline.
- Los tests nuevos y la regresión de cada bloque en verde. El run de calidad del último commit, en verde.
- DS-2026-12-28-02 y 03 marcadas `aplicada` con su commit; DS-2026-12-28-06 con la fuente encontrada o la constancia de que no se encontró.
- Las `DS-…` y `PD-…` abiertas, si las hay, listadas en el cierre.
- `CHANGELOG-122026.md`, `SESSION.md` y `BACKLOG.md` al día.
