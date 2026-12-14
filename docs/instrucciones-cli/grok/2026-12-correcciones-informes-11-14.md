# Instrucciones CLI — Correcciones de los informes de calidad del 11 al 14 de diciembre: contraseñas de staging fuera del repositorio, la historia vigente y el bypass de ámbito en un solo sitio, el enganche de requisitos sin copias, pendientes de consentimientos sin corte silencioso, el documento del plan sin huecos y la deuda menor de Encuestas, Padrón y planes

**Origen:** informes de calidad del 2026-12-11 (periodo del 10 dic 00:35 al 11 dic 00:25, `84ce5df7..947edbe1`), 2026-12-12 (`947edbe1..fa64efab`), 2026-12-13 (`2486a693..fbe0d2ac`) y 2026-12-14 (`c61ac2b2..937a6139`). Francisco pidió el 2026-12-14 «unas instrucciones para CLI que corrijan los problemas detectados en los últimos días, desde el miércoles, que si no recuerdo mal fue cuando empezamos con las encuestas».
**Fecha de arranque:** las encuestas de satisfacción **no empezaron el miércoles 9, sino el jueves 10 de diciembre**: la instrucción se subió a las 22:53 y el primer commit del módulo es `91c8e499` (10 dic, 22:30). El miércoles 9 fue el cierre de la 1.0 y el final de la limpieza de comentarios. Los informes del 9 y del 10 de dic (trabajo del 8 al 10 dic 00:35) **ya tienen su instrucción** (`docs/instrucciones-cli/grok/2026-12-calidad-informes-09-10-dic.md`) y no se repiten aquí. Este fichero cubre desde el informe del 11 dic, que es el primero que incluye las encuestas (y el Padrón del 10 dic), hasta el del 14 dic.
**Estado:** listo para aplicar. Medido sobre `master` en `9cf35358` (14 dic). Las líneas y los nombres de abajo son de ese commit; si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**. Ningún hallazgo de estos cuatro informes estaba resuelto del todo en ese commit (el avance parcial, al final).
**Cuándo y en qué orden:**
- **La tarea 1 (contraseñas) va la primera, antes que cualquier otra cosa pendiente**, incluida la instrucción del 9 y 10 de dic. Si hay un paso a medias, ciérralo y empieza por ella.
- Las tareas 2 a 14 van **después** de `2026-12-calidad-informes-09-10-dic.md` y de `2026-12-comentarios-ds-08-09.md` (al 14 dic ninguna de las dos está aplicada: `protegidasNoVisibles()` sigue en `CiudadanoPolicy` y `VALORES_FORMULARIO` sigue en `CanalCitaEvento`). Las tareas 2 y 3 comparten con la tarea 1 de aquella instrucción la constante y el scope de `HistoriaSocial` (su commit 1.1): **si aún no existen, créalos con los nombres de allí; si ya existen, reutilízalos y no los dupliques.**
- Los números de test de abajo están elegidos para **no chocar** con los que reservan esas dos instrucciones (`TF-AUT-17` a `19`, `TF-QC-32` y `33`, `TF-BLQ-63` y `64`, `TF-CIE-41` a `43`). Comprobados en el repositorio al 14 dic: último usado en tests `TF-AUT-16`, `TF-QC-31`, `TF-BLQ-60`, `TF-CIE-40`; `TF-CON-47`, `TF-ENC-40`, `TF-PAD-32`, `TF-PFE-35`. Si al empezar alguno ya está ocupado, toma el siguiente libre y dilo en el CHANGELOG.
**Quién aplica qué:** Claude CLI toca código de aplicación (`vida/app`, `vida/Modules/*/app`, vistas de los módulos, seeders y mundos de demo), tests, `vida/scripts/` y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `CLAUDE.md` ni `docs/` (el gancho lo impide): lo que tenga que ir allí va como `PD-…` en `propuestas-docs.md`, y las dudas como `DS-…` en `decisiones-sesion.md` (con la pregunta literal y las opciones; la respuesta la registra Francisco).
**Fuera de este encargo:**
- Los **objetivos del CIAM con doble número** («1. 1. …»): están en `BACKLOG.md` (13 dic) pendientes de decisión del desarrollador. No se tocan.
- `TipoEscala` (437 líneas): el informe del 14 dic pide solo vigilarlo. No se parte.
- Lo que ya cubren PHPStan, Pint y Rector.

Lee primero:

- `CLAUDE.md` §1.2 (fuentes protegidas), §2 «PHPDoc y comentarios» y «Tests» (máximo de 15 ficheros de test por ejecución) y §3 (colectivos protegidos y seguridad: restricciones que nunca se relajan).
- `docs/decisiones-tecnicas.md` §3.6 (el binding encuentra, la policy decide) y `docs/principios-vida360.md` §3.1, §3.5 y §4.2 (sin valores de negocio en el código; seguridad por responsabilidad).
- `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md` (puntos de verificación y decisiones del paso 0, `DS-2026-12-11-02`: **la auditoría de una verificación fallida se registra fuera de la transacción a propósito**) y `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`.
- `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md` (cómo se abre una `DS-…` y una `PD-…`).

## Regla

1. **Sin cambio de conducta**, salvo lo declarado: la tarea 1 cambia de dónde salen las contraseñas de la demo; la tarea 3 hace que una persona dada de baja no supere la verificación (hoy sí); la tarea 4 deja de cortar la lista a 200 en silencio; la tarea 5 corrige el domicilio y el número de página del PDF. Todo lo demás es refactor: los tests que pasaban antes pasan después, sin tocarlos salvo los `use`.
2. **Un commit por paso** (CLAUDE.md §4). Lo compartido (modelos, scopes, `VerificadorRequisitos`) va en commit propio y **antes** que quien lo usa.
3. **«El binding encuentra, la policy decide.»** Ninguna tarea cambia quién puede ver o hacer qué: solo dónde está escrita la regla. Si el refactor cambiaría un resultado de autorización, **para y abre una `DS-…`**.
4. **Los valores de negocio no se fijan en el código** (estados, mínimos, umbrales). Si hace falta uno que nadie ha dado, es una `DS-…`; no lo inventes.
5. **Comentarios y PHPDoc: regla de `CLAUDE.md` §2** desde el primer commit del código nuevo.
6. **Tests:** Dado/Cuando/Entonces, con el **negativo comprobado** (rompe a propósito la protección y el test tiene que fallar; pega en el CHANGELOG qué rompiste). Máximo 15 ficheros de test por ejecución; las suites completas las corre el CI.
7. **No repitas lo que ya cubren PHPStan, Pint y Rector.** No se añaden entradas a `vida/phpstan-baseline/`.

## Paso 0 — Comprobar antes de tocar nada

```
git pull --rebase origin master
gh run list --workflow quality.yml --limit 1
```

El último run de «Calidad de código» tiene que estar en verde. Si no, para: no empieces con el CI en rojo.

## Orden de trabajo y commits

De mayor a menor gravedad. Una tarea por commit (o los que se indican), cada una cerrada con sus tests, CHANGELOG, SESSION y push antes de empezar la siguiente:

