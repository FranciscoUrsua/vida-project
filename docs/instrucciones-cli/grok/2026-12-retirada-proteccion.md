# Instrucciones CLI — Retirada de la protección especial por quien la marcó: solo si sigue con rol de intervención, adscrita al centro de la marca y en el plan más reciente de la persona en ese centro

**Origen:** informe de calidad del 2026-12-17, hallazgo 1 (gravedad alta): en `48437d73`, `CiudadanoPolicy::desmarcarProtegida()` deja retirar la protección a quien hizo la última marca sin ninguna otra comprobación.
**Fecha:** 2026-12-17. Escrito sobre `master` en `700d85f6`. Los nombres de abajo son de ese commit; si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**.
**Estado:** listo para aplicar.
**Quién aplica qué:** Claude CLI toca el código de aplicación, los tests y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `CLAUDE.md` ni `docs/` (el gancho lo impide): el cambio de documentación va como `PD-…` en `propuestas-docs.md`, y las dudas como `DS-…` en `decisiones-sesion.md`.

Lee primero:

- `CLAUDE.md` §1.2 (fuentes protegidas), §2 («PHPDoc y comentarios» y «Tests») y §3 (colectivos protegidos: restricciones que nunca se relajan).
- `decisiones-sesion.md`, `DS-2026-12-16-01` y `DS-2026-12-16-02`.
- `docs/modulo-ciudadania.md` §6.3 (quién marca y quién retira la protección especial).

## Contexto

- **Cómo está hoy** (`vida/app/Policies/CiudadanoPolicy.php`, `desmarcarProtegida()`): si la persona está protegida, busca la última marca (`ProteccionCiudadano` con `accion = MARCAR`, `latest('id')`). Si quien actúa es quien la hizo (`$marca->usuario_id === $usuario->id`), devuelve `true` **siempre**. Si no, y la marca tiene centro, devuelve `true` para la supervisión adscrita a ese centro (`CentroDeUsuario::supervisa()` y `adscritoA()` sobre `$marca->centro`). Si la marca no tiene centro (anterior al 16 dic 2026) o no hay registro, usa `dirigeElCentroDe()`: la supervisión adscrita al centro de la historia principal.
- **El centro de la marca:** `protecciones_ciudadano.centro_id` lo guarda `ProteccionCiudadanoService` al marcar y al desmarcar, con su método privado `centroDesdeElQueActua()`.
- **Quién la usa:** `ProteccionPersona` (Livewire) pregunta por `Gate::allows('desmarcarProtegida', …)` para enseñar el botón y vuelve a autorizar al confirmar; `ProteccionCiudadanoService::desmarcar()` hace `Gate::forUser($actor)->authorize('desmarcarProtegida', …)`. Los tres pasan por la policy.
- **El problema:** quien marcó puede retirarla aunque ya no tenga el rol de intervención, ya no trabaje en ese centro o ya no lleve a la persona. La protección especial es lo que oculta a las personas en riesgo (RN-17), así que es una puerta sin caducidad en el dato más sensible.

## Decisión de Francisco (17 dic 2026)

Literal:

> «una vez que una persona está protegida sólo puede cambiar su estado quien tenga el rol supervision en su CSS. AL decirle a CLI que quien la marcó protegida debe poder retirarle la condición, no le pedí que verificase lo que tú has detectado: que sigue teniendo rol de intervención, que sigue trabajando en el centro donde está registrada la persona y sobre todo que sigue actuando con la persona. No necesariamente con un Plan abierto, porque precisamente se puede retirar la protección porque se han cumplido los objetivos del plan y se ha cerrado el episodio.»

A la pregunta de qué plan cerrado cuenta, eligió: «Solo el plan más reciente de la persona en ese centro».

Esta decisión **precisa** `DS-2026-12-16-02`; no la anula. La supervisión del centro de la marca sigue pudiendo retirarla igual que hoy.

## Regla nueva

Quien hizo la última marca puede retirarla **solo si se cumplen las tres condiciones a la vez**:

1. **Sigue con el rol de intervención:** tiene el permiso `historia.acceder`.
2. **Sigue trabajando en el centro de la marca:** está adscrita al centro guardado en la marca, `CentroDeUsuario::adscritoA($usuario, $centro)` con el centro de `protecciones_ciudadano.centro_id`.
3. **Sigue actuando con la persona:** es la responsable (`planes_intervencion.profesional_responsable_id`) o participante (`plan_participantes.user_id`) del **plan más reciente de la persona en ese centro**, esté abierto o cerrado (`borrador`, `activo`, `en_revision` o `cerrado`).

Si no cumple alguna, solo la retira la supervisión adscrita al centro de la marca, como hoy.

**El centro con el que se compara es el guardado en la marca** (`protecciones_ciudadano.centro_id`), no uno calculado en el momento. El informe del 17 dic (hallazgo 2) señala que el servicio y la policy calculan «el centro desde el que se actúa» por caminos distintos. Esta tarea **no** recalcula ese centro ni unifica ese cálculo: usa el que quedó guardado.

**Qué es «el plan más reciente de la persona en ese centro»:**

