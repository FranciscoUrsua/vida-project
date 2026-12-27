# Instrucciones CLI — Aplicación de las decisiones de sesión respondidas el 27 de diciembre: búsqueda sin tipo, purga del control de mundos, retirada de `horario_centro_tipo_slot` y `horarios_centro.modo_agenda`, umbral de convivientes del Padrón, protección especial, fichas de las áreas del encargo, objetivos generales de las prestaciones, etiquetas «Ayuntamiento» y «PISO», idioma por defecto, hueco sustituido y ámbitos de los CSS de Madrid

**Origen:** repaso de las decisiones de sesión pendientes. Francisco respondió el 27 dic 2026 (18:08–18:14, hora de Madrid) las 13 DS pendientes de `decisiones-sesion.md` y pidió «cuando tengamos todas preparas un doc de instrucciones para Claude».
**Fecha:** 2026-12-27. Escrito sobre `master` en `1edc4a9f`. Las líneas y los nombres de abajo son de ese commit; si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**.
**Estado:** listo para aplicar, salvo los puntos que cada bloque marca como parada.
**Destinatario:** Claude CLI. Si lo aplica Codex, rigen `AGENTS.md` y no `CLAUDE.md` (`AGENTS.md` §7).
**Quién aplica qué:** el CLI toca el código de aplicación (`vida/app`, `vida/Modules`, vistas, seeders, migraciones, `vida/database/municipios/`, `vida/routes/console.php`, `vida/config/`, `vida/.env.example`), los tests y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `AGENTS.md`, `CLAUDE.md` ni `docs/`: el cambio de documentación va como `PD-…` en `propuestas-docs.md`, y las dudas como `DS-…` en `decisiones-sesion.md`.
**Orden:** de menor riesgo y más rápido a mayor entidad. Bloques 1 a 9; los bloques 8 (hueco sustituido) y 9 (ámbitos de los CSS) son encargos aparte y pueden quedar para después de los demás. Un commit por bloque, salvo el bloque 6 (un commit por decisión) y el bloque 7 (uno por retirada).

Lee primero:

- `AGENTS.md` §1.1 (fuentes protegidas), §1.2 (commit y push; auditoría de dependencias de terceros), §2 (idioma y comentarios), §5 (Pint, PHPStan nivel 6 y tests: PostgreSQL `vida_testing`, máximo 15 ficheros por ejecución local) y §6 (un commit por tarea, `git add` fichero a fichero).
- `decisiones-sesion.md`: las 13 entradas anotadas el 27 dic 2026. Las respuestas literales de allí mandan sobre cualquier resumen de este documento.
- `docs/decisiones-tecnicas.md` §3.2 (comentarios y PHPDoc útiles).

## Decisiones ya satisfechas, sin cambios de código

Comprobado en `1edc4a9f`. No hay nada que implementar; quedan anotadas como `aplicada` en `decisiones-sesion.md`.

- **DS-2026-12-14-07** — «Opción (a) Sí, como hoy: el botón del Padrón en Historia Social exige las dos reglas (update + create y gestionarConvivencia).» Ya es así: `CiudadanoPolicy::gestionarUnidadConvivencia()` con la superficie `padron` exige `create` y `gestionarConvivencia`; `UnidadConvivenciaPanel::puedeConsultarPadron()` exige además `puedeGestionar` del panel, que en la superficie `historia` es `update`; `consultarConvivientesPadron()` lo vuelve a comprobar con `abort_unless`. TF-PAD-33 (`Modules/Ciudadania/tests/Feature/Padron/ReglaGestionUnidadTest.php`) lo cubre.
- **DS-2026-12-14-10** — «Opción (a) No completar nunca; quien lo necesite, a mano en el backoffice.» Ya es así: `PrestacionesSeeder::cargar()` y `App\Services\Municipios\Carga\Modulos\CargaPrestaciones` saltan las prestaciones que ya existen (incluidas las dadas de baja) y solo enlazan tipos de centro al crear una prestación nueva.

## Paso 0 — Comprobar antes de tocar nada

```
git status --short --branch
git pull --ff-only origin master
gh run list --workflow quality.yml --limit 1
gh run list --workflow nightly-tests.yml --limit 1
```

