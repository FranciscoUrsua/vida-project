# Instrucciones CLI — Correcciones del informe de calidad del 28 de diciembre: `css_general` en el validador genérico de paquetes, confirmación de «proponer protección especial» duplicada, decisiones de adscripciones en `EditUsuario` y `AuditorUi` (1.132 líneas)

**Origen:** informe de calidad del 2026-12-28 (periodo del 27 dic, tras `1edc4a9`, al 28 dic 01:33, hora de Madrid; commits `1edc4a9..6a83416`, 50 commits). Francisco pidió el 28 dic 2026 «redacta las instrucciones para el informe de hoy».
**Fecha:** 2026-12-28. Escrito sobre `master` en `8a0970fc`. Las líneas y los nombres de abajo son de ese commit; si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**. Comprueba el contenido, no solo el número de línea.
**Estado:** listo para aplicar.
**Destinatario:** Claude CLI. Si lo aplica Codex, rigen `AGENTS.md` y no `CLAUDE.md` (`AGENTS.md` §7).
**Quién aplica qué:** el CLI toca el código de aplicación (`vida/app`, `vida/Modules`), los datos del paquete municipal (`vida/database/municipios/`), los tests y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `AGENTS.md`, `CLAUDE.md` ni `docs/`: el cambio de documentación va como `PD-…` en `propuestas-docs.md`, y las dudas como `DS-…` en `decisiones-sesion.md`.
**Orden:** tareas 1 a 4, en ese orden (1 y 2 de gravedad media o media-baja; 3 baja-media; 4 baja). Un commit por tarea.

**Coordinación con `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`.** Ese encargo no reserva identificadores `TF-…` (pide elegir el siguiente libre de cada serie), así que los de aquí se toman a partir del último usado en el repositorio en `8a0970fc`. Su bloque 3 (cambios del organigrama y aprobación de roles) trabaja sobre el mismo circuito que la tarea 3 de aquí (`AmpliacionAdscripcionService`, `SolicitudesAprobacion`, `AmpliacionAdscripcion`) y puede añadir métodos o una migración aditiva. Si ya está aplicado, la tarea 3 se adapta a lo que haya dejado sin cambiar su conducta; si no, no adelantes nada de ese bloque. Ninguna tarea de aquí cambia reglas de negocio.

Lee primero:

- `AGENTS.md` §1.1 (fuentes protegidas), §1.2 (commit y push; auditoría de dependencias de terceros), §2 (idioma y comentarios), §5 (Pint, PHPStan nivel 6 y tests: PostgreSQL `vida_testing`, máximo 15 ficheros por ejecución local) y §6 (un commit por tarea, `git add` fichero a fichero).
- `decisiones-sesion.md`: DS-2026-12-26-06 (ámbitos de los CSS por barrios), DS-2026-12-27-02 (adscripción nueva que amplía un rol con aprobación previa) y DS-2026-12-27-06 (propuesta de protección al abrir un plan).
- `docs/decisiones-tecnicas.md` §3.2 (comentarios y PHPDoc útiles).

## Paso 0 — Comprobar antes de tocar nada

```
git status --short --branch
git pull --ff-only origin master
gh run list --workflow quality.yml --limit 1
gh run list --workflow nightly-tests.yml --limit 1
```

Comprueba que el código sigue como se describe en cada tarea y que los identificadores reservados siguen libres:

```
git grep -nE 'TF-ASG-4[1-2]|TF-CPE-0[7-9]|TF-APR-3[5-6]'
```

En `8a0970fc` los últimos usados son `TF-ASG-40`, `TF-CPE-06`, `TF-APR-34` y `TF-UI-26`. Si alguno de los reservados está ocupado (por ejemplo, porque ya aplicaste el encargo de decisiones del 28 dic), toma el siguiente libre de esa serie y dilo en el CHANGELOG. Si el código no coincide con lo descrito, para y abre una `DS-…`.

## Tarea 1 — Quitar `css_general` del validador genérico de paquetes (media)

**Problema.** `App\Services\Municipios\Validacion\ValidadorPaquete` es el validador común a cualquier municipio, pero lleva escrita una clave del catálogo `centro.tipo` que solo existe en el paquete de Madrid:

