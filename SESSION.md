# SESSION — Estado actual del proyecto VIDA 360

**Última actualización:** 2027-01-02 (EA-E2 en curso; estados anteriores conservados debajo)

**2 ene — Correcciones del informe de Grok:** tareas 1–5 completadas: TF-EXP-01 a TF-EXP-09 pasan juntos (18 tests, 98 aserciones) en PostgreSQL `vida_testing`; Pint `--test`, PHPStan 6 acotado y `composer audit` pasan. Commits: `7d4ae887` (reintentos), `eda4ef61` (OpenSpout 4.33.3, Security advisory eliminado), `b71b16a0` (vigencia compartida), `a0975f66` (ejecutor), `f7949f0d` (purga). `SolicitudExportacionAnaliticaService` queda en 104 líneas y delega `iniciar()` en `EjecutorExportacionAnalitica` (227 líneas). Tarea 6: DS-2027-01-02-02 respondida con opción B; EA-E2 mantiene proveedores ficticios y sus trabajos de reconciliación/evaluación multiconjunto. Los proveedores reales empiezan en EA-E3, tras aceptar E2, empezando por citas. EA-E2 sigue abierto. Se retiró de BACKLOG la entrada paraguas del encargo; los pendientes de producto quedan en EA-E2. Sin cambios en `docs/`. Calidad (`53291500080`), Security (`53291500110`) y CI/CD (`53291500134`, despliegue automatizado incluido) pasan. La nocturna consultada antes de trabajar (`53273741418`) tiene dos fallos fuera de alcance (`TF-QC-37`, `TF-MUN-11`). **Siguiente paso:** continuar con los pendientes de EA-E2 en el orden aprobado; los dos fallos nocturnos quedan fuera de este encargo.

**2 ene — Exportación analítica, EA-E2 (DS-2027-01-01-01):** contratos declarativos, perfiles versionados y autorización separada; lista positiva y seudonimización HMAC-SHA256 con dominio/tipo/versión; K cuenta identidades canónicas distintas. La solicitud conserva ámbito, periodo, actores y versión; el job transporta solo el ID. El worker revalida y prepara fail-closed un conjunto, valida contrato/tipos y guarda únicamente el resultado cifrado en el almacén privado de Documentos, con clave envuelta, hash y TTL. Repetir el job no duplica el objeto; el planificador purga objetos vencidos y marca la ejecución caducada, audita la purga y conserva el historial. Al terminar la lectura, recarga solicitante y actor de servicio desde PostgreSQL; si cambia su permiso durante la preparación, cancela y retira el resultado. Solo los fallos tipificados como transitorios reintentan hasta 3 veces con esperas de 30/120 s y el mismo corte; autorización, validación y fallos sin clasificar no se reintentan. Commit `164d8dff` publicado. El job `test` de CI/CD, la auditoría UI, el despliegue automatizado y Calidad pasan (`53232115140`, `53232115120`); Seguridad (`53232115133`) falla solo por `PKSA-ksz1-8djv-qfc9`; no se actualizaron dependencias. Localmente no se lanzó la suite acotada para este cambio. La nocturna consultada está verde (`53117172734`). E2 sigue abierto: faltan proveedores de datos, cancelación iniciada por una persona (DS-2027-01-02-01), recuperación segura de preparaciones interrumpidas/objetos huérfanos, territorio fiable y evaluación multiconjunto. No hay lectura/descarga ni conector. Sin perfil real ni destino externo; no se asignan permisos a roles. PD-2027-01-01-01 continúa pendiente. **Siguiente paso:** resolver la DS y definir una reconciliación con duración operativa y referencias recuperables.

**1 ene — Exportación analítica, EA-E1 (DS-2027-01-01-01):** E1 aceptado localmente y publicado en `1203e448`. Captura centro/atribución en atenciones y entrevistas, centro prestador, asistencia efectiva, fecha de referencia, y versionado/vigencia mínima de UO, cargos y catálogos. Las pruebas acotadas de aceptación pasan; `UnidadOrganizativaTest` mantiene un caso incompleto previo sobre una policy/servicio de adscripción ajeno a E1. PD-2027-01-01-01 conserva las actualizaciones documentales protegidas y de manuales.

**1 ene — Exportación para analítica 1.0 (DS-2027-01-01-01):** especificación y ocho diccionarios aprobados, fuentes vigentes armonizadas, [E1–E7](docs/instrucciones-cli/2027-01-01-exportacion-analitica.md) preparados. Pendiente desarrollo completo; empezar E1, continuar por etapas con cierre verificable. Sin código, migraciones, tests de aplicación ni activación de perfiles/destinos reales en esta revisión; infraestructura y autorización real de Madrid en su plan de implantación. BACKLOG §2 es el registro operativo.

