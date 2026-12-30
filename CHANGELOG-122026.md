# CHANGELOG — VIDA 360 — Diciembre 2026

## 2026-12-31 — Cargo en el detalle de auditoría de accesos

- El drawer muestra el cargo del profesional entre su nombre y el centro, cuando el dato está disponible; carga la relación con el profesional para el detalle.
- Documentación: PD-2026-12-31-01 para el Manual de usuario.
- Validaciones: `npm run build`, `php artisan ui:auditar` y Pint pasan. `AuditoriaAccesosTest` no pudo conectar con PostgreSQL `vida_testing` en `127.0.0.1:5432`.

> Entradas de diciembre 2026. Para meses anteriores, ver `CHANGELOG-112026.md`.

## 2026-12-30 — Valores restringidos de los catálogos (informe del 30 dic, tarea 1; `dab4c1cb`)

- **Catálogo:** `CatalogoSistema` ya no nombra a apátridas y refugiados. Un valor con `atributos.restringido` (el motivo como valor) queda fuera de `deGrupo()` y `opcionesParaSelect()` por defecto; `incluyendoRestringidos()` lo vuelve a incluir, todos o por motivo. `etiquetaDe()` no filtra. `XXA`, `XXB` y `XXC` llevan el motivo `sin_nacionalidad`.
- **Campos de ficha:** `admite_restringidos` (lista de motivos) sustituye a `admite_sin_nacionalidad`. En Tipos de ficha, el interruptor «Admite apátridas y refugiados» pasa a ser una lista de casillas, «Valores restringidos que admite», con las etiquetas que da el catálogo. Los motivos de cada grupo se consultan una vez por petición (`tieneRestringidos()`, `motivosRestringidos()`).
- **Migración `2026_12_30_100003`:** renombra la marca en `comun.pais` y la opción en `tipo_fichas.schema` (el encargo decía `tipos_ficha`, DS-2026-12-30-02) y en `fichas.schema_snapshot` (DS-2026-12-30-03), porque las fichas se corrigen con su copia. `false` pasa a lista vacía. No toca `datos` ni nada más, y `down()` lo deshace.
- **Consumidores de `deGrupo()`:** `ActividadPage`, `DirectorioPage` y `FichaPage` (grupos `comunitaria.*`) y `FormularioEventoComunitario` (`tipo_evento_agenda`) se quedan con la exclusión: son listas para elegir y sus grupos no tienen restringidos. `opcionesParaSelect()` y `opcionesParaSelectConPrefijo()`, igual. `elegiblesEnCampo()` incluye los motivos que admite el campo. Nadie pide `comun.pais` con `opcionesParaSelect()`. La carga de catálogos, la de prestaciones y la validación del schema no usan `deGrupo()` y siguen viendo el catálogo entero.

**Tests:** TF-SDE-35 a 37 y el guardado desde el backoffice; `CampoCatalogoTest`, `FichaInicialTest` y `CargaCatalogosOficialesTest` en verde. Negativo de TF-SDE-35: sin el `whereNull` de `deGrupo()`, falla. `ui:auditar` sin infracciones.

## 2026-12-30 — Migración `2026_12_30_100002` congelada (informe del 30 dic, tarea 2; `36ba964e`)

- Usa `DB::table('tipo_fichas')` y el código literal `sociodemografica`, no el modelo ni el seeder, y lee el `id` del campo con `?? null`. Mismo efecto, nombre y fecha. Sigue cargando los países con `CargaCatalogosOficiales`, la excepción de `docs/decisiones-tecnicas.md` §4.4, con el motivo en su PHPDoc.

**Tests:** TF-SDE-38. Negativo: sin el `?? null`, falla con «Undefined array key "id"».

## 2026-12-30 — `phpstan.neon` vigilado (informe del 30 dic, tarea 3; `6042e622`)

- TF-QC-37 compara `databaseMigrationsPath` con las carpetas `Modules/*/database/migrations` y nombra la que falta o sobra. Negativo: sin la línea de Mensajes, falla y la nombra.

Los tres cambios no requieren actualización documental: ningún documento de `docs/` describe la opción ni la marca.

## 2026-12-30 — Apátridas y refugiados en los campos de nacionalidad (DS-2026-12-29-03)

- **Catálogo:** `comun.pais` suma `XXA` (apátrida), `XXB` (refugiado, Convención de 1951) y `XXC` (refugiado, otros casos), con la marca `sin_nacionalidad`. `XXX` no entra. Se transcriben los tres códigos citando el Doc 9303 de la OACI; el PDF no se versiona.
- **Campos:** solo las ofrecen los campos de catálogo con `admite_sin_nacionalidad`, que se activa en Tipos de ficha («Admite apátridas y refugiados»). Está apagado por defecto. La misma regla, `CatalogoSistema::scopeElegiblesEnCampo()`, sirve al selector, a la validación al guardar y al pre-relleno.
- **Ficha sociodemográfica:** la admiten «Nacionalidad» y «Segunda nacionalidad», no «País de nacimiento». La migración `2026_12_30_100002` lo aplica a las instalaciones existentes sin tocar lo que hayan cambiado en la ficha.

**Tests:** 6 ficheros de catálogos y fichas, 69 pasados (398 aserciones). `ui:auditar` sin infracciones. Suite completa en Actions sobre `67fb0f25` (run 52646628858), que incluye también LHF-01, LHF-02 y los catálogos: 2.986 tests, ningún fallo, 4 omitidos y 6 incompletos.

## 2026-12-30 — Baseline de PHPStan: de 316 entradas a 35 (LHF-01)

| Fichero | Entradas/errores antes | Después |
|---|---|---|
| agenda | 19/19 | 2/2 |
| app | 17/19 | 1/1 |
| centro | 52/56 | 4/7 |
| ciudadania | 2/2 | 0 |
| documentos | 10/14 | 3/5 |
| intervencion | 32/33 | 8/8 |
| mensajes | 31/31 | 0 |
| organizacion | 1/1 | 0 |
| prestaciones | 16/16 | 2/2 |
| supervision | 11/11 | 7/7 |
| usuarios | 1/2 | 1/2 |
| tests | 124/171 | 7/8 |
| **Total** | **316/375** | **35/42** |

- **Causa común:** Larastan solo leía `database/migrations`, así que no conocía las tablas de los módulos. `phpstan.neon` declara ahora sus carpetas (`databaseMigrationsPath`). Mismo nivel, mismas exclusiones y mismo trinquete.
- **Tipos:** relaciones, factories, colecciones y arrays de atributos con su tipo real, comprobado contra las migraciones.
- **Código:** se retiran guardas que nunca se cumplían (columnas obligatorias, casos ya devueltos). `SolicitudPrestacion::documentosExigidos()` reúne una lectura repetida. **Un fallo corregido:** `Configuracion::valorCasteado()` rompía la página si un valor de tipo número no lo era; ahora da 0.
- **Tests:** las aserciones que siempre se cumplían se cambian por otras que comprueban algo (`assertModelExists`, `assertSoftDeleted`, la modalidad esperada de la cita…).
- **Lo que queda, con motivo:** 28 entradas son guardas legítimas: PHPStan da por presente una relación o un campo que puede faltar por una baja lógica, por el ámbito o porque el registro aún no se ha guardado. Las 7 de tests son límites de tipos de Livewire, Mockery y PHPUnit. Detalle en BACKLOG §3.1.

**Tests:** suite completa en Actions sobre `bbca3c9a` (run 52644023823): 2.982 tests y un solo fallo, `EquivalenciaPaqueteTest`, que no tenía declarada la ampliación de idiomas y países. Declarada en el test, pasa en local (1.086 aserciones). Calidad en verde sobre `4d645e9d` (run 52644951212).

## 2026-12-30 — Retirada de la tabla heredada `apuntes` (LHF-03, DS-2026-12-29-01)

- **Migración `2026_12_30_100001`:** bloquea la tabla, cuenta todas sus filas (también las dadas de baja), comprueba claves foráneas y vistas que dependan de ella y la borra con `RESTRICT`, en una transacción. Con filas o dependencias falla y no cambia nada; si la tabla no existe, no hace nada. `down()` la recrea vacía. `plan_apuntes`, donde están los apuntes reales, no se toca.
- **Comprobación previa, en solo lectura:** en la base compartida de local y staging, 0 filas y ninguna dependencia. En las dos instantáneas conocidas (`antes-datos-demo-2026-12-15` y `demo-ciam`), 0 filas.
- **Instantáneas:** restaurar una anterior con la tabla vacía la retira al migrar; si tuviera filas, la restauración falla, recupera el estado previo y conserva la instantánea.

**Tests:** `RetiradaTablaApuntesTest` (6) y TF-INST-09 y 10. Sin las guardas, los de protección fallan. Visibilidad de apuntes: 3 ficheros, 13 pasados. Desplegada en `2ff9dff5` (run 52647973655): la tabla ya no está en staging y `plan_apuntes` sigue. La suite completa con este cambio queda para la próxima nocturna.

## 2026-12-30 — Consultas de la Historia Social y del plan (LHF-02)

- **Medida** (segunda carga HTTP como TS de referencia, `ConsultasExpedienteTest`): Historia Social 48 → 47; plan 66 → 62. Techos de 60 y 90 a 52 y 68.
- **Plan:** el índice lateral cargaba enteros los objetivos, compromisos y participantes solo para saber si había alguno; ahora es una consulta de existencia (`PlanPage::seccionesConContenido`, −3).
- **Valores nulos:** Livewire no recuerda un `#[Computed]` nulo. Sin plan firmado, `PisoFirmadoUpload` repetía la consulta (−1); sin unidad de convivencia, `UnidadConvivenciaPanel` también (−1).
- **Planes de la persona:** el próximo seguimiento se lee de una vez para todos los planes, no con una consulta por plan. No baja la medida, porque el escenario tiene uno.
- **Sin tocar:** las 7 y 11 lecturas de `colectivo_extra_protegido` y las de la historia en las policies. Son comprobaciones de acceso independientes y el encargo no permite memorizarlas; se quedan como están (DS-2026-12-29-05).

**Tests:** `ConsultasExpedienteTest`, `VisibilidadProtegidasParidadTest`, `AccesoPlanTest` y `PisoFirmadoTest` en verde. `ui:auditar`, sin infracciones.

## 2026-12-29 — Dependencias PHP con avisos de seguridad (DS-2026-12-29-04)

`livewire/livewire` 4.4.10 → 4.4.14 (**crítico**, GHSA-cj62-77f8-5j8p: ejecución remota de código en componentes con paginación), `nette/php-generator` 4.2.6 → 4.2.7 (alto) y `openspout/openspout` 4.33.1 → 4.33.2 (medio), por avisos publicados el 28 y 29 dic que bloqueaban el hook de seguridad. Solo cambia `composer.lock`. `composer audit` sin avisos; en verde siete ficheros de pantallas con paginación (78 tests).

## 2026-12-29 — Depuración del BACKLOG y separación de pendientes de implantación

- Revisión documental de vigencia contra el código, las decisiones, las PD y los commits de `master`: se retiran los bloqueantes A/B/C (política de contraseñas, aprobación independiente de roles, protección y art. 156) y la separación de capas y mundos, ya implementados; también los menores y decisiones ya resueltos (incluidas la restauración de agenda, el aviso de plaza y la numeración). La discrepancia de anulación de consentimientos se corrigió en `752fb43a`.
- Las PD de los encargos del 27–28 dic ya están incorporadas (`8a0970fc`, `ccaaaaa9`, `c8d2d29f`); se actualizan SESSION y cuatro estados de decisiones de sesión, sin reescribir los estados históricos. En el BACKLOG queda como bloqueante documentado de la 1.0 completar los manuales y la documentación de instalación/configuración.
- Los pendientes de entorno y aceptación se conservan en `docs/pruebas/guion-pruebas-staging-ronda2.md`; las tareas de configuración, fuentes territoriales, credenciales históricas, pilotajes y seguimiento de Madrid en `docs/referencia/municipios/Madrid/puesta-en-produccion-madrid.md`. El valor fuera de catálogo de una factory sí sigue siendo deuda de desarrollo. Se actualiza el recuento estático del baseline de PHPStan.
- Revisión exclusivamente documental: no se modifican código ni configuración, no se ejecutan pruebas, y no se interviene en staging ni se da por aceptada la versión 1.0.

## 2026-12-28 — Correcciones del informe de calidad del 28 de diciembre

Aplicación de `docs/instrucciones-cli/grok/2026-12-correcciones-informe-28-dic.md`. Sin cambio de conducta, salvo lo indicado en la primera.

- **Ámbitos del paquete municipal (`8999976f`):** `ValidadorPaquete` ya no nombra `css_general`; cada tipo de centro del paquete declara `admite_ambito`. Cambia el texto del error. Un paquete con ámbitos y centros pero sin `tipos_centro.yaml` pasa a dar error: no dice qué tipos los admiten.
- **Propuesta de protección (`e2597202`):** la transacción, el bloqueo y la nueva comprobación están solo en `ProteccionCiudadanoService::marcarSiPropuesta()`; Consentimientos y el plan aportan su criterio. La persona del plan la resuelve `PersonaPropuestaAProteger`.
- **Adscripciones (`c6fd69ca`):** `EditUsuario` ya no decide si una adscripción amplía. Usa `exigirAutorizada()` para las existentes y `crearOSolicitar()`, con `ResultadoAdscripcion`, para las nuevas.
- **`AuditorUi` (`1e31b17f`):** de 1.132 a 269 líneas; prepara el contexto y recorre las reglas de `app/Support/Ui/Reglas/`. R1 a R3 de las vistas siguen en una clase, porque la salida se ordena por vista.
- **Hook `pre-commit` (`ac0b0a29`, fuera del encargo):** fallaba al activar `.githooks`, porque `security-check.sh` no es ejecutable en git.

**Tests:** TF-ASG-41 y 42, TF-CPE-07 a 09, TF-APR-35 (`save()` tras asignar; `update()` ya lo cubría TF-APR-32) y 36; en TF-ASG-37 cambia solo el texto del error. Regresión del encargo en verde; `UiAuditarTest`, sin tocar. **Negativos:** con `css_general` fijo en el validador fallan TF-ASG-37, 41 y 42; sin usar el criterio de quien propone, TF-CPE-07, 08 y 09 (el 09 del plan sigue pasando: lo para también la policy de `marcar()`); sin la guarda del modelo, TF-APR-32 y 35; si nunca se solicita, TF-APR-36. TF-CPE-09 es una secuencia de dos confirmaciones, no concurrencia real. **`ui:auditar`:** misma salida antes y después; además, el auditor anterior y el nuevo dan los mismos hallazgos, en el mismo orden, en 11 comparaciones con distintos catálogos y configuraciones (hasta 437 hallazgos). Pint y PHPStan por rutas, limpios. **Documentación:** PD-2026-12-28-09.

## 2026-12-28 — Tipo de numeración de los centros de Madrid

DS-2026-12-28-07. `centros.yaml` declara en `tipos_numeracion` a qué valor de VIDA corresponde cada código de la fuente (`V` y `NUM`, número; `S/N`, sin número; `KM`, kilómetro) y `CargaCentros` lo aplica; los datos de los centros no cambian. Los 284 centros con `V` o `NUM` se cargan como «número»; los 3 con `T`, sin tipo y listados, como antes. `ValidadorPaquete` rechaza una equivalencia a un valor que no existe. La carga no modifica los centros que ya existen: en una instalación ya cargada solo avisa de la diferencia.

**Tests:** TF-MUN-32 (dentro de TF-MUN-26) y 33; regresión de cuatro ficheros de Municipios en verde. **Documentación:** PD-2026-12-28-08.

## 2026-12-28 — Gitleaks: seis falsos positivos del historial

`.gitleaksignore` con las huellas de seis valores de prueba o de ejemplo que hacían fallar la ejecución semanal de Security (DS-2026-12-28-08). Cada huella ignora un solo aviso. Comprobado en local con Gitleaks 8.24.3, la versión del CI, sobre todo el historial: sin avisos.

## 2026-12-28 — Decisiones del BACKLOG del 28 de diciembre

Aplicación de `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`. Un commit por bloque.

- **Retirar una ausencia (DS-2026-12-28-02):** al borrarla vuelven, de hoy en adelante, la línea del cuadrante, los huecos libres y los ajustes (`RetiradaAusenciaService`), desde la supervisión y desde la vista del profesional. No cambian los días pasados ni las citas canceladas. Un día cubierto por otra ausencia pasa a depender de ella.
- **Aviso de plaza (DS-2026-12-28-03):** sin profesional de referencia ni Historia Social con centro, avisa a quien prescribió. Si ya no tiene cuenta, queda en el log.
- **Cambios del organigrama (Usuarios y permisos §2.8):** mover una UO que amplía el ámbito de alguien con un rol de aprobación previa deja una ampliación pendiente por persona (`AmpliacionOrganigrama`), por el circuito de aprobación independiente. Hasta aprobarse, `AmbitoUsuario` no baja por esa UO. Vale para cualquier guardado del modelo, también sin usuario autenticado. Migración aditiva: `ampliaciones_organigrama`.
- **Consentimientos (DS-2026-12-12-01, DS-2026-12-20-02):** el autor anula lo suyo el mismo día sin `consentimientos.revisar`, dentro de su alcance.
- **Fuentes protegidas y tests (PD-2026-12-28-05):** hooks `.githooks/` (`pre-commit` de seguridad y `commit-msg`), paso «Fuentes protegidas» en «Calidad de código», `composer test-acotado` y `proteger-fuentes.py` corregido, que ahora protege también `AGENTS.md`.
- **`tipo_numeracion` de Madrid (DS-2026-12-28-06):** sin cambios. La documentación oficial encontrada no define «V» ni recoge «T»: DS-2026-12-28-07.
- **Decisiones de implementación:** (1) el control de la cita va en `commit-msg` y no en `pre-commit`, porque git aún no tiene el mensaje en este último; (2) si la UO sale del ámbito antes de resolverse, la ampliación queda sin efecto; (3) lo que la persona ya tenía y se mueve dentro de una UO pendiente sigue siendo suyo; (4) quien espera su propia ampliación no es competente sobre esa UO; (5) los movimientos anteriores al despliegue no se revisan. La carga del paquete municipal no cambia el `parent_id` de una UO existente: solo avisa de la diferencia.

**Tests:** TF-AGS-43 a 48, TF-CIR-44 y 45, TF-APR-37 a 43, TF-CON-60 y 61, TF-QC-34 a 36 y `.claude/hooks/test_proteger_fuentes.py`. Regresión de roles, ámbito y techos de consultas en verde con `vida_testing`. Negativo: sin descontar las pendientes en `AmbitoUsuario` fallan seis de los siete TF-APR nuevos. Los hooks de git se probaron en un clon desechable. Pint, PHPStan por rutas y `ui:auditar` limpios. **Abiertas:** DS-2026-12-28-07 y 08; PD-2026-12-28-06 y 07.

## 2026-12-28 — Dependencias PHP con avisos de seguridad

`egulias/email-validator` 4.0.5 → 4.0.7, `league/commonmark` 2.11.1 → 2.12.0, `masterminds/html5` 2.13.0 → 2.15.1, `nette/php-generator` 4.2.5 → 4.2.6 y `nette/utils` 4.1.6 → 4.1.7, por ocho avisos publicados el 28 dic que bloqueaban el hook de seguridad y el flujo Security. Solo cambia `composer.lock`. `composer audit` sin avisos.

## 2026-12-27 — Aprobación independiente de roles (bloqueantes 1.0, B)

Aplicación de `docs/instrucciones-cli/2026-12-27-cierre-bloqueantes-1-0.md`, bloque B. Rama `feat/aprobacion-independiente-roles`, con PR.

- **Quién aprueba (`RequisitosAprobacion`, único cálculo):** quien tiene `supervision` y `adm_usuarios` en una UO orgánicamente superior a la de origen y a todas las del destinatario resuelve el conjunto; si no lo hay y el destinatario está en varios centros, el supervisor competente de cada uno; `adm_sistema`, solo para lo que no cubre nadie de los anteriores. Nunca el destinatario, quien asignó ni quien formuló alguna revisión. La policy, los listados, los contadores, los avisos y las acciones de Supervisión y de Filament usan este cálculo. Desaparece la aprobación desde la misma UO (B9) en el caso de un solo centro.
- **Revisiones:** cada solicitud guarda UO de origen, ámbito y autor por revisión, y una resolución por UO; ninguna se modifica después. El rol se activa cuando están todas. Denegar deja la solicitud abierta (`pendiente_aprobacion`) hasta reformularla, con otra revisión y todas las aprobaciones de nuevo. Si cambian las adscripciones a mitad, también hay que reformular.
- **Ampliación de adscripciones:** una adscripción nueva de quien tiene un rol con aprobación previa va a `ampliaciones_adscripcion` y no da ámbito ni horario hasta aprobarse. `UsuarioUo` rechaza guardarla por otra vía a cualquier usuario autenticado.
- **Interfaz:** UO de origen en el alta y la edición de usuarios cuando quien asigna tiene varias; acción «Reformular o retirar»; estado de cada solicitud en Aprobaciones y en el escritorio.
- **Auditoría:** `solicitud_aprobacion_rol` y `resolucion_aprobacion_rol`.
- **Migración (solo añade):** `ampliaciones_adscripcion`, `aprobacion_revisiones` y `aprobacion_resoluciones`.
- **Decisiones de implementación:** (1) alargar la fecha de fin de una adscripción o cambiarle la UO cuenta como ampliación y se rechaza en el formulario: se añade una adscripción nueva; (2) en una ampliación solo se aprueba la UO nueva, con la misma regla de competencia; (3) una aprobación parcial deja de contar si quien la dio ya no es competente; (4) las solicitudes anteriores, sin origen ni ámbito registrados, se reformulan antes de resolverse; (5) las cargas sin usuario autenticado (consola, mundos) no pasan por la ampliación; (6) mover una UO dentro del organigrama no genera ampliaciones (BACKLOG).
- **Retirado:** `UsuarioRolPolicy`, sustituida por `SolicitudAprobablePolicy`, y el scope `UsuarioRol::resolublesPor()`.

**Tests:** `ResolucionRolesTest` (TF-APR-01 a 11), `AprobacionMulticentroTest` (TF-APR-20 a 26) y `AmpliacionAdscripcionTest` (TF-APR-30 a 34); adaptados `ResolverRolFilamentTest`, `AprobacionMismaUoTest` (TF-BLQ-20) y `SupervisionTest`. Regresión de roles y adscripciones en verde con `vida_testing`. Negativo: sin la exclusión del asignador fallan TF-APR-03, 05 y 24; sin comparar el ámbito, TF-APR-25; sin la guarda del modelo, TF-APR-32. Pint, PHPStan por rutas, build y `ui:auditar` limpios; el baseline baja 4 entradas. **Documentación:** DS-2026-12-27-01, 02 y 04 aplicadas; PD-2026-12-27-09 y 10 abiertas.

## 2026-12-28 — Dependencias de desarrollo: axios y minimatch

`axios` 1.21.1 → 1.23.0 y `minimatch` 11.0.9 → 11.0.28, con las dependencias que arrastran, por los dos avisos de Dependabot (moderado y bajo). Solo cambia `package-lock.json`. `npm audit` sin avisos; build y `ui:auditar` limpios.

## 2026-12-28 — Flecos y menores (encargo 3: LF-02, LF-03 y MN-01 a 04)

Aplicación de `docs/instrucciones-cli/2026-12-27-low-hanging-fruit-y-menores.md` §§3 a 8. Un commit por tema, sin migraciones.

- **Fechas abreviadas:** `App\Support\FechaCorta` da «14 abr 2026», sin puntos, en citas, agenda, encargos, encuestas y fichas. Los PDF y las fechas largas no cambian.
- **`ui:auditar`:** R1 rechaza el color de un badge elegido en la vista (ternario o `@class`); siete vistas pasan a `Tono`. R5 ya no cuenta como uso que una vista, ruta o componente se llame como la clase.
- **403 con motivo:** «Esta plantilla no está disponible», «AutoFirma integrada no está activa» y «No hay un centro que configurar». Los de documentos, borradores y equipo siguen genéricos: su motivo revelaría existencia o ámbito.
- **Avisos en el backoffice:** desactivar una escala y activar o desactivar un requisito confirman el resultado; eran las acciones propias que faltaban.
- **Fichas de valoración del tipo de centro:** «sin ninguna marcada, todas» ya estaba especificado. Se corrige que, al desactivar la única ficha elegida, el centro pasara a ofrecer todas.
- **Bajas:** una cita de hoy cuya hora ya pasó no bloquea la salida (RN-21 habla de citas futuras). «Repartir casos» y «Reasignar citas» abren el centro afectado, con un enlace por centro si hay varios; pedir un centro fuera del ámbito da 404.
- **Auditoría:** desactivar un usuario o profesional deja su entrada (`desactivacion`), como reactivar. Lo anterior no se reconstruye.
- **Direcciones:** «Cañada Real Sector 6» y «26 de Abril» no toman la cifra del nombre como número de portal; un código postal, tampoco.
- **Roles sugeridos por cargo:** el seeder busca por slug. A un cargo sin slug no le añade sugerencia, y lo avisa.
- **Baseline de PHPStan:** 13 entradas menos (12, genéricos de las relaciones de Usuarios): de 329 a 316.
- **Diagnósticos sin código:** la pantalla en negro del 10 dic (12:49–12:50) coincide con el paso de despliegue de `9a18535f` (12:47:55–12:50:17), ya corregido; los logs del servidor de esa hora no se conservan. Techos de consultas de la Historia Social y el plan, sin cambios.

**Tests:** TF-LFM-08 a 16. Regresión de 22 ficheros en verde con `vida_testing`; `ui:auditar`, Pint y PHPStan por rutas, limpios. **Abiertas:** DS-2026-12-28-02 a 06 y PD-2026-12-28-04 y 05.

## 2026-12-28 — Flecos de la 1.0: decisiones aprobadas (encargo 3, LF-01)

Aplicación de `docs/instrucciones-cli/2026-12-27-low-hanging-fruit-y-menores.md` §2.

- **Protección al abrir un plan (D-01, DS-2026-12-27-06):** opción «Proponer la protección especial al abrir un plan» en cada tipo de plan, desactivada en todos. Con ella, el borrador del plan muestra la propuesta a quien puede marcar a la persona, con motivo obligatorio y «Continuar sin marcar». Va en el borrador porque quien no lleva la historia solo puede marcar cuando el plan de su centro ya existe. Usa `ProteccionCiudadanoService::marcar` y vuelve a comprobar todo al confirmar. Migración aditiva: `tipos_plan.propone_proteccion`.
- **Citas por reasignar (D-05, DS-2026-12-27-07):** el contador estaba en la entrada «Ausencias» del menú, pero ni él ni la bandeja veían las citas canceladas al registrar una ausencia, porque llevan otro motivo («Excepción del profesional»). Ahora cuentan y se listan, también si la ausencia se retira después. Esas cancelaciones dejan además su evento en el historial de la cita. Reasignar y descartar solo aceptan citas de la bandeja del centro supervisado: antes el panel cargaba cualquier cita por su identificador.
- **Encabezados (D-02, DS-2026-12-27-03):** un solo `h1` por pantalla operativa, a 1,5 rem (`$vida-titulo-pagina`). Es el título de la pantalla o, si no lo tiene (Historia Social, plan), el de la barra superior, que hasta ahora se sumaba al de la pantalla.
- **DS-2026-12-14-03:** la vigilancia de configuración sigue usando «hoy» (TF-BLQ-64). Sin cambios.

**Tests:** TF-LFM-01 a 07; adaptados TF-PFE-01 y `EquivalenciaPaqueteTest` (columna nueva). Regresión: `AusenciasSupervisorTest`, `NoShowProfesionalTest`, `AjustesCuadranteTest`, `VigilanciaConfiguracionCentrosTest` y `ConsultasExpedienteTest`. `ui:auditar`, Pint y PHPStan por rutas, limpios. **Documentación:** PD-2026-12-28-03.

## 2026-12-28 — Cierre de la separación de capas: seeders históricos (encargo 2)

Aplicación de `docs/instrucciones-cli/2026-12-27-cierre-capas-mundos.md`. Los cuatro seeders de ejemplo no los llamaba ningún flujo; solo TF-INT-G02 usaba uno.

| Seeder retirado | Capa y destino de su contenido |
|---|---|
| `AgendaSeeder` | Horario, rejilla y tipos de slot: capa 2, en el backoffice. Ejemplo en `Tests\Fixtures\EjemploAgenda`, con el centro como parámetro. El tipo de evento `reunion_equipo` no está en el catálogo base y no se añade. |
| `DocumentosSeeder` | Tipos documentales: capa 1, ya en `DatosInicialesSeeder`. Plantilla inactiva de informe social: capa 2, en el backoffice; ejemplo en `Tests\Fixtures\EjemplosInforme`, con UO y autor como parámetros. |
| `ParametroInformeSeeder` (Madrid) | Capa 2, en el backoffice («Parámetros de informe»). Los cuatro valores, sin aprobar, en `EjemplosInforme::PARAMETROS`. |
| `IntervencionSeeder` | Fichas generales: capa 1, ya en `FichasGeneralesSeeder`. «Valoración ASP inicial»: ejemplo en `Tests\Fixtures\EjemploValoracionAsp`. |

- **`IntervencionFichaSeeder`** se integra en `FichasGeneralesSeeder`: desaparece la entrada que sobrescribía las fichas y queda solo la que crea las que faltan.
- **Interfaz histórica:** `db:seed --class=` con cualquiera de las cinco clases deja de funcionar. Escribían sobre el primer centro, la primera UO o el primer usuario de la base.
- Sin cambios en el paquete de Madrid, el motor de mundos ni las instantáneas. Sin migraciones.

**Tests:** TF-ECF-01 a 03 (`EjemploAgendaTest`, `EjemplosInformeTest`), TF-INT-G02 adaptado y TF-RBK-01 ampliado (la base no trae tipos de valoración). Regresión del encargo en verde con `vida_testing`: `DatosInicialesSeederTest`, `CentroMinimoFuncionalTest`, `SinDatosMunicipalesEnNucleoTest`, `FallosSeedersMunicipalesTest`, `CargarPaqueteTest`, `MundosDelPaqueteTest`, `DemoAditivoTest` y `DemoCiamTest`. Pint y PHPStan por rutas limpios. **Documentación:** DS-2026-12-28-01 aplicada (tipos de valoración, fuera de la 1.0); PD-2026-12-28-01 y 02 abiertas.

## 2026-12-28 — Propuesta de protección especial en la vía del art. 156 (bloqueantes 1.0, C)

Aplicación de `docs/instrucciones-cli/2026-12-27-cierre-bloqueantes-1-0.md`, bloque C.

- **`PropuestaProteccion` (Consentimientos):** tras revisar una hoja de la vía del art. 156, propone al menor titular y a la mujer que firmó por esa vía, sin repetir en hojas de hermanos. Solo salen quienes el usuario puede ver y marcar (`CiudadanoPolicy::marcarProtegida`) y no están ya protegidos. No se buscan personas entre las relaciones.
- **Tarjeta «Consentimientos» de la ficha**, única superficie que revisa: cada persona se marca por separado, con motivo obligatorio y por `ProteccionCiudadanoService::marcar`, o se continúa sin marcar. Al confirmar se comprueba todo de nuevo en el servidor, con la persona bloqueada para no marcarla dos veces.
- La revisión termina antes de la propuesta y no depende de ella; la reserva RN-13 no cambia.
- **Decisión de implementación:** «mujer involucrada» es quien consta como firmante por esta vía y, además, como mujer en su ficha. Si falta uno de los dos datos, se propone solo al menor.

**Tests:** `PropuestaProteccionTest` (TF-CPE-01 a 06) y regresión de siete ficheros de Consentimientos y Ciudadanía en verde con `vida_testing`. Negativo: sin las comprobaciones de permiso, vía y datos fallan TF-CPE-03, 05 y 06. Pint, PHPStan por rutas, build y `ui:auditar` limpios. **Documentación:** PD-2026-12-27-11 abierta. Sin migraciones.

**Corrección de A:** `RolesSugeridosCargoTest` daba de alta con una contraseña de 10 caracteres y fallaba desde `f8251c76`; un literal de `PoliticaContrasenasTest` hizo fallar el escaneo de secretos de ese commit (falso positivo: era una contraseña de prueba).

## 2026-12-27 — Política de contraseñas única y configurable (bloqueantes 1.0, A)

Aplicación de `docs/instrucciones-cli/2026-12-27-cierre-bloqueantes-1-0.md`, bloque A.

- **`App\Services\Auth\PoliticaContrasenas`:** único origen de la regla, su descripción y la generación automática. La usan el alta y la asignación en Filament, el cambio propio, la recuperación con enlace y `vida:crear-admin` (preguntada o generada). El alta y la asignación en Filament no comprobaban hasta ahora ninguna política.
- **Configuración:** Filament → Configuración → «Política de contraseñas», solo `adm_sistema` (habilidad `gestionarPoliticaContrasenas`, con el permiso existente `configuracion.acceder`). Longitud de 12 a 64 y requisitos de letras, números, mayúsculas y minúsculas, y símbolos. Se guarda en la clave `politica_contrasenas`; el modelo `Configuracion` rechaza valores inválidos por cualquier vía y el formulario genérico no la crea, edita ni borra.
- **Actualización:** sin migración. Sin la clave rigen 12 caracteres con letras y números; una clave ya guardada no se toca.
- **Auditoría:** `cambio_politica_contrasenas`, con los requisitos antes y después. Cambiarla no obliga a nadie a cambiar su contraseña.
- **Decisión de implementación:** máximo configurable de 64 caracteres, porque bcrypt solo tiene en cuenta 72 bytes.
- **Sin cambios:** las credenciales de los mundos siguen en su fichero local y la configuración de Comunicaciones no se toca.

**Tests:** `PoliticaContrasenasTest` (TF-PCO-01 a 06) y regresión de cinco ficheros de `tests/Feature/Auth`, en verde con `vida_testing`. Pint, PHPStan por rutas, build y `ui:auditar` limpios. **Documentación:** DS-2026-12-27-05 aplicada; PD-2026-12-27-07 y 08 abiertas. README sin cambios: `vida:crear-admin` se usa igual.

## 2026-12-27 — Preparación documental de los encargos de cierre de la 1.0

- Tres instrucciones separadas para Claude CLI: `docs/instrucciones-cli/2026-12-27-cierre-bloqueantes-1-0.md`, `docs/instrucciones-cli/2026-12-27-cierre-capas-mundos.md` y `docs/instrucciones-cli/2026-12-27-low-hanging-fruit-y-menores.md`. Protocolo común de fuentes protegidas, pruebas acotadas y ejecución sin operaciones de datos de staging.
- Decisiones DS-2026-12-27-01 a 07: aprobación completa de roles, reformulación con nueva revisión y nuevas aprobaciones, ampliación de adscripciones pendiente/no efectiva, confirmación de vigilancia a fecha de hoy y normalización de títulos a 1,5 rem, suelo de contraseña de 12 caracteres, propuesta configurable de protección al abrir un plan y contador de citas pendientes de reasignar.
- Especificaciones de usuarios/permisos, consentimientos, ciudadanía, intervención, agenda y design system actualizadas para reflejar reglas aprobadas pendientes de implementación; BACKLOG enlaza los encargos. No se modifican las instrucciones históricas.
- Validación: contraste documental y estático del HEAD `3f2ccaa`; no se ejecutan tests, no se modifica código ni configuración ni se opera sobre staging/producción.

## 2026-12-27 — Correcciones del informe de calidad del 27 de diciembre

Aplicación de `docs/instrucciones-cli/grok/2026-12-correcciones-informe-27-dic.md`, un commit por tarea.

- **Reglas del documento (Ciudadanía, `8b93d6e9`):** enum `App\Enums\TipoDocumento` y helpers `reglas()` y `reglasTipo()` en `DocumentoFiscalEspanol`, que usan los cuatro sitios de `AltaCiudadano` y `FichaCiudadanoPage`. Cada uno conserva sus reglas y sus mensajes. TF-LH1-24 y 25. Negativos: con un tipo `otro` añadido al enum fallan TF-LH1-24 (alta, búsqueda y ficha) y las reglas del tipo de TF-LH1-25; con `nullable` añadido cuando no se pide presencia fallan sus reglas del valor.
- **Purga del control de mundos (`d50f491c`):** `ESTADOS_PURGABLES` pasa a ser pública y se documenta como subconjunto intencionado de `RegistroOperaciones::ESTADOS_FINALES`; la descripción del comando sale de las constantes de días; queda una sola guarda de producción, la del servicio. No cambia qué se borra. **Cambia el texto del error en producción:** de «El control de mundos no existe en producción.» al de `FueraDeProduccion::exigir()`; el comando sigue fallando sin borrar nada. TF-LH1-26 y 27. Negativos: con `rechazada` entre los purgables falla TF-LH1-26; sin la guarda del servicio falla TF-LH1-27.
- **PHPDoc (Intervención, `51df8646`):** retirado el `@return` repetido de `PrescripcionesPlan::prescripciones()`.

**Tests:** ocho ficheros, 74 tests en verde con PostgreSQL `vida_testing`. Pint y PHPStan por rutas en verde, sin entradas nuevas en el baseline. **Documentación:** sin impacto.

## 2026-12-27 — Decisiones de sesión respondidas el 27 de diciembre (nueve bloques)

Aplicación de `docs/instrucciones-cli/grok/2026-12-aplicacion-ds-pendientes.md`, un commit por decisión. Nada se ha ejecutado contra staging. DS-2026-12-14-07 y DS-2026-12-14-10 ya se cumplían: sin cambios.

- **Bloque 1, idioma por defecto (DS-2026-12-15-03, `d84f3c9f`):** `APP_LOCALE` y `APP_FALLBACK_LOCALE` son `es` si no se configuran. Se añaden `lang/es/auth.php` y `lang/es/passwords.php`: sin ellos, el acceso habría mostrado la clave `auth.failed`. TF-AUTH-06 ampliado.
- **Bloque 2, convivientes del Padrón (DS-2026-12-14-08, `9c8497b1`):** umbral propio `matching.umbral_conviviente_padron`, 0.85. TF-PAD-35.
- **Bloque 3, búsqueda por documento (DS-2026-12-26-02, `38fd9644`):** aviso no bloqueante si lo escrito parece un DNI o un NIE con la letra mal; la búsqueda sigue siendo exacta. TF-LH1-16 y 17.
- **Bloque 4, control de mundos (DS-2026-12-26-03, `3d0a2ac2`):** `vida:mundos:purgar-control --aplicar` se programa los martes a las 4:00, fuera de producción. Un resultado antiguo sin `fin` se borra a los 90 días de su `fecha`. TF-LH1-18 y 19; ajustados TF-LH1-10 y 15.
- **Bloque 5, protección especial (DS-2026-12-17-01, `abec6a18`):** una marca sin centro, de una persona sin centro de historia, la retira la supervisión adscrita al último centro activo de quien marcó; un plan antiguo sin centro cuenta como del centro de su historia; para marcar hay que estar adscrito a un centro activo. `marcarPorAltaVvg()` no cambia. TF-BLQ-73 a 75.
- **Bloque 6.1, fichas generales (DS-2026-12-14-11, `916e8eeb`):** `DatosInicialesSeeder` crea las tres fichas de las áreas del encargo si faltan. TF-MUN-28.
- **Bloque 6.2, objetivos generales (DS-2026-12-15-01, `f8c3817f`):** las 8 etiquetas de la Guía pasan al paquete de Madrid; el seeder general ya no crea el grupo. TF-MUN-29.
- **Bloque 6.3, etiquetas (DS-2026-12-15-02, `4107bfc6`):** «Compromisos de…» usa `nombre_organizacion` («del Ayuntamiento de Madrid»); vacío, «Compromisos de la entidad» y «Entidad» en el índice. Campo nuevo `tipos_plan.sigla`, opcional, y «{sigla o nombre} firmado»; `PISO` en `asp_general` del paquete. TF-MUN-30 y 31.
- **Bloque 7, retiradas (DS-2026-12-26-04):** migraciones que borran `horario_centro_tipo_slot` (`b36f1411`) y `horarios_centro.modo_agenda` (`f3658e0f`), con `down()` que recrea la estructura sin datos. `TiposSlotEnUso`, que no estaba en el inventario, se conserva: lo usa la migración original `2026_12_03_500001`. TF-LH1-20.
- **Bloque 8, hueco sustituido (DS-2026-12-26-05, `6d17cdf3`):** al cancelar o reprogramar la última cita que impedía un ajuste del cuadrante, el ajuste se aplica ese día, si es posterior a hoy. El hueco de la cita anulada pasa a `sustituido_ajuste`: conserva la cita, no se ofrece, no se puede citar y no ocupa la rejilla. La línea del profesional ese día se bloquea para ordenar liberaciones simultáneas. TF-LH1-21 a 23; la concurrencia se prueba con las liberaciones en serie y comprobando el bloqueo, no con dos procesos a la vez.
- **Bloque 9, ámbitos de los CSS (DS-2026-12-26-06, `d505535f`):** `centros/ambitos.yaml` del paquete de Madrid, 40 CSS y 131 barrios, generado con `php artisan madrid:ambitos:generar`. **Criterio provisional por barrios, no una fuente oficial.** Módulo `ambitos` en `vida:municipio:validar` y `vida:municipio:cargar`: solo crea, y un ámbito definido a mano no se toca. Los mundos geocodifican los domicilios y asignan centro con `AsignacionCentroService`; sin cobertura, la persona queda en la bandeja. Se retira `luciaAsignadaAlCss()`. TF-ASG-35 a 40.

**Decisiones de implementación:** los mundos evalúan el centro solo al crear a la persona, así que una recarga no asigna ni reasigna a nadie; el módulo `ambitos` no se exige en `requiere`, para no rechazar los puntos limpios anteriores. Fuera de `reaplicarTrasLiberar()`, un ajuste nuevo sigue sin aplicarse sobre un hueco con una cita anulada, como hasta ahora.

**Comprobaciones:** tests por bloque con PostgreSQL `vida_testing`; Pint y PHPStan por rutas en verde, sin entradas nuevas en el baseline; `npm run build` y `ui:auditar` sin infracciones. **Documentación:** PD-2026-12-27-01 a 06 y PD-2026-12-26-03 actualizada.

## 2026-12-26 — Diagnósticos y puertas de decisión (LHF-05, 06, 07, 09 y 13)

Sin cambio de código.
- **LHF-05 y LHF-06:** inventario de `horario_centro_tipo_slot` y `horarios_centro.modo_agenda` (BACKLOG §1.3): nadie los lee ni los escribe; los datos se copiaron al tipo de centro el 3 y el 9 dic. La migración que los borra espera la confirmación de DS-2026-12-26-04.
- **LHF-07:** `citas.slot_id` es único con `cascadeOnDelete` y la cita liberada conserva su hueco, así que reaplicar el ajuste borrando el hueco borraría la historia. Alternativas en DS-2026-12-26-05; aplazada.
- **LHF-09:** el paquete Madrid no trae ámbitos territoriales de los centros; sin ellos no hay asignación por domicilio. Propuesta en DS-2026-12-26-06; Lucía se sigue asignando a mano.
- **LHF-13:** medido con `VIDA_INFORME_CONSULTAS=1`: Historia Social 48 consultas y plan 66 (techos 60/90 sin tocar). La repetición principal (`colectivo_extra_protegido`, 7× y 11×) está en la ruta de autorización; quitarla necesita un diseño aparte. Sin optimización.

## 2026-12-26 — PHPStan: inventario del baseline y una pasada pequeña (LHF-11 y LHF-12)

**LHF-11:** PD-2026-12-26-04 para `AGENTS.md` §5: en esta máquina, análisis por rutas; el completo y el trinquete, en «Calidad de código», con rama y pull request cuando se retire código con entradas en el baseline. No se ha lanzado el análisis completo en local.

**LHF-12:** inventario de `vida/phpstan-baseline/*.neon` antes de la pasada: 335 entradas con 396 ocurrencias (agenda 19/19, app 17/19, centro 53/57, ciudadania 2/2, documentos 10/14, escalas 0, intervencion 34/35, mensajes 31/31, organizacion 1/1, prestaciones 16/16, supervision 11/11, tests 125/174, usuarios 16/17; entradas/ocurrencias). Pasada sobre `Modules\Intervencion\Models\Apunte`: `@use HasFactory<ApunteFactory>` y `@return MorphTo<Model, $this>` en `apuntable()`; se retiran sus dos entradas (`missingType.generics`). Después: 333 entradas y 394 ocurrencias. Las otras cuatro del modelo (dos `nullsafe.neverNull`, un `nullCoalesce.expr` y un `argument.type`) son guardas o consultas que no se tocan en una pasada mecánica; siguen en el baseline. Las entradas de este encargo: ninguna añadida. PHPStan de `Modules/Intervencion` sin errores y Pint en verde; el trinquete lo confirma «Calidad de código».

## 2026-12-26 — Retención del control de mundos (LHF-10)

Mundos. Nuevo comando `vida:mundos:purgar-control` (previsualiza; `--aplicar` borra) y servicio `RetencionControlMundos`, según DS-2026-12-25-01: solicitudes `completada`/`fallida` con `fin` de hace más de 30 días y resultados `completada`/`fallida` con `fin` de hace más de 90. Se conservan siempre lo pendiente, en curso o interrumpido, `preparando`, `restaurando`, `recuperacion_pendiente`, `recuperada`, `rechazada`, estados desconocidos, registros sin `fin` o con fecha inválida, ilegibles, con otra identidad o enlaces, y el resultado de una solicitud sin terminar o ilegible. Trabaja con `ExclusionOperaciones::ejecutar()` sobre los recursos del destino y con el candado de solicitudes (`SolicitudesMundos::conCandado()`, ahora público), así que no se cruza con el procesador, la carga, la creación ni la restauración, y la barrera de operación pendiente la detiene sin tocarla. Solo borra ficheros `<uuid>.json` regulares de `control/solicitudes` y `control/resultados`, sin seguir enlaces y negándose si las carpetas no son rutas locales directas. Se niega en producción. No está en el planificador. `RegistroOperaciones::guardar()` anota `fin` en los estados finales; los resultados anteriores no tienen esa fecha y se conservan.

**Pendiente:** DS-2026-12-26-03 (programación y resultados antiguos sin `fin`); PD-2026-12-26-03 para `docs/mundos.md`.

**Tests:** TF-LH1-09 a 15 en `RetencionControlMundosTest` (plazos con reloj fijo, no terminales antiguos, resultado de solicitud en curso o ilegible, registros dudosos, enlaces y ficheros ajenos e instantáneas intactos, previsualización e idempotencia, barrera pendiente y producción, `fin` y planificador), en carpetas temporales y PostgreSQL `vida_testing`. Comprobado en negativo: sin la protección de las solicitudes sin terminar falla TF-LH1-11, y sin el filtro de estados falla TF-LH1-10. Regresión: `InstantaneaTest`, `MundosDelPaqueteTest` y `DemoEnProduccionTest` (40 tests con el nuevo). Pint y PHPStan acotado en verde. **Documentación:** README (párrafo del comando); PD-2026-12-26-03. No se ha lanzado el comando contra ficheros operativos.

## 2026-12-26 — Retirada del modelo heredado `App\Models\Apunte` (LHF-15)

Transversal. El stub de marzo no tenía consumidores: ni llamadas, relaciones, factory, policy (retirada el 28 nov), morph map, baseline ni tests; el modelo vigente es `Modules\Intervencion\Models\Apunte` (`plan_apuntes`), que no usa `AmbitoUoScope`. Se borra `app/Models/Apunte.php` y, en `AmbitoUoScope`, el import y las menciones del docblock; la lógica de filtrado no cambia. Ningún código escribía el modelo, así que no puede haber tipos `App\Models\Apunte` guardados por la aplicación. La tabla `apuntes` y su migración se conservan (BACKLOG: retirarla requiere autorización).

**Tests:** `AutorizacionDatosTest`, `GuardarFichaPolicyTest` y `NavegacionTest` (47 tests), en verde con PostgreSQL `vida_testing`. Pint y PHPStan de `app/Models` en verde. **Documentación:** sin impacto.

## 2026-12-26 — Clave `configuracion.nombre_plan_asp` (LHF-14)

Sin cambio de código. Inventario de la clave en el repositorio entero (código, configuración, formularios, seeders, migraciones, catálogos, paquetes municipales, mundos, importaciones y tests, y accesos dinámicos a `CatalogoSistema::valor`): ya no la define ni la lee nadie; solo aparece en una instrucción histórica de interfaz y en el CHANGELOG de noviembre. «Mis casos» y las demás pantallas nombran el plan por su tipo desde el 27 nov. Se cierra la entrada del BACKLOG. No se ha consultado la BD: si alguna instalación conserva la fila en `catalogos_sistema`, es un dato inerte, y retirarlo sería una limpieza de datos que necesita autorización; no se propone migración.

## 2026-12-26 — Retirada de `RegistroAtencion::crearDesdeOrigen()` (LHF-08)

Atención. Búsqueda global (llamadas directas y por nombre en `app`, `Modules`, `database`, `routes`, `config` y `tests`, YAML, JSON y baselines): fuera de su test no lo llamaba nadie (DS-2026-12-09-05). Se retiran el método, el test TF-AT-05 y el import `DateTimeInterface`, que solo usaba él. Sin entradas del baseline afectadas. No se tocan las columnas de origen, las relaciones ni las otras vías de registro; una atención sigue sin abrir Historia Social.

**Tests:** `RegistroAtencionTest` restante (7 tests, incluida la creación de tipo actividad con origen), en verde con PostgreSQL `vida_testing`. Pint y PHPStan de `Modules/Atencion` en verde. **Documentación:** sin impacto.

## 2026-12-26 — Letra de control del DNI y del NIE de las personas (LHF-04)

Ciudadanía y Usuarios. El algoritmo y la forma canónica pasan a `App\Support\IdentificadorFiscalEspanol` (antes en `DniNie` y `NormalizadorCiudadano::documentoCanonico()`, que ahora delegan; Usuarios deja de depender de Ciudadanía). Nueva regla `App\Rules\DocumentoFiscalEspanol`, que comprueba el documento según el tipo elegido: `nif` (8 cifras y letra), `nie` (X/Y/Z, 7 cifras y letra) y el tipo incongruente; el pasaporte no se comprueba y el valor vacío lo deciden `nullable`/`required`. Se aplica en `AltaCiudadano` (búsqueda tipada, consulta al padrón si hay documento y formulario) y en el nuevo documento de `FichaCiudadanoPage`; no hay más entradas manuales con tipo (inventario de Livewire y Filament). No se tocan los documentos guardados, su hash ni su cifrado, ni las cargas e importaciones. La regla de profesionales (`DniNie`) se mantiene.

**Decisiones de implementación:** la consulta al padrón no exige documento, porque se llega a ella también buscando por nombre y fecha. Los ids TF-LHF-* ya estaban usados por la instrucción de noviembre: los tests de este encargo son TF-LH1-*.

**Pendiente:** DS-2026-12-26-02 (búsquedas genéricas sin tipo); BACKLOG §1.3.

**Tests:** TF-LH1-04 a 08 (alta con DNI/NIE válidos e inválidos, pasaporte y vacío; búsqueda tipada; tipo incongruente en la ficha sin cerrar el documento vigente; regla compartida con ceros y X/Y/Z; padrón sin documento) y fixtures de `AltaCiudadanoTest`/`FichaCiudadanoPageTest` corregidos a DNI válidos. Comprobado en negativo: sin la regla fallan TF-LH1-04 a 06. Regresión: `AltaCiudadanoTest`, `FichaCiudadanoPageTest`, `DniProfesionalTest` y `DocumentoCanonicoTest` (TF-LHF-15 a 17), en verde con PostgreSQL `vida_testing`. Pint y PHPStan acotado en verde. **Documentación:** sin cambio de manual (mensaje de validación del formulario).

## 2026-12-26 — Recursos prescritos en la página del plan (LHF-03)

Intervención. Nuevo componente `Plan\PrescripcionesPlan` (`intervencion.plan.prescripciones`), montado en `PlanPage` tras los objetivos: bloque de solo lectura con los recursos prescritos desde ese plan (`prescripciones.plan_intervencion_id`), nombre del recurso y estado, incluidos los finalizados y cancelados. Reutiliza `Prescripcion::nombreRecurso()` y `etiquetaEstado()`, como la banda de la Historia Social, pero con su propia consulta por plan: la de `PrescripcionesHistoria` es por persona y solo en curso. Autoriza con `SeccionDePlan`, como el resto de secciones (plan de la página o, sin ella, `AccesoExpediente` + policy `view`), y se refresca con `prescripcion-creada`. Sin acciones: prescribir y cancelar siguen en la Historia Social.

**Decisión de implementación:** el bloque enseña todos los estados conservados del plan, también con el plan cerrado; no se añade regla de visibilidad distinta de la del plan.

**Tests:** TF-LH1-01 a 03 en `PrescripcionPlanTest` (estado y refresco, exclusión de otro plan de la misma persona, 403 sin acceso). Regresión: `PrescripcionPlanTest`, `PlanPageTest`, `PrescripcionesHistoriaTest`, `ConsultasExpedienteTest` (techos 60/90 sin cambiar) y `DocumentoPlanTest`, en verde con PostgreSQL `vida_testing`. Pint, PHPStan acotado, `npm run build` y `ui:auditar` en verde. **Documentación:** PD-2026-12-26-02 para el manual de usuario.

## 2026-12-26 — Cierre inicial low hanging fruit 1.0

Aplicadas LHF-00, LHF-01 y LHF-02 de `docs/instrucciones-cli/2026-12-low-hanging-fruit-1.0.md`. Se saneó BACKLOG retirando narraciones cerradas y conservando decisiones y pendientes operativos; la última nocturna falló TF-QC-32 en `29e37e72`, y el arreglo posterior pasó ese test en `74a3f272`. Se corrigió el texto del horario laboral para describir su uso vigente en plazos expresados en horas laborales. El modal de objetivos ya muestra objetivos específicos aunque el tipo de plan no tenga objetivos generales; cada grupo se representa solo si tiene elementos.

**Validación:** TF-PFE-08 pasó en PostgreSQL `vida_testing` (1 test, 10 aserciones; custodia de tests aislada). `npm run build`, `php artisan ui:auditar`, Pint y PHPStan acotado pasaron. Manual de usuario: queda PD-2026-12-26-01 para describir la independencia de ambos grupos de objetivos. No se hicieron operaciones sobre staging.

## 2026-12-26 — Correcciones al informe de calidad de mundos e instantáneas

Se ejecutan las cuatro tareas de `docs/instrucciones-cli/grok/2026-12-correcciones-informe-26-dic.md`. Los rechazos previsibles ahora usan `RechazoOperacionMundosException`; `FalloTecnicoInstantaneaException` distingue fallos técnicos, incluso cuando aparecen como causa encadenada. `SolicitudesMundos` clasifica por tipo, registra fallos inesperados durante la preparación, ejecución y confirmación de solicitudes, y conserva mensajes genéricos en los resultados. El saneo de rutas queda centralizado en `SolicitudesMundos::mensajeSeguro()` y mantiene los textos sustitutos propios de cada interfaz. `DemoWorldsPage` invalida su estado en `finally`; `GestorInstantaneas` llama directamente a sus colaboradores y los PHPDoc útiles viven junto a las operaciones correspondientes.

TF-MDO-18 a 21 cubren fallos que antes se excluían por prefijo, causas técnicas y rechazos de instantáneas, la acción real de Filament y ambos formatos de ruta. Comprobaciones negativas: TF-MDO-18 falla al suprimir el registro operativo; TF-MDO-19 al clasificar la causa técnica como rechazo; TF-MDO-20 fallaba antes de invalidar la caché; TF-MDO-21 falla al desactivar el saneo. La nocturna anterior falló TF-QC-32 por PHPDoc apilado en `GestorInstantaneas`; TF-QC-32 pasa tras trasladar la explicación a `VolcadoPostgres`.

**Dependencias (DS-2026-12-26-01):** `composer.lock` actualiza OpenSpout 4.33.0 → 4.33.1, `eloquent-power-joins` 4.3.6 → 4.4.1 y Carbon 3.15.2 → 3.17.0, sin cambiar `composer.json` ni Filament. Se mantienen `symfony/clock` y `symfony/translation` en 7.4, sin adelantar el trabajo de Symfony 8. `composer audit` queda limpio.

**Validación:** regresión de cinco ficheros, 52 tests y 595 aserciones; TF-QC-32, 1 test. PostgreSQL `vida_testing`, almacenamiento de tests aislado. PHPStan acotado y Pint limpios. `composer validate --no-check-publish` válido y `composer audit` sin advisories. Commits `92068c8e`, `ea328812` y `74a3f272` publicados en `master`; Seguridad 51946094363, Calidad 51946094368 y CI/CD 51946094329 pasaron. GitHub imprimió en el push un aviso agregado de 2 vulnerabilidades (1 moderada, 1 baja); no se pudo consultar la lista de alertas con la conexión disponible. No se equipara ese aviso con Composer: `composer audit` queda limpio. No se actualizan guías: el cambio es interno. PD-2026-12-23-03 continúa abierta. No se hicieron operaciones sobre staging.

## 2026-12-25 — Correcciones al informe de calidad de mundos e instantáneas

Se atienden los cinco apartados de `docs/instrucciones-cli/grok/2026-12-correcciones-informe-25-dic.md`. `SolicitudesMundos` y `DemoWorldsPage` registran fallos inesperados con contexto útil y muestran respuestas genéricas cuando el mensaje contiene rutas o detalles internos. `/up` atraviesa la barrera de mantenimiento; el estado de la página se calcula una vez por renderizado y solo se muestran las 50 solicitudes recientes, conservando el examen de todas para detectar operaciones activas. `GestorInstantaneas` delega PostgreSQL y el almacenamiento de carpetas en colaboradores inyectados; se comparte la escritura atómica de JSON, la consulta de identidad de conexión y se limpia `$preparadas` al completar el intercambio.

Se añadieron TF-MDO-10 a TF-MDO-17 para fallos registrados, notificaciones de UI, middleware, límite de lista y operación pendiente antigua, exclusión de comandos y planificador, solicitudes interrumpidas, policy y acciones de instantáneas. No se implementa purga: DS-2026-12-25-01 aprueba 90 días para resultados terminales y 30 días para solicitudes terminales, como tarea posterior. PD-2026-12-23-03 sigue registrando la revisión de documentación protegida sobre mundos.

**Validación:** `MundosDelPaqueteTest` (15/120), `InstantaneaTest` (10/89), `DemoEnProduccionTest` (4/42), `DemoAditivoTest` (18/260) y `DemoCiamTest` (1/27) pasaron sobre PostgreSQL `vida_testing`; Pint y PHPStan acotado, limpios. Los commits `0f80bba2` y `8f998f4b` pasaron el hook completo. Push realizado; Calidad (51862518802) y CI/CD, incluidos tests y despliegue automatizado (51862518692), en verde. Seguridad (51862518806) falla solo en `composer audit` por PKSA-fzw3-cjhk-3239 y PKSA-tkkk-wfhx-zrgy, avisos de dependencias ajenas al encargo; los demás jobs pasan. Sin operaciones directas en staging.

## 2026-12-25 — Correcciones a la nocturna tras publicar mundos

La nocturna 51754981861 detectó cinco regresiones en cuatro ficheros: dos tests cargaban planes sin preparar sus tipos de centro; dos referencias del núcleo nombraban la extensión CIAM; un fixture repetía la etiqueta que ahora debe ser única; y un test esperaba el mensaje antiguo de `demo:reset`. El test de la demo también fijaba el slug `asp_general`; ahora busca el tipo de plan principal por su propiedad de dominio. El núcleo delega la comprobación de configuración en el constructor genérico de mundos; la verificación posterior de una sustitución CIAM permanece en ese constructor, fuera del núcleo.

**Validación:** los cuatro ficheros afectados más `DemoCiamTest`: 28 pruebas y 325 aserciones en verde sobre PostgreSQL `vida_testing`. PHPStan acotado y Pint limpios; `git diff --check` limpio. Las ejecuciones de los commits `7bcb0c2b` y `fa95b5ab` tienen Calidad y CI/CD en verde. Seguridad falla en `composer audit` por PKSA-fzw3-cjhk-3239 de OpenSpout. `eloquent-power-joins` tiene además PKSA-tkkk-wfhx-zrgy, publicado tras ese workflow; no se modificaron dependencias. La nocturna de seguimiento queda pendiente del siguiente push.

## 2026-12-24 — Mundos, fases 4 y 5: instantáneas y operación desde Filament

DS-2026-12-23-01 y 07. Se implementan instantáneas de trabajo y puntos limpios certificados, con comprobación del destino PostgreSQL desechable y sustitución completa bajo mantenimiento y exclusión compartida de escrituras. La carga, simulación, restauración y reemplazo registran solicitudes y resultados duraderos fuera de las carpetas restauradas; el planificador procesa las operaciones solicitadas y revalida la autorización. La nueva página Sistema › Mundos de prueba, demo y formación limita las operaciones a mundos y puntos conocidos. README actualizado. PD-2026-12-23-03 registra las actualizaciones requeridas en las fuentes protegidas.

**Validación:** `InstantaneaTest`, `DemoCiamTest`, `MundosDelPaqueteTest` y `DemoEnProduccionTest`: 22 pruebas y 224 aserciones en verde sobre PostgreSQL `vida_testing`, con custodia temporal aislada. PHPStan acotado y Pint en verde; `npm run build` en verde y `php artisan ui:auditar` sin infracciones. `composer audit` confirma que `openspout/openspout` 4.33.0 sigue afectado por PKSA-fzw3-cjhk-3239 (hasta 5.16.0). La publicación permanece bloqueada por el hook de seguridad; no se omite. Nightly 51542207690 en verde. Sin operaciones sobre staging ni habilitación de destinos fuera de tests.

## 2026-12-23 — Mundos, fase 3: integración de CIAM y custodia

DS-2026-12-23-03, 05 y 06. El módulo municipal `requisitos` declara los dos requisitos aprobados con referencias estables, sin sobrescribir configuración existente. La extensión controlada `ciam_guion` crea las escenas del guion mediante el motor común, los profesionales y roles declarados, los casos de consentimiento y la agenda de los profesionales ficticios. La agenda y las encuestas se comprueban como preparación administrativa previa. Las entradas antiguas de las cuatro escenas se retiran y remiten al comando de carga común; agenda y encuestas históricas retiradas, los seeders útiles de consentimientos y herramientas jurídicas trasladados a fixtures automatizados. La compensación registra los objetos nuevos de custodia y mantiene un indicador externo de operación pendiente ante una recuperación no verificable. Se conserva el actor, reloj y contexto de sesión.

**Validación:** 34 pruebas y 410 aserciones de regresión en seis ficheros, incluido guion completo sobre base + Madrid + preparación administrativa, `demo:ciam:comprobar` con éxito, recarga sin altas, citas nuevas ni objetos duplicados, negativa del PIA de Nerea y exclusión de acceso desde CSS. 7 pruebas y 56 aserciones de paquete municipal, y 5 pruebas y 28 aserciones de custodia y credenciales, en verde. PostgreSQL `vida_testing` y custodia temporal de tests. PHPStan acotado y Pint en verde durante la implementación. Pendiente completar instantáneas y ejecución de Filament según DS-2026-12-23-01 y 07. README actualizado, PD-2026-12-23-02 abierta. El aviso PKSA-fzw3-cjhk-3239 en la dependencia OpenSpout mantiene bloqueada la publicación de ambas fases.

## 2026-12-23 — Mundos, fase 2: motor incremental común

DS-2026-12-23-01, 02 y 04. Se retiran los cinco YAML de reset y sus generadores sin consumidores vigentes; permanecen `demo_ciam` y el nuevo `prueba_atencion`, con referencias por código municipal. El paquete ofrece `asp_general` a todos los CSS generales y los planes de mayores y familia e infancia a todos los CSS especializados. `CargaMundo` centraliza la transacción, simulación, reloj de referencia, actor, procedencia y exclusión del destino real (conexión PostgreSQL dedicada y bloqueos de almacenamiento). El registro distingue bajas lógicas, desapariciones físicas y colisiones con otras procedencias. Las asignaciones retiradas y los cambios de uso se conservan en la recarga; los contactos comunitarios nuevos quedan registrados.

**Validación:** PostgreSQL `vida_testing`, custodia de tests aislada. 44 pruebas y 389 aserciones en siete ficheros de regresión; comprobación adicional de identidad única de etiquetas y recarga de CIAM y `prueba_atencion` sobre el paquete completo, con cero altas al repetir CIAM. Las pruebas previas de oferta de planes e inicialización (4 pruebas, 96 aserciones) pasaron. Pint y PHPStan acotados, sin nueva deuda de baseline, y `git diff --check` en verde. Nightly anterior 51283279530 verde.

**Documentación viva:** actualizado README; PD-2026-12-23-01 adapta la especificación, seeders y manual de administración a DS-2026-12-23-04. PD-2026-12-22-01, 02 y 03 siguen pendientes. Los recorridos profesionales no cambian. Faltan la integración de escenas y compensación de custodia y credenciales (fase 3, DS-2026-12-23-03 y 05), instantáneas y reemplazo (fase 4, DS-2026-12-23-01), y actualización de Filament (fase 5). Sin operaciones de datos en staging.

## 2026-12-22 — Seguridad de dependencias PHP

La revisión previa al commit de mundos bloqueó el aviso PKSA-pfdn-kcbw-n4m7. Actualización selectiva de `league/commonmark` de 2.10.11 a 2.11.1; solo cambia esa dependencia en el lockfile. Auditorías Composer y npm sin avisos de vulnerabilidades, conversión Markdown con tabla verificada. Commit independiente de la fase de mundos.

## 2026-12-22 — Mundos, fases 0 y 1: separación de capas y retirada del reset destructivo

Encargo autorizado por el responsable en esta sesión. RN-MDO-01, 02, 10 y 13; TF-MDO-01 y 07 (alcance parcial de fase 1). DS-2026-12-14-16 y DS-2026-12-07-01. Cambios locales, sin despliegue ni operaciones en la BD compartida.

**Inventario (fase 0):**

- Base: permisos, roles, configuración de roles, Organización genérica, tipos de UO y relaciones, cargos, sugerencias de roles, titulaciones y relaciones profesionales, catálogos generales y oficiales, catálogos de centro y comunitaria, tipos documentales, escalas, áreas de encargo, ficha sociodemográfica, perfiles de anonimización y encuesta inicial están en `DatosInicialesSeeder`.
- Municipio: `ConfiguracionMadridSeeder`, `ServiciosEmergenciaSeeder`, `DistritosSeeder`, `UnidadesTerritorialesSeeder`, `CatalogoTiposCentroSeeder` y `PrestacionesSeeder` conservan consumidores de tests (`TransicionStagingTest`, `ConDatosMunicipioMadrid`, pruebas de prestaciones). Se retiran del flujo ordinario. Las UO y centros de ejemplo de `UoSeeder` y `CentroSeeder` también se usan en la prueba de transición de staging. Los parámetros de informe de `ParametroInformeSeeder` son un ejemplo específico de Madrid y no figuran en el paquete actual; no se añade configuración municipal de oficio.
- Ejemplos: `AgendaSeeder` crea horarios y slots y modifica el primer tipo de centro; `DocumentosSeeder` crea una plantilla inactiva y repite tipos documentales; `IntervencionSeeder` crea fichas y valoración ASP (consumidor `ConfiguracionTest`). Se conservan para revisar su eventual migración o uso exclusivo como fixture, sin ejecución automática.
- Seis YAML comprobados con `DemoWorldLoader`: `ci_minimo`, `demo_comercial`, `demo_formacion`, `pruebas_agenda`, `pruebas_permisos` (modo histórico reset; requieren organización, territorio y tipos de centro de Madrid) y `demo_ciam` (aditivo, etiqueta `TEST_CIAM`; requiere organización, tipos de centro y centros de Madrid). Todos validan. `DemoWorldBuilder`, `DemoScenarioBuilder`, `DemoActividadBuilder` y `DemoInvariantChecker` mantienen consumidores en constructores y pruebas de mundos; quedan para fase 2. El loader, `demo:validate`, `demo:load`, `demo:reset` y `DemoWorldsPage` son las entradas localizadas. Tests de producción, aditivos, credenciales, loader y paquete municipal cubren esos recorridos. No se localizaron invocaciones directas en los workflows CI, scripts de despliegue ni en Composer; los comandos manuales históricos permanecen documentados.
- Casos especializados para fase 3: `DemoCiamSeeder`, `DemoCiamGuionSeeder`, `DemoCiamConsentimientosSeeder`, `DemoCiamAgendaSemanaSeeder`, `EscenasCiam`, `AgendaCentroPruebaSeeder`, `ConsentimientosPruebaSeeder`, `EncuestasPruebaSeeder` y `HerramientasPruebaAreaJuridicaSeeder`. Consumidores en pruebas CIAM, demo, consentimiento e intervención; revisar el seeder de agenda añadido el 21 dic (DS-2026-12-21-01) en la integración. Instantáneas: comandos `vida:instantanea:{crear,listar,restaurar}`, opciones actuales `--sobrescribir` y `--confirmar`, `GestorInstantaneas`, pruebas `InstantaneaTest` y uso manual del guion CIAM. Sin llamadas de CI ni cambios a la restauración en esta fase. Consumidores externos al repositorio no verificados.

**Implementación (fase 1):** `DatabaseSeeder` llama a `DatosInicialesSeeder`, sin `WithoutModelEvents` para conservar los valores inicializados por el modelo (incluido `TipoDocumental.max_bytes`). Se elimina el problema de arranque sin paquete y se mantiene el guard de producción. `demo:reset` responde con error en todos los entornos y ya no contiene SQL de truncado. `demo:load` explica la indisponibilidad de los mundos históricos. Filament informa del bloqueo sin registrar acciones de reset. La nueva prueba reveló que `getHeaderActions()` devolvía vacío y tampoco registraba las acciones aditivas; se registran ahora explícitamente para las tarjetas existentes, manteniendo la autorización. Sin cambios en roles, permisos, YAML, migraciones y constructores históricos. TF-MUN-14 comprueba los módulos requeridos a través de `PaqueteDelMundo`, y el rechazo del reset mediante las entradas CLI/Filament.

**Validación:** nightly anterior verde (run 51009145315). Conexión efectiva comprobada mediante consulta a PostgreSQL `vida_testing` en 127.0.0.1:5432, con custodia temporal de tests. 32 tests distintos en verde en seis ficheros, tras corregir el registro de Filament y repetir únicamente los afectados (`InstalacionGeneralTest`, `MundosDelPaqueteTest`, `SeedersProduccionTest`, `DatosInicialesSeederTest`, `DemoEnProduccionTest`, `DemoAditivoTest`). TF-MDO-01 falló antes del cambio por depender del tipo de centro `albergue`; comprobado en verde sin municipio y con la configuración general de documentos. TF-MDO-07 comprueba que un paquete completo no crea datos simulados y que el reset no emite TRUNCATE ni modifica centros, UO, códigos municipales o datos ajenos. El test falló al alterar temporalmente el código de salida del bloqueo a éxito y volvió a pasar después de restaurarlo. La acción aditiva monta su modal en Livewire y la de reset no se monta, con los recuentos intactos. Pint de los ficheros modificados, PHPStan de los cinco ficheros con cambios de ejecución, `npm run build`, `php artisan ui:auditar` (sin infracciones) y `git diff --check`, en verde. Instalación funcional aislada mediante tests; la aceptación de una instalación operativa nueva completa queda pendiente.

**Documentación viva:** README actualizado (instalación y disponibilidad de mundos); PD-2026-12-22-01 (`docs/seeders.md`), 02 (runbook) y 03 (manual de administración). No hay cambios en los recorridos profesionales del manual de usuario ni ayuda contextual. Retirado del BACKLOG el fallo de `DatabaseSeeder`; activación del reemplazo, revisión de configuración de ejemplo y transición de los mundos históricos, en fases posteriores. No se han ejecutado restauraciones, cargas ni seeders en staging, ni se ha verificado su estado tras la demo.

## 2026-12-22 — Especificación de mundos y separación de capas

El responsable aprueba la especificación transversal `docs/mundos.md` y sus criterios de aceptación; se enlaza desde el mapa documental y decisiones técnicas §20. Se incorpora el encargo por fases `docs/instrucciones-cli/2026-12-unificacion-mundos.md`; continuidad y pendientes en SESSION/BACKLOG. Decisiones y límites constan en la especificación. Cambio exclusivamente documental, autorizado para master; sin cambios de código, configuración o datos ni ejecución de tests/seeders/restauraciones en staging.

## 2026-12-22 — Mantenimiento continuo de la documentación

Por indicación del responsable, AGENTS incorpora la revisión de los manuales de usuario y administración y del README al inicio y cierre de cada encargo significativo (§6.1). Se comprueba también el impacto en ayuda contextual y guías operativas relacionadas. Las actualizaciones de fuentes protegidas siguen el procedimiento de PD; registrar cambios, propuestas o ausencia de impacto documental al cerrar. Cambio exclusivamente documental, sin tests ni operaciones en entornos.

## 2026-12-22 — README y comienzo del manual vivo

Área: documentación. Encargo del responsable de revisar el README y elaborar el primer borrador del manual. Sin cambios de código, configuración, despliegue ni datos.

- README de la raíz: retirar la tabla de estados obsoleta; revisar requisitos contra CI y manifiestos, BD PostgreSQL aislada, variables y claves de entorno, directorio privado, custodia, centro operativo, cola y planificador y tests acotados acorde con AGENTS. Sustituir el README genérico de Laravel en `vida/` por referencias a las instrucciones únicas del repositorio. Ajustar la guía de despliegue y el runbook para mantener las instrucciones coherentes y evitar detener procesos ajenos.
- Nuevos manuales Markdown: índice y diez capítulos por tareas profesionales, anclas para futura ayuda contextual y primer recorrido de administración funcional con índice de capítulos. Borradores en `docs/manual-usuario/` y `docs/manual-administracion/`; fuentes y estado editorial explícitos. No se incorpora ayuda al código ni se modifican las reglas de AGENTS.
- Enlazar los manuales desde README y mapa documental; registrar en BACKLOG la validación del manual y la instalación limpia pendientes.
- Revisión estática de instrucciones, especificaciones, guías, rutas, menú y enlaces relativos. No se ejecutan migraciones, seeders, instalación, tests, servicios, ni pruebas de navegador o servidor en este encargo documental.

## 2026-12-21 — Demo del CIAM: citas de la semana en las agendas

Área: datos de demo (seeders), con autorización expresa del desarrollador para saltar la congelación (DS-2026-12-21-01). Sin cambios de código de la aplicación ni migraciones.

- `DemoCiamAgendaSemanaSeeder` (`Database\Seeders\Demo\Ciam`): tres citas por profesional con cita y día laborable de la semana en curso, en el CIAM Puente de Vallecas (Lucía Benítez, Beatriz Moya, Marta Iglesias, Elena Rubio, Carmen Ortega) y en el CSS Entrevías (Marta Bellido, Pilar Pérez, Almudena Rosales). Nuria Calvo, ausente toda la semana, se queda sin citas. Se dan con `CitacionService::citarDirecto()` desde la ventanilla (`adm1.ciam`, `adm1.css`), con su solicitud y su evento, y quedan en `demo_world_registros` con `TEST_CIAM`. Es idempotente en la misma semana y otra semana crea las citas de esa semana.
- Escena 4: solo se usan tres de los huecos libres de cada día y ninguno de urgencias. A Lucía Benítez le quedan 12 huecos libres hoy y 12 mañana. Hoy solo se citan huecos que empiezan dentro de una hora o más tarde.
- Las citas son de 30 personas ficticias propias del seeder (18 en el CIAM y 12 en el CSS), adultas y sin Historia Social. No se usan las personas del guion: Carmen y las demás siguen con las citas que el guion da por hechas.
- Lanzado el 21 dic en la base compartida: 30 personas, 120 citas y 120 solicitudes. `demo:ciam:comprobar` sigue con todo ✔ (en local, el aviso de siempre: `credenciales-demo.json` no está).
- TF-AUT-23 (`DemoEnProduccionTest`) incluye el seeder entre los que se niegan en producción (3 tests en verde). Pint y PHPStan del fichero, en verde.
- Decisiones de implementación: personas ficticias en lugar de las del guion; motivo de la solicitud según el cargo de la profesional; los huecos se reparten por tercios del día con un desplazamiento fijo por profesional y día. La instantánea `demo-ciam` **no** se ha recreado: si se restaura, el seeder se vuelve a lanzar después. A las 19:45, `CitaCierreJob` marcará las citas de hoy como pendientes de cierre y avisará a cada profesional, como con cualquier cita real.

## 2026-12-20 — Fase 5 de la revisión documental: interfaz, instalación y demo

Área: documentación, autorización expresa del responsable (master). Sin cambios de código, configuración, paquete municipal, datos o despliegue. Contraste estático sobre rutas, componentes, vistas, manifiestos, seeders, comandos y tests versionados, no verificación en el navegador o servidor.

- README: instalación exclusivamente aislada, PHP 8.5 como CI y servidor (el lock contiene requisitos de PHP 8.4), datos generales, administrador y paquete separados. Corregir la instrucción peligrosa de `demo:reset --world=demo_ciam`: el mundo es aditivo y el comando lo rechaza; otros resets pueden truncar ciudadanos y centros. Recordar que local y staging comparten BD.
- Seeders y runbook: eliminar el inventario duplicado de permisos; referir los roles a su especificación; corregir `vida:crear-admin` (correo y contraseña), configuración municipal y checklist sin recuentos madrileños fijos.
- UI: guías de alta, cabecera/ficha, intervención, plan, plazas, supervisión, autenticación y agenda de supervisión actualizadas, con enlaces a las versiones históricas en Git. Resolver contradicciones comprobadas sobre navegación, autorización, alta, planes y custodia. Corregir referencias del sistema de diseño sin cambiar decisiones visuales. La pantalla de inventario de plazas en Supervisión es todavía un esqueleto; registrar la discrepancia en BACKLOG, no modificar código. Registrar las ideas del diseño de ficha que requieren comprobar vigencia.
- El responsable confirma «Sí, está recreada y comprobada» la instantánea `demo-ciam`; actualizar SESSION y checklist del guion Markdown, mantener el PDF histórico sin regenerar. ChatGPT no ha accedido a staging ni ejecutado operaciones. Sigue congelado el código hasta el 21 de diciembre.
- Solo queda abierta la PD-2026-12-10-03. No se realizan cambios funcionales o arquitectónicos nuevos ni se ejecutan tests de aplicación por esta revisión documental.

## 2026-12-20 — Fase 4 de la revisión documental: mapa y documentos históricos

Área: documentación. El responsable autoriza publicar en master («OK, haz los cambios en el repo»). Sin cambios de código, configuración, datos operativos ni despliegue.

- `docs/documentacion-proyecto.md`: sustitución por el mapa de fuentes normativas, rutas de lectura, especificaciones por módulo, referencias históricas y separación de datos municipales. Se conserva su ruta y se enlaza la versión anterior en Git. AGENTS, README, decisiones técnicas y sistema de diseño remiten al mapa.
- Se identifica la documentación histórica y parcialmente superada en sus cabeceras, conservando el contenido de origen y los enlaces existentes. El plan de evolución de planes, fichas y escalas conserva los apartados normativos referenciados. No se declaran ejecutados planes antiguos ni se reescriben instrucciones de `docs/instrucciones-cli/`. Las referencias de UI complementarias requieren contraste detallado posterior.
- BACKLOG: recuperar las cuestiones abiertas de conservación, límites y posibles hitos de retención documental; revisar duplicidad/ubicación de clases cuando haya necesidad, y valorar publicación de actividades y creación de sesiones en serie. Distinguir las tareas guiadas pendientes de los requisitos v1 ya implementados. Corregir el estado de Escalas y la referencia de sus licencias.
- Prestaciones: confirmar en `GuiaPrestaciones` y `PrestacionesSeeder` que la entrada son los CSV del paquete; corregir la especificación y cerrar PD-2026-12-14-04 (DS-2026-12-20-04). Conservar el PDF y el JSON original como referencias; conservar también el PDF anterior, distinto a nivel de fichero. No se cambia el paquete ni se borra ningún documento histórico.
- Queda abierta PD-2026-12-10-03: guion de pruebas de staging ausente. No ejecutar tests de aplicación por cambios exclusivamente documentales.

## 2026-12-20 — Fase 3 de la revisión documental: consolidación de PD

Área: documentación, autorización expresa del responsable para publicar en master sin código ni configuración. Se revisan las 36 PD abiertas después de la fase 2. Se cierran 34 por incorporación o superación, se mantienen 2 pendientes. Los textos de origen y su trazabilidad se conservan en Git; las instrucciones históricas no se reescriben, salvo la excepción expresa de seguridad.

- Padrón y convivencia: PD-2026-12-10-01/02 y 04–07 incorporadas, adaptadas al paquete municipal y a las decisiones posteriores. PD-10-04 queda superada como propuesta de marco general (en revisión); se documenta el contrato vigente de padrón sin aprobar el marco de integraciones. PD-10-08 superada por AGENTS y la retirada del PHPDoc generado. PD-10-03 abierta: falta el guion de staging citado; ya referenciada en BACKLOG. DS-2026-12-14-07/08 siguen pendientes.
- Encuestas: PD-2026-12-10-09 a 11 y PD-2026-12-11-01 a 03 consolidadas en módulo y tipo de centro: permisos, TF-ESA, NS/NC explícito, gestión tras desactivar y exportación pendiente (DS-2026-12-10-01, DS-2026-12-11-01). No editar instrucciones históricas ni ejecutar tests.
- Consentimientos y requisitos: PD-2026-12-11-04 y PD-2026-12-12-01 a 03 incorporadas en las fuentes de consentimiento, ciudadanía, documentos y centros; nuevo `modulo-requisitos.md`. El responsable confirma conservar la anulación por autor el mismo día sin permiso de revisión adicional (DS-2026-12-20-02); discrepancia de implementación en BACKLOG. Se conserva la distinción de historia vigente/cerrada (DS-2026-12-14-05).
- Portada y planes: PD-2026-12-13-01 a 04 consolidadas (DS-2026-12-13-01/02), incluyendo valoración profesional, interpretación por sección, instrumentos e impresión. PD-13-05 consolidada junto con PD-15-01: seeder de configuración del CIAM retirado; configura el paquete municipal. PD-13-06 superada por el guion completo existente. No aprobar fuentes ausentes por referencia.
- PD-2026-12-14-01: retirada autorizada de la columna de contraseñas de la instrucción histórica (DS-2026-12-20-03); no se reformula el resto de la instrucción, ni se borra el historial ni se cambian cuentas. PD-14-02/03/05 y PD-15-01 a 04 incorporadas y conciliadas en el runbook, seeders y asignación. PD-14-04 abierta: decidir conservación del JSON de referencia, ahora que la carga usa CSV del paquete; no se elimina ningún fichero de referencia.
- PD-2026-12-16-01/02 y PD-2026-12-17-02: documentación de seeders de demo, comprobaciones y guion operativo. La instantánea del 16 dic sigue desactualizada según SESSION (faltan los cambios de Inés y Lucía); no se ha recreado ni restaurado. Se deja el paso pendiente antes de usarla como punto de restauración.
- Validación: revisión documental de fuentes, DS y código asociado en la revisión de master, sin modificar ni ejecutar código, tests, seeders, configuración ni despliegue. Pendientes adicionales de seguridad y operación en BACKLOG; siguiente fase: mapa documental y retirada de documentos obsoletos.

## 2026-12-20 — Fase 2 de la revisión documental: coherencia normativa

Área: documentación. El responsable autorizó expresamente la modificación directa en master y la reformulación de API First (DS-2026-12-20-01). Sigue vigente la congelación de código hasta la demo del 21.

- `principios-vida360.md`, `decisiones-tecnicas.md` y `AGENTS.md`: separar núcleo y configuración municipal, corregir registro de atenciones sin apertura automática de historia, reglas de acceso y protección, versionado, convenciones de código y pruebas, excepciones de borrado expresamente documentadas y geocodificación. Sustituir la decisión técnica temporal de búsqueda por el índice ciego vigente y documentar el mecanismo nativo de cifrado, sin declarar cobertura completa. Mantener BACKLOG como registro único de pendientes.
- `modulo-ciudadania.md`, `modulo-usuarios-permisos.md` y `modulo-tipo-centro.md`: trasladar decisiones de protección aprobadas (DS-2026-12-12-03, DS-2026-12-16-01/02 y precisión del 17 dic); se retiran PD-2026-12-12-04 (en las fuentes vigentes, no en CLAUDE histórico), PD-2026-12-16-03 y PD-2026-12-17-01 del registro de propuestas resueltas. DS-2026-12-17-01 sigue abierta. No se aborda la consolidación general de propuestas de la fase 3.
- `geocodificacion.md`: alinear el ejemplo de selección del proveedor y el uso del simulador con la decisión del 25 nov 2026 (solo tests).
- `api.md`: API First por capacidad y audiencia, no por exposición universal del modelo; el marco general de integraciones sigue pendiente de aprobación.
- `BACKLOG.md`: conservar los pendientes de protección de menores/urgencias, cobertura de cifrado e importación periódica de ficheros de proveedores. Los demás pendientes del §5 de principios ya tenían entrada. Las prioridades y las soluciones de esos trabajos no quedan aprobadas.
- Validación documental: contraste con las especificaciones, decisiones registradas y código de policies, cifrado, índices y geocodificación en la revisión de master; sin cambios de código, tests, configuración, CI ni despliegue. No se ejecutan tests: cambio exclusivamente Markdown.

## 2026-12-20 — Fase 1 de la revisión documental: metodología Codex y BACKLOG único

Área: documentación. Decisiones expresas del responsable del 20 dic: el código propio se escribe en español; se retira `docs/decisiones-pendientes.md` y `BACKLOG.md` queda como registro operativo único. La congelación hasta la demo del 21 afecta al código, no a la documentación.

- `AGENTS.md`: español para los identificadores propios y la documentación, respetando contratos externos; sin renombrados de código en este encargo. Reparto de responsabilidades, fuentes protegidas, procedimiento DS/PD, staging selectivo de Git, tests negativos y límites de ejecución. La lectura del contexto se acota al encargo; `documentacion-proyecto.md` deja de ser referencia normativa de lectura obligatoria hasta sustituirlo por el mapa documental. No se corrigen las contradicciones funcionales o técnicas restantes sin revisión.
- `decisiones-sesion.md`, `propuestas-docs.md` y `decisiones-tecnicas.md` (§5.1 y §6): referencias al procedimiento vigente de `AGENTS.md`. `CLAUDE.md` queda identificado como histórico; no se modifican los hooks existentes. Pendiente evaluar su equivalente en Codex.
- Se contrastaron las 40 filas del inventario retirado (no el total de 34 de su cabecera):
  - 19 con pendientes que se incorporan o precisan por materia en BACKLOG: A-02 (restos), A-03, A-05, I-02, I-03, I-04, C-03, P-02 (revisión de cobertura vigente; no recuperar un stub antiguo), M-01, M-02, M-03, INT-02, INT-03, INT-04, INT-05, INT-06, T-01 (restos), T-04 y T-05. Las prioridades son provisionales y no constituyen aprobación de la implementación.
  - 6 ya cubiertas: A-04, A-07 (se conserva su condición de madurez de datos), INT-01, T-02, T-03 y T-06.
  - 13 resueltas: CIU-CAB, P-01, P-03, R1 a R4 y U1–U5 constan como cerradas; CIU-03, I-01, I-05, I-06 y C-02 quedaron superadas por la implementación de centro activo, objetivos e indicadores, derivaciones, pases de escalas y profesional de referencia en las plazas (TF-CIR-34/35).
  - U-01/U-02 se retiran como planteamiento superado: la policy y los tests actuales de Apunte usan la historia, las anotaciones privadas y los encargos, y no el modelado antiguo de la UO del apunte ni la instrucción de tests desaparecida. No se afirma que los TF-USU-16/17 antiguos se hayan ejecutado; cualquier nuevo caso se revisará contra las reglas de seguridad vigentes.
- Se ajustan las referencias de `documentacion-proyecto.md` y `modulo-solicitudes-expedientes.md` al inventario retirado; se conserva el historial en Git y las referencias históricas en instrucciones e informes. La PD-2026-12-13-01 lleva una nota sobre su parte que ya no procede.
- `SESSION.md` recoge la tarea documental sin alterar el estado ni los siguientes pasos de la demo. Solo ficheros Markdown; no se ejecutan tests de aplicación ni acciones de despliegue. El workflow CI/CD ignora cambios exclusivamente documentales.

## 2026-12-19 — Workflow PHPDoc retirado (CI)

Área: CI. `.github/workflows/phpdoc.yml` (27 jun 2026) falló en todas sus ejecuciones semanales (15): llamaba a `./vendor/bin/phpdoc` y phpDocumentor no estuvo nunca en `composer.json`. Además, la verificación salía en verde sin ejecutar nada (`| tee` ocultaba el error) y el paso que debía regenerar el documento de código estaba sin escribir. Retirado por decisión del desarrollador, que borra a mano el documento generado (desfasado desde el 19 jun). Los tipos ya los vigila PHPStan nivel 6 en cada push.

## 2026-12-19 — Suite nocturna en verde: tres fallos del 18 y 19 dic (tests, núcleo)

Área: tests. La suite nocturna falló el 18 dic (run 50249552214: 1 error, 2 fallos) y el 19 (run 50458975546: 2 fallos).

- **`SupervisionTest::sidebar_sin_plazas_no_muestra_item_plazas`:** seguía exigiendo que «Aprobaciones» no estuviera en el menú; desde `da197408` (17 dic) está, con contador. Ahora lo exige, y el PHPDoc (también el de TF-SUP-B03) cuenta el cambio.
- **TF-MUN-23 (`SinDatosMunicipalesEnNucleoTest`):** dos comentarios del 17 dic nombraban el CIAM en el núcleo (`PlanPage::crearNuevoPlan()` y `GestorInstantaneas::restaurarBase()`). Reescritos sin el nombre.
- **`CitasTest::tf_con_32_flujos_internos_rechazan` (Consentimientos; intermitente, solo el 18):** `CiudadanoFactory` generaba la fecha de nacimiento con `fake()->date('Y-m-d', '-18 years')`, que mide con el reloj real y no ve `Carbon::setTestNow()`. Con el escenario de citas en el 6 oct 2026, María podía nacer entre el 7 oct y el 18 dic de 2008 y tener 17 años: el requisito para menores la bloqueaba. Ahora `dateTimeBetween('1970-01-01', now()->subYears(18))`, mayor de edad en la fecha del test. La ventana crecía cada día desde la fecha simulada y alcanzaba a cualquier test con fecha pasada y condición de edad.
- En verde los tres ficheros (54 tests). Pint, limpio.

## 2026-12-17 — Demo del CIAM: Lucía Moreno asignada al CSS Entrevías (datos de la demo)

Área: datos de la demo (`DemoCiamGuionSeeder`). Petición del desarrollador: Lucía Moreno Gil salía «Sin centro asignado».

- **`DemoCiamGuionSeeder::luciaAsignadaAlCss()`:** asignación manual de Lucía al CSS Entrevías desde el 1 sep 2026 (clave `ciam_demo.lucia.asignacion_centro`). A mano y no por domicilio: los datos territoriales de staging no sirven; la asignación geográfica queda para la segunda versión del entorno de demo, que partirá de los seeders comunes y los de Madrid (BACKLOG).
- **Acceso:** la asignación a un centro no entra en ninguna regla de acceso (policies, `AmbitoUoScope`, buscador): ts1.css sigue sin ver a Lucía (escena 3). Cambia solo lo que se enseña: su centro en la ficha, la cabecera y la Historia Social, el orden de centros al derivar y los requisitos de sus centros.
- **Test:** `DemoCiamTest::guion_completa_lo_que_falta_y_es_idempotente` comprueba la asignación vigente, que ts1.css no puede ver a Lucía **[negativo]** y que relanzado no la duplica. En verde `DemoCiamTest` (7).
- **Staging:** lanzado el seeder (simulación primero). Creó la asignación y las dos sesiones del grupo de Inés, que faltaban: tras la restauración no se habían relanzado. `demo:ciam:comprobar`, todo ✔. **La instantánea `demo-ciam` sigue siendo la del 16 dic:** hay que volver a crearla (SESSION).

## 2026-12-17 — La restauración de instantáneas aguanta las migraciones posteriores (transversal)

Área: puntos de restauración (`vida:instantanea:restaurar`). Al restaurar `demo-ciam` en staging, `pg_restore` falló: «cannot drop constraint centros_pkey … protecciones_ciudadano_centro_id_foreign depends on it». `pg_restore --clean` solo borra lo que el volcado conoce, y la migración del 16 dic (`protecciones_ciudadano.centro_id`), posterior a la instantánea, había añadido una clave foránea a `centros`. La transacción se deshizo: la base no cambió y la web no se quedó en mantenimiento.

- **`GestorInstantaneas::restaurarBase()`:** `pg_restore` convierte antes el volcado a SQL (si no lo puede leer, la base no se toca) y `psql --single-transaction -v ON_ERROR_STOP=1` lo carga después de `VACIAR_PUBLIC`: un bloque que borra en cascada las extensiones, tablas, vistas, secuencias, funciones y tipos del usuario en `public`. No se borra el esquema `public`: en staging es del propietario de la base (`postgres`) y `vida_user` no podría. Los dos ficheros SQL temporales van en la carpeta de la instantánea y se borran siempre.
- **Tests** (`InstantaneaTest`): TF-INST-07 (una tabla creada después de la instantánea con clave foránea a una tabla del volcado; antes fallaba igual que en staging) y TF-INST-08 **[negativo]** (un volcado cortado no toca la base). En verde los ocho. Pint y PHPStan, limpios.
- **Ensayo con datos reales** en una base aparte (`vida_prueba_restaurar`, borrada al terminar): con el estado actual de staging cargado, el volcado de `demo-ciam` se aplica sin errores y la deja como el 16 dic (6 sesiones del grupo de Inés, migraciones hasta `2026_12_15_100001`, `pg_trgm` y `unaccent` recreadas).

## 2026-12-17 — La supervisión llega a las solicitudes de acceso a personas protegidas (Supervisión, Mensajes)

Área: usabilidad, acceso a protegidas (RN-18). Ensayo de la demo del CIAM: una TS del CSS pidió acceso a una persona protegida del CIAM, la directora recibió la alerta y la reconoció, pero no encontraba dónde concederlo. La pantalla existía (Supervisión → Aprobaciones, pestaña «Accesos a expedientes») y ya le listaba la solicitud, pero no tenía entrada en el menú y la alerta no enlazaba a ella.

- **Menú** (`RegistroMenu`): entrada «Aprobaciones» en Supervisión, con contador en tono de alerta (`MenuOperativo`, clave `aprobaciones`): solicitudes de acceso que el usuario resuelve (`ResolucionAccesoProtegido::pendientesPara()`) más solicitudes de rol (`UsuarioRol::resolublesPor()`), lo mismo que lista la pantalla.
- **Alerta** (`EnlaceOrigenAlerta`): la de `AccesoProtegido` enlaza a Aprobaciones con «Ver origen», con la misma regla que la de solicitud de rol (`supervision.panel`). Cierra la entrada del BACKLOG «Ver origen en las alertas de `AccesoProtegido`», que esperaba a que hubiera pantalla.
- **Tests** (`AprobacionesAccesoProtegidoTest`, fallaban antes): TF-APR-01 (entrada y contador; **[negativo]** la supervisión de otro centro no la cuenta y quien no supervisa no tiene la entrada) y TF-APR-02 (de la alerta a Aprobaciones y la aprobación; el contador vuelve a 0). En verde además `BandejaTodosLosRolesTest`, `ContadorDerivacionesTest`, `SuperficieEncargoTest`, `AccesoTest` (Agenda), `PermisosTest` (Comunitaria) y `ActivacionTest` (Encuestas). Pint, PHPStan y `ui:auditar`, limpios.
- **No cambia:** el bloque «Aprobaciones pendientes» del inicio de Supervisión sigue con las solicitudes de rol solamente.

## 2026-12-17 — La Historia Social sin «Ficha completa» (Intervención)

Área: usabilidad. Petición del desarrollador, a continuación de «Volver a la persona»: la ficha se abre desde la cabecera, así que el botón «Ficha completa» de la Historia Social sobra.

- **`ciudadano-page.blade.php`:** fuera la fila de encima del nombre, que solo tenía ese botón y un TODO de un menú ⋯ sin entrada en el BACKLOG.
- **Test:** TF-CAB-21 bis comprueba además que la Historia Social no muestra «Ficha completa» ni enlaza a la ficha. En verde `CabeceraPersonaTest` (27) y `FichaPersonaInterfazTest` (7); `ui:auditar` sin infracciones.

## 2026-12-17 — «Volver a la persona», igual en la ficha, la Historia Social y el plan (Ciudadanía, Intervención)

Área: usabilidad, navegación a la cabecera de la persona (C7). Propuesta del desarrollador del 17 dic: la vuelta era distinta en cada página (enlace gris sin aspecto de enlace en la ficha; el mismo enlace en la Historia Social, pero debajo de la banda de planes; migas de pan con el nombre en el plan, que llevaban a la Historia Social y no a la cabecera).

- **Componente `<x-op.volver-a-persona :ciudadano-id>`** (`resources/views/components/op/volver-a-persona.blade.php`): botón `btn btn-outline-primary` de tamaño medio con la flecha y «Volver a la persona», a `ciudadania.ciudadano.cabecera`. Solo clases de Bootstrap: nada nuevo en el catálogo.
- **Ficha:** el botón sustituye al enlace, arriba a la izquierda; el nombre sigue siendo el `h1`, ahora con `fs-4` en lugar de la clase `h4`.
- **Historia Social:** el botón va en la primera fila de la página, a la izquierda del de escribir un mensaje y encima de la banda «Planes de la persona»; sale de la columna de datos.
- **Plan:** el botón sustituye a las migas de pan en la barra fija superior. Desde el plan ya no hay enlace directo a la Historia Social (el camino es la cabecera); en el alta del plan sigue «Volver a la Historia Social».
- **Test:** TF-CAB-21 bis (`CabeceraPersonaTest`): en las tres páginas el primer enlace es el botón, a la cabecera, outline primario y sin `btn-sm` ni `btn-lg`; el plan no tiene migas de pan; el `h1` de la ficha lleva el nombre y no la clase de otro encabezado. Fallaba antes del cambio. En verde `CabeceraPersonaTest` (27), `NavegacionTest` (22), `ResumenPersonaTest` (5) y `FichaCiudadanoPageTest` (18). `npm run build` y `ui:auditar` sin infracciones; Pint y PHPStan limpios.
- **No cambia:** el nombre en la Historia Social y en el plan sigue siendo un `div` del resumen compartido (en el plan está dentro de la tarjeta «Datos de la persona»); esas dos páginas siguen sin `h1` (BACKLOG).

## 2026-12-17 — Demo del CIAM: dos sesiones por venir del grupo de Inés (datos de la demo)

Área: datos de la demo (`DemoCiamGuionSeeder`). Petición del desarrollador durante el ensayo: en la escena 7 no se podía prescribir el grupo «Cuerpo, cuidados y malestar» porque sus seis sesiones están celebradas y «Prescribir recurso» solo ofrece sesiones programadas desde hoy.

- **`DemoCiamGuionSeeder::sesionesFuturasGrupoMalestares()`:** dos sesiones programadas del grupo, el 22 y el 23 de diciembre de 17:00 a 18:30, sin inscritas (claves `ciam_demo.taller_malestares.sesion_2026-12-22` y `_2026-12-23`). Van en el seeder del guion y no en `DemoCiamSeeder`, para que el mundo base siga con seis sesiones y las prescripciones de Inés no cambien.
- **Test:** `DemoCiamTest::guion_completa_lo_que_falta_y_es_idempotente` comprueba las dos sesiones, sin inscritas, y que al relanzarlo sigue habiendo ocho. En verde `DemoCiamTest` (7 tests).
- **Staging:** lanzado el seeder (antes en simulación: solo crea las dos sesiones). Sesiones 89 y 90, con 10 plazas de prescripción libres cada una. **La instantánea `demo-ciam` no las tiene:** ver SESSION.
- **Propuestas:** PD-2026-12-17-02 (escena 7, paso 2 del guion). **BACKLOG:** lo prescrito desde el plan, en la página del plan.

## 2026-12-17 — El PIA de entrada directa daba 404 al elegir el tipo (Intervención)

Área: plan de intervención, alta desde la pantalla. Error `ERR-9AY3GCFX` en staging (guion de la demo del CIAM): `ts1.ciam` abría el PIA de la historia 1006, de la UO del CSS Entrevías, y la actualización de Livewire al elegir el tipo devolvía 404. Sin migraciones ni permisos.

- **Causa:** `PlanPage::crearNuevoPlan()` buscaba la historia con `HistoriaSocial::findOrFail()`, con `AmbitoUoScope`. Una historia de otra UO sin plan en curso en el CIAM queda fuera del ámbito hasta que existe el PIA, así que la búsqueda fallaba justo antes de crearlo. El selector de tipos (`tiposPlanes`) y el servicio (`PlanDeIntervencionService::crear()`) ya la buscaban sin ámbito; el test de entrada directa (TF-CIR-06) solo pasaba por el servicio.
- **Arreglo:** la historia se busca con `withoutGlobalScope(AmbitoUoScope::class)`. El acceso ya lo autoriza `mount()` (`AccesoExpediente::historia()`) y las reglas de apertura siguen en el servicio. `historiaId` pasa a `#[Locked]`, para que no se pueda cambiar desde el navegador después de esa autorización.
- **Tests** (`PlanCentroTest`): TF-CIR-06 bis (PIA de entrada directa desde la pantalla con la historia en otra UO; fallaba antes del arreglo) y TF-CIR-06 ter **[negativo]** (`historiaId` no se cambia desde el navegador). En verde, además, `AbrirPlanTest`, `PlanTipoTest`, `PeriodicidadDefectoTest`, `InstrumentosPlanTest`, `UsuarioSinCentroTest` y los `PantallasTest` y `AccionesTest` de Consentimientos. Pint y PHPStan de lo tocado, limpios.
- **Demo del CIAM:** no cambian datos; la instantánea `demo-ciam` sigue valiendo.

## 2026-12-17 — Quien marcó la protección solo la retira mientras sigue actuando con la persona (Ciudadanía)

Área: autorización (B11). Hallazgo 1 (gravedad alta) del informe de calidad del 17 dic: desde `48437d73`, quien hizo la última marca la retiraba sin más comprobación. Decisión de Francisco del 17 dic, que precisa DS-2026-12-16-02 sin anularla. Sin migraciones ni permisos nuevos.

- **`CiudadanoPolicy::desmarcarProtegida()`** (`6452a457`): la supervisión adscrita al centro de la marca sigue igual (sin centro en la marca, la dirección del centro de la historia). Quien hizo la última marca la retira solo si cumple a la vez: (1) `historia.acceder`; (2) adscrita al centro de la marca (o, si la marca no tiene centro, al de la historia principal); (3) responsable o participante activa (`participantesActivos()`, sin `fecha_fin`) del plan más reciente de la persona en ese centro, en cualquier estado. El plan más reciente se busca en el método privado `actuaEnElUltimoPlanDelCentro()`, sin `AmbitoUoScope`, sin los planes con baja lógica y ordenado por `created_at` e `id` descendentes (no por `fecha_inicio`); solo cuenta esa fila, aunque sea una versión nueva sin los participantes de la anterior. El servicio y el componente Livewire no cambian: ya preguntan a la policy.
- **Tests** (`1d47e7fb`, `ProteccionPersonaTest`): TF-BLQ-65 (plan cerrado, la retira, también por el servicio), 66 **[negativo]** (sin `historia.acceder`: la policy y el servicio la rechazan), 67 **[negativo]** (adscripción al CIAM cerrada), 68 **[negativo]** (el plan pasa a otra responsable), 69 **[negativo]** (plan más nuevo del mismo centro de otra persona, aunque con `fecha_inicio` anterior; y plan de otro centro con la marca en el CSS; con participación en el más reciente del centro de la marca, sí), 70 (la dirección del CIAM la retira desde la ficha; la del CSS, no), 71 (marca sin centro: participante del plan más reciente del centro de la historia, sí; **[negativo]** quien no está en él, no; la dirección de la historia, sí), 72 **[negativo]** (participación con `fecha_fin`, no; reabierta, sí).
- **Negativos comprobados**, quitando cada pieza de la policy y relanzando el fichero: sin `historia.acceder` fallan 66 y 70; sin `adscritoA()`, 67; sin la comprobación del plan, 68, 69, 71 y 72; con `participantes()` en lugar de `participantesActivos()`, 72; con el plan más antiguo en lugar del más reciente, 69.
- **TF-BLQ-27 bis ajustado:** la marca antigua de Marta la hizo `psicologoNorte`, que no es responsable ni participante de `pisoMarta`. Con la regla nueva ya no podría retirarla; el test lo añade como participante del plan, que es el caso que quería probar (quien la marcó y sigue con ella). La regla no se rebaja. El resto de TF-BLQ-27 bis pasa sin cambios.
- **En verde** `ProteccionPersonaTest` (14 tests, 79 aserciones). Pint y PHPStan de lo tocado, limpios; sin entradas nuevas en el baseline.
- **Propuestas:** PD-2026-12-17-01 (`docs/modulo-ciudadania.md` §6.3, la frase de la retirada; completa PD-2026-12-16-03).
- **Decisiones:** nota en DS-2026-12-16-02 con la decisión del 17 dic; abierta **DS-2026-12-17-01** (marca sin centro de una persona sin historia, donde nadie puede retirarla, y planes antiguos sin `centro_id`; mientras tanto, solo la vía de la supervisión).
- **Demo del CIAM:** no cambia. `ts1.ciam` marca a Carmen desde su PIA y es su responsable, así que puede retirarla; `dir.ciam`, también.

## 2026-12-17 — Dependencias: Guzzle 7.19.1 y nette/php-generator 4.2.5 (transversal)

Área: dependencias PHP. El hook de seguridad bloqueó el commit de la retirada de la protección: `composer audit` daba dos avisos publicados el 16 y 17 dic, PKSA-m2sm-vwsc-j9wy (`guzzlehttp/guzzle` < 7.19.1, cabecera Proxy usada como proxy HTTP en CLI) y PKSA-255c-td5d-vgjc (`nette/php-generator` < 4.2.5, la usa `filament/support`).

- `composer update guzzlehttp/guzzle nette/php-generator --with-dependencies`: Guzzle 7.18.0 → 7.19.1, `guzzlehttp/psr7` 2.13.7 → 2.13.8, `nette/php-generator` 4.2.4 → 4.2.5. Solo cambia `composer.lock`; no se republican assets.
- `composer audit`: sin avisos. En verde `EpobConectaPadronConectorTest` e `ImportacionCallejeroTest` (cliente HTTP, 14 tests).

## 2026-12-16 — Retira la protección quien la marcó o la dirección de su centro (Ciudadanía)

Área: autorización (B11). Decisión del desarrollador DS-2026-12-16-02: «Debe retirarla quien la ha marcado»; y si no está, la dirección de su centro.

- **Migración** `2026_12_16_100001_add_centro_id_to_protecciones_ciudadano_table` (Ciudadanía): `protecciones_ciudadano.centro_id`, opcional, centro desde el que se marcó o se retiró. Las filas anteriores no se rellenan (historial inmutable).
- **`ProteccionCiudadanoService`** guarda ese centro. Es el centro de la persona (historia o plan en curso) al que está adscrito quien actúa, y si hay varios, su centro activo. Si no está adscrito a ninguno, el de la historia; sin historia (alta VVG), su centro activo. `ProteccionCiudadano` lo admite y lo audita.
- **`CiudadanoPolicy::desmarcarProtegida()`:** retira quien hizo la última marca o la dirección (supervisión adscrita) del centro de esa marca. La dirección del centro de la historia ya no retira lo que marcó otro centro. Para las marcas sin centro (todas las de antes de hoy, también las de la demo) y las protegidas sin registro, quien la marcó o la dirección del centro de la historia.
- **Tests:** TF-BLQ-27 bis en `ProteccionPersonaTest` (la psicóloga del CIAM y su dirección retiran; **[negativo]** la dirección del CSS y la referencia no; con una marca nueva desde el CSS cambia quién; marca antigua sin centro). Negativo comprobado: sin el cambio, falla. En verde `ProteccionPersonaTest`, `DemoCiamTest` y `Consentimientos/DatosInicialesTest` (17 tests). Pint y PHPStan limpios.
- **Propuestas:** PD-2026-12-16-03 ampliada con la retirada; escena 2 de PD-2026-12-16-02.
- **Staging:** la migración la aplica el despliegue; la restauración de `demo-ciam` también.

## 2026-12-16 — Marca la protección quien trabaja con la persona desde un plan de su centro (Ciudadanía)

Área: autorización (B11). Decisión del desarrollador DS-2026-12-16-01: una TS del CIAM puede marcar como protegida a una persona del CIAM con la que esté trabajando, aunque su historia sea del CSS, porque una víctima puede pasar por un CIAM antes que por un CSS. Sin migraciones ni permisos nuevos.

- **`CiudadanoPolicy::marcarProtegida()`:** además de intervención que gestiona a la persona y de la dirección del centro de su historia, marca intervención (`historia.acceder`) adscrita al centro de un plan no cerrado de la persona (`AmbitoUsuario::leePorPlan()`, la misma idea que la lectura F3-3 y RN-17). Genérico: no nombra el CIAM. No da la edición de la ficha. Retirar la protección no cambia: solo la dirección del centro de la historia (abierto en el BACKLOG si la del centro del plan también).
- **Demo:** la escena 2, paso 7 funciona como dice el guion. Comprobado contra la base en una transacción deshecha: `ts1.ciam` no puede marcar a Carmen; con un PIA suyo en el CIAM, sí; `aux1.ciam`, no.
- **Tests:** TF-BLQ-26 bis en `ProteccionPersonaTest` (psicóloga de otro centro con un plan en curso de la persona marca desde la ficha; **[negativo]** sin plan, con el plan cerrado, la dirección solo con supervisión y desmarcar). Negativo comprobado: sin el cambio, falla. El fichero en verde (5 tests). Pint y PHPStan limpios.
- **Propuestas:** PD-2026-12-16-03 (`docs/modulo-ciudadania.md` §6.3) y la escena 2 de PD-2026-12-16-02, actualizada.

## 2026-12-16 — Datos de la demo del CIAM, paso 6 y cierre: instantánea `demo-ciam`

Área: demo del CIAM (staging). Instrucción `docs/instrucciones-cli/2026-12-datos-demo-ciam.md`, paso 6 y cierre. Sin código ni migraciones.

- **Alba:** el desarrollador lanzó `DemoCiamConsentimientosSeeder` como `www-data`, primero en seco. Alba Herrera Moreno queda con consentimiento otorgado (hoja firmada en la custodia, en `/srv/vida/documentos`, en la subcarpeta de los dos primeros caracteres de la clave) y PIA infantil.
- **Contraseñas:** `credenciales-demo.json` de la copia de staging era la plantilla, con las 59 contraseñas vacías. El desarrollador puso las de los 8 usuarios del guion, `ts1.css` y `admin` incluidos. Las de `psicologa.infantil.ciam` y `admin` no eran las de la base y, a petición suya, se cambiaron en la base por las del fichero.
- **`demo:ciam:comprobar`:** todo ✔ (22 comprobaciones).
- **Paso 6:** instantánea `demo-ciam` creada por el desarrollador el 16 dic en `/var/backups/vida/instantaneas/demo-ciam` (9,5 MB, 7 s), base `vida`, commit `2a15663e`, última migración `2026_12_15_100001_amplia_codigos_territoriales`.
- **Propuestas:** PD-2026-12-16-01 (`docs/seeders.md`: `DemoCiamGuionSeeder`, `demo:ciam:comprobar` y las instantáneas) y PD-2026-12-16-02 (guion: checklist, escenas 1, 2 y 3).
- **BACKLOG:** fuera Alba, la contraseña de `ts1.css`, el domicilio y el pie del documento y el doble número de los objetivos; entra la decisión de la escena 2, paso 7.

## 2026-12-16 — Suite nocturna: `demo:ciam:comprobar` sin slugs ni nombres de Madrid (demo del CIAM)

Área: paquete de Madrid (consola) y seeders `Demo\Ciam`. La suite nocturna del 16 dic (run 49803024509) dio 2 fallos de 2810, los dos de `ComprobarDemoCiamCommand` (paso 5): TF-PFE-32 (slugs de tipos de plan y códigos de escala en `app/`) y TF-MUN-16 («Entrevías» en `app/`).

- **`Database\Seeders\Demo\Ciam\GuionDemoCiam`**, nueva: lo que el guion da por hecho (centros, Mesa, usuarios con roles y centro, tipos de plan y escalas de cada escena). El comando lo lee de ahí y ya no repite ningún dato; `EscenasCiam` y `DemoCiamGuionSeeder` toman de ahí el CIAM, el CSS y la Mesa. Así el seeder y la comprobación tienen una sola fuente, entre los datos y no en el código de la aplicación.
- **Tests:** en verde `SinLogicaEspecificaTest`, `NucleoSinMadridTest`, `DemoCiamTest` y `SinDatosMunicipalesEnNucleoTest` (16 tests). Negativo: con el comando anterior, TF-PFE-32 y TF-MUN-16 fallaban (run nocturno). `demo:ciam:comprobar` sale igual que antes contra la base. Pint y PHPStan de lo tocado, limpios.

## 2026-12-16 — Dependencias: Symfony 7.4.27, laravel-medialibrary 11.25.0 y phpdotenv 5.8.1 (transversal)

Área: dependencias PHP. El hook de seguridad bloqueó el commit de la corrección de la suite nocturna: `composer audit` daba 34 avisos en 9 paquetes, publicados el 16 dic (`spatie/laravel-medialibrary`, `symfony/error-handler`, `html-sanitizer`, `http-foundation`, `http-kernel`, `mailer`, `mime`, `routing` y `vlucas/phpdotenv`).

- `composer update spatie/laravel-medialibrary "symfony/*" vlucas/phpdotenv --with-dependencies`, con `symfony/translation`, `clock` y `css-selector` sujetos a `^7.4`: sin ellos, subían a la 8. Todo Symfony queda en la 7.4 (7.4.26 o 7.4.27); medialibrary 11.23.8 → 11.25.0, phpdotenv 5.8.0 → 5.8.1 y sus dependencias. Solo cambia `composer.lock`; no se republican assets.
- `composer audit`: sin avisos. En verde `RecuperacionContrasenaTest` y `VigilanciaSistemaTest` (correo, 13 tests) y `SinLogicaEspecificaTest`.

## 2026-12-15 — Datos de la demo del CIAM, paso 5: `demo:ciam:comprobar`

Área: paquete de Madrid (consola) e instantáneas. Instrucción `docs/instrucciones-cli/2026-12-datos-demo-ciam.md`, paso 5.

- **`demo:ciam:comprobar`** (`app/Municipios/Madrid/Console/ComprobarDemoCiamCommand.php`): de solo lectura. Lo hace todo dentro de una transacción que se deshace siempre, también el PDF que genera, así que no escribe nada. Recorre la tabla del paso 4.2 y responde ✔ o ✘ con el motivo, por escena. Si hay algún ✘, termina con código 1.
- **Qué comprueba:**
  - los 8 usuarios del guion: que existen, roles, centro, que no están desactivados y que la contraseña de `credenciales-demo.json` es la suya (si el usuario no está en el fichero, ⚠; nunca muestra contraseñas);
  - Carmen sin nada en el CIAM (historia, planes, citas) y sin proteger, con PISO activo de `ts1.css`, que es su referencia;
  - huecos libres de `ts1.ciam` en los 3 próximos días hábiles;
  - Lucía protegida, con sus tres planes y dos E-EIIM con valoración;
  - Alba con consentimiento otorgado y PIA infantil;
  - Nerea sin consentimientos y con los dos requisitos activos;
  - el taller para adolescentes con una sesión futura con plazas en la que Nerea aún no está inscrita;
  - Inés con PIA, seis sesiones, encuesta y dos pases;
  - la Mesa con contactos y reunión cerrada con acuerdos, y la sensibilización con asistentes por sexo;
  - accesos de al menos dos profesionales a Lucía;
  - la CMGB inactiva;
  - el catálogo del CIAM sin números delante;
  - el PDF del PIA psicológico de Lucía, generado como su psicóloga: contiene la calle y no contiene `{{` ni «1. 1.».
- **Dónde vive:** en el paquete de Madrid, porque el núcleo no puede nombrar el CIAM (TF-MUN-23). Se registra solo, como `madrid:territorio:traducir`.
- **Instantáneas:** qué comprobaciones lanza la restauración al terminar es ahora configurable (`vida.instantaneas.comprobaciones`). Los tests de instantáneas solo lanzan la suya, porque `demo:ciam:comprobar` falla sobre la base de tests. Además, el commit del manifiesto salía `null` al crear la instantánea como `www-data`, porque git rechaza un repositorio de otro propietario; ahora se lee con `-c safe.directory=*`.
- **Staging (15 dic):** con `DemoCiamGuionSeeder` lanzado, todo ✔ menos Alba, pendiente de `DemoCiamConsentimientosSeeder` como `www-data`.
- **Tests:** en `DemoCiamTest`, «comprobar dice que está bien y que no sin escribir»: ✔ en las escenas cargadas, nada escrito y sin contraseñas en la salida. **[negativo]** Con Carmen protegida, su línea sale ✘ con el motivo. En verde `InstantaneaTest` (6 tests) y `SinDatosMunicipalesEnNucleoTest` (4 tests).

## 2026-12-15 — Datos de la demo del CIAM, paso 4: `DemoCiamGuionSeeder`

Área: demo (seeders `Demo\Ciam`). Instrucción `docs/instrucciones-cli/2026-12-datos-demo-ciam.md`, paso 4, con el guion `docs/guion-demo-ciam-2026-12-21.md`.

- **`Database\Seeders\Demo\Ciam\DemoCiamGuionSeeder`**, nuevo, con la etiqueta `TEST_CIAM`. Es idempotente y admite `CIAM_DEMO_DRY_RUN=1`. Completa lo que `DemoCiamSeeder` no dejaba como dice el guion:
  - **`abogada.ciam` con intervención** (guion §1): se revoca la asignación de `consulta_profesional` del 16 nov (fin hoy, inactiva), se le da `intervencion` y spatie queda igual que `usuario_rol` (tenía los dos roles).
  - **Objetivos sin «N. »** (paso 3.3, en la base): en el catálogo de los tipos de plan del paquete del CIAM y en los objetivos ya copiados a sus planes.
  - **Escena 6:** el «Taller «Relaciones sanas» para chicas adolescentes», de acceso libre y con 12 plazas, con sesiones el 23 y el 30 dic y el 13 ene. El requisito salvable de autorización para menores ya era del centro.
  - **Escena 8:** dos contactos más en la Mesa de Igualdad, y lecturas de la historia de Lucía por `ts1.ciam` (20 nov), `psicologa.ciam` (9 dic) y `abogada.ciam` (11 dic). Las registra `AccesoExpediente::historia()`, como al abrirla, y quedan como `acceso_restringido` porque Lucía está protegida.
- **Lo que no hace:** la escena de Alba sigue en `DemoCiamConsentimientosSeeder`, que guarda la hoja en la custodia y se lanza como `www-data`.
- **Lo que no cambia de regla (para el guion):**
  - Escena 1, paso 5: recepción del CIAM (`aux1.ciam`) **sí ve la ficha** de Lucía Moreno, porque es una protegida de su propio centro (F4-1). No ve su Historia Social. Las iniciales solo salen a quien no puede verla, por ejemplo recepción de otro centro.
  - Escena 2, paso 7: **ninguna profesional del CIAM puede marcar protegida a Carmen**. `marcarProtegida` exige gestionar su historia (la del CSS) o dirigir su centro (el CSS). Abrir un PIA no da gestión de la historia. Pueden `ts1.css` y la dirección del CSS. Simulado en una transacción deshecha.
  - Escena 3: con el PIA del CIAM abierto y Carmen protegida por `ts1.css`, `ts1.css` sigue viendo su ficha, la historia, su PISO y el PIA del CIAM, y recepción del CIAM su ficha.
- **Tests:** en `DemoCiamTest`, «guion completa lo que falta y es idempotente», con la abogada y la Mesa como están en staging y objetivos numerados. En verde los 6 tests del fichero.

## 2026-12-15 — Datos de la demo del CIAM, paso 2 (corrección): TF-MUN-23 y comprobaciones de demo genéricas

Área: sistema. La suite completa lanzada a mano sobre `09bf5ba1` (run 49660904932) dio 1 fallo de 2807: TF-MUN-23 encontró «ciam» en tres comentarios del núcleo (la ruta de la instrucción en `GestorInstantaneas` y en `config/vida.php`) y en la constante `demo:ciam:comprobar` de `InstantaneaRestaurarCommand`.

- Los comentarios citan la instrucción sin su ruta.
- La restauración ya no nombra un comando concreto: al terminar lanza todos los comandos registrados que se llamen `demo:<nombre>:comprobar`, y termina con error si alguno falla.
- TF-INST-06, nuevo: una comprobación de demo que falla hace fallar la restauración. En verde `InstantaneaTest` (6 tests) y `SinDatosMunicipalesEnNucleoTest` (4 tests).
- En esa misma ejecución, el paso nuevo instala `pg_dump` 18.7 en el runner y `InstantaneaTest` pasa en el CI.

## 2026-12-15 — Datos de la demo del CIAM, paso 3: objetivos del CIAM sin el número del bloque

Área: paquete de Madrid (servicio CIAM). Instrucción `docs/instrucciones-cli/2026-12-datos-demo-ciam.md`, paso 3.

- **3.1 y 3.2, ya hechos:** el domicilio del documento del plan (`cdd85dc3`, TF-PFE-36) y el marcador `{{ numero_pagina }}` del pie (`f1630d15`, TF-PFE-37) se arreglaron el 14 dic, en las correcciones de los informes 11-14 (tarea 5). El pie lleva una sola numeración («pág.») y ningún `{{`. No se cambia nada.
- **3.3, en el paquete:** quitado el «N. » del principio de los 105 objetivos con número de `servicios/ciam/tipos_plan.yaml` (PIA psicológico, infantil, de familiares y de orfandad). El resto del texto se conserva («Restablecer la seguridad psicológica — Reducir…»), y también el orden.
- **3.3, en staging (pendiente):** hay 105 objetivos de catálogo y 4 de planes que siguen numerados. Se corrigen después de la instantánea de seguridad (paso 1), con el seeder de la demo del paso 4.
- **Tests:** en `ConfiguracionCiamTest`, el primer objetivo del PIA psicológico se espera ya sin número, y ningún objetivo de los tipos del CIAM empieza por número. En verde `ConfiguracionCiamTest` (8 tests) y `DemoCiamTest` (5 tests).

## 2026-12-15 — Datos de la demo del CIAM, paso 2: puntos de restauración (`vida:instantanea:*`)

Área: sistema (comandos de consola). Instrucción `docs/instrucciones-cli/2026-12-datos-demo-ciam.md`, paso 2. El paso 0 (verificación) se informó en la sesión, sin cambios.

- **Comandos:** `vida:instantanea:crear {nombre} [--sobrescribir]`, `vida:instantanea:restaurar {nombre} [--confirmar]` y `vida:instantanea:listar`. La lógica está en `App\Services\Instantaneas\GestorInstantaneas`.
- **Qué guarda**, en `VIDA_INSTANTANEAS_RUTA/<nombre>/` (por defecto `/var/backups/vida/instantaneas`):
  - `base.dump`: `pg_dump -Fc --no-owner --no-privileges` de la conexión por defecto;
  - un `tar.gz` por carpeta;
  - `manifiesto.json`: fecha, commit, última migración, base, entorno, carpetas, tamaño y sha256 de cada fichero.
  La instantánea se escribe en una carpeta al lado y solo al final ocupa su sitio, así que una creación fallida no estropea la anterior.
- **Restauración:**
  - se niega en producción, si la base del manifiesto no es la de la conexión y si una suma de comprobación no coincide;
  - pide escribir el nombre, salvo con `--confirmar`;
  - pone la aplicación en mantenimiento (503 propio), desempaqueta las carpetas al lado de las actuales, corta las demás conexiones, lanza `pg_restore --clean --if-exists --no-owner --single-transaction` y cambia las carpetas;
  - después lanza `migrate --force`, `optimize:clear` y `queue:restart`, da escritura al grupo en `storage` y `bootstrap/cache` (`chmod -R ug+rwX`), levanta la aplicación y lanza las comprobaciones de demo (ver la corrección siguiente).
- **Decisiones que no estaban en la instrucción:**
  - **Documentos.** En staging, los de la custodia están fuera de `storage/app` (`DOCUMENTOS_RUTA=/srv/vida/documentos`), así que la instantánea guarda también el disco `documentos`: `storage.tar.gz` y `documentos.tar.gz`. Si una carpeta está dentro de otra, no se guarda dos veces.
  - **Orden.** Las carpetas se desempaquetan **antes** de tocar la base: si el tar está roto, ni la base ni los ficheros cambian. La instrucción ponía `pg_restore` primero.
  - **Configurable** en `config/vida.php` (`instantaneas`): ruta, carpetas, mantenimiento, comandos de después y binarios. Los tests apagan el mantenimiento y los comandos de después, que en paralelo afectarían a los demás procesos.
  - **Usuario.** En staging los documentos son de `www-data` con permisos 700, así que los comandos se lanzan como `www-data` (`sudo -u www-data php artisan …`). La instrucción decía «el usuario del despliegue», pero `jupiter` no puede leerlos.
- **CI:** la suite nocturna instala el cliente de PostgreSQL 18, porque el `pg_dump` del runner es anterior al servidor `postgres:18`.
- **Tests:** `tests/Feature/Sistema/InstantaneaTest.php`, TF-INST-01 a 05:
  - crear y restaurar con un dato y un fichero cambiados entre medias;
  - negativa en producción **[negativo]** y con un manifiesto de otra base **[negativo]**: comprobado que los dos fallan sin su comprobación;
  - un tar cortado a mitad no vacía `storage/app` ni toca la base;
  - confirmación al sobrescribir y al restaurar, y nombre no válido.
  Usan `pg_dump` y `pg_restore` reales sobre la base de tests, sin la transacción de `RefreshDatabase`. Los 5 en verde.

## 2026-12-15 — Separación del municipio de Madrid, tarea 4.8 (CIAM-6): los domicilios del mundo «Prueba CIAM», en su YAML

Área: demo (mundos aditivos). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 4.8, segunda parte (CIAM-6, molesta). Cierra la fase 4.

- **Qué pasa al YAML:** las 14 calles reales de Puente de Vallecas (antes la constante `CALLES` de `DemoMundoAditivoBuilder`) y el municipio de las direcciones (antes `'Madrid'` fijo en `direccion_texto` y `municipio`). Están en `demo_ciam.yaml`, clave nueva `domicilios: { municipio, calles: [{ tipo_via, nombre_via, codigo_postal }] }`, en el mismo orden. Como cada usuaria elige su calle con su semilla, **los datos que crea el mundo no cambian**.
- **`DemoWorldLoader`:** pasa `domicilios` a la configuración. En un mundo aditivo con escenarios, la exige con municipio y al menos una calle con sus tres campos. La comprobación va después de la de `tipo_plan`, así que los mensajes de los demás rechazos no cambian.
- **Lo que ya estaba en el YAML:** el centro (`existentes.centros`, buscado por nombre) y el tipo de plan (`tipo_plan: pia`) ya salían del YAML.
- **Lo que se queda, por ser escenarios con lógica propia del CIAM:**
  - el mapa escenario → clase `Ciam*` del constructor;
  - `Scenarios/Ciam*.php`;
  - `AgendaCentroPruebaSeeder` y `ConsentimientosPruebaSeeder`. Estos dos no los carga ningún YAML: son seeders sueltos de datos de prueba de staging para el CIAM, con su centro, sus correos `*.ciam@vida.local` y `municipio = 'Madrid'`. Llevarlos a un YAML sería otro mecanismo y no estaba en la instrucción.
  - Están fuera del recorrido de TF-MUN-23, que no mira los seeders de demo.
- **Tests:**
  - Nuevo, `tests/Feature/Demo/DomiciliosMundoTest.php`:
    - «Prueba CIAM» declara Madrid y las 14 calles en el orden de la antigua constante;
    - un mundo con escenarios sin `domicilios`, o con la lista de calles vacía, se rechaza.

    Negativo: sin la validación, el segundo falla.
  - En verde, con sus asertos sin cambiar: `DemoAditivoTest` (los 16 `tf_demo_ciam_*`, que construyen el mundo entero: 100 usuarias, planes y actividades), `MundosDelPaqueteTest`, `PlanEntradaDirectaTest` y `DemoEnProduccionTest`.

## 2026-12-15 — Separación del municipio de Madrid, tarea 4.8 (CIAM-8): el CIAM fuera de los comentarios del núcleo

Área: comentarios y textos de ayuda (Intervencion, Centro, Ciudadania, Agenda, Filament). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 4.8, primera parte (CIAM-8, cosmético).

- Los comentarios y ayudas que ponían el CIAM como ejemplo hablan ahora de la opción que decide:
  - `admite_entrada_directa`, «puerta alternativa de entrada», en `TipoPlanResource` (ayuda visible), `TipoPlan`, `PlanDeIntervencion` (L185 y L417), `MisCasosPage` y `MisCasosQuery`;
  - `inscripcion_libre` en `AsignacionCentroService` y `FichaCiudadanoPage`;
  - «centro especializado» o «centro de violencia de género» en `AmbitoUsuario`, `CabeceraPersona` y `TipoCita`;
  - un nombre neutro en el ejemplo de `PendientesSalida`.
- **Más de lo que listaba la instrucción:** también `CargaConsentimientos` (L20) y la cabecera de `RolesSugeridosCargoSeeder` («el mundo demo CIAM»). El recurso `RequisitoAccionResource` se hizo en la tarea 3.8.
- **TF-MUN-23** busca también «CIAM», como palabra: la subcadena aparece en `ConvivenciaMiembro`, `CompetenciaMunicipal` y `AdvertenciaModoAgenda`. El negativo comprueba que lo detecta en un comentario y que no lo detecta en `UnidadConvivenciaMiembro`.
- Ningún test compara esos textos.

## 2026-12-15 — Separación del municipio de Madrid, tarea 4.6: organización

Área: Organizacion, seeders. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 4.6 (ORG-3, ORG-4, ORG-6, ORG-8). Sin cambios de código en este punto: lo que faltaba se hizo antes.

- **ORG-3:** `TiposUnidadOrganizativaSeeder` sigue en el camino general como vocabulario editable, y el paquete puede añadir tipos. Desde la tarea 2.11 son nueve, con `coordinacion` y `servicio`. Las UO `css`/`especializada` de `DemoWorldBuilder` las arregló la tarea 2.7.
- **ORG-4 y ORG-6:** las cabeceras de `CargosSeeder`, `RolesSugeridosCargoSeeder` y `ColectivosProtegidosSeeder` ya no nombran Madrid (tarea 1.3). La de `TiposRelacionProfesionalSeeder` se corrigió en la tarea 3.8.
  - **Anotado, sin cambiar:** `RolesSugeridosCargoSeeder` casa los cargos por **nombre** (`Cargo::where('nombre', …)`, L52). `DemoWorldBuilder` (L195 a L206) busca cargos y el tipo de relación con `LIKE` («%Trabajador%», «%Coordinador%», «%Auxiliar%Servicios%», «%Funcionario%»). Un municipio con otros nombres de cargo se queda sin sugerencias de rol y sin esos datos de demo.
- **ORG-8:** hecho en la tarea 3.8. Los placeholders de `UnidadOrganizativaResource`, `gestor-unidades-organizativas.blade.php` y `EstiloInformeResource` dicen «Centro de Servicios Sociales Norte». `UoSeeder` (desarrollo, árbol de Madrid) no se toca.

## 2026-12-15 — Separación del municipio de Madrid, tarea 4.5: lo que se deja como está

Área: geocodificación, Padrón, auditoría. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 4.5. Sin cambios de código.

- **TER-10:** `callejero_portales` conserva la forma del fichero de Madrid (`cod_ndp`, `cod_via`, `clase_via`, `particula_via`, `tipo_numero`; `CallejeroPortal`, `TipoNumeroCallejero`). Otro municipio traduce su callejero a esa forma en su importador (tarea 3.3).
- **TER-13:** los simuladores con datos de Madrid (`MockGeocodificador`, `HabitantesInventados`, los domicilios de `config/padron.php`) son de tests y demo. Siguen en la lista de excepciones de TF-MUN-23.
- **LEG-2, LEG-3 y OTR-4:** la auditoría los da por correctos. Son el motor de consentimientos genérico, la cabecera neutra del PDF del plan y la vigilancia del callejero.
- **OTR-1:** lo resuelve `vida:crear-admin` (`CrearAdminCommand`, tarea 1 del 11 al 14 dic).
- PD-2026-12-15-04: el párrafo correspondiente de la documentación del paquete.

## 2026-12-15 — Separación del municipio de Madrid, tarea 4.3: códigos de barrio y sección más largos

Área: Organizacion (territorio), validador del paquete. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 4.3 (TER-5).

- **Migración nueva** `Modules/Organizacion/database/migrations/2026_12_15_100001_amplia_codigos_territoriales.php`: `barrios.codigo` de 3 a 10 caracteres, `barrios.codigo_en_distrito` de 2 a 5, y `secciones_censales.codigo_en_distrito` de 3 a 5. No toca datos y conserva los índices únicos. `distrito_id` sigue siendo obligatorio. `down()` devuelve los tamaños, y falla si ya hay códigos más largos.
  - No se ha lanzado `migrate` en local, porque la BD es la de staging: la aplica el despliegue.
- **Validador:** barrio `codigo` hasta 10 y `codigo_en_distrito` hasta 5. Nuevo: el número de sección dentro del distrito, hasta 5.
- **TF-MUN-18 ampliado** (`TerritorioPaqueteTest`): un barrio `01120` (número 120) y una sección de número `1004` se cargan tal cual. Negativo: sin la migración, la carga falla con «value too long for type character varying(3)».
  - En verde: los otros casos de TF-MUN-18, `ValidarPaqueteTest`, TF-ASG-01 a 03 y TF-MUN-11.
- PD-2026-12-15-03: la documentación del paquete dice que un municipio sin distritos usa el distrito `01`, como el INE. Recoge también los adaptadores de la tarea 4.2.

## 2026-12-15 — Separación del municipio de Madrid, tarea 4.2: el conector del Padrón de Madrid, al paquete

Área: Ciudadania (Padrón), paquete de Madrid. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 4.2 (TER-12).

- **Qué se mueve:** los cuatro ficheros del conector ePob/Conecta (`EpobConectaPadronConector`, `PeticionEpob`, `LectorRespuestaEpob`, `FalloIntegracionEpob`). Pasan con `git mv` de `Modules/Ciudadania/app/Services/Padron/Conectores/EpobConecta/` a `app/Municipios/Madrid/Padron/` (espacio de nombres `App\Municipios\Madrid\Padron`). La instrucción decía seis ficheros; en el repositorio había cuatro.
- **Configuración:** la sección `epob_conecta` de `config/padron.php` pasa a `config/municipios/madrid.php`, clave `padron`, con las mismas variables `PADRON_EPOB_*`. Allí, `conector_padron` da la clase. La clave de caché del token no cambia.
- **Registro:**
  - `PadronService::CONECTORES` solo tiene el simulador.
  - `PadronService::conectores()` añade el del paquete cargado (`adaptadores.padron`, y su clase en `conector_padron`) con **el mismo identificador**, `epob_conecta`.
  - El manifiesto de Madrid pasa de `padron: null` a `padron: madrid`, y el validador rechaza un nombre sin conector.
- **Conducta:** con el paquete de Madrid cargado, `padron.conector = epob_conecta` funciona como antes. Sin paquete, ese conector no existe y la consulta da «Padrón no configurado», como pasa con el importador del callejero en la tarea 3.3. Staging usa el simulador (migración `2026_12_10_100001`), así que no le afecta.
- **Tests:**
  - Nuevo, `tests/Feature/Municipios/PadronPaqueteTest.php`:
    - `epob_conecta` solo existe con el paquete de Madrid declarado;
    - el manifiesto lo declara;
    - un nombre desconocido no valida.

    Negativo: con ePob otra vez en `CONECTORES`, el primer caso falla.
  - `EpobConectaPadronConectorTest` (TF-PAD-11 a 18): cambian solo los imports y la clave de configuración de su `setUp`; los asertos no cambian.
  - En verde: los tests del Padrón (`PadronServiceTest`, `AltaPadronTest`, `ConvivientesPadronTest`, `PanelPadronTest`, `MockPadronConectorTest`), TF-MUN-19 y `ValidarPaqueteTest`.
  - TF-MUN-23 pierde las dos excepciones del conector. `config/padron.php` sigue exceptuado solo por el simulador (TER-13).

## 2026-12-15 — Separación del municipio de Madrid, tareas 4.4, 4.7 y 4.9: tres preguntas

Área: prestaciones, plan, configuración. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, fase 4. Sin cambios de código: cada tarea pide solo una pregunta.

- DS-2026-12-15-01 (4.4, PRE-3): qué lista de objetivos generales de las prestaciones manda, la del seeder o la de la Guía. Incluye las dos listas lado a lado.
- DS-2026-12-15-02 (4.7, ORG-7 y ORG-9): si las etiquetas visibles «Compromisos del Ayuntamiento» y «PISO firmado» pasan a un término neutro o a la configuración, o se quedan. Las tablas, los modelos y los códigos no se renombran en ningún caso.
- DS-2026-12-15-03 (4.9, OTR-3): idioma y zona horaria. Se ha visto que `timezone` está fijo en UTC sin variable de entorno y que nada convierte a hora peninsular; está en el contexto de la pregunta. No se toca nada.

## 2026-12-15 — Corrección: docblock apilado en `GeocodificadorService` (suite nocturna manual)

Área: geocodificación. La suite nocturna lanzada a mano tras la fase 3 (run 49567127292) dio 1 fallo en 2797 tests: TF-QC-32 (`DocblocksEstructuralesTest`).

- En la tarea 3.6 el docblock de `usaCallejeroLocal()` quedó entre el de `proveedorActivo()` y su método, así que había dos docblocks seguidos. Cada uno vuelve a estar sobre su método; el código no cambia.
- `DocblocksEstructuralesTest` en verde.

## 2026-12-15 — Separación del municipio de Madrid, tarea 3.8: nada de Madrid fuera del paquete (TF-MUN-23)

Área: arquitectura, textos del núcleo. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 3.8 (E.11 de la auditoría). Cierra la fase 3.

- **TF-MUN-23** (`tests/Feature/Arquitectura/SinDatosMunicipalesEnNucleoTest.php`):
  - **Qué busca:** «28079», «madrid.es», «Vallecas», «Entrevías», «SAMUR», «Línea Madrid» y «Madrid», sin distinguir mayúsculas.
  - **Dónde:** en `app/`, `Modules/*/app`, `Modules/*/resources`, `resources/`, `config/`, `routes/`, los seeders de los módulos y los del camino general (`DatosInicialesSeeder` y los que llama, sacados de su código).
  - **Qué no recorre:** `app/Municipios/Madrid/` y `config/municipios/`.
  - **Recorrido propio:** el de `SinLogicaEspecificaTest` es privado y mira otras carpetas; no se fusionan.
- **Excepciones, por fichero y con su motivo:**
  - los simuladores de TER-13: `MockGeocodificador`, `HabitantesInventados` y `config/padron.php`. Este último también lleva la sección ePob;
  - los dos ficheros del conector ePob, hasta la tarea 4.2;
  - las líneas de comentario o PHPDoc que dicen «ej:».

  Una prueba comprueba que cada fichero exceptuado existe, para retirar el que sobre.
- **Decisión no prevista en la instrucción:** antes de buscar, el escáner quita el nombre del documento `docs/instrucciones-cli/2026-11-callejero-madrid.md`, que citan seis `@see`. Es una referencia a un documento, no un dato, y `docs/` no se toca. Es un literal exacto, no un comodín.
- **Negativo:**
  - el escáner detecta cada literal en un texto de prueba;
  - un «Madrid» añadido a `routes/console.php` hace fallar TF-MUN-23;
  - «Ej: samur-social» fuera de un comentario se detecta.
- **Textos corregidos para dejarlo en verde:**
  - Las citas «(separación del municipio de Madrid, tarea …)» de los comandos y servicios del paquete y de `DatosInicialesSeeder` pasan a «(separación del municipio, tarea …)».
  - PHPDoc de `CallejeroPortal`, `TipoNumeroCallejero`, `Distrito`, `ConfiguracionService` («Ayuntamiento de Ejemplo»), `SeleccionDomicilio`, `ServicioEmergenciaPreautorizado` (los servicios los declara el paquete) y `OrganizacionSeeder`.
  - Los ejemplos de código INE de `ResultadoGeocodificacion` y `SeccionCensal` describen la forma (municipio, distrito y sección) en lugar de dar uno de Madrid. Así `rg 28079 app Modules/*/app config routes` no encuentra nada, como pide el cierre de la fase.
  - **ORG-8, adelantado de la tarea 4.6:** los placeholders y ayudas «CSS Vallecas», «Centro de Servicios Sociales de Vallecas» y «Centro de Servicios Sociales Arganzuela» pasan a «Centro de Servicios Sociales Norte». Están en `UnidadOrganizativaResource`, `EstiloInformeResource` y `gestor-unidades-organizativas.blade.php`.
  - Más textos:
    - la ayuda del slug de `ServicioEmergenciaResource` («Ej: emergencia-social»);
    - el PHPDoc de `RequisitoAccionResource`, que es CIAM-8 de la 4.8;
    - la cabecera de `TiposRelacionProfesionalSeeder`, que es ORG-6 de la 4.6.
- `ui:auditar` en verde tras `npm run build`. No hay test que compare esos textos.

## 2026-12-15 — Seeders de desarrollo de Madrid fuera de los módulos

Área: seeders (Organizacion, Centro, Documentos). Preparación de la tarea 3.8, en su propio commit.

- **Qué se mueve:** `DistritosSeeder`, `UnidadesTerritorialesSeeder` y `ServiciosEmergenciaSeeder` (Organizacion), `CentroSeeder` (Centro) y `ParametroInformeSeeder` (Documentos). Todos sembraban datos de Madrid en el camino de desarrollo (`DatabaseSeeder`), no en el general.
  - Pasan con `git mv` a `database/seeders/Municipios/Madrid/`, donde ya estaban `ConfiguracionMadridSeeder` y `CatalogoTiposCentroSeeder`.
  - Cambia el espacio de nombres a `Database\Seeders\Municipios\Madrid`; las clases se llaman igual.
- **`ParametroInforme`:** sus valores de ejemplo son de Madrid («Madrid», `www.madrid.es`, 010). `DocumentosSeeder` ya no lo llama: lo llama `DatabaseSeeder` justo después, así que el orden del camino de desarrollo no cambia.
- **Imports actualizados:** `DatabaseSeeder`, `TransicionStagingTest` y `ConDatosMunicipioMadrid`. `CentroSeeder` importa `CatalogosCentroSeeder`, que antes estaba en su mismo espacio de nombres.
- **Sin cambio de datos:** no se ha lanzado `db:seed`, porque la BD local es la de staging. Las cinco clases cargan con el autoload.
- **En verde:**
  - TF-MUN-12 y `DatosInicialesSeederTest`;
  - TF-CIE-22 (seeders de desarrollo en producción) y `InstalacionGeneralTest`;
  - `UnidadesTerritorialesTest` y `AmbitoTerritorialTest`;
  - `SinContrasenasEnElRepositorioTest` y `SinLogicaEspecificaTest`.

## 2026-12-15 — Separación del municipio de Madrid, tarea 3.7: textos del domicilio sin «Madrid»

Área: domicilio (Ciudadania, Filament). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 3.7 (TER-14, cosmético).

- `domicilio-callejero.blade.php`: «domicilios fuera de {municipio}» y «Callejero oficial de {municipio}», con el municipio de `IdentidadMunicipio` que pasa `DomicilioCallejero::render()`. Sin municipio configurado, «fuera del municipio» y «Callejero oficial del municipio». «Ninguna vía del callejero municipal contiene…».
- `CampoDomicilioCallejero` (Filament): la ayuda dice «callejero municipal». Los PHPDoc de los dos campos y el comentario de `NormalizarDireccionJob` hablan del municipio.
- Sin test propio, como dice la instrucción. `DomicilioCallejeroTest` en verde sin cambiar asertos: ninguno compara esos textos. `ui:auditar` en verde tras `npm run build`.

## 2026-12-15 — Separación del municipio de Madrid, tarea 3.6: la importación semanal del callejero, solo con importador

Área: geocodificación, planificador, cargador. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 3.6 (TER-9, TER-11).

- **Criterio compartido**: `GeocodificadorService::usaCallejeroLocal()` dice si el proveedor activo es el callejero local. Lo usan la vigilancia (`ComprobacionCallejero`, que antes comparaba `configuracion_sistema('geocoder.proveedor')` con `'callejero'`) y la importación semanal. La vigilancia no cambia de conducta: `VigilanciaSistemaTest` y `VigilanciaComprobacionesTest` siguen en verde.
- **`ImportadoresCallejero::importacionSemanalActiva()`**: hace falta el callejero como proveedor y que el paquete cargado declare un importador.
- **`routes/console.php`**: `callejero:importar` sigue declarado los domingos a las 04:30, con `->when(...)` sobre ese método. El cierre se evalúa al ejecutar, no al leer el fichero, que también se lee sin base de datos. El comentario ya no dice «de Madrid».
- **TER-11**: la migración `2026_11_25_100004` no se toca.
  - El módulo `configuracion` del cargador crea `geocoder.proveedor` con el geocodificador que declara el manifiesto (`adaptadores.geocodificador`; en Madrid, `callejero`) cuando la clave no existe o está vacía. La descripción es neutra: «callejero municipal».
  - Si la clave ya tiene otro valor no la cambia, y sale como «distinta del paquete».
- **Efecto en una instalación nueva de Madrid**: tras cargar el paquete el proveedor es `callejero`. Hasta la primera importación, las direcciones no se normalizan y la vigilancia avisa de que no consta ninguna importación, que es lo que ya hacía con el proveedor puesto. En staging la clave ya existe y no cambia.
- **Tests**:
  - TF-MUN-22 (`tests/Feature/Municipios/ImportacionCallejeroProgramadaTest.php`): el evento del planificador no pasa sus filtros sin paquete cargado, ni con Madrid cargado y `proveedor = ninguno`. Con Madrid y `callejero`, sí.
  - Más casos de TF-MUN-22: cargar el paquete crea la clave con la descripción neutra, y con `ninguno` puesto a mano no la cambia y la lista como distinta.
  - Negativo: sin el `->when(...)`, el primer caso pasa los filtros y TF-MUN-22 falla.
  - TF-MUN-11 declara `geocoder.proveedor = callejero` como clave nueva de la configuración.
  - En verde: TF-MUN-11, 12, 13 y 19, `DatosInicialesSeederTest` y `CentroMinimoFuncionalTest`, que cargan la configuración del paquete.

## 2026-12-15 — Separación del municipio de Madrid, tarea 3.5: el código postal de la provincia configurada

Área: geocodificación (parser de direcciones). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 3.5 (TER-8).

- `ParserDireccion` recibe por constructor la provincia (las dos primeras cifras del código INE) y solo reconoce los códigos postales que empiezan por ella. Sin provincia, reconoce cualquier código postal español (01 a 52 seguido de tres cifras).
  - La configuración no se lee dentro del parser: la pasa el contenedor (`AppServiceProvider`, `bind` con `IdentidadMunicipio::codigoIne()`). Los dos geocodificadores, que se resuelven con el contenedor, la reciben. En Madrid (28) la conducta no cambia.
- El PHPDoc de `DireccionAnalizada::$codigoPostal` ya no dice «de Madrid (28xxx)».
- **Tests**:
  - TF-MUN-21 (`tests/Feature/Municipios/CodigoPostalProvinciaTest.php`): con `codigo_ine = 08019`, «Carrer de Mallorca 1, 08013 Barcelona» da `08013` y «…, 28013 Madrid» no da nada. Sin código INE se extraen los dos, y uno de la «provincia» 53 no.
  - `tests/Unit/MockGeocodificadorParserTest.php` construye el simulador sin el contenedor: su «Dado» pasa ahora `new ParserDireccion('28')`. Sin provincia, `no_extrae_codigo_postal_si_no_empieza_por_28` fallaba porque se reconocía 08001. El aserto no cambia.
  - Negativo: con `/\b(28\d{3})\b/` fijo, TF-MUN-21 falla en el primer caso.
  - En verde: `GeocodificadorCallejeroTest`, TF-MUN-20, `DomicilioCallejeroTest`, `AsignacionPorCallejeroTest`, `DireccionObserverTest` y `MockGeocodificadorParserTest`.
- **Nota sobre la tarea 3.4**: el commit `3e176666` (`PaqueteCargado`) se llevó por error el `git mv` del geocodificador sin el cambio de nombre de la clase. En ese commit el autoload no encuentra `CallejeroMadridGeocodificador`. Lo arregla el siguiente (`235747a4`), y los dos se subieron juntos. No se reescribe la historia; solo importa a quien haga checkout o bisect sobre `3e176666`.

## 2026-12-15 — Separación del municipio de Madrid, tarea 3.4: el geocodificador del callejero, del municipio configurado

Área: geocodificación. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 3.4 (TER-7).

- `CallejeroMadridGeocodificador` pasa a **`CallejeroLocalGeocodificador`** (`git mv`). El identificador sigue siendo `callejero`, así que `geocoder.proveedor` de staging no cambia.
  - Consumidores actualizados: `GeocodificadorService`, `SeleccionDomicilio`, `NormalizarDirecciones` y el comentario de `config/geocodificacion.php`.
- **Localidad**: se compara con las formas normalizadas de `localidades` del manifiesto del paquete cargado. Si no declara ninguna, con `IdentidadMunicipio::municipio()`. Sin ninguna de las dos, toda localidad escrita queda fuera.
- **Mensajes y resultado**: los mensajes dicen «Fuera del municipio de {municipio} (…)» y «El código postal … no es del municipio de {municipio}». `resultadoDePortal()`, que usa también el autocompletado, devuelve el `municipio` de `IdentidadMunicipio`, o null si no está configurado. El PHPDoc ya no dice «del Ayuntamiento de Madrid».
- **Tests**:
  - `FicheroCallejeroDePrueba::declararPaqueteMadrid()` pone también `municipio = Madrid`. Ningún aserto de `GeocodificadorCallejeroTest`, `AsignacionPorCallejeroTest`, `NormalizarPendientesCallejeroTest` ni `DomicilioCallejeroTest` cambia. En `GeocodificadorCallejeroTest` cambia el nombre de la clase.
  - TF-MUN-20 (`tests/Feature/Municipios/GeocodificadorMunicipioTest.php`): con `municipio = Getafe` y un portal de la calle de Toledo, «…, Getafe» se normaliza con `municipio = Getafe`, y «…, Madrid» da «Fuera del municipio de Getafe (Madrid).».
  - TF-MUN-20 no carga ningún paquete: las localidades salen del nombre configurado, que es el caso de reserva, porque en el repositorio solo está el paquete de Madrid. El caso con paquete (`localidades: [madrid]`) lo cubren los tests del callejero.
  - Negativo: con `['madrid']` fijo en la comparación de la localidad, la dirección de Getafe se rechaza y TF-MUN-20 falla.

## 2026-12-15 — `PaqueteCargado`: el manifiesto del paquete municipal de la instalación

Área: paquetes municipales (compartido). Preparación de la tarea 3.4, en su propio commit.

- `App\Services\Municipios\PaqueteCargado` da el manifiesto del último paquete cargado (`MunicipioPaquete::ultimo()`), o null si no hay ninguno o ya no está en el repositorio. También el adaptador que declara (`adaptador($tipo)`) y sus `localidades`.
- `ImportadoresCallejero` (tarea 3.3) lo usa en lugar de leer el manifiesto por su cuenta, sin cambio de conducta: TF-MUN-19 y `ImportacionCallejeroTest` en verde.

## 2026-12-15 — Separación del municipio de Madrid, tarea 3.3: importador del callejero por municipio

Área: geocodificación (callejero), paquete de Madrid. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 3.3 (TER-6).

- **Núcleo**:
  - `ImportadorCallejeroInterface` (`app/Services/Geocodificacion/Callejero/`) da la fuente (`recursoVigente`, `descargar`, `versionDe`) y entrega las filas con la forma de `callejero_portales`, o null por cada fila ilegible.
  - `ImportadorCallejero` se queda con lo común: la transacción, la escritura por lotes, el umbral de descartadas y `callejero_importaciones`. Pide las filas al importador del paquete cargado y conserva `importar($ruta, $version, $origen)`, que usan los tests.
  - `ImportadoresCallejero` resuelve qué importador toca: el que declara `adaptadores.importador_callejero` en el manifiesto del último paquete cargado (`MunicipioPaquete::ultimo()`). Su clase se lee de `config/municipios/<nombre>.php` (clave `importador_callejero`).
- **Madrid**: `App\Municipios\Madrid\Callejero\ImportadorCallejeroMadrid` reúne las columnas del conjunto 200075, la lectura en Windows-1252, la regla del código de barrio y la fuente CKAN (`FuenteCallejero`, que se retira). Ningún dato cambia.
  - El prefijo de la sección se lee de `IdentidadMunicipio`. Sin código INE, la importación falla con mensaje y no deja secciones sin prefijo.
- **Configuración**: los ids CKAN y el tiempo de descarga salen de `config/geocodificacion.php` a **`config/municipios/madrid.php`**. Elegí ese fichero y no el manifiesto porque es configuración del adaptador, no dato del municipio, y porque así la clase del importador y su fuente quedan juntas. `geocodificacion.php` conserva el umbral de descartadas y el de similitud.
- **Manifiesto de Madrid**: `adaptadores.importador_callejero: madrid`. El validador rechaza un importador declarado que no exista.
- **`callejero:importar`**:
  - Usa el importador del paquete cargado. Sin paquete cargado, o si este no declara importador, termina con error, sin ninguna petición HTTP y sin tocar nada.
  - **Consecuencia en staging**: mientras no se lance allí `vida:municipio:cargar madrid` (la transición, PD-2026-12-14-05), la importación semanal del domingo falla con ese mensaje. La copia del callejero que ya hay se conserva.
- **Tests**:
  - `FicheroCallejeroDePrueba::declararPaqueteMadrid()` es el «Dado» de los seis ficheros de test del callejero (`ImportacionCallejeroTest`, `GeocodificadorCallejeroTest`, `CentroCallejeroTest`, `NormalizarPendientesCallejeroTest`, `AsignacionPorCallejeroTest` y `DomicilioCallejeroTest`): registra el paquete `madrid` como cargado y pone `codigo_ine = 28079`. Ningún aserto cambia, y los seis pasan.
  - TF-MUN-19 (`tests/Feature/Municipios/ImportadorCallejeroPaqueteTest.php`): sin paquete cargado, y con un paquete cuyo importador no existe, `callejero:importar` sale con 1, sin peticiones (`Http::fake` + `assertNothingSent`) y sin filas en `callejero_importaciones`. Un manifiesto con un importador desconocido no valida.
  - Negativo: con `?? app(ImportadorCallejeroMadrid::class)` en el comando, TF-MUN-19 falla porque sale la petición al portal.
  - `ImportacionCallejeroTest` línea 105 tiene un error de PHPStan que ya existía (`assertNotNull` sobre un `Carbon`). `tests/` no se analiza en el CI y no lo toco aquí.

## 2026-12-15 — Separación del municipio de Madrid, tarea 3.2: el territorio con columnas del proyecto

Área: Organización (territorio), paquete de Madrid, validador. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 3.2 (TER-3).

- **CSV del paquete con columnas del proyecto**: separador `;` (lo exige el validador), UTF-8 sin BOM, fin de línea LF.
  - `barrios.csv`: `codigo`, `codigo_distrito`, `codigo_en_distrito`, `nombre`.
  - `secciones_censales.csv`: `codigo_ine` (10 cifras), `codigo_distrito`, `codigo_barrio`, `codigo_en_distrito`.
  - `distritos.csv` ya tenía columnas propias (`codigo`, `nombre`, `latitud`, `longitud`) y no cambia.
  - Cada CSV lleva el valor tal cual se guarda: `codigo_en_distrito` de una sección es «1», no «001».
- **Traducción desde el formato de Madrid**: `App\Municipios\Madrid\Territorio\TraductorTerritorioMadrid` y el comando `madrid:territorio:traducir` (`app/Municipios/Madrid/Console/`, registrado con `withCommands` en `bootstrap/app.php`).
  - Lee `territorio/fuentes/barrios.csv`, el fichero del Ayuntamiento, movido con `git mv` desde `territorio/`, y `territorio/fuentes/secciones_censales.topojson`.
  - Ahí quedan las cabeceras nativas, la regla de Sol (número de barrio = última cifra del código) y el prefijo, que lee del manifiesto del paquete.
  - Se vuelve a lanzar cuando el Ayuntamiento publique otra versión. `fuentes/LEEME.md` lo explica.
  - El script que en septiembre sacó `secciones_censales.csv` del TopoJSON no estaba en el repositorio. El traductor lo rehace desde `COD_SECCIO` (distrito y sección).
- **Mismos datos**: comprobado fila a fila contra lo que daba el cargador de antes. Son 131 barrios y 2.462 secciones, con los mismos códigos, números dentro del distrito, nombres y relaciones.
- **`CargaUnidadesTerritoriales`** lee las columnas del proyecto: ya no tiene `28079`, `substr` del código ni la regla de Sol. Sigue creando solo lo que falta.
- **Validador**:
  - exige las columnas exactas de `barrios.csv` y `secciones_censales.csv`;
  - comprueba que cada código INE de sección tiene 10 cifras y empieza por el `codigo_ine` del manifiesto;
  - limita `codigo` de barrio a 3 caracteres y `codigo_en_distrito` a 2, el esquema de hoy (TER-5, tarea 4.3).
  - El fichero de barrios del paquete roto (TF-MUN-07) pasa a las columnas nuevas con el mismo fallo sembrado.
- **Tests**:
  - TF-MUN-18 (`tests/Feature/Municipios/TerritorioPaqueteTest.php`, con el paquete de prueba `tests/fixtures/municipios/un_distrito/`): un municipio de un solo distrito con los barrios 110 y 111, números 10 y 11, se carga con los códigos tal cual.
  - Más casos: un `barrios.csv` con las cabeceras del Ayuntamiento no valida, y los CSV de Madrid son la traducción exacta de sus fuentes.
  - Negativo: con `codigo_en_distrito => substr($codigo, 2)` de vuelta en el cargador de barrios, TF-MUN-18 falla (quedan «0» y «1» en vez de «10» y «11»).
  - En verde: TF-ASG-01 y 02, TF-MUN-06 a 12, 24 y el resto de `tests/Feature/Municipios` que carga el territorio.
- **PD-2026-12-15-02**: `docs/modulo-asignacion.md` §2.1 (el prefijo INE, de la configuración; la carga, del paquete con columnas del proyecto).

## 2026-12-15 — Separación del municipio de Madrid, tarea 2.11 (2 de 2): la estructura del Área desde la RPT

Área: paquete municipal de Madrid, cargador y validador. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.11 (D5).

- **Datos**: `organizacion/uo.yaml` y `centros/centros.yaml`, copiados de nuevo de `docs/referencia/madrid/` en `3c6c4adf`. Los copió Francisco con `cp`; comprobado con `cmp` que son idénticos a la referencia.
  - **97 UO** con el código de 8 dígitos de la RPT o del organigrama. Ya no hay códigos `MAD-UO-…` ni UO provisionales.
  - En los 290 centros solo cambia la UO (comprobado campo a campo): **115 tienen otra**, 114 pasan a un Departamento del Área y el CIAM pasa a la DG 10215895.
  - Ninguna UO lleva ya `pendiente_verificar`: Francisco confirmó los 10 Departamentos marcados (6 se quedan y 4 salen como apoyo a la gestión).
  - Nombre de la RPT con abreviatura, cargado tal cual: 10222837 «Departamento de Progr. Socioeducativos Conciliación de Vida Familiar y Laboral».
- **`centros/tipos_centro.yaml`**: la UO funcional del tipo `ciam` pasa de «CIAM - Centros Integrales de Atención a la Mujer», la UO provisional que ya no existe, a «Dirección General de Igualdad y Contra la Violencia de Género» (D5: los CIAM dependen de la DG 10215895). Es el único dato del paquete que no viene de la referencia.
- **Validador**: acepta `origen`, `rpt_pagina` y `tipo_nuevo` como metadatos de una UO. Ya exigía antes que el código fuera único y que el padre existiera.
- **Cargador (`CargaOrganizacion`)**:
  - Ya reconocía una UO por código, luego por nombre y luego por `alias_repo`. Una base que cargó la versión anterior reconoce sus UO por nombre o alias, las registra con el código nuevo y no crea duplicados.
  - **Nuevo**: avisa de las UO que registró una versión anterior del paquete y que la actual ya no trae, y no las borra. En staging saldrá así la UO provisional del CIAM (`MAD-UO-PROV-CIAM`), **que Francisco tiene que retirar a mano**.
  - La UO provisional de Atención Primaria no sale en el aviso: es el mismo registro que la 10002059.
- **Centros ya cargados que cambian de UO** (los 115 de arriba): el cargador no los mueve y salen como «distinto del paquete».
- **Raíz**: la UO raíz del paquete se sigue llamando «Ayuntamiento de Madrid». `UnidadOrganizativaRaizSeeder` ya no existe desde la tarea 2.4: no hay nada con qué compararla.
- **Tests**:
  - TF-MUN-27 (`tests/Feature/Municipios/EstructuraAreaTest.php`): Coordinación General 10215893, de tipo `coordinacion` y bajo el Área; 6 DG bajo ella; 7 UO de tipo `servicio` bajo una SG; la 10002059 bajo la 10207500; todos los códigos de 8 dígitos; la UO instrumental del CIAM bajo la 10215895; y una segunda carga que no cambia nada.
  - Más casos de TF-MUN-27: el «Departamento de Atención Primaria» que ya existía se reconoce como 10002059 sin duplicarse, y la UO retirada del paquete se avisa y no se borra.
  - El número de UO se lee del paquete, no se escribe en el test.
  - Negativo: sin `alias_repo` en `existente()`, el caso del alias crea un duplicado y falla.
  - En verde: TF-MUN-06, 07, 08 a 10, 11, 12, 13, 14 y 15, 24, 25, 26 y 27, y `DatosInicialesSeederTest`.

## 2026-12-15 — Separación del municipio de Madrid, tarea 2.11 (1 de 2): tipos de UO `coordinacion` y `servicio`

Área: instalación general (seeders). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.11 (D5).

- `TiposUnidadOrganizativaSeeder` añade `coordinacion` («Coordinación General») y `servicio` («Servicio»), con los códigos y nombres que propone `docs/referencia/madrid/organizacion/tipos_uo_nuevos.yaml`. Son niveles administrativos generales: la Coordinación General está entre el Área y las DG, y el Servicio entre la SG y el Departamento. El seeder sigue creando solo lo que falta. Quedan 9 tipos.
- **Tests**:
  - `DatosInicialesSeederTest` espera 9 tipos.
  - TF-MUN-11 declara las dos filas nuevas de `tipos_unidad_organizativa` como diferencia con la instalación de antes.

## 2026-12-15 — Separación del municipio de Madrid, tarea 3.1: el prefijo INE de la sección, de la configuración

Área: Organización (territorio). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 3.1 (TER-4).

- `SeccionCensal::codigoIne()` toma el prefijo de `IdentidadMunicipio::codigoIne()`. Sin código INE configurado, lanza una `RuntimeException` («Falta el código INE del municipio: carga el paquete municipal o configúralo»). Se borra la constante `PREFIJO_MUNICIPIO = '28079'`.
- Hoy solo llaman al método los tests; ningún código de la aplicación lo usa.
- Los ejemplos con `2807921028` de `ResultadoGeocodificacion` y de la migración de secciones se quedan: dicen «ej:».
- **Tests**:
  - TF-ASG-01 (`UnidadesTerritorialesTest`) configura `codigo_ine = 28079` en el «Dado» y conserva sus cuatro asertos.
  - TF-MUN-17 (`tests/Feature/Municipios/CodigoIneSeccionTest.php`): con `08019`, la sección 28 del distrito 2 da `0801902028`; sin código, la excepción.
  - Negativo: con `$prefijo = '28079'` fijo en el método, fallan los dos casos de TF-MUN-17.

## 2026-12-15 — Los tres fallos de la suite nocturna lanzada tras la fase 2

Área: tests (Municipios, arquitectura, Encuestas), Ciudadanía. Run 49427986871: de 2.777 tests, 3 fallos.

- **TF-AUT-20**: el fixture `tests/fixtures/municipios/roto/configuracion.yaml` llevaba una clave `password` para que TF-MUN-07 comprobara que el validador la rechaza, y el escáner de contraseñas lo denunciaba como un mundo con contraseña. Se quita del fixture: TF-MUN-07 copia el paquete roto a un directorio temporal y añade allí la clave. TF-MUN-07 sigue esperando el error `configuracion.0.password`, y el escáner no se toca.
- **TF-QC-32**: dos docblocks seguidos.
  - En `ValidadorPaquete`, el de `sinPassword()` se había quedado encima de `servicios()`: se mueve a su método.
  - En `AltaCiudadano`, el docblock «Determina el nivel de identificación» había quedado huérfano tras el refactor `5ab227c1`: se borra.
- **TF-ESA-09**: fallaba por azar. Comprueba que la hoja impresa no diga «QR», y el folio aleatorio de esa noche era `SRQR-CTB5-J`. La comprobación se hace sobre el texto sin los folios, que el test ya verifica uno a uno.

## 2026-12-15 — PHPStan encuentra la clase congelada de la migración de Tipo de Centro

Área: calidad (CI). Corrige el commit de la tarea 2.8 (`5d39621f`). Los runs de «Calidad de código» de `5d39621f` y `1ec9fc4e` fallaron.

- `ConfiguracionAsignacionTest` (en `Modules/`, dentro del análisis) usa `Database\Migrations\Legacy\MigracionTipoCentro20261112`, que no está en el autoload: la migración y el test la incluyen con `require_once`. PHPStan no la encontraba («unknown class»).
- `phpstan.neon` la declara en `scanFiles`. No ignora ningún error ni toca el baseline. Comprobado en local: sin la línea, el error se reproduce; con ella, no.
- En la 2.8 se dio por limpio el análisis local de ese fichero, pero el filtro con el que se leyó la salida no mostraba el error.

## 2026-12-15 — Separación del municipio de Madrid, tarea 2.9: la configuración del CIAM, al paquete

Área: instalación (cargador), CIAM, demo. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.9 (D3: es dato de producción de Madrid, «uno de los servicios que se prestan»).

- **Datos**: `database/seeders/Ciam/*` (1.436 líneas de arrays, no las 2.300 de la instrucción) pasa a `vida/database/municipios/madrid/servicios/ciam/`:
  - `servicio.yaml`: nombre, tipo de centro (`ciam`) y `validacion_pendiente`;
  - `prestaciones.yaml` (11), `escalas.yaml` (E-EIIM y CMGB-Interseccional, con su schema e interpretación), `fichas.yaml` (26, y la «Situación de vivienda» reutilizada) y `tipos_plan.yaml` (8, con objetivos, fichas y escalas recomendadas).
- **Sin cambiar ningún dato**:
  - los YAML no se escribieron a mano: se generaron con los propios métodos estáticos de las clases (`definiciones()`, `eEiim()`, `cmgb()`, `CamposFicha::lista()`) y se compararon al releerlos (idénticos);
  - además, un test temporal, no publicado, cargó con `ConfiguracionCiamSeeder` y con el módulo nuevo sobre la misma base (con el `pia` que se llamaba «PIA»), y comparó prestaciones, escalas, fichas, tipos de plan, objetivos, indicadores, recomendaciones y enlaces con el tipo: iguales;
  - con un dato cambiado en el YAML, el test temporal fallaba.
  - Los textos largos se quedan en el YAML como bloques literales, sin `.md` aparte: no hay ninguno de varios párrafos.
- **Módulo `servicios`** del cargador (`CargaServicios`), después de `consentimientos`, porque una prestación puede tramitarla la UO de un centro.
  - Recorre `servicios/*/servicio.yaml` y no conoce ningún servicio concreto.
  - Mismas reglas que el seeder: crea lo que falta y no toca lo que existe; los enlaces con el tipo de centro, los objetivos y las recomendaciones solo se crean con el registro, y los objetivos y recomendaciones solo si el tipo de plan no tiene ninguno; una escala inactiva no se recomienda; sin el centro tramitador, la prestación no se crea.
  - La regla única del `pia` («se configura mientras se llame PIA», DS-2026-12-13-03, 1) es ahora un dato del plan: `configura_si_se_llama: PIA`.
  - Dice lo que difiere en lo que ya existe. Sin el tipo de centro, omite el servicio.
  - Mientras `validacion_pendiente` esté puesto, cada carga avisa de que los contenidos están pendientes de validar por las responsables de los CIAM. El aviso queda en el resumen de `municipio_paquetes`, así que la validación se registra en cada instalación.
  - `madrid` declara `servicios` en `modulos`.
- **Validador**: el tipo de centro del servicio está en el paquete; prestaciones, escalas, fichas y planes con sus campos y enums; un plan solo recomienda fichas y escalas del servicio o fichas que reutiliza. `madrid`: 0 errores y 0 avisos.
- **Producción**: no hay `SoloFueraDeProduccion`. `ConfiguracionCiamSeeder` y sus seis clases se retiran (`git rm`); no queda envoltorio, porque un seeder que llamara al cargador lo detectaría TF-MUN-10. Los seeders de demo del CIAM siguen negándose en producción. `DemoCiamSeeder`, `DemoCiamConsentimientosSeeder` y `ConsentimientosPruebaSeeder` usan los slugs de los planes y exigen el paquete en sus mensajes.
- **Tests**
  - TF-MUN-25 (`tests/Feature/Municipios/ServiciosEnProduccionTest.php`, nuevo):
    - con `APP_ENV=production`, `DatosInicialesSeeder` + `vida:municipio:cargar madrid` crea las 11 prestaciones (ATEMPRO tramitada por una UO), las 2 escalas, las 26 fichas y los 8 planes ofrecidos por `ciam`;
    - una segunda carga no cambia ninguna fila de esas tablas;
    - `DemoCiamSeeder` sigue negándose;
    - negativo comprobado: si el módulo se niega en producción, falla.
  - `ConfiguracionCiamTest` carga con el cargador (`servicios`), con los mismos asertos; los códigos salen de los YAML. Su test «no corre en producción» se retira: D3 lo invierte, y lo cubre TF-MUN-25.
  - TF-MUN-11 declara la diferencia 6: el servicio CIAM, que antes no formaba parte de la instalación (su seeder era manual y fuera de producción).
  - Adaptados: `DemoCiamTest`, `SinLogicaEspecificaTest` (los códigos del servicio salen de los YAML) y `DatosInicialesTest` de Consentimientos.
  - Regresión en verde: `ConfiguracionCiamTest`, `DemoCiamTest`, `SinLogicaEspecificaTest`, `DatosInicialesTest` de Consentimientos, `ValidarPaqueteTest`, `CargarPaqueteTest`, `EquivalenciaPaqueteTest`, `TransicionStagingTest`, `CentrosMayoresTest` y `ServiciosEnProduccionTest`.
- **Docs**: PD-2026-12-15-01, que supera la parte de PD-2026-12-13-05 sobre `ConfiguracionCiamSeeder`.

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.10 (cierre): TF-MUN-26

Área: tests (Municipios). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.10. El tipo `centro_mayores` se añadió al paquete en la primera parte, y el validador de la 2.2 ya controla que el tipo de cada centro esté en `tipos_centro.yaml`. No hacía falta tocar el núcleo.

- `tests/Feature/Municipios/CentrosMayoresTest.php` (TF-MUN-26, nuevo):
  - `DatosInicialesSeeder` + `vida:municipio:cargar madrid` crea el tipo «Centro Municipal de Mayores» (CMM) y sus 94 centros. La UO instrumental de cada uno (RN-14) cuelga de la UO que le da el paquete: son los 21 «Departamento de Servicios Sociales del Distrito de …».
  - Una segunda carga no cambia ninguna fila de tipos de centro, centros, UO, denominaciones ni catálogos.
  - Una copia del paquete sin `centro_mayores` en `tipos_centro.yaml` no valida: 94 errores, y `vida:municipio:validar` sale con 1.
  - Negativo comprobado: sin el tipo en el paquete, el primer caso falla.

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.8: `MigracionTipoCentro` sin datos de Madrid

Área: Centro, instalación. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.8.

- **Congelada**: la lógica de `Modules\Centro\Support\MigracionTipoCentro`, con sus datos de Madrid (siglas, UO funcionales, UO por defecto, centros de Entrevías, la configuración del CIAM), pasa sin cambios a `database/migrations/legacy/MigracionTipoCentro20261112.php` (`Database\Migrations\Legacy`).
  - La migración `2026_11_12_100004`, ya aplicada en staging, la incluye con `require_once`: las migraciones no se cargan con el autoload, y el migrador no lee la subcarpeta. Hace lo mismo que antes; solo cambia de dónde lee (regla 4). Es el único cambio en esa migración.
  - En una base nueva no crea nada: el catálogo `centro.tipo` está vacío al migrar.
- **Retirada** la clase de la aplicación (`git rm`): todo lo demás lo hace el cargador. `CONFIGURACION_COMUN` pasa a `TipoCentro::CONFIGURACION_COMUN`, porque no es de Madrid, y la usa `CargaTiposCentro`.
- **`CentroSeeder`** (desarrollo) ya no crea tipos: los usa del paquete y, si falta uno, se niega diciendo `php artisan vida:municipio:cargar madrid`.
  - `DatabaseSeeder` deja de llamar a `CatalogoTiposCentroSeeder` y explica el orden de un entorno nuevo: `DatosInicialesSeeder`, cargar el paquete y `db:seed`. No llama al cargador.
  - `CatalogoTiposCentroSeeder` se queda solo para reproducir staging en TF-MUN-12. Ver la actualización de DS-2026-12-14-16.
- **Tests**
  - TF-MUN-16 (`tests/Feature/Municipios/NucleoSinMadridTest.php`, nuevo):
    - en una base recién migrada no hay filas en `tipos_centro`, `centros` ni `unidades_organizativas`;
    - ninguna clase de `app/` ni de `Modules/*/app` contiene «Entrevías», «Dirección General de Servicios Sociales» ni «CIAM - Centros Integrales».
    - Negativo comprobado: con el código de antes, el escáner falla con los tres textos en `MigracionTipoCentro.php`.
  - `MigracionTipoCentroTest` (TF-TCE-34) prueba la migración, sin cambios. `ConfiguracionAsignacionTest` prueba la clase congelada con los mismos asertos.
  - TF-MUN-12 crea los tipos de staging como se crearon, con la clase congelada sobre el catálogo de antes, y después `CentroSeeder`.
  - Regresión en verde: `NucleoSinMadridTest`, `MigracionTipoCentroTest`, `ConfiguracionAsignacionTest`, `TransicionStagingTest`, `CargarPaqueteTest`, `EquivalenciaPaqueteTest`, `SeedersProduccionTest`, `DatosInicialesSeederTest` y `FallosSeedersMunicipalesTest`. `CargarPaqueteTest` falló en esa misma tanda por el escáner de TF-MUN-10; está corregido en el commit anterior.

## 2026-12-14 — Separación del municipio de Madrid: el escáner de TF-MUN-10 y la lista de módulos

Área: tests (Municipios). Corrige el commit de la tarea 2.7 (`12c816f4`).

- `DemoWorldLoader` valida `requiere` contra `CargadorPaquete::ORDEN`, y el escáner de TF-MUN-10 («nadie carga el paquete por defecto») tomaba cualquier mención de `CargadorPaquete` en un seeder por una invocación: `CargarPaqueteTest` fallaba. No se lanzó en la 2.7; salió en la regresión de la 2.8.
- El escáner busca ahora el servicio resuelto, instanciado o inyectado (`CargadorPaquete::class`, `CargadorPaquete(` y `CargadorPaquete $`), además de las llamadas al comando. Leer una constante no carga nada.
- Asertos sembrados nuevos: la inyección en `run()` y `new CargadorPaquete()` cuentan como invocación; `CargadorPaquete::ORDEN` no.

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.7: los mundos declaran su paquete

Área: demo (mundos, loader, constructores, comandos). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.7.

- **Los 6 mundos** declaran `municipio: madrid` y `requiere:`.
  - Los 5 de modo reset: `[organizacion, territorio, tipos_centro]`.
  - `demo_ciam`: `[organizacion, tipos_centro, centros]`. El paquete trae el «CIAM Puente de Vallecas» que el mundo referencia. El tipo de plan `pia` entra en la tarea 2.9.
  - `DemoWorldLoader` las valida en los dos modos, igual que `demo:validate`: el slug, que la lista no esté vacía y que los módulos estén en `CargadorPaquete::ORDEN`.
- **El paquete, exigido**: `Database\Seeders\Demo\PaqueteDelMundo::exigir()` mira en `municipio_paquetes` que el paquete esté cargado con los módulos que el mundo requiere (sumando todas sus cargas, también las de `--solo`). Si no, se niega con un mensaje que nombra el paquete, los módulos que faltan y `php artisan vida:municipio:cargar madrid`.
  - `demo:load` y `demo:reset` lo llaman antes de abrir la transacción y antes del truncado.
  - `DemoWorldBuilder` y `DemoMundoAditivoBuilder` lo llaman al empezar, porque también se usan desde Filament o un test.
  - Siempre después de la comprobación de producción, que no cambia ni de sitio ni de orden.
  - `DemoWorldsPage` ya muestra la salida del comando en el aviso de fallo.
- **`DemoWorldBuilder`**:
  - deja de llamar a `MigracionTipoCentro`: los tipos de centro vienen del paquete;
  - el tipo de centro lo declara el YAML (`tipo_centro: css_general` o `css_especializado`). El mapa `asp`/`especializada` → código sale del builder. Si el tipo no existe, el error lo dice;
  - `tipo` (`asp`/`especializada`) se queda en el YAML para el ámbito por distrito y para los escenarios;
  - las UO que crea son de tipo `centro`, del catálogo `tipos_unidad_organizativa` (ORG-3); antes eran `css` y `especializada`, que no están en él;
  - el distrito se busca por código.
- **Distrito por código** (TER-15): `distrito: "13"` en lugar de `distrito: Puente de Vallecas`. El loader rechaza todo lo que no sean dos cifras, con un mensaje que dice que va por código.
- **`TrayectoriaCompleja`**: comprobaba que la UO fuera de tipo `especializada`, cosa que la UO ya no dice. Ahora es el loader quien rechaza un escenario `compleja` en un centro que no sea `tipo: especializada`, antes de crear nada. TF-DEMO-12, que estaba marcado como incompleto, ahora es un test real; negativo comprobado.
- **Tests**
  - `tests/Feature/Municipios/MundosDelPaqueteTest.php`, nuevo:
    - TF-MUN-14: sin el paquete, `demo:load --world=demo_ciam` y `demo:reset --world=demo_formacion` salen con 1, nombran `madrid` y el comando, y no crean ni borran nada (un centro previo sobrevive al reset). Con el paquete pero sin `territorio`, `ci_minimo` se niega nombrando el módulo;
    - TF-MUN-15: `distrito: Retiro` no valida; sin `municipio` no valida; con `"03"`, el centro queda con el ámbito del distrito 03, el tipo `css_general` y la UO de tipo `centro`.
    - Negativos comprobados: con `PaqueteDelMundo` vacío, fallan los dos tests de TF-MUN-14; sin el control del código, falla TF-MUN-15.
  - Adaptados:
    - los mundos en línea de `DemoWorldLoaderTest` y `DemoAditivoTest` llevan `municipio`, `requiere`, `tipo_centro` y el distrito por código;
    - `DemoAditivoTest` registra en su `setUp` el paquete de Madrid como cargado, como está en staging tras la transición (el centro y lo demás ya los montaba a mano);
    - `ContrasenasMundosDemoTest` carga organización, territorio y tipos de centro.
  - Regresión en verde: `MundosDelPaqueteTest`, `DemoWorldLoaderTest`, `DemoAditivoTest`, `ContrasenasMundosDemoTest` y `DemoEnProduccionTest` (36 tests y 5 incompletos que ya lo estaban; TF-DEMO-12 deja de serlo).
- **BACKLOG**: `demo:reset` trunca también los centros del paquete, y las UO de los mundos de reset son raíces nuevas.

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.6 (segunda parte): textos de D2 al cargar

Área: tests (Municipios). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.6.

- TF-MUN-13, último aserto: `tf_mun_13_el_paquete_trae_los_textos_de_d2` (en `IdentidadMunicipioTest`).
  - Cargar el módulo `configuracion` de `madrid` deja `responsable_tratamiento` = «Dirección General responsable del tratamiento» y `delegado_proteccion_datos` = «Delegado de Protección de Datos» (D2), además de `municipio` = Madrid y `codigo_ine` = 28079.
  - Si el administrador cambia el responsable, una segunda carga no lo pisa, e `IdentidadMunicipio` devuelve el valor cambiado.
  - Negativo comprobado: si el cargador sobrescribe los valores ya rellenos, el test falla.
- Con esto TF-MUN-13 está completo (4 tests).

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.5: transición de staging

Área: instalación (cargador y tests). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.5.

- **TF-MUN-12** (`tests/Feature/Municipios/TransicionStagingTest.php`, nuevo).
  - La base se siembra como staging: `DatosInicialesSeeder`, las piezas de Madrid de antes del paquete que siguen (configuración, SAMUR Social, territorio, catálogo de tipos, prestaciones), `UoSeeder` y `CentroSeeder` de desarrollo, y los tipos de plan. No queda rastro de una carga del paquete.
  - El administrador cambia la UO funcional de `css_general`, desactiva la prestación `010100`, da de baja la `010101` y renombra `esp_mayores`.
  - `vida:municipio:cargar madrid` no cambia ni borra ninguna fila de ninguna tabla de datos (huella md5 fila a fila), conserva lo editado sin reactivar nada, no duplica tipos, planes ni prestaciones, no añade nombres repetidos de UO o de centro, y deja su fila en `municipio_paquetes`.
  - Crea lo que el paquete trae y staging no tiene (D1), como diferencia declarada.
  - Negativo comprobado: si el cargador actualiza la UO funcional de un tipo existente, falla en `tipos_centro`.
- **Lo que encontró el test y se corrige en el cargador**: el entorno de desarrollo, como staging, tiene la UO «Centro de Servicios Sociales Retiro» sin centro, y el paquete trae ese centro. La carga creaba otra UO con el mismo nombre.
  - Ahora la UO del centro también se reconoce por su nombre: si existe una UO con el nombre del centro y sin centro, el centro la usa, sin modificarla. Si cuelga de otra UO que la del paquete, el informe lo dice.
  - Lo dice D1: «por el nombre, para no duplicar lo que staging ya tiene».
- **Validador**: un nombre repetido de UO o de centro en el paquete es ahora un error, porque el cargador reconoce los existentes por su nombre y dos registros con el mismo nombre serían el mismo. El paquete `madrid` no tiene ninguno.
- **Runbook**: PD-2026-12-14-05, con los cuatro pasos (validar, `--dry-run`, cargar, estado) y la transición de staging. Sustituye la parte de PD-03 que nombraba `MadridSeeder`. No se ha lanzado nada contra staging.
- **Encontrado de paso**: `DatabaseSeeder` (desarrollo) falla en `TiposDocumentalesSeeder`, que inserta un tipo documental sin `max_bytes` (NOT NULL). Es ajeno a esta tarea y nadie lo lanza: está en el BACKLOG.
- Regresión en verde: `ValidarPaqueteTest`, `CargarPaqueteTest`, `EquivalenciaPaqueteTest` y `TransicionStagingTest` (9 tests, 303 aserciones).

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.4 (segunda parte): retirada de `MadridSeeder`

Área: instalación, tests (Intervención, Consentimientos, Centro, Prestaciones). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.4. TF-MUN-11 ya estaba en verde (paso anterior).

**Retirados** (con `git rm`):
- `MadridSeeder`;
- los seeders que solo él usaba: `UnidadOrganizativaRaizSeeder`, `TiposCentroSeeder`, `TipoPlanSeeder` y `TiposConsentimientoCiamSeeder`. Sus datos están en el paquete;
- `tests/Feature/Municipios/MadridSeederTest.php` (TF-MUN-02): probaba `MadridSeeder` contra la instantánea, y eso lo comprueba ahora TF-MUN-11 con el cargador.

**Se quedan** hasta la tarea 2.8, porque los usa `DatabaseSeeder` de desarrollo, que no puede llamar al cargador: `ConfiguracionMadridSeeder`, `ServiciosEmergenciaSeeder`, `DistritosSeeder`, `UnidadesTerritorialesSeeder`, `CatalogoTiposCentroSeeder` y `PrestacionesSeeder`. Ver DS-2026-12-14-16, abierta.

**El cargador falla cuando falta una dependencia** (alineado con TF-MUN-04). Lo provocan un tipo de plan ofrecido en un tipo de centro que no existe y una prestación que pide un tipo de centro que no existe; los dos casos son posibles con `--solo`. Lanza una excepción que nombra lo que falta, y la transacción del módulo deshace lo creado. En la tarea 2.3 los omitía.

**Tests**
- El trait `tests/Concerns/ConDatosMunicipioMadrid` usa el cargador con solo los módulos necesarios:
  - `cargarTiposCentroMadrid()`: organización y tipos de centro;
  - `cargarTiposPlanMadrid()`, nuevo: además, tipos de plan;
  - `cargarTerritorioMadrid()`: territorio;
  - `cargarConsentimientosMadrid()`, nuevo: los tipos del CIAM sobre el centro que monte el test, que el cargador encuentra por su nombre;
  - `cargarMunicipioMadrid()`: todo;
  - `cargarPaqueteMadrid($modulos)`;
  - `cargarDistritosMadrid()` sigue con `DistritosSeeder`, para los tests que montan sus barrios.
- TF-MUN-04 (`FallosSeedersMunicipalesTest`) prueba el cargador con `--solo`:
  - tipos de centro sin UO: falla nombrando la UO, y no crea tipos ni claves de `centro.tipo`;
  - tipos de plan sin `css_general`: falla nombrándolo, sin planes;
  - prestaciones sin tipos de centro: falla, sin prestaciones ni categorías.
- TF-RBK-01 y 02 (`DatosInicialesSeederTest`) cargan del paquete configuración, organización, tipos de centro, tipos de plan y prestaciones, sin los centros, que el test comprueba en negativo. Las cuentas son las del paquete:
  - una sola raíz, «Ayuntamiento de Madrid», y 14 tipos de centro, todos con su UO funcional (antes, todos de la raíz);
  - con una raíz propia («Diputación de Ejemplo»), el paquete la reconoce, no la renombra y no añade otra raíz.
- Adaptados:
  - a `cargarTiposPlanMadrid()`: `PlanContenidoTest` (la idempotencia, con dos cargas), `PlanPageTest`, `CierrePlanTest` y `ObjetivosIndicadoresTest`;
  - a `cargarPaqueteMadrid(['tipos_plan'])`: `SinLogicaEspecificaTest`;
  - a `cargarTiposCentroMadrid()`: `ContrasenasMundosDemoTest`;
  - al paquete sin centros: `CentroMinimoFuncionalTest`;
  - a `cargarConsentimientosMadrid()`: `DemoCiamTest` y `DatosInicialesTest` de Consentimientos. Este último comprueba además que una segunda carga no crea nada y que, sin el CIAM, se omiten los 4 tipos.
- `ConsentimientosPruebaSeeder` (demo de staging) ya no crea los tipos del CIAM: los exige y, si faltan, falla diciendo que vienen del paquete. Test nuevo: `los_datos_de_prueba_exigen_los_tipos_del_paquete`.
- El escáner de TF-MUN-10 busca invocaciones (`call(`, `command(`, `exec(`… con el comando, o el servicio `CargadorPaquete`), no menciones. El aviso de `DatosInicialesSeeder`, que ahora dice `php artisan vida:municipio:cargar <slug>`, no cuenta como invocación. Comprobado con un texto así en el test.
- Regresión en verde, en dos tandas (13 ficheros, 75 tests; 7 ficheros, 24 tests): los adaptados, `DemoEnProduccionTest`, los que usan el trait sin cambios (prestaciones, territorio, `InstalacionGeneralTest`) y TF-MUN-11.

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.4 (primera parte): equivalencia del paquete con la instalación de antes

Área: instalación (tests). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.4.

- **TF-MUN-11** (`tests/Feature/Municipios/EquivalenciaPaqueteTest.php`, nuevo): `DatosInicialesSeeder` más `vida:municipio:cargar madrid` dejan la instantánea del paso 0 (`instantanea-madrid-01d9afec.json`) fila a fila, salvo estas diferencias declaradas en el test, cada una con su porqué:
  - configuración: sin `provincia` (tarea 1.3, DS-13), con `codigo_ine`, `responsable_tratamiento` y `delegado_proteccion_datos` (tarea 1.3 y D2), con sus valores comprobados;
  - catálogo `centro.tipo`: `ciam` activa (DS-09) y la clave `centro_mayores` (tarea 2.10);
  - tipos de centro: la UO funcional es la del paquete y no la raíz, porque el paquete crea las UO (D1). Se comprueba tipo a tipo contra `tipos_centro.yaml` y `uo.yaml`, también por `alias_repo`: «Dirección General de Servicios Sociales» es la DG «… y Atención a la Discapacidad». `ciam` tiene `intervencion_comunitaria` (CIAM-7), y está el tipo `centro_mayores` (2.10);
  - UO: además de la raíz, las 60 del paquete y las 290 instrumentales de los centros (D1, DS-14), comprobadas por nombre;
  - centros: los 290 del paquete (D1), comprobados por nombre;
  - consentimientos: los 4 tipos del CIAM con su versión, que antes no se creaban porque no existía el centro (D1).
  - El tipo de plan PIA ofrecido en `ciam` (la otra mitad de CIAM-7) llega con la tarea 2.9.
  - Negativo comprobado: con «Información general» en vez de «Información» en `categorias.csv`, falla con «La tabla catalogos_sistema tiene una diferencia no declarada».
- **TF-MUN-02 dependía de la fecha** y habría fallado en la suite nocturna de mañana. La instantánea guarda la `fecha_alta` de los 13 tipos de centro, que es la del día en que se tomó (14 dic), y la carga pone la del día en que corre. Los dos tests fijan ahora ese día con `travelTo`.
  - Comprobado: con el 15 de diciembre, TF-MUN-02 falla en `tipos_centro`.
- La retirada de `MadridSeeder` va en el paso siguiente.

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.3: `vida:municipio:cargar` y `vida:municipio:estado`

Área: instalación (Organización, Centro, Intervención, Prestaciones, Consentimientos). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.3.

**Comandos**
- `php artisan vida:municipio:cargar <slug> [--solo=m1,m2] [--dry-run] [--ruta=]`:
  - valida primero (tarea 2.2) y, si hay errores, no carga nada;
  - carga en el orden de D1 los módulos que declara el manifiesto: configuración, organización, territorio, tipos de centro, tipos de plan, prestaciones, centros, consentimientos. Cada módulo va en su transacción;
  - crea lo que falta y no modifica lo que existe;
  - el informe da, por módulo, creados, ya existentes, «distintos del paquete» con sus campos, omitidos con su motivo y avisos, más los registros pendientes de verificar;
  - funciona en producción.
- `--dry-run` carga dentro de una transacción que se deshace al final (y limpia la caché de configuración). Así su informe es exactamente el de la carga real (TF-MUN-09). Lo que se ve de fuera de la base no cambia, aunque las secuencias de los id avanzan.
- `php artisan vida:municipio:estado`:
  - el último paquete cargado (slug, versión, fecha, quién y módulos) o «Sin paquete municipal»;
  - los ficheros parciales;
  - lo que falta: tipos de centro, tipos de plan, distritos, secciones o UO;
  - lo omitido en la última carga;
  - los registros pendientes de verificar.
- Nadie lo llama por defecto (TF-MUN-10).

**Base de datos** — migración `2026_12_14_100001`:
- `municipio_paquetes` registra cada carga: slug, versión, usuario o «consola», módulos y resumen JSON.
- `municipio_paquete_codigos` (slug, entidad, código, id) guarda la correspondencia entre el código del paquete y la UO o el centro. Existe porque `unidades_organizativas` y `centros` no tienen columna de código. Solo se escribe si falta o cambia.
- Modelo `App\Models\MunicipioPaquete`.

**Código**: `App\Services\Municipios\Carga\CargadorPaquete`, `InformeCarga`, `CodigosPaquete` y un módulo por fichero en `Carga\Modulos\` (`ModuloPaquete` y el trait `ComparaConPaquete`, que compara vacío como null y números como números).
- **Configuración**:
  - la identidad del manifiesto va a `nombre_organizacion`, `municipio`, `responsable_tratamiento` y `delegado_proteccion_datos`, con `codigo_ine`;
  - una clave existente y vacía (así la deja `DatosInicialesSeeder`) se rellena, como hacía `ConfiguracionMadridSeeder`; con otro valor, sale como distinta.
- **Organización**:
  - las UO se cargan de la raíz hacia abajo, sea cual sea el orden del fichero;
  - se reconocen por el código del paquete, luego por su nombre y luego por `alias_repo`, también las dadas de baja;
  - decisión mía: si la raíz del paquete no coincide por nombre y la instalación tiene exactamente una raíz, es esa (y sale como distinta). Una instalación no tiene dos raíces;
  - también el SAMUR Social.
- **Territorio**: distritos por código.
  - `CargaUnidadesTerritoriales` pasa de `upsert` a crear solo los barrios y las secciones que faltan, para cumplir «no modifica lo que existe». Antes, al recargar, se reescribían el nombre y el distrito.
  - El código INE de la sección se construye con el del manifiesto, no con `28079` fijo.
- **Tipos de centro**: con su denominación y su clave de `centro.tipo`, como `MigracionTipoCentro`.
  - La UO funcional se busca por nombre, en la base o entre las UO del paquete (nombre o `alias_repo`). Si no existe, el tipo cuelga de la raíz y el informe lo dice.
- **Tipos de plan**:
  - `principal` solo si no hay uno;
  - `ofrecido_en` solo se enlaza al crear el plan, por la misma razón que DS-10 en las prestaciones.
- **Prestaciones**: las dadas de baja cuentan como existentes y no se reactivan. Una prestación cuyo tipo de centro no existe (con `--solo`) se omite, en vez de lanzar como `PrestacionesSeeder`.
- **Centros**:
  - **una UO instrumental por centro** (tipo `centro`, hija de la UO del paquete), porque el paquete agrupa hasta 70 centros bajo una UO y RN-14 exige una UO por centro: DS-2026-12-14-14, abierta;
  - se crean sin eventos, para que el `DireccionObserver` no cambie por las del geocodificador la dirección, las coordenadas, el distrito y el barrio del dataset;
  - `origen_direccion` va siempre vacío;
  - `tipo_gestion` va vacío en los 290: lo pone el valor por defecto de la columna (`municipal_directo`), y el informe lo dice;
  - un valor que no cabe en su columna (longitud o enum) no se recorta ni se traduce: se deja fuera y se lista agrupado. Es lo que pasa con `tipo_numeracion`: el dataset trae los códigos del callejero del Ayuntamiento (`V` en 274 centros, `NUM` en 10, `T` en 3), y el enum `TipoNumeracion` admite `numero`, `sin_numero` y `km`. Quedan vacíos (BACKLOG);
  - las coordenadas se guardan con los 7 decimales de la columna (`numeric(10,7)`, un centímetro), y el dataset trae 15. Se redondean al cargar y al comparar.
- **Consentimientos**: se cargan como los creaba `TiposConsentimientoCiamSeeder`, con su versión 1 publicada sin validar.
  - El centro se busca por el código del paquete y luego por su nombre. Sin centro, se omiten (D1).
  - Con el paquete de hoy se crean los 4, porque el paquete ya trae «CIAM Puente de Vallecas».
- **Actualizar lo ya cargado** (E.1): no se implementa. DS-2026-12-14-15, abierta, con las opciones A y B; mientras tanto, A.

**Carga limpia del paquete `madrid`** (en `vida_testing`, después de `DatosInicialesSeeder`): 5 claves de configuración, 61 UO y el SAMUR Social, 2.614 unidades territoriales, 14 tipos de centro, 7 tipos de plan, 20 categorías y 115 prestaciones, 290 centros (con sus 290 UO instrumentales), 4 consentimientos y 96 registros pendientes de verificar. No se ha lanzado contra la base local, que es la de staging.

**Tests**: `tests/Feature/Municipios/CargarPaqueteTest.php`, nuevo.
- TF-MUN-08: dos cargas. La segunda no crea nada, deja con la misma huella todas las tablas salvo `municipio_paquetes`, conserva las siglas de un tipo de centro, el nombre de una prestación y `nombre_organizacion` cambiados entre medias, y lista exactamente esos tres como distintos.
  - Negativo comprobado: con un `updateOrCreate` en las prestaciones, falla.
- TF-MUN-09: `--dry-run` deja con la misma huella (recuento y md5 de las filas) todas las tablas, también la caché de configuración, y su resumen es idéntico al de la carga real.
- TF-MUN-10:
  - la instalación general no deja filas en `municipio_paquetes` ni en `municipio_paquete_codigos`;
  - un escáner de migraciones, seeders, `routes/console.php` y `bootstrap/app.php`, que ignora los comentarios (el docblock de `MadridSeeder` nombra el comando), no encuentra ninguna invocación, y detecta tres sembradas en textos de prueba;
  - `vida:municipio:estado` dice «Sin paquete municipal» y lo que falta.
- Regresión en verde (8 ficheros, 24 tests): los de `Municipios`, `UnidadesTerritorialesTest`, `GeocodificacionCodigosTest`, `AmbitoTerritorialTest` y `DatosInicialesSeederTest`.

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.2: `vida:municipio:validar`

Área: instalación. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.2.

- `php artisan vida:municipio:validar <slug> [--ruta=]` es nuevo: valida el esquema de cada fichero (con `Validator` de Laravel) y las referencias cruzadas entre ficheros, sin consultar la base. Termina con 1 si hay errores. `--ruta` apunta a un paquete fuera de `database/municipios/`, como los de prueba.
- `App\Services\Municipios\Validacion\ValidadorPaquete` hace el trabajo; `ResultadoValidacion` y `Hallazgo` dicen fichero, fila o registro y mensaje.
- **Errores** (D1): un dato mal formado o una referencia a algo que el paquete sí declara y no existe:
  - un código INE que no tiene 5 cifras;
  - un tipo de UO que no está en `TiposUnidadOrganizativaSeeder::TIPOS`, un padre que no está en el fichero o un ciclo;
  - un barrio o una sección de un distrito que no está en `distritos.csv`;
  - un tipo de centro que no está en `tipos_centro.yaml`, sea en un centro, en una prestación o en el `ofrecido_en` de un tipo de plan;
  - una configuración de tipo de centro desconocida;
  - un valor de enum de consentimiento que no existe;
  - un merge tag que `HojaConsentimientoPdf::ETIQUETAS` no conoce;
  - códigos repetidos;
  - un `origen_direccion` con valor en un centro (va siempre vacío);
  - cualquier clave o columna `password`, en cualquier YAML o CSV del paquete.
- **Avisos**, que no impiden cargar:
  - falta un fichero de un módulo que el manifiesto declara (de los que no declara no se avisa: el paquete parcial no se llena de ruido);
  - un centro de una UO que no está en el paquete;
  - un consentimiento de un centro que no está en el paquete;
  - una UO funcional de un tipo que no está en `uo.yaml`;
  - claves desconocidas de UO o de centro, que no se cargan.
- `madrid`: 0 errores y 0 avisos.

**Tests**: `tests/Feature/Municipios/ValidarPaqueteTest.php`, nuevo, con los paquetes de prueba `tests/fixtures/municipios/parcial/` y `tests/fixtures/municipios/roto/`.
- TF-MUN-06: el paquete `madrid` valida sin errores y el comando sale con 0.
- TF-MUN-24: el paquete parcial (sin `centros.yaml`, UO solo hasta la raíz, consentimiento de un centro que no está en el paquete) sale con 0 y lista los avisos. Con un centro de un tipo inexistente, error y salida 1.
  - Negativo comprobado: si los avisos cuentan como errores, falla.
- TF-MUN-07: el paquete roto da exactamente sus 5 errores con fichero y fila (INE de 4 cifras, clave `password`, barrio de un distrito que no existe, prestación con un tipo de centro inexistente, merge tag `{{dni_titular}}`), y la validación no lanza ninguna consulta a la base (`DB::listen`).
  - Negativo comprobado: sin la regla de merge tags, falla.

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.10 (primera parte): el tipo `centro_mayores` en el paquete

Área: paquete de Madrid. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.10.

Se adelanta a la 2.2: `centros/centros.yaml` trae 94 centros de tipo `centro_mayores` y, sin el tipo en `tipos_centro.yaml`, el paquete `madrid` no valida (TF-MUN-06). La carga y TF-MUN-26 van con el cargador (tarea 2.3).

- `centros/tipos_centro.yaml` gana `centro_mayores`: «Centro Municipal de Mayores», siglas `CMM`, orden 14, UO funcional «Dirección General de Mayores y Prevención de la Soledad No Deseada», con la configuración común. Son los datos de `docs/referencia/madrid/centros/tipos_centro_nuevos.yaml`; sus metadatos (`motivo`, `convencion`, `fuente`, `tipo_nuevo`, `uo_funcional_propuesta`) no se copian. Código, siglas y UO funcional son una propuesta de ZXBot: se editan en la ficha del tipo.
- **Inventario** (`rg -n "punto_encuentro|centro_dia_inf"` en `app`, `Modules`, `database`, `resources`, `tests` y `config`). Los 13 códigos solo están enumerados en dos sitios, y ninguno es del núcleo:
  - `MigracionTipoCentro::SIGLAS`: sale en la tarea 2.8;
  - `Database\Seeders\Municipios\Madrid\CatalogoTiposCentroSeeder`: sale con `MadridSeeder` en la tarea 2.4.
  - No hay validaciones `in:`, enums ni filtros con la lista: no hay que cambiar nada del núcleo para que acepte el tipo 14.
  - Los tests que cuentan 13 tipos (`DatosInicialesSeederTest`) siembran con `MadridSeeder`, que no lee el paquete: siguen en 13 hasta la 2.4.

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.6 (primera parte): identidad del municipio y merge tags

Área: Organización, Consentimientos. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.6.

Se adelanta a la 2.2: el validador del paquete tiene que conocer `{{municipio}}`, que ya usan los textos del paquete (tarea 2.1), y no debe dar por buena una etiqueta que el PDF no rellena.

- `Modules\Organizacion\Services\IdentidadMunicipio` es nuevo: `entidad()`, `municipio()`, `codigoIne()`, `responsableTratamiento()` y `delegadoProteccionDatos()`, de la configuración. Es el único que lee esas claves (antes no las leía nadie salvo `UnidadOrganizativaRaizSeeder`). Una clave sin valor devuelve ''.
- `HojaConsentimientoPdf` rellena `{{municipio}}` y `{{entidad}}`. Sin valor queda el hueco, no la etiqueta. No hay validador de plantillas de consentimiento que avise.
  - `HojaConsentimientoPdf::ETIQUETAS` lista los merge tags que sabe rellenar; lo usará el validador.
  - El texto de ayuda del formulario de versiones (Filament) los nombra.
- `responsable_tratamiento` y `delegado_proteccion_datos` no tienen consumidor (D2). Si se añaden como merge tags, sigue siendo una DS.
- `provincia`: no se toca en las instalaciones existentes. DS-2026-12-14-13, abierta.

**Tests**: `tests/Feature/Municipios/IdentidadMunicipioTest.php`, nuevo. Cubre la parte de **TF-MUN-13** que no necesita el cargador (la de «cargar `madrid` deja los textos de D2» va con la tarea 2.3):
- con `municipio = Getafe` la hoja dice «Getafe, <fecha>.» y nombra la entidad; sin municipio no imprime `{{municipio}}`;
- los 4 textos del paquete usan `{{municipio}}, {{fecha}}` y no «Madrid, {{fecha}}»;
- `IdentidadMunicipio` devuelve los valores de la configuración.
- Negativo comprobado: sin el reemplazo de `{{municipio}}`, el primero falla.
- Regresión en verde: `GeneracionTest`, `PropietarioTest` y `BorradorTest` de Consentimientos.

## 2026-12-14 — Separación del municipio de Madrid, tarea 2.1: el paquete `municipios/madrid/`

Área: instalación (Organización, Prestaciones). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 2.1.

**`vida/database/municipios/madrid/`**, sin cambiar ningún dato de los seeders de los que sale:

- `municipio.yaml`: el manifiesto.
  - Lleva slug, nombre, `codigo_ine` 28079, versión 1, localidades, módulos en orden de carga, adaptadores (por rellenar en las fases 3 y 4) y fuentes.
  - `identidad` incluye los textos genéricos del responsable y del delegado (D2).
  - `ficheros` declara `organizacion/uo.yaml` y `centros/centros.yaml` con `parcial: true` (D1).
- `configuracion.yaml`: vacío. La identidad de la configuración (`nombre_organizacion`, `municipio`, `codigo_ine`, `responsable_tratamiento`, `delegado_proteccion_datos`) sale de `municipio.yaml`, para no escribirla dos veces. Cambio de nombre respecto de la propuesta de la instrucción.
- `organizacion/uo.yaml` (61 UO) y `centros/centros.yaml` (290 centros): copias idénticas de `docs/referencia/madrid/`, comprobadas con `cmp`. Las lanzó Francisco, porque el hook de fuentes protegidas deniega cualquier comando que escriba y nombre `docs/`.
  - sha256 de `uo.yaml`: `910434b40fa27cd28a776122e954e84d1390a714a3adbf919ea83713a6531231`.
  - sha256 de `centros.yaml`: `4d8aa96b377047d4f5335ff9f4df0b9a9ed8c6971b09604d4a6ec73a34434d60`.
  - La UO raíz de `UnidadOrganizativaRaizSeeder` («Ayuntamiento de Madrid», de `nombre_organizacion`) se llama igual que la raíz del fichero: sin diferencia.
  - Todos los códigos de distrito, barrio y código postal se leen como cadena. Hay centros sin `codigo_postal` o sin `numero` (claves opcionales).
- `organizacion/servicios_emergencia.yaml`: el SAMUR Social. No hay `organizacion/cargos.yaml`, porque la descripción del SOJ se queda en el general (tarea 1.3).
- Territorio:
  - `barrios.csv`, `secciones_censales.csv` y `fuentes/secciones_censales.topojson`, movidos con `git mv` desde `Modules/Organizacion/database/data/`;
  - `distritos.csv`, nuevo, con los 21 distritos de `DistritosSeeder`;
  - `fuentes/LEEME.md` con el origen y la licencia (CC BY 4.0).
- `centros/tipos_centro.yaml`: los 13 tipos, con etiqueta, orden, siglas, el nombre de la UO funcional prevista y la configuración que no es la común (de `MigracionTipoCentro`).
  - CIAM-7: `intervencion_comunitaria: true` en `ciam`, diferencia declarada.
  - El plan PIA ofrecido en `ciam` llega con la configuración del CIAM (tarea 2.9), que es donde se define el tipo de plan `pia`.
- `intervencion/tipos_plan.yaml`: los 7 tipos de `TipoPlanSeeder`, con `principal` y `ofrecido_en`.
- `prestaciones/categorias.csv` y `prestaciones/prestaciones.csv`: la Guía 2026 en CSV (RFC 4180, listas con `|`, celda vacía = `null` o lista vacía).
  - Las 102 prestaciones sin la clave `unidad_tramitadora_tipo` quedan con la celda vacía. La columna admite `null`, no tiene valor por defecto y el modelo trata igual las dos cosas, así que se carga lo mismo.
  - El JSON copiado en la tarea 1.5 sale del paquete. El de `docs/referencia/` no se toca.
  - Los `objetivos` del JSON no se cargan (tarea 4.4).
- `consentimientos/tipos.yaml` y `consentimientos/textos/*.md`: los 4 tipos del CIAM con su centro (`MAD-C-CIAM-PUENTE-VALLECAS`, y por nombre si no está en el paquete).
  - Los textos son los mismos salvo «Madrid, {{fecha}}.», que pasa a «{{municipio}}, {{fecha}}.». Comprobado con un script contra el seeder.

**Código**
- `App\Services\Municipios\PaqueteMunicipal` es nuevo: lee el manifiesto, los YAML y los CSV (BOM, CRLF y saltos de línea entre comillas) de un paquete. Solo lee.
- `App\Services\Municipios\GuiaPrestaciones` es nuevo: las prestaciones del paquete con la forma que tenía el JSON.
- `CargaUnidadesTerritoriales` recibe el paquete y lee `territorio/`. `DistritosSeeder` lee `territorio/distritos.csv`. `PrestacionesSeeder` lee los CSV.
- Mientras exista `MadridSeeder` (tarea 2.4), sus seeders PHP de tipos de centro, tipos de plan, SAMUR Social, configuración y consentimientos conviven con los YAML. TF-MUN-11 comprobará que el cargador deja lo mismo.

**Tests**
- `tests/Feature/Municipios/PaqueteMadridTest.php` es nuevo: el CSV de prestaciones da, registro a registro y campo a campo, la guía JSON de `docs/referencia/`.
  - Negativo comprobado: quitando «(SIA)» de un nombre en el CSV, «La prestación 010100 no coincide».
- Regresión en verde (11 ficheros, 37 tests): TF-MUN-01 a 05, entre ellos TF-MUN-02 (la base queda fila a fila igual que la instantánea), los de prestaciones, los de territorio y asignación, y `DatosInicialesSeederTest`.

## 2026-12-14 — Separación del municipio de Madrid: fase 1 cerrada

Área: documentación del proyecto (SESSION, BACKLOG).

- BACKLOG §1.4 «Separar lo de Madrid del núcleo»: la fase 1 queda marcada como hecha, con los commits de `3c042068` a `112a3618` y las DS y PD abiertas.
- SESSION, al día.
- «Calidad de código» en verde en todos los commits de la fase. El último, `112a3618`, run 49400319462.
- Queda sin lanzar la suite nocturna a mano.

## 2026-12-14 — Separación del municipio de Madrid, tarea 1.5: la Guía de prestaciones, fuera de `docs/`

Área: Prestaciones. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 1.5.

- `vida/database/municipios/madrid/prestaciones/guia-2026.json` es nuevo: una copia sin cambiar un byte de `docs/referencia/prestaciones-guia-2026.json`, de 524.270 bytes.
  - La copia la lanzó Francisco: el hook de fuentes protegidas deniega cualquier comando que escriba y nombre `docs/`.
  - sha256 de los dos ficheros, comprobado con `sha256sum` y `cmp`: `7468bafa9b7d7ff01a0acdb23e27b6dbed9ad15566ecf8697693bf1a98d9347d`.
- `PrestacionesSeeder::GUIA` lee la copia (`database/municipios/madrid/prestaciones/guia-2026.json`) y ya no `../docs/…`. El original no se toca: si se borra o se queda como referencia lo decide la PD-2026-12-14-04.
- **TF-MUN-01** comprueba además que ningún fichero de `app/`, `Modules/` ni `database/` contiene `../docs`.
  - Negativo comprobado: con la ruta antigua, el test da `PrestacionesSeeder.php`.
- En verde: TF-MUN-01 a 05, `PrestacionSeederTest` y `PrestacionesSeederGuiaTest`. TF-MUN-02 confirma las mismas 113 prestaciones con la copia.

## 2026-12-14 — Separación del municipio de Madrid, tarea 1.4: los seeders municipales fallan o avisan en lugar de callar

Área: instalación (Centro, Intervención, Prestaciones, Consentimientos). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 1.4.

**Fallan con una excepción que nombra lo que falta, en una transacción, sin dejar nada a medias**
- `MigracionTipoCentro::ejecutar()`: si hay tipos de centro por crear y no existe ninguna UO, lanza la excepción con la lista de tipos antes de insertar nada. Antes saltaba cada tipo con `continue`.
  - La migración `2026_11_12_100004` no cambia: en una base nueva el catálogo `centro.tipo` está vacío desde la tarea 1.3 (DS-2026-12-14-09).
  - `TiposCentroSeeder` la ejecuta dentro de una transacción.
- `TipoPlanSeeder`: sin el tipo de centro `css_general`, falla. Antes no ofrecía los planes de ASP, sin avisar. La transacción deshace también los tipos de plan.
- `PrestacionesSeeder`: si una prestación que hay que crear pide un tipo de centro que no existe, falla nombrando la prestación y el tipo. Antes la creaba sin ese enlace. La transacción deshace también las categorías.
  - Al relanzarlo **no completa** los enlaces de las prestaciones que ya existen: quitar un enlace en el backoffice lo borra (sin borrado lógico ni historial) y no se distingue de uno que nunca se creó. DS-2026-12-14-10, abierta.

**Avisan**
- `AreasEncargoSeeder` (se queda en el general) avisa de cada ficha que no encuentra: por consola o, sin consola (la migración de las áreas), con `Log::warning`. Sigue enlazando las mismas fichas. Si son generales o municipales: DS-2026-12-14-11, abierta.
- `TiposConsentimientoCiamSeeder`, sin el «CIAM Puente de Vallecas», avisa también en el log (antes, solo por consola).
  - No lanza excepción: `MadridSeeder` no crea centros hasta la fase 2 y fallaría en toda instalación nueva. DS-2026-12-14-12, abierta, con el aviso implementado.

**Tests**
- **TF-MUN-04** y **TF-MUN-05**, en `tests/Feature/Municipios/FallosSeedersMunicipalesTest.php`, nuevo.
  - TF-MUN-04: sin UO no hay ningún tipo de centro; sin `css_general` no hay ningún tipo de plan; sin tipos de centro no hay prestaciones ni categorías. Cada excepción nombra lo que falta.
  - TF-MUN-05: sin fichas se crean las tres áreas y cada ficha que falta sale una vez en el aviso.
  - Negativos comprobados: con el código anterior, «TiposCentroSeeder no falla aunque falta: UO» y «TipoPlanSeeder… css_general»; con el `continue` repuesto en prestaciones, «PrestacionesSeeder no falla aunque falta: tipo de centro»; sin el aviso, «Sin aviso de la ficha Situación de vivienda».
- `ConDatosMunicipioMadrid` gana `cargarTiposCentroMadrid()`: la UO raíz, el catálogo `centro.tipo` y los 13 tipos.
- **Adaptados**, porque sembraban `TipoPlanSeeder` o `PrestacionesSeeder` sin tipos de centro y ahora fallan. No cambia lo que comprueban:
  - `CierrePlanTest`, `PlanPageTest`, `ObjetivosIndicadoresTest`, `PlanContenidoTest`, `PrestacionSeederTest` y `PrestacionesSeederGuiaTest`, con `cargarTiposCentroMadrid()`;
  - `SinLogicaEspecificaTest` (TF-PFE-32): crea solo `css_general`, y los códigos de tipo de centro prohibidos se leen antes de crearlo, como hasta ahora (una base migrada no tiene ninguno).
- **Regresión** en verde: los 21 ficheros que llaman a estos seeders, a `MigracionTipoCentro` o a los constructores de mundos, en dos tandas (117 tests). Los 5 `Incomplete` son de `DemoWorldLoaderTest` y ya estaban.

## 2026-12-14 — Separación del municipio de Madrid, tarea 1.3: `DatosInicialesSeeder` sin datos de Madrid

Área: instalación (Organización, Prestaciones). Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 1.3.

**Qué sale de `DatosInicialesSeeder`**
- `OrganizacionSeeder` queda solo con la configuración y los colectivos protegidos. El SAMUR Social, los distritos, los barrios y las secciones pasan a `MadridSeeder`.
- `ConfiguracionSeeder` crea vacías las claves `nombre_organizacion` y `municipio`, más `codigo_ine`, que es nueva. Ya no crea `provincia` (tarea 2.6). Los valores los pone `ConfiguracionMadridSeeder`.
- `CatalogosSistemaSeeder` pierde el grupo `centro.tipo`, que pasa a `CatalogoTiposCentroSeeder` de Madrid.
- `DatosInicialesSeeder` ya no llama a:
  - `UnidadOrganizativaRaizSeeder`;
  - `TiposCentroSeeder`;
  - `TipoPlanSeeder`;
  - `PrestacionesSeeder`;
  - `TiposConsentimientoCiamSeeder`.
- `DatosInicialesSeeder` termina con dos avisos por consola: el siguiente paso es `vida:crear-admin` y, después, cargar el paquete del municipio (hoy, `MadridSeeder`).
- Corregidas las cabeceras «basados en Madrid» de `ColectivosProtegidosSeeder`, `ConfiguracionSeeder` y `OrganizacionSeeder`, y la de `CargosSeeder`.
- La descripción del cargo «Abogado/a» («Servicio de Orientación Jurídica (SOJ)») se queda: no es solo de Madrid.

**Consecuencia aceptada** (PD-2026-12-14-03, para el runbook): una instalación con solo el general **no tiene UO, tipos de centro, tipos de plan ni prestaciones**. No se pueden crear centros ni abrir planes hasta cargar el paquete del municipio o configurarlos en el backoffice.

**Migración `2026_09_30_100010`**: se quita de su `up()` la inserción de la clave `ciam` en `centro.tipo`.
- Con ella, cualquier base migrada tenía esa clave de Madrid y `TF-MUN-01` no podía pasar. La instrucción la daba por inerte en una base nueva.
- En staging ya está aplicada: no cambia nada.
- DS-2026-12-14-09, abierta, con la opción (a) implementada.

**`DatabaseSeeder` (desarrollo)** llama, una a una, a las piezas de Madrid que antes le llegaban por `OrganizacionSeeder` y `CatalogosSistemaSeeder`: `ConfiguracionMadridSeeder`, el SAMUR Social, el territorio y `CatalogoTiposCentroSeeder`.
- Decisión de implementación: el entorno de desarrollo es de Madrid (su `CentroSeeder` crea centros de Madrid).
- No llama a `MadridSeeder`, como pide la instrucción. Los mundos se tratan en la tarea 2.7.

**Tests**
- **TF-MUN-01** (`InstalacionGeneralTest`): tras el general no hay territorio, UO, tipos de centro ni de plan, prestaciones, servicios de emergencia ni grupo `centro.tipo`. Las claves de configuración existen vacías y ningún valor contiene «Madrid» ni `28079`.
  - Negativo comprobado: con el código anterior, «21 is identical to 0» en distritos.
  - Con el seeder ya cambiado pero la migración `100010` sin tocar, fallaba en `centro.tipo`.
- **TF-MUN-02** (`MadridSeederTest`, nuevo): el general más `MadridSeeder` dan los recuentos y la instantánea normalizada del paso 0 (`instantanea-madrid-01d9afec.json`), y relanzarlo no duplica. Dos diferencias, explícitas en el test:
  - la fila nueva `codigo_ine` = `28079`;
  - la clave `ciam` de `centro.tipo`, que ahora nace activa como las otras 12. Antes la insertaba `100010` y la desactivaba `2026_11_12_100006`; el campo no lo lee nadie.
- **Adaptados** sembrando lo de Madrid, sin cambiar lo que comprueban:
  - `DatosInicialesSeederTest` (TF-RBK-01 y 02 y el de la estructura de UO): `DatosInicialesSeeder` más `MadridSeeder`;
  - `CentroMinimoFuncionalTest` (TF-RBK-04): ídem;
  - `ContrasenasMundosDemoTest`: más `CatalogoTiposCentroSeeder`.
- **Regresión** en verde: los 13 ficheros que llaman a los seeders tocados, entre ellos `SeedersProduccionTest` (TF-CIE-22 y 23), `PrestacionSeederTest`, los de datos iniciales de Consentimientos, `DemoCiamTest`, los de demo, `ConfiguracionCiamTest`, `MigracionTipoCentroTest` y `MigracionCircuitoTest`.
- Retirado de `InstalacionGeneralTest` (tarea 1.2) un `@var Migration` que PHPStan por ruta daba como error.

## 2026-12-14 — Separación del municipio de Madrid, tarea 1.2: la migración territorial, sin efecto en instalaciones nuevas (TER-1)

Área: Organización. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 1.2.

**`2026_09_30_100003_cargar_unidades_territoriales`** se vacía, pero no se borra ni se renombra.
- `up()` no carga nada.
- `down()` ya no borra barrios ni secciones, porque ya no son de esta migración.
- En staging está apuntada y conserva sus datos. En una instalación nueva se apunta sin cargar nada.
- No se crea ninguna migración que borre territorio.

**Tests que daban por cargado el territorio de Madrid en cualquier base migrada**, adaptados sin cambiar asertos:
- `AsignacionTestSetup::montarMiniCatalogo()` (Centro): borraba barrios y secciones y solo necesitaba los distritos. Ahora siembra los 21 distritos con `cargarDistritosMadrid()`. Cubre los 7 tests de asignación de Centro y los 7 de Intervención que lo usan.
- `AmbitoTerritorialTest`, `GeocodificacionCodigosTest` y `UnidadesTerritorialesTest` cargan el territorio entero en su `setUp` (`cargarTerritorioMadrid()`).
- El trait `ConDatosMunicipioMadrid` gana `cargarDistritosMadrid()`.

Para encontrarlos se lanzaron los candidatos que da la búsqueda de la instrucción (`Distrito::`, `Barrio::`, `SeccionCensal::`, `TipoCentro::where('codigo'…)`) y los que usan columnas territoriales, en tandas de 15 como máximo. Fallaban 10 ficheros. Después, las dos tandas (26 ficheros, 116 tests) quedan en verde. El resto lo cubre la suite nocturna.

**TF-MUN-03** (`tests/Feature/Municipios/InstalacionGeneralTest.php`)
- Una base recién migrada no tiene distritos, barrios ni secciones.
- Con el territorio cargado, el `up()` y el `down()` de la migración no cambian ni borran nada.
- Negativo comprobado: con la migración de antes, «Failed asserting that 21 is identical to 0».

## 2026-12-14 — Separación del municipio de Madrid, tarea 1.1: `MadridSeeder` provisional

Área: instalación. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, tarea 1.1.

**`Database\Seeders\Municipios\MadridSeeder`** es nuevo. Llama, en el orden en que lo hacía `DatosInicialesSeeder`, a lo municipal que las tareas 1.2 y 1.3 sacan del camino general:
- configuración;
- SAMUR Social;
- distritos, barrios y secciones;
- UO raíz;
- catálogo `centro.tipo`;
- tipos de centro y tipos de plan;
- prestaciones;
- consentimientos del CIAM.

Nadie lo llama por defecto: se lanza a mano después de `DatosInicialesSeeder`. Corre también en producción. Lo sustituye `vida:municipio:cargar madrid` (tarea 2.4).

**Piezas nuevas de Madrid** (`Database\Seeders\Municipios\Madrid\`):
- `ConfiguracionMadridSeeder`: los valores de `nombre_organizacion`, `municipio`, `provincia` y `codigo_ine` (este último es nuevo, `28079`). Crea las claves que faltan y rellena las vacías; un valor con contenido es del administrador y no se toca.
  - Decisión de implementación: «vacía» se trata como «sin configurar», porque el seeder general pasa a crear las claves vacías (tarea 1.3).
- `CatalogoTiposCentroSeeder`: el grupo `centro.tipo`, con los mismos 13 valores. Hasta la tarea 1.3, `CatalogosSistemaSeeder` lo sigue creando también.

**`Tests\Concerns\ConDatosMunicipioMadrid`** es nuevo, para los tests que necesitan los datos de Madrid:
- `cargarTerritorioMadrid()` siembra solo distritos, barrios y secciones;
- `cargarMunicipioMadrid()` siembra todo.

Lo usan los tests desde la tarea 1.2.

La descripción del cargo «Abogado/a» («Servicio de Orientación Jurídica (SOJ)») no es solo de Madrid: se queda en el general.

Sin test nuevo: la red son TF-MUN-01 y 02 (tarea 1.3).

## 2026-12-14 — Separación del municipio de Madrid, paso 0: medida de la instalación de hoy

Área: instalación. Instrucción `grok/2026-12-separacion-municipio-madrid.md`, paso 0. Se mide antes del primer cambio, sobre `01d9afec`.

**Comprobaciones previas**
- «Calidad de código» en verde (run 49377664773).
- `vida:crear-admin` existe y `UsuariosSeeder` no: la tarea 1 del 11 al 14 dic está cerrada.

**Cómo se ha medido.** «`migrate:fresh` + `DatosInicialesSeeder` en una base vacía» se ha hecho dentro de PHPUnit, sobre `vida_testing` (`RefreshDatabase`). No se lanza `php artisan migrate:fresh`, porque las instrucciones del proyecto lo prohíben y, además, la base local es la de staging. La forma de medir la recoge `Tests\Concerns\InstantaneaMunicipal`, que es nuevo.

**Instantánea normalizada**: `vida/tests/fixtures/municipios/instantanea-madrid-01d9afec.json` (1,9 MB).
- Va sin `id` ni marcas de tiempo, y cada clave ajena está traducida a la clave natural de la fila a la que apunta (código, slug, clave o nombre). Así dos instalaciones cargadas en otro orden se pueden comparar.
- Dos ejecuciones dan un fichero idéntico byte a byte: no hay campos cifrados ni referencias sin resolver.

**Recuentos** de `DatosInicialesSeeder` sobre una base migrada (los distritos, barrios y secciones los carga ya la migración `2026_09_30_100003`):

| Tabla | Filas |
|---|---|
| distritos | 21 |
| barrios | 131 |
| secciones censales | 2.462 |
| tipos de centro (con siglas y configuración; todos colgados de la UO raíz) | 13 |
| tipos de plan | 7 |
| tipos de plan ofrecidos en un tipo de centro (los dos `asp_*` en `css_general`) | 2 |
| prestaciones | 113 |
| enlaces de prestaciones con tipos de centro | 160 |
| servicios de emergencia (SAMUR Social) | 1 |
| UO (solo la raíz, «Ayuntamiento de Madrid») | 1 |
| tipos de UO | 7 |
| cargos | 9 |
| colectivos protegidos | 2 |
| catálogos del sistema (todos los grupos) | 796 |
| tipos y versiones de consentimiento (no hay centro CIAM) | 0 |
| centros | 0 |
| claves de configuración: `nombre_organizacion` = «Ayuntamiento de Madrid», `municipio` = «Madrid», `provincia` = «Madrid» | 3 |

## 2026-12-14 — Correcciones 11-14, tarea 14: `TutelaEntidadPublicaForm`, fuera de `RelacionesPersona`

Módulo: Ciudadanía. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 14. Sin cambios de comportamiento.

**`TutelaEntidadPublicaForm`** (`ciudadania.tutela-entidad-publica-form`) es nuevo.
- Recibe `ciudadanoId` (`#[Locked]`) y el titular que ya autorizó la página.
- Autoriza por su cuenta: `AccesoExpediente` sin anotar lectura (PG-3) y `editarRelaciones`, la regla de antes.
- Se trae `tutelaVigente`, `abrirModalTutela`, `cerrarModalTutela`, `guardarTutela`, `cerrarTutela` y su vista (la fila de la tutela y el modal), sin `@php`.
- Al guardar o cerrar emite `tutela-cambiada` con el aviso.

**`RelacionesPersona`** pasa de 647 a 550 líneas.
- Se queda con la lista y la edición de relaciones.
- Monta el formulario en la ficha y escucha `tutela-cambiada` para dar el aviso, como antes.
- La lista de documentos de la persona (`documentosPersona`), que usan los dos componentes, pasa al trait `Livewire/Concerns/DocumentosDeLaPersona`.

**TF-CON-60** (en `PanelRelacionesTest`, serie de la representación)
- Sin `editarRelaciones`: no se ofrecen «Registrar tutela» ni «Cerrar tutela», y `guardarTutela` y `cerrarTutela` llamados directamente dan 403 y no cambian nada.
- Con el permiso, guarda y emite `tutela-cambiada`. La tarjeta de relaciones pinta el aviso al recibirlo.
- Negativo comprobado: sin el `abort_unless` de `guardarTutela`, falla.

**Tests adaptados**: los dos TF-CON-05 de la tutela montan el componente nuevo.

**Regresión** (18 en verde): `PanelRelacionesTest` y `RelacionesYUnidadConvivenciaTest`. `ui:auditar` sin infracciones.

## 2026-12-14 — Correcciones 11-14, tarea 13: `generarAlguno` en la policy de consentimientos

Módulo: Consentimientos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 13.

- `ConsentimientoPolicy::generarAlguno(User)` es nuevo: el permiso `PERMISO_GENERAR`, que es lo que decidía hasta ahora.
- `GeneracionConsentimientoService::tiposDisponibles()` lo pregunta con `Gate::forUser($usuario)->allows('generarAlguno', Consentimiento::class)`. El servicio ya no nombra permisos.
- Si la policy añade una condición, la lista y el botón la siguen.

**TF-CON-59** (en `PermisosTest`)
- Con el permiso, la habilidad es cierta y hay tipos.
- Al quitar el permiso de los roles del usuario, la habilidad es falsa y la lista se vacía.
- Negativo comprobado: con `generarAlguno` devolviendo siempre `true`, falla.

**Regresión** (10 en verde): `PermisosTest` y `GeneracionTest`.

## 2026-12-14 — Correcciones 11-14, tarea 12.2: sin el `catch` muerto de `EncuestaVersionResource::crearBorrador()`

Área: backoffice (Filament). Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 12.2.

- `VersionService::crearBorrador()` solo autoriza y crea: nunca lanza `DomainException`. Se quita el `try/catch`, que pintaba un aviso que no podía salir, y el `use DomainException` que quedaba sin uso.
- Sin test nuevo: `VersionesTest` en verde (TF-ESA-05 y 08 crean borradores desde la página).

## 2026-12-14 — Correcciones 11-14, tarea 12.1: publicar una encuesta audita dentro de la transacción

Módulo: Encuestas. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 12.1.

**`VersionService::publicar()`**: `cambiosRespectoVigente()` y `registrarEvento('publicar_encuesta')` pasan a la misma `DB::transaction()` que retira la vigente y publica el borrador, después de bloquear la vigente.
- Si la auditoría falla, no se publica.
- Los códigos auditados son los de la vigente que de verdad se retira.
- Es la auditoría del éxito. La de una verificación fallida de requisitos sigue fuera (DS-2026-12-11-02).

**TF-ENC-41** (en `VersionesTest`)
- Con una `AuditService` que lanza una excepción, el borrador sigue en borrador y la vigente sigue publicada.
- Sin fallo, el evento lleva `codigos_desaparecidos = ['utilidad']`, los de la vigente retirada.
- Negativo comprobado: con el `VersionService` anterior, falla «El borrador sigue en borrador».

**Regresión**: `VersionesTest` (7) en verde.

## 2026-12-14 — Correcciones 11-14, tarea 11.2: nivel de identificación común y umbral del conviviente con nombre

Módulo: Ciudadanía. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 11.2.

**Código**
- `NormalizadorCiudadano::nivelIdentificacion(?documento, ?nombre, ?fechaNacimiento)` es nuevo: con documento, `identificado`; con nombre y fecha, `probable`; si no, `no_identificado`.
  - Lo usan `AltaCiudadano` (se retira `calcularNivelIdentificacion()`) y `ConvivientesPadronService::altaMinima()`.
  - No hay enum de nivel, así que siguen los literales de la columna, como pide la instrucción.
  - El alta del Padrón pedía solo la fecha para `probable`. Ahora pide también el nombre, como el alta, pero el Padrón siempre da el nombre: en la práctica no cambia nada.
- El `0.85` de `existente()` pasa a la constante `UMBRAL_CONVIVIENTE_PADRON`, con el mismo valor.

**DS-2026-12-14-08 (abierta)**: `matching.umbral_bloqueo` o una clave propia `matching.umbral_conviviente_padron`.

**TF-PAD-34** (en `ConvivientesPadronTest`)
- Confirma tres convivientes del Padrón (con documento, con nombre y fecha, sin documento ni fecha). Cada uno entra con el nivel de la regla común y con el valor esperado.
- La parte del alta la fija `AltaCiudadanoTest::nivel_identificacion_identificado_con_documento_probable_sin_el`.
- Negativo comprobado: con «documento → probable» en la regla común, fallan los dos tests.

**Regresión** (33 en verde): `ConvivientesPadronTest` (TF-PAD-24 a 28), `AltaCiudadanoTest` y `PanelPadronTest`.

## 2026-12-14 — Correcciones 11-14, tarea 11.1: el panel y el Padrón usan la regla única de gestión de la unidad

Módulo: Ciudadanía. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 11.1.

**Código**
- `UnidadConvivenciaPanel`:
  - se retira `policyGestion()`;
  - `puedeGestionar` y `autorizarGestion()` llaman a `gestionarUnidadConvivencia` con su superficie.
- `ConvivientesPadronService::puedeGestionar()` usa la superficie `padron` y RN-15.
- Las cabeceras del panel y de `UnidadConvivenciaService` describen la regla vigente:
  - Historia Social, `update`;
  - ficha y alta, `gestionarConvivencia` (padrón D1);
  - plan, solo lectura.
- No cambia quién puede.

**DS-2026-12-14-07 (abierta)**: en la Historia Social, ¿el botón del Padrón exige además `gestionarConvivencia`? Se dejan las dos reglas, como hoy.

**TF-PAD-33** (`Modules/Ciudadania/tests/Feature/Padron/ReglaGestionUnidadTest.php`)
- Matriz:
  - usuarios con `update` sin `gestionarConvivencia` (rol propio, porque ningún rol sembrado lo tiene), al revés y sin ninguna de las dos;
  - superficies historia, ficha, plan y alta;
  - persona común y protegida.
- El panel y el servicio dan lo mismo que la regla, y la matriz completa está fijada.
- Negativo comprobado: con `ficha` y `padron` cambiados a `update` en el método, fallan los dos usos.

**Regresión** (24 en verde): `PanelPadronTest` (TF-PAD-29 a 31), `ConvivientesPadronTest`, `RelacionesYUnidadConvivenciaTest` (TF-PG-25) y `AutorizacionFueraDePoliciesTest`.

## 2026-12-14 — Correcciones 11-14, tarea 11.1 (compartido): `CiudadanoPolicy::gestionarUnidadConvivencia`

Área: políticas (`app/Policies`). Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 11.1. Es el cambio compartido, antes del de Ciudadanía.

`gestionarUnidadConvivencia(User, Ciudadano $titular, string $superficie)` es nuevo. Es la única regla de quién gestiona la unidad de convivencia:

| Superficie | Regla |
|---|---|
| `historia` | `update` |
| `ficha` | `gestionarConvivencia` |
| `padron` (altas con los convivientes del Padrón) | `create` y `gestionarConvivencia` |
| `plan` y cualquier otra | nunca |

RN-15 va aparte, porque en modo lectura el panel avisa en vez de dar 403. Por ahora nadie llama al método: el siguiente commit lo usa.

## 2026-12-14 — Correcciones 11-14, tarea 10: vistas de instrumentos sin lógica

Módulo: Intervención. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 10. Sin cambios visibles.

**`InstrumentosPlanService::escalas()`** (el mismo método que la tarea 9.3) devuelve, por escala:
- `resultados`: el `ResultadoEscala` de cada pase, por id;
- `ultimo_pase`: «Último pase: dd/mm/aaaa» o «Sin pases».

`PlanPdfService` usa esos resultados y sigue sin poner la valoración profesional (D4, D10).

**Vistas**
- `plan/instrumentos.blade.php`: sin `@php`, sin `ResultadoEscala::dePase` y sin vaciar la valoración. Pasa `resumirValoracion` al parcial.
- `partials/resultado-escala.blade.php`: con `resumirValoracion` y una valoración larga, pinta el resumen con «Ver más». Sin él, la valoración entera, como en el pase y en el modal del apunte. Cada sección pinta su `texto`: ya no hay `@php`.
- `herramientas/entrevista.blade.php`: pinta `ultimo_pase`.

**TF-PFE-40** (`Modules/Intervencion/tests/Feature/Livewire/InstrumentosVistasTest.php`, sin base de datos)
- La valoración de más de 200 caracteres se resume y la corta no.
- El resultado conserva la valoración entera.
- Las tres vistas no tienen `@php`, no llaman a `ResultadoEscala::` y no vacían la valoración.
- `textoSeccion()` con y sin máximo y porcentaje.
- Negativo comprobado: con el parcial anterior, falla.

**Regresión** (39 en verde): `InstrumentosPlanTest`, `InterpretacionSeccionTest`, `DocumentoPlanTest` e `InstrumentosConsultasTest`. `ui:auditar` sin infracciones.

## 2026-12-14 — Correcciones 11-14, tarea 10 (compartido): `ResultadoEscala` da el texto de la sección y la valoración resumida

Módulo: Escalas. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 10. Es el cambio compartido, antes del de las vistas de Intervención.

- `ResultadoEscala::textoSeccion()` compone «título · puntuación/máximo · porcentaje %»: sin máximo, solo la puntuación, y sin porcentaje, sin él. `componer()` lo deja en la clave `texto` de cada sección.
- El resultado trae `valoracion_resumen`: la valoración cortada a `LIMITE_RESUMEN` (200) cuando pasa de ese límite, y `null` si no.
- Solo se añaden claves: lo que ya había no cambia.

## 2026-12-14 — Correcciones 11-14, tarea 9.3: instrumentos del plan con una consulta por clase de instrumento

Módulo: Intervención. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 9, punto 3.

**`InstrumentosPlanService`**
- `instrumentos()` es nuevo: autoriza una sola vez y devuelve valoraciones y escalas.
- `valoraciones()` y `escalas()` siguen para quien solo pide una cosa: el PDF y la entrevista.
- La carga es privada:
  - las últimas fichas de todos los tipos recomendados salen en una consulta (`whereIn` y la última por tipo en la colección);
  - los pases de todas las escalas, en otra, agrupados por `tipo_escala_id` y con los dos últimos por escala.
- No cambia quién ve qué ni lo que se calcula.

**`InstrumentosPlan`**: un solo `#[Computed] instrumentos`. `valoraciones` y `escalas` salen de él, así que la autorización y el tipo del plan van una vez por petición.

**`registrar-escala-page.blade.php`**: los ítems usan `wire:model.live.debounce.400ms`. El resultado se sigue calculando en el servidor, pero con una petición por pausa y no por clic.

**TF-PFE-39** (`Modules/Intervencion/tests/Feature/Livewire/InstrumentosConsultasTest.php`)
- Con cinco instrumentos recomendados (tres fichas y dos escalas): una consulta de `fichas`, una de `pases_escala` y como mucho una de `tipos_plan`.
- Negativo comprobado: con el código anterior, 3 consultas de fichas.

**Regresión** (51 en verde): `InstrumentosPlanTest`, `InterpretacionSeccionTest`, `DocumentoPlanTest` y `HerramientasHistoriaTest`. `ui:auditar` sin infracciones.

## 2026-12-14 — Correcciones 11-14, tarea 9.2: la tarjeta de requisitos de la ficha, en diferido

Módulo: Consentimientos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 9, punto 2.

**`RequisitosPersonaCard`** pasa a `#[Lazy]`, con un marcador vacío (`aria-busy`). La ficha ya no verifica cada acción en cada centro al cargarse.

**TF-CON-58** (`Modules/Consentimientos/tests/Feature/RequisitosPersonaConsultasTest.php`). Persona con tres centros (dos asignaciones y una inscripción) y cuatro requisitos de consentimiento:
- una sola consulta de `requisitos_accion` y como mucho dos de `tipos_consentimiento`;
- en la tarjeta de consentimientos, al cargar, ninguna consulta de requisitos.
- Negativos comprobados: con el código anterior salen 19 consultas de requisitos; sin `#[Lazy]` falla la parte de la ficha.

**Tests adaptados**, porque la tarjeta llega en diferido:
- `InterfazTest::requisitos_en_sus_centros` monta con `Livewire::withoutLazyLoading()`.
- En TF-CON-56, el caso de fuera de ámbito también: `RequisitosPersonaCard` autoriza en su `mount`, que ahora llega con la petición diferida. La seguridad no cambia.

**Regresión** (30 en verde): `InterfazTest`, `ComponentesTarjetaTest`, `VerificacionTest`, `RequisitosDePersonaTest`, `VerificadorRequisitosTest` y `EjecutarAccionTest`.

## 2026-12-14 — Correcciones 11-14, tarea 9.2 (compartido): `verificar()` con los requisitos activos ya cargados

Módulo: Requisitos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 9, punto 2. Es el cambio compartido, antes del de Consentimientos.

- `VerificadorRequisitos::verificar()` y `requisitosAplicables()` aceptan, opcionalmente, la colección de requisitos activos ya cargada. Sin ella, consultan como antes.
- `RequisitosDePersona::enCentros()` carga los activos una sola vez y los pasa a cada contexto. Antes había una consulta por acción y centro: 19 en la ficha de TF-CON-58.

Los tipos y versiones de consentimiento ya se cargan una vez por petición desde la tarea 6 (`TiposConsentimientoDePeticion`).

**Regresión**: `RequisitosDePersonaTest`, `VerificadorRequisitosTest` y `EjecutarAccionTest`, sin tocar, en verde.

## 2026-12-14 — Correcciones 11-14, tarea 9.1: `EscaneoReservado` sin una consulta por documento

Módulo: Consentimientos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 9, punto 1.

**El problema**: `EscaneoReservado::impide()`, enganchado en `DocumentoPolicy::view` y `gestionarPropio`, lanzaba una consulta de consentimientos por cada documento de cualquier listado de la custodia.

**Qué cambia**
- Los documentos de consentimientos reservados y sus titulares se cargan una vez por petición (`documento => titulares`), en dos consultas.
- Un documento que no está en esa lista sale sin consultar.
- `EscaneoReservado` pasa a `scoped`, así que Laravel lo vacía entre peticiones y trabajos de la cola. El proveedor lo olvida al guardar o borrar un `Consentimiento` o un `DocumentoConsentimiento`. Comprobado que nada cambia `reservado` ni crea vínculos con consultas masivas, que no disparan eventos.
- El último `withoutGlobalScope(AmbitoUoScope::class)` pasa a `Ciudadano::sinAmbito()`, pendiente de la tarea 2.
- La restricción no cambia: lo que impedía, impide.

**Decisión**: no hace falta mirar el tipo documental. La lista de reservados ya deja fuera, sin consultar, todo documento que no sea de un consentimiento reservado.

**TF-CON-57** (`Modules/Consentimientos/tests/Feature/EscaneoReservadoConsultasTest.php`)
- `DocumentoPolicy::view` sobre 20 documentos sin consentimientos lanza como mucho 2 consultas de consentimientos.
- El escaneo reservado de Hugo sigue impedido para la auxiliar y la directora, y visible para la psicóloga.
- Negativo comprobado: con el código anterior, 20 consultas.

**Regresión** en verde (18): `ReservadosTest`, `InterfazTest` (TF-CON-38) y `DocumentosPropiosTest`.

## 2026-12-14 — Correcciones 11-14, tarea 8: `SinLogicaEspecificaTest` recorre el código

Área: tests de arquitectura. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 8.

**Recorrido**: la constante `FICHEROS` (44 ficheros) se sustituye por un recorrido de `app/`, `resources/views`, `Modules/*/app` y `Modules/*/resources/views`. Seeders, factories, migraciones y tests quedan fuera. Ya no hay `assertFileExists`: renombrar o partir un fichero no rompe el test.

**`PROHIBIDOS` sale de los slugs y códigos reales.** El test, que pasa a `Tests\TestCase` con `RefreshDatabase`, lee de la base de datos:
- los tipos de centro que dejan las migraciones;
- los tipos de plan, escalas y fichas que crean `TipoPlanSeeder`, `EscalaSeeder` y `FichaSociodemograficaSeeder`;
- las definiciones del CIAM (`TiposPlanCiam::definiciones()`, `FichasCiam::definiciones()` y las constantes de `EscalasCiam`).

Un tipo nuevo de esos seeders queda cubierto sin tocar el test. La regla del prefijo `esp_` sobra: esos slugs salen ahora de `TipoPlanSeeder`.

**Decisiones**
- Es una consulta y no una constante compartida, porque los seeders definen los tipos con estructuras distintas. Extraer de sus ficheros con expresiones regulares cazaría también los códigos de los tramos de interpretación (`bajo`, `alto`…).
- `piso`, `css`, `pfeiffer` y `lawton` dejan de estar prohibidos: no los crea ninguna migración ni ningún seeder de configuración. El `piso` que hay en la base de datos de desarrollo viene de datos, no de la configuración.
- Por eso TF-PFE-38 usa `asp_general` en lugar del `'piso'` del ejemplo de la instrucción.

**Encontrado en código que ya existía** (no se arregla aquí):
- `Modules/Documentos/app/Services/ResolverFuentesInforme.php:218-220` lee las escalas `barthel`, `pfeiffer_spmsq` y `lawton_brody` por su código para las variables de los informes.
- Va a la lista de excepciones con fecha (2026-12-14) y abre entrada en el BACKLOG §1.4.

**Tests**
- TF-PFE-32 en verde, y su negativo de la búsqueda se mantiene.
- TF-PFE-38: un fichero nuevo, escrito fuera del repositorio y en ninguna lista, con `if ($tipo->slug === 'asp_general')`, se detecta. Renombrado, también.
- Negativo comprobado: con el recorrido limitado a una lista fija de ficheros, TF-PFE-38 falla.

## 2026-12-14 — Correcciones 11-14, tarea 7 (4/4): TF-CON-56, los componentes de la tarjeta autorizan por su cuenta

Módulo: Consentimientos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 7, cierre.

**TF-CON-56** (`Modules/Consentimientos/tests/Feature/ComponentesTarjetaTest.php`). Cada componente, llamado directamente, sin la tarjeta:
- **Fuera de ámbito** (una persona protegida sin acceso): ni la tarjeta, ni `GenerarConsentimiento`, ni `RegistrarFirmado`, ni `RequisitosPersonaCard` se montan (403).
- **Generar** un tipo reservado sin ver la HS: error y ninguna hoja. Con permiso se genera y emite `consentimiento-actualizado`.
- **Subir** la hoja de un tipo reservado o registrarlo como existente sin ver la HS: error y nada cambia. Con permiso se registra y se emite el evento.
- **La tarjeta**, al revisar, emite el evento.

**Negativos comprobados**
- Sin el `Gate::authorize('view', $this->persona)` del `mount` de los tres componentes nuevos, falla el de ámbito.
- Sin las dos comprobaciones de `registrar` de `RegistrarFirmado` (en `hojaElegida` y en `subir`), falla el de registrar.

**Tarea 7 cerrada**
- `ConsentimientosPersona` pasa de 647 a 200 líneas.
- Componentes nuevos: `RequisitosPersonaCard` (69 líneas), `GenerarConsentimiento` (185) y `RegistrarFirmado` (319).
- Traits: `PersonaDeLaTarjeta` y `EligeTipoDeConsentimiento`.
- Los tres bypass, en `Ciudadano::sinAmbito()`.
- `InterfazTest` adaptado por la DS-2026-12-14-06, ahora aplicada.

**Regresión**: `ComponentesTarjetaTest`, `InterfazTest` y `PantallasTest` en verde (13).

## 2026-12-14 — Correcciones 11-14, tarea 7 (3/4): `RegistrarFirmado`; la tarjeta queda con la lista y sus acciones

Módulo: Consentimientos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 7, tercer componente y reducción de la tarjeta.

**`RegistrarFirmado`** (`consentimientos.registrar-firmado`)
- Contiene los botones «Subir firmado» y «Registrar existente» y su modal: hoja pendiente o tipo y vía, resultado, quién firmó, fecha, escaneo y soporte.
- Autoriza `view` de la persona al montarse; `registrar` de cada registro de la hoja, o `generar` del tipo, en la acción. Como antes.
- Carga sus hojas pendientes con `view` y `registrar`.
- El botón «Subir firmado» de cada fila de la tarjeta le abre el modal con la hoja: `$dispatchTo('consentimientos.registrar-firmado', 'abrir-subir', { codigo })`.
- Al registrar emite `consentimiento-actualizado` con el aviso.
- Tiene 319 líneas, dentro de las «unas 300» de la instrucción.

**`ConsentimientosPersona`** pasa de 647 a 200 líneas.
- Le quedan la lista, revisar, revocar y anular, y el aviso.
- Usa `PersonaDeLaTarjeta`, sin `EligeTipoDeConsentimiento`.
- Ya no quedan en ella `withoutGlobalScope(AmbitoUoScope::class)`.
- Sus modales usan el marco común, con `partials/cuerpo-motivo.blade.php`.

**Vista**: `partials/cuerpo-registrar.blade.php`, para subir y para registrar existente.

**`InterfazTest::circuito_desde_la_tarjeta`** (DS-2026-12-14-06): la subida se hace sobre `RegistrarFirmado`, con las mismas comprobaciones y `assertDispatched`. La revisión sigue en la tarjeta.

**Regresión**: `InterfazTest` y `PantallasTest` en verde (9). `ui:auditar` sin infracciones.

## 2026-12-14 — Correcciones 11-14, tarea 7 (2/4): `GenerarConsentimiento`

Módulo: Consentimientos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 7, segundo componente.

**`GenerarConsentimiento`** (`consentimientos.generar-consentimiento`)
- Contiene el botón «Generar documento» y su modal: tipo, vía, quién firma y hermanos con los mismos otorgantes.
- Autoriza `view` de la persona al montarse, y `generar` de cada titular en la acción, igual que antes.
- Al generar, emite `consentimiento-actualizado` con el aviso de la hoja y descarga el PDF.

**Traits nuevos** en `Livewire/Concerns/`
- `PersonaDeLaTarjeta`: la persona con `Ciudadano::sinAmbito()`, `nombre()` y `usuario()`.
- `EligeTipoDeConsentimiento`: `tipoId`, `via`, `tiposDisponibles`, `tipoElegido`, `propuesta`, `relacionados()` y `viaElegida()`.
- Los usan `GenerarConsentimiento` y, hasta el commit siguiente, la tarjeta, que sigue registrando los existentes.
- Dos de los tres `withoutGlobalScope(AmbitoUoScope::class)` de la tarjeta (`persona`, `hermanosPosibles` y `relacionados`) pasan a `Ciudadano::sinAmbito()`. El tercero, el de `relacionados()`, va en el trait.

**Vistas**
- Marco común de los modales: `partials/modal.blade.php`, con título, cuerpo, cancelar y enviar.
- El cuerpo de generar va en `partials/cuerpo-generar.blade.php`.

**La tarjeta** escucha `consentimiento-actualizado`: recarga la lista y muestra el aviso si viene. El que emite ella misma no lo trae y no borra el suyo.

**`InterfazTest::circuito_desde_la_tarjeta`** (DS-2026-12-14-06): la generación se hace sobre `GenerarConsentimiento`, con las mismas comprobaciones y además `assertDispatched('consentimiento-actualizado')`. Subir y revisar siguen en la tarjeta.

**Regresión**: `InterfazTest` y `PantallasTest` en verde (9). `ui:auditar` sin infracciones.

## 2026-12-14 — Correcciones 11-14, tarea 7 (1/4): `RequisitosPersonaCard`

Módulo: Consentimientos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 7, primer componente.

**`RequisitosPersonaCard`** (`consentimientos.requisitos-persona-card`)
- Contiene la sección «Requisitos en sus centros», que sale de `ConsentimientosPersona`.
- Autoriza `view` de la persona al montarse y la busca con `Ciudadano::sinAmbito()`.
- Pinta `$detalle->descripcion`, la de la tarea 6: la vista ya no resuelve el verificador.
- Recalcula al recibir `consentimiento-actualizado`. Ahora lo emite la tarjeta al revisar, revocar y anular; antes vaciaba su propio `requisitos`.

`VerificadorRequisitos::descripcion()` se retira: ya no lo usa nadie y queda el `describir()` privado.

Sin cambios visibles. Regresión en verde, sin tocar ningún test: `InterfazTest` (incluido `requisitos_en_sus_centros`), `RequisitosDePersonaTest`, `ResultadoSinConsultasTest` y `VerificadorRequisitosTest`. `ui:auditar` sin infracciones.

## 2026-12-14 — Correcciones 11-14, tarea 6 (2/2): `x-requisitos::resultado` sin consultas ni reglas en la vista

Módulo: Requisitos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 6.

**Qué cambia**
- `DetalleVerificacion` tiene `descripcion`. La rellena `VerificadorRequisitos::verificar()` con el usuario del `ContextoAccion`, mediante el `describir()` privado, que también usa `descripcion()`.
  - RN-13 se mantiene: un requisito reservado no se nombra a quien no ve la Historia Social.
  - `descripcion()` sigue siendo público mientras lo use la tarjeta de consentimientos. Se retira con la tarea 7.
- `ResultadoVerificacion::etiquetaJustificacion()` monta el rótulo con `MINIMO_JUSTIFICACION`.
- `resultado.blade.php` ya no lleva `@php`: pinta `$detalle->descripcion` y la etiqueta. No hay cambios visibles.

**Tests** (`Modules/Consentimientos/tests/Feature/ResultadoSinConsultasTest.php`)
- TF-CON-54:
  - pintar el resultado no lanza ninguna consulta;
  - el reservado sale como `DESCRIPCION_RESERVADA` para el auxiliar y con su nombre para la psicóloga.
  - Negativo comprobado: con el componente anterior falla.
- TF-CON-55: el mínimo que se pinta es la constante. Con el código anterior también pasa, porque el 20 escrito a mano coincide; protege frente a que cambie la constante.

**Regresión** (37 en verde): `ResultadoComponenteTest`, `VerificadorRequisitosTest`, `RequisitosDePersonaTest`, `ReservadosTest`, `VerificacionTest`, `InterfazTest`, `PantallasTest` y `CitasTest`.

## 2026-12-14 — Correcciones 11-14, tarea 6 (1/2): el tipo de consentimiento, una vez por petición

Módulo: Consentimientos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 6, parte de Consentimientos. También la usará la tarea 9.2.

**`TiposConsentimientoDePeticion`** (`Modules/Consentimientos/app/Support/`)
- `porId(int)` carga el tipo con `versionPublicada.apartados` una sola vez por id.
- Está registrado como `scoped`: Laravel lo vacía entre peticiones y entre trabajos de la cola. Por eso no es una propiedad del verificador, que vive en el registro `singleton` y duraría lo que dure un worker.
- El proveedor lo olvida al guardar o borrar un `TipoConsentimiento`, una `VersionConsentimiento`, una `ReglaOtorgamiento` o una `ViaOtorgamiento`. Así, publicar una versión o marcar un tipo como reservado se ve en la misma petición.
- No se olvida con los apartados: solo cambian en versiones en borrador, que la verificación no lee.

**`VerificadorConsentimiento::tipo()`** lo usa en lugar de `TipoConsentimiento::find()`.

Los tests van en el commit siguiente, con el componente (TF-CON-54).

## 2026-12-14 — Correcciones 11-14, tarea 5 (2/2): el pie del plan sin el marcador de página

Módulo: Intervención. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 5, commit 2.

**El fallo**: un estilo con `{{ numero_pagina }}` en el pie lo imprimía literal en el documento del plan.

**Qué cambia**: `PlanPdfService::generar()` pasa el estilo por `EstiloInforme::separarNumeroPagina()`, el método compartido (`da323cbe`). Se queda con una sola numeración: la del pie de la derecha («Pág.», con `pagenum`).

**TF-PFE-37** (`DocumentoPlanSinHuecosTest`)
- Con el pie por defecto, y con uno de la UO que lleva el marcador, el PDF es válido, sin el marcador y con un solo «Pág.».
- Negativo comprobado: sin `separarNumeroPagina` falla.

**Regresión**: `DocumentoPlanTest` (TF-PFE-04 a 09) en verde.

**Sin tocar**: el doble número de los objetivos, que es una decisión del desarrollador en el BACKLOG.

## 2026-12-14 — Correcciones 11-14, tarea 5 (compartido): `EstiloInforme::separarNumeroPagina()`

Módulo: Documentos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 5. Es el cambio compartido, en su propio commit antes del de Intervención.

**`EstiloInforme::separarNumeroPagina(array $estilo): array{0: array, 1: bool}`**: retira `MARCADOR_NUMERO_PAGINA` del `html_pie` de un estilo resuelto y dice si lo llevaba.

**`ServicioGeneracionPDF::renderizar()`** lo usa en lugar de su código propio. Sigue dibujando el número aparte cuando el pie lleva el marcador.

**Regresión**: `DocumentosTest` (TF-DOC-79 y 80, marcador en el pie) en verde: 24.

## 2026-12-14 — Correcciones 11-14, tarea 5 (1/2): el documento del plan lleva el domicilio de la persona

Módulo: Intervención. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 5, commit 1.

**El fallo**: `pdf/plan.blade.php` leía `$ciudadano->domicilio`, un campo que no existe, y el `?? '—'` lo tapaba. Salía «—» en todos los planes.

**Qué cambia**
- `PlanPdfService::generar()` pasa a la vista el `domicilio`.
- Sale de `direccion_texto`, como en la ficha (`FichaCiudadanoPage`), y solo si `Gate::allows('view', $titular)`, que es la policy en la que se apoya la ficha (ámbito y colectivo protegido).

**Decisión**: ver el plan no basta para ver el domicilio. `PlanDeIntervencionPolicy::view` también deja entrar por el equipo del plan y por la consulta externa. Con la policy de la persona, el documento nunca enseña un domicilio que la ficha no enseñaría. Así no hace falta abrir una DS.

**TF-PFE-36** (`Modules/Intervencion/tests/Feature/Pdf/DocumentoPlanSinHuecosTest.php`)
- El PDF lleva «Domicilio: Calle de Alcalá 123, 3º B» y ningún `{{`, `}}` ni `numero_pagina`.
- Sin un usuario que pueda ver a la persona, el domicilio sale «—».
- Negativos comprobados: falla con el código anterior, y también sin la comprobación de la policy.

**Regresión**: `DocumentoPlanTest` (TF-PFE-04 a 09) en verde.

## 2026-12-14 — Correcciones 11-14, tarea 4: «Consentimientos pendientes» filtra antes de cortar a 200

Módulo: Consentimientos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 4.

**El problema**: `PendientesPage` cortaba a 200 y después pasaba la policy. Con muchas filas de personas que el usuario no ve por delante, sus pendientes no salían.

**Qué cambia**
- `Consentimiento::scopeVisiblesPara(User)`: la parte de `ConsentimientoPolicy::view` que cabe en SQL. Quita los consentimientos de las personas protegidas que el usuario no ve, con `VisibilidadProtegidas::ocultasPara()`, la misma consulta de los listados atada a `CiudadanoPolicy` por TF-AUT-17.
- `PendientesPage::leer()` aplica `visiblesPara` en la consulta.
  - Lo que queda (reservados con acceso a la Historia Social, RN-13, y el ámbito de la persona) lo decide la policy fila a fila, leyendo por lotes de 100 (`lazy`) hasta llenar el límite.
  - Orden estable con `id` como desempate.
- `LIMITE` pasa a pública.
- Aviso nuevo en la pantalla, `limiteAlcanzado`: si una lista tiene más filas visibles que el límite, la pantalla lo dice en lugar de cortar en silencio. Las filas que el usuario no ve no cuentan para el aviso.
- Cada lista se lee una vez por petición.

**Decisión**: la policy sigue decidiendo cada fila. Llevar a SQL el ámbito y el acceso a la Historia Social de los reservados duplicaría la policy sin test de paridad. `visiblesPara` quita en SQL lo más voluminoso (protegidas) y la lectura por lotes garantiza el resultado aunque quede algo por filtrar.

**Tests** (`Modules/Consentimientos/tests/Feature/PendientesLimiteTest.php`)
- TF-CON-52: 201 pendientes de protegidas por delante; el de la persona visible aparece y no hay aviso.
- TF-CON-53: 200 visibles y un reservado que el auxiliar no ve. El reservado no sale ni cuenta. Con uno visible más, el aviso sale.

**Negativos comprobados**
- Volver a «cortar y después filtrar» hace fallar los dos.
- Sin el filtro de la policy falla TF-CON-53.
- Quitar solo `visiblesPara` no hace fallar ninguno: es la parte SQL. Con la lectura por lotes, el resultado es el mismo y solo cambia cuántas filas se leen.

**Regresión**: `InterfazTest` en verde (7). `npm run build` y `ui:auditar` sin infracciones.

## 2026-12-14 — Correcciones 11-14, tarea 3.2 (Agenda): dar cita por `ejecutar()`; cierre de la tarea 3

Módulo: Agenda. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 3, commit 3.2.

**`CitacionService::darCita()`** crea la cita con `VerificadorRequisitos::ejecutar()`, dentro de la transacción de quien llama, con la solicitud y el slot ya bloqueados.

**Regresión**: sin tocar ningún test, 45 en verde:
- `CitasTest` de Consentimientos (enganches);
- de Agenda: `AccionesTest` de la agenda del centro, `PermisosCitaTest`, `InterfazCitasTest`, `CanalExternoCitaTest` y `TramitacionCitasTest`.

**CI-04, usos que quedan** de `Ciudadano::withoutGlobalScopes()` en las rutas de la comprobación. Ninguno es uno de los siete bloques y no se tocan:
- `CitacionService::marcarRequisitosPendientes()` (canal externo). Deliberado: solo verifica para dejar el evento «requisitos pendientes», sin bloquear ni crear (§7.2 del diseño de consentimientos). Cambiarlo haría fallar la cita externa de una persona dada de baja.
- `FichaPolicy` (`:41` y `:86`), `DerivacionesPlan:190`, `DetalleAccesoDrawer:106` y `AccesosRecientes:63` (Intervención). Son bypass de lectura que ya estaban; la instrucción los deja fuera.

**Tarea 3 cerrada**: `ejecutar()` (`d26a7fd8`) y los seis bloques de Intervención, Centro, Atención y Agenda.
- La instrucción hablaba de siete: `CitacionService` tenía dos usos, pero el segundo es el del canal externo, que solo verifica.
- TF-CON-50 y 51.

## 2026-12-14 — Correcciones 11-14, tarea 3.2 (Atención): el registro de atención por `ejecutar()`

Módulo: Atención. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 3, commit 3.2.

**`RegistroAtencionService::registrar()`**
- Con centro, verifica con `VerificadorRequisitos::ejecutar()`.
- Sin centro, solo crea, en su transacción. Es la variante de antes, que verificaba solo si había centro; el modelo rechaza después por RN-15.
- Fuera el `Ciudadano::withoutGlobalScopes()`.

**Regresión**: `CircuitoTest` (TF-CON-32, registrar atención y derivar) y `RegistroAtencionTest`, sin tocar: 12 en verde.

## 2026-12-14 — Correcciones 11-14, tarea 3.2 (Centro): la inscripción en una actividad por `ejecutar()`; la persona dada de baja ya no se inscribe

Módulo: Centro. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 3, commit 3.2.

**Qué cambia**
- `InscripcionActividadService::registrar()` usa `VerificadorRequisitos::ejecutar()`. El bloqueo consultivo de la sesión sigue en la transacción de fuera.
- El closure contiene la comprobación de plazas, la inscripción en el centro y la creación de la inscripción. El orden es el de antes: verificar, plazas, centro, crear, justificaciones y después `alInscribir`.

**Cambio de conducta declarado**: una persona dada de baja ya no supera la verificación. Antes, `withoutGlobalScopes()` la encontraba y la inscripción seguía adelante.

**TF-CON-51** (`Modules/Consentimientos/tests/Feature/Enganches/PersonaDeBajaTest.php`)
- Inscribir a una persona dada de baja falla y no deja inscripción. Restaurada, se inscribe.
- Negativo comprobado: con `withoutGlobalScopes()` en `ejecutar()`, la inscripción sale y el test falla.

**Regresión**: `AccionesTest` (enganches) y los cinco de actividades (`AforoTest`, `PermisosInscripcionTest`, `CicloVidaActividadTest`, `InscripcionPrescripcionTest` e `InscripcionLibreTest`), sin tocar. 38 en verde contando TF-CON-51.

## 2026-12-14 — Correcciones 11-14, tarea 3.2 (Intervención): apertura, plan y derivación por `ejecutar()`

Módulo: Intervención. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 3, commit 3.2.

Pasan a `VerificadorRequisitos::ejecutar()`:
- **`AperturaHistoriaService::abrir()`**: la creación de la historia. La transacción de fuera sigue, porque tiene antes la historia existente y RN-15 y después la referencia.
- **`PlanDeIntervencionService`**: la transacción de crear el plan era el bloque entero y se sustituye por `ejecutar()`.
- **`DerivacionService::derivar()`**: la creación de la derivación. Siguen dentro de su transacción el evento, el apunte y la alerta.

Fuera los `Ciudadano::withoutGlobalScopes()` de los tres servicios.

**Regresión**: `AccionesTest` y `CircuitoTest` de Consentimientos (enganches), `DerivacionTest`, `PlanCentroTest`, `PlanTipoTest`, `AsignacionReferenciaTest` y `UsuarioSinCentroTest`. Todos sin tocar: 54 en verde.

**TF-CON-51 no va con abrir historia.** Ya fallaba con una persona dada de baja por el `Ciudadano::findOrFail` de la asignación de referencia: el negativo no discrimina. Va con la inscripción en una actividad, en el commit de Centro.

## 2026-12-14 — Correcciones 11-14, tarea 3.1: `VerificadorRequisitos::ejecutar()`

Módulo: Requisitos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 3, commit 3.1.

**`ejecutar(ContextoAccion, int $ciudadanoId, ?string $justificacion, Closure $crear): Model`**
- Abre la transacción, exige con la persona de `Ciudadano::sinAmbito()`, ejecuta `$crear` y guarda las justificaciones vinculadas a lo creado. Devuelve lo creado, con `@template T of Model`.
- La persona sale de `Ciudadano::sinAmbito()`, que quita solo `AmbitoUoScope`: una persona dada de baja no se encuentra.
- La auditoría de una verificación fallida no cambia: `auditar()` reescribe con `afterRollBack` mientras quede una transacción abierta. Laravel ejecuta esos callbacks también al deshacer un savepoint, así que el registro sobrevive aunque `ejecutar()` vaya dentro de la transacción de un servicio.

**TF-CON-50** (`Modules/Requisitos/tests/Feature/EjecutarAccionTest.php`)
- Un bloqueante no crea nada y deja la verificación en la auditoría, también dentro de otra transacción.
- Con justificación, crea y la guarda vinculada.
- Si `$crear` falla, no queda ni lo creado ni la justificación.
- **Negativos comprobados**:

| Protección quitada | Qué falla |
|---|---|
| `ejecutar()` sin `DB::transaction` | el segundo: queda lo creado a medias |
| `auditar()` sin `DB::afterRollBack` | el primero: se pierde la auditoría |

`VerificadorRequisitosTest` sigue en verde sin tocarlo.

## 2026-12-14 — Correcciones 11-14, tarea 2.2: Consentimientos usa la historia vigente y el titular sin ámbito del núcleo

Módulo: Consentimientos. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 2, commit 2.2.

**Cambios**
- **`Consentimiento::titularSinAmbito()`** sustituye a los dos `titular()` privados de `ConsentimientoPolicy` y de `RegistroFirmaService`.
- **`GeneracionConsentimientoService`** usa `Ciudadano::sinAmbito()`.
- **`AccesoHistoriaPersona::ve()`** usa `HistoriaSocial::masSignificativaDe()`.
- **`MantenimientoConsentimientos::historiaCerrada()`** pasa a «tiene historia y ninguna está `vigente()`». Es lo que ya decía su comentario.
  - Antes comparaba con el literal `'cerrada'`.
  - Con los tres estados que existen (`abierta`, `en_seguimiento`, `cerrada`), el resultado es el mismo.

**DS-2026-12-14-05**, respuesta «Mantener las dos»: la policy y `AccesoHistoriaPersona` no se unifican.
- Unificarlas cambiaba el acceso. Con solo una historia cerrada, `enAmbito` pasaba de falso a verdadero.
- El porqué queda en el comentario de cada una. `enAmbito` solo cuenta la vigente, como `CiudadanoPolicy`; los reservados también la cerrada.

**Quedan sin tocar**
- Los tres `Ciudadano::withoutGlobalScope(AmbitoUoScope::class)` de `ConsentimientosPersona`: son de la tarea 7.
- El de `EscaneoReservado`: es de la tarea 9.1.

**Tests**: `HistoriaVigenteTest`, nuevo.
- **TF-CON-48**: con una historia vigente, `masSignificativaDe()` y `historiaPrincipalDe()` eligen la misma. Sin vigente, la primera cae a la última y la segunda da null.
- **TF-CON-49**: `vigente()` excluye la cerrada. El mantenimiento y la policy dan el mismo resultado con la historia en seguimiento y después cerrada.
- **Negativos comprobados**:

| Cambio | Resultado |
|---|---|
| `masSignificativaDe()` con `latest('id')` en vez de `abiertaPrimero()` | falla TF-CON-48 |
| `vigente()` que incluye `cerrada` | fallan los dos |

**Regresión**: `PermisosTest`, `ReservadosTest`, `MantenimientoTest`, `VerificacionTest`, `RegistroFirmaTest` y `GeneracionTest`, sin tocarlos: 27 en verde junto a los nuevos.

**CI-03**: `rg "'en_seguimiento'" vida/Modules/Consentimientos` no encuentra nada, y ya no queda ningún `HistoriaSocial::withoutGlobalScope` en el módulo.

## 2026-12-14 — Correcciones 11-14, tarea 2.1: historia vigente y persona sin ámbito, piezas compartidas

Área: modelos del núcleo (`vida/app`). Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 2, commit 2.1.

**`HistoriaSocial`**
- `scopeVigente()`: estado en `ESTADOS_ABIERTA`. `principal()` lo reutiliza.
- `scopeDeCiudadanoSinAmbito(int)`: quita solo `AmbitoUoScope` y filtra por persona.
- `masSignificativaDe(int)`: la vigente más reciente o, si no hay, la última; sobre `abiertaPrimero()`, que ya hizo la instrucción del 9 y 10 dic.
- La instrucción lo llamaba `principalDe()`. Se renombra a `masSignificativaDe()` porque `principal()` y `AmbitoUsuario::historiaPrincipalDe()` ya significan «solo la vigente».

**`Ciudadano::sinAmbito()`**: personas sin `AmbitoUoScope`, solo ese; las dadas de baja siguen fuera. Lo usarán las tareas 2, 3 y 7.

**`AmbitoUsuario::historiaPrincipalDe()`** usa `deCiudadanoSinAmbito()->principal()`.

**Sin cambio de conducta**: TF-AUT-17, la paridad de 170 aserciones, sigue en verde.

## 2026-12-14 — Comentarios de las DS: cabecera de `InformeResource` (DS-2026-12-14-04)

Instrucción `grok/2026-12-comentarios-ds-08-09.md`, tarea 7. Era la frase de la cabecera que la instrucción mandaba consultar si nombraba roles de forma incorrecta.

- **Antes**: «permite a supervisores y administradores consultar el estado de todos los informes». Nombraba roles y decía «todos».
- **Ahora**: «Lista los informes que deja ver `BackofficePolicy::verDocumentos`, sin los de personas protegidas que el usuario no puede ver, y permite anularlos cuando proceda.»
- Decisión de Francisco: reescribirla, la opción recomendada.
- Solo cambia el comentario.

## 2026-12-14 — Comentarios de las DS, tarea 7: `vida/app` (DS-2026-12-09-06)

Instrucción `grok/2026-12-comentarios-ds-08-09.md`, tarea 7. Solo comentarios.

**Docblocks que hablaban de roles; ahora nombran el permiso o la policy:**
- `AuditResource::canAccess()`: `trazabilidad.consultar`. Fuera la línea en blanco que sobraba.
- `PlantillaInformeResource` y `EstiloInformeResource`: `gestionarPlantillasInforme`.
- `AccesosExpedienteQuery::paraUsuario()`: `HistoriaSocialPolicy::verAccesos`.

**Frases quitadas o recortadas porque ya no son ciertas:**
- `InformeResource`: fuera «flujo Livewire, pendiente».
- `ConfiguracionHorarioLaboralResource`: fuera «hasta que el módulo de Agenda esté disponible». La descripción de pantalla de `:48` sigue en el BACKLOG.
- `ActividadCatalogosWidget`: fuera los dos TODO sobre un `App\Models\Audit` que ya existe. La consulta vacía no cambia.
- `CiudadanoService`: fuera las dos líneas del «stub».

**Pendiente**: la otra frase de la cabecera de `InformeResource` («supervisores y administradores… todos los informes») queda pendiente de la DS-2026-12-14-04. Nombra roles y dice «todos», y la lista filtra por la policy y por las personas protegidas (TF-AUT-18).

**Tests**: `ComentariosSinRellenoTest` y `DocblocksEstructuralesTest` en verde.

## 2026-12-14 — Comentarios de las DS, tarea 6: Atención (DS-2026-12-09-05)

Instrucción `grok/2026-12-comentarios-ds-08-09.md`, tarea 6. Solo comentarios.

- El docblock de `RegistroAtencion::crearDesdeOrigen()` ya no dice que lo llama el módulo Centro.
- No se retiran ni el método ni TF-AT-05. Sigue en el BACKLOG confirmar que es código muerto.

## 2026-12-14 — Comentarios de las DS, tarea 5: Mensajes (DS-2026-12-09-04, ampliada el 10 dic)

Instrucción `grok/2026-12-comentarios-ds-08-09.md`, tarea 5. Cambian comentarios y PHPDoc, y además los dos mensajes de `UnauthorizedException`.

**Comentarios**: nombran el permiso o la policy y el ámbito.
- `ControlAlertasPage::mount()`: `supervision.panel`.
- `NuevoAvisoSupervisor`, cabecera y `mount()`: `AlertaPolicy::crearAvisoEquipo` (permiso `mensajes.aviso_uo`), y solo una UO del ámbito (B10).
- `AlertaService::crearAvisoSupervisor()`: el `@param $uo` y el `@throws`.
- Los dos resúmenes de `UnauthorizedException`.

**Mensajes**:
- `noEsSupervisor()`: «El usuario #N no tiene permiso para enviar avisos al equipo.» No nombra el rol.
- `uoAjena()`: «…: está fuera de su ámbito.», en lugar de «no es su UO». La policy mira `uoSubtreeIds()`, no solo la UO propia.

**Tests**: ningún test compara esos textos. `ControlAlertasSupervisorTest` y `MensajeriaServiceTest`, sin tocarlos: 27 en verde.

## 2026-12-14 — Comentarios de las DS, tarea 4: Supervisión (DS-2026-12-09-03)

Instrucción `grok/2026-12-comentarios-ds-08-09.md`, tarea 4. Solo comentarios.

- El resumen de `centroDelSupervisor()` en `ActividadesPage` y en `ConfiguracionCentroPage` describe ahora el orden de `CentroDeUsuario::centroSupervisado()`:
  1. el centro elegido en el selector;
  2. si no, el activo;
  3. si no, el primero supervisable.
- Antes decía «la primera UO activa».

## 2026-12-14 — Comentarios de las DS, tarea 3: Ciudadanía (DS-2026-12-09-02)

Instrucción `grok/2026-12-comentarios-ds-08-09.md`, tarea 3. Solo comentarios: nombran la policy que decide, no el rol.

- **`FichaCiudadanoPage::puedeVerHistoria()`**: fuera las dos líneas sobre el middleware `role:intervencion`, que ya no existe. Queda el resumen; el comentario en línea ya nombra `HistoriaSocialPolicy::abrirPantallas`.
- **`CabeceraPersona::estadoHistoria()`**: ahora nombra `HistoriaSocialPolicy::abrirPantalla`, la misma condición que la ruta.
  - La instrucción decía `abrirPantalla`, y es lo que llama el código. La ficha usa `abrirPantallas`, sin modelo.
- **`AltaCiudadano`**: el docblock de `seleccionarExcepcionPadron()` y el comentario en línea nombran `CiudadanoPolicy::altaSinPadronProtegida`, con el permiso `ciudadano.alta_sin_padron_protegida`.

## 2026-12-14 — Comentarios de las DS, tarea 2: Prestaciones (DS-2026-12-09-01)

Instrucción `grok/2026-12-comentarios-ds-08-09.md`, tarea 2. Solo comentarios.

- El resumen de `PrestacionPersona::origen()` añade la inscripción en una actividad (F6-10) a los orígenes posibles.

## 2026-12-14 — Comentarios de las DS, tarea 1: Documentos (DS-2026-12-08-01)

Instrucción `grok/2026-12-comentarios-ds-08-09.md`, tarea 1. Solo comentarios.

- En `ResolverFuentesInforme::construirMapaValores()`, los cuatro comentarios de los merge tags que salen como «—» (expediente, plan, profesional y centro) remiten solo al BACKLOG.
- Ya no achacan el hueco a módulos que existen.
- Los valores no cambian.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 6: los scripts de transformación de la limpieza de comentarios se perdieron

Área: calidad. Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 6.

- **Qué se perdió**: los scripts de transformación de la limpieza de comentarios, que vivían en el scratchpad de una sesión anterior y no se versionaron:
  - `limpiar.php`;
  - `editar.php`, con las operaciones `drop`, `nosum`, `del` y `set`;
  - `params.php`, `multi.php`, `pares.php` y `pat.php`.
- **Búsqueda**: no aparecen ni en el scratchpad ni en el repositorio. Por indicación de la instrucción, no se reconstruyen.
- **Lo que sí está versionado**: los scripts de medición y verificación, `vida/scripts/calidad/medir-comentarios.php` y `ci08.php`.
- **Cómo se evidencia el criterio aplicado**: cada uno de los 13 pasos de la limpieza tiene su entrada en el CHANGELOG, con `CI-08` en verde y las cifras de antes y después de `medir-comentarios.php`. Los tests estructurales TF-QC-19 a 33 vigilan que no vuelva lo que se quitó.
- Tarea cerrada, sin DS.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 5c: el enlace de recuperación, en un servicio

Área: autenticación (`vida/app`). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 5 (c).

- Nuevo `App\Services\Auth\EnlaceRecuperacion::enviar(User, string $token): ResultadoAviso`, junto a `AvisosContrasena` y `AvisoContrasenaCambiada`. Monta la ruta `password.reset` y avisa por Comunicaciones (P9a).
- `User::sendPasswordResetNotification()` queda en una sola línea, la delegación. El modelo deja de importar `Comunicaciones`, `Destinatario` y `AvisosContrasena`.
- Comportamiento: el de TF-CIE-35, sin duplicar el test. `RecuperacionContrasenaTest` (TF-CIE-35 a 37), sin tocarlo: 4 en verde.
- PHPStan de los dos ficheros, sin baseline: ningún error. No queda ninguna entrada del baseline sin casar.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 5b: un aviso sin texto de correo es un error de programación

Módulo: Comunicaciones. Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 5 (b).

- `AvisoNotification::toMail()` lanza `LogicException("El aviso «tipo» no tiene texto de correo.")` en vez de `abort_if(..., 500)`. Un helper HTTP no tiene sentido en un job de cola y dejaba `HttpException` en `failed()` y en `envios_aviso.error`.
- Test **TF-CIE-43** (`Modules/Comunicaciones/tests/Feature/AvisoSinTextoCorreoTest.php`): un aviso solo con SMS enviado al transporte de correo falla con `LogicException`, y el envío queda «fallido» con `LogicException: …` en `error`.
- Negativo comprobado: con el `abort_if` de antes, el test falla porque llega un `HttpException`.
- `AvisosTest` sigue en verde sin tocarlo.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 5a (2/2): la recuperación de contraseña pregunta por el canal sin un aviso vacío

Área: autenticación (`vida/app`). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 5 (a).

- `ContrasenaOlvidadaController::enviar()` pasa a usar `Comunicaciones::puedeAvisarPor($destinatario, CanalAviso::Correo)`. Antes llamaba a `canalPara()` con `AvisosContrasena::recuperacion('')`, un aviso vacío montado solo para preguntar.
- El controlador deja de importar `AvisosContrasena`. El resultado es el mismo, porque ese aviso solo admite el correo.
- `RecuperacionContrasenaTest` (TF-CIE-35 a 37), sin tocarlo, y TF-CIE-42: 14 en verde junto a `AvisosTest`.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 5a (1/2): `Comunicaciones::puedeAvisarPor`

Módulo: Comunicaciones. Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 5 (a).

- `puedeAvisarPor(Destinatario, CanalAviso ...$canales): bool`: si algún canal de los pedidos está activo y el destinatario tiene su dato. Sigue el mismo orden y la misma preferencia que `canalPara()`, sin montar un aviso.
- `canalPara()` y el nuevo método comparten el recorrido en el privado `primerCanal($destinatario, callable $admite)`. `canalPara()` no cambia: le pasa `$aviso->admite(...)`.
- Test **TF-CIE-42** (`Modules/Comunicaciones/tests/Feature/PuedeAvisarPorTest.php`):
  - con el correo inactivo, falso aunque el SMS esté activo;
  - verdadero si se pide también el SMS;
  - con el correo activo, falso sin dirección de correo y sin canales pedidos.
- Negativo comprobado: sin el filtro de canales, el test falla.
- `AvisosTest` sigue en verde sin tocarlo.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 4.2: los canales de ventanilla

Módulo: Agenda. Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 4, commit 4.2.

- **`CanalSolicitudCita::deVentanilla()`**: devuelve presencial y teléfono.
- **`CanalSolicitudCita::desdeVentanilla(?string)`**: el teléfono si el valor es `telefonico` y presencial en cualquier otro caso.
  - Hace exactamente lo que hacían las cuatro comparaciones con `'telefonico'`: tres en `DaCitasEnAgenda` y una en `CitaDirectaPage`.
  - Sin cambio de comportamiento.
- **Pantallas**:
  - `DaCitasEnAgenda` y `CitaDirectaPage` exponen la propiedad computada `canalesVentanilla`.
  - Los radios de «dar cita», «cita nueva» y `cita-directa-page` se pintan con un `@foreach` y `label()`. Las etiquetas son las mismas: «Presencial» y «Teléfono».
  - La validación de `dar.canal` pasa de `in:presencial,telefonico` a `Rule::in(...deVentanilla())`, con el mismo conjunto.
  - Los ids `dar-canal-telefono` y `nueva-canal-telefono` pasan a terminar en `-telefonico`. Nadie dependía de ellos.
- **Decisión de implementación**: la instrucción situaba `deVentanilla()` en `CanalCitaEvento`. Se pone en `CanalSolicitudCita`, junto a `desdeVentanilla()`, porque estos radios fijan el canal de la solicitud y el del evento sale de ahí (`CanalCitaEvento::desdeSolicitud`).
- **CI-04**: `rg "'telefonico'"` no encuentra nada en `Agenda/resources` ni en `Agenda/app/Livewire`. Quedan los `'presencial'` de los valores por defecto de las propiedades, que no son comparaciones.
- **TF-CIE-41 (4.2)**: un tercer test en `CanalesFormularioTest`.
  - Dar cita ofrece los dos canales con su etiqueta y no ofrece `interno`, que la validación rechaza.
  - Con teléfono, la solicitud queda en `Telefonico`.
  - Negativos comprobados: `desdeVentanilla` que siempre devuelve presencial, y `dar.canal` sin `Rule::in`. En los dos falla.
- **Regresión**: `CanalesFormularioTest`, `CanalHistorialTest`, `AccionesTest`, `InterfazCitasTest` y `AgendaPublicadaTest`, 36 en verde. `ui:auditar` sin infracciones.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 4.1: los canales de los formularios de la cita salen del enum

Módulo: Agenda. Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 4, commit 4.1.

**`CanalCitaEvento`**
- Nuevo `deFormulario(): list<self>`, que devuelve presencial, teléfono e interno.
- Nuevo `etiquetaFormulario()`: «Sin la persona» para `Interno`. `label()` no cambia, porque la usa el historial.
- Se elimina `VALORES_FORMULARIO`.

**Pantallas**
- `CitaPage` y el trait `MueveCitasEnAgenda` (de `AgendaCentroPage`) exponen la propiedad computada `canalesFormulario`.
- Sus cuatro reglas pasan a `Rule::in(array_column(CanalCitaEvento::deFormulario(), 'value'))`.
- `cita-page.blade.php` pierde el array `$canales` del `@php`. Los dos selectores y los radios de «mover» y «cancelar» de `panel.blade.php` se pintan con un `@foreach`.
- Los ids de los radios pasan a ser `{mover|cancelar}-canal-{valor}`: el de teléfono era `-telefono` y ahora es `-telefonico`. Ningún test ni script dependía de él.

**TF-CIE-41** (`Modules/Agenda/tests/Feature/AgendaCentro/CanalesFormularioTest.php`, 2 tests)
- La cita ofrece en reprogramar y en cancelar exactamente los canales de `deFormulario()`, con su etiqueta. Sin `api`, que la validación rechaza en los dos formularios.
- La agenda del centro ofrece en cancelar los mismos canales como radios.
- Negativos comprobados:

| Cambio | Resultado |
|---|---|
| `Api` en `deFormulario()` | falla |
| cancelar sin `Rule::in` | falla |
| el panel con `label()` en lugar de `etiquetaFormulario()` | falla |

**Regresión y comprobaciones**
- `CanalHistorialTest` (TF-CIE-11 y 12, sin tocarlo), `HistorialFichaTest` y TF-CIE-41: 11 en verde.
- `ui:auditar`: sin infracciones.
- CI-04: `VALORES_FORMULARIO` ya no aparece.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 3.2 (c) y 3.3: `VigilanciaSistema` solo recorre las comprobaciones, y factoría de avisos

Área: sistema (`vida/app`). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 3, commits 3.2 (c) y 3.3.

**Comprobaciones de infraestructura**, una clase cada una en `App\Services\Sistema\Comprobaciones\`: `ComprobacionPlanificador`, `ComprobacionColaFallidos`, `ComprobacionCallejero`, `ComprobacionAntivirus`, `ComprobacionHerramientasPdf` (con su `pdfMinimo()`) y `ComprobacionDisco`.
- Tienen el mismo código, `clave`, `titulo`, `detalle` y `huella` que antes.
- Se etiquetan en `AppServiceProvider`. `VigilanciaSistema` recibe la etiqueta con `giveTagged()`.

**`VigilanciaSistema`**
- Solo recorre las comprobaciones, deduplica por huella (`CLAVE_ACTIVOS`, sin cambios) y avisa.
- Ya no importa modelos de Intervención, Organización, Prestaciones ni Agenda.
- Pasa de 422 a 110 líneas.
- El correo sale de la factoría `AvisosSistema::falloVigilancia()`, como `AvisosContrasena`.
- El orden de los fallos sigue el de registro (núcleo y luego módulos por `bootstrap/providers.php`). Solo cambia el orden de las líneas que escribe el comando; los avisos son los mismos.

**TF-BLQ-63** (`tests/Feature/Sistema/VigilanciaComprobacionesTest.php`), con todo fallando a la vez:
- cada comprobación etiquetada devuelve un `FalloVigilancia`, sin claves repetidas, y son las 10 de hoy;
- una comprobación nueva registrada solo con la etiqueta aparece en `VigilanciaSistema::comprobar()` y en la salida de `sistema:vigilar`.

**Negativos comprobados**:

| Protección quitada | Qué falla |
|---|---|
| Agenda sin registrar la suya | los dos tests, «two arrays are equal» |
| la vigilancia con una lista fija en lugar de la etiqueta | el segundo |
| `ComprobacionDisco` con la clave `cola` | el primero, «Hay claves repetidas: …» |

**Regresión**: sin tocar `VigilanciaSistemaTest`, `VigilanciaCatalogosTest` ni `VigilanciaConfiguracionCentrosTest` (más `CentroMinimoFuncionalTest` y TF-BLQ-63), 21 en verde.

**3.3, retoques**: no queda nada que cambiar.
- Las cabeceras de `VigilanciaSistema` y de `ComprobacionVigilancia` ya no enumeran las comprobaciones.
- «Sin modelo de origen» sigue teniendo sentido: `origen_type` es la vigilancia con `origen_id` 0. No se toca, como tampoco `$description` de `VigilarSistemaCommand`.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 3.2 (b): las comprobaciones de dominio, en su módulo

Área: Agenda, Organización, Intervención y Prestaciones. Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 3, commit 3.2 (b).

- Cuatro clases que implementan `ComprobacionVigilancia`, cada una registrada con `ComprobacionVigilancia::ETIQUETA` en el proveedor de su módulo:
  - `Modules\Agenda\Services\Vigilancia\ComprobacionConfiguracionCentros`, sobre `MotivoCuadranteVacio::todosEn()` y con la fecha de hoy (DS-2026-12-14-03);
  - `Modules\Organizacion\Services\Vigilancia\ComprobacionColectivosProtegidos`;
  - `Modules\Intervencion\Services\Vigilancia\ComprobacionTiposPlan`;
  - `Modules\Prestaciones\Services\Vigilancia\ComprobacionPrestacionesSinTipoCentro`.
- Copian tal cual de `VigilanciaSistema` la `clave`, el `titulo`, el `detalle` y la `huella`.
- Todavía nada recorre la etiqueta, así que la vigilancia no cambia. El commit (c) quita las versiones de `VigilanciaSistema`.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 3.2 (a): interfaz `ComprobacionVigilancia`

Área: sistema (`vida/app`, lo compartido). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 3, commit 3.2, partido en tres para no tocar a la vez lo compartido y los módulos que lo usan:
- (a) la interfaz;
- (b) las comprobaciones de dominio en sus módulos;
- (c) `VigilanciaSistema` las recorre.

Cada uno deja la vigilancia funcionando igual.

- `App\Services\Sistema\ComprobacionVigilancia` (`comprobar(): ?FalloVigilancia`), con la etiqueta del contenedor `ETIQUETA = 'sistema.vigilancia.comprobaciones'`, como `DocumentoPolicy::ETIQUETA_ACCESOS`. Todavía nada la implementa ni la recorre.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 3.1: corrección del CI rojo (`horario_habitual`)

Área: Agenda. Corrige el run 49306779130 de «Calidad de código» (en rojo sobre `fec14758`).

- **El fallo**: en `fec14758` di a `PerfilHorarioProfesional::$horario_habitual` la forma exacta (`list<array{inicio, fin}>` por día). PHPStan dio entonces por siempre ciertos los `is_array()` e `isset()` defensivos de `CentroDeUsuario` (Centro). Además, sobraban las dos entradas del baseline de `centro.neon` de ese fichero.
- No lo vi porque analicé solo `Modules/Agenda`.
- **La corrección**: `array<array-key, mixed>`. Es un JSON sin validar y quien lo lee comprueba la forma.
  - Con eso desaparece el error de iterable sin tipo, cuya entrada ya se había retirado de `agenda.neon`.
  - Las dos entradas de `CentroDeUsuario` vuelven a casar: lo comprobé con un análisis sin baseline.
- **PHPStan completo** en local, sin rutas, como el CI: código 0, sin errores.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 3.1 (vigilancia): la de centros reutiliza `MotivoCuadranteVacio`

Área: sistema (`vida/app`). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 3, commit 3.1. DS-2026-12-14-03 (implementada, a confirmar por Francisco).

- `VigilanciaSistema::configuracionCentros()` usa `MotivoCuadranteVacio::todosEn($centro, today())`.
  - Pierde sus consultas propias a `HorarioCentro`, `PerfilHorarioProfesional` y `ConfiguracionEfectivaCentro`, y esos tres `use`.
  - Pasa de 439 a 422 líneas.
- El orden de los motivos y el texto no cambian (tipo de slot, horario, perfiles), así que la huella es la misma y los avisos ya enviados no se repiten.
- **Fecha que manda: hoy** (DS-2026-12-14-03, opción (a)), no el día 1 del mes como el cuadrante.
  - La vigilancia mira si el centro está configurado ahora, para corregirlo. El cuadrante del mes que se quedó sin huecos ya lo avisa la publicación.
  - Es la conducta de antes.
- **TF-BLQ-64** (`VigilanciaConfiguracionCentrosTest::tf_blq_64…`): con fecha 20 dic y un horario vigente desde el 15 dic, `delMes(…, 2026, 12)` da «sin horario vigente», pero `sistema:vigilar` da «Todo en orden.». El 10 dic sí avisa de «sin horario vigente».
  - **Negativo comprobado**: con `today()->startOfMonth()` en la vigilancia, el test falla («Expected status code 0 but received 1»).
- **Regresión**, sin tocar los tests salvo añadir TF-BLQ-64: `VigilanciaSistemaTest`, `VigilanciaCatalogosTest`, `VigilanciaConfiguracionCentrosTest` y `CentroMinimoFuncionalTest`, 19 en verde.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 3.1 (Agenda): `MotivoCuadranteVacio::todosEn()` y scope `vigentesEn`

Área: Agenda (servicio compartido que usará la vigilancia del sistema). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 3, commit 3.1, la parte del módulo (va antes que el commit de `app/`).

- **`MotivoCuadranteVacio`**:
  - `todosEn(Centro, CarbonInterface $fecha)` devuelve **todos** los motivos de ese día, en el orden de la vigilancia: tipo de slot, horario, perfiles;
  - `delMes()` sale de la misma comprobación (`motivos()`): el horario el día 1 y los perfiles que se solapan con el mes, como antes, y devuelve el primero en el orden de antes (horario, tipo de slot, perfiles);
  - `delCuadrante()` usa las mismas piezas (`hayHorarioEn()`, `tieneTipoSlotActivo()`). Sin cambio de conducta.
- **`PerfilHorarioProfesional`**:
  - scope `vigentesEn($desde, ?$hasta)`: vigentes en una fecha, o que se solapan con un periodo;
  - `vigentes()` (hoy) delega en él;
  - `@property` de `horario_habitual` con su forma. Se retira su entrada de `phpstan-baseline/agenda.neon`, y `phpstan analyse Modules/Agenda` queda limpio.
- **`CuadranteGeneratorService`** usa `vigentesEn($primerDia, $ultimoDia)`: la misma consulta de solape que tenía escrita, con resultado idéntico. El materializador no cambia.
- **`SemanaTipoComponent`** (recuento de perfiles) y **`ExcepcionesSupervisorPage`** (profesionales del centro y pertenencia) **no** filtran por vigencia: con el scope cambiaría su resultado, así que no se tocan.
- **Regresión**: `CuadranteMesTest`, `PublicacionAutomaticaCuadrantesTest`, `CuadranteSupervisorTest`, `IntegridadCasosLimiteTest`, `PerfilHorarioPorDefectoTest`, `VigilanciaConfiguracionCentrosTest` y `CentroMinimoFuncionalTest`: 43 en verde.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 2.2: TF-QC-32 y TF-QC-33, docblocks huérfanos y resúmenes de relleno sin lista de frases

Área: tests de arquitectura y comentarios de Agenda y Supervisión. Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 2, commit 2.2.

**Comprobaciones nuevas** en `Tests\Support\ComentariosDeRelleno`, sobre `token_get_all()` y sin frases. Recorren `app/` y la carpeta `app` de cada módulo. El test es `tests/Feature/Arquitectura/DocblocksEstructuralesTest.php`.
- **TF-QC-32** (`docblocksHuerfanos`): un docblock seguido de otro sin más que espacios o comentarios `//` entre medias, o un docblock sin declaración detrás (`}` o fin de fichero).
- **TF-QC-33 (a)** (`paramsQueRepitenLaFirma`): `@param int|string|bool|float $x` cuyo tipo, con `?` si lo lleva, ya está en la firma de la función, y cuya descripción está vacía o solo repite el nombre o el tipo. Los tipos que necesita PHPStan no entran.
- **TF-QC-33 (b)** (`resumenesQueSoloSonElVerbo`, solo en `/Policies/`): un docblock de una línea en un método público que empieza por un infinitivo (morfología `-ar/-er/-ir`, no una lista), de 8 palabras o menos y sin «:», paréntesis, comas, código, cifras, «RN» ni `@`.
  - Un falso positivo entre los 61 resúmenes de una línea que quedan: `ConsentimientoPolicy::registrar` («Subir el firmado de una hoja generada.» dice qué es «registrar» frente a «generar»).
  - Se exceptúa por fichero y método, con su motivo, en `RESUMENES_CON_MATIZ`. Así que (b) se queda.
- **Comentario obsoleto**: no hay comprobación general. Un comentario que describe algo que el código ya no hace no se detecta sin una lista de frases; la defensa es la regla de `CLAUDE.md` §2 y la revisión.

**Recuentos**
- Sobre el árbol anterior al 2.1 (`99215fed`):
  - TF-QC-32: 5, los tres del informe (`User.php:205`, `CitaPage.php:63`, `CitacionService.php:453`) y dos en `ConfiguracionCentroPage.php:56` y `:58`, que no estaban en la lista;
  - TF-QC-33 (a): 1;
  - TF-QC-33 (b): 10, los 8 del informe, `CitaPolicy::identificar` y el falso positivo.
- Después del 2.1: TF-QC-32, 2; (a), 1; (b), 1 (el falso positivo).
- (a) encuentra muy pocos, así que no hace falta DS.

**Correcciones de este commit** (solo comentarios; CI-08: «OK (2 ficheros, tokens idénticos)»)
- `ConfiguracionCentroPage`: dos docblocks de propiedades que ya no existen («Modo de agenda…», «Modo de agenda anterior al cambio…»).
- `PublicacionAutomaticaCuadrantes::motivoParaSaltar()`: los `@param` «Centro.», «Año.» y «Mes.».

**Negativo comprobado**: devolví a su versión de `99215fed` `User.php`, `CitaPage.php`, `CitacionService.php`, `ElementoDirectorioPolicy.php` y `PublicacionAutomaticaCuadrantes.php`. Los dos tests fallan con:
```
app/Models/User.php:205: docblock seguido de otro docblock
Modules/Agenda/app/Livewire/Citas/CitaPage.php:63: docblock seguido de otro docblock
Modules/Agenda/app/Services/Citas/CitacionService.php:453: docblock seguido de otro docblock
Modules/Agenda/app/Services/PublicacionAutomaticaCuadrantes.php:85: @param int $mes Mes.
Modules/Comunitaria/app/Policies/ElementoDirectorioPolicy.php:20: viewAny — Ver el directorio.
Modules/Comunitaria/app/Policies/ElementoDirectorioPolicy.php:26: view — Ver la ficha y sus contactos.
```
Restaurados, los dos pasan. La rama «docblock sin declaración detrás» la comprobé con un fichero sintético: un docblock antes del `}` de la clase da «6: docblock sin declaración detrás».

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 2.1: docblocks apilados y huérfanos, cabecera de `VigilanciaSistema` y resúmenes de relleno en policies

Área: transversal (solo comentarios). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 2, commit 2.1.

**Docblocks apilados y huérfanos**
- `User`: el docblock de `canAccessPanel()` («Solo roles de gestión y supervisión…») había quedado encima del de `sendPasswordResetNotification()`. Se quita de ahí, y `canAccessPanel()` recibe uno que dice lo que hace: el panel es el backoffice, con `backoffice.acceder` y sin estar dado de baja.
- `CitaPage::mount()`: los dos docblocks apilados se funden en uno.
- `CitacionService`: se borra el «Si la hora de la cita ya pasó» suelto que quedó al mover `yaEmpezo()` a `Cita`.

**Cabecera de `VigilanciaSistema`**
- Ya no dice que el correo queda para más adelante. Los fallos se avisan en VIDA y por correo a cada `adm_sistema` activo (P9d), además del log.

**Resúmenes de relleno en policies**
- Revisé a mano los 70 docblocks de una línea sobre métodos públicos de `app/Policies` y `Modules/*/app/Policies`.
- Borré los 12 que solo repiten el verbo del método:
  - `TipoCentroPolicy::renombrar` y `::gestionarCalendario`;
  - `CentroPolicy::renombrar`;
  - `ElementoDirectorioPolicy::viewAny` y `::view`;
  - `VinculoComunitarioPolicy::viewAny` y `::update`;
  - `ContactoComunitarioPolicy::update` y `::create`;
  - `CitaPolicy::identificar`;
  - `ProfesionalPolicy::desactivar`;
  - `FichaPolicy::crearDePersona`.
- Los demás se quedan porque llevan una regla, una RN, una restricción o qué abarca la habilidad. Por ejemplo, «Tomar, soltar, citar y desistir.» o «Editar los datos (solo si está activo).».

**Comprobaciones**
- **CI-08** (`php scripts/calidad/ci08.php HEAD` sobre los 12 ficheros): «CI-08: OK (12 ficheros, tokens idénticos)».
- **TF-QC-19 a 31** (los 14 `ComentariosSinRellenoTest`): en verde.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 1 (cierre): Consentimientos e Intervención con los scopes de la historia

Área: Consentimientos e Intervención. Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 1, aceptación. Adelanta la parte de la tarea 2 de `2026-12-correcciones-informes-11-14.md` que pide reutilizar los scopes de la historia en Consentimientos («reutilízalos si existen»).

- `ConsentimientoPolicy::enAmbito()` usa `AmbitoUsuario::historiaPrincipalDe()` en lugar de su propia consulta con los estados escritos.
- `AccesoHistoriaPersona` y `AvisoPlazasService::historiaDe()` usan `HistoriaSocial::abiertaPrimero()`.
- **Literales que quedan, a propósito**:
  - escrituras de un estado concreto: `AperturaHistoriaService` crea la historia `abierta`, y `CierreHistoriaService` la devuelve a `abierta`;
  - correspondencia estado → texto o tono: `Tonos` de Intervención, la etiqueta de `ciudadano-page.blade.php` y `HistoriaSocial::etiquetaEstado()`.
  Ninguno decide qué historia es la abierta ni la principal.
- **Regresión**: `ReservadosTest`, `PermisosTest` y `PropietarioTest` (Consentimientos), y `PrescripcionTsrTest` y `PlazasRecursosTest` (Intervención): 44 en verde.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 1 (cierre): scope `HistoriaSocial::abiertaPrimero()`

Área: modelos compartidos (`vida/app`). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 1, aceptación («ningún otro sitio con la lista de estados de la historia abierta»).

- Scope `abiertaPrimero()`: la principal si la hay y, si no, la más reciente aunque esté cerrada. Desempata por `id`, como `principal()` (DS-2026-12-14-02).
- Lo usan dos sitios que tenían escrito el mismo `orderByRaw` (commit siguiente, de módulos): `AvisoPlazasService::historiaDe()` y `AccesoHistoriaPersona` (Consentimientos).

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 1.4: inventario de listados de personas y corrección de la solicitud de prestación

Área: transversal (inventario) y Prestaciones (corrección). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 1, commit 1.4.

**Inventario.** Revisé los puntos de partida de la instrucción y además todas las consultas de personas, informes, documentos o historias (`Ciudadano::withoutGlobalScope…`, `Ciudadano::query`, `Informe::query`, `Documento::query`, `HistoriaSocial::withoutGlobalScope`) de Livewire, Filament y los controladores que no pasan por `PresentacionPersona`, `Gate`, `can` ni el servicio. Fuera de los de la tabla, solo salieron:
- `DocumentoController`, que autoriza con `DocumentoPolicy::view`;
- `SolicitarPrestacion`, que no es un listado;
- `AccesosRecientes`, que autoriza con `AccesoExpediente`;
- `ConvivientesPadron`, con el titular de la ficha ya autorizada.

Los recursos de Filament con `nombre_completo` (`ProfesionalResource`, `UsuarioResource`, `UnidadOrganizativaResource`) son de profesionales.

| Lista | Qué enseña de la persona | Cómo filtra hoy |
|---|---|---|
| `AuditResource` (columna «Ciudadano») y `ViewAudit` | `CIU-<id>` / el id | Nada. Basta con el id: no identifica a la persona sin otra consulta, y el registro de auditoría es justo donde se revisan los accesos a protegidas. No se cambia |
| `DocumentoResource` | documentos vinculados | Servicio (`VisibilidadProtegidas`, 1.2) |
| `InformeResource` | nombre, plantilla | Servicio (1.3) |
| `DocumentosCiudadano` (lista y otros vinculados) | documentos y convivientes | `view` por fila (`Gate` y `PresentacionPersona::visible`) |
| `BuscarCiudadanoPage` (alias, nombre, documento, HSU) | la protegida sale sin datos, con iniciales y «Solicitar acceso» | `view` por fila. **Deliberado**: lo decidió Francisco en DS-2026-12-12-03 (iniciales solo donde se pide acceso), así que no hay DS nueva |
| `MisCasosPage` (búsqueda, orden y página) | nombre | `view` por fila (`PresentacionPersona::paraListado`): enmascarada, y no se encuentra por su nombre real |
| `MisEncargosPage` | nombre | `view` por fila (`paraListado`) |
| `CasosProfesional` (Supervisión) | nombre | `view` por fila (`paraListado`) |
| `UnidadConvivenciaPanel` (convivientes y buscador) | nombre | `view` por fila (`paraListado`; el buscador descarta lo que no es visible) |
| `RelacionesPersona` | nombre | `view` por fila (`paraListado`) |
| **`SolicitudPrestacionPage`** (desplegable de convivientes y «Otras personas afectadas») | **nombre completo** | **Nada. Corregido** (abajo) |
| `BuscadorPersonasCita` y `BuscaPersonas` | nombre, documento y teléfono | Por nombre se descarta lo que no es visible. Por documento la protegida sale «restringida», sin datos (`visible` por fila) |
| `BuscaCitasEnAgenda` | nombre y citas | `view` por fila: la protegida sale «restringida», sin citas |
| `PanelRedaccion` (Mensajes, buscador y `agregarCiudadano`) | nombre | `Gate::allows('view')` por fila; `Gate::authorize` al añadir |
| `AuditoriaPage` (Supervisión) | nombre | `AmbitoUoScope` (RN-17 y accesos aprobados) |

**Corrección.** `SolicitudPrestacionPage` enseñaba el nombre completo de una conviviente protegida que el usuario no ve:
- en el desplegable «Añadir persona de la unidad de convivencia…» (`miembrosUc`);
- en «Otras personas afectadas».

Además, `anadirPersona()` aceptaba cualquier id de la unidad de convivencia. Ahora:
- `miembrosUc` descarta a quien no es visible (`PresentacionPersona::visible`), como `DocumentosCiudadano`;
- `anadirPersona()` solo acepta a una de las personas que se ofrecen;
- el nombre de las afectadas sale de `PresentacionPersona::paraListado()` (nuevo computed `nombresAfectadas`). La protegida sale como «Persona con protección especial».

**TF-AUT-19** (`Modules/Prestaciones/tests/Feature/Solicitudes/ConvivientesProtegidosSolicitudTest.php`):
- `$tsNorte` no ve a las dos convivientes protegidas de Ana (con la historia en CSS Sur):
  - el desplegable solo ofrece a Luis;
  - la página no enseña sus nombres y sí «Persona con protección especial»;
  - con el id manipulado, `anadirPersona` da error y no la añade.
- Con un acceso aprobado vigente, se ofrecen y salen con su nombre.
- **Negativos comprobados**, una protección rota cada vez:

| Protección quitada | Qué falla |
|---|---|
| filtro del desplegable | `assertSame([luis])`: «two arrays are identical» |
| `anadirPersona` con `find` | `assertFalse(…exists())`: «false is true» |
| nombre de las afectadas con `nombre_completo` | `assertDontSee` del nombre |

- `ui:auditar`: sin infracciones (tras `npm run build`).
- **Regresión**: `SolicitudCicloTest`, `PermisosSolicitudTest`, `ResolucionTest` y `ActualizacionTest`, más TF-AUT-19: 33 en verde.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 1.3: `InformeResource` sin los informes de protegidas que el usuario no ve

Área: Documentos (backoffice). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 1, commit 1.3. Cierra la entrada del BACKLOG §1.1 «Lista de informes del backoffice con personas protegidas».

- `InformeResource::getEloquentQuery()` quita los informes cuyo `ciudadano_id` está en `VisibilidadProtegidas::ocultasPara()`. Así lo respetan la tabla, la búsqueda y la página de detalle por URL directa.
- Se mantiene el filtro de `table()` por la UO de la plantilla para la supervisión.
- **TF-AUT-18** (`Modules/Documentos/tests/Feature/Cierre/InformesProtegidasListaTest.php`):
  - `adm_sistema` y la supervisión con `intervencion` de CSS Sur no ven el informe de Marta (protegida, con la historia en CSS Norte): ni en la tabla ni en la consulta del recurso, y por URL directa reciben 403 o 404;
  - el informe de Ana (no protegida) lo siguen viendo;
  - la supervisión con `intervencion` de CSS Norte (RN-17) y `adm_sistema` con un acceso aprobado vigente sí lo ven.
  - **Negativo comprobado**: sin el filtro (`return $query;`), `assertCanNotSeeTableRecords` falla para `adm_sistema`.
- **Regresión**: `DocumentosBackofficeTest`, `BackofficeAmbitoTest`, `BackofficePermisosTest` y `FilamentPanelAccessTest`, 35 en verde.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 1.2: `VisibilidadProtegidas` sale de `CiudadanoPolicy`, con test de paridad

Área: autorización (`vida/app`). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 1, commit 1.2.

**El servicio**
- `App\Services\VisibilidadProtegidas::ocultasPara($usuario)` devuelve la subconsulta de ids de las personas protegidas que el usuario no ve:
  - reutiliza `AmbitoUsuario::uoIdsProtegidos()`, `EncargosDeUsuario::personaIds()` y los scopes `HistoriaSocial::principal()` y `AccesoProtegido::vigentes()` del 1.1;
  - va junto a `AmbitoUsuario`, sin subcarpeta `Ambito`, porque es el único servicio de ese tipo;
  - quien decide sigue siendo `CiudadanoPolicy::view()`.
- `CiudadanoPolicy::protegidasNoVisibles()` se borra, sin dejar alias. `PERMISO_LEER` y `PERMISO_LEER_POR_ENCARGO` pasan a públicas para que el servicio pregunte por los mismos permisos.
- `DocumentoResource::getEloquentQuery()` usa el servicio. CI-02: `rg protegidasNoVisibles vida` no encuentra nada.
- El fragmento «planes no cerrados de centros de estas UO» se escribe una sola vez, en `AmbitoUsuario::historiasConPlanEnCursoEn()`. Lo usan `restringirHistoriasGestionables()` y el servicio.

**TF-AUT-17** (`Modules/Intervencion/tests/Feature/Autorizacion/VisibilidadProtegidasParidadTest.php`)
- Matriz de 16 usuarios × 13 personas. Para cada protegida, `view` es verdadero si y solo si la persona no está en la subconsulta. Las no protegidas (Ana, y la persona con la historia marcada pero sin marca en la ficha) nunca están en ella.
- Usuarios:
  - encargo aceptado, no aceptado, y cerrado con acceso vigente;
  - intervención con la UO de la historia y fuera de ella;
  - equipo de un plan en curso;
  - acceso vigente, caducado, denegado y pendiente;
  - supervisión con `intervencion` en la junta superior;
  - supervisión sola, `adm_sistema` y un usuario sin permisos.
- Personas: protegida en su UO, en otra UO, con plan en curso en otra UO, con plan cerrado, sin historia y con la historia cerrada; protegida sin la marca en la historia; con encargo aceptado, pendiente y cerrado; y la no protegida de control.
- **La paridad entre los dos indicadores** (`historia.ciudadano_protegido` y `ciudadano.colectivo_extra_protegido`) **se cumple**, así que no hay DS:
  - la persona protegida sin la marca en la historia la ve solo quien gestiona protegidas en esa UO, tanto en `view` (`historiaProtegida()` lee los dos indicadores) como en la subconsulta (parte de `colectivo_extra_protegido`);
  - la persona con solo la marca en la historia no está protegida para `consultaExternaPermitida()`, así que nunca se oculta.
- **Negativos comprobados**: rompí cada rama, una cada vez, y el test falló con estos pares:

| Rama rota | Par que falla |
|---|---|
| encargo (sin `whereNotIn` de `personaIds`) | «encargo aceptado» × «protegida con encargo aceptado»: `view` dice sí y la subconsulta la oculta |
| historia en UO protegida (`whereRaw('false')`) | «intervención con la UO de la historia» × «protegida sin marca en la historia»: `view` dice sí y la subconsulta la oculta |
| plan en curso (sin `orWhereIn`) | «equipo de un plan en curso» × «protegida con plan en curso en Vallecas»: `view` dice sí y la subconsulta la oculta |
| acceso aprobado (sin `whereNotIn` de `vigentes()`) | «acceso vigente» × «protegida en CSS Sur»: `view` dice sí y la subconsulta la oculta |

- **Regresión**, 34 en verde sin tocarlos: `DocumentosProtegidasListaTest` (TF-CIE-18 y 19), `AdmSistemaSinContenidoTest` (TF-CIE-15 a 17), `PersonasProtegidasTest` (Centro), `AccesoExpedienteTest`, `BuscadorPorPolicyTest` y `AdmSistemaSinPersonasTest`.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 1.1 (módulos): estados de la historia desde `HistoriaSocial`

Área: Prestaciones e Intervención. Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 1, commit 1.1 (lo de los módulos, aparte de lo compartido).

- `SolicitudPrestacionService`: la historia de la solicitud es la principal (`principal()`), sin la lista de estados escrita. En los empates de `created_at`, la de mayor `id` (DS-2026-12-14-02).
- `AvisoPlazasService::historiaDe()` (abierta primero; si no hay, la más reciente aunque esté cerrada): los estados salen de `HistoriaSocial::ESTADOS_ABIERTA`, como parámetros del `orderByRaw`. No usa `principal()` porque admite historias cerradas.
- Siguen con la lista escrita `ConsentimientoPolicy` y `AccesoHistoriaPersona` (Consentimientos): son la tarea 2 de `2026-12-correcciones-informes-11-14.md`. `Tonos` (Intervención), la etiqueta de `ciudadano-page.blade.php` y `HistoriaSocial::etiquetaEstado()` asocian un estado a un tono o a un texto, no deciden qué historia cuenta.
- **Regresión**: `PrescripcionTsrTest`, `PlazasRecursosTest`, `SolicitudCicloTest` y `CatalogoAccesoTest`, 52 en verde.

## 2026-12-14 — Calidad del 9 y 10 dic, tarea 1.1: historia principal, estados y acceso vigente en un solo sitio

Área: autorización (modelos y servicios compartidos de `vida/app`). Instrucción `grok/2026-12-calidad-informes-09-10-dic.md`, tarea 1, commit 1.1. DS-2026-12-14-02 (aplicada).

- **`HistoriaSocial`**:
  - `ESTADOS_ABIERTA` (`abierta`, `en_seguimiento`): sin enum, como pide la instrucción;
  - scope `principal()`: abiertas, por `created_at` y después `id` descendentes. El desempate por `id` es DS-2026-12-14-02: antes, `latest()` devolvía cualquiera de dos historias abiertas con el mismo `created_at`, y la lista de documentos podía elegir otra.
- **`AccesoProtegido`**: `ESTADO_APROBADO` y scope `vigentes()` (aprobado y sin caducar); `vigentePara()` lo reutiliza.
- **Una sola «historia principal» en PHP**: `AmbitoUsuario::historiaPrincipalDe()` (antes, el privado `historiaAbiertaDe()`) usa el scope, y `CiudadanoPolicy::obtenerHistoriaPrincipal()` delega en él. La subconsulta de `protegidasNoVisibles()` usa el mismo scope en lugar del `whereRaw` con los estados escritos.
- **Literales fuera**:
  - `'aprobado'` de `AmbitoUoScope` y `protegidasNoVisibles()` (pasan por `vigentes()`) y de `ResolucionAccesoProtegido` (`ESTADO_APROBADO`);
  - `'cerrado'` de `AmbitoUsuario::uoIdsPlanesEnCurso()`, `restringirHistoriasGestionables()` y `protegidasNoVisibles()` (`EstadoPlan::Cerrado->value`).
- Quedan para el commit siguiente, por ser de módulos: `AvisoPlazasService` y `SolicitudPrestacionService`.
- **Regresión** (8 ficheros, en paralelo con una configuración que los lista): `DocumentosProtegidasListaTest` (TF-CIE-18 y 19), `AdmSistemaSinContenidoTest` (TF-CIE-15 a 17), `PersonasProtegidasTest` (Centro), `AccesoExpedienteTest`, `PersonasRelacionadasProtegidasTest`, `ProtegidosConsultaBasicaTest`, `BuscadorPorPolicyTest` y `AutoridadCentroTest`: 47 en verde, sin tocarlos.

## 2026-12-14 — Contraseñas fuera del repositorio, paso 1.6: la red

Área: tests de arquitectura y documentación de trabajo. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 1, commit 1.6 (cierre de la tarea 1).

- **TF-AUT-20** (`tests/Feature/Arquitectura/SinContrasenasEnElRepositorioTest.php`) recorre `database/seeders` (con `Demo/` y `worlds/*.yaml`), los seeders y los tests de los módulos, `tests/` y los ficheros de trabajo de la raíz (`SESSION.md`, `BACKLOG.md`, `propuestas-docs.md`, `decisiones-sesion.md`, `README.md`, `CHANGELOG-*.md`). Falla si encuentra:
  - un `password:` con valor en un mundo YAML;
  - un `'password' => '<literal>'` en un seeder o constructor (se admiten variables, llamadas y `Hash::make` de una variable);
  - la contraseña por defecto de los constructores, la de los usuarios de desarrollo o el patrón «usuario sin dominio + 987»;
  - una sección «Contraseñas de la demo» en `SESSION.md`.
  - También que la plantilla `credenciales-demo.example.json` solo tenga valores vacíos. `UserFactory` (contraseña de fábrica de los tests) queda fuera de las carpetas que recorre.
  - **Negativo:** el mismo escáner, sobre textos de prueba armados en el test (sin escribir ninguna contraseña en un fichero), detecta cada patrón y deja pasar variables, llamadas y años como `1987-03-02`. Sobre el árbol, con una sección de contraseñas en `SESSION.md` y un `password` en `demo_ciam.yaml`, el test falla y nombra los dos (línea y motivo).
- **`BACKLOG.md`:** la entrada de estas correcciones nombraba los literales de las contraseñas por defecto; ahora los describe. Anotado que la tarea 1 está hecha y lo que queda de ella.
- **Aceptación de la tarea 1:** el `rg` de la instrucción no encuentra contraseñas en `SESSION.md`, `CHANGELOG-*.md`, `vida/database` ni `vida/tests`; `UsuariosSeeder` no existe; `git check-ignore` confirma el fichero local, que no está en ningún commit; TF-AUT-20 a 25 en verde con los negativos; PD-2026-12-14-01 y 02 abiertas.
- **«Calidad de código»:** en verde en todos los pasos hasta el 1.5 (`efc22e44`, run 49289103256).
- **SESSION:** tarea 1 hecha. Siguiente: **Francisco hará una recarga limpia de los datos**; después, las contraseñas antiguas que siguen en el historial dejan de servir. El historial no se ha reescrito.
- **DS aplicadas en la tarea 1:** DS-2026-12-14-01. **PD abiertas:** PD-2026-12-14-01 y 02.

## 2026-12-14 — Contraseñas fuera del repositorio, paso 1.5: producción

Área: datos de demo y backoffice (`DemoWorldsPage`). Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 1, commit 1.5.

- **Constructores**: además de `DemoWorldBuilder` y `DemoMundoAditivoBuilder` (paso 1.3), `DemoScenarioBuilder::buildScenarios()`, `DemoActividadBuilder::buildActividades()` y `DemoComunitariaBuilder::build()` llaman a `FueraDeProduccion::exigir()` al empezar. Criterio único, `app()->isProduction()`, el mismo que `SoloFueraDeProduccion`.
- **`EscenasCiam::run()`** (`DemoCiamSeeder`, `DemoCiamConsentimientosSeeder`) también se niega si se llama a `run()` directamente: el trait solo intercepta `__invoke`. Los demás seeders de demo (`ConsentimientosPruebaSeeder`, `EncuestasPruebaSeeder`, `AgendaCentroPruebaSeeder`) ya usaban el trait.
- **`DemoWorldsPage`** en producción: `shouldRegisterNavigation()` falso (no sale en el menú), `canAccess()` falso (la URL directa da 403) y cada acción comprueba el acceso en el servidor (`exigirAcceso()`, además de `authorize()`) antes de lanzar el comando, también el dry-run del modal. Fuera de producción, igual que antes: solo quien tiene `configuracion.acceder` (`adm_sistema`).
- **Tests** (`tests/Feature/Demo/DemoEnProduccionTest.php`):
  - **TF-AUT-23**: con `APP_ENV=production`, `demo:load` y `demo:reset` salen con error; los cinco constructores, `CredencialesDemo::para()`, `DemoCiamSeeder::run()` y los cinco seeders de demo por `db:seed --class` se niegan; ninguna tabla cambia y no se escribe el fichero de credenciales.
  - **TF-AUT-24**: fuera de producción, `adm_sistema` la ve en el menú y la abre; en producción, ni en el menú, ni `canAccess()`, la URL da 403 y el componente Livewire no se monta (403), sin crear ni borrar nada. Sin `configuracion.acceder`, 403 también fuera de producción.
  - **Negativos:** sin la negativa en `DemoScenarioBuilder`, TF-AUT-23 falla («DemoScenarioBuilder se ha ejecutado en producción»); sin la condición de producción en `shouldRegisterNavigation()` o en `canAccess()`, TF-AUT-24 falla.
  - Al hacer el negativo apareció un fallo del propio test: `$this->fail()` dentro de un `try` que captura `RuntimeException` se tragaba el fallo, porque la excepción de PHPUnit también lo es. El aviso queda ahora fuera del `try`.
- `BackofficeAmbitoTest` (entornos demo solo de `adm_sistema`) y `DemoCiamTest` (no corre en producción), en verde.

## 2026-12-14 — Contraseñas fuera del repositorio, paso 1.4: el administrador inicial

Área: comandos de consola y seeders. Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 1, commit 1.4. DS-2026-12-14-01 (aplicada).

- **`vida:crear-admin`** (`app/Console/Commands/CrearAdminCommand.php`):
  - pide el correo (o `--email`) y la contraseña oculta con confirmación (mínimo 12 caracteres, letras y números, la regla de `CambiarContrasena`); con `--generar` la genera y la muestra una vez;
  - **solo el correo, sin nombre** (DS-2026-12-14-01): `User` no guarda nombre propio (`booted()` pone el correo en `name`) y el administrador se ve por su correo, como cualquier perfil técnico sin Profesional;
  - asigna `adm_sistema` por `usuario_rol`, con historial (el observer sincroniza Spatie), y deja `debe_cambiar_contrasena = true`, como pide `puesta-en-produccion.md` §8 para el primer administrador;
  - se niega si el correo ya existe, también si el usuario está desactivado (RN-20), sin tocar su contraseña; sin el rol `adm_sistema`, remite a `DatosInicialesSeeder`; sin terminal y sin `--generar`, se niega;
  - funciona en producción.
- **`UsuariosSeeder` retirado** y `DatabaseSeeder` deja de llamarlo. Ningún seeder crea usuarios con contraseña.
  - **Dependencia de los cuatro usuarios:** `Demo\EncuestasPruebaSeeder` (L146) busca `admin@vida.local`. Tras la recarga limpia, ese seeder necesita un administrador con ese correo (`vida:crear-admin --email=admin@vida.local`) o fallará. Ningún otro seeder, comando ni test los usaba.
- **TF-CIE-22** (`SeedersProduccionTest`): deja de nombrar `UsuariosSeeder` y sigue comprobando que `DatabaseSeeder` se niega en producción sin crear nada. TF-CIE-22 y 23 en verde.
- **TF-AUT-25** (`tests/Feature/Auth/CrearAdminCommandTest.php`, 5 en verde): con la contraseña pedida; generada y mostrada una vez; no pisa a un usuario que ya existe ni a uno desactivado; una contraseña débil o distinta no crea nada; funciona con `APP_ENV=production`.
  - **Negativo:** sin la comprobación del correo existente, el test falla (llega hasta la restricción única de la base de datos).
- PD-2026-12-14-02 (`docs/seeders.md`, `docs/puesta-en-produccion.md`) ya recoge el cambio.

## 2026-12-14 — Contraseñas fuera del repositorio, paso 1.3: los constructores de mundos

Área: datos de demo, comandos `demo:*` y backoffice (`DemoWorldsPage`). Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 1, commit 1.3.

- **Constructores**: `DemoWorldBuilder` y `DemoMundoAditivoBuilder` reciben `CredencialesDemo` (por defecto, el del contenedor) y piden la contraseña al servicio **solo al crear** el usuario: el que ya existe conserva la suya (en el aditivo, el registro del mundo lo reutiliza; en el de reset, solo se actualizan nombre y verificación, como antes). Sin contraseña por defecto en el código.
- Los dos constructores ya llaman a `FueraDeProduccion::exigir()` al empezar `build()`; el resto de la negativa en producción va en el paso 1.5.
- `CredencialesDemo::guardar()` crea la carpeta del fichero si no existe (la del fichero temporal de cada test).
- **`DemoWorldLoader`**: rechaza `password` en los profesionales de **los dos modos** (antes solo se validaba en el aditivo, y el de reset la ignoraba), con un mensaje que remite al fichero local.
- **`demo_ciam.yaml`**: fuera los diez campos `password` y el comentario que daba el patrón de las contraseñas.
- **`DemoCiamSeeder`** (y su base `EscenasCiam`): la psicóloga infantil recibe la contraseña del servicio; fuera `DEMO_CIAM_PASSWORD`, el `getenv` y el «apúntala en SESSION.md». `.env.example` no la documentaba.
- **Mostrar una vez, sin log**: `demo:load`, `demo:reset` y `EscenasCiam` llaman a `guardar()` dentro de la transacción, justo antes de confirmar, y escriben las contraseñas nuevas **después** de confirmar. El dry-run (y la simulación del CIAM) no guarda ni muestra nada. Una carga fallida no las saca a la salida, así que el `Log::error` de `DemoWorldsPage` con la salida del comando nunca las recibe.
- **`DemoWorldsPage`**: si la carga crea contraseñas, el aviso de éxito las enseña y no se cierra solo (`persistent`).
- **Tests**: el `TestCase` base enlaza `CredencialesDemo` a un fichero temporal por test (vacío al empezar, borrado al terminar), para que ningún test escriba en el fichero local de quien desarrolla.
  - `tf_demo_ciam_15` deja de comparar con contraseñas escritas: crea el fichero local temporal con valores de `Str::random()`, carga el mundo y compara con ellos (el `TestCase` lo borra al terminar). Los demás asertos, sin cambios.
  - `DemoCiamTest`: sin `putenv('DEMO_CIAM_PASSWORD…')`.
  - **TF-AUT-21** (mundo, en `DemoAditivoTest`): sin fichero local, el dry-run no muestra ni guarda; la carga da a cada usuaria una contraseña distinta, la guarda (0600) y la muestra una vez; la segunda carga no la cambia ni la vuelve a mostrar.
  - **TF-AUT-22** (`tests/Feature/Demo/ContrasenasMundosDemoTest.php`): ninguna cuenta de un mundo de reset entra con la contraseña por defecto de antes; un usuario que ya existe conserva la suya aunque el fichero diga otra; las demás entran con la del fichero; un mundo con `password` se rechaza. En `DemoAditivoTest`, ninguna cuenta de `demo_ciam` entra con el patrón de antes.
  - **Negativos:** con la contraseña por defecto de antes en `DemoWorldBuilder`, TF-AUT-22 falla («auxiliar.test@demo.es entra con la contraseña por defecto»); con el patrón de antes en `DemoMundoAditivoBuilder`, falla TF-AUT-21.
  - `demo:reset` no se prueba entero: sus escenarios necesitan el catálogo completo (los TF-DEMO-08 a 10 siguen incompletos por eso). TF-AUT-22 construye el mundo de reset con `DemoWorldBuilder`, que es lo que crea los usuarios.

## 2026-12-14 — Contraseñas fuera del repositorio, paso 1.2: el fichero local y el servicio

Área: datos de demo (`database/seeders/Demo`). Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 1, commit 1.2.

- **`Database\Seeders\Demo\CredencialesDemo`**: lee las contraseñas de `database/seeders/worlds/credenciales-demo.json` (objeto usuario → contraseña) o, si no existe, de la plantilla. A un usuario sin contraseña (o con la cadena vacía) le genera una (`Str::password(14, symbols: false)`). `guardar()` escribe el fichero de forma atómica (temporal en la misma carpeta y `rename`) con permisos `0600`, solo si hay contraseñas nuevas. `nuevas()` y `lineasNuevas()` las dan para mostrarlas una vez. Un fichero local que no es JSON para la carga y no se sobrescribe.
  - Las contraseñas nuevas se guardan con `guardar()` y se muestran después de confirmar la carga (lo hará quien carga el mundo, paso 1.3), para que una carga fallida o simulada no las deje en la salida ni en el log.
- **`Database\Seeders\Demo\FueraDeProduccion::exigir()`**: la negativa en producción de los constructores de mundos, con el mismo criterio que `SoloFueraDeProduccion` (`app()->isProduction()`). El servicio de credenciales ya la usa.
- **Plantilla** `database/seeders/worlds/credenciales-demo.example.json`: las 59 claves de los usuarios de los seis mundos y la psicóloga infantil del CIAM, sin valores.
- **`vida/.gitignore`**: `/database/seeders/worlds/credenciales-demo.json`. `git check-ignore -v` lo confirma (regla de la línea 33).
- **Tests** (`tests/Feature/Demo/CredencialesDemoTest.php`, TF-AUT-21, parte del servicio): genera, guarda con `0600` y reutiliza sin volver a mostrar; dos usuarios, dos contraseñas; sin `guardar()` no escribe; un fichero ilegible no se sobrescribe; la plantilla solo tiene valores vacíos. 4 en verde.
  - **Negativo:** con `chmod 0644` en `guardar()` falla («420 is identical to 384»); generando siempre, aunque el fichero tenga la contraseña, falla la reutilización.

## 2026-12-14 — Contraseñas fuera del repositorio, paso 1.1: fuera del texto

Área: documentación de trabajo (raíz). Instrucción `grok/2026-12-correcciones-informes-11-14.md`, tarea 1, commit 1.1.

- **`SESSION.md`:** sin la sección de contraseñas de la demo; en su lugar, una línea: las contraseñas de la demo no se guardan en el repositorio, viven en el fichero local de credenciales.
- **`CHANGELOG-092026.md`** (comprobación del mundo «Prueba CIAM»): queda «validan credenciales», sin la contraseña.
- **`CHANGELOG-062026.md`** (recreación del administrador): también llevaba la contraseña de `admin@vida.local`; quitada. No estaba en la lista de la instrucción: salió al buscar en los ficheros de la raíz.
- Sin más contraseñas de cuentas en `CHANGELOG-*.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md`, `decisiones-sesion.md` ni `README.md` (el `DB_PASSWORD=tu_contraseña` de `README.md` es un marcador).
- **Propuestas de documentación:**
  - PD-2026-12-14-01: quitar la columna de contraseñas de la tabla de usuarios de `2026-09-demo-ciam-aditivo.md` §5.2;
  - PD-2026-12-14-02: `docs/seeders.md` y `docs/puesta-en-produccion.md`, `UsuariosSeeder` sustituido por `vida:crear-admin`.
- El historial de git no se toca. **Francisco hará una recarga limpia de los datos**; después, las contraseñas antiguas que siguen en el historial dejan de servir.

## 2026-12-13 — Configuración del CIAM y demo: cierre

Área: documentación de trabajo. Instrucción `2026-12-configuracion-ciam-demo.md`, cierre.

- **Propuestas de documentación** (`docs/` es protegido):
  - PD-2026-12-13-05: los seeders de configuración y de demo del CIAM en `docs/seeders.md`;
  - PD-2026-12-13-06: guion de la demo, con Carmen primero. No sale de `plan-demo-ciam-2026-12-21.md` §4.2, que no está en el repositorio.
- **SESSION:**
  - datos cargados y contraseñas de la demo;
  - lecturas sencillas y fichas partidas;
  - coincidencias de nombre;
  - el recorrido de las escenas con policies y servicios, y lo que falla o confunde.
- **Lo que falla o confunde:**
  - el domicilio «—» y el `{{ numero_pagina }}` literal del documento del plan;
  - objetivos con doble número;
  - no hay protección automática al abrir un PIA;
  - el documento solo trae el último pase.
- **BACKLOG:** Alba en staging, contraseña de `ts1.css`, los tres hallazgos y lo que queda del CIAM (CMGB, RVD-BCN, documentos que faltan, asistencia).
- **Suite completa:** lanzada a mano tras el push (`nightly-tests.yml`).

## 2026-12-13 — Demo del CIAM, paso 5: datos de la demo (staging)

Área: datos de demo (seeders, sin código de la aplicación). Instrucción `2026-12-configuracion-ciam-demo.md`, paso 5; DS-2026-12-13-03 (2).

- **`EscenasCiam`** (base, `database/seeders/Demo/Ciam/`): cada paso en su fecha (`Carbon::setTestNow`) y con los servicios de la aplicación (apertura de planes, valoraciones, pases, entrevistas y seguimientos, firmas y activación), para que queden los apuntes y se apliquen RN-15 y las reglas de apertura. Todo por `DemoRegistrador` (`TEST_CIAM`, claves `ciam_demo.*`), en una transacción; `CIAM_DEMO_DRY_RUN=1` lo deshace; no corre en producción.
- **`DemoCiamSeeder`**:
  - Usuaria nueva: la psicóloga infantil del CIAM (`psicologa.infantil.ciam@vida.local`, `intervencion`). La contraseña sale de `DEMO_CIAM_PASSWORD` (o se genera y se muestra una vez), no del código.
  - El requisito de consentimiento para abrir plan (`consentimientos.requisito.plan`) pasa de «Plan Psicológico» al PIA infantil (DS-2026-12-13-03, 2).
  - Escenas:
    - **Carmen y Mario**: alta en el CSS en julio, con NIF, unidad de convivencia y ficha sociodemográfica; PISO activo de ts1.css con un seguimiento; nada en el CIAM.
    - **Lucía**: entrevista, valoraciones social, de la relación y emocional; E-EIIM pre (2 sep) y post (9 dic); plan de seguridad firmado; PIA social (ts1.ciam) y psicológico (psicóloga), con equipo.
    - **Inés**: malestares, E-EIIM pre (26 ago) y post (2 dic), PIA trimestral con un seguimiento, grupo de seis sesiones celebradas con su inscripción, y una encuesta del grupo grabada.
    - **Rosario**: valoración de duelo y PIA de familiares.
    - **Nerea** (14): historia en el CIAM y su madre registrada, sin consentimiento.
  - Protegidas: Lucía, Alba y Rosario.
- **`DemoCiamConsentimientosSeeder`**: Alba, con la autorización de atención psicológica de su madre (generada, subida y revisada) y su PIA infantil activo. Va aparte porque guarda la hoja en la custodia de documentos: se lanza desde la copia de staging como www-data.
- **`ConsentimientosPruebaSeeder`**: el requisito de plan se busca por el slug del PIA infantil. `DatosInicialesTest`, adaptado.
- **Carga en la BD compartida (staging):** `DemoCiamSeeder` ejecutado. Creó 7 personas, 5 historias, 6 planes activos, 4 pases, 7 fichas, 1 actividad con 6 sesiones y 6 prescripciones. Una segunda ejecución no crea nada, y `DemoInvariantChecker` está en verde sobre todos los planes. `DemoCiamConsentimientosSeeder` está pendiente: hay que lanzarlo en staging.
- **Tests:** `DemoCiamTest`, 5 tests:
  - las escenas;
  - la idempotencia;
  - el caso de Alba y Nerea: Nerea no puede abrir el PIA infantil (requisito bloqueante);
  - el seeder de consentimientos sin la demo;
  - producción.

  Negativo comprobado: sin el cambio de destino del requisito, el test de Nerea falla. `DatosInicialesTest` pasa (3 tests).
- Pint y PHPStan (ficheros nuevos) sin errores.
- **Decisiones (lecturas sencillas, anotadas en SESSION):**
  - «PIA de violencia de género» = todos los PIA del CIAM menos malestares, así que Inés no queda protegida y Rosario sí. Carmen no lo está porque aún no tiene PIA.
  - «Asistencias»: la aplicación no registra asistencia (F6-6). En su lugar, inscripción en sesiones celebradas.
  - La firma de los planes se marca como en papel.

## 2026-12-13 — Configuración del CIAM, paso 4: tipos de plan (datos)

Área: configuración (seeders, solo datos). Instrucción `2026-12-configuracion-ciam-demo.md`, paso 4; DS-2026-12-13-03 (1 y 2).

- **`TiposPlanCiam`**: ocho tipos especializados, de entrada directa, ofrecidos por el tipo CIAM, valoraciones por referencia, título «Plan individual de atención — <área>» y rótulo «Valoración y diagnóstico». Por `slug`; si existe, no se toca, salvo el `pia`, que se renombra a «PIA · Área social» y se configura **solo mientras conserve el nombre «PIA»** (DS-2026-12-13-03, 1; sus 50 planes pasan a ser PIA sociales). Nuevos: `pia_psicologica`, `pia_juridica`, `pia_psicologica_infantil` (DS-2026-12-13-03, 2: el requisito de staging pasará a apuntar a él en el paso 5), `pia_malestares` (trimestral), `pia_familiares`, `pia_orfandad` y `plan_seguridad`. Escalas en el documento: resultado en psicológica y malestares; no en los demás.
- **Objetivos generales** con un indicador `conseguido_proceso_no` cada uno (el indicador repite el objetivo sin su bloque), solo si el tipo no tiene ninguno; sin específicos. Agrupados como «1. Restablecer la seguridad psicológica — Reducir la sensación de amenaza constante». Social 8, psicológica 27, jurídica 8, infantil 27, malestares 8, familiares 34 (10 propios y los 24 de hijos adultos, sin el bloque de maternidad), orfandad 27 (bloque 6 «vínculos de apego dañados») y plan de seguridad 5 (medidas tipo).
- **Instrumentos recomendados** (solo si el tipo no tiene ninguno): las fichas de su área (social, con «Situación de vivienda»; psicológica y malestares, con interseccionalidad; familiares, con las de hijos adultos) y la E-EIIM en psicológica y malestares. La CMGB no se recomienda mientras esté inactiva (el modelo lo rechaza).
- **Simulación en la BD compartida** (transacción deshecha): 11 prestaciones, 2 escalas, 26 fichas, 1 tipo renombrado y 7 creados; tras deshacer, `pia` sigue llamándose «PIA».
- **Tests:** `ConfiguracionCiamTest` (tipos de plan; el `pia` editado después no se toca). 9 tests en verde.
- Pint y PHPStan (ficheros nuevos) sin errores.

## 2026-12-13 — Configuración del CIAM, paso 3: fichas de valoración (datos)

Área: configuración (seeders, solo datos). Instrucción `2026-12-configuracion-ciam-demo.md`, paso 3.

- **`FichasCiam`** (por `codigo`; si existe, no se toca) y **`CamposFicha`** (reglas del 3.1: «Sí. Especificar / No» = booleano + texto «Especifique»; intensidades 0–3 = select de cuatro; listas de casillas = `seleccion_multiple`, con «Otros» si el documento lo tiene; nada obligatorio salvo el motivo de consulta y las medidas del plan de seguridad). 26 fichas de valoración, todas ofrecidas por el tipo CIAM, más la existente «Situación de vivienda» (sin código, se busca por nombre), que pasa a ofrecerse también en el CIAM.
  - Área social (5): motivo y situación administrativa (con la salud en un solo campo), situación económica y laboral, historia de la relación y tipología, red de apoyo y afrontamiento, menores a cargo.
  - Área psicológica (3), infantil (4: el bloque de 67 campos, partido en tres, y la relación materno-filial), jurídica (2), entrevista de malestares (un texto por bloque A–E, F–I y recursos, con la orientación del documento como ayuda), hijas e hijos adultos (2), familiares de víctimas mortales (3), menores en orfandad (4), plan de seguridad e interseccionalidad (6 ítems con «Prefiere no contestar»).
  - **Partidas por pasar de unos 25 campos:** psicológica infantil (3 + relación), hijos adultos (2), familiares (3, no 2) y orfandad (4, no 1). Ninguna pasa de 25.
  - **Minimización (3.2):** sin datos identificativos del presunto agresor (relación y convivencia), estado penal como opción cerrada, sin «la usuaria ha sido denunciada o condenada», ni parte de lesiones, ni resumen de ámbitos, ni los checklists 07 y 2.4; tratamientos y consumos, solo en el área psicológica.
  - **Lecturas sencillas** (regla de trabajo, anotadas en SESSION): la tipología de la violencia (el documento no da la lista) con física, psicológica, sexual, económica, vicaria y digital, y «Otros»; las listas «señalar la que corresponda» con varias opciones independientes, como selección múltiple; la entrevista de malestares sin los «datos complementarios» (la instrucción pide un texto por bloque).
- **Tests:** `ConfiguracionCiamTest` (fichas: ofrecidas, uso, tamaño, obligatorios, interseccionalidad; minimización). Negativo comprobado: con un campo «La usuaria ha sido denunciada» el test de minimización falla.
- Pint y PHPStan (ficheros nuevos) sin errores.

## 2026-12-13 — Configuración del CIAM, paso 2: escalas (datos)

Área: configuración (seeders, solo datos). Instrucción `2026-12-configuracion-ciam-demo.md`, paso 2.

- **`EscalasCiam`** (por `codigo`; si existe, no se toca):
  - **E-EIIM** (`e_eiim`, activa): 6 ejes (A a F, con lo que evalúa cada uno como instrucciones de la sección) y 28 ítems de 1 a 5 con las etiquetas del documento; ítem 28 corregido («economía»). Sin rangos del total; por eje en porcentaje: 0–40 «Bajo» `alerta`, 41–70 «Medio» `atencion`, 71–100 «Alto» `favorable`. Instrucciones y nota de interpretación resumidas del manual, con la advertencia de que no es criterio de acceso. Los 6 ítems de interseccionalidad, fuera (van a la ficha del paso 3).
  - **CMGB-Interseccional** (`cmgb_interseccional`, **inactiva**): 9 módulos (A a I) y 66 ítems de 0 a 4 (Nunca … Siempre). Por módulo en porcentaje 0–25 Bajo `favorable`, 26–50 Moderado `neutro`, 51–75 Alto `atencion`, 76–100 Muy alto `alerta`; el módulo E en puntos (0–5, 6–10, 11–17, 18–24), como dice el manual.
  - RVD-BCN, no se siembra.
- **Tests:** `ConfiguracionCiamTest` (escalas: secciones, ítems, errata, interpretación del eje C en 40 % y 43 %; la idempotencia no reactiva ni pisa la CMGB editada).
- Pint y PHPStan (ficheros nuevos) sin errores.

## 2026-12-13 — Configuración del CIAM, pasos 0 y 1: prestaciones (datos)

Área: configuración (seeders, solo datos). Instrucción `2026-12-configuracion-ciam-demo.md`, pasos 0 y 1. DS-2026-12-13-03 aplicada (las 4 respuestas).

- **Paso 0 (verificación, sin commit propio):** tipo de centro CIAM `ciam` (id 13): ofrece el tipo de plan `pia` (50 planes del mundo «Prueba CIAM»), ninguna ficha y 14 prestaciones de la Guía. El requisito de staging «crear plan» apunta a «Plan Psicológico» (id 3), que no ofrece ningún tipo de centro. Indicadores con `conseguido_proceso_no` y `favorable_mantiene_desfavorable`. Faltan en el repositorio el análisis del CIAM y el plan de la demo (DS-2026-12-13-03, 4: se sigue solo con la instrucción).
- **`Database\Seeders\Ciam\ConfiguracionCiamSeeder`** (con `SoloFueraDeProduccion`): busca el tipo `ciam` (sin él, no hace nada y lo dice) y aplica cada paso; `InformeConfiguracion` cuenta lo creado y nombra lo que ya existía y no toca.
- **Paso 1, `PrestacionesCiam`:** las 11 prestaciones, por `codigo` (si existe, no se toca), servicio, condicionada, especializada, ofrecidas por el tipo CIAM. Las dos «Derivación a…», por vía directa; ATEMPRO, por expediente externo con la UO del CIAM Puente de Vallecas como tramitadora (DS-2026-12-13-03, 3).
- **Tests:** `tests/Feature/Ciam/ConfiguracionCiamTest.php` (prestaciones, idempotencia sin pisar lo editado, sin tipo CIAM y producción). Negativo comprobado: sin `SoloFueraDeProduccion` el test de producción falla.
- Pint y PHPStan (ficheros nuevos) sin errores.

## 2026-12-13 — Planes, fichas y escalas configurables, paso 5: instrumentos de valoración del tipo de plan (Intervención)

Área: Intervención (tipo de plan, plan, seguimiento y documento) y Filament (`TipoPlanResource`). Instrucción de planes, fichas y escalas configurables, paso 5, el 2.4 aplazado y TF-PFE-32.

- **Migración** `2026_12_13_300001`: `tipo_plan_fichas_recomendadas` y `tipo_plan_escalas_recomendadas` (`tipo_plan_id`, tipo, `orden`, únicos por par). Modelos `TipoPlanFichaRecomendada` y `TipoPlanEscalaRecomendada` con `Auditable` (`TipoPlan` no lo tenía: la configuración auditada se toma de `TipoCita`); solo tipos de ficha de valoración y escalas activos al añadirlos (`DomainException`). En `TipoPlan`, `fichasRecomendadas()` y `escalasRecomendadas()` ordenadas, y `recomendacionesFicha()`/`recomendacionesEscala()` para el formulario.
- **Filament:** sección «Instrumentos de valoración» con dos listas ordenables. Ofrece los tipos activos y, si ya estaba configurado, el desactivado, que sigue en la configuración (RN-PFE-09).
- **`InstrumentosPlanService`** (solo lectura, policy `view` de la Historia Social, RN-PFE-07): `valoraciones()` (última ficha de cada tipo recomendado y si está en el diagnóstico; fecha de su valoración o, sin ella, de registro), `escalas()` (dos últimos pases completados hasta una fecha) y `tieneInstrumentos()`.
- **`DiagnosticoPlanService::incluirFicha()`**: añade al final, por `sincronizarFichas` (mismas reglas que desde el historial: sin motivo aunque el plan esté firmado).
- **Plan:** componente `intervencion.plan.instrumentos` («Instrumentos recomendados para este plan») tras el diagnóstico: fichas con «Registrar» (herramienta de valoración con el tipo preseleccionado) e «Incluir en el diagnóstico»; escalas con el último y el penúltimo pase, la valoración profesional primero (resumida con «Ver más» si es larga) y debajo el resultado, y «Aplicar». Sin instrumentos activos no se monta. La página refresca su selección de fichas al aviso `plan-actualizado`, para que el cajón no quite lo incluido desde el bloque.
- **Seguimiento:** en la entrevista, al programar el siguiente seguimiento, «Escalas recomendadas para este plan» con la fecha del último pase y «Aplicar».
- **Documento (paso 2.4):** con `escalas_en_documento = resultado`, sección «Escalas» con el último pase de cada escala recomendada a la fecha de generación: nombre, fecha, total con su interpretación y secciones con puntuación, porcentaje e interpretación. Nunca respuestas, notas ni valoración profesional.
- **Tests:** `TipoPlan/InstrumentosTest.php` (TF-PFE-26), `Livewire/InstrumentosPlanTest.php` (TF-PFE-27 a 31), TF-PFE-09 en `Pdf/DocumentoPlanTest.php` y `tests/Feature/Arquitectura/SinLogicaEspecificaTest.php` (TF-PFE-32: literales de slugs y códigos de tipos en los ficheros de la instrucción). Negativos comprobados: incluir sin pasar por la edición del plan (TF-PFE-31) y una condición por slug en un fichero real (TF-PFE-32). Regresión: `SeccionesPlanTest`, `PlanPageTest`, `DocumentoPlanTest`, `SeguimientoTest`, `PlanContenidoTest`, `EvaluacionObjetivosTest`, `PlanTipoTest`, `ConfiguracionDocumentoTest`, `HerramientasHistoriaTest`, `AutorizacionFueraDePoliciesTest` y `ComentariosSinRellenoTest`.
- **Cierre:** BACKLOG 3.1 con los puntos fuera de alcance del diseño (sin la referencia B: falta el análisis del CIAM, PD-2026-12-13-02); PD-2026-12-13-04 con la documentación (`modulo-intervencion.md`, estado del diseño, `CLAUDE.md` §6). La suite completa queda para la nocturna, lanzada a mano tras el push (el hook limita los tests locales).
- **Paso 4:** «Calidad de código» en verde sobre `0726e992` (run 49145333153) y despliegue en verde (run 49145333050).
- `npm run build`, `ui:auditar`, Pint y PHPStan (ficheros tocados) sin infracciones.

## 2026-12-13 — Planes, fichas y escalas configurables, paso 4: interpretación por sección y valoración profesional (Escalas, Intervención)

Área: Escalas (`TipoEscala`, `PaseEscala`, migración, `TipoEscalaResource`) e Intervención (`PaseEscalaService`, pantalla de la escala, timeline). Instrucción de planes, fichas y escalas configurables, paso 4; DS-2026-12-13-02 (3 y 4).

- **Formato de `rangos_interpretacion`:** `tono` opcional en todos los rangos (enum `Modules\Escalas\Enums\TonoInterpretacion`: favorable, neutro, atención, alerta → `Tono::Exito`, `Neutro`, `Aviso`, `Peligro`) y `por_seccion` `{sección: {modo: absoluto|porcentaje, rangos}}`. Los rangos del total pueden ir vacíos si hay interpretación por sección.
- **`TipoEscala`:** `validarRangos` comprueba secciones existentes, modo, solapes y huecos (total y secciones), porcentaje de 0 a 100 exactos, tonos y al menos una interpretación. Nuevos `maximoSeccion`, `puntuacionesSeccion`, `interpretarSecciones` (porcentaje entero con medios hacia arriba; máximo 0 o fuera de rango → null y log), `rangoTotal`, `rangoTotalPorCodigo`, `tieneRangosTotal` y `tituloSeccion`. Baseline de PHPStan de Escalas vacío (tipadas las dos entradas de `validarInmutabilidadItems`).
- **Migración** `2026_12_13_200001` en `pases_escala`: `interpretaciones_seccion` (json) y `valoracion_profesional` (text, **cifrada** con el cast `encrypted`: es una valoración sobre la persona). Nulas en los pases anteriores.
- **`PaseEscala`:** `asignarInterpretacionesSeccion()` al completar; `asignarInterpretacion()` sin log si la escala no tiene rangos del total. Ningún pase pasa a completado sin valoración profesional de al menos 20 caracteres (hook `saving`); el borrador puede guardarse sin ella. `interpretaciones_seccion` y `valoracion_profesional` se suman a los campos inmutables del pase completado.
- **`PaseEscalaService::registrar`** recibe la valoración profesional (`ValidationException` si falta, tras las comprobaciones de permiso) y guarda `scores_seccion`, `interpretacion_codigo` e `interpretaciones_seccion` (DS-2026-12-13-02, 3). Barthel, Pfeiffer y Lawton dan la misma puntuación que antes y ahora también guardan la interpretación del total, que antes quedaba vacía en los pases reales.
- **Pantalla de la escala** (Historia Social y encargo, misma vista; trait `ResultadoYValoracionEscala`): resultado calculado en vivo (total y secciones con puntuación/máximo, porcentaje y etiqueta con el tono), textarea «Valoración profesional» con la ayuda del 4.8 y botón «Completar escala».
- **Presentación compartida** `Modules\Escalas\Support\ResultadoEscala` y parcial `intervencion::partials.resultado-escala`: valoración primero, debajo total y secciones; un pase anterior se pinta como antes (secciones con su puntuación). El timeline pasa de `escala_score`/`escala_secciones` a `escala_resultado`.
- **Filament:** tono en los rangos del total (que ya no traen una fila vacía por defecto), bloque «Interpretación por sección» (sección con su máximo como ayuda, modo y rangos con tono). **Corregidos dos fallos previos:** la edición y el alta de una escala no llegaban a guardar (las páginas leían un campo `secciones_escala` inexistente y el `dehydrateStateUsing` del Builder chocaba con sus repeaters internos: el schema llegaba vacío o mezclado y el modelo lo rechazaba), y las secciones nuevas, con clave UUID, habrían dado `TypeError` al generar el id. Ahora el Builder entrega sus bloques y las páginas los convierten (`TipoEscalaResource::schemaDesdeFormulario`, `rangosDesdeFormulario`, `formularioDesdeRangos`).
- **Informado (4.5):** en una escala con pases los rangos ya se podían editar; no cambia.
- **Factoría:** `PaseEscalaFactory::completado()` con valoración profesional. Ningún seeder ni mundo demo crea pases.
- **Tests** `Modules/Escalas/tests/Feature/InterpretacionSeccionTest.php` (TF-PFE-17 a 22, 24, 25 y 33 a 35) y `FilamentInterpretacionTest.php` (TF-PFE-23 y alta/edición), con el escenario `Modules/Escalas/tests/Concerns/EscalaSeccionesSetup.php`. Negativos comprobados: con redondeo hacia abajo, sin la inmutabilidad de la foto o sin la validación del servicio fallan TF-PFE-18, 20 y 33. Adaptados por D9 (valoración en cada pase completado): `DocumentosTest`, `HerramientasPruebaAreaJuridicaTest`, `FichasEscalasEncargoTest`, `SeguimientoCierreEncargoTest`, `VinculoAmbitoActuacionesTest` y `CiudadanoPageTest`. Regresión: esos seis, `EscalaTest`, `ComentariosSinRellenoTest` y `HerramientasHistoriaTest`, en verde.
- **Paso 3:** «Calidad de código» en verde sobre `81f7bf8c` (run 49140630606) y despliegue en verde (run 49140630523).
- `npm run build`, `ui:auditar`, Pint y PHPStan (ficheros tocados) sin infracciones.

## 2026-12-13 — Planes, fichas y escalas configurables, paso 3: campo de selección múltiple (fichas)

Área: constructor de fichas (compartido: `app/Support/Fichas`, `TipoFichaResource`, `components/ficha/campos.blade.php`) e Intervención (`TipoFicha`, `Ficha`). Instrucción de planes, fichas y escalas configurables, paso 3; diseño §6.

- **Tipo de campo `seleccion_multiple`** (`TipoFicha::TIPOS_CAMPO`), para cualquier uso de ficha. Schema: `origen` (`opciones` con lista `{valor, etiqueta}`, o `catalogo` con su grupo), `permite_otro`, `min` y `max`. El modelo valida lista de al menos 2 valores únicos (el valor `__otro__` está reservado), catálogo como un campo catálogo, y `min ≤ max ≤ número de opciones`. Con fichas cumplimentadas no se cambia el catálogo (como el campo catálogo).
- **Filament:** bloque «Selección múltiple» en el Builder (origen, opciones con valor y etiqueta o catálogo, «Otros», mínimo y máximo con validación en el formulario); `convertirSchemaBlocks` lo deja en forma canónica.
- **`ValidadorDatosFicha::validar`** (lo llaman valoración, solicitud de prestación y ficha de la persona): valor `{"seleccion": [...], "otro": ?string}` (D5); valores de la lista o claves vigentes del catálogo, sin duplicados, `min`/`max`, obligatorio = al menos una, `otro` obligatorio con «Otros» marcado y prohibido sin él; cualquier otra forma (lista plana, cadena, claves de más) se rechaza. `valoresPermitidos()` y `VALOR_OTRO` públicos.
- **`ValorCampo`:** `tieneValor` (al menos una opción) y `mostrar` (etiquetas separadas por comas, «Otros: texto» al final; con las etiquetas del `schema_snapshot`, RN-PFE-13).
- **Formulario:** componente Livewire `Fichas\SeleccionMultiple` (modelable con el valor completo): casillas con 12 opciones o menos, selector con búsqueda y etiquetas quitables si son más, «Otros» con «Especifique». Solo clases de Bootstrap y `op-lista-scroll` (ya en el catálogo).
- **Pre-relleno** (`Ficha::prerellenarConAvisos`): las opciones que ya no existen no se arrastran y se avisa, como con los catálogos. Nuevo `Ficha::campoDelSnapshot()`.
- **Consumidores (paso 0.4):** todos muestran con `ValorCampo`; no hubo que adaptar ninguno. `AuditorUi` no recorre tipos de campo.
- **Baseline de PHPStan:** fuera las dos entradas `missingType.generics` de `Ficha` y `TipoFicha` (el `@use HasFactory<…>` estaba en el docblock de la clase y no sobre el `use`).
- **Tests** `Modules/Intervencion/tests/Feature/Fichas/SeleccionMultipleTest.php`: TF-PFE-10 a 16, también desde la pantalla de valoración, el timeline y el PDF del plan. Negativo comprobado: sin la validación de la selección múltiple fallan los diez casos de TF-PFE-12, TF-PFE-14 y TF-PFE-16. Regresión: `CampoCatalogoTest`, `FichaPersonaTest`, `FichaPersonaInterfazTest`, `EdicionTipoFichaTest`, `TipoFichaTest`, `ValoracionFichasTest`, `FichaVersionadoTest` y `SolicitudCicloTest`, en verde (77 tests).
- **Paso 2:** «Calidad de código» en verde sobre `707d29e5` (run 49137466494) y despliegue en verde (run 49137466497).
- `npm run build`, `ui:auditar`, Pint y PHPStan (ficheros tocados) sin infracciones.

## 2026-12-13 — Planes, fichas y escalas configurables, paso 2: documento del plan (Intervención)

Área: Intervención (`PlanPdfService`, `pdf/plan.blade.php`). Instrucción de planes, fichas y escalas configurables, paso 2; diseño §3.

- **Título y rótulo** del documento desde el tipo de plan (`tituloDocumento()`, `rotuloDiagnostico()`); un plan sin tipo (unidad de convivencia) usa los textos por defecto. El título deja de ir en mayúsculas fijas («PLAN DE INTERVENCIÓN SOCIAL» → el texto configurado o «Plan de intervención social»).
- **Pie:** si el estilo institucional no define `html_pie`, «{título del documento} — VIDA360» (RN-PFE-03).
- **Fichas del diagnóstico** según `valoraciones_en_documento`: `completo` como antes; `referencia`, una línea «nombre · fecha de la valoración» (la fecha de la `Valoracion`, o la de creación de la ficha si no tiene); `ninguno`, sin sección. **Las notas de las fichas ya no se imprimen en ningún tipo** (D1, RN-PFE-01). La lógica de objetivos específicos no cambia (RN-PFE-02).
- **Escalas en el documento (paso 2.4):** no se imprime todavía; depende de los instrumentos del paso 5.
- **Tests** `Modules/Intervencion/tests/Feature/Pdf/DocumentoPlanTest.php`: TF-PFE-04 a 08 sobre el texto del PDF (`pdftotext`). Negativos comprobados: con las notas impresas fallan TF-PFE-04 y 07; con `referencia` imprimiendo los valores, TF-PFE-04, 06 y 07. Regresión: `PlanContenidoTest` y `SeccionesPlanTest`, en verde (con la corrección anterior). Ajustes de tests por D1 y D2: ninguno (ningún test comprobaba el contenido del PDF).
- **Paso 1:** «Calidad de código» en verde sobre `27daae53` (run 49133115257) y despliegue en verde (run 49133115382).
- **BACKLOG 1.3:** el modal de objetivos no enseña los específicos si el catálogo del tipo no tiene generales.
- `npm run build`, `ui:auditar`, Pint y PHPStan (ficheros tocados) sin infracciones.

## 2026-12-13 — Corrección: periodicidad de un plan recién creado en la pantalla del plan (Intervención)

Área: Intervención (`PlanPage`). Regresión del paso 1 (`27daae53`), vista al lanzar `SeccionesPlanTest` en el paso 2.

- Un plan creado con `create()` sin periodicidad no tiene en memoria el valor por defecto de la columna; el paso 1 quitó el `?? 'trimestral'` de `PlanPage::mount` y la pantalla fallaba con «Cannot assign null». Vuelve el respaldo, con `PeriodicidadSeguimiento::Trimestral` (el valor por defecto de la columna, no el del tipo).
- `SeccionesPlanTest` (6 fallos) y `PeriodicidadDefectoTest`, en verde.

## 2026-12-13 — Planes, fichas y escalas configurables, paso 1: documento y periodicidad del tipo de plan (Intervención)

Área: Intervención (tipo de plan, pantalla del plan). `docs/instrucciones-cli/2026-12-planes-fichas-escalas-implementacion.md`, pasos 0 y 1; diseño en `docs/evolucion-planes-fichas-escalas.md` §3 y §4.

- **Paso 0** (sin commit de código): hallazgos en `SESSION.md`. Suite de partida: la nocturna del 13 dic (run 49127047495), en verde; no se lanza la suite completa en local (CLAUDE.md).
- **Migración** `2026_12_13_100001_add_documento_y_periodicidad_to_tipos_plan`: `titulo_documento` (120), `rotulo_diagnostico` (60), `valoraciones_en_documento` (`completo|referencia|ninguno`, por defecto `referencia`), `escalas_en_documento` (`no|resultado`, por defecto `no`) y `periodicidad_defecto` (por defecto `trimestral`), con restricciones CHECK. Los tipos existentes quedan en `referencia` (D2, DS-2026-12-13-02).
- **Enums** `ContenidoValoracionesDocumento`, `ContenidoEscalasDocumento` y `PeriodicidadSeguimiento` (nuevo: no había enum de periodicidad, solo la columna enum del plan), con `etiqueta()` y `opciones()`. Casts y `tituloDocumento()` / `rotuloDiagnostico()` en `TipoPlan`, que devuelven el valor o el texto por defecto.
- **Filament** `TipoPlanResource`: sección «Documento y seguimiento» con los cinco campos.
- **Plan nuevo:** `PlanDeIntervencionService::crear` propone la `periodicidad_defecto` del tipo (RN-PFE-05); `PlanPage` ya no fija `'trimestral'` y el selector de la periodicidad sale del enum.
- **Tests** `Modules/Intervencion/tests/Feature/TipoPlan/`: `ConfiguracionDocumentoTest` (TF-PFE-01 y 02) y `PeriodicidadDefectoTest` (TF-PFE-03). Negativo comprobado: sin la periodicidad del tipo en el servicio, falla TF-PFE-03. TF-PFE-04 va con el paso 2 (PDF). Regresión: `PlanTipoTest`, `PlanCentroTest`, `SeguimientoTest` y `PlanEntradaDirectaTest`, en verde (24 tests con los nuevos).
- **DS-2026-12-13-02** (D2, valoración profesional, registro real del pase y pantalla de la escala) y **PD-2026-12-13-02** (contradicciones del diseño con las instrucciones y documentos citados que faltan).
- `npm run build`, `ui:auditar`, Pint y PHPStan (ficheros tocados) sin infracciones.

## 2026-12-13 — Rediseño de la portada (Autenticación, UI pública)

Área: pantalla de acceso (`/login`). `docs/instrucciones-cli/2026-12-portada.md`, P1–P11 (Delegado Digital, 13 dic).

- **Vista** `auth/login.blade.php`: cabecera blanca con la marca (`public/images/vida360-mark.svg` + «VIDA 360») y los enlaces «Documentación» y «GitHub»; presentación (antetítulo, titular, párrafo, ilustración) con la tarjeta de acceso a la derecha (en móvil, primero); banda arena con «Software libre», «Documentación técnica» y, con `APP_DEMO=true`, «Sobre esta demo»; pie. Fuera el aviso de acceso restringido, las pastillas y la marca reducida de la tarjeta. El formulario y lo que lo rodea, idénticos (comprobado con diff).
- **Ilustración** `public/images/portada/barrio.svg` (decorativa, `alt=""`, oculta por debajo de `md`), solo con colores de los tokens: #24507A → #2A5B8A y #C9DDCC → #E2EEE4 (DS-2026-12-13-01); para que las dos copas del árbol no se fundan, la delantera lleva un contorno arena (#D7CFBE).
- **Configuración:** `config/vida.php` (`portada.repositorio_url` y las cuatro entradas de `portada.documentacion`, sin URL) y `app.demo` (`APP_DEMO`, en `.env.example`).
- **Color de tema `accent`** (terracota) en `_bootstrap-vida.scss`, como `protected`: `bg-accent-subtle` y `text-accent-emphasis` para «Próximamente» y «Pronto». Sin clases nuevas en el catálogo.
- **Tests** `tests/Feature/Auth/PortadaTest.php`: TF-POR-01 a 14; sale de `LoginTest` el del aviso antiguo (ahora TF-POR-02). Negativos comprobados: con la tarjeta de demo siempre visible falla TF-POR-06; con una entrada sin URL como enlace, TF-POR-09. `PortadaTest`, `LoginTest` y `AutenticacionTest` en verde (40 tests).
- **Decisiones (DS-2026-12-13-01):** titular y «VIDA» con la fuente del cuerpo en negrita (Source Serif 4 no se sirve, y Source Sans 3 tampoco: BACKLOG); colores de la ilustración sustituidos por los más cercanos; color de tema `accent`. Además: `container-xl` (1140 px) para «unos 1200 px»; fondo papel `bg-body` y arena `bg-body-tertiary`, que ya son esos tokens.
- **Suite completa (paso 0.1):** lanzada a mano en GitHub (run 49041881583), tras corregir los fallos de la nocturna del 12 dic.
- **PD-2026-12-13-01:** sistema de diseño (P10), pantalla de acceso y decisiones de la portada. **BACKLOG 3.2:** página de documentación técnica y tipografía en local.
- `npm run build`, `ui:auditar`, Pint y PHPStan sin infracciones.

## 2026-12-13 — Suite nocturna: tipos de relación (Ciudadanía, tests)

Área: Ciudadanía (tests). Revisión de la suite nocturna (run 48996924582, sobre `fa64efab`, 12 dic): 2564 tests, 3 fallos.

- Los tres de `TipoRelacionTest` (TF-TR-01, 02 y 13) esperaban 15 tipos de relación; el paso 1 de consentimientos añadió los 8 de la representación legal (curatela representativa y asistencial, defensor judicial y guarda de hecho, con sus recíprocos) y no se actualizaron. Ahora esperan 23 (22 activos en el TF-TR-13). `TipoRelacionTest` en verde (15 tests).
- La nocturna corrió antes de los pasos 6 a 9 de consentimientos; la de esta noche los cubrirá.

## 2026-12-12 — Iniciales de la persona protegida al pedir acceso (Ciudadanía, Intervención)

Área: presentación de personas protegidas (compartida), Ciudadanía e Intervención. Propuesta del desarrollador tras probar en staging; DS-2026-12-12-03.

- `PresentacionPersona::iniciales()`: primera letra del nombre y de cada apellido («D. P. A.»). La cabecera de un menor (C5) la usa también; ya no tiene la suya.
- **Buscador:** el resultado de una protegida que el usuario no ve muestra «Persona con protección especial · D. P. A.», y el modal «Solicitar acceso» las lleva en el título. El modal las toma de los resultados de la búsqueda, no de la BD: un id ajeno a la búsqueda no revela las de nadie.
- **Cabecera enmascarada:** las iniciales junto al título y en el título del modal de solicitud.
- En los listados de otras personas (relaciones, convivientes, representante, agenda, bandejas, consentimientos) no cambia nada: siguen sin ningún dato.
- **Tests:** TF-LW-BUS-04 y TF-CAB-20 comprueban las iniciales y que no salen el nombre ni los apellidos; test nuevo del modal con el id que no está en la búsqueda [negativo]. 44 tests en verde (buscador, buscador por policy, cabecera). Negativo: sin las iniciales en el resultado fallan TF-LW-BUS-04 y el del modal.
- **PD-2026-12-12-04:** la excepción, en `CLAUDE.md` §3 y en los principios.
- PHPStan de los ficheros tocados, Pint, `npm run build` y `ui:auditar` sin infracciones.

## 2026-12-12 — Consentimientos: Sara y Diego, protegidos en los datos de prueba (Consentimientos, staging)

Área: Consentimientos (datos de prueba de staging), tras las pruebas del desarrollador.

- **Pruebas del desarrollador:** aux1.ciam veía a Diego y su ficha; ts1.css abría su Historia Social sin el filtro de protegido; ts1.ciam y ts1.css veían cada uno solo sus accesos. No eran fallos: Diego no estaba protegido (lo reservado es su consentimiento, RN-13, no la persona), la consulta libre de una persona no protegida está auditada pero no pide permiso, y todos los accesos solo los ve quien es responsable de un plan de la historia, la supervisión o el ámbito global (`HistoriaSocialPolicy::verAccesos`); Diego no tiene plan.
- **Decisión del desarrollador:** marcar a Sara y Diego como protegidos. Hecho en la BD compartida con `ProteccionCiudadanoService::marcar` como ts1.ciam (registros de protección 1 y 2, con motivo; sus historias, igualadas). Comprobado con la policy: ts1.css ya no ve ni la ficha ni la historia; ts1.ciam y psicologa.ciam, sí; aux1.ciam ve la ficha (su centro, RN-17) y no la historia.
- `ConsentimientosPruebaSeeder` los marca igual (si no lo están) para que una recarga deje lo mismo; `DatosInicialesTest` lo comprueba.
- **BACKLOG 2.1 C:** si la vía del art. 156 debe proponer o exigir la protección especial.

## 2026-12-12 — Consentimientos, paso 9: datos iniciales (Consentimientos)

Área: Consentimientos. `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`, paso 9.

- **`TiposConsentimientoCiamSeeder`** (todos los entornos, en `DatosInicialesSeeder`): si existe el CIAM Puente de Vallecas, crea sus cuatro tipos con reglas, vías, tipo documental y versión 1 publicada **sin validar** (marca BORRADOR): `tratamiento_datos` (información, sin escaneo obligatorio), `autorizacion_actividades_menores` (vía de imposibilidad de comunicación), `atencion_psicologica_menores` (art. 156 y resolución judicial; de 16 a 18 firma además la persona) y `uso_imagen` (apartados `uso_interno` y `publicacion`). La clave común es el código. Si el centro no existe, avisa y no crea nada; un tipo que ya existe no se toca. Textos de trabajo breves, a partir de §4.4 del diseño.
- **Reparto (DS-2026-12-12-02):** cuatro tipos y no siete. La declaración responsable materna es el soporte de la vía de imposibilidad; el consentimiento del mayor de 16 es el «además firma la persona» de la atención psicológica.
- **Ningún requisito de acción** en los datos iniciales.
- **`Demo\ConsentimientosPruebaSeeder`** (staging, «Prueba CIAM», `TEST_CIAM`, aditivo e idempotente; `CONSENTIMIENTOS_DRY_RUN=1` para simular): los tipos; un `uso_imagen` del CSS Entrevías con la misma clave común y otro texto; requisito de inscribir en actividad en el CIAM (menores de 18, autorización, salvable) y de crear plan «Plan Psicológico» (atención psicológica, bloqueante); Lucía (autorización otorgada) y Mateo (sin ella), con sus madres; Sara y Diego, con el padre registrado y la atención psicológica otorgada por la vía del art. 156 (reservada). Todo por los servicios del módulo, como `psicologa.ciam`.
- `CatalogoConsentimientosService::crearBorrador()` y `publicar()` admiten usuario nulo: lo crea el sistema (los datos iniciales). Autoload de `Modules\Consentimientos\Database\Seeders`.
- **Tests:** `DatosInicialesTest` (cuatro tipos sin validar y sin requisitos, dos veces lo mismo; sin el centro, nada [negativo]; datos de prueba dos veces). Regresión: `SeedersProduccionTest`, `DatosInicialesSeederTest`, `CentroMinimoFuncionalTest`, `GeneracionTest` y `CatalogoTest`, 20 tests en verde.
- **Decisiones:**
  - no hay tipo de plan «PIA infantil»: el requisito de crear plan va sobre «Plan Psicológico», el de la atención psicológica;
  - el CSS de prueba es el CSS Entrevías, que ya existe;
  - el seeder de demo se lanza **desde la copia de staging**: staging tiene su propia ruta de documentos y, lanzado desde la copia local, los escaneos quedarían en un disco que staging no lee.
- **Carga en staging (12 dic, 22:40):** la simulación desde `/var/www/vida-project/vida` creó **de verdad** los cuatro tipos del CIAM (el seeder de tipos, de todos los entornos, corre fuera de la transacción de la demo; son los datos iniciales previstos) y falló al guardar el primer escaneo: `/srv/vida/documentos` es `drwx------` de `www-data`. La transacción de la demo se deshizo y no quedó ningún fichero. **Cargado** después por el desarrollador, como `www-data` desde la copia de staging (simulación y carga real): 25 registros `TEST_CIAM` (seis personas con sus relaciones, historias y asignaciones al CIAM, los dos requisitos y el `uso_imagen` del CSS Entrevías) y dos consentimientos otorgados: la autorización de actividades de Lucía y la atención psicológica de Diego por la vía del art. 156, reservada, con escaneo y soporte (tres versiones de documento). Los ficheros no se pueden comprobar con el usuario `jupiter` (sin lectura en `/srv/vida/documentos`); la ingesta habría fallado si no se hubieran escrito.

## 2026-12-12 — Consentimientos: test de consulta_basica sin llamar a la instancia (Consentimientos)

Área: Consentimientos (tests).

- El run de calidad 49026522414 (`21fb19da`) falló: PHPStan no conoce `urlFirmado()` en el `Component` genérico que devuelve `instance()` en `InterfazTest`. El test comprueba ahora el enlace «Documento» en el HTML de la tarjeta, que además es lo que ve el usuario.
- **Causa:** el test del paso 8 se añadió después de pasar PHPStan del módulo y no se volvió a analizar antes del push.

## 2026-12-12 — Ficha y menú: consentimientos (Ciudadanía, menú operativo)

Área: Ciudadanía y menú operativo, para el paso 7 de consentimientos.

- La ficha del ciudadano monta la tarjeta «Consentimientos» debajo de «Documentos» (no para quien solo lee por encargo).
- Menú «Mi trabajo»: entrada «Consentimientos pendientes» para quien puede `verPendientes`. `MenuYSupervisionTest` (TF-STG-30) espera la entrada nueva.

## 2026-12-12 — Consentimientos, pasos 7 y 8: interfaz y permisos (Consentimientos)

Área: Consentimientos. `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`, pasos 7 y 8.

- **Tarjeta «Consentimientos» de la ficha** (`ConsentimientosPersona`, 7.1 y 7.2): tipo, propietario, estado (color por `EstadoConsentimiento::tono()`), vigencia, otorgantes, «Borrador» y «Modelo externo», enlace al escaneo si la custodia lo deja ver; se ven los de todos los propietarios salvo los reservados sin acceso a la Historia Social. «Requisitos en sus centros» (asignaciones vigentes e inscripciones activas) con su resultado. Un modal para generar (tipos agrupados por propietario, propuesta de otorgantes, vía, hermanos con los mismos otorgantes; descarga el PDF), subir el firmado, registrar uno existente, revocar y anular; «Revisar» directo. Cada acción autoriza con la policy antes del servicio; las personas viajan al navegador por posición, nunca por id.
- **Pendientes** (`/consentimientos/pendientes`, `PendientesPage`, 7.4): pendientes de firma (días que quedan) y de revisión de los centros y servicios del usuario, con filtro por tipo y propietario; cada fila pasa por `view` y la persona protegida sale sin datos. Nuevo método `ConsentimientoPolicy::verPendientes` (genera o revisa: sin permiso nuevo).
- **Atajo** (7.3): el requisito de consentimiento que no pasa lleva a `#ficha-consentimientos` de la persona.
- **Escaneo reservado** (`EscaneoReservado`, registrada como restricción de la custodia): los documentos de un consentimiento reservado solo los abre quien ve la Historia Social del titular, por cualquier vía.
- **Paso 8:** las policies del paso 5 ya cumplen el §8 del diseño. consulta_basica ve su escaneo solo el día de la subida porque no tiene `documento.ver_carpeta` (lo resuelve `gestionarPropio` de la custodia); queda fijado con un test.
- **Tests** (`InterfazTest`, 7 tests): circuito completo desde la tarjeta; TF-CON-38 en tarjeta, pendientes, URL del escaneo y restricción de la custodia; TF-CON-42 (acciones invocadas sin permiso, y consentimiento de otra persona: 404); TF-CON-43 en la tarjeta; consulta_basica el día de la subida y al siguiente; requisitos en sus centros. `PantallasTest` comprueba el atajo. Negativo: sin registrar la restricción falla TF-CON-38 de la custodia.
- **Regresión** (11 ficheros: verificación, reservados, permisos, borrador, acceso y carpetas de documentos, menú, enganches): 60 tests, un fallo esperado (el menú de TF-STG-30 tiene ahora la entrada «Consentimientos pendientes»), adaptado; ficha (`FichaAtencionTest`) en verde.
- **Decisiones:**
  - en el escenario no hay usuario que vea la carpeta de una persona sin ver su Historia Social, así que la restricción se prueba directamente;
  - en los tests con subida por Livewire se quita la fecha fija del escenario: con la fecha por delante de la real, Livewire borra la subida al recibirla por tomarla como temporal caducado.
- PHPStan de Consentimientos, Documentos y Requisitos sin errores (salvo `trait.unused` del análisis por rutas); Pint, `npm run build` y `ui:auditar` sin infracciones.

## 2026-12-12 — Requisitos: requisitos de una persona en sus centros (Requisitos)

Área: Requisitos, para la tarjeta de consentimientos de la ficha (paso 7.1).

- Servicio `RequisitosDePersona::enCentros(persona, centros, usuario)`: por cada centro, construye un contexto por acción, uno por cada requisito de tipo de plan y otro por cada requisito de actividad del centro, y verifica sin auditar (consulta, no acción). Devuelve `RequisitoEnCentro` (centro, detalle y verificación), uno por centro y requisito.
- **Tests:** `RequisitosDePersonaTest` (aplica en su centro y no en otro; tipo de plan y actividad; sin duplicados).

## 2026-12-12 — Documentos: restricciones de acceso de otros módulos (Documentos)

Área: Documentos (compartida), para el paso 7 de consentimientos.

- Contrato `RestriccionDocumento` (`impide(User, Documento)`): un módulo registra, con la etiqueta `DocumentoPolicy::ETIQUETA_RESTRICCIONES`, una regla que **quita** el acceso a un documento aunque otra vía (carpeta, documentos propios, accesos adicionales) lo diera.
- `DocumentoPolicy::view()` y `gestionarPropio()` consultan las restricciones registradas. Sin ninguna registrada, nada cambia.
- **Decisión:** es el reverso de `AccesoDocumentoAdicional` (que añade acceso); así la custodia no conoce a los consentimientos y el escaneo de un consentimiento reservado queda cerrado por cualquier vía.

## 2026-12-12 — Consentimientos, paso 6: enganche en las acciones (Consentimientos)

Área: Consentimientos. `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`, paso 6. El código del enganche está en los commits anteriores, uno por módulo: Requisitos (trait `VerificaRequisitos`), Agenda, Atención, Centro, Intervención y Ciudadanía.

- Las seis acciones verifican dentro de su transacción y antes de crear nada, y vinculan las justificaciones a lo creado: abrir historia, crear plan, inscribir (libre y por prescripción), dar cita (tres flujos), registrar atención y derivar. El canal externo de citas no bloquea: deja el evento «requisitos pendientes».
- Cada pantalla enseña antes el resultado con `<x-requisitos::resultado>`, recoge la justificación y, si el servicio rechaza, enseña el motivo sin un 500.
- **Tests** (ficheros nuevos en `Consentimientos/tests/Feature/Enganches/`):
  - `AccionesTest`: TF-CON-30 (crear plan y abrir historia), 31 (inscribir libre y por prescripción; en otro centro no aplica) y 34;
  - `CircuitoTest`: TF-CON-32 (registrar atención y derivar) y 34;
  - `CitasTest`: TF-CON-32 (tres flujos internos, salvable con justificación, canal externo), 33 (pantalla de cita directa) y 34;
  - `PantallasTest`: TF-CON-33 (inscribir y crear plan desde Livewire sin la previa);
  - 16 tests en verde. Negativo comprobado: sin la verificación en `PlanDeIntervencionService`, fallan TF-CON-30 y 33 de crear plan.
- **Regresión** de las pantallas tocadas, 12 ficheros (inscripción, prescripción, abrir plan, citas, agenda del centro, encargo, derivación, ficha y alta, componente): 105 tests en verde tras corregir el fallo de `FichaAtencionTest` (la persona se leía con el ámbito antes de tener historia).
- **Decisiones:**
  - la bandeja de citación no lleva previa ni justificación, por estar fuera de alcance en la instrucción; el servicio rechaza igual;
  - en el plan, elegir el tipo ya no crea el plan directamente si a la persona le aplica algún requisito: primero se ve el resultado y se crea con el botón;
  - en `darCita` la persona siempre existe (`solicitudes_cita.ciudadano_id` es obligatoria), así que no hay rama sin persona; «sin persona identificada» solo se da en el canal externo;
  - en local los tests van en serie: en paralelo, Postgres se queda sin memoria compartida al migrar varias bases a la vez.
- PHPStan de Requisitos, Consentimientos, Ciudadanía, Atención, Agenda, Centro e Intervención sin errores (salvo los `trait.unused` del análisis por rutas); Pint, `npm run build` y `ui:auditar` sin infracciones.

## 2026-12-12 — Ciudadanía: requisitos en la ficha, el alta y las actividades (Ciudadanía)

Área: Ciudadanía, para el paso 6 de consentimientos.

- «Abrir historia social» en la ficha y en el alta, e «Inscribir en actividad» en el bloque de actividades de la ficha, enseñan el resultado de los requisitos con `<x-requisitos::resultado>`, recogen la justificación y la pasan al servicio; si este rechaza, se ve el motivo y no se redirige.

## 2026-12-12 — Intervención: requisitos al abrir la Historia Social, crear un plan y derivar (Intervención)

Área: Intervención (compartida), para el paso 6 de consentimientos.

- `AperturaHistoriaService::abrir()`, `PlanDeIntervencionService::crear()` (ahora en transacción) y `DerivacionService::derivar()` reciben `?string $justificacionRequisitos` y verifican, antes de crear nada: abrir historia en el centro activo (no se verifica si la historia ya existe, DS-2026-12-11-02, 6); crear plan con el tipo de plan, en el centro del plan; derivar, la persona del plan principal en el centro del plan.
- Al abrir la historia, la persona se lee sin scopes: aún no tiene historia en la UO y el ámbito la ocultaba (lo detectó `FichaAtencionTest`).
- `CitasEncargo::citar()` pasa la justificación a `citarEnAgendaPropia`.
- Pantallas: el plan (elegir el tipo ya no crea el plan si hay requisitos: primero se enseña el resultado), la derivación, la prescripción a una sesión de actividad y la cita desde el encargo enseñan el resultado y la justificación, y el motivo si el servicio rechaza.

## 2026-12-12 — Centro: requisitos al inscribir en una actividad (Centro)

Área: Centro (compartida), para el paso 6 de consentimientos.

- `InscripcionActividadService::inscribir()` e `inscribirPorPrescripcion()` reciben `?string $justificacionRequisitos` y verifican los requisitos de `inscribir_actividad` en el centro de la actividad, dentro de la transacción y con el bloqueo de la sesión, antes de crear la inscripción.
- `PrescripcionService::crear()` pasa la justificación a la inscripción por prescripción.

## 2026-12-12 — Atención: requisitos al registrar una atención (Atención)

Área: Atención (compartida), para el paso 6 de consentimientos.

- `RegistroAtencionService::registrar()` recibe `?string $justificacionRequisitos`; ahora va en una transacción y verifica los requisitos de `registrar_atencion` en el centro de la cita vinculada o, sin cita, en el centro activo de quien atiende, antes de crear el registro.
- `AtencionesPersona` enseña el resultado y la justificación en el formulario y el motivo si el servicio rechaza.

## 2026-12-12 — Agenda: requisitos al dar cita (Agenda)

Área: Agenda (compartida), para el paso 6 de consentimientos.

- `CitacionService`: `citar`, `citarDirecto` y `citarEnAgendaPropia` reciben `?string $justificacionRequisitos` al final y verifican los requisitos de `dar_cita` de la persona en el centro del hueco, dentro de la transacción y antes de crear la cita; la justificación queda vinculada a la cita.
- `recibirExterna` no bloquea: si la persona identificada no cumple, registra el evento de cita `requisitos_pendientes` («Requisitos pendientes», `AccionCitaEvento::RequisitosPendientes`). Sin persona identificada no se verifica.
- Pantallas: la cita directa (`CitaDirectaPage`) y la agenda del centro (hueco elegido, solicitud ya existente y huecos propuestos) enseñan el resultado con `<x-requisitos::resultado>` y la justificación; si el servicio rechaza, se ve el motivo y se mantienen los huecos propuestos. La bandeja de citación queda fuera de alcance (instrucción, «Fuera de alcance»): el servicio rechaza y la bandeja ya muestra el mensaje.

## 2026-12-12 — Requisitos: verificación en las pantallas Livewire (Requisitos)

Área: Requisitos (módulo compartido), antes del enganche del paso 6 de consentimientos en los demás módulos.

- Trait `VerificaRequisitos` para las pantallas de las acciones (§7.3): `previaRequisitos()` da el resultado previo, sin auditar (null si no aplica ningún requisito); `conRequisitos()` ejecuta la acción con la justificación escrita y, si el servicio la rechaza, deja el mensaje en `justificacionRequisitos` o en `requisitos`, sin un 500.
- `<x-requisitos::resultado>` describe cada requisito para el usuario del contexto de la acción, no para el usuario autenticado.

## 2026-12-12 — Dependencias: laravel/pint 1.32.3 (dependencias)

Área: dependencias de desarrollo. Commit propio, antes del paso 6 de consentimientos: el hook de seguridad bloqueaba los commits por el aviso PKSA-dsy9-9bhh-pkx6 (escritura de ficheros fuera del proyecto, versiones < 1.32.2).

- `composer update laravel/pint`: de 1.28.0 a 1.32.3. Solo cambia `composer.lock`.
- `pint --test` sobre todo el proyecto sigue en verde con la versión nueva.

## 2026-12-12 — Requisitos: componente de resultado (Requisitos)

Área: Requisitos (módulo compartido), antes del enganche del paso 6 de consentimientos.

- `<x-requisitos::resultado>`, componente anónimo registrado con `Blade::anonymousComponentPath`: lista los requisitos de la acción con su resultado y su motivo, la etiqueta «Borrador» y el atajo; si un salvable no se cumple, pide la justificación (`wire:model`); si hay un bloqueante, avisa de que no se puede hacer.
- `DetalleVerificacion::tono()` (verde si cumple, gris si es indeterminado, rojo si bloquea, ámbar si avisa o se salva) y `VerificadorRequisitos::descripcion()` (texto del tipo de requisito para el usuario; si es reservado, no lo nombra).
- Tests: `ResultadoComponenteTest` (2) y `VerificadorRequisitosTest` en verde. Negativo comprobado: un bloqueante pintado en ámbar hace fallar su test. PHPStan, Pint y `ui:auditar` sin errores.

## 2026-12-12 — Consentimientos, paso 5: servicios (Consentimientos)

Área: Consentimientos. `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`, paso 5.

- **`ResolutorOtorgantes`** (§4 del diseño):
  - `reglaAplicable()` da la primera regla que se cumple; si antes falta un dato, indeterminado con el motivo («Falta la fecha de nacimiento», «Medida de apoyo sin alcance registrado»);
  - `otorgantesEsperados()` da los huecos de firma (`HuecoFirma`, con sus candidatos y la relación por la que firman) o un `Indeterminado`;
  - un titular cubre el hueco de «un titular»; «todos los titulares» da un hueco por titular; también están el representante del ámbito, la persona con su curador y el hueco adicional «además, firma la persona»;
  - la tutela de una entidad pública sustituye a los titulares;
  - las vías art. 156 e imposibilidad de comunicación dan un hueco que cubre uno de los titulares; la resolución judicial da un hueco libre, para una persona registrada en VIDA.
- **`GeneracionConsentimientoService`**:
  - `tiposDisponibles()`: activos y publicados, de los centros y servicios del usuario (`PropietariosDeUsuario`, UO en su ámbito); los reservados solo si ve la Historia Social de la persona (`AccesoHistoriaPersona`, D3);
  - `propuesta()`;
  - `generar()`: los hermanos tienen que tener los mismos huecos y personas; se elige quién firma cada hueco y se valida. Crea un registro `pendiente_firma` por titular con el mismo código de hoja (`FolioGenerator`, reintento si ya existe), `pendiente_hasta` a 30 días y los otorgantes previstos. La hoja es la `HojaConsentimientoPdf` del paso 4, con los titulares, los documentos y las relaciones impresas.
- **`RegistroFirmaService`**:
  - `subirFirmado()`: el código se normaliza (minúsculas y guiones valen). Valida la fecha (no futura, no anterior a la generación), los resultados de todos los apartados, que los firmantes sean de los previstos, el soporte de la vía y el «informado» del art. 156. En una transacción da de alta en la custodia, con el tipo documental del tipo y vínculos a todos los titulares, y registra documentos, resultados y quién firmó; la hoja pasa a `pendiente_revision`;
  - `registrarExistente()`: modelo externo, con los firmantes validados contra los otorgantes de la fecha de la firma;
  - `revisar()`: la hoja entera; queda otorgado si algún apartado se otorgó, con vigencia desde la firma y, si el tipo la tiene, en meses;
  - `revocar()`: no se revoca la información recibida; admite un documento de revocación;
  - `anular()`.
  - D8 se aplica así: la ingesta va dentro de la transacción del registro y, si algo falla, se borran del almacén los ficheros ya guardados; los datos se deshacen con la transacción.
- **`consentimientos:mantenimiento`**, diario a las 00:20: caduca los pendientes de firma vencidos, los otorgados con `vigente_hasta` pasado y los de tipos «hasta el cierre de la HS» cuya persona ya no tiene historia abierta. Es idempotente.
- **`VerificadorConsentimiento`**, tipo de requisito `consentimiento_vigente`, con campos y ámbitos en Filament:
  - en Filament solo se pueden elegir tipos de un centro, y se exigen en ese centro, en tipos de plan o en sus actividades; el apartado tiene que ser de la versión publicada;
  - `evaluar()` sigue §4.5. Mira los consentimientos vigentes en la fecha y si sus firmantes cubren a los otorgantes de hoy; si solo cubrían los de la firma, aplica el efecto del tipo. Con «requiere renovación», la fecha del cambio se busca por bisección entre la firma y hoy; dentro de la gracia queda en «cumple con aviso» con fecha límite, y después en «Requiere renovación»;
  - una versión publicada que exige renovar cuenta como cambio;
  - sin consentimientos vigentes, el motivo sale del último registro;
  - una versión sin validar cumple igual, con `borrador = true`;
  - si el tipo es reservado y el usuario no ve la Historia Social, la descripción no lo nombra.
- **Permisos** (DS-2026-12-12-01): `consentimientos.generar`, `consentimientos.revisar` y `consentimientos.anular`, en `PermisosSeeder`, en `RolesSeeder` y en una migración para la BD ya sembrada; `tramitacion` no genera. `ConsentimientoPolicy`:
  - ve quien tiene a la persona en su ámbito y el personal del propietario;
  - genera quien puede ver a la persona, con un tipo de sus centros o servicios;
  - revisar y revocar llevan su permiso;
  - anulan la supervisión del propietario y el autor, el mismo día, si revisa;
  - lo reservado exige acceso a la Historia Social (PD-2026-12-12-02).
- **Tests:**
  - ficheros nuevos: `ResolutorOtorgantesTest` (TF-CON-06, 19 a 23), `GeneracionTest` (TF-CON-24, 25, el resto de 16, 46 y la generación de 43), `RegistroFirmaTest` (TF-CON-26 a 29 y la limpieza de la custodia), `VerificacionTest` (TF-CON-15, 35, 36, 37 y la verificación de 43, 44 y 47), `MantenimientoTest` (TF-CON-41), `PermisosTest` (TF-CON-42 en los servicios) y `ReservadosTest` (TF-CON-38 a 40 en la policy, la descripción y los servicios);
  - 59 tests en verde, con el resto de Consentimientos y los de Requisitos que registran tipos;
  - 16 negativos comprobados, cada uno rompiendo su protección: tutela, hermanos, propietario, reservados, firmantes, gracia, soporte, contexto, mantenimiento, ámbitos del requisito, ámbito de lectura, limpieza de ficheros, anulación el mismo día, descripción reservada, versión que exige renovar y permiso de revisión.
- **Decisiones:**
  - `$tramitadoraRmi` es `consulta_basica` en los tests;
  - `$coordIgualdad` tiene los dos CIAM como propietarios, pero supervisión no genera (§8): su lista de tipos disponibles está vacía;
  - TF-CON-06 usa `colectivo_principal = discapacidad`, porque VIDA no guarda el grado de discapacidad;
  - quedan para el paso 7 las comprobaciones en Livewire y en la interfaz de TF-CON-38 y 42.
- PHPStan del módulo y Pint sin errores.
- Estado de PHPStan del paso 4, según la CI: run 48902371375 de «Calidad de código» sobre `78270538`, en verde.

## 2026-12-12 — Consentimientos, paso 4: catálogo en Filament (Consentimientos)

Área: Consentimientos (Filament). `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`, paso 4.

- **`TipoConsentimientoResource`** en «Catálogos», solo para adm_sistema (`TipoConsentimientoPolicy`, `configuracion.acceder`; la policy del paso 8 se adelanta aquí):
  - datos del tipo, con el propietario (selector único de centros y servicios, con buscador) y la clave común (autocompletado con las claves existentes); vigencia indefinida, en meses o hasta el cierre de la HS; efecto del cambio de otorgante y días de gracia; escaneo opcional solo en información recibida;
  - reglas como repeater ordenable (al menos una; curador o representante exigen el ámbito del tipo) y vías alternativas, guardadas por relación y validadas también por su modelo;
  - alta por `CatalogoConsentimientosService::crearTipo()` (con su tipo documental); alta y edición con transacción de Filament, y los errores del modelo como aviso, nunca un 500;
  - con registros, propietario y código bloqueados y sin «Borrar» (se desactiva);
  - listado agrupado por clave común, filtro por propietario y etiqueta «Borrador» / «Validado» / «Sin publicar» según la versión publicada.
- **Versiones** (`VersionesRelationManager`): nuevo borrador en blanco o copiando la publicada, edición de texto y apartados solo en borrador, previsualización, publicación con «Texto validado por Jurídica y DPD» y «Exige renovar los firmados con la versión anterior» (las dos, por defecto, no) y borrado del borrador. Servicio: `guardarBorrador()` y `borrarBorrador()`.
- **Hoja PDF** (`HojaConsentimientoPdf`, vista `consentimientos::pdf.hoja`), que reutilizará la generación del paso 5: cabecera con el nombre del propietario y el estilo de su UO (RN-17), texto con los datos rellenos (`{{titular_nombre}}`, `{{otorgante_nombre}}`, `{{propietario}}`, `{{fecha}}`), casillas por apartado, bloques de firma y código de hoja en el pie; sin QR ni enlaces. Si la versión no está validada, banda «BORRADOR — texto pendiente de validación» y marca de agua diagonal en todas las páginas; lo decide la versión, no hay parámetro para quitarla (RN-18).
- **Tests:**
  - `CatalogoTest` con el formulario de Filament (TF-CON-18: sin reglas o con curador sin ámbito no se guarda), el alta completa, la edición con registros y el acceso (TF-CON-42, catálogo);
  - `BorradorTest` (TF-CON-43 en la previsualización; TF-CON-44, validar es publicar una versión nueva) y `PropietarioTest` (TF-CON-45; TF-CON-47, listado agrupado por clave común y filtro por propietario);
  - 17 tests en verde con `ModeloConsentimientoTest`;
  - negativos comprobados: sin la marca, sin el mínimo de una regla, sin la regla del ámbito en el formulario, con la policy abierta y con el código editable con registros, fallan sus tests;
  - quedan para el paso 5 la generación para una persona y la verificación de TF-CON-43, 44, 46 y 47, y TF-CON-15.
- El texto girado de la marca de agua sale letra a letra en `pdftotext`: los tests lo leen con `-raw` y sin espacios (`TextoPdf`).
- PHPStan (módulo y recurso) y Pint sin errores; `npm run build` y `ui:auditar` sin infracciones (las vistas `pdf/` están fuera de su ámbito).
- Estado de PHPStan del paso 3, según la CI: run 48899525087 de «Calidad de código» sobre `a1528eb5`, en verde.

## 2026-12-12 — Consentimientos, paso 3: modelo (Consentimientos)

Área: módulo nuevo `Consentimientos`. `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`, paso 3; diseño en `docs/modulo-consentimientos.md` §1 a §4 y §10.

- **Módulo `Consentimientos`** registrado (providers, `modules_statuses.json`, autoload de `composer.json` y `phpunit.xml`).
- **Enums:** `NaturalezaConsentimiento` (revocable y sin escaneo, solo información recibida), `EstadoVersion`, `EstadoConsentimiento` (con `puedePasarA()` y `pendiente()`), `RolOtorgante` (`exigeAmbitoRepresentacion()`), `ViaAlternativa` (`otorgante()` y `reserva()` en el art. 156), `EfectoCambioOtorgante` y `RolDocumentoConsentimiento`.
- **Migración `2026_12_11_600001_create_consentimientos_tables`** (se aplica con el despliegue): las nueve tablas de §10, con:
  - CHECK de naturaleza, de escaneo (solo opcional en información recibida), de una sola forma de vigencia y de estado;
  - índice único parcial «una versión publicada por tipo» y código único por propietario;
  - cifrados los motivos de revocación y anulación y los datos de «informado» del art. 156.
- **Modelos** (todos auditados; tipo, versión, regla y consentimiento, además, versionados):
  - `TipoConsentimiento`: propietario centro o servicio, códigos en `snake_case`, ámbito de representación obligatorio si una regla lo usa; con registros, código y propietario inmutables y sin borrado (se desactiva). Scopes `activos()` y `dePropietarios()`, relación `versionPublicada` y `nombrePropietario()`.
  - `VersionConsentimiento`: nace en borrador con número correlativo; publicada solo se retira; retirada no cambia; `validada` no se toca tras publicar; `esBorradorVisible()`. `ApartadoConsentimiento`, solo editable con su versión en borrador.
  - `ReglaOtorgamiento` (condición del catálogo común de `Requisitos`) y `ViaOtorgamiento` (el otorgante lo fija la vía).
  - `Consentimiento`: nace pendiente; transiciones validadas en el modelo (patrón de `SolicitudCita`); revisado, solo cambia para revocarse, caducar o anularse; no se borra; reservado si lo es el tipo o va por el art. 156, y no deja de serlo. Scopes `vigentesEn()` (la revocación vale desde su día, nunca hacia atrás; uno anulado no cuenta), `deTipo()`, `noReservados()` y `deHoja()`.
  - `OtorganteConsentimiento`, `ResultadoApartado` y `DocumentoConsentimiento`: solo se escriben con el consentimiento pendiente (el documento de una revocación, sobre uno otorgado) y no se borran.
- **`CatalogoConsentimientosService`** (lo usará Filament en el paso 4): `crearTipo()` crea en la misma transacción su tipo documental (`consentimiento_{centro|servicio}_{id}_{codigo}`, familia «aportado por el ciudadano», origen ciudadano, vinculable a la persona); `crearBorrador()` en blanco o copiando texto y apartados, uno por tipo; `publicar()` retira la anterior y fija «validada» y «exige renovar» (por defecto, no).
- **Código de hoja:** `App\Support\FolioGenerator`, compartido con Encuestas (commit anterior).
- **Tests** (`Modules/Consentimientos/tests/Feature`), sobre el escenario `ConsentimientosTestSetup` (el de requisitos, el servicio RMI y los seis tipos de los «Datos»):
  - `CatalogoTest` (TF-CON-16 a 18, y escaneo y vigencia) y `ModeloConsentimientoTest` (ciclo de vida, inmutabilidad tras la revisión, reservados, vigencia en una fecha): 8 tests en verde;
  - negativos comprobados: sin la transacción del alta, sin la inmutabilidad del código con registros, con la versión publicada editable, sin el ámbito de las reglas, sin la inmutabilidad tras la revisión y sin el reservado automático, fallan sus tests;
  - quedan para el paso 4 lo que es solo de Filament en TF-CON-16 a 18 (un tipo sin reglas no se guarda) y, para el paso 5, «desactivado, no se puede generar».
- **Precisiones sobre el diseño (PD-2026-12-12-01):** `propietario_type` guarda la clase, como el resto del proyecto (no hay alias de morph map para centros y servicios); `consentimiento_vias.otorgante` vacío en la resolución judicial; el estado lo protege el modelo con el patrón de `SolicitudCita`.
- PHPStan (módulo) y Pint sin errores. Sin vistas Blade.
- La CI de calidad del commit `972d0469` (run 48898206317) falló en Pint por el orden de imports de `bootstrap/providers.php` (el proveedor nuevo); corregido en un commit aparte.

## 2026-12-11 — `FolioGenerator` a `app/Support` (Encuestas)

Área: Encuestas (compartido). Paso 3.4 de las instrucciones de consentimientos: el código de hoja usa el mismo generador.

- `Modules\Encuestas\Support\FolioGenerator` pasa a `App\Support\FolioGenerator`, sin cambios de comportamiento; referencias actualizadas en servicios, Livewire, la vista de recogida y los tests de Encuestas.
- `ImpresionTest`, `GrabacionTest` y `PermisosTest` de Encuestas en verde (17 tests). PHPStan y Pint sin errores.
- Estado de PHPStan del paso 2, según la CI: run 48893771200 de «Calidad de código» sobre `fba653cb`, en verde.

## 2026-12-11 — Consentimientos, paso 2: motor de requisitos de acción (Requisitos)

Área: módulo nuevo `Requisitos`. `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`, paso 2; diseño en `docs/modulo-consentimientos.md` §7.

- **Módulo `Requisitos`** registrado (providers, `modules_statuses.json`, autoload de `composer.json` y `phpunit.xml`).
- **Enums:** `AccionRequisito` (las seis acciones del catálogo v1, con los ámbitos que admite cada una: tipo de plan solo en «crear plan» y actividad solo en «inscribir»), `AmbitoRequisito`, `NivelRequisito` (con severidad), `EstadoVerificacion` y `TipoCondicion`.
- **Condiciones:** `Condicion` (catálogo cerrado, serializable; «edad entre» incluye el desde y excluye el hasta) y `EvaluadorCondicion`, que devuelve `null` si falta el dato: sin fecha de nacimiento o ilegible, o curatela o defensa judicial sin alcance. La medida de apoyo sin ámbito cuenta en cualquiera. Lee la representación solo por `RepresentacionLegal`. Las usarán también las reglas de otorgamiento.
- **Migración `2026_12_11_500001_create_requisitos_tables`** (se aplica con el despliegue): `requisitos_accion` (con CHECK de nivel y de ámbito global sin id) y `requisito_justificaciones` (texto cifrado, vínculo polimórfico al sujeto, solo inserción por trigger, como las respuestas de encuestas).
- **Modelos:** `RequisitoAccion` (auditado; valida al guardar el ámbito admitido por la acción, la condición y los parámetros del tipo, venga de Filament o de un seeder) y `RequisitoJustificacion` (auditado, inmutable también en el modelo).
- **Motor:** contrato `TipoRequisito` y `RegistroTiposRequisito` (singleton; cada módulo registra sus tipos); `ContextoAccion` (el centro que cuenta es el de la acción); `ResultadoRequisito`, `ResultadoVerificacion` (suma, nivel más estricto, estado global) y `VerificadorRequisitos`:
  - `requisitosAplicables()`: ámbito, filtro propio del tipo y condición; si falta el dato de la condición, el requisito aplica;
  - `verificar()`: una excepción en un tipo da indeterminado; el log técnico lleva solo el id del requisito, el tipo y la clase de la excepción;
  - `exigir()`: bloqueante o indeterminado bloqueante → `RequisitoNoCumplidoException` para todos los roles; salvable → `JustificacionRequeridaException` sin una justificación de al menos 20 caracteres; avisos → sigue;
  - `registrarJustificaciones()`: una por salvable no cumplido, vinculada a lo creado;
  - auditoría: una entrada `verificacion_requisito` con `ciudadano_id` por requisito que no da «cumple»; si la transacción de la acción se deshace, se vuelve a escribir tras el rollback (`DB::afterRollBack`). Límite conocido: si la acción no lanza excepción y una transacción exterior se deshace después de confirmarse la interior, la entrada se pierde (la acción tampoco queda hecha).
- **Filament:** `RequisitoAccionResource` en «Catálogos», con `RequisitoAccionPolicy` (`configuracion.acceder`, adm_sistema). No se borran: se activan y desactivan. Los parámetros los pone cada tipo de requisito con el contrato opcional `ParametrosEnFilament`, que también puede limitar los ámbitos ofrecidos. Los campos de `consentimiento_vigente` llegan en el paso 5.
- **Tests** (`Modules/Requisitos/tests/Feature`), sobre el escenario `RequisitosTestSetup` (el de representación legal, con profesionales del CIAM y un tipo de requisito de prueba):
  - `CondicionesTest` (TF-CON-07 y 08), `VerificadorRequisitosTest` (TF-CON-09 a 14, avisos y auditoría tras el rollback) y `RequisitoAccionResourceTest` (acceso, alta y desactivación, ámbito no admitido): 20 tests en verde;
  - negativos comprobados: sin la reescritura tras el rollback, sin el mínimo de 20 caracteres, tratando el dato ausente como cumple, con el mensaje de la excepción en el log y con la policy abierta, fallan sus tests;
  - TF-CON-15 (Filament con los tipos de consentimiento) queda para el paso 5.
- PHPStan (módulo y ficheros tocados) y Pint sin errores. Sin vistas Blade.

## 2026-12-11 — Auditoría: evento sobre una persona sin escritura de modelo (app)

Área: auditoría (compartida). Va antes del paso 2 de consentimientos, que lo usa.

- `AccionAuditEnum::VerificacionRequisito` (`verificacion_requisito`, «Comprobó un requisito que no se cumplía», color de aviso).
- `AuditService::registrarEventoDeCiudadano()`: como `registrarEvento()`, pero con `ciudadano_id`, para que el evento salga en la auditoría de la persona y en la de Supervisión (DS-2026-12-11-02, decisión 5).

## 2026-12-11 — Consentimientos, paso 1: representación legal (Ciudadanía)

Área: Ciudadanía. `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`, paso 1. Decisiones del paso 0 en DS-2026-12-11-02.

- **Enums:** `ImplicacionFuncional` con `CuradorRepresentativo`, `CuradorAsistencial`, `DefensorJudicial` y `GuardadorHecho` (y `llevaAlcance()`); `AmbitoRepresentacion` nuevo (datos, imagen, atención psicológica, actividades, intervención social, económico).
- **Migración `2026_12_11_400001_representacion_legal`** (se aplica con el despliegue):
  - en `ciudadano_relaciones`, `alcance_representacion` (jsonb), `patria_potestad_limitada`, `motivo_limitacion` (cifrado) y `documento_soporte_id`, solo en la fila del representado (la recíproca no los copia);
  - tabla `tutelas_entidad_publica` (observaciones cifradas), con índice único parcial: una vigente por persona;
  - lanza `TipoRelacionSeeder`, que añade los ocho tipos nuevos (`curador_representativo` / `curatelado_representativo`, `curador_asistencial` / `curatelado_asistencial`, `defensor_judicial` / `defendido`, `guardador_hecho` / `persona_guardada`), con `eliminable = false` y la implicación en el tipo del representante.
- **Modelos:** `CiudadanoRelacion` con los campos nuevos y el scope `vigentesEn()` (la fecha de fin ya no cuenta); `TutelaEntidadPublica`, auditado.
- **`RepresentacionLegal`**, la única fuente de lectura para Consentimientos: `titularesPatriaPotestad`, `representantesPara`, `curadorAsistencialPara`, `tieneMedidaRepresentativa` y `tutelaEntidadPublica`. El tutor legal cuenta con alcance total solo si consta que la persona es mayor de edad. Una guarda de hecho sin alcance no representa; una curatela representativa o una defensa judicial sin alcance dan `null`.
- **Escrituras:** `RelacionCiudadanoService::actualizarRepresentacion()` (alcance en las medidas, patria potestad limitada con motivo obligatorio en los progenitores, documento de soporte de la carpeta de la persona) y `TutelaEntidadPublicaService` (registrar y cerrar).
- **Panel de Relaciones:** alcance y documento de soporte en curador, defensor y guardador; «Patria potestad limitada» con motivo en progenitores; bloque «Tutela de entidad pública» con alta y cierre. Con `editarRelaciones` (DS-2026-12-11-02, decisión 4), comprobado también en las acciones; queda en la auditoría.
- **Cabecera:** un progenitor con la patria potestad limitada no sale en «Padre, madre o tutor».
- **Tests:**
  - escenario nuevo, `Modules/Ciudadania/tests/Concerns/RepresentacionTestSetup` (personas de «Datos» de los tests);
  - `RepresentacionLegalTest` (TF-CON-01 a 04) y `PanelRelacionesTest` (TF-CON-05), en verde con `CabeceraPersonaTest` y `RelacionesCiudadanoTest`: 58 tests;
  - negativos comprobados: sin el filtro de la cabecera falla TF-CON-01; contando las medidas sin alcance falla TF-CON-03; sin la comprobación de permiso en las acciones falla TF-CON-05;
  - TF-CON-06 queda para el paso 5, porque necesita el resolutor de otorgantes.
- PHPStan (Ciudadanía) y Pint sin errores. `ui:auditar` sin infracciones.

## 2026-12-11 — Encuestas de satisfacción: cierre (Encuestas)

Área: Encuestas. Cierre de `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`.

- **Instrucción hecha:** pasos 0 a 6 y 8. El paso 7 (exportación) y el grupo G (TF-ESA-29 a 31) quedan fuera de alcance porque no existe el módulo `Analitica` (DS-2026-12-10-01, D1); están en el BACKLOG 3.2.
- El desarrollador hizo el recorrido en staging y salió bien. El único cambio que pidió ya está hecho (entrada siguiente). Retirada su entrada de pruebas del BACKLOG 2.3.
- **Documentación:** PD-2026-12-11-03 con las filas de `modulo-tipo-centro.md` §2.1, §4 y §10, el estado «Implementado» con sus desviaciones, la tabla de estado de los tests y la fila de `CLAUDE.md` §6. La documentación de la exportación no se propone porque la exportación no existe.
- **BACKLOG:** en 3.1, «Revisión del cuestionario tras el despliegue» y «Comunicación clara: versión en lectura fácil»; en 3.2, «Canal de autorrelleno (portal)».
- **Tests:** sin suite completa en el cierre, por decisión del desarrollador. La nocturna del 11 dic (run 48836577131) está en verde.

## 2026-12-11 — Encuestas de satisfacción: ninguna pregunta sin marcar al grabar (Encuestas)

Área: Encuestas. Origen: recorrido del desarrollador en staging tras el paso 8 (DS-2026-12-11-01).

- **Regla:** cada pregunta se graba con un valor o con NS/NC marcado; una pregunta sin nada ya no se guarda sola como NS/NC, porque puede ser un olvido al grabar. RN-10 se cumple: ninguna respuesta es obligatoria, porque NS/NC siempre vale.
- `GrabacionService`: rechaza la grabación indicando el número de las preguntas que faltan («Faltan por marcar las preguntas 2, 7: marca un valor o NS/NC.»). Vale para cualquier vía de grabación.
- `GrabarEncuestaPage`: **Continuar** señala cada pregunta sin marcar («Marca un valor o NS/NC.», con `aria-invalid`), pone un aviso con el número de preguntas sin marcar y no pasa al resumen. Los errores salen a la vez que los del folio y de quién responde. El texto de ayuda dice ahora «Si en la hoja está en blanco, marca NS/NC».
- Tests:
  - TF-ESA-14 reescrito: rechazo con las preguntas que faltan, el folio sigue pendiente y no suma al recuento; con NS/NC marcado, se guarda;
  - TF-ESA-20, con el caso negativo de la pantalla;
  - TF-ESA-21: `limpieza` hay que marcarla;
  - TF-ESA-18 comprueba el mensaje de cada caso, para que no pase por la regla nueva;
  - helper `respuestasCompletas()` en `EncuestasTestSetup`.

  Ejecutados GrabacionTest 9, AnonimatoTest 6, GestionRecogidaTest 2, PermisosTest 3 y ActivacionTest 2, en verde. Negativos: sin la regla del servicio falla TF-ESA-14; sin la de la pantalla, TF-ESA-20. PHPStan y `ui:auditar` sin errores.
- `EncuestasPruebaSeeder`: los NS/NC van siempre marcados. Los datos ya cargados no cambian: las respuestas son de solo inserción y su contenido es el mismo.
- Documentación: PD-2026-12-11-02 (RN-10, paso 4.3, TF-ENC-14, 20 y 21).


## 2026-12-11 — Encuestas de satisfacción: paso 8 (datos de prueba en staging)

Área: Encuestas (demo). Origen: `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`, paso 8.

- **Comprobación previa** (solo lectura): el tipo `ciam` sin la opción; el CIAM Puente de Vallecas (centro 13), único centro del tipo; los usuarios `*.ciam` con un solo centro y los permisos del paso 5 ya aplicados por el despliegue; ningún folio ni respuesta.
- **Seeder** `database/seeders/Demo/EncuestasPruebaSeeder.php`, con `ENCUESTAS_DRY_RUN=1` para simular y deshacer. Todo pasa por los servicios del módulo, con la fecha simulada de cada paso:
  - activa la opción en el tipo `ciam` con `TipoCentroService::actualizar()` y `admin` como actor (versión 45). Es un seeder de demo, no una migración;
  - noviembre: `aux1.ciam` imprime 12 hojas con el «Taller de empoderamiento» y `adm1.ciam`, 8 sin contexto. Se graban 10 en papel (`aux1` y `aux2`) y 4 entrevistas (`psicologa`, 2 con la prestación CIAM). `dir.ciam` anula 1;
  - diciembre: 10 hojas (`aux1`); 6 grabadas en papel (3 de las hojas de noviembre, 2 con el «Grupo de apoyo familiares VVG»), 5 entrevistas (`psicologa` y `ts1`) y 1 anulada;
  - en total, 25 respuestas: 7 con el taller, 2 con el grupo, 3 con la prestación y 13 sin contexto. Una de cada cinco la contesta un familiar. Los valores son deterministas y verosímiles, con algún NS/NC.
- **Decisión no prevista:** las respuestas y los folios no se apuntan en `demo_world_registros`, porque esa tabla guarda la fecha y la hora del registro y enlazaría cada respuesta con su momento de grabación (RN-05). Solo se registran las tres impresiones con `TEST_CIAM`, que sirven de marca para no repetir la carga. Las respuestas no se pueden borrar (RN-12).
- **Cargado en la BD compartida:** primero la simulación (deshecha y comprobada vacía), después la carga real y una segunda ejecución que no creó nada. Recuentos: noviembre 20 / 10 / 6 / 1 (impresas, grabadas, pendientes, anuladas), con 10 en papel y 4 entrevistas; diciembre 10 / 6 / 6 / 1, con 6 en papel y 5 entrevistas. Recuento diario 25 = 25 respuestas. Sin auditoría ni versiones de respuestas; dos anulaciones en la auditoría.
- **BACKLOG:** «Probar en staging: encuestas de satisfacción» en §2.3, con el recorrido.

## 2026-12-11 — Encuestas de satisfacción: paso 6 (interfaz)

Área: Encuestas y menú operativo. Origen: `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`, paso 6, con el middleware del paso 1.4.

- **Rutas** (`Modules/Encuestas/routes/web.php`):
  - `encuestas.imprimir` y `encuestas.grabar`, con el middleware `encuestas.activas` (Gate `encuestas-recoger`: puede imprimir y grabar en su centro activo);
  - `encuestas.gestion`, con `can:encuestas-gestion-usar`. No pasa por el middleware: desactivar la opción no oculta lo registrado;
  - ninguna ruta de respuestas.
- **Menú:** una entrada «Encuestas de satisfacción» en «Mi trabajo». Lleva a grabar si el usuario puede recoger en su centro activo y, si no, a la gestión. La visibilidad se calcula una vez por usuario, como la de Comunitaria.
- **Pantallas** (Livewire y Bootstrap, con pestañas Grabar, Imprimir hojas y Gestión de la recogida según lo que el usuario puede usar):
  - **Imprimir** (6.1): número de hojas (10 por defecto) y prestación o actividad del catálogo del centro (`OpcionesContexto`); descarga `encuestas-satisfaccion-AAAA-MM-DD.pdf`;
  - **Grabar** (6.2): canal; folio, que se normaliza al salir del campo; en entrevista, el recordatorio de §2.3; quién responde y contexto. Cada pregunta es un grupo de botones radio (`btn-check`) con NS/NC, que se maneja con el teclado. Resumen con Corregir y Confirmar y guardar. Tras guardar, «Encuesta guardada» y el formulario limpio con el mismo canal. El estado vive solo en el componente;
  - **Gestión** (6.3): tabla de los últimos 12 meses, detalle por profesional del mes elegido y folios pendientes, los más antiguos primero (hasta 200), con «Anular» y su motivo en un modal. El botón sale de la policy de cada folio. La UO superior elige centro y lo ve en lectura.
- **`CentrosEncuestas::gestionables()`:** sus centros y los que supervisa (con `ambito.global`, todos), filtrados por `encuestas-gestion-ver`. Entran los que tienen la opción y los que conservan folios o grabaciones.
- **Decisiones no previstas:**
  - TF-ESA-02 y 03 van en `Modules/Encuestas/tests/Feature/ActivacionTest` y no en el de Centro, para que Centro no dependa de Encuestas;
  - la entrada de menú sigue visible, hacia la gestión, para la supervisión de un centro que tuvo la opción y conserva lo registrado (TF-ESA-03).
  - Las dos van en PD-2026-12-11-01. Además, los meses se escriben sin punto («dic 2026»), como en el resto de la aplicación.
- **Tests:**
  - TF-ESA-02 y 03 (`ActivacionTest`), 20 (`GrabacionTest`), 27 (`AnonimatoTest`), 32 en las pantallas (`PermisosTest`) y la pantalla de imprimir (`ImpresionTest`).
  - Negativos comprobados: sin el middleware falla el 02 (comprueba que las rutas lo llevan, porque el `mount` también da 403); sin filtrar los centros de la gestión por opción o recogida, el 02 (la directora del CSS sin opción); sin el `authorize` del `mount` de imprimir o de grabar, el 32 (una `consulta_profesional` del centro); sin el `authorize` del servicio al guardar con la pantalla abierta, el 32; con el botón «Anular» sin `@can`, el 32.
  - Regresión del menú: `MenuYSupervisionTest`, `AgendaCentro/AccesoTest` y `SuperficieEncargoTest`, en verde; también `AutorizacionFueraDePoliciesTest`. `npm run build` y `ui:auditar` sin infracciones; se comprobó que la auditoría lee las vistas `livewire/` del módulo.

## 2026-12-11 — Encuestas de satisfacción: paso 4 (servicios de impresión, grabación, folios y gestión)

Área: Encuestas. Origen: `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`, pasos 4.2 a 4.5 (el 4.1 llegó con el paso 3). Cada método comprueba su policy del paso 5.

- **`ContextoEncuesta`** (Support): valida la prestación (catálogo efectivo del centro, `ConfiguracionEfectivaCentro::prestaciones()`) o la actividad (vigente del centro), nunca las dos. Lo usan la impresión y la grabación.
- **`ImpresionService::imprimir()`:** de 1 a 50 hojas. En una transacción crea los folios pendientes del mes; cada folio va en un punto de guardado, y si el código choca con uno existente se reintenta con otro. Después crea `ImpresionEncuesta`. Devuelve el PDF de `HojaEncuestaPdf` con la versión vigente.
- **`GrabacionService::grabar()`** con `DatosGrabacion`:
  - rechaza el autorrelleno, el folio en una entrevista y, en papel, un folio que no es válido (`FolioGenerator::normalizar`);
  - usa la versión vigente al grabar. Guarda un ítem por pregunta, con NS/NC si la pregunta no tiene valor (RN-10). No guarda los códigos que no son de la vigente. Rechaza un valor y NS/NC a la vez, fuera de 0–10 o una opción que no existe;
  - en una transacción: bloquea el folio (`lockForUpdate`), comprueba que es del centro y está pendiente y lo marca grabado. Después crea la respuesta del mes y sus ítems e incrementa `encuesta_grabaciones_diarias` con un upsert;
  - no devuelve el id. Todo se valida antes de insertar; si aun así salta una `QueryException`, se sustituye por un error sin la excepción original, para que los valores no lleguen al log.
- **`FolioService::anular()`:** pide un motivo (hasta 500 caracteres) y solo anula folios pendientes, con bloqueo de fila. Registro a mano con `AuditService::registrarEvento()` (`evento = anular_folio_encuesta`, quién y motivo).
- **`GestionRecogidaService`:** `resumenMensual()` y `porProfesional()` salen de los folios, de `encuesta_impresiones` y de `encuesta_grabaciones_diarias`; nunca leen las respuestas. Pendientes y anulados cuentan en el mes de impresión; los grabados, en el de grabación.
- **Desviaciones de la instrucción:**
  - `imprimir()` recibe los ids de la prestación y la actividad, como `DatosGrabacion`, y devuelve el contenido del PDF (string);
  - los dos métodos de `GestionRecogidaService` reciben además el usuario, para comprobar la policy;
  - `DatosGrabacion` marca NS/NC aparte (`nsnc`), para poder rechazar un valor y NS/NC a la vez (TF-ESA-18).
- **El cambio del folio a grabado** se hace con el constructor de consultas, sin eventos de modelo. Así no deja rastro aunque algún día el modelo tuviera auditoría.
- **Tests:**
  - TF-ESA-09 a 11 (`ImpresionTest`), 13 a 19 y 21 (`GrabacionTest`), 22 y 23 (`GestionRecogidaTest`), 25 con el servicio y 26 (`AnonimatoTest`), y 32 en los servicios (`PermisosTest`).
  - TF-ESA-16: las dos transacciones simultáneas no se pueden reproducir en un test con `RefreshDatabase`. Se comprueba que la lectura del folio lleva `FOR UPDATE` y que la segunda grabación se rechaza.
  - TF-ESA-26 graba con sesión iniciada, porque el observer de auditoría no actúa sin usuario autenticado.
  - Negativos comprobados, quitando en cada caso la protección: sin `authorize` falla el 32; sin `lockForUpdate`, el 16; sin comprobar el centro del folio, el 17; sin rechazar valor más NS/NC o el rango, el 18; sin rechazar el autorrelleno, el 19; sin el catálogo, el 11; sin exigir que el folio esté pendiente, el 23; con `Auditable` en la respuesta o en el ítem, o con el folio auditado y actualizado por el modelo, el 26. `Versionable` en la respuesta no cambia nada: solo guarda versiones al actualizar, y una respuesta no se actualiza.
  - Pendiente para el paso 6: TF-ESA-02, 03, 20 y 27, y TF-ESA-32 en las acciones Livewire.

## 2026-12-11 — Encuestas de satisfacción: paso 5 (permisos y policies)

Área: Encuestas y permisos. Origen: `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`, paso 5, con DS-2026-12-10-01. Va antes que el paso 4 porque cada servicio comprueba su policy.

- **Permisos nuevos** (`PermisosSeeder`, `RolesSeeder` y migración `2026_12_11_100001_permisos_encuestas`, que los da en la BD ya sembrada con el despliegue):
  - `encuestas.grabar` (imprimir y grabar) para `supervision`, `intervencion`, `tramitacion` y `consulta_basica`;
  - `encuestas.gestionar_recogida` para `supervision` y `adm_sistema`. adm_sistema no imprime ni graba.
- **`EncuestaFolioPolicy`:**
  - `imprimir` y `grabar` (sobre un `Centro`): `encuestas.grabar`, el centro es el centro activo del usuario, el usuario está adscrito directamente y el tipo del centro tiene la opción activa (RN-04). La supervisión de UO superior no imprime ni graba;
  - `anular`: `encuestas.gestionar_recogida` y, o supervisión del centro del folio con adscripción directa, o `ambito.global`.
- **`GestionRecogidaPolicy::ver`** (Gate `encuestas-gestion-ver`, porque no hay modelo): `encuestas.gestionar_recogida` con el centro en su ámbito de supervisión (`supervisa()`: su centro y, desde una UO superior, los descendientes) o `ambito.global`. No depende de la opción del tipo (TF-ESA-03).
- **Decisión no prevista:** el Gate se llama `encuestas-gestion-ver` y no como el permiso: Spatie resuelve antes un permiso con el mismo nombre que una ability.
- **Tests:** escenario `EncuestasTestSetup`, sobre el de Tipo de Centro. Añade `$directoraVallecas`, `$psicologaVallecas` (solo de Vallecas: la `$psicologa` del escenario también está en Usera), `$auxVallecas`, `$tramitadorVallecas`, `$directoraUsera`, `$tsNorte` y los dos talleres. TF-ESA-32, en las policies, en `PermisosTest`. Las comprobaciones en servicios y Livewire llegan con los pasos 4 y 6.
  - Negativos comprobados: el test falla al quitar la adscripción y el centro activo, la opción del tipo, la adscripción para anular o el ámbito de la gestión.
  - Regresión: `VersionesTest` y `ActivacionTest`, en verde.

## 2026-12-10 — Encuestas de satisfacción: paso 3 (versiones en Filament), con `VersionService` (4.1) y la hoja impresa (4.2)

Área: Encuestas y Filament. Origen: `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`, paso 3 y lo que necesita de los pasos 4.1 y 4.2. Va en un solo commit porque TF-ESA-05 a 08 prueban a la vez el servicio y el recurso.

- **`EncuestaVersionPolicy`:** diseña quien tiene `configuracion.acceder` (adm_sistema), el mismo permiso de los demás catálogos del backoffice, así que no hay permiso nuevo. `update`, `publicar` y `delete` solo valen sobre borradores.
- **`VersionService`:**
  - `crearBorrador()`, en blanco o copiando otra versión;
  - `guardar()`: notas y preguntas, que se sustituyen en el orden recibido;
  - `publicar()`: en una transacción, la vigente pasa a retirada; queda registrado con `AuditService::registrarEvento()` (`contexto.evento = publicar_encuesta`, con los códigos que rompen la serie);
  - `borrarBorrador()`;
  - `cambiosRespectoVigente()` y `avisos()`.
  - Valida que el código sea snake_case y no se repita, que el tipo sea válido, que haya texto y que una pregunta de opción única tenga opciones con valor snake_case y sin repetir. Una versión publicada o retirada da `DomainException` (RN-02).
- **`HojaEncuestaPdf` y la vista `encuestas::pdf.hoja`** (dompdf; `views/pdf` está fuera de `ui:auditar`): una página A4 por folio con letra de 12 pt, casillas de 0 a 10 y NS/NC, quién responde y el folio al pie. Sin QR ni enlaces. `muestra()` usa el folio `MUES-TRA0-0`. Comprobado a ojo que la v1 cabe en una página.
- **`EncuestaVersionResource`** (grupo «Catálogos»):
  - listado con número, estado, nº de preguntas y fecha de publicación; «Nuevo borrador en blanco» y «Copiar como borrador»;
  - edición solo de borradores: repeater ordenable de preguntas, con opciones si el tipo es opción única, guardado por el servicio y no por relación;
  - «Publicar», con confirmación y los avisos de ruptura de serie (avisan, no bloquean); «Borrar borrador»; «Previsualizar hoja»;
  - las versiones publicadas y retiradas se abren en la vista, en lectura;
  - no hay recurso de respuestas.
- **Decisión no prevista:** `VersionService::guardar()` sustituye todas las preguntas del borrador. Mientras es borrador no hay nada que conservar: nadie graba con él.
- **Tests:** TF-ESA-05 a 08 y «previsualizar la hoja», en `VersionesTest`.
  - Negativos comprobados: sin el control de códigos repetidos falla el 07; con la policy y el servicio permitiendo editar una publicada falla el 06; el 05 comprueba el índice de la BD.
  - Filament no pinta el modal en el HTML del test, así que el aviso del 08 se lee de la descripción de la acción.
  - `AnonimatoTest`, en verde; `ui:auditar`, sin infracciones.

## 2026-12-10 — Encuestas: despliegue del paso 2 sin `view:cache` roto

Área: Encuestas. El despliegue de `ef0d655d` (run 48666584923) aplicó las dos migraciones, pero `php artisan view:cache` falló porque `EncuestasServiceProvider` registraba `resources/views`, un directorio vacío que git no versiona. El guion se cortó ahí y la aplicación volvió a estar disponible gracias al `trap`. Se retira `loadViewsFrom` hasta que el módulo tenga vistas (paso 4). En local, `view:cache` pasa.

## 2026-12-10 — Encuestas de satisfacción: paso 2 (módulo `Encuestas`, modelo de datos)

Área: Encuestas (módulo nuevo). Origen: `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`, paso 2.

- **Módulo `Modules/Encuestas`:** `EncuestasServiceProvider` (en `bootstrap/providers.php`), `module.json`, autoload en `composer.json`, `modules_statuses.json` y directorio de tests en `phpunit.xml`.
- **Migración `2026_12_10_300001`** con las siete tablas del paso 2.1:
  - checks de estado, tipo, canal, quién responde, contexto (prestación o actividad, no las dos), código snake_case, escala de 0 a 10, «exactamente un valor» en los ítems y periodos en el día 1;
  - índice único parcial con una sola versión `publicada`.
- **Modelos y enums** del paso 2.2. Respuestas e ítems usan el trait `SoloInsercion`: UUID v4 con `Str::uuid()` (el `HasUuids` de Laravel genera v7, que es ordenable), sin timestamps, y `LogicException` al modificar o borrar.
- **`FolioGenerator`:** 8 caracteres Crockford a partir de `random_bytes(5)`, control módulo 37, `formatear()` (`XXXX-XXXX-X`) y `normalizar()`, que devuelve null si el folio no es válido.
- **Versión 1:** `EncuestaVersionInicialSeeder`, con el cuestionario literal de §3.2. No hace nada si ya existe alguna versión. Lo llaman la migración `2026_12_10_300002` (llega a staging y producción con el despliegue) y `DatosInicialesSeeder`.
- **Decisiones de implementación no previstas en la instrucción:**
  - **Trigger de solo inserción** en `encuesta_respuestas` y `encuesta_respuesta_items`, como en `cita_eventos`, para que RN-12 se cumpla también por debajo del modelo.
  - **Auditoría:** el trait `Auditable` es para datos de ciudadanos. `EncuestaVersion` y `EncuestaPregunta` llevan `Versionable`, como los demás catálogos (p. ej. `Prestacion`). La publicación y la anulación se registrarán con `AuditService::registrarEvento()` en los servicios del paso 4.
  - `ImpresionEncuesta` y `GrabacionDiaria` ya son registros de actividad, así que no llevan ni auditoría ni versiones. `EncuestaFolio` tampoco, como pide la instrucción.
  - `encuesta_versiones.creada_por_id` es nullable, porque la versión 1 la crea el sistema.
- **Tests** (`Modules/Encuestas/tests/Feature`):
  - TF-ESA-04 (`VersionesTest`), TF-ESA-12 (`ImpresionTest`, la parte del código y de las columnas del folio) y TF-ESA-24, 25 y 28 (`AnonimatoTest`).
  - Negativos comprobados: UUID v7 en lugar de v4 hace fallar el 25; quitar las excepciones del modelo o el trigger hace fallar el 28.
  - En el 25 las respuestas se crean con el modelo; en el paso 4 se repetirá con `GrabacionService`.
  - Regresión: `SeedersProduccionTest`, `CentroMinimoFuncionalTest`, `DatosInicialesSeederTest` y `ActivacionTest` (la fecha de prueba se fija después de montar el escenario), en verde.

## 2026-12-10 — Encuestas de satisfacción: pasos 0 y 1 (verificación y opción en el tipo de centro)

Área: Centro (Tipo de Centro). Origen: `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`, pasos 0 y 1, con el diseño v1 del 10 dic (`71918b35`).

- **Paso 0 (verificación, sin código):**
  - Suite nocturna del 10 dic en verde (run 48590119217): no hay fallos previos. Las suites de módulo del paso 0.1 no se lanzan en local (CLAUDE.md, Tests).
  - Auditoría y `versiones` se activan modelo a modelo (traits `Auditable` y `Versionable`); no hay observer global. Excluir un modelo = no ponerle el trait.
  - Ningún middleware ni listener registra cuerpos de petición ni atributos. Riesgo: una `QueryException` deja en `laravel.log` el SQL con sus valores; la grabación tendrá que validar antes y no dejar subir esa excepción tal cual.
  - No existe módulo `Analitica` ni exportación: el paso 7 y el grupo G salen de la tarea (D1).
- **Decisiones del desarrollador (DS-2026-12-10-01):** prefijo TF-ESA (TF-ENC lo usa el encargo profesional); sin exportación por ahora (pendiente el datalake); permisos `encuestas.grabar` también para `tramitacion`; `adm_sistema` diseña la encuesta y no imprime ni graba. Propuestas PD-2026-12-10-09 a 11.
- **Paso 1:**
  - Migración `2026_12_10_200001`: `tipos_centro.usa_encuestas_satisfaccion` (booleano, `false` en todos los tipos).
  - `TipoCentro` (cast y fillable), `ConfiguracionEfectivaCentro::usaEncuestasSatisfaccion()` y `Centro::usaEncuestasSatisfaccion()`, que delega en él como `tieneComunitaria()`.
  - Propiedad «solo tipo»: en `CentroService::PROPIEDADES_DEL_TIPO` (el centro no la fija), `Toggle` en la sección nueva «Encuestas de satisfacción» de `TipoCentroResource` y en lectura en `CentroResource`.
  - **Desviación:** el middleware `encuestas.activas` del paso 1.4 se hace con el módulo, cuando haya rutas que proteger (TF-ESA-02 y 03).
- **Tests:** TF-ESA-01 (`Modules/Centro/tests/Feature/Encuestas/ActivacionTest`), con el negativo comprobado (sin la propiedad en `PROPIEDADES_DEL_TIPO`, el centro la cambia). Regresión: `InterfazTipoCentroTest`, `ConfiguracionEfectivaTest` y `CentroTipoTest`, en verde.

## 2026-12-10 — laravel/framework 12.77.0, Guzzle 7.18.0 y CommonMark 2.10.11 (dependencias)

El hook de seguridad bloqueó el commit del paso 1 de las encuestas por avisos nuevos en tres paquetes:
- `laravel/framework` 12.75.0: GHSA-4829-mfp9-g3rr, GHSA-mgcq-m6gm-6rf9, GHSA-95r9-r7qm-3h5q, GHSA-584h-q53v-xhgf, GHSA-ghf7-h74p-xxrm y GHSA-fm9p-5jp3-v552.
- `guzzlehttp/guzzle` 7.16.1: cinco avisos, bajos y medios.
- `league/commonmark` 2.10.7: tres avisos, bajos y medios.

- `composer update laravel/framework guzzlehttp/guzzle guzzlehttp/psr7 guzzlehttp/promises league/commonmark`. Solo cambian esos cinco paquetes en `composer.lock`; `composer audit` queda sin avisos.
- Como en `e9776382`, se descartó `--with-dependencies`, que subía `symfony/clock`, `css-selector` y `translation` a la 8 (versión mayor).

## 2026-12-10 — Padrón: cierre (documentación como PD, suite completa y BACKLOG)

Área: Ciudadanía. Origen: `docs/instrucciones-cli/2026-12-padron-conectores.md`, cierre. CI del cambio de despliegue (`ab2f6c8b`): calidad 48541317842, Security 48541317973 y CI/CD 48541319257, en verde. El despliegue registró «Application is now in maintenance mode» y «Application is now live».

- **Suite completa** lanzada a mano (`gh workflow run nightly-tests.yml`, run 48542124242, sobre `ab2f6c8b`): 2451 tests en verde, con 4 omitidos y 11 incompletos que no son del Padrón. Las suites de Ciudadanía no se lanzaron en local (acuerdo del paso 0).
- **Criterios de finalización:**
  - TF-PAD-01 a 30 en verde con los negativos comprobados, más TF-PAD-31 y 32 de las decisiones D1 y D2.
  - Ningún código fuera de `PadronService` llama a un conector (comprobado con grep; no quedan restos de `FuenteIdentidadInterface`).
  - De un conviviente no confirmado no queda nada: los propuestos viajan cifrados en el componente y el log `padron` solo guarda el número de convivientes y el hash del documento.
- **Documentación, como propuestas** (`docs/` es fuente protegida):
  - PD-2026-12-10-04: `modulo-integraciones.md` §1, §2 y §6. No existen `config/integraciones.php` ni el módulo `Integraciones`; el patrón real es servicio genérico más clave de configuración.
  - PD-2026-12-10-05: §4.1, el Padrón de Madrid es SOAP, con estados, seguridad y simulado.
  - PD-2026-12-10-06: §4.1 bis «Cómo añadir el conector de otro municipio».
  - PD-2026-12-10-07: `modulo-ciudadania.md` §7.3, flujo del alta con convivientes.
  - PD-2026-12-10-08: fila de `CLAUDE.md`, tabla de estado de la instrucción y `codigo-phpdoc.md`, desfasado desde junio.
- **BACKLOG:**
  - 2.3 «Probar en staging: Padrón mock y convivientes».
  - 3.1 «Alta de un conviviente nuevo sin salir del alta»: hoy el enlace del panel abre otra alta.
  - Ya estaba la 2.2 «Padrón Madrid: confirmar con IAM».
- **Calidad:** PHPStan sin entradas nuevas en el baseline; «Calidad de código» en verde en todos los commits del Padrón.

## 2026-12-10 — Despliegue: sin despliegue para cambios de documentación y staging en mantenimiento mientras despliega

Área: CI/CD (`.github/workflows/ci.yml`). Origen: el desarrollador vio una pantalla en negro al inscribir a una persona en una actividad en staging; al segundo intento funcionó.

- **Diagnóstico:**
  - En la auditoría, el primer intento cae entre las 11:49:38 y las 11:50:13 UTC sin dejar nada (falló dentro de la transacción) y la inscripción buena es de las 11:50:13.
  - En esa franja se estaba desplegando `9a18535f`, que solo cambiaba un fichero de `docs/instrucciones-cli/`: el despliegue fue de 11:47:48 a 11:50:19. Antes se había desplegado `99369148`, que solo tocaba `BACKLOG.md`.
  - El guion de despliegue no ponía la aplicación en mantenimiento: borra la caché de arranque, reinstala dependencias, recompila assets y vistas y reinicia PHP-FPM. Una petición Livewire que llega en ese momento falla, y Livewire enseña la respuesta en su modal sobre fondo oscuro.
  - Sin los logs del servidor no queda confirmado del todo (BACKLOG).
- **`paths-ignore`** en el `push` del workflow: `docs/**` y `**.md`. Un commit que solo cambia documentación ya no ejecuta el job de pruebas ni el despliegue. Calidad de código y Security siguen ejecutándose.
- **Mantenimiento durante el despliegue:**
  - `php artisan down --render="errors::503" --retry=30` al empezar. Con `--render`, el 503 propio se genera en ese momento y se sirve sin arrancar la aplicación, porque `errors.marco` carga CSS con `@vite` y el manifiesto puede faltar mientras se recompila.
  - `trap 'php artisan up' EXIT`: la aplicación vuelve a estar disponible aunque el despliegue falle.
  - Quien llegue en mitad del despliegue ve «VIDA 360 no está disponible en este momento…» en lugar de un error. La cola no procesa trabajos mientras dura el mantenimiento.

## 2026-12-10 — Padrón simulado en staging y guion de pruebas (padrón, paso 7)

Área: Ciudadanía (configuración). Origen: `docs/instrucciones-cli/2026-12-padron-conectores.md`, paso 7. CI de D1 y D2 (`dfd15924`): calidad 48534999135, Security 48534999086 y CI/CD 48534999111, en verde.

- **Migración `2026_12_10_100001_activa_padron_mock_fuera_de_produccion`:** crea `padron.conector = mock` en `organizacion_configuracion`, con el mismo patrón que la activación del callejero. Nunca en `production` (PAD-4; `PadronService` además lo ignora allí) ni en `testing`, y no pisa un conector ya configurado. El `down` solo la retira si sigue en `mock`.
  - Se hace con una migración, y no escribiendo la clave desde local, porque la base de datos es la misma que la de staging: la aplica el despliegue (`migrate --force`, y `optimize:clear` vacía la caché de configuración).
  - Comprobado, solo leyendo, que la clave no existía. Staging no corre con `APP_ENV=production`, porque allí funcionan los mundos demo, que se niegan en producción.
- **Guion de staging:** la sección «Padrón» (tabla de documentos fijos y los tres recorridos de la instrucción, con `consulta_basica` y el botón manual) va como PD-2026-12-10-03, porque el guion no está en el repositorio y `docs/` es fuente protegida.
- **Decisión del desarrollador (10 dic):** verificar la residencia de un conviviente también es para `consulta_basica` y `tramitacion`. Ya funcionaba así desde D1 (el modal de gestión es el mismo). A estos roles solo se les ocultan la Historia Social y los planes.

## 2026-12-10 — Unidad de convivencia desde la ficha y alta manual en el alta (padrón, decisiones D1 y D2)

Área: Ciudadanía y `CiudadanoPolicy`. Origen: respuestas del desarrollador del 10 dic a las dos preguntas del paso 4. CI del paso 6 (`c9ca5683`): calidad 48531054638, Security 48531054730 y CI/CD 48531054661, en verde.

- **D1: `consulta_basica` y `tramitacion` gestionan la unidad de convivencia desde la ficha**, como las relaciones, y ven la lista de convivientes del Padrón en el alta y en la ficha.
  - **`CiudadanoPolicy::gestionarConvivencia()`** (commit propio, antes): la misma regla que `editarRelaciones`, es decir, el permiso `ciudadano.editar_relaciones`, sin Historia Social o dentro del ámbito, y RN-17. No hay permiso nuevo ni cambio de roles; ese permiso solo lo tienen `intervencion`, `tramitacion` y `consulta_basica`.
  - **`UnidadConvivenciaPanel`:** gestiona en la superficie `ficha` con `gestionarConvivencia` y en `historia` con `update`, como antes; el `plan` sigue siendo de solo lectura. En las dos hace falta RN-15. La tarjeta de la ficha lleva «Gestionar UC» (también sin unidad, para crearla) y comparte el modal de la Historia Social, con el botón del Padrón.
  - **`ConvivientesPadronService::puedeGestionar()`:** `create` + `gestionarConvivencia` + RN-15; antes, `update`.
- **D2: en el alta también se añade a mano a quien no figura en el Padrón.**
  - «Añadir conviviente que no figura en el Padrón» sale ahora en la lista también en el alta; se retira la propiedad `contexto`, que ya no se usaba.
  - La fase «Convivientes» del alta incluye el panel de unidad de convivencia (superficie `ficha`), que abre su modal con ese aviso.
  - La lista se refresca con `uc-cambiada`, así que quien se añade a mano pasa a «Ya es conviviente».
- **Tests adaptados por la decisión:**
  - TF-CBA-06 pasa a `tf_cba_06_relaciones_y_unidad_de_convivencia_desde_la_ficha`: `consulta_basica` añade un miembro desde la ficha y `tramitacion` puede gestionar; fuera de su ámbito, no (403).
  - TF-PG-25 pasa a `tf_pg_25_ficha_y_plan_muestran_la_uc_y_solo_la_ficha_se_gestiona`: la supervisión no gestiona y el plan da 403.
  - TF-PAD-29: el negativo «sin gestión» se prueba en el plan.
- **Tests nuevos:**
  - TF-PAD-31 (`PanelPadronTest`): `consulta_basica` consulta y añade convivientes desde la ficha.
  - TF-PAD-32 (`AltaPadronTest`): en el alta, añadir a mano abre el modal del panel y se añade a una persona; además, `consulta_basica` llega a la fase «Convivientes».
  - Negativos comprobados: con `gestionarConvivencia` en `false` falla TF-PAD-31; sin el panel en el alta falla TF-PAD-32.
- **Regresión:** 86 tests en verde, en `AltaPadronTest`, `PanelPadronTest`, `ConvivientesPadronTest`, `RelacionesAltaTest`, `RelacionesYUnidadConvivenciaTest`, `FichaCiudadanoPageTest`, `AltaCiudadanoTest`, `UnidadConvivenciaTest` y `AutorizacionFueraDePoliciesTest`.
- **Documentación:** PD-2026-12-10-01 (`roles-consulta-basica-tramitacion.md` §3.1, §3.4 y §7) y PD-2026-12-10-02 (`modulo-ciudadania.md` §3.4, con la frase sobre el criterio profesional y las prestaciones para que la decida el desarrollador).
- Pint, PHPStan, `npm run build` y `ui:auditar`, sin errores.

## 2026-12-10 — Padrón: consultar convivientes desde el panel de unidad de convivencia (paso 6)

Área: Ciudadanía. Origen: `docs/instrucciones-cli/2026-12-padron-conectores.md`, paso 6. CI del paso 4 (`b8c146cd`): calidad 48529143826, Security 48529143937 y CI/CD 48529143829, en verde.

- **`UnidadConvivenciaPanel`:** botón «Consultar convivientes en el Padrón» en el modal de gestión. Sale si se cumplen cuatro condiciones:
  - el panel puede gestionar (superficie de Historia Social, RN-15 y `update`);
  - hay permiso de la lista (`create`);
  - el titular tiene un NIF o NIE vigente;
  - no es VVG (`es_vvg` ni `contexto_alta = vvg`, principio 4.1).
- **`consultarConvivientesPadron()`:** comprueba lo mismo en el servidor (403, sin llegar a `PadronService`). Si el Padrón da convivientes, abre `ConvivientesPadron` (`contexto = panel`) con los propuestos cifrados. En otro caso, enseña el mensaje del servicio: no encontrado, no disponible, etc., o «El Padrón no da convivientes para esta persona».
- **Al confirmar:** la lista se cierra y el panel recarga la unidad con «Añadida(s) N persona(s)…» y el aviso `uc-cambiada`.
- **«Añadir conviviente que no figura en el Padrón» (PAD-8):** cierra la lista y deja a la vista el buscador «Añadir miembro» del modal.
- **Tests:** nuevo `Modules/Ciudadania/tests/Feature/Padron/PanelPadronTest.php`, en verde:
  - TF-PAD-29: botón y permisos, con documento, sin documento, desde la ficha y VVG; el conector no recibe ninguna llamada;
  - TF-PAD-30: con `33333333P`, un conviviente propuesto (el protegido no) que se añade a la unidad existente con `fuente = padron`;
  - uno más: el mensaje cuando no se encuentra a la persona.

  Negativo comprobado: sin la comprobación VVG, falla TF-PAD-29. Con `ConvivientesPadronTest`, `RelacionesYUnidadConvivenciaTest` y `UnidadConvivenciaTest`: 35 tests en verde.
- Pint, PHPStan del módulo, `npm run build` y `ui:auditar`, sin errores.

## 2026-12-10 — Padrón: el alta con estados y convivientes (paso 4)

Área: Ciudadanía. Origen: `docs/instrucciones-cli/2026-12-padron-conectores.md`, paso 4. CI del paso 5 (`83419b30`): calidad 48527529511, Security 48527529567 y CI/CD 48527529647, en verde.

- **`AltaCiudadano`, consulta al Padrón:**
  - Guarda el estado (`estadoPadron`) y el mensaje del servicio. «No encontrado», «varios resultados», «no disponible» y «no configurado» enseñan su mensaje encima de la lista de excepciones; «no disponible» añade **Reintentar**. La guarda VVG del componente sigue.
  - **Titular protegido en el Padrón:** aviso «Persona con datos protegidos en el Padrón» en el formulario.
  - **Convivientes propuestos:** se guardan cifrados en una propiedad bloqueada (PAD-5) y se olvidan al confirmar u omitir.
- **Identificador:** entra con `fuente = padron` si nombre, apellidos, fecha de nacimiento y documento (normalizados) siguen siendo los que dio el Padrón; si el profesional cambia alguno, con `manual`. Siempre sin verificar.
- **Fase «Convivientes»:** va entre guardar y la confirmación, con `ConvivientesPadron` (`contexto = alta`). Solo aparece si hay alguna fila que enseñar y permiso de gestión; el indicador de pasos la muestra solo entonces. Confirmar u Omitir lleva a la confirmación.
- **Permisos (punto 4 acordado):** `create`, `update` del titular y RN-15. `consulta_basica` y `tramitacion` tienen `ciudadano.crear` y `ciudadano.editar`, así que también ven la lista en el alta, aunque en la ficha la unidad de convivencia es para ellos de solo lectura (TF-CBA-06). Queda como pregunta para el desarrollador.
- **Tests:** nuevo `Modules/Ciudadania/tests/Feature/Padron/AltaPadronTest.php` (TF-PAD-19 a 23), en verde. Negativos comprobados: si «Omitir» guardase, falla TF-PAD-23; si el identificador fuese siempre `padron` tras encontrar, falla TF-PAD-22. Regresión con `AltaCiudadanoTest`, `PadronServiceTest` y `RelacionesAltaTest`: 35 tests en verde.
- Pint, PHPStan del módulo, `npm run build` y `ui:auditar`, sin errores.

## 2026-12-10 — Padrón: lista de convivientes propuestos (paso 5)

Área: Ciudadanía. Origen: `docs/instrucciones-cli/2026-12-padron-conectores.md`, paso 5. Va antes que el paso 4 porque el alta lo usa.

- **`ConvivientesPadron`** (Livewire, `ciudadania.convivientes-padron`), reutilizable en el alta y en el panel de unidad de convivencia:
  - una fila por conviviente con casilla (desmarcada), nombre, edad, documento enmascarado (`****5544C` o «Sin documento») y «¿Qué es para [titular]?», con los tipos activos de `tipos_relacion` más «Sin relación de parentesco». El desplegable se habilita al marcar y es obligatorio, con validación en el servidor;
  - «Ya está en VIDA» y «Ya es conviviente» (marcada y deshabilitada);
  - «Confirmar convivientes» y «Omitir». Las dos avisan con `convivientes-padron-terminados`; «Omitir» no guarda nada;
  - al confirmar, el resumen «Añadidas N personas…» con enlace a cada ficha;
  - en el panel, «Añadir conviviente que no figura en el Padrón» (PAD-8) avisa con `abrir-alta-conviviente-manual` para que el panel abra su buscador (paso 6).
- **`ConvivientesPadronService`:**
  - **Los propuestos viajan cifrados** (`Crypt`) en una propiedad bloqueada del componente: ni base de datos, ni sesión (que va en base de datos), ni log, ni el documento en claro en la página (PAD-5).
  - **Quién ya está en VIDA:** por el hash del documento; sin documento, con `MotorMatching` a partir de 0,85 y además el mismo nombre, para no tomar a un hermano gemelo por el conviviente.
  - **Fuera de la lista:** los convivientes protegidos del Padrón y las personas de VIDA que el usuario no puede ver (`PresentacionPersona::visible`), que tampoco cuentan.
  - **Al confirmar,** en una transacción, recalcula las filas en el servidor y rechaza un índice oculto o una relación que no está en las opciones. Usa la unidad vigente o la crea. Da de alta a quien no está en VIDA con los datos del Padrón, el domicilio del titular y su identificador (`fuente = padron`, sin verificar). Lo añade a la unidad con `fuente = padron` y `verificado = false` (PAD-7) y crea la relación, salvo «Sin relación de parentesco». Una relación vigente del mismo tipo no se duplica.
  - **Permisos:** `CiudadanoPolicy::create`, `update` del titular y RN-15. Sin ellos, la lista no aparece.
- **`UnidadConvivenciaService::anadirMiembro()`:** nuevo parámetro `fuente` (por defecto `manual`).
- **Fallo encontrado por TF-PAD-24:** la primera versión copiaba el domicilio del titular con `getAttributes()`, que da los valores cifrados, y `create()` los volvía a cifrar. Ahora copia con `only()`.
- **Tests:** nuevo `Modules/Ciudadania/tests/Feature/Padron/ConvivientesPadronTest.php` (TF-PAD-24 a 28), en verde. Negativos comprobados: sin el filtro de protegidos falla TF-PAD-28; sin la validación de la relación en el componente y en el servicio falla TF-PAD-25. Con `RelacionesYUnidadConvivenciaTest`: 18 tests en verde.
- Pint, PHPStan del módulo, `npm run build` y `ui:auditar`, sin errores.

## 2026-12-10 — Padrón: conector ePob/Conecta de Madrid (paso 3)

Área: Ciudadanía. Origen: `docs/instrucciones-cli/2026-12-padron-conectores.md`, paso 3, y el manual «ePob - Conecta WS v5.1», subido por el desarrollador a `docs/referencia/`.

- **`EpobConectaPadronConector`** (`epob_conecta`, registrado en `PadronService`):
  - `login` y después `doOperationTAO` con `getFamiliaHabitanteByDNI`, `NIVEL 2`, `PDF 0` e `INCLUYEBAJA 0`;
  - token SSO en caché `ttl_token` minutos;
  - SOAP con `Http` y el XML a mano, sin dependencias nuevas;
  - sin endpoint, credenciales u `OIDPARINS` responde `no_configurado`, y también con un tipo de documento sin `TIPODOC`, con su propio mensaje.
- **`PeticionEpob`:** los dos mensajes. El `taoServiceRequest` va en CDATA y el `PoblacionServices` escapado en `data`. `idNumber()`: el DNI sin letra y con ceros a la izquierda hasta 9 cifras; el NIE, sin la letra de control (provisional).
- **`LectorRespuestaEpob`:** lee las tres capas: el sobre, el `taoServiceResponse` y el `data`.
  - Por nombre local, porque el manual mezcla espacios de nombres y no documenta el de `ERROR`.
  - Errores: `0037` → `no_encontrado`; `0003` → `varios_resultados`; `0036` → `encontrado` sin convivientes, con el mensaje de inscripción colectiva; los demás → `no_disponible`.
  - El titular repetido en `DATOSFAMILIARES` se descarta por NIA.
  - Campos de §6.15: nombre propio con las partículas en minúscula, fecha `Y-m-d`, sexo `1`/`6` → `M`/`F`, `ADDRESS` + `ZIPCODE`, `HABPROTEGIDO`.
  - XML cargado con `LIBXML_NONET`.
- **Decisiones de implementación:**
  - **Reintento:** el manual no dice cómo se reconoce una sesión caducada. Cualquier fallo de integración (SOAP Fault, `resultCode` distinto de OK, XML ilegible) se reintenta una vez con un login nuevo. El tiempo agotado no se reintenta. El `resultMessage` y el `faultstring` van solo al log `padron`.
  - **DNI en 8 cifras:** `004245544` + `C` → `04245544C`. La instrucción decía «quitando ceros a la izquierda», pero VIDA guarda y busca los documentos por hash de su forma canónica, sin rellenar ni recortar ceros, y en la tarjeta el DNI tiene 8 cifras. Quitar todos los ceros (`4245544C`) impediría encontrar a la persona en el paso 5. Pendiente de confirmar por el desarrollador.
  - **`PadronService::normalizarDocumento()`** usa ya `NormalizadorCiudadano::documentoCanonico()`, el normalizador único de documentos, en lugar de una copia que no quitaba las barras.
- **Fixtures** en `Modules/Ciudadania/tests/Fixtures/Padron/EpobConecta/`:
  - del manual: login (§3.2.1.3), familia de nivel 1 y 2 (§11) y habitante con `MOTIVOBAJA`;
  - construidas con el mismo envoltorio: familia con tres convivientes (uno protegido, una menor sin documento, partículas y tildes), `0037`, `0003`, `0036`, `0001`, `resultCode` KO con traza Java, HTML de un 502 y SOAP Fault de token caducado.
- **Configuración:** `config/padron.php` → `epob_conecta` (variables `PADRON_EPOB_*`).
- **Tests:** nuevo `Modules/Ciudadania/tests/Unit/Padron/EpobConectaPadronConectorTest.php` (TF-PAD-11 a 18), en verde. Con `PadronServiceTest` y `MockPadronConectorTest`: 18 tests en verde.
- **BACKLOG 2.2:** «Padrón Madrid: confirmar con IAM», con los seis puntos de la instrucción más cómo se reconoce la sesión caducada y el espacio de nombres de `ERROR`.
- Pint y PHPStan del módulo, sin errores. «Calidad de código» (run `48523696468`) y despliegue (`48523696298`), en verde.
- **Gitleaks:** el workflow Security falló en `c7a6432f` porque el test tenía como constante el token SSO de ejemplo del manual (`generic-api-key`). No es un secreto, pero el detector no se silencia: el test lo lee de la fixture `login.xml` (commit `fix(ciudadania)` siguiente).

## 2026-12-10 — Retirada de `predis/predis` (dependencias)

Área: dependencias PHP.

- **Retirado `predis/predis`** (v3.5.1). Packagist publicó tres avisos: uno crítico, de inyección de comandos en conexiones de clúster o replicación (≤ 3.6.0); uno medio, de expresión regular cuadrática en `MONITOR` (≤ 3.7.0); y otro medio, de transacciones de clúster, que afecta a toda la 3.x y no tiene versión corregida. Composer no dejaba actualizar y el hook de seguridad bloqueaba los commits.
- VIDA no lo usa: caché, colas y sesiones van por base de datos, el cliente de Redis configurado es `phpredis` y ningún código usa Redis. Venía del esqueleto de `laravel/laravel`. `php artisan about` muestra los mismos drivers y `composer audit` no da avisos.
- Si algún día se usa Redis, con la extensión `phpredis` (que ya es el cliente por defecto) no hace falta `predis`.

## 2026-12-10 — Padrón: mock determinista (paso 2)

Área: Ciudadanía. Origen: `docs/instrucciones-cli/2026-12-padron-conectores.md`, paso 2.

- **`config/padron.php`** (nuevo): `mock.porcentaje_encontrado` (80, `PADRON_MOCK_PORCENTAJE_ENCONTRADO`) y `mock.documentos_fijos`, los ocho de la tabla de la instrucción con titular y convivientes fijos e inventados:
  - `11111111H`: cónyuge, un hijo de 17 años y una hija menor sin documento;
  - `33333333P`: la madre y un conviviente protegido;
  - `X1111111G`: un conviviente con NIE.
  Documentos de patrón repetido y letras de control válidas.
- **`MockPadronConector`:** los fijos mandan. Para el resto, `sha256` del documento: los 8 primeros caracteres deciden si se encuentra y otros 4, cuántos convivientes hay (0, 1, 2, 3 o 4, con probabilidad 40, 20, 20, 12 y 8 %). El titular lleva el documento consultado tal cual.
- **`HabitantesInventados`:** titular de 18 a 90 años, domicilio inventado de Madrid (vía, número, piso, puerta y CP 280xx). La pareja va primero y los demás son hijos que llevan el primer apellido del titular, con 0 a 30 años y al menos 17 menos que el titular. Los menores de 14 van sin documento; los demás, con un DNI de letra válida sacado del hash.
- **Decisiones de implementación:**
  - **No se siembra Faker.** Faker 1.24 siembra con `mt_srand()`, que es global, y eso alteraría la secuencia de `fake()` (TF-PAD-10). El mock usa un `\Random\Randomizer` con su propio `Mt19937`, sembrado con el hash, y toma los nombres y apellidos de las listas `es_ES` de Faker (`NombresEsEs`).
  - **Edades contadas desde una fecha fija** (1 ene 2026): con `now()`, el mismo documento daría otra persona cada día.
- **Tests:** nuevo `Modules/Ciudadania/tests/Unit/Padron/MockPadronConectorTest.php` (TF-PAD-06 a 10), en verde. TF-PAD-07 compara también con otro proceso PHP. Negativo de TF-PAD-10 comprobado: con `mt_srand()` en el generador, falla. `phpunit.xml`: la suite `Unit` incluye `Modules/Ciudadania/tests/Unit`. Con `AltaCiudadanoTest` y `PadronServiceTest`: 33 tests en verde.
- Pint y PHPStan del módulo, sin errores.

## 2026-12-10 — Padrón: consulta genérica por conectores (paso 1)

Área: Ciudadanía. Origen: `docs/instrucciones-cli/2026-12-padron-conectores.md`, pasos 0 y 1.

- **Paso 0 (verificación):** `FuenteIdentidadInterface` solo la usaban el alta, el provider del módulo y tres tests del alta. No existen `config/integraciones.php`, un registro de llamadas externas ni las excepciones `IntegracionNoDisponibleException`/`RespuestaInvalidaException`, ni código de Ciudadano360. `tipo_relacion` guarda lo que el relacionado es para el titular. Decisiones PAD-1 a PAD-8 anotadas en SESSION. Los cuatro puntos que chocaban con las reglas del proyecto, aceptados por el desarrollador: documentación y guion como `PD`, suites por la nocturna, y permisos de los convivientes en el alta (`create`, `update` del titular y RN-15).
- **Nuevo:** `EstadoConsultaPadron` (enum), DTOs `HabitantePadron` y `ResultadoPadron`, contrato `PadronConectorInterface` y `PadronService`. El servicio:
  - rechaza con `LogicException` a una persona VVG (`es_vvg` o `contexto_alta = vvg`) antes de elegir conector y sin registrar nada (PAD-2);
  - normaliza el documento (mayúsculas, sin espacios, guiones ni puntos);
  - elige el conector con `padron.conector`, como el geocodificador. Sin la clave, solo los tests usan el mock. En producción el mock nunca se usa y queda un aviso (PAD-4);
  - deja en el canal de log nuevo `padron` (diario, 90 días) el conector, la operación, el estado, el número de convivientes, los milisegundos y el hash del documento, sin nombres ni el documento en claro;
  - convierte en `no_disponible` una excepción del conector, aunque el contrato no la permite.
- **`MockPadronConector`:** por ahora responde «no encontrado», como el mock anterior. El paso 2 lo hace determinista.
- **Retirados** `FuenteIdentidadInterface` y `MockFuenteIdentidad`, y su enlace en `CiudadaniaServiceProvider`. `AltaCiudadano::consultarPadron()` usa `PadronService`, y se mantiene su guarda VVG.
- **Tests:** nuevo `Modules/Ciudadania/tests/Feature/Padron/PadronServiceTest.php` (TF-PAD-01 a 05). Adaptados los tres de `AltaCiudadanoTest` que sustituían la interfaz (TF-LW-ALT-07, 08 y 11) al trait nuevo `tests/Concerns/ConectorPadronFalso` (conector espía y log `padron` en fichero). 28 tests en verde. Negativos comprobados: sin la guarda VVG, sin el bloqueo del mock en producción y con el documento en claro en el log, fallan TF-PAD-01, 03 y 05.
- Pint y PHPStan del módulo, sin errores.

## 2026-12-10 — Carbon 3.15.2 (dependencias)

Área: dependencias PHP.

- `nesbot/carbon` 3.15.1 → 3.15.2, que corrige CVE-2026-141398 (`isoFormat()` y `translatedFormat()`, tiempo cuadrático) y CVE-2026-140253 (`CarbonInterval::fromString()`, tiempo cuadrático). Los dos avisos se publicaron el 10 dic y el hook de seguridad bloqueaba los commits.
- Solo Carbon: `composer update nesbot/carbon` sin `--with-dependencies`, porque con ese flag subían paquetes de Symfony a la 8, que es la entrada 1.4 del BACKLOG. `composer audit`, sin avisos.

## 2026-12-10 — Orden del BACKLOG (cierre de la 1.0, fase 5)

Área: BACKLOG. Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 5.

- **Retirado lo hecho:** los «Hecho el…» de los bloques A, B, F y G y la entrada de la limpieza de comentarios. Sus dudas abiertas siguen en `decisiones-sesion.md`.
- **Corregido:**
  - «H. ENS»: aplazado mientras VIDA esté en desarrollo (B21).
  - «I. Entornos»: la BD compartida por decisión (B22), manteniendo las precauciones.
  - «A. Correo»: sustituido por el módulo `Comunicaciones`; queda solo lo manual (SMTP de IAM y política de contraseñas).
- **Recolocado:**
  - Symfony 8, a 1.4.
  - De la intervención comunitaria, la prueba en staging va a 2.3 y el resto a 3.1, en un apartado propio.
  - Las prescripciones de `aux1.ciam`, a 3.1 Demo.
  - Lo que quedaba de la autorización en policies, a 3.1 Deuda técnica.
  - Lo de después de la 1.0 de firma y custodia, a 3.1 Documentos.
  - Los objetivos generales del seeder, a 3.1 Prestaciones.
  - ENS, entornos y el proveedor de la clave maestra, a 2.2.
  - El DNI de los profesionales y la clave en fichero de staging, a 1.2.
  - En 2.1 quedan solo A (correo y contraseñas, lo manual) y B (autoaprobación de roles por un supervisor que es `adm_usuarios`).
- **Añadido:**
  - en 3.2, «Notificaciones formales (Ley 39/2015)» y, en «Comunicaciones con el ciudadano», las preferencias y el consentimiento (P9e) y los adaptadores reales de SMS y WhatsApp;
  - en 1.2, subir el guion y los resultados de staging al repositorio y nombrar un segundo `adm_sistema`.
- **Limpieza:** la lista duplicada de «Repetir» de 2.3.
- **Criterio propio:** las entradas de agenda de 1.3 (ajuste del cuadrante, retirar columnas y tablas) se quedan: son cambios pequeños, no decisiones aplazadas.

## 2026-12-10 — Avisos, no notificaciones, y propuesta de documentación del módulo (cierre de la 1.0, fase 4, pasos 9 y 10)

Área: Comunicaciones. Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 4, pasos 9 (P9f) y 10.

- **Revisión P9f:** ningún texto visible del módulo, de los correos, de la bandeja de pruebas ni de las pantallas de contraseña dice «notificación». Los resultados de la búsqueda son nombres internos de Laravel (`Notification`, `$notificacion`) y comentarios que explican la distinción; no se cambian (P9f).
- **Test:** nuevo `Modules/Comunicaciones/tests/Feature/SinNotificacionesTest.php` (TF-CIE-40), en verde. Comprueba las vistas y traducciones del módulo, el correo renderizado de los avisos de contraseña y la página de la bandeja de pruebas. Negativo comprobado: con «notificación» en la plantilla del correo, falla.
- **Propuestas:** `PD-2026-12-10-01` (documento nuevo `docs/modulo-comunicaciones.md`: qué hace, avisos frente a notificaciones, variables, cómo probarlo y qué no hace todavía) y `PD-2026-12-10-02` y `03` (runbook: variables de §2 y comprobación con `comunicaciones:probar` en la lista de salida).
- PHPStan de lo tocado, sin errores.

## 2026-12-09 — Vigilancia del sistema también por correo (cierre de la 1.0, fase 4, paso 8c)

Área: Sistema y Comunicaciones. Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 4, paso 8 (P9d, `sistema:vigilar`).

- **`VigilanciaSistema::avisarAdmSistema()`:** además de la alerta en VIDA, envía a cada `adm_sistema` activo un aviso por correo (`vigilancia_sistema`) con el título y el detalle del fallo, a través de `Comunicaciones::avisar()`.
- Solo para los fallos nuevos: la deduplicación por huella que ya existía vale para los dos canales. Con el correo inactivo, el aviso queda registrado como `sin_canal` y la alerta en VIDA se mantiene.
- **Test:** TF-CIE-39 en `tests/Feature/Sistema/VigilanciaSistemaTest.php`, en verde: dos `adm_sistema` reciben un correo cada uno y la segunda ejecución con el mismo fallo no envía nada.
- Negativos comprobados: sin el envío, y sin la deduplicación, el test falla.
- Regresión: `VigilanciaSistemaTest`, `VigilanciaCatalogosTest` y `VigilanciaConfiguracionCentrosTest` (16), en verde.
- PHPStan de lo tocado, sin errores.

## 2026-12-09 — Aviso «Tu contraseña se ha cambiado» (cierre de la 1.0, fase 4, paso 8b)

Área: Autenticación y Comunicaciones. Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 4, paso 8 (P9d, contraseña cambiada).

- **`App\Services\Auth\AvisoContrasenaCambiada`:** avisa al usuario por `Comunicaciones::avisar()` (aviso `contrasena_cambiada`, con texto de correo, SMS y plantilla de WhatsApp). Es informativo: sin canal no hay alternativa y queda registrado como `sin_canal`.
- **Lo llaman tres sitios:**
  - el cambio propio (`CambiarContrasena::guardar()`);
  - la recuperación por enlace (`RestablecerContrasenaController`);
  - la asignación por `adm_usuarios` en el backoffice (`EditUsuario::afterSave()`, solo si se rellenó la contraseña).
- **Tests:**
  - nuevo `tests/Feature/Auth/AvisoContrasenaCambiadaTest.php` (TF-CIE-38), en verde: cambio propio y asignación sí, edición sin contraseña no;
  - `RecuperacionContrasenaTest` (TF-CIE-35) comprueba también el aviso tras el enlace;
  - negativos comprobados: sin la llamada en cada uno de los tres sitios, su test falla;
  - regresión: `RecuperacionContrasenaTest`, `PoliticaAccesoTest`, `MenuUsuarioYContrasenaTest` y `AutenticacionYRolesTest` (26 con el nuevo), en verde.
- PHPStan de lo tocado, sin errores.

## 2026-12-09 — Recuperación de contraseña por correo con el módulo Comunicaciones (cierre de la 1.0, fase 4, paso 8a)

Área: Autenticación y Comunicaciones. Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 4, paso 8 (P9d, recuperación de contraseña; sustituye en parte a B1).

- **`ContrasenaOlvidadaController::enviar()`:**
  - con el correo activo y una cuenta activa, sigue el flujo estándar de Laravel (`Password::broker()->sendResetLink()`);
  - si el aviso no tiene canal (correo inactivo), avisa a la supervisión con `AvisoContrasenaOlvidada`, como hasta ahora;
  - si la cuenta no existe, no se envía nada.
- **La pantalla dice lo mismo en los tres casos**, con un texto nuevo: «…te hemos enviado un enlace para restablecer la contraseña o hemos avisado a la supervisión de tu centro». El botón pasa a «Recuperar el acceso».
- **`User::sendPasswordResetNotification()`:** el enlace sale por `Comunicaciones::avisar()` (aviso `recuperacion_contrasena`) y no por la notificación de Laravel. Del correo no se guarda el cuerpo, que lleva el token.
- **`App\Services\Auth\AvisosContrasena`:** los textos de los avisos de contraseña. El de recuperación tiene solo texto de correo: el enlace no puede ir por un canal simulado, que no llega a nadie.
- **Pantalla para restablecer** (`/restablecer-contrasena/{token}`, rutas `password.reset` y `password.update`, `RestablecerContrasenaController`):
  - las mismas reglas que «Cambiar contraseña» (12 caracteres, letras y números);
  - quita la obligación de cambiarla y cierra todas las sesiones del usuario;
  - el enlace caduca a los 60 minutos y sirve una vez (broker de Laravel).
  - La pantalla de acceso muestra ahora el mensaje de estado («Contraseña cambiada. Ya puedes entrar con la nueva.»).
- **Tests:**
  - nuevo `tests/Feature/Auth/RecuperacionContrasenaTest.php` (TF-CIE-35 a 37 y un token falso; 4 tests), en verde, con el flujo completo: pedir el enlace, abrirlo y cambiar la contraseña;
  - negativos comprobados: con el aviso a la supervisión siempre, falla TF-CIE-35; con el enlace siempre, TF-CIE-36;
  - `ContrasenaOlvidadaTest` adaptado (texto del botón);
  - regresión: `ContrasenaOlvidadaTest`, `LoginTest` y `AutenticacionTest`, en verde.
- PHPStan de lo tocado y `ui:auditar`, sin errores.

## 2026-12-09 — Bandeja de pruebas de los avisos (cierre de la 1.0, fase 4, paso 5)

Área: Comunicaciones (backoffice). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 4, paso 5 (P9b).

- **`BandejaPruebasAvisosResource`** (Sistema → «Bandeja de pruebas de avisos», `/admin/bandeja-pruebas-avisos`): lista de solo lectura de los avisos simulados (SMS y WhatsApp), con fecha, canal, destinatario (usuario o referencia), tipo de aviso y «texto que se habría enviado». Se filtra por canal.
- **Solo `adm_sistema`**, con el permiso que ya tenía (`configuracion.acceder`): sin permiso nuevo.
- **Enlaces enmascarados:** el texto pasa por `EnvioAviso::textoVisible()`, que oculta los tokens y las firmas de los enlaces.
- Los correos reales no aparecen: de ellos no se guarda el texto.
- **Test:** nuevo `Modules/Comunicaciones/tests/Feature/BandejaPruebasTest.php` (TF-CIE-33), en verde. Negativos comprobados: sin enmascarar, el token aparece; con la bandeja abierta a todos, `adm_usuarios` entra.
- Regresión: `FilamentPanelAccessTest` y `BackofficePermisosTest` (26 con el nuevo), en verde.
- PHPStan de lo tocado, sin errores.
- La tabla `envios_aviso` ya está en staging (lote 82; despliegue `48423684918`).

## 2026-12-09 — Módulo Comunicaciones: avisos con un único punto de entrada (cierre de la 1.0, fase 4, pasos 1 a 4, 6 y 7)

Área: Comunicaciones (módulo nuevo). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 4 (P9a, P9b, P9c y P9e; `DS-2026-12-09-07`).

- **Módulo `Comunicaciones`** (nwidart): `composer.json`, `modules_statuses.json`, `bootstrap/providers.php` y la configuración de tests. Su proveedor:
  - registra la migración, las vistas (`comunicaciones::`) y los comandos;
  - marca como enviado el correo que Laravel entrega (`NotificationSent`);
  - programa la purga diaria (03:40).
- **Punto de entrada único:** `Comunicaciones::avisar(Destinatario, Aviso): ResultadoAviso`.
  - **Elección de canal (`canalPara()`):** el preferido si está activo, el aviso tiene texto para él y el destinatario sus datos; si no, el siguiente del orden configurado.
  - **Sin canal:** queda registrado como `sin_canal` y el resultado lo dice, para que quien llama aplique su alternativa.
  - El envío va por una notificación de Laravel en cola (`AvisoNotification`, que para VIDA es un aviso): correo real con 3 intentos (60 s y 300 s de espera); SMS y WhatsApp por canales simulados que no envían nada.
- **`Aviso`:** su texto por canal: correo (`TextoCorreo`: asunto, párrafos y botón opcional), SMS (de 1 a 160 caracteres, validado al construirlo) y WhatsApp (`PlantillaWhatsapp`: nombre y variables). Solo sale por los canales para los que tiene texto.
- **`Destinatario`:** usuario o referencia, correo, teléfono y canal preferido opcional, que nadie rellena todavía (P9e). `Destinatario::deUsuario()` toma el correo del usuario y el teléfono profesional de su ficha.
- **Registro `envios_aviso`** (migración `2026_12_09_300001`): tipo, canal, usuario o referencia, estado (`encolado`, `enviado`, `simulado`, `fallido`, `sin_canal`), error y fechas.
  - Del correo nunca se guarda el cuerpo ni tokens; de los simulados, el texto.
  - `EnvioAviso::textoVisible()` enmascara los tokens y las firmas de los enlaces, para la bandeja de pruebas.
  - `comunicaciones:purgar-simulados` borra los simulados de más de 30 días.
- **Configuración:** `config/comunicaciones.php` y `.env.example`. Se activa cada canal por separado (`COMUNICACIONES_*_ACTIVO`, todos `false`), con el orden de canales, el remitente (por defecto el de `MAIL_FROM_*`) y un ejemplo de SMTP comentado.
- **Comando `comunicaciones:probar {canal} {destino}`:** envía un aviso de prueba que solo puede salir por ese canal y muestra el resultado.
- **Decisiones de implementación:**
  - El registro de envíos es auxiliar: sin versionado ni baja lógica, porque los simulados se purgan.
  - El correo usa una plantilla propia en castellano (`comunicaciones::correo.aviso`).
  - En staging no cambia nada mientras no se active ningún canal en el `.env`.
- **Tests:** nuevo `Modules/Comunicaciones/tests/Feature/AvisosTest.php` (TF-CIE-27 a 32 y 34, el correo enviado y el comando de prueba; 9 tests), en verde. Negativos comprobados (fallan con el cuerpo del correo guardado, sin el límite del SMS, sin el preferido, sin mirar los datos del destinatario y purgando sin mirar el estado).
- PHPStan del módulo y `ui:auditar`, sin errores.
- **Corrección (`fix(calidad)`):** «Calidad de código» falló en `75573f9d` por el orden de los `use` en `bootstrap/providers.php`, que no pasé por Pint. Corregido.

## 2026-12-09 — `sistema:vigilar` vigila los catálogos mínimos (cierre de la 1.0, fase 3, P8)

Área: operación (vigilancia del sistema). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 3, paso 2 (P8; `DS-2026-12-07-03`, que estaba pendiente, resuelta en `DS-2026-12-09-07`).

- **`VigilanciaSistema`**, tres comprobaciones nuevas con la regla de siempre (aviso a `adm_sistema` y al log; no se repite mientras la huella no cambie):
  - ningún colectivo protegido activo (no se puede marcar a nadie como protegido);
  - ningún tipo de plan activo (huella `sin_activos`) o ninguno principal activo (`sin_principal`), porque sin él la Historia Social no ofrece «+ Abrir plan»;
  - prestaciones activas sin ningún tipo de centro, con la lista como huella: una prestación nueva en la lista vuelve a avisar.
- La descripción del comando las menciona.
- **Staging** (lectura): 2 colectivos activos, 3 tipos de plan activos con uno principal, y 0 de 113 prestaciones activas sin tipo de centro. No saltará ninguna.
- **Tests:**
  - nuevo trait `tests/Concerns/CatalogosVigilados`: un colectivo protegido activo y un tipo de plan principal activo. Lo usan `VigilanciaSistemaTest` y `VigilanciaConfiguracionCentrosTest`, que esperan «todo en orden» o un único aviso;
  - nuevo `tests/Feature/Sistema/VigilanciaCatalogosTest.php` (TF-CIE-24 a 26), en verde. Negativos comprobados: sin las comprobaciones fallan los tres; con una huella que cambia en cada ejecución, TF-CIE-26 repite el aviso y falla;
  - regresión: `VigilanciaSistemaTest` y `VigilanciaConfiguracionCentrosTest` (12), en verde.
- PHPStan de lo tocado, sin errores.

## 2026-12-09 — Los seeders de desarrollo se niegan en producción (cierre de la 1.0, fase 3, paso 1)

Área: datos iniciales (seeders). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 3, paso 1.

- **Trait `Database\Seeders\Concerns\SoloFueraDeProduccion`:** sobrescribe `Seeder::__invoke()`, por donde pasan `db:seed --class` y `$this->call()`. Con `APP_ENV=production` lanza una `RuntimeException` antes de crear nada, con un mensaje que remite a `php artisan db:seed --class=DatosInicialesSeeder --force`.
- **Lo usan los diez seeders de tipo «c» del runbook** (inventario de la fase 0): `DatabaseSeeder`, `UsuariosSeeder`, `UoSeeder`, `CentroSeeder`, `AgendaSeeder`, `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder`, `HerramientasPruebaAreaJuridicaSeeder` y `Demo\AgendaCentroPruebaSeeder`. Ninguno lo llama `DatosInicialesSeeder`, ni una migración, un comando o el despliegue. `demo:reset` y `demo:load` corren en staging (`APP_ENV=staging`) y no cambian.
- **Test:** nuevo `tests/Feature/Cierre/SeedersProduccionTest.php` (TF-CIE-22 y 23), en verde: en producción, `DatabaseSeeder` y `UsuariosSeeder` se niegan y no cambian permisos, roles, usuarios, UO ni centros; `DatosInicialesSeeder` corre. Negativo comprobado: sin el trait en `DatabaseSeeder`, crea los permisos antes de que se niegue el primer seeder de desarrollo que llama, y TF-CIE-22 falla. Regresión: `ConfiguracionTest` y `HerramientasPruebaAreaJuridicaTest` de Intervención (4), en verde. PHPStan de lo tocado, sin errores.

## 2026-12-09 — Registro de acceso en la bandeja de citación y en el detalle de la cita (cierre de la 1.0, fase 2, P5)

Área: Agenda (citas) y auditoría. Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 2, paso 3 (P5; `DS-2026-12-09-07`).

- **`BandejaCitacionPage::buscarHuecos()`:** abrir una solicitud registra el acceso a la persona con `AccesoExpediente::ciudadano()` (contexto `pantalla: bandeja_citacion` y `solicitud_id`). Ver la lista, tomar, soltar, desistir o anular no registran nada. **Decisión de implementación:** la bandeja no tiene un detalle de solicitud; la apertura es «Buscar huecos», que despliega el panel de esa solicitud. «Tomar» es un cambio de estado que ya queda en el historial de la solicitud.
- **`CitaPage::mount()`:** abrir el detalle de una cita registra el acceso (contexto `pantalla: cita` y `cita_id`). Las acciones posteriores de la página no vuelven a registrarlo.
- **Solo si el usuario puede ver a la persona** (`can('view')`). Para una protegida es lo mismo que la Agenda del centro (`PresentacionPersona::visible`); para las demás, evita que la página falle si a alguien le faltara `ciudadano.leer` (`AccesoExpediente` autoriza y lanza la excepción). Una fila por apertura: `AccesoExpediente` ya no repite la fila dentro de la misma petición.
- **Test:** nuevo `Modules/Agenda/tests/Feature/Cierre/AccesoCitacionTest.php` (TF-CIE-20 y 21), en verde; negativos comprobados: sin el registro, fallan los dos. Regresión: `HistorialFichaTest`, `TramitacionCitasTest`, `InterfazCitasTest`, `ReprogramarPasadaTest`, `AgendaPublicadaTest` y `AccesoExpedienteTest` (42 con los nuevos), en verde. PHPStan de lo tocado, sin errores.

## 2026-12-09 — Lista de documentos sin los de personas protegidas que el usuario no ve (cierre de la 1.0, fase 2, P4)

Área: Documentos (backoffice) y autorización. Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 2, paso 2 (P4; `DS-2026-12-09-07`).

- **`CiudadanoPolicy::protegidasNoVisibles(User)`:** subconsulta con los ids de las personas protegidas que el usuario no puede ver. Es la regla de `view()` en SQL, junto a ella para que se mantengan a la vez. Una protegida se ve por su encargo (`EncargosDeUsuario::personaIds()`, una lista corta que se calcula una vez); con `ciudadano.leer`, si su historia principal (la abierta más reciente) es de una UO donde el usuario gestiona protegidas o tiene un plan en curso en un centro de esas UO (RN-17, F3-3); o con un acceso aprobado vigente.
- **`DocumentoResource::getEloquentQuery()`** excluye los documentos con un vínculo activo a una de esas personas: la regla de la persona más restrictiva de `DocumentoPolicy::view()` (B13), ahora en la lista. Abrirlo por URL ya lo negaba la policy. Con la consulta base, el detalle de un documento oculto da 404.
- **Medida** (test temporal, no subido; PostgreSQL de test): con 5.001 documentos, 5.501 vínculos y 500 documentos compartidos con alguna de 50 protegidas, contar y paginar la lista tarda unos 25 a 30 ms para `adm_sistema` y para intervención de las dos UO (4.501 y 5.001 visibles, lo esperado). En staging no hay ningún documento compartido con una protegida (inventario de la fase 0).
- **Test:** nuevo `Modules/Documentos/tests/Feature/Cierre/DocumentosProtegidasListaTest.php` (TF-CIE-18 y 19), en verde. Comprueba la tabla y la consulta, y que la lista coincide con `DocumentoPolicy::vePersonasProtegidas()` para cada usuario. Negativos comprobados: sin el filtro falla TF-CIE-18; sin la vía del acceso aprobado o la de la historia, TF-CIE-19. Regresión: `AdmSistemaSinContenidoTest`, `DocumentosBackofficeTest`, `FilamentPanelAccessTest` y `BackofficePermisosTest` (31 con los nuevos), en verde. PHPStan de lo tocado, sin errores.
- **P3 en staging** (despliegue `48412912424`): la migración retiró 3 filas, 2 de `adm_sistema` y 1 de `supervision`. «Calidad de código» de P3 en verde (run `48412912309`).

## 2026-12-09 — `adm_sistema` sin contenido de la Historia Social (cierre de la 1.0, fase 2, P3)

Área: Autorización (roles y backoffice). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 2, paso 1 (P3; `DS-2026-12-09-07`, `DS-2026-12-09-08`, respuesta 2, y `DS-2026-12-09-09`).

- **Migración `2026_12_09_200001_adm_sistema_sin_contenido_de_la_historia`** (idempotente, deja en el log las filas que retira por rol): retira `historia.leer` y `documento.ver_carpeta` a `adm_sistema` y `backoffice.documentos_ver` a `supervision`. `RolesSeeder`, igual.
- **`BackofficePolicy::verDocumentos`** pasa a exigir `backoffice.acceder` y además `backoffice.documentos_ver` o `documento.ver_carpeta`. Así `adm_sistema` sigue viendo las listas de documentos e informes con sus metadatos y la supervisión las ve solo con `intervencion`, como hasta ahora (B4). Nadie más gana ni pierde acceso a las listas (`DS-2026-12-09-09`: antes, los dos roles se distinguían por `ver_carpeta`).
- **Contenido:** sin `historia.leer` ni `ver_carpeta`, `HistoriaSocialPolicy::view`, `InformePolicy::view` y `DocumentoPolicy::view` niegan a `adm_sistema`. En el backoffice no abre el detalle de un documento o un informe, ni el contenido, ni «Ver PDF», y la descarga directa da 403. No hizo falta tocar los recursos de Filament, que ya pasaban por la policy.
- **Tests:** nuevo `Modules/Documentos/tests/Feature/Cierre/AdmSistemaSinContenidoTest.php` (TF-CIE-15 a 17), en verde; negativos comprobados: con los permisos de vuelta en el seeder fallan TF-CIE-15 y 16; con la regla antigua de `verDocumentos`, TF-CIE-16. TF-AUT-15 adaptado (`adm_sistema` ya no tiene `historia.leer`). Regresión: `AdmSistemaSinPersonasTest`, `DocumentosBackofficeTest` (TF-BLQ-14, la supervisión sola sigue fuera), `BackofficePermisosTest`, `RolesBackofficeTest` y `AccesoDocumentoTest` (21), en verde. PHPStan de lo tocado, sin errores.

## 2026-12-09 — Filtro «Tipo de hueco» con los tipos de slot del tipo de centro (cierre de la 1.0, fase 1, P6)

Área: Agenda (Agenda del centro). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 1, paso 6 (P6; `DS-2026-12-09-07`).

- **`AgendaCentroPage::opcionesTipoSlot()`:** sale de `ConfiguracionEfectivaCentro::tiposSlot()` (los tipos de slot activos que el tipo de centro permite, B8) y deja de leer `HorarioCentro::tiposSlot()`. Elegir uno muestra solo los huecos de ese tipo (el filtro de `AgendaCentroQuery` ya era por `tipo_slot_id`). Sin tipos de slot en el tipo, o en modo básico, no hay filtro.
- **`HorarioCentro::tiposSlot()`** no se retira: la sigue usando `CitasYTiposSlotTipoCentroTest`, el test de la migración de B8 (`TiposSlotEnUso`), y la tabla se queda (BACKLOG). Ninguna pantalla la lee ya.
- **Test:** `Modules/Agenda/tests/Feature/AgendaCentro/FiltroTipoHuecoTest.php` (TF-CIE-13 y 14), en verde; negativos comprobados (con los tipos del horario falla TF-CIE-13; con todos los tipos de slot, TF-CIE-14). Comentario de TF-AGC-31 al día. Regresión: `AgendaCentro/InterfazTest`, `QueryTest` y `CitasYTiposSlotTipoCentroTest` (28), en verde. PHPStan de lo tocado, sin errores.

## 2026-12-09 — Canal real de cada acción en el historial de la cita (cierre de la 1.0, fase 1, P7)

Área: Agenda (citas). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 1, paso 5 (P7; `DS-2026-12-09-07` y `DS-2026-12-09-08`, respuesta 3: citar desde la bandeja, interno).

- **`CitacionService`:** `citar()`, `reprogramar()` y `cancelar()` reciben el canal de la acción (por defecto, interno) y lo guardan en `cita_eventos`. `citarDirecto()` (ventanilla o teléfono) usa el canal de la solicitud que crea en ese momento. `citarEnAgendaPropia()` y la bandeja de citación, interno.
- **`RegistroEventosCita::registrar()`:** sin canal conocido guarda `interno` (antes, null en las acciones automáticas: marcar pendiente de cierre, identificar a la persona, incomparecencia…).
- **`CanalCitaEvento`:** `desdeFormulario()`, `desdeSolicitud()` y los valores que ofrecen las pantallas (presencial, teléfono, interno; `api` queda para el canal externo).
- **Pantallas:** la Agenda del centro pasa el canal elegido al dar una cita (también al citar la solicitud que ya estaba en la bandeja, RN-AC-07) y pide el canal al reprogramar y al cancelar (por defecto, presencial); el detalle de la cita (`CitaPage`) lo pide al reprogramar y al cancelar (por defecto, «Sin la persona», interno).
- **Test:** `Modules/Agenda/tests/Feature/AgendaCentro/CanalHistorialTest.php` (TF-CIE-11 y 12), en verde; negativos comprobados (con el canal fijo en la cancelación y sin el valor por defecto del registro, fallan los dos). Regresión: `AccionesTest`, `CitacionTest`, `InterfazCitasTest`, `HistorialFichaTest`, `TramitacionCitasTest` y `ReprogramarPasadaTest` (46), en verde. PHPStan de lo tocado, con el test, sin errores. `npm run build` y `ui:auditar`: sin infracciones.

## 2026-12-09 — Reprogramar una cita pasada, solo la supervisión (cierre de la 1.0, fase 1, P2)

Área: Agenda (citas). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 1, paso 4 (P2; `DS-2026-12-09-07`).

- **`CitaPolicy::reprogramar`:** devuelve una respuesta; si la hora de la cita ya llegó, exige la regla de la cancelación retroactiva (`citas.supervisar` y ser del centro) y niega con el mensaje «Solo la supervisión puede reprogramar una cita cuya hora ya pasó.».
- **`CitacionService::reprogramar()`:** comprueba además `cancelarRetroactiva` para una cita pasada, como ya hacía `cancelar()`. `yaEmpezo()` pasa del servicio al modelo (`Cita::yaEmpezo()`), para que lo usen la policy y el servicio.
- **Pantallas:** el detalle de la cita (`CitaPage`) ya escondía «Reprogramar» por la policy: ahora un profesional no lo ve en una cita pasada y la supervisión sí; si la petición llega igualmente, sale el mensaje de la policy como error del formulario. La Agenda del centro sigue moviendo solo citas futuras (TF-AGC-27).
- **Test:** `Modules/Agenda/tests/Feature/Citas/ReprogramarPasadaTest.php` (TF-CIE-09 y 10), en verde; negativo comprobado (sin la comprobación en la policy y el servicio, TF-CIE-09 falla). Regresión: `CitacionTest`, `PermisosCitaTest`, `InterfazCitasTest`, `CitaCicloVidaTest` y `AgendaCentro/InterfazTest` (45), en verde. PHPStan de lo tocado, con el test, sin errores.
- **CI del paso 3:** «Calidad de código» y despliegue en verde sobre `22635c8d`.

## 2026-12-09 — Anular un cierre repone los huecos de esos días (cierre de la 1.0, fase 1, paso 3: Centro)

Área: Centro y backoffice (tipo de centro y centro). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 1, paso 3.

- **`CierreCalendarioService::anular()`:** en una transacción, marca el cierre como anulado y repone los huecos de sus días con `ReposicionHuecosService`: en el centro titular o, si el cierre es del tipo, en cada centro activo del tipo. Sin cuadrante publicado no hace nada (los huecos saldrán al publicarlo).
- **«Anular cierre»:** la confirmación ya no avisa de que los huecos no se generan solos («Si el cuadrante de esas fechas ya está publicado, se generan sus huecos»).
- **Test:** `Modules/Centro/tests/Feature/Cierre/AnularCierreHuecosTest.php` (TF-CIE-08), en verde; negativos comprobados (sin reponer, el día queda con 0 huecos; sin el control de solapes del materializador, una segunda anulación del mismo día da 8 en vez de 4). Regresión: `AnularCierreTest`, `CuadranteMesTest` y `SlotsDisponibilidadTest` (12), en verde. PHPStan de lo tocado, con el test, sin errores.

## 2026-12-09 — Reponer los huecos de unos días con el cuadrante publicado (cierre de la 1.0, fase 1, paso 3: Agenda)

Área: Agenda. Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 1, paso 3. Commit propio del servicio compartido, antes de Centro, que lo usa al anular un cierre.

- **`SlotMaterializadorService::materializar()`:** nuevo parámetro `$fechas` (solo esos días). No duplica: ya se saltaba los huecos que solapan con otro del profesional ese día, en cualquier estado (fase 0).
- **`ReposicionHuecosService`** (nuevo): para un centro y unos días futuros, en cada cuadrante publicado de esos meses materializa esos días, vuelve a bloquear los huecos de sus eventos y aplica los ajustes del cuadrante (`AjusteCuadranteService::aplicarCuadrante()`, que no repite un ajuste ya aplicado). Mismo orden que `RegeneracionRejillaService`.
- **CI del paso 2:** «Calidad de código» en verde sobre `ab940e26` (run `48348464807`); despliegue en verde (run `48348464823`).

## 2026-12-09 — Eventos internos por un servicio y una transacción (cierre de la 1.0, fase 1, paso 2)

Área: Agenda (agenda de la supervisión). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 1, paso 2.

- **`EventoInternoService`** (nuevo): `crear()` y `modificar()` en una transacción, con `BloqueoAgendaEventoService`. Al editar, quien sale de la convocatoria recupera su franja anterior; el resto, `recalcular()`: se liberan los huecos de la franja antigua y se bloquean los de la nueva (cambio de fecha, hora o convocados). Con citas confirmadas en la franja nueva, lo mismo que al crear: el hueco reservado no se toca y las citas se devuelven como conflicto. Es el mismo esquema que `AgendaDinamizadoraService::modificar()` (Comunitaria).
- **`EventosSupervisorPage`:** `crear()` y `actualizar()` llaman al servicio; antes, `actualizar()` solo sincronizaba los convocados y no movía ningún hueco.
- **Tests:** `Modules/Agenda/tests/Feature/Supervisor/EventosEdicionTest.php` (TF-CIE-05 a 07), en verde; negativos comprobados (sin recalcular fallan TF-CIE-05 y 06; sin transacción, TF-CIE-07). Regresión: `EventosSupervisorTest` (5) y `UIAgendaSupervisorTest` (33), en verde. PHPStan de lo tocado, con los tests, sin errores.
- **CI del paso anterior:** «Calidad de código» en verde tras el `fix(calidad)` (`4384e9df`, run `48347203992`); despliegue en verde (run `48347203889`).

## 2026-12-09 — Configuración del centro en Supervisión sin valores globales (cierre de la 1.0, fase 1, P1: Supervisión)

Área: Supervisión. Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 1, paso 1 (P1; `DS-2026-12-09-07`).

- **`ConfiguracionCentroPage`:** deja de llamar a `ConfiguracionService::set()`. Los umbrales se guardan en el centro con `CentroService::actualizar()` y el nombre corto en su UO, las dos cosas con la regla de D-1 (`CentroPolicy::update`, antes por ámbito con `uoSubtreeIds()`). El modo de agenda se muestra («Lo fija el tipo de centro») y ya no se edita; desaparece el aviso de impacto. «Guardar cambios» solo sale a quien puede configurar el centro.
- **`InicioPage`:** el umbral del ratio es el del centro supervisado. `umbral_espera_dias` no lo lee ninguna pantalla (fase 0): se guarda por centro igualmente.
- **Tests:** `Modules/Supervision/tests/Feature/Cierre/ConfiguracionCentroTest.php` (TF-CIE-01 a 04), en verde; negativos comprobados (con `guardar()` escribiendo el global y por ámbito, fallan TF-CIE-01 y 03). Adaptado TF-SUP-G03 (`SupervisionTest`): la página muestra el modo del tipo sin editarlo.
- **Regresión local:** los 9 ficheros afectados (96 tests) y `HorarioCentroTest`, `InterfazTipoCentroTest` y `PermisosTest` (14), en verde. PHPStan de lo tocado, sin errores. `npm run build` y `ui:auditar`: sin infracciones.
- **CI:** «Calidad de código» en rojo sobre `fa8fa961` (run `48345799300`): «Using nullsafe method call on non-nullable type TipoCentro» en los tres tests adaptados que fijan el modo en el tipo (`EventoAgendaTest`, `NoShowProfesionalTest`, `CuadranteMesTest`); el PHPStan local se pasó sobre el código y no sobre los tests. Corregido en un commit `fix(calidad)` aparte.

## 2026-12-09 — Modo de agenda en el tipo de centro y umbrales del panel por centro (cierre de la 1.0, fase 1, P1: Centro y Agenda)

Área: Centro, Agenda y backoffice (tipo de centro, horarios). Origen: `docs/instrucciones-cli/2026-12-cierre-1-0.md`, fase 1, paso 1 (P1; `DS-2026-12-09-07` y `DS-2026-12-09-08`, respuesta 1: «Manda el tipo»). Commit propio de los modelos y servicios compartidos, antes de la página de Supervisión que los usa.

- **Fase 0 (inventario, sin commits):** informe en la sesión; tres casos no previstos preguntados y respondidos en `DS-2026-12-09-08`. Decisiones P1 a P9f registradas en `DS-2026-12-09-07`.
- **Migración** `2026_12_09_100001_modo_agenda_en_tipo_y_umbrales_por_centro`: `tipos_centro.modo_agenda` (con el modo global anterior en todos los tipos; en staging, 14 tipos y `estandar`), `centros.umbral_ratio_carga` y `centros.umbral_espera_dias` (null: el global) y retirada de la clave global `modo_agenda` (1 fila).
- **El tipo manda:** `ConfiguracionEfectivaCentro::modoAgenda()`; `HorarioCentro::esModoBasico()`/`esModoAvanzado()` y la Agenda del centro leen el del tipo; la columna `horarios_centro.modo_agenda` deja de leerse (se queda; su retirada, al BACKLOG). `CentroService` rechaza `modo_agenda` en el centro (propiedad del tipo).
- **Umbrales:** `ConfiguracionEfectivaCentro::umbralRatioCarga()` y `umbralEsperaDias()` (el del centro o, sin él, el global); la supervisión adscrita los edita (`CentroService::CAMPOS_DEL_DIRECTOR`).
- **Backoffice:** el modo de agenda pasa del formulario y la tabla de horarios al formulario del tipo de centro (sección «Citas»), que gestiona `adm_sistema`.
- **Tests adaptados** (el modo se fija en el tipo): `EventoAgendaTest`, `NoShowProfesionalTest`, `CuadranteMesTest`, `AgendaCentro/InterfazTest` (TF-AGC-31), `IntegridadCasosLimiteTest` (PF-10.3) y `CuadranteSupervisorTest`.

## 2026-12-09 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (`vida/app`; limpieza por módulos, paso 13, último)

Área: `vida/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 13 (`DS-2026-12-03-14`, que pasa a `aplicada`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 a 12.

- **Medición** (`php scripts/calidad/medir-comentarios.php app`; el antes, sobre `0da675c2`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 317 ficheros | 31 819 | 28 530 |
  | Líneas de comentario | 9 007 | 5 753 |
  | `@return void` | 63 | 0 |
  | `@param` | 757 | 370 |
  | Docblocks | 1 425 | 1 041 |

  Por carpeta, las líneas de comentario: Filament 3 248 → 1 229 (de ellas, `Filament/Resources` 2 767 → 972), Services 2 062 → 1 682, Models 1 055 → 903, Support 875 → 629, Livewire 378 → 228, Console 334 → 274, Policies 296 → 207, Observers 160 → 139, Http 147 → 98, Traits 133 → 103, Providers 64 → 36, Enums 59 → 44, Exceptions 51 → 47, Jobs 44 → 42, Queries 41 → 34, Contracts 36 → 34, raíz 14 → 14, Events 10 → 10.
- **Commits** (siete, como pide la tabla: `Filament/Resources` en tandas de 60 como máximo y el resto por carpeta): `Filament/Resources` tanda 1 (`4346f923`, 59 ficheros), tanda 2 (`c627222b`, 54) y tanda 3 (`5de32e7e`, 55; los ficheros de `TipoCentroResource` van juntos en esta), el resto de Filament (`e24df432`, 14), `Services` (`f64f5ca2`, 27), Models, Traits, Observers y Policies (`d10fa98d`, 24) y el resto de carpetas con el test (este, 49).
- **Limpieza mecánica:** la de siempre (`@return void`, `@param`/`@return`/`@var` que repiten la firma, docblocks vacíos) y, para Filament, un paso de patrones que quita un resumen de plantilla solo cuando es un párrafo de una línea («Define el formulario de…», «Configura el listado de…», «Declara las páginas del…», «Página de listado de…», «Determina si el usuario puede ver el listado de…», «Indica que no se permite editar…», «Gestor de relación de…») y las descripciones triviales de `@param` («Tabla base.», «Esquema base del formulario.», «Registro objetivo.», «Datos del formulario.»). Después de quitar la descripción, la etiqueta se va solo si repite el tipo nativo: `@param Audit $record` y `@param mixed $record` sobre parámetros sin tipo se quedan.
- **A mano:**
  - los separadores `// ----` con título de sección (AuditResource, TipoEscala, TipoFicha, TipoRelacion, CatalogoSistema, User, CiudadanoPolicy, TieneDireccion, MockGeocodificador, GestorUnidadesOrganizativas y AuditorUi);
  - resúmenes que repiten el nombre: relaciones («Profesional que solicitó el acceso.», «UO responsable de la Historia Social.»), `booted()` y `boot()`/`register()` de providers y traits («Registra el Global Scope de ámbito de UO para filtrado automático.», «Arranca los servicios de la aplicación.»), constructores («Inyecta el servicio de auditoría.»), `handle()` de comandos («Ejecuta el comando.»), `render()` («Renderiza el componente.», «Pinta el menú.»), `form()`/`table()` con nombre propio («Tabla de áreas.», «Listado de centros.»), acciones de cabecera triviales y propiedades Livewire que repiten su nombre («Contraseña actual.»);
  - `@param` con descripción trivial («Petición entrante.», «Usuario autenticado.», «Persona.», «Quien lee.», «Siguiente middleware.»): en `array<…>` y `Closure(…)` se quita solo la descripción;
  - el comentario de final de línea `// Sin acciones masivas` de `LogAlertasResource`.
  - Se quedan los porqués y las reglas con su cita (RN-, EA-, B-, L-, R-, DS-, SD-, F3-), los docblocks de clase, los `@throws`, los genéricos y formas de array, `@property`/`@method`, `@phpstan-*` y los `@var` de variables.
- **Dudas (regla 4):** `DS-2026-12-09-06`, con seis comentarios que describen algo que el código ya no hace (roles en vez de permisos en AuditResource, Plantilla y Estilo de informe; el flujo de informes «pendiente»; Agenda «no disponible»; el TODO de `ActividadCatalogosWidget` sobre un modelo `Audit` que ya existe; «según el rol» en `AccesosExpedienteQuery`). Los he dejado como estaban.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>` antes de cada commit: «CI-08: OK (59 / 54 / 55 / 14 / 27 / 24 / 49 ficheros, tokens idénticos)». Además, `git diff -U0 -- app` de cada commit sin ninguna línea que no sea de comentario o en blanco (salvo la del comentario de final de línea, que pierde solo el comentario). CI-09: `rg -n "@return\s+void" app`, sin resultados.
- **Test:** `tests/Feature/Arquitectura/ComentariosSinRellenoTest.php` (TF-QC-31), con el ayudante `ComentariosDeRelleno`: ningún `@return void` en `app/` y ninguno de seis patrones de relleno que había (resúmenes de Filament, «Indica/Determina si el usuario puede…», resúmenes de plantilla de providers, comandos y componentes, `@param` triviales y los separadores `// ----`). Negativo comprobado: con los ficheros de `app/` de `0da675c2` (`git checkout 0da675c2 -- app` sobre un `stash`, y vuelta a `HEAD`), el test da 277 hallazgos (37 `@return void`, 22 «`@param Schema $schema` Esquema base del formulario.», 11 separadores…).
- **Tests en local:** una tanda de 4 ficheros: TF-QC-31, `AutorizacionFueraDePoliciesTest`, `SinRoleEnRutasTest` y `FilamentPanelAccessTest`: 27 tests en verde (63 s). La instrucción pide para `vida/app` la suite completa en tandas de 15, pero `CLAUDE.md` («Tests») prohíbe barrer la suite en local y manda, para más cobertura, lanzar la suite nocturna a mano: se lanza tras el push (ver SESSION). CI-08 garantiza que ningún token de código ha cambiado.
- **Calidad:** PHPStan de los ficheros cambiados de cada commit, sin errores; el análisis por rutas no informa de entradas sobrantes del baseline: lo comprueba el CI («Calidad de código»). CI-05: ninguna línea nueva en el baseline. Pint, limpio (solo líneas en blanco sobrantes tras quitar separadores).
- **CI:** «Calidad de código» en rojo sobre `e24df432` (run `48326510090`) y sobre `8215a63c` (run `48328680595`), con el mismo motivo: tres entradas de `phpstan-baseline/app.neon` sobrantes («`CargoResource::getPages()`, `DocumentoResource::getPages()` y `HorarioCentroResource::getPages()` return type has no value type specified in iterable type array … was not matched in reported errors»). Es el caso del punto 5 de la instrucción: al quitar el docblock de resumen («Declara las páginas del…») el método hereda el `@return array<string, PageRegistration>` de `Resource` y el error desaparece; el análisis por rutas no lo ve. Se retiran las tres entradas (el baseline baja de nuevo; CI-05: ninguna línea añadida) en un commit propio, `fix(calidad)` (`33f0cae2`): «Calidad de código» en verde (run `48329634493`). Suite nocturna lanzada a mano sobre `33f0cae2`: en verde (run `48329960708`, 11 min 36 s).
- **Total de la limpieza por módulos** (pasos 1 a 13, del 7 al 9 dic): líneas de comentario de 39 220 a 26 945 en los doce módulos y `vida/app` (Comunitaria aparte, ya limpia el 2 dic); `@return void` de 794 a 0.

## 2026-12-09 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Escalas; limpieza por módulos, paso 12)

Área: `Modules/Escalas/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 12 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 a 11; con 4 ficheros, todo a mano.

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Escalas/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 4 ficheros | 524 | 484 |
  | Líneas de comentario | 144 | 104 |
  | `@return void` | 0 | 0 |
  | `@param` | 5 | 3 |
  | Docblocks | 24 | 19 |

  Por carpeta, las líneas de comentario: Models 128 → 99, Providers 11 → 0, Enums 5 → 5.
- **Commit:** uno, como pide la tabla (3 ficheros de `app/` cambiados, más el test).
- **Quitado:**
  - los tres docblocks del provider (clase, `register()` vacío y `boot()`);
  - en `PaseEscala`, el de `booted()` (lo dicen la excepción y el docblock de la clase), el de `getCiudadanoId()`, el resumen de `completar()` y los de las relaciones `tipoEscala()`, `historia()` y `profesional()`; en `resumenAuditoria()`, el `@param AccionAuditEnum $accion` y el `@return string|null`, que repetían la firma;
  - en `TipoEscala`, los resúmenes de `validarSchema()`, `validarRangos()`, `codigoId()` (con su `@param` trivial), `scopeAplicables()` y `pases()`.
- **Se quedan:** los docblocks de clase (inmutabilidad del pase completado y por qué se persisten los scores; quién gestiona el instrumento), los `@property` con descripción, «No persiste» de `calcularScores()` y `asignarInterpretacion()`, la regla de `validarInmutabilidadItems()` (se puede añadir al final), las citas EA-5 y U3, los `@throws`, los genéricos y el porqué de que `EstadoPase` sea enum.
- **Dudas (regla 4):** ninguna.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>`: «CI-08: OK (3 ficheros, tokens idénticos)». CI-09: `rg -n "@return\s+void" Modules/Escalas/app`, sin resultados.
- **Test:** `Modules/Escalas/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-30), con el ayudante `ComentariosDeRelleno`: ningún `@return void` y ninguno de cuatro patrones de relleno del módulo. Negativo comprobado: con los ficheros anteriores (`git stash`), el test falla («Instrumento aplicado en este pase.», «Pases realizados de este instrumento.», «Provider del módulo Escalas.», el `@param` de `codigoId()`, entre otros).
- **Tests en local:** TF-QC-30 y `EscalaTest`, el único del módulo: 19 tests en verde (21 s).
- **Calidad:** PHPStan de `Modules/Escalas`, sin errores; las dos entradas de `phpstan-baseline/escalas.neon` son de líneas no tocadas. CI-05: ninguna línea nueva en el baseline. Pint, limpio.
- **CI (`130d8a6`):** «Calidad de código» en verde (run `48324297427`).

## 2026-12-09 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Atención; limpieza por módulos, paso 11)

Área: `Modules/Atencion/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 11 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 a 10.

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Atencion/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 5 ficheros | 663 | 583 |
  | Líneas de comentario | 258 | 178 |
  | `@return void` | 6 | 0 |
  | `@param` | 14 | 8 |
  | Docblocks | 48 | 38 |

  Por carpeta, las líneas de comentario: Http 100 → 62, Models 93 → 80, Policies 26 → 11, Services 21 → 18, Providers 18 → 7.
- **Commit:** uno, como pide la tabla (los 5 ficheros de `app/`, más el test).
- **Limpieza mecánica:** 4 ficheros, de 258 a 210 líneas de comentario.
- **A mano:**
  - 10 docblocks borrados: en `AtencionesPersona`, la propiedad `$modalAtencionAbierto`, `puedeCrearAtencion()`, `cerrarModalAtencion()` y `render()`; `newFactory()` de `RegistroAtencion`; `create()` y `viewAny()` de la policy; y los tres del provider.
  - 3 resúmenes que repetían el nombre: «Ciudadano titular de la atención.», «Prestación del catálogo vinculada a la atención.» y «Determina si el usuario puede ver un registro de atención concreto.» (en `view()` se queda la regla del autor y de `atencion.leer_ajeno`).
  - Las descripciones de relleno de tres `@var` («Tabla de la base de datos», «Campos asignables en masa», «Conversiones de tipo»); las etiquetas se quedan.
  - 4 `@param` triviales («Usuario autenticado.», «Registro de atención a consultar.», «Profesional que atiende.»).
  - Se quedan las propiedades de Livewire que dicen algo (formato `Y-m-d`, qué es demanda y qué respuesta, por qué `$titularAutorizado` no se serializa), los `@throws`, RN-15, RN-16, PG-3 y la cita atendida frente a la generada.
- **Dudas (regla 4):** `DS-2026-12-09-05`. El docblock de `RegistroAtencion::crearDesdeOrigen()` dice que lo llama el módulo Centro, pero fuera de su test no lo llama nadie. Lo he dejado como estaba, con sus `@param`.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>`: «CI-08: OK (5 ficheros, tokens idénticos)». Además, `git diff -U0` del módulo sin ninguna línea que no sea de comentario o en blanco. CI-09: `rg -n "@return\s+void" Modules/Atencion/app`, sin resultados.
- **Test:** `Modules/Atencion/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-29), con el ayudante `ComentariosDeRelleno`: ningún `@return void` y ninguno de cinco patrones de relleno del módulo. Negativo comprobado: con los ficheros de `app/` anteriores (`git stash`), el test falla («Si el formulario de nueva atención está abierto.», «Ciudadano titular de la atención.», «`@var string` Tabla de la base de datos», los `@return void`, entre otros).
- **Tests en local:** una tanda de 7 ficheros con `--parallel` (configuración temporal con la lista): TF-QC-29, los dos del módulo (`RegistroAtencionTest`, `ElegirTipoAtencionTest`) y los que montan las atenciones de la ficha o vinculan citas (`VinculaCitaTest`, `InterfazCitasTest`, `FichaAtencionTest`, `UsuarioSinCentroTest`). Resultado: 66 tests en verde (4 min 24 s).
- **Calidad:** PHPStan de `Modules/Atencion`, sin errores; el módulo no tiene baseline propio. CI-05: ninguna línea nueva en el baseline. Pint, limpio.
- **CI (`5372ed8`):** «Calidad de código» en verde sobre `5372ed8` (run `48303067697`).

## 2026-12-09 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Organización; limpieza por módulos, paso 10)

Área: `Modules/Organizacion/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 10 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 a 9.

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Organizacion/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 9 ficheros | 803 | 751 |
  | Líneas de comentario | 373 | 321 |
  | `@return void` | 1 | 0 |
  | `@param` | 14 | 13 |
  | Docblocks | 59 | 56 |

  Por carpeta, las líneas de comentario: Models 256 → 214, Services 102 → 101, Providers 15 → 6.
- **Commit:** uno, como pide la tabla (8 ficheros de `app/` cambiados de 9, más el test).
- **Limpieza mecánica:** 2 ficheros (el único `@return void` y un `@return` igual a la firma), de 373 a 369 líneas de comentario.
- **A mano:**
  - 3 docblocks borrados en el provider (`$moduleName`, `register()`, `boot()`).
  - 13 resúmenes de relaciones y scopes que conservan sus etiquetas («Distrito al que pertenece el barrio.», «Secciones censales del distrito.», «Filtra únicamente los barrios activos.», «Filtra por tipo de configuración.»).
  - Un `@param` trivial («`$clave` Clave de configuración», en `set()`); se queda el de `get()`, que da un ejemplo.
  - Se quedan las descripciones de las clases, las constantes que explican su valor (prefijo INE, TTL de 24 horas), los `@return` con descripción, los `@throws` y los comentarios en línea con un porqué (`NUM_BAR` del fichero oficial, el BOM, `Cache::memo()`).
- **Dudas (regla 4):** ninguna en este módulo; no se abre `DS`.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>`: «CI-08: OK (8 ficheros, tokens idénticos)». Además, `git diff -U0` del módulo sin ninguna línea que no sea de comentario o en blanco. CI-09: `rg -n "@return\s+void" Modules/Organizacion/app`, sin resultados.
- **Test:** `Modules/Organizacion/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-28), con el ayudante `ComentariosDeRelleno`: ningún `@return void` y ninguno de cuatro patrones de relleno del módulo. Negativo comprobado: con los ficheros de `app/` anteriores (`git stash`), el test falla con 13 hallazgos («Distrito al que pertenece el barrio.», «Filtra únicamente los colectivos activos.», el `@return void` de `Configuracion`, entre otros).
- **Tests en local:** una tanda de 9 ficheros con `--parallel` (configuración temporal con la lista): TF-QC-28, `ConfiguracionTest` (el único otro test del módulo), `DatosInicialesSeederTest` y los de Centro que cargan y usan distritos, barrios y secciones (`AmbitoTerritorialTest`, `AmbitoCoberturaTest`, `AmbitoTerritorialInterfazTest`, `AsignacionCentroTest`, `GeocodificacionCodigosTest`, `UnidadesTerritorialesTest`). Resultado: 40 tests en verde (2 min).
- **Calidad:** PHPStan de `Modules/Organizacion`, sin errores; el baseline del módulo no tiene entradas de PHPDoc. CI-05: ninguna línea nueva en el baseline. Pint, limpio.
- **CI (`57f8931`):** «Calidad de código» en verde sobre `57f8931` (run `48300743519`).

## 2026-12-09 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Usuarios; limpieza por módulos, paso 9)

Área: `Modules/Usuarios/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 9 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 a 8.

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Usuarios/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 19 ficheros | 2 235 | 2 022 |
  | Líneas de comentario | 973 | 760 |
  | `@return void` | 8 | 0 |
  | `@param` | 71 | 14 |
  | Docblocks | 131 | 122 |

  Por carpeta, las líneas de comentario: Models 436 → 372, Policies 198 → 141, Services 198 → 127, Observers 56 → 48, Traits 35 → 35, Providers 19 → 9, Console 18 → 15, Rules 13 → 13.
- **Commit:** uno, como pide la tabla (16 ficheros de `app/` cambiados de 19, más el test).
- **Limpieza mecánica** (`@return void`, `@param`/`@return`/`@var` sin descripción con el tipo de la firma, docblocks vacíos): 9 ficheros, de 973 a 895 líneas de comentario.
- **A mano:**
  - 38 `@param` con descripción trivial: «Usuario autenticado.» (en `HistoriaSocialPolicy`), «Historia social consultada.», «Usuario destinatario.», «Rol asignado.», «Asignación creada.», «Quien desactiva.», «Obligatorio.» (como en Centro). Se quedan los que dicen algo: «Profesional inactivo», «Asignación pendiente de aprobación», «APROBACION_PREVIA o ALERTA_SUPERVISADA», «Profesional elegido en el formulario» y los de tipo genérico.
  - 9 docblocks borrados: `handle()`, `$moduleName`, `register()`/`boot()` del provider, el constructor de `AsignacionRolesService`, `viewAny()` de `HistoriaSocialPolicy` y tres constantes de permiso que repetían su valor («Permiso requerido para consultar una Historia Social.»; se queda el de `historia.eliminar`, que aclara que es baja lógica).
  - 15 resúmenes de relaciones y scopes que conservan sus etiquetas («Profesionales con este cargo.», «Solo cargos activos.», «Rol de Spatie asignado.», «Registros pendientes de aprobación.»). Las cuatro etiquetas con entrada en el baseline (`HasMany<Profesional>` de `Cargo`, `TipoRelacionProfesional` y `Titulacion`, y `HasOne<User>` de `Profesional`) siguen tal cual; las tres primeras quedan en una línea.
  - Un comentario en línea que repetía lo que hace el bloque siguiente («Registrar Policies de autorización del módulo.»); el que explica por qué las policies viven ahí se queda.
  - Se quedan los separadores de sección, el `//` del `register()` vacío (quitarlo invitaría a Pint a reescribir el cuerpo), los pasos numerados de las policies y del observer, los `@throws` y todos los comentarios en línea que dan un porqué (RN-17, RN-20, F3-3, B19, `chk_alertas_destinatario`).
- **Dudas (regla 4):** ninguna en este módulo; no se abre `DS`.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>`: «CI-08: OK (16 ficheros, tokens idénticos)». Además, `git diff -U0` del módulo sin ninguna línea que no sea de comentario o en blanco. CI-09: `rg -n "@return\s+void" Modules/Usuarios/app`, sin resultados.
- **Test:** `Modules/Usuarios/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-27), con el ayudante `ComentariosDeRelleno`: ningún `@return void` y ninguno de cinco patrones de relleno del módulo. Negativo comprobado: con los ficheros de `app/` anteriores (`git stash`), el test falla con 29 hallazgos («Ejecuta el comando.», «Profesionales con este cargo.», «`@param string $rol` Nombre del rol.», entre otros).
- **Tests en local:** una tanda de 15 ficheros con `--parallel` (configuración temporal con la lista): TF-QC-27 y 14 de los 17 del módulo (fuera `CatalogoCargosSeederTest`, `AlertasSistemaWidgetTest` y `UnidadOrganizativaTest`, que no ejercitan lo tocado y quedan para la suite nocturna). Resultado: 76 tests en verde (2 min 54 s).
- **Calidad:** PHPStan de `Modules/Usuarios`: solo los dos `trait.unused` de `TieneRoles` y `TieneUO`, propios del análisis por módulo (los traits se usan en `App\Models\User`; ver «Análisis estático» en las instrucciones del proyecto). CI-05: ninguna línea nueva en el baseline. Pint, limpio.
- **CI (`0d8373b`):** «Calidad de código» en verde sobre `0d8373b` (run `48298925925`).

## 2026-12-09 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Mensajes; limpieza por módulos, paso 8)

Área: `Modules/Mensajes/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 8 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 a 7.

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Mensajes/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 33 ficheros | 3 855 | 3 482 |
  | Líneas de comentario | 1 428 | 1 055 |
  | `@return void` | 36 | 0 |
  | `@param` | 86 | 37 |
  | Docblocks | 221 | 202 |

  Por carpeta, las líneas de comentario: Livewire 497 → 317, Models 339 → 297, Services 322 → 251, Http 114 → 81, Enums 71 → 61, Exceptions 28 → 10, Policies 28 → 17, Jobs 15 → 15, Providers 14 → 6.
- **Commit:** uno, como pide la tabla (25 ficheros de `app/` cambiados de 33, más el test).
- **Limpieza mecánica** (`@return void`, `@param`/`@return`/`@var` sin descripción con el tipo de la firma, docblocks vacíos): 18 ficheros, de 1 428 a 1 246 líneas de comentario.
- **A mano:**
  - 40 `@param` con descripción trivial: «ID del usuario.», «ID de la alerta.», «ID del hilo.», «Servicio de ciclo de vida de alertas.», «Servicio de mensajería.», «IP de origen.», «Título del aviso.», «Usuario autenticado.». Se quedan los que dicen algo: «Pestaña pedida por la ruta», «ID del aviso» (no es una alerta), «ID de la parte escalada», «Destinatario que reconoce», «Alerta vencida», «Alerta dirigida a un colectivo», «Valor de TipoContextoMensaje», «Resolutor de contextos (con su autorización)», los que dan el rol en la conversación («Usuario que inicia la conversación») y los de tipo genérico.
  - 19 docblocks borrados: los `render()`, `register()`/`boot()` y el constructor de `AlertaService` («Inyecta el servicio de horario laboral.»), la etiqueta y el tono de los enums, y propiedades de Livewire de una línea («Panel visible.», «Filtro por UO.», «Asunto del mensaje.», «Título del aviso.»).
  - 13 resúmenes de relaciones, scopes y métodos que conservan sus etiquetas («Usuario que envió el mensaje.», «Participantes del hilo de conversación.», «Filtra alertas en estado pendiente.», «Opciones de visibilidad disponibles.», el constructor de `EnlaceOrigenAlerta`). Se queda la etiqueta `@return HasOne<Mensaje>` de `MensajeHilo::ultimoMensaje()`, que tiene entrada en el baseline.
  - Cuatro comentarios en línea que contaban la línea siguiente («Registrar componentes Livewire del módulo», «Crear los dos participantes del hilo», «Marcar como leído al abrir») y un separador de sección repetido dos veces seguidas en `HorarioLaboralService`.
  - Se quedan los separadores de sección, los `@var` de propiedades y de `$listeners`, los `@throws` y los comentarios en línea que dan un porqué (concurrencia de las actualizaciones condicionadas, el `orWhere` agrupado, B10, B15, EP-7, L8).
- **Dudas (regla 4):** `DS-2026-12-09-04` (pendiente): cuatro comentarios de `ControlAlertasPage`, `NuevoAvisoSupervisor` y `AlertaService` que hablan del «rol de supervisión» o de «la UO del supervisor» cuando el código decide por permiso y policy con ámbito (B10). No se han tocado.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>`: «CI-08: OK (25 ficheros, tokens idénticos)». Además, `git diff -U0` del módulo sin ninguna línea que no sea de comentario o en blanco. CI-09: `rg -n "@return\s+void" Modules/Mensajes/app`, sin resultados.
- **Test:** `Modules/Mensajes/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-26), con el ayudante `ComentariosDeRelleno`: ningún `@return void` y ninguno de siete patrones de relleno del módulo. Negativo comprobado: con los ficheros de `app/` anteriores (`git stash`), el test falla con 52 hallazgos («Color del badge de estado de un destinatario de la alerta.», «Renderiza la pila de toasts.», «`@param int $usuarioId` ID del usuario.», entre otros).
- **Tests en local:** los 14 ficheros de test del módulo (incluido TF-QC-26) en una tanda con `--parallel` (configuración temporal con la lista): 137 tests en verde (4 min 18 s).
- **Calidad:** PHPStan de `Modules/Mensajes`, sin errores. La entrada del baseline sobre PHPDoc (`HasOne<Mensaje>` de `MensajeHilo::ultimoMensaje()`) sigue en su sitio: esa etiqueta no se ha tocado. CI-05: ninguna línea nueva en el baseline. Pint, limpio.
- **CI (`f69575e`):** «Calidad de código» en verde sobre `f69575e` (run `48296532829`).

## 2026-12-09 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Supervisión; limpieza por módulos, paso 7)

Área: `Modules/Supervision/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 7 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 a 6.

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Supervision/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 17 ficheros | 4 676 | 4 169 |
  | Líneas de comentario | 1 649 | 1 142 |
  | `@return void` | 75 | 0 |
  | `@param` | 74 | 31 |
  | Docblocks | 296 | 273 |

  Por carpeta, las líneas de comentario: Http 1 573 → 1 084, Services 53 → 43, Providers 12 → 6, Support 11 → 9.
- **Commit:** uno, como pide la tabla (los 17 ficheros de `app/`, más el test).
- **Limpieza mecánica** (`@return void`, `@param`/`@return`/`@var` sin descripción con el tipo de la firma, docblocks vacíos): 13 ficheros, de 1 649 a 1 180 líneas de comentario (7 docblocks se quedaron vacíos y se borraron).
- **A mano:**
  - 16 docblocks borrados: los `render()` («Renderiza la pantalla de inicio.», «Pinta la bandeja.», «Pinta el selector.»), `usuario()`, `register()`/`boot()` del provider y acciones que repiten el método («Muestra los inscritos de una sesión.», «Abre el modal de alta de profesional.», «Centro de los casos.»).
  - Un resumen que repetía el nombre y conserva sus etiquetas (`profesionalesPorIds()`), y tres `@param` triviales («`$salaId` ID de la sala a eliminar.», «`$uoId` ID de la Unidad Organizativa», dos veces).
  - Se quedan los separadores de sección (bien puestos), las descripciones de las propiedades de Livewire que dicen para qué sirven o sus valores («lista | formulario», «vacío = todos», «Y-m-d»), los `@var` en línea, los `@throws` y todos los comentarios en línea (RN-19, RN-20, RN-22, F6-5, EP-1, EA-3, D-1).
- **Dudas (regla 4):** `DS-2026-12-09-03` (pendiente): el resumen de `centroDelSupervisor()` en `ActividadesPage` y `ConfiguracionCentroPage` habla de «la primera UO activa», pero el método devuelve el centro supervisado (activo o elegido en el selector). No se ha tocado.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>`: «CI-08: OK (17 ficheros, tokens idénticos)». Además, `git diff -U0` del módulo sin ninguna línea que no sea de comentario o en blanco. CI-09: `rg -n "@return\s+void" Modules/Supervision/app`, sin resultados.
- **Test:** `Modules/Supervision/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-25), con el ayudante `ComentariosDeRelleno`: ningún `@return void` y ninguno de cuatro patrones de relleno del módulo. Negativo comprobado: con los ficheros de `app/` anteriores (`git stash`), el test falla con 30 hallazgos («Renderiza la pantalla de aprobaciones.», «Pinta la lista.», «Registra los servicios singleton del módulo.», «`@param int $uoId` ID de la Unidad Organizativa», entre otros). En la primera pasada el test encontró un segundo «ID de la Unidad Organizativa» que la revisión había pasado por alto; se quitó.
- **Tests en local:** una tanda de 15 ficheros con `--parallel` (configuración temporal con la lista): TF-QC-25, los cinco del módulo (`OrdenacionTablasTest`, `DetalleAccesoSupervisionTest`, `ContadorDerivacionesTest`, `SupervisionTest`, `CasosProfesionalTest`) y nueve de otros módulos que montan sus pantallas (`BandejaAsignacionesTest`, `BandejaDerivacionesTest`, `CicloVidaActividadTest`, `ParametrosComunitariosTest`, `ActivacionTest`, `ReactivarUsuarioTest`, `ResolucionRolesTest`, `PerfilHorarioPorDefectoTest`, `CentroTrabajoInterfazTest`). Resultado: 124 tests en verde (6 min 21 s).
- **Calidad:** PHPStan de `Modules/Supervision`, sin errores. Ninguna de las 11 entradas del baseline es de PHPDoc; CI-05: ninguna línea nueva en el baseline. Pint, limpio.
- **CI (`2e454bf`):** «Calidad de código» en verde sobre `2e454bf` (run `48292816539`).

## 2026-12-09 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Ciudadanía; limpieza por módulos, paso 6)

Área: `Modules/Ciudadania/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 6 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 a 5.

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Ciudadania/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 30 ficheros | 5 853 | 5 266 |
  | Líneas de comentario | 2 112 | 1 525 |
  | `@return void` | 71 | 0 |
  | `@param` | 139 | 66 |
  | Docblocks | 339 | 314 |

  Por carpeta, las líneas de comentario: Http 1 197 → 784, Services 419 → 325, Models 371 → 327, Support 76 → 53, Contracts 20 → 20, Providers 15 → 9, Enums 14 → 9.
- **Commit:** uno, como pide la tabla (24 ficheros de `app/` cambiados de 30, más el test).
- **Limpieza mecánica** (`@return void`, `@param`/`@return`/`@var` sin descripción con el tipo de la firma, docblocks vacíos): 19 ficheros, de 2 112 a 1 631 líneas de comentario.
- **A mano:**
  - 36 `@param` con descripción trivial: «`$usuario` Usuario que actúa.» (nueve, en los servicios de relaciones y de unidad de convivencia), «`$ciudadano` Persona.», «`$hoy` Fecha de referencia.» (se queda el que añade «para los tests»), «`$implicacion` Implicación funcional requerida.», «`$valor` Email original.», «`$ciudadanoId` ID del ciudadano que se incorpora.», «`$score` Score de similitud.», «`$mensaje` Aviso para el usuario.». Se quedan los que dicen algo: «Persona ya autorizada», «Membresía», «Persona conviviente», los formatos («d/m/Y; null en menores o sin dato», «psh | vvg | representante | otra») y los `@param` con tipo genérico.
  - 25 docblocks borrados: `render()` («Renderiza el bloque.», «Pinta el campo.»), `usuario()` («Usuario autenticado.»), `register()`/`boot()` del provider, la etiqueta del enum, propiedades de una palabra («Persona.», «Titular.», «Superficies admitidas.») y acciones que repiten el método («Cierra el modal de gestión.», «Vacía el formulario del modal.», «Despliega o pliega el historial de relaciones cerradas.»).
  - 3 resúmenes de relación o scope que conservan sus etiquetas («Ciudadano titular del identificador.», «Tipo de relación asociado al vínculo.», «Filtra tipos activos.»).
  - Se quedan los separadores de sección (bien puestos, como en Centro), los `@var` de `$table`, `$fillable` y `$casts`, los `@var User` en línea que guían a PHPStan, los `@throws` y todos los comentarios en línea (todos dan un porqué o una regla: VVG y principio 4.1, RN-15, RN-18, C7, B11, EP-6).
- **Dudas (regla 4):** `DS-2026-12-09-02` (pendiente): cuatro comentarios de `FichaCiudadanoPage`, `CabeceraPersona` y `AltaCiudadano` que explican la decisión por un rol (y por un middleware `role:intervencion` que ya no existe en ninguna ruta), cuando el código decide por policy. No se han tocado.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>`: «CI-08: OK (24 ficheros, tokens idénticos)». Además, `git diff -U0` del módulo sin ninguna línea que no sea de comentario o en blanco. CI-09: `rg -n "@return\s+void" Modules/Ciudadania/app`, sin resultados.
- **Test:** `Modules/Ciudadania/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-24), con el ayudante `ComentariosDeRelleno`: ningún `@return void` y ninguno de seis patrones de relleno del módulo. Negativo comprobado: con los ficheros de `app/` anteriores (`git stash`), el test falla con 45 hallazgos («Etiqueta legible para mostrar en backoffice.», «Pinta el bloque.», «`/** Persona. */`», «`@param User $usuario` Usuario que actúa.», entre otros).
- **Tests en local:** una tanda de 15 ficheros con `--parallel` (configuración temporal con la lista): TF-QC-24 y `AbrirFichaPorRolTest`, `Bloqueantes/` `ProteccionPersonaTest` y `SupervisionEnLaFichaTest`, `CabeceraPersonaTest`, `ConsultaBasica/` `ProtegidosConsultaBasicaTest` y `RelacionesAltaTest`, `Livewire/` `AltaCiudadanoTest`, `DomicilioCallejeroTest`, `FichaAtencionTest`, `FichaCiudadanoPageTest`, `RelacionesCiudadanoTest` y `RelacionesYUnidadConvivenciaTest`, `TipoRelacionTest` y `UnidadConvivenciaTest`. Resultado: 166 tests en verde (7 min 36 s). Los otros cuatro ficheros del módulo (`EstadoHistoriaTest`, `FichaPorRolTest`, `PermisosConsultaBasicaTest`, `LayoutTramitacionTest`) quedan para la suite nocturna.
- **Calidad:** PHPStan de `Modules/Ciudadania`, sin errores. Las dos entradas del baseline no son de PHPDoc; CI-05: ninguna línea nueva en el baseline. Pint, limpio.
- **CI (`b6f926c`):** «Calidad de código» en verde sobre `b6f926c` (run `48289993298`).

## 2026-12-09 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Prestaciones; limpieza por módulos, paso 5)

Área: `Modules/Prestaciones/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 5 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 a 4.

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Prestaciones/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 36 ficheros | 5 044 | 4 202 |
  | Líneas de comentario | 1 961 | 1 121 |
  | `@return void` | 70 | 0 |
  | `@param` | 256 | 75 |
  | Docblocks | 295 | 259 |

  Por carpeta, las líneas de comentario: Services 760 → 417, Models 505 → 364, Http 419 → 208, Policies 98 → 36, Enums 90 → 38, Data 53 → 39, Providers 21 → 11, Console 15 → 8.
- **Commit:** uno, como pide la tabla (35 ficheros de `app/` cambiados de 36, más el test).
- **Limpieza mecánica** (`@return void`, `@param`/`@return`/`@var` sin descripción con el tipo de la firma, docblocks vacíos): 29 ficheros, la mayor parte de la bajada (de 1 961 a 1 294 líneas de comentario).
- **A mano:**
  - `@param` con descripción trivial: «`$descripcion` Descripción.», «`$fecha` Fecha de la incidencia / de la actualización.», «`$resolucion` Resolución, si la hay.», «`$usuario` Usuario.», «`$documento` Documento disponible.», «`$prestacion` Prestación.», «`$actor` Usuario que hace el cambio.», «`$propiedad` Propiedad que ha cambiado.», y los `@param Prestacion $prestacion` sobre una firma `self`. Se quedan los que dicen algo: precondiciones («Debe ser de vía directa y ofrecerse en el centro», «En borrador», «Enviada»), qué significa `null` («null si llegó del gestor», «null = centro activo del usuario»), obligatoriedad condicionada y las claves de catálogo.
  - 36 docblocks borrados: etiquetas y tonos de los enums, `Inyecta las dependencias.`, `Nombre del adaptador.`, `Factoría del modelo.`, `Solo created_at.`, `handle()`, `register()`/`boot()` del provider, `booted()` de los modelos, habilidades de policy que repiten el nombre («Ver la prestación de la persona.», «Ver la solicitud y su historial.») y acciones de Livewire que repiten el método («Cambia de pestaña.», «Toma la solicitud.», «Abre el selector.», «Pinta la bandeja.»).
  - 31 resúmenes de relaciones, scopes y propiedades calculadas que conservan sus etiquetas (`BelongsTo<…>`, `Builder<static>`, `Collection<…>`): «Prestación del catálogo.», «Usuario que hizo el cambio.», «Historial de estados.», «Filtra prestaciones activas.», «Solo las de un estado.». Se quedan los que dicen algo más que el nombre: «sin scope: el acceso lo decide la policy», «resuelta al pasar a bandeja», «no es asignación, RN-03», «del más antiguo al más reciente», «Ciudadano, para la auditoría».
  - Los separadores `// Relaciones` y `// Scopes` de `Prestacion`: el de «Relaciones» estaba encima de `verificarAcceso()`, un método de validación, y despistaba. (En Centro se dejaron porque estaban bien puestos.)
  - Se quedan los `@throws`, los `@var` de `$signature`, `$table`, `$fillable` y `$casts`, todos los comentarios en línea (todos dan un porqué: R1, SD-4, SD-7, B13, L3, fase 4/6) y las descripciones de las clases.
- **Dudas (regla 4):** `DS-2026-12-09-01` (pendiente): el resumen de `PrestacionPersona::origen()` no cuenta la inscripción en una actividad (fase 6) como origen; no se ha tocado.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>`: «CI-08: OK (35 ficheros, tokens idénticos)». Además, `git diff -U0` del módulo sin ninguna línea que no sea de comentario o en blanco. CI-09: `rg -n "@return\s+void" Modules/Prestaciones/app`, sin resultados.
- **Test:** `Modules/Prestaciones/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-23), con el ayudante `ComentariosDeRelleno`: ningún `@return void` y ninguno de siete patrones de relleno del módulo. Negativo comprobado: con los ficheros de `app/` anteriores (`git stash`), el test falla con 44 hallazgos (los `@return void` de 29 ficheros y, entre otros, «Etiqueta para la interfaz.», «Inyecta las dependencias.», «// Relaciones», «`@param User $usuario` Usuario.»).
- **Tests en local:** los 15 ficheros de test del módulo (incluido TF-QC-23) en una tanda con `--parallel` (configuración temporal con la lista): 101 tests en verde (4 min 20 s).
- **Calidad:** PHPStan de `Modules/Prestaciones`, sin errores. Las entradas del baseline sobre PHPDoc (`@property` de `$modalidades` y `$poblacion_destinataria`, `HasMany<…, self>` de `tiposCentro()` y `BelongsTo<…, self>` de `PrestacionTipoCentro::prestacion()`) siguen en su sitio: esas etiquetas no se han tocado. CI-05: ninguna línea nueva en el baseline. Pint, limpio.
- **CI (`f66f321`):** «Calidad de código» en verde sobre `f66f321` (run `48286493735`).

## 2026-12-08 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Centro; limpieza por módulos, paso 4)

Área: `Modules/Centro/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 4 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 a 3.

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Centro/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 65 ficheros | 9 028 | 7 896 |
  | Líneas de comentario | 3 738 | 2 606 |
  | `@return void` | 48 | 0 |
  | `@param` | 359 | 125 |
  | Docblocks | 485 | 459 |

  Por carpeta, las líneas de comentario: Models 1 796 → 1 409, Services 1 294 → 864, Policies 314 → 114, Enums 115 → 65, Support 70 → 56, Traits 50 → 37, Data 38 → 26, Console 26 → 15, Providers 18 → 14, Listeners 17 → 6.
- **Commits:** dos, como pide la tabla: `Services` (14 ficheros cambiados de 16, `8fa6b921`) y el resto (47, con el test; `293e8185`).
- **Limpieza mecánica** (`@return void`, `@param`/`@return`/`@var` sin descripción con el tipo de la firma, docblocks vacíos): la mayor parte de la bajada, sobre todo en las policies y los modelos.
- **A mano:**
  - `@param` con descripción cuyo tipo coincide con el nativo: de 113, fuera 48 que solo repetían tipo o nombre («`$centro` Centro.», «`$tipo` Clase de elemento.», «`$actor` Usuario que lo crea.», «`$fecha` Fecha de referencia.», «`$motivo` Obligatorio.»). Se quedan los que dicen algo: precondiciones («debe estar activo», «debe ser de libre elección», «ya guardada»), qué significa `null` («sin actor, proceso del sistema», «Null si la resolvió el sistema»), qué queda en la versión, los formatos («HH:MM», «'tipo' | 'centro'») y las citas (F6-4, §9).
  - 22 docblocks borrados: habilidades de policy que repiten el nombre («Ver el listado de centros.», «Crear un tipo.», «Dar de alta un centro.»), etiquetas y tonos de los enums, constructores («Arranca con el cálculo de centros del usuario.», «Construye el aviso con el centro que pide la inscripción.»), `handle()` y fábricas de resultado («Resultado con un único centro.»).
  - 74 resúmenes de relaciones, scopes y setters que conservan sus etiquetas (`BelongsTo<…>`, `Builder<self>`, `callable(…): void`): «Centro al que pertenece esta sala.», «Usuario que lo anuló.», «Filtra plazas con estado libre.», «Inyecta el aviso de sesión cancelada.». Se quedan los que dicen algo más que el nombre: «mutuamente excluyente con red», «(null si fue automática)», «vigentes y dadas de baja», «sin filas, todas», los que citan una RN.
  - Un comentario en línea que repetía el docblock del constructor (`PrescripcionService`).
  - Se quedan los `@throws`, los `@var` de `$signature`, `$table`, `$fillable` y `$casts`, los separadores de sección de los modelos y las habilidades de policy con su regla (`view` con D1.8, `darDeBaja` con RN-11, `excluirCatalogo` con RN-08, `delete` «no se borran: solo se dan de baja»).
- **Dudas (regla 4):** ninguna en este módulo; no se abre `DS`.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>` antes de cada commit: «CI-08: OK (14 ficheros, tokens idénticos)» en `Services` y «CI-08: OK (47 ficheros, tokens idénticos)» en el resto. CI-09: `rg -n "@return\s+void" Modules/Centro/app`, sin resultados.
- **Test:** `Modules/Centro/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-22), con el ayudante `ComentariosDeRelleno`: ningún `@return void` y ninguno de diez patrones de relleno del módulo (uno, el de los `@param` cuya descripción es solo «Centro.», «Tipo.», «Fecha.», «Obligatorio.», «Usuario que lo crea.»…); antes de la limpieza, cada patrón encontraba entre 1 y 31 casos. Negativo comprobado: con los `Plaza.php` y `TipoCierre.php` anteriores, el test falla con «Filtra plazas con estado» y «Etiqueta legible.».
- **Tests en local:** una tanda de 15 ficheros con `--parallel` (configuración temporal con la lista): `Asignacion/AsignacionCentroTest`, `Actividades/` `CicloVidaActividadTest`, `InscripcionLibreTest`, `InscripcionPrescripcionTest` y `AforoTest`, `PrescripcionTest`, `AmbitoTerritorialTest` y `TipoCentro/` `TipoCentroTest`, `CentroTipoTest`, `ConfiguracionEfectivaTest`, `HorarioCalendarioTest`, `AnularCierreTest`, `CatalogoEfectivoTest`, `PermisosTest` y `MigracionTipoCentroTest`. Resultado: 81 tests en verde (3 min 58 s). TF-QC-22, aparte: en verde.
- **Calidad:** PHPStan de `Modules/Centro`, sin errores. Las dos entradas del baseline sobre PHPDoc (`@property $geojson` de `AmbitoTerritorial` y `@param $resolver` de `PrescripcionService`) siguen en su sitio: esas etiquetas no se han tocado. CI-05: ninguna línea nueva en el baseline. Pint, limpio.
- **CI (`293e818`):** «Calidad de código» en verde sobre `293e818` (run `48190068986`).

## 2026-12-08 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Documentos; limpieza por módulos, paso 3)

Área: `Modules/Documentos/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 3 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el de los pasos 1 y 2.

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Documentos/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 80 ficheros | 9 805 | 8 590 |
  | Líneas de comentario | 3 836 | 2 621 |
  | `@return void` | 66 | 0 |
  | `@param` | 380 | 194 |
  | Docblocks | 565 | 496 |

  Por carpeta, las líneas de comentario: Services 1 493 → 1 142, Models 807 → 596, Http 681 → 328, Policies 213 → 102, Enums 151 → 96, Contracts 145 → 90, Support 127 → 113, Exceptions 85 → 71, Console 57 → 38, Providers 32 → 19, Data 24 → 18, Observers 21 → 8.
- **Commits:** dos, como pide la tabla: `Services` (22 ficheros) y el resto (47, con el test).
- **A diferencia de Intervención y Agenda**, casi todos los `@param` de Documentos llevaban descripción, así que la limpieza mecánica no los quitaba. Se revisaron a mano los 345 `@param` con descripción cuyo tipo coincide con el nativo: fuera 179 que solo repetían tipo o nombre («`$informe` Informe.», «`$usuario` Usuario autenticado.», «`$plan` Plan.», los de los constructores como «Resolutor de estilos.» o «Almacén de objetos cifrados.»). Se quedan los que dicen algo: qué significa `null` («null = disco actual», «null = todo el documento»), precondiciones («ya validado y analizado por el antivirus», «Quien aprueba; debe ser adm_sistema»), formatos («inline o attachment», «2 o 3»), el porqué («Para regenerar el PDF que se firmó») y los de `mixed`.
- **A mano, además:**
  - 71 docblocks que solo repiten el nombre (borrados, o reducidos a la línea que dice algo): los constructores («Crea el servicio.», «Inyecta el almacén y el cifrador.»), las etiquetas y tonos de los enums, los `render()`, `register()`/`boot()` del provider, `ver` de `PisoFirmadoPolicy` y `view` de `DocumentoPolicy`, `esBorrador`/`estaFirmado`/`estaAnulado`, `metodo()` de los firmadores (ya documentado en el contrato), los `usuario()` de Livewire («Usuario autenticado.») y propiedades y acciones de Livewire como «Modal de subida abierto.», «Abre el modal de subida.» o «Ciudadano de la ficha.».
  - 38 resúmenes de relaciones, scopes, constructores de excepciones e interfaces («Usuario que subió la versión.», «Filtra los informes en estado borrador.», «Crea el rechazo a partir de su código de motivo.», «Guarda un objeto cifrado.»), que conservan sus etiquetas (`@return BelongsTo<…>`, `Builder<self>`, `@param` con descripción, `@throws`). Se quedan los que dicen algo más que el nombre: «Todas las versiones, de la más reciente a la más antigua.», «Versión vigente (como mucho una, garantizado por índice parcial único).», «Retenciones activas a fecha actual.», «Acta levantada al aprobar la propuesta.».
  - Un comentario en línea que repetía la línea siguiente (`ResolverFuentesInforme`, «Solo en el contexto de un encargo»).
  - Se quedan las habilidades de policy que llevan su regla (`subir` «(o sustituir)», `crear` con F5-3, `firmar` y `anular` «el autor, sobre su…»), los `@throws`, los `@var` de las propiedades sin tipo nativo (`$signature`, `$table`, `$fillable`, `$casts`) y los separadores de sección de los modelos y de `DocumentosCiudadano`.
- **Dudas (regla 4):** `DS-2026-12-08-01` (pendiente): cuatro comentarios de `ResolverFuentesInforme::construirMapaValores()` dan como motivo de los merge tags a «—» módulos que ya existen (Intervención, la relación usuario → centro). Lo pendiente sigue siendo verdad (BACKLOG), el porqué no; se han dejado sin tocar.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>` antes de cada commit: «CI-08: OK (22 ficheros, tokens idénticos)» en `Services` y «CI-08: OK (47 ficheros, tokens idénticos)» en el resto. CI-09: `rg -n "@return\s+void" Modules/Documentos/app`, sin resultados.
- **Test:** `Modules/Documentos/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-21), con el ayudante `ComentariosDeRelleno`. Comprueba que no queda ningún `@return void` y ninguno de diez patrones de relleno del módulo (uno de ellos, el de los `@param` cuya descripción es solo «Usuario.», «Informe.», «Documento.», «Plan.», «Petición.»…); antes de la limpieza, cada patrón encontraba entre 1 y 51 casos. Negativo comprobado: con el `Informe.php` anterior, el test falla con «Indica si el informe está en borrador.» y «Filtra los informes en estado borrador.».
- **Tests en local:** una tanda de 15 ficheros con `--parallel` (configuración temporal con la lista): `AccesoDocumentoTest`, `AlmacenamientoCifradoTest`, `CicloVidaDocumentoTest`, `DocumentosCiudadanoTest`, `DocumentosPropiosTest`, `IngestaDocumentoTest`, `RetencionDestruccionTest`, `VinculosDocumentoTest`, `VariablesAuxiliaresTest`, `Bloqueantes/ClaveMaestraFicheroTest` e `Informes/` `FirmaInformeTest`, `HistorialInformesTest`, `NuevoInformeWizardTest`, `PisoFirmadoTest` y `ValidadorFirmaPdfTest`. Resultado: 119 tests en verde (7 min 40 s). TF-QC-21, aparte: en verde.
- **Calidad:** PHPStan de `Modules/Documentos`, sin errores (las diez entradas del baseline no son de PHPDoc; CI-05: ninguna línea nueva en el baseline). Pint, limpio.
- **CI (`da15818`):** «Calidad de código» en verde sobre `da15818` (run `48096687247`). Suite nocturna lanzada a mano sobre el mismo commit (run `48097113272`), en verde.
- **Decisiones de implementación:** los `@param` con descripción trivial se quitan aunque la limpieza mecánica no los toque: son el grueso del relleno de este módulo (179 de 380). Para ese criterio y para los resúmenes, el script de un solo uso que no se versiona ganó una acción «quitar solo el resumen y dejar las etiquetas».

## 2026-12-07 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Agenda; limpieza por módulos, paso 2)

Área: `Modules/Agenda/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 2 (`DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** El método es el del paso 1 (Intervención, entrada de abajo).

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Agenda/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 108 ficheros | 15 157 | 13 722 |
  | Líneas de comentario | 5 017 | 3 582 |
  | `@return void` | 110 | 0 |
  | `@param` | 488 | 207 |
  | Docblocks | 796 | 723 |

  Por carpeta, las líneas de comentario: Services 1 537 → 1 130, Livewire 1 523 → 1 082, Models 1 339 → 1 052, Enums 243 → 125, Policies 178 → 61, Observers 97 → 66, Jobs 58 → 35, Providers 24 → 17, Support 18 → 14.
- **Commits:** tres, como pide la tabla: `Services` (18 ficheros), `Livewire` (17) y el resto (41, con el test).
- **A mano:**
  - 52 resúmenes de una línea que solo repiten el nombre: las etiquetas y tonos de 17 enums («Etiqueta para la interfaz.», «Tono con que se pinta el estado.»), los `render()` («Renderiza la vista del componente.», «Pinta la página.»), los `mount()` que «inicializan el componente», `boot()` del provider, `create` y `verBandeja` de `SolicitudCitaPolicy`, `esModoBasico`/`esModoAvanzado` y propiedades como «Centro del cuadrante» o «Cita mostrada».
  - 50 resúmenes de relaciones y scopes de los modelos («Filtra slots de un centro.», «Usuario que creó la cita.», «Centro al que pertenece el horario.»), que conservan su `@return BelongsTo<…>` o `Builder<…>`. Se quedan los que dicen algo más que el nombre: «Filtra líneas no anuladas.» (`scopeActivas`), «Filtra excepciones vigentes a fecha de hoy.», «Filtra slots bloqueados para urgencias.», «Filtra citas pendientes de reasignación por no-show profesional.», «Profesional asignado a la línea.».
  - Se quedan las habilidades de policy que llevan su regla (`reprogramar`, `cancelarRetroactiva`, `citar` con RN-05 bis) y los `@property` de los modelos: cinco tienen entrada en el baseline (`missingType.iterableValue`) y no se han tocado.
- **CI-08:** `php scripts/calidad/ci08.php HEAD <ficheros del commit>` antes de cada commit; en total, «CI-08: OK (76 ficheros, tokens idénticos)».
- **Test:** `Modules/Agenda/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-20), con el ayudante `ComentariosDeRelleno` del paso 1. Comprueba que no queda ningún `@return void` y ninguno de diez patrones de relleno del módulo; antes de la limpieza, cada patrón encontraba entre 2 y 14 casos. Negativo comprobado: con el `Slot.php` anterior, el test falla con «Filtra slots de una fecha concreta.» y «Filtra slots disponibles.».
- **Tests en local:** una tanda de 15 ficheros con `--parallel`: TF-QC-20 y `UIAgendaSupervisorTest`, `InterfazCitasTest`, `AgendaCentro/AccionesTest`, `SlotsDisponibilidadTest`, `HorarioCentroTest`, `PerfilHorarioPorDefectoTest`, `EventoAgendaTest`, `CuadranteMesTest`, `CuadranteSupervisorTest`, `BusquedaHuecosTest`, `AjustesCuadranteTest`, `CitacionTest`, `SolicitudCitaTest` y `VinculaCitaTest`. Resultado: 143 tests en verde (13 min 30 s).
- **Calidad:** PHPStan de `Modules/Agenda`, sin errores (las cinco entradas de PHPDoc del baseline siguen casando: son `@property` que no se tocan; CI-05: ninguna línea nueva en el baseline). Pint, limpio.
- **CI (`f8eb6ef`):** «Calidad de código» en verde (run `47946784678`). Suite nocturna lanzada a mano sobre el mismo commit (run `47946803558`), en verde.
- **Decisiones de implementación:** como en el paso 1, una tanda local de 15 ficheros, y el módulo entero (48 ficheros de test) en la suite nocturna de GitHub, lanzada a mano tras el push. Al revisar la selección, se repusieron dos resúmenes de `VinculaCita` que sí dicen algo («marcado por defecto», «quita la cita pedida de la URL»), borrados por un error de numeración.

## 2026-12-07 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Intervención; limpieza por módulos, paso 1)

Área: `Modules/Intervencion/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`, paso 1 (aprobada por Francisco el 2026-12-03 11:48, registrada como `DS-2026-12-03-14`). **Sin cambios de conducta ni de código.** Antes, el paso 0: `vida/scripts/calidad/medir-comentarios.php` y `ci08.php` (`8fa155e`), que dan sobre Comunitaria las mismas cifras de su entrada del 2 dic (4 389 líneas, 1 143 de comentario, 319 docblocks, 69 `@param`).

- **Medición** (`php scripts/calidad/medir-comentarios.php Modules/Intervencion/app`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 135 ficheros | 22 493 | 19 946 |
  | Líneas de comentario | 8 724 | 6 177 |
  | `@return void` | 240 | 0 |
  | `@param` | 761 | 340 |
  | Docblocks | 1 289 | 1 172 |

  Por carpeta, las líneas de comentario: Http 3 720 → 2 400, Services 2 533 → 1 735, Models 1 951 → 1 713 (quedan los `@property` y los genéricos de las relaciones), Policies 271 → 156, Enums 156 → 104, Support 44 → 34, Providers 26 → 16, Queries 23 → 19.
- **Commits:** tres, como pide la tabla: `Http/Livewire` (40 ficheros), `Services` (38) y el resto (40, con el test).
- **Cómo:**
  1. Limpieza mecánica por tokens, con un script de un solo uso que no se versiona: fuera los `@return void`; los `@param` y `@return` sin descripción cuyo tipo es exactamente el nativo de la firma, resolviendo los nombres con los `use` del fichero (un `\Illuminate\…\Collection` frente a un `Collection` importado de otro sitio no cuenta como igual y se queda); los `@var T` sin descripción sobre una propiedad tipada igual (con descripción, queda solo la descripción); `@inheritDoc` solo; y los docblocks que se quedan vacíos (los de una línea se compactan a `/** … */`). Los `@var` de propiedades sin tipo nativo (`$table`, `$fillable`, `$casts`) se quedan.
  2. A mano, sobre la lista de los 528 docblocks de una línea y los 334 de resumen y etiquetas: 105 resúmenes de una línea que solo repiten el nombre (`render()` con «Renderiza la página/el componente/la sección», constructores con «Inyecta/Recibe las dependencias», `volverTexto()`, `label()` y `tono()` de los enums, `newFactory()` con «Factoría del modelo.», `viewAny`/`view` de las policies, `register()`/`boot()` del provider, los `updated*` con «Resetea la paginación…», propiedades como «Pestaña activa» o «Drawer abierto»), 33 resúmenes de relaciones y scopes de modelos («Plan al que pertenece este objetivo.», «Solo tipos activos.», «Usuario que cerró el encargo.»), que conservan su `@return BelongsTo<…>` o `Builder<self>`, y 6 de servicios y componentes con etiquetas («Crea un nuevo apunte.», «Cambia la vista activa.»).
  3. Se quedan los resúmenes que añaden algo: el estado o la restricción («Cierra el modal sin derivar.», «(la misma vista que desde la Historia)»), las reglas citadas (F3-3, RN-15, EA-4…), los formatos, los genéricos y formas de array, los `@property`, los `@throws` (también sin motivo, como en Comunitaria) y los `@var` en línea que guían a PHPStan. **Los comentarios `//` en línea no se tocan**: casi todos explican un porqué o citan una regla; los separadores de sección de `PlanPage`, `CiudadanoPage`, `RecursosPage` y `PrescribirRecursoModal` también se quedan. No se ha borrado ningún comentario dudoso, así que no hay `DS-…` de dudas.
- **CI-08:** `php scripts/calidad/ci08.php HEAD $(git diff --name-only -- Modules/Intervencion/app)`, ejecutado antes de cada commit: «CI-08: OK (40 ficheros, tokens idénticos)» (`Http/Livewire`), «CI-08: OK (38 ficheros, tokens idénticos)» (`Services`) y «CI-08: OK (40 ficheros, tokens idénticos)» (el resto); en total, 118 ficheros. Ningún `use` huérfano: Pint (`no_unused_imports`) no quitó ninguno.
- **Test:** `Modules/Intervencion/tests/Feature/ComentariosSinRellenoTest.php` (TF-QC-19). Comprueba que no queda ningún `@return void` en `Modules/Intervencion/app` (exacto) y ninguno de diez patrones de relleno que había en el módulo, tanto en un docblock de una línea como en uno de varias. Antes de la limpieza, cada patrón encontraba entre 2 y 15 casos. Negativo comprobado: con el `MisCasosPage.php` anterior, el test falla con su `@return void` y su «Resetea la paginación…». El recorrido de ficheros está en el ayudante nuevo `tests/Support/ComentariosDeRelleno.php`, para los pasos 2 a 13 (TF-QC-18 no se toca).
- **Tests en local:** una tanda de 15 ficheros con `--parallel` (configuración temporal con la lista de ficheros): TF-QC-19 y `CiudadanoPageTest`, `SeccionesPlanTest`, `HerramientasHistoriaTest`, `MisCasosPageTest`, `PlanPageTest`, `AgendaPageTest`, `AccesosExpedienteTest`, `EncargoServiceTest`, `RepartoCasosTest`, `BandejaAsignacionesTest`, `DerivacionTest`, `FichaPersonaTest`, `TipoFichaTest` y `VersionadoPlanTest`. Resultado: 176 tests en verde (7 min 56 s).
- **Calidad:** PHPStan de `Modules/Intervencion` y del ayudante, sin errores. El baseline de Intervención no tiene entradas sobre etiquetas PHPDoc, así que no se retira ninguna (CI-05: ninguna línea nueva en `vida/phpstan-baseline/`). Pint, limpio.
- **CI (`6977db3`):** «Calidad de código» en verde (run `47936431722`). Suite nocturna lanzada a mano sobre el mismo commit (run `47936449024`), en verde: 2 363 tests, 4 omitidos y 11 incompletos, sin fallos.
- **Decisiones de implementación:**
  - Los tests del módulo no se pasan enteros en local. La instrucción pide los 76 ficheros en tandas de 15, pero `CLAUDE.md` («Tests») prohíbe lanzar módulos enteros durante el día. CI-08 prueba que no cambia ningún token de código, así que en local va una tanda de 15 ficheros que cubre las tres carpetas, y el módulo entero se pasa en la suite nocturna de GitHub lanzada a mano tras el push.
  - La `DS` de la aprobación de Francisco se registra con la fecha de la respuesta (`DS-2026-12-03-14`). No consta el texto literal de la pregunta.

## 2026-12-07 — Sistema: `sistema:vigilar` avisa de los centros sin configuración mínima de agenda (runbook de datos iniciales, paso 4)

- **`VigilanciaSistema::configuracionCentros()`**: centros activos sin tipo de slot de citas activo en su tipo de centro, sin horario vigente hoy o sin ningún perfil horario activo y vigente. Usa los motivos de `MotivoCuadranteVacio`, así que el texto coincide con la advertencia al publicar el cuadrante. El aviso va a `adm_sistema` con la lista de centros y lo que falta a cada uno. La huella es la lista: no se repite mientras no cambie y vuelve a avisar si cambia.
- **TF-RBK-03** y tres tests más en `tests/Feature/Sistema/VigilanciaConfiguracionCentrosTest.php`: avisa una vez, no avisa con la configuración completa, vuelve a avisar cuando cambia la lista y no cuenta los centros inactivos. Negativo comprobado: sin la comprobación, TF-RBK-03 falla. `VigilanciaSistemaTest` sigue en verde.
- **`PD-2026-12-07-04`** (pendiente): la comprobación en el runbook (§8 bis) y en `decisiones-tecnicas.md` §18.
- **Paso 4.2:** otras ausencias que fallan sin avisar, propuestas y no añadidas (`DS-2026-12-07-03`, pendiente; BACKLOG): colectivos protegidos vacíos, ningún tipo de plan abrible o sin plan principal, y prestaciones sin tipos de centro.
- **En staging**, tras el despliegue, `sistema:vigilar` avisará de los centros de la BD compartida a los que les falte algo de esto. Es lo esperado: la lista dice qué completar.

---

## 2026-12-07 — Runbook: datos iniciales y configuración mínima de un centro (runbook de datos iniciales, paso 3)

- **`PD-2026-12-07-03`** (pendiente, `docs/` está protegido): §7 del runbook con un solo seeder, `DatosInicialesSeeder`, y la tabla «Datos iniciales» (elemento, tipo a/b/c, de dónde sale, quién y qué falla si falta, con `AgendaSeeder`, `TipoPlanSeeder` y los mundos demo). También §8 punto 2 (UO raíz y UO funcional de los tipos), la sección nueva «8 bis. Configuración mínima para que un centro funcione» en seis pasos, con quién, dónde y cómo se comprueba, y tres líneas en la checklist de salida.
- **TF-RBK-04** (`tests/Feature/Sistema/CentroMinimoFuncionalTest.php`): sobre los datos iniciales, los seis pasos bastan para publicar el cuadrante sin advertencia y para que una solicitud de cita encuentre huecos. Negativos:
  - sin el paso 1, el cuadrante se publica con la advertencia de «ningún hueco» y sin slots (test propio);
  - sin el enlace del tipo de cita con el tipo de slot (paso 3), la búsqueda no da huecos (comprobado quitándolo).
- **Hallazgo:** el tipo de cita genérico «Cita», que crea una migración, admite cualquier tipo de slot si no tiene enlaces. Los tipos de cita propios sí necesitan el enlace; el runbook lo dice en el paso 3.

---

## 2026-12-07 — Seeders: `DatosInicialesSeeder` para producción (runbook de datos iniciales, paso 2)

Encargo `docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md` (criterio RB1). Decisiones aplicadas: `DS-2026-12-07-01` y `DS-2026-12-07-02`.

- **Inventario (paso 1):** seeders de tipo (a) que sobrescribían lo cambiado en el backoffice (`updateOrCreate`) y dos huecos que el runbook no cubría:
  - `tipos_centro` se queda vacía en producción, porque `MigracionTipoCentro` solo se lanza desde `CentroSeeder` (que no se ejecuta) o desde una migración que corre con el catálogo `centro.tipo` aún vacío. `PrestacionesSeeder` creaba entonces las 113 prestaciones sin tipos de centro, sin avisar, y volver a lanzarlo no lo arreglaba.
  - El catálogo `tipos_unidad_organizativa` solo lo cargaba `UoSeeder` (ejemplo): sin él, el formulario de UO del backoffice no ofrece tipos.
  - `TipoPlanSeeder` no lo llamaba nadie.
- **Solo crean lo que falta** (`firstOrCreate`): `TipoRelacionSeeder`, `CargosSeeder`, `TitulacionesSeeder`, `TiposRelacionProfesionalSeeder`, `ColectivosProtegidosSeeder`, `ServiciosEmergenciaSeeder`, `CatalogosSistemaSeeder` (ya no reactiva lo desactivado a mano), `EscalaSeeder` y `TipoPlanSeeder`. `TiposDocumentalesSeeder` ya no cambia el nombre de los existentes. Las cargas desde fuentes oficiales (catálogos oficiales, barrios y secciones) siguen actualizando.
- **Seeders nuevos:**
  - `CatalogosCentroSeeder`: tipos de espacio, de actividad y segmentos, separados de `CentroSeeder`, que queda solo con centros y red de ejemplo.
  - `TiposUnidadOrganizativaSeeder`: separado de `UoSeeder`, que queda solo con la estructura de ejemplo.
  - `UnidadOrganizativaRaizSeeder`: si no hay ninguna UO, crea la raíz con `configuracion.nombre_organizacion` y tipo `ayuntamiento`.
  - `TiposCentroSeeder`: los 13 tipos de centro base desde `centro.tipo`, con la UO raíz como UO funcional cuando no existe la prevista; `adm_sistema` la cambia después.
  - **`DatosInicialesSeeder`**: entrada única para producción, solo con los de tipo (a) y en orden. `DatabaseSeeder` sigue siendo el de desarrollo.
- **Clasificación:** las fichas de valoración de `IntervencionSeeder` y la «Valoración ASP inicial» son configuración de cada organización (b) y no entran. `AreasEncargoSeeder` sí entra: enlaza las escalas, y las fichas solo si existen. `AgendaSeeder`, `ParametroInformeSeeder` y la plantilla de `DocumentosSeeder` quedan como (b)/(c).
- **Tests:** TF-RBK-01 y 02 y uno de UO raíz en `tests/Feature/Sistema/DatosInicialesSeederTest.php`, en verde. Negativos comprobados: con `updateOrCreate` en `CatalogosSistemaSeeder` falla TF-RBK-02, y sin `TiposCentroSeeder` falla TF-RBK-01. Adaptado `CatalogoCargosSeederTest` (el cargo existente ya no se sobrescribe). Regresión de los tests de los seeders tocados (8 ficheros, 86 tests) en verde.
- **No se ha ejecutado** ningún seeder sobre la BD compartida con staging.

---

## 2026-12-07 — Documentación: runbook en `docs/` y textos desfasados al día

- El runbook está en `docs/puesta-en-produccion.md` (`PD-2026-12-07-01` aplicada); `decisiones-tecnicas.md` §18 actualizado (`PD-2026-12-07-02` aplicada). El borrador de `deploy/puesta-en-produccion.md` se movió.
- Ajuste de documentación que no iba en las PD: catálogo de la Guía 2026 (113 prestaciones, 22 categorías), seeder que solo crea lo que falta, índice ciego de búsqueda y clave maestra en fichero.

## 2026-12-07 — Producción: borrador del runbook y checklist de salida (bloqueantes de la 1.0, fase 7, pasos 3 y 4)

- **`deploy/puesta-en-produccion.md`:** borrador de `docs/puesta-en-produccion.md`, que Claude CLI no puede escribir (`PD-2026-12-07-01`). Contiene requisitos del servidor, variables obligatorias (B15, B20 y las de correo, aplazadas por B1), fichero de la clave maestra, AppArmor de qpdf y gs con su revisión tras cada `apt upgrade`, `StreamMaxLength` de clamd, procesos (`deploy/`), migraciones y seeders que sí y que no, primer `adm_sistema`, callejero, comprobaciones de cada despliegue y la checklist de salida con las tareas manuales. *(Después, el mismo 7 dic: el runbook pasó a `docs/puesta-en-produccion.md`; ver la entrada de más arriba.)*
- **`PD-2026-12-07-02`:** `decisiones-tecnicas.md` §18 con la configuración de producción y la vigilancia. *(Aplicada el mismo 7 dic.)*
- **BACKLOG:** sección 2.2 al día (queda revisar el runbook, la línea de staging, el correo de la vigilancia y separar los seeders de ejemplo) y propuesta de casos para la ronda 2 en la 2.3.
- **Hallazgos al escribir el runbook:**
  - `DatabaseSeeder` no se puede usar en producción: llama a `UsuariosSeeder`, con contraseñas conocidas, y a seeders con datos de ejemplo.
  - `CentroSeeder` mezcla catálogos base con centros de ejemplo, y `DocumentosSeeder` crea una plantilla y parámetros de ejemplo. El runbook enumera los seeders que se lanzan uno a uno; separar los catálogos queda en el BACKLOG.
  - `OrganizacionSeeder` sí se ejecuta: trae la configuración inicial, los colectivos protegidos y el territorio de Madrid, aunque su PHPDoc los llame «de ejemplo».
- **Lista de la ronda 2:** el guion `docs/guion-pruebas-staging-2026-11.md` y los resultados de la ronda 1 no están en el repositorio. La lista sale de BACKLOG 2.3 y de `2026-11-correcciones-staging-ronda1.md`, y hay que completarla con el guion. No se añade nada al guion sin confirmación.

---

## 2026-12-07 — Despliegue: cron.d y systemd para producción (bloqueantes de la 1.0, fase 7, paso 2)

- **`deploy/cron.d/vida`:** `schedule:run` cada minuto y `sistema:vigilar` cada hora (minuto 17), como `www-data`.
- **`deploy/systemd/vida-queue.service`:** worker `queue:work --sleep=3 --tries=3 --max-time=3600` como `www-data`, con `Restart=always`. El `queue:restart` del despliegue lo hace salir y systemd lo vuelve a arrancar.
- **`deploy/README.md`:** instalación, retirada previa de PM2 y del crontab personal, comprobaciones y despliegue.
- Sustituyen, en producción, al crontab y a PM2 del usuario personal (`decisiones-tecnicas.md` §18). **Staging no cambia** en este paso.
- **Comprobado:** `systemd-analyze verify` no da errores en la unidad.
- **Decisión no prevista:** los comandos de artisan que se lanzan a mano en producción van con `sudo -u www-data`, para que el log y `storage/` no cambien de dueño. Ya era obligatorio para los comandos que descifran documentos (B20).

---

## 2026-12-07 — Sistema: vigilancia `sistema:vigilar` y latido del planificador (bloqueantes de la 1.0, fase 7, paso 1)

- **`sistema:vigilar`** (`VigilarSistemaCommand`, `App\Services\Sistema\VigilanciaSistema`) comprueba:
  - el latido del planificador en los últimos 60 minutos;
  - los trabajos fallidos de la cola (`failed_jobs`);
  - que la última importación del callejero no tenga más de 40 días (sin ninguna importación, solo avisa si el geocodificador ya es el callejero);
  - que clamd responde a `PING` (solo con `documentos.antivirus = clamav`);
  - que qpdf (`--check`) y gs (`nullpage`) leen un PDF mínimo en la zona temporal de ingesta, con el mismo nombre que una subida (`{uuid}/original`);
  - el espacio libre del disco de `storage/` (mínimo, un 10 %).
- **Avisos:** aviso de VIDA a cada `adm_sistema` activo y registro en el log. Un fallo no se repite mientras siga igual; cuando se resuelve y vuelve, avisa otra vez. Los trabajos fallidos usan el último id como huella, así que un fallido nuevo avisa. Los fallos activos se guardan en la caché (Redis). Termina con código 1 si hay fallos.
- **Latido:** `LatidoPlanificador`, tarea `sistema:latido` cada minuto en `routes/console.php`; guarda la hora en la caché.
- **Configuración:** `config/sistema.php` (`VIGILANCIA_LATIDO_MINUTOS`, `VIGILANCIA_CALLEJERO_DIAS`, `VIGILANCIA_DISCO_MINIMO_PORCENTAJE`).
- **Tests:** TF-BLQ-60 a 62 y tres más (trabajos fallidos, qpdf/gs, disco) en `tests/Feature/Sistema/VigilanciaSistemaTest.php`, 8 en verde. Negativos comprobados: sin la deduplicación falla TF-BLQ-60 y sin la comprobación del callejero, TF-BLQ-61. `AutorizacionFueraDePoliciesTest` en verde.
- **Comprobado en esta máquina** (solo las comprobaciones, sin crear avisos en la BD compartida): clamd, qpdf, gs, disco, cola y callejero pasan; falla el latido, que no existe hasta el despliegue.
- **Decisiones no previstas en las instrucciones:**
  - `sistema:vigilar` lo lanza **cron.d cada hora, fuera del planificador**: si lo lanzara `schedule:run`, nunca podría avisar de que el planificador está parado. La línea va en `deploy/cron.d/vida` (paso 2).
  - **Sin correo:** B1 está aplazado (`DS-2026-12-03-10`). El correo de la vigilancia queda en el BACKLOG, junto a B1.
  - Los avisos son de tipo `aviso` y no `alerta`, que escalaría a la supervisión de una UO que `adm_sistema` no tiene.

---

## 2026-12-04 — Centro: la caché de `CentroDeUsuario` se olvida con `AmbitoUsuario::olvidar()`

- **Qué falló:** en la nocturna tras `be43002` (run `47225444925`, 3 fallos de 2345) fallaron TF-STG-13 ter, TF-EAC-07 y TF-ENC-10. Los tres quitan una adscripción con un `update()` masivo, sin eventos de modelo, y después llaman, como es costumbre, a `AmbitoUsuario::olvidar()`. La caché nueva de `CentroDeUsuario` seguía dando el centro antiguo.
- **Corrección de fondo:**
  - `AmbitoUsuario::olvidar()` es el único punto para olvidar: sube una generación (`generacion()`).
  - `CentroDeUsuario`, que ya depende de `AmbitoUsuario`, olvida lo suyo cuando la generación cambia.
  - `AppServiceProvider` vuelve a llamar solo a `AmbitoUsuario` con los cambios de adscripciones, UO, centros y tipos, y a `CentroDeUsuario::olvidar()` con los perfiles horarios.
  - Se retira el `olvidar()` de `CentroDeUsuario` que se había añadido en TF-EAC-36.
- **Tests:** `UsuarioSinCentroTest`, `VinculoAmbitoActuacionesTest`, `EncargoServiceTest`, `SeguimientoCierreEncargoTest`, `ConsultasExpedienteTest` y `CentroTrabajoInterfazTest`, 51 en verde. Pint y PHPStan salen limpios.

---

## 2026-12-04 — Suite nocturna: 55 fallos de contaminación y tests desfasados

Run `47218511220`, lanzado a mano tras la fase 6: 48 errores y 7 fallos. La nocturna anterior, previa a las fases 2 a 6, solo tenía uno. Ejecutados uno a uno, los ficheros pasaban.

- **Causa principal (47 fallos «No query results for model [Distrito]/[TipoCita]»):**
  - `VolumenBusquedaTest` (B15) usaba `DatabaseTruncation`, que vacía en `setUp` todas las tablas salvo `migrations` cuando no es el primer test del proceso. Eso incluye los catálogos que cargan las migraciones (distritos, barrios, tipos de cita…), y pasa aunque la prueba se salte después.
  - El resto de tests de ese proceso paralelo se quedaban sin ellos.
  - **Corrección:** se salta en `setUp` antes de arrancar la aplicación y, si corre (`VIDA_PRUEBA_VOLUMEN=1`), vacía al terminar solo `ciudadanos` y `ciudadano_tokens_busqueda`.
  - **Comprobado:** con la versión anterior en segundo lugar fallan 5 tests de `CanalExternoCitaTest`; con la nueva, todos en verde.
- **`MigracionCircuitoTest`:** el rollback de las migraciones desde la fase 3 quita también la tabla del índice de búsqueda (B15), y la factoría de ciudadanos disparaba su observer. Ahora crea los ciudadanos con `withoutEvents`.
- **`InterfazTest::tf_agc_31_modo_basico`:**
  - Daba por hecho que en modo estándar sale el filtro «Tipo de hueco». Desde la rejilla única (B17), el horario ya no enlaza tipos de slot (`horario->tiposSlot()` queda vacío y no hay pantalla que lo rellene), así que el filtro no sale nunca.
  - Se quita esa comprobación previa y queda dar cita en modo básico.
  - El filtro muerto va al BACKLOG.
- **`ConsultasExpedienteTest`:** corregido en el commit anterior (`CentroDeUsuario` cacheado).
- **Tests:** los ficheros afectados, en verde en local: `CanalExternoCitaTest`, `UnidadesTerritorialesTest`, `InterfazTest`, `MigracionCircuitoTest` y los demás de la lista con mensajes distintos. Se vuelve a lanzar la nocturna a mano.

---

## 2026-12-04 — Centro: `CentroDeUsuario` cacheado por petición (techo de consultas de la Historia Social)

- **Qué falló:** en la suite nocturna (run `47218511220`), `ConsultasExpedienteTest::historia_social_dentro_del_techo` dio 63 consultas, con un techo de 60. Lo desbordaron los botones «Cerrar historia» y «Reabrir historia» (B19), cuya policy llama a `CentroDeUsuario::puedeActuar()`, que cuesta tres consultas.
- **Causa de fondo:** `CentroDeUsuario` no guardaba nada. En una carga de la Historia Social, `centros()` se consultaba 4 veces (barra superior, policies, `adscritoA`) y `centroActivo()` 5 veces, cada una con su consulta de perfiles horarios.
- **Cambio:**
  - `CentroDeUsuario` se registra `scoped`, como `AmbitoUsuario`.
  - Guarda por petición los centros de cada usuario, y el centro activo por usuario, centro elegido en la sesión y minuto, porque el activo depende de la franja horaria.
  - Nuevo `olvidar()`. `AppServiceProvider` lo llama con los mismos eventos que el de `AmbitoUsuario` (adscripciones, UO, centros, tipos de centro) y además al guardar o borrar perfiles horarios.
- **Tests:**
  - `ConsultasExpedienteTest` vuelve a verde.
  - `SeguimientoCierreEncargoTest` (TF-EAC-36) cambia adscripciones con un `update()` masivo, sin eventos, y ya llamaba a mano a `AmbitoUsuario::olvidar()`. Ahora llama también a `CentroDeUsuario::olvidar()`.
  - Regresión: los ficheros que usan `CentroDeUsuario` o `olvidar()` (16 en dos ejecuciones), en verde.
  - Pint y PHPStan sobre los ficheros cambiados salen limpios.

---

## 2026-12-04 — Bloqueantes de la 1.0, fase 6: corrección de PHPStan tras B20

- **Qué falló:** «Calidad de código» en rojo sobre `a45c1e0` (run `47216320384`). PHPStan analiza el trait `DocumentosTestSetup` una vez por cada clase que lo usa. `ClaveMaestraFicheroTest` es una más, así que el error del baseline de `tipo()` (`TipoDocumental::create()` con `array<string, mixed>`) pasó de 11 a 12.
- **Corrección de fondo:** `tipo()` crea el modelo con los valores por defecto y aplica los atributos del test con `fill()`, que respeta igualmente `$fillable`. Se retira la entrada del baseline de `tests.neon`, que baja en una.
- **Tests:** `RetencionDestruccionTest`, `ClaveMaestraFicheroTest`, `TiposDocumentalesTest` y `CicloVidaDocumentoTest`, 30 en verde. PHPStan sobre `Modules/Documentos/tests` sale limpio.

---

## 2026-12-04 — Bloqueantes de la 1.0, fase 6, paso 4: `PrestacionesSeeder` desde la Guía 2026, sin sobrescribir (B23)

- **`PrestacionesSeeder`:**
  - Lee `docs/referencia/prestaciones-guia-2026.json` y crea las prestaciones que faltan, por código y contando las de baja lógica, con sus tipos de centro.
  - Crea las categorías de la guía (`prestacion.categoria`) que falten.
  - No toca nada que ya exista.
  - Ya no hay prestaciones de prueba ni `DER-PIA`, y desaparece el mapeo de vías por código antiguo: la vía y la unidad tramitadora vienen en la guía.
- **`CatalogosSistemaSeeder`:** quita su lista antigua de `prestacion.categoria`, que no era la de la guía. Ahora la carga `PrestacionesSeeder`.
- **Tests:**
  - `PrestacionesSeederGuiaTest` (4) da verde: TF-BLQ-59 (una prestación y una categoría revisadas no cambian, se crean las 113 y las 22, y dos ejecuciones dejan lo mismo), sin datos de prueba, una prestación de baja no se recrea, y los campos de la guía.
  - TF-BLQ-59 falla si el seeder sobrescribe (comprobado).
  - `PrestacionSeederTest`: el recuento pasa de 49 a 113. Ningún otro test dependía del seeder: `CircuitoTestSetup` crea su propia `DER-PIA`.
  - Pint y PHPStan (por rutas) salen limpios.
- **Staging:** `db:seed --class=…PrestacionesSeeder` sobre la BD compartida. Antes y después hay 113 prestaciones, 160 tipos de centro y 22 categorías, con la misma suma de comprobación (`a7ff41e7…`).
- **Documentación:** propuestas `PD-2026-12-03-17` (modulo-prestaciones.md) y `PD-2026-12-03-18` (C1, modulo-centros.md: la baja de una actividad cancela sus sesiones futuras, regla confirmada por `DS-2026-12-03-10`, sin cambios de código).

---

## 2026-12-04 — Bloqueantes de la 1.0, fase 6, paso 3: clave maestra en un fichero y rotación (B20)

- **`ProveedorClavesLocal`:**
  - Lee la clave de `DOCUMENTOS_CLAVE_MAESTRA_FICHERO`, que manda si está configurado. Si no, de `DOCUMENTOS_CLAVE_MAESTRA`, y fuera de `local` y `testing` deja un aviso en el log.
  - Un fichero que no se puede leer da «No se puede leer el fichero de la clave maestra de documentos (DOCUMENTOS_CLAVE_MAESTRA_FICHERO)…», sin la ruta, que va al log. Si el fichero es legible por otros usuarios, avisa en el log de que debe tener permisos `0400`.
  - Durante una rotación descifra también con las claves de `DOCUMENTOS_CLAVES_ANTERIORES_FICHEROS`, identificadas por `id_clave_maestra`.
- **Contrato `ProveedorClavesMaestras`:** añade `idClaveActual()`.
- **`documentos:rotar-clave`:** el cifrado es por sobre (informe de la fase 0, punto 10). El comando vuelve a envolver, con la clave vigente, las claves de datos de las versiones cifradas con otra. No toca ficheros. Informa de cuántas rota y de cuáles fallan (solo ids), y sale con error si alguna falla, sin tocarla.
- **Configuración:** `documentos.clave_maestra_fichero` y `documentos.claves_anteriores_ficheros`.
- **Tests:**
  - `ClaveMaestraFicheroTest` (8) da verde: TF-BLQ-57 (cifrar y descifrar con el fichero, el fichero manda, fichero ilegible sin la ruta, formato), los dos avisos en el log, y TF-BLQ-58 (rotación, más la rotación sin la clave anterior, que falla y no toca la versión).
  - Regresión: `AlmacenamientoCifradoTest`, `CicloVidaDocumentoTest` y `AccesoDocumentoTest`, 29 en verde con el nuevo.
  - Pint y PHPStan (por rutas) salen limpios.
- **Documentación:** propuesta `PD-2026-12-03-16`.
- **Staging:** sigue con `DOCUMENTOS_CLAVE_MAESTRA` hasta que se cree el fichero, que necesita `sudo` (ver SESSION).

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 6, paso 2b: cerrar y reabrir la Historia Social (B19)

`DS-2026-12-03-05` y `DS-2026-12-03-13`: cierra y reabre la historia el rol `intervencion`. Al cerrarla, sus documentos quedan retenidos; al reabrirla, la retención se levanta. Las 20 historias que ya estaban cerradas no se tocan.

- **`CierreHistoriaService` (Intervención):**
  - `cerrar()` autoriza con la policy, bloquea la historia y llama a `HistoriaSocial::cerrar()`. Se mantiene la regla de las prescripciones en curso y no hay otras condiciones. Después retiene los documentos.
  - `reabrir()` devuelve la historia a `abierta` y levanta las retenciones.
- **Interfaz:** «Cerrar historia» y «Reabrir historia» en la cabecera de la Historia Social, junto al estado. Piden confirmación, y solo los ve quien puede según la policy. El resultado sale en un aviso, también el rechazo por prescripciones en curso. Está hecho con Bootstrap, sin clases nuevas.
- **Tests:**
  - `RetencionCierreHistoriaTest` (7) da verde: TF-BLQ-56 con `documentos:proponer-destruccion`, el tipo sin plazo sin duplicar, el rechazo con prescripciones, la pantalla, el permiso de reapertura, la supervisión sola y otro centro.
  - TF-BLQ-56 falla si se quita la retención del cierre (comprobado).
  - Regresión: `HistoriaSocialPolicyTest`, `RetencionDestruccionTest`, `ReferenciaSoloIntervencionTest`, `TramitacionSinApuntesTest`, `AbrirPlanTest`, `NombreYEstadisticasTest` y `SuperficieEncargoTest`, 58 en verde con el nuevo.
  - Pint, PHPStan (por rutas) y `ui:auditar` salen limpios.
- **Quién lo nota en staging:** tras el despliegue, que aplica la migración del permiso, un profesional de intervención en la Historia Social de una persona de su centro, por ejemplo `ts1.ciam`. Ve «Cerrar historia», y después «Reabrir historia». Si la persona tiene prescripciones en curso, sale el aviso y no se cierra.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 6, paso 2a: retención por cierre de la historia y permiso de reapertura (B19)

`DS-2026-12-03-05` y `DS-2026-12-03-13`. Son las piezas compartidas, que van en un commit propio antes del módulo que las usa (paso 2b, Intervención).

- **`RetencionService` (Documentos):**
  - `retenerPorCierreDeHistoria()` retiene, con motivo `intervencion_cerrada` y la historia como retenedor, cada documento no destruido que tenga un vínculo activo con la persona de la historia o con sus planes y valoraciones. La retención dura, desde el cierre, los `conservacion_anyos` del tipo documental, o es indefinida si el tipo no tiene plazo. No vuelve a retener lo que esa historia ya retiene.
  - `levantarPorReaperturaDeHistoria()` pone `hasta = ahora` en esas retenciones, sin borrarlas.
- **`HistoriaSocialPolicy` (Usuarios):** `cerrar()` y `reabrir()` exigen `historia.cerrar` o `historia.reabrir`, poder actuar desde un centro (R1, `CentroDeUsuario::puedeActuar`) y gestionar la historia (`AmbitoUsuario::gestionaHistoria`, con ámbito y RN-17). Cada una exige además el estado adecuado: abierta para cerrar, cerrada para reabrir.
- **Permiso `historia.reabrir`** para `intervencion`:
  - Migración `2026_12_03_600001`, que se aplica con el despliegue y solo añade.
  - En `PermisosSeeder` y `RolesSeeder`.
  - `historia.cerrar` ya existía y era de `intervencion` y `adm_sistema`. Su descripción pasa a «Cerrar una Historia Social».
- **Tests:** los cubre `RetencionCierreHistoriaTest` (TF-BLQ-56), que va en el paso 2b con el servicio que los usa.
- **Documentación:** propuesta `PD-2026-12-03-15`.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 6, paso 1b: el certificado tiene que ser el del autor (B18)

`DS-2026-12-03-04` y `DS-2026-12-03-13`: el DNI o NIE del titular del certificado tiene que coincidir con el de la ficha del autor. Si el autor no tiene DNI, se avisa y la firma se para. El PISO firmado no se comprueba.

- **`ValidadorFirmaPdf`:**
  - Antes de abrir el PDF, exige el DNI del autor (`autor_sin_dni`).
  - Lee el DNI del titular de la línea `Signer full Distinguished Name` de `pdfsig`. Mira primero el `serialNumber` (`IDCES-12345678Z` en la FNMT) y, si no está, el final del nombre común (`- 12345678Z`). Lo pasa a la forma canónica de L4 (`dniDelTitular()`).
  - Después de las comprobaciones de la fase 5, rechaza si el certificado no trae DNI (`titular_sin_dni`) o si no coincide (`titular_distinto`). Sigue devolviendo el nombre común para `firmante_certificado`.
- **`FirmaRechazadaException`:** tres mensajes nuevos. El de B18 es «El certificado con el que se ha firmado no es el del autor del informe.».
- **PISO firmado:** sin cambios. Es un escaneo con firma manuscrita, sin certificado (`DS-2026-12-03-13`). Queda en el BACKLOG para cuando haya un PISO con firma digital.
- **Tests:**
  - `TitularCertificadoTest` (TF-BLQ-53 a 55 y la lectura del DNI, 6 tests) da verde. TF-BLQ-54 y 55 fallan si se quita la comparación o la exigencia del DNI del autor (comprobado).
  - `FirmadorSimulado` admite el `serialNumber` del sujeto, que por defecto es `IDCES-00000000T`. Con `darDniDePrueba()`, los autores de los tests de informes llevan ese DNI; si la cuenta no tiene ficha de profesional, se le crea una mínima.
  - Adaptados: `InformesTestSetup`, `DocumentosTest`, `RetencionDestruccionTest` e `InformesEncargoTest`.
  - Regresión: `ValidadorFirmaPdfTest`, `FirmaInformeTest`, `PisoFirmadoTest` e `HistorialInformesTest`, con los adaptados, 69 en verde. Pint y PHPStan (por rutas) salen limpios.
- **Documentación:** propuesta `PD-2026-12-03-14`.
- **Quién lo nota en staging:** cualquiera que firme un informe. Mientras su ficha no tenga DNI, la subida del PDF firmado se para con «Para firmar informes hace falta tu DNI o NIE…». Antes de probar, `adm.usuarios` tiene que rellenar el DNI en Profesionales.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 6, paso 1a: DNI del profesional (B18)

`DS-2026-12-03-04`: el DNI del profesional se guarda cifrado y lo rellena quien da el alta. Es lo que necesita la comprobación del titular del certificado (paso 1b).

- **Migración `2026_12_03_220001`:** columna `profesionales.dni` (texto, admite nulos). Se aplica con el despliegue y no toca filas: los 18 profesionales de staging quedan sin DNI.
- **`Profesional`:** el cast es `encrypted` y el mutador guarda el valor en la forma canónica de L4 (`NormalizadorCiudadano::documentoCanonico`), ya cifrado. Un valor vacío se queda en nulo. El versionado lo copia cifrado (`OriginalSinDescifrar`).
- **Regla `Modules\Usuarios\Rules\DniNie`:** acepta un DNI o NIE con su letra de control y rechaza lo demás con «El DNI o NIE no es válido: comprueba los números y la letra.».
- **Alta y edición:**
  - En el backoffice, campo «DNI o NIE» en `ProfesionalResource`. También sale en el alta rápida desde Usuarios, porque usa los mismos campos.
  - En «Mi equipo» de la supervisión, el mismo campo en el modal «Añadir profesional».
  - En los dos sitios es opcional: si falta, la firma se para y lo pide (`DS-2026-12-03-04`, paso 1b).
- **Tests:** `DniProfesionalTest` (6) da verde: cifrado y forma canónica, versión cifrada, valor vacío, regla y alta desde «Mi equipo», con su negativo. Regresión: `ProfesionalTest`, `SupervisionTest`, `BajasProfesionalesTest` y `ReactivarUsuarioTest`, 61 en verde. Pint, PHPStan (por rutas) y `ui:auditar` salen limpios.
- **Quién lo nota en staging:** `adm.usuarios` en Profesionales y la supervisión en «Mi equipo». Hay un campo DNI nuevo, y conviene rellenarlo para todos antes de firmar informes.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 5, paso 4: personal nuevo con cuadrante publicado (B16)

`DS-2026-12-03-08`: los huecos se generan cuando la supervisión verifica el perfil horario. Con esto se cierra la fase 5 (B8, B17 rediseñado y B16).

- **`IncorporacionCuadranteService::incorporar`:** necesita el perfil horario verificado. Entonces genera las líneas y los huecos del profesional desde hoy (o desde que empieza su perfil) hasta fin de mes, en el cuadrante publicado del mes en curso y en el del siguiente si ya está publicado, y aplica los ajustes. Se salta los días con línea y las horas con hueco, así que no toca lo existente y repetirlo no duplica. Sin perfil, o con el perfil pendiente, no genera nada. Avisa a la supervisión del centro con el resultado o con el motivo.
- **`CuadranteGeneratorService::generarBorrador`** admite `$desde` y `$usuarioId` para un solo profesional, sin tocar los días que ya tienen línea. Ahora devuelve las líneas creadas. La generación del mes entero no cambia.
- **`PerfilHorarioIncorporacionObserver`** (después del commit): lanza la incorporación cuando un perfil activo pasa a verificado, o se crea ya verificado, y el centro tiene cuadrante publicado. Cubre «Mi equipo» y el backoffice.
- **Aviso de adscripción** (`PerfilHorarioPorDefectoService`): con cuadrante publicado, añade «Hasta entonces no tendrá huecos en el cuadrante publicado: se añadirán al guardarlo».
- **«Añadir al cuadrante publicado»** en el cuadrante de la supervisión: un botón junto a cada profesional con perfil que no tiene ninguna línea en el cuadrante publicado. Usa `CuadranteMesPolicy::ajustar` y muestra el resultado en la pantalla.
- **Tests:** `IncorporacionCuadranteTest` (TF-BLQ-50, 51 y 52) da verde. TF-BLQ-51 falla si se quita la comprobación del perfil pendiente, y TF-BLQ-52 si se quita el salto de los días con línea. Regresión: `CuadranteMesTest`, `PerfilHorarioPorDefectoTest`, `PerfilHorarioTest`, `PublicacionAutomaticaCuadrantesTest`, `CuadranteSupervisorTest`, `UIAgendaSupervisorTest`, `AjustesCuadranteTest` e `IntegridadCasosLimiteTest`: 82 en verde. Pint, PHPStan (por rutas) y `ui:auditar` salen limpios.
- **Documentación:** propuestas `PD-2026-12-03-12` (modulo-agenda.md) y `PD-2026-12-03-13` (modulo-tipo-centro.md).
- **CI:** commit `4844f75`, «Calidad de código» en verde (run `47164217324`) y despliegue en verde (run `47164216903`).
- **Quién lo nota en staging:** la supervisión. Al guardar el perfil de alguien recién adscrito, ese profesional aparece en el cuadrante publicado con huecos desde ese día.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 5, paso 3b: ajustes de la supervisión al cuadrante

`DS-2026-12-03-07` y `DS-2026-12-03-11`: el sistema propone toda la jornada en huecos de cita y la supervisión la ajusta, por profesional y mes.

- **Migración `2026_12_03_500004`:** tabla `ajustes_cuadrante` (cuadrante, profesional, tipo de slot, días de la semana ISO, hora, duración, autor; borrado lógico) y `slots.ajuste_cuadrante_id`. Se ha ejecutado ya en la BD compartida (es aditiva) para pasar los tests; el despliegue no tiene nada más que hacer.
- **`AjusteCuadrante`** y **`CuadranteMesPolicy::ajustar`**: puede ajustar quien supervisa el centro y está adscrito a él. No hay permisos nuevos.
- **`AjusteCuadranteService`:**
  - `crear` solo acepta los tipos de slot del tipo de centro (TF-BLQ-46). Valida días, hora (HH:MM), duración (5 a 480 min, en múltiplos de 5), que el profesional esté en el cuadrante y que no se solape con otro ajuste suyo. En un cuadrante publicado se aplica desde mañana.
  - En cada día al que se aplica, y solo dentro de la jornada, los huecos libres del intervalo se sustituyen por uno del tipo del ajuste. La parte de un hueco de cita que el ajuste no cubre pasa al tipo del tiempo sobrante del tipo de centro.
  - Una cita confirmada en el intervalo se queda: ese día no se aplica y la cita se devuelve como conflicto. Un evento o un hueco que no esté libre también dejan el día sin aplicar.
  - Aplicarlo otra vez no cambia nada.
  - `retirar` borra los huecos del ajuste que no tienen cita, desde mañana, y rellena el hueco con la rejilla de citas. El ajuste queda de baja.
  - `copiarDelMesAnterior` pasa al cuadrante nuevo los ajustes de los profesionales que siguen en él, y no duplica.
- **Enganches:**
  - Al generar el borrador se copian los ajustes del mes anterior.
  - Al publicar, a mano o en la publicación automática, se aplican tras materializar los huecos.
  - `agenda:regenerar-rejilla` los aplica después de volver a bloquear los eventos.
- **Interfaz:** la tarjeta «Ajustes del cuadrante» en el cuadrante de la supervisión. Tiene un formulario (profesional, tipo de slot, días, hora y minutos), la lista de ajustes con «Quitar» y un aviso con las citas que hay que reprogramar. Solo la ve quien puede ajustar. Está hecha solo con Bootstrap, sin clases nuevas.
- **Tests:** `AjustesCuadranteTest` (8: sustitución con el resto en trabajo propio e idempotencia, cita que se queda y se avisa, TF-BLQ-46, solapes, policy, quitar, paso al mes siguiente y pantalla) da verde. Los negativos de la cita y de TF-BLQ-46 fallan si se quita su protección. Regresión: `CuadranteMesTest` (5), `CuadranteSupervisorTest` (9), `RejillaUnicaTest` (4), `PublicacionAutomaticaCuadrantesTest` (6) y `PerfilHorarioPorDefectoTest` (12), todos en verde. Pint, PHPStan (por rutas) y `ui:auditar` salen limpios.
- **Decisión no prevista:** un ajuste que no se aplicó un día por una cita no se aplica solo cuando la cita se reprograma. Se aplica al volver a guardar ajustes o al regenerar (al BACKLOG).

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 5, paso 3a: tiempo sobrante y tipo de cita genérico

Preparación de los ajustes de la supervisión (paso 3b), en un commit propio porque toca el tipo de centro (Centro).

- **Migración `2026_12_03_500002`:** `tipos_centro.tipo_slot_resto_id` es el tipo del resto de un hueco de cita que un ajuste cubre solo en parte (`DS-2026-12-03-07`: «tiempo de trabajo personal»). Datos: «Trabajo propio» en los 14 tipos de centro de staging. Se añaden `TipoCentro::tipoSlotResto()` y `ConfiguracionEfectivaCentro::tipoSlotResto()`, que devuelve null si el tipo de slot está de baja. El campo está en la sección «Citas» del formulario del tipo.
- **Migración `2026_12_03_500003`** (Agenda, `DS-2026-12-03-12`): el tipo de cita genérico «cita» queda enlazado solo a Entrevista, si la tiene. En staging se quitan 5 enlaces (Actividad colectiva, Descanso, Trabajo propio, Sesión interna y Mesa de trabajo). Las citas ya dadas no cambian.
- **Formulario:** los dos selectores de tipo de slot del tipo de centro pasan de `relationship()` a `options()`. Con `relationship()`, un cambio solo en ese campo no le llegaba a `TipoCentroService` como atributo.
- **Tests:** el tipo del tiempo sobrante (uno de baja no se usa) y los 4 del paso 1 dan verde. `InterfazTipoCentroTest` también (5). Pint y PHPStan salen limpios.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 5, paso 2: rejilla única de citas (B17)

B17 rediseñado (`DS-2026-12-03-07` y `11`).

- **`SlotMaterializadorService`:**
  - genera una sola rejilla por franja, en lugar de una por cada tipo de slot del horario;
  - los huecos toman la duración de la cita del tipo de centro y su tipo de slot de citas. El último porcentaje de urgencias del tipo nace en `bloqueado_urgencia`;
  - no crea un hueco que se solape con otro ya existente del profesional ese día, sea cual sea su estado. Así, rematerializar no duplica nada;
  - acepta `desde` y `usuarioIds`, que usarán la regeneración y el personal nuevo (B16).
- **Horario de centro:** deja de pedir tipos de slot. `horario_centro_tipo_slot` se queda sin uso y se borrará en una migración posterior (BACKLOG).
- **Motivos sin huecos:** `MotivoCuadranteVacio` mira el tipo de slot de citas del tipo de centro («el tipo de centro no tiene tipo de slot de citas»).
- **`AgendaSeeder`:** configura la rejilla y los tipos de ajuste en el tipo del centro, en lugar de en el horario.
- **Comando `agenda:regenerar-rejilla [--simular]`** (`RegeneracionRejillaService`):
  - recorre los cuadrantes publicados del mes en curso en adelante;
  - desde mañana, borra los huecos libres (disponibles, de urgencias o bloqueados por evento) que no tienen ninguna cita, genera la rejilla y vuelve a bloquear los huecos de los eventos convocados;
  - no toca los huecos con cita ni los anulados;
  - `--simular` lo hace todo en una transacción y la deshace, así que da los recuentos exactos.
- **Decisión no prevista:** la regeneración empieza mañana y no hoy, para no mover la agenda de un día en curso.
- **Tests:**
  - TF-BLQ-48: una rejilla, la duración y el tipo del tipo de centro, las urgencias al final y sin solapes;
  - TF-BLQ-49: rematerializar no duplica (negativo comprobado quitando la comprobación de solapes);
  - la regeneración, con el simulado, la cita, el anulado, hoy, el evento y la repetición;
  - sin tipo de slot de citas no hay huecos (negativo).

  Los 4 dan verde.
- **Adaptados** a la rejilla del tipo de centro (helper `TestCase::configurarRejillaCitas()`):
  - 12 ficheros de Agenda y `HorarioCalendarioTest`;
  - `solo_se_materializan_los_tipos_de_slot_del_horario` pasa a `solo_se_materializa_el_tipo_de_slot_de_citas_del_tipo_de_centro`;
  - `filament_guarda_los_tipos_de_slot_del_horario` pasa a `filament_no_pide_tipos_de_slot_en_el_horario`.
- **Regresión:** 24 ficheros de la agenda en dos tandas, más `PublicacionAutomaticaCuadrantesTest`. Todo en verde (115 + 62 + 6).
- **Calidad:** Pint y PHPStan de Agenda salen limpios. Retiradas dos entradas del baseline: `SlotMaterializadorService::buildRow` y `HorarioCentroTest`.
- **Simulado en staging antes del commit:**
  - centro 13: 3.293 huecos borrados y 3.293 creados (ya tenía una sola rejilla);
  - centro 14: 3.078 borrados y 845 creados (tenía cinco rejillas superpuestas);
  - 173 conservados y 5 eventos rebloqueados.
- **Ejecutado en staging tras el despliegue** (CI `47157126797` y despliegue `47157126492` en verde), con confirmación del desarrollador (`DS-2026-12-03-12`). El resultado coincide con el simulado: 6.371 huecos borrados, 4.138 creados y 173 conservados. Después, 0 huecos futuros superpuestos fuera de los anulados.
- **Quién lo nota:** la agenda de los profesionales de los centros 13 y 14 a partir de mañana. Desaparecen los huecos superpuestos de Descanso, Trabajo propio, Sesión interna y Mesa de trabajo, que volverán como ajustes de la supervisión en el paso 3.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 5, paso 1: citas y tipos de slot en el tipo de centro (B8)

Diseño de la fase 5 en `DS-2026-12-03-11`, sobre `DS-2026-12-03-07`. Hay cuatro pasos, cada uno con su commit.

- **Migración `2026_12_03_500001`** (se aplica con el despliegue):
  - el tipo de centro gana `duracion_cita_min` (30 por defecto), `porcentaje_urgencias` (20) y `tipo_slot_citas_id`, el tipo de slot de la rejilla de citas;
  - tabla `tipo_centro_tipo_slot`, con los tipos de slot que pueden usar sus centros en los ajustes de la supervisión;
  - datos: los 14 tipos de centro de staging toman «Entrevista» (30 min y 20 %, los valores con que se generaban los huecos hasta hoy). CIAM y CSS General reciben los tipos de slot que usaban los horarios de sus centros: 10 filas, con `TiposSlotEnUso`, idempotente.
- **Modelo y herencia:**
  - en `TipoCentro`, las relaciones `tiposSlot()` y `tipoSlotCitas()`;
  - en `ConfiguracionEfectivaCentro`, `duracionCita()`, `porcentajeUrgencias()`, `tipoSlotCitas()` y `tiposSlot()` (solo los activos). El tipo manda y el centro no los sobrescribe.
- **Backoffice:** la sección «Citas» del tipo de centro, que solo gestiona `adm_sistema`, pide la duración (de 10 a 240 min), la reserva (de 0 a 100 %), el tipo de slot de las citas y los tipos de slot para ajustar el cuadrante.
- **Aún sin efecto:** el materializador sigue igual. La rejilla única, que es lo que usa estos valores, es el paso 2.
- **Tests:**
  - TF-BLQ-47 (tipos en uso, idempotente);
  - configuración por el administrador con herencia en los centros;
  - límites de la duración y la reserva (negativo);
  - la supervisión no edita el tipo (negativo).

  Los 4 dan verde. La regresión de la interfaz del tipo de centro, sus parámetros comunitarios y los cierres (13 tests) también. Pint y PHPStan salen limpios.
- **Decisión no prevista:** el tipo de slot de la rejilla es un campo del tipo de centro, no un nombre fijo en el código (CLAUDE.md: los valores de catálogo no se referencian en el código). No es obligatorio en el formulario: sin él, el tipo no tiene huecos.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 1 parcial: contraseñas y bloqueo por intentos (B2)

Fase 1 de `docs/instrucciones-cli/2026-12-bloqueantes-1-0.md`, pasos 4 y 5. B1 (correo) está aplazado (`DS-2026-12-03-10`), así que esperan la recuperación por correo, el aviso «Tu contraseña se ha cambiado» y TF-BLQ-01 a 08 y 11.

- **Cambio obligatorio en el primer acceso:**
  - columna `users.debe_cambiar_contrasena` (migración `2026_12_03_400001`, se aplica con el despliegue). Por defecto vale `false` y no toca ningún usuario existente;
  - la marcan el alta en el backoffice (`CreateUsuario`) y la contraseña que pone `adm_usuarios` al editar un usuario (`EditUsuario`). Esta segunda cubre también el atajo «¿Olvidaste tu contraseña?», que termina en una contraseña asignada;
  - con la marca puesta, el middleware `ExigirCambioContrasena` (grupo `web`, panel de Filament y persistente en Livewire) solo deja abrir «Cambiar contraseña» y cerrar la sesión;
  - el login lleva primero a cambiarla. La pantalla avisa de por qué, y al cambiarla quita la marca y sigue a la bienvenida o a la página de inicio.
- **Bloqueo por intentos:**
  - `LimiteIntentosAcceso`: 5 fallos en 15 minutos por identificador e IP dejan ese identificador bloqueado 15 minutos en esa IP, aunque después se escriba la contraseña correcta;
  - el mensaje es el mismo exista o no la cuenta;
  - cuenta los fallos con el evento `Failed`, y un acceso correcto pone la cuenta a cero;
  - el inicio del bloqueo queda en la auditoría una sola vez, con la acción nueva `acceso_bloqueado` («Acceso bloqueado 15 minutos por intentos fallidos»).
- **Decisiones no previstas:**
  - El login del backoffice (`App\Filament\Pages\Auth\Login`) comparte el bloqueo. Si no, `/admin` permitía seguir probando contraseñas al ritmo de su propio límite, 5 por minuto.
  - Los usuarios creados por seeders o por consola no quedan marcados.
  - Los 17 usuarios de staging no quedan marcados.
- **Tests:**
  - TF-BLQ-09 con sus variantes: bis (alta), ter (el cambio propio no obliga; negativo) y quater (backoffice);
  - TF-BLQ-10 con bis (un acceso correcto reinicia la cuenta) y ter (el backoffice respeta el bloqueo).

  Los 7 dan verde. Los negativos se comprobaron quitando el middleware del grupo `web` y la comprobación del bloqueo: fallan TF-BLQ-09, 10 y 10 ter.
- **Regresión:** 14 ficheros de autenticación, usuarios y backoffice dan 152 en verde. El único fallo era previo, de B8, y se corrige en su propia entrada (`FilamentPanelAccessTest`).
- Pint, PHPStan, `npm run build` y `ui:auditar` salen limpios.
- **Lo que no tiene test:** que una acción Livewire de otra página quede frenada por el middleware persistente. Lo cubren el diseño de Livewire (vuelve a aplicar el middleware con la ruta de la página) y que con la marca no se puede abrir ninguna otra página.
- Propuesta `PD-2026-12-03-11`, para `modulo-usuarios-permisos.md`.
- **Quién lo nota:**
  - cualquier usuario al que `adm_usuarios` asigne una contraseña a partir de ahora;
  - quien escriba mal la contraseña 5 veces seguidas.

---

## 2026-12-03 — Tests: `FilamentPanelAccessTest` alineado con B8

- `solo_la_gestion_de_usuarios_admite_altas_fuera_de_adm_sistema` aún esperaba que la supervisión pudiera crear tipos de slot. La fase 2 de los bloqueantes (B8, TF-BLQ-19) se lo quitó, así que el test fallaba. Ahora espera que solo cree plantillas y estilos de informe. Sin cambios de código; el fichero (24 tests) da verde.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 4, paso 2: índice ciego de búsqueda de personas (B15)

Con esto queda hecha la fase 4 de `docs/instrucciones-cli/2026-12-bloqueantes-1-0.md`.

- **Índice:**
  - tabla `ciudadano_tokens_busqueda` (migración `2026_12_03_300001`, se aplica con el despliegue), con huellas HMAC-SHA256 por persona;
  - las huellas cubren cada palabra normalizada del nombre y de los dos apellidos, sus prefijos de 3 letras o más y la fecha de nacimiento;
  - la clave es propia, `VIDA_INDICE_BUSQUEDA_CLAVE` (`config/busqueda.php`). Debe ir en base64 y tener 32 bytes, y no puede ser igual a `APP_KEY` ni a `DOCUMENTOS_CLAVE_MAESTRA`. Si falta, el servicio lanza una excepción.
- **Servicio y mantenimiento:**
  - `App\Services\Busqueda\IndiceBusquedaCiudadanos` y la normalización en `App\Support\Busqueda`;
  - `IndiceBusquedaObserver` rehace las filas de una persona al crearla, editarla, darla de baja o recuperarla;
  - el comando `busqueda:reindexar [id]` es idempotente.
- **Usuarios del índice:**
  - el buscador, con la fecha de nacimiento como filtro opcional y un aviso si el término tiene menos de 3 letras;
  - la citación (`BuscadorPersonasCita`);
  - Mis casos, mensajes (`PanelRedaccion`), la unidad de convivencia y relaciones;
  - `MotorMatching`, por la huella de la fecha;
  - el filtro por ciudadano de la auditoría de Supervisión.

  Ya no se descifran 500 registros para filtrar en PHP. El enmascaramiento de las protegidas no cambia: una persona enmascarada no se encuentra por su nombre real.
- **Decisiones no previstas:**
  - Las palabras escritas se combinan con AND.
  - El orden pone primero las coincidencias de palabra completa y después los apellidos descifrados, solo sobre los resultados.
  - La ordenación por ciudadano de la auditoría sigue descifrando los nombres del ámbito, porque una huella no se puede ordenar.
  - La documentación va en la propuesta `PD-2026-12-03-10`.
- **Tests:**
  - TF-BLQ-36 a 44: normalización, prefijo, menos de 3 letras, fecha, sin texto en claro, mantenimiento, más de 500 personas, protegidas y reindexado;
  - prueba de volumen con 50.000 personas (`VolumenBusquedaTest`), que solo corre con `VIDA_PRUEBA_VOLUMEN=1`; lanzada una vez, en verde: la búsqueda más lenta («mar san») tarda 89,6 ms, con un límite de 300; las de dos palabras completas, de 2 a 5 ms;
  - TF-BLQ-45, añadido después en `SupervisionTest`: el filtro por ciudadano de la auditoría encuentra por el principio de las palabras y, sin las huellas de la persona, no la encuentra (negativo incluido en el propio test).

  Los TF-BLQ-36 a 44 y la regresión de 13 ficheros dan 188 en verde. Pint, PHPStan por módulo y `ui:auditar` salen limpios.
- **Quién lo nota:** cualquiera que busque personas. Ahora hacen falta 3 letras por palabra y vale el principio de la palabra («garc lop»).
- **Despliegue:** `VIDA_INDICE_BUSQUEDA_CLAVE` tiene que estar en el `.env` de staging y en el local, con el mismo valor porque comparten BD. Después se lanza `php artisan busqueda:reindexar`. Hecho: clave en los dos `.env`; «Calidad de código» en verde (run `47144201903`) y despliegue en verde (run `47144202088`); reindexadas 175 personas.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 4, paso 1: purga de auditorías en claro (B14)

Criterio por contenido de `DS-2026-12-03-06`.

- Comando `auditoria:purgar-en-claro` (`--simular`): borra las filas de `audits` en las que algún campo cifrado de su modelo (`OriginalSinDescifrar::atributosCifrados`) tiene en `datos_antes` o `datos_despues` un valor no vacío sin el formato del cifrado de Laravel (`eyJpdiI6`). Informa del recuento antes y después, deja una línea en el log y se niega con `APP_ENV=production`.
- **Ejecutado en staging:** el simulado dio 7 de 350 (el mismo recuento de la fase 0); se borraron 7, quedan 343, y un segundo simulado da 0.
- **Tests:**
  - TF-BLQ-33: el simulado no borra; el real borra solo lo que está en claro, también las fichas con `encrypted:array`;
  - TF-BLQ-34: en producción se niega, negativo;
  - TF-BLQ-35: editar un ciudadano y una ficha no deja texto en claro en `audits`.

  Los tres en verde; Pint y PHPStan, limpios.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 3: personas protegidas (B11–B13)

Fase 3 de `docs/instrucciones-cli/2026-12-bloqueantes-1-0.md`.

- **B11, marcar y desmarcar:**
  - tabla `protecciones_ciudadano` (migración `Modules/Ciudadania/…/2026_12_03_200001`, se aplica con el despliegue) y modelo `ProteccionCiudadano`: historial inmutable (no se edita ni se borra), con el motivo cifrado y auditado («Marcó / Retiró la protección especial»);
  - `ProteccionCiudadanoService` exige el motivo e iguala `ciudadanos.colectivo_extra_protegido` con el `ciudadano_protegido` de sus historias; una historia nueva hereda la protección de la persona (`HistoriaSocial::creating`);
  - `CiudadanoPolicy::marcarProtegida()`: intervención que gestiona a la persona (`historia.acceder` más `update`) o la dirección de su centro. `desmarcarProtegida()`: solo la dirección, es decir, la supervisión adscrita al centro de su historia activa;
  - el alta VVG la protege sola (`marcarPorAltaVvg`), y quien da el alta sigue con la persona y abre su historia;
  - en la ficha, componente `ProteccionPersona` con ventana de motivo; solo lo ve quien puede marcar o retirar.
- **B12, agenda:** punto único `PresentacionPersona::nombreEnAgenda()`, que decide con la regla de la ficha (`visible()`). Lo usan:
  - la agenda del profesional (`AgendaPage`; resuelve el encargo cerrado);
  - el detalle de la cita;
  - la bandeja de citación, que además oculta el documento y el teléfono;
  - las ausencias y la reasignación del supervisor.

  La agenda del centro ya decidía con `visible()`.
- **B13, documentos compartidos:**
  - `DocumentoPolicy::vePersonasProtegidas()`: el documento no se abre si alguna protegida vinculada no se puede ver; lo exigen `view`, `download` y `gestionarPropio`;
  - la carpeta ya filtraba por `view`; el encargo (`EncargoPage`) y la solicitud de prestación tampoco pintan el título de esos documentos.
- **Tests:**
  - TF-BLQ-25 a 28 (`Ciudadania/…/Bloqueantes/ProteccionPersonaTest`);
  - TF-BLQ-29 y 30 (`Agenda/…/Bloqueantes/AgendaProtegidasTest`; incluye el detalle de la cita);
  - TF-BLQ-31 y 32 (`Documentos/…/Bloqueantes/DocumentoCompartidoTest`; negativo comprobado quitando la restricción);
  - TF-DOC-75 adaptado: la regla provisional «al menos una persona» pasa a la de la más restrictiva;
  - regresión: 14 ficheros, 128 tests en verde.

  «Calidad de código» en verde sobre `6e23dc3` (run `47111038761`); despliegue en verde (run `47111038765`, con la migración); `ui:auditar`, sin infracciones.
- **Decisiones no previstas:**
  - **el historial de la protección va en una tabla propia** e inmutable (principio 4.2), además de la auditoría;
  - **«con acceso» es gestionar a la persona:** la consulta libre no basta, porque cualquiera ve a una persona no protegida;
  - **«dirección del centro» es la supervisión adscrita al centro de su historia activa** (D-1); sin historia, solo marca quien la gestiona;
  - **la agenda del centro conserva su rótulo** «Cita» sin nombre (RN-AC-04) para la protegida que no se puede ver; las demás pantallas usan «Persona con protección especial», como el buscador;
  - **la tabla de `DocumentoResource` en `/admin`** no se filtra (BACKLOG).
- **Quién lo nota en staging:**
  - `ts*` e `intervencion`: «Marcar protección especial» en la ficha de sus personas;
  - `dir.ciam` y `dir.css`: «Retirar protección especial» en las protegidas de su centro;
  - un profesional de encargo con el encargo cerrado ve la cita enmascarada;
  - la ventanilla y la tramitación no ven el nombre de una protegida de otro centro en el detalle de la cita ni en la bandeja.

  En staging hay 1 persona VVG y ya estaba protegida.
- **Documentación:** `PD-2026-12-03-07` (`modulo-ciudadania.md`), `08` (`modulo-documentos.md`) y `09` (`modulo-agenda.md` y `modulo-agenda-centro.md`).

---

## 2026-12-03 — cross-spawn 7.1.2 (dependencias JS)

Alerta de Dependabot #101 (`cross-spawn`, `vida/package-lock.json`; versión corregida: 7.1.0). El lockfile ya tenía la 7.0.6, que no basta.

- `npm update cross-spawn` en `vida/`: de 7.0.6 a 7.1.2 (dependencia de `eslint`, solo de desarrollo). Solo cambia esa entrada de `package-lock.json`; `npm audit`, sin vulnerabilidades.

---

## 2026-12-03 — Bloqueantes de la 1.0, fase 2: cierre del modelo de permisos (B3–B10)

Fase 2 de `docs/instrucciones-cli/2026-12-bloqueantes-1-0.md`, con las decisiones `DS-2026-12-03-09` y `10`.

- **B3, supervisión sola en la ficha:**
  - migración `2026_12_03_100001_quita_permisos_a_supervision` (idempotente, deja en el log cuántas filas retira) que quita `atencion.leer` y `atencion.leer_ajeno` al rol `supervision`; `RolesSeeder` al día;
  - la ficha solo monta las atenciones con `viewAny RegistroAtencion`, y `AtencionesPersona::historialAtenciones()` también lo comprueba;
  - `PrestacionPersonaPolicy::verDetalle()`: la supervisión sola ve en el bloque «Prestaciones activas» solo las activas, con nombre y estado, sin fechas, acciones ni solicitudes, y tampoco ve «Otras prestaciones»; `gestionar` exige además `verDetalle`.
- **B4, Documentos e Informes del backoffice:** `BackofficePolicy::verDocumentos()` exige además `documento.ver_carpeta`, que tienen `intervencion` y `adm_sistema` y no la supervisión sola (la misma regla que la carpeta de la ficha desde R2).
- **B5:** `CiudadanoPolicy::create()` y `delete()` se igualan con `update()`: la supervisión solo bloquea si ningún otro rol del usuario concede el permiso. `otroRolConcede()` pasa al trait `App\Policies\Concerns\ConcedePorOtroRol`, que también usa `PrestacionPersonaPolicy`.
- **B6:** `PlanDeIntervencionService::exigirAperturaDelPrincipal()` comprueba la adscripción antes que la supervisión: la supervisión de una UO superior no abre el plan principal.
- **B7 y B9:** sin cambios de código (ya era así); quedan fijados con tests.
- **B8 (parte de permisos):** la misma migración quita `agenda.tipos_slot_gestionar` a `supervision`, y `TipoSlotResource` queda solo para `adm_sistema`. La parte de Tipo de Centro va en la fase 5.
- **B10:**
  - `AlertaPolicy::crearAvisoUo()` admite las UO del ámbito (la propia y las descendientes), y «Nuevo aviso» las ofrece, primero las de adscripción;
  - `AlertaService::resolverSupervisor()` sube por la UO padre si la del destinatario no tiene otro supervisor;
  - `ControlAlertasPage::alertasEquipo()` incluye a los equipos de las UO descendientes.
- **Barrido `role:` (paso 2.3) y comprobaciones de rol en código (paso 2.5):** ya estaban hechos el 1 de diciembre (ninguna ruta usa `role:`); quedan las 5 excepciones de `hasRole()` de la lista del test de arquitectura.
- **Tests:**
  - TF-BLQ-12, 13, 15 y 16 (`Ciudadania/…/Bloqueantes/SupervisionEnLaFichaTest`);
  - TF-BLQ-14 (`Documentos/…/Bloqueantes/DocumentosBackofficeTest`);
  - TF-BLQ-17 y 18 (`Intervencion/…/Bloqueantes/SupervisionNoAdscritaTest`);
  - TF-BLQ-19 (`UIAgendaSupervisorTest`: T-AGS-01 a 04 pasan a `adm_sistema` y T-AGS-05 añade la supervisión);
  - TF-BLQ-20 (`Usuarios/…/Bloqueantes/AprobacionMismaUoTest`);
  - TF-BLQ-21 (`Mensajes/…/Bloqueantes/SupervisorUoPadreTest`);
  - TF-BLQ-22 (`tests/Feature/Arquitectura/SinRoleEnRutasTest`, que mira las rutas ya registradas);
  - TF-BLQ-23 y 24 los cubren TF-AUT-01 a 07 (1 dic) y el test de arquitectura;
  - `BackofficePermisosTest` (TF-AUT-05) se adapta a B4 y B8;
  - regresión: 13 ficheros, 138 tests en verde.

  «Calidad de código» en verde sobre `b315196` (run `47105086798`); despliegue en verde (run `47105086772`); `ui:auditar`, sin infracciones.
- **Decisiones no previstas:**
  - B4 se resuelve con el permiso `documento.ver_carpeta` en lugar de `otroRolConcede`: el efecto es el mismo (la supervisión con `intervencion` entra, la sola no) y no compara roles;
  - en el resumen de B3 tampoco salen las solicitudes en curso ni las concedidas sin empezar («activas» se toma literal);
  - B10 incluye el seguimiento de alertas del equipo (`ControlAlertasPage`), que miraba solo la adscripción.
- **Quién lo nota en staging:**
  - `coo.ciam` (supervisión sola): deja de ver atenciones; en «Prestaciones» solo ve las activas; pierde Documentos, Informes y Tipos de slot en `/admin`;
  - `dir.ciam` y `dir.css` (supervisión con intervención): ven «Alta de ciudadano/a» y pierden Tipos de slot; las atenciones, prestaciones, documentos e informes siguen igual;
  - B6 y B10: nadie hoy (no hay supervisores en UO superiores con equipos debajo).
- **Documentación:** `PD-2026-12-03-05` (`modulo-usuarios-permisos.md`: B3–B10 y §2.8) y `PD-2026-12-03-06` (`modulo-ciudadania.md`: ficha para la supervisión sola).

---

## 2026-12-03 — `SemanaTypoComponent` pasa a `SemanaTipoComponent` (Agenda)

Petición del desarrollador: errata en el nombre del componente de la semana tipo del centro.

- `git mv` de `SemanaTypoComponent.php` a `SemanaTipoComponent.php` y de `semana-typo.blade.php` a `semana-tipo.blade.php`; clase, vista, alias Livewire (`agenda.semana-typo` → `agenda.semana-tipo`), ruta (`agenda.semana-tipo`, sin cambios de URL ni de nombre) y `UIAgendaSupervisorTest` al día. Sin cambios de comportamiento.
- **Tests:** `UIAgendaSupervisorTest`, 33 en verde. Pint y PHPStan, limpios.
- **Documentación:** `PD-2026-12-03-04` (`docs/front/`).
- Van también las decisiones de la fase 0 de los bloqueantes de la 1.0 tomadas hasta ahora (`DS-2026-12-03-04` a `07`: B18, B19, B14 y B17).

---

## 2026-12-03 — TF-AGC-38 estable con apellidos con apóstrofo (Agenda, tests)

La suite completa lanzada a mano para la fase 0 de los bloqueantes de la 1.0 (run 47090194050, 2255 tests) dio un solo fallo: TF-AGC-38 comparaba el texto visible del bloque sin decodificar las entidades HTML, y con un apellido aleatorio como «O'Hara» (escapado como `&#039;`) no encontraba el nombre.

- El helper `bloque()` de `InterfazTest` decodifica las entidades del texto visible.
- TF-AGC-38 fija un apellido con apóstrofo, para que el caso no dependa del azar. TF-AGC-38 y 39 en verde.

---

## 2026-12-03 — Cabeceras destacadas en el día del centro (Agenda)

Petición del desarrollador: la cabecera de cada columna (nombre y cargo) se veía poco.

- `horas.blade.php`: cabecera en `bg-primary text-white`, con un borde blanco entre cabeceras contiguas y el cargo en `opacity-75`. Contraste: blanco sobre `$primary` (#2A5B8A) unos 6,9:1, y el cargo unos 5,4:1 (AA). Las cabeceras llevan `data-cabecera`.
- **Tests:** TF-AGC-38 comprueba también la cabecera destacada; en verde. `ui:auditar`, sin infracciones.
- **Decisión no prevista:** vale también para la semana de un profesional (cabeceras de los días), que usa la misma rejilla.

---

## 2026-12-03 — Día del centro: sin columna de horas ni texto de categoría en los bloques (Agenda)

Corrección de presentación pedida por el desarrollador (`DS-2026-12-03-03`).

- **Columna de horas:** fuera de `horas.blade.php`. Se solapaba con la del primer profesional y cada bloque ya lleva su hora; quedan las líneas de las horas en punto. Afecta también a la semana de un profesional, que usa la misma rejilla.
- **Texto del bloque:** `BloqueAgenda::texto()` devuelve null cuando la etiqueta solo repite la categoría («Libre», «Cita» de una persona protegida, «Pausa», «No disponible»…); `detalleVisible()` quita el tipo de cita si es «Cita» o coincide con la etiqueta. El bloque libre muestra solo hora e icono; la cita, hora, nombre y el tipo de cita si dice algo más. La leyenda se queda (el desarrollador eligió quitar el texto y no la leyenda).
- **Descripción** (título y lector de pantalla): `BloqueAgenda::descripcion()`, hora · categoría · texto · detalle, sin repetir nada. Antes salía «Cita · José Pérez · Cita» y «En otro centro · En otro centro».
- **Reserva de urgencias:** sin `op-agenda-trama`, en rojo suave sólido (`bg-danger-subtle`), para que su texto se lea; la trama queda para desplazamiento y pausa (comentario del SCSS y catálogo al día).
- `bloque.blade.php` pierde la rama sin nombres de la semana antigua, que ya no dibuja bloques; la ventana del día del profesional usa `detalleVisible()`.
- **Tests:** TF-AGC-38 (sin columna de horas; el libre y la protegida sin texto de categoría y con ella en la descripción; urgencias sin trama; nombre y tipo de cita visibles) y TF-AGC-39 [negativo] (ninguna descripción repite partes; comprobado que falla con la descripción anterior). `InterfazTest`, `QueryTest` y `PrivacidadTest`, 28 tests en verde. Pint, PHPStan, `npm run build` y `ui:auditar`, limpios.
- **Documentación:** `PD-2026-12-03-03` (`modulo-agenda-centro.md` §2 y §3.1 B).
- **Decisiones no previstas:** la columna de horas sale también de la semana de un profesional; la ventana del día (semana del centro) conserva el texto de la categoría, porque allí no hay leyenda.

---

## 2026-12-03 — Semana del centro: ventana del día del profesional, sin leyenda ni filtros que no usa (Agenda)

Corrección pedida por el desarrollador (`DS-2026-12-03-02`).

- **Leyenda y filtros:** en la semana del centro ya no salen la leyenda de colores, el tipo de hueco ni los interruptores «Solo huecos libres», «Mostrar anuladas» y «Agenda dinamizadora»; solo el perfil. Siguen en el día del centro y en la semana de un profesional. `AgendaCentroPage::agenda()` carga la semana solo con el perfil, de modo que un filtro dejado en el día no cambia el resumen.
- **Ventana del día:** el clic en una celda llama a `abrirDiaProfesional($id, $fecha)` y abre una ventana (`modal` de Bootstrap, `dia-profesional.blade.php`) con los bloques de ese profesional ese día, en orden de hora: una cita abre su detalle en el panel, un hueco libre abre dar cita (o es el destino en el modo mover y en «Nueva cita») y un evento, su detalle; al elegir, la ventana se cierra. «Ver el día del centro» lleva a la vista de día. Se cierra con Esc, con la X, al pulsar fuera y al cambiar de periodo, vista o centro. Un profesional que no está en la semana o una fecha fuera de ella no abren nada.
- **`accionBloque()` y `bloqueResaltado()`** en `AgendaCentroPage`: la acción de un bloque, compartida por la rejilla por horas (`bloque.blade.php`) y la ventana.
- **Tests:** TF-AGC-35 (la celda abre la ventana del profesional, sin los demás; Esc la cierra), TF-AGC-36 (cita → detalle, libre → dar cita; protegida sin nombre) y TF-AGC-37 [negativo] (profesional ajeno, fecha fuera de la semana o no válida; semana sin leyenda ni filtros; el filtro del día no cambia el resumen). TF-AGC-31 mira el filtro de tipo en el día. `InterfazTest` y `AccionesTest`, 25 tests en verde. Pint, PHPStan, `npm run build` y `ui:auditar`, limpios.
- **Documentación:** `PD-2026-12-03-02` (`modulo-agenda-centro.md` §3.1 y RN-AC-03).
- **Decisiones no previstas:** los filtros y la leyenda se quitan solo de la semana (en las vistas por horas sí funcionan); la ventana muestra los nombres de las citas como el día del centro, con la misma privacidad.
## 2026-12-03 — laravel/framework 12.75.0 (dependencias)

El hook de seguridad bloqueó el commit de la agenda por dos avisos publicados esta madrugada en `laravel/framework` 12.72.0: GHSA-cq3g-fj94-c8p3 (medio, validación de claves de array vacías) y GHSA-8h64-cpq2-9h2g (alto, denegación de servicio con un cuerpo JSON manipulado).

- `composer update laravel/framework` (12.72.0 → 12.75.0); solo cambia ese paquete en `composer.lock`. `composer audit`, sin avisos.
- **Decisión no prevista:** se descartó `--with-dependencies`, que subía Symfony de 7.4 a 8.2 (versión mayor); queda para una actualización propia.

---

## 2026-12-03 — Semana del centro resumida por celda (Agenda)

Corrección de usabilidad pedida por el desarrollador: en la semana del centro, la tira con todos los huecos de cada profesional y día quedaba tan estrecha que no se leía. Elegido el resumen por celda (`DS-2026-12-03-01`) frente a pintar solo los ocupados, usar sliders o quitar la vista.

- **`ProfesionalAgenda::resumen($fecha)`** devuelve `ResumenDiaAgenda` (nuevo):
  - título: «N libres», «1 libre», «Completo», «No disponible», «En otro centro» o «—»;
  - libres y citas (las anuladas no cuentan), con la ocupación en % (citas sobre citas más libres);
  - el primer hueco libre y, en una ausencia de varios días, «hasta dd/mm».
- **`ProfesionalAgenda::propuestos()`:** cuántos huecos de la celda están entre los resaltados de «Nueva cita» o del modo mover.
- **`semana.blade.php`:** ya no dibuja bloques. Cada celda es un botón que abre el día del centro, con el título (conserva `data-contador`), la barra de ocupación (`progress` de Bootstrap) con «N citas», «Primer hueco HH:MM», «N propuestos» y «hasta dd/mm». El nombre del profesional sigue abriendo su semana.
- **Estilos:** `op-agenda-tira` sale del SCSS y del catálogo; entra `op-agenda-ocupacion` (la `progress` más fina y con ancho mínimo). `npm run build` y `ui:auditar`, sin infracciones.
- **Tests:** TF-AGC-33 (resumen, en `QueryTest`), TF-AGC-34 (la semana no dibuja bloques, el resumen y la celda llevan al día; la baja sin su tipo) y TF-AGC-34 bis (propuestos en el modo mover), en `InterfazTest`. Los 5 ficheros de la agenda del centro, 42 tests en verde. Pint y PHPStan, limpios.
- **Documentación:** `PD-2026-12-03-01` (`modulo-agenda-centro.md` §3.1 A).
- **Decisiones no previstas:** la reserva de urgencias no entra en la ocupación ni en los libres (no se puede dar a una cita ordinaria); un día sin huecos que medir (solo eventos o huecos no disponibles) sale como «Completo» sin barra.

---

## 2026-12-02 — Solo tienen cita los roles del tipo de centro (Agenda)

Petición del desarrollador (`DS-2026-12-02-12`, alcance: toda la citación). Usa la configuración del commit anterior (Centro).

- **`ProfesionalesConCita`** (`Modules/Agenda/app/Services/Citas/`): la regla en un solo sitio. `ids($centro)` (subconsulta de usuarios con alguno de los roles con cita del tipo) y `exigir($usuario, $centro)` (`LogicException`).
- **Dónde se aplica:**
  - `AgendaCentroQuery`: la agenda del centro solo pinta a esos profesionales.
  - `DisponibilidadService::obtenerSlotsDe()`: los huecos que se ofrecen (bandeja, nueva cita, reprogramar, Cita Previa).
  - `CitacionService::crearCita()`: el punto único de creación (citar, citar directo, reprogramar, Cita Previa entrante, cita del encargo).
  - `GestionAusenciaService`: la reasignación del supervisor.
- **Tests:** `Modules/Agenda/tests/Feature/Citas/RolesConCitaTest.php`, TF-RCC-01 a 09 en verde. **Negativos comprobados:** sin la regla en los cuatro sitios fallan del 02 al 08. Adaptados `NoShowProfesionalTest` (PF-07.2), `ProfesionalItineranteTest` (PF-09.1) y `SlotsDisponibilidadTest` (PF-04.2): sus profesionales de `User::factory()` no tenían ningún rol y ahora necesitan `intervencion` para tener huecos. Regresión de 15 ficheros (agenda del centro, citación, huecos, ausencias, disponibilidad, encargo e interfaz del tipo de centro) en verde. Pint y PHPStan de lo tocado, limpios.
- **Datos de staging:** la única cita en la agenda de un profesional sin rol con cita era la de prueba de `aux1.ciam` (#102, 11 dic, `TEST_CIAM`, paso 4). El desarrollador pidió eliminarla. El borrado físico lo impide el trigger de solo inserción de `cita_eventos` (transacción deshecha, nada tocado), así que, por decisión del desarrollador, baja lógica de la cita y su solicitud (#102), hueco 5769 de nuevo libre y retirados sus dos registros del mundo (2026 y 2027). `AgendaCentroPruebaSeeder` ya no la crea.
- **Documentación** (propuestas): `PD-2026-12-02-09` (`modulo-tipo-centro.md` §2.1 y §4), `10` (`modulo-citas.md`, RN-05 quinquies) y `11` (`modulo-agenda-centro.md` RN-AC-02). `DS-2026-12-02-12` `aplicada`.
- **Decisiones no previstas:** una lista vacía significa que nadie tiene cita en los centros del tipo (TF-RCC-08); las citas que ya existen en agendas de profesionales sin rol con cita no se tocan en el código: siguen en la ficha y el buscador, pero no se pueden mover a otra agenda sin rol con cita.

---

## 2026-12-02 — Roles con cita en el tipo de centro (Centro)

Petición del desarrollador (`DS-2026-12-02-12`): solo tienen cita los profesionales con `intervencion` o `consulta_profesional`, configurable por tipo de centro en Filament, sin fijarlo en el código. Este commit es la parte de Centro; la regla la aplica Agenda en el siguiente.

- **Migración** `2026_12_02_400001_roles_con_cita_en_tipo_centro.php`: columna `tipos_centro.roles_con_cita` (jsonb) con valor por defecto `["intervencion", "consulta_profesional"]`; todos los tipos existentes quedan con él. Se aplica con el despliegue.
- **`TipoCentro`:** atributo `roles_con_cita` (array), con el mismo valor por defecto en memoria.
- **`ConfiguracionEfectivaCentro::rolesConCita()`:** propiedad «solo tipo», sin personalización por centro.
- **`TipoCentroService`:** al crear o actualizar, los roles tienen que existir (`DomainException`); la lista puede quedar vacía (nadie tiene cita).
- **Filament, `TipoCentroResource`:** sección «Citas» con «Roles con cita» (casillas con los roles, por defecto los dos).
- **Decisiones no previstas:** nombres de rol en una columna jsonb y no una pivote con `roles`: los tipos se crean antes que los roles en seeders y tests (`TestCase::tipoCentroId()`, la factoría), y todo tipo tiene que nacer con la regla. Mismo patrón que los roles sugeridos por cargo (nombres de rol validados contra `roles`).
- Tests: TF-RCC-01 y 09 (en el commit de Agenda) e `InterfazTipoCentroTest` en verde; Pint y PHPStan de lo tocado, limpios.

---

## 2026-12-02 — Agenda del centro, cierre (Agenda, documentación)

Instrucción: `docs/instrucciones-cli/2026-12-agenda-centro.md`, cierre.

- **Suites:** las de Agenda, Ciudadanía y Acceso no se lanzan por módulo en local (límite de 15 ficheros del hook); se cubren con la suite completa lanzada a mano sobre `97f41b6` (run `46972293149`): 2 238 tests, **2 fallos**, corregidos:
  - **TF-STG-30** (`tests/Feature/Inicio/MenuYSupervisionTest.php`), causado por esta tarea: con `intervencion` + `consulta_basica`, el menú tiene ahora «Agenda del centro» detrás de «Citación» (`agenda.ver_centro`, como pide el diseño). Adaptado; no estaba en la regresión del paso 1.
  - **TF-CBA-10** (`Modules/Ciudadania/tests/Feature/ConsultaBasica/ProtegidosConsultaBasicaTest.php`), inestable y anterior a la tarea: el apellido de `$marta` sale de Faker (`CircuitoTestSetup::personaEnCentro()`) y esta vez fue «Cole», que está dentro de «Colectivo especialmente protegido». Ahora comprueba que no aparece el nombre completo.
  - Los dos ficheros, 7 tests en verde. Los 5 ficheros de la agenda del centro (TF-AGC-01 a 32, 39 tests, negativos comprobados) quedaron en verde en el paso 3. CI/CD, «Calidad de código» y despliegue de `97f41b6` en verde (`46932495400`, `46932495375`).
- **Documentación** (fuentes protegidas, como propuestas): `PD-2026-12-02-04` (`modulo-agenda-centro.md`: estado «implementado», ámbito con un centro por UO, citas pasadas, solicitud en gestión, canal en la solicitud, auditoría, motivo al reprogramar, permiso y decisiones), `05` (`modulo-agenda.md` §5), `06` (`modulo-citas.md` §6), `07` (`roles-consulta-basica-tramitacion.md` §3.4) y `08` (`modulo-usuarios-permisos.md` §4.4). El design system ya estaba en `PD-2026-12-02-03`.
- **Decisiones de sesión:** `DS-2026-12-02-08` a `11`, `aplicada`, con el commit y el sitio de cada una.
- **BACKLOG:** «Probar en staging: agenda del centro, perfil ventanilla» en §2.3 (pruebas en staging, ronda 2), con los datos del paso 4. Siguen abiertas las cuatro entradas que dejó la tarea: `CitaPage` con protegidas, la bandeja sin registro de accesos, reprogramar citas pasadas y el canal en `cita_eventos`.
- Sin código de la aplicación ni migraciones; dos tests adaptados.

---

## 2026-12-02 — Agenda del centro, paso 4: datos de prueba en staging (Agenda, demo)

Instrucción: `docs/instrucciones-cli/2026-12-agenda-centro.md`, paso 4.

- **Comprobación previa** (solo lectura), del 2 al 16 de diciembre, en el CIAM Puente de Vallecas (centro 13) y en el CSS Entrevías (centro 14, el de los usuarios `*.css`, que es el «CSS de pruebas»): solo había reservas de urgencias (310 y 88 libres). Faltaban la ausencia de varios días, el evento interno con título y ciudadano y la cita de una persona protegida en los dos centros, y la cita de `aux1.ciam` en su agenda (tenía 0).
- **Seeder** `database/seeders/Demo/AgendaCentroPruebaSeeder.php`: aditivo e idempotente con `DemoRegistrador` (etiqueta `TEST_CIAM`, mundo «Prueba CIAM»). Con `AGENDA_DRY_RUN=1` lo hace todo y lo deshace. Las citas se dan con `CitacionService::citarDirecto()` (la ventanilla de cada centro), el evento con `BloqueoAgendaEventoService` y la ausencia con `ExcepcionProfesional`, cuyo observer anula los huecos.
- **Creado en staging** (simulación deshecha, ejecución real y segunda ejecución sin crear nada):
  - **CIAM:**
    - baja de `ts2.ciam` del 14 al 16 de diciembre (excepción #15);
    - evento interno «Coordinación del caso de una usuaria» el 10 de diciembre a las 12:00, con `ts1.ciam` y `psicologa.ciam` y una usuaria del mundo referenciada (#21);
    - cita de «Lucía Prueba Protegida», protegida y con Historia Social en el CIAM, con `ts1.ciam` el 11 de diciembre (#101);
    - cita de otra usuaria del mundo en la agenda de `aux1.ciam` el 11 de diciembre.
  - **CSS Entrevías:**
    - baja de `edu.css` del 14 al 16 de diciembre (#16);
    - evento interno «Coordinación del caso de Andrés» el 11 de diciembre a las 12:00, con `ts1.css` y `dir.css` y «Andrés Prueba Agenda» referenciado (#22);
    - cita de «Elena Prueba Protegida», protegida y con Historia Social en el CSS, con `ts1.css` el 15 de diciembre (#103).
  - En total: 2 excepciones, 2 eventos, 3 personas ficticias, 2 historias sociales, 3 citas y sus 3 solicitudes, todas en `demo_world_registros`.
- **Efectos sobre datos de staging que no son del mundo** (los del dominio): la ausencia anuló las líneas y los huecos libres de `ts2.ciam` y `edu.css` esos tres días; se eligieron fechas sin citas suyas, y el seeder se para si encuentra alguna. El evento bloqueó los huecos libres de los convocados de 12:00 a 12:45. Las citas dejan sus eventos en `cita_eventos` y los avisos de siempre.
- **Lo que pinta la agenda**, según el servicio: la semana del 7 de diciembre, los eventos como «Reunión de equipo» (sin título) y la cita protegida con nombre para la ventanilla de su centro (F4-1); la del 14, «No disponible» en los tres días de baja.
- Pint y PHPStan del seeder, limpios. Sin test propio: depende de los centros y usuarios de staging; la idempotencia y el resultado se comprobaron contra staging.

---

## 2026-12-02 — Agenda del centro, paso 3: interfaz (Agenda)

Instrucción: `docs/instrucciones-cli/2026-12-agenda-centro.md`, paso 3. Diseño: `docs/modulo-agenda-centro.md` §3.

- **`AgendaCentroPage`** completa, con tres traits nuevos en `Modules/Agenda/app/Livewire/Citas/Concerns/`: `DaCitasEnAgenda` (dar cita en un hueco y nueva cita con propuesta de huecos), `MueveCitasEnAgenda` (modo mover y cancelar) y `BuscaCitasEnAgenda` (buscador de citas). Reutiliza `BuscaPersonas`, `FormularioSolicitudCita` y `ConLayoutDeCitas`. Todas las acciones pasan por `CitacionService` (`citarDirecto`, `citar`, `reprogramar`, `cancelar`); la pantalla no repite sus reglas.
- **Vistas** (`agenda-centro-page.blade.php` y `partials/agenda-centro/`: `semana`, `horas`, `bloque` y `panel`):
  - **Semana del centro:** tira proporcional por profesional y día, sin nombres de ciudadanos, con «N libres» o «Completo».
  - **Día del centro** (columnas = profesionales) y **semana de un profesional** (columnas = días, con «Primer hueco libre»): bloques colocados por hora, nombre si la persona es visible y línea de «ahora».
  - **Barra:** centro, anterior / Hoy / siguiente, fecha, filtros (perfil, tipo de hueco salvo en modo básico, solo libres, anuladas, agenda dinamizadora), «Buscar cita», «Nueva cita» y la leyenda siempre visible.
  - **Teclado:** flechas, H y Esc. **Refresco:** `wire:poll.60s.visible` y al volver a la pestaña.
- **Panel lateral:**
  - **Detalle de cita:** registra el acceso con `AccesoExpediente` (AC-5, `DS-2026-12-02-08`), solo si la persona es visible. La persona protegida sale como «Persona con protección especial», sin nombre, teléfono ni enlace a la ficha.
  - **Dar cita:** tipos compatibles con el hueco y su etiqueta pública; en la reserva de urgencias, solo «Urgente»; canal presencial o teléfono, que queda en la solicitud (`DS-09`). Antes de confirmar avisa de la solicitud pendiente («Citar esa solicitud»; si la gestiona otra persona, solo aviso: `DS-11`), de que no es su profesional de referencia y de otra cita ese día. Modo `referencia` o `profesional_concreto`. Al terminar, resumen con «Abrir ficha».
  - **Nueva cita:** propuestas resaltadas en la rejilla; con destino «su referencia», salta a la semana de esa persona.
  - **Reprogramar:** resalta los huecos compatibles (`paraReprogramar`), con el conmutador «mismo profesional / cualquiera del perfil». Confirmación antes → después, a petición de quién y motivo con «A solicitud del ciudadano» por defecto (`DS-10`).
  - **Cancelar:** motivo obligatorio, a petición de quién y «Abrir solicitud nueva» desmarcada.
  - **Buscador:** por nombre, documento o teléfono exacto. Las citas de este centro llevan «Ver en la agenda»; las de otros, centro y dirección; las personas protegidas, sin datos (F4-1).
  - **Hueco ocupado entretanto:** «Este hueco acaba de ocuparse. La agenda se ha actualizado.» (RN-AC-08).
- **Estilos:** tokens `$vida-evento`, `$vida-evento-soft` y `$vida-evento-ink` y `_op-agenda-centro.scss` con 8 clases `op-agenda-*` en el catálogo (trama, evento interno y estructura de la rejilla). El resto, Bootstrap. Las clases de cada categoría salen de `CategoriaBloqueAgenda::clasesBloque()` (`FuenteClasesCss`). Propuesta para el design system: `PD-2026-12-02-03` (tokens nuevos y trama con `repeating-linear-gradient`).
- **Tests:**
  - `AccionesTest`: TF-AGC-19 a 29 y cuatro casos más (canal teléfono, solicitud en gestión por otra persona, destino no compatible).
  - `InterfazTest`: TF-AGC-13 en el HTML, 14 a 16 en las tres vistas y el detalle, 31 y 32.
  - Los 5 ficheros de la agenda del centro (39 tests) en verde.
  - **Negativos comprobados:** la semana con nombres hace fallar el TF-AGC-15, y el detalle sin registro, el 32. El 27 se escribió antes de su protección y fallaba.
- **Decisiones no previstas:**
  - **TF-AGC-27 encontró que `CitacionService::reprogramar()` acepta una cita confirmada ya pasada** (pendiente de cierre): ni el servicio ni la policy miran la hora. Sin tocarlos (fuera de alcance), la pantalla solo reprograma y cancela citas confirmadas futuras, también si la petición llega directa. Al BACKLOG.
  - El selector de tipos de «Nueva cita» da siempre la etiqueta pública, también a supervisión (en esta pantalla nunca sale el nombre interno).
  - El buscador también busca por **teléfono exacto**, con el mismo hash que el alta (`telefono_hash`), porque el diseño lo pide y `BuscadorPersonasCita` no lo hace.
  - El profesional elegido en la semana de un profesional se recuerda en la sesión.
- `npm run build`, `ui:auditar`, Pint y PHPStan de lo tocado, limpios. El PHPStan completo del CI rechazó en `83b0408` un `where('tipos_slot.id', …)` dentro de un `whereHas` que el análisis por directorio no ve; corregido con `whereKey()` en el commit siguiente.

---

## 2026-12-02 — Agenda del centro, paso 2: servicio de lectura (Agenda)

Instrucción: `docs/instrucciones-cli/2026-12-agenda-centro.md`, paso 2.

- **`AgendaCentroQuery`** (`Modules/Agenda/app/Services/Citas/AgendaCentro/`), solo lectura: para un centro, un rango y un usuario devuelve `AgendaCentro` (días en que abre el centro, hora de apertura y de cierre, profesionales) con `ProfesionalAgenda` y sus `BloqueAgenda` por día. Filtros en `FiltrosAgendaCentro` (perfil, tipo de slot, solo libres, mostrar anuladas, agenda dinamizadora).
- **Enum `CategoriaBloqueAgenda`** con las 13 categorías de la instrucción, su texto y su icono (heroicon).
- **Privacidad (RN-AC-04), en el servicio:** de la cita se cargan solo las columnas que se pintan (sin `motivo` ni solicitud) y la etiqueta pública del tipo, también para supervisión; el nombre del ciudadano, solo si `PresentacionPersona::visible()` (la regla de F4-1 que ya usa el buscador de citas); si no, «Cita» y `protegida`. Evento interno: el tipo del catálogo `tipo_evento_agenda`, sin título ni ciudadanos (no se cargan). Ausencia: «No disponible» y «hasta dd/mm», sin tipo ni notas. Otro centro: «En otro centro», sin el nombre.
- **Acciones** por `CitaPolicy` (`PermisosAgendaCentro`): `dar_cita`, `reprogramar`, `cancelar` (cita confirmada futura) y `abrir_ficha` (persona visible). La respuesta de la policy se reutiliza por centro y por «cita propia o ajena», que es lo único que distingue (RN-05 bis); preguntarle por cada bloque consultaba la UO una vez por cita.
- **Rendimiento:** consultas fijas por rango (TF-AGC-30: las mismas con 5 que con 20 profesionales). Semana del 7 dic del CIAM Puente de Vallecas en staging, la más cargada (10 profesionales, 835 bloques): **669 ms y 46 consultas** en esta máquina (1 CPU), por debajo del segundo exigido. Las consultas por día (horario y cierres del centro) no dependen del número de profesionales.
- **Tests:** `QueryTest` (TF-AGC-06 a 13 y 30) y `PrivacidadTest` (TF-AGC-14 a 18, la parte del servicio; el HTML de las vistas se comprueba en el paso 3), 14 tests en verde, con el escenario en `Modules/Agenda/tests/Concerns/AgendaCentroTestSetup.php` sobre `CitasTestSetup`. **Negativos comprobados:** cada uno falla si se rompe su protección (nombre interno del tipo en el bloque, persona protegida siempre visible, título del evento, tipo de la excepción, nombre del otro centro, policy sin reutilizar).
- **Decisiones no previstas:**
  - Un hueco libre o de urgencias **que ya empezó** no se ofrece (no sale en la rejilla).
  - **Pendiente de cierre** = confirmada con `pendiente_cierre` o cuya hora de fin ya pasó (el aviso nocturno puede no haber marcado aún la cita).
  - Las citas **reasignadas** y las de **incomparecencia del profesional** van con las anuladas (solo con el filtro): ya no ocupan ese hueco del profesional.
  - **Tramo de una ausencia:** su franja si es parcial; si no, la jornada del profesional en el centro ese día (también si la ausencia ha anulado las líneas del cuadrante); sin jornada, el horario del centro. Bajo una ausencia no se ofrece ningún hueco.
  - Un **tipo de evento interno** que no está en el catálogo (`coordinacion`, `sesion_interna` en staging) se pinta como «Reunión».
  - De una **sesión de actividad** dinamizadora se pinta el tipo y, si es externa, la ubicación; no el título de la actividad (el diseño pide tipo y espacio o entidad).
  - La **pausa** es el hueco entre dos franjas de la línea del cuadrante en el centro (paso 0).
- Pint y PHPStan limpios. Sin migraciones ni vistas (el paso 3 pinta la estructura).

---

## 2026-12-02 — Agenda del centro, pasos 0 y 1: permiso, ruta y menú (Agenda)

Instrucción: `docs/instrucciones-cli/2026-12-agenda-centro.md`. Diseño: `docs/modulo-agenda-centro.md`.

- **Paso 0** (verificación, sin código): suite nocturna completa lanzada a mano sobre `f7c663a` (run `46899981068`), en verde: no hay fallos previos. Referencia de rendimiento en staging: CIAM Puente de Vallecas, 10 profesionales con perfil, 836 slots por semana. Contradicciones con el código resueltas por el desarrollador: `DS-2026-12-02-08` (AC-5: la bandeja de citación no registra accesos; la agenda registra al abrir el detalle), `09` (canal en la solicitud, no en `cita_eventos`) y `10` (motivo obligatorio al reprogramar, por defecto «A solicitud del ciudadano»); criterios por defecto en `11`.
- **Permiso** `agenda.ver_centro` para `consulta_basica`, `tramitacion` y `supervision`: `PermisosSeeder`, `RolesSeeder` y migración `2026_12_02_300001_permiso_agenda_ver_centro.php` (crea el permiso y lo asigna en las BD ya sembradas; se aplica con el despliegue).
- **Ruta** `GET /citacion/agenda` (`agenda.centro`) → `Modules\Agenda\Livewire\Citas\AgendaCentroPage`, con `permission:agenda.ver_centro`. Parámetros `centro`, `vista`, `fecha`, `profesional` y `cita` en la URL. Esqueleto: cabecera, selector de centro (solo con más de uno) y un estado vacío; la rejilla llega en el paso 3.
- **Centros:** los de las UO a las que el usuario está adscrito (`CentroDeUsuario::centros()`, el ámbito de RN-05 ter), por defecto el activo; uno ajeno en la URL o en el selector → 403.
- **Menú y página de inicio:** entrada «Agenda del centro» en la sección de citación, detrás de la bandeja, por permiso; superficie `Superficie::AgendaCentro`, elegible como página de inicio y detrás de la bandeja en la prioridad automática.
- **Tests:** `Modules/Agenda/tests/Feature/AgendaCentro/AccesoTest.php`, TF-AGC-01 a 05 en verde; negativos de 01 y 04 comprobados (sin el middleware o sin la comprobación del centro, fallan). Adaptados TF-STG-27 y 28 (`tests/Feature/Inicio/PaginaInicioTest.php`): `consulta_basica` ya tiene dos superficies, así que «una sola superficie» se prueba con un rol que solo tiene `citas.gestionar`. Regresión: acceso, inicio, menú, encargo, comunitaria y bandeja de mensajes (7 ficheros, 70 tests) en verde.
- **Decisiones no previstas:**
  - **Un centro por UO** (índice `centros_una_por_uo`): el «otro centro de la misma UO» de los datos de prueba no puede existir. En los tests, el segundo centro de la ventanilla es el de otra UO a la que también está adscrita.
  - **Abrir la pantalla no exige `citas.gestionar`**, solo `agenda.ver_centro` (TF-AGC-02: dárselo a un rol que no lo tiene abre la pantalla). Las acciones siguen en `CitaPolicy`.
- Pint, PHPStan de lo tocado y `ui:auditar` limpios.

---

## 2026-12-02 — El planificador no se apila si se atasca (staging)

Área: crontab del usuario `jupiter` en la máquina de staging (no está en el repositorio). Origen: BACKLOG «Robustez del despliegue y de staging», punto (2); decisión del desarrollador del 2026-12-02.

- La línea de `schedule:run` pasa a `cd /var/www/vida-project/vida && flock -n /tmp/vida-schedule.lock php artisan schedule:run >> storage/logs/scheduler.log 2>&1`: si la ejecución anterior sigue viva, la nueva sale sin hacer nada en lugar de sumarse (el 1 dic se amontonaron 89 y tumbaron el despliegue de `bd3b4af`). La línea de `acme.sh` no cambia.
- Copia del crontab anterior: `/home/jupiter/crontab-antes-flock-2026-12-02.bak` (para volver atrás: `crontab /home/jupiter/crontab-antes-flock-2026-12-02.bak`).
- **Comprobación:** a las 13:29 el cron creó `/tmp/vida-schedule.lock` y a las 13:30 `scheduler.log` registró `EscalarAlertasVencidasJob … DONE`: el planificador sigue corriendo cada minuto.
- Run del despliegue con `concurrency` y `command_timeout` (entrada siguiente, `2dd0caf`): `46891014646`, `test` y `deploy` en verde.

---

## 2026-12-02 — Despliegues de uno en uno y con más margen de tiempo (CI/CD)

Área: `.github/workflows/ci.yml`, job `deploy`. Origen: BACKLOG «Robustez del despliegue y de staging», punto (1); decisión del desarrollador del 2026-12-02 (aplicar la propuesta de `concurrency`, `command_timeout` y `flock` del planificador).

- **`concurrency: { group: deploy-staging, cancel-in-progress: false }`** en el job `deploy`: un despliegue a la vez; el siguiente espera. No se cancela el que corre (quedaría a medias en `migrate` o con `node_modules` incompleto); GitHub guarda un solo pendiente y el más nuevo sustituye al anterior, sin pérdida porque cada despliegue hace `git reset --hard origin/master`. Causa: los despliegues solapados de `e97b48b`/`7211d82` (1 dic) y de `f292efa`/`e0c0dba` (2 dic) fallaron en `npm ci` con `ENOTEMPTY`. El job `test` queda fuera del grupo (PR y push siguen en paralelo).
- **`command_timeout: 30m`** en `appleboy/ssh-action` (por defecto 10 min, que con la máquina cargada no bastaron a `vite build` el 1 dic).
- **Comprobación:** tras el push, el despliegue de este commit en verde; la cola se verá en Actions como «Waiting» si llegan dos push seguidos.
- **Decisiones de implementación:** sin candado `flock` dentro del script de despliegue (los relanzamientos también respetan el grupo) ni caché de `node_modules` en el servidor.

---

## 2026-12-02 — Comentarios y PHPDoc solo donde dicen algo que el código no dice (Comunitaria)

Área: `Modules/Comunitaria/app` (solo comentarios y docblocks). Origen: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, tarea 5 (informe de calidad del 2026-12-02, hallazgo 4; `DS-2026-12-02-04`, ya `aplicada`). **Sin cambios de conducta ni de código.**

- **Medición** (script que recorre `Modules/Comunitaria/app` con `token_get_all()` y cuenta las líneas de `T_COMMENT`/`T_DOC_COMMENT`, y con `preg_match_all` los `@return void` y `@param`):

  | | Antes | Después |
  |---|---|---|
  | Líneas de los 39 ficheros | 5 411 | 4 389 |
  | Líneas de comentario | 2 165 | 1 143 |
  | `@return void` | 69 | 0 |
  | `@param` | 288 | 69 |
  | Docblocks | 364 | 319 |

  Por carpeta, las líneas de comentario: Services 686 → 385, Http 678 → 316, Models 385 → 283 (quedan los `@property` y los genéricos de las relaciones), Policies 274 → 68, Data 79 → 65, Support 25 → 7, Enums 19 → 9, Providers 19 → 10.
- **Cómo:** (1) limpieza mecánica por tokens: fuera los `@return void`; los `@param`/`@return` sin descripción cuyo tipo es exactamente el nativo de la firma; los `@var T` sin descripción sobre una propiedad tipada igual (con descripción, queda solo la descripción), y los docblocks que se quedan vacíos (los de una sola línea se compactan a `/** … */`). (2) A mano, los resúmenes que solo repiten el nombre: los «Pinta…» de `render()`, los «Si el usuario…» que repiten el método, relaciones como «Quién la cerró.», scopes como «Solo los activos.», «Etiqueta legible del estado.», `register()` vacío, habilidades de policy como «Ver una actividad.», y `modificarSesion()` (el ejemplo de la instrucción, que conserva su `@return ResultadoAgenda<SesionActividadComunitaria>`). Se conservan los resúmenes que añaden un estado, una restricción o un efecto («Edita un contacto activo.», «Cierra el alta sin guardar.», «null en el alta»), los formatos («(Y-m-d)», «espacio / entidad»), las reglas citadas, los genéricos y formas de array, los `@property`, los `@throws`, el `@var` inline que guía a PHPStan y los cuatro comentarios inline (todos explican un porqué). Los 69 `@param` que quedan son genéricos o formas de array, o llevan formato o semántica.
- **CI-08:** `php ci08.php HEAD $(git diff --name-only -- vida/Modules/Comunitaria/app)`: para cada fichero compara `token_get_all()` sin `T_COMMENT`, `T_DOC_COMMENT` ni `T_WHITESPACE` entre `HEAD` y el fichero nuevo. Resultado: «CI-08: OK (35 ficheros, tokens idénticos)». Ningún `use` huérfano (los tipos quitados eran los mismos de la firma).
- **Tests:** nuevo `ComentariosSinRellenoTest` (TF-QC-18: ningún `@return void` en `Modules/Comunitaria/app`, exacto, y ninguno de siete patrones de resumen de relleno); comprobado en negativo (con los ficheros anteriores falla). Tests de Comunitaria (los 11 ficheros de `Modules/Comunitaria/tests/Feature`, una tanda): 55 tests en verde.
- **Calidad:** PHPStan de `Modules/Comunitaria` sin errores (el módulo no tiene entradas en el baseline: ninguna línea quitada la necesitaba el análisis); Pint limpio; CI-05 sin líneas nuevas en el baseline.
- **Decisiones de implementación:** un solo commit para el módulo (el punto 3 permite dividir por subcarpeta solo si no se revisa de una vez; el diff es casi todo borrado de líneas de comentario y CI-08 prueba que no cambia código). Se mantienen los `@throws DomainException` sin motivo (la instrucción manda conservar los `@throws`). El mismo problema en otros módulos va al BACKLOG con las cifras.
- **CI (`fdfe52c`):** «Calidad de código» en verde (run `46888981581`); CI/CD y despliegue en verde (`46888981486`).

---

## 2026-12-02 — Topes de duración y de desplazamiento, ventana de portada y duraciones por defecto desde la configuración del centro (Comunitaria)

Área: módulo `Comunitaria`. Origen: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, tarea 4, commit 2 (informe de calidad del 2026-12-02, hallazgo 2; `DS-2026-12-02-01` a `03` y `05` a `07`, ya `aplicada`). Con este commit la tarea 4 queda cerrada.

- **Desplazamiento (tabla A):** `AgendaDinamizadoraService::aplicar()` (A2) y `VinculoService::rellenar()` (A4) llaman a `ReglasParametrosComunitarios::exigirDesplazamiento()` con el máximo efectivo del centro, en lugar de «solo negativos» y del 240. `FichaPage` (A5) deja solo la validación de formato (`nullable|integer`) y el rango lo da el servicio; su `max` y el de `form-evento.blade.php` (A3) salen del valor efectivo. A1 está en `EventoAgenda` (`e0c0dba`); A6 a A8, en el commit 1 (`07214fc`).
- **Duración (tabla B):** `AgendaDinamizadoraService::aplicar()` llama a `exigirDuracion()` (B1: camino único de programar y modificar reuniones y de añadir y modificar sesiones). En el formulario (B3), un aviso bajo la hora de fin cuando las horas pasan del tope (`FormularioEventoComunitario::avisoDuracion()`); la regla vive en el servidor.
- **Portada (§4.4):** `PortadaPage::ventanaDias()` con la ventana efectiva de su centro; «Próximas reuniones y sesiones (N días)» y el texto de vacío salen de ese valor.
- **Formularios (§4.5):** «Nueva reunión» y «Nueva sesión» nacen sin hora de inicio ni de fin. `FormularioEventoComunitario::updatedHoraInicio()` propone el fin con la duración por defecto del centro (`duracionPropuesta()`: la de reunión en el alta de `ReunionPage`, la de sesión en el modal «nueva» de `ActividadPage`, null al editar), salvo que la hora de fin se haya cambiado a mano (`$horaFinPropuesta`); no pasa de las 23:59. `ev-inicio` y `ev-fin` pasan de `wire:model` diferido a `wire:model.blur` (una petición al salir del campo; no `.live`, por el aviso del BACKLOG sobre su coste).
- **Cambios de conducta (§4.6):** (1) formularios sin hora de comienzo y con el fin propuesto; (2) el servidor rechaza un desplazamiento de evento por encima del máximo; (3) el tope baja de 240 a 60 por trayecto; (4) tope de 240 minutos para reuniones y sesiones; (5) el 30 + 30 se hereda del tipo y la supervisión personaliza los siete (commit 1). El mensaje de un desplazamiento negativo en el servicio de agenda pasa de «no puede ser negativo» a «tiene que estar entre 0 y N minutos», el de la regla única. Para los centros existentes, ventana (14), duraciones por defecto (60 y 120) y 30 + 30 no cambian.
- **Comprobación previa de datos (§4.3):** ver la entrada de `e0c0dba`: 0, 0, 0 y 0.
- **Tests:** nuevo `LimitesDeAgendaTest` (TF-QC-12, también con el `max` de los formularios; TF-QC-13, con el negativo del interno de 480; TF-QC-14; TF-QC-15) y `SinLiteralesDeParametrosTest` (TF-QC-17, recorre `Modules/Comunitaria/app` y sus vistas, `Modules/Supervision/app` y sus vistas y `CentroService`; y `default(30)` en `CentroResource`). Regresión de la instrucción (`VinculosTest`, `ReunionesTest`, `ActividadesTest`, `PermisosTest` de Comunitaria y de Centro, `ActivacionTest`, `ConfiguracionEfectivaTest`, `InterfazTipoCentroTest`, `SupervisionTest`) y `LimitesDeAgendaTest`: 98 tests en verde; TF-QC-17, en verde. Los tests de Agenda que guardan eventos (`EventoAgendaTest`, `FranjaBloqueoTest`, `RegresionEventosTest`, `EventosSupervisorTest`) quedan para la suite nocturna: no están en la lista de la instrucción, que es el techo.
- **Comprobaciones:** CI-03 (`rg "\b240\b|addDays\(14\)"` fuera de tests y migraciones) solo encuentra los defectos de `TipoCentro::$attributes` y `TipoCentroResource` (y coordenadas del topojson de secciones censales, ajenas). CI-05: sin líneas nuevas en el baseline. Pint y PHPStan (Comunitaria, el modelo de Agenda y la regla) limpios; `npm run build` + `ui:auditar` sin infracciones.
- **Abiertas:** `PD-2026-12-02-01` (`docs/modulo-tipo-centro.md` §4 y §9) y `PD-2026-12-02-02` (`docs/modulo-intervencion-comunitaria.md`: RN-07, RN-15 nueva, §3.2, §8, §11), las del apéndice B, `pendiente`; la segunda avisa de que `PD-2026-12-01-12` propone otro texto para el mismo §3.2 paso 2 y da el texto combinado.
- **Decisiones de implementación:** la regla vive en `ReglasParametrosComunitarios` (Centro), no en Comunitaria, porque la usa también `EventoAgenda` (Agenda no depende de Comunitaria). La tarea 4 sale en cuatro commits en vez de dos: el commit 2 de la instrucción se divide en Centro (`f292efa`), Agenda (`e0c0dba`) y Comunitaria (este), por la regla de módulos compartidos de CLAUDE.md §4. Propuesta del fin con `wire:model.blur`, no `.live`.
- **CI (`1c67603`):** «Calidad de código» en verde (run `46885014278`); CI/CD y despliegue en verde (`46885014409`). Los despliegues de `f292efa` (`46884226253`) y `e0c0dba` (`46884360584`) fallaron por solaparse (dos push con 44 s de diferencia; `npm ci` con `ENOTEMPTY`), sin relación con el código; el de `1c67603` despliega los tres.

---

## 2026-12-02 — `EventoAgenda` aplica los topes del centro al guardar (Agenda)

Área: módulo `Agenda`. Origen: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, tarea 4, commit 2, puntos A1 y B2. Va aparte, antes de Comunitaria (CLAUDE.md §4; la instrucción no junta Agenda y Comunitaria en un commit).

- `EventoAgenda::validarLugarYCategoria()` (hook `saving`) llama a `ReglasParametrosComunitarios::exigirDesplazamiento()` para cualquier evento con desplazamiento, y a `exigirDuracion()` para los de categoría `dinamizadora`. **Cambio de conducta (§4.6, 2 y 4):** antes solo rechazaba desplazamientos negativos y no tenía tope de duración. Los eventos internos no tienen tope de duración (`EventosSupervisorPage` sin tocar). Solo lee el centro cuando hay algo que comprobar (desplazamiento mayor que 0 o evento dinamizador), para no sumar consultas a los guardados de eventos internos.
- **Comprobación previa de datos (§4.3), en la BD compartida tras el despliegue del commit 1, solo lectura:** eventos con un trayecto > 60: 0; dinamizadores de más de 240 minutos: 0; vínculos con un trayecto > 60: 0; centros con un desplazamiento por defecto > 60: 0 (los 5 heredan del tipo). Ninguna fila: se activa la validación.
- **Tests:** TF-QC-12 (guardado de un evento con 45 y 46 sobre un máximo de 45; otro centro con 60 acepta 46) y TF-QC-13 (dinamizador de 121 minutos rechazado; interno de 480 se guarda), en `LimitesDeAgendaTest` (commit de Comunitaria). Pint y PHPStan del modelo limpios (se quitó una comparación con null que PHPStan marcaba como siempre cierta: `centro_id` no es nulo).

---

## 2026-12-02 — Regla única de los topes de desplazamiento y de duración del centro (Centro)

Área: módulo `Centro`. Origen: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, tarea 4, commit 2 (preparación). Va aparte, antes de Agenda y de Comunitaria, porque Centro es un módulo compartido (CLAUDE.md §4).

- `ReglasParametrosComunitarios` gana `exigirDesplazamiento(Centro, ?int $ida, ?int $vuelta)` (cada trayecto entre 0 y el máximo efectivo del centro; null es «por defecto» y no se comprueba; mensaje «El desplazamiento tiene que estar entre 0 y N minutos.»), `exigirDuracion(Centro, $inicio, $fin)` (fin menos inicio, sin desplazamiento, no pasa de la duración máxima efectiva; «Una reunión o sesión no puede durar más de N minutos (de HH:MM a HH:MM son M).») y `minutosDelDia()`. Es el método único de la regla que piden A2 y B1: lo llaman `EventoAgenda`, `AgendaDinamizadoraService` y `VinculoService` (commits siguientes). Si los dos trayectos son 0 o null no lee la configuración (sin consultas).
- **Tests:** la regla la ejercitan TF-QC-12 y 13 (`LimitesDeAgendaTest`, con el commit de Comunitaria); sin conducta nueva hasta que la usen. Pint y PHPStan del fichero limpios.
- **Run de «Calidad de código» del commit 1 de la tarea 4** (`07214fc`): `46878996038`, en verde; CI/CD y despliegue en verde (`46878996074`; la migración `2026_12_02_200001` aplicada en staging).

---

## 2026-12-02 — Parámetros de la intervención comunitaria en el tipo de centro, sobrescribibles por centro (Centro)

Área: módulo `Centro` (con `Supervision`, los recursos de Filament y una línea de `Comunitaria`). Origen: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, tarea 4, commit 1 (informe de calidad del 2026-12-02, hallazgo 2; decisiones `DS-2026-12-02-01` a `03` y `05` a `07`).

- **Migración** `2026_12_02_200001_parametros_comunitarios_en_tipo_y_centro`: siete `smallInteger` en `tipos_centro` con su valor inicial (`duracion_maxima_evento_min` 240, `desplazamiento_maximo_min` 60, `desplazamiento_ida_defecto_min` 30, `desplazamiento_vuelta_defecto_min` 30, `ventana_portada_dias` 14, `duracion_reunion_defecto_min` 60, `duracion_sesion_defecto_min` 120) y los mismos en `centros`, nulables (null = hereda). Los dos desplazamientos por defecto, que ya estaban en `centros` como `NOT NULL default 30`, pasan a nulables sin defecto, y un valor igual al del tipo pasa a null. El `down()` devuelve a cada centro su valor efectivo. **Datos (BD compartida, lectura antes del despliegue):** 5 centros, los 5 con 30 + 30: los 5 quedan heredando y ninguno personalizado; el valor efectivo no cambia. La migración la aplica el despliegue a staging al hacer push (decisión del desarrollador: no se lanza en local).
- **Modelos:** `TipoCentro` y `Centro` (`@property`, `$fillable`, `$casts`; en el tipo, `$attributes` con los valores iniciales). No entran en `CentroService::PROPIEDADES_DEL_TIPO`.
- **Valor efectivo:** `ConfiguracionEfectivaCentro` con un método por parámetro (`$centro->x ?? $tipo->x`), `parametrosComunitarios()` con los siete, la constante `PARAMETROS_COMUNITARIOS` y los siete en `origen()`.
- **Reglas:** nueva `Modules/Centro/app/Services/TipoCentro/ReglasParametrosComunitarios.php`, con los rangos (desplazamientos ≥ 0; ventana y duraciones ≥ 1; enteros) y la coherencia con los valores efectivos (desplazamientos por defecto ≤ máximo; duraciones por defecto ≤ duración máxima), las mismas en `CentroService::actualizar()` (en lugar del bucle con el 240; acepta null para volver al tipo) y en `TipoCentroService::actualizar()`. Los siete entran en `CentroService::CAMPOS_DEL_DIRECTOR`.
- **Filament:** `TipoCentroResource`, siete campos numéricos obligatorios con su defecto; `CentroResource`, siete campos opcionales (vacío = hereda) con la insignia de origen y «Valor del tipo: N», sin `default(30)` ni `maxValue(240)`; `EditCentro`, acción «Volver a los parámetros comunitarios del tipo» y comparación estricta de los siete al guardar (como `intervencion_comunitaria`).
- **Supervisión** (`ConfiguracionCentroPage` y su vista): la sección «Intervención comunitaria» muestra los siete con su valor efectivo, «Heredado del tipo» o «Personalizado» y el valor del tipo; los errores de dominio salen en la pantalla. La autorización sigue siendo la de la policy (`Gate::authorize('update', $centro)`).
- **Comunitaria:** `VinculoService::desplazamientoPorDefecto()` lee el valor efectivo de `ConfiguracionEfectivaCentro` en lugar de la columna del centro (si no, un centro que hereda daría 0). Los topes de la tabla A y B van en el commit 2.
- **Tests:** nuevo `Modules/Centro/tests/Feature/Comunitaria/ParametrosComunitariosTest.php` (TF-QC-08, 09, 10, 11 con su negativo de campo ajeno a la supervisión, y 16); `ActivacionTest` adaptado (suponía el 30 en la columna del centro). Con `ConfiguracionEfectivaTest`, `InterfazTipoCentroTest`, `PermisosTest` (Centro), `SupervisionTest` y `VinculosTest`: 7 ficheros, 70 tests en verde.
- **Calidad:** Pint y PHPStan (Centro, Supervision, Comunitaria y los recursos de Filament) limpios; `npm run build` y `ui:auditar` sin infracciones. Las entradas del baseline de `ConfiguracionEfectivaCentro`, `CentroService`, `TipoCentroService` y `CentroResource` son anteriores y no se retiran: el `=== null` de `tipo()` protege una `LogicException` (quitarlo cambia conducta) y las de `create()`/`where()`/`pluck()` son de tipos de larastan en código que esta tarea no toca.
- **Decisiones de implementación:** nombres de columna los de arriba. «Volver al valor del tipo» **por parámetro** en la supervisión (un enlace por cada personalizado) y **uno que los vacía todos** en Filament (`EditCentro`). Al guardar en la supervisión solo se envían los valores que difieren del efectivo, así que escribir el mismo valor que el tipo no convierte un parámetro heredado en personalizado.

---

## 2026-12-02 — `EventoAgenda` sin los métodos que escriben slots (Agenda)

Área: módulo `Agenda`. Origen: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, tarea 3, commit 3.3.

- **Modelo:** fuera las delegaciones `agregarProfesionales()`, `citasAfectadas()`, `liberarTodo()`, `liberarProfesionales()` y `recalcularBloqueo()` (los privados `liberarEnFranja()` y `filtrarFranja()` y `liberarSlots()` ya salieron en el 3.1) y los `use` que sobraban (`Collection`). `EventoAgenda` pasa de 517 líneas (antes de la tarea) a 332: lo que queda son relaciones, scopes, invariantes, `franjaBloqueo()`, `cubre()` y sus docblocks, que la tarea 5 no limpia porque solo cubre `Modules/Comunitaria/app`.
- **Llamadas al servicio:** `EventosSupervisorPage::crear()` y los tests `FranjaBloqueoTest`, `CalendarioTest`, `RegresionEventosTest`, `EventoAgendaTest`, `SlotsDisponibilidadTest` y `ReunionesTest` (solo cambian las llamadas).
- **Tests:** TF-QC-07 (reflexión: el modelo no define ninguno de los métodos movidos ni `liberarSlots()`). Regresión de la instrucción (9 ficheros): 77 tests en verde. CI-02: `rg` de `liberarSlots|recalcularBloqueo|liberarEnFranja|filtrarFranja` solo encuentra el servicio y su test.
- **Calidad:** Pint y PHPStan de los ficheros tocados limpios.

---

## 2026-12-02 — `AgendaDinamizadoraService` usa el servicio de bloqueo de agenda (Comunitaria)

Área: módulo `Comunitaria`. Origen: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, tarea 3, commit 3.2.

- `AgendaDinamizadoraService` recibe `BloqueoAgendaEventoService` por el constructor y lo llama en `citasAfectadas()`, `crear()`, `modificar()` (liberar a los que salen y recalcular) y `cancelar()`, en lugar de los métodos del modelo. Sin cambio de conducta.
- **Tests:** `ReunionesTest`, `ActividadesTest`, `CalendarioTest` y `RegresionEventosTest` sin tocar: 28 tests en verde. Pint y PHPStan del fichero limpios.

---

## 2026-12-02 — Servicio de bloqueo de agenda de los eventos, con la liberación en una sola consulta por franja (Agenda)

Área: módulo `Agenda`. Origen: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, tarea 3, commit 3.1 (informe de calidad del 2026-12-02, hallazgo 1).

- **Nuevo** `Modules/Agenda/app/Services/BloqueoAgendaEventoService.php`: `agregarProfesionales()`, `citasAfectadas()`, `liberar()`, `liberarTodo()` y `recalcular()`, con la lógica que estaba en `EventoAgenda` (y sus privados `liberarEnFranja()` y `filtrarFranja()`), tal cual salvo la liberación.
- **Liberación en bloque:** `liberarEnFranja()` lee una vez los otros eventos vigentes del día y del centro de todos los profesionales (con sus convocados de esa lista) y sus slots bloqueados en una sola consulta, decide en memoria con `cubre()` qué slot sigue cubierto por otro evento del mismo profesional y actualiza en una sola sentencia. Consultas sobre `eventos_agenda` al liberar N profesionales: antes N (una por profesional, más N lecturas de slots y N actualizaciones); ahora 1 (más una de los convocados, una de slots y una actualización). `recalcular()` libera la franja anterior también en bloque.
- **Modelo:** `agregarProfesionales()`, `citasAfectadas()`, `liberarTodo()`, `liberarProfesionales()` y `recalcularBloqueo()` quedan como delegaciones de una línea al servicio (se retiran en el commit 3.3); el hook `deleted` llama a `liberarTodo()` del servicio; `liberarSlots()` desaparece. Fuera los `use` de `EstadoCita` y `EstadoSlot`, que ya no se usaban.
- **Tests:** `BloqueoAgendaEventoServiceTest` (nuevo): TF-QC-04 (dos convocados y otro evento que solapa a uno: 3 slots liberados, el cubierto sigue bloqueado), TF-QC-05 (mismas consultas a `eventos_agenda` al liberar tres que al liberar uno; con el código anterior serían 3 frente a 1) y TF-QC-06 (la baja lógica libera los slots). Regresión de la instrucción sin tocar los tests existentes (`FranjaBloqueoTest`, `CalendarioTest`, `RegresionEventosTest`, `EventoAgendaTest`, `SlotsDisponibilidadTest`, `UIAgendaSupervisorTest`, `ReunionesTest`, `ActividadesTest` y el nuevo): 76 tests en verde.
- **Calidad:** Pint y PHPStan de los ficheros tocados limpios. TF-QC-07 (reflexión: el modelo ya no define los métodos movidos) va con el commit 3.3, cuando se retiran las delegaciones.
- **Decisiones de implementación:** nombre `BloqueoAgendaEventoService`, el de la instrucción. Si no queda ningún slot que liberar no se lanza la sentencia de actualización (antes se lanzaba con la lista vacía).

---

## 2026-12-02 — Layout y rótulo operativo salen de los mismos permisos (Usuarios)

Área: `app/Models/User.php`. Origen: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, tarea 2 (informe de calidad del 2026-12-02, hallazgo 5).

- **`User::layoutOperativo()`** decide con `Superficie` (`Supervision` → `layouts.supervision`; sin agenda ni supervisión y con `Tramitacion` → `layouts.tramitacion`; si no, `layouts.operativo`) en lugar de `hasRole()`. **`areaOperativa()`** usa el mismo criterio privado, `tieneSuperficieDeIntervencion()` (supervisión o agenda propia), así que layout y rótulo no pueden contradecirse.
- **`AutorizacionFueraDePoliciesTest`:** retirada la excepción `'app/Models/User.php' => 3` (ya no quedan comprobaciones de rol en el fichero).
- **Diferencia de conducta (declarada en la instrucción, solo cosmética):** comprobados los permisos de los roles (los de `RolesSeeder` y las migraciones, iguales en la BD): `supervision.panel` solo `supervision`, `agenda.ver_propia` `intervencion` y `consulta_profesional`, `tramitacion.bandeja` solo `tramitacion`. El único caso que cambia es un usuario con `consulta_profesional` **y** `tramitacion`: antes, layout de tramitación; ahora, el operativo con «Intervención». Solo es el título de la barra (R4.2); no autoriza nada.
- **Tests:** TF-QC-02 (tabla de layout y rótulo de los siete roles, el rótulo comprobado también en el título del buscador, y el caso mixto) y TF-QC-03 (un rol nuevo con `agenda.ver_propia`, con y sin `tramitacion`: deciden los permisos; falla con el criterio por nombre de rol) en `LayoutTramitacionTest`. Con TF-LHF-40 y 41, `AutorizacionFueraDePoliciesTest` y `TramitacionCitasTest`: 7 tests en verde.
- **Calidad:** Pint y PHPStan de los ficheros tocados limpios.

---

## 2026-12-02 — Reglas de validación del directorio en una sola clase (Comunitaria)

Área: módulo `Comunitaria`, directorio. Origen: `docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md`, tarea 1 (informe de calidad del 2026-12-02, hallazgo 6).

- **Nueva** `Modules/Comunitaria/app/Data/ReglasDirectorio.php` (`final`, estática): `comunes()` (nombre y correo), `contacto()`, `espacio()`, `entidad()` y `atributos()`, cada una con el prefijo del campo (`form.`, `datos.`, `contacto.`).
- **Usan la clase** `FichaPage::guardarDatos()` y `guardarContacto()` y `DirectorioPage::siguiente()` (alta de espacio o entidad) y `guardarAlta()` (primer contacto). Reglas y nombres de atributo idénticos a los de antes; sin cambio de conducta. `DirectorioService::exigir()` no se toca.
- **Tests:** TF-QC-01 (`ReglasDirectorioTest`, nuevo): nombre vacío, nombre de 256 caracteres y correo inválido se rechazan igual en los cinco formularios (contacto y datos de la ficha, alta de espacio, alta de entidad y primer contacto) y uno válido pasa; el alta exige el tipo y el sector con sus nombres de atributo. Con `ContactosTest` y `DirectorioTest`: 11 tests en verde.
- **Calidad:** Pint y PHPStan de los ficheros tocados limpios.
- **Decisiones de implementación:** la edición de los datos de un espacio o entidad (`guardarDatos()`) usa `comunes()`, porque hoy solo valida nombre y correo; el test recorre cinco formularios y no cuatro, porque la instrucción cuenta como uno el alta de espacio y de entidad. Registradas Q-1 a Q-7 de la instrucción como `DS-2026-12-02-01` a `07` (pendientes hasta las tareas 4 y 5).

---

## 2026-12-01 — Consulta básica sin referencias a intervención: auxiliares del CIAM, mundos demo y rótulo «Consulta» (Usuarios, Demo, Operativo)

Área: datos de staging, mundos demo y layout operativo. Origen: petición del desarrollador (`DS-2026-12-01-20`).

- **Diagnóstico:** con solo `consulta_basica` el menú ya no enseña «Mis casos» ni la agenda (no tiene `agenda.ver_propia` ni `plan.leer`). Las cuentas de prueba `aux1.ciam` y `aux2.ciam` tenían además `intervencion`: el mundo `demo_ciam` se lo daba porque el cargador exigía `intervencion` a todo profesional con escenarios, también a los de atención informativa. En `aux1`, `intervencion` estaba inactivo en `usuario_rol` desde el 16 nov, pero cada `demo:load` lo volvía a poner en Spatie.
- **BD compartida:** `AsignacionRolesService::retirar()` de `intervencion` a las dos auxiliares (sin casos de referencia) y registro de su `usuario_rol` de `consulta_basica` en `TEST_CIAM` (para que recargar no lo duplique). Script en el scratchpad de la sesión, por los servicios.
- **Mundos demo:** `demo_ciam.yaml` con las auxiliares en `[consulta_basica]` y sus 10 prescripciones a actividades para `ts3.ciam` (mismo orden de claves). `DemoWorldLoader`: `ESCENARIOS_DE_ATENCION` (`ciam_informacion`, admite `consulta_basica`); el resto exige `intervencion`; `consulta_basica` e `intervencion` no se declaran juntos. `DemoMundoAditivoBuilder`: la red de seguridad solo asigna el rol en Spatie si su `usuario_rol` está activo.
- **Rótulo:** `User::areaOperativa()` («Intervención» con `agenda.ver_propia` o `supervision.panel`; si no, «Consulta»), usado por `layouts/operativo.blade.php` en la barra superior y el título. Por permisos: TF-AUT-01 no admite comprobaciones de rol nuevas.
- **Tests:** TF-DEMO-CIAM-15 adaptado (roles de las auxiliares), TF-DEMO-CIAM-17 (reglas del cargador, con control positivo) y 18 (recargar no devuelve un rol retirado; comprobado que falla sin el arreglo); TF-LHF-40 adaptado y TF-LHF-41 (rótulo). `DemoAditivoTest` completo, `LayoutTramitacionTest`, `AutorizacionFueraDePoliciesTest` y `ConsultasExpedienteTest` en verde.
- **Calidad:** Pint y PHPStan de los ficheros tocados limpios; `npm run build` + `ui:auditar` sin infracciones.
- **Documentación:** `PD-2026-12-01-13` (personal del mundo CIAM y reglas de escenarios).
- **Decisiones de implementación:** los roles sugeridos del cargo «Auxiliar de Servicios Sociales» no se tocan (la auxiliar puede intervenir según `modulo-usuarios-permisos.md`; el rol es por persona); en las pantallas de layout fijo, un usuario solo de tramitación ve ahora «Consulta» en lugar de «Intervención»; las prescripciones históricas de `aux1` en la BD compartida se conservan (BACKLOG). La agenda del centro para `consulta_basica`, al BACKLOG a la espera del desarrollador.

---

## 2026-12-01 — Reuniones comunitarias: objetivos, orden del día y acta (Comunitaria)

Área: módulo `Comunitaria`, reuniones. Origen: petición directa del desarrollador en la sesión (`DS-2026-12-01-19`), sin fichero de instrucciones.

- **Migración** `2026_12_02_100001_add_contenido_a_reuniones_comunitarias` (aditiva, se aplica con el despliegue): `objetivos`, `orden_del_dia` y `acta` (`text`, nullable) en `reuniones_comunitarias`.
- **Modelo y servicio:** `PreparacionReunion` (objetivos y orden del día; el texto en blanco se guarda vacío). `ReunionComunitariaService::programar()` y `modificar()` aceptan la preparación (en `modificar`, null la deja como está; la agenda ya rechaza cambiar una reunión celebrada o cancelada). `cerrar()` y `corregirCierre()` reciben el acta (último parámetro, opcional), con el permiso de cierre (RN-12).
- **Pantalla** (`ReunionPage`): bloque «Preparación» en el alta y la edición, con el aviso de RN-14; objetivos y orden del día en los datos de la reunión; acta en el cierre y en la lectura (saltos de línea con `nl2br(e())`).
- **Tests:** TF-COM-49 a 52 en `ReunionesTest` (programar con y sin preparación; cambiarla, sin tocarla al cambiar la hora, y negativos de la convocada y de la reunión celebrada; acta al cerrar y corregir, versionada, y negativo de la no convocada; pantalla con supervisión, convocada y auxiliar en lectura). `ReunionesTest`, `PermisosTest` y `VisibilidadTest` (24 tests) en verde.
- **Calidad:** Pint y PHPStan del módulo limpios; `npm run build` + `ui:auditar` sin infracciones.
- **Documentación:** `PD-2026-12-01-12` (documento del módulo: §2.5, RN-12, §3.2, §3.3, §5, §6, §9 y §12).
- **Decisiones de implementación:** objetivos y orden del día con el permiso de cambiar la reunión y solo mientras está programada; el acta, con el de cierre, como notas y acuerdos; sin cifrar, como notas y acuerdos, porque RN-14 prohíbe datos de ciudadanos en estos textos; adjuntar documentos, al BACKLOG (aplazado por el desarrollador).

---

## 2026-12-01 — Menú lateral con grupos desplegables y techo de consultas de la Historia Social (Operativo)

Área: menú operativo (`MenuOperativo`, `RegistroMenu`). Petición del desarrollador: el menú tiene muchas entradas en roles como supervisión.

- **Grupos desplegables:** la cabecera de cada grupo (Mi trabajo, Personas…) es un botón que pliega y despliega sus entradas (Alpine `x-show` + `x-collapse`, `aria-expanded`/`aria-controls`, chevron Heroicons). El estado se guarda por grupo en el navegador (`$persist`, clave `vida.menu.{grupo}`): se conserva al navegar y en el sondeo de 60 s. Abiertos por defecto; el grupo de la página actual se abre siempre. Con el grupo plegado, la cabecera muestra la suma de sus pendientes (de los contadores ya calculados, sin consultas nuevas). Solo clases de Bootstrap y del catálogo.
- **Fallo de la suite nocturna** (run `46722553644`, 1 fallo de 2171): `ConsultasExpedienteTest::historia_social_dentro_del_techo` daba 65 consultas (techo 60). Causa: las tres entradas de «Comunitaria» evaluaban `comunitaria.usar` cada una (centro activo y tipo de centro por entrada). `RegistroMenu` memoriza la respuesta por usuario en la petición: 59 consultas.
- **Tests:** sin tests nuevos (el cambio de vista es comportamiento del navegador). En verde los 7 ficheros que ejercitan el menú (33 tests: `ConsultasExpedienteTest`, `Comunitaria/PermisosTest`, `AgendaEncargoTest`, `SuperficieEncargoTest`, `BandejaTodosLosRolesTest`, `ContadorDerivacionesTest`, `MenuYSupervisionTest`).
- **Calidad:** Pint y PHPStan de `app/Support/Menu` limpios; `npm run build` + `ui:auditar` sin infracciones.
- **Decisiones de implementación:** grupos abiertos por defecto; estado por navegador (no por usuario en BD); insignia de pendientes del grupo plegado con el tono informativo.

---

## 2026-12-01 — Intervención comunitaria, pasos 6 y 7 y cierre: interfaz, calendario y datos «Prueba CIAM» (Comunitaria, Agenda, Intervención)

Área: módulo `Comunitaria` y calendarios. Instrucciones: `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`, pasos 6 y 7 y cierre. Con esto quedan hechos los pasos 1 a 7 (TF-COM-01 a 48).

- **Acceso (paso 2.4):** middleware `comunitaria.activa` y habilidad `comunitaria.usar` (la regla de ver el directorio: centro activo con el módulo, supervisión de UO superior con algún centro que lo tenga, o `ambito.global`). Rutas `comunitaria.*` y sección «Comunitaria» del menú operativo (Mi centro, Directorio, Por periodo) solo con el módulo.
- **Pantallas (paso 6, Livewire):** `PortadaPage` (vínculos, próximas reuniones y sesiones a 14 días, pendientes de cerrar, actividades por estado; selector de centro para la UO superior), `DirectorioPage` (filtros por tipo, sector, temática y «con vínculo de mi centro»; alta en dos pasos con aviso de duplicados), `FichaPage` (datos, contactos con referencia y baja con nueva referencia, entidades participantes, «Mi centro» con el vínculo, reuniones con acuerdos y actividades), `ReunionPage` (alta y edición con «Ver citas afectadas» por profesional antes de guardar, cierre con notas, acuerdos y contactos asistentes y el aviso de RN-14, cancelación con motivo), `ActividadPage` (datos, sesiones con alta, cambio, cancelación y cierre con las tres casillas y el total, realizada, cancelar, borrar) y `ListadoPeriodoPage` (reuniones y sesiones por periodo con horas de profesional y desplazamiento aparte y asistentes, sin canceladas). Traits `ResuelveCentroComunitario` y `FormularioEventoComunitario`; `EnlaceComunitario` para enlaces y contexto.
- **Calendario (paso 1.3):** en la agenda del profesional (`AgendaPage`), la agenda dinamizadora con su tono (`Tonos::tipoCita('dinamizadora')`) e icono, entradas «Desplazamiento» delante y detrás, filtro mostrar / ocultar / solo, total de horas del periodo (reunión y desplazamiento) y enlace a la reunión o actividad; sin eventos cancelados. En el cuadrante del centro, los dinamizadores con su color, sin cancelados, y «Nueva reunión comunitaria» para la supervisión del centro.
- **Datos de prueba (paso 7):** sección `comunitaria` en `database/seeders/worlds/demo_ciam.yaml` y `DemoComunitariaBuilder` (desde `DemoMundoAditivoBuilder`, por los servicios del módulo con `dir.ciam` como actora, registrado con `TEST_CIAM`): 2 espacios, 3 entidades con contactos, 5 vínculos, 3 reuniones (una celebrada con acuerdos, una en el centro y una externa con desplazamiento, con `psicologa.ciam` y `abogada.ciam`) y una actividad de sensibilización con dos sesiones (una realizada con recuento 4 / 11 / 1). Si el centro no tiene el módulo, se omite sin romper la carga. **Cargado en la BD compartida** (`demo:load --world=demo_ciam`: 21 registros; la segunda carga, 0).
- **Tests:** `VisibilidadTest` (TF-COM-40 a 43), `PermisosTest` (03, 44 y 46) y `CalendarioTest` (48). Todo el módulo, 51 tests en 11 ficheros, en verde. Regresión: agenda del profesional, citas, encargo, navegación, bandeja, página de inicio, agenda del supervisor, cuadrante, superficie del encargo y TF-AUT-01 (147 tests), y los tests de mundos demo (20; los 5 incompletos ya lo eran), en verde.
- **Calidad:** Pint y PHPStan del módulo y de lo tocado limpios, sin entradas de baseline; `npm run build` + `ui:auditar` sin infracciones.
- **Propuestas de documentación** (DS-2026-12-01-04): `PD-2026-12-01-06` (agenda §2.10), `07` (Tipo de Centro §2.1, §4, §9, §10), `08` (centros), `09` (citas §2.6), `10` (estado y desviaciones del diseño) y `11` (`CLAUDE.md` §6).
- **Decisiones de implementación:** el desplazamiento se pinta como entradas «Desplazamiento» y no rayado (el sistema de diseño no admite degradados); «Nueva reunión comunitaria» del cuadrante lleva a la portada, desde donde se elige el espacio o la entidad vinculados (la reunión se programa siempre desde un vínculo); el listado por periodo cuenta horas de profesional (una reunión con tres profesionales, tres veces); `assertSeeInOrder` de Livewire compara contra el JSON de la respuesta, así que el test del calendario usa fragmentos sin acentos.

---

## 2026-12-01 — Intervención comunitaria, pasos 1 a 5: agenda dinamizadora, modelo, servicios, permisos y activación (Agenda, Centro, Comunitaria)

Área: módulo nuevo `Modules/Comunitaria` y evolución de Agenda, Centro y Supervisión. Instrucciones: `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md` (pasos 1 a 5; el 6, interfaz, y el 7, datos de prueba, en curso). Decisiones del desarrollador: `DS-2026-12-01-15` a `18`.

- **Agenda (paso 1):** migración `2026_12_01_200001` con `categoria`, `estado`, `modalidad`, `ubicacion_externa` y desplazamientos en `eventos_agenda` (lo existente queda `interna` / `programado` / 0); enums `CategoriaEvento`, `EstadoEvento`, `ModalidadEvento`. `EventoAgenda`: `franjaBloqueo()`, `cubre()`, `citasAfectadas()`, `liberarProfesionales()`, `liberarTodo()` (y `liberarSlots()` como alias), `recalcularBloqueo()`; invariantes al guardar (sin externa, desplazamiento 0; externa con ubicación); pivote `EventoCiudadano` que rechaza ciudadanos en un evento dinamizador (RN-14). **DS-16:** los dinamizadores bloquean los slots que se solapan con la franja; los internos, como siempre (el slot que empieza dentro). Un evento cancelado no bloquea ni cubre. El calendario (1.3) va con la interfaz.
- **Activación (paso 2):** migración `2026_12_01_200002`: `tipos_centro.intervencion_comunitaria` (`true` en `ciam`) y en `centros` la personalización (null hereda) y los desplazamientos por defecto 30 / 30. `ConfiguracionEfectivaCentro::intervencionComunitaria()` y `origen()`, `Centro::tieneComunitaria()`. **DS-15 y DS-18:** la supervisión adscrita al centro (`centro.configurar`, D-1) lo personaliza en **Supervisión → Configuración** (bloque «Intervención comunitaria»: Heredado del tipo / Personalizado / Volver al valor del tipo, y los desplazamientos), por `CentroService::actualizar` (campos añadidos a `CAMPOS_DEL_DIRECTOR`, con validación 0–240); `adm_sistema`, en la ficha del centro de Filament; el valor del tipo, en `TipoCentroResource`. En `EditCentro`, comparación estricta para no confundir null (hereda) con false.
- **Modelo (paso 3):** módulo `Comunitaria` (provider, autoload, `phpunit.xml`, `modules_statuses.json`), migración `2026_12_01_300002` con las 13 tablas del diseño (índices únicos parciales: una referencia activa por contactable y un vínculo activo por centro y vinculable; CHECK de asistentes no negativos); modelos `EspacioComunitario`, `EntidadComunitaria` (NIF normalizado), `ContactoComunitario` (teléfono o correo), `VinculoComunitario`, `ReunionComunitaria`, `ActividadComunitaria`, `SesionActividadComunitaria`, todos con `Versionable` y `Auditable`; morph map `espacio_comunitario` / `entidad_comunitaria`; relaciones `reunionComunitaria()` y `sesionActividadComunitaria()` en `EventoAgenda`. Catálogos de §2.7 y los tipos de evento dinamizadores (con `atributos.categoria`) en `CatalogosComunitariaSeeder`, cargados por la migración `2026_12_01_300001`.
- **Servicios (paso 4):** `DirectorioService`, `VinculoService` (con `VinculoConProgramacion` al dar de baja con reuniones o sesiones futuras), `AgendaDinamizadoraService` (núcleo común: construir, previsualizar, crear, modificar, cancelar y marcar celebrado, con los avisos), `ReunionComunitariaService` y `ActividadComunitariaService`; datos `DatosEventoComunitario` y `ResultadoAgenda`. Todo lo que toca agenda va en transacción.
- **Permisos (paso 5, DS-17):** `comunitaria.ver` (intervencion, consulta_basica, tramitacion, consulta_profesional, supervision, adm_sistema), `comunitaria.directorio_editar` (intervencion, consulta_basica, supervision, adm_sistema), `comunitaria.directorio_baja` y `comunitaria.vinculos_administrar` (adm_sistema), `comunitaria.gestionar` (supervision), en la migración `2026_12_01_300001` y los seeders. Policies `EspacioComunitarioPolicy`/`EntidadComunitariaPolicy` (base `ElementoDirectorioPolicy`), `ContactoComunitarioPolicy`, `VinculoComunitarioPolicy`, `ReunionComunitariaPolicy`, `ActividadComunitariaPolicy`, con las reglas comunes en el trait `Policies/Concerns/ReglasComunitaria` (módulo disponible, gestiona el centro = `comunitaria.gestionar` + adscripción directa + módulo activo, lee el centro = `comunitaria.ver` + adscripción o `centro.supervisar` + ámbito). Ningún nombre de rol fuera de las policies (TF-AUT-01 sigue en verde).
- **Tests:** TF-COM-01, 02, 04, 05 a 39, 45 y 47, más `FranjaBloqueoTest` (franja, recálculo, cancelado no cubre): 43 tests en verde; datos en el trait `ComunitariaTestSetup`. Negativos comprobados con sonda: TF-COM-24 (sin el permiso de gestión, la psicóloga programaría) y TF-COM-27 (sin «otro evento lo cubre», se liberaría el slot del interno). Regresión: `EventoAgendaTest`, `SlotsDisponibilidadTest`, Tipo de Centro (permisos, interfaz, callejero, anular cierre), `SupervisionTest`, `HorarioCentroTest`, `UIAgendaSupervisorTest`, `AutoridadCentroTest` y TF-AUT-01, en verde (114 tests). Pendientes: TF-COM-03 y 40 a 44, 46 y 48 (interfaz).
- **Calidad:** Pint y PHPStan de lo tocado y del módulo limpios, sin entradas de baseline; `npm run build` + `ui:auditar` sin infracciones.
- **Corrección tras el push (`9142ce0`):** «Calidad de código» (run `46703545468`) marcó el tipo de retorno de `EventoAgenda::ciudadanos()` con el pivote propio, y el despliegue (run `46703544432`) cortó en `view:cache` porque `Modules/Comunitaria/resources/views` no existía en el repositorio (carpeta vacía). Las migraciones ya se habían aplicado y staging respondía. Arreglado con el genérico completo y un `.gitkeep`.
- **Decisiones de implementación:** desplazamiento y dirección por defecto de las sesiones = las del primer vínculo de la actividad; posibles duplicados por nombre (sin tildes, contención o similitud ≥ 85 %), NIF y dirección, en PHP (el directorio es pequeño; sin `pg_trgm`); un evento dinamizador con ciudadanos se rechaza en el pivote y al cambiar de categoría; `CentroService` dice ya «la supervisión del centro» en el rechazo de campos.

---

## 2026-12-01 — Autorización solo en policies, Fase 2: permisos en lugar de roles y la supervisión adscrita en lugar del director (transversal)

Área: permisos en todo el código. Instrucciones: `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`. Decisiones del desarrollador del 1 dic: `DS-2026-12-01-09` a `14` (D-0 a D-5), todas aplicadas. `permisos:comparar-seeder` sin diferencias antes de empezar.

- **Migración `2026_12_01_100001_permisos_autorizacion_en_policies`** (se aplica con el despliegue; reversible) y la misma asignación en `PermisosSeeder`/`RolesSeeder`. **D-0** (granular, con `ambito.global` como permiso): `backoffice.acceder`, `backoffice.documentos_ver`, `backoffice.estado_ver`, `informes.plantillas_gestionar`, `red.ver`, `alertas.log_ver`, `agenda.tipos_slot_gestionar`, `agenda.cuadrante_gestionar`, `referencia.cambiar`, `asignacion_centro.resolver`, `derivacion.supervisar`, `mensajes.aviso_uo`, `usuario.desactivar_equipo`, `rol.aprobar`, `solicitud.anular_supervision`, `ciudadano.alta_sin_padron_protegida`, `documento.resolver_destruccion`, `informe.anular_backoffice`, `ambito.global` y `centro.supervisar`, cada uno con los roles que usaba el código (nadie gana ni pierde). Nuevos y que cambian el acceso: `centro.configurar` (D-1, `supervision`), `ciudadano.abrir_ficha` (D-2, sin `adm_sistema`) e `historia.acceder` (D-3, solo `intervencion`).
- **Policies:** desaparecen todos los comentarios `Pendiente D-…`; cada rol pasa a su permiso en `BackofficePolicy`, `UserPolicy`, `ProfesionalPolicy`, `UsuarioRolPolicy`, `DerivacionPolicy`, `AlertaPolicy`, `PropuestaEliminacionPolicy`, `InformePolicy`, `SolicitudPrestacionPolicy`, `CiudadanoPolicy` y `CentroPolicy`; fuera de las policies, en los puntos únicos `User::accedeAlBackoffice`, `AmbitoGestionUsuarios::esGlobal`, `CentroDeUsuario::supervisa`/`centrosSupervisables` y `ResolucionRolesService::supervisoresCompetentes` (`User::permission('rol.aprobar')`).
- **D-1, la supervisión adscrita en lugar del director:** `CentroPolicy::view` sin el nombramiento; `update` (y con él `gestionarCalendario` y `excluirCatalogo`) con el método nuevo `configura()` = `centro.configurar` + adscripción directa a la UO del centro; `gestionarAlgunCalendario` y `centrosConCalendario` por los centros de sus adscripciones. RN-18: resuelve y recibe el aviso quien tiene `colectivo_protegido.aprobar_acceso` adscrito directamente a la UO del centro (todos, no solo el director). `AvisoDireccionSalida` avisa a quien tiene `referencia.cambiar` adscrito al centro. Retirados `Centro::esDirigidoPor()` y `scopeDirigidosPor()`; el nombramiento se sigue guardando y mostrando. `CAMPOS_DEL_DIRECTOR` conserva el nombre. Paso 0.3 en la BD compartida (solo lectura): ningún director vigente, así que nadie pierde acceso; `dir.css` y `dir.ciam` (supervisión adscrita) pasan a poder editar su centro.
- **D-2 y D-3:** `CiudadanoPolicy::abrirFicha` por `ciudadano.abrir_ficha`; las rutas `role:intervencion` de Intervención y Documentos pasan a `permission:historia.acceder`, y `HistoriaSocialPolicy::abrirPantallas` también. `adm_sistema` conserva `historia.abrir` (los seeders), `historia.leer` y `ciudadano.leer`, pero no abre la ficha ni entra por URL en la Historia Social, el plan, la valoración o los informes de una persona.
- **D-4:** fuera `RegistroAtencionPolicy::elegirTipo` y el computed `puedeElegirTipo`: el selector «Tipo de atención» se ve siempre en el formulario, que exige `atencion.crear` en el servidor.
- **D-5:** `CentroPolicy::gestionarSemanaTipo` delega en `gestionarCuadrante` (el centro en el ámbito de la supervisión, o la administración).
- **TF-AUT-01:** la lista de excepciones baja de 12 ficheros a 7: quedan las C (no son autorización), la definición de `Centro::directorActivo()` (dato informativo) y `AmbitoUsuario` L109 (RN-17, punto único sin permiso decidido: BACKLOG).
- **Tests:** nuevos `AutoridadCentroTest` (TF-AUT-10 a 13, sustituye a la caracterización TF-AUT-07), `AdmSistemaSinPersonasTest` (TF-AUT-14 y 15) y `SemanaTipoAmbitoTest` (TF-AUT-16); reescrito `ElegirTipoAtencionTest` (TF-AUT-06 y 06 bis, D-4); adaptados TF-TCE-50, 51, 52 (la directora resuelve en Usera por adscripción, no por nombramiento) y 54 en `PersonasProtegidasTest`. Negativos comprobados con sondas: TF-AUT-16 falla si la semana tipo vuelve a mirar solo el permiso y TF-AUT-13 si la autoridad vuelve a «el centro en su ámbito». Nuevos y adaptados: 6 ficheros, 19 tests en verde. Regresión de la instrucción en verde: A1-a (13 ficheros, 124 tests), A1-b 1/2 con TF-AUT-02 (11, 74) y A1-b 2/2 con el director (9, 80).
- **Calidad:** Pint y PHPStan de los ficheros tocados limpios; comprobado sin baseline que las entradas heredadas de esos ficheros siguen casando (no sobra ninguna); `npm run build` + `ui:auditar` sin infracciones.
- **Propuestas:** `PD-2026-12-01-04` (RN-18, §9 y textos del director en `modulo-tipo-centro.md` y `modulo-usuarios-permisos.md`) y `PD-2026-12-01-05` (catálogo de permisos nuevos en `modulo-usuarios-permisos.md` §4.4).
- **Decisiones de implementación:** los nombres `centro.configurar` e `historia.acceder` sustituyen a los que Claude CLI propuso en las preguntas (`centro.gestionar` e `historia.abrir` ya existían), confirmados por el desarrollador (corrección en `DS-2026-12-01-09` y `12`). `AvisoDireccionSalida` usa `referencia.cambiar` (quien reparte los casos) para «la misma regla» de D-1. `centrosConCalendario` cuenta solo centros activos, como `CentroDeUsuario::centros()`.

---

## 2026-12-01 — Autorización solo en policies, Fase 1 (transversal)

Área: permisos en todo el código. Instrucciones: `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md`. Sin migraciones ni cambios de permisos (`permisos:comparar-seeder` sin diferencias antes de empezar). **No cambia quién puede hacer qué**: cada comprobación se ha movido con la misma lógica.

- **A1-a, a permisos que ya existían:** los recursos de configuración (`AutorizaGestion`, `RolResource`, `TipoRelacion`, `RelacionAcompanante`, `TipoCita`, `TipoDocumental`, `TipoPlan`, `ParametroInforme` en crear/editar/borrar, `DemoWorldsPage`) por `configuracion.acceder`; `HorarioCentroResource::esGestion` por `centro.gestionar`; los de gestión de usuarios (`AutorizaGestionUsuarios`, `UsuarioResource`, `ProfesionalResource`, perfiles, excepciones, cuadrantes, `RolesPendientesWidget`, `DesactivarAction`) por `usuario.editar`/`usuario.crear`/`usuario.dar_baja`, con el mismo ámbito; `AuditResource` por `trazabilidad.consultar`; `ControlAlertasPage` por `supervision.panel`; la ruta de la solicitud de prestación por `permission:solicitud.ver|solicitud.tramitar`; `AltaCiudadano::puedeAbrirHistoria` solo con `can('create', HistoriaSocial)` (la policy ya exigía `intervencion`). `AccesosExpedienteQuery` decide con `HistoriaSocialPolicy::verAccesos` (nuevo).
- **A1-b, policies y métodos nuevos** (con el rol dentro y el comentario `Pendiente D-0`, o la decisión que lo quitará): `UserPolicy` y `ProfesionalPolicy` (`desactivar`, `reactivar`; antes en `SalidaCentroService`, que pierde sus `puede*`), `UsuarioRolPolicy::resolver`, `DerivacionPolicy` (`anular`, `resolverEn`), `AlertaPolicy` (`crearAvisoEquipo`, `crearAvisoUo`), `PropuestaEliminacionPolicy::resolver`, `AccesoProtegidoPolicy` (`resolver` y `resolutores`), `BackofficePolicy` (habilidades de Gate por superficie, una por permiso propuesto en D-0: documentos, plantillas de informe, redes, registro de alertas, tipos de slot, estado del sistema); métodos nuevos en `CentroPolicy` (`cambiarReferencias`, `asignarManual`, `gestionarCuadrante`, `gestionarSemanaTipo`, `gestionarAlgunCalendario`, `centrosConCalendario`), `CiudadanoPolicy` (`abrirFicha`, `altaSinPadronProtegida`), `HistoriaSocialPolicy` (`abrirPantallas`, `abrirPantalla`, `verAccesos`), `PlanDeIntervencionPolicy::abrirPantalla`, `SolicitudPrestacionPolicy::anular`, `InformePolicy::anularDesdeBackoffice`, `RegistroAtencionPolicy::elegirTipo`. Livewire, servicios, vistas y recursos llaman a la policy; se conservan los mensajes de error y la auditoría de `denegarCiudadano`. Las vistas ya no llaman a `auth()->user()->has…` (computed `puedeElegirTipo` y `puedeAltaSinPadronProtegida`).
- **A2:** el ámbito global de `adm_sistema` pasa por `AmbitoGestionUsuarios::esGlobal()` en `AmbitoUoScope`, `Apunte`, `DocumentoResource`, `InformeResource`, `PlantillaInformeResource`, `UsuarioResource` y `ResolucionRolesService`.
- **A3 (director), solo concentrado:** la regla del nombramiento queda en `CentroPolicy` (`view`, `update`, `gestionarAlgunCalendario`, `centrosConCalendario`) y en `AccesoProtegidoPolicy::resolutores`; `HorarioCentroResource` y `ResolucionAccesoProtegido` delegan en ellas. Sin D-1 no cambia nada.
- **Excepciones que quedan en TF-AUT-01** (`vida/tests/Feature/Arquitectura/AutorizacionFueraDePoliciesTest.php`, la lista solo puede bajar): `User` (`layoutOperativo`, C; `accedeAlBackoffice`, D-0), `AmbitoGestionUsuarios::esGlobal`, `AmbitoUsuario` L109 y `CentroDeUsuario` L144/L208 (puntos únicos de ámbito, D-0), los soportes de director de `Centro.php` (D-1), las rutas `role:intervencion` de Intervención y Documentos (D-3) y las C que no autorizan (`AsignacionProfesional`, `AvisoDireccionSalida`, `ContextoMensajeService`, `SolicitudPrestacionPage::tramitadores`, `AsignacionRolesService`).
- **Filament:** las policies nuevas de modelos con recurso (`User`, `Profesional`, `UsuarioRol`, `Alerta`, `PropuestaEliminacion`) solo tienen sus métodos propios; en modo no estricto Filament no consulta la policy si el método no existe, así que los recursos siguen igual. Las acciones propias (`desactivar`, `reactivar`) no se autorizan por nombre.
- **Tests:** TF-AUT-01 (arquitectura; negativo comprobado con un `hasRole` de sonda), TF-AUT-02 (ficha y cabecera por rol), 03 (desactivar y reactivar), 04 (cambio de referencia y casos), 05 (matriz del backoffice), 06 (selector de tipo de atención) y 07 (caracterización del director). Adaptado `ReactivarUsuarioTest` (pregunta a la policy en lugar de a `SalidaCentroService::puedeReactivar`). Regresión en los tres bloques de la instrucción, en serie: A1-a (14 ficheros, 125 tests), A1-b 1/2 (14, 77) y A1-b 2/2 con el director (12, 91), en verde. El único fallo fue del propio TF-AUT-05, que miraba `AuditResource::canViewAny` en lugar de `canAccess` (el método cambiado); corregido y relanzado. Negativos comprobados también en TF-AUT-02 (sin la regla de `abrirFicha`, `adm_sistema` entra) y TF-AUT-04 (con «supervisa» en lugar de «adscrita», entra la UO superior). PHPStan de los ficheros tocados limpio y sin entradas del baseline que sobren (comprobado sin baseline: los 31 errores heredados de esos 16 ficheros siguen casando); Pint y `ui:auditar` limpios.
- **Decisiones de sesión:** D-0 a D-5 abiertas como `DS-2026-12-01-09` a `14`, `pendiente` (Fase 2 sin aplicar). **Propuestas:** `PD-2026-12-01-02` (`CLAUDE.md` §2 «Autorización») y `PD-2026-12-01-03` (principios §3.3, el nombramiento no autoriza). La PD-B solo si D-1 es «sí».
- **CI sobre `852c546`:** «Calidad de código» `46655162628`, CI/CD `46655162540` y suite completa `46655983433`, todo en verde.
- **Desviación:** la instrucción proponía tres commits; varios ficheros mezclan cambios de A1-a, A1-b y A2 y no se pueden separar sin `git add -p`, así que va en un solo commit (una tarea del CHANGELOG).

---

## 2026-12-01 — Suite nocturna: tres tests desfasados por `59bd48a` (Centro, Ciudadanía)

Área: tests. Sin código de aplicación. La suite lanzada a mano (run `46636611532`, sobre `0e43112`; la primera desde el 30 nov) dio 2 errores y 1 fallo, los dos por cambios intencionados de `59bd48a` cuyos tests no se adaptaron:

- **`DesactivarDesdeAdministracionTest`** (TF-STG-22 y 22 bis): Filament 5.12.2 guarda las notificaciones en un buzón en caché (`NotificationMailbox`), no en `session('filament.notifications')`. El test las lee del buzón (helper `ultimaNotificacion()`).
- **`RelacionesCiudadanoTest`** (TF-LW-REL-18): desde la cabecera de la persona (C7), `PresentacionPersona` enlaza a `ciudadania.ciudadano.cabecera`, no a la ficha. El test espera la cabecera.
- Los tres, en verde en local; PHPStan de los dos ficheros, limpio.

---

## 2026-12-01 — Intervención comunitaria: paso 0 (verificación) y parada

Área: Comunitaria (nuevo), Agenda, Centro. Instrucciones: `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`. Sin código, sin migraciones.

- Hecho el paso 0 (informe en SESSION). El desarrollador paró la implementación: las preguntas destaparon problemas de fondo que hay que abordar antes.
- **Decisiones de sesión:** `DS-2026-12-01-04` y `05` (aplicadas al retomar: documentación como `PD-…`; suites en GitHub); `DS-2026-12-01-06`, `07` y `08` sin decisión (`en BACKLOG`).
- **BACKLOG:** la parada, con las tres decisiones pendientes, y un fallo previo de Agenda: editar un evento interno no recalcula sus slots.
- Lanzada a mano la suite nocturna (run `46636611532`), que hoy no había corrido.

---

## 2026-12-01 — «Calidad de código» en verde: dos entradas del baseline de Intervención que ya no casaban (transversal)

Área: CI de calidad. Instrucciones: `docs/instrucciones-cli/grok/2026-12-phpstan-ci-baseline.md`. Sin cambios de código ni migraciones.

- **Retiradas 2 entradas** de `vida/phpstan-baseline/intervencion.neon` (38 → 36): `CiudadanoPage::relacionesAgrupadas()` (`return.type`) y el `?->id ??` de `CiudadanoPage.php` (`nullsafe.neverNull`). Las dejó sin error `912c894c`, que movió `relacionesAgrupadas()` a `RelacionesPersona` y retiró el `?->id ??`. No se ha añadido ninguna entrada.
- **«Calidad de código» estuvo en rojo de `912c894c` a `3384d6a2`** (y en `3ce496c`, `e97b48b` y `7211d82`), aunque las entradas de SESSION de esos días, también las del 1 dic de esta sesión, decían «PHPStan limpio»: se había analizado por rutas, y con rutas PHPStan no informa de las entradas que sobran. Antes de tocar nada, el CI (run `46611573105` sobre `3384d6a`; igual en `46619286608` sobre `3ce496c`) daba exactamente esos dos «Ignored error pattern … was not matched» y ningún error real.
- **Análisis completo en local:** `composer analyse-ci` se corta a los 300 s por el timeout de Composer; en serie y sin rutas (`--memory-limit=2G --debug`) tampoco terminó en 50 min (1 CPU). Manda el CI.
- **Propuestas:** `PD-2026-12-01-01` (`CLAUDE.md` § «Análisis estático (PHPStan)»: el análisis por rutas no ve las entradas sobrantes; PHPStan sin rutas tras un refactor; el estado se toma de `gh run list --workflow quality.yml`). Sin `DS-…`.
- **Run en verde:** «Calidad de código» `46629753206` sobre `bd3b4af` (Pint y PHPStan en verde).
- **Incidente en staging durante la tarea** (el VPS es esta máquina: 1 CPU, 2 GB): el análisis completo de PHPStan en local (`--memory-limit=2G`, 50 min) llenó el swap; los `schedule:run` del cron dejaron de terminar y se amontonaron (89 procesos, carga ~110), y el despliegue de `bd3b4af` (CI/CD `46629752828`) cortó por tiempo en `vite build`. Se mataron los `schedule:run` atascados (`DS-2026-12-01-02`) y se relanzó el despliegue, ya en verde (`DS-2026-12-01-03`). Los fallos de CI/CD de `e97b48b` y `7211d82` son otros: dos despliegues simultáneos cuyos `npm ci` se pisaron (`ci.yml` sin `concurrency`).

---

## 2026-12-01 — Autorización de EncargosProfesionales en cada petición (Intervención)

Área: Historia Social y editor del plan. Sin instrucciones propias (deuda anotada en el BACKLOG). Sin migraciones.

- **`EncargosProfesionales`** cargaba la historia y el plan sin scopes ni comprobaciones. Ahora autoriza la historia con `AccesoExpediente` sin anotar otra lectura (PG-3) y, en el plan, la policy `view` del plan; sin acceso, 403. Lo hace al montar y al empezar cada petición (`hydrate()`), antes de cualquier acción (`anular()`, `verHistorial()`). Un plan de otra historia responde 404. No usa `SeccionDePlan` porque se monta también en la Historia Social, sin plan.
- **Páginas:** `CiudadanoPage` le pasa la historia ya autorizada y `PlanPage` el plan, para el primer pintado (sin una segunda autorización en esa petición).
- **Cambio visible posible:** quien no puede ver la historia (p. ej. la supervisión sin `intervencion`) recibe 403 en el componente. No llegaba a él por la interfaz, porque tampoco abre la Historia Social.
- **Tests:** TF-PG-63 en `SeccionesPlanTest` (403 al montar en historia y plan, 403 en una petición posterior, 404 con un plan de otra historia); negativo comprobado: con el componente anterior, falla. **Adaptado** TF-ENC-14 bis: montaba el componente como supervisión sola, que no lee la historia; ahora usa a una profesional de otro centro del equipo de un plan en curso (lee sin gestionar, F3-3), que es el caso que el test quería cubrir. `SeccionesPlanTest`, `InterfazEncargoTest`, `AreaEncargoTest` y `SeguimientoCierreEncargoTest` en verde (34 tests). PHPStan del módulo, Pint y `ui:auditar` limpios.

---

## 2026-12-01 — Deuda de páginas grandes en el plan: quitar participante y autorización de derivaciones (Intervención)

Área: editor del plan. Sin instrucciones propias (deuda anotada en el BACKLOG tras la fase 6). Sin migraciones.

- **Quitar participante:** el botón «×» de la sección de participantes no hacía nada. Ahora llama a `ParticipantesPlan::quitarParticipante()`, con confirmación, y este a `ParticipantesPlanService::retirar()`, que exige poder editar el plan y **cierra la participación con `fecha_fin` = hoy** sin borrar la fila (el pasado es inmutable; queda en la auditoría por `Auditable`). Rechaza al responsable del plan (se cambia con el cambio de responsable), una participación ya cerrada, una de otro plan (404) y cualquier cambio con el plan cerrado. La sección pinta solo las participaciones vigentes (`participantesActivos`, como el PDF) y ofrece «Quitar» solo si el plan es editable y no está cerrado (`puedeQuitar`).
- **`DerivacionesPlan` autoriza el plan:** usa el trait `SeccionDePlan` como las demás secciones (persona con `AccesoExpediente` sin otra lectura y policy `view`; 403 sin acceso). Antes cargaba el plan sin scopes ni comprobaciones, en cualquier petición. `PlanPage` le pasa el plan autorizado, si es editable y el estado.
- **`SeccionDePlan::hydrateSeccionDePlan()`:** autoriza el plan al empezar cada petición posterior al montaje, antes de cualquier acción que no pase por `$this->plan` (en derivaciones, `anular()` y `verHistorial()` se ejecutaban antes del render).
- **Decisiones de sesión:** `DS-2026-12-01-01` (`aplicada`, respuesta del 1 dic): quitar un participante sin motivo y bloquear la retirada en un plan cerrado.
- **Tests:** TF-PG-61 y 62 en `SeccionesPlanTest`, con negativos (403 de quien no edita, responsable, plan cerrado, participación ya cerrada; 403 de derivaciones al montar y en una petición posterior). Negativo comprobado: con el `DerivacionesPlan` anterior, TF-PG-62 falla. `SeccionesPlanTest`, `InterfazEncargoTest`, `UsuarioSinCentroTest` y `PlanContenidoTest` en verde (59 tests). PHPStan del módulo, Pint y `ui:auditar` limpios.