Comprueba que el código sigue como se describe en cada bloque. Numeración de tests propuesta, libre en `1edc4a9f`: `TF-LH1-16` a `TF-LH1-23` (el último usado es `TF-LH1-15`), `TF-PAD-35` (último `TF-PAD-34`), `TF-BLQ-73` y `TF-BLQ-74` (último `TF-BLQ-72`), `TF-MUN-28` a `TF-MUN-30` (último `TF-MUN-27`) y `TF-ASG-35` (último `TF-ASG-34`). Compruébalo con `git grep -nE 'TF-(LH1-(1[6-9]|2[0-3])|PAD-35|BLQ-7[34]|MUN-(28|29|30)|ASG-35)'`; si alguno está ocupado, toma el siguiente libre y dilo en el CHANGELOG.

## Bloque 1 — Idioma por defecto `es` (DS-2026-12-15-03)

**Respuesta:** «Opción (B) Cambiar idioma por defecto a es (sin riesgo para los datos) y mantener la zona horaria en UTC.»

**Hoy.** `vida/config/app.php`: `'timezone' => 'UTC'` (línea 68), `'locale' => env('APP_LOCALE', 'en')` (línea 81) y `'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en')` (línea 83). `vida/.env.example`: `APP_LOCALE=en` y `APP_FALLBACK_LOCALE=en`. Existen `vida/lang/es/` y `vida/lang/es.json`. La nocturna ya fija `APP_LOCALE: es` (`.github/workflows/nightly-tests.yml`), y `docs/puesta-en-produccion.md` pide `es`.

**Qué hacer.**

1. Cambia el valor por defecto de `locale` y de `fallback_locale` a `'es'` en `config/app.php`, y `APP_LOCALE=es` y `APP_FALLBACK_LOCALE=es` en `.env.example`.
2. **No** toques `'timezone' => 'UTC'` ni añadas `APP_TIMEZONE`.
3. Ejecuta la regresión con el idioma por defecto nuevo (sin `APP_LOCALE` en el entorno) y corrige solo lo que dependa del idioma por un motivo real; si un test afirma un texto en inglés, revísalo antes de cambiarlo.

**Aviso.** Una instalación cuyo `.env` tenga `APP_LOCALE=en` sigue en inglés: el cambio del valor por defecto solo actúa si la variable no está definida. No cambies ficheros `.env` de ningún entorno; dilo en el cierre para que Francisco lo revise en staging.

## Bloque 2 — Umbral propio de convivientes del Padrón (DS-2026-12-14-08)

**Respuesta:** «Opción (b) Crear clave propia matching.umbral_conviviente_padron en configuración del sistema con 0.85 por defecto.»

**Hoy.** `Modules/Ciudadania/app/Services/Padron/ConvivientesPadronService.php`: `private const UMBRAL_CONVIVIENTE_PADRON = 0.85;` (línea 43), usado en `existente()` (línea 219). El comentario de las líneas 39–41 dice que la decisión está pendiente. `MotorMatching` lee `matching.umbral_minimo` (0.60) y `matching.umbral_bloqueo` (0.90) con `configuracion_sistema($clave, $default)` (`app/helpers.php`), que devuelve el valor por defecto si la clave no existe.

**Qué hacer.**

1. En `existente()`, lee `(float) configuracion_sistema('matching.umbral_conviviente_padron', 0.85)` y quita la constante. Sin valor guardado, la conducta es la de hoy.
2. Actualiza el comentario para que diga la decisión (DS-2026-12-14-08), sin repetir la historia.
3. No hace falta migración ni seeder: como `matching.umbral_bloqueo`, la clave no se crea y vale el valor por defecto mientras nadie la guarde. No cambies `matching.umbral_bloqueo`.

**Test.** `TF-PAD-35`: con la clave guardada en otro valor, un conviviente sin documento se asocia o no según ese valor; sin la clave, se mantiene el corte en 0.85.

## Bloque 3 — Aviso no bloqueante en la búsqueda por documento (DS-2026-12-26-02)

**Respuesta:** «Sí, confirmo mantener la búsqueda genérica exacta sin bloquearla y mostrar el aviso no bloqueante si parece DNI/NIE inválido, sin selector de tipo ni revelar protegidas.»

**Hoy.** `Modules/Intervencion/app/Http/Livewire/BuscarCiudadanoPage.php`: el selector `campoBusqueda` tiene `nombre`, `alias`, `doc` («DNI / NIE / Pasaporte») y `hsu`. `buscar()` (líneas 78–110) llama a `buscarPorIdentificador()` (líneas 181–195), que busca por `valor_hash` exacto de cualquier identificador. `App\Rules\DocumentoFiscalEspanol` y `App\Support\IdentificadorFiscalEspanol::esValido()` ya comprueban formato y letra de control del DNI/NIF y del NIE (LHF-04).

**Qué hacer.**

