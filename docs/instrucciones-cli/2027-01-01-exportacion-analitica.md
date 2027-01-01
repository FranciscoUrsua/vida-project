# Exportación para analítica — encargos de implementación VIDA360 1.0

**Fecha:** 1 de enero de 2027  
**Destinatario:** Codex CLI.  
**Decisión aprobada:** DS-2027-01-01-01 (D1–D32 y concreciones de contrato).  
**Base examinada:** master `4d02be596be66bfcb7ef790823fba1b2acfeef32`, anterior a la publicación de esta especificación. Sincronizar y comprobar HEAD al iniciar cada etapa.  
**Especificaciones normativas:** [Exportación para analítica](../exportacion-analitica.md) (RN-EA-01 a 21), [contratos](../datos-analiticos/README.md), documentos de módulos referenciados, [API](../api.md), [anonimización](../anonimizacion.md), [decisiones técnicas](../decisiones-tecnicas.md) §§7 y 19.2 y [usuarios y permisos](../modulo-usuarios-permisos.md).

**Objetivo:** construir una capacidad transversal de entrega de conjuntos de datos de calidad, fiables y seguros. CSV y BigQuery son destinos del mismo resultado lógico. La explotación analítica corresponde a herramientas externas. No se construye un módulo de BI, una réplica de la BD, SQL ad hoc, CDC, facetas API adicionales ni exportación de valoraciones/escalas, investigación o datos abiertos.

## 0. Protocolo común

### Alcance de cada ejecución

Este documento contiene siete encargos secuenciales. Al recibir «E1» (o el identificador de otra etapa), ejecutar **solo esa etapa**, no las posteriores. E1–E7 constituyen el plan completo, no una orden de implementar todo en un único contexto. Comprobar la salida de la etapa previa antes de pasar a la siguiente; si hay partes independientes, cerrar por unidades lógicas. La especificación manda; no convertir este documento histórico en una fuente normativa paralela.

1. Leer AGENTS íntegro, SESSION, BACKLOG §2, DS/PD aplicables y última nocturna según AGENTS; si es inaccesible, indicar limitación. Leer los contratos de la etapa y su origen. Contrastar modelos, servicios, policies, migraciones, factories, tests y UI existentes antes de crear código; preferir reutilizar y simplificar. Los caminos citados son puntos de partida, no imposición de clases nuevas.
2. Trabajar desde `vida/`, confirmar base y recursos **aislados** de tests (PostgreSQL vida_testing, disco privado, colas, credenciales y destino ficticio). No ejecutar migraciones, seeders, cargas de mundos, resets, restauraciones ni operaciones de datos reales directamente en staging/producción ni en BD compartida. No `migrate:fresh`; solo migraciones compatibles mediante el despliegue CI ordinario cuando corresponda. Si una migración requiere intervención destructiva o backfill sin garantías, detener esa parte y consultar. No tocar infraestructura/credenciales reales ni exportar datos de pruebas a destino corporativo.
3. No modificar `docs/`, AGENTS ni CLAUDE, ni siquiera para reflejar cómo se terminó implementando. Para discrepancias de requisitos, pedir decisión DS y registrar propuesta PD textual conforme a AGENTS §1.1; no elegir por cuenta propia y no tapar el problema con un dato inventado. Registrar impactos en manuales y runbook como PD. No conceder permisos ni habilitar perfiles reales por defecto. Los permisos atómicos aprobados en RN-EA-11 son capacidades, no asignaciones a roles estándar.
4. Mantener el código y los tests en español según AGENTS. No crear un framework de exportación, motor universal de joins/riesgo, DSL o jerarquías de abstracciones genéricas; contratos explícitos, proveedores por dominio y mínimo contrato de conector. No leer toda la base indiscriminadamente, ni depender de Auth ambiental ni de scopes que se desactivan sin usuario. Política de perfil y autorización antes de cualquier entrega, incluso cuando hay un conector simulado.
5. Tests antes o junto con código. `composer test-acotado -- <ficheros> [--filter=…]` (máximo 15 ficheros, sin ejecución paralela ni suite completa local), Pint, PHPStan acotado y CI de calidad conforme a AGENTS. Los casos críticos deben fallar al quitar su guarda; no rebajar assertions, baseline ni controles. Para UI ejecutar build y `php artisan ui:auditar`; consultar design system README y SKILL. Pruebas deterministas sin red ni credenciales productivas. No dar por ejecutado un test inaccesible.
6. Commits por unidad lógica y push ordinario autorizado por AGENTS §1.2; sincronizar sin operaciones destructivas, preservar cambios ajenos, no integrar CI rojo atribuible a la tarea. Usar PR cuando convenga validar antes de despliegue. No desplegar manualmente. Registrar DS/PD y validaciones en CHANGELOG del mes, estado y siguiente paso en SESSION, marcar solo el EA-E correspondiente en BACKLOG cuando esté aceptado. Informar tests, fallos externos, limitaciones, cambios de esquema, pendientes y riesgos. Auditar que ninguna fuente protegida haya quedado editada.