**31 dic — Cargo en auditoría de accesos:** el detalle del drawer muestra el cargo bajo el nombre y sobre el centro; se carga `user.profesional.cargo`. `npm run build`, `ui:auditar` y Pint pasan. El test acotado no pudo conectar con PostgreSQL `vida_testing` en `127.0.0.1:5432`. PD-2026-12-31-01 pendiente para el Manual de usuario. No se pudo consultar la nocturna ni sincronizar master: `gh` no identifica el host remoto y el sandbox impide escribir `.git/FETCH_HEAD`. Pendiente retomar con tests cuando la BD esté disponible y publicación ordinaria.

**Correcciones del informe del 30 dic, `docs/instrucciones-cli/grok/2026-12-correcciones-informe-30-dic.md`:** hechas las tres tareas, un commit por tarea (detalle en el CHANGELOG).
- El despliegue aplica la migración `2026_12_30_100003`, que solo renombra claves en `comun.pais`, `tipo_fichas.schema` y `fichas.schema_snapshot`; tiene `down()`.
- DS-2026-12-30-02 y 03 aplicadas. Sin PD abiertas por este encargo. El hallazgo de `PlanPage` del mismo informe sigue sin hacer, por decisión del responsable.
- **Siguiente paso:** revisar la próxima nocturna.

**Cierre de LHF y menores (30 dic), `docs/instrucciones-cli/2026-12-29-cierre-low-hanging-fruit-y-menores.md`:** hecho. Detalle, medidas y runs en el CHANGELOG.
- PR 4 (`5b8935fb`): PHPStan de 316 entradas a 35, menos consultas en Historia Social y plan, lenguas de signos y códigos del INE, y tres parches de dependencias.
- PR 5: apátridas y refugiados en los campos de nacionalidad (DS-2026-12-29-03).
- PR 6 (`2ff9dff5`): retirada de la tabla `apuntes` (DS-2026-12-29-01).
- Ninguna DS abierta. PD-2026-12-30-01 pendiente. Lo que queda está en BACKLOG §3.1 (residuo de PHPStan) y §4 (catálogos).
- **Siguiente paso:** la revisión de usabilidad por perfiles, a cargo del responsable, y revisar la próxima nocturna.

**Revisión del BACKLOG (29 dic):** A, B y C, capas y mundos, y los bloques resueltos del encargo de menores y decisiones del 28 dic se han contrastado con el historial de implementación. Las propuestas PD-2026-12-27-07 a 11 y PD-2026-12-28-01 a 05 están incorporadas (`8a0970fc`), las PD-2026-12-28-06 a 08 también (`ccaaaaa9`) y la PD-2026-12-28-09 se incorporó en `c8d2d29f`. `propuestas-docs.md` no contiene PD abiertas. Se han actualizado los estados documentales inequívocamente resueltos en `decisiones-sesion.md`. El único bloqueante de producto expresamente listado que queda en BACKLOG §2 es completar los manuales y la documentación de instalación/configuración. La [aceptación manual en staging](docs/pruebas/guion-pruebas-staging-ronda2.md) y el [plan de implantación de Madrid](docs/referencia/municipios/Madrid/puesta-en-produccion-madrid.md) conservan los pendientes de sus respectivos ámbitos, sin darlos por ejecutados. No se han ejecutado tests ni operaciones en staging en esta revisión; queda por comprobar la próxima nocturna y la aceptación del producto.

**Correcciones del informe del 28 dic, `docs/instrucciones-cli/grok/2026-12-correcciones-informe-28-dic.md`:** hechas las cuatro tareas, un commit por tarea (detalle en el CHANGELOG). Sin DS nuevas; PD-2026-12-28-09 abierta. Las PD-2026-12-28-06 a 08 están aplicadas (`ccaaaaa9`). **Siguiente paso:** revisar la próxima nocturna; los dos encargos del 28 dic están hechos.

**Decisiones del BACKLOG del 28 dic, `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`:** hechos los seis bloques (detalle y tests en el CHANGELOG). El despliegue aplica una migración aditiva (`ampliaciones_organigrama`). Sin DS ni PD abiertas. Cada copia del repositorio tiene que activar los hooks: `git config core.hooksPath .githooks`. Los tests locales se lanzan con `composer test-acotado`.

**Bloqueantes 1.0, `docs/instrucciones-cli/2026-12-27-cierre-bloqueantes-1-0.md`:** A (política de contraseñas) hecho, TF-PCO-01 a 06; PD-2026-12-27-07 y 08 abiertas. C (art. 156 y protección especial) hecho, TF-CPE-01 a 06; PD-2026-12-27-11 abierta. B (aprobación independiente de roles) hecho e integrado (PR 3), TF-APR-01 a 34; PD-2026-12-27-09 y 10 abiertas. Al desplegar B, las solicitudes de rol pendientes hay que reformularlas.