- Planes de `planes_intervencion` cuyo `centro_id` es el centro de la marca y cuya historia (`historia_id`) es de la persona (`historias_sociales.ciudadano_id`).
- Sin `AmbitoUoScope`: la autorización no puede depender de lo que ve quien pregunta. Los planes con baja lógica no cuentan (se mantiene `SoftDeletes`).
- Orden: `created_at` descendente y, si empatan, `id` descendente, como `HistoriaSocial::scopePrincipal()`. No uses `fecha_inicio`: es una fecha que se puede poner hacia atrás.
- Solo cuenta ese plan. Si la persona era responsable o participante de un plan anterior del mismo centro, pero no de este, no cumple la condición 3. Un plan de otro centro tampoco cuenta.

**Marcas antiguas sin centro** (`centro_id` nulo) **o protegidas sin registro:** se mantiene lo de hoy para la supervisión, que es la dirección del centro de la historia principal (`dirigeElCentroDe()`). Quien la marcó, si hay registro, también tiene que cumplir las condiciones 1 y 3, tomando como centro **el de la historia principal** (`AmbitoUsuario::historiaPrincipalDe($ciudadano->id)?->centro`).

**Dos casos ya decididos por Francisco (17 dic 2026, 09:42), no abras DS por ellos:**

- **Participante que ya salió del plan** (`plan_participantes.fecha_fin` no nula; `ParticipantesPlanService::retirar()` cierra así la participación). Respuesta literal: «De acuerdo, no sigue contando como alguien que actúa con la persona». Cuenta solo la participación activa, la misma que da `participantesActivos()`. Lo fija `TF-BLQ-72`.
- **Versiones del plan** (`PlanDeIntervencion::crearNuevaVersion()` deja la anterior en `en_revision` y crea una fila nueva). Respuesta literal: «Consideramos solo el plan más reciente». Cuenta solo la fila más reciente con el orden de arriba, aunque no lleve a los participantes de la versión anterior; no se miran versiones anteriores.

**Casos dudosos: para y abre una `DS-…`, no decidas.** En particular:

- **Sin centro que comparar:** una marca sin centro de una persona sin historia, o una historia cuyo centro no se encuentra. Entonces no hay plan que mirar.
- **Un plan antiguo sin `centro_id`** (`centro_id` es nullable para planes antiguos): no coincide con ningún centro.

En todos ellos, si el caso aparece, deja la retirada en manos de la supervisión, abre la `DS-…` con la pregunta y las opciones, y sigue con lo demás.

## Reglas

1. **La regla va en un solo sitio: la policy** (`CiudadanoPolicy::desmarcarProtegida()`). No la repitas en `ProteccionCiudadanoService` ni en `ProteccionPersona`: los dos ya preguntan a la policy.
2. **Un commit por paso** (CLAUDE.md §4).
3. **Comentarios y PHPDoc: regla de `CLAUDE.md` §2.** El PHPDoc de `desmarcarProtegida()` tiene que decir la regla nueva y citar la decisión del 17 dic.
4. **Tests:** Dado/Cuando/Entonces, con el **negativo comprobado** (quita a propósito una de las tres condiciones del código y el test correspondiente tiene que fallar; escribe en el CHANGELOG qué quitaste).
5. **No se añaden entradas a `vida/phpstan-baseline/`.**

## Paso 0 — Comprobar antes de tocar nada

```
git pull --rebase origin master
gh run list --workflow quality.yml --limit 1
```

El último run de «Calidad de código» tiene que estar en verde. Si no, para.

Comprueba también que `desmarcarProtegida()` sigue como se describe arriba y que los números de test de abajo siguen libres (`git grep -n 'TF-BLQ-6[5-9]'; git grep -n 'TF-BLQ-7[01]'`). Si alguno está ocupado, toma el siguiente libre y dilo en el CHANGELOG.

## Tarea 1 — La regla en `CiudadanoPolicy::desmarcarProtegida()` (commit 1)

- Separa la vía de «quien la marcó» de la de la supervisión. Quien la marcó solo pasa si cumple las tres condiciones.
- El centro de comparación: `$marca->centro` si la marca lo tiene; si no, el centro de la historia principal. Si no hay centro, quien la marcó no retira por esta vía (y abre la `DS-…` del caso dudoso).
- La vía de la supervisión no cambia: con centro en la marca, `supervisa()` y `adscritoA()` sobre ese centro; sin centro, `dirigeElCentroDe()`.
- Si quien marcó es además la supervisión de ese centro, sigue pudiendo retirarla por la vía de la supervisión.
- Si la regla pide muchas consultas o hace crecer el método, puedes sacar la comprobación del plan a un método privado de la misma policy, con un nombre claro. No la lleves al servicio.
- No cambies `marcarProtegida()`, ni cómo se guarda el centro de la marca, ni la migración.

## Tarea 2 — Tests en `vida/Modules/Ciudadania/tests/Feature/Bloqueantes/ProteccionPersonaTest.php` (commit 2)