1. La búsqueda por `doc` sigue igual: coincidencia exacta por hash, sin bloquear nada y sin añadir selector de tipo de documento.
2. Si `campoBusqueda === 'doc'` y el término **parece** un DNI/NIE español pero no es válido, muestra un aviso no bloqueante junto al campo. «Parece»: el término canonizado (`IdentificadorFiscalEspanol::canonico()`) tiene forma de DNI (8 cifras, con o sin letra final) o de NIE (X, Y o Z y 7 cifras, con o sin letra final). «No válido»: `IdentificadorFiscalEspanol::esValido()` devuelve falso (falta la letra, formato incorrecto o letra de control errónea). Un pasaporte u otro identificador que no tenga esa forma no muestra aviso.
3. El aviso depende solo del texto escrito, nunca de los resultados: se muestra igual haya o no coincidencias, y sean o no personas protegidas. No cambia qué resultados se ven ni cómo se enmascaran.
4. Texto del aviso en español, neutro, por ejemplo: «Revisa el número: si es un DNI o NIE, el formato o la letra de control no son válidos. La búsqueda se ha hecho igualmente.»

**Tests** (en `Modules/Intervencion/tests/Feature/Livewire/BuscarCiudadanoPageTest.php`):

- `TF-LH1-16`: DNI con letra errónea y NIE sin letra: aparece el aviso y la búsqueda se ejecuta (`buscado` verdadero) con el mismo resultado que antes.
- `TF-LH1-17`: DNI y NIE válidos, y un pasaporte: sin aviso. Con una persona protegida que coincide, el aviso no cambia lo que se muestra de ella. [negativo]

## Bloque 4 — Purga semanal del control de mundos y resultados antiguos (DS-2026-12-26-03)

**Respuesta:** «(1) Programada semanal con --aplicar fuera de producción; (2) usar fecha + 90 días para los resultados antiguos sin fin.»

**Hoy.** `App\Console\Commands\MundosPurgarControlCommand` (`vida:mundos:purgar-control {--aplicar}`) falla en producción y, sin `--aplicar`, solo previsualiza. `App\Services\Mundos\RetencionControlMundos`: solicitudes terminadas 30 días (`DIAS_SOLICITUDES`), resultados 90 (`DIAS_RESULTADOS`); `vencido()` (líneas 103–113) exige estado `completada` o `fallida` (`ESTADOS_PURGABLES`) y un `fin` de texto; sin `fin` se conserva. `RegistroOperaciones::guardar()` anota `fin` en los estados finales desde LHF-10. Los resultados llevan `fecha` (`GestorInstantaneas`, líneas 87 y 291). En `routes/console.php`, `vida:mundos:procesar` se programa dentro de `if (! app()->isProduction())`.

**Qué hacer.**

1. En `routes/console.php`, dentro del mismo `if (! app()->isProduction())`, programa `vida:mundos:purgar-control --aplicar` una vez por semana, con `withoutOverlapping()` y un nombre propio (por ejemplo `mundos:purgar-control`). Elige día y hora que no coincidan con las tareas ya programadas y dilo en el CHANGELOG.
2. En `vencido()`, solo para **resultados** con estado purgable y sin `fin`: usa `fecha` más `DIAS_RESULTADOS` (90) días. Si `fecha` falta o no se puede leer, se conserva. Las solicitudes sin `fin` siguen conservándose.
3. No cambies la exclusión, el candado, la protección del resultado de una solicitud sin terminar, ni el trato de ilegibles y enlaces.
4. Actualiza el comentario de cabecera del comando y del servicio, que dicen que la purga no está programada y que los resultados sin `fin` se conservan siempre.

**Aviso.** `RegistroOperaciones::ESTADOS_FINALES` incluye también `recuperada` y `rechazada`, pero la purga solo borra `completada` y `fallida`. Esta decisión no cambia esa lista: no la amplíes.

**Tests** (`tests/Feature/Sistema/RetencionControlMundosTest.php`):

- `TF-LH1-18`: resultado antiguo sin `fin` con `fecha` de hace más de 90 días sale con `--aplicar`; uno con `fecha` de hace menos de 90 días, o sin `fecha` legible, se conserva. Ajusta TF-LH1-10, que hoy afirma que los resultados sin `fin` se conservan aunque sean de 2020.
- `TF-LH1-19`: fuera de producción, el planificador tiene la purga semanal con `--aplicar`; en producción, no. Ajusta TF-LH1-15, que hoy afirma que no se programa.

## Bloque 5 — Casos límite al retirar la protección especial (DS-2026-12-17-01)