**Encargo 2, `docs/instrucciones-cli/2026-12-27-cierre-capas-mundos.md`:** hecho. Retirados los cuatro seeders de ejemplo; su contenido está en `vida/tests/Fixtures/Ejemplo*.php`. DS-2026-12-28-01: los tipos de valoración quedan fuera de la 1.0; PD-2026-12-28-01 y 02 abiertas. 

**Encargo 3, `docs/instrucciones-cli/2026-12-27-low-hanging-fruit-y-menores.md`:** hecho lo que no necesitaba decisión ni fuente externa; TF-LFM-01 a 16. Lo que queda en BACKLOG §§1 y 4 espera una respuesta (DS-2026-12-28-02 a 06), un fichero oficial o un encargo propio. **Siguiente paso:** responder esas cinco DS, incorporar las PD abiertas (2026-12-27-07 a 11 y 2026-12-28-01 a 05) y revisar la nocturna.

**Encargos de cierre de la 1.0 (27 dic, preparación documental):** publicados los tres encargos separados para Claude CLI: [bloqueantes A/B/C](docs/instrucciones-cli/2026-12-27-cierre-bloqueantes-1-0.md), [capas y mundos](docs/instrucciones-cli/2026-12-27-cierre-capas-mundos.md) y [Low Hanging Fruit y menores](docs/instrucciones-cli/2026-12-27-low-hanging-fruit-y-menores.md). Ejecutarlos en ese orden, no en paralelo; no se ha implementado código de estos trabajos. Las reglas de `AGENTS.md` se aplican también a Claude CLI en estos encargos. Confirmadas DS-2026-12-27-01 a 07; la vigilancia a fecha de hoy ya está aplicada, las demás reglas están pendientes de implementación. Las especificaciones de Usuarios, Consentimientos, Ciudadanía, Intervención, Agenda y títulos del design system recogen decisiones aprobadas, no estado de implementación. Mantener la separación respecto a aceptación en staging y puesta en producción; no operar sobre sus datos. La depuración del BACKLOG (`3f2ccaa`) confirma los pendientes del cierre.


**Estado del encargo `docs/instrucciones-cli/grok/2026-12-correcciones-informe-27-dic.md`:** hechas las tres tareas (`8b93d6e9`, `d50f491c`, `51df8646`); TF-LH1-24 a 27. Sin DS ni PD nuevas.

**Estado del encargo `docs/instrucciones-cli/grok/2026-12-aplicacion-ds-pendientes.md`:** hechos los nueve bloques, de `d84f3c9f` a `d505535f`, un commit por decisión (detalle y tests en el CHANGELOG del 27 dic). Ninguna DS nueva abierta. PD-2026-12-27-01 a 06 pendientes de revisión. Nada ejecutado contra staging, salvo lo que haga el despliegue automático: aplica tres migraciones (`tipos_plan.sigla` y las dos retiradas de DS-2026-12-26-04). **Siguiente paso:** decidir los pasos sobre los datos de staging (BACKLOG §1.4, «Pasos en staging») y revisar la nocturna del 28 dic.

**Registro del encargo anterior, `docs/instrucciones-cli/2026-12-low-hanging-fruit-1.0.md` (26 dic; sus DS 02 a 06 se aplicaron el 27):** hechas LHF-00 a 04, 08, 10, 11 (PD), 12 y 15; LHF-14 cerrada sin cambios; LHF-13 medida sin cambios (48/66). Esperan al responsable: DS-2026-12-26-02 (DNI en búsquedas sin tipo), 03 (programar la purga y resultados antiguos), 04 (migraciones de LHF-05 y 06), 05 (LHF-07) y 06 (LHF-09); D-01 a D-05 del encargo siguen sin decidir. PD abiertas de hoy: PD-2026-12-26-01 a 04. **Siguiente paso:** con la respuesta a DS-2026-12-26-04, publicar las dos migraciones de retirada (una por commit); revisar la nocturna del 27 dic.

**26 dic — Low hanging fruit 1.0, LHF-00–02:** tras pull a `15f316fc`, se leyó la instrucción y se verificó la última nocturna: TF-QC-32 falló en `29e37e72` y quedó corregido/validado después en `74a3f272`. BACKLOG se depuró para conservar decisiones abiertas, pendientes reales y tareas operativas no verificadas. LHF-01 corrigió el texto del horario laboral. LHF-02 corrigió el modal de objetivos específicos sin generales; TF-PFE-08 pasa (1/10) con PostgreSQL `vida_testing`. Build, auditoría UI, Pint y PHPStan acotado pasan. PD-2026-12-26-01 pendiente para el manual de usuario. Sin operaciones sobre staging.

**26 dic — LHF-03:** el plan muestra en lectura los recursos prescritos desde él (`Plan\PrescripcionesPlan`), con su estado; TF-LH1-01 a 03. PD-2026-12-26-02 para el manual. 