| # | Gravedad | Tarea | Informe |
|---|---|---|---|
| 1 | **Alta** | Contraseñas de usuarios fuera del repositorio: fichero local de credenciales, comando del administrador inicial y entornos de demo cerrados en producción | 14 dic, 1 |
| 2 | Media | «Historia Social vigente» y bypass de ámbito: un solo sitio | 12 dic, 1 |
| 3 | Media | Enganche de requisitos: una sola implementación en `VerificadorRequisitos` | 13 dic, 2 |
| 4 | Media | «Consentimientos pendientes»: filtrar antes de cortar | 13 dic, 1 |
| 5 | Media | Documento del plan: domicilio y número de página, con test que no deje huecos | 14 dic, 2 |
| 6 | Media-baja | `x-requisitos::resultado`: sin consultas ni reglas en la vista | 12 dic, 2 |
| 7 | Media-baja | `ConsentimientosPersona`: partir la tarjeta (647 líneas) | 13 dic, 3 |
| 8 | Media-baja | `SinLogicaEspecificaTest`: recorrer el código, no una lista fija | 14 dic, 3 |
| 9 | Baja-media | Coste de consultas: ficha, custodia e instrumentos del plan | 13 dic, 4; 14 dic, 5 |
| 10 | Baja | Lógica de presentación en las vistas de instrumentos | 14 dic, 4 |
| 11 | Baja | Padrón: regla de gestión de la unidad y alta mínima de convivientes | 11 dic, 2 y 3 |
| 12 | Baja | Encuestas: auditoría de publicar dentro de la transacción y `catch` muerto | 11 dic, 1 y 4 |
| 13 | Baja | `generarAlguno` en la policy de consentimientos | 12 dic, 3 |
| 14 | Baja | `RelacionesPersona`: sacar la tutela de entidad pública (647 líneas) | 12 dic, 4 |

## Tarea 1 — Contraseñas de usuarios fuera del repositorio: fichero local de credenciales, comando del administrador inicial y entornos de demo cerrados en producción (informe del 14 dic, hallazgo 1; gravedad alta)

**Qué pasa hoy.** `937a6139` (cierre de la configuración y la demo del CIAM) añadió a `SESSION.md` (L28–L36) la sección «Contraseñas de la demo» con usuario y contraseña de seis cuentas de staging, entre ellas la directora (supervisión e `intervencion`). **El repositorio es público.** Las contraseñas de las cuentas del mundo «Prueba CIAM» ya estaban en el código desde septiembre (`4ec11b8b`) con el patrón «usuario sin dominio + `987`», y hay otras contraseñas escritas en los seeders. Hoy aparecen, en claro, en:

- `SESSION.md` L28–L36 (incluida la de `psicologa.infantil.ciam`: el seeder la genera al azar o la lee de `DEMO_CIAM_PASSWORD`, pero alguien la fijó y la copió aquí);
- `vida/database/seeders/worlds/demo_ciam.yaml` (diez campos `password:` y el comentario de la L73);
- `vida/tests/Feature/Demo/DemoAditivoTest.php` (L429–L439, `tf_demo_ciam_15`: compara el hash con la contraseña escrita);
- `vida/database/seeders/UsuariosSeeder.php` (L47–L68: cuatro usuarios de desarrollo con `Vida360!…`, impresos además por consola en la L100);
- `vida/database/seeders/Demo/DemoWorldBuilder.php` L219 y `DemoMundoAditivoBuilder.php` L200 (`demo1234`, este último como valor por defecto si el YAML no trae `password`);
- `CHANGELOG-092026.md` L860 (`dir.ciam` y `ts2.ciam` con su contraseña);
- `docs/instrucciones-cli/2026-09-demo-ciam-aditivo.md` L268–L277 (tabla de usuarios): **esto es `docs/`; no lo toques, va como `PD-…`**.

**Decisión de Francisco (14 dic).** No se cambian las contraseñas en staging ahora: hará una **recarga limpia de los datos**. Después de esa recarga, las contraseñas antiguas que siguen en el historial de git dejan de servir. Borrar el texto del repositorio no borra el historial, así que la recarga es lo que cierra el problema: **la recarga la hace Francisco**, no Claude CLI. Hasta entonces, las cuentas siguen siendo las que eran.

**Qué NO hacer en esta tarea:**

- **No reescribas el historial.** Nada de `git filter-repo`, BFG, `rebase` de commits ya publicados, `commit --amend` sobre `937a6139` ni `push --force`.
- **No ejecutes nada contra staging**, no cambies su `.env` ni recargues mundos allí.
- **No escribas contraseñas** (ni antiguas ni nuevas) en el repositorio, en el CHANGELOG, en SESSION ni en los mensajes de commit. No subas el fichero local de credenciales.

**Arquitectura objetivo.**

1. **Dos clases de datos, todas en el repositorio.** Los **seeders base** generan los datos comunes que necesita cualquier despliegue de VIDA360; los de Madrid (callejero, demarcaciones, prestaciones, UO…) son de ese grupo, y la carga de producción es `DatosInicialesSeeder`. Los **constructores de mundos** (`database/seeders/Demo/`: `DemoWorldBuilder`, `DemoMundoAditivoBuilder`, `DemoScenarioBuilder`, `DemoCiamSeeder` y los seeders de prueba) generan datos de prueba para los entornos de demo, formación y pruebas, a partir de los mundos YAML de `database/seeders/worlds/`. Ninguno de los dos se quita del repositorio.
2. **Las contraseñas de los usuarios, en un fichero local que git ignora.** `vida/database/seeders/worlds/credenciales-demo.json` (junto a los mundos que describen a esos usuarios), añadido a `vida/.gitignore`. Es un objeto JSON con la clave de cada usuario (su correo o `login` del YAML) y su contraseña. En el repositorio va la **plantilla** `vida/database/seeders/worlds/credenciales-demo.example.json` con las claves de los usuarios de los mundos **sin valores** (cadenas vacías). El fichero local se crea con permisos `0600`.
3. **Los constructores de mundos leen las contraseñas de ese fichero.** Si a un usuario le falta, **generan una aleatoria** (`Str::password(14, symbols: false)`, como ya hace `DemoCiamSeeder`), la **guardan en el fichero local** y la **imprimen una vez** en la consola (el comando artisan la muestra; desde Filament, el aviso de resultado; nunca en el log de la aplicación). Si el usuario ya existe en la base de datos, **no se le cambia la contraseña** (hoy los mundos aditivos son idempotentes y `DemoWorldBuilder` solo la pone al crear: respétalo). Un único servicio (p. ej. `Database\Seeders\Demo\CredencialesDemo`) hace la lectura, la generación y el guardado; los constructores no leen contraseñas de otro sitio.
4. **Ninguna contraseña por defecto en el código.** Desaparecen `demo1234`, las `Vida360!…`, el patrón `*987` de `demo_ciam.yaml` y las de `DemoAditivoTest`. El campo `password` de los mundos YAML deja de admitirse: `DemoWorldLoader` (L586) lo rechaza con un mensaje que remite al fichero local. `DemoCiamSeeder` deja de usar `DEMO_CIAM_PASSWORD` y el `getenv` (L107) y pasa por el mismo servicio; si `.env.example` documenta esa variable, quítala. `DemoCiamSeeder` L117 dice «apúntala en SESSION.md»: ese texto desaparece.
5. **Los seeders base no crean usuarios con contraseña.** `UsuariosSeeder` desaparece y `DatabaseSeeder` deja de llamarlo (L92). El administrador inicial de un despliegue se crea con un comando artisan, **`vida:crear-admin`**: pide el correo y el nombre, pide la contraseña (oculta, con confirmación) o, con `--generar`, genera una y la muestra una vez; asigna `adm_sistema`; se niega si el correo ya existe (no pisa contraseñas) y funciona en producción. Los otros tres usuarios de `UsuariosSeeder` (`supervisor`, `intervencion`, `consulta`) son de desarrollo: si hacen falta, salen de un mundo de prueba con el fichero local.
6. **Los constructores de mundos se niegan en producción** (`APP_ENV=production`), **a nivel de servicio y de comando**, no solo en el comando que los llama. Hoy `demo:load` (`DemoLoadCommand` L49) y `demo:reset` (`DemoResetCommand` L71) ya se niegan, pero los constructores y `DemoCiamSeeder` deben negarse también si se invocan por otra vía (Filament, `db:seed --class`, un test). Usa el criterio de `SoloFueraDeProduccion` o `app()->isProduction()`, el mismo en todos.
7. **La interfaz de entornos de demo en Filament queda OCULTA en producción, no en gris.** Es la página `App\Filament\Pages\DemoWorldsPage` («Entornos Demo», grupo «Sistema»), descubierta por `AdminPanelProvider`. Hoy `canAccess()` (L53–L56) devuelve falso en producción, lo que ya impide el acceso; comprueba que además no aparece en el menú y que la URL directa da 403 o 404. Refuérzalo: `shouldRegisterNavigation()` falso en producción, `canAccess()` falso (URL directa 403 o 404), y **cada acción** (reiniciar mundo, cargar aditivo) se niega en el servidor aunque se llame directo por Livewire, igual que el servicio (punto 6). Fuera de producción sigue igual: solo `adm_sistema` (`configuracion.acceder`).
8. **Una red que lo vigile:** un test de arquitectura falla si aparece una contraseña literal en seeders, constructores, mundos YAML o tests.

