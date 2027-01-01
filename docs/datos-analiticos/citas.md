# Demanda y citas

Contrato 1.0. [Convenciones](README.md), [Citas](../modulo-citas.md), [Agenda](../modulo-agenda.md). Origen: SolicitudCita, Cita, CitaEvento. Solicitud, reserva y evento de proceso no equivalen a atención efectiva.

## solicitudes_cita

Grano: una solicitud, incluidas pendientes, desistidas y anuladas de negocio, no registros suprimidos por privacidad. PK solicitud_id. Selección por creación de la solicitud (T(solicitud)); sustitución del periodo/ámbito. Dependencias: centros, UO, catálogos, personas si seudonimización autorizada. Estado al corte; no confundir resuelta_en con atención efectiva.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| solicitud_id | ID | R | P | Solicitud |
| centro_id | ID | R | Q | Centro al que se solicita |
| centro_version_id | ID | O | Q | Versión del centro a la fecha de solicitud |
| persona_id | ID | O | P | Persona autorizada |
| tipo_cita_codigo | C | O | E | Tipo solicitado, generalizado según perfil |
| canal, urgencia | C | R | Q/E | Canal y urgencia registrada |
| destino_tipo | C | O | Q | Tipo de destino de la citación, no nombre |
| profesional_destino_id | ID | O | P | Profesional solicitado si permitido |
| estado | C | R | Q | pendiente, en_gestion, citada, desistida, anulada |
| T(solicitud) | temporal | R | Q | Creación |
| T(resolucion) | temporal | O | Q | resuelta_en, cierre de gestión |
| solicitud_anterior_id | ID | O | P | Solicitud precedente autorizada |

No motivo, observaciones, contexto polimórfico crudo ni condiciones textuales. La creación de una solicitud de cambio no se presenta como una nueva persona; identificar cadenas reales.

## citas

Grano: una cita registrada, incluida la reprogramada o reasignada. PK cita_id. Selección por fecha local de cita programada; sustituir el periodo, mantener estado al corte. Relaciones autorizadas a solicitud previa y citas anteriores, dependencias de dimensiones.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| cita_id | ID | R | P | Cita |
| solicitud_id, cita_anterior_id | ID | O | P | Enlaces reales, puede ser cita directa |
| persona_id | ID | O | P | Puede carecer de persona identificada (cita externa); no generar token nulo |
| centro_id | ID | R | Q | Centro de la cita |
| centro_version_id | ID | O | Q | Contexto versionado conocido |
| profesional_id, profesional_version_id | ID | O | P | Profesional asignado, cuenta resuelta a Profesional, no prueba de ejecución |
| perfil_profesional_codigo | C | O | Q | Variante autorizada sin identidad profesional |
| tipo_cita_codigo, tipo_slot_codigo | C | O | E | Tipo y hueco autorizado; códigos de catálogo |
| modalidad, origen, modo_asignacion | C | O | Q | Categorías operacionales documentadas |
| T(cita) | temporal | R | Q | Fecha de cita/local programada |
| T(inicio_programado), T(fin_programado) | temporal | O | Q | Instantes solo si justificadamente permitidos |
| duracion_programada_min | I | O | Q | Diferencia horario reservado, no duración efectiva; generalización autorizada |
| estado | C | R | Q | confirmada, completada, cancelada, no_show_ciudadano, no_show_profesional, reasignada, reprogramada |
| pendiente_cierre | B | R | Q | Pendiente de marcar resultado; no equivale a completada |
| T(completada) | temporal | O | Q | Fecha de registro de completitud, no duración ni hora efectiva |
| pedido_por_cancelacion | C | O | Q | Categoría, no identidad |

Para espera entre solicitud y cita, la herramienta externa puede calcularla si las referencias/fechas y estados están autorizados. Si se reduce precisión, puede autorizarse el intervalo entre fechas de solicitud y cita programada en días/tramo como transformación adicional explícitamente aprobada; no confundir días hasta cita programada/efectiva ni reconstruir intervalos sin cadena inequívoca. No exportar datos de acompañantes, datos externos cifrados, referencias de terceros ni motivos.

## eventos_cita

Grano: un evento inmutable existente de cita o solicitud. PK evento_cita_id. Selección por created_at del evento; sustitución del periodo. No sintetizar eventos ausentes. Un evento puede ser acción sin cambio de estado; no afirmar estado operativo actual desde un evento aislado.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| evento_cita_id | ID | R | P | Evento |
| cita_id, solicitud_id | ID | O | P | Una o ambas referencias registradas; omitir enlaces no autorizados |
| centro_id, centro_version_id | ID | O | Q | Centro del hecho si inequívoco; no inferir por adscripción actual |
| accion | C | R | Q | AccionCitaEvento controlado |
| estado_antes, estado_despues | C | O | Q | Estado del objeto al que corresponde la acción |
| actor_tipo, canal, pedido_por | C | O | Q | Categorías, no identidad de actor |
| T(evento) | temporal | R | Q | Instante de registro del evento |

Acciones vigentes: solicitud_creada, solicitud_tomada, solicitud_soltada, solicitud_desistida, solicitud_anulada, cita_creada, cita_reprogramada, cita_cancelada, cita_reasignada, incomparecencia, cita_completada, acompanantes_registrados, cambio_solicitado, marcada_pendiente_cierre, notificacion_externa_enviada, ciudadano_identificado, requisitos_pendientes. No contenido de datos/motivo/actor_id, ni recuento de acompañantes. Autorizar solo acciones necesarias (si una es sensible, omitir atributo/acción o conjunto según perfil).

## Aceptación específica

- Solicitud S con tres citas encadenadas, dos reprogramadas y una completada: una solicitud y tres citas, no tres demandas ni tres atenciones.
- Cita directa sin solicitud; cita externa no identificada: nulos legítimos sin token falso.
- Pendiente de cierre y cancelada no se cuentan como completadas; cierre tardío conserva fecha de cita. Diferenciar no_show de cancelación.
- Centro reasignado y evento antiguo: solo atribuir centro histórico con evidencia; la inclusión sigue autorización del hecho.
- Si se generaliza la fecha a mes, no sale horario exacto, timestamp de cierre ni fecha real auxiliar; no seleccionar por día.
