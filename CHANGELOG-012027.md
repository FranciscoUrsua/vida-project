# CHANGELOG — VIDA 360 — Enero 2027

## 2027-01-02 — Cancelación manual de ejecuciones analíticas (DS-2027-01-02-01)

- Solo quien solicitó la ejecución puede cancelarla, mientras esté pendiente, en preparación o preparada. La policy aplica propiedad y estado; no se añade permiso ni se cambian roles.
- El servicio marca la ejecución como cancelada, elimina la custodia cifrada si existe, conserva el registro y deja evento de auditoría. Un trabajo ya en preparación que termine después de la cancelación no puede custodiar un resultado.
- `SolicitudExportacionAnaliticaServiceTest`: 22 tests y 110 aserciones pasan en PostgreSQL `vida_testing`, incluyendo solicitante ajeno, estado terminal, cancelación durante lectura y retirada del resultado preparado. Pint `--test`, PHPStan 6 acotado y `git diff --check` pasan.
- La pantalla que lista ejecuciones y muestra la acción pertenece a E6 según el alcance aprobado; este paso de E2 incorpora el backend y las policies. Sin cambios UI ni documentación de usuario.
- Publicado en `d1b1d5a2`. Calidad `53301417001`, Seguridad `53301416862` y CI/CD `53301416824` pasan; despliegue automático completado.

## 2027-01-02 — EA-E2: reconciliación y evaluación multiconjunto (DS-2027-01-02-03 y 04)

- El plazo de preparación analítica tiene valor inicial de 30 minutos y se puede ajustar desde «Preparación analítica» en Filament con la capacidad existente `configuracion.acceder`. El mínimo supera el `retry_after` de la cola activa y el timeout por defecto del worker. La actualización queda auditada y el formulario genérico no puede modificar, crear ni borrar esta configuración.
- Se programó `analitica:reconciliar-preparaciones` cada minuto. La preparación interrumpida elimina de forma segura su objeto incompleto, vuelve a pendiente y se reencola una vez; tras una segunda interrupción queda fallida. La custodia registra la referencia antes de escribir para que el recuperador pueda limpiar un objeto aunque el proceso muera durante la preparación.
- Se permiten varios conjuntos en un perfil, con códigos únicos. Cada conjunto se prepara y evalúa de forma independiente con K; todos deben pasar y se conserva un límite acumulado de filas. No se combinan conjuntos ni se habilitan uniones. El ejecutor reúne los campos autorizados de todos los conjuntos.
- Verificación dirigida: los cuatro ficheros (`PerfilExportacionServiceTest`, `SolicitudExportacionAnaliticaServiceTest`, `PurgarResultadosAnaliticosCommandTest` y `ConfiguracionReconciliacionAnaliticaTest`) pasan juntos: 28 tests y 144 aserciones en PostgreSQL `vida_testing`. Pint `--test`, PHPStan 6 acotado y `git diff --check` pasan.
- Publicado en `5c27819b`. Calidad `53295874471`, Seguridad `53295874489` y CI/CD `53295874439` pasan; el despliegue automático finalizó.
- Documentación: sin cambios en fuentes protegidas. PD-2027-01-02-01 propone actualizar el manual de administración; las guías de usuario no se ven afectadas.

## 2027-01-02 — Análisis de la siguiente fase de EA-E2

- El recuperador necesita un límite operativo que supere el tiempo máximo del worker: el estado solo guarda el inicio de preparación y el job no declara timeout; la cola tiene `retry_after` 90 s por defecto. Se abrió DS-2027-01-02-03 para fijar el umbral, margen y política al vencerlo antes de reencolar o borrar objetos.
- La evaluación multiconjunto no tiene semántica aprobada de unión/cardinalidad. Se abrió DS-2027-01-02-04 para definir la evaluación por conjunto o la unión de hechos por persona y el tratamiento de cardinalidades distintas.
- No se cambia código ni se ejecutan tests: ambas decisiones bloquean cambios que podrían dejar una ejecución activa como interrumpida, borrar un objeto vigente o aplicar una protección K incompleta. Los controles actuales siguen rechazando varios conjuntos. La nocturna previa `53273741418` falla en `TF-QC-37` y `TF-MUN-11`, fuera del alcance EA-E2.