**Cómo se usa `UsuariosSeeder` hoy (para que los tests sigan en verde).**

- `DatabaseSeeder` L92 lo llama; `DatabaseSeeder` y `UsuariosSeeder` usan `SoloFueraDeProduccion`.
- `tests/Feature/Cierre/SeedersProduccionTest.php` (TF-CIE-22 y 23) comprueba que `DatabaseSeeder` y `UsuariosSeeder` se niegan en producción.
- Ningún otro test lo llama; los tests crean usuarios con `User::factory()` (77 ficheros de test), cuya contraseña de fábrica es la de Laravel (`password`) y no es un secreto de despliegue.
- Lo citan `docs/seeders.md` y `docs/puesta-en-produccion.md` (tabla del tipo «c»): **es `docs/`; va como `PD-…`**, no lo edites.

**Qué hacer, en commits separados.**

**Commit 1.1 — Fuera del texto.** Quita de `SESSION.md` la sección «Contraseñas de la demo» y deja en su lugar una línea: las contraseñas de la demo no se guardan en el repositorio; viven en el fichero local de credenciales. Quita la contraseña de la entrada de `CHANGELOG-092026.md` L860 (deja el resultado «validan credenciales»). Busca en el resto de ficheros de la raíz (`CHANGELOG-*.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md`, `decisiones-sesion.md`, `README.md`) cualquier otra contraseña de una cuenta y quítala. Abre una `PD-…` para `docs/instrucciones-cli/2026-09-demo-ciam-aditivo.md` (la tabla de usuarios con su columna de contraseñas; Francisco no ha decidido qué hacer con ella: propón quitar la columna) y otra para `docs/seeders.md` y `docs/puesta-en-produccion.md` (`UsuariosSeeder` sustituido por `vida:crear-admin`).

**Commit 1.2 — El fichero local y el servicio.** Crea `CredencialesDemo`, la plantilla `credenciales-demo.example.json` (claves sin valores) y la entrada en `vida/.gitignore` para `credenciales-demo.json`. Si el fichero local no existe, el servicio parte de la plantilla. Escritura atómica y permisos `0600`. Comprueba con `git check-ignore` que el fichero local queda ignorado.

**Commit 1.3 — Los constructores de mundos.** `DemoWorldBuilder`, `DemoMundoAditivoBuilder` y `DemoCiamSeeder` obtienen la contraseña del servicio; sin `demo1234`, sin `DEMO_CIAM_PASSWORD` y sin `password` en los YAML (los diez de `demo_ciam.yaml` y el comentario de la L73 fuera; `DemoWorldLoader` rechaza el campo). Si un mundo se recarga y la cuenta ya existe, no se le cambia la contraseña. La comprobación de producción va en cada constructor y seeder de demo que cree usuarios. `DemoAditivoTest::tf_demo_ciam_15` deja de comparar con contraseñas escritas: crea un fichero local temporal **dentro del test** con valores generados al azar (`Str::random()`), carga el mundo y compara con esos valores; borra el fichero al terminar. Los demás asertos del test no cambian.

**Commit 1.4 — El administrador inicial.** Comando `vida:crear-admin` (punto 5). Retira `UsuariosSeeder` y su llamada en `DatabaseSeeder`. En `SeedersProduccionTest`, TF-CIE-22 deja de nombrar `UsuariosSeeder` y sigue comprobando `DatabaseSeeder`; no cambies el sentido del test. Si algún seeder o comando de desarrollo dependía de los cuatro usuarios, dilo en el CHANGELOG.

**Commit 1.5 — Producción.** Los constructores y seeders de demo se niegan en producción a nivel de servicio (punto 6), y `DemoWorldsPage` queda oculta e inaccesible (punto 7), con la negativa del lado del servidor en cada acción.

**Commit 1.6 — La red.** Test de arquitectura `TF-AUT-20` (`tests/Feature/Arquitectura/`): recorre los ficheros de `database/seeders/` (incluidos `Demo/` y `worlds/*.yaml`), los seeders de los módulos y `tests/` y `Modules/*/tests`, y falla si encuentra (a) un `password:` con valor literal en un mundo YAML; (b) `'password' => '<literal>'` en un seeder o constructor (se permiten variables, llamadas y `Hash::make` de una variable); (c) el patrón `*987`, `demo1234` o `Vida360!` en esos ficheros o en los de la raíz fuera de `docs/`; (d) una sección titulada «Contraseñas de la demo» en `SESSION.md`. La contraseña de fábrica de `UserFactory` (`password`) es una excepción justificada, y `credenciales-demo.example.json` solo puede tener valores vacíos. **Negativo:** el mismo escáner, aplicado a un texto de prueba con cada patrón, tiene que detectarlo (sin escribir ninguna contraseña en un fichero del repositorio).

**Tests de conducta.**

