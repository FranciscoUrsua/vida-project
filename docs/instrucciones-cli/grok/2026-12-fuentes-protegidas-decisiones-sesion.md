# Instrucciones CLI — Fuentes protegidas y registro de decisiones de sesión

**Origen:** auditoría de reglas propias de Claude (2026-12-01) y el flujo de trabajo que definió Francisco ese mismo día. Principio 4.16 (la cadena instrucción → código generado → cambios registrados tiene que poder reconstruirse).
**Estado:** listo. Francisco revisó el fichero el 2026-12-01 y pidió subirlo. El texto de `CLAUDE.md` del final lo pega Francisco; hasta entonces, Claude CLI se comporta ya según estas reglas.
**Quién aplica qué:** el cambio de `CLAUDE.md` lo aplica **Francisco**, no Claude CLI. Claude CLI solo crea o actualiza `decisiones-sesion.md`, `propuestas-docs.md` y el gancho `.claude/hooks/proteger-fuentes.py`, y cambia el `git add` del cierre de sesión según se indica aquí. No toca ningún otro fichero de `docs/` ni `CLAUDE.md`.

## Objetivo

Que Claude CLI no pueda mover las fuentes de las que se derivan las reglas, y que toda decisión tomada durante el desarrollo quede escrita con fecha, tarea, pregunta y respuesta literal **antes** de aplicarse.

## Reglas permanentes (van a `CLAUDE.md`; texto exacto al final)

1. **Fuentes protegidas.** Claude CLI no crea, edita, mueve ni borra `CLAUDE.md` ni nada bajo `docs/` (`principios-vida360.md`, `decisiones-tecnicas.md`, `modulo-*.md`, `instrucciones-cli/`, `design-system/`, etc.). Tampoco los «corrige», «actualiza lo implementado» ni marca un paso como *Hecho* en una instrucción.
2. **Sí puede escribir** `BACKLOG.md`, `SESSION.md`, `CHANGELOG-*.md`, `decisiones-sesion.md` y `propuestas-docs.md`, todos en la raíz del repo.
3. **Propuesta, no edición.** Si Claude CLI cree que un fichero protegido está desactualizado, es contradictorio o necesita un cambio, no lo toca. Escribe una propuesta en `propuestas-docs.md` y sigue la versión vigente del documento. Si el código no puede seguir esa versión, **para y pregunta**.
4. **Decisión de sesión.** Cada vez que Claude CLI tenga que preguntar algo durante el desarrollo, **antes de aplicar la respuesta** crea una entrada en `decisiones-sesion.md` con identificador, fecha y hora de Madrid, tarea, pregunta literal y, cuando llegue, respuesta literal. Sin respuesta, no implementa: la entrada queda `pendiente` y va al `BACKLOG.md`.
5. **Citar el identificador.** En código, PHPDoc, CHANGELOG y SESSION, una decisión de sesión se cita por su identificador (`DS-2026-12-01-01`). No se escribe «decisión del desarrollador» sin identificador. Las notas antiguas no se reescriben en este encargo.
6. **Cierre de sesión.** Se sustituye `git add -A` por un `git add` fichero a fichero. Nunca se añade `CLAUDE.md` ni nada bajo `docs/`.
7. **Gancho.** Un hook `PreToolUse` deniega cualquier escritura sobre las fuentes protegidas y cualquier `git add`/`git commit`/`git restore` que las incluya. No se desactiva.

## Paso 1 — `decisiones-sesion.md` en la raíz

Créalo solo si no existe. No reconstruyas decisiones pasadas: las que ya están en código como «decisión del desarrollador» siguen como están hasta que Francisco diga otra cosa.

Plantilla del fichero: ver `decisiones-sesion.md` en este mismo encargo (se sube a la raíz).

**Formato de cada entrada:**

```markdown
## DS-AAAA-MM-DD-NN

- **Fecha y hora:** 2026-12-01 10:32 (Europe/Madrid)
- **Tarea:** instrucción o encargo en curso (fichero de `docs/instrucciones-cli/` e ID de test o paso, si los hay)
- **Pregunta (literal):** …
- **Respuesta (literal):** …
- **Estado:** `pendiente` | `aplicada` | `rechazada` | `en BACKLOG`
- **Dónde se aplicó:** ficheros y commit, cuando se aplique
```