## 2027-01-02 — Decisión de orden de proveedores analíticos (DS-2027-01-02-02)

- Respuesta del responsable: opción B. EA-E2 se prueba con proveedores ficticios y conserva el orden aprobado para completar reconciliación y evaluación multiconjunto. Los proveedores reales comienzan en EA-E3, después de aceptar E2, empezando por citas.
- Registrada la decisión en `decisiones-sesion.md` y actualizado el orden en BACKLOG §2. No cambia código ni se ejecutan tests; EA-E2 sigue abierto.

## 2027-01-02 — Cobertura de reintentos de preparación analítica (tarea 1 del informe de Grok)

- Añadidos TF-EXP-01 a TF-EXP-06: límite y esperas de reintento, corte estable, custodia única, excepciones no reintentables, causa transitoria encadenada y auditoría por intento. Sin cambios en producción.
- Verificación: `SolicitudExportacionAnaliticaServiceTest` pasa con 12 tests y 69 aserciones en PostgreSQL `vida_testing`. Las comprobaciones negativas fallan como se espera al elevar temporalmente `INTENTOS_MAXIMOS` a 4 (el tercer intento queda pendiente) y al permitir reintentar validaciones con causa transitoria (estado pendiente frente a fallida); producción se restauró a su valor original.
- Detalle de colas: esperas de 30 s y 120 s verificadas; el proveedor recibe el mismo corte en ambos intentos y la custodia conserva un único objeto.

## 2027-01-02 — Actualización de OpenSpout (tarea 2 del informe de Grok)

- Actualizado únicamente `openspout/openspout` de 4.33.2 a 4.33.3; Composer confirma compatibilidad con `filament/actions` `^4.23`. La versión parcheada elimina `PKSA-ksz1-8djv-qfc9`; se retiró su pendiente de `BACKLOG.md` §4.
- Verificación: `composer audit --abandoned=ignore --no-interaction` limpio; tests de `SolicitudExportacionAnaliticaServiceTest`: 12 tests, 69 aserciones. No existen tests que mencionen OpenSpout o XLSX. `composer install` instaló la versión del lock.

## 2027-01-02 — Verificación compartida de vigencia analítica (tarea 3 del informe de Grok)

- Centralizada en `PerfilAnonimizacion::buscarVigente()` la búsqueda por ID, estado activo y versión técnica; validador, preparador y worker usan ese punto. Extraídas las comprobaciones comunes de perfil, actores y ámbito a `VerificadorVigenciaExportacionAnalitica`, preservando las diferencias de versión y mensajes entre etapas.
- TF-EXP-07 cubre perfil técnico inactivo y discrepancia de versión durante solicitud, inicio y preparación. Negativo: al quitar temporalmente `activos()` la solicitud aceptó el perfil inactivo y el test falló.
- Verificación final: `SolicitudExportacionAnaliticaServiceTest` y `PerfilExportacionServiceTest`, 16 tests y 86 aserciones; Pint `--test` y PHPStan 6 acotado pasan.

## 2027-01-02 — Extracción del ejecutor analítico (tarea 4 del informe de Grok)

- `SolicitudExportacionAnaliticaService` conserva `solicitar()` y `iniciar()` como delegado público. `EjecutorExportacionAnalitica` concentra inicio, preparación, custodia, cancelación por autorización y reintentos; el job invoca directamente al ejecutor.
- Tamaño de clases: `SolicitudExportacionAnaliticaService`, 345 líneas en `164d8dff` y 104 ahora; `EjecutorExportacionAnalitica`, no existía (0) y queda en 227 líneas. Se preservan las firmas usadas por los tests.
- Verificación sin modificar los tests en esta tarea: `SolicitudExportacionAnaliticaServiceTest` y `PerfilExportacionServiceTest`, 16 tests y 86 aserciones; Pint `--test` y PHPStan 6 acotado pasan.