**26 dic — LHF-04:** el alta y la ficha comprueban la letra del DNI/NIE según el tipo elegido (`App\Rules\DocumentoFiscalEspanol`, `App\Support\IdentificadorFiscalEspanol`); TF-LH1-04 a 08. Búsqueda genérica sin tipo pendiente de DS-2026-12-26-02.

**26 dic — LHF-08:** retirado `RegistroAtencion::crearDesdeOrigen()` (sin consumidores) y TF-AT-05.

**26 dic — LHF-14 y LHF-15:** la clave `nombre_plan_asp` ya no existe en el código (cerrada sin cambios); retirado el modelo heredado `App\Models\Apunte`. La tabla `apuntes` queda en BACKLOG.

**26 dic — LHF-10:** `vida:mundos:purgar-control` (manual, previsualiza y `--aplicar`), TF-LH1-09 a 15; DS-2026-12-26-03 y PD-2026-12-26-03 abiertas.

**26 dic — LHF-11 y LHF-12:** PD-2026-12-26-04 (PHPStan completo solo en CI); baseline de 335/396 a 333/394 (generics de `Apunte`).

**26 dic — LHF-05, 06, 07, 09 y 13:** diagnósticos en BACKLOG y CHANGELOG; DS-2026-12-26-04 a 06.

**26 dic — Informe de calidad de mundos e instantáneas:** ejecutadas las cuatro tareas de `docs/instrucciones-cli/grok/2026-12-correcciones-informe-26-dic.md`. Excepciones tipadas, causas encadenadas, registro de fallos inesperados, saneo central, invalidez de caché y eliminación de nueve pasamanos. TF-MDO-18–21 añadidos; regresión de cinco ficheros: 52/595; TF-QC-32 pasa. PHPStan, Pint y composer validate limpios; `composer audit` sin advisories. Los negativos se verificaron suprimiendo temporalmente el logging, clasificando mal la causa técnica y retirando el saneo; TF-MDO-20 falló antes del cambio de caché. DS-2026-12-26-01 aplicada: `composer.lock` actualiza OpenSpout 4.33.0 → 4.33.1, `eloquent-power-joins` 4.3.6 → 4.4.1 y Carbon 3.15.2 → 3.17.0. Symfony permanece en 7.4; no se cambiaron `composer.json` ni la configuración de seguridad. Publicado en `92068c8e`, `ea328812` y `74a3f272`; Seguridad 51946094363, Calidad 51946094368 y CI/CD 51946094329 pasaron. GitHub mostró al hacer push un aviso agregado de 2 vulnerabilidades (1 moderada, 1 baja); el endpoint público de alertas no permitió inspeccionarlo y no se atribuye a Composer, cuyo audit queda limpio. Sin cambios en staging.

**Seguimiento CI (25 dic):** commits `7bcb0c2b` (fase 2) y `fa95b5ab` (fases 3–5) están publicados en `master`; Calidad y CI/CD pasaron. La nocturna 51754981861 detectó cinco regresiones, corregidas y verificadas localmente. Se leyó y ejecutó `docs/instrucciones-cli/grok/2026-12-correcciones-informe-25-dic.md`: `0f80bba2` (errores, barrera y tests TF-MDO-10–17), `8f998f4b` (colaboradores de instantáneas y deduplicación) y `e4f1b338` (registro DS). Pasaron `MundosDelPaqueteTest`, `InstantaneaTest`, `DemoEnProduccionTest`, `DemoAditivoTest` y `DemoCiamTest` (48 pruebas/538 aserciones), Pint y PHPStan acotado. Publicado en master; Calidad 51862518802 y CI/CD 51862518692, con tests y despliegue automatizado, en verde. Seguridad 51862518806 falla solo en `composer audit` por PKSA-fzw3-cjhk-3239 (OpenSpout) y PKSA-tkkk-wfhx-zrgy (`eloquent-power-joins`); los demás jobs pasan. El hook local también conservó visibles ambos avisos. No se hicieron operaciones directas sobre datos de staging.

**DS-2026-12-25-01:** aprobado el criterio futuro de retención (resultados completados/fallidos 90 días; solicitudes completadas/fallidas 30 días; nunca purgar pendientes/en curso ni puntos de recuperación). La instrucción Grok excluye la purga de este encargo; queda como trabajo posterior en BACKLOG.

**Fases 4 y 5 (24 dic):** implementados puntos de trabajo y limpios, destino destructivo con huella explícita, exclusión de escrituras, solicitudes duraderas y página de Filament; el destino solo se habilita expresamente y no se ha habilitado fuera del aislamiento de tests. La ejecución comprobó restauración y reemplazo real contra `vida_testing`. 22 pruebas/224 aserciones en verde; PHPStan acotado, Pint, Vite y auditoría UI limpios. Nightly 51542207690 verde. README actualizado; PD-2026-12-23-03 abierta para manuales y fuentes protegidas. Sin operaciones de datos en staging.