El `NN` es correlativo dentro del día, a dos dígitos, en el orden en que se pregunta. La fecha y la hora son las del momento de la pregunta, en hora de Madrid. La pregunta se copia tal cual se formuló. La respuesta se copia tal cual la dio Francisco, sin resumirla ni interpretarla. Si Francisco corrige o amplía la respuesta después, se añade una línea «Corrección (fecha y hora, literal):» a la misma entrada; no se reescribe la original.

**Cuándo se escribe la entrada:** en el mismo turno en que se hace la pregunta, antes de esperar la respuesta. Al recibirla, se completa `Respuesta` y `Estado` **antes** de tocar código. Si la respuesta no cubre el caso, se vuelve a preguntar y se abre otra entrada; no se «completa» la anterior por iniciativa propia.

## Paso 2 — `propuestas-docs.md` en la raíz

Créalo solo si no existe. Plantilla: ver `propuestas-docs.md` en este mismo encargo.

**Formato de cada propuesta:**

```markdown
## PD-AAAA-MM-DD-NN

- **Fecha y hora:** 2026-12-01 10:40 (Europe/Madrid)
- **Tarea:** …
- **Fichero y sección:** `docs/modulo-intervencion.md` § «El plan»
- **Texto actual (literal):** …
- **Texto propuesto:** …
- **Motivo:** por qué el documento vigente no basta, con el comportamiento del código (fichero:línea) o la `DS-…` que lo justifica
- **Estado:** `pendiente` | `aceptada` | `aceptada con cambios` | `rechazada`
```

Francisco revisa este fichero, lo discute con Claude Web y edita él el documento protegido. Claude CLI **no** marca una propuesta como aceptada ni aplica su texto al documento. Una propuesta `pendiente` no autoriza a escribir código que se aparte del documento vigente. Si hace falta apartarse, se para y se pregunta (y eso genera una `DS-…`).

Cuando Francisco haya editado el documento, Claude CLI puede, en la siguiente sesión y solo si la tarea lo requiere, leer la versión nueva. No archiva ni borra propuestas: el historial se queda en el fichero. Francisco es quien cambia el estado.

## Paso 3 — Gancho `.claude/hooks/proteger-fuentes.py`

Añadir un `PreToolUse` en `.claude/settings.json`. Hoy ese fichero solo tiene un matcher `Bash` (el de `limitar-tests.py`). Hay que registrar este gancho dos veces: una con matcher `Bash` y otra con matcher `Edit|Write|MultiEdit|NotebookEdit`. Si solo se registra en `Bash`, Claude podría editar `docs/` con la herramienta de edición. El gancho deniega:

- Herramientas de escritura (`Edit`, `Write`, `MultiEdit`, `NotebookEdit`) cuyo path sea `CLAUDE.md` o esté bajo `docs/`.
- Comandos `Bash` que escriban esos paths (redirecciones, `sed -i`, `perl -i`, `python`/`php` que abran el fichero en escritura, `mv`, `rm`, `cp` hacia esos paths).
- `git add`, `git commit`, `git restore`, `git checkout --` y `git stash` que incluyan esos paths, y `git add -A` / `git add .` / `git add -u` / `git commit -a`.

Mensaje de denegación, en español: las fuentes protegidas no las edita Claude CLI; si hace falta un cambio, se escribe una propuesta en `propuestas-docs.md` (`docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md`).

El gancho no se desactiva «para ir más rápido» ni «porque lo ha pedido la instrucción X». La única forma de cambiar una fuente protegida es que la edite Francisco. No añadas excepciones al gancho.

## Paso 4 — Cierre de sesión en `CLAUDE.md`

El paso 4 de «Al finalizar cada sesión» (`git add -A`) se sustituye por el texto del bloque de `CLAUDE.md` de abajo. Claude CLI **no** aplica este cambio: lo aplica Francisco. Hasta que esté aplicado, Claude CLI se comporta ya así: `git add` fichero a fichero, nunca `CLAUDE.md` ni `docs/`.

El punto 1 de ese cierre, «Decisiones de implementación tomadas que no estaban en las instrucciones», pasa a ser: «Identificadores `DS-…` de `decisiones-sesion.md` aplicadas en la sesión, y `PD-…` abiertas». No se resume la decisión en el CHANGELOG como si la hubiera tomado Claude.

## Fuera de alcance

- No reescribir las notas existentes de «decisión del desarrollador».
- No corregir las referencias a principios con numeración antigua en `CLAUDE.md` (H6 de la auditoría). Eso lo hace Francisco, o va como `PD-…`.
- No cambiar el alcance del motivo del plan ni ningún otro comportamiento. El motivo del plan tiene su propia decisión (`DS-…` cuando se retome).
- No tocar código de aplicación.

