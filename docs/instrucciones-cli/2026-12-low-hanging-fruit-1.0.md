# VIDA 360 — Cierre de la 1.0: Low hanging fruit

**Fecha:** 26 de diciembre de 2026  
**Objetivo:** dejar cerradas las mejoras pequeñas y de alto impacto de cara a la versión 1.0 del 31 de enero de 2027.  
**Destino:** `docs/instrucciones-cli/2026-12-low-hanging-fruit-1.0.md`.  
**Revisión de referencia:** `master`, commit [`29e37e72`](https://github.com/FranciscoUrsua/vida-project/commit/29e37e725015bb56f501ee6b063bb1e678c55b1f), 25 dic 2026.  
**Estado:** aprobado por el responsable el 26 de diciembre de 2026. Solo las tareas de ejecución directa quedan dentro del encargo. Las condicionadas se detienen en su puerta de decisión; aprobar este documento no equivale a aprobar las alternativas aquí propuestas.

## 0. Cómo ejecutar el encargo

Leer `AGENTS.md` y `SESSION.md`; sincronizar de forma segura, comprobar la última nocturna y volver a contrastar el inventario con el `BACKLOG.md` y CHANGELOG vigentes. Aplicar los principios, decisiones técnicas, mapa documental y especificación de cada módulo; para UI, leer además el sistema de diseño y la instrucción de Bootstrap único.

La revisión a 26 dic es **estática**: se han leído el árbol completo de Git, fuentes seleccionadas de código, tests, DS, PD y CHANGELOG, pero no se ha ejecutado la aplicación ni accedido al estado de staging. Las búsquedas globales del conector de GitHub no han sido exhaustivas; en particular, no se puede certificar la ausencia de llamadores de código muerto solo con el índice remoto.

Proceder **uno a uno**, según la secuencia del §2:

1. Antes de cada tarea, buscar consumidores y tests con una búsqueda local en todo el repositorio (incluidos módulos, migraciones, factories, seeders, vistas y scripts de CI), comprobar si sigue pendiente y localizar la especificación vigente. Si se ha resuelto entre tanto, no reimplementar: retirar la entrada cerrada del BACKLOG con evidencia de código, test o commit.
2. Si el trabajo es pequeño, tiene requisitos determinados y respeta las fuentes vigentes, implementar la modificación mínima y comprobar el comportamiento. Si aflora una decisión no cubierta, registrar DS conforme a AGENTS §1.1, dejar esa tarea pendiente y continuar las independientes. No convertir una mejora pequeña en refactor general. No interrumpir por cada comando rutinario.
3. Por cada tarea significativa, efectuar las pruebas pertinentes, Pint y PHPStan acotados, sin aumentar la deuda; en UI, `npm run build` y `php artisan ui:auditar`. Las listas de tests de esta instrucción son orientativas y constituyen un máximo, no una obligación de crear nuevos ficheros: ampliar los existentes cuando sea suficiente. PostgreSQL `vida_testing`, custodia y demás rutas de prueba aisladas; máximo 15 ficheros por ejecución local, nunca suites simultáneas. Para suite completa o análisis global que comprometa el VPS, usar CI según AGENTS; si hay contradicción con el procedimiento, consultar antes de ejecutar.
4. Cerrar cada tarea por separado: actualizar BACKLOG, CHANGELOG de diciembre (o del mes efectivo), SESSION y revisar manuales/README y ayuda contextual según AGENTS §6.1. Codex **no modifica `docs/`, AGENTS ni CLAUDE**: PD concretas donde proceda. Los pendientes conservan su entrada y DS/PD. Commit convencional por tarea o paso lógico, staging selectivo de Git, push ordinario y comprobar CI/CD y Calidad; no esperar confirmación para cada publicación ordinaria autorizada. Mantener master utilizable.
5. No operar sobre la BD compartida, staging, producción o archivos operativos: ni seeders, cargas, restauraciones, claves, correo real ni mantenimiento. El despliegue automatizado habitual no autoriza intervenciones directas. No usar `migrate:fresh`.

El esfuerzo habitual de AGENTS es adecuado para las tareas pequeñas. Recomendar esfuerzo superior si se descubre riesgo de migración, seguridad, concurrencia o corrupción del histórico. No actualizar dependencias ni alterar permisos, roles, infraestructura o hooks por iniciativa propia. Los avisos de dependencias de terceros siguen el procedimiento de AGENTS §5.

## 1. Inventario contrastado de BACKLOG §1

### 1.1 Seguridad y privacidad

| Entrada | Estado al revisar master | Acción |
|---|---|---|
| Lista de informes de personas protegidas | **Hecho**: `InformeResource::getEloquentQuery()` utiliza `VisibilidadProtegidas::ocultasPara()`; existe `InformesProtegidasListaTest` (TF-AUT-18). | Cerrar entrada; sin reimplementar. |

### 1.2 Operación sin código

No es trabajo de desarrollo. Su estado real no se deduce de los seeders, del código ni de la copia histórica de la demo. Ver §3; verificar por separado con el responsable. No ejecutar operaciones de escritura.

### 1.3 Funcionalidad pequeña

| Entrada | Estado al revisar master | Acción |
|---|---|---|
| Ajuste pendiente al reprogramar/cancelar cita | Pendiente. `CitacionService` libera el hueco; `AjusteCuadranteService::aplicarDia()` trata cualquier cita asociada como intocable. | LHF-07, análisis previo del histórico y puerta de decisión. |
| Retirar `horario_centro_tipo_slot` | Pendiente. Persiste la migración original y `HorarioCentro::tiposSlot()`. | LHF-05, condicionada. |
| Retirar `horarios_centro.modo_agenda` | Pendiente. Persisten cast, PHPDoc, factory y datos de ejemplo. `modoAgenda()` obtiene el modo del tipo. | LHF-06, condicionada. |
| Comprobar DNI/NIE | Parcial. `DniNie` existe para profesionales; alta y nuevo documento de ciudadano solo validan longitud/tipo. El buscador general no distingue tipo de documento. | LHF-04. |
| Objetivos específicos sin generales | Pendiente. En `plan/objetivos.blade.php` la rama de catálogo vacío se dispara solo por ausencia de generales. | LHF-02. |
| Proteger al abrir PIA de VG | Pendiente de decisión funcional; protección manual vigente. | D-01. |
| Recursos prescritos desde el plan | Pendiente. `PlanPage` no los lista; `PrescripcionesHistoria` trabaja por ciudadano y prescripciones en curso. | LHF-03. |
| Encabezados de página | Pendiente de normalización y criterio visual. El plan carece de h1; el SCSS no fija uno propio. | D-02. |
| Entorno de demo, segunda versión | Parcialmente superado por la unificación de mundos del 22–25 dic. Sigue la asignación manual de Lucía en `DemoCiamGuionSeeder::luciaAsignadaAlCss()`. | LHF-09, diagnóstico acotado y decisión sobre datos. |

### 1.4 Calidad, tests y rendimiento

| Entrada | Estado al revisar master | Acción |
|---|---|---|
| Hallazgos del 9 y 10 dic | Hechos el 14 dic, según commits y CHANGELOG; la visibilidad de informes está contrastada. | Cerrar el trabajo ejecutado, preservar DS-2026-12-14-03 (confirmación de fecha). |
| Comentarios DS 8 y 9 dic | Hechos, salvo los dos flecos explícitos. | Cerrar la entrada matriz; LHF-01 y LHF-08 para flecos. |
| `RegistroAtencion::crearDesdeOrigen()` | Existe aún; DS-2026-12-09-05 y TF-AT-05. Falta certificar que no tiene consumidores actuales. | LHF-08. |
| Texto obsoleto del horario laboral | Pendiente: continúa en descripción de `ConfiguracionHorarioLaboralResource`. | LHF-01. |
| Variables automáticas de informes de escalas | Pendiente: `ResolverFuentesInforme` conserva tres códigos fijos y `SinLogicaEspecificaTest` su excepción. | D-03. |
| Correcciones del 11 al 14 dic | Consta la ejecución de tareas 1–14 en CHANGELOG. Mantener decisiones, exclusiones y comprobaciones operativas todavía abiertas. | Cerrar parte realizada; no declarar credenciales históricas rotadas ni reabrir auditoría. |
| Separar Madrid del núcleo | Trabajo principal hecho: CHANGELOG 14–15 dic cierra fases 1–4; §20 de decisiones técnicas, paquete Madrid y pruebas actuales; complementado por mundos 22–25 dic. | Cerrar entrada matriz donde esté realizada, conservar pendientes específicos ya identificados. No repetir separación. |
| Retirada de protección por quien la marcó | Hecho y contrastado con `CiudadanoPolicy::desmarcarProtegida()`. | Cerrar parte ejecutada; preservar DS-2026-12-17-01. |
| Correcciones del informe del 25 dic | Hechas (0f80bba2, 8f998f4b, e4f1b338; SESSION). | Cerrar entrada matriz; mantener purga y PD no resueltas. |
| Retención de control de mundos | Aprobada en DS-2026-12-25-01, no implementada. | LHF-10. |
| PHPStan completo en local | Persiste restricción de recursos y contradicción entre AGENTS §5 (análisis completo tras eliminar código con baseline) y el riesgo registrado. | LHF-11; propuesta documental, no ejecutar análisis global en VPS. |
| Symfony 8 | No hecho; `composer.lock` aún tiene componentes Symfony 7.4, no 8. | D-04: trabajo de dependencias separado. |
| Reducir baseline PHPStan | Parcial. Se han contado **335 reglas de exclusión** con **396 ocurrencias** a partir de los `.neon` actuales (174 ocurrencias de tests; 222 de código). El dato histórico de 432 no es el inventario actual. | LHF-12, pasada acotada. |
| Tests locales: max_locks_per_transaction / paratest | No verificable en repo el valor efectivo del servidor. AGENTS fija ejecución dirigida y no simultánea. | §3: operación, no modificar PostgreSQL. |
| Consultas Historia Social/plan | Parcial: `ConsultasExpedienteTest` sigue teniendo techos 60/90. Los recuentos 48/75 son históricos, no medidas de hoy. | LHF-13, medir antes de optimizar. |
| Clave muerta `configuracion.nombre_plan_asp` | Presunta obsolescencia, no confirmada globalmente (no aparece en el seeder de configuración consultado). | LHF-14, inventario primero. |
| Modelo heredado `App\Models\Apunte` | Existe; `AmbitoUoScope` conserva import y docblock, distinto de `Modules\Intervencion\Models\Apunte`. | LHF-15, verificar consumidores. |
| Contador de citas por reasignar | El antiguo sidebar se retiró; `SupervisionSidebarDataService` no lleva contador de citas. | D-05: solo si se quiere un contador visible; no recrear cálculo sin consumidor. |

Las referencias de cierre a grupos hechos no sustituyen la comprobación de regresiones ni convierten en hechos los subpendientes. No se repiten los encargos históricos completos.

## 2. Secuencia de ejecución para Codex

Tareas ordenadas para cerrar primero cambios pequeños con requisitos claros. Las condicionadas pueden saltarse sin bloquear las posteriores. LHF-11, 12 y 13 no deben prolongar indefinidamente el encargo.

### LHF-00 — Saneamiento del registro

Actualizar exclusivamente BACKLOG/CHANGELOG/SESSION con el resultado del contraste de §1. Retirar solo lo cerrado con evidencia; mantener las DS abiertas (14-03, 14-07, 14-08, 17-01, y las de la separación municipal que sigan pendientes), PD (especialmente PD-2026-12-10-03 y las de mundos) y subentradas reales. Mantener el aviso sobre rotación de credenciales históricas y los avisos de terceros donde corresponda. Si algún grupo está parcialmente resuelto, sustituir la narración histórica por los pendientes concretos y las referencias.

No reescribir decisiones ni documentación protegida. No ejecutar tests para un commit exclusivamente de registros, salvo comprobación puntual que se necesite para acreditar un cierre dudoso.

### LHF-01 — Corregir texto de horario laboral

Referencia: DS-2026-12-09-06. En `vida/app/Filament/Resources/ConfiguracionHorarioLaboralResource.php`, sustituir la descripción obsoleta por una que explique el comportamiento vigente de `HorarioLaboralService`, por ejemplo: «Este horario se utiliza para calcular los plazos expresados en horas laborales.» Mantener el aviso de las cuatro horas si sigue siendo correcto. No cambiar el cálculo ni el formulario.

Aceptación: no se menciona una Agenda futura; no cambia el plazo, configuración ni permisos. Comprobar el texto y la correspondencia con el servicio. No inventar un test funcional para una frase si no hay uno de pantalla pertinente.

### LHF-02 — Catálogo de objetivos específicos sin generales

Referencia: `docs/modulo-intervencion.md` (objetivos generales y específicos independientes). En `ObjetivosPlan` y su Blade, revisar el condicional y pintar separadamente las colecciones de objetivos generales y específicos elegibles. Mostrar catálogo vacío únicamente si ambas están vacías. Mantener el filtro por fichas del diagnóstico, tipo de plan, activos y no duplicados, el modo libre y las autorizaciones.

Criterios/tests (ampliar cobertura existente de TF-PFE-08 o la más próxima):
- Un tipo de plan sin generales, con específico elegible, muestra el específico y permite añadirlo una vez.
- Sin generales ni específicos elegibles se muestra el mensaje de vacío.
- Si existen ambos, se mantienen ambos grupos; no se ofrecen específicos de fichas no presentes o de otro tipo de plan.

No cambiar el modelo de objetivos ni su relación con las fichas. Compilar y auditar UI. Revisar impacto en manual de usuario.

### LHF-03 — Recursos prescritos en la propia página del plan

Referencia: `docs/modulo-intervencion.md`, apartado de recursos de Historia Social y reglas de acceso a planes. Mostrar un bloque de solo lectura de recursos **prescritos desde ese plan**, mediante `prescripciones.plan_intervencion_id`, con nombre de recurso y estado, aprovechando el resumen existente de `PrescripcionesHistoria`. No duplicar consultas/representación ni reutilizar sin más su consulta por ciudadano, que puede incluir prescripciones de otros planes. Mantener la banda de Historia Social y sus acciones tal como están. No añadir cancelación ni prescripción desde este nuevo bloque.

El alcance explícito del BACKLOG es mostrar lo prescrito y su estado: incluir los registros del plan conservados, conforme a las reglas de visibilidad e histórico vigentes. Si el conjunto de estados o la visualización de planes cerrados entra en contradicción con la especificación, consultar al responsable antes de introducir una regla distinta. Validar en cada petición el acceso al plan y las posibles restricciones de la prescripción; no ampliar acceso por conocer un id. Mostrar estado vacío sencillo, sin datos de otros planes o de personas protegidas no autorizadas.

Tests: `PlanPageTest`, `PrescripcionPlanTest` o cobertura específica pertinente: prescripciones del propio plan (sesión/actividad, plaza u otro tipo existente) con estados correctos; exclusión de otro plan de la misma persona; acceso no autorizado; refresco de una nueva prescripción sin recargar indebidamente toda la página; conservar conducta de `PrescripcionesHistoriaTest`. Revisar consultas y manual.

### LHF-04 — Validación reutilizable de DNI/NIE de ciudadanos

Referencia: `docs/modulo-ciudadania.md` (canonización de identificadores, histórico) y `Modules/Usuarios/Rules/DniNie`. La regla existente admite DNI o NIE y normaliza; **no distingue el tipo elegido**. Reutilizar la lógica de control en un lugar común apropiado sin introducir dependencias circulares ni duplicar el algoritmo.

Aplicar en alta y adición/edición de identificador explícitamente tipado como `nif` (DNI) o `nie`: ocho dígitos + letra o X/Y/Z + siete dígitos + letra, respectivamente; conservar los ceros y la forma canónica ya aprobada. Rechazar tipo incongruente y letra incorrecta con mensaje claro. Documento opcional ausente sigue permitido cuando lo permita la especificación. Pasaporte e identificadores de otros tipos no reciben esa validación. Inventariar las entradas manuales Livewire, Filament y servicios e integrar una regla compartida en la frontera pertinente. No ejecutar una migración de corrección de documentos existentes ni cambiar su hash o cifrado, ni romper cargas de datos históricos o importaciones.

**Puerta de decisión para las búsquedas sin tipo:** `BuscarCiudadanoPage` admite cualquier tipo por hash y otros buscadores deducen búsqueda de documento si hay cifras. No imponer la regla española a pasaportes, documentos históricos u otros identificadores. En búsquedas que ya seleccionan explícitamente DNI/NIE, aplicar la validación. Para buscadores genéricos, proponer al responsable mantener búsqueda exacta y ofrecer aviso no bloqueante si el término tiene aspecto de DNI/NIE pero letra inválida (sin revelar resultados protegidos). No implementar esa variante ni introducir selector nuevo sin decisión. La parte de alta/edición puede completarse de forma independiente.

Tests: DNI con control correcto/incorrecto y ceros iniciales, NIE X/Y/Z válido/inválido, separadores/case según canonización, tipo incongruente, campo vacío donde sea opcional, pasaporte exento. Reutilizar tests de alta, ficha y búsqueda por documento; proteger la búsqueda exacta histórica y el enmascaramiento de personas protegidas. Mantener la regla de profesionales y sus tests. Ajustar únicamente fixtures que pretendan ser entradas manuales válidas.

### LHF-05 — Quitar la tabla antigua `horario_centro_tipo_slot` (condicionada)

Rejilla única: `tipo_centro_tipo_slot` es la fuente de verdad (DS-2026-12-03-07/11, `docs/modulo-agenda.md`, tipo de centro). La tabla original y una relación del modelo siguen presentes. Inventariar lectores, escritores, relaciones inversas, factories y tests; retirar dependencias obsoletas sin sustituir el contrato de configuración por otro. Comprobar que los tipos efectivos y la generación/ajustes salen del tipo de centro. Revisar caminos de instalación y actualización.

**Antes de publicar una migración que elimine datos**, confirmar con el responsable que el despliegue vigente en staging ya lleva tiempo sin utilizarla, que la migración de datos al tipo está consolidada y que existe un punto recuperable según el procedimiento de despliegue. El análisis local no acredita eso. Si se confirma, crear migración nueva, con reversión estructural razonable y nota expresa de que no recupera los datos retirados; no editar migraciones publicadas. Eliminar relación y consumidores muertos; si un consumidor real necesita los datos, parar esa parte. No lanzar migraciones manuales de staging.

Validar instalación/migración sobre aislamiento de pruebas; funcionalidad del horario, generación del cuadrante y ajuste a partir del tipo. No añadir un test por cada línea eliminada.

### LHF-06 — Quitar `horarios_centro.modo_agenda` (condicionada)

Referencia: P1 del cierre 1.0, `docs/modulo-tipo-centro.md`, `docs/modulo-agenda.md`. La decisión ya es que manda `tipos_centro.modo_agenda` mediante configuración efectiva. Revisar todos los usos del campo antiguo, cast, PHPDoc, estados de `HorarioCentroFactory` (básico/avanzado), `AgendaSeeder`, formularios y tests. Conservar modos y enum utilizados en el tipo de centro; adaptar fixtures para expresar el modo en el tipo real. No alterar otros campos ni el comportamiento de citas.

Misma puerta de seguridad de migración que LHF-05; autorización de retirada, comprobación de ausencia de lecturas/escrituras y de datos transferidos. Migración nueva e independiente, sin ejecución manual en staging. Tests: horarios y tipos básico/estándar/avanzado, varias vigencias del horario con el mismo modo del tipo, cambio del modo del tipo, rutas pertinentes. Verificar instalación y actualización en test.

### LHF-07 — Reaplicar ajustes de cuadrante tras liberar citas

Referencia: `docs/modulo-agenda.md`, ajustes de supervisión desde mañana; `docs/modulo-citas.md`, histórico inmutable y eventos. El encargo pretende que al cancelar/reprogramar la última cita que impedía un ajuste futuro aprobado, se aplique a ese día y profesional sin intervención adicional.

**Hallazgo crítico:** `AjusteCuadranteService::aplicarDia()` evita borrar un slot con cualquier cita asociada; `Slot::cita()` utiliza `slot_id`. La migración original de citas define FK con borrado en cascada. `Cita::cancelar()` y `CitacionService::reprogramar()` liberan el estado del hueco pero conservan el vínculo histórico. No basta con invocar `aplicarCuadrante()` ni eliminar la guarda: podría borrarse la cita histórica o afectar otros huecos.

Primero reproducir en `AjustesCuadranteTest` o `CitacionTest`, comprobar esquema efectivo y flujos de liberar huecos, claves foráneas, regeneración y preservación de citas/eventos. Buscar una solución acotada que reaplique el ajuste solo a los intervalos liberados, preservando todos los registros históricos, transacciones y bloqueos concurrentes, sin tocar citas confirmadas restantes, ampliación de permisos ni modificación del pasado. Si requiere separar el slot histórico del operativo, modificar relaciones/esquema o cambiar qué se considera futuro (incluido el mismo día), **presentar diseño y alternativas como DS antes de implementar**. No aprobar ninguna de esas decisiones aquí. Si no hay solución pequeña, aplazar esta tarea, no forzarla.

Aceptación posterior: cancelación y reprogramación a otro hueco liberan solo lo correspondiente; ajuste entra en vigor cuando desaparece el último conflicto; si persiste otro, no se aplica; preservar citas y eventos iniciales, destino de la reprogramación, historial, ausencia de solapes y pasado; repetición idempotente y rollback seguro. No modificar la política de citas retroactivas. Revisar PD de especificación/manual.

### LHF-08 — Retirar `RegistroAtencion::crearDesdeOrigen()` si es código muerto

DS-2026-12-09-05. Confirmar con búsqueda global (llamadas directas y dinámicas, módulos, rutas, jobs, seeders, documentación de contratos y tests) que el método no tiene consumidores reales. Existe el test TF-AT-05 en `RegistroAtencionTest`; el test de un método sin consumidor no justifica mantener la API interna.

Si se confirma, retirar el método y **solo** el test que lo cubre y los imports/deuda de PHPStan sobrantes. No borrar columnas de origen, relaciones ni otras vías de registro de Atención; no alterar la regla de que una atención no abre HS automáticamente. Correr `RegistroAtencionTest` restante y las pruebas directas de la creación vigente. Si hay un consumidor real, no eliminar: documentarlo y cerrar/reformular la entrada.

### LHF-09 — Demo geográfica tras la unificación de mundos (diagnóstico y preparación)

Consultar `docs/mundos.md`, `docs/decisiones-tecnicas.md` §20 y las decisiones del 22–25 dic, además de `docs/modulo-asignacion.md`. La parte de base + municipio + mundo y el motor común ya se han hecho. No repetir el trabajo ni resucitar seeders históricos.

Determinar qué falta para asignar centro por domicilio a las personas ficticias del mundo, particularmente Lucía: el paquete incluye territorios e importador del callejero, pero no acredita ámbitos efectivos de los centros; el constructor genera domicilios y `DemoCiamGuionSeeder` asigna a Lucía manualmente al CSS. Identificar con pruebas aisladas la cadena callejero/geocodificación, sección/barrio/distrito, `ResolucionCentroService`, `AsignacionCentroService` y ámbitos exigidos. Verificar si basta preparar configuración administrativa previa, igual que con agenda/encuestas; no inventar límites geográficos ni meter constantes de Madrid en núcleo.

Entregar propuesta concreta: ámbito necesario, fuente validada de datos de Madrid, preparación/validación del mundo, qué parte es municipal y cuál del escenario, cómo se asegura idempotencia y qué sucede si no hay cobertura o hay ambigüedad. Mantener el guion existente y las asignaciones modificadas por profesionales; no reasignar a nadie en una recarga. Pasar `DemoCiamTest` y pruebas dirigidas de mundos y asignación si se llega a implementar tras aprobación. No sustituir la asignación manual hasta aprobar datos y comportamiento. No tocar staging. Si se necesita más que una configuración, elevar como encargo separado.

### LHF-10 — Retención del control de mundos

DS-2026-12-25-01: conservar resultados completados/fallidos 90 días, solicitudes completadas/fallidas 30 días. No purgar las pendientes, en curso ni puntos de recuperación. La tarea queda ahora dentro del encargo. No modificar instantáneas ni sus datos.

Investigar `RegistroOperaciones`, `SolicitudesMundos`, `DestinoMundos`, `ExclusionOperaciones` y `GestorInstantaneas`. Implementar una tarea de mantenimiento **explícita** y separada (por ejemplo un comando Artisan con previsualización y una opción explícita para aplicar), con límites de ruta/identidad y negativa en producción conforme a mundos. No habilitar su ejecución automática en staging o en el planificador sin decisión adicional sobre programación. Usar estados permitidos explícitos y fecha de finalización verificable, no solo fecha de inicio. Las solicitudes tienen `fin`; los resultados históricos solo guardan `fecha` de inicio: introducir fecha de finalización para los nuevos terminales, y conservar los antiguos cuando no pueda acreditarse de forma conservadora su antigüedad terminal; no inferir por una fecha dudosa. Si se necesita una política específica para esos registros, registrar DS.

Conservar estados `interrumpida`, `preparando`, `restaurando`, de recuperación incierta y desconocidos; nunca borrar resultado vinculado a operación activa o con recuperación pendiente de verificar, ni alterar el marcador/barrera de recuperación. Reutilizar los mecanismos de exclusión/atomicidad existentes para no interferir con procesador, creación ni restauración; no seguir enlaces, borrar otros archivos o carpetas ni atravesar raíz configurada. Ante JSON inválido, registro desconocido o ruta incierta, conservar e informar sin exponer secretos. Resultado de ejecución: recuentos de elegibles, conservados y fallos; idempotencia.

Tests en directorios temporales aislados y configuración de test: límites de 30/90 días con reloj fijado y fecha terminal; conservar recientes y no terminales aunque sean muy antiguos; registros malformados y ruta ajena intactos; negativo en producción; no interferencia con operación activa/recuperación y no tocar puntos ni ficheros ajenos; segunda ejecución no repite borrados. Reutilizar `InstantaneaTest`, `MundosDelPaqueteTest` y `DemoEnProduccionTest` o una cobertura unitaria dirigida. Actualizar README si procede y PD de mundos/manual operativo; no lanzar el comando contra archivos operativos.

### LHF-11 — PHPStan global y límites del VPS

No repetir experimentos que saturan el servidor. AGENTS §5 dispone análisis local por módulo y global tras retirar código que afecte al baseline; la entrada de BACKLOG registra que el global con 2 GB llena swap en este VPS. Proponer PD concreta para **AGENTS** (fuente vigente para Codex, no solo CLAUDE): análisis dirigido en local, análisis global y trinquete de baseline en CI, y procedimiento seguro tras retirar una entrada. Coordinar con PD-2026-12-01-01 si sigue abierta; no modificar hooks, configuración del sistema ni fuentes protegidas. Si un análisis global fuese necesario antes de publicar, usar un entorno aislado adecuado o consultar al responsable, sin cambiar la validación exigida.

### LHF-12 — Baseline PHPStan: una pasada pequeña

Actualizar inventario de los `.neon` por módulo, distinguiendo número de entradas y suma de `count`. Atacar solo errores mecánicos, claros y localizados (tipos de colecciones, PHPDoc de relaciones, firmas o factories cuando el tipo sea inequívoco). Priorizar retirar las entradas causadas por cambios de este propio encargo. El análisis no autoriza eliminar guardas nulas de dominio o de seguridad, falsear tipos, añadir ignores, bajar nivel, deshabilitar trinquete ni rebajar nivel de tests.

Hacer una única pasada acotada sobre un conjunto reducido de ficheros directamente relacionados o una familia sencilla; no fijar cuota artificial ni transformar esta tarea en limpieza general. Informar antes/después, ficheros/errores realmente resueltos y dejar el resto en BACKLOG. PHPStan acotado local + calidad global CI (según puerta LHF-11); si no es claramente seguro, dejar pendiente.

### LHF-13 — Rendimiento de Historia Social y plan

Primero medir la situación actual mediante `ConsultasExpedienteTest` y `VIDA_INFORME_CONSULTAS=1`, en la misma prueba y entorno; no asumir que aún son 48/75 consultas. Si aparecen duplicados claros sin efecto funcional, optimizar reutilizando datos ya cargados y colaboradores existentes. No introducir caché persistente ni de autorizaciones; la posible memorización exclusivamente por petición deberá respetar usuario actuante, centro, cambios de adscripción, protección, aprobaciones y cambios de estado dentro de la petición. Si implica rediseño de ámbito/seguridad o riesgo de datos obsoletos en Livewire/workers, parar y proponer diseño por separado.

Criterio: comparación real antes/después y mantenimiento de techos 60/90 (no elevarlos para aprobar); repetir prueba y negativos de visibilidad/ámbito pertinentes si se cambia la ruta de autorización. Si no hay ganancia clara, cerrar la exploración sin cambio y registrar evidencia; no optimizar por optimizar.

### LHF-14 — Clave `configuracion.nombre_plan_asp`

Localizar la clave y posibles accesos dinámicos (configuración, formularios, seeders, migraciones, catálogos, importaciones y contratos). Confirmar que «Mis casos» y demás pantallas toman el nombre del tipo de plan. Si ya no existe ni tiene consumidores, cerrar. Si persiste en la inicialización, retirar solo la definición obsoleta; no borrar registros de instalaciones existentes ni otras claves sin confirmar que la clave no tiene uso administrativo vigente, y sin autorización de migración/retirada de datos. Proponer la limpieza de datos si es necesaria. Si aparece uso vivo, no eliminar.

### LHF-15 — Modelo heredado `App\Models\Apunte`

Distinguirlo del modelo vigente `Modules\Intervencion\Models\Apunte`. Verificar FQCN/imports, relaciones, factories, scopes, políticas, serializaciones, auditoría y posibles referencias almacenadas (morph maps, tipos de modelos, trabajos serializados). Si no hay consumidores ni contrato vigente, retirar modelo heredado y referencias muertas del scope (el import y los comentarios no prueban uso funcional). No modificar la lógica de filtrado ni retirar el modelo de Intervención ni datos. PHPStan y pruebas de acceso, ámbito, apuntes, protección y auditoría directamente pertinentes. Si hay referencias persistentes requeridas, parar y plantear migración por separado.

## 3. Lista de comprobación operativa — responsabilidad del administrador

No autoriza a Codex a efectuar operaciones de datos o de servidor. Puede localizar referencias y, si cuenta con acceso local legítimo y es necesario, efectuar diagnóstico estrictamente de lectura, sin extraer secretos ni datos identificativos. Si no se puede verificar, entregar al administrador el pendiente con la comprobación concreta; no marcar resuelto por suposición. Las cifras, IDs y cuentas que aparecen en la entrada original corresponden a noviembre/diciembre y pueden no seguir vigentes tras la demo.

| Pendiente de BACKLOG §1.2 / §1.4 | Comprobación o acción del responsable |
|---|---|
| Ámbitos territoriales de staging | Confirmar configuración actual de CSS Arganzuela y Entrevías (o los centros reales del escenario) y cobertura. Revisar cuántas personas normalizadas carecen de asignación, sin dar por vigentes las 74. Preparar ámbito con datos validados; reevaluar bajo autorización expresa. Relacionado con LHF-09. |
| Casos de abogada del CIAM | Comprobar si siguen existiendo los casos pendientes de reparto (HS 941–944 en el momento del registro). Resolver desde Supervisión si procede; profesional de encargo por flujo normal. No reasignar automáticamente. |
| Correo de staging | Comprobar si hay SMTP de pruebas y activación; no leer/mostrar valores secretos. Responsable configura y realiza `comunicaciones:probar correo` a dirección de prueba autorizada, evitando destinatarios reales. Comprobar recuperación y aviso. |
| DNI de profesionales de staging | Comprobar número actual sin DNI; completar solo datos de prueba autorizados mediante UI. No asumir 18 ni inventar identificadores reales. |
| Clave de documentos en fichero | Comprobar por el procedimiento del runbook que existe, permisos y lectura efectiva por servicio sin mostrar contenido. Crearla/configurarla solo el administrador; no regenerar una clave en uso. |
| Guion/resultados de staging | Ambos paths citados en BACKLOG no aparecen en el árbol de master. Localizar originales, revisar datos y publicar solo si proceden, a través del responsable/ChatGPT; no crear retrospectivamente resultados. PD-2026-12-10-03 propone añadir el apartado de Padrón a ese mismo guion ausente: conservarla y coordinar su resolución. |
| Segundo adm_sistema | Confirmar cobertura operativa y aprobar designación real; probar flujo de asignaciones. No crear cuenta ni elevar roles por oficio. |
| Pantalla en negro del 10 dic | Consultar log Laravel/nginx si sigue disponible en ventana registrada. Si coincide con despliegue y se acredita causa/solución, cerrar; si no, registrar incidencia específica o «sin evidencia» (no reabrir por suposición). |
| Prestación DER-PIA | Comprobar catálogo efectivo: código histórico no equivale a existencia ni falta de prestación apropiada. Paquete Madrid y catálogo CIAM contienen prestaciones, pero no acreditan el caso de prueba. Configurar una prestación de derivación apropiada por procedimiento normal solo si falta y responsable aprueba. |
| `max_locks_per_transaction` / paratest | Comprobar configuración efectiva solo si persiste fallo de locks en pruebas. Usar las ejecuciones acotadas vigentes; no cambiar PostgreSQL, reiniciar servicios ni paralelizar en la BD compartida. Elevar propuesta de infraestructura solo si hay evidencia. |

## 4. Decisiones de producto o arquitectura que no se delegan a Codex

Estas entradas están explícitamente fuera de implementación hasta respuesta. Las siguientes son **recomendaciones**, no decisiones aprobadas.

| Id | Tema | Recomendación para el responsable |
|---|---|---|
| D-01 | Protección al abrir un PIA de VG | No hardcodear CIAM ni identificar automáticamente el tipo de persona. Si se quiere automatizar, una capacidad configurable por tipo de plan, desactivada por defecto, con acto profesional explícito e informado al abrir el plan y reutilización del mecanismo de protección, su trazabilidad y autorización. Acordar qué ocurre si está ya marcada, cuándo y quién marca, si la creación debe fallar cuando no pueda proteger y cómo se retira. No desmarcar al cerrar automáticamente. Es una decisión sensible de seguridad. |
| D-02 | Encabezados | Aprobar tamaño único para títulos principales de la superficie operativa, proponiendo 1,5 rem (equivalente a `fs-4` de la ficha), un `h1` semántico por página y jerarquía correcta. Aplicar mediante token/estilo común y revisar historia/plan, sin ampliar a portada, PDF o Filament. Confirmar qué texto constituye el h1 de historia y plan, antes de tocarlo. Después inventariar todas las pantallas, corregir y verificar UI; PD del design system. |
| D-03 | Escalas de los informes | Proponer configuración asociada a la plantilla de informe (qué escalas, campos/tags y etiquetas se incluyen), preferible a depender implícitamente del tipo de plan porque también hay informes de Historia Social. Diseñar compatibilidad de plantillas existentes con `score_barthel`, `score_pfeiffer`, `score_lawton` y fuentes actuales, históricos, falta de pase y restricciones de encargo; no romper generación al desplegar. No retirar la excepción de arquitectura hasta eliminar la lógica fija realmente. Requiere especificación propia y pruebas de resolución antiguas y nuevas. |
| D-04 | Symfony 8 | No mezclar actualización mayor con los flecos de 1.0. Decidir encargo aislado, con compatibilidad de PHP/Laravel/Filament, análisis de lockfile y suite nocturna. Los avisos conocidos OpenSpout y eloquent-power-joins son independientes; no afirmar que subir Symfony los resuelve. Priorizar su evaluación de seguridad según el plan de 1.0. |
| D-05 | Contador de citas por reasignar | No recuperar cómputo sin interfaz que lo consuma. Si se necesita indicador visible en Supervisión, definir qué citas cuenta (pendientes por ausencia, ámbito, fechas), ubicación y reglas de refresco; después integrar en `SupervisionSidebarDataService`. |

Además hacer llegar al responsable las puertas LHF-04 (búsqueda sin tipo), LHF-05/06 (retiradas de esquema), LHF-07 (histórico de citas), LHF-09 (datos territoriales) y LHF-10 (programación automática si se desea y tratamiento de terminales históricos sin fecha fiable), cuando se disponga del diagnóstico. Las DS antiguas abiertas deben conservarse y consultarse, no darse por aprobadas: 14-03, 14-07, 14-08 y 17-01, así como las restantes que realmente sobrevivan en el registro vigente.

## 5. Cierre del encargo

Entregar un resumen breve por LHF: **hecho / ya estaba / parcial / pendiente de DS / descartado con evidencia**, commit, criterios comprobados, tests realmente ejecutados y estado de CI. Indicar el conjunto residual de BACKLOG §1 dividido en operaciones, decisiones y trabajo que no es en realidad pequeño. No borrar registros aún abiertos por alcanzar una fecha objetivo; ningún pendiente debe desaparecer sin decisión o evidencia.

La meta no es tachar todas las líneas a la fuerza sino llegar a la 1.0 con comportamiento previsible, datos conservados y sin deuda añadida.