**Fase 3 (23 dic):** guion CIAM integrado en la carga común con los requisitos aprobados DS-2026-12-23-03, previa preparación administrativa de agenda y encuestas (DS-2026-12-23-05 y 06). Guion íntegro comprobado desde base + Madrid + preparación, `demo:ciam:comprobar` en verde y recarga sin duplicar registros, citas ni objetos custodiados. 34 pruebas/410 aserciones de regresión, 7/56 del paquete y 5/28 de compensación y credenciales en verde. Retirados seeders obsoletos de agenda y encuestas y trasladados a fixtures los de consentimientos y área jurídica. Pendiente publicación por aviso OpenSpout. DS-2026-12-23-07 aprobada para iniciar fase 4 y 5. PD-2026-12-23-01 y 02 abiertas.

**Dependencias de terceros (24–25 dic):** `composer audit` informa PKSA-fzw3-cjhk-3239 en OpenSpout 4.33.0. Filament 5.12.1–5.12.7 requiere `openspout/openspout ^4.23`, todas las versiones disponibles de ese rango están afectadas. Desde el 24 dic también informa PKSA-tkkk-wfhx-zrgy en `eloquent-power-joins`. Conforme a AGENTS §5, ambos avisos ajenos al encargo no bloquean la publicación; el hook completo se ejecuta con configuración temporal fuera del repositorio que conserva visibles los avisos y no cambia `composer.json`/`composer.lock`. No se actualizan dependencias.

**Fase 2 (23 dic, commit `7bcb0c2b`):** motor incremental común `CargaMundo` para las dos definiciones vigentes (`demo_ciam`, `prueba_atencion`), procedencia y fecha de referencia estables, conflictos explícitos ante bajas físicas y cuentas ajenas, conservación de modificaciones y bajas lógicas. DS-2026-12-23-02 y 04 aplicadas. DS-2026-12-23-01 aplicada a cargas municipales y de mundos; instantáneas y reemplazo completados en fase 4. Nightly 51283279530 verde. Regresión de siete ficheros: 44 pruebas y 389 aserciones en verde, prueba adicional de etiqueta duplicada y recarga de CIAM sobre el paquete Madrid completo en verde. Pint y PHPStan acotados en verde. PD-2026-12-23-01 abierta. Sin operaciones de datos en staging.

**Fases 0 y 1 de mundos (22 dic):** inventario y limpieza implementados localmente según `docs/instrucciones-cli/2026-12-unificacion-mundos.md`. `DatabaseSeeder` delega exclusivamente en `DatosInicialesSeeder` desde desarrollo y conserva la negativa en producción. `demo:reset` queda deshabilitado y se elimina su acción en Filament. Los cinco YAML históricos siguen validando pero su carga está suspendida hasta migrarlos al motor aditivo. `demo_ciam` conserva la carga incremental existente, incluida la acción de la tarjeta de Filament. Se han probado la base sin municipio, la carga municipal sin datos simulados y la conservación de sus registros al negar el reset, únicamente en PostgreSQL `vida_testing` y con custodia temporal. 32 tests distintos en verde (6 ficheros), comprobada la negativa de reset con mutación y recuperada la acción aditiva en Livewire. Pint, PHPStan acotado, Vite y auditoría UI en verde. Nightly anterior verde (51009145315). README revisado, PD-2026-12-22-01, 02 y 03 abiertas. Inventario y verificaciones en CHANGELOG, trabajo pendiente en BACKLOG. El código de staging y sus datos no se han tocado. Publicación ordinaria autorizada permanentemente por AGENTS §1.2 (76711927). Siguiente paso de desarrollo: fase 2 (motor único); se recomienda esfuerzo alto.

**Separación de capas (22 dic):** el responsable aprueba [mundos.md](docs/mundos.md), especificación transversal de la tercera capa. Instrucciones de implementación por fases: [unificación de mundos](docs/instrucciones-cli/2026-12-unificacion-mundos.md). Registro de aprobación anterior al trabajo de fases 0/1. No se ha verificado el estado de staging tras la demo; no lanzar seeders, cargas o restauraciones en la BD compartida. Las decisiones aprobadas y sus límites se consultan en la nueva especificación.

**Mantenimiento continuo (22 dic):** el responsable aprueba incorporar a AGENTS §6.1 la revisión del manual de usuario, manual de administración y README en cada encargo significativo. Se respeta el procedimiento de fuentes protegidas y PD; no hay cambios de código ni de entorno.

**Revisión del 22 dic:** documentación de instalación ampliada y corregida, README de `vida/` redirigido al de la raíz, coherencia con el runbook y guía de despliegue; creados los borradores vivos del [manual de usuario](docs/manual-usuario/README.md) y del [manual de administración](docs/manual-administracion/README.md). Contraste estático con fuentes de master; sin instalación real, navegador, tests ni operaciones en staging. Siguiente paso: validar recorridos y completar manuales con el desarrollo; separación de capas y pendientes de la 1.0 según BACKLOG. No se ha modificado código, configuración ni datos. El estado operativo más reciente comunicado del entorno es el del 21 dic, recogido más abajo; no se ha verificado su estado tras la demo.