**Respuesta:** «Caso (a) opción 2 (supervisión adscrita al centro activo de quien la marcó); caso (b) opción 2 (tomar como centro del plan antiguo el de la historia).»

**Hoy.** `app/Policies/CiudadanoPolicy.php`, `desmarcarProtegida()` (líneas 133–160):

- Caso (a): si la marca no tiene centro (`$marca?->centro === null`), `$dirige = $this->dirigeElCentroDe($usuario, $ciudadano)` (líneas 381–387), que mira la supervisión adscrita al centro de la historia. Si no hay historia o la historia no tiene centro, nadie la retira.
- Quien marcó solo la retira si `$centro !== null`, con `$centro = $marca->centro ?? historia?->centro`.
- Caso (b): `actuaEnElUltimoPlanDelCentro()` (líneas 167–182) busca el plan más reciente con `where('centro_id', $centro->id)`; un plan antiguo con `centro_id` nulo nunca cuenta.

**Qué hacer.**

1. **Caso (a), opción 2.** Cuando la marca no tiene centro **y** la persona no tiene historia o su historia no tiene centro, la retira la supervisión adscrita al centro activo de quien la marcó: `$centros->supervisa($usuario, $centroDelMarcador) && $centros->adscritoA($usuario, $centroDelMarcador)`, el mismo criterio que hoy. Si la marca no tiene centro pero la historia sí, no cambia nada.
2. **Caso (b), opción 2.** En `actuaEnElUltimoPlanDelCentro()`, un plan con `centro_id` nulo cuenta como del centro de su historia (el mismo criterio con que `2026_11_14_100003` rellenó `centro_id` desde la historia). No escribas `centro_id` en los planes: solo cambia la comparación. Sigue contando solo el plan más reciente.
3. No cambies la vía de quien marcó fuera de estos casos, ni el historial de marcas.

**Aviso (parada posible).** «Centro activo de quien la marcó» no está guardado en la marca. `CentroDeUsuario::centroActivo()` depende de la sesión y del horario de hoy de **quien pregunta**, así que no sirve para saber el centro de otra persona. `CentroDeUsuario::centros($marcador)` da los centros activos con adscripción vigente del marcador. Si quien marcó tiene exactamente un centro ahí, es ese. Si tiene varios o ninguno, no elijas por tu cuenta: implementa solo el caso de un único centro, deja el resto como está y abre una `DS-…` preguntando qué centro cuenta. Si quien marcó ya no existe (`usuario_id` nulo), nadie nuevo la retira por esta vía.

**Tests** (`Modules/Ciudadania/tests/Feature/Bloqueantes/ProteccionPersonaTest.php`):

- `TF-BLQ-73`: marca sin centro de persona sin historia (o con historia sin centro); la supervisión adscrita al único centro activo de quien marcó la retira; otra supervisión no. [negativo]
- `TF-BLQ-74`: plan antiguo sin `centro_id` cuyo centro de historia es el de la marca cuenta como plan más reciente de ese centro para quien marcó; si hay un plan posterior en ese centro, manda el posterior.

## Bloque 6 — Separación de Madrid: fichas generales, objetivos de la Guía y etiquetas configurables (DS-2026-12-14-11, DS-2026-12-15-01, DS-2026-12-15-02)

Tres commits, uno por decisión.

### 6.1 — Las tres fichas de las áreas del encargo son generales (DS-2026-12-14-11)

**Respuesta:** «Opción (a) Generales: DatosInicialesSeeder crea las tres fichas.»

**Hoy.** `Modules/Intervencion/database/seeders/AreasEncargoSeeder.php` enlaza por nombre «Situación de vivienda» y «Situación económica» (jurídica) y «Valoración social libre» (formativa), y avisa de cada una que falta. Lo llaman `DatosInicialesSeeder` y la migración `Modules/Intervencion/database/migrations/2026_11_25_300001_create_areas_encargo_tables.php`. Esas fichas solo las crea `IntervencionFichaSeeder` (con `updateOrCreate`), que hoy solo usa `IntervencionSeeder` en un test. El paquete del CIAM reutiliza «Situación de vivienda» por nombre (`database/municipios/madrid/servicios/ciam/fichas.yaml`, `reutiliza`).

**Qué hacer.**