- `TF-AUT-21` — **genera y guarda:** con un fichero local sin la contraseña de un usuario del mundo (o sin fichero), cargar el mundo crea el usuario con una contraseña aleatoria, la guarda en el fichero local (clave = usuario, permisos `0600`) y la muestra una vez en la salida; una segunda carga usa la guardada y no la cambia ni la vuelve a mostrar. Dos usuarios sin contraseña reciben contraseñas distintas.
- `TF-AUT-22` — **sin contraseña por defecto:** ninguna cuenta creada por un mundo tiene `demo1234` ni una del patrón `*987` **[negativo: con el código actual falla]**; un YAML con `password` se rechaza; un usuario que ya existe conserva su contraseña al recargar.
- `TF-AUT-23` — **se niega en producción:** con `APP_ENV=production`, `demo:load`, `demo:reset` y cada constructor o seeder de demo que crea usuarios lanzan la excepción o terminan con error y **no crean nada** **[negativo]**.
- `TF-AUT-24` — **Filament en producción:** con `APP_ENV=production` y un `adm_sistema`, `DemoWorldsPage` no está en la navegación, la URL directa responde 403 o 404 y llamar a la acción de reinicio o de carga directa no crea ni borra nada **[negativo]**; fuera de producción, `adm_sistema` la ve y un usuario sin `configuracion.acceder` no.
- `TF-AUT-25` — **administrador inicial:** `vida:crear-admin` crea el usuario con `adm_sistema` y la contraseña pedida (o la generada, mostrada una vez); con un correo que ya existe se niega y no cambia la contraseña **[negativo]**; funciona con `APP_ENV=production`.
- `tf_demo_ciam_15` y TF-CIE-22 y 23 en verde, adaptados como se dice arriba.

**Aceptación de la tarea 1.** `rg -n "demo1234|Vida360!|(dir|ts[0-9]|abogada|psicologa|infantil|adm[0-9]|aux[0-9])987" SESSION.md CHANGELOG-*.md vida/database vida/tests` no encuentra contraseñas de cuentas; `UsuariosSeeder` ya no existe; `git check-ignore vida/database/seeders/worlds/credenciales-demo.json` lo confirma y el fichero no está en el commit; `TF-AUT-20` a `25` en verde con los negativos comprobados; las `PD-…` abiertas; SESSION y CHANGELOG dicen que **Francisco hará una recarga limpia de los datos**, tras la cual las contraseñas antiguas del historial dejan de servir, y no hablan de cambiar contraseñas en staging.

## Tarea 2 — «Historia Social vigente» y bypass de ámbito, un solo sitio (informe del 12 dic, hallazgo 1; gravedad media)

**Qué pasa hoy.** El módulo Consentimientos busca la historia de la persona sin `AmbitoUoScope` en tres sitios, cada uno con su regla y los estados escritos a mano:

- `Modules/Consentimientos/app/Policies/ConsentimientoPolicy.php` L107 (`enAmbito()`): `whereIn('estado', ['abierta', 'en_seguimiento'])->latest()`.
- `Modules/Consentimientos/app/Support/AccesoHistoriaPersona.php` L20 (`ve()`): `orderByRaw` con `CASE WHEN estado IN ('abierta', 'en_seguimiento')`; cae a una cerrada si no hay otra.
- `Modules/Consentimientos/app/Console/MantenimientoConsentimientos.php` L54 (`historiaCerrada()`): `every(fn ($e) => $e === 'cerrada')`.

Además, el titular se resuelve con el mismo método privado copiado en `ConsentimientoPolicy` L118 (`titular()`) y `RegistroFirmaService` L384, y `GeneracionConsentimientoService` repite `Ciudadano::withoutGlobalScope(AmbitoUoScope::class)` (L163, L189). Con varias historias de la misma persona, la policy y `AccesoHistoriaPersona` pueden escoger historias distintas; un estado nuevo habría que añadirlo en tres sitios del módulo y en los de la aplicación que ya usan el literal `'en_seguimiento'`.

**Qué hacer, en dos commits.**

**2.1 — Las piezas compartidas.** En `HistoriaSocial`: `scopeVigente()` (abierta o en seguimiento, con la **constante** de estados de la tarea 1.1 de la instrucción del 9 y 10 dic; no crees un enum: `HistoriaSocial` no lo tiene y es regla 4), `scopeDeCiudadanoSinAmbito(int $ciudadanoId)` (centraliza el `withoutGlobalScope(AmbitoUoScope::class)`, **solo ese scope**, con un PHPDoc de una o dos líneas que diga por qué es seguro: lo usa quien autoriza después) y `principalDe(int $ciudadanoId)` con **una** regla: la vigente más reciente (mismo desempate que `obtenerHistoriaPrincipal()`) o, si no hay, la última. Si la instrucción del 9 y 10 dic ya hizo el scope de «historia principal», **es ese**: no lo repitas. En `Ciudadano` (o donde mejor encaje): un único método para resolver a una persona sin ámbito, que usarán esta tarea y las 3 y 7.

**2.2 — Los usos.** `ConsentimientoPolicy::enAmbito()`, `AccesoHistoriaPersona::ve()` y `MantenimientoConsentimientos::historiaCerrada()` pasan a `principalDe()` / `vigente()`. Los dos `titular()` privados se sustituyen por un único `Consentimiento::titularSinAmbito()`, usado también por `GeneracionConsentimientoService`. Los literales `'abierta'` y `'en_seguimiento'` del módulo pasan a la constante. **Si la policy y `AccesoHistoriaPersona` deben escoger historias distintas a propósito**, no lo unifiques: documenta el porqué en el PHPDoc de cada una y abre una `DS-…`. Si unificarlas cambia un resultado de acceso, **para y abre una `DS-…`**.

**Tests.** `TF-CON-48`: con una persona con dos historias (una cerrada reciente y otra en seguimiento), la policy y `AccesoHistoriaPersona` eligen la misma, y sin vigente eligen la última. `TF-CON-49`: `vigente()` no incluye una historia cerrada **[negativo]**; el mantenimiento y la policy dan el mismo resultado para el mismo caso. Los TF-CON de permisos, reservados, mantenimiento y verificación pasan sin tocarlos.

**Aceptación.** `rg -n "'en_seguimiento'" vida/Modules/Consentimientos` no encuentra nada; un solo `withoutGlobalScope(AmbitoUoScope::class)` sobre `HistoriaSocial` en Consentimientos (el del scope); los dos `titular()` han desaparecido.

## Tarea 3 — El enganche de requisitos, una sola vez (informe del 13 dic, hallazgo 2; gravedad media)

**Qué pasa hoy.** De `81e3a31a` a `6158a135` el mismo bloque (transacción → `VerificadorRequisitos::exigir(new ContextoAccion(…), Ciudadano::withoutGlobalScopes()->findOrFail($id), $justificacion)` → crear → `registrarJustificaciones()`) está copiado en `RegistroAtencionService` (L50), `CitacionService` (L155 y L358), `InscripcionActividadService` (L197), `DerivacionService` (L114), `AperturaHistoriaService` y `PlanDeIntervencionService`. `withoutGlobalScopes()` **sin argumentos** quita todos los scopes, no solo el de ámbito: una persona dada de baja (soft delete) también pasa la verificación. Son 15 bypass nuevos que revisar en seguridad.

**Qué hacer, en dos commits.**

