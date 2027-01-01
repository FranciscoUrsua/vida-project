# Solicitudes, resoluciones y prestaciones

Contrato 1.0; [convenciones](README.md), [Prestaciones](../modulo-prestaciones.md). Fuentes SolicitudPrestacion, ResolucionSolicitud, ResolucionLinea, PrestacionPersona, eventos inmutables de solicitud/prestación. Solicitud y concesión no son sinónimos; una prestación puede tener un origen distinto de una solicitud. Se distingue centro de solicitud/tramitación de centro que proporciona el servicio. No incluir contenido de expedientes administrativos, documentos ni cofinanciación.

## solicitudes_prestacion

Grano: solicitud registrada; PK solicitud_prestacion_id. Selección por creación; sustituir periodo/ámbito. Incluir estados de negocio (borrador separado, en_bandeja, en_preparacion, enviada, resuelta, cerrada_sin_resolucion, anulada); no presentar borradores como demanda formal tramitada. Fuentes fecha_envio y eventos de transición reales, no updated_at como resolución.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| solicitud_prestacion_id | ID | R | P | Solicitud |
| persona_id | ID | O | P | Persona solicitante |
| prestacion_codigo | C | R | E | Prestación solicitada, familia autorizada como variante |
| centro_solicitud_id, centro_version_id | ID | O | Q | Centro solicitante y contexto conocido |
| uo_tramitadora_id, uo_tramitadora_version_id | ID | O | Q | Unidad tramitadora registrada |
| plan_id | ID | O | P | Plan origen, si vinculado |
| via, estado | C | R | Q | Vía y estado al corte |
| T(solicitud), T(envio), T(resolucion) | temporal | R/O/O | Q | Creación, envío, fecha de resolución acreditada |
| estado_externo_normalizado | C | O | Q | Solo código normalizado autorizado; no estado/texto externo libre |

Si resolución tiene distintas fechas o líneas, la fuente de resolución es el conjunto específico; no producir una fecha única falsa. No exportar numero_expediente, ficha de solicitud, snapshot libre, motivos ni IDs de sistemas externos.

## resoluciones_prestacion

Grano: línea de resolución. PK resolucion_linea_id. Selección por fecha de ResolucionSolicitud; sustituir periodo/ámbito. Diferenciar múltiples líneas de una misma resolución. Dependencias solicitud si dentro de publicación autorizada, catálogos y contexto del centro. No forzar que todas las líneas determinen una prestación asignada.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| resolucion_linea_id, resolucion_id | ID | R | P | Línea y resolución común |
| solicitud_prestacion_id | ID | O | P | Solicitud antecedente |
| persona_id | ID | O | P | De la solicitud, si autorizado |
| centro_solicitud_id, centro_version_id | ID | O | Q | Contexto de solicitud, no centro prestador |
| prestacion_codigo | C | R | E | Prestación de la línea |
| T(resolucion) | temporal | R | Q | Fecha de resolución |
| sentido_resolucion | C | R | Q | favorable, parcial, desfavorable (cabecera) |
| concedida | B | R | Q | Resultado de la línea |
| origen | C | O | Q | Categoría de actualización |
| T(desde), T(hasta) | temporal | O | Q | Periodo concedido si consta |

No importe, intensidad libre, motivos de denegación, observaciones ni detalles de financiación en alcance inicial. El sentido de cabecera no sustituye al concedida de la línea. Si una resolución carece legítimamente de líneas, no inventar resultado individual: el estado de solicitud se mantiene y la limitación se documenta.

## prestaciones_persona

Grano: prestación asignada a persona; PK asignacion_prestacion_id. Selección por solape de vigencia registrada o fecha/acontecimiento de concesión/inicio/fin. Cuando no existe fecha fiable, selección completa/reconciliación autorizada; no asignar a mes corriente. Actualización por ID + reconciliación de filas retiradas y estados, no append por cada evento.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| asignacion_prestacion_id | ID | R | P | Prestación asignada |
| persona_id | ID | O | P | Persona |
| prestacion_codigo | C | R | E | Código/familia autorizada |
| origen_tipo, origen_id | C, ID | O | Q/P | Origen funcional normalizado (resolución, prescripción, inscripción, directo según realidad); ID solo si enlace autorizado |
| plan_id | ID | O | P | Plan relacionado cuando exista |
| centro_solicitud_id | ID | O | Q | Centro de la solicitud si origen vinculado |
| centro_prestador_id, centro_prestador_version_id | ID | O | Q | Centro responsable de la prestación efectiva, si existe evidencia |
| estado | C | R | Q | concedida, activa, suspendida, finalizada |
| T(concesion), T(inicio), T(fin) | temporal | O | Q | Fechas registradas |

PrestacionPersona no almacena hoy centro propio; E1 debe determinar y capturar el centro de prestación efectiva donde resulte aplicable, sin equipararlo al plan/solicitud. Al no proceder atribución centro (p. ej. prestación de otra entidad), no inferir uno. No motivos, condiciones JSON, número de expediente, prestación económica detallada ni perfil de persona adicional. Los eventos de cambio permiten recuperar fechas fiables, pero no se incluyen como tablas separadas completas en 1.0.

## Aceptación

- Solicitud con resolución favorable parcial: dos líneas, una concedida y otra denegada; una sola solicitud y cabecera de resolución.
- Prestación directa sin solicitud; prestación con origen inscripción: referencias verdaderas, no contabilizar solicitud ficticia.
- Centro tramitador distinto del prestador; prestación histórica sin evidencia de centro: nulo y alcance autorizado validado.
- Prestación iniciada meses antes y finalizada en intervalo seleccionado: conservar ID/fechas y estado al corte; no sumar copias de diferentes ventanas.
- No transformar estado resuelta en concedida; no inventar eventos históricos ni exportar datos de gestor externo sin aprobación.