## 2027-01-02 — Test del comando y programación de purga analítica (tarea 5 del informe de Grok)

- Añadidos TF-EXP-08 y TF-EXP-09 para purgar solo ejecuciones vencidas, conservar las vigentes y comprobar la programación cada minuto sin solapamiento.
- Verificación: `PurgarResultadosAnaliticosCommandTest`, 2 tests y 12 aserciones; Pint `--test` y PHPStan 6 acotado pasan. Negativo: al comentar temporalmente el registro del planificador, TF-EXP-09 falla porque no encuentra la tarea; la programación se restauró.

## 2027-01-02 — Cierre del encargo de correcciones del informe de Grok

- Completadas las tareas 1 a 5 en commits `7d4ae887`, `eda4ef61`, `b71b16a0`, `a0975f66` y `f7949f0d`. OpenSpout 4.33.3 queda limpio en `composer audit`; TF-EXP-01 a TF-EXP-09 pasan en una ejecución conjunta: 18 tests, 98 aserciones. Pint `--test` y PHPStan 6 acotado pasan.
- Tarea 6: abierta `DS-2027-01-02-02` para decidir si adelantar un proveedor real antes de reconciliación/evaluación multiconjunto de E2, o mantener proveedores reales en E3. Sin proveedor real; EA-E2 no se acepta. No se modificaron fuentes de `docs/` ni se requiere actualizarlas por este encargo.
- Calidad (`53291500080`), Security (`53291500110`) y CI/CD (`53291500134`, incluido el despliegue automatizado) pasan sobre `a7d0f0b8`. La nocturna consultada antes de trabajar (`53273741418`) falla por `TF-QC-37` y `TF-MUN-11`, ambos ajenos y expresamente fuera de alcance.

## 2027-01-02 — Exportación analítica, EA-E2 (base en curso)