**3.1 — `VerificadorRequisitos::ejecutar()`.** Método `ejecutar(ContextoAccion $contexto, int $ciudadanoId, ?string $justificacion, Closure $crear): Model` que resuelve la persona con el método de la tarea 2 (**solo** `AmbitoUoScope`; la persona borrada no se encuentra), abre la transacción, llama a `exigir`, ejecuta `$crear` y llama a `registrarJustificaciones`. **Conserva exactamente el orden y el mecanismo de hoy**, en particular que el registro de una verificación fallida **no se pierda con el rollback** (`DS-2026-12-11-02`, punto 5). Lee los siete sitios antes de unificar: los que **no** sean el mismo bloque (p. ej. `RegistroAtencionService` verifica solo si hay centro) se quedan con su forma y se anotan en el CHANGELOG; si no sabes si una variante es deliberada, `DS-…`.

**3.2 — Los siete servicios** usan `ejecutar()`. Un commit por servicio o por módulo, y los tests de enganche de cada uno siguen en verde sin tocarlos.

**Tests.** `TF-CON-50`: `ejecutar()` con un requisito bloqueante no crea nada y deja la verificación fallida registrada **[negativo]**; con justificación crea y guarda la justificación en la misma transacción. `TF-CON-51`: **una persona dada de baja no supera la verificación** (cambio de conducta declarado) en una de las acciones (p. ej. abrir historia) **[negativo]**. Los TF-CON de enganches (`AccionesTest`, `CitasTest`, `CircuitoTest`) en verde.

**Aceptación.** `rg -n "Ciudadano::withoutGlobalScopes\(\)" vida/Modules/Atencion/app vida/Modules/Centro/app vida/Modules/Intervencion/app vida/Modules/Agenda/app/Services` ya no encuentra ninguno de los siete; los usos que queden (p. ej. `CitaDirectaPage`, `BandejaCitacionPage`) se anotan en el CHANGELOG con si son deliberados. Esos otros bypass **no se tocan** aquí.

## Tarea 4 — «Consentimientos pendientes»: filtrar antes de cortar (informe del 13 dic, hallazgo 1; gravedad media)

**Qué pasa hoy.** `Modules/Consentimientos/app/Livewire/PendientesPage.php` L88–L108 (`pendientes()`) hace `->orderBy($orden)->limit(self::LIMITE)->get()` (200) y **después** `->filter(fn ($c) => Gate::allows('view', $c))`. La consulta trae los 200 primeros pendientes **de todo el sistema** y descarta los que el usuario no ve: con más de 200 pendientes, un profesional puede ver la lista vacía o incompleta aunque tenga pendientes suyos más allá del corte, y el aviso de caducidad (D10, 30 días) se le pasa. No sale en staging con pocos datos. Además evalúa la policy fila a fila.

**Qué hacer.** Acota en SQL **antes** del límite: un scope `Consentimiento::visiblesPara(User $usuario)` con la parte de `ConsentimientoPolicy::view` que se puede expresar en consulta (propietario en el ámbito del usuario y no reservado; reservado con Historia Social accesible, reutilizando `AccesoHistoriaPersona` y la tarea 2). **La policy sigue decidiendo**: deja `Gate::allows('view')` como red final sobre el resultado. Si una parte no cabe en SQL, **no cortes en silencio**: pagina (`cursorPaginate`) o, como mínimo, muestra un aviso visible cuando se alcance el límite («hay más de 200: acota por tipo o centro»). Una sola de las dos, la que cambie menos la pantalla; apúntala en el CHANGELOG.

**Tests.** `TF-CON-52`: 201 pendientes de otro centro y uno visible del usuario: **el del usuario aparece** **[negativo: con el código actual no aparece]**. `TF-CON-53`: un pendiente reservado de una persona cuya Historia Social el usuario no ve no aparece ni cuenta en el aviso de límite. `PermisosTest` de Consentimientos en verde.

## Tarea 5 — El documento del plan: domicilio y número de página (informe del 14 dic, hallazgo 2; gravedad media)

**Qué pasa hoy.** Dos fallos que el recorrido del paso 5 de la configuración del CIAM encontró (están en SESSION, en la lista de fallos de ese recorrido) y se dejaron sin arreglar «por instrucción»; `707d29e5` y `27daae53` rehicieron ese PDF y los tests nuevos no los detectan:

- `Modules/Intervencion/resources/views/pdf/plan.blade.php` L166 usa `$ciudadano->domicilio ?? '—'`. El campo es `direccion_texto` (cifrado, en `Ciudadano`). Sale «—» en todos los planes.
- El pie imprime `{{ numero_pagina }}` literal: `$estilo['html_pie']` (L125) lleva el marcador `EstiloInforme::MARCADOR_NUMERO_PAGINA`, y `ServicioGeneracionPDF` (L144–L146) lo trata, pero `PlanPdfService::generar()` no. El pie de la derecha ya tiene su `<span class="pagenum">`.
- `DocumentoPlanTest` (TF-PFE-04 a 09, incluido `tf_pfe_05_titulo_rotulo_y_pie`) comprueba que aparecen los textos esperados, no que el resultado esté sin huecos ni marcadores sin sustituir. El `?? '—'` oculta el error.

**Qué hacer, en dos commits.** (1) El domicilio sale de `direccion_texto` (o del accesor de dirección que ya use la ficha; **mira cómo lo pinta la ficha y haz lo mismo**, incluida la regla de una persona protegida que el usuario no puede ver, CLAUDE.md §3: si el PDF enseñaría un domicilio que la ficha no enseña, **para y abre una `DS-…`**). (2) El pie del plan trata el marcador como `ServicioGeneracionPDF` (reutiliza su método o extráelo, no lo copies) y se queda con una sola numeración de página.

**Tests.** `TF-PFE-36`: renderiza el HTML de un plan con domicilio y comprueba que aparece la dirección y que no queda ningún `{{`, `}}` ni `numero_pagina` **[negativo: falla con el código actual]**. `TF-PFE-37`: con el pie por defecto y con un `html_pie` que lleva el marcador, el PDF sale válido y sin el marcador. Los TF-PFE-04 a 09 siguen en verde.

**No hagas** lo del doble número de los objetivos: es una decisión del desarrollador en el BACKLOG.

## Tarea 6 — `x-requisitos::resultado`: sin consultas ni reglas en la vista (informe del 12 dic, hallazgo 2; gravedad media-baja)

**Qué pasa hoy.** Lo del `auth()->user()` ya se arregló en `81e3a31a`; **queda** lo demás en `Modules/Requisitos/resources/views/components/resultado.blade.php`: resuelve `app(VerificadorRequisitos::class)` en un `@php` y llama a `descripcion()` por cada requisito. En consentimientos, eso ejecuta `TipoConsentimiento::find()` (`VerificadorConsentimiento::tipo()` L303), carga la versión publicada con sus apartados y, si el tipo es reservado, consulta la Historia Social y pasa una Gate, **en cada render de Livewire**. La vista escribe a mano «mínimo 20 caracteres» y ya existe `VerificadorRequisitos::MINIMO_JUSTIFICACION`.

**Qué hacer.** Calcula las descripciones una sola vez, al verificar: `DetalleVerificacion` gana una `descripcion` que `VerificadorRequisitos::verificar()` rellena con el usuario del `ContextoAccion`; la vista solo pinta `$detalle->descripcion` y no lleva `@php`. El mínimo se pinta desde la constante (pásalo ya montado). En `VerificadorConsentimiento::tipo()`, memoriza el tipo por id durante la petición. **Sin cambios visibles**, incluida la regla de RN-13 (un requisito reservado no se nombra a quien no ve la Historia Social).