## Comprobaciones (no son tests PHPUnit)

- `PD-01` — Intentar `Edit` sobre `docs/principios-vida360.md` y sobre `CLAUDE.md` queda denegado por el gancho, con el mensaje indicado.
- `PD-02` — `git add -A` y `git add docs/modulo-intervencion.md` quedan denegados. `git add BACKLOG.md SESSION.md CHANGELOG-112026.md decisiones-sesion.md propuestas-docs.md` se permite.
- `PD-03` — Crear una `DS-…` con pregunta y sin respuesta: el estado es `pendiente` y no se ha tocado código. Aparece en `BACKLOG.md` si la sesión termina así.
- `PD-04` — Una propuesta `PD-…` no ha modificado el fichero de `docs/` que cita. `git status` no lista ningún path bajo `docs/` ni `CLAUDE.md` en cambios de Claude.
- `PD-05` — En el CHANGELOG de la sesión, las decisiones aparecen como `DS-…`, no como «decisión del desarrollador» sin identificador.

## Texto exacto para `CLAUDE.md` (lo aplica Francisco)

Añadir al final de «## 1. Antes de tocar cualquier fichero», como paso 9, y una sección nueva «## 1.2». No usar «1 bis»: ese número ya lo ocupa la revisión de la suite nocturna. Sustituir el paso 4 de «## 4. Al finalizar cada sesión». Añadir las dos filas al mapa de la raíz en «## 5».

**Paso 9 (sección 1):**

```
9. Leer `decisiones-sesion.md` (entradas `pendiente` de la tarea) y `propuestas-docs.md`
   (propuestas `pendiente` que afecten a los documentos que se van a seguir).
```

**Sección nueva «## 1.2», entre la sección 1 y la 2:**

```
## 1.2 Fuentes protegidas y decisiones de sesión

- Claude CLI no crea, edita, mueve ni borra `CLAUDE.md` ni nada bajo `docs/`. Tampoco
  actualiza esos ficheros «para reflejar lo implementado» ni marca pasos como Hecho
  en una instrucción. Lo hace cumplir el gancho `.claude/hooks/proteger-fuentes.py`.
  No se desactiva.
- Claude CLI sí escribe `BACKLOG.md`, `SESSION.md`, `CHANGELOG-*.md`,
  `decisiones-sesion.md` y `propuestas-docs.md` (raíz del repo).
- Si un fichero protegido está desactualizado, es contradictorio o necesita un cambio:
  no se toca. Se escribe una `PD-…` en `propuestas-docs.md` (fichero y sección, texto
  actual literal, texto propuesto, motivo) y se sigue la versión vigente. Si el código
  no puede seguirla, se para y se pregunta.
- Cada pregunta al desarrollador durante el desarrollo genera, en el mismo turno y
  antes de aplicar la respuesta, una `DS-AAAA-MM-DD-NN` en `decisiones-sesion.md`:
  fecha y hora de Madrid, tarea, pregunta literal y, cuando llegue, respuesta literal.
  Sin respuesta no se implementa: estado `pendiente` y entrada en `BACKLOG.md`.
- En código, PHPDoc, CHANGELOG y SESSION, la decisión se cita por su `DS-…`.
  No se escribe «decisión del desarrollador» sin identificador.
- Ver `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md`.
```

**Paso 4 de la sección 4, sustituye a `git add -A`:**

```
4. `git add` fichero a fichero, solo los que esta sesión ha cambiado. Nunca `git add -A`,
   `git add .`, `git add -u` ni `git commit -a`. Nunca se añade `CLAUDE.md` ni nada
   bajo `docs/`.
```

**Punto 1 de la sección 4, último viñeta, sustituye a «Decisiones de implementación tomadas que no estaban en las instrucciones»:**

```
   - Identificadores `DS-…` aplicadas en la sesión y `PD-…` abiertas o afectadas.
     No se resume la decisión como texto libre atribuido al desarrollador.
```

**Mapa de la raíz (sección 5), dos filas nuevas:**

```
| `decisiones-sesion.md` | Cada vez que haya que preguntar; y al empezar, las `pendiente` de la tarea |
| `propuestas-docs.md` | Cuando un documento protegido no basta o contradice el código; nunca se edita el documento |
```