1. `DatosInicialesSeeder` crea las tres fichas si faltan, **antes** de llamar a `AreasEncargoSeeder`, para que las áreas las enlacen. Solo crea lo que falta (`firstOrCreate` por nombre): no sobrescribe una ficha cambiada en el backoffice, a diferencia del `updateOrCreate` de `IntervencionFichaSeeder`. Reutiliza la definición de `IntervencionFichaSeeder` (descripción, esquema, uso) sin duplicarla si puedes hacerlo sin cambiar su conducta.
2. En una instalación ya migrada, la migración de las áreas ya pasó antes de que existieran las fichas. Como `AreasEncargoSeeder` es idempotente y añade enlaces sin quitar los configurados, volver a lanzar `DatosInicialesSeeder` tras la actualización enlaza las fichas. No crees una migración de datos sin preguntar; dilo en el cierre.
3. Mantén el aviso de `AreasEncargoSeeder` para cuando falte una ficha.

**Test.** `TF-MUN-28`: tras `DatosInicialesSeeder`, existen las tres fichas y las áreas jurídica y formativa las tienen enlazadas; relanzarlo no duplica ni pisa cambios. Ajusta TF-MUN-05 solo si su preparación cambia.

### 6.2 — Objetivos generales de la Guía en el paquete de Madrid (DS-2026-12-15-01)

**Respuesta:** «Opción (A) Las de la Guía, al paquete de Madrid: el paquete carga sus etiquetas y el seeder general no crea el grupo (o lo deja para cada municipio).»

**Hoy.** `Modules/Prestaciones/database/Seeders/CatalogosSistemaSeeder.php` crea `prestacion.objetivo_general` con 8 claves y etiquetas propias (líneas 19–28). `GuiaPrestaciones::leer()` solo lee `prestaciones/categorias.csv` y `prestaciones/prestaciones.csv`. `CargaPrestaciones` carga las categorías con el criterio de solo crear. Las etiquetas de la Guía están en `docs/referencia/prestaciones-guia-2026.json`, clave `objetivos` (`01`..`08`). `PrestacionSeederTest::el_seeder_de_catalogos_carga_los_ocho_objetivos_generales()` comprueba que hay 8.

**Qué hacer.**

1. Añade al paquete de Madrid `database/municipios/madrid/prestaciones/objetivos_generales.csv` (`clave,etiqueta`) con las 8 etiquetas **copiadas literalmente** de `objetivos` de `docs/referencia/prestaciones-guia-2026.json`. No las reescribas.
2. `CargaPrestaciones` carga ese grupo como las categorías: solo crea lo que falta, y lista como «distinto del paquete» lo existente con otra etiqueta.
3. `CatalogosSistemaSeeder` deja de crear `prestacion.objetivo_general`.
4. Ajusta el test del seeder de catálogos y añade `TF-MUN-29`: tras `vida:municipio:cargar madrid` en una base con `DatosInicialesSeeder`, el grupo tiene las 8 etiquetas de la Guía.

**Aviso.** El cargador solo crea (DS-2026-12-14-15). En una instalación que ya tenga las etiquetas del seeder antiguo (staging), cargar el paquete **no** las cambia: saldrán como «distinto del paquete» y habrá que cambiarlas a mano o con la recarga limpia. No escribas una migración que las sustituya; dilo en el cierre.

### 6.3 — Etiquetas «Ayuntamiento» y «PISO» desde la configuración (DS-2026-12-15-02)

**Respuesta:** «Opción (B) Desde la configuración: «Compromisos de {entidad}» con nombre_organizacion y «{tipo de plan} firmado» con el nombre del plan principal (en Madrid sigue siendo PISO).»

**Hoy.**

- «Compromisos del Ayuntamiento», «Nueva actuación del Ayuntamiento» y «Editar actuación del Ayuntamiento»: `Modules/Intervencion/resources/views/livewire/plan/actuaciones-ayuntamiento.blade.php` (líneas 9, 66 y 114).
- Índice lateral del plan, «Ayuntamiento»: `Modules/Intervencion/resources/views/livewire/plan-page.blade.php` (línea 446).
- PDF del plan, «Del Ayuntamiento»: `Modules/Intervencion/resources/views/pdf/plan.blade.php` (línea 301).
- Mensaje «Las actuaciones del Ayuntamiento deben estar vinculadas a una prestación del catálogo.»: `Modules/Intervencion/app/Models/PlanActuacionAyuntamiento.php` (línea 59).
- Auditoría, «un compromiso del Ayuntamiento en el plan» y «el PISO firmado»: `lang/es/auditoria.php` (líneas 113 y 107).
- «PISO firmado»: `Modules/Documentos/resources/views/livewire/piso-firmado-upload.blade.php` (líneas 8, 13, 25, 35, 51 y 59), mensajes de `Modules/Documentos/app/Http/Livewire/PisoFirmadoUpload.php` (líneas 101 y 121) y título del documento en `Modules/Documentos/app/Services/PisoFirmadoService.php` (línea 89).
- `nombre_organizacion` se lee con `Modules\Organizacion\Services\IdentidadMunicipio::entidad()`, que devuelve `''` si no tiene valor. El tipo de plan principal es `TipoPlan::principal()` (`es_principal`), con `nombre`.