- línea 54–55: `/** Tipo de centro al que se le declaran ámbitos: los centros de servicios sociales (DS-2026-12-26-06). */ private const TIPO_CON_AMBITO = 'css_general';`
- `ambitos()` (líneas 439–473), línea 460: `elseif ($this->tipoDeCentro[$centro] !== self::TIPO_CON_AMBITO)`, con el error `el centro {$centro} es de tipo «{$this->tipoDeCentro[$centro]}»: solo se declaran ámbitos de `.`self::TIPO_CON_AMBITO` (línea 461).

La misma clave está en `App\Municipios\Madrid\Territorio\RepartoBarriosCss::TIPO_CSS` (línea 20), que es código propio de Madrid y puede conservarla.

Datos del paquete: `vida/database/municipios/madrid/centros/tipos_centro.yaml` declara 14 tipos (`css_general`, `css_especializado`, `centro_dia`, …) con las claves `codigo`, `nombre`, `siglas`, `orden`, `uo_funcional` y, en `ciam`, `configuracion`. `vida/database/municipios/madrid/centros/ambitos.yaml` declara los ámbitos de los 40 CSS, todos de tipo `css_general`.

Esquema actual del validador para un tipo de centro (`tiposCentro()`, líneas 302–325): reglas `codigo`, `nombre`, `siglas`, `orden`, `uo_funcional`, `configuracion`; no llama a `clavesConocidas()`, así que una clave nueva de primer nivel no da aviso. `CargaTiposCentro` solo lee `codigo`, `nombre`, `siglas`, `orden`, `uo_funcional` y `configuracion`, así que una clave nueva de primer nivel no se carga ni rompe la carga. Dentro de `configuracion`, en cambio, una clave desconocida es error (líneas 315–318) y la carga la mezcla con `TipoCentro::CONFIGURACION_COMUN`: **no** pongas el atributo ahí.

**Qué hacer.**