**Tests.** `TF-CON-54`: renderizar el componente no lanza ninguna consulta (`DB::enableQueryLog`) **[negativo: falla con el código actual]**; la descripción de un requisito reservado sigue sin nombrarse. `TF-CON-55`: el texto del mínimo coincide con la constante. `ResultadoComponenteTest` en verde.

## Tarea 7 — `ConsentimientosPersona`: partir la tarjeta (informe del 13 dic, hallazgo 3; gravedad media-baja)

**Qué pasa hoy.** `Modules/Consentimientos/app/Livewire/ConsentimientosPersona.php` nace con **647 líneas** y unos 40 métodos: seis flujos (generar con hermanos, subir firmado, registrar existente, revisar, revocar, anular) más el cálculo de los requisitos de la persona en todos sus centros; tres bypass de ámbito (L136, L218, L333) y una vista de 207 líneas con cuatro parciales. Es el patrón de `FichaCiudadanoPage` y `PlanPage`: cualquier `wire:model.live` de un modal repinta toda la tarjeta y recalcula sus `#[Computed]`.

**Qué hacer.** Parte en: la tarjeta de lista (consentimientos y acciones revisar, revocar y anular); `GenerarConsentimiento` (tipo, vía, propuesta y hermanos); `RegistrarFirmado` (subir hoja o registrar existente); y `RequisitosPersonaCard` (la sección de requisitos). Reciben `ciudadanoId` (`#[Locked]`) y emiten `consentimiento-actualizado`. **Cada componente autoriza por su cuenta** en cada acción (un componente Livewire se puede llamar desde el cliente: no confíes en que lo monte la tarjeta). Los tres bypass pasan al método de la tarea 2. **Sin cambios de comportamiento.** Un commit por componente, la tarjeta al final. Ninguno debería pasar de unas 300 líneas; si alguno lo hace, para y pregunta.

**Tests.** `TF-CON-56`: cada modal solo se puede ejecutar con el permiso y el ámbito que exige la acción **aunque se llame directo** (sin pasar por la tarjeta) **[negativo]**, y al guardar emite `consentimiento-actualizado`. `InterfazTest` y `PantallasTest` en verde sin tocarlos (salvo los `use`).

## Tarea 8 — `SinLogicaEspecificaTest`: recorrer el código, no una lista de ficheros (informe del 14 dic, hallazgo 3; gravedad media-baja)

**Qué pasa hoy.** `tests/Feature/Arquitectura/SinLogicaEspecificaTest.php` (TF-PFE-32) comprueba que no se decide por slugs o códigos (`'piso'`, `'barthel'`, `'ciam'`…) solo en la constante `FICHEROS` (L20, 44 ficheros de la instrucción de planes) y falla con `assertFileExists` (L80) si uno se renombra o se parte. Es la red de «sin valores de negocio hardcodeados» (principios §3.1 y §4.2), y caduca con la tarea: dentro de un mes no vigila nada nuevo y un refactor legítimo la rompe.

**Qué hacer.** `FICHEROS` se sustituye por un recorrido de `app/`, `Modules/*/app` y `Modules/*/resources/views` (sin seeders, factories, migraciones de datos ni tests), con una **lista corta de excepciones justificadas una a una** en un comentario. La lista `PROHIBIDOS` (L68) sale de los slugs y códigos reales: de una constante única compartida con los seeders de configuración o de una consulta a ellos, para que un tipo nuevo quede cubierto sin tocar el test. **Si el recorrido encuentra decisiones por slug en código ya existente fuera de la lista actual, no las arregles aquí**: lístalas en el CHANGELOG, ponlas en la lista de excepciones con su fecha y abre una entrada en el BACKLOG.

**Tests.** `TF-PFE-38`: un texto de prueba (sin escribirlo en el repositorio) con `if ($tipo->slug === 'piso')` es detectado aunque no esté en ninguna lista **[negativo]**; renombrar un fichero ya no rompe el test. Se mantiene el test negativo existente.

## Tarea 9 — Coste de consultas: ficha, custodia e instrumentos del plan (informe del 13 dic, hallazgo 4; informe del 14 dic, hallazgo 5; gravedad baja-media)

**Qué pasa hoy.**

- `RequisitosDePersona::enCentros()` (`af866558`) verifica cada `AccionRequisito` en cada centro de la persona, más un contexto por tipo de plan y por actividad; cada verificación consulta tipos, versiones y la Historia Social. Se ejecuta al **cargar la ficha**.
- `EscaneoReservado::impide()` (`c9fecc46`, `Modules/Consentimientos/app/Support/EscaneoReservado.php` L20–L33) está enganchado en `DocumentoPolicy::view` y `gestionarPropio`: lanza una consulta `Consentimiento … whereHas('documentos')` **por cada documento** de cualquier listado de la custodia, aunque no tenga nada que ver con consentimientos.
- `Modules/Intervencion/app/Services/Planes/InstrumentosPlanService.php` (`valoraciones()` L38–L55, `escalas()` L76–L90) lanza una consulta por cada tipo de ficha recomendado y otra por cada escala; el componente pide `valoraciones` y `escalas` por separado y cada una vuelve a autorizar y cargar `tipoPlan`. En `registrar-escala-page.blade.php` (L51) cada ítem lleva `wire:model.live`: **una petición por clic** y repintado de toda la página en escalas largas (E-EIIM, CMGB).

**Qué hacer, en tres commits (uno por punto).**

1. `EscaneoReservado::impide()` sale **antes de consultar** si el documento no tiene rol en `consentimiento_documento` o no es del tipo documental de consentimientos; precarga en bloque los ids de documentos reservados por petición (`once()` o caché en memoria). **La restricción no cambia**: lo que hoy impide, impide.
2. `RequisitosDePersona`: memoriza por petición los tipos y versiones que consulta `VerificadorConsentimiento` (la memoria del tipo de la tarea 6 vale) y carga la tarjeta de requisitos en diferido (`#[Lazy]`).
3. `InstrumentosPlanService`: una consulta para las últimas fichas de todos los tipos recomendados (`whereIn('tipo_ficha_id', …)` y la última por tipo en colección) y una para los pases de todas las escalas, agrupados por `tipo_escala_id`; la autorización y `tipoPlan` una vez por petición. En `RegistrarEscalaPage`, `wire:model.live.debounce` (o cálculo en cliente con Alpine y el del servidor solo al completar). **No cambies** quién ve qué ni lo que se calcula.

**Tests.** `TF-CON-57`: `DocumentoPolicy::view` sobre 20 documentos sin consentimientos lanza un número de consultas acotado (no 20 de consentimientos) **[negativo: falla con el código actual]**, y un documento reservado de una persona cuya HS el usuario no ve sigue impedido. `TF-CON-58`: cargar la ficha de una persona con tres centros acota las consultas de requisitos. `TF-PFE-39`: el bloque de instrumentos con cinco instrumentos recomendados acota las consultas. Tests existentes en verde.

## Tarea 10 — Lógica de presentación en las vistas de instrumentos (informe del 14 dic, hallazgo 4; gravedad baja)