**Qué hacer.**

1. «Compromisos del Ayuntamiento» pasa a «Compromisos de {entidad}», con `IdentidadMunicipio::entidad()`. Aplica el mismo criterio a las demás etiquetas visibles de esa sección (títulos de los modales, índice lateral, columna del PDF, mensaje de validación y texto de auditoría), sustituyendo «Ayuntamiento» por la entidad. Si `nombre_organizacion` está vacío, usa un texto neutro («Compromisos de la entidad») y dilo en el CHANGELOG.
2. No renombres tablas, modelos, columnas, códigos documentales ni claves internas (`plan_actuaciones_ayuntamiento`, `PlanActuacionAyuntamiento`, `piso_firmados`, `piso_firmado`).
3. Los comentarios de código que dicen «PISO» o «Ayuntamiento» no son etiquetas visibles: no los cambies en este bloque.

**Aviso (contradicción: parar la parte de «PISO»).** La respuesta dice que en Madrid el plan principal «sigue siendo PISO», pero en el paquete de Madrid el tipo principal (`asp_general`) se llama «Plan de Intervención Social (ASP)» (`database/municipios/madrid/intervencion/tipos_plan.yaml`), y `tipos_plan` no tiene nombre corto ni sigla. Con «{nombre del tipo de plan} firmado» Madrid mostraría «Plan de Intervención Social (ASP) firmado», no «PISO firmado». **No cambies los textos de «PISO firmado»** y abre una `DS-…` con este dato para que Francisco diga qué nombre usar. Haz la parte de «Ayuntamiento».

**Test.** `TF-MUN-30`: con `nombre_organizacion` = «Ayuntamiento de Madrid», la sección dice «Compromisos del Ayuntamiento de Madrid»; con otro valor, ese valor; vacío, el texto neutro.

## Bloque 7 — Publicar las migraciones que retiran `horario_centro_tipo_slot` y `horarios_centro.modo_agenda` (DS-2026-12-26-04)

**Respuesta:** «Sí, confirmo los tres puntos (staging sin usarlas, copias del 3 y 9 dic consolidadas y punto recuperable) y autorizo publicar las dos migraciones de retirada.»

**Hoy.** No hay todavía migraciones de retirada. `horario_centro_tipo_slot` solo aparece en las relaciones sin consumidores `HorarioCentro::tiposSlot()` y `TipoSlot::horariosCentro()`, y en su migración original `Modules/Agenda/database/migrations/2026_09_30_110001_create_horario_centro_tipo_slot_table.php`. `horarios_centro.modo_agenda` aparece en el cast y el `@property` de `HorarioCentro`, en `HorarioCentroFactory` (definición y estados `basico()` y `avanzado()`), en `AgendaSeeder` y en fixtures de tests de Agenda. Las copias de datos fueron `2026_12_03_500001` y `2026_12_09_100001`.

**Qué hacer.** Cada retirada en su commit, como dice la DS:

1. **LHF-05:** migración nueva que borra `horario_centro_tipo_slot`, con `down()` que recrea la estructura (sin datos); retira las dos relaciones y el comentario de `HorarioCentroTest` que la mencione.
2. **LHF-06:** migración nueva que borra `horarios_centro.modo_agenda`, con `down()` que recrea la columna (sin datos); retira el cast y el `@property`, el `modo_agenda` de la factoría y sus estados si solo servían para esa columna, el de `AgendaSeeder` y los fixtures de tests que la rellenan. Comprueba antes que los estados `basico()`/`avanzado()` no se usan para otra cosa.
3. Las migraciones originales no se tocan. No ejecutes nada contra staging.

**Tests.** `TF-LH1-20`: tras migrar, la tabla y la columna no existen, y `down()` las recrea. El resto de la regresión de Agenda en verde.

## Bloque 8 — Hueco sustituido al liberar la última cita (DS-2026-12-26-05)

**Respuesta:** «Opción (a) Hueco sustituido, solo para días posteriores a hoy (excluyendo el día en curso).»