- DS-2027-01-01-01: añadidos contratos declarativos mínimos para catálogo, proveedor de proyección y conector; versiones inmutables de perfil de exportación, verificación de configuración y flujo de borrador, autorización separada, activación, suspensión y sustitución. La autorización solo activa una versión validada con perfil técnico activo y destino inyectado como preconfigurado; no se asignan permisos a roles ni se crean perfiles/destinos de producción. Las acciones registran metadatos mínimos en `AuditService`.
- Endurecida la lista positiva del anonimizador, la validación de técnica/precisión y la exclusión de datos de origen no declarados. Los seudónimos HMAC nuevos son de 128 bits, con separación por tipo, perfil/dominio y versión; la clave exige 256 bits y los IDs nulos no generan alias. La revelación operacional conserva compatibilidad con aliases históricos de 32 bits sin volver a emitirlos. Se amplía la columna operacional de alias a 36 caracteres. K cuenta personas canónicas distintas, recibe identidades por separado, elimina claves directas reconocidas y evalúa solo los cuasi-identificadores y escalones declarados/admitidos, generalizando cohortes uniformemente; bloquea uniones no implementadas y rechaza distrito proxy.
- Pruebas: 51 tests pasan (175 aserciones); ciclo de vida de perfiles pasa con 3 tests/11 aserciones y `KAnonimatoTest` conserva 3 casos incompletos declarados. La base comprobada es PostgreSQL `vida_testing`, usuario `vida_test`. La última nocturna consultada (`53117172734`) está verde. PHPStan acotado a las rutas de esta etapa pasa; Pint se aplicó a ficheros modificados.
- Siguiente bloque E2: petición persistida con versión de perfil, solicitante, actor de servicio explícito, ámbito y periodo; el job de cola contiene únicamente el ID de ejecución. El worker vuelve a comprobar ambos actores, el perfil/versión autorizada y el perfil técnico activo, y cancela si cambió la autorización. Tests acotados de `SolicitudExportacionAnaliticaServiceTest` y `PerfilExportacionServiceTest`: 6 tests, 19 aserciones; PostgreSQL `vida_testing`, usuario `vida_test`. Pint `--test` y PHPStan acotado pasan.
- Siguiente bloque E2: incorporada la preparación fail-closed de un conjunto: el proveedor recibe proyección positiva, población, ámbito, periodo, corte y límite de filas; se revalida el perfil y la versión técnica; la transformación usa dominio, tipo y versión de clave declarados; K cuenta identidades canónicas distintas y las filas finales pasan esquema, nulabilidad y tipos antes de devolverse en memoria. Una prueba ficticia verifica que un campo de origen privado no aparece en la proyección. Perfiles de varios conjuntos se rechazan hasta disponer de evaluación conjunta. Tests acotados de `SolicitudExportacionAnaliticaServiceTest`, `PerfilExportacionServiceTest` y `AnonimizadorServiceTest`: 18 tests, 38 aserciones; PostgreSQL `vida_testing`, usuario `vida_test`. Pint `--test` y PHPStan acotado pasan; Calidad de código y CI/CD pasan y el despliegue automatizado termina correctamente.
- Al cierre del bloque anterior, la preparación todavía no se conectaba al job ni persistía el resultado. Sin cambios UI; la documentación protegida/manual sigue pendiente en PD-2027-01-01-01. Aviso `PKSA-ksz1-8djv-qfc9` sigue en BACKLOG; no se actualizan dependencias.
- Siguiente bloque E2: conectado el worker a la preparación del conjunto y al almacén privado cifrado del módulo Documentos (cifrado por sobre AES-256-GCM, DEK envuelta por el proveedor de claves). El registro guarda solo referencia opaca, clave envuelta, hash del objeto, tamaño y caducidad; se añaden estados `preparada` y `caducada`. Los fallos estructurales dejan estado fallido sin materializar objeto; la invocación repetida no duplica el resultado. Una tarea de planificador purga cada minuto los objetos vencidos y deja el historial/auditoría, sin borrar la ejecución. Migración aditiva para metadatos de custodia. README de raíz actualizado con la purga programada. Tests de `SolicitudExportacionAnaliticaServiceTest`: 6 tests, 29 aserciones; PostgreSQL `vida_testing`, usuario `vida_test`. Pint `--test` y PHPStan acotado pasan.
- E2 permanece abierto: no hay proveedores de datos de producción, mecanismo completo de cancelación, reintento limitado ni reconciliación de ejecuciones interrumpidas/objetos huérfanos; faltan jerarquía territorial fiable y evaluación multiconjunto. No hay lectura de resultado ni descarga ni conector en esta etapa. PD-2027-01-01-01 continúa pendiente; no se modifican fuentes protegidas.
- Guardia de carrera E2: el worker vuelve a cargar desde PostgreSQL a solicitante y actor de servicio tras la lectura, antes de marcar como preparada la ejecución. Si se revoca el permiso mientras lee el proveedor, cancela, elimina el objeto cifrado y registra solo metadatos de cancelación. `SolicitudExportacionAnaliticaServiceTest`: 7 tests, 33 aserciones; el caso negativo cubre la revocación concurrente. Pint `--test` y PHPStan acotado pasan.
- Reintento de preparación E2: solo fallos marcados transitorios por proveedor/almacén o estados SQL de conexión, rollback o espera tienen hasta tres intentos con espera de 30 y 120 segundos; cada intento vuelve a validar perfil, actor y permisos y conserva el corte original. Los rechazos de validación/autorización y excepciones técnicas no clasificadas no se reintentan; al agotar el límite la ejecución queda fallida con código seguro. DS-2027-01-02-01 pendiente para definir cancelación iniciada por una persona; la reconciliación de ejecuciones interrumpidas y objetos huérfanos sigue pendiente por falta de una referencia recuperable y un límite operativo de duración.
- Publicado en `164d8dff`. CI/CD `53232115140` (pruebas, auditoría UI y despliegue automatizado) y Calidad `53232115120` pasan. Seguridad `53232115133` falla solo en `composer audit` por el aviso preexistente `PKSA-ksz1-8djv-qfc9`; escaneo de secretos, JS y hardening pasan. No se actualizaron dependencias.
- E2 continúa abierto: no hay publicación externa ni activación real; las uniones y perfiles multiconjunto siguen bloqueados. PD-2027-01-01-01 permanece abierta.