## E1 — Calidad de origen (EA-E1)

**Resultado:** VIDA captura hechos fiables para sus usos ordinarios y para exportación, sin exportar nada aún. Leer [convenciones §Cambios de captura](../datos-analiticos/README.md#cambios-de-captura-operacional-acordados-e1) y diccionarios de atención, fichas, prestaciones, actividades, dimensiones. Priorizar tareas separadas por módulo, migraciones aditivas y compatibles; evitar refactorizaciones incidentales.

### E1.1 Centro real de atención y entrevista

- Revisar `Modules/Atencion/app/Models/RegistroAtencion.php`, `RegistroAtencionService`, `RegistroAtencionPolicy`, llamadas de creación manual, citas e inscripciones, y `Modules/Intervencion/app/Models/Entrevista.php`, `EntrevistaService`, `HerramientaEntrevista`. Inventariar todas las escrituras antes de modificar. Capturar centro validado del acto, con contexto de cita atendida/encargo/centro seleccionado (no confundir cita generada). Reutilizar selector/validación existente, preservar accesos y el modo sin Historia Social. Validar asociación servidor, no confiar en ID de formulario.
- Legado: backfill solo si la relación histórica acredita inequívocamente centro; si no, centro desconocido y limitación. No imputar desde adscripción vigente, centro de Historia Social, ni un valor ficticio «sin centro». No alterar hechos por conveniencia de informes.
- Tests: manual con y sin cita, cita generada distinta, cambio de centro y profesional después, acto sin Historia Social, inscripción que genera atención sin asistencia, encargo fuera de centro habitual; centro manipulado/ajeno rechazado, registro histórico ambiguo sigue nulo. Revisar `RegistroAtencionTest`, `EntrevistaTest`.

### E1.2 Prestación efectiva

- Revisar `SolicitudPrestacion`, `PrestacionPersona`, `PrestacionPersonaService`, `SolicitudPrestacionService`, `ResolucionService` y eventos. Capturar centro prestador cuando exista evidencia, diferenciado del tramitador/solicitud. Mantener origen, fechas y estados; sin centro atribuible no inventarlo. Backfill conservador a partir de evidencia inmutable y relaciones inequívocas. Preservar flujos de concesión, prestación directa, prescripción e inscripción; no modificar gestor externo.
- Tests de centro tramitador ≠ prestador, prestación directa sin solicitud, resolución parcial, origen inscripción, cambio posterior de adscripción, ausencia legítima o legado. `PrestacionPersonaTest` y tests de solicitudes relevantes.

### E1.3 Asistencia efectiva F6-6

- `InscripcionSesion`, `InscripcionSesionPolicy::gestionarActividad`, `CicloVidaActividadService` y pantallas existentes de gestión. Capturar asistió/no asistió/desconocida por inscripción, autor/fecha e historial de correcciones, bajo permiso de gestión existente. No introducir asistentes espontáneos ni un módulo separado de control de presencia. No imputar asistencia al marcar celebrada/inscripción, ni no asistencia por baja previa. Baja posterior conserva asistencia acreditada. Cancelada no aplicable; no permitir grabación incompatible y tratar corrección auditada conforme al contrato. Legado desconocido.
- UI reutiliza la sesión y sus inscritos; estados claros y accesibles, sin nuevas entradas de menú ni navegación duplicada. Tests: no gestión de otro centro ni sesión cancelada; celebración sin asistencia; baja previa y posterior; baja y reinscripción (una activa), corrección auditada, concurrencia relevante; `CicloVidaActividadTest` y prueba de interfaz/policy. No producir ni borrar registros operacionales por el mero marcado si no lo exige la especificación.

### E1.4 Fichas y referencia

- `FichaPersonaService`, `RegistrarFichaPersonaPage`, `VerFichaPersonaPage`, `Ficha`, `TipoFicha`, catálogos y snapshot. Para fichas de persona, centro validado cuando proceda y fecha de referencia distinta de registro si se conoce. No cambiar orden de vigentePara ni lógica de corrección/creación. Opciones exportables con código estable separado de etiqueta o catálogo; sin conversiones de fichas cifradas por SQL ni equivalencias por texto sin evidencia. No tocar tipos valoración. Revisar opciones existentes antes de decidir una representación; si equivalencia/compatibilidad no está definida, DS en lugar de migración especulativa.
- Tests: fecha referencia diferente, origen sin centro, corrección mantiene ficha y snapshot, nueva ficha con identidad distinta, renombrar etiqueta no cambia significado de código, nulo/no respuesta, campos restringidos, cifrado, permisos. Reutilizar `tests/Feature/FichaPersona/`.

### E1.5 Histórico mínimo

- Contrastar Centro, UnidadOrganizativa, Profesional, Cargo/Perfil, CatalogoSistema y `Versionable`, incluyendo vías de edición desde Filament y cargas municipales. Conservar cambios futuros y vigencia real necesaria para las dimensiones del contrato; reutilizar fuentes versionadas existentes. No versionar indiscriminadamente toda la base; no aplicar hoy cambios de fecha retrospectivos sin evidencia. El desconocido histórico debe ser representable.
- Tests de cambio de UO de centro, perfil/cargo y catálogo versionado: hecho anterior conserva atribución fiable; legado sin versión explícita no recibe la del presente. Verificar no se rompe importación idempotente municipal.

**Cierre E1:** artefactos de origen y UI de asistencia probados; cada productor puede distinguir evidencia de desconocido; sin exportación ni activación de destinos. Reportar mapeo origen→campo y límites históricos. Si quedan ambigüedades DS o captura esencial no implementada, no marcar cierre.

## E2 — Núcleo transversal y protección (EA-E2)

**Resultado:** servicio independiente del destino, sin publicar microdatos reales; catálogo, controles y pipeline probados con proveedores/fuentes ficticios en CI. RN-EA-02–14, 18–21. Reutilizar `app/Services/Api/AnonimizadorService.php`, `ValidadorKAnonimato`, `app/Models/Api/PerfilAnonimizacion*`, seeders/factories y tests de anonimización; `AmbitoUoScope`, servicios de ámbito y `AuditService`. No duplicar capa de autorización ni crear perfiles paralelos que ignoren los existentes.

- Catálogo declarativo versionado, tipos y claves lógicas, grano/fechas/dependencias, campos clasificados, esquema máximo vs efectivo. Registro de proveedores por dominio; contratos privados de lectura de proyección mínima y resultado validado común. Definir solo interfaces necesarias para el corte vertical. Los consumidores no ven nombres de tablas/modelos ni consultas libres.
- Perfiles de exportación separados del técnico: versiones inmutables de toda autorización, ámbitos y reglas, destinos, retención, caducidad; flujo borrador/pendiente/activo/suspendido/sustituido. Otorgamiento explícito de capacidades RN-EA-11, actor de servicio verificable, separación configuración/autorización y revalidación a solicitud, inicio, publicación, descarga/reintento. No alterar los roles estándar ni las normas de consulta/revelación operacional.
- Lista positiva y fail closed: técnica, campo, perfil y clave ausentes/invalidos, denegación sin materializar datos. HMAC RN-EA-07 con identidad canónica, dominios separados, longitud ≥128 bits, nulo sin token y rotación/reconciliación; no aliases crudos de 32 bits ni búsqueda inversa vía exportación. Obtener geografía real según jerarquía fiable, quitar `distrito_proxy`, no vía exacta ni coordenadas. Conservar usos operacionales y corregir tests relacionados; no reutilizar la regla de paso de datos no declarados.
- Evaluar combinaciones explícitas y población de perfil, contar personas distintas, generalizar por cohortes, no marcar protegidos con un escalón singular. Respetar máximos/precisiones temporales/periodos completos, y cruces autorizados/repeticiones. Si no puede evaluar un perfil conforme al contrato, impedir su activación/entrega. No inventar K universal, no certificar anonimato ni extender técnicas a otros usos.
- Solicitud, ejecución y estados: resolver dependencias sin ampliar autorización; contexto explícito en cola (IDs solo), corte consistente, cancelación, idempotencia, exclusión de entregas incompatibles y orden antigüedad. Aislar preparación, transformación, validación y entrega; ningún conector antes de validar. Resultado y temporales privados protegidos/caducidad/purga; huellas y manifiesto seguros, auditoría mínima sin microdatos ni valores suprimidos. Reintento limitado y reconciliación; sin comunicación que contenga adjuntos o valores.
- Evitar cargar poblaciones arbitrarias en memoria; comprobar límites, cursado por lotes y coherencia transaccional de lectura. No mantener transacción de origen durante transporte.

**Tests E2:** matriz de ámbito cruzado y recurso ajeno, job sin Auth, actor de servicio denegado, configurador no autoautoriza ampliación, perfil suspendido entre etapas y descarga; alias misma persona/distinto hecho y dominio, nulo/claves/colisión; técnica y campo desconocidos, texto o ID prohibido; territorio real y nulo fiable/no prefijo; diez hechos de una sola persona no alcanzan K, protección reforzada, ventanas no alineadas, perfiles imposibles, diferencias y dependencias; error bloquea unidad completa, vacío válido, TTL, revocación, trabajo concurrente, retorno de conector ficticio sin datos crudos. Revisar tests `vida/tests/Feature/Anonimizacion/`, auditoría y autorización relevantes.

**Cierre E2:** contratos y capacidades mínimas, ejecución y transformación aisladas verificadas; no perfiles reales ni transporte externo. Señalar qué combinaciones de riesgo implementadas admite la 1.0 y bloquear explícitamente las no soportadas, sin declarar anonimato.

## E3 — Corte vertical organización + citas + CSV (EA-E3)

Leer contratos [dimensiones](../datos-analiticos/dimensiones.md), [citas](../datos-analiticos/citas.md) y RN-EA-01–04, 13–21, §8.1. Implementar los proveedores necesarios para estos conjuntos, usando las fuentes verificadas en E1. Ámbito y fechas de hecho según contrato, no updated_at; solicitudes, citas y eventos diferentes. Incluir dependencias autorizadas, preservar código y dimensión versionada, exactitud de claves y referencias, fuentes desconocidas. Si un campo solo se autoriza en variante generalizada, no incluir el crudo ni permitir inferirlo mediante metadatos.

- CSV interoperable ZIP con manifiesto.json, esquema.json y ficheros por conjunto (cabecera incluso vacío); UTF-8 sin BOM, CRLF, coma/comillas, ISO/decimal/bool conforme a §8.1. Codificación de nulidad y escape reversible de texto potencialmente fórmula, también espacios y controles iniciales. No generar Excel ni cambiar valores silenciosamente. Decodificación canónica y comparación de resultado lógico.
- Petición manual vía servicio/proceso de prueba autorizado (UI y API E6). Descarga futura por autorización; en E3 comprobar servicio de entrega/recuperación privado y caducidad. No dejar recursos de desarrollo públicamente accesibles.
- Reexportación completa y por ventana de fecha de hecho, sustitución declarada, corrección de estado y cambio de fecha/centro: reconciliar ámbitos origen/destino sin inventar CDC. El manifiesto declara exactamente la cobertura, no promete reconciliación de lo no seleccionado. Verificar consistencia de dependencias y dimensión retenida.

**Tests E3:** casos particulares y negativos de ambos diccionarios; extracción reproducible del mismo resultado preparado; fecha borde y zona, cita reprogramada, cambio de asignación, nulo legítimo, no duplicación; dependencia no autorizada, datos ajenos o protegidos, ningún nombre/texto libre/ID crudo ni marca; CSV vacío/nulo/cadena vacía/literal barra inversa/valores peligrosos/códigos con ceros/decimales; impedir entrega parcial y descarga caducada. Test de carga ficticia pequeño y lectura coherente bajo modificación concurrente.

**Cierre E3:** corte vertical utilizable y CSV fiable, antes de multiplicar los proveedores; no acceder a BigQuery ni adelantar interfaz.

## E4 — BigQuery (EA-E4)

Leer §8.2 y RN-EA-12–14, 18–21. Conector opcional y configurable (biblioteca PHP oficial y esquema explícito). Verificar versión compatible con dependencias actuales, no hacer actualizaciones colaterales; si requiere decisión no prevista, DS. Cargar NDJSON por lotes con tipos correctos, staging restringido y TTL, namespace estable autorizado, publicación DML multitabla con marcador, sin WRITE_TRUNCATE de tablas compartidas ni anexado ciego. No operar tablas ajenas ni crear un servicio de analítica; no recibir datos crudos, claves de seudonimización ni consultas de negocio.

- Reconciliar dimensiones/vigencias y población/periodo, vacíos y correcciones; asegurar que trabajo antiguo no pisa nuevo y recuperación de confirmación incierta mediante ID job/registro. Retirada de datos activamente publicados según RN-EA-20, sin prometer purga de time travel/copias.
- Configuración segura separada por instalación y entorno (ADC/federación conforme IAM, proyecto/datasets/ubicación, límites y retención); test de conexión inocua. Desactivado por defecto; no credenciales en BD, YAML municipal, logs, repo. Sin GCS obligatorio, sin emitir datos en red en CI.

**Tests E4:** falso transporte reproduce tipos/valores del CSV, null/empty/NUMERIC/códigos/fechas, carga intermedia fallida, error transacción y pérdida de confirmación, reintento sin duplicación, concurrencia y orden, ventana vacía y fuera de ámbito intacto, dimensión referenciada retenida, retirada, staging con destino real bloqueado. Prueba real solo en proyecto aislado expresamente autorizado con datos ficticios; si no está disponible, registrar falta de evidencia, nunca usar proyecto corporativo por defecto. CI sin red.

**Cierre E4:** conector implementado y paridad lógica verificada con ambos formatos en CI. La validación real aislada queda identificada hasta E7; configuración corporativa Madrid es implantación.

## E5 — Resto de contratos (EA-E5)

Un encargo por familia o subcommit verificable. Reutilizar exclusivamente el pipeline y los conectores ya probados; no introducir rutas alternativas de exportación. Leer cada contrato completo y las especificaciones del origen. En lo posible resolver por proveedor, no ramas especiales en conectores.

| Subencargo | Foco de verificación |
|---|---|
| E5.1 [Atención/intervención](../datos-analiticos/atencion-intervencion.md) | Centro fiable, atención automática por inscripción ≠ asistencia; entrevistas, borrador y plan en solape; sin contenidos de Historia Social ni duración inventada. |
| E5.2 [Fichas](../datos-analiticos/fichas-persona.md) y dimensiones de tipos/campos | Solo completadas de uso persona; descifrado selectivo, versión de snapshot, códigos y valores tipificados largos, múltiple/no contesta/no aplica, corrección frente a nueva ficha. |
| E5.3 [Prestaciones](../datos-analiticos/prestaciones.md) | Solicitud, cabecera/línea de resolución y prestación asignada; parcial/directa, centro prestador distinto, fin/solape, eventos fiables; sin expedientes, condiciones ni importes no autorizados. |
| E5.4 [Actividades](../datos-analiticos/actividades.md) | Oferta/sesión/inscripción diferentes; baja y reinscripción, cancelación, asistencia acreditada y desconocida; no imputar por celebración. |
| E5.5 [Comunitaria](../datos-analiticos/comunitaria.md) | Vínculos, reuniones y agenda, relación profesional-reunión, sesiones/temáticas/públicos; no multiplicar hechos por N:M ni exportar contactos; contexto/profesionales protegidos. |
| E5.6 [Encuestas](../datos-analiticos/encuestas.md) | Mes de respuesta e ítem, preguntas/versiones, cohorte mensual de impresión de folios y estado al corte, N de contexto (por defecto 5), cruces y cambios tardíos; exclusión de grabaciones diarias, impresiones, folios individuales y referencias a persona. |

**Tests E5:** todos los casos de aceptación de cada diccionario, incluido ámbito, tipos, fecha, claves, cardinalidad, dependencia suprimida y datos no autorizados; comparar CSV/BigQuery por proyección lógica validada. Si el origen no contiene evidencia exigida, conservar desconocido permitido o bloquear; no alterar datos ni completar por heurística. Documentar cobertura y discrepancias DS/PD; no cerrar una familia inconforme.

**Cierre E5:** las siete familias y dimensiones están disponibles según esquema efectivo autorizado; verificar joins y extracción conjunta, no solo cada proveedor aislado.

## E6 — Operación, faceta analítica y programación (EA-E6)

Leer RN-EA-10–17, 18–21, API §§3, 8, 13 y 15, [supervisión](../front/ui-supervision.md), AGENTS y design system. Reutilizar menú común (`RegistroMenu`), Livewire/Bootstrap/op-* y policies; no crear frontend independiente.

- Supervisión: entrada «Exportación de datos» por capacidades y superficie autorizada, formulario de perfil/conjuntos/UO/periodo/destino y resumen previo; lista paginada, estado, descarga, cancelación y solicitar de nuevo si caducado. No mostrar microdatos ni filtros por persona, SQL o editor de esquema. Servidor revalida cada acción y descarga; estado no filtra por actor suplantado.
- Panel Filament `/api-admin` mínimo con 2FA obligatorio y permisos separados; existe `/admin`, no presumir infraestructura API. Catálogo lectura, configurar/autorizar/suspender versiones, destinos, prueba inocua, programaciones, ejecuciones, clientes/scopes y baja de emergencia; no secretos en pantalla. Reutilizar mecanismos de 2FA y autorización existentes donde proceda, no construir otras facetas.
- API OAuth2 cliente-sistema, scopes/ámbitos y actor firmado cuando corresponda según API. Para sistemas sin persona, solo capacidad/scope específico y perfil autorizado. Cuatro rutas RN-EA-15, 202/ID opaco/idempotencia por cliente y carga, consulta y descarga vigente de CSV, no CRUD ni webhooks. Respetar publicación §15 (404 uniforme, suspensión de clientes, configuración segura); CSV local no depende del interruptor externo. Contrato OpenAPI y documentación generada conforme a API para rutas entregadas.
- Scheduler/colas existentes: frecuencia diaria/semanal/mensual, zona local, ventana relativa autorizada, actor explícito, pausa, repetición manual con mismas guardas, recuperación de periodo afectado sin avalancha. Vigilancia de cola/entrega y alertas por comunicaciones, sin microdatos o conteos suprimidos; controlar prioridad/capacidad para no perjudicar operación.
- Tests de UI/policy/endpoint por cada capacidad y ámbito, manipulación de parámetros, tarjeta/menú ausente y acceso directo denegado, 2FA, independencia de permisos, API no publicada 404, scopes incorrectos e ID ajeno, replay de aserción cuando proceda, revocación intermedia y descarga no autorizada, programaciones pausadas y cambios de zona/DST, no doble entrega, scheduler sin Auth, destino incompatible/desactivado. Build, ui:auditar, tests de UI y API, sin secretos reales.

**Cierre E6:** mismos resultados y guardas por supervisión, API, programación; administración no obtiene visibilidad de microdatos; exportación de prueba utilizable desde interfaz. Manuales y runbook mediante PD (instrucciones exactas y pruebas).

## E7 — Aceptación integral (EA-E7)

- Ejecutar criterios transversales §9 y aceptación particular de todos los diccionarios sobre mundo ficticio representativo; usar mecanismos de mundos existentes y entorno aislado, no cargar/resetear staging por iniciativa propia. Medir volumen, tiempo/memoria/almacenamiento, rendimiento de agenda y colas bajo carga, coste/volumen de destino; acordar umbrales con responsable tras medir. No inventar resultados ni aceptar degradación inaceptable.
- Probar formato CSV reversible, BigQuery real solo con proyecto aislado autorizado y datos ficticios; equivalencia, actualización completa/periodo, correcciones y reexportaciones por cambio de fecha/centro, vacíos, caducidades, cancelaciones, rotación y revocación, protección conjunta y ausencia de filtraciones en artefactos/logs. Obtener evidencia de publicación y reconciliación. Si falta acceso a proyecto de prueba, escalar al responsable y no declarar validación real.
- Auditoría independiente Grok (privacidad, autenticación/ámbito, custodia, semántica, concurrencia, dependencias); resolver hallazgos conforme a gravedad/decisión del responsable, registrar deuda residual. Aceptación de uso por responsable; revisar accesibilidad y errores operativos. Registrar PD concretas para manual de usuario, administración, instalación/runbook y guion de aceptación. No escribir docs protegidos.
- Distinguir aceptación genérica de implantación Madrid. Esta última exige autorización de perfiles, evaluación de riesgo/EIPD cuando proceda, destino/custodia/retención y primera carga corporativa aprobadas, según el [plan Madrid](../referencia/municipios/Madrid/puesta-en-produccion-madrid.md). No habilitar datos reales como parte del cierre de E7 ni generar análisis/Power BI.

**Cierre E7:** informe de evidencias, tests y limitaciones, validación seguridad/calidad y decisión de aceptación del responsable. Solo entonces cerrar EA-E7/BACKLOG; no declarar la integración municipal validada si no lo está.