**Hoy.** `citas.slot_id` es único y con `cascadeOnDelete` (`2026_04_07_100008_create_citas_table.php`). `AjusteCuadranteService::aplicarDia()` (líneas 191–233) no toca un hueco con cita (`$s->cita !== null`), aunque la cita esté cancelada o reprogramada. `Cita::cancelar()` (líneas 314–331) deja el hueco `disponible` (o `no_ocupado` si ya empezó) y la cita conserva `slot_id`. `CitacionService::reprogramar()` (línea 199) libera el hueco con `liberarSlot()`. `CitacionService::cancelar()` llama a `Cita::cancelar()`. `slots.estado` es `string`. `AjusteCuadranteService` ya aplica «desde mañana» con `Carbon::tomorrow()`.

**Qué hacer.**

1. Estado nuevo de hueco, por ejemplo `sustituido_ajuste` en `EstadoSlot`. No hace falta cambiar el tipo de la columna.
2. Al liberar la última cita confirmada que impedía un ajuste, en la misma transacción: el hueco con la cita histórica **no se borra**; pasa al estado nuevo, y se insertan en su intervalo los huecos del ajuste como haría `aplicarDia()`. La cita histórica conserva su `slot_id`, su hora y su profesional.
3. Se dispara desde `Cita::cancelar()` y `CitacionService::reprogramar()`, solo para ese profesional y día, solo si el día es posterior a hoy (mismo criterio que `Carbon::tomorrow()`) y solo en cuadrantes publicados con un ajuste vigente que ese día no se aplicó.
4. La disponibilidad, la citación y la comprobación de solapes ignoran los huecos sustituidos: no se ofrecen, no se pueden citar y no cuentan como ocupación. Revisa las consultas que filtran por `estado` y las que recorren los huecos de un día (`DisponibilidadService`, `CitacionService`, `RegeneracionRejillaService`, `SlotMaterializadorService`, `BloqueoAgendaEventoService`, `GestionAusenciaService`, `SlotExpirationJob` y las agendas).
5. Idempotente: repetir la operación no duplica huecos. Regenerar o retirar el ajuste trata los huecos sustituidos sin borrar citas históricas.
6. No cambies el esquema de `citas`.

**Aviso.** Hay cancelaciones que no pasan por `Cita::cancelar()`: `GestionAusenciaService::procesarAusencia()` y `ExcepcionProfesionalObserver`. La respuesta nombra la vía (a) con `Cita::cancelar()` y `CitacionService::reprogramar()`. No amplíes a esas otras vías; si ves que dejan el ajuste sin aplicar en un día futuro, anótalo en el cierre.

**Tests** (`Modules/Agenda/tests/Feature/Bloqueantes/AjustesCuadranteTest.php`):

- `TF-LH1-21`: ajuste no aplicado por una cita confirmada; al cancelarla en un día futuro, el hueco queda sustituido, aparecen los huecos del ajuste y la cita cancelada conserva su hueco, hora y profesional.
- `TF-LH1-22`: lo mismo al reprogramar; el día en curso no cambia; repetir no duplica. [negativo]
- `TF-LH1-23`: un hueco sustituido no se ofrece ni se puede citar, y no cuenta como solape. Concurrencia: dos liberaciones a la vez no duplican huecos.

## Bloque 9 — Ámbitos de los CSS de Madrid y asignación por domicilio en el mundo (DS-2026-12-26-06)

**Respuesta:** «Apruebo los criterios (1)-(5), incluidos (3) y (4); buscar la fuente oficial de zonas de influencia de los CSS en datos.madrid.es / Ayuntamiento de Madrid.»

**Hoy.** `ambitos_territoriales` (`2026_05_13_100002`) admite `ciudad_completa`, `demarcacion_oficial`, `barrios`, `secciones_censales` y `poligono_gis`. El paquete `database/municipios/madrid/` trae `territorio/distritos.csv`, `barrios.csv` y `secciones_censales.csv`, y centros con el barrio y distrito de su dirección, pero ningún ámbito. Ni `ValidadorPaquete` ni los módulos de carga tratan ámbitos. `AsignacionCentroService::asignarPorDireccion()` ya devuelve la asignación vigente si la persona tiene centro. `DemoCiamGuionSeeder::luciaAsignadaAlCss()` asigna a Lucía a mano.

**Qué hacer, en este orden.**