**Agendas de la demo (21 dic, DS-2026-12-21-01; registro histórico):** la Agenda del centro salía vacía. `DemoCiamAgendaSemanaSeeder` da 3 citas por profesional y día de la semana en curso en el CIAM y el CSS (120 citas, 30 personas ficticias), dejando libres la mayoría de los huecos (Lucía Benítez: 12 libres hoy y 12 mañana, para la escena 4). Lanzado en la base compartida; `demo:ciam:comprobar`, todo ✔. **La instantánea `demo-ciam` no se ha recreado:** después de restaurarla, relanzar en el servidor `php artisan db:seed --class="Database\Seeders\Demo\Ciam\DemoCiamAgendaSemanaSeeder"` (como `www-data`), o recrear la instantánea con las citas (`vida:instantanea:crear demo-ciam --sobrescribir`). La autorización excepcional correspondía a la demo del 21 dic. Para operaciones posteriores rigen las restricciones de la cabecera del 22 dic.

**Estado al 20 de diciembre (registro de continuidad anterior):**

**Revisión documental:** fases 1–5 completadas. Mapa documental y clasificación histórica publicados; guías UI y procedimientos de instalación y demo contrastados con master. Solo queda PD-2026-12-10-03 (guion de staging del padrón, ausente y registrado en BACKLOG). El JSON original de prestaciones se conserva como referencia (DS-2026-12-20-04). La anulación de consentimientos por el autor queda especificada conforme a DS-2026-12-20-02; su ajuste de código es posterior a la demo. **El responsable confirma el 20 dic: «Sí, está recreada y comprobada» la instantánea `demo-ciam`.** ChatGPT no ha accedido al servidor, ni ha ejecutado comprobaciones o restauraciones. El procedimiento vigente es el del guion Markdown y el de restauración más abajo. Mantener congelado el código y los datos hasta la demo; no lanzar seeders ni cargar paquetes nuevos. Tras la demo, priorizar BACKLOG con el responsable.

> Las entradas fechadas de abajo conservan la trazabilidad de los trabajos anteriores. Los estados de PD, tareas y de la instantánea de aquellas fechas no son el estado actual. La cabecera anterior prevalece; no se deduce de ella un estado posterior de staging que no se haya comprobado.

---

**Revisión documental, fase 1 (20 dic):** `AGENTS.md` actualizado para Codex: español para el código propio, fuentes protegidas, decisiones DS y propuestas PD, tests acotados y commits selectivos. `BACKLOG.md` es el registro operativo único de pendientes; retirado `docs/decisiones-pendientes.md` tras contrastarlo con el BACKLOG, especificaciones y código. En adelante, cualquier modificación documental aprobada la realiza el responsable o ChatGPT; Codex consulta las fuentes y propone cambios. En aquella fecha quedó prevista la fase 2 (contradicciones normativas), ya completada. No se tocó código ni staging.

**Suite nocturna (19 dic):** corregidos los fallos del 18 y 19 dic: el test del menú de Supervisión, «CIAM» en dos comentarios del núcleo y `CiudadanoFactory`, que daba menores con la fecha simulada (`5740acaa`, empujado con el visto bueno del desarrollador; Calidad, CI/CD y Security en verde). La suite de esta madrugada debe confirmarlo.

**Workflow PHPDoc retirado (19 dic):** no funcionó nunca (phpDocumentor no estaba instalado; 15 fallos semanales desde junio). El desarrollador borra a mano `codigo-phpdoc.md`, desfasado desde el 19 jun. Quedan sin uso `vida/scripts/generate-phpdoc-docs.php` y la rama `codex/phpdoc-batchs`.

**Cambios de código congelados hasta la demo del CIAM (lunes 21 dic)**, por decisión del desarrollador. El 20 dic aclaró que se permite modificar la documentación. Staging está restaurado y con `DemoCiamGuionSeeder` aplicado (las dos sesiones del grupo de Inés y Lucía Moreno asignada al CSS Entrevías); `demo:ciam:comprobar`, todo ✔. **Actualización del 20 dic:** el responsable confirma que la instantánea fue recreada y comprobada; no repetir la operación por esta entrada histórica. Para restaurar entre sesiones, seguir el procedimiento autorizado del guion. La copia del 16 dic anterior a los añadidos del 17 ya no es la referencia. En la copia descrita en aquella sesión había una solicitud de acceso pendiente del 19 nov (tec.ciam, ciudadano 1067, fuera del guion) que podía aparecer a `dir.ciam` en «Aprobaciones». La restauración fallaba por la clave foránea de la migración del 16 dic; corregida el 17 (TF-INST-07 y 08).