## 2027-01-01 — Exportación analítica, EA-E1 (completado localmente)

- DS-2027-01-01-01: se implementa en el árbol de trabajo la captura de centro y atribución en atenciones y entrevistas, centro prestador efectivo, asistencia por inscripción con autor/fecha, fecha de referencia y centro de fichas, y versionado/vigencia mínima de UO, cargos y catálogos. El backfill de atenciones y entrevistas usa únicamente la cita vinculada; sin evidencia se conserva el desconocido. La asistencia se registra desde Supervisión en sesiones celebradas y respeta el permiso existente de gestión.
- Mapeo de origen: `RegistroAtencion` y `Entrevista` guardan `centro_id` más `atribucion_centro`; `Ficha` guarda `centro_id` y `fecha_referencia`; `PrestacionPersona` guarda `centro_prestador_id`; `InscripcionSesion` conserva asistencia, autor y fecha; UO, cargos y catálogos guardan versiones de modificaciones futuras y vigencia explícita donde aplica. No se reconstruyen centros sin cita acreditativa, asistencia previa, fechas de ficha anteriores ni versiones organizativas históricas ausentes.
- Las pruebas de aceptación acotadas pasan: siete ficheros, 78 tests y 466 aserciones; cinco ficheros adicionales, 26 tests y 56 aserciones; y la comprobación de ficha, asistencia, origen y versiones. Al añadir esas pruebas se corrigió el valor por defecto de atribución desconocida en los modelos de atención y entrevista; los dos ficheros afectados se relanzaron y pasan (10 tests, 20 aserciones). `UnidadOrganizativaTest` conserva un test marcado incompleto por una policy/servicio de adscripción que no forma parte de E1.
- Validaciones: `npm run build`, `php artisan ui:auditar` (sin infracciones), Pint `--test` de los ficheros afectados, PHPStan acotado y `git diff --check`. Para el wrapper de tests se retiró `DB_DATABASE=vida_agents`, heredado del entorno; el proyecto fijó PostgreSQL `vida_testing`. La consulta de `nightly-tests.yml` no fue posible: `gh` no identifica el host GitHub del remoto configurado.
- EA-E1 queda aceptado en el árbol local; EA-E2 no se ha iniciado. PD-2027-01-01-01 mantiene pendientes las actualizaciones de fuentes protegidas y manuales. Sin activación de perfiles ni destinos reales.

## 2027-01-01 — Especificación de exportación para analítica 1.0

- DS-2027-01-01-01: aprobada y publicada la especificación transversal, con catálogo y ocho diccionarios de datos. Exportaciones completas y por periodo, protección de microdatos, servicio común y conectores CSV/BigQuery; explotación analítica exclusivamente externa.
- Armonizados principios, decisiones técnicas, anonimización, API, mapa documental, reglas de captura de módulos y plan de implantación de Madrid. Trasladados F6-6, corrección territorial y exportación de encuestas al bloqueante de analítica 1.0; BACKLOG conserva los siete encargos pendientes.
- Instrucciones para Codex: `docs/instrucciones-cli/2027-01-01-exportacion-analitica.md`, E1–E7, ejecución secuencial con aceptación por etapa.
- Validación documental: contraste con master `4d02be59`, identidad del borrador aprobado, referencias de los nuevos documentos y consistencia del alcance. Sin cambios de código, tests de aplicación, migraciones ni activación de perfiles o destinos reales.

> Entradas de enero 2027. Para meses anteriores, ver `CHANGELOG-122026.md`.