Usa el escenario de `CircuitoTestSetup` que ya usa el fichero (`ana` con historia y PISO en `$cssNorte`, responsable `$tsNorte`; `$psicologaVallecas` del `$ciamVallecas`; `$directoraVallecas` y `$directoraNorte`; `planActivo()`).

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-BLQ-65 | Quien marcó cumple las tres condiciones, y su plan más reciente en ese centro está **cerrado** | Puede retirarla |
| TF-BLQ-66 | Quien marcó ya no tiene `historia.acceder` **[negativo]** | No puede |
| TF-BLQ-67 | Quien marcó ya no está adscrita al centro de la marca **[negativo]** | No puede |
| TF-BLQ-68 | Quien marcó ya no es responsable ni participante del plan más reciente **[negativo]** | No puede |
| TF-BLQ-69 | Quien marcó estaba en un plan **anterior** del mismo centro, pero el más reciente lo lleva otra persona; y, aparte, su plan es de **otro centro** **[negativo]** | No puede en ninguno de los dos |
| TF-BLQ-70 | La supervisión adscrita al centro de la marca, cuando quien marcó ya no cumple las condiciones | Puede retirarla |
| TF-BLQ-71 | Marca antigua sin centro: quien la marcó cumple 1 y 3 con el centro de la historia; y otra igual que no cumple 3 **[negativo]**. La dirección del centro de la historia sigue pudiendo | Puede; no puede; puede |
| TF-BLQ-72 | Quien la marcó fue participante del plan más reciente del centro de la marca, pero su participación tiene `fecha_fin` **[negativo]**; y la misma persona con la participación activa | No puede; puede |

- Para cerrar un plan en el test, haz como `TF-BLQ-26 bis`: `forceFill(['estado' => EstadoPlan::Cerrado])` y `saveQuietly()`. Después de cambiar roles o adscripciones, llama a `app(AmbitoUsuario::class)->olvidar()`.
- **TF-BLQ-27 bis cambia de resultado en un caso:** la marca antigua de `$marta` la hizo `$psicologoNorte`, que no es responsable de `$pisoMarta` (lo es `$tsNorte`) ni consta como participante. Con la regla nueva no podrá retirarla. Ajusta esa aserción a la regla nueva (por ejemplo, añadiéndolo como participante del plan) y explica el cambio en el CHANGELOG. No rebajes la regla para que pase el test antiguo. Revisa también el resto de `TF-BLQ-27 bis`: `$psicologaVallecas` es responsable del plan que le crea el test, y `$tsNorte` del PISO de Ana, así que deberían seguir pasando; si no, para y avisa.

## Tarea 3 — Documentación y registro (commit 3)

- **`propuestas-docs.md`:** añade una `PD-…` nueva (siguiente número libre del día) para `docs/modulo-ciudadania.md` §6.3. Parte del texto de `PD-2026-12-16-03`, que sigue pendiente y describe la retirada según `DS-2026-12-16-02`, y propón la frase de la retirada con la regla nueva: quien hizo la última marca solo si sigue con `historia.acceder`, sigue adscrita al centro de la marca y es responsable o participante del plan más reciente de la persona en ese centro, abierto o cerrado; si no, la supervisión adscrita al centro de la marca; marcas sin centro, igual pero con el centro de la historia y la dirección de ese centro. No modifiques ni borres `PD-2026-12-16-03`: di en el motivo que la nueva la completa en lo que toca a la retirada.
- **`decisiones-sesion.md`:** añade al final de `DS-2026-12-16-02` una nota de que la decisión de Francisco del 17 dic 2026 la precisa, con su texto literal y la elección «Solo el plan más reciente de la persona en ese centro», y los commits donde se aplicó. No cambies lo que ya está escrito en esa DS.
- **`CHANGELOG-122026.md`:** una entrada con la regla, los tests (y qué quitaste para cada negativo), el cambio en `TF-BLQ-27 bis`, la `PD-…` y las `DS-…` abiertas.
- **`SESSION.md`:** estado de la tarea.
- **`BACKLOG.md`:** la entrada de §1.4 «Retirada de la protección especial por quien la marcó» (subida con esta instrucción): déjala en «hecho» con la fecha y los commits.

## Qué NO hacer

- **No** repetir la regla fuera de la policy.
- **No** recalcular el centro desde el que se actúa ni unificar su cálculo entre el servicio y la policy (hallazgo 2 del informe del 17 dic): es otra tarea.
- **No** cambiar quién puede marcar la protección.
- **No** exigir un plan abierto: el plan más reciente cuenta también cerrado.
- **No** decidir los casos dudosos de arriba: `DS-…`.
- **No tocar** `CLAUDE.md` ni `docs/`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Criterios de cierre

- Pint y PHPStan en verde, sin entradas nuevas en el baseline.
- La suite de tests en verde, incluidos los nuevos `TF-BLQ-65` a `TF-BLQ-72` y `ProteccionPersonaTest` con `TF-BLQ-27 bis` ajustado. El run de «Calidad de código» del último commit, en verde.
- `CHANGELOG-122026.md` y `SESSION.md` al día.
- `decisiones-sesion.md`: la nota en `DS-2026-12-16-02`.
- `propuestas-docs.md`: la `PD-…` de §6.3.
- `BACKLOG.md` §1.4: la entrada en «hecho».