**Accesos a protegidas (17 dic):** la directora no encontraba dónde conceder un acceso pedido. Ahora «Aprobaciones» está en el menú de Supervisión, con contador, y la alerta de la solicitud enlaza allí (TF-APR-01 y 02). En staging hay dos solicitudes pendientes para `dir.ciam` (ids 1 y 2), del ensayo.

**Usabilidad (17 dic):** «Volver a la persona» igual en la ficha, la Historia Social y el plan: componente `<x-op.volver-a-persona>`, botón outline primario de tamaño medio arriba a la izquierda, siempre a la cabecera. El plan pierde las migas de pan y la Historia Social, «Ficha completa». TF-CAB-21 bis. Pendiente en el BACKLOG: los demás `h1` con clase de otro encabezado.

**Demo del CIAM (17 dic, ensayo):** `DemoCiamGuionSeeder` añade dos sesiones programadas del grupo de Inés (22 y 23 dic) para prescribirlo en directo desde la Historia Social (escena 7; PD-2026-12-17-02). Lanzado en staging. **Situación histórica del ensayo, no vigente:** la instantánea `demo-ciam` (16 dic, 16:02 UTC) no las tenía y la base del ensayo tampoco valía para sustituirla: lleva datos del ensayo (consentimientos, una solicitud de cita, una actividad comunitaria…). Tras el ensayo, como `www-data` en `/var/www/vida-project/vida`: restaurar `demo-ciam` (`vida:instantanea:restaurar demo-ciam`), relanzar `DemoCiamGuionSeeder` (solo crea las dos sesiones) y `vida:instantanea:crear demo-ciam --sobrescribir`.

**Corrección (17 dic, guion de la demo del CIAM):** `ERR-9AY3GCFX`, 404 al abrir el PIA de la historia 1006 como `ts1.ciam`. `PlanPage::crearNuevoPlan()` buscaba la historia con `AmbitoUoScope` y la de otra UO no aparecía hasta existir el PIA. Ahora sin el scope y con `historiaId` bloqueada; TF-CIR-06 bis y ter. Sin cambios de datos: la instantánea `demo-ciam` sigue valiendo.

**Tarea anterior (17 dic):** instrucciones de Grok «retirada de la protección especial» (hallazgo 1 del informe de calidad del 17 dic). `CiudadanoPolicy::desmarcarProtegida()`: quien hizo la última marca solo la retira si sigue con `historia.acceder`, adscrita al centro de la marca y como responsable o participante activa del plan más reciente de la persona en ese centro (abierto o cerrado). La supervisión del centro de la marca, como antes.

| Paso | Commit |
|---|---|
| Dependencias (Guzzle 7.19.1, nette/php-generator 4.2.5: el hook de seguridad bloqueaba) | `762143a5` |
| 1 Regla en la policy | `6452a457` |
| 2 Tests TF-BLQ-65 a 72 y TF-BLQ-27 bis ajustado (negativos comprobados) | `1d47e7fb` |
| 3 PD-2026-12-17-01, nota en DS-2026-12-16-02, DS-2026-12-17-01, CHANGELOG, BACKLOG | este commit |

- **Abierta para Francisco: DS-2026-12-17-01.** Una marca sin centro de una persona sin historia no la puede retirar nadie, y un plan antiguo sin `centro_id` no cuenta como plan del centro. Mientras tanto, solo la vía de la supervisión.
- **La demo no cambia:** `ts1.ciam` marca a Carmen desde su PIA y, como responsable, puede retirarla; `dir.ciam`, también. La instantánea `demo-ciam` sigue valiendo.

---

**Demo del CIAM (registro histórico del 16 dic; la instantánea ha sido recreada según confirmación del 20 dic).** `docs/instrucciones-cli/2026-12-datos-demo-ciam.md`, pasos 0 a 6 y cierre. Staging tiene los datos del guion `docs/guion-demo-ciam-2026-12-21.md` y un punto de restauración.

| Paso | Estado | Commit |
|---|---|---|
| 1 Instantánea de seguridad | `/var/backups/vida/instantaneas/antes-datos-demo-2026-12-15` (9,9 MB) | — |
| 2 `vida:instantanea:*` (TF-INST-01 a 06) | Hecho | `09bf5ba1`, `5ada09e1`, `2a15663e` |
| 3 Domicilio, número de página y objetivos | Hecho | `a4128950` |
| 4 `DemoCiamGuionSeeder` | Hecho y lanzado en staging | `f20ce1e8` |
| 5 `demo:ciam:comprobar` | Hecho; sin slugs ni nombres de Madrid desde el 16 dic (`GuionDemoCiam`) | `2a15663e`, `75ffe6a5` |
| 6 Instantánea `demo-ciam` | **Hecha el 16 dic**: `/var/backups/vida/instantaneas/demo-ciam`, 9,5 MB, base `vida`, commit `2a15663e`, última migración `2026_12_15_100001_amplia_codigos_territoriales` | — |