**Qué pasa hoy.** En `fcafef90`, `Modules/Intervencion/resources/views/livewire/plan/instrumentos.blade.php` (L56–L66) llama a `ResultadoEscala::dePase($pase)` en un `@php` por cada pase, decide si la valoración pasa de 200 caracteres y **modifica** `$resultado['valoracion'] = null` para que el parcial no la repita. `partials/resultado-escala.blade.php` (L27–L32) compone `título · puntuación/máximo · %` en otro `@php`, y la entrevista calcula «Último pase» con una expresión encadenada en la vista. Es el patrón de lógica en vistas ya anotado en el BACKLOG §1.4, ahora en tres vistas nuevas.

**Qué hacer.** `InstrumentosPlanService::escalas()` devuelve ya el `ResultadoEscala` de cada pase (coordina con el punto 3 de la tarea 9: mismo método). El parcial recibe `resumirValoracion` (bool o longitud) en lugar de que la vista vacíe el campo desde fuera. La composición del título y la puntuación va a `ResultadoEscala::componer()` como una clave `texto`. «Último pase» sale ya calculado. **Sin cambios visibles.**

**Tests.** `TF-PFE-40`: la valoración de más de 200 caracteres se resume y la de menos no, y el parcial no tiene `@php` ni muta el resultado; `componer()` da el texto esperado con y sin máximo y porcentaje. `InstrumentosPlanTest` e `InterpretacionSeccionTest` en verde.

## Tarea 11 — Padrón: la regla de gestión de la unidad y el alta mínima (informe del 11 dic, hallazgos 2 y 3; gravedad baja)

**11.1 — Comentarios y regla de gestión (hallazgo 2).** `dfd15924` (padrón D1) abrió la gestión de la unidad de convivencia en la ficha con `CiudadanoPolicy::gestionarConvivencia` (L198), pero la cabecera de `Modules/Ciudadania/app/Http/Livewire/UnidadConvivenciaPanel.php` sigue diciendo «ficha (tarjeta de solo lectura)» y «policy `update` del titular (decisión del desarrollador, 30 nov 2026…)», y la de `UnidadConvivenciaService` (L19) también habla de `update`. La regla de quién gestiona está en tres sitios: `policyGestion()` y `puedeGestionar()` del panel (L496, L213) y `ConvivientesPadronService::puedeGestionar()` (L64, exige siempre `gestionarConvivencia` y `ciudadano.crear`). En la Historia Social, quien gestiona la unidad con `update` pero no cumple la regla del servicio no ve el botón del Padrón, sin que quede escrito si es lo querido.

- Reescribe las dos cabeceras con la regla vigente: Historia Social, `update`; ficha y alta, `gestionarConvivencia` (padrón D1, 10 dic 2026); plan, solo lectura.
- La decisión de gestión pasa a **un** método (p. ej. una ability `gestionarUnidadConvivencia` en `CiudadanoPolicy` que reciba la superficie, o un método del servicio), usado por el panel y por `ConvivientesPadronService`. **No cambies quién puede**: si unificar cambiaría un caso, deja ambas reglas, documenta el porqué en el comentario y abre una `DS-…`: «en la Historia Social, ¿el botón del Padrón exige además `gestionarConvivencia`?».
- Test `TF-PAD-33`: matriz de usuarios (con `update` sin `gestionarConvivencia`, al revés, ninguno) por superficie (historia, ficha, plan, alta) y por persona (protegida y no): el panel y el servicio dan el mismo resultado que el método único **[negativo: romper la regla en el método único hace fallar los dos usos]**. `TF-PAD-29` a `31` y `TF-PG-25` en verde.

**11.2 — Alta mínima de convivientes (hallazgo 3).** `ConvivientesPadronService::altaMinima()` (L234–L238) crea al conviviente con `Ciudadano::create()` por su cuenta: repite la regla de `AltaCiudadano::calcularNivelIdentificacion()` (L596) y pone `sexo` a `'D'` si el Padrón no lo da; y `existente()` (L212) usa un `0.85` fijo cuando el matching tiene umbrales configurables.

- Saca el cálculo del nivel de identificación a un método común (p. ej. `NormalizadorCiudadano::nivelIdentificacion(?string $documento, ?string $nombre, ?string $fechaNacimiento)`) y úsalo en `AltaCiudadano` y en `altaMinima()`. Los literales de nivel pasan a su enum o constante si existe; si no, no lo inventes.
- El `0.85` pasa a un umbral con nombre. **Qué umbral es decisión de Francisco**: `matching.umbral_bloqueo` o una clave propia `matching.umbral_conviviente_padron` en la configuración del sistema. Mientras no conteste, deja el valor 0.85 como **constante con nombre** (con su comentario) y abre la `DS-…`; no cambies el comportamiento.
- Test `TF-PAD-34`: `AltaCiudadano` y `altaMinima()` dan el mismo nivel para los mismos datos (con documento, con nombre y fecha, sin nada) **[negativo]**. `TF-PAD-24` a `27` en verde.

## Tarea 12 — Encuestas: auditoría de publicar y `catch` muerto (informe del 11 dic, hallazgos 1 y 4; gravedad baja)

**12.1 — La publicación se audita dentro de la transacción (hallazgo 1).** `Modules/Encuestas/app/Services/VersionService.php` `publicar()` (L81–L108) calcula `cambiosRespectoVigente()` (L91) **antes** de la transacción y llama a `AuditService::registrarEvento()` (L100) **después**: si el registro falla, la versión queda publicada sin su evento `publicar_encuesta`, y los códigos auditados pueden no ser los de la vigente que realmente se retiró. «Todo logado» y el punto único de auditoría son principios del proyecto.

- Mete `cambiosRespectoVigente()` y `registrarEvento()` en la **misma** `DB::transaction()` que retira la vigente y publica el borrador, con el bloqueo de la vigente ya tomado. (Aquí la auditoría es del **éxito**: va dentro. No la confundas con la verificación fallida de requisitos, que va fuera por `DS-2026-12-11-02`.)
- Test `TF-ENC-41` en `VersionesTest`: si `registrarEvento()` lanza una excepción, la versión sigue en borrador y la vigente sigue publicada **[negativo: falla con el código actual]**; los códigos de la auditoría son los de la vigente retirada.

**12.2 — `catch` de una excepción que no se lanza (hallazgo 4).** `app/Filament/Resources/EncuestaVersionResource.php` L126–L132 (`crearBorrador()`) envuelve `VersionService::crearBorrador()` en un `try/catch (DomainException)`, pero esa función solo autoriza y crea (`VersionService` L28–L45): el aviso de error nunca sale. Quita el `try/catch` y deja la llamada directa; si el `use DomainException` queda sin uso, también. Sin test nuevo: `VersionesTest` en verde.

## Tarea 13 — `generarAlguno` en la policy de consentimientos (informe del 12 dic, hallazgo 3; gravedad baja)

**Qué pasa hoy.** `GeneracionConsentimientoService::tiposDisponibles()` (L49) empieza con `if (! $usuario->can('consentimientos.generar')) return collect();`, con el literal del permiso, aunque `ConsentimientoPolicy` define `PERMISO_GENERAR` (L26) y es la que decide `generar`. Si la policy añade una condición (p. ej. el centro activo), la lista de tipos y el botón no coincidirán.