1. Añade al tipo de centro del paquete un atributo booleano de primer nivel `admite_ambito`. En `vida/database/municipios/madrid/centros/tipos_centro.yaml`, pon `admite_ambito: true` solo en `css_general`. Los demás tipos no lo declaran (equivale a `false`). Añade una línea de comentario en la cabecera del fichero que explique el atributo.
2. En `tiposCentro()`, valida `'admite_ambito' => ['nullable', 'boolean']` y guarda los códigos de los tipos con `admite_ambito` verdadero en una propiedad nueva (por ejemplo `array<string, bool> $tiposConAmbito`), reiniciada en `validar()` junto a `$this->tiposCentro`.
3. Borra `TIPO_CON_AMBITO`. En `ambitos()`, sustituye la comparación de la línea 460 por la pertenencia de `$this->tipoDeCentro[$centro]` a los tipos con `admite_ambito`. El aviso de la línea 459 (centro que no está en el paquete) no cambia.
4. Mensaje de error: hoy nombra `css_general`. Cámbialo para que no nombre ninguna clave de catálogo, por ejemplo `el centro {$centro} es de tipo «{$tipo}», que no admite ámbito (admite_ambito: true en `.`self::TIPOS_CENTRO.`)`. Si el paquete no declara ningún tipo con `admite_ambito`, el mensaje puede decir además que ningún tipo del paquete admite ámbito.
5. `RepartoBarriosCss` no cambia. `CargaAmbitos` no comprueba el tipo y no cambia.
6. Paquete parcial: si un paquete trae `centros/ambitos.yaml` y centros, pero no `centros/tipos_centro.yaml`, no hay tipos con `admite_ambito` y esos ámbitos pasan a ser error, cuando hoy solo lo eran si el tipo no era `css_general`. Es coherente con que el paquete no dice qué tipos admiten ámbito; anótalo en el CHANGELOG. Si algún test existente depende de ese caso, para y abre una `DS-…`.

**Tests.** Siguen en verde `TF-MUN-06` y `TF-MUN-24` (`tests/Feature/Municipios/ValidarPaqueteTest.php`), `TF-ASG-35`, `36` y `38` (`tests/Feature/Municipios/AmbitosCssTest.php`) y la carga del paquete de Madrid. `TF-ASG-37` (`tf_asg_37_la_validacion_detecta_solapes_y_referencias_rotas`, línea 107) comprueba el texto `solo se declaran ámbitos de css_general`: cambia **solo** esa cadena por el texto nuevo, sin quitar el caso ni reducir el número de errores esperado (4). Añade, en `AmbitosCssTest` o en un fichero nuevo `tests/Feature/Municipios/`:

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-ASG-41 | Paquete ficticio (carpeta temporal, como `copia()` de `AmbitosCssTest`, o un fixture nuevo en `tests/fixtures/municipios/`) cuyo tipo de centro de servicios sociales tiene otro código, por ejemplo `servicios_sociales`, con `admite_ambito: true`, un centro de ese tipo y un ámbito suyo con barrios del paquete | `ValidadorPaquete` no da ningún error sobre ese ámbito. Demuestra que el validador ya no depende de `css_general` |
| TF-ASG-42 | El mismo paquete ficticio, pero el ámbito es de un centro de un tipo sin `admite_ambito`; y, aparte, `admite_ambito` con un valor que no es booleano (por ejemplo `si`) | El primer caso da el error de ámbito de un tipo que no admite ámbito; el segundo, un error de validación en `tipos_centro`. [negativo] |

Comprueba además con `git grep -n css_general -- vida/app/Services/Municipios` que el validador ya no contiene la clave.

## Tarea 2 — Una sola confirmación de «proponer protección especial» (media-baja)

**Problema.** La misma protección concurrente está escrita dos veces:

- `Modules/Consentimientos/app/Services/PropuestaProteccion::proteger()` (líneas 66–76): transacción, `Ciudadano::sinAmbito()->whereKey($personaId)->lockForUpdate()->first()` con el comentario «Dos confirmaciones a la vez dejan un solo registro», vuelve a calcular `$this->candidatos($revisado, $usuario)` y, si la persona no está, lanza `AuthorizationException('No puedes marcar la protección de esta persona desde aquí, o ya está marcada.')`; si está, `ProteccionCiudadanoService::marcar($persona, $usuario, $motivo)`.
- `Modules/Intervencion/app/Http/Livewire/Plan/PropuestaProteccionPlan::proteger()` (líneas 51–65): valida el motivo, abre la transacción, hace el mismo bloqueo sobre `$this->persona?->id`, hace `unset($this->persona)`, vuelve a calcular la propiedad calculada `$persona` y, si es `null`, `abort(403)`; si no, `marcar()`. Después vacía el motivo y avisa «Protección especial marcada.».
- La propiedad calculada `persona()` (líneas 39–48) resuelve la persona con `Ciudadano::sinAmbito()->find($this->plan->historia()->withoutGlobalScopes()->value('ciudadano_id'))` y exige `$this->editable`, plan en `EstadoPlan::Borrador`, `$this->plan->tipoPlan?->propone_proteccion` y `Gate::allows('marcarProtegida', $persona)`.

`Modules/Ciudadania/app/Services/ProteccionCiudadanoService::marcar()` (líneas 25–29) autoriza `marcarProtegida` y llama a `cambiar()`. `CiudadanoPolicy::marcarProtegida()` devuelve `false` si la persona ya está protegida (`colectivo_extra_protegido`), así que la segunda confirmación, tras el bloqueo, deja de ser candidata.

**Qué hacer.**

1. Añade a `ProteccionCiudadanoService` un método único, por ejemplo `marcarSiPropuesta(int $personaId, User $usuario, string $motivo, Closure $candidata): ?Ciudadano`, que:
   - abra la transacción;
   - bloquee la persona con `Ciudadano::sinAmbito()->whereKey($personaId)->lockForUpdate()->first()`;
   - llame a `$candidata()` **después** del bloqueo y, si no devuelve una persona candidata (o devuelve `null`), no marque nada y devuelva `null`;
   - si la devuelve, llame a `$this->marcar($persona, $usuario, $motivo)` y devuelva la persona.
   Tipa `$candidata` como `Closure(): ?Ciudadano`. No metas en Ciudadanía modelos de Consentimientos ni de Intervención: cada llamador aporta su criterio.
2. `PropuestaProteccion::proteger()` llama a ese método con `$candidata` = la persona de `$this->candidatos($revisado, $usuario)` cuyo id es `$personaId`, y si devuelve `null` lanza la misma `AuthorizationException` con el mismo mensaje.
3. `PropuestaProteccionPlan::proteger()` mantiene la validación del motivo y llama al método con `$candidata` = la propiedad `persona` recalculada (tras `unset($this->persona)`); si devuelve `null`, `abort(403)`. Lo que sigue (vaciar motivo, `unset`, aviso) no cambia. El componente deja de usar `DB::transaction`.
4. Saca del componente las consultas sin ámbito: mueve la resolución de la persona del plan (`Ciudadano::sinAmbito()` y `historia()->withoutGlobalScopes()`) a un servicio, por ejemplo un método de un servicio de Intervención o un método nuevo junto al criterio del plan, de modo que `PropuestaProteccionPlan` no contenga `sinAmbito()` ni `withoutGlobalScopes()`. Las condiciones de `editable`, borrador, `propone_proteccion` y `marcarProtegida` pueden quedarse donde están o ir con esa consulta, siempre que el resultado sea el mismo. No hagas que Ciudadanía dependa de `PlanDeIntervencion`.
5. Sin cambio de conducta: mismos mensajes, mismos códigos (403), mismo registro único ante dos confirmaciones, misma auditoría que hace `marcar()`.

**Tests.** Siguen en verde sin cambiar aserciones `Modules/Consentimientos/tests/Feature/PropuestaProteccionTest.php` (`TF-CPE-01` a `TF-CPE-06`) y `Modules/Intervencion/tests/Feature/TipoPlan/PropuestaProteccionPlanTest.php` (`TF-LFM-03` a `TF-LFM-06`), además de `Modules/Ciudadania/tests/Feature/Bloqueantes/ProteccionPersonaTest.php`. Añade, en un fichero nuevo de tests del servicio (por ejemplo `Modules/Ciudadania/tests/Feature/...`) o en los existentes:

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-CPE-07 | `marcarSiPropuesta()` con una persona candidata y un motivo | La persona queda protegida y hay un solo registro de marca en `protecciones_ciudadano` (o la tabla que use `ProteccionCiudadano`) |
| TF-CPE-08 | `marcarSiPropuesta()` cuando `$candidata()` devuelve `null`; y cuando la persona ya estaba protegida antes de confirmar | No se marca nada nuevo ni se crea otro registro; devuelve `null`. Comprueba también que `$candidata()` se evalúa después del bloqueo (por ejemplo, que ve el estado ya confirmado). [negativo] |
| TF-CPE-09 | Dos confirmaciones seguidas de la misma propuesta, desde `PropuestaProteccion::proteger()` y desde `PropuestaProteccionPlan::proteger()` | La primera marca; la segunda se rechaza como hoy (`AuthorizationException` o 403) y sigue habiendo un solo registro. Si puedes reproducir la concurrencia real en `vida_testing`, hazlo; si no, esta secuencia basta y dilo en el CHANGELOG. [negativo] |

Comprueba con `git grep -nE 'sinAmbito|withoutGlobalScopes|DB::transaction' -- vida/Modules/Intervencion/app/Http/Livewire/Plan/PropuestaProteccionPlan.php` que el componente ya no tiene esas llamadas.

## Tarea 3 — Sacar de `EditUsuario` (Filament) las decisiones de adscripciones (baja-media)

**Problema.** `App\Filament\Resources\UsuarioResource\Pages\EditUsuario` (243 líneas) decide reglas de DS-2026-12-27-02:

- `beforeSave()` (líneas 120–169), líneas 135–158: recorre las filas existentes del repeater (`record-{id}`), carga `UsuarioUo`, le asigna en memoria `fecha_fin` y `unidad_organizativa_id` del formulario y, si `isDirty()` y `AmpliacionAdscripcionService::amplia($adscripcion)`, notifica «Esta adscripción no se puede ampliar» y hace `$this->halt()`.
- `adscripcionOSolicitud(array $datos): ?array` (líneas 207–225): si la adscripción nueva no amplía, devuelve los datos; si amplía, llama a `solicitar()`, pone `$this->hayAmpliaciones = true` y devuelve `null`. La llama `UsuarioResource` (línea 183) desde `mutateRelationshipDataBeforeCreateUsing` del repeater `adscripciones`.
- `$hayAmpliaciones` (línea 51) decide en `afterSave()` (líneas 188–193) la notificación «Adscripción pendiente de aprobación» y recarga el formulario.

**Lo que ya hace el dominio.** `App\Models\UsuarioUo::booted()` (línea 74) llama en `saving` a `AmpliacionAdscripcionService::exigirAutorizada()`, que lanza `DomainException` si una persona autenticada guarda una adscripción que amplía un rol con aprobación previa. Por eso `TF-APR-32` (`Modules/Usuarios/tests/Feature/AmpliacionAdscripcionTest.php`, líneas 121–147) ya comprueba que mover o alargar una adscripción con `update()` fuera de Filament lanza `DomainException`. El informe dice que otra vía se saltaría la regla; en `8a0970fc` no es así para quien actúa con sesión. Lo que queda en la página es la decisión duplicada (`amplia()`) y el resultado sin tipo. No dupliques la excepción: reutiliza la que ya existe. `exigirAutorizada()` no actúa si no hay usuario autenticado (cargas de mundos y consola): no cambies eso.

**Qué hacer.**

1. **Modificación que amplía.** La regla sigue en el dominio (`UsuarioUo` + `exigirAutorizada()`). En `beforeSave()`, deja de llamar a `amplia()`: aplica en memoria los mismos valores de la fila y llama a una comprobación del dominio que lance la `DomainException` existente, por ejemplo `exigirAutorizada($adscripcion)` o un método con nombre propio que la envuelva sin cambiar su conducta. Captura `DomainException` y muestra la misma notificación y `halt()`. Las comprobaciones de RN-21 (`seCierra()`, `exigirSalidaLibre()`) y de RN-03 bis no cambian.
2. **Adscripción nueva.** Añade a `AmpliacionAdscripcionService` un método `crearOSolicitar(User $usuario, array $datos, User $autor, ?int $uoOrigenId = null)` que devuelva un resultado tipado, por ejemplo un objeto de valor `ResultadoAdscripcion` (o un enum con los datos) con dos casos: **creada** (la adscripción no amplía; devuelve los datos para que el repeater la cree, como hoy) y **solicitada** (amplía; el servicio llama a `solicitar()` y devuelve la `AmpliacionAdscripcion`). No cambies `solicitar()`, `amplia()`, `autorizada()` ni `exigirAutorizada()`.
3. `EditUsuario::adscripcionOSolicitud()` solo traduce: llama a `crearOSolicitar()`, devuelve los datos si es «creada» y `null` al repeater si es «solicitada» (el repeater necesita `null` para no crear la fila), y anota si hubo solicitud para la notificación de `afterSave()`. Si puedes quitar `$hayAmpliaciones` guardando el resultado tipado, hazlo; si lo mantienes, que solo refleje el resultado, sin decidir nada. Los textos de las notificaciones no cambian.
4. Mantén la firma pública que usa `UsuarioResource` o ajusta esa llamada en el mismo commit.
5. **Coordinación con el organigrama.** El bloque 3 del encargo de decisiones del 28 dic trata el cambio de `parent_id` de una UO como ampliación pendiente por el mismo circuito. Esta tarea no crea ampliaciones por movimientos del organigrama, no cambia cuándo una ampliación queda pendiente ni las exclusiones de quién aprueba. Si ese bloque ya añadió métodos a `AmpliacionAdscripcionService`, intégralos sin cambiarlos.

**Tests.** Siguen en verde `TF-APR-30` a `TF-APR-34` (`AmpliacionAdscripcionTest`) y el resto de `TF-APR` (`AprobacionMulticentroTest`, `ResolucionRolesTest`, `AprobacionesAccesoProtegidoTest`). Añade:

| Test | Caso | Resultado esperado |
|---|---|---|
| TF-APR-35 | Fuera de Filament, con sesión de quien administra: modificar una adscripción existente de un usuario con rol de aprobación previa, cambiando la UO o alargando `fecha_fin`, con `update()` o `save()` | Se lanza `DomainException` y la adscripción queda como estaba. [negativo] Si `TF-APR-32` ya lo cubre igual, no lo dupliques: añade el caso que falte (por ejemplo `save()` tras asignar atributos, o una modificación desde un servicio) y dilo en el CHANGELOG |
| TF-APR-36 | `crearOSolicitar()` llamado directamente: adscripción nueva que no amplía; adscripción nueva que amplía un rol con aprobación previa; usuario sin roles de aprobación previa | «creada» con los datos y sin solicitud; «solicitada» con la ampliación pendiente registrada y sin adscripción nueva efectiva; «creada» para el usuario sin esos roles. Desde el formulario de `EditUsuario`, las notificaciones siguen siendo las de hoy |

## Tarea 4 — Partir `AuditorUi` en reglas por clase (baja)

**Problema.** `App\Support\Ui\AuditorUi` (`vida/app/Support/Ui/AuditorUi.php`) tiene 1.132 líneas. `auditar(?string $modulo)` (líneas 81–117) carga el CSS compilado, recoge las variables definidas en estilos inline, aplica R1–R3 a cada vista del ámbito (`auditarVista()`, líneas 231–305) y, solo si `$modulo === null`, ejecuta `auditarScss()` (R3 en SCSS, y devuelve las clases propias), `auditarCatalogo()` (R4), `auditarUso()` (R5), `auditarTailwind()` (R6), `auditarClasesExigidas()` (R7) y `auditarFuentesClases()` (R1 sobre `FuenteClasesCss`). Los hallazgos se acumulan en orden en `$this->hallazgos` con `anotar()` (línea 1128). `clasesPropiasDefinidas()` (líneas 129–146) la usa `UiAuditarCommand` con `--generar-catalogo`.

La firma `comprobar(Fichero): array` del informe no encaja tal cual: R4, R5 y R7 no trabajan sobre un fichero, sino sobre el catálogo, el conjunto de usos o el CSS compilado, y las reglas comparten datos ya calculados (clases por bundle, variables definidas, clases de Bootstrap, vistas del ámbito).

**Qué hacer.**

1. Crea un contrato `App\Support\Ui\ReglaUi` cuya comprobación reciba el contexto ya preparado de la auditoría (un objeto de contexto con la configuración, el catálogo, las vistas, las clases por bundle, las variables definidas y las clases de Bootstrap, y lo que cada regla necesite) y devuelva `list<Infraccion>`. Si alguna regla necesita saber si la auditoría está limitada a un módulo, pásalo en el contexto.
2. Una clase por regla o por bloque de regla, en `vida/app/Support/Ui/Reglas/`: por ejemplo R1–R3 de vistas, R3 de SCSS, R4, R5, R6, R7 y R1 de fuentes de clases. Las utilidades de análisis compartidas (tokens, comentarios, líneas, `encaja()`, lectura de ficheros) pueden ir a una clase auxiliar común; no las dupliques en cada regla.
3. `AuditorUi` queda como orquestador: prepara el contexto, recorre la lista de reglas registradas en el orden actual, concatena sus hallazgos en el mismo orden y devuelve la lista. Con `$modulo !== null` solo se ejecutan las reglas de vistas, como hoy, y solo sobre las vistas de ese módulo.
4. Sin cambio de comportamiento: mismos hallazgos, mismo orden, mismos textos, mismos avisos (`esAviso`), mismos errores si falta el CSS compilado o el de Bootstrap. `clasesPropiasDefinidas()` y la construcción `new AuditorUi(config, catalogo)` de `UiAuditarCommand` no cambian de firma.
5. El objetivo es que añadir o desactivar una regla sea añadir o quitar una clase de la lista.

**Tests.** `tests/Feature/Ui/UiAuditarTest.php` (`TF-UI-01` a `TF-UI-26`) pasa **sin modificarlo**. Ejecuta también `php artisan ui:auditar` sobre el proyecto real antes y después y compara la salida completa (debe ser idéntica). No hace falta test nuevo; si añades uno, usa `TF-UI-27` si sigue libre.

## Reglas

1. **Un commit por tarea** (`AGENTS.md` §6). Conventional Commits.
2. **Sin cambio de conducta**, salvo el texto del error de ámbito de la tarea 1 y el caso de paquete parcial descrito allí.
3. **Tests:** Dado/Cuando/Entonces, con el negativo comprobado donde se indica (rompe a propósito la condición y el test tiene que fallar; escribe en el CHANGELOG qué rompiste).
4. **Tests locales:** solo PostgreSQL `vida_testing`; máximo 15 ficheros por ejecución. Pint `--test` y PHPStan nivel 6 en verde. No se añaden entradas a `vida/phpstan-baseline/`.
5. **Nada se ejecuta contra staging.**
6. Una vulnerabilidad preexistente en una dependencia de terceros ajena a este encargo no bloquea el commit ni el push (`AGENTS.md` §1.2 y §5); infórmala en el cierre.

## Documentación y registro (último commit)

- **`CHANGELOG-122026.md`:** una entrada por tarea, con los commits, los tests y qué se rompió para cada negativo.
- **`SESSION.md`:** estado de estas tareas.
- **`BACKLOG.md`:** la entrada de §1.4 «Correcciones del informe de calidad del 28 de diciembre» (subida con esta instrucción): déjala en «hecho» con la fecha y los commits.
- **`decisiones-sesion.md`:** las `DS-…` que abras.
- **`propuestas-docs.md`:** una `PD-…` si alguna corrección cambia algo descrito en `docs/` (por ejemplo, el atributo `admite_ambito` de `tipos_centro.yaml`, si la documentación del paquete municipal describe sus claves).

## Qué NO hacer

- **No** dejar `css_general` en `ValidadorPaquete`, ni sustituirla por otra clave de catálogo.
- **No** poner `admite_ambito` dentro de `configuracion` del tipo de centro, ni guardarlo en la base de datos.
- **No** cambiar `RepartoBarriosCss`, `CargaAmbitos` ni el contenido de `centros/ambitos.yaml`.
- **No** cambiar quién puede marcar la protección, los mensajes, ni permitir dos registros de marca para la misma persona.
- **No** hacer que Ciudadanía dependa de modelos de Intervención o de Consentimientos.
- **No** cambiar la conducta de `exigirAutorizada()`, `amplia()`, `solicitar()` ni `autorizada()`, ni hacer que las cargas sin usuario autenticado pasen por la aprobación.
- **No** adelantar ni modificar el bloque 3 (organigrama) del encargo de decisiones del 28 dic.
- **No** cambiar ninguna regla R1–R7 ni la salida de `ui:auditar`, ni modificar `UiAuditarTest`.
- **No tocar** `AGENTS.md`, `CLAUDE.md` ni `docs/`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Criterios de cierre

- Pint `--test` y PHPStan nivel 6 en verde, sin entradas nuevas en el baseline.
- `TF-ASG-35` a `TF-ASG-38`, `TF-ASG-41`, `TF-ASG-42`, `TF-MUN-06`, `TF-MUN-24`, `TF-CPE-01` a `TF-CPE-09`, `TF-LFM-03` a `TF-LFM-06`, `ProteccionPersonaTest`, `TF-APR-30` a `TF-APR-36` y `UiAuditarTest` en verde. El run de «Calidad de código» del último commit, en verde.
- `ValidadorPaquete` no contiene `css_general`; el paquete de Madrid declara `admite_ambito: true` en `css_general` y valida sin errores.
- La transacción, el bloqueo, la nueva comprobación y `marcar()` de la propuesta de protección están en un solo método de `ProteccionCiudadanoService`; `PropuestaProteccionPlan` no tiene `sinAmbito()`, `withoutGlobalScopes()` ni `DB::transaction`.
- `EditUsuario` no llama a `amplia()` ni decide si una adscripción amplía; `crearOSolicitar()` devuelve un resultado tipado.
- `AuditorUi` orquesta reglas en clases separadas y `ui:auditar` da la misma salida que antes.
- `CHANGELOG-122026.md` y `SESSION.md` al día.
- `BACKLOG.md` §1.4: la entrada en «hecho».
- Las `DS-…` y `PD-…` abiertas, si las hay, listadas en el cierre.