1. **Antes de generar ningún dato**, comprueba si existe una fuente oficial que asigne barrios o secciones censales a cada CSS: en `docs/referencia/madrid/` (fuentes, centros, README) o en `datos.madrid.es` / Ayuntamiento de Madrid. En `1edc4a9f`, `docs/referencia/madrid/fuentes/209094-0-centros-servicios-sociales.csv` trae el barrio y el distrito de la **dirección** de cada CSS, que no es su zona de influencia; los «ámbitos de actuación» que aparecen en `centros.yaml` son de los centros ASPA, no de los CSS. Una búsqueda del 27 dic 2026 no encontró en `datos.madrid.es` un conjunto que relacione barrios o secciones con cada CSS.
2. **Si no hay una fuente oficial verificable, para este bloque**: no generes ámbitos, no los deduzcas del barrio de la dirección del centro ni del distrito, y abre una `DS-…` que diga dónde has buscado. Se mantiene `luciaAsignadaAlCss()` (criterio 5).
3. Si hay fuente oficial verificable, aplica los criterios aprobados, guardando la fuente (nombre, URL, fecha de consulta y licencia) junto a los datos:
   - (1) el paquete de Madrid declara los ámbitos de los CSS desde esa fuente;
   - (2) `vida:municipio:validar` exige que no se solapen y `vida:municipio:cargar` los carga de forma idempotente y solo creando;
   - (3) el mundo geocodifica sus domicilios con el callejero del paquete y deja actuar a `AsignacionCentroService`; sin cobertura o con ambigüedad, la persona queda en la bandeja de asignaciones pendientes y el mundo no falla;
   - (4) una recarga no reasigna a nadie que ya tenga centro, tampoco si lo cambió un profesional;
   - (5) `luciaAsignadaAlCss()` solo se retira cuando la asignación por domicilio funcione con los ámbitos cargados.

**Tests** (solo si hay fuente): `TF-ASG-35` y siguientes: validación de solapes, carga idempotente, mundo sin cobertura que no falla y recarga que no reasigna.

## Reglas

1. **Un commit por bloque** (`AGENTS.md` §6); el bloque 6, un commit por decisión, y el bloque 7, uno por retirada. Conventional Commits.
2. **Sin cambio de conducta** salvo lo que pide cada decisión.
3. **Tests:** Dado/Cuando/Entonces, con el negativo comprobado donde se indica.
4. **Tests locales:** solo PostgreSQL `vida_testing`; máximo 15 ficheros por ejecución. Pint `--test` y PHPStan nivel 6 en verde. No se añaden entradas a `vida/phpstan-baseline/`.
5. **Nada se ejecuta contra staging.**
6. **Datos de Madrid:** nunca inventar centros, ámbitos, códigos ni direcciones; cada dato con su fuente oficial.
7. Una vulnerabilidad preexistente en una dependencia de terceros ajena a este encargo no bloquea el commit ni el push (`AGENTS.md` §1.2 y §5); infórmala en el cierre.

## Documentación y registro (último commit)

- **`CHANGELOG-122026.md`:** una entrada por bloque, con los commits y los tests.
- **`SESSION.md`:** estado de estos bloques.
- **`BACKLOG.md`:** la entrada de §1.4 «Aplicación de las decisiones de sesión respondidas el 27 de diciembre»; las entradas de §1.3 y §3.1 que remiten a estas DS, actualizadas al cerrar cada bloque.
- **`decisiones-sesion.md`:** pasa cada DS aplicada a `aplicada`, con el commit en «Dónde se aplicó». Las `DS-…` que abras.
- **`propuestas-docs.md`:** una `PD-…` por cada cambio que afecte a `docs/` (por ejemplo `docs/modulo-ciudadania.md`, que cita DS-2026-12-14-07 y 08 como pendientes).

## Qué NO hacer

- **No** cambiar nada por DS-2026-12-14-07 ni DS-2026-12-14-10.
- **No** bloquear la búsqueda por documento ni añadir selector de tipo de documento.
- **No** tocar `'timezone' => 'UTC'`.
- **No** cambiar los textos de «PISO firmado» hasta que se resuelva la DS del aviso del bloque 6.3.
- **No** sustituir con una migración las etiquetas antiguas de `prestacion.objetivo_general` en instalaciones existentes.
- **No** cambiar el esquema de `citas` ni borrar huecos con citas históricas.
- **No** generar ámbitos de los CSS sin fuente oficial verificable.
- **No tocar** `AGENTS.md`, `CLAUDE.md` ni `docs/`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Criterios de cierre

- Pint `--test` y PHPStan nivel 6 en verde, sin entradas nuevas en el baseline.
- Los tests nuevos y la regresión de cada bloque en verde. El run de «Calidad de código» del último commit, en verde.
- Cada DS aplicada, marcada `aplicada` en `decisiones-sesion.md` con su commit.
- Las paradas (PISO, centro activo del marcador con varios centros, fuente de los ámbitos), si se dan, con su `DS-…` abierta y listada en el cierre.
- `CHANGELOG-122026.md`, `SESSION.md` y `BACKLOG.md` al día.