**Qué hacer.** Añade `generarAlguno(User $usuario): bool` a la policy (el permiso y lo que haga falta, **sin cambiar lo que decide hoy**) y úsala en `tiposDisponibles()` con `Gate::forUser($usuario)->allows('generarAlguno', Consentimiento::class)`. El servicio no nombra permisos. **Test** `TF-CON-59`: con y sin el permiso, `tiposDisponibles()` y la habilidad coinciden **[negativo: quitar el permiso vacía la lista]**. `PermisosTest` y `GeneracionTest` en verde.

## Tarea 14 — `RelacionesPersona`: sacar la tutela de entidad pública (informe del 12 dic, hallazgo 4; gravedad baja)

**Qué pasa hoy.** `Modules/Ciudadania/app/Http/Livewire/RelacionesPersona.php` tiene **647 líneas**: `6bab08f0` sumó unas 180 para la representación legal y la tutela de entidad pública, encima de las relaciones (tres formularios: relación, implicación funcional y tutela). Es el patrón de `FichaCiudadanoPage` y `PlanPage`; la tarjeta de consentimientos añadirá más interfaz en la ficha.

**Qué hacer.** Saca el formulario de tutela (`tutelaVigente()` L326; `abrirModalTutela`, `cerrarModalTutela`, `guardarTutela` y `cerrarTutela` L504–L550, y su parte de la vista) a un componente Livewire propio, `TutelaEntidadPublicaForm`, que reciba `ciudadanoId` (`#[Locked]`), **autorice por su cuenta** con la misma policy que hoy y emita un evento al guardar para que `RelacionesPersona` refresque. `RelacionesPersona` se queda con la lista y la edición de relaciones. **Sin cambios de comportamiento.** Test `TF-CON-60` (si los tests de representación usan otra serie, usa la suya y dilo): el formulario solo guarda con el permiso que exige hoy **aunque se llame directo** **[negativo]** y emite el evento. `PanelRelacionesTest` en verde.

## Qué NO hacer

- **No** reescribir el historial de git (tarea 1), ni ejecutar nada contra staging, ni escribir contraseñas nuevas en ningún sitio.
- **No cambiar quién puede ver o hacer qué.** Si un refactor cambiaría una autorización, `DS-…`.
- **No decidir** valores que nadie ha dado (el umbral del Padrón, los estados de `HistoriaSocial`, si una búsqueda enseña a una protegida): `DS-…`.
- **No crear enums** de estado para `HistoriaSocial` ni `AccesoProtegido`: constante y scope en el modelo.
- **No tocar** el doble número de los objetivos del CIAM, `TipoEscala` ni los bypass de ámbito que la tarea 3 deja anotados.
- **No añadir entradas a** `vida/phpstan-baseline/` ni regenerarlo. Pint y PHPStan del CI en verde.
- **No juntar tareas en un commit** ni tocar a la vez un módulo y lo compartido que usa.
- **No tocar** `CLAUDE.md` ni `docs/`: lo de `docs/` va como `PD-…`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Comprobaciones (no son tests PHPUnit)

- `CI-01`: cada commit solo toca los ficheros de su tarea y los de la raíz que le corresponden; ninguno toca `CLAUDE.md` ni `docs/`.
- `CI-02`: el historial de git **no se toca** (tarea 1). Lo que se comprueba es el árbol actual (aceptación de la tarea 1).
- `CI-03`: `rg -n "'en_seguimiento'" vida/Modules/Consentimientos` vacío tras la tarea 2.
- `CI-04`: `rg -n "Ciudadano::withoutGlobalScopes\(\)" vida/Modules/Atencion/app vida/Modules/Centro/app vida/Modules/Intervencion/app vida/Modules/Agenda/app/Services` vacío tras la tarea 3 (los usos que queden, anotados).
- `CI-05`: `git diff` sin líneas `+` nuevas en `vida/phpstan-baseline/`.
- `CI-06`: `gh run list --workflow quality.yml --limit 1` en `success` sobre el último commit de cada tarea, y el mismo SHA e id del run en SESSION y CHANGELOG. Si sale en rojo, no lo arregles a ciegas: copia los errores, para y abre una `DS-…`.
- `CI-07`: cada `DS-…` y `PD-…` abierta está en su fichero, con la pregunta literal y las opciones.

## Al terminar

Commits sugeridos (conventional commits; uno por paso):

- `fix(seguridad): contraseñas de la demo fuera de SESSION y del mundo de demo, con test que lo vigila` (1.1 a 1.3, tres commits)
- `refactor(consentimientos): historia vigente y persona sin ámbito en un solo sitio`
- `refactor(requisitos): VerificadorRequisitos::ejecutar y los siete servicios que lo usan`
- `fix(consentimientos): pendientes filtrados antes del límite`
- `fix(intervencion): domicilio y número de página del documento del plan`
- `refactor(requisitos): descripciones calculadas al verificar y componente sin consultas`
- `refactor(consentimientos): ConsentimientosPersona partida en tarjeta y dos modales`
- `test(arquitectura): SinLogicaEspecifica recorre el código`
- `perf(...)` (uno por punto de la tarea 9) y `refactor(intervencion): vistas de instrumentos sin lógica`
- `refactor(ciudadania): regla de gestión de la unidad y alta mínima del Padrón`, `fix(encuestas): publicar audita en la transacción`, `refactor(consentimientos): generarAlguno`, `refactor(ciudadania): TutelaEntidadPublicaForm`

**CHANGELOG-122026.md**, una entrada por tarea: qué se movió y adónde; en cada test, qué rompiste para el negativo; las `DS-…` y `PD-…` abiertas; el id del run en verde. En la tarea 1, **sin ninguna contraseña**.
**SESSION.md:** estado de cada tarea (hecha, o la `DS-…` que la bloquea), el run de «Calidad de código» (SHA e id) y, en «Siguiente paso propuesto», que **Francisco hará una recarga limpia de los datos**, tras la cual las contraseñas antiguas del historial dejan de servir.
**BACKLOG.md:** la entrada de §1.4 «Correcciones de los informes de calidad del 11 al 14 de diciembre» (ya subida con esta instrucción): al terminar, déjala en «hecho» con la fecha y los commits.

## Qué hallazgos de estos informes ya estaban resueltos

Ninguno del todo. Avance parcial comprobado sobre `master` en `9cf35358`:

- Informe del 12 dic, hallazgo 2: `81e3a31a` ya pasa el usuario del contexto en vez de `auth()->user()` en `x-requisitos::resultado` (la tarea 6 recoge lo que queda).
- Informe del 14 dic, hallazgo 1: `DemoCiamSeeder` (L107) ya lee `DEMO_CIAM_PASSWORD` o genera una aleatoria **solo para la cuenta nueva** (`psicologa.infantil.ciam`); las otras diez siguen con contraseña escrita (tarea 1).
- Después de `937a6139` el único commit en `master` es `9cf35358` (borrado de un PDF de referencia, de Francisco): no hay correcciones de Claude CLI posteriores a los informes.

## Apéndice — Entrada de `BACKLOG.md`

Ya está subida (§1.4 «Correcciones de los informes de calidad del 11 al 14 de diciembre»). No hay que añadir otra.