- **`demo:ciam:comprobar`** en staging: todo ✔ (22 comprobaciones), con Alba (`DemoCiamConsentimientosSeeder`, lanzado por el desarrollador) y las contraseñas.
- **Contraseñas:** las de los 8 usuarios del guion están en `/var/www/vida-project/vida/database/seeders/worlds/credenciales-demo.json` (solo en la copia de staging; las otras 51 cuentas siguen vacías). Las de `psicologa.infantil.ciam` y `admin` se cambiaron en la base por las del fichero.
- **Documentos de la custodia en disco:** `/srv/vida/documentos/<dos primeros caracteres de la clave>/<clave>`, solo legible por `www-data`.

**Procedimiento después de cada sesión (16, 18 y 21 dic)**, en el servidor:
```bash
cd /var/www/vida-project/vida
sudo -u www-data php artisan vida:instantanea:restaurar demo-ciam   # pide escribir «demo-ciam»; al terminar lanza demo:ciam:comprobar
php artisan demo:ciam:comprobar                                      # como jupiter, comprueba también las contraseñas: todo ✔
```
- Entre sesiones no se cargan datos ni se lanzan seeders en staging. Si se despliegan migraciones, la restauración las aplica. Si cambian los datos de la demo, se vuelve a crear la instantánea (`vida:instantanea:crear demo-ciam --sobrescribir`, como `www-data`).
- La restauración devuelve **toda** la base de staging (y la local, que es la misma) al momento de la instantánea: lo que se haga entre medias se pierde.

**Escena 2, paso 7 (16 dic, DS-2026-12-16-01):** cambiada la regla, no el guion. Marca la protección también intervención adscrita al centro de un plan en curso de la persona (`CiudadanoPolicy::marcarProtegida()`, TF-BLQ-26 bis). `ts1.ciam` puede marcar a Carmen en cuanto le abre el PIA. Sin cambio de datos: la instantánea `demo-ciam` sigue valiendo. La retira la dirección del centro desde el que se marcó, o quien la marcó mientras siga actuando con la persona (DS-2026-12-16-02 precisada el 17 dic; `protecciones_ciudadano.centro_id`). En la demo: si `ts1.ciam` marca a Carmen, la quitan `ts1.ciam` o `dir.ciam`, no la dirección del CSS.

**Pendientes anotados el 16 dic (histórico; PD resueltas en fase 3 y estado actual en cabecera):**
- **Guion:** PD-2026-12-16-02 (checklist, escenas 1, 2 y 3, con lo comprobado). **Ciudadanía:** PD-2026-12-16-03 (§6.3, quién marca) y PD-2026-12-17-01 (§6.3, quién retira). **Seeders:** PD-2026-12-16-01 (y las anteriores PD-2026-12-13-05 y PD-2026-12-15-01).
- Ensayo en el navegador el 18 o 19 dic (checklist §0, punto 5).

**El 16 dic, además:**
- **Suite nocturna del 16 dic** (run 49803024509): 2 fallos de 2810, los dos de `ComprobarDemoCiamCommand` (TF-PFE-32 y TF-MUN-16). Corregidos en `75ffe6a5`: los datos del guion viven en `Database\Seeders\Demo\Ciam\GuionDemoCiam`.
- **Dependencias** (`71a04394`): 34 avisos de seguridad publicados el 16 dic bloqueaban el commit. Symfony a 7.4.27 (sin pasar a la 8), laravel-medialibrary 11.25.0 y phpdotenv 5.8.1; `composer audit` limpio.

**Calidad:** «Calidad de código» en verde en `1d47e7fb` (run 50014957505), con la policy y los tests de la retirada. Suite completa: la última, la nocturna del 17 dic (run 50005329533), en verde sobre el commit anterior a esta tarea; la de esta noche cubre el cambio.

**Siguiente paso anotado en aquella sesión (histórico; pendientes vigentes en BACKLOG):**
0. Francisco: DS-2026-12-17-01 (retirada sin centro que comparar) y PD-2026-12-17-01.
1. Pendiente de Francisco, de la separación del municipio de Madrid:
   - DS-2026-12-15-01 (objetivos de las prestaciones), 02 (etiquetas «Compromisos del Ayuntamiento» y «PISO firmado») y 03 (idioma y zona horaria: hoy UTC fijo);
   - DS-2026-12-14-03, 07, 08, de 10 a 13 y 16;
   - PD-2026-12-14-01 a 05 y PD-2026-12-15-01 a 04;
   - cargar el paquete de Madrid en staging (`vida:municipio:cargar madrid`, PD-2026-12-14-05, `--dry-run` primero). **Después de la demo del 21**, o habrá que volver a crear `demo-ciam`.
